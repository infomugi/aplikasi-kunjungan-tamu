<?php

namespace App\Livewire\Backend\Berita;

use App\Exceptions\PromosiBeritaException;
use App\Exceptions\SumberBeritaException;
use App\Models\Content\BeritaSinkronBatch;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\BeritaSumberKeyword;
use App\Models\Content\KategoriBerita;
use App\Models\Content\TulisUlangItemSinkron;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\Berita\FetcherSumberJson;
use App\Services\Berita\FetcherSumberRss;
use App\Services\Berita\KontenBeritaService;
use App\Services\Berita\KuotaHarianBerita;
use App\Services\Berita\PenyaringJejakMedia;
use App\Services\Berita\PresetSumber;
use App\Services\Berita\PromosiSinkronBerita;
use App\Services\Berita\SinkronkanBeritaSumber;
use App\Services\BeritaGeneratorService;
use App\Services\OpenRouterService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.admin')]
#[Title('Integrasi Berita')]
class BeritaIntegrasi extends Component
{
    /**
     * Batas server-side jumlah item penampungan per aksi massal (§26.2c, F-5).
     * Choice-box di UI boleh mengirim lebih, tetapi hanya sekian item pertama
     * yang diproses agar satu request tidak memicu publish/broadcast tak terbatas.
     */
    public const MAKS_PROMOSI_TERPILIH = 10;

    /**
     * Batas keras jumlah id yang boleh dikirim client untuk satu aksi massal
     * (sama dengan limit "pilih semua" di §26.2c). Di atas nilai ini permintaan
     * ditolak sebelum menyentuh database — clamping saja tidak cukup sebagai
     * validasi masukan.
     */
    public const MAKS_PILIHAN_ITEM = 50;

    /**
     * Bawaan plafon harian kumulatif item yang boleh ditulis ulang dari
     * halaman ini (FR-21 D1 §30.1). Nilai resminya dibaca dari pengaturan
     * situs `integrasi_berita_rewrite_maks_per_hari` supaya owner bisa
     * mengubahnya tanpa menyentuh kode (FR-21 D-9). Tidak ada migrasi:
     * kunci disimpan pada tabel pengaturan yang sudah ada.
     */
    public const MAKS_REWRITE_PER_HARI_BAWAAN = 100;

    /** Kunci pengaturan situs: plafon harian rewrite dari halaman ini (FR-21 D-9). */
    public const KUNCI_REWRITE_MAKS_PER_HARI = 'integrasi_berita_rewrite_maks_per_hari';

    /** Plafon panjang prompt kustom agar satu panggilan AI tidak membengkak. */
    public const MAKS_KARAKTER_PROMPT = 6000;

    public const MAKS_KARAKTER_DAFTAR_MEDIA = 2000;

    /** Batas istilah nama media/domain yang disaring per item. */
    public const MAKS_ISTILAH_MEDIA = 60;

    /** Batas bawah/atas yang diterima untuk plafon harian (kolom UI). */
    public const MAKS_REWRITE_PER_HARI_MIN = 1;

    public const MAKS_REWRITE_PER_HARI_MAKS = 1000;

    public string $tabAktif = 'sumber';

    public bool $formTerbuka = false;

    /**
     * Sumber yang menunggu konfirmasi kedua sebelum dihapus (§26.2b, temuan F-1).
     * `berita_sinkron_item` dan `berita_sumber_keyword` bertaut ON DELETE CASCADE,
     * jadi selama skema tidak diubah pengamanannya harus ditegakkan di sini.
     */
    public ?string $hapusMenungguId = null;

    /** Ringkasan dampak hapus untuk banner konfirmasi: nama, jumlah item, keyword. */
    public array $hapusDampak = [];

    public ?string $editId = null;

    public string $nama = '';

    public string $jenis = 'json';

    public string $endpoint = '';

    public string $baseUrl = '';

    public string $mode = 'list';

    public string $parentPath = '';

    public string $parentItemsPath = 'items';

    public string $detailPath = '';

    public string $parentQueryJson = '';

    public string $detailQueryJson = '';

    public string $modeBulan = 'berjalan';

    public string $bulanTetap = '';

    public string $batasKeyword = '5';

    public string $maksHalamanPerKeyword = '1';

    public bool $bulanSumberHalaman = true;

    public bool $bersihkanBoilerplate = true;

    public string $metode = 'GET';

    public string $auth_tipe = 'none';

    public string $auth_nama = '';

    public string $apiKeyBaru = '';

    public string $headersJson = '';

    public string $itemsPath = '';

    public string $pageParam = '';

    public string $perPageParam = '';

    public string $nilaiPerPage = '';

    public string $startPage = '1';

    public string $maxPage = '1';

    public string $mappingJudul = 'title';

    public string $mappingSlug = 'id';

    public string $mappingIsi = 'content';

    public string $mappingIsiAlternatif = '';

    public string $mappingRingkasan = 'excerpt';

    public string $mappingTanggal = 'published_at';

    public string $mappingGambar = 'thumbnail';

    public string $mappingGambarCredit = '';

    public string $mappingUrl = 'url';

    public string $mappingSumberId = 'id';

    public string $mappingKategori = '';

    public string $mappingWilayah = '';

    public string $mappingTag = '';

    public string $mappingSentimen = '';

    public string $mappingSkorSentimen = '';

    public string $mappingNamaPenerbit = '';

    public string $mappingSumberMedia = '';

    public string $mappingKategoriJson = '';

    public string $kategoriId = '';

    public string $wilayah = '';

    public string $penulisId = '';

    public string $namaPenerbit = '';

    public string $batasPerRun = '10';

    /** FR-19.5 §25.2 — batas item yang dipromosikan otomatis per hari WIB (1–100). */
    public string $maksPerHari = '10';

    public string $maksHalaman = '1';

    public string $formatTanggal = '';

    public bool $urlArtikelDedup = true;

    public bool $aktif = true;

    public bool $sinkronOtomatis = false;

    public string $intervalMenit = '60';

    public bool $autoRewrite = false;

    public string $modelAi = '';

    public string $gayaBahasa = 'jurnalistik';

    public ?string $detailBatchId = null;

    public bool $integrasiAktif = false;

    public string $intervalGlobal = '60';

    public string $batasGlobal = '10';

    /** Fallback global `integrasi_berita_maks_per_hari` (kolom sumber menang). */
    public string $maksPerHariGlobal = '10';

    public bool $autoRewriteGlobal = true;

    /**
     * PRD §20: plafon biaya item yang boleh dijadwalkan rewrite AI otomatis
     * per run. Bawaan 3 agar cron tidak memicu tagihan tanpa kendali.
     */
    public string $autoRewriteMaks = '3';

    /**
     * FR-21 D-9: plafon harian kumulatif rewrite massal dari halaman ini.
     * Disimpan pada kunci pengaturan situs sehingga owner bisa mengubahnya
     * tanpa menyentuh kode.
     */
    public string $rewriteMaksPerHariGlobal = '100';

    /**
     * Prompt sistem kustom untuk tulis ulang AI. Kosong = pakai bawaan
     * (`BeritaGeneratorService::PROMPT_REWRITE_BAWAAN`). Aturan jejak media dan
     * kontrak token/JSON selalu ditempel setelahnya, apa pun isi kolom ini.
     */
    public string $promptRewrite = '';

    /** Domain/nama media tambahan yang dibuang dari hasil rewrite (per baris). */
    public string $hapusMediaDaftar = '';

    /** Sakelar penyaring jejak media (bawaan aktif). */
    public bool $hapusMediaAktif = true;

    public string $baseUrlGlobal = BeritaSumber::BASE_URL_BAWAAN;

    /** Pengaturan publikasi otomatis per sumber. */
    public string $autoPublish = BeritaSumber::PUBLISH_TIDAK;

    public string $jadwalOffsetMenit = '0';

    public bool $publishBroadcast = false;

    /** Kosong = gaya judul mengikuti gaya isi. */
    public string $gayaJudul = '';

    /** Bawaan global untuk sumber baru + sakelar induk auto-publish. */
    public bool $autoPublishGlobal = false;

    public string $autoPublishDefault = BeritaSumber::PUBLISH_TIDAK;

    public string $jadwalOffsetDefault = '0';

    public bool $publishBroadcastDefault = false;

    /** Kategori fallback promosi item tanpa kategori (kontrak §17.5). */
    public string $kategoriFallback = '';

    // ---- Tab Penampungan (Fase 4) ----

    public string $filterSumberItem = 'Semua';

    public string $filterStatusItem = 'Semua';

    public string $filterBulanItem = '';

    public string $cariItem = '';

    /** @var array<int,string> */
    public array $pilihItem = [];

    public ?string $naskahItemId = null;

    /** Item yang menunggu pemilihan kategori inline sebelum dipromosikan. */
    public ?string $promosiItemId = null;

    /** draft = Masukkan ke Berita, terbit = Publikasikan. */
    public string $promosiMode = 'draft';

    public string $kategoriPromosi = '';

    // ---- FR-21/FR-22: antrean rewrite, model per aksi, kategori massal ----

    /**
     * Model pilihan khusus aksi rewrite dari halaman ini (M1). Kosong berarti
     * mengikuti model sumber, lalu model global — perilaku lama.
     */
    public string $modelAksiRewrite = '';

    /**
     * Opt-in eksplisit model cadangan (M4). Bawaan OFF agar aksi dari halaman
     * ini tidak memicu tagihan 2× tanpa persetujuan operator.
     */
    public bool $izinkanCadanganRewrite = false;

    /** Pratinjau biaya sebelum dispatch; kosong = panel tertutup. */
    public array $konfirmasiRewrite = [];

    /** Batch antrean yang sedang dikendalikan tab ini (null = tidak ada). */
    public ?string $antreanBatchId = null;

    /** Status Jeda antrean dari browser (tidak memproses item baru). */
    public bool $antreanDijeda = false;

    /** Kategori untuk aksi massal "Atur Kategori" (FR-22). */
    public string $kategoriMassal = '';

    public bool $aturKategoriTerbuka = false;

    // ---- FR-18/FR-19: Sinkron & pemilih Keyword ----

    /** Sumber yang daftar keyword-nya sedang ditampilkan di tab Keyword. */
    public ?string $keywordSumberId = null;

    public string $cariKeyword = '';

    /** Filter category distinct pada tab Keyword ("Semua" = tanpa filter). */
    public string $filterKategoriKeyword = 'Semua';

    /** Halaman tabel keyword (25 baris/halaman). */
    public int $halamanKeyword = 1;

    public string $pesanKeywordError = '';

    public string $pesanKeywordInfo = '';

    /**
     * @var array<int,array{id:string,keyword_id:string,label:string,category:string,last_grabbed_at:?string,dipilih:bool,jumlah_berita:?int,cek_pada:?string,kandidat_terakhir:?int,di_penampungan:int}>
     */
    public array $daftarKeywordPilihan = [];

    protected function rules(): array
    {
        return [
            'nama' => 'required|string|max:100',
            'jenis' => 'required|in:json,rss',
            'endpoint' => [
                'required',
                'string',
                'max:500',
                function (string $atribut, mixed $nilai, \Closure $gagal): void {
                    $teks = trim((string) $nilai);

                    if (preg_match('~^https?://~i', $teks) === 1) {
                        if (filter_var($teks, FILTER_VALIDATE_URL) === false || (string) parse_url($teks, PHP_URL_HOST) === '') {
                            $gagal('Endpoint harus URL http/https yang lengkap.');
                        }

                        return;
                    }

                    if (!str_starts_with($teks, '/') || str_starts_with($teks, '//')) {
                        $gagal('Endpoint relatif harus diawali satu "/" (contoh /api/v1/artikel).');
                    }
                },
            ],
            'baseUrl' => 'nullable|url:http,https|max:255',
            'mode' => 'required|in:list,keyword_news',
            'parentPath' => 'nullable|string|max:255',
            'parentItemsPath' => 'nullable|string|max:100',
            'detailPath' => 'nullable|string|max:255',
            'parentQueryJson' => 'nullable|string',
            'detailQueryJson' => 'nullable|string',
            'modeBulan' => 'required|in:berjalan,tetap',
            'bulanTetap' => ['nullable', 'string', 'regex:/^\d{4}-\d{2}$/', 'required_if:modeBulan,tetap'],
            'batasKeyword' => 'required|integer|min:1|max:20',
            'maksHalamanPerKeyword' => 'required|integer|min:1|max:5',
            'mappingSentimen' => 'nullable|string|max:100',
            'mappingSkorSentimen' => 'nullable|string|max:100',
            'mappingNamaPenerbit' => 'nullable|string|max:100',
            'mappingSumberMedia' => 'nullable|string|max:100',
            'mappingKategoriJson' => 'nullable|string',
            'metode' => 'required|in:GET,POST',
            'auth_tipe' => 'required|in:none,header,query,bearer',
            'auth_nama' => 'nullable|string|max:100|required_if:auth_tipe,header,query',
            'headersJson' => 'nullable|string',
            'itemsPath' => 'nullable|string|max:200',
            'pageParam' => 'nullable|string|max:50',
            'perPageParam' => 'nullable|string|max:50',
            'nilaiPerPage' => 'nullable|string|max:20',
            'startPage' => 'nullable|integer|min:1|max:1000',
            'maxPage' => 'nullable|integer|min:1|max:100',
            'mappingJudul' => 'nullable|string|max:100',
            'mappingSlug' => 'nullable|string|max:100',
            'mappingIsi' => 'nullable|string|max:100',
            'mappingIsiAlternatif' => 'nullable|string|max:100',
            'mappingRingkasan' => 'nullable|string|max:100',
            'mappingTanggal' => 'nullable|string|max:100',
            'mappingGambar' => 'nullable|string|max:100',
            'mappingGambarCredit' => 'nullable|string|max:100',
            'mappingUrl' => 'nullable|string|max:100',
            'mappingSumberId' => 'nullable|string|max:100',
            'mappingKategori' => 'nullable|string|max:100',
            'mappingWilayah' => 'nullable|string|max:100',
            'mappingTag' => 'nullable|string|max:200',
            'kategoriId' => 'nullable|uuid|exists:media_kategori_berita,id',
            'wilayah' => 'nullable|string|max:50',
            'penulisId' => 'nullable|uuid|exists:sys_pengguna,id',
            'namaPenerbit' => 'nullable|string|max:100',
            'batasPerRun' => 'required|integer|min:1|max:25',
            'maksPerHari' => 'required|integer|min:1|max:100',
            'maksHalaman' => 'required|integer|min:1|max:5',
            'intervalMenit' => 'required|integer|min:5|max:10080',
            'formatTanggal' => 'nullable|string|max:50',
            'modelAi' => 'nullable|string|max:120',
            'gayaBahasa' => 'required|in:' . implode(',', array_keys(BeritaGeneratorService::GAYA_BAHASA)),
            'gayaJudul' => ['nullable', function (string $atribut, mixed $nilai, \Closure $gagal): void {
                $teks = trim((string) $nilai);

                if ($teks !== '' && !array_key_exists($teks, BeritaGeneratorService::GAYA_BAHASA)) {
                    $gagal('Gaya judul tidak dikenali.');
                }
            }],
            'autoPublish' => 'required|in:' . implode(',', [
                BeritaSumber::PUBLISH_TIDAK,
                BeritaSumber::PUBLISH_DRAFT,
                BeritaSumber::PUBLISH_LANGSUNG,
                BeritaSumber::PUBLISH_TERJADWAL,
            ]),
            'jadwalOffsetMenit' => 'required|integer|min:0|max:10080',
        ];
    }

    protected $messages = [
        'nama.required' => 'Nama sumber wajib diisi.',
        'endpoint.required' => 'Endpoint wajib diisi.',
        'endpoint.url' => 'Endpoint harus berupa URL http/https yang valid.',
        'baseUrl.url' => 'Base URL harus berupa URL http/https yang valid.',
        'bulanTetap.regex' => 'Bulan tetap harus berformat YYYY-MM (contoh 2026-11).',
        'bulanTetap.required_if' => 'Bulan tetap wajib diisi saat mode bulan "tetap".',
        'batasKeyword.max' => 'Batas keyword maksimal 20 per run.',
        'maksHalamanPerKeyword.max' => 'Maksimal halaman per keyword adalah 5.',
        'auth_nama.required_if' => 'Nama header/parameter autentikasi wajib diisi.',
        'kategoriId.exists' => 'Kategori target tidak ditemukan.',
        'kategoriId.uuid' => 'Kategori target tidak valid.',
        'kategoriFallback.exists' => 'Kategori fallback tidak ditemukan.',
        'kategoriFallback.uuid' => 'Kategori fallback tidak valid.',
        'penulisId.exists' => 'Penulis default tidak ditemukan.',
        'batasPerRun.max' => 'Batas per run maksimal 25 artikel.',
        'maksPerHari.required' => 'Batas integrasi otomatis per hari wajib diisi.',
        'maksPerHari.integer' => 'Batas integrasi otomatis per hari harus berupa angka.',
        'maksPerHari.min' => 'Batas integrasi otomatis minimal 1 artikel per hari.',
        'maksPerHari.max' => 'Batas integrasi otomatis maksimal 100 artikel per hari.',
        'maksPerHariGlobal.required' => 'Batas bawaan integrasi otomatis per hari wajib diisi.',
        'maksPerHariGlobal.integer' => 'Batas bawaan integrasi otomatis per hari harus berupa angka.',
        'maksPerHariGlobal.min' => 'Batas bawaan integrasi otomatis minimal 1 artikel per hari.',
        'maksPerHariGlobal.max' => 'Batas bawaan integrasi otomatis maksimal 100 artikel per hari.',
        'maksHalaman.max' => 'Maksimal halaman per sinkron adalah 5.',
        'intervalMenit.min' => 'Interval minimal 5 menit.',
        'gayaBahasa.in' => 'Gaya bahasa tidak dikenali.',
        'autoPublish.in' => 'Mode publikasi otomatis tidak dikenali.',
        'jadwalOffsetMenit.integer' => 'Jeda publikasi harus berupa angka menit.',
        'jadwalOffsetMenit.min' => 'Jeda publikasi tidak boleh negatif.',
        'jadwalOffsetMenit.max' => 'Jeda publikasi maksimal 10.080 menit (7 hari).',
    ];

