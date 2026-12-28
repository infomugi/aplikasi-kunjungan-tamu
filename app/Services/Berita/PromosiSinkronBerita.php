<?php

namespace App\Services\Berita;

use App\Exceptions\PromosiBeritaException;
use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\KategoriBerita;
use App\Models\Content\RiwayatTulisUlangBerita;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Memindahkan item dari tabel penampungan ke `media_berita` (Fase 4).
 *
 * Invarian:
 * - Promosi bersifat idempoten: satu item hanya menghasilkan satu baris berita.
 * - Kategori ditegakkan di sini (bukan saat penampungan). Tidak pernah membuat
 *   kategori baru.
 * - Naskah final = hasil rewrite bila berhasil, selain itu naskah asli.
 * - Riwayat `riwayat_tulis_ulang_berita` ditulis saat promosi (sumber
 *   `Sinkron API`, sebelum = naskah asli, sesudah = naskah final) hanya bila
 *   item benar-benar punya hasil rewrite.
 * - Transisi terbit tetap melalui PublikasiBerita (anti publish-ganda).
 */
class PromosiSinkronBerita
{
    /** Kunci pengaturan kategori fallback (kontrak §17.5, mis. "Berita Utama"). */
    public const KUNCI_KATEGORI_CADANGAN = 'integrasi_berita_kategori_fallback';

    /** Kategori fallback bawaan "Berita Utama" (kontrak §17.5). */
    public const KATEGORI_CADANGAN_BAWAAN = 'a2f17cc7-7775-4d5c-a7dd-e4d95fe2bf30';

    public const SUMBER_RIWAYAT = 'Sinkron API';

    public function __construct(
        private readonly KontenBeritaService $konten,
        private readonly PublikasiBerita $publikasi,
        private readonly KuotaHarianBerita $kuota,
    ) {}

