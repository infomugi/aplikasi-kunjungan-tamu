<?php

namespace App\Services\Berita;

use App\Exceptions\PromosiBeritaException;
use App\Exceptions\SumberBeritaException;
use App\Jobs\ProsesRewriteItemSinkron;
use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronBatch;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\BeritaSumberKeyword;
use App\Models\Content\TulisUlangItemSinkron;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\BeritaGeneratorService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Menjalankan satu siklus sinkronisasi sumber berita:
 * fetch → pemetaan → validasi → simpan ke tabel PENAMPUNGAN (Fase 4).
 *
 * Invarian:
 * - Hasil sinkron tidak langsung menjadi `media_berita`; item masuk
 *   `berita_sinkron_item` berstatus `menunggu` dan hanya dipromosikan lewat
 *   aksi editor atau mode otomatis sumber.
 * - Naskah asli tidak pernah ditimpa; hasil rewrite disimpan terpisah.
 * - Kategori bukan gerbang invalid saat penampungan; ditegakkan saat promosi.
 * - Kegagalan rewrite AI tidak menggagalkan sinkronisasi/penampungan.
 * - Sumber yang sama tidak boleh disinkronkan bersamaan (Cache lock).
 */
class SinkronkanBeritaSumber
{
    public const ASAL_REWRITE_SINKRON = 'sinkron_api';

    /** PRD §20: plafon biaya rewrite AI otomatis per run (default aman 3). */
    public const KUNCI_MAKS_REWRITE = 'integrasi_berita_auto_rewrite_maks';

    public const MAKS_REWRITE_BAWAAN = 3;

    public const MAKS_REWRITE_ABS = 25;

    /**
     * FR-19 §22.2: plafon keras keyword yang boleh dipakai per run bila
     * operator mencentang keyword secara eksplisit. Seleksi eksplisit tidak
     * lagi dipotong `batas_keyword`; bila melebihi plafon ini run ditolak
     * dengan pesan validasi agar biaya/kandidat tetap terkendali.
     */
    public const MAKS_KEYWORD_TERPILIH = 25;

    /** Pesan validasi plafon keyword terpilih (dipakai UI & service). */
    public const PESAN_MAKS_KEYWORD_TERPILIH = 'Maksimal 25 keyword per run. Kurangi keyword terpilih lalu coba lagi.';

    /**
     * Kolom caption bawaan media_berita. Dipakai hanya bila kolomnya memang
     * ada; frontend/portal tetap menunggu keputusan Fase 2.
     */
    public const KOLOM_CAPTION = 'keterangan_gambar';

    /** Tag yang membuat naskah tidak layak dikirim ke AI. */
    private const TAG_TERLARANG = ['iframe', 'video', 'audio', 'svg', 'canvas', 'object', 'embed', 'form', 'input', 'textarea', 'button', 'math'];

    /**
     * Parent (keyword) dari pemanggilan Langkah 1 terakhir, termasuk yang
     * tidak menghasilkan artikel.
     *
     * @var array<int,array<string,mixed>>
     */
    private array $parentTerakhir = [];

    /**
     * Parent (keyword) yang benar-benar dipakai Langkah 2 pada run terakhir.
     * Dipakai untuk log `sinkron keyword: N item`.
     *
     * @var array<int,array<string,mixed>>
     */
    private array $parentTerpilih = [];

    /**
     * Penanda run yang berhenti sebelum panggilan HTTP: tidak ada keyword yang
     * diaktifkan untuk integrasi otomatis (§25.3.1). Dipakai untuk pesan jujur
     * pada log/banner agar "0 item" tidak disalahartikan sebagai sumber kosong.
     */
    private bool $tanpaKeywordAktif = false;

    /** Jumlah keyword aktif yang tidak ikut run ini karena plafon per run (§25.2). */
    private int $keywordDipotong = 0;

    /** Pesan penghentian kuota harian (§25.3.3), null bila kuota masih ada. */
    private ?string $pesanKuota = null;

    public function __construct(
        private readonly FetcherSumberJson $fetcherJson,
        private readonly FetcherSumberRss $fetcherRss,
        private readonly PublikasiBerita $publikasi,
        private readonly PromosiSinkronBerita $promosi,
        private readonly KuotaHarianBerita $kuota,
    ) {
    }