    public function mount(): void
    {
        $this->muatPengaturanGlobal();
        $this->tandaiBatchMacet();
        $this->tandaiRewriteYatim();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['sumber', 'keyword', 'penampungan', 'antrian', 'log', 'jadwal'], true)) {
            $this->tabAktif = $tab;
        }

        // Gerbang konfirmasi hapus (§26.2b) tidak boleh bertahan lintas tab.
        $this->hapusMenungguId = null;
        $this->hapusDampak = [];

        if ($tab === 'log') {
            $this->tandaiBatchMacet();
        }

        if ($tab === 'jadwal') {
            $this->muatPengaturanGlobal();
        }

        if ($tab === 'keyword') {
            $this->siapkanTabKeyword();
        }
    }

    /** Tab dipindah lewat segmented control (wire:model) tetap memicu efek samping. */
    public function updatedTabAktif(string $nilai): void
    {
        $this->setTab($nilai);
    }

    public function updatedJenis(): void
    {
        if ($this->jenis === 'rss') {
            // Biarkan kosong agar pemetaan bawaan RSS (title/link/guid/pubDate/dll) dipakai.
            $this->mappingJudul = '';
            $this->mappingSlug = '';
            $this->mappingIsi = '';
            $this->mappingIsiAlternatif = '';
            $this->mappingRingkasan = '';
            $this->mappingTanggal = '';
            $this->mappingGambar = '';
            $this->mappingGambarCredit = '';
            $this->mappingUrl = '';
            $this->mappingSumberId = '';
            $this->mappingKategori = '';
            $this->mappingWilayah = '';
            $this->mappingTag = '';
            $this->mappingSentimen = '';
            $this->mappingSkorSentimen = '';
            $this->mappingNamaPenerbit = '';
            $this->mappingSumberMedia = '';
            $this->mappingKategoriJson = '';
            $this->mode = 'list';
            $this->itemsPath = '';
            $this->pageParam = '';
            $this->perPageParam = '';
            $this->nilaiPerPage = '';

            return;
        }

        $this->mappingJudul = 'title';
        $this->mappingSlug = 'id';
        $this->mappingIsi = 'content';
        $this->mappingRingkasan = 'excerpt';
        $this->mappingTanggal = 'published_at';
        $this->mappingGambar = 'thumbnail';
        $this->mappingGambarCredit = '';
        $this->mappingUrl = 'url';
        $this->mappingSumberId = 'id';
    }

    public function updatedAuthTipe(): void
    {
        if ($this->auth_tipe === 'none') {
            $this->auth_nama = '';
        }
    }

    public function bukaFormTambah(): void
    {
        $this->resetForm();
        $this->batasPerRun = $this->batasGlobal !== '' ? $this->batasGlobal : '10';
        $this->maksPerHari = $this->maksPerHariGlobal !== ''
            ? $this->maksPerHariGlobal
            : (string) KuotaHarianBerita::BATAS_BAWAAN;
        $this->intervalMenit = $this->intervalGlobal !== '' ? $this->intervalGlobal : '60';
        $this->autoPublish = $this->autoPublishDefault !== '' ? $this->autoPublishDefault : BeritaSumber::PUBLISH_TIDAK;
        $this->jadwalOffsetMenit = $this->jadwalOffsetDefault !== '' ? $this->jadwalOffsetDefault : '0';
        $this->publishBroadcast = $this->publishBroadcastDefault;
        $this->formTerbuka = true;
        $this->resetErrorBag();
    }

    public function bukaFormEdit(string $id): void
    {
        $sumber = BeritaSumber::findOrFail($id);
        $pagination = is_array($sumber->pagination) ? $sumber->pagination : [];
        $mapping = is_array($sumber->mapping) ? $sumber->mapping : [];

        $this->editId = (string) $sumber->id;
        $this->nama = (string) $sumber->nama;
        $this->jenis = (string) $sumber->jenis;
        $this->endpoint = (string) $sumber->endpoint;
        $this->metode = strtoupper((string) $sumber->metode);
        $this->auth_tipe = (string) $sumber->auth_tipe;
        $this->auth_nama = (string) ($sumber->auth_nama ?? '');
        $this->apiKeyBaru = '';
        $this->headersJson = empty($sumber->headers)
            ? ''
            : (string) json_encode($sumber->headers, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->itemsPath = (string) ($sumber->items_path ?? '');

        $this->baseUrl = (string) ($sumber->base_url ?? '');
        $this->mode = (string) ($sumber->mode ?: BeritaSumber::MODE_LIST);
        $this->parentPath = (string) ($sumber->parent_path ?? '');
        $this->parentItemsPath = (string) ($sumber->parent_items_path ?: 'items');
        $this->detailPath = (string) ($sumber->detail_path ?? '');
        $this->parentQueryJson = empty($sumber->parent_query)
            ? ''
            : (string) json_encode($sumber->parent_query, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->detailQueryJson = empty($sumber->detail_query)
            ? ''
            : (string) json_encode($sumber->detail_query, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->modeBulan = (string) ($sumber->mode_bulan ?: BeritaSumber::MODE_BULAN_BERJALAN);
        $this->bulanTetap = (string) ($sumber->bulan_tetap ?? '');
        $this->batasKeyword = (string) max(1, (int) ($sumber->batas_keyword ?: 5));
        $this->maksHalamanPerKeyword = (string) max(1, (int) ($sumber->maks_halaman_per_keyword ?: 1));
        $this->bulanSumberHalaman = (bool) ($sumber->bulan_sumber_halaman ?? true);
        $this->bersihkanBoilerplate = (bool) ($sumber->bersihkan_boilerplate ?? true);
        $this->mappingKategoriJson = empty($sumber->mapping_kategori)
            ? ''
            : (string) json_encode($sumber->mapping_kategori, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->pageParam = (string) ($pagination['page_param'] ?? '');
        $this->perPageParam = (string) ($pagination['per_page_param'] ?? '');
        $this->nilaiPerPage = (string) ($pagination['nilai_per_page'] ?? '');
        $this->startPage = (string) ($pagination['start_page'] ?? '1');
        $this->maxPage = (string) ($pagination['max_page'] ?? '1');

        $this->mappingJudul = (string) ($mapping['judul'] ?? '');
        $this->mappingSlug = (string) ($mapping['slug'] ?? '');
        $this->mappingIsi = (string) ($mapping['isi'] ?? '');
        $this->mappingIsiAlternatif = (string) ($mapping['isi_alternatif'] ?? '');
        $this->mappingRingkasan = (string) ($mapping['ringkasan'] ?? '');
        $this->mappingTanggal = (string) ($mapping['tanggal'] ?? '');
        $this->mappingGambar = (string) ($mapping['gambar'] ?? '');
        $this->mappingGambarCredit = (string) ($mapping['gambar_credit'] ?? '');
        $this->mappingUrl = (string) ($mapping['url'] ?? '');
        $this->mappingSumberId = (string) ($mapping['sumber_id'] ?? '');
        $this->mappingKategori = (string) ($mapping['kategori'] ?? '');
        $this->mappingWilayah = (string) ($mapping['wilayah'] ?? '');
        $this->mappingTag = is_array($mapping['tag'] ?? null)
            ? implode(', ', $mapping['tag'])
            : (string) ($mapping['tag'] ?? '');
        $this->mappingSentimen = (string) ($mapping['sentimen'] ?? '');
        $this->mappingSkorSentimen = (string) ($mapping['skor_sentimen'] ?? '');
        $this->mappingNamaPenerbit = (string) ($mapping['nama_penerbit'] ?? '');
        $this->mappingSumberMedia = (string) ($mapping['sumber_media'] ?? '');

        $this->kategoriId = (string) ($sumber->kategori_id ?? '');
        $this->wilayah = (string) ($sumber->wilayah ?? '');
        $this->penulisId = (string) ($sumber->penulis_id ?? '');
        $this->namaPenerbit = (string) ($sumber->nama_penerbit ?? '');
        $this->batasPerRun = (string) max(1, (int) $sumber->batas_per_run);
        $this->maksPerHari = (string) max(1, min(100, (int) ($sumber->maks_per_hari ?: KuotaHarianBerita::BATAS_BAWAAN)));
        $this->maksHalaman = (string) max(1, (int) $sumber->maks_halaman);
        $this->formatTanggal = (string) ($sumber->format_tanggal ?? '');
        $this->urlArtikelDedup = (bool) $sumber->url_artikel_dedup;
        $this->aktif = (bool) $sumber->aktif;
        $this->sinkronOtomatis = (bool) $sumber->sinkron_otomatis;
        $this->intervalMenit = (string) max(5, (int) $sumber->interval_menit);
        $this->autoRewrite = (bool) $sumber->auto_rewrite;
        $this->modelAi = (string) ($sumber->model_ai ?? '');
        $this->gayaBahasa = (string) ($sumber->gaya_isi ?: ($sumber->gaya_bahasa ?: 'jurnalistik'));
        $this->gayaJudul = (string) ($sumber->gaya_judul ?? '');
        $this->autoPublish = (string) ($sumber->auto_publish ?: BeritaSumber::PUBLISH_TIDAK);
        $this->jadwalOffsetMenit = (string) max(0, (int) $sumber->jadwal_offset_menit);
        $this->publishBroadcast = (bool) $sumber->publish_broadcast;

        $this->formTerbuka = true;
        $this->resetErrorBag();
    }

    public function tutupForm(): void
    {
        $this->formTerbuka = false;
        $this->resetForm();
    }

    /**
     * Isi form dengan preset Simanis/Infomugi. Semua field tetap dapat diubah.
     */
    public function terapkanPresetSimanis(): void
    {
        $preset = PresetSumber::simanis();
        $mapping = $preset['mapping'];

        $this->formTerbuka = true;
        $this->resetErrorBag();

        if (trim($this->nama) === '') {
            $this->nama = 'Simanis (Infomugi)';
        }

        $this->jenis = (string) $preset['jenis'];
        $this->endpoint = (string) $preset['endpoint'];
        $this->baseUrl = (string) ($preset['base_url'] ?? '');
        $this->metode = 'GET';
        $this->mode = (string) $preset['mode'];
        $this->parentPath = (string) $preset['parent_path'];
        $this->parentItemsPath = (string) $preset['parent_items_path'];
        $this->detailPath = (string) $preset['detail_path'];
        $this->itemsPath = (string) $preset['items_path'];
        $this->parentQueryJson = $preset['parent_query'] === []
            ? ''
            : (string) json_encode($preset['parent_query'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->detailQueryJson = (string) json_encode($preset['detail_query'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->modeBulan = (string) $preset['mode_bulan'];
        $this->bulanTetap = '';
        $this->batasKeyword = (string) $preset['batas_keyword'];
        $this->maksHalamanPerKeyword = (string) $preset['maks_halaman_per_keyword'];
        $this->bulanSumberHalaman = (bool) $preset['bulan_sumber_halaman'];
        $this->bersihkanBoilerplate = (bool) $preset['bersihkan_boilerplate'];
        $this->batasPerRun = (string) $preset['batas_per_run'];
        $this->formatTanggal = '';
        $this->urlArtikelDedup = (bool) $preset['url_artikel_dedup'];
        $this->autoRewrite = (bool) $preset['auto_rewrite'];
        $this->gayaBahasa = (string) $preset['gaya_bahasa'];
        $this->gayaJudul = '';
        $this->autoPublish = BeritaSumber::PUBLISH_TIDAK;
        $this->jadwalOffsetMenit = '0';
        $this->publishBroadcast = false;

        $this->mappingJudul = (string) $mapping['judul'];
        $this->mappingSlug = '';
        $this->mappingIsi = (string) $mapping['isi'];
        $this->mappingIsiAlternatif = '';
        $this->mappingRingkasan = (string) $mapping['ringkasan'];
        $this->mappingTanggal = (string) $mapping['tanggal'];
        $this->mappingGambar = (string) $mapping['gambar'];
        $this->mappingGambarCredit = (string) ($mapping['gambar_credit'] ?? '');
        $this->mappingUrl = (string) $mapping['url'];
        $this->mappingSumberId = (string) $mapping['sumber_id'];
        $this->mappingSumberMedia = (string) $mapping['sumber_media'];
        $this->mappingSentimen = (string) $mapping['sentimen'];
        $this->mappingSkorSentimen = (string) $mapping['skor_sentimen'];
        $this->mappingNamaPenerbit = (string) $mapping['nama_penerbit'];
        $this->mappingTag = implode(', ', $mapping['tag']);
        $this->mappingKategori = '';
        $this->mappingWilayah = '';
        $this->mappingKategoriJson = '';

        session()->flash('pesan', 'Preset Simanis (Infomugi) diterapkan. Pilih kategori target lalu simpan.');
    }

    public function simpan(): void
    {
        $this->simpanInternal();
    }

    public function simpanDanSinkron(): void
    {
        $sumber = $this->simpanInternal();

        if ($sumber === null) {
            return;
        }

        $this->jalankanSinkron($sumber);
    }

    private function simpanInternal(): ?BeritaSumber
    {
        $this->validate();

        $headers = $this->parseHeaders();
        $parentQuery = $this->parseJsonObject($this->parentQueryJson);
        $detailQuery = $this->parseJsonObject($this->detailQueryJson);
        $mappingKategori = $this->parseJsonObject($this->mappingKategoriJson);

        if ($headers === false) {
            $this->addError('headersJson', 'Headers harus berupa objek JSON, contoh {"X-Api-Key":"..."}.');

            return null;
        }

        if ($parentQuery === false) {
            $this->addError('parentQueryJson', 'Query parent harus berupa objek JSON, contoh {"status":"processed"}.');

            return null;
        }

        if ($detailQuery === false) {
            $this->addError('detailQueryJson', 'Query detail harus berupa objek JSON, contoh {"month":"{bulan}","per_page":"20"}.');

            return null;
        }

        if ($mappingKategori === false) {
            $this->addError('mappingKategoriJson', 'Pemetaan kategori harus berupa objek JSON, contoh {"instansi":"<uuid-kategori>"}.');

            return null;
        }

        $mapping = array_filter([
            'judul' => trim($this->mappingJudul),
            'slug' => trim($this->mappingSlug),
            'isi' => trim($this->mappingIsi),
            'isi_alternatif' => trim($this->mappingIsiAlternatif),
            'ringkasan' => trim($this->mappingRingkasan),
            'tanggal' => trim($this->mappingTanggal),
            'gambar' => trim($this->mappingGambar),
            'gambar_credit' => trim($this->mappingGambarCredit),
            'url' => trim($this->mappingUrl),
            'sumber_id' => trim($this->mappingSumberId),
            'kategori' => trim($this->mappingKategori),
            'wilayah' => trim($this->mappingWilayah),
            'sentimen' => trim($this->mappingSentimen),
            'skor_sentimen' => trim($this->mappingSkorSentimen),
            'nama_penerbit' => trim($this->mappingNamaPenerbit),
            'sumber_media' => trim($this->mappingSumberMedia),
        ], fn ($nilai) => $nilai !== '');

        $tag = array_values(array_filter(array_map('trim', explode(',', $this->mappingTag)), fn ($nilai) => $nilai !== ''));
        if ($tag !== []) {
            $mapping['tag'] = $tag;
        }

        $pagination = array_filter([
            'page_param' => trim($this->pageParam),
            'per_page_param' => trim($this->perPageParam),
            'nilai_per_page' => trim($this->nilaiPerPage),
            'start_page' => trim($this->startPage),
            'max_page' => trim($this->maxPage),
        ], fn ($nilai) => $nilai !== '');

        $data = [
            'nama' => trim($this->nama),
            'jenis' => $this->jenis,
            'endpoint' => trim($this->endpoint),
            'base_url' => trim($this->baseUrl) !== '' ? rtrim(trim($this->baseUrl), '/') : null,
            'mode' => $this->jenis === 'rss' ? BeritaSumber::MODE_LIST : $this->mode,
            'parent_path' => trim($this->parentPath) !== '' ? trim($this->parentPath) : null,
            'parent_items_path' => trim($this->parentItemsPath) !== '' ? trim($this->parentItemsPath) : 'items',
            'detail_path' => trim($this->detailPath) !== '' ? trim($this->detailPath) : null,
            'parent_query' => $parentQuery === [] ? null : $parentQuery,
            'detail_query' => $detailQuery === [] ? null : $detailQuery,
            'mode_bulan' => $this->modeBulan,
            'bulan_tetap' => $this->modeBulan === BeritaSumber::MODE_BULAN_TETAP && trim($this->bulanTetap) !== ''
                ? trim($this->bulanTetap)
                : null,
            'batas_keyword' => max(1, min(20, (int) $this->batasKeyword)),
            'maks_halaman_per_keyword' => max(1, min(5, (int) $this->maksHalamanPerKeyword)),
            'bulan_sumber_halaman' => $this->bulanSumberHalaman,
            'bersihkan_boilerplate' => $this->bersihkanBoilerplate,
            'mapping_kategori' => $mappingKategori === [] ? null : $mappingKategori,
            'metode' => $this->metode,
            'auth_tipe' => $this->auth_tipe,
            'auth_nama' => $this->auth_tipe === 'none' ? null : trim($this->auth_nama),
            'headers' => $headers === [] ? null : $headers,
            'items_path' => trim($this->itemsPath) !== '' ? trim($this->itemsPath) : null,
            'pagination' => $pagination === [] ? null : $pagination,
            'mapping' => $mapping === [] ? null : $mapping,
            'kategori_id' => $this->kategoriId !== '' ? $this->kategoriId : null,
            'wilayah' => trim($this->wilayah) !== '' ? mb_substr(trim($this->wilayah), 0, 50) : null,
            'penulis_id' => $this->penulisId !== '' ? $this->penulisId : null,
            'nama_penerbit' => trim($this->namaPenerbit) !== '' ? mb_substr(trim($this->namaPenerbit), 0, 100) : null,
            'batas_per_run' => max(1, min(25, (int) $this->batasPerRun)),
            'maks_per_hari' => max(1, min(100, (int) $this->maksPerHari)),
            'maks_halaman' => max(1, min(5, (int) $this->maksHalaman)),
            'format_tanggal' => trim($this->formatTanggal) !== '' ? trim($this->formatTanggal) : null,
            'url_artikel_dedup' => $this->urlArtikelDedup,
            'aktif' => $this->aktif,
            'sinkron_otomatis' => $this->sinkronOtomatis,
            'interval_menit' => max(5, (int) $this->intervalMenit),
            'auto_rewrite' => $this->autoRewrite,
            'model_ai' => trim($this->modelAi) !== '' ? trim($this->modelAi) : null,
            'gaya_bahasa' => $this->gayaBahasa,
            // gaya_isi menyimpan pilihan isi; gaya_bahasa dipertahankan untuk kompatibilitas.
            'gaya_isi' => $this->gayaBahasa,
            'gaya_judul' => trim($this->gayaJudul) !== '' ? $this->gayaJudul : null,
            'auto_publish' => $this->autoPublish,
            'jadwal_offset_menit' => $this->autoPublish === BeritaSumber::PUBLISH_TERJADWAL
                ? max(0, min(10080, (int) $this->jadwalOffsetMenit))
                : 0,
            'publish_broadcast' => $this->publishBroadcast,
        ];

        try {
            if ($this->editId) {
                $sumber = BeritaSumber::findOrFail($this->editId);
                $sumber->update($data);
            } else {
                $sumber = BeritaSumber::create($data);
            }
        } catch (Throwable $e) {
            $this->addError('endpoint', 'Gagal menyimpan sumber berita. Silakan coba lagi.');

            return null;
        }

        // API key hanya ditimpa bila diisi; tidak pernah dimuat kembali ke properti.
        $kunciBaru = trim($this->apiKeyBaru);
        if ($kunciBaru !== '') {
            $sumber->simpanApiKey($kunciBaru);
        }

        $this->apiKeyBaru = '';
        $this->formTerbuka = false;
        $this->resetForm();

        session()->flash('pesan', 'Sumber integrasi "' . $sumber->nama . '" berhasil disimpan.');

        return $sumber;
    }

    public function sinkronSekarang(string $id): void
    {
        $sumber = BeritaSumber::find($id);

        if (!$sumber) {
            session()->flash('error', 'Sumber berita tidak ditemukan.');

            return;
        }

        $this->jalankanSinkron($sumber);
    }

    private function jalankanSinkron(BeritaSumber $sumber, ?array $keywordIds = null, ?string $catatan = null): void
    {
        try {
            $batch = app(SinkronkanBeritaSumber::class)->sinkron($sumber, auth()->user(), 'manual', $keywordIds);

            $pesan = sprintf(
                'Sinkron "%s" selesai: %d ditampung, %d duplikat, %d invalid, %d gagal.%s',
                $sumber->nama,
                (int) $batch->diimpor,
                (int) $batch->dilewati_duplikat,
                (int) $batch->dilewati_invalid,
                (int) $batch->gagal,
                (int) $batch->rewrite_dijadwalkan > 0
                    ? ' ' . (int) $batch->rewrite_dijadwalkan . ' rewrite AI dijadwalkan.'
                    : ''
            );

            if ($catatan !== null && trim($catatan) !== '') {
                $pesan .= ' ' . trim($catatan);
            }

            session()->flash('pesan', $pesan);
            $this->detailBatchId = (string) $batch->id;
        } catch (SumberBeritaException $e) {
            session()->flash('error', 'Sinkron gagal: ' . $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            session()->flash('error', 'Sinkron gagal karena kesalahan internal. Silakan coba lagi.');
        }
    }

    /**
     * FR-18/FR-19 (Langkah 1): ambil daftar keyword dari endpoint parent
     * sumber, simpan idempoten, lalu tampilkan di tab Keyword (bukan modal).
     * Tidak menarik news dan tidak memanggil AI.
     */
    public function sinkronKeyword(string $id): void
    {
        $sumber = BeritaSumber::find($id);

        if (! $sumber) {
            session()->flash('error', 'Sumber berita tidak ditemukan.');

            return;
        }

        if (! $sumber->memakaiKeywordNews()) {
            session()->flash('error', 'Sinkron Keyword hanya tersedia untuk sumber mode keyword_news.');
            $this->keywordSumberId = null;
            $this->daftarKeywordPilihan = [];

            return;
        }

        $this->keywordSumberId = (string) $sumber->id;
        $this->tabAktif = 'keyword';
        $this->cariKeyword = '';
        $this->filterKategoriKeyword = 'Semua';
        $this->halamanKeyword = 1;
        $this->pesanKeywordError = '';
        $this->pesanKeywordInfo = '';

        try {
            $daftar = app(SinkronkanBeritaSumber::class)->sinkronkanDaftarKeyword($sumber);
            $this->pesanKeywordInfo = count($daftar) . ' keyword ditambahkan/diperbarui dari endpoint sumber.';
            $this->muatDaftarKeyword($sumber);
        } catch (SumberBeritaException $e) {
            $this->pesanKeywordError = 'Gagal mengambil daftar keyword: ' . $e->getMessage();
            $this->muatDaftarKeyword($sumber);
        } catch (Throwable $e) {
            report($e);
            $this->pesanKeywordError = 'Gagal mengambil daftar keyword karena kesalahan internal. Silakan coba lagi.';
            $this->muatDaftarKeyword($sumber);
        }
    }

    /** Tombol "Sinkron Keyword" di tab Keyword. */
    public function sinkronKeywordAktif(): void
    {
        $sumber = $this->sumberKeywordAktif();

        if ($sumber === null) {
            $this->pesanKeywordError = 'Belum ada sumber mode keyword → detail. Tambahkan sumber terlebih dahulu di tab Sumber.';

            return;
        }

        $this->sinkronKeyword((string) $sumber->id);
    }

    public function updatedKeywordSumberId(): void
    {
        $this->cariKeyword = '';
        $this->filterKategoriKeyword = 'Semua';
        $this->halamanKeyword = 1;
        $this->pesanKeywordError = '';
        $this->pesanKeywordInfo = '';
        $this->muatDaftarKeyword($this->sumberKeywordAktif());
    }

    public function updatedCariKeyword(): void
    {
        $this->halamanKeyword = 1;
    }

    public function updatedFilterKategoriKeyword(): void
    {
        $this->halamanKeyword = 1;
    }

    public function toggleKeyword(string $keywordId): void
    {
        $sumber = $this->sumberKeywordAktif();

        if ($sumber === null) {
            return;
        }

        $baris = BeritaSumberKeyword::query()
            ->where('berita_sumber_id', $sumber->id)
            ->where('keyword_id', $keywordId)
            ->first();

        if ($baris === null) {
            return;
        }

        $baris->forceFill([
            'dipilih' => ! $baris->dipilih,
            'diperbarui_pada' => now(),
        ])->save();

        $this->muatDaftarKeyword($sumber);
    }

    /** Pilih semua keyword yang lolos pencarian + filter category (lintas halaman). */
    public function pilihSemuaKeyword(): void
    {
        $this->ubahPilihanSemua(true, true);
    }

    /** Kosongkan seluruh pilihan keyword pada sumber ini. */
    public function kosongkanPilihanKeyword(): void
    {
        $this->ubahPilihanSemua(false, false);
    }

    public function halamanKeywordSebelumnya(): void
    {
        $this->halamanKeyword = max(1, $this->halamanKeyword - 1);
    }

    public function halamanKeywordBerikutnya(): void
    {
        $total = max(1, (int) ceil(count($this->daftarKeywordTampil()) / 25));
        $this->halamanKeyword = min($total, $this->halamanKeyword + 1);
    }

    /**
     * Tarik news untuk keyword terpilih (persisten di DB).
     *
     * FR-19 §22.2: seleksi eksplisit tidak dipotong `batas_keyword`; plafon
     * keras 25 keyword per run dan lebih dari itu ditolak dengan pesan.
     */
    public function sinkronKeywordTerpilih(): void
    {
        $sumber = $this->sumberKeywordAktif();

        if ($sumber === null) {
            $this->pesanKeywordError = 'Sumber keyword tidak ditemukan. Buka tab Keyword lalu muat ulang daftar.';

            return;
        }

        $ids = BeritaSumberKeyword::query()
            ->where('berita_sumber_id', $sumber->id)
            ->where('dipilih', true)
            ->orderBy('label')
            ->pluck('keyword_id')
            ->map(fn ($id): string => (string) $id)
            ->filter()
            ->values()
            ->all();

        if ($ids === []) {
            $this->pesanKeywordError = 'Pilih minimal satu keyword sebelum menekan Sinkron berita keyword terpilih.';

            return;
        }

        if (count($ids) > SinkronkanBeritaSumber::MAKS_KEYWORD_TERPILIH) {
            $this->pesanKeywordError = SinkronkanBeritaSumber::PESAN_MAKS_KEYWORD_TERPILIH;

            return;
        }

        $this->pesanKeywordError = '';
        $this->pesanKeywordInfo = '';
        $this->tabAktif = 'penampungan';
        $this->jalankanSinkron($sumber, $ids);
        $this->muatDaftarKeyword($sumber);
    }

    /** FR-19: satu GET gratis untuk mengisi jumlah berita + waktu cek. */
    public function cekJumlahBerita(string $keywordId): void
    {
        $sumber = $this->sumberKeywordAktif();

        if ($sumber === null) {
            $this->pesanKeywordError = 'Sumber keyword tidak ditemukan.';

            return;
        }

        $baris = BeritaSumberKeyword::query()
            ->where('berita_sumber_id', $sumber->id)
            ->where('keyword_id', $keywordId)
            ->first();

        if ($baris === null) {
            $this->pesanKeywordError = 'Keyword tidak ditemukan pada sumber ini.';

            return;
        }

        $this->pesanKeywordError = '';

        try {
            $total = app(FetcherSumberJson::class)->cekJumlahBerita($sumber, $keywordId);

            $baris->forceFill([
                'jumlah_berita' => $total,
                'cek_pada' => now(),
                'diperbarui_pada' => now(),
            ])->save();

            $label = trim((string) ($baris->label ?? '')) !== '' ? (string) $baris->label : $keywordId;
            $this->pesanKeywordInfo = sprintf(
                'Keyword "%s": %d berita pada %s (per_page=1, tanpa AI).',
                $label,
                $total,
                $sumber->bulanEfektif()
            );
            $this->muatDaftarKeyword($sumber);
        } catch (SumberBeritaException $e) {
            $this->pesanKeywordError = 'Gagal cek jumlah berita: ' . $e->getMessage();
        } catch (Throwable $e) {
            report($e);
            $this->pesanKeywordError = 'Gagal cek jumlah berita karena kesalahan internal. Silakan coba lagi.';
        }
    }

    /**
     * Baris keyword yang tampil di tab, sudah difilter kotak cari + category.
     *
     * @return array<int,array{id:string,keyword_id:string,label:string,category:string,last_grabbed_at:?string,dipilih:bool,jumlah_berita:?int,cek_pada:?string,kandidat_terakhir:?int,di_penampungan:int}>
     */
    public function daftarKeywordTampil(): array
    {
        $cari = mb_strtolower(trim($this->cariKeyword));
        $kategori = trim($this->filterKategoriKeyword);

        return array_values(array_filter(
            $this->daftarKeywordPilihan,
            function (array $baris) use ($cari, $kategori): bool {
                if ($kategori !== '' && $kategori !== 'Semua' && (string) $baris['category'] !== $kategori) {
                    return false;
                }

                if ($cari === '') {
                    return true;
                }

                return str_contains(mb_strtolower((string) $baris['label']), $cari)
                    || str_contains(mb_strtolower((string) $baris['category']), $cari)
                    || str_contains(mb_strtolower((string) $baris['keyword_id']), $cari);
            }
        ));
    }

    /** Baris untuk halaman aktif (25/halaman). */
    public function daftarKeywordHalaman(): array
    {
        return array_slice($this->daftarKeywordTampil(), max(0, ($this->halamanKeyword - 1) * 25), 25);
    }

    public function jumlahHalamanKeyword(): int
    {
        return max(1, (int) ceil(count($this->daftarKeywordTampil()) / 25));
    }

    private function siapkanTabKeyword(): void
    {
        $sumber = $this->sumberKeywordAktif();

        if ($sumber !== null && $this->keywordSumberId !== (string) $sumber->id) {
            $this->keywordSumberId = (string) $sumber->id;
        }

        $this->muatDaftarKeyword($sumber);
    }

    private function sumberKeywordAktif(): ?BeritaSumber
    {
        if ($this->keywordSumberId !== null) {
            $sumber = BeritaSumber::find($this->keywordSumberId);

            if ($sumber !== null && $sumber->memakaiKeywordNews()) {
                return $sumber;
            }
        }

        return BeritaSumber::query()
            ->orderBy('nama')
            ->get()
            ->first(fn (BeritaSumber $s) => $s->memakaiKeywordNews());
    }

    private function muatDaftarKeyword(?BeritaSumber $sumber): void
    {
        $this->daftarKeywordPilihan = [];

        if ($sumber === null) {
            return;
        }

        $this->keywordSumberId = (string) $sumber->id;

        $kandidat = $this->kandidatTerakhirPerKeyword($sumber);
        $jumlahPenampungan = $this->jumlahItemPerKeyword($sumber);

        $this->daftarKeywordPilihan = BeritaSumberKeyword::query()
            ->where('berita_sumber_id', $sumber->id)
            ->orderBy('label')
            ->get()
            ->map(function (BeritaSumberKeyword $baris) use ($kandidat, $jumlahPenampungan): array {
                $keywordId = (string) $baris->keyword_id;

                return [
                    'id' => (string) $baris->id,
                    'keyword_id' => $keywordId,
                    'label' => (string) ($baris->label ?? ''),
                    'category' => (string) ($baris->category ?? ''),
                    'last_grabbed_at' => $baris->last_grabbed_at?->toIso8601String(),
                    'dipilih' => (bool) $baris->dipilih,
                    'jumlah_berita' => $baris->jumlah_berita !== null ? (int) $baris->jumlah_berita : null,
                    'cek_pada' => $baris->cek_pada?->toIso8601String(),
                    'kandidat_terakhir' => $kandidat[$keywordId] ?? null,
                    'di_penampungan' => $jumlahPenampungan[$keywordId] ?? 0,
                ];
            })
            ->all();

        $this->halamanKeyword = max(1, min($this->jumlahHalamanKeyword(), $this->halamanKeyword));
    }

    /**
     * Kandidat artikel per keyword dari batch terakhir yang memuat entri
     * `status=keyword` (label + id + jumlah).
     *
     * @return array<string,int>
     */
    private function kandidatTerakhirPerKeyword(BeritaSumber $sumber): array
    {
        try {
            $batch = BeritaSinkronBatch::query()
                ->where('sumber_id', $sumber->id)
                ->orderByDesc('dibuat_pada')
                ->limit(10)
                ->get()
                ->first(fn (BeritaSinkronBatch $b) => collect((array) $b->log)->contains(fn ($e) => ($e['status'] ?? '') === 'keyword'));

            if ($batch === null) {
                return [];
            }

            $peta = [];

            foreach ((array) $batch->log as $entri) {
                if (($entri['status'] ?? '') !== 'keyword') {
                    continue;
                }

                // Entri ringkasan Langkah 1 berisi array `keywords`.
                foreach ((array) ($entri['keywords'] ?? []) as $baris) {
                    $id = trim((string) ($baris['id'] ?? ''));

                    if ($id !== '') {
                        $peta[$id] = (int) ($baris['jumlah_kandidat'] ?? 0);
                    }
                }

                // Entri per keyword yang benar-benar ditarik menimpa ringkasan.
                $id = trim((string) ($entri['keyword_id'] ?? ''));

                if ($id !== '') {
                    $peta[$id] = (int) ($entri['jumlah_item'] ?? 0);
                }
            }

            return $peta;
        } catch (Throwable) {
            return [];
        }
    }

    /** @return array<string,int> */
    private function jumlahItemPerKeyword(BeritaSumber $sumber): array
    {
        try {
            return BeritaSinkronItem::query()
                ->where('berita_sumber_id', $sumber->id)
                ->whereNotNull('keyword_id')
                ->select('keyword_id', DB::raw('count(*) as jumlah'))
                ->groupBy('keyword_id')
                ->pluck('jumlah', 'keyword_id')
                ->map(fn ($jumlah): int => (int) $jumlah)
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    private function ubahPilihanSemua(bool $nilai, bool $hanyaHasilFilter): void
    {
        $sumber = $this->sumberKeywordAktif();

        if ($sumber === null) {
            return;
        }

        $query = BeritaSumberKeyword::query()->where('berita_sumber_id', $sumber->id);

        if ($hanyaHasilFilter) {
            $ids = array_map(
                fn (array $baris): string => (string) $baris['keyword_id'],
                $this->daftarKeywordTampil()
            );

            if ($ids === []) {
                return;
            }

            $query->whereIn('keyword_id', $ids);
        }

        $query->update(['dipilih' => $nilai, 'diperbarui_pada' => now()]);

        $this->muatDaftarKeyword($sumber);
    }

    public function ujiKoneksi(string $id): void
    {
        $sumber = BeritaSumber::find($id);

        if (!$sumber) {
            session()->flash('error', 'Sumber berita tidak ditemukan.');

            return;
        }

        try {
            $apiKey = $sumber->ambilApiKey();
            $item = $sumber->jenis === BeritaSumber::JENIS_RSS
                ? app(FetcherSumberRss::class)->ambil($sumber, $apiKey)
                : app(FetcherSumberJson::class)->ambil($sumber, $apiKey);

            session()->flash('pesan', 'Koneksi berhasil: ' . count($item) . ' item terbaca dari "' . $sumber->nama . '".');
        } catch (SumberBeritaException $e) {
            session()->flash('error', 'Uji koneksi gagal: ' . $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            session()->flash('error', 'Uji koneksi gagal karena kesalahan internal.');
        }
    }

    public function toggleAktif(string $id): void
    {
        $sumber = BeritaSumber::findOrFail($id);
        $sumber->aktif = !$sumber->aktif;
        $sumber->save();

        session()->flash('pesan', $sumber->aktif
            ? "Sumber {$sumber->nama} diaktifkan."
            : "Sumber {$sumber->nama} dinonaktifkan.");
    }

    public function toggleSinkronOtomatis(string $id): void
    {
        $sumber = BeritaSumber::findOrFail($id);
        $sumber->sinkron_otomatis = !$sumber->sinkron_otomatis;
        $sumber->save();

        session()->flash('pesan', $sumber->sinkron_otomatis
            ? 'Sinkronisasi otomatis diaktifkan untuk sumber ini.'
            : 'Sinkronisasi otomatis dimatikan. Anda tetap dapat menekan Sinkron Sekarang.');
    }

    public function hapus(string $id): void
    {
        $sumber = BeritaSumber::findOrFail($id);
        $nama = (string) $sumber->nama;

        // §26.2b (F-1): relasi item penampungan dan keyword memakai ON DELETE
        // CASCADE. Artikel Berita yang sudah dipromosikan tidak bertaut, jadi
        // hanya penampungan + keyword yang hilang permanen. Aksi pertama pada
        // sumber yang masih punya data hanya menampilkan dampak; penghapusan
        // berjalan pada konfirmasi kedua terhadap sumber yang sama.
        $item = BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->count();
        $keyword = BeritaSumberKeyword::query()->where('berita_sumber_id', $sumber->id)->count();

        if (($item > 0 || $keyword > 0) && $this->hapusMenungguId !== (string) $sumber->id) {
            $this->hapusMenungguId = (string) $sumber->id;
            $this->hapusDampak = ['nama' => $nama, 'item' => $item, 'keyword' => $keyword];

            session()->flash('error', sprintf(
                'Penghapusan "%s" ditahan: %d item penampungan dan %d keyword ikut terhapus permanen dan tidak bisa dipulihkan. Klik "Hapus sumber" sekali lagi untuk memastikan.',
                $nama,
                $item,
                $keyword
            ));

            return;
        }

        $this->hapusMenungguId = null;
        $this->hapusDampak = [];

        $sumber->hapusApiKey();
        $sumber->delete();

        // Jejak audit: hanya identitas sumber dan dampak penghapusan. API key,
        // endpoint, dan nilai rahasia lain tidak pernah ditulis ke log.
        Log::info('Integrasi Berita: sumber dihapus', [
            'pengguna_id' => auth()->id(),
            'sumber_id' => (string) $id,
            'sumber_nama' => $nama,
            'item_penampungan_terhapus' => $item,
            'keyword_terhapus' => $keyword,
        ]);

        if ($this->editId === $id) {
            $this->tutupForm();
        }

        session()->flash('pesan', $item > 0 || $keyword > 0
            ? sprintf('Sumber %s dihapus. %d item penampungan dan %d keyword ikut terhapus permanen; artikel Berita yang sudah masuk tetap tersimpan.', $nama, $item, $keyword)
            : sprintf('Sumber %s dihapus. Tidak ada item penampungan atau keyword yang ikut terhapus.', $nama));
    }

    /** Batalkan konfirmasi kedua penghapusan sumber (§26.2b). */
    public function batalHapus(): void
    {
        $this->hapusMenungguId = null;
        $this->hapusDampak = [];

        session()->flash('pesan', 'Penghapusan sumber dibatalkan.');
    }

    public function bukaDetail(string $id): void
    {
        $batch = BeritaSinkronBatch::query()->find($id);

        if ($batch === null) {
            session()->flash('error', 'Log sinkron tidak ditemukan atau sudah dihapus.');

            return;
        }

        $this->detailBatchId = (string) $batch->id;
    }

    public function tutupDetail(): void
    {
        $this->detailBatchId = null;
    }

    public function segarkanLog(): void
    {
        $this->tandaiBatchMacet();
    }

    public function simpanPengaturan(): void
    {
        $this->validate([
            'intervalGlobal' => 'required|integer|min:5|max:10080',
            'batasGlobal' => 'required|integer|min:1|max:25',
            'maksPerHariGlobal' => 'required|integer|min:1|max:100',
            'autoRewriteMaks' => 'required|integer|min:1|max:' . SinkronkanBeritaSumber::MAKS_REWRITE_ABS,
            'rewriteMaksPerHariGlobal' => 'nullable|integer|min:' . self::MAKS_REWRITE_PER_HARI_MIN . '|max:' . self::MAKS_REWRITE_PER_HARI_MAKS,
            'baseUrlGlobal' => 'nullable|url:http,https|max:255',
            'promptRewrite' => 'nullable|string|max:'.self::MAKS_KARAKTER_PROMPT,
            'hapusMediaDaftar' => 'nullable|string|max:'.self::MAKS_KARAKTER_DAFTAR_MEDIA,
            'autoPublishDefault' => 'required|in:' . implode(',', [
                BeritaSumber::PUBLISH_TIDAK,
                BeritaSumber::PUBLISH_DRAFT,
                BeritaSumber::PUBLISH_LANGSUNG,
                BeritaSumber::PUBLISH_TERJADWAL,
            ]),
            'jadwalOffsetDefault' => 'required|integer|min:0|max:10080',
        ], [
            'intervalGlobal.min' => 'Interval global minimal 5 menit.',
            'batasGlobal.max' => 'Batas global maksimal 25 artikel.',
            'autoRewriteMaks.max' => 'Plafon rewrite otomatis maksimal 25 item per run.',
            'autoRewriteMaks.min' => 'Plafon rewrite otomatis minimal 1 item per run (isi 0 untuk mematikan lewat sakelar, bukan plafon).',
            'rewriteMaksPerHariGlobal.min' => 'Plafon harian rewrite minimal '.self::MAKS_REWRITE_PER_HARI_MIN.' item.',
            'rewriteMaksPerHariGlobal.max' => 'Plafon harian rewrite maksimal '.self::MAKS_REWRITE_PER_HARI_MAKS.' item.',
            'baseUrlGlobal.url' => 'Base URL global harus berupa URL http/https yang valid.',
            'promptRewrite.max' => 'Prompt tulis ulang maksimal '.self::MAKS_KARAKTER_PROMPT.' karakter.',
            'hapusMediaDaftar.max' => 'Daftar nama media/domain maksimal '.self::MAKS_KARAKTER_DAFTAR_MEDIA.' karakter.',
            'autoPublishDefault.in' => 'Mode publikasi bawaan tidak dikenali.',
            'jadwalOffsetDefault.integer' => 'Jeda publikasi harus berupa angka menit.',
            'jadwalOffsetDefault.max' => 'Jeda publikasi maksimal 10.080 menit (7 hari).',
        ]);

        // Validasi terpisah agar formulir sumber tidak ikut memvalidasi
        // pengaturan global ini.
        $this->validate([
            'kategoriFallback' => 'nullable|uuid|exists:media_kategori_berita,id',
        ], [
            'kategoriFallback.exists' => 'Kategori fallback tidak ditemukan.',
            'kategoriFallback.uuid' => 'Kategori fallback tidak valid.',
        ]);

        PengaturanSitus::simpan('integrasi_berita_aktif', $this->integrasiAktif ? '1' : '0', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_interval_menit', (string) max(5, (int) $this->intervalGlobal), 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_batas_per_run', (string) max(1, min(25, (int) $this->batasGlobal)), 'integrasi_berita');
        // FR-19.5 §25.2 — fallback global batas harian; kolom sumber tetap menang.
        PengaturanSitus::simpan('integrasi_berita_maks_per_hari', (string) max(1, min(100, (int) $this->maksPerHariGlobal)), 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_auto_rewrite', $this->autoRewriteGlobal ? '1' : '0', 'integrasi_berita');
        PengaturanSitus::simpan(
            SinkronkanBeritaSumber::KUNCI_MAKS_REWRITE,
            (string) max(1, min(SinkronkanBeritaSumber::MAKS_REWRITE_ABS, (int) $this->autoRewriteMaks)),
            'integrasi_berita'
        );
        // FR-21 D-9: plafon harian kumulatif rewrite massal. Kolom kosong
        // dikembalikan ke bawaan 100 supaya nilai tidak pernah jadi 0.
        $plafonHarian = trim($this->rewriteMaksPerHariGlobal) === ''
            ? self::MAKS_REWRITE_PER_HARI_BAWAAN
            : (int) $this->rewriteMaksPerHariGlobal;
        $plafonHarian = max(self::MAKS_REWRITE_PER_HARI_MIN, min(self::MAKS_REWRITE_PER_HARI_MAKS, $plafonHarian));
        $this->rewriteMaksPerHariGlobal = (string) $plafonHarian;
        PengaturanSitus::simpan(self::KUNCI_REWRITE_MAKS_PER_HARI, (string) $plafonHarian, 'integrasi_berita');
        PengaturanSitus::simpan(
            'integrasi_berita_base_url',
            trim($this->baseUrlGlobal) !== '' ? rtrim(trim($this->baseUrlGlobal), '/') : BeritaSumber::BASE_URL_BAWAAN,
            'integrasi_berita'
        );
        // Prompt kustom: nilai yang sama dengan bawaan disimpan kosong supaya
        // perbaikan prompt bawaan di kode tetap mengalir ke situs.
        $prompt = preg_replace('/\s+$/u', '', $this->promptRewrite) ?? '';

        if (trim($prompt) === trim(BeritaGeneratorService::PROMPT_REWRITE_BAWAAN)) {
            $prompt = '';
        }

        $this->promptRewrite = $prompt;
        PengaturanSitus::simpan(BeritaGeneratorService::KUNCI_PROMPT_REWRITE, $prompt, 'integrasi_berita');

        $daftarMedia = $this->normalisasiDaftarMedia($this->hapusMediaDaftar);
        $this->hapusMediaDaftar = implode("\n", $daftarMedia);
        PengaturanSitus::simpan(PenyaringJejakMedia::KUNCI_DAFTAR, $this->hapusMediaDaftar, 'integrasi_berita');
        PengaturanSitus::simpan(PenyaringJejakMedia::KUNCI_AKTIF, $this->hapusMediaAktif ? '1' : '0', 'integrasi_berita');

        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', $this->autoPublishGlobal ? '1' : '0', 'integrasi_berita');        PengaturanSitus::simpan('integrasi_berita_auto_publish', $this->autoPublishDefault, 'integrasi_berita');
        // PRD §19: versi 2 menandai nilai mode ditulis dari panel Fase 4
        // (punya mode `tidak`). Nilai lama tanpa penanda diperlakukan aman.
        PengaturanSitus::simpan('integrasi_berita_auto_publish_versi', '2', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_jadwal_offset_menit', (string) max(0, min(10080, (int) $this->jadwalOffsetDefault)), 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_publish_broadcast', $this->publishBroadcastDefault ? '1' : '0', 'integrasi_berita');
        PengaturanSitus::simpan(
            PromosiSinkronBerita::KUNCI_KATEGORI_CADANGAN,
            trim($this->kategoriFallback),
            'berita'
        );

        session()->flash('pesan', 'Pengaturan penjadwalan integrasi berita disimpan.');
    }

    /** Isi kolom prompt dengan teks bawaan supaya bisa disunting dari sana. */
    public function muatPromptBawaan(): void
    {
        $this->promptRewrite = BeritaGeneratorService::PROMPT_REWRITE_BAWAAN;

        session()->flash('pesan', 'Prompt bawaan dimuat ke kolom. Sunting seperlunya, lalu klik Simpan Pengaturan.');
    }

    /** Hapus prompt kustom: tulis ulang kembali memakai prompt bawaan. */
    public function pakaiPromptBawaan(): void
    {
        $this->promptRewrite = '';
        PengaturanSitus::simpan(BeritaGeneratorService::KUNCI_PROMPT_REWRITE, '', 'integrasi_berita');

        session()->flash('pesan', 'Tulis ulang berita memakai prompt bawaan.');
    }

    /**
     * Istilah yang dibuang otomatis dari hasil rewrite untuk sumber yang ada
     * (nama sumber/penerbit + hostname), di luar daftar manual.
     *
     * @param  iterable<BeritaSumber>  $daftarSumber
     * @return list<string>
     */
    protected function istilahMediaOtomatis(iterable $daftarSumber): array
    {
        $konteks = [];

        foreach ($daftarSumber as $sumber) {
            foreach ([$sumber->nama, $sumber->nama_penerbit, $sumber->base_url, $sumber->endpoint] as $nilai) {
                $nilai = trim((string) $nilai);

                if ($nilai !== '') {
                    $konteks[] = $nilai;
                }
            }
        }

        $manual = array_fill_keys($this->normalisasiDaftarMedia($this->hapusMediaDaftar), true);

        return array_values(array_filter(
            app(PenyaringJejakMedia::class)->daftar($konteks),
            fn (string $istilah): bool => ! isset($manual[$istilah])
        ));
    }

    /**
     * @return list<string>
     */
    private function normalisasiDaftarMedia(string $nilai): array
    {
        $baris = preg_split('/[\r\n]+/', $nilai) ?: [];
        $unik = [];

        foreach ($baris as $item) {
            $item = trim($item);

            if ($item === '' || isset($unik[$item]) || count($unik) >= self::MAKS_ISTILAH_MEDIA) {
                continue;
            }

            $unik[$item] = true;
        }

        return array_keys($unik);
    }

    public function jalankanSinkronTerjadwal(): void
    {
        try {
            $kode = Artisan::call('berita:sinkron');
            $keluaran = trim(Artisan::output());

            session()->flash(
                $kode === 0 ? 'pesan' : 'error',
                $keluaran !== '' ? $keluaran : 'Perintah sinkron dijalankan.'
            );
        } catch (Throwable $e) {
            report($e);
            session()->flash('error', 'Perintah sinkron gagal: ' . $e->getMessage());
        }
    }

    public function setFilterStatusItem(string $status): void
    {
        $diizinkan = [
            'Semua',
            BeritaSinkronItem::STATUS_MENUNGGU,
            BeritaSinkronItem::STATUS_DRAFT,
            BeritaSinkronItem::STATUS_TERBIT,
            BeritaSinkronItem::STATUS_DITOLAK,
        ];

        $this->filterStatusItem = in_array($status, $diizinkan, true) ? $status : 'Semua';
        $this->pilihItem = [];
    }

    public function resetFilterItem(): void
    {
        $this->filterSumberItem = 'Semua';
        $this->filterStatusItem = 'Semua';
        $this->filterBulanItem = '';
        $this->cariItem = '';
        $this->pilihItem = [];
        $this->naskahItemId = null;
        $this->promosiItemId = null;
    }

    public function lihatNaskah(string $id): void
    {
        $this->naskahItemId = $this->naskahItemId === $id ? null : $id;
    }

    public function tutupNaskah(): void
    {
        $this->naskahItemId = null;
    }

    /**
     * Promosi satu item. Bila kategori belum bisa ditentukan, tampilkan
     * pemilih kategori inline (bukan modal) sebelum konfirmasi.
     */
    public function mintaPromosi(string $id, string $mode = 'draft'): void
    {
        $item = BeritaSinkronItem::find($id);

        if ($item === null) {
            session()->flash('error', 'Item penampungan tidak ditemukan.');

            return;
        }

        if ($item->sudahDipromosikan()) {
            session()->flash('error', 'Item ini sudah dipromosikan ke Berita.');

            return;
        }

        if ($item->status === BeritaSinkronItem::STATUS_DITOLAK) {
            session()->flash('error', 'Item sudah ditolak; tidak dapat dipromosikan.');

            return;
        }

        $mode = $mode === 'terbit' ? 'terbit' : 'draft';
        $promosi = app(PromosiSinkronBerita::class);

        try {
            $kategori = $promosi->tentukanKategori($item);
            $berita = $promosi->terima($item, $mode === 'terbit', $kategori, auth()->user());

            session()->flash('pesan', $mode === 'terbit'
                ? 'Item "' . $berita->judul . '" dipublikasikan ke Berita.'
                : 'Item "' . $berita->judul . '" dimasukkan ke Berita sebagai draft.');

            $this->promosiItemId = null;
            $this->naskahItemId = null;
            $this->pilihItem = array_values(array_diff($this->pilihItem, [$id]));
        } catch (PromosiBeritaException $e) {
            $this->promosiItemId = $id;
            $this->promosiMode = $mode;
            $this->kategoriPromosi = trim((string) ($item->kategori_id ?? $item->sumber?->kategori_id ?? ''));
            $this->addError('promosi', $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            session()->flash('error', 'Promosi gagal karena kesalahan internal. Silakan coba lagi.');
        }
    }

    public function konfirmasiPromosi(): void
    {
        if ($this->promosiItemId === null) {
            return;
        }

        $this->validate([
            'kategoriPromosi' => 'required|uuid|exists:media_kategori_berita,id',
        ], [
            'kategoriPromosi.required' => 'Pilih kategori berita sebelum mempromosikan item.',
            'kategoriPromosi.exists' => 'Kategori yang dipilih tidak valid.',
        ]);

        $item = BeritaSinkronItem::find($this->promosiItemId);

        if ($item === null) {
            session()->flash('error', 'Item penampungan tidak ditemukan.');
            $this->promosiItemId = null;

            return;
        }

        try {
            $berita = app(PromosiSinkronBerita::class)->terima(
                $item,
                $this->promosiMode === 'terbit',
                $this->kategoriPromosi,
                auth()->user()
            );

            session()->flash('pesan', $this->promosiMode === 'terbit'
                ? 'Item "' . $berita->judul . '" dipublikasikan ke Berita.'
                : 'Item "' . $berita->judul . '" dimasukkan ke Berita sebagai draft.');

            $this->promosiItemId = null;
            $this->naskahItemId = null;
            $this->kategoriPromosi = '';
            $this->resetErrorBag('promosi');
        } catch (PromosiBeritaException $e) {
            $this->addError('promosi', $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            session()->flash('error', 'Promosi gagal karena kesalahan internal. Silakan coba lagi.');
        }
    }

    public function batalkanPromosi(): void
    {
        $this->promosiItemId = null;
        $this->kategoriPromosi = '';
        $this->resetErrorBag('promosi');
    }

    public function tolakItem(string $id): void
    {
        $item = BeritaSinkronItem::find($id);

        if ($item === null) {
            session()->flash('error', 'Item penampungan tidak ditemukan.');

            return;
        }

        try {
            app(PromosiSinkronBerita::class)->tolak($item);
            session()->flash('pesan', 'Item "' . $item->judul_asli . '" ditolak dan tidak akan masuk ke Berita.');
            $this->promosiItemId = $this->promosiItemId === $id ? null : $this->promosiItemId;
            $this->naskahItemId = $this->naskahItemId === $id ? null : $this->naskahItemId;
            $this->pilihItem = array_values(array_diff($this->pilihItem, [$id]));
        } catch (PromosiBeritaException $e) {
            session()->flash('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            session()->flash('error', 'Gagal menolak item. Silakan coba lagi.');
        }
    }

    /**
     * Antrekan tulis ulang AI untuk satu item (FR-21 M1/M4).
     *
     * Item masuk antrean yang sama dengan aksi massal dan diproses satu item
     * per permintaan browser, sehingga tidak memerlukan `queue:work`.
     */
    public function tulisUlangItem(string $id): void
    {
        $item = BeritaSinkronItem::find($id);

        if ($item === null) {
            session()->flash('error', 'Item penampungan tidak ditemukan.');

            return;
        }

        $alasan = $this->alasanTidakLayakRewrite($item);
        $pesanGagal = [
            'bukan_menunggu' => 'Hanya item berstatus menunggu yang dapat ditulis ulang.',
            'sudah_promosi' => 'Item ini sudah dipromosikan ke Berita.',
            'sudah_antre' => 'Item ini sudah berada dalam antrean tulis ulang.',
            'terlalu_pendek' => 'Naskah kurang dari 100 karakter sehingga tidak layak ditulis ulang.',
            'terlalu_panjang' => 'Naskah lebih dari 8.000 karakter sehingga tidak dikirim ke AI.',
            'media_interaktif' => 'Naskah mengandung media interaktif sehingga tidak dikirim ke AI.',
        ];

        if ($alasan !== null) {
            session()->flash('error', $pesanGagal[$alasan] ?? 'Item ini tidak dapat ditulis ulang.');

            return;
        }

        $sisaHarian = $this->sisaRewriteHariIni();
        if ($sisaHarian <= 0) {
            session()->flash('error', 'Plafon harian rewrite AI (' . $this->rewriteMaksPerHari()
                . ' item) sudah terpakai. Coba lagi besok.');

            return;
        }

        $sumber = $item->sumber;
        $modelBatch = trim($this->modelAksiRewrite);
        if ($modelBatch === '') {
            $modelBatch = trim((string) ($sumber?->model_ai ?? ''));
        }
        // Estimasi satu item dihitung dari model efektif yang sama dengan jalur
        // pengurasan antrian (K-5) dan hanya membaca cache katalog.
        $perModel = $this->grupModelEfektif([(string) $item->id]);
        $estimasi = $this->estimasiBiayaRewrite($perModel, $this->izinkanCadanganRewrite);
        $modelEfektif = (string) (array_key_first($perModel) ?? $modelBatch);
        $batch = null;

        try {
            $batch = TulisUlangItemSinkron::create([
                'pengguna_id' => auth()->id(),
                'sumber_id' => $item->berita_sumber_id,
                'asal' => TulisUlangItemSinkron::ASAL_MANUAL,
                'gaya_bahasa' => $sumber?->gaya_isi ?: ($sumber?->gaya_bahasa ?: BeritaGeneratorService::GAYA_BAHASA_BAWAAN),
                'gaya_judul' => $sumber?->gaya_judul ?: ($sumber?->gaya_bahasa ?: BeritaGeneratorService::GAYA_BAHASA_BAWAAN),
                'gaya_isi' => $sumber?->gaya_isi ?: ($sumber?->gaya_bahasa ?: BeritaGeneratorService::GAYA_BAHASA_BAWAAN),
                'model' => $modelBatch !== '' ? $modelBatch : null,
                'status' => TulisUlangItemSinkron::STATUS_MENUNGGU,
                'total' => 1,
                'item_ids' => [(string) $item->id],
                'log' => [[
                    'meta' => 'konfigurasi',
                    'cadangan' => $this->izinkanCadanganRewrite,
                    'model' => $modelEfektif,
                    'model_terpakai' => array_keys($perModel),
                    'estimasi_usd' => $estimasi['usd'],
                    'maksimum' => $estimasi['maksimum'],
                    'karakter' => mb_strlen(strip_tags((string) $item->isi_asli)),
                    'jumlah' => 1,
                ]],
            ]);

            // Tandai item sebelum diproses; klaim proses memakai status ini.
            $item->forceFill([
                'status_rewrite' => BeritaSinkronItem::REWRITE_DIJADWALKAN,
                'alasan_rewrite' => null,
                'diperbarui_pada' => now(),
            ])->save();

            $this->antreanBatchId = (string) $batch->id;
            $this->antreanDijeda = false;
            // Pindah ke monitor agar pengurasan browser langsung terlihat dan
            // berjalan (satu item per permintaan).
            $this->tabAktif = 'antrian';

            session()->flash('pesan', 'Tulis ulang AI diantrekan untuk "' . $item->judul_asli
                . '". Antrean diproses otomatis selama halaman ini terbuka.');
        } catch (Throwable $e) {
            report($e);

            if ($batch !== null) {
                TulisUlangItemSinkron::query()->whereKey($batch->id)->update([
                    'status' => TulisUlangItemSinkron::STATUS_GAGAL,
                    'pesan' => 'Rewrite AI gagal masuk antrean.',
                    'selesai_pada' => now(),
                ]);
            }
            $item->forceFill([
                'status_rewrite' => BeritaSinkronItem::REWRITE_GAGAL,
                'alasan_rewrite' => 'Rewrite AI gagal masuk antrean.',
                'diperbarui_pada' => now(),
            ])->save();
            session()->flash('error', 'Gagal mengantrekan tulis ulang AI.');
        }
    }

    public function pilihSemuaItem(): void
    {
        $this->pilihItem = $this->daftarItemQuery()
            ->limit(self::MAKS_PILIHAN_ITEM)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function kosongkanPilihan(): void
    {
        $this->pilihItem = [];
    }

    public function promosikanTerpilih(bool $publikasikan = false): void
    {
        /** @var array<int,string> $ids */
        $ids = array_values(array_unique(array_filter(array_map(
            static fn ($id): string => trim((string) $id),
            (array) $this->pilihItem
        ), static fn (string $id): bool => $id !== '')));

        if ($ids === []) {
            session()->flash('error', 'Pilih minimal satu item terlebih dahulu.');

            return;
        }

        // §26.2c (F-5): rule `max` di server. Pilihan yang datang dari client tidak
        // boleh lebih besar daripada daftar yang bisa dipilih di antarmuka (batas
        // "pilih semua"); payload rusak ditolak sebelum menyentuh database.
        $this->validate([
            'pilihItem' => 'array|max:' . self::MAKS_PILIHAN_ITEM,
        ], [
            'pilihItem.max' => 'Terlalu banyak item dipilih (maksimum '.self::MAKS_PILIHAN_ITEM
                .'). Kosongkan pilihan lalu pilih ulang sebagian.',
        ]);

        // §26.2c (F-5): jumlah item per aksi di-clamp di server, bukan hanya di
        // UI — input client tidak pernah dipercaya. Lebih dari batas hanya
        // diproses sebagian dan sisanya dinyatakan pada pesan.
        if (count($ids) > self::MAKS_PROMOSI_TERPILIH) {
            $dibatasi = count($ids) - self::MAKS_PROMOSI_TERPILIH;
            $ids = array_slice($ids, 0, self::MAKS_PROMOSI_TERPILIH);
        } else {
            $dibatasi = 0;
        }

        // Satu request tidak boleh memicu banyak broadcast WhatsApp sekaligus:
        // broadcast otomatis hanya dipakai bila aksi ini menyangkut satu artikel
        // (sejalan dengan keputusan §25 — tanpa AI, tanpa publish massal).
        $kirimBroadcast = count($ids) === 1;

        $promosi = app(PromosiSinkronBerita::class);
        $sukses = 0;
        $perluKategori = 0;
        $gagal = 0;

        foreach (BeritaSinkronItem::query()->whereIn('id', $ids)->get() as $item) {
            if (! $item->bisaDipromosikan()) {
                $gagal++;
                continue;
            }

            try {
                $promosi->terima($item, $publikasikan, null, auth()->user(), $kirimBroadcast);
                $sukses++;
            } catch (PromosiBeritaException) {
                $perluKategori++;
            } catch (Throwable $e) {
                report($e);
                $gagal++;
            }
        }

        $pesan = $sukses . ' item ' . ($publikasikan ? 'dipublikasikan' : 'dimasukkan ke Berita') . '.';
        if ($perluKategori > 0) {
            $pesan .= ' ' . $perluKategori . ' item perlu kategori (promosikan satu per satu).';
        }
        if ($gagal > 0) {
            $pesan .= ' ' . $gagal . ' item dilewati.';
        }
        if ($dibatasi > 0) {
            $pesan .= ' Batas ' . self::MAKS_PROMOSI_TERPILIH . ' item per aksi: ' . $dibatasi . ' item belum disentuh, ulangi aksi untuk sisanya.';
        }
        if ($publikasikan && $sukses > 1) {
            $pesan .= ' Broadcast WhatsApp tidak dikirim otomatis untuk promosi massal — kirim per artikel dari halaman Berita.';
        }

        session()->flash($sukses > 0 ? 'pesan' : 'error', $pesan);
        $this->pilihItem = [];
    }

    public function tolakTerpilih(): void
    {
        $ids = array_values(array_filter((array) $this->pilihItem));

        if ($ids === []) {
            session()->flash('error', 'Pilih minimal satu item terlebih dahulu.');

            return;
        }

        $promosi = app(PromosiSinkronBerita::class);
        $berhasil = 0;
        $gagal = 0;

        foreach (BeritaSinkronItem::query()->whereIn('id', $ids)->get() as $item) {
            try {
                $promosi->tolak($item);
                $berhasil++;
            } catch (Throwable) {
                $gagal++;
            }
        }

        session()->flash($berhasil > 0 ? 'pesan' : 'error', $berhasil . ' item ditolak.' . ($gagal > 0 ? ' ' . $gagal . ' item dilewati.' : ''));
        $this->pilihItem = [];
    }

    // ------------------------------------------------------------------
    // FR-21 D1/D2/D3 + FR-21.2 M1–M5 + FR-22: antrean rewrite, model per
    // aksi, monitor, dan kategori massal. Semua eksekusi AI dijalankan satu
    // item per permintaan browser (tanpa queue:work).
    // ------------------------------------------------------------------

    /**
     * Id terpilih yang sudah dibersihkan dan divalidasi batas keras.
     *
     * @return array<int,string>
     */
    private function idTerpilihTervalidasi(): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn ($id): string => trim((string) $id),
            (array) $this->pilihItem
        ), static fn (string $id): bool => $id !== '')));

        if ($ids === []) {
            session()->flash('error', 'Pilih minimal satu item terlebih dahulu.');

            return [];
        }

        $this->validate([
            'pilihItem' => 'array|max:' . self::MAKS_PILIHAN_ITEM,
        ], [
            'pilihItem.max' => 'Terlalu banyak item dipilih (maksimum ' . self::MAKS_PILIHAN_ITEM
                . '). Kosongkan pilihan lalu pilih ulang sebagian.',
        ]);

        return $ids;
    }

    /**
     * Alasan sebuah item tidak layak ditulis ulang, atau null bila layak.
     * Dipakai pratinjau (D1) dan eksekusi agar keduanya memakai aturan sama.
     */
    private function alasanTidakLayakRewrite(BeritaSinkronItem $item): ?string
    {
        if ($item->status !== BeritaSinkronItem::STATUS_MENUNGGU) {
            return 'bukan_menunggu';
        }

        if ($item->sudahDipromosikan()) {
            return 'sudah_promosi';
        }

        if ($item->status_rewrite === BeritaSinkronItem::REWRITE_DIJADWALKAN) {
            return 'sudah_antre';
        }

        $isi = (string) $item->isi_asli;
        $panjang = mb_strlen(strip_tags($isi));

        if ($panjang < 100) {
            return 'terlalu_pendek';
        }

        if ($panjang > 8000) {
            return 'terlalu_panjang';
        }

        if (preg_match('~<(iframe|video|audio|svg|canvas|object|embed|form|input|textarea|button|math)\b~i', $isi) === 1) {
            return 'media_interaktif';
        }

        return null;
    }

    /** @return array<string,string> label alasan tidak layak untuk UI. */
    public static function labelAlasanTidakLayak(): array
    {
        return [
            'bukan_menunggu' => 'bukan item menunggu',
            'sudah_promosi' => 'sudah masuk Berita',
            'sudah_antre' => 'sudah di antrean',
            'terlalu_pendek' => 'naskah < 100 karakter',
            'terlalu_panjang' => 'naskah > 8.000 karakter',
            'media_interaktif' => 'mengandung media interaktif',
            'tidak_ditemukan' => 'item tidak ditemukan',
        ];
    }

    /**
     * Hitung item layak dan statistik penolakan untuk pratinjau/eksekusi.
     *
     * @param  array<int,string>  $ids
     * @return array{layak:array<int,string>,dilewati:array<string,int>,karakter:int,satu_sumber:bool,sumber_id:?string,model_sumber:string}
     */
    private function hitungKelayakanRewrite(array $ids): array
    {
        $items = BeritaSinkronItem::query()
            ->with('sumber')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy(fn (BeritaSinkronItem $item): string => (string) $item->id);

        $layak = [];
        $dilewati = [];
        $karakter = 0;
        $sumber = [];

        foreach ($ids as $id) {
            $item = $items->get($id);

            if (! $item instanceof BeritaSinkronItem) {
                $dilewati['tidak_ditemukan'] = ($dilewati['tidak_ditemukan'] ?? 0) + 1;
                continue;
            }

            $alasan = $this->alasanTidakLayakRewrite($item);

            if ($alasan !== null) {
                $dilewati[$alasan] = ($dilewati[$alasan] ?? 0) + 1;
                continue;
            }

            $layak[] = $id;
            $karakter += mb_strlen(strip_tags((string) $item->isi_asli));
            $sumber[(string) $item->berita_sumber_id] = $item->sumber;
        }

        $satuSumber = count($sumber) === 1;
        $sumberId = $satuSumber ? (string) array_key_first($sumber) : null;
        $modelSumber = '';
        if ($satuSumber) {
            $objekSumber = $sumber[$sumberId] ?? null;
            $modelSumber = $objekSumber instanceof BeritaSumber ? trim((string) $objekSumber->model_ai) : '';
        }

        return [
            'layak' => $layak,
            'dilewati' => $dilewati,
            'karakter' => $karakter,
            'satu_sumber' => $satuSumber,
            'sumber_id' => $sumberId,
            'model_sumber' => $modelSumber,
        ];
    }

    /** Jumlah item rewrite yang sudah dijadwalkan hari ini (WIB), semua asal. */
    public function rewriteTerpakaiHariIni(): int
    {
        try {
            $awal = now()->timezone('Asia/Jakarta')->startOfDay()->utc();

            return (int) TulisUlangItemSinkron::query()
                ->where('dibuat_pada', '>=', $awal)
                ->where('status', '!=', TulisUlangItemSinkron::STATUS_DIBATALKAN)
                ->get(['item_ids'])
                ->sum(fn (TulisUlangItemSinkron $batch): int => count((array) $batch->item_ids));
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Plafon harian kumulatif rewrite yang dibaca dari pengaturan situs
     * `integrasi_berita_rewrite_maks_per_hari` (FR-21 D-9). Nilai kosong,
     * rusak, atau di luar rentang yang diterima jatuh ke bawaan 100 supaya
     * UI tidak pernah memperlihatkan angka yang tidak mungkin.
     */
    public function rewriteMaksPerHari(): int
    {
        try {
            $tersimpan = (int) trim((string) PengaturanSitus::ambil(
                self::KUNCI_REWRITE_MAKS_PER_HARI,
                (string) self::MAKS_REWRITE_PER_HARI_BAWAAN
            ));
        } catch (Throwable) {
            return self::MAKS_REWRITE_PER_HARI_BAWAAN;
        }

        if ($tersimpan < self::MAKS_REWRITE_PER_HARI_MIN || $tersimpan > self::MAKS_REWRITE_PER_HARI_MAKS) {
            return self::MAKS_REWRITE_PER_HARI_BAWAAN;
        }

        return $tersimpan;
    }

    /** Sisa plafon harian kumulatif rewrite (D1). */
    public function sisaRewriteHariIni(): int
    {
        return max(0, $this->rewriteMaksPerHari() - $this->rewriteTerpakaiHariIni());
    }

    /**
     * Kelompok item menurut model EFEKTIF yang benar-benar dipakai jalur
     * pengurasan antrian (K-5): aksi > `sumber.model_ai` > global
     * (`openrouter_model_berita` > `getModelResume()` > bawaan). Rantainya sama
     * dengan `prosesSatuItem()` + `BeritaGeneratorService::tulisUlang()`, jadi
     * batch campuran beberapa sumber dijumlahkan per model, bukan per satu model.
     *
     * @param  array<int,string>  $ids
     * @return array<string,array{jumlah:int,karakter:int}>
     */
    private function grupModelEfektif(array $ids): array
    {
        $grup = [];

        if ($ids === []) {
            return $grup;
        }

        $aksi = trim($this->modelAksiRewrite);
        $global = OpenRouterService::MODEL_BERITA_BAWAAN;

        try {
            $global = trim(app(OpenRouterService::class)->getModelBerita()) ?: $global;
        } catch (Throwable) {
            // Pertahankan bawaan.
        }

        try {
            $item = BeritaSinkronItem::query()->with('sumber')->whereIn('id', $ids)->get();
        } catch (Throwable) {
            return $grup;
        }

        foreach ($item as $baris) {
            $model = $aksi !== '' ? $aksi : trim((string) ($baris->sumber?->model_ai ?? ''));

            if ($model === '') {
                $model = $global;
            }

            $grup[$model]['jumlah'] = (int) ($grup[$model]['jumlah'] ?? 0) + 1;
            $grup[$model]['karakter'] = (int) ($grup[$model]['karakter'] ?? 0) + mb_strlen(strip_tags((string) $baris->isi_asli));
        }

        return $grup;
    }

    /** Harga model dari cache katalog saja: nol permintaan HTTP (FR-21/FR-22 K-5). */
    private function hargaModelDariCache(string $model): ?array
    {
        $id = trim($model);

        if ($id === '') {
            return null;
        }

        try {
            $katalog = app(OpenRouterService::class)->katalogModelTersimpan($this->kunciOpenRouter());
        } catch (Throwable) {
            return null;
        }

        $info = is_array($katalog) ? ($katalog[$id] ?? null) : null;

        if (! is_array($info) || ($info['prompt'] ?? null) === null || ($info['completion'] ?? null) === null) {
            return null;
        }

        return ['prompt' => (float) $info['prompt'], 'completion' => (float) $info['completion']];
    }

    /**
     * Estimasi biaya satu aksi tulis ulang.
     *
     * Biaya dijumlahkan per model efektif (K-5) dan memakai katalog tersimpan
     * sehingga pratinjau tidak pernah memicu permintaan HTTP. Bila model
     * cadangan diizinkan, angka dikali dua dan diberi label eksplisit
     * "perkiraan maksimum" karena satu item bisa menjadi dua panggilan.
     *
     * @param  array<string,array{jumlah:int,karakter:int}>  $perModel
     * @return array{prompt_token:int,completion_token:int,tersedia:bool,usd:?float,per_model:array<string,array{jumlah:int,karakter:int,usd:?float}>,cadangan:bool,maksimum:bool}
     */
    private function estimasiBiayaRewrite(array $perModel, bool $cadangan): array
    {
        $promptToken = 0;
        $completionToken = 0;
        $usd = 0.0;
        $semuaHarga = $perModel !== [];
        $rincian = [];

        foreach ($perModel as $model => $grup) {
            $jumlah = max(1, (int) ($grup['jumlah'] ?? 0));
            $karakter = max(0, (int) ($grup['karakter'] ?? 0));

            // Prompt sistem + skema JSON diperkirakan 2.600 karakter per item;
            // keluaran memakai batas `max_tokens` jalur rewrite (4.000).
            $prompt = (int) ceil(($karakter + 2600 * $jumlah) / 4);
            $completion = 4000 * $jumlah;
            $promptToken += $prompt;
            $completionToken += $completion;

            $harga = $this->hargaModelDariCache((string) $model);

            if ($harga === null) {
                $semuaHarga = false;
                $rincian[(string) $model] = ['jumlah' => $jumlah, 'karakter' => $karakter, 'usd' => null];

                continue;
            }

            $biaya = $prompt * $harga['prompt'] + $completion * $harga['completion'];
            $usd += $biaya;
            $rincian[(string) $model] = ['jumlah' => $jumlah, 'karakter' => $karakter, 'usd' => $biaya];
        }

        if ($cadangan && $semuaHarga) {
            $usd *= 2;
        }

        return [
            'prompt_token' => $promptToken,
            'completion_token' => $completionToken,
            'tersedia' => $semuaHarga,
            'usd' => $semuaHarga ? $usd : null,
            'per_model' => $rincian,
            'cadangan' => $cadangan,
            'maksimum' => $cadangan && $semuaHarga,
        ];
    }

    /** Model efektif aksi untuk pratinjau: aksi > sumber (bila satu sumber) > global. */
    private function modelEfektifAksi(array $kelayakan): string
    {
        $aksi = trim($this->modelAksiRewrite);

        if ($aksi !== '') {
            return $aksi;
        }

        if (($kelayakan['satu_sumber'] ?? false) && trim((string) $kelayakan['model_sumber']) !== '') {
            return trim((string) $kelayakan['model_sumber']);
        }

        try {
            return app(OpenRouterService::class)->getModelBerita();
        } catch (Throwable) {
            return OpenRouterService::MODEL_BERITA_BAWAAN;
        }
    }

    /**
     * Pratinjau biaya sebelum item masuk antrean browser (D1): tidak menulis ke
     * basis data dan tidak memanggil model AI. Satu-satunya permintaan jaringan
     * pada jalur ini adalah unduhan katalog model `/models` atas aksi pengguna
     * (FR-21 D-1); harga untuk estimasi dibaca dari cache katalog saja (K-5).
     * Tombol Jalankan memakai ulang perhitungan server.
     */
    public function siapkanBulkRewrite(): void
    {
        $this->aturKategoriTerbuka = false;
        $ids = $this->idTerpilihTervalidasi();

        if ($ids === []) {
            $this->konfirmasiRewrite = [];

            return;
        }

        // Aksi eksplisit pengguna: satu-satunya tempat halaman ini boleh
        // menghubungi endpoint /models (FR-21 D-1). Jalur render cache-only.
        $this->muatKatalogModel();

        $ids = array_slice($ids, 0, self::MAKS_PILIHAN_ITEM);
        $kelayakan = $this->hitungKelayakanRewrite($ids);
        $model = $this->modelEfektifAksi($kelayakan);
        $cadangan = $this->izinkanCadanganRewrite;
        $perModel = $this->grupModelEfektif($kelayakan['layak']);
        $estimasi = $this->estimasiBiayaRewrite($perModel, $cadangan);

        $this->konfirmasiRewrite = [
            'ids' => $kelayakan['layak'],
            'jumlah' => count($kelayakan['layak']),
            'dilewati' => $kelayakan['dilewati'],
            'model' => $model,
            'model_terpakai' => array_keys($perModel),
            'cadangan' => $cadangan,
            'panggilan' => count($kelayakan['layak']) * ($cadangan ? 2 : 1),
            'prompt_token' => $estimasi['prompt_token'],
            'completion_token' => $estimasi['completion_token'],
            'harga_tersedia' => $estimasi['tersedia'],
            'usd' => $estimasi['usd'],
            'maksimum' => $estimasi['maksimum'],
            'sisa_harian' => $this->sisaRewriteHariIni(),
            'plafon_harian' => $this->rewriteMaksPerHari(),
            'karakter' => (int) $kelayakan['karakter'],
        ];
    }

    /** Perbarui estimasi saat model/cadangan diubah pada panel pratinjau. */
    public function updatedModelAksiRewrite(): void
    {
        if ($this->konfirmasiRewrite !== []) {
            $this->siapkanBulkRewrite();
        }
    }

    public function updatedIzinkanCadanganRewrite(): void
    {
        if ($this->konfirmasiRewrite !== []) {
            $this->siapkanBulkRewrite();
        }
    }

    public function batalBulkRewrite(): void
    {
        $this->konfirmasiRewrite = [];
    }

    /**
     * Jalankan aksi massal: buat satu batch antrean, tandai item, lalu biarkan
     * browser memproses satu item per permintaan (D2). Tidak ada dispatch job
     * agar tidak bergantung pada `queue:work`.
     */
    public function jalankanBulkRewrite(): void
    {
        $ids = $this->idTerpilihTervalidasi();

        if ($ids === []) {
            $this->konfirmasiRewrite = [];

            return;
        }

        // Tidak mempercayai pratinjau di properti publik: hitung ulang.
        $ids = array_slice($ids, 0, self::MAKS_PILIHAN_ITEM);
        $kelayakan = $this->hitungKelayakanRewrite($ids);
        $layak = $kelayakan['layak'];

        if ($layak === []) {
            $this->konfirmasiRewrite = [];
            session()->flash('error', 'Tidak ada item yang layak ditulis ulang dari pilihan ini.');

            return;
        }

        $sisaHarian = $this->sisaRewriteHariIni();

        if ($sisaHarian <= 0) {
            $this->konfirmasiRewrite = [];
            session()->flash('error', 'Plafon harian rewrite AI (' . $this->rewriteMaksPerHari()
                . ' item) sudah terpakai. Coba lagi besok atau tunggu antrean selesai.');

            return;
        }

        $dipotongHarian = 0;
        if (count($layak) > $sisaHarian) {
            $dipotongHarian = count($layak) - $sisaHarian;
            $layak = array_slice($layak, 0, $sisaHarian);
        }

        $modelAksi = trim($this->modelAksiRewrite);
        $modelBatch = $modelAksi !== ''
            ? $modelAksi
            : (($kelayakan['satu_sumber'] ?? false) ? trim((string) $kelayakan['model_sumber']) : '');
        // Estimasi memakai model efektif per item (K-5), dihitung setelah
        // pemotongan plafon harian agar angkanya cocok dengan isi antrean.
        $perModel = $this->grupModelEfektif($layak);
        $estimasi = $this->estimasiBiayaRewrite($perModel, $this->izinkanCadanganRewrite);

        try {
            $batch = TulisUlangItemSinkron::create([
                'pengguna_id' => auth()->id(),
                'sumber_id' => $kelayakan['satu_sumber'] ? $kelayakan['sumber_id'] : null,
                'asal' => TulisUlangItemSinkron::ASAL_MANUAL,
                // FR-21 D1/§30.3: bulk rewrite memakai gaya jurnalistik.
                'gaya_bahasa' => 'jurnalistik',
                'gaya_judul' => 'jurnalistik',
                'gaya_isi' => 'jurnalistik',
                'model' => $modelBatch !== '' ? $modelBatch : null,
                'status' => TulisUlangItemSinkron::STATUS_MENUNGGU,
                'total' => count($layak),
                'item_ids' => $layak,
                'log' => [[
                    'meta' => 'konfigurasi',
                    'cadangan' => $this->izinkanCadanganRewrite,
                    'model' => $this->modelEfektifAksi($kelayakan),
                    'model_terpakai' => array_keys($perModel),
                    'estimasi_usd' => $estimasi['usd'],
                    'maksimum' => $estimasi['maksimum'],
                    // Karakter dan jumlah setelah pemotongan plafon: angka yang
                    // dilihat operator harus sama dengan item yang diantrikan.
                    'karakter' => array_sum(array_column($perModel, 'karakter')),
                    'jumlah' => count($layak),
                ]],
            ]);
        } catch (Throwable $e) {
            report($e);
            $this->konfirmasiRewrite = [];
            session()->flash('error', 'Antrean rewrite gagal dibuat. Silakan coba lagi.');

            return;
        }

        // Tandai item secara kondisional: item yang berubah status di tab lain
        // tidak boleh dipaksa masuk antrean.
        $tertanda = [];
        foreach ($layak as $id) {
            $berubah = BeritaSinkronItem::query()
                ->whereKey($id)
                ->where('status', BeritaSinkronItem::STATUS_MENUNGGU)
                ->where(function ($q): void {
                    $q->whereNull('media_berita_id')->orWhere('media_berita_id', '');
                })
                ->where(function ($q): void {
                    $q->whereNull('status_rewrite')
                        ->orWhere('status_rewrite', '!=', BeritaSinkronItem::REWRITE_DIJADWALKAN);
                })
                ->update([
                    'status_rewrite' => BeritaSinkronItem::REWRITE_DIJADWALKAN,
                    'alasan_rewrite' => null,
                    'diperbarui_pada' => now(),
                ]);

            if ($berubah > 0) {
                $tertanda[] = $id;
            }
        }

        if ($tertanda === []) {
            $batch->forceFill([
                'status' => TulisUlangItemSinkron::STATUS_GAGAL,
                'pesan' => 'Tidak ada item yang berhasil masuk antrean.',
                'selesai_pada' => now(),
            ])->save();

            $this->konfirmasiRewrite = [];
            session()->flash('error', 'Tidak ada item yang berhasil masuk antrean (status berubah di tab lain).');

            return;
        }

        if (count($tertanda) < count($layak)) {
            $batch->forceFill([
                'item_ids' => $tertanda,
                'total' => count($tertanda),
            ])->save();
        }

        $this->antreanBatchId = (string) $batch->id;
        $this->antreanDijeda = false;
        $this->konfirmasiRewrite = [];
        $this->aturKategoriTerbuka = false;
        $this->pilihItem = [];
        // Pengurasan browser berjalan di tab Antrian Rewrite.
        $this->tabAktif = 'antrian';

        $pesan = count($tertanda) . ' item masuk antrean rewrite AI (gaya jurnalistik). '
            . 'Antrean diproses otomatis satu per satu selama halaman ini terbuka.';

        if ($dipotongHarian > 0) {
            $pesan .= ' ' . $dipotongHarian . ' item tidak dijadwalkan karena plafon harian '
                . $this->rewriteMaksPerHari() . ' item.';
        }

        session()->flash('pesan', $pesan);
    }

    /**
     * Batch antrean yang masih hidup: menunggu, berjalan, atau dijeda.
     *
     * `dijeda` ikut dilaporkan sebagai batch aktif supaya monitor tetap
     * menampilkan lencana Dijeda beserta tombol Lanjutkan, dan supaya status
     * basis data menjadi satu-satunya sumber kebenaran kontrol antrian (K-4).
     */
    private function antreanBatchAktif(): ?TulisUlangItemSinkron
    {
        try {
            if ($this->antreanBatchId !== null) {
                $batch = TulisUlangItemSinkron::find($this->antreanBatchId);
                if ($batch !== null && ! $batch->sudahSelesai()) {
                    return $batch;
                }
            }

            // Hanya batch yang dibuat halaman ini (`asal = manual`) yang boleh
            // digerakkan browser. Batch `sinkron_tampung` dijalankan job antrean
            // Laravel; memprosesnya dari sini berisiko panggilan AI ganda.
            return TulisUlangItemSinkron::query()
                ->where('asal', TulisUlangItemSinkron::ASAL_MANUAL)
                ->whereIn('status', [
                    TulisUlangItemSinkron::STATUS_MENUNGGU,
                    TulisUlangItemSinkron::STATUS_MEMPROSES,
                    TulisUlangItemSinkron::STATUS_DIJEDA,
                ])
                ->orderByDesc('dibuat_pada')
                ->first();
        } catch (Throwable) {
            return null;
        }
    }

    /** Konfigurasi opt-in cadangan yang tersimpan di batch (meta log). */
    private function cadanganBatch(TulisUlangItemSinkron $batch): bool
    {
        foreach ((array) $batch->log as $entri) {
            if (is_array($entri) && ($entri['meta'] ?? '') === 'konfigurasi') {
                return (bool) ($entri['cadangan'] ?? false);
            }
        }

        return false;
    }

    /**
     * Proses tepat satu item dari batch aktif. Dipanggil `wire:poll` dari
     * browser; aman dipanggil berulang karena klaim memakai pembanding
     * `diproses` (compare-and-swap), bukan asumsi kunci cache lintas server.
     *
     * Gerbang jeda dibaca dari status basis data (K-4), bukan dari properti
     * komponen: tab yang dibuka ulang atau browser lain harus ikut berhenti,
     * dan `antreanDijeda` hanya menjadi jalan pintas lokal untuk permintaan
     * pertama setelah tombol ditekan.
     */
    public function prosesItemAntrean(): void
    {
        if ($this->antreanDijeda) {
            return;
        }

        $batch = $this->antreanBatchAktif();

        if ($batch === null || (string) $batch->asal !== TulisUlangItemSinkron::ASAL_MANUAL) {
            return;
        }

        if ($batch->sudahDijeda()) {
            return;
        }

        $this->antreanBatchId = (string) $batch->id;
        $this->prosesSatuItemBatch($batch);
    }

    private function prosesSatuItemBatch(TulisUlangItemSinkron $batch): void
    {
        for ($percobaan = 0; $percobaan < 3; $percobaan++) {
            $batch->refresh();

            if ($batch->sudahDijeda()) {
                // Batch dijeda: kursor dan kepemilikan item dibiarkan utuh
                // sampai operator menekan Lanjutkan (K-4). Tidak ada pelepasan
                // item dan tidak ada panggilan provider pada jalur ini.
                return;
            }

            if (! in_array($batch->status, [
                TulisUlangItemSinkron::STATUS_MENUNGGU,
                TulisUlangItemSinkron::STATUS_MEMPROSES,
            ], true)) {
                $this->lepasAntreanBilaCocok($batch);

                return;
            }

            $ids = array_values((array) $batch->item_ids);
            $cursor = (int) $batch->diproses;

            if ($cursor >= count($ids)) {
                $this->finalisasiBatch($batch);

                return;
            }

            // Item sebelumnya belum selesai diproses permintaan lain: tunggu,
            // kecuali prosesnya sudah terlalu lama (tab ditutup di tengah jalan).
            if ($cursor > 0) {
                $sebelumnya = BeritaSinkronItem::find($ids[$cursor - 1]);

                if ($sebelumnya !== null
                    && $sebelumnya->status_rewrite === BeritaSinkronItem::REWRITE_DIJADWALKAN) {
                    $batas = now()->subMinutes(2);

                    if ($batch->diperbarui_pada === null || $batch->diperbarui_pada->greaterThan($batas)) {
                        return;
                    }

                    $sebelumnya->forceFill([
                        'status_rewrite' => BeritaSinkronItem::REWRITE_GAGAL,
                        'alasan_rewrite' => 'Proses sebelumnya terhenti (tab ditutup). Jalankan ulang item ini.',
                        'diperbarui_pada' => now(),
                    ])->save();
                }
            }

            $klaim = TulisUlangItemSinkron::query()
                ->whereKey($batch->id)
                ->where('diproses', $cursor)
                ->whereIn('status', [
                    TulisUlangItemSinkron::STATUS_MENUNGGU,
                    TulisUlangItemSinkron::STATUS_MEMPROSES,
                ])
                ->update([
                    'diproses' => $cursor + 1,
                    'status' => TulisUlangItemSinkron::STATUS_MEMPROSES,
                    'dimulai_pada' => $batch->dimulai_pada ?? now(),
                    'diperbarui_pada' => now(),
                ]);

            if ($klaim === 0) {
                continue;
            }

            $this->prosesSatuItem((string) $batch->id, (string) $ids[$cursor]);

            return;
        }
    }

    /** Eksekusi satu item (paralel logika job) tanpa memakai antrean Laravel. */
    private function prosesSatuItem(string $batchId, string $itemId): void
    {
        $batch = TulisUlangItemSinkron::find($batchId);
        $item = BeritaSinkronItem::find($itemId);

        if ($batch === null) {
            return;
        }

        if ($item === null) {
            $this->catatItemBatch($batch, [
                'item_id' => $itemId,
                'judul' => 'Item tidak ditemukan',
                'status' => 'gagal',
                'pesan' => 'Item penampungan sudah dihapus atau tidak tersedia.',
            ], true);

            return;
        }

        if ($item->sudahDipromosikan() || $item->status === BeritaSinkronItem::STATUS_DITOLAK
            || $item->status_rewrite !== BeritaSinkronItem::REWRITE_DIJADWALKAN) {
            $this->catatItemBatch($batch, [
                'item_id' => (string) $item->id,
                'judul' => mb_substr((string) $item->judul_asli, 0, 120),
                'status' => 'dilewati',
                'pesan' => 'Item sudah dipromosikan/ditolak atau diproses sebelum gilirannya.',
            ]);

            return;
        }

        $sumber = $item->sumber;
        $model = trim((string) ($batch->model ?? ''));

        if ($model === '') {
            $modelTambahan = trim((string) ($sumber?->model_ai ?? ''));
            $model = $modelTambahan;
        }

        $gaya = (string) ($batch->gaya_bahasa ?: BeritaGeneratorService::GAYA_BAHASA_BAWAAN);
        $sebelum = [
            'judul' => (string) $item->judul_asli,
            'isi_konten' => (string) $item->isi_asli,
        ];
        $mulai = microtime(true);

        try {
            $hasil = app(BeritaGeneratorService::class)->tulisUlang(
                $sebelum['judul'],
                (string) ($item->ringkasan ?? ''),
                $sebelum['isi_konten'],
                $model !== '' ? $model : null,
                $gaya,
                (string) ($batch->gaya_judul ?: $gaya),
                (string) ($batch->gaya_isi ?: $gaya),
                $this->cadanganBatch($batch),
                $item->jejakMediaKonteks()
            );
        } catch (Throwable $e) {
            report($e);
            $hasil = [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghubungi layanan AI.',
            ];
        }

        $durasi = (int) round(microtime(true) - $mulai);

        // K-3: perintah operator yang masuk SELAMA panggilan provider sedang
        // berjalan lebih tinggi daripada hasil panggilan itu. Status batch
        // dibaca ulang sebelum ada tulisan ke basis data.
        $batch->refresh();
        $statusBatch = (string) $batch->status;

        if ($statusBatch === TulisUlangItemSinkron::STATUS_DIBATALKAN) {
            // `batalkanAntrean()` sudah melepas item ini ke `dilewati` beserta
            // alasannya. Hasil rewrite dibuang: tidak disimpan, tidak
            // dipromosikan, tidak menambah penghitung berhasil/gagal.
            $this->catatItemBatch($batch, [
                'item_id' => (string) $item->id,
                'judul' => mb_substr((string) $item->judul_asli, 0, 120),
                'status' => 'dilewati',
                'pesan' => 'Hasil dibuang (antrean dibatalkan).',
                'model' => (string) ($hasil['model'] ?? $model),
                'jumlah_permintaan' => (int) ($hasil['jumlah_permintaan'] ?? 1),
                'durasi' => $durasi,
            ]);

            return;
        }

        $dijedaSaatBerjalan = $statusBatch === TulisUlangItemSinkron::STATUS_DIJEDA;

        if ($hasil['success'] ?? false) {
            $naskah = is_array($hasil['hasil'] ?? null) ? $hasil['hasil'] : [];
            $judulBaru = trim((string) ($naskah['judul'] ?? ''));
            $isiBaru = trim((string) ($naskah['isi_konten'] ?? ''));

            if ($isiBaru !== '') {
                try {
                    $tersih = trim((string) (app(KontenBeritaService::class)->bersihkanBoilerplate($isiBaru)['html'] ?? ''));
                    $isiBaru = $tersih !== '' ? $tersih : $isiBaru;
                } catch (Throwable) {
                    // Biarkan hasil apa adanya bila pembersih gagal.
                }
            }

            $item->forceFill([
                'judul_hasil' => $judulBaru !== '' ? mb_substr($judulBaru, 0, 255) : null,
                'isi_hasil' => $isiBaru !== '' ? $isiBaru : null,
                'sebelum_rewrite' => $sebelum,
                'sesudah_rewrite' => [
                    'judul' => $judulBaru !== '' ? $judulBaru : $sebelum['judul'],
                    'isi_konten' => $isiBaru !== '' ? $isiBaru : $sebelum['isi_konten'],
                    'mirip_tingkat' => app(BeritaGeneratorService::class)->miripTingkat($sebelum['judul'], $judulBaru),
                    'model' => (string) ($hasil['model'] ?? $model),
                    'fallback' => (bool) ($hasil['fallback'] ?? false),
                    'jumlah_permintaan' => (int) ($hasil['jumlah_permintaan'] ?? 1),
                ],
                'status_rewrite' => BeritaSinkronItem::REWRITE_BERHASIL,
                'alasan_rewrite' => null,
                'diperbarui_pada' => now(),
            ])->save();

            $this->catatItemBatch($batch, [
                'item_id' => (string) $item->id,
                'judul' => mb_substr((string) $item->judul_tampil, 0, 120),
                'status' => 'berhasil',
                'pesan' => ((string) ($hasil['message'] ?? 'Naskah berhasil ditulis ulang.'))
                    .($dijedaSaatBerjalan ? ' Hasil disimpan; promosi otomatis ditunda karena antrian dijeda.' : ''),
                'model' => (string) ($hasil['model'] ?? $model),
                'mirip_tingkat' => app(BeritaGeneratorService::class)->miripTingkat($sebelum['judul'], $judulBaru),
                'jumlah_permintaan' => (int) ($hasil['jumlah_permintaan'] ?? 1),
                'fallback' => (bool) ($hasil['fallback'] ?? false),
                'durasi' => $durasi,
            ], false, true);

            if (! $dijedaSaatBerjalan) {
                $this->promosikanOtomatisBilaPerlu($item->refresh());
            }
        } else {
            $pesan = (string) ($hasil['message'] ?? 'AI gagal menulis ulang naskah.');

            $item->forceFill([
                'sebelum_rewrite' => $sebelum,
                'sesudah_rewrite' => null,
                'status_rewrite' => BeritaSinkronItem::REWRITE_GAGAL,
                'alasan_rewrite' => mb_substr($pesan, 0, 500),
                'diperbarui_pada' => now(),
            ])->save();

            $this->catatItemBatch($batch, [
                'item_id' => (string) $item->id,
                'judul' => mb_substr((string) $item->judul_asli, 0, 120),
                'status' => 'gagal',
                'pesan' => $pesan,
                'model' => (string) ($hasil['model'] ?? $model),
                'jumlah_permintaan' => (int) ($hasil['jumlah_permintaan'] ?? 1),
                'fallback' => (bool) ($hasil['fallback'] ?? false),
                'durasi' => $durasi,
            ], true);
        }
    }

    /**
     * Tambah entri log batch + naikkan penghitung. `gagal` dipakai untuk
     * kegagalan nyata; entri dilewati tidak menambah penghitung.
     *
     * Penghitung `berhasil`/`gagal` dinaikkan atomik di sisi basis data (M-6):
     * permintaan browser yang saling menimpa tidak lagi saling menghapus hasil
     * hitung. Penulisan array `log` tetap usahaterbaik (bisa kehilangan satu
     * entri saat dua permintaan bertumpuk) dan karenanya BUKAN dasar angka yang
     * ditampilkan monitor.
     *
     * @param  array<string,mixed>  $entri
     */
    private function catatItemBatch(TulisUlangItemSinkron $batch, array $entri, bool $gagal = false, bool $berhasil = false): void
    {
        $penghitung = array_filter([
            'gagal' => $gagal ? 1 : 0,
            'berhasil' => $berhasil ? 1 : 0,
        ]);

        foreach ($penghitung as $kolom => $tambah) {
            try {
                TulisUlangItemSinkron::query()->whereKey($batch->id)->increment($kolom, $tambah);
            } catch (Throwable $e) {
                report($e);
            }
        }

        try {
            $terbaru = TulisUlangItemSinkron::query()->whereKey($batch->id)->first();

            if ($terbaru !== null) {
                $terbaru->log = array_slice([...((array) $terbaru->log), $entri], -200);
                $terbaru->save();
            }
        } catch (Throwable $e) {
            report($e);
        }

        $batch->refresh();
    }

    private function finalisasiBatch(TulisUlangItemSinkron $batch): void
    {
        $batch->refresh();

        if (! in_array($batch->status, [
            TulisUlangItemSinkron::STATUS_MENUNGGU,
            TulisUlangItemSinkron::STATUS_MEMPROSES,
        ], true)) {
            $this->lepasAntreanBilaCocok($batch);

            return;
        }

        if ((int) $batch->diproses < count((array) $batch->item_ids)) {
            return;
        }

        $batch->forceFill([
            'status' => TulisUlangItemSinkron::STATUS_SELESAI,
            'selesai_pada' => now(),
            'pesan' => sprintf(
                '%d berhasil, %d gagal dari %d item.',
                (int) $batch->berhasil,
                (int) $batch->gagal,
                (int) $batch->total
            ),
        ])->save();

        $this->lepasAntreanBilaCocok($batch);
    }

    private function lepasAntreanBilaCocok(TulisUlangItemSinkron $batch): void
    {
        if ($this->antreanBatchId === (string) $batch->id) {
            $this->antreanBatchId = null;
            $this->antreanDijeda = false;
        }
    }

    /** Promosi otomatis pasca-rewrite, sama dengan perilaku job (tanpa perubahan). */
    private function promosikanOtomatisBilaPerlu(BeritaSinkronItem $item): void
    {
        $sumber = $item->sumber;

        if (! $sumber instanceof BeritaSumber || ! $sumber->promosiOtomatisAktif()) {
            return;
        }

        try {
            app(PromosiSinkronBerita::class)->promosikanOtomatis($item);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Jeda antrean (K-4).
     *
     * Status `dijeda` ditulis ke basis data, bukan hanya ke properti komponen,
     * sehingga permintaan `wire:poll` berikutnya dari tab mana pun berhenti
     * menguras antrian. Item tetap menjadi milik batch (tidak dilepas, tidak
     * ditandai apa pun) dan kursor `diproses` tidak berubah.
     */
    public function jedaAntrean(): void
    {
        $batch = $this->antreanBatchAktif();

        if ($batch === null) {
            return;
        }

        $this->antreanBatchId = (string) $batch->id;

        $berubah = TulisUlangItemSinkron::query()
            ->whereKey($batch->id)
            ->whereIn('status', [
                TulisUlangItemSinkron::STATUS_MENUNGGU,
                TulisUlangItemSinkron::STATUS_MEMPROSES,
            ])
            ->update([
                'status' => TulisUlangItemSinkron::STATUS_DIJEDA,
                'pesan' => 'Dijeda operator — antrian berhenti sampai ditekan Lanjutkan.',
                'diperbarui_pada' => now(),
            ]);

        $batch->refresh();
        $this->antreanDijeda = $berubah > 0 || $batch->sudahDijeda();
    }

    /**
     * Lanjutkan antrean (K-4).
     *
     * Kursor `diproses` sengaja tidak disentuh: item yang sudah selesai tidak
     * ditulis ulang dua kali. Batch yang belum pernah berjalan kembali ke
     * `menunggu`, batch yang sudah berjalan ke `memproses`.
     */
    public function lanjutkanAntrean(?string $batchId = null): void
    {
        $batch = $batchId !== null ? TulisUlangItemSinkron::find($batchId) : $this->antreanBatchAktif();

        if ($batch === null || $batch->sudahSelesai()) {
            session()->flash('error', 'Tidak ada antrean rewrite yang dapat dilanjutkan.');

            return;
        }

        TulisUlangItemSinkron::query()
            ->whereKey($batch->id)
            ->where('status', TulisUlangItemSinkron::STATUS_DIJEDA)
            ->update([
                'status' => (int) $batch->diproses > 0
                    ? TulisUlangItemSinkron::STATUS_MEMPROSES
                    : TulisUlangItemSinkron::STATUS_MENUNGGU,
                'pesan' => null,
                'diperbarui_pada' => now(),
            ]);

        $this->antreanBatchId = (string) $batch->id;
        $this->antreanDijeda = false;
        session()->flash('pesan', 'Antrean rewrite dilanjutkan.');
    }

    /**
     * Batalkan antrean.
     *
     * SEMUA item milik batch yang masih berlabel `dijadwalkan` dilepas seketika
     * (FR-21 D-4), termasuk item yang sedang berjalan — yaitu item yang sudah
     * diklaim (`diproses` maju) tetapi hasilnya belum tersimpan. Tanpa pelepasan
     * ini item mengambang tanpa pemilik sampai penimbang yatim bekerja 10 menit
     * kemudian, dan tombol Tulis Ulang AI tetap terkunci.
     *
     * Status hasil: `dilewati` (bukan `gagal`). Item tersebut memang tidak
     * sampai ditulis ulang dan tidak ada kegagalan provider yang dilaporkan,
     * sehingga label "AI dilewati" lebih jujur daripada "AI gagal" dan tetap
     * konsisten dengan item sisa yang belum mulai. Item yang sudah selesai
     * (`berhasil`/`gagal`) tidak disentuh, dan tidak ada panggilan AI pada
     * jalur ini.
     *
     * Karena status batch ditulis ke basis data, hasil panggilan provider yang
     * terlambat datang (permintaan pembatalan sudah diproses saat panggilan
     * masih berjalan) dibuang oleh `prosesSatuItem()` dan tidak dipromosikan
     * (FR-21/FR-22 K-3).
     */
    public function batalkanAntrean(?string $batchId = null): void
    {
        $batch = TulisUlangItemSinkron::find($batchId ?? $this->antreanBatchId ?? '');

        if ($batch === null) {
            session()->flash('error', 'Antrean rewrite tidak ditemukan.');

            return;
        }

        if ($batch->sudahSelesai()) {
            $ini = array_values(array_map('strval', (array) $batch->item_ids));

            if ($ini !== []) {
                $lepasSeketika = BeritaSinkronItem::query()
                    ->whereIn('id', $ini)
                    ->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)
                    ->update([
                        'status_rewrite' => BeritaSinkronItem::REWRITE_DILEWATI,
                        'alasan_rewrite' => 'Dibatalkan operator sebelum ditulis ulang.',
                        'diperbarui_pada' => now(),
                    ]);

                if ($lepasSeketika > 0) {
                    session()->flash('pesan', $lepasSeketika . ' item dilepas dari antrean yang sudah berhenti.');
                }
            }

            $this->lepasAntreanBilaCocok($batch);

            return;
        }

        $ids = array_values(array_map('strval', (array) $batch->item_ids));
        $cursor = (int) $batch->diproses;
        $sisa = array_slice($ids, $cursor);
        $sedangBerjalan = array_slice($ids, 0, $cursor);

        $batch->forceFill([
            'status' => TulisUlangItemSinkron::STATUS_DIBATALKAN,
            'pesan' => 'Dibatalkan operator. ' . count($sisa) . ' item belum ditulis ulang.',
            'selesai_pada' => now(),
        ])->save();

        $dilepas = 0;
        $dilepasBerjalan = 0;

        if ($sisa !== []) {
            $dilepas += (int) BeritaSinkronItem::query()
                ->whereIn('id', $sisa)
                ->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)
                ->update([
                    'status_rewrite' => BeritaSinkronItem::REWRITE_DILEWATI,
                    'alasan_rewrite' => 'Dibatalkan operator sebelum ditulis ulang.',
                    'diperbarui_pada' => now(),
                ]);
        }

        if ($sedangBerjalan !== []) {
            $dilepasBerjalan = (int) BeritaSinkronItem::query()
                ->whereIn('id', $sedangBerjalan)
                ->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)
                ->update([
                    'status_rewrite' => BeritaSinkronItem::REWRITE_DILEWATI,
                    'alasan_rewrite' => 'Dibatalkan operator saat item ini sedang berjalan; hasil rewrite tidak tersimpan.',
                    'diperbarui_pada' => now(),
                ]);
            $dilepas += $dilepasBerjalan;
        }

        $this->lepasAntreanBilaCocok($batch);

        $pesan = 'Antrean rewrite dibatalkan. ' . $dilepas . ' item dilepas dari antrean dan dapat dijadwalkan ulang';

        if ($dilepasBerjalan > 0) {
            $pesan .= ' — termasuk item yang sedang berjalan; hasil tulis ulangnya dibuang dan tidak dipublikasikan';
        }

        session()->flash('pesan', $pesan . '.');
    }

    /**
     * Item `dijadwalkan` yang tidak lagi dimiliki batch hidup (mis. batch
     * hilang/dibatalkan di luar jalur ini) dilepas agar tidak memblokir tombol
     * Tulis Ulang AI selamanya.
     *
     * Batch `dijeda` tetap dianggap memiliki itemnya (K-4): jeda bukan akhir
     * antrian, jadi item tidak boleh dilepas hanya karena tab ditutup lama.
     *
     * Hasil: `dilewati`, bukan `gagal` (M-10). Tidak ada balasan provider yang
     * dilaporkan gagal untuk item ini, sehingga label "AI dilewati" tidak
     * dibaca operator sebagai kegagalan berbayar. Item yang benar-benar sedang
     * dikirim ke provider ketika tab ditutup tetap ditandai `gagal` oleh jalur
     * pemulihan di `prosesSatuItemBatch()`.
     */
    private function tandaiRewriteYatim(): void
    {
        try {
            $aktif = TulisUlangItemSinkron::query()
                ->whereIn('status', [
                    TulisUlangItemSinkron::STATUS_MENUNGGU,
                    TulisUlangItemSinkron::STATUS_MEMPROSES,
                    TulisUlangItemSinkron::STATUS_DIJEDA,
                ])
                ->get(['item_ids'])
                ->flatMap(fn (TulisUlangItemSinkron $batch): array => (array) $batch->item_ids)
                ->filter()
                ->map(fn ($id): string => (string) $id)
                ->unique()
                ->values()
                ->all();

            BeritaSinkronItem::query()
                ->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)
                ->where('diperbarui_pada', '<', now()->subMinutes(10))
                ->when($aktif !== [], fn ($query) => $query->whereNotIn('id', $aktif))
                ->update([
                    'status_rewrite' => BeritaSinkronItem::REWRITE_DILEWATI,
                    'alasan_rewrite' => 'Antrean berhenti sebelum item ini selesai ditulis ulang.',
                    'diperbarui_pada' => now(),
                ]);
        } catch (Throwable) {
            // Tabel belum siap: abaikan.
        }
    }

    /** Simpan kategori satu baris (FR-22 kontrak 2). */
    public function simpanKategoriItem(string $id, string $kategoriId = ''): void
    {
        $kategoriId = trim($kategoriId);

        if ($kategoriId !== '') {
            $valid = KategoriBerita::query()->whereKey($kategoriId)->exists();

            if (! $valid) {
                session()->flash('error', 'Kategori yang dipilih tidak ditemukan.');

                return;
            }
        }

        $berubah = BeritaSinkronItem::query()
            ->whereKey($id)
            ->where('status', BeritaSinkronItem::STATUS_MENUNGGU)
            ->where(function ($q): void {
                $q->whereNull('media_berita_id')->orWhere('media_berita_id', '');
            })
            ->update([
                'kategori_id' => $kategoriId !== '' ? $kategoriId : null,
                'diperbarui_pada' => now(),
            ]);

        if ($berubah === 0) {
            session()->flash('error', 'Kategori hanya dapat diubah untuk item menunggu yang belum masuk Berita.');

            return;
        }

        session()->flash('pesan', 'Kategori item diperbarui.');
    }

    /** Buka panel aksi massal "Atur Kategori". */
    public function bukaAturKategori(): void
    {
        $this->idTerpilihTervalidasi();
        $this->konfirmasiRewrite = [];
        $this->aturKategoriTerbuka = true;
    }

    public function batalAturKategori(): void
    {
        $this->aturKategoriTerbuka = false;
        $this->kategoriMassal = '';
    }

    /**
     * Aksi massal FR-22: satu UPDATE kategori untuk item terpilih, tanpa
     * menyentuh `status_rewrite`, tanpa AI, tanpa publikasi.
     */
    public function aturKategoriMassal(): void
    {
        $ids = $this->idTerpilihTervalidasi();

        if ($ids === []) {
            $this->aturKategoriTerbuka = false;

            return;
        }

        $this->validate([
            'kategoriMassal' => 'required|uuid|exists:media_kategori_berita,id',
        ], [
            'kategoriMassal.required' => 'Pilih kategori terlebih dahulu.',
            'kategoriMassal.exists' => 'Kategori yang dipilih tidak valid.',
            'kategoriMassal.uuid' => 'Kategori yang dipilih tidak valid.',
        ]);

        $ids = array_slice($ids, 0, self::MAKS_PILIHAN_ITEM);

        $jumlah = BeritaSinkronItem::query()
            ->whereIn('id', $ids)
            ->where('status', BeritaSinkronItem::STATUS_MENUNGGU)
            ->where(function ($q): void {
                $q->whereNull('media_berita_id')->orWhere('media_berita_id', '');
            })
            ->update([
                'kategori_id' => $this->kategoriMassal,
                'diperbarui_pada' => now(),
            ]);

        session()->flash(
            $jumlah > 0 ? 'pesan' : 'error',
            $jumlah > 0
                ? $jumlah . ' item diperbarui kategorinya.'
                : 'Tidak ada item menunggu yang dapat diberi kategori dari pilihan ini.'
        );

        $this->pilihItem = [];
        $this->aturKategoriTerbuka = false;
        $this->kategoriMassal = '';
    }

    /**
     * Query daftar item penampungan sesuai filter tab (maks 50 baris tampil).
     */
    private function daftarItemQuery()
    {
        $cari = trim($this->cariItem);

        return BeritaSinkronItem::query()
            ->status($this->filterStatusItem)
            ->untukSumber($this->filterSumberItem)
            ->bulan($this->filterBulanItem !== '' ? $this->filterBulanItem : null)
            ->when($cari !== '', function ($query) use ($cari): void {
                $teks = '%' . $cari . '%';
                $query->where(function ($q) use ($teks): void {
                    $q->where('judul_asli', 'like', $teks)
                        ->orWhere('judul_hasil', 'like', $teks)
                        ->orWhere('sumber_nama', 'like', $teks);
                });
            })
            ->orderByDesc('dibuat_pada');
    }

    /**
     * Kunci API OpenRouter dari pengaturan, dipakai hanya sebagai penentu
     * bucket cache katalog + harga (FR-21 D-6). Nilainya tidak pernah dikirim
     * ke view, log, atau properti Livewire.
     */
    private function kunciOpenRouter(): string
    {
        try {
            return trim((string) PengaturanSitus::ambil('openrouter_api_key', ''));
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Pilihan model per aksi (M1–M3, D-1, D-5).
     *
     * Jalur render hanya membaca cache katalog (`katalogModelTersimpan`) sehingga
     * tidak pernah memicu permintaan HTTP. Katalog live diunduh pada aksi
     * eksplisit lewat `muatKatalogModel()`. Selama cache dingin, yang ditampilkan
     * adalah model kurasi + model tersimpan dengan penanda `offline`.
     *
     * Setiap model muncul tepat satu kali dan `value`-nya adalah id apa adanya;
     * varian batch (`id:batch`) disaring karena bukan model panggilan chat.
     *
     * @return array{grup:array<string,array<string,string>>,offline:bool}
     */
    private function katalogModelAksi(): array
    {
        $grup = ['Model pilihan' => $this->modelPilihanAksi()];

        $katalog = [];
        try {
            $katalog = app(OpenRouterService::class)->katalogModelTersimpan($this->kunciOpenRouter());
        } catch (Throwable) {
            $katalog = [];
        }

        $live = [];
        foreach ($katalog as $id => $info) {
            $id = (string) $id;

            if ($id === '' || isset($grup['Model pilihan'][$id]) || str_ends_with($id, ':batch')) {
                continue;
            }

            $nama = trim((string) ($info['nama'] ?? ''));
            $live[$id] = $nama !== '' ? $nama : $id;
        }

        if ($live !== []) {
            uasort($live, 'strcasecmp');
            $grup['Katalog Live'] = $live;
        }

        return [
            'grup' => $grup,
            'offline' => $katalog === [],
        ];
    }

    /**
     * Daftar model yang selalu tersedia tanpa jaringan: kurasi bawaan (urutan
     * apa adanya, tidak diurutkan ulang) + model global + pilihan aksi saat ini.
     *
     * @return array<string,string>
     */
    private function modelPilihanAksi(): array
    {
        $pilihan = OpenRouterService::DAFTAR_MODEL_BAWAAN;

        foreach ([
            trim((string) PengaturanSitus::ambil('openrouter_model_berita', '')),
            trim($this->modelAksiRewrite),
        ] as $model) {
            if ($model !== '' && ! array_key_exists($model, $pilihan)) {
                $pilihan[$model] = $model.' (model tersimpan)';
            }
        }

        return $pilihan;
    }

    /**
     * Unduh katalog model (satu-satunya jalur permintaan `/models` dari halaman
     * ini). Dipanggil aksi eksplisit: membuka pratinjau tulis ulang atau tombol
     * muat ulang daftar model. Kegagalan tidak di-cache sehingga bisa dicoba
     * lagi, dan tidak pernah menghentikan aksi rewrite.
     */
    public function muatKatalogModel(bool $paksaPerbarui = false): void
    {
        try {
            app(OpenRouterService::class)->katalogModel($this->kunciOpenRouter(), $paksaPerbarui);
        } catch (Throwable) {
            // Katalog gagal: pemilih model tetap memakai daftar kurasi.
        }
    }

    /** Tombol "Muat ulang daftar model" pada panel pratinjau. */
    public function muatUlangKatalogModel(): void
    {
        $this->muatKatalogModel(true);

        $jumlah = count($this->katalogModelAksi()['grup']['Katalog Live'] ?? []);

        session()->flash($jumlah > 0 ? 'pesan' : 'error', $jumlah > 0
            ? 'Daftar model dimuat ulang: '.$jumlah.' model dari katalog live tersedia.'
            : 'Daftar model dari OpenRouter belum dapat dimuat — sementara memakai daftar model pilihan.');
    }

    /**
     * Data tab Antrian Rewrite (D3): batch aktif atau batch terakhir, dengan
     * status per item diturunkan dari log batch dan kolom item.
     *
     * @return array{batch:?TulisUlangItemSinkron,konfigurasi:array<string,mixed>,baris:array<int,array<string,mixed>>,aktif:bool,dijeda:bool}
     */
    private function dataAntreanRewrite(): array
    {
        $batch = $this->antreanBatchAktif();
        $aktif = $batch !== null;

        if ($batch === null) {
            try {
                $batch = TulisUlangItemSinkron::query()->orderByDesc('dibuat_pada')->first();
            } catch (Throwable) {
                $batch = null;
            }
        }

        if (! $batch instanceof TulisUlangItemSinkron) {
            return [
                'batch' => null,
                'konfigurasi' => [],
                'baris' => [],
                'aktif' => false,
                'dijeda' => false,
            ];
        }

        $konfigurasi = [];
        $logPerItem = [];

        foreach ((array) $batch->log as $entri) {
            if (! is_array($entri)) {
                continue;
            }

            if (($entri['meta'] ?? '') === 'konfigurasi') {
                $konfigurasi = $entri;
                continue;
            }

            $id = (string) ($entri['item_id'] ?? '');

            if ($id !== '') {
                $logPerItem[$id] = $entri;
            }
        }

        $ids = array_values(array_map('strval', (array) $batch->item_ids));
        $items = $ids === []
            ? collect()
            : BeritaSinkronItem::query()->whereIn('id', $ids)->get()
                ->keyBy(fn (BeritaSinkronItem $item): string => (string) $item->id);
        $cursor = (int) $batch->diproses;
        $baris = [];

        foreach ($ids as $posisi => $id) {
            $item = $items->get($id);
            $log = $logPerItem[$id] ?? null;
            $status = null;

            if (is_array($log) && in_array($log['status'] ?? '', ['berhasil', 'gagal', 'dilewati'], true)) {
                $status = (string) $log['status'];
            } elseif (! $item instanceof BeritaSinkronItem) {
                $status = 'hilang';
            } elseif ($item->status_rewrite === BeritaSinkronItem::REWRITE_BERHASIL) {
                $status = 'berhasil';
            } elseif ($item->status_rewrite === BeritaSinkronItem::REWRITE_GAGAL) {
                $status = 'gagal';
            } elseif ($item->status_rewrite === BeritaSinkronItem::REWRITE_DILEWATI) {
                $status = 'dilewati';
            } elseif ($item->sudahDipromosikan()) {
                $status = 'dilewati';
            } elseif ($posisi < $cursor) {
                $status = 'memproses';
            } else {
                $status = 'menunggu';
            }

            $sesudah = $item instanceof BeritaSinkronItem && is_array($item->sesudah_rewrite)
                ? $item->sesudah_rewrite
                : [];

            $baris[] = [
                'item_id' => $id,
                'judul' => (string) ($item?->judul_tampil ?? $log['judul'] ?? 'Item tidak ditemukan'),
                'status' => $status,
                'model' => (string) ($log['model'] ?? $sesudah['model'] ?? ''),
                'durasi' => isset($log['durasi']) ? (int) $log['durasi'] : null,
                'jumlah_permintaan' => (int) ($log['jumlah_permintaan'] ?? $sesudah['jumlah_permintaan'] ?? 1),
                'fallback' => (bool) ($log['fallback'] ?? $sesudah['fallback'] ?? false),
                'pesan' => (string) ($item?->alasan_rewrite ?? $log['pesan'] ?? ''),
            ];
        }

        return [
            'batch' => $batch,
            'konfigurasi' => $konfigurasi,
            'baris' => $baris,
            'aktif' => $aktif && ! $batch->sudahSelesai(),
            'dijeda' => $batch->sudahDijeda(),
        ];
    }

    public function render()
    {
        $daftarSumber = BeritaSumber::query()
            ->with('kategori')
            ->orderBy('nama')
            ->get();

        $kunciTersimpan = [];
        $kunciMask = [];
        try {
            $kunciPengaturan = $daftarSumber->map(fn (BeritaSumber $s) => $s->kunciPengaturanApiKey())->all();
            $nilaiKunci = $kunciPengaturan === []
                ? collect()
                : PengaturanSitus::query()->whereIn('kunci_pengaturan', $kunciPengaturan)
                    ->pluck('nilai_pengaturan', 'kunci_pengaturan');

            foreach ($daftarSumber as $sumber) {
                $nilai = trim((string) ($nilaiKunci[$sumber->kunciPengaturanApiKey()] ?? ''));
                $kunciTersimpan[$sumber->id] = $nilai !== '';
                $kunciMask[$sumber->id] = $nilai === ''
                    ? ''
                    : (strlen($nilai) >= 8 ? str_repeat('•', 8) . substr($nilai, -4) : str_repeat('•', 8));
            }
        } catch (Throwable) {
            // Tabel pengaturan belum siap: tampilkan tanpa mask.
        }

        $daftarBatch = BeritaSinkronBatch::query()
            ->with('sumber')
            ->orderByDesc('dibuat_pada')
            ->limit(20)
            ->get();

        $detailBatch = $this->detailBatchId
            ? BeritaSinkronBatch::with('sumber')->find($this->detailBatchId)
            : null;

        $adaBatchAktif = BeritaSinkronBatch::query()
            ->whereIn('status', [BeritaSinkronBatch::STATUS_MENUNGGU, BeritaSinkronBatch::STATUS_MEMPROSES])
            ->exists();

        $jumlahJobs = 0;
        try {
            $jumlahJobs = (int) DB::table('jobs')->count();
        } catch (Throwable) {
            // Tabel jobs tidak tersedia (mis. driver non-database).
        }

        $jumlahJatuhTempo = 0;
        $terakhirSinkron = null;
        try {
            $jumlahJatuhTempo = $daftarSumber
                ->filter(fn (BeritaSumber $s) => $s->aktif && $s->sinkron_otomatis && $s->jatuhTempo())
                ->count();

            $terakhir = $daftarSumber->max('terakhir_sinkron_at');
            $terakhirSinkron = $terakhir ? \Illuminate\Support\Carbon::parse($terakhir) : null;
        } catch (Throwable) {
            // Abaikan kegagalan tampilan status.
        }

        $modelGlobal = trim((string) PengaturanSitus::ambil('openrouter_model_berita', ''));
        $daftarModel = OpenRouterService::DAFTAR_MODEL_BAWAAN;
        if ($modelGlobal !== '' && !array_key_exists($modelGlobal, $daftarModel)) {
            $daftarModel[$modelGlobal] = $modelGlobal;
        }

        $daftarItem = $this->daftarItemQuery()->with('sumber')->limit(50)->get();

        // FR-21 M1–M5: pilihan model per aksi + FR-21 D3: monitor antrean
        // rewrite yang digerakkan browser.
        //
        // FR-21/FR-22 M-10: penimbang item yatim ikut bekerja saat tab
        // Penampungan atau Antrian dirender, bukan hanya saat halaman dibuka.
        // Tanpa ini operator yang membiarkan tab terbuka melihat item
        // "dijadwalkan" tanpa pemilik selamanya.
        if (in_array($this->tabAktif, ['penampungan', 'antrian'], true)) {
            $this->tandaiRewriteYatim();
        }

        $katalogModelAksi = $this->katalogModelAksi();
        $dataAntrean = $this->dataAntreanRewrite();
        $modelGlobalLabel = $modelGlobal !== '' ? $modelGlobal : OpenRouterService::MODEL_BERITA_BAWAAN;

        // Satu baris ringkasan progres di tab Penampungan (D3): hanya batch
        // yang masih berjalan atau batch terakhir dalam 24 jam terakhir.
        $ringkasanRewrite = null;
        if ($dataAntrean['batch'] instanceof TulisUlangItemSinkron) {
            $batchRingkas = $dataAntrean['batch'];
            $masihBerjalan = $dataAntrean['aktif'];
            $dalamSehari = $batchRingkas->dibuat_pada !== null
                && $batchRingkas->dibuat_pada->greaterThan(now()->subDay());

            if ($masihBerjalan || $dalamSehari) {
                $ringkasanRewrite = [
                    'batch_id' => (string) $batchRingkas->id,
                    'status' => (string) $batchRingkas->status,
                    'aktif' => $masihBerjalan,
                    'selesai' => min((int) $batchRingkas->diproses, (int) $batchRingkas->total),
                    'total' => (int) $batchRingkas->total,
                    'berhasil' => (int) $batchRingkas->berhasil,
                    'gagal' => (int) $batchRingkas->gagal,
                    'usd' => $dataAntrean['konfigurasi']['estimasi_usd'] ?? null,
                    'maksimum' => (bool) ($dataAntrean['konfigurasi']['maksimum'] ?? false),
                    'dijeda' => $dataAntrean['dijeda'],
                ];
            }
        }

        $statItem = [
            'menunggu' => 0,
            'draft' => 0,
            'terbit' => 0,
            'ditolak' => 0,
        ];
        $adaRewriteAktif = false;
        $kategoriCadangan = '';
        $keywordSumber = $this->keywordSumberId !== null
            ? $daftarSumber->firstWhere('id', $this->keywordSumberId)
            : null;

        // §25.4 — satu query agregat untuk semua baris kuota harian di halaman ini.
        $kuotaPeta = $this->kuotaSemua();

        try {
            $statItem = [
                'menunggu' => BeritaSinkronItem::query()->where('status', BeritaSinkronItem::STATUS_MENUNGGU)->count(),
                'draft' => BeritaSinkronItem::query()->where('status', BeritaSinkronItem::STATUS_DRAFT)->count(),
                'terbit' => BeritaSinkronItem::query()->where('status', BeritaSinkronItem::STATUS_TERBIT)->count(),
                'ditolak' => BeritaSinkronItem::query()->where('status', BeritaSinkronItem::STATUS_DITOLAK)->count(),
            ];

            $adaRewriteAktif = TulisUlangItemSinkron::query()
                ->whereIn('status', [
                    TulisUlangItemSinkron::STATUS_MENUNGGU,
                    TulisUlangItemSinkron::STATUS_MEMPROSES,
                    TulisUlangItemSinkron::STATUS_DIJEDA,
                ])
                ->exists();

            $kategoriCadangan = $this->kategoriFallback !== ''
                ? (string) (KategoriBerita::query()->whereKey($this->kategoriFallback)->value('nama_kategori') ?? '')
                : '';
        } catch (Throwable) {
            // Tabel penampungan belum siap: tampilkan kosong.
        }

                // Pratinjau prompt + istilah media hanya dibutuhkan tab Penjadwalan.
        $promptPratinjau = '';
        $jejakOtomatis = [];

        if ($this->tabAktif === 'jadwal') {
            try {
                $promptPratinjau = app(BeritaGeneratorService::class)->pratinjauPromptRewrite();
                $jejakOtomatis = $this->istilahMediaOtomatis($daftarSumber);
            } catch (Throwable) {
                // Pengaturan belum terbaca: pratinjau dibiarkan kosong.
            }
        }

        return view('livewire.backend.berita.berita-integrasi', [
            'daftarSumber' => $daftarSumber,
            'daftarKategori' => KategoriBerita::query()->orderBy('nama_kategori')->get(),
            'daftarPenulis' => Pengguna::query()->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
            'daftarBatch' => $daftarBatch,
            'detailBatch' => $detailBatch,
            'adaBatchAktif' => $adaBatchAktif,
            'kunciTersimpan' => $kunciTersimpan,
            'kunciMask' => $kunciMask,
            'jumlahJobs' => $jumlahJobs,
            'jumlahJatuhTempo' => $jumlahJatuhTempo,
            'terakhirSinkron' => $terakhirSinkron,
            'daftarGaya' => BeritaGeneratorService::GAYA_BAHASA,
            'daftarModel' => $daftarModel,
            'modelGlobal' => $modelGlobal,
            'katalogModelAksi' => $katalogModelAksi,
            'modelGlobalLabel' => $modelGlobalLabel,
            'dataAntrean' => $dataAntrean,
            'antreanPeta' => collect($dataAntrean['baris'])->pluck('status', 'item_id')->all(),
            'ringkasanRewrite' => $ringkasanRewrite,
            'labelAlasanRewrite' => self::labelAlasanTidakLayak(),
            'estimasi' => $this->estimasiJalankan(),
            'kuotaForm' => $this->kuotaForm(),
            'kuotaSumber' => $kuotaPeta,
            'kuotaKeyword' => $keywordSumber instanceof BeritaSumber
                ? ($kuotaPeta[(string) $keywordSumber->id] ?? null)
                : null,
            'daftarItem' => $daftarItem,
            'statItem' => $statItem,
            'adaRewriteAktif' => $adaRewriteAktif,
            'kategoriCadangan' => $kategoriCadangan,
            'keywordSumber' => $keywordSumber,
            'daftarKeywordTampil' => $this->daftarKeywordTampil(),
            'daftarKeywordHalaman' => $this->daftarKeywordHalaman(),
            'daftarKategoriKeyword' => collect($this->daftarKeywordPilihan)
                ->pluck('category')
                ->map(fn ($k): string => trim((string) $k))
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all(),
            'jumlahHalamanKeyword' => $this->jumlahHalamanKeyword(),
            'batasKeywordPerRun' => SinkronkanBeritaSumber::MAKS_KEYWORD_TERPILIH,
            'jumlahKeywordDipilih' => count(array_filter(
                $this->daftarKeywordPilihan,
                fn (array $baris): bool => (bool) ($baris['dipilih'] ?? false)
            )),
            'jumlahKeywordTotal' => count($this->daftarKeywordPilihan),
            'promptBawaan' => BeritaGeneratorService::PROMPT_REWRITE_BAWAAN,
            'promptPratinjau' => $promptPratinjau,
            'jejakOtomatis' => $jejakOtomatis,
            'jejakManual' => $this->normalisasiDaftarMedia($this->hapusMediaDaftar),
        ]);
    }

    /**
     * Perkiraan artikel & panggilan API untuk konfigurasi form saat ini,
     * agar biaya AI terlihat sebelum tombol sinkron ditekan.
     *
     * @return array{artikel:int,kandidat:int,panggilan:int,per_page:int,batas:int}
     */
    private function estimasiJalankan(): array
    {
        $perPage = 20;

        if ($this->mode === BeritaSumber::MODE_KEYWORD_NEWS) {
            $query = json_decode($this->detailQueryJson, true);
            if (is_array($query) && isset($query['per_page']) && is_numeric($query['per_page'])) {
                $perPage = max(1, (int) $query['per_page']);
            }
        } elseif (trim($this->nilaiPerPage) !== '' && is_numeric(trim($this->nilaiPerPage))) {
            $perPage = max(1, (int) trim($this->nilaiPerPage));
        }

        $batas = max(1, min(25, (int) $this->batasPerRun));

        if ($this->mode === BeritaSumber::MODE_KEYWORD_NEWS) {
            $keyword = max(1, min(20, (int) $this->batasKeyword));
            $halaman = max(1, min(5, (int) $this->maksHalamanPerKeyword));
            $kandidat = $keyword * $perPage * $halaman;
            $panggilan = $keyword * $halaman + 1;
        } else {
            $halaman = max(1, min(5, (int) $this->maksHalaman));
            $kandidat = $perPage * $halaman;
            $panggilan = $halaman;
        }

        // §25.2/§25.4 — potensi harian bila tidak dibatasi (jumlah run × artikel
        // per run) dibandingkan batas integrasi otomatis per hari. Estimasi rencana,
        // bukan janji: sumber dapat mengembalikan lebih sedikit item.
        $kuota = $this->kuotaForm();
        $runPerHari = max(1, intdiv(1440, max(1, (int) $this->intervalMenit)));
        $potensi = (int) round(min($kandidat, $batas) * $runPerHari);

        return [
            'artikel' => min($kandidat, $batas),
            'kandidat' => $kandidat,
            'panggilan' => $panggilan,
            'per_page' => $perPage,
            'batas' => $batas,
            'run_per_hari' => $runPerHari,
            'potensi' => $potensi,
            'kuota_hari' => $kuota['batas'],
            'efektif' => min($potensi, $kuota['batas']),
            'memotong' => $potensi > $kuota['batas'],
        ];
    }

    /**
     * §25.4 — laporan kuota harian untuk baris hidup "Terbit hari ini: X dari Y •
     * Sisa: Z" di form sumber. Saat menambah sumber baru belum ada artikel sehingga
     * terpakai 0; batas mengikuti angka yang sedang diketik agar barisnya hidup.
     *
     * @return array{batas:int,terpakai:int,sisa:int,habis:bool,tersedia:bool,pesan:string,awal_wib:string,terpakai_silang:int}
     */
    private function kuotaForm(): array
    {
        $batas = max(
            KuotaHarianBerita::BATAS_MIN,
            min(KuotaHarianBerita::BATAS_MAKS, (int) $this->maksPerHari)
        );

        $dasar = [
            'batas' => $batas,
            'terpakai' => 0,
            'sisa' => $batas,
            'habis' => false,
            'tersedia' => $this->editId !== null,
            'pesan' => 'Kuota harian tercapai (0/'.$batas.') — tambahan besok 00:00 WIB.',
            'awal_wib' => '',
            'terpakai_silang' => 0,
        ];

        if ($this->editId === null) {
            return $dasar;
        }

        $sumber = BeritaSumber::find($this->editId);

        if (!$sumber instanceof BeritaSumber) {
            return $dasar;
        }

        $laporan = app(KuotaHarianBerita::class)->laporan($sumber);

        return [
            'batas' => $batas,
            'terpakai' => (int) $laporan['terpakai'],
            'sisa' => max(0, $batas - (int) $laporan['terpakai']),
            'habis' => (int) $laporan['terpakai'] >= $batas,
            'tersedia' => true,
            'pesan' => (string) $laporan['pesan'],
            'awal_wib' => (string) $laporan['awal_wib'],
            'terpakai_silang' => (int) $laporan['terpakai_silang'],
        ];
    }

    /**
     * §25.4 — peta kuota semua sumber terjadwal (id => laporan) untuk daftar sumber
     * dan tab Jadwal. Satu query agregat, tanpa panggilan API.
     *
     * @return array<string, array>
     */
    private function kuotaSemua(): array
    {
        try {
            return app(KuotaHarianBerita::class)->laporanSemua(false);
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    }

    private function muatPengaturanGlobal(): void
    {
        try {
            $this->integrasiAktif = (string) PengaturanSitus::ambil('integrasi_berita_aktif', '0') === '1';
            $this->intervalGlobal = (string) max(5, (int) PengaturanSitus::ambil('integrasi_berita_interval_menit', '60'));
            $this->batasGlobal = (string) max(1, (int) PengaturanSitus::ambil('integrasi_berita_batas_per_run', '10'));
            $this->maksPerHariGlobal = (string) max(
                KuotaHarianBerita::BATAS_MIN,
                min(KuotaHarianBerita::BATAS_MAKS, (int) PengaturanSitus::ambil(KuotaHarianBerita::KUNCI_BATAS_GLOBAL, (string) KuotaHarianBerita::BATAS_BAWAAN))
            );
            $this->autoRewriteGlobal = (string) PengaturanSitus::ambil('integrasi_berita_auto_rewrite', '1') !== '0';
            $this->autoRewriteMaks = (string) max(1, min(
                SinkronkanBeritaSumber::MAKS_REWRITE_ABS,
                (int) PengaturanSitus::ambil(SinkronkanBeritaSumber::KUNCI_MAKS_REWRITE, (string) SinkronkanBeritaSumber::MAKS_REWRITE_BAWAAN)
            ));
            $this->rewriteMaksPerHariGlobal = (string) max(
                self::MAKS_REWRITE_PER_HARI_MIN,
                min(self::MAKS_REWRITE_PER_HARI_MAKS, $this->rewriteMaksPerHari())
            );
            $this->baseUrlGlobal = (string) PengaturanSitus::ambil('integrasi_berita_base_url', BeritaSumber::BASE_URL_BAWAAN);
            $this->promptRewrite = trim((string) PengaturanSitus::ambil(BeritaGeneratorService::KUNCI_PROMPT_REWRITE, ''));
            $this->hapusMediaDaftar = trim((string) PengaturanSitus::ambil(PenyaringJejakMedia::KUNCI_DAFTAR, ''));
            $this->hapusMediaAktif = (string) PengaturanSitus::ambil(PenyaringJejakMedia::KUNCI_AKTIF, '1') !== '0';
            $this->autoPublishGlobal = (string) PengaturanSitus::ambil('integrasi_berita_auto_publish_aktif', '0') === '1';
            $modeBawaan = (string) PengaturanSitus::ambil('integrasi_berita_auto_publish', BeritaSumber::PUBLISH_TIDAK);

            // PRD §19: nilai lama (draft|langsung|terjadwal) ditulis sebelum
            // FR-16 ada dan tidak bermakna pilihan eksplisit. Tanpa penanda
            // versi 2, perlakukan sebagai `tidak` (default aman) sampai
            // operator menyimpan ulang dari panel.
            $versiMode = (string) PengaturanSitus::ambil('integrasi_berita_auto_publish_versi', '1');
            if ($versiMode !== '2') {
                $modeBawaan = BeritaSumber::PUBLISH_TIDAK;
            }

            $this->autoPublishDefault = in_array($modeBawaan, [
                BeritaSumber::PUBLISH_TIDAK,
                BeritaSumber::PUBLISH_DRAFT,
                BeritaSumber::PUBLISH_LANGSUNG,
                BeritaSumber::PUBLISH_TERJADWAL,
            ], true) ? $modeBawaan : BeritaSumber::PUBLISH_TIDAK;
            $this->jadwalOffsetDefault = (string) max(0, min(10080, (int) PengaturanSitus::ambil('integrasi_berita_jadwal_offset_menit', '0')));
            $this->publishBroadcastDefault = (string) PengaturanSitus::ambil('integrasi_berita_publish_broadcast', '0') === '1';
            $this->kategoriFallback = '';
            $nilaiFallback = PengaturanSitus::ambil(PromosiSinkronBerita::KUNCI_KATEGORI_CADANGAN);
            $nilaiFallback = $nilaiFallback === null
                ? PromosiSinkronBerita::KATEGORI_CADANGAN_BAWAAN
                : trim((string) $nilaiFallback);
            if ($nilaiFallback !== '' && KategoriBerita::query()->whereKey($nilaiFallback)->exists()) {
                $this->kategoriFallback = $nilaiFallback;
            }
        } catch (Throwable) {
            // Biarkan nilai bawaan bila tabel pengaturan belum siap.
        }
    }

    private function tandaiBatchMacet(): void
    {
        try {
            BeritaSinkronBatch::query()
                ->where('status', BeritaSinkronBatch::STATUS_MEMPROSES)
                ->where('dimulai_pada', '<', now()->subMinutes(15))
                ->update([
                    'status' => BeritaSinkronBatch::STATUS_GAGAL,
                    'pesan' => 'Sinkronisasi tidak lagi aktif. Silakan jalankan ulang.',
                    'selesai_pada' => now(),
                ]);
        } catch (Throwable) {
            // Tabel batch belum tersedia.
        }
    }

    /**
     * @return array<string,string>|false|null
     */
    private function parseHeaders(): array|false|null
    {
        return $this->parseJsonObject($this->headersJson);
    }

    /**
     * Objek JSON datar: nilai skalar; array/list ditolak.
     *
     * @return array<string,string>|false|null
     */
    private function parseJsonObject(string $teks): array|false|null
    {
        $teks = trim($teks);

        if ($teks === '') {
            return null;
        }

        $hasil = json_decode($teks, true);

        if (!is_array($hasil) || array_is_list($hasil) && $hasil !== []) {
            return false;
        }

        $bersih = [];
        foreach ($hasil as $nama => $nilai) {
            if (!is_string($nama) || !is_scalar($nilai)) {
                return false;
            }
            $bersih[$nama] = (string) $nilai;
        }

        return $bersih;
    }

    private function resetForm(): void
    {
        $this->editId = null;
        $this->nama = '';
        $this->jenis = 'json';
        $this->endpoint = '';
        $this->baseUrl = '';
        $this->mode = BeritaSumber::MODE_LIST;
        $this->parentPath = '';
        $this->parentItemsPath = 'items';
        $this->detailPath = '';
        $this->parentQueryJson = '';
        $this->detailQueryJson = '';
        $this->modeBulan = BeritaSumber::MODE_BULAN_BERJALAN;
        $this->bulanTetap = '';
        $this->batasKeyword = '5';
        $this->maksHalamanPerKeyword = '1';
        $this->bulanSumberHalaman = true;
        $this->bersihkanBoilerplate = true;
        $this->metode = 'GET';
        $this->auth_tipe = 'none';
        $this->auth_nama = '';
        $this->apiKeyBaru = '';
        $this->headersJson = '';
        $this->itemsPath = '';
        $this->pageParam = '';
        $this->perPageParam = '';
        $this->nilaiPerPage = '';
        $this->startPage = '1';
        $this->maxPage = '1';
        $this->mappingJudul = 'title';
        $this->mappingSlug = 'id';
        $this->mappingIsi = 'content';
        $this->mappingIsiAlternatif = '';
        $this->mappingRingkasan = 'excerpt';
        $this->mappingTanggal = 'published_at';
        $this->mappingGambar = 'thumbnail';
        $this->mappingGambarCredit = '';
        $this->mappingUrl = 'url';
        $this->mappingSumberId = 'id';
        $this->mappingKategori = '';
        $this->mappingWilayah = '';
        $this->mappingTag = '';
        $this->mappingSentimen = '';
        $this->mappingSkorSentimen = '';
        $this->mappingNamaPenerbit = '';
        $this->mappingSumberMedia = '';
        $this->mappingKategoriJson = '';
        $this->kategoriId = '';
        $this->wilayah = '';
        $this->penulisId = '';
        $this->namaPenerbit = '';
        $this->batasPerRun = '10';
        $this->maksPerHari = (string) KuotaHarianBerita::BATAS_BAWAAN;
        $this->maksHalaman = '1';
        $this->formatTanggal = '';
        $this->urlArtikelDedup = true;
        $this->aktif = true;
        $this->sinkronOtomatis = false;
        $this->intervalMenit = '60';
        $this->autoRewrite = false;
        $this->modelAi = '';
        $this->gayaBahasa = 'jurnalistik';
        $this->gayaJudul = '';
        $this->autoPublish = BeritaSumber::PUBLISH_TIDAK;
        $this->jadwalOffsetMenit = '0';
        $this->publishBroadcast = false;
        $this->pilihItem = [];
        $this->naskahItemId = null;
        $this->promosiItemId = null;
        $this->promosiMode = 'draft';
        $this->kategoriPromosi = '';
    }
}