    /**
     * @param  bool  $kirimBroadcast  Kirim broadcast WhatsApp bila sumber
     *                                memakainya. Aksi massal menembaknya false
     *                                agar satu request tidak mengirim banyak
     *                                broadcast sekaligus (§26.2c, temuan F-5).
     *
     * @throws PromosiBeritaException
     */
    public function terima(BeritaSinkronItem $item, bool $publish = false, ?string $kategoriId = null, ?Pengguna $pengguna = null, bool $kirimBroadcast = true): Berita
    {
        $kategori = $this->tentukanKategori($item, $kategoriId);
        $penulisId = $this->tentukanPenulis($item, $pengguna);

        $berita = DB::transaction(function () use ($item, $publish, $kategori, $penulisId, $pengguna): Berita {
            /** @var BeritaSinkronItem $item */
            $item = BeritaSinkronItem::query()->lockForUpdate()->findOrFail($item->id);

            if ($item->sudahDipromosikan()) {
                $ada = Berita::withTrashed()->find($item->media_berita_id);
                if ($ada !== null) {
                    return $ada;
                }
            }

            // Item lama/legacy yang sudah pernah diimpor sebelum Fase 4.
            $sudahAda = Berita::withTrashed()->where('kunci_sumber', $item->kunci_sumber)->first();
            if ($sudahAda !== null) {
                $this->tautkanItem($item, $sudahAda, $publish);

                return $sudahAda;
            }

            $judul = mb_substr(trim($item->judul_tampil), 0, 255);
            if ($judul === '') {
                throw new PromosiBeritaException('Judul artikel kosong sehingga tidak dapat dipromosikan.');
            }

            // F-8 (§26.2a): blok boilerplate/sisa markdown yang masih menempel
            // pada naskah — asli maupun hasil rewrite — dibuang sebelum masuk
            // Berita. Sanitasi saja tidak membuang blok tersebut. Gagal-clean
            // (hasil kosong) tidak pernah menghapus isi: naskah asli dipakai.
            $mentah = (string) $item->isi_tampil;
            $bersih = trim((string) ($this->konten->bersihkanBoilerplate($mentah)['html'] ?? ''));
            $isiFinal = $this->konten->sanitasiKonten($bersih !== '' ? $bersih : $mentah, true);

            $gambar = trim((string) ($item->image_url ?? ''));
            $catatanGambar = null;
            if ($gambar !== '' && mb_strlen($gambar) > 255) {
                // Kolom media_berita.gambar_utama = 255; URL panjang dikosongkan
                // saat promosi dan dicatat pada log batch (addendum 16.5).
                $catatanGambar = 'URL gambar '.mb_strlen($gambar).' karakter melebihi batas 255; gambar tidak dipindahkan.';
                $gambar = '';
            }

            $caption = trim((string) ($item->caption_gambar ?? ''));
            $ringkasan = trim((string) ($item->ringkasan ?? ''));
            if ($ringkasan === '') {
                $ringkasan = mb_substr($this->konten->normalisasiTeks(strip_tags($isiFinal)), 0, 500);
            }

            $berita = Berita::create([
                'id' => (string) Str::uuid(),
                'kategori_id' => $kategori,
                'penulis_id' => $penulisId,
                'judul' => $judul,
                'slug' => $this->konten->buatSlugUnik($judul),
                'ringkasan' => $ringkasan,
                'isi_konten' => $isiFinal,
                'gambar_utama' => $gambar,
                'keterangan_gambar' => ($gambar !== '' && $caption !== '') ? mb_substr($caption, 0, 255) : null,
                'status_publikasi' => 'draft',
                'jumlah_dilihat' => 0,
                'tanggal_publikasi' => $item->tanggal_sumber,
                'wilayah' => $item->wilayah,
                'tag' => is_array($item->tag) && $item->tag !== [] ? $item->tag : null,
                'mode_galeri' => 'slide',
                'sumber_media' => mb_substr((string) ($item->sumber_nama ?? ''), 0, 100) ?: null,
                'nama_penerbit' => $item->nama_penerbit !== null && trim((string) $item->nama_penerbit) !== ''
                    ? mb_substr((string) $item->nama_penerbit, 0, 100)
                    : null,
                'url_sumber' => $item->url_sumber !== null ? mb_substr((string) $item->url_sumber, 0, 500) : null,
                'kunci_sumber' => $item->kunci_sumber,
                'sentimen' => $item->sentimen,
                'skor_sentimen' => $item->skor_sentimen !== null ? max(0.0, min(1.0, (float) $item->skor_sentimen)) : null,
                'berita_sumber_id' => $item->berita_sumber_id,
            ]);

            $this->catatRiwayat($item, $berita, $pengguna);
            $this->tautkanItem($item, $berita, $publish);

            if ($catatanGambar !== null) {
                $this->catatLogBatch($item, $catatanGambar);
            }

            return $berita;
        });

        if ($publish && ! $this->sudahTerbit($berita)) {
            $sumber = $item->sumber;
            // §26.2c: permintaan pemanggil (aksi massal) menyaring broadcast
            // sumber — satu request tidak boleh mengirim banyak broadcast.
            $siarkan = $kirimBroadcast
                && $sumber instanceof BeritaSumber
                && (bool) $sumber->publish_broadcast;

            // Provenance mengikuti pemantik: hasil scheduler dicatat `cron`,
            // hasil tarikan API/aksi editor dicatat `api` (bukan `manual`,
            // yang dikhususkan untuk terbit lewat UI admin).
            $asal = $this->dipicuOlehCron($item)
                ? BeritaSumber::SUMBER_PUBLIKASI_CRON
                : BeritaSumber::SUMBER_PUBLIKASI_API;

            if ($this->publikasi->terbitkan($berita, $asal, $siarkan)) {
                BeritaSinkronItem::query()->whereKey($item->id)->update([
                    'status' => BeritaSinkronItem::STATUS_TERBIT,
                    'dipublikasikan_pada' => now(),
                    'diperbarui_pada' => now(),
                ]);
            }
        }

        return $berita->refresh();
    }

    /**
     * §25.3.4 — tandai artikel draft hasil alur otomatis dengan pemantiknya
     * (`sumber_publikasi = cron`) tanpa menyentuh penanda publikasi. Draft dari
     * jalur manual/editor dibiarkan kosong seperti sebelumnya.
     */
    public function tandaiPemantikOtomatis(Berita $berita, BeritaSinkronItem $item): void
    {
        if (! $this->dipicuOlehCron($item)) {
            return;
        }

        try {
            $berita->forceFill(['sumber_publikasi' => BeritaSumber::SUMBER_PUBLIKASI_CRON])->save();
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Apakah item ini lahir dari run scheduler (bukan tombol editor). */
    public function dipicuOlehCron(BeritaSinkronItem $item): bool
    {
        try {
            return (bool) $item->batch?->dipicuOlehOtomatis();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Pindahkan item secara otomatis sesuai mode `auto_publish` sumber.
     * Mengembalikan null bila sumber tidak meminta promosi otomatis.
     */
    public function promosikanOtomatis(BeritaSinkronItem $item, ?Pengguna $pengguna = null): ?Berita
    {
        $sumber = $item->sumber;

        if (! $sumber instanceof BeritaSumber || ! $sumber->promosiOtomatisAktif()) {
            return null;
        }

        // PRD §19: sakelar global adalah otoritas tunggal. Saat `aktif=0`,
        // tidak ada item yang berpindah tanpa tinjauan editor — apa pun mode
        // per sumber. Mencegah nilai warisan pra-Fase-4 menerbitkan artikel.
        if (! $this->autoPublishGlobalAktif()) {
            return null;
        }

        if ($item->status !== BeritaSinkronItem::STATUS_MENUNGGU || $item->sudahDipromosikan()) {
            return null;
        }

        $mode = (string) $sumber->auto_publish;
        $dariCron = $this->dipicuOlehCron($item);

        // §25.2/§25.3.3 — penjaga kedua. intake sudah dibatasi di
        // SinkronkanBeritaSumber (0 baris item baru saat kuota habis), tetapi item
        // sisa run manual yang tertinggal tidak boleh ikut terpromosikan oleh run
        // terjadwal setelah batas harian tercapai. Item tetap menunggu keputusan
        // editor; tanpa dicatat berulang agar log batch tidak membesar tiap menit.
        if ($dariCron && $this->kuota->habis($sumber)) {
            return null;
        }

        // `tidak` (dan nilai di luar daftar) tidak boleh memindahkan item sama
        // sekali: tetap menunggu keputusan editor di penampungan.
        if ($mode === BeritaSumber::PUBLISH_TIDAK || ! in_array($mode, [
            BeritaSumber::PUBLISH_DRAFT,
            BeritaSumber::PUBLISH_LANGSUNG,
            BeritaSumber::PUBLISH_TERJADWAL,
        ], true)) {
            return null;
        }

        // §25.1/§25.3.4 — hasil alur harian (run scheduler) WAJIB draft: mode
        // `langsung`/`terjadwal` tidak menayangkan dan tidak menjadwalkan apa
        // pun di jalur cron. Editor tetap yang memutuskan terbit.
        if ($dariCron && $mode !== BeritaSumber::PUBLISH_DRAFT) {
            $berita = $this->terima($item, false, null, $pengguna);
            $this->tandaiPemantikOtomatis($berita, $item);

            if ($this->kuota->habis($sumber)) {
                $this->catatLogBatch($item, (string) ($this->kuota->laporan($sumber)['pesan'] ?? 'Kuota harian tercapai.'));
            }

            return $berita;
        }

        if ($mode === BeritaSumber::PUBLISH_DRAFT) {
            $berita = $this->terima($item, false, null, $pengguna);

            if ($dariCron) {
                $this->tandaiPemantikOtomatis($berita, $item);
            }

            return $berita;
        }

        if ($mode === BeritaSumber::PUBLISH_TERJADWAL) {
            $berita = $this->terima($item, false, null, $pengguna);
            $this->publikasi->jadwalkan($berita, $sumber);

            return $berita;
        }

        // Mode langsung: hanya di jalur ini item boleh langsung tayang, dan
        // transisinya tetap lewat PublikasiBerita (sumber_publikasi = api).
        return $this->terima($item, true, null, $pengguna);
    }

    /**
     * @throws PromosiBeritaException
     */
    public function tolak(BeritaSinkronItem $item): void
    {
        DB::transaction(function () use ($item): void {
            /** @var BeritaSinkronItem $item */
            $item = BeritaSinkronItem::query()->lockForUpdate()->findOrFail($item->id);

            if ($item->sudahDipromosikan()) {
                throw new PromosiBeritaException('Item sudah dipromosikan ke Berita sehingga tidak dapat ditolak.');
            }

            $item->forceFill([
                'status' => BeritaSinkronItem::STATUS_DITOLAK,
                'diperbarui_pada' => now(),
            ])->save();
        });
    }

    /** Kategori efektif: pilihan editor → item → sumber → pengaturan cadangan. */
    public function tentukanKategori(BeritaSinkronItem $item, ?string $kategoriId = null): string
    {
        $kandidat = [
            trim((string) $kategoriId),
            trim((string) ($item->kategori_id ?? '')),
            trim((string) ($item->sumber?->kategori_id ?? '')),
            $this->kategoriCadangan(),
        ];

        foreach ($kandidat as $id) {
            if ($id === '') {
                continue;
            }

            if (KategoriBerita::query()->whereKey($id)->exists()) {
                return $id;
            }
        }

        throw new PromosiBeritaException(
            'Kategori berita belum dipilih untuk item ini. Pilih kategori terlebih dahulu sebelum memasukkan ke Berita.'
        );
    }

    /**
     * Kategori fallback: baris pengaturan bila ada (boleh dikosongkan untuk
     * menonaktifkan), selain itu bawaan "Berita Utama". Tidak pernah membuat
     * kategori baru — uuid tetap divalidasi keberadaannya oleh pemanggil.
     */
    private function kategoriCadangan(): string
    {
        try {
            return trim((string) PengaturanSitus::ambil(self::KUNCI_KATEGORI_CADANGAN, self::KATEGORI_CADANGAN_BAWAAN));
        } catch (Throwable) {
            return '';
        }
    }

    private function tentukanPenulis(BeritaSinkronItem $item, ?Pengguna $pengguna): string
    {
        $kandidat = [
            trim((string) ($item->sumber?->penulis_id ?? '')),
            trim((string) ($item->batch?->pengguna_id ?? '')),
            trim((string) ($pengguna?->id ?? '')),
            trim((string) Pengguna::query()->orderBy('dibuat_pada')->value('id')),
        ];

        foreach ($kandidat as $id) {
            if ($id !== '') {
                return $id;
            }
        }

        throw new PromosiBeritaException('Penulis default belum tersedia di database sehingga promosi dibatalkan.');
    }

    private function tautkanItem(BeritaSinkronItem $item, Berita $berita, bool $publish): void
    {
        $terbit = $publish && $this->sudahTerbit($berita);

        $item->forceFill([
            'status' => $terbit ? BeritaSinkronItem::STATUS_TERBIT : BeritaSinkronItem::STATUS_DRAFT,
            'media_berita_id' => (string) $berita->id,
            'dipromosikan_pada' => $item->dipromosikan_pada ?? now(),
            'dipublikasikan_pada' => $terbit ? ($item->dipublikasikan_pada ?? now()) : $item->dipublikasikan_pada,
            'diperbarui_pada' => now(),
        ])->save();
    }

    private function catatRiwayat(BeritaSinkronItem $item, Berita $berita, ?Pengguna $pengguna): void
    {
        if (! $item->rewriteBerhasil()) {
            // Tanpa rewrite, sebelum dan sesudah identik — tidak perlu baris riwayat.
            return;
        }

        try {
            RiwayatTulisUlangBerita::create([
                'berita_id' => (string) $berita->id,
                'batch_id' => $item->berita_sinkron_batch_id,
                'sumber' => self::SUMBER_RIWAYAT,
                'pengguna_id' => $pengguna?->id ?? ($item->batch?->pengguna_id ?: null),
                'gaya_bahasa' => null,
                'model' => null,
                'status' => RiwayatTulisUlangBerita::STATUS_BERHASIL,
                'pesan' => 'Naskah ditulis ulang di tab Penampungan sebelum dipromosikan.',
                'durasi' => 0,
                'sebelum' => is_array($item->sebelum_rewrite) && $item->sebelum_rewrite !== []
                    ? $item->sebelum_rewrite
                    : ['judul' => (string) $item->judul_asli, 'isi_konten' => (string) $item->isi_asli],
                'sesudah' => [
                    'judul' => (string) $berita->judul,
                    'isi_konten' => (string) $berita->isi_konten,
                ],
            ]);
        } catch (Throwable $e) {
            // Audit tidak boleh menggagalkan promosi.
            report($e);
        }
    }

    private function catatLogBatch(BeritaSinkronItem $item, string $pesan): void
    {
        try {
            $batch = $item->batch;

            if ($batch === null) {
                return;
            }

            $log = is_array($batch->log) ? $batch->log : [];
            $log[] = [
                'judul' => mb_substr((string) $item->judul_asli, 0, 120),
                'status' => 'info',
                'alasan' => $pesan,
                'item_id' => (string) $item->id,
            ];

            $batch->forceFill(['log' => array_slice($log, -200)])->save();
        } catch (Throwable) {
            // Catatan tambahan tidak wajib berhasil.
        }
    }

    private function sudahTerbit(Berita $berita): bool
    {
        return (string) $berita->status_publikasi === 'published';
    }

    private function autoPublishGlobalAktif(): bool
    {
        try {
            return (string) PengaturanSitus::ambil('integrasi_berita_auto_publish_aktif', '0') === '1';
        } catch (Throwable) {
            return false;
        }
    }
}