    /**
     * @param  array<int,string>|null  $keywordIds  id keyword pilihan operator;
     *                                              null = pakai daftar `dipilih=1`
     *                                              (FR-19.5 §25.3.1: tanpa keyword aktif
     *                                              tidak ada yang diambil — fallback
     *                                              `batas_keyword` teratas dihapus)
     */
    public function sinkron(
        BeritaSumber $sumber,
        ?Pengguna $penulis = null,
        string $dipicuOleh = 'manual',
        ?array $keywordIds = null
    ): BeritaSinkronBatch {
        $lock = Cache::lock('berita-sinkron:' . $sumber->id, 600);

        if (!$lock->get()) {
            throw new SumberBeritaException('Sinkronisasi sumber ini sedang berjalan. Coba lagi sebentar.');
        }

        /** @var BeritaSinkronBatch|null $batch */
        $batch = null;

        try {
            $batch = $this->buatBatch($sumber, $penulis, $dipicuOleh);
            $this->parentTerakhir = [];
            $this->parentTerpilih = [];
            $this->tanpaKeywordAktif = false;
            $this->keywordDipotong = 0;
            $this->pesanKuota = null;

            // §25.3.2–3: jalur otomatis berhenti SEBELUM panggilan HTTP apa pun
            // bila kuota harian sumber sudah terpakai. Tidak ada baris item baru;
            // pesan ditulis jujur pada batch agar banner/log UI tidak ambigu.
            if ($dipicuOleh === KuotaHarianBerita::PEMANTIK_OTOMATIS && $this->kuota->habis($sumber)) {
                return $this->berhentiKarenaKuota($sumber, $batch);
            }

            $daftar = $this->ambilDaftar($sumber, $keywordIds, $dipicuOleh);
            $this->parentTerakhir = $sumber->memakaiKeywordNews() ? $this->fetcherJson->daftarParent : [];
            $this->parentTerpilih = $sumber->memakaiKeywordNews() ? $this->fetcherJson->daftarParentTerpilih : [];

            $totalDitemukan = count($daftar);
            $batas = max(1, (int) $sumber->batas_per_run);

            $logAwal = $totalDitemukan > $batas
                ? [[
                    'judul' => 'Batas per run',
                    'status' => 'info',
                    'alasan' => 'Ditemukan ' . $totalDitemukan . ' kandidat; maksimal ' . $batas . ' item baru per run (duplikat tidak dihitung).',
                ]]
                : [];

            if ($this->tanpaKeywordAktif) {
                $logAwal[] = [
                    'judul' => 'Keyword otomatis',
                    'status' => 'info',
                    'alasan' => 'Belum ada keyword yang diaktifkan untuk integrasi otomatis, sehingga tidak ada yang diambil. Centang keyword di tab Keyword (dipakai sinkron manual & terjadwal).',
                ];
            }

            if ($this->keywordDipotong > 0) {
                $logAwal[] = [
                    'judul' => 'Keyword terpotong',
                    'status' => 'info',
                    'alasan' => 'Daftar keyword aktif melebihi plafon ' . self::MAKS_KEYWORD_TERPILIH
                        . ' keyword per run, sehingga ' . $this->keywordDipotong
                        . ' keyword menyusul pada run berikutnya (rotasi berdasarkan waktu ambil terakhir).',
                ];
            }

            if ($sumber->memakaiKeywordNews()) {
                // FR-18: daftar keyword + jumlah kandidat, lalu satu entri per
                // keyword yang benar-benar ditarik pada Langkah 2.
                $logAwal[] = $this->ringkasanKeyword($daftar, $this->parentTerakhir);

                $kandidatPerParent = [];
                foreach ($daftar as $item) {
                    $idParent = (string) ($item['__parent']['id'] ?? '');

                    if ($idParent !== '') {
                        $kandidatPerParent[$idParent] = ($kandidatPerParent[$idParent] ?? 0) + 1;
                    }
                }

                foreach ($this->parentTerpilih as $parent) {
                    $idParent = trim((string) ($parent['id'] ?? ''));

                    if ($idParent === '') {
                        continue;
                    }

                    $jumlah = (int) ($kandidatPerParent[$idParent] ?? 0);
                    $label = (string) ($parent['label'] ?? '');

                    $logAwal[] = [
                        'judul' => 'sinkron keyword: ' . $jumlah . ' item',
                        'status' => 'keyword',
                        'keyword_id' => $idParent,
                        'label' => $label,
                        'jumlah_item' => $jumlah,
                        'alasan' => ($label !== '' ? $label : 'Keyword') . ' — ' . $jumlah . ' kandidat artikel.',
                    ];
                }
            }

            $batch->forceFill([
                'total_ditemukan' => $totalDitemukan,
                'log' => $logAwal,
            ])->save();

            return $this->prosesItem($sumber, $batch, $daftar, $penulis, $batas);
        } catch (Throwable $e) {
            $pesan = $e instanceof SumberBeritaException
                ? $e->getMessage()
                : 'Sinkronisasi gagal karena kesalahan internal. Silakan coba lagi.';

            if ($batch !== null) {
                $batch->forceFill([
                    'status' => BeritaSinkronBatch::STATUS_GAGAL,
                    'pesan' => Str::limit($pesan, 1000, ''),
                    'selesai_pada' => now(),
                ])->save();
            }

            $sumber->forceFill([
                'terakhir_sinkron_at' => now(),
                'terakhir_status' => BeritaSumber::STATUS_ERROR,
                'pesan_error' => Str::limit($pesan, 500, ''),
            ])->save();

            if (!$e instanceof SumberBeritaException) {
                Log::error('Sinkronisasi berita gagal', [
                    'sumber_id' => $sumber->id,
                    'error' => $e->getMessage(),
                ]);
            }

            throw $e instanceof SumberBeritaException ? $e : new SumberBeritaException($pesan, 0, $e);
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array<int,string>|null  $keywordIds
     * @return array<int,array<string,mixed>>
     */
    private function ambilDaftar(BeritaSumber $sumber, ?array $keywordIds = null, string $dipicuOleh = 'manual'): array
    {
        $apiKey = $sumber->ambilApiKey();

        if ($sumber->jenis === BeritaSumber::JENIS_RSS) {
            return $this->fetcherRss->ambil($sumber, $apiKey);
        }

        $pilihan = $keywordIds;

        // FR-19.5 §25.3.1: `dipilih` kini berarti "diaktifkan untuk integrasi
        // otomatis" dan dipakai oleh cron `berita:sinkron` MAUPUN tombol sinkron
        // manual. Tidak ada keyword tercentang = tidak mengambil apa pun; fallback
        // ke `batas_keyword` teratas dihapus karena akan menarik seluruh keyword
        // (bisa 76) di luar keputusan operator.
        if ($pilihan === null && $sumber->memakaiKeywordNews()) {
            // Urutan rotasi: keyword yang paling lama tidak diambil lebih dulu,
            // supaya run berikutnya tidak selalu mengambil keyword yang sama
            // ketika daftar aktif melebihi plafon per run.
            $pilihan = BeritaSumberKeyword::query()
                ->where('berita_sumber_id', $sumber->id)
                ->where('dipilih', true)
                ->orderByRaw('(last_grabbed_at is null) desc, last_grabbed_at asc, label asc')
                ->pluck('keyword_id')
                ->map(fn ($id) => (string) $id)
                ->filter()
                ->values()
                ->all();

            if ($pilihan === []) {
                $this->tanpaKeywordAktif = true;

                return [];
            }

            // §25.2/§25.3: daftar aktif bisa melebihi plafon 25 keyword per run.
            // Jalur otomatis memotong (bukan gagal) agar run tetap berjalan;
            // sisanya masuk pada run berikutnya lewat rotasi di atas.
            $plafon = $dipicuOleh === KuotaHarianBerita::PEMANTIK_OTOMATIS
                ? min(self::MAKS_KEYWORD_TERPILIH, max(1, $this->kuota->sisa($sumber)))
                : self::MAKS_KEYWORD_TERPILIH;

            if (count($pilihan) > $plafon) {
                $this->keywordDipotong = count($pilihan) - $plafon;
                $pilihan = array_slice($pilihan, 0, $plafon);
            }

            return $this->fetcherJson->ambil($sumber, $apiKey, $pilihan);
        }

        // FR-19 §22.2: seleksi eksplisit operator memakai persis set itu, dengan
        // plafon keras 25 keyword per run (gagal, bukan diam-diam memotong).
        if ($pilihan !== null) {
            $pilihan = array_values(array_unique(array_filter(array_map(
                fn ($id): string => trim((string) $id),
                $pilihan
            ), fn (string $id): bool => $id !== '')));

            if (count($pilihan) > self::MAKS_KEYWORD_TERPILIH) {
                throw new SumberBeritaException(self::PESAN_MAKS_KEYWORD_TERPILIH);
            }
        }

        return $this->fetcherJson->ambil($sumber, $apiKey, $pilihan);
    }

    /**
     * FR-18 "Sinkron Keyword": ambil daftar keyword dari endpoint parent lalu
     * upsert ke `berita_sumber_keyword`. Idempoten — pilihan manual (`dipilih`)
     * tidak direset dan tidak ada panggilan news/AI.
     *
     * @return array<int,array{id:string,label:string,category:string,last_grabbed_at:mixed}>
     */
    public function sinkronkanDaftarKeyword(BeritaSumber $sumber): array
    {
        if (! $sumber->memakaiKeywordNews()) {
            throw new SumberBeritaException('Sinkron Keyword hanya tersedia untuk sumber mode keyword_news.');
        }

        $daftar = $this->fetcherJson->ambilDaftarKeyword($sumber);
        $sekarang = now();

        foreach ($daftar as $keyword) {
            $id = trim((string) ($keyword['id'] ?? ''));

            if ($id === '') {
                continue;
            }

            $lastGrabbed = null;
            if (! empty($keyword['last_grabbed_at'])) {
                try {
                    $lastGrabbed = \Illuminate\Support\Carbon::parse((string) $keyword['last_grabbed_at']);
                } catch (Throwable) {
                    $lastGrabbed = null;
                }
            }

            BeritaSumberKeyword::updateOrCreate(
                [
                    'berita_sumber_id' => $sumber->id,
                    'keyword_id' => $id,
                ],
                [
                    'label' => mb_substr((string) ($keyword['label'] ?? ''), 0, 255),
                    'query' => mb_substr((string) ($keyword['query'] ?? ''), 0, 255),
                    'category' => mb_substr((string) ($keyword['category'] ?? ''), 0, 100),
                    'last_grabbed_at' => $lastGrabbed,
                    'sinkron_pada' => $sekarang,
                ]
            );
        }

        return $daftar;
    }

    /**
     * @param  array<int,array<string,mixed>>  $daftar
     */
    private function prosesItem(
        BeritaSumber $sumber,
        BeritaSinkronBatch $batch,
        array $daftar,
        ?Pengguna $penulis,
        int $batas
    ): BeritaSinkronBatch {
        $pemeta = new PemetaFieldBerita(new KontenBeritaService());
        $mapping = $this->mappingEfektif($sumber);

        $penulisId = trim((string) ($sumber->penulis_id ?? ''));

        if ($penulisId === '' && $penulis !== null) {
            $penulisId = (string) $penulis->id;
        }
        if ($penulisId === '') {
            $penulisId = (string) (DB::table('sys_pengguna')->orderBy('dibuat_pada')->value('id') ?? '');
        }

        $ditampung = 0;
        $duplikat = 0;
        $invalid = 0;
        $gagal = 0;
        $itemBaru = [];
        $tanpaKategori = 0;
        $log = is_array($batch->log) ? $batch->log : [];
        $adaKolomCaption = $this->adaKolomCaption();
        $punyaKategoriSumber = $this->punyaKategoriSumber($sumber);

        foreach ($daftar as $item) {
            try {
                $hasil = $pemeta->petakan($item, $sumber, $mapping);
                $normal = $hasil['normal'];
                $judulLog = $normal['judul'] !== '' ? $normal['judul'] : '(tanpa judul)';

                $alasan = $hasil['errors'];

                if ($penulisId === '') {
                    $alasan[] = 'Penulis default belum tersedia di database';
                }

                // Kategori sengaja BUKAN gerbang invalid (addendum 16.5):
                // item tetap ditampung dan kategori ditegakkan saat promosi.
                if ($alasan !== []) {
                    $invalid++;
                    $log[] = [
                        'judul' => mb_substr($judulLog, 0, 120),
                        'status' => 'invalid',
                        'alasan' => implode('; ', $alasan),
                        'peringatan' => $hasil['peringatan'],
                    ];
                    $this->perbaruiBatch($batch, $ditampung, $duplikat, $invalid, $gagal, $log);

                    continue;
                }

                $kunci = (string) $normal['kunci_sumber'];
                $sudahDitampung = BeritaSinkronItem::query()
                    ->where('berita_sumber_id', $sumber->id)
                    ->where('kunci_sumber', $kunci)
                    ->exists();

                if ($sudahDitampung || Berita::withTrashed()->where('kunci_sumber', $kunci)->exists()) {
                    $duplikat++;
                    $log[] = [
                        'judul' => mb_substr($judulLog, 0, 120),
                        'status' => 'dilewati_duplikat',
                        'alasan' => 'Sudah pernah ditampung/diimpor (kunci sumber sama).',
                    ];
                    $this->perbaruiBatch($batch, $ditampung, $duplikat, $invalid, $gagal, $log);

                    continue;
                }

                $kategoriId = trim((string) ($normal['kategori_id'] ?? ''));
                $gambar = trim((string) $normal['gambar_utama']);
                $caption = trim((string) ($normal['_caption_gambar'] ?? ''));
                $statusCaption = $gambar === '' ? 'tanpa gambar' : ($caption !== '' ? 'diisi' : 'tanpa atribusi');

                // FR-19: atribusi keyword dari parent (mode keyword → news).
                $parent = is_array($item['__parent'] ?? null) ? $item['__parent'] : [];
                $keywordId = trim((string) ($parent['id'] ?? ''));
                $keywordLabel = trim((string) ($parent['label'] ?? ''));

                $itemDb = BeritaSinkronItem::create([
                    'berita_sumber_id' => $sumber->id,
                    'berita_sinkron_batch_id' => (string) $batch->id,
                    'keyword_id' => $keywordId !== '' ? $keywordId : null,
                    'keyword_label' => $keywordLabel !== '' ? mb_substr($keywordLabel, 0, 120) : null,
                    'kunci_sumber' => $kunci,
                    'judul_asli' => $normal['judul'],
                    'isi_asli' => $normal['isi_konten'],
                    'ringkasan' => $normal['ringkasan'] !== '' ? $normal['ringkasan'] : null,
                    'status_rewrite' => BeritaSinkronItem::REWRITE_NONAKTIF,
                    'bersih' => (bool) ($normal['_bersih'] ?? false),
                    'char_sebelum_bersih' => (int) ($normal['_char_sebelum_bersih'] ?? 0),
                    'char_sesudah_bersih' => (int) ($normal['_char_sesudah_bersih'] ?? 0),
                    'image_url' => $gambar !== '' ? mb_substr($gambar, 0, 1024) : null,
                    // Caption hanya bermakna bila ada gambar (FR-13).
                    'caption_gambar' => ($gambar !== '' && $caption !== '') ? mb_substr($caption, 0, 255) : null,
                    'sumber_nama' => mb_substr(
                        (string) ($normal['sumber_media'] !== null && $normal['sumber_media'] !== ''
                            ? $normal['sumber_media']
                            : $sumber->nama),
                        0,
                        100
                    ),
                    'nama_penerbit' => $normal['nama_penerbit'] !== null && $normal['nama_penerbit'] !== ''
                        ? mb_substr((string) $normal['nama_penerbit'], 0, 100)
                        : ($sumber->nama_penerbit !== null && trim((string) $sumber->nama_penerbit) !== ''
                            ? mb_substr((string) $sumber->nama_penerbit, 0, 100)
                            : null),
                    'url_sumber' => $normal['url_sumber'],
                    'tanggal_sumber' => $normal['tanggal_utc'],
                    'kategori_id' => $kategoriId !== '' ? $kategoriId : null,
                    'wilayah' => $normal['wilayah'],
                    'tag' => $normal['tag'] === [] ? null : $normal['tag'],
                    'sentimen' => $normal['sentimen'],
                    'skor_sentimen' => $normal['skor_sentimen'],
                    'status' => BeritaSinkronItem::STATUS_MENUNGGU,
                ]);

                $ditampung++;
                $itemBaru[(string) $itemDb->id] = (string) $itemDb->isi_asli;

                if ($kategoriId === '') {
                    $tanpaKategori++;
                }

                $log[] = [
                    'judul' => mb_substr((string) $itemDb->judul_asli, 0, 120),
                    'status' => 'tampung',
                    'alasan' => $hasil['peringatan'] === [] ? null : implode('; ', $hasil['peringatan']),
                    'item_id' => (string) $itemDb->id,
                    'kunci_sumber' => $kunci,
                    'bersih' => (bool) ($normal['_bersih'] ?? false),
                    'char_sebelum_bersih' => (int) ($normal['_char_sebelum_bersih'] ?? 0),
                    'char_sesudah_bersih' => (int) ($normal['_char_sesudah_bersih'] ?? 0),
                    // Diperbarui setelah keputusan antrean rewrite di akhir siklus.
                    'rewrite' => 'nonaktif',
                    'alasan_rewrite' => null,
                    'caption_tersedia' => $adaKolomCaption && $gambar !== '' && $caption !== '',
                    'alasan_caption' => $statusCaption,
                    'publikasi' => (string) $sumber->auto_publish,
                    'jadwal_publikasi' => null,
                    'media_berita_id' => null,
                    'catatan' => $kategoriId === ''
                        ? 'Kategori belum dipilih; wajib dipilih saat promosi ke Berita.'
                        : null,
                ];

                // Batas per run menghitung item BARU; duplikat/invalid tidak
                // memakai kuota sehingga item baru di belakang tetap tercapai.
                if ($ditampung >= $batas) {
                    $log[] = [
                        'judul' => 'Batas item baru',
                        'status' => 'info',
                        'alasan' => 'Batas ' . $batas . ' item baru per run tercapai; sisa kandidat diproses pada run berikutnya.',
                    ];
                    $this->perbaruiBatch($batch, $ditampung, $duplikat, $invalid, $gagal, $log);
                    break;
                }
            } catch (Throwable $e) {
                $gagal++;
                Log::warning('Item sumber berita gagal ditampung', [
                    'sumber_id' => $sumber->id,
                    'error' => $e->getMessage(),
                ]);
                $log[] = [
                    'judul' => '(item gagal)',
                    'status' => 'gagal',
                    'alasan' => 'Artikel gagal ditampung karena kesalahan internal.',
                ];
            }

            $this->perbaruiBatch($batch, $ditampung, $duplikat, $invalid, $gagal, $log);
        }

        $hasilRewrite = $this->jadwalkanRewriteItem($sumber, $penulisId, $itemBaru, $batch);
        $rewriteDijadwalkan = $hasilRewrite['jumlah'];
        $rewritePesan = $hasilRewrite['pesan'];
        $rewriteDipotong = (int) ($hasilRewrite['dipotong'] ?? 0);
        $rewriteMaks = (int) ($hasilRewrite['maks'] ?? self::MAKS_REWRITE_BAWAAN);
        $log = $this->terapkanStatusRewrite($log, $hasilRewrite['per_item']);

        if ($rewriteDipotong > 0) {
            $log[] = [
                'judul' => 'Plafon rewrite AI',
                'status' => 'info',
                'alasan' => "{$rewriteDipotong} item tidak dijadwalkan karena plafon {$rewriteMaks} rewrite AI otomatis per run ("
                    . self::KUNCI_MAKS_REWRITE . ').',
            ];
        }

        // §25.3.2 — provenansi promosi otomatis mengikuti pemantik run: item yang
        // lahir dari batch `dipicu_oleh=cron` ditandai sumber_publikasi=cron di
        // PromosiSinkronBerita, sehingga tidak perlu argumen tambahan di sini.
        $log = $this->promosikanOtomatisItem($sumber, $itemBaru, $hasilRewrite['per_item'], $log);

        // Kirim job SETELAH status item tersimpan; antrean sinkron (queue
        // sync) akan langsung menyelesaikan rewrite tanpa tertimpa status.
        $idBatchRewrite = $hasilRewrite['batch_id'] ?? null;
        if ($idBatchRewrite !== null) {
            try {
                ProsesRewriteItemSinkron::dispatch($idBatchRewrite);
            } catch (Throwable $e) {
                report($e);
                $batchRewrite = TulisUlangItemSinkron::find($idBatchRewrite);
                TulisUlangItemSinkron::query()->whereKey($idBatchRewrite)->update([
                    'status' => TulisUlangItemSinkron::STATUS_GAGAL,
                    'pesan' => 'Rewrite AI gagal masuk antrean. Item tetap tersimpan di penampungan.',
                    'selesai_pada' => now(),
                ]);
                if ($batchRewrite !== null) {
                    BeritaSinkronItem::query()
                        ->whereIn('id', array_map('strval', (array) $batchRewrite->item_ids))
                        ->update([
                            'status_rewrite' => BeritaSinkronItem::REWRITE_GAGAL,
                            'alasan_rewrite' => 'Batch rewrite AI gagal masuk antrean.',
                            'diperbarui_pada' => now(),
                        ]);
                }
                $log[] = [
                    'judul' => 'Rewrite AI',
                    'status' => 'info',
                    'alasan' => 'Batch rewrite AI gagal masuk antrean; item tetap tersimpan di penampungan.',
                ];
            }
        }

        $ringkasan = sprintf(
            'Selesai: %d ditampung, %d duplikat, %d invalid, %d gagal.',
            $ditampung,
            $duplikat,
            $invalid,
            $gagal
        );

        if (! $punyaKategoriSumber) {
            // Addendum 16.5: satu peringatan agregat tingkat batch, bukan
            // puluhan baris alasan identik per item.
            $log[] = [
                'judul' => 'Kategori target belum dikonfigurasi',
                'status' => 'info',
                'alasan' => $tanpaKategori > 0
                    ? $tanpaKategori . ' item ditampung tanpa kategori. Isi Kategori Target pada sumber atau pilih kategori saat promosi; sistem tidak pernah membuat kategori baru.'
                    : 'Sumber ini belum memiliki Kategori Target maupun Mapping Kategori. Isi salah satunya agar item yang ditampung langsung punya kategori; sistem tidak pernah membuat kategori baru.',
            ];

            if ($tanpaKategori > 0) {
                $ringkasan .= ' ' . $tanpaKategori . ' item tanpa kategori.';
            }
        }

        if ($rewriteDijadwalkan > 0) {
            $log[] = [
                'judul' => 'Rewrite AI',
                'status' => 'info',
                'alasan' => "{$rewriteDijadwalkan} item dijadwalkan ditulis ulang di latar belakang.",
            ];
            $ringkasan .= " {$rewriteDijadwalkan} rewrite AI dijadwalkan.";
        } elseif ($rewritePesan !== null) {
            $log[] = [
                'judul' => 'Rewrite AI',
                'status' => 'info',
                'alasan' => $rewritePesan,
            ];
        }

        if ($rewriteDipotong > 0) {
            $ringkasan .= " {$rewriteDipotong} dilewati karena plafon {$rewriteMaks} rewrite per run.";
        }

        $statusSumber = $this->statusSumber($ditampung, $invalid, $gagal);

        $batch->forceFill([
            'status' => BeritaSinkronBatch::STATUS_SELESAI,
            'diimpor' => $ditampung,
            'dilewati_duplikat' => $duplikat,
            'dilewati_invalid' => $invalid,
            'gagal' => $gagal,
            'rewrite_dijadwalkan' => $rewriteDijadwalkan,
            // Gate penuh: tidak ada baris media_berita yang dibuat saat sinkron.
            'berita_ids' => [],
            'log' => array_slice($log, -200),
            'pesan' => $ringkasan,
            'selesai_pada' => now(),
        ])->save();

        $sumber->forceFill([
            'terakhir_sinkron_at' => now(),
            'terakhir_status' => $statusSumber,
            'terakhir_jumlah' => $ditampung,
            'terakhir_rewrite' => $rewriteDijadwalkan,
            'pesan_error' => $statusSumber === BeritaSumber::STATUS_OK
                ? null
                : Str::limit($ringkasan, 500, ''),
        ])->save();

        return $batch->refresh();
    }

    /**
     * @param  array<int,array<string,mixed>>  $log
     */
    private function perbaruiBatch(
        BeritaSinkronBatch $batch,
        int $ditampung,
        int $duplikat,
        int $invalid,
        int $gagal,
        array $log
    ): void {
        $batch->forceFill([
            'diimpor' => $ditampung,
            'dilewati_duplikat' => $duplikat,
            'dilewati_invalid' => $invalid,
            'gagal' => $gagal,
            'log' => array_slice($log, -200),
        ])->save();
    }

    private function buatBatch(BeritaSumber $sumber, ?Pengguna $penulis, string $dipicuOleh): BeritaSinkronBatch
    {
        return BeritaSinkronBatch::create([
            'sumber_id' => $sumber->id,
            'pengguna_id' => $penulis?->id,
            'dipicu_oleh' => $dipicuOleh === 'cron' ? 'cron' : 'manual',
            'model_ai' => $sumber->model_ai,
            'gaya_bahasa' => $sumber->gaya_bahasa,
            'status' => BeritaSinkronBatch::STATUS_MEMPROSES,
            'dimulai_pada' => now(),
        ]);
    }

    /**
     * §25.3.3 — hentikan intake otomatis tanpa satu panggilan pun ketika kuota
     * harian sumber habis. Batch tetap ditulis agar operator melihat alasan yang
     * jujur ("Kuota harian tercapai (X/Y) — tambahan besok 00:00 WIB"), dan
     * `terakhir_sinkron_at` dimajukan supaya cron tidak mengulang tiap menit.
     */
    private function berhentiKarenaKuota(BeritaSumber $sumber, BeritaSinkronBatch $batch): BeritaSinkronBatch
    {
        $laporan = $this->kuota->laporan($sumber);
        $pesan = (string) ($laporan['pesan'] ?? 'Kuota harian integrasi otomatis tercapai.');
        $this->pesanKuota = $pesan;

        $batch->forceFill([
            'status' => BeritaSinkronBatch::STATUS_SELESAI,
            'total_ditemukan' => 0,
            'diimpor' => 0,
            'dilewati_duplikat' => 0,
            'dilewati_invalid' => 0,
            'gagal' => 0,
            'rewrite_dijadwalkan' => 0,
            'berita_ids' => [],
            'pesan' => $pesan,
            'log' => [[
                'judul' => 'Kuota harian',
                'status' => 'info',
                'alasan' => $pesan . ' Terhitung sejak ' . $laporan['awal_wib'] . ' WIB: '
                    . $laporan['terpakai'] . ' item dipromosikan otomatis dari total batas '
                    . $laporan['batas'] . ' per sumber per hari. Artikel yang sudah masuk tidak dipengaruhi.',
            ]],
            'selesai_pada' => now(),
        ])->save();

        $sumber->forceFill(['terakhir_sinkron_at' => now()])->save();

        return $batch->refresh();
    }

    /**
     * Kuota harian untuk jalur otomatis (dipakai --dry-run dan banner UI).
     *
     * @return array{batas:int,terpakai:int,terpakai_silang:int,sisa:int,habis:bool,pesan:?string,awal_hari:string,akhir_hari:string,awal_wib:string,sumber:string}
     */
    public function laporanKuota(BeritaSumber $sumber): array
    {
        return $this->kuota->laporan($sumber);
    }

    /** Pesan penghentian kuota pada run terakhir (null bila tidak terpotong). */
    public function pesanKuotaTerakhir(): ?string
    {
        return $this->pesanKuota;
    }

    /**
     * Mapping efekti: RSS memakai mapping bawaan bila admin tidak mengisinya.
     *
     * @return array<string,mixed>|null
     */
    private function mappingEfektif(BeritaSumber $sumber): ?array
    {
        $kustom = [];
        foreach ((array) ($sumber->mapping ?? []) as $kunci => $nilai) {
            if ($nilai !== null && $nilai !== '' && $nilai !== []) {
                $kustom[$kunci] = $nilai;
            }
        }

        if ($sumber->jenis !== BeritaSumber::JENIS_RSS) {
            return $kustom === [] ? null : $kustom;
        }

        return array_merge(FetcherSumberRss::MAPPING_BAWAAN, $kustom);
    }

    private function punyaKategoriSumber(BeritaSumber $sumber): bool
    {
        if (trim((string) ($sumber->kategori_id ?? '')) !== '') {
            return true;
        }

        foreach ((array) ($sumber->mapping_kategori ?? []) as $nilai) {
            if (is_string($nilai) && trim($nilai) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Plafon jumlah item yang boleh dijadwalkan rewrite AI otomatis dalam
     * satu run. Dibaca dari pengaturan agar operator bisa menurunkannya;
     * nilai tidak valid selalu jatuh ke bawaan aman.
     */
    private function maksRewriteOtomatis(): int
    {
        try {
            $nilai = (int) PengaturanSitus::ambil(self::KUNCI_MAKS_REWRITE, (string) self::MAKS_REWRITE_BAWAAN);
        } catch (Throwable) {
            return self::MAKS_REWRITE_BAWAAN;
        }

        if ($nilai < 1) {
            return self::MAKS_REWRITE_BAWAAN;
        }

        return min(self::MAKS_REWRITE_ABS, $nilai);
    }

    /**
     * Jadwalkan rewrite AI hanya untuk item yang lolos batas aman service.
     * Kegagalan di sini tidak boleh menggagalkan sinkronisasi. Keputusan per
     * item dikembalikan agar bisa dicatat di log batch (tidak ada skip
     * tanpa alasan).
     *
     * @param  array<string,string>  $kandidat  item_id => isi_asli
     * @return array{jumlah:int,pesan:?string,per_item:array<string,array{rewrite:string,alasan:?string}>,batch_id:?string,dipotong?:int,maks?:int}
     */
    private function jadwalkanRewriteItem(BeritaSumber $sumber, string $penulisId, array $kandidat, ?BeritaSinkronBatch $batch = null): array
    {
        $maksRewrite = $this->maksRewriteOtomatis();

        $perItem = [];
        foreach (array_keys($kandidat) as $id) {
            $perItem[(string) $id] = ['rewrite' => 'nonaktif', 'alasan' => null];
        }

        // §25.1 keputusan (3): alur harian terjadwal tidak memakai rewrite AI
        // sama sekali, sehingga tidak ada job dan tidak ada panggilan berbayar.
        if ($batch !== null && $batch->dipicuOlehOtomatis()) {
            return [
                'jumlah' => 0,
                'pesan' => 'Rewrite AI dilewati pada run terjadwal (keputusan §25.1: 0 panggilan berbayar).',
                'per_item' => $this->statusSemua($perItem, 'dilewati', 'Run terjadwal tidak memakai rewrite AI.'),
                'batch_id' => null,
                'maks' => $maksRewrite,
            ];
        }

        if (!$sumber->auto_rewrite) {
            return [
                'jumlah' => 0,
                'pesan' => null,
                'per_item' => $this->statusSemua($perItem, 'nonaktif', 'Auto rewrite sumber ini dimatikan.'),
                'batch_id' => null,
            ];
        }

        if ((string) PengaturanSitus::ambil('integrasi_berita_aktif', '0') !== '1') {
            $alasan = 'Integrasi berita global sedang nonaktif.';

            return [
                'jumlah' => 0,
                'pesan' => 'Rewrite otomatis dilewati karena ' . lcfirst($alasan),
                'per_item' => $this->statusSemua($perItem, 'nonaktif', $alasan),
                'batch_id' => null,
            ];
        }

        if ((string) PengaturanSitus::ambil('integrasi_berita_auto_rewrite', '1') !== '1') {
            $alasan = 'Sakelar global rewrite AI sedang dimatikan.';

            return [
                'jumlah' => 0,
                'pesan' => 'Rewrite otomatis dilewati karena ' . lcfirst($alasan),
                'per_item' => $this->statusSemua($perItem, 'nonaktif', $alasan),
                'batch_id' => null,
            ];
        }

        if ($kandidat === []) {
            return [
                'jumlah' => 0,
                'pesan' => 'Tidak ada item baru yang perlu ditulis ulang.',
                'per_item' => $perItem,
                'batch_id' => null,
            ];
        }

        $layak = [];
        $dilewatiPanjang = 0;
        $dilewatiPendek = 0;

        foreach ($kandidat as $id => $isi) {
            $kunci = (string) $id;
            $panjang = mb_strlen(strip_tags($isi));

            if ($panjang < 100) {
                $dilewatiPendek++;
                $perItem[$kunci] = [
                    'rewrite' => 'dilewati',
                    'alasan' => 'Konten kurang dari 100 karakter setelah pembersihan.',
                ];
                continue;
            }

            if ($panjang > 8000) {
                $dilewatiPanjang++;
                $perItem[$kunci] = [
                    'rewrite' => 'dilewati',
                    'alasan' => 'Konten lebih dari 8.000 karakter.',
                ];
                continue;
            }

            if ($this->mengandungTagTerlarang($isi)) {
                $dilewatiPanjang++;
                $perItem[$kunci] = [
                    'rewrite' => 'dilewati',
                    'alasan' => 'Konten mengandung media interaktif (iframe/video/form).',
                ];
                continue;
            }

            $layak[] = $kunci;
        }

        if ($layak === []) {
            $alasan = [];
            if ($dilewatiPendek > 0) {
                $alasan[] = "{$dilewatiPendek} item terlalu pendek (< 100 karakter) setelah pembersihan";
            }
            if ($dilewatiPanjang > 0) {
                $alasan[] = "{$dilewatiPanjang} item terlalu panjang atau berisi media interaktif";
            }

            return [
                'jumlah' => 0,
                'pesan' => 'Semua item baru dilewati dari rewrite AI (' . implode('; ', $alasan) . ').',
                'per_item' => $perItem,
                'batch_id' => null,
            ];
        }

        // PRD §20: plafon biaya per run. Jadwal rewrite otomatis tidak boleh
        // melebihi `integrasi_berita_auto_rewrite_maks` (bawaan 3), agar cron
        // berulang tidak memicu tagihan OpenRouter tanpa kendali.
        $dijadwalkan = array_slice($layak, 0, $maksRewrite);
        foreach ($layak as $id) {
            if (!in_array($id, $dijadwalkan, true)) {
                $perItem[$id] = [
                    'rewrite' => 'dilewati',
                    'alasan' => 'Melebihi plafon ' . $maksRewrite . ' rewrite AI otomatis per run.',
                ];
            }
        }

        try {
            $batch = TulisUlangItemSinkron::create([
                'pengguna_id' => $penulisId !== '' ? $penulisId : null,
                'sumber_id' => (string) $sumber->id,
                'asal' => TulisUlangItemSinkron::ASAL_SINKRON_TAMPUNG,
                'gaya_bahasa' => $sumber->gaya_isi ?: ($sumber->gaya_bahasa ?: BeritaGeneratorService::GAYA_BAHASA_BAWAAN),
                'gaya_judul' => $sumber->gaya_judul ?: ($sumber->gaya_bahasa ?: BeritaGeneratorService::GAYA_BAHASA_BAWAAN),
                'gaya_isi' => $sumber->gaya_isi ?: ($sumber->gaya_bahasa ?: BeritaGeneratorService::GAYA_BAHASA_BAWAAN),
                'model' => $sumber->model_ai,
                'status' => TulisUlangItemSinkron::STATUS_MENUNGGU,
                'total' => count($dijadwalkan),
                'item_ids' => $dijadwalkan,
            ]);

            // Status item ditulis SEBELUM job dikirim (job dijalankan pemanggil
            // setelah status tersimpan) supaya antrean sinkron tidak tertimpa
            // kembali menjadi 'dijadwalkan' setelah job selesai.
            foreach ($dijadwalkan as $id) {
                $perItem[$id] = ['rewrite' => 'dijadwalkan', 'alasan' => null];
            }

            $pesan = null;
            if ($dilewatiPendek > 0 || $dilewatiPanjang > 0) {
                $bagian = [];
                if ($dilewatiPendek > 0) {
                    $bagian[] = "{$dilewatiPendek} terlalu pendek (< 100 karakter)";
                }
                if ($dilewatiPanjang > 0) {
                    $bagian[] = "{$dilewatiPanjang} terlalu panjang/bermedia interaktif";
                }
                $pesan = implode('; ', $bagian) . ' dilewati dari rewrite AI.';
            }

            $dipotong = max(0, count($layak) - count($dijadwalkan));

            return [
                'jumlah' => count($dijadwalkan),
                'pesan' => $pesan,
                'per_item' => $perItem,
                'batch_id' => (string) $batch->id,
                'dipotong' => $dipotong,
                'maks' => $maksRewrite,
            ];
        } catch (Throwable $e) {
            report($e);

            foreach ($dijadwalkan as $id) {
                $perItem[$id] = ['rewrite' => 'gagal', 'alasan' => 'Batch rewrite AI gagal dibuat.'];
            }

            return [
                'jumlah' => 0,
                'pesan' => 'Batch rewrite AI gagal dibuat; item tetap tersimpan di penampungan.',
                'per_item' => $perItem,
                'batch_id' => null,
            ];
        }
    }

    /**
     * @param  array<string,array{rewrite:string,alasan:?string}>  $perItem
     * @return array<string,array{rewrite:string,alasan:?string}>
     */
    private function statusSemua(array $perItem, string $status, ?string $alasan): array
    {
        foreach ($perItem as $id => $_) {
            $perItem[$id] = ['rewrite' => $status, 'alasan' => $alasan];
        }

        return $perItem;
    }

    /**
     * Simpan keputusan rewrite ke baris item dan tempelkan ke entri log.
     *
     * @param  array<int,array<string,mixed>>  $log
     * @param  array<string,array{rewrite:string,alasan:?string}>  $perItem
     * @return array<int,array<string,mixed>>
     */
    private function terapkanStatusRewrite(array $log, array $perItem): array
    {
        foreach ($perItem as $id => $status) {
            try {
                BeritaSinkronItem::query()->whereKey($id)->update([
                    'status_rewrite' => $status['rewrite'],
                    'alasan_rewrite' => $status['alasan'],
                    'diperbarui_pada' => now(),
                ]);
            } catch (Throwable $e) {
                report($e);
            }
        }

        foreach ($log as &$entri) {
            if (($entri['status'] ?? '') !== 'tampung') {
                continue;
            }

            $id = (string) ($entri['item_id'] ?? '');
            if ($id === '' || !isset($perItem[$id])) {
                continue;
            }

            $entri['rewrite'] = $perItem[$id]['rewrite'];
            $entri['alasan_rewrite'] = $perItem[$id]['alasan'];
        }
        unset($entri);

        return $log;
    }

    /**
     * Promosikan item yang TIDAK menunggu rewrite AI bila sumber memakai mode
     * otomatis. Item berstatus `dijadwalkan` dipromosikan oleh job rewrite
     * setelah naskah selesai ditulis ulang (berhasil maupun gagal).
     *
     * @param  array<string,string>  $itemBaru
     * @param  array<string,array{rewrite:string,alasan:?string}>  $perItem
     * @param  array<int,array<string,mixed>>  $log
     * @return array<int,array<string,mixed>>
     */
    private function promosikanOtomatisItem(
        BeritaSumber $sumber,
        array $itemBaru,
        array $perItem,
        array $log
    ): array {
        if (! $sumber->promosiOtomatisAktif() || $itemBaru === []) {
            return $log;
        }

        foreach (array_keys($itemBaru) as $id) {
            if (($perItem[$id]['rewrite'] ?? 'nonaktif') === 'dijadwalkan') {
                continue;
            }

            $item = BeritaSinkronItem::find($id);
            if ($item === null || $item->status !== BeritaSinkronItem::STATUS_MENUNGGU) {
                continue;
            }

            try {
                $berita = $this->promosi->promosikanOtomatis($item);

                if ($berita !== null) {
                    $log = $this->tandaiLogItem($log, (string) $id, [
                        'publikasi' => (string) $sumber->auto_publish,
                        'media_berita_id' => (string) $berita->id,
                        'jadwal_publikasi' => $berita->jadwal_publikasi_pada?->toIso8601String(),
                    ]);
                }
            } catch (PromosiBeritaException $e) {
                $log = $this->tandaiLogItem($log, (string) $id, [
                    'publikasi' => (string) $sumber->auto_publish,
                    'catatan' => $e->getMessage(),
                ]);
            } catch (Throwable $e) {
                report($e);
                $log = $this->tandaiLogItem($log, (string) $id, [
                    'publikasi' => (string) $sumber->auto_publish,
                    'catatan' => 'Promosi otomatis gagal karena kesalahan internal.',
                ]);
            }
        }

        return $log;
    }

    /**
     * @param  array<int,array<string,mixed>>  $log
     * @param  array<string,mixed>  $nilai
     * @return array<int,array<string,mixed>>
     */
    private function tandaiLogItem(array $log, string $itemId, array $nilai): array
    {
        foreach ($log as &$entri) {
            if (($entri['status'] ?? '') !== 'tampung' || (string) ($entri['item_id'] ?? '') !== $itemId) {
                continue;
            }

            $entri = array_merge($entri, $nilai);
        }
        unset($entri);

        return $log;
    }

    /**
     * Ringkasan Langkah 1 (keyword) untuk panel read-only di UI (V25).
     *
     * @param  array<int,array<string,mixed>>  $daftar
     * @param  array<int,array<string,mixed>>  $parents
     * @return array<string,mixed>
     */
    private function ringkasanKeyword(array $daftar, array $parents = []): array
    {
        $peta = [];

        // Semua keyword yang benar-benar diambil pada Langkah 1, termasuk yang
        // kandidatnya nol, agar operator melihat id sebelum news ditarik.
        foreach ($parents as $parent) {
            $id = trim((string) ($parent['id'] ?? ''));

            if ($id === '') {
                continue;
            }

            $peta[$id] = [
                'id' => $id,
                'label' => (string) ($parent['label'] ?? ''),
                'category' => (string) ($parent['category'] ?? ''),
                'last_grabbed_at' => $parent['last_grabbed_at'] ?? null,
                'jumlah_kandidat' => 0,
            ];
        }

        foreach ($daftar as $item) {
            $parent = $item['__parent'] ?? null;

            if (!is_array($parent)) {
                continue;
            }

            $id = trim((string) ($parent['id'] ?? ''));
            if ($id === '') {
                continue;
            }

            if (!isset($peta[$id])) {
                $peta[$id] = [
                    'id' => $id,
                    'label' => (string) ($parent['label'] ?? ''),
                    'category' => (string) ($parent['category'] ?? ''),
                    'last_grabbed_at' => $parent['last_grabbed_at'] ?? null,
                    'jumlah_kandidat' => 0,
                ];
            }

            $peta[$id]['jumlah_kandidat']++;
        }

        return [
            'judul' => 'Langkah 1 — Keyword',
            'status' => 'keyword',
            'keywords' => array_values($peta),
        ];
    }

    /**
     * Kolom caption di media_berita hanya ditulis bila benar-benar tersedia,
     * agar tidak mengarang skema atau menimpa kolom bermakna lain.
     */
    private function adaKolomCaption(): bool
    {
        try {
            return Schema::hasColumn('media_berita', self::KOLOM_CAPTION);
        } catch (Throwable) {
            return false;
        }
    }

    private function mengandungTagTerlarang(string $html): bool
    {
        foreach (self::TAG_TERLARANG as $tag) {
            if (preg_match('~<' . $tag . '\b~i', $html)) {
                return true;
            }
        }

        return false;
    }

    private function statusSumber(int $ditampung, int $invalid, int $gagal): string
    {
        if ($gagal > 0) {
            return BeritaSumber::STATUS_SEBAGIAN;
        }

        if ($invalid > 0 && $ditampung === 0) {
            return BeritaSumber::STATUS_SEBAGIAN;
        }

        return BeritaSumber::STATUS_OK;
    }
}