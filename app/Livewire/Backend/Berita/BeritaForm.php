<?php

namespace App\Livewire\Backend\Berita;

use App\Models\Content\Berita;
use App\Models\Content\BeritaGaleri;
use App\Models\Content\BeritaSumber;
use App\Models\Content\KategoriBerita;
use App\Models\Content\RiwayatTulisUlangBerita;
use App\Models\Core\Pengguna;
use App\Services\Berita\PublikasiBerita;
use App\Services\BeritaGeneratorService;
use App\Services\OpenRouterService;
use App\Services\StorageService;
use App\Support\AsetMedia;
use App\Support\BedaTeks;
use App\Support\SeoSitus;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Form Berita & Publikasi - CMS Starterkit')]
class BeritaForm extends Component
{
    use WithFileUploads;

    public ?string $beritaId = null;
    public string $judul = '';
    public string $slug = '';
    public string $kategori_id = '';
    public ?string $penulis_id = null;
    public string $ringkasan = '';
    public string $isi_konten = '';
    public string $gambar_utama = '';
    public string $keterangan_gambar = '';
    public string $status_publikasi = 'published';
    public bool $status_unggulan = false;
    public ?string $tanggal_publikasi = null;
    public string $tabEditor = 'editor'; // 'editor' atau 'preview'

    // Metadata SEO per-artikel (FR-SEO-7 / AC-4). Semua kosong = perilaku lama:
    // judul/deskripsi/gambar turunan, robots ikut pengaturan situs.
    public string $seo_title = '';
    public string $seo_description = '';
    /** Path disk privat (BUKAN URL): dilayani rute stream `berita.og.gambar`. */
    public string $seo_image = '';
    public string $seo_robots = '';
    public bool $noindex = false;

    // File upload
    public $uploadGambar = null;

    public $uploadSeoImage = null;

    /** @var string|null Path `seo_image` lama yang dihapus pada simpan berikutnya. */
    public ?string $seoImageTerhapus = null;

    // Galeri foto artikel (banyak foto tambahan)
    public string $mode_galeri = 'satu_halaman';
    /** @var array<int, array{id?: string, path: string, keterangan: string, url: string}> */
    public array $galeri = [];
    /** Versi daftar galeri; dinaikkan saat urutan berubah agar DOM kartu di-render ulang. */
    public int $galeriVersi = 0;
    /** @var array<int, string> Path file yang dijadwalkan dihapus saat simpan. */
    public array $galeriTerhapus = [];
    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $unggahGaleri = [];
    public string $galeriError = '';

    // Batas maksimum foto galeri per artikel.
    public const MAKS_GALERI = 20;

    // Modal Kategori Baru
    public bool $tampilkanModalKategori = false;
    public string $kategoriBaruNama = '';
    public string $kategoriBaruWarna = '#059669';

    // SEO Score & Tips
    public int $seoScore = 0;
    public array $seoChecklist = [];
    /** Pratinjau head yang benar-benar akan terbit (dipakai x-form.seo-auditor). */
    public array $seoPratinjau = [];

    // Tulis Ulang AI
    public string $modelRewriteAktif = '';
    public string $rewriteError = '';
    public string $rewriteMessage = '';
    public int $rewriteDurasi = 0;
    /** Cadangan naskah sebelum ditulis ulang: judul, ringkasan, slug, isi_konten. */
    public array $naskahSebelum = [];

    // Riwayat Tulis Ulang AI
    public bool $tampilkanModalRiwayatAi = false;
    public ?string $riwayatBeritaId = null;
    public string $riwayatJudul = '';
    public array $riwayatAi = [];

    // Tag & Entitas
    public array $tagEntitas = [
        'person' => [],
        'kota' => [],
        'instansi' => [],
        'organisasi' => [],
        'kegiatan' => [],
    ];
    public string $tagBaru = '';
    public string $tagJenis = 'person';
    public string $tagAiMessage = '';
    public string $tagAiError = '';

    protected function rules(): array
    {
        $rules = [
            'judul'             => 'required|min:5|max:255',
            'slug'              => 'required|max:255',
            'kategori_id'       => 'required|exists:media_kategori_berita,id',
            'ringkasan'         => 'required|max:500',
            'isi_konten'        => 'required|min:10',
            'status_publikasi'  => 'required|in:draft,published,archived',
            'penulis_id'        => 'nullable|exists:sys_pengguna,id',
            'keterangan_gambar' => 'nullable|max:255',
            'tanggal_publikasi' => 'nullable|date',
            'mode_galeri'       => 'required|in:slide,pagination,satu_halaman',
            'galeri.*.keterangan' => 'nullable|max:255',
            'tagEntitas.*.*'    => 'nullable|string|max:80',
            // Batas panjang = lebar kolom M-1 (seo_title 191, seo_description 320,
            // seo_robots 60) supaya simpan tidak pernah terpotong diam-diam.
            'seo_title'         => 'nullable|max:191',
            'seo_description'   => 'nullable|max:320',
            // Nilai robots mengandung koma, jadi whitelist-nya HARUS array: bentuk
            // string `in:a, b` dipecah lagi oleh parser rule sehingga 'index, follow'
            // dianggap token terpisah dan selalu gagal validasi.
            'seo_robots'        => ['nullable', Rule::in(array_keys(Berita::SEO_ROBOTS_PILIHAN))],
            'noindex'           => 'boolean',
            'uploadSeoImage'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];

        if (!$this->beritaId && empty($this->gambar_utama)) {
            $rules['uploadGambar'] = 'required|image|mimes:jpg,jpeg,png,webp|max:5120';
        } else {
            $rules['uploadGambar'] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120';
        }

        return $rules;
    }

    protected $messages = [
        'judul.required'        => 'Judul artikel berita wajib diisi.',
        'judul.min'             => 'Judul minimal 5 karakter.',
        'slug.required'         => 'Slug URL wajib diisi.',
        'kategori_id.required'  => 'Kategori berita wajib dipilih.',
        'kategori_id.exists'    => 'Kategori yang dipilih tidak valid.',
        'ringkasan.required'    => 'Ringkasan / sinopsis berita wajib diisi.',
        'ringkasan.max'         => 'Ringkasan maksimal 500 karakter.',
        'isi_konten.required'   => 'Naskah isi konten berita wajib diisi.',
        'uploadGambar.required' => 'Gambar utama / thumbnail wajib diunggah untuk berita baru.',
        'uploadGambar.image'    => 'File harus berupa file gambar.',
        'uploadGambar.mimes'    => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
        'uploadGambar.max'      => 'Ukuran gambar maksimal 5 MB.',
        'mode_galeri.required'  => 'Mode tampilan galeri wajib dipilih.',
        'mode_galeri.in'        => 'Mode tampilan galeri tidak valid.',
        'galeri.*.keterangan.max' => 'Keterangan foto galeri maksimal 255 karakter.',
        'seo_title.max'           => 'SEO title maksimal 191 karakter.',
        'seo_description.max'     => 'Meta description maksimal 320 karakter.',
        'seo_robots.in'           => 'Pilihan robots tidak dikenali.',
        'uploadSeoImage.image'    => 'Gambar SEO harus berupa file gambar.',
        'uploadSeoImage.mimes'    => 'Format gambar SEO harus JPG, JPEG, PNG, atau WEBP.',
        'uploadSeoImage.max'      => 'Ukuran gambar SEO maksimal 5 MB.',
    ];

    public function mount(?string $id = null): void
    {
        if ($id) {
            $berita = Berita::findOrFail($id);
            $this->beritaId          = $berita->id;
            $this->judul             = $berita->judul;
            $this->slug              = $berita->slug;
            $this->kategori_id       = $berita->kategori_id;
            $this->penulis_id        = $berita->penulis_id;
            $this->ringkasan         = $berita->ringkasan;
            $this->isi_konten        = $berita->isi_konten;
            $this->gambar_utama      = $berita->gambar_utama;
            $this->keterangan_gambar = $berita->keterangan_gambar ?? '';
            $this->status_publikasi  = $berita->status_publikasi;
            $this->status_unggulan   = (bool) $berita->status_unggulan;
            $this->tanggal_publikasi = $berita->tanggal_publikasi ? Carbon::parse($berita->tanggal_publikasi)->format('Y-m-d\TH:i') : null;

            // Kolom SEO nullable: null/'' ditampilkan kosong supaya placeholder
            // "kosong = ikut nilai turunan" tetap terlihat bagi editor.
            $this->seo_title       = (string) ($berita->seo_title ?? '');
            $this->seo_description = (string) ($berita->seo_description ?? '');
            $this->seo_image       = (string) ($berita->seo_image ?? '');
            $this->seo_robots      = (string) ($berita->seo_robots ?? '');
            $this->noindex         = (bool) $berita->noindex;

            $this->mode_galeri = in_array($berita->mode_galeri, ['slide', 'pagination', 'satu_halaman'], true)
                ? $berita->mode_galeri
                : 'slide';

            $this->galeri = $berita->galeri()
                ->get()
                ->map(fn (BeritaGaleri $foto): array => [
                    'id'         => (string) $foto->id,
                    'path'       => (string) $foto->path,
                    'keterangan' => (string) ($foto->keterangan ?? ''),
                    'url'        => $foto->url,
                ])
                ->all();

            $this->tagEntitas = $berita->tag_entitas_grup;
        } else {
            $this->status_publikasi = 'published';
            $this->tanggal_publikasi = now()->format('Y-m-d\TH:i');
            $this->penulis_id = auth()->id() ?? Pengguna::first()?->id;
            
            $firstKat = KategoriBerita::first();
            $this->kategori_id = $firstKat ? $firstKat->id : '';
        }

        $this->modelRewriteAktif = app(OpenRouterService::class)->getModelBerita();

        $this->hitungSeoScore();
    }

    public function updatedJudul(string $value): void
    {
        if (empty($this->beritaId) || empty($this->slug)) {
            $this->slug = Str::slug($value);
        }
        $this->hitungSeoScore();
    }

    public function updatedSlug(): void
    {
        $this->hitungSeoScore();
    }

    public function updatedRingkasan(): void
    {
        $this->hitungSeoScore();
    }

    public function updatedIsiKonten(): void
    {
        $this->hitungSeoScore();
    }

    public function updatedUploadGambar(): void
    {
        $this->hitungSeoScore();
    }

    public function updatedUploadSeoImage(): void
    {
        $this->hitungSeoScore();
    }

    public function updatedSeoTitle(): void
    {
        $this->hitungSeoScore();
    }

    public function updatedSeoDescription(): void
    {
        $this->hitungSeoScore();
    }

    public function updatedSeoRobots(): void
    {
        $this->hitungSeoScore();
    }

    public function updatedNoindex(): void
    {
        $this->hitungSeoScore();
    }

    /**
     * Kosongkan `seo_image`: kolom kembali null sehingga og:image memakai
     * `gambar_utama`. Berkas lamunya dihapus pada simpan berikutnya.
     */
    public function hapusSeoImage(): void
    {
        if (trim($this->seo_image) !== '') {
            $this->seoImageTerhapus = $this->seo_image;
        }

        $this->seo_image = '';
        $this->uploadSeoImage = null;
        $this->hitungSeoScore();
    }

    public function generateSlugOtomatis(): void
    {
        $this->slug = Str::slug($this->judul);
        $this->hitungSeoScore();
    }

    /**
     * Skor + checklist audit SEO. Fase 2a-2 item 2: yang dinilai adalah kolom SEO
     * nyata (`seo_title`/`seo_description`/`seo_image`/`seo_robots`/`noindex`)
     * berikut nilai turunan yang benar-benar terbit bila kolomnya kosong — bukan
     * hanya judul/slug/ringkasan seperti versi lama.
     *
     * Bobot: title 20 + title eksplisit 5 + slug 10 + description 20 +
     * description eksplisit 5 + naskah 15 + gambar og 10 + indeksabilitas 15
     * = 100.
     */
    public function hitungSeoScore(): void
    {
        $score = 0;
        $checklist = [];

        // 1. `<title>` yang benar-benar terbit: kolom SEO menang, lalu judul +
        //    suffix dari pengaturan (pola yang sama dengan BeritaDetail).
        $judulHalaman = trim($this->seo_title) !== '' ? trim($this->seo_title) : trim($this->judul);
        $judulTerbit = SeoSitus::gabungJudul($judulHalaman);
        $panjangJudul = mb_strlen($judulTerbit);

        if ($panjangJudul >= 30 && $panjangJudul <= 65) {
            $score += 20;
            $checklist[] = ['label' => 'Panjang judul terbit ideal (' . $panjangJudul . ' karakter)', 'pass' => true];
        } elseif ($panjangJudul > 0) {
            $score += 10;
            $checklist[] = ['label' => 'Judul terbit ' . $panjangJudul . ' karakter — ideal 30-65 termasuk suffix situs', 'pass' => false];
        } else {
            $checklist[] = ['label' => 'Judul artikel belum diisi', 'pass' => false];
        }

        // 2. Judul SEO eksplisit.
        if (trim($this->seo_title) !== '') {
            $score += 5;
            $checklist[] = ['label' => 'SEO title khusus terisi (' . mb_strlen(trim($this->seo_title)) . ' karakter)', 'pass' => true];
        } else {
            $checklist[] = ['label' => 'SEO title kosong — memakai judul + suffix pengaturan', 'pass' => false];
        }

        // 3. Slug.
        if (!empty($this->slug) && !preg_match('/[^a-z0-9\-]/', $this->slug)) {
            $score += 10;
            $checklist[] = ['label' => 'Struktur Permalink / Slug SEO-friendly', 'pass' => true];
        } else {
            $checklist[] = ['label' => 'Slug belum diisi atau mengandung karakter tidak valid', 'pass' => false];
        }

        // 4. Meta description yang terbit: `seo_description` menang atas ringkasan,
        //    dan sisi publik memotongnya pada 155 karakter.
        $deskripsiHalaman = trim($this->seo_description) !== ''
            ? trim($this->seo_description)
            : trim((string) Str::limit(strip_tags($this->ringkasan ?: $this->isi_konten), 155));
        $panjangDeskripsi = mb_strlen($deskripsiHalaman);

        if ($panjangDeskripsi >= 50 && $panjangDeskripsi <= 160) {
            $score += 20;
            $checklist[] = ['label' => 'Meta description ' . $panjangDeskripsi . ' karakter (ideal 50-160)', 'pass' => true];
        } elseif ($panjangDeskripsi > 0) {
            $score += 10;
            $checklist[] = ['label' => 'Meta description ' . $panjangDeskripsi . ' karakter — ideal 50-160', 'pass' => false];
        } else {
            $checklist[] = ['label' => 'Meta description kosong dan ringkasan belum diisi', 'pass' => false];
        }

        // 5. Deskripsi SEO eksplisit.
        if (trim($this->seo_description) !== '') {
            $score += 5;
            $checklist[] = ['label' => 'Meta description khusus terisi', 'pass' => true];
        } else {
            $checklist[] = ['label' => 'Meta description kosong — turunan dari ringkasan', 'pass' => false];
        }

        // 6. Panjang naskah.
        $wordCount = str_word_count(strip_tags($this->isi_konten));
        if ($wordCount >= 100) {
            $score += 15;
            $checklist[] = ['label' => 'Panjang naskah memadai (' . $wordCount . ' kata)', 'pass' => true];
        } elseif ($wordCount > 0) {
            $score += 8;
            $checklist[] = ['label' => 'Konten masih ringkas (' . $wordCount . ' kata, target minimal 100)', 'pass' => false];
        } else {
            $checklist[] = ['label' => 'Naskah isi berita belum dibuat', 'pass' => false];
        }

        // 7. Gambar share-preview: khusus > gambar utama, dan selalu rute stream.
        if ($this->uploadSeoImage || trim($this->seo_image) !== '') {
            $score += 10;
            $checklist[] = ['label' => 'Gambar OG/twitter khusus disematkan', 'pass' => true];
        } elseif ($this->uploadGambar || trim($this->gambar_utama) !== '') {
            $score += 6;
            $checklist[] = ['label' => 'og:image memakai gambar utama (belum ada gambar SEO khusus)', 'pass' => false];
        } else {
            $checklist[] = ['label' => 'Belum ada gambar untuk og:image', 'pass' => false];
        }

        // 8. Indeksabilitas halaman.
        $robotsTerbit = SeoSitus::robotsUntuk($this->robotsHalaman());

        if ($this->noindex || stripos($robotsTerbit, 'noindex') !== false) {
            $checklist[] = ['label' => 'Artikel dikecualikan dari indeks (' . $robotsTerbit . ')', 'pass' => false];
        } else {
            $score += 15;
            $checklist[] = ['label' => 'Dapat diindeks (' . $robotsTerbit . ')', 'pass' => true];
        }

        $this->seoScore = min(100, $score);
        $this->seoChecklist = $checklist;
        $this->seoPratinjau = [
            'title' => $judulTerbit,
            'description' => $deskripsiHalaman,
            'robots' => $robotsTerbit,
            'image' => $this->seoImagePreviewUrl(),
            'slug' => $this->slug,
        ];
    }

    /**
     * Nilai `robots` halaman dari kolom per-artikel + centang noindex, persis
     * yang dipakai `BeritaDetail` (tidak ada aturan kedua di sini).
     */
    public function robotsHalaman(): ?string
    {
        $robots = trim($this->seo_robots) !== '' ? trim($this->seo_robots) : null;

        if ($this->noindex && stripos((string) $robots, 'noindex') === false) {
            $robots = 'noindex, ' . (stripos((string) $robots, 'nofollow') !== false ? 'nofollow' : 'follow');
        }

        return $robots;
    }

    /**
     * Pratinjau og:image di auditor. Path disk tidak pernah dirakit jadi URL:
     * artikel tersimpan memakai rute stream-nya, berkas yang masih diunggah
     * memakai temporaryUrl Livewire (bukan URL penyimpanan ber-kredensial).
     */
    public function seoImagePreviewUrl(): ?string
    {
        if ($this->uploadSeoImage) {
            return method_exists($this->uploadSeoImage, 'temporaryUrl') ? $this->uploadSeoImage->temporaryUrl() : null;
        }

        if (trim($this->seo_image) === '') {
            // Tanpa gambar SEO khusus, sisi publik memakai gambar utama artikel.
            // Auditor harus menampilkan URL yang benar-benar akan terbit, bukan
            // baris kosong yang membuat editor mengira og:image tidak ada.
            $tersimpan = $this->beritaId ? Berita::find($this->beritaId) : null;

            return $tersimpan?->gambar_url;
        }

        if (! $this->beritaId) {
            return null;
        }

        $berita = Berita::find($this->beritaId);

        return $berita ? AsetMedia::urlAset(
            'berita.og.gambar',
            ['slug' => $berita->slug],
            $berita->status_publikasi === 'published' ? null : 'admin.gambar.pratinjau',
            ['jenis' => 'berita-og', 'id' => $berita->slug],
            $berita->diperbarui_pada ?? $berita->tanggal_publikasi
        ) : null;
    }

    public function terapkanTemplate(string $tipe): void
    {
        switch ($tipe) {
            case 'liputan':
                $this->judul = $this->judul ?: 'Penyelenggaraan Kegiatan Resmi & Pertemuan Tahunan';
                $this->ringkasan = $this->ringkasan ?: 'Rangkaian kegiatan resmi sukses digelar dan dihadiri oleh seluruh jajaran pengurus serta perwakilan mitra kerja.';
                $this->isi_konten = "JAKARTA — Rangkaian kegiatan resmi dan agenda tahunan telah sukses diselenggarakan dengan penuh antusiasme.\n\n" .
                    "Kegiatan ini dihadiri langsung oleh jajaran pimpinan organisasi, perwakilan pemangku kepentingan, serta para peserta dari berbagai unit kerja.\n\n" .
                    "### Sinergi & Penguatan Kolaborasi\n" .
                    "Dalam sambutan pembuka, pimpinan menegaskan pentingnya meningkatkan kolaborasi, transparansi, dan efisiensi kerja demi tercapainya sasaran strategis institusi.\n\n" .
                    "> \"Melalui komitmen bersama dan profesionalisme kerja, kita optimis dapat menghadirkan layanan terbaik yang berdampak positif bagi masyarakat luas.\"\n\n" .
                    "### Antusiasme & Rencana Tindak Lanjut\n" .
                    "Seluruh peserta aktif berpartisipasi dalam sesi diskusi dan workshop teknis. Acara diakhiri dengan perumusan rekomendasi strategis sebagai panduan pelaksanaan program kerja ke depan.";
                break;

            case 'siaran_pers':
                $this->judul = $this->judul ?: 'Siaran Pers: Peluncuran Inisiatif Program Strategis Baru';
                $this->ringkasan = $this->ringkasan ?: 'Pernyataan resmi mengenai arah kebijakan dan akselerasi transformasi program prioritas tahun berjalan.';
                $this->isi_konten = "SIARAN PERS RESMI\nNomor: SP/KOMINFO/" . date('Y') . "/01\n\n" .
                    "JAKARTA, " . Carbon::now()->translatedFormat('d F Y') . " — Manajemen secara resmi mengumumkan langkah-langkah percepatan implementasi program strategis.\n\n" .
                    "## Poin-Poin Utama Pernyataan:\n" .
                    "1. Penguatan tata kelola organisasi dan percepatan digitalisasi layanan publik.\n" .
                    "2. Peningkatan kompetensi sumber daya manusia dan standardisasi kualitas operasional.\n" .
                    "3. Perluasan kemitraan kolaboratif dengan sektor publik maupun swasta.\n\n" .
                    "Informasi lebih lanjut mengenai siaran pers ini dapat diakses melalui portal resmi atau menghubungi bagian hubungan masyarakat.";
                break;

            case 'pengumuman':
                $this->judul = $this->judul ?: 'Pengumuman Resmi Terkait Agenda Mendatang';
                $this->ringkasan = $this->ringkasan ?: 'Informasi penting dan jadwal agenda kegiatan yang wajib diperhatikan oleh seluruh pihak terkait.';
                $this->isi_konten = "Diberitahukan kepada seluruh mitra kerja, anggota organisasi, dan masyarakat luas:\n\n" .
                    "Sehubungan dengan persiapan agenda kerja mendatang, berikut kami sampaikan jadwal dan ketentuan teknis pelaksanaan:\n\n" .
                    "- **Nama Agenda**: Rapat Kerja & Sosialisasi Panduan Teknis\n" .
                    "- **Hari/Tanggal**: " . Carbon::now()->addDays(3)->translatedFormat('l, d F Y') . "\n" .
                    "- **Waktu**: 09.00 WIB s.d Selesai\n" .
                    "- **Tempat**: Gedung Pertemuan Utama / Daring melalui Video Conference\n\n" .
                    "Mengingat pentingnya agenda tersebut, dimohon kehadiran tepat waktu perwakilan resmi. Atas perhatian dan kerjasamanya kami sampaikan terima kasih.";
                break;
        }

        $this->generateSlugOtomatis();
        $this->hitungSeoScore();
        $this->dispatch('berita-ditulis-ulang', isi: $this->isi_konten);
        session()->flash('pesan', 'Template "' . ucfirst(str_replace('_', ' ', $tipe)) . '" berhasil diterapkan ke formulir!');
    }

    public function generateRingkasanOtomatis(): void
    {
        if (empty($this->isi_konten)) {
            return;
        }

        $cleanText = strip_tags($this->isi_konten);
        $cleanText = preg_replace('/\s+/', ' ', $cleanText);
        $cleanText = trim($cleanText);

        $this->ringkasan = Str::limit($cleanText, 220, '...');
        $this->hitungSeoScore();
        session()->flash('pesan', 'Ringkasan berhasil diekstrak otomatis dari isi naskah!');
    }

    /**
     * Tulis ulang naskah berita memakai model AI aktif dari Pengaturan.
     */
    public function tulisUlangDenganAi(BeritaGeneratorService $generator): void
    {
        $this->rewriteError = '';
        $this->rewriteMessage = '';
        $this->rewriteDurasi = 0;

        if (mb_strlen(trim(strip_tags($this->isi_konten))) < 100) {
            $this->rewriteError = 'Naskah terlalu pendek (minimal 100 karakter) untuk ditulis ulang.';

            return;
        }

        // Batas payload dan elemen tak didukung divalidasi oleh service sebelum
        // HTTP; komponen hanya menjaga guard minimum agar pesan tetap konsisten.
        $this->modelRewriteAktif = app(OpenRouterService::class)->getModelBerita();

        $mulaiRewrite = microtime(true);
        $hasil = $generator->tulisUlang($this->judul, $this->ringkasan, $this->isi_konten);
        $this->rewriteDurasi = (int) round(microtime(true) - $mulaiRewrite);

        if (! ($hasil['success'] ?? false)) {
            $this->modelRewriteAktif = (string) ($hasil['model'] ?? $this->modelRewriteAktif);
            $this->rewriteError = (string) ($hasil['message'] ?? 'Gagal menulis ulang naskah. Coba lagi.');

            return;
        }

        $naskah = is_array($hasil['hasil'] ?? null) ? $hasil['hasil'] : [];

        $judulBaru = trim((string) ($naskah['judul'] ?? ''));
        $isiBaru = trim((string) ($naskah['isi_konten'] ?? ''));

        // Simpan cadangan sebelum menimpa agar pengguna bisa membatalkan.
        $this->naskahSebelum = [
            'judul' => $this->judul,
            'ringkasan' => $this->ringkasan,
            'slug' => $this->slug,
            'isi_konten' => $this->isi_konten,
        ];

        if ($judulBaru !== '') {
            $this->judul = $judulBaru;
        }

        if ($isiBaru !== '') {
            $this->isi_konten = $isiBaru;
        }

        if (trim($this->slug) === '') {
            $this->slug = Str::slug($this->judul);
        }

        $this->hitungSeoScore();

        $modelDipakai = (string) ($hasil['model'] ?? $this->modelRewriteAktif);
        $fallback = (bool) ($hasil['fallback'] ?? false);
        $jumlahTerlindungi = (int) ($hasil['jumlah_terlindungi'] ?? 0);
        $this->modelRewriteAktif = $modelDipakai;

        $this->rewriteError = '';
        $this->rewriteMessage = 'Naskah berhasil ditulis ulang dengan model ' . $modelDipakai
            . ($fallback ? ' (model cadangan)' : '') . '.'
            . ($jumlahTerlindungi > 0 ? ' ' . $jumlahTerlindungi . ' elemen gambar/tautan/tabel dipertahankan.' : '')
            . ' Periksa kembali sebelum menyimpan.';

        // Segarkan mode Visual & textarea editor tanpa memicu request baru.
        $this->dispatch('berita-ditulis-ulang', isi: $this->isi_konten);
    }

    /**
     * Kembalikan naskah ke kondisi sebelum Tulis Ulang AI terakhir.
     */
    public function kembalikanNaskah(): void
    {
        if ($this->naskahSebelum === []) {
            return;
        }

        $this->judul = (string) ($this->naskahSebelum['judul'] ?? '');
        $this->ringkasan = (string) ($this->naskahSebelum['ringkasan'] ?? '');
        $this->slug = (string) ($this->naskahSebelum['slug'] ?? '');
        $this->isi_konten = (string) ($this->naskahSebelum['isi_konten'] ?? '');

        $this->naskahSebelum = [];
        $this->rewriteError = '';
        $this->rewriteMessage = 'Naskah sebelumnya berhasil dikembalikan.';
        $this->rewriteDurasi = 0;

        $this->hitungSeoScore();

        $this->dispatch('berita-ditulis-ulang', isi: $this->isi_konten);
    }

    /**
     * Unggah banyak foto galeri sekaligus (dipanggil setelah $wire.uploadMultiple selesai).
     */
    public function prosesUnggahGaleri(): void
    {
        $this->galeriError = '';

        if (empty($this->unggahGaleri)) {
            return;
        }

        $jumlahBaru = count($this->unggahGaleri);
        $jumlahLama = count($this->galeri);

        if ($jumlahLama + $jumlahBaru > self::MAKS_GALERI) {
            $this->galeriError = 'Maksimal ' . self::MAKS_GALERI . ' foto per artikel. Saat ini sudah ada '
                . $jumlahLama . ' foto, Anda mencoba menambah ' . $jumlahBaru . ' foto.';
            $this->unggahGaleri = [];

            return;
        }

        $this->validate([
            'unggahGaleri.*' => 'image|mimes:jpg,jpeg,png,webp|max:10240',
        ], [
            'unggahGaleri.*.image' => 'Setiap berkas galeri harus berupa gambar.',
            'unggahGaleri.*.mimes' => 'Format foto galeri harus JPG, JPEG, PNG, atau WEBP.',
            'unggahGaleri.*.max'   => 'Ukuran setiap foto galeri maksimal 10 MB.',
        ]);

        /** @var StorageService $storage */
        $storage = app(StorageService::class);

        foreach ($this->unggahGaleri as $file) {
            try {
                $path = $storage->uploadGambar($file, 'berita/galeri');
            } catch (\InvalidArgumentException $e) {
                $this->addError('unggahGaleri', $e->getMessage());

                continue;
            } catch (\Throwable $e) {
                $this->addError('unggahGaleri', 'Gagal mengunggah salah satu foto galeri. Silakan coba lagi.');

                continue;
            }

            $this->galeri[] = [
                'path'       => $path,
                'keterangan' => '',
                'url'        => $storage->getTemporaryUrl($path, 60 * 24 * 7) ?? $path,
            ];
        }

        $this->unggahGaleri = [];
    }

    public function hapusFotoGaleri(int $index): void
    {
        if (! isset($this->galeri[$index])) {
            return;
        }

        $path = (string) ($this->galeri[$index]['path'] ?? '');

        if ($path !== '' && ! in_array($path, $this->galeriTerhapus, true)) {
            $this->galeriTerhapus[] = $path;
        }

        unset($this->galeri[$index]);
        $this->galeri = array_values($this->galeri);
        $this->galeriVersi++;
    }

    public function naikkanGaleri(int $index): void
    {
        if ($index <= 0 || ! isset($this->galeri[$index])) {
            return;
        }

        [$this->galeri[$index - 1], $this->galeri[$index]] = [$this->galeri[$index], $this->galeri[$index - 1]];
        $this->galeriVersi++;
    }

    public function turunkanGaleri(int $index): void
    {
        if (! isset($this->galeri[$index + 1])) {
            return;
        }

        [$this->galeri[$index + 1], $this->galeri[$index]] = [$this->galeri[$index], $this->galeri[$index + 1]];
        $this->galeriVersi++;
    }

    /**
     * Samakan isi tabel galeri dengan state komponen setelah berita tersimpan.
     */
    protected function sinkronkanGaleri(Berita $berita, StorageService $storage): void
    {
        $pathAktif = collect($this->galeri)->pluck('path')->filter()->all();

        foreach ($this->galeriTerhapus as $path) {
            if ($path !== '' && ! in_array($path, $pathAktif, true)) {
                $storage->hapusFile($path);
            }
        }

        BeritaGaleri::where('berita_id', $berita->id)->delete();

        foreach ($this->galeri as $urutan => $item) {
            $path = trim((string) ($item['path'] ?? ''));

            if ($path === '') {
                continue;
            }

            BeritaGaleri::create([
                'id'         => (string) Str::uuid(),
                'berita_id'  => (string) $berita->id,
                'path'       => $path,
                'keterangan' => trim((string) ($item['keterangan'] ?? '')) ?: null,
                'urutan'     => $urutan,
            ]);
        }

        $this->galeriTerhapus = [];
    }

    public function simpan(): void
    {
        $this->validate();

        /** @var StorageService $storage */
        $storage = app(StorageService::class);

        $penulisId = $this->penulis_id ?: (auth()->id() ?? Pengguna::first()?->id ?? Berita::first()?->penulis_id);

        $pathGambar = $this->gambar_utama;
        if ($this->uploadGambar) {
            if ($this->beritaId && !empty($this->gambar_utama)) {
                $storage->hapusFile($this->gambar_utama);
            }
            $pathGambar = $storage->uploadGambar($this->uploadGambar, 'berita');
        }

        // Gambar SEO: disimpan sebagai PATH DISK (`berita/seo/...`), bukan URL.
        // Publik hanya lewat rute stream, jadi tidak ada kredensial penyimpanan
        // yang pernah masuk HTML (NFR-1).
        $pathSeoImage = trim($this->seo_image);

        if ($this->uploadSeoImage) {
            if ($pathSeoImage !== '') {
                $storage->hapusFile($pathSeoImage);
            }

            $pathSeoImage = $storage->uploadGambar($this->uploadSeoImage, 'berita/seo');
        } elseif ($this->seoImageTerhapus !== null && $this->seoImageTerhapus !== $pathSeoImage) {
            $storage->hapusFile($this->seoImageTerhapus);
        }

        $this->seoImageTerhapus = null;

        $finalSlug = Str::slug($this->slug ?: $this->judul);
        $slugCount = Berita::where('slug', $finalSlug)
            ->when($this->beritaId, fn($q) => $q->where('id', '!=', $this->beritaId))
            ->count();

        if ($slugCount > 0) {
            $finalSlug .= '-' . rand(100, 999);
        }

        $tanggalPublikasi = $this->tanggal_publikasi 
            ? Carbon::parse($this->tanggal_publikasi) 
            : ($this->status_publikasi === 'published' ? now() : null);

        $inginTerbit = $this->status_publikasi === 'published';

        $data = [
            'judul'             => $this->judul,
            'slug'              => $finalSlug,
            'kategori_id'       => $this->kategori_id,
            'penulis_id'        => $penulisId,
            'ringkasan'         => $this->ringkasan,
            'isi_konten'        => $this->isi_konten,
            'gambar_utama'      => $pathGambar,
            'keterangan_gambar' => $this->keterangan_gambar ?: null,
            'status_unggulan'   => $this->status_unggulan,
            'tanggal_publikasi' => $tanggalPublikasi,
            'mode_galeri'       => $this->mode_galeri,
            'tag_entitas'       => $this->tagEntitasTersimpan(),
            'tag'               => collect($this->tagEntitasTersimpan())->flatten()->values()->all(),
            // Metadata SEO per-artikel: kosong = null, supaya sisi publik jatuh
            // kembali ke turunan lama (judul/ringkasan/gambar_utama) seperti AC-4.
            'seo_title'         => trim($this->seo_title) ?: null,
            'seo_description'   => trim($this->seo_description) ?: null,
            'seo_image'         => $pathSeoImage !== '' ? $pathSeoImage : null,
            'seo_robots'        => $this->seo_robots !== '' ? $this->seo_robots : null,
            'noindex'           => $this->noindex,
        ];

        $statusLama = null;

        if ($this->beritaId) {
            $berita = Berita::findOrFail($this->beritaId);
            $statusLama = $berita->status_publikasi;
            $berita->update($data);
            session()->flash('pesan', 'Artikel berita "' . $berita->judul . '" berhasil diperbarui!');
        } else {
            $data['id'] = (string) Str::uuid();
            $data['jumlah_dilihat'] = 0;
            $data['status_publikasi'] = 'draft';
            $berita = Berita::create($data);
            session()->flash('pesan', 'Artikel berita baru berhasil diterbitkan!');
        }

        $this->sinkronkanGaleri($berita, $storage);

        // Transisi draft → published lewat satu jalur (lock + broadcast + audit).
        if ($inginTerbit) {
            app(PublikasiBerita::class)->terbitkan($berita, BeritaSumber::SUMBER_PUBLIKASI_MANUAL);
        } elseif ($statusLama === 'published') {
            $berita->forceFill(['status_publikasi' => 'draft'])->save();
        }

        $this->catatRiwayatRewriteEditor($berita);

        $this->redirect(route('admin.berita'), navigate: true);
    }

    /**
     * Simpan riwayat before-after bila penyimpanan ini menerapkan hasil Tulis Ulang AI.
     */
    protected function catatRiwayatRewriteEditor(Berita $berita): void
    {
        if ($this->naskahSebelum === []) {
            return;
        }

        $sebelum = [
            'judul' => (string) ($this->naskahSebelum['judul'] ?? ''),
            'isi_konten' => (string) ($this->naskahSebelum['isi_konten'] ?? ''),
        ];
        $sesudah = [
            'judul' => (string) $berita->judul,
            'isi_konten' => (string) $berita->isi_konten,
        ];

        if ($sebelum['judul'] === $sesudah['judul'] && $sebelum['isi_konten'] === $sesudah['isi_konten']) {
            return;
        }

        RiwayatTulisUlangBerita::create([
            'berita_id' => (string) $berita->id,
            'batch_id' => null,
            'pengguna_id' => auth()->id(),
            'gaya_bahasa' => null,
            'model' => (string) $this->modelRewriteAktif,
            'status' => RiwayatTulisUlangBerita::STATUS_BERHASIL,
            'pesan' => 'Naskah ditulis ulang dari halaman edit artikel.',
            'durasi' => (int) $this->rewriteDurasi,
            'sebelum' => $sebelum,
            'sesudah' => $sesudah,
        ]);
    }

    public function bukaRiwayatAi(): void
    {
        if (! $this->beritaId) {
            return;
        }

        $this->riwayatBeritaId = (string) $this->beritaId;
        $this->riwayatJudul = trim($this->judul) !== '' ? $this->judul : 'Artikel tanpa judul';
        $this->muatRiwayatAi();
        $this->tampilkanModalRiwayatAi = true;
    }

    public function tutupRiwayatAi(): void
    {
        $this->tampilkanModalRiwayatAi = false;
        $this->riwayatBeritaId = null;
        $this->riwayatJudul = '';
        $this->riwayatAi = [];
    }

    protected function muatRiwayatAi(): void
    {
        if ($this->riwayatBeritaId === null) {
            $this->riwayatAi = [];

            return;
        }

        $this->riwayatAi = RiwayatTulisUlangBerita::query()
            ->where('berita_id', $this->riwayatBeritaId)
            ->orderByDesc('dibuat_pada')
            ->limit(50)
            ->get()
            ->map(function (RiwayatTulisUlangBerita $riwayat): array {
                $sebelum = is_array($riwayat->sebelum) ? $riwayat->sebelum : null;
                $sesudah = is_array($riwayat->sesudah) ? $riwayat->sesudah : null;
                $adaBeda = $sebelum !== null && $sesudah !== null;

                return [
                    'id' => (string) $riwayat->id,
                    'status' => (string) $riwayat->status,
                    'pesan' => (string) ($riwayat->pesan ?? ''),
                    'durasi' => (int) $riwayat->durasi,
                    'model' => (string) ($riwayat->model ?? ''),
                    'sumber' => $riwayat->sumber ?: ($riwayat->batch_id ? 'Bulk AI Writer' : 'Halaman edit'),
                    'gaya_label' => $riwayat->gaya_bahasa
                        ? (BeritaGeneratorService::GAYA_BAHASA[$riwayat->gaya_bahasa]['label'] ?? '-')
                        : '-',
                    'waktu' => optional($riwayat->dibuat_pada)->translatedFormat('d M Y H:i') ?? '',
                    'judul_baru' => (string) ($sesudah['judul'] ?? ($sebelum['judul'] ?? '')),
                    'banding' => $adaBeda ? [
                        'judul' => BedaTeks::kata($sebelum['judul'] ?? '', $sesudah['judul'] ?? ''),
                        'isi' => BedaTeks::paragraf($sebelum['isi_konten'] ?? '', $sesudah['isi_konten'] ?? ''),
                    ] : null,
                ];
            })
            ->all();
    }

    /**
     * Normalisasi tag entitas ke lima kelompok baku: bersih, dedupe, maks 8 per grup.
     *
     * @return array<string, array<int, string>>
     */
    public function tagEntitasTersimpan(): array
    {
        $hasil = [];

        foreach (array_keys(Berita::JENIS_TAG) as $jenis) {
            $nilai = $this->tagEntitas[$jenis] ?? [];
            $bersih = [];

            foreach ((array) $nilai as $tag) {
                $tag = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $tag)) ?? '');
                $tag = mb_substr($tag, 0, 80);

                if (mb_strlen($tag) < 2) {
                    continue;
                }

                $kunci = mb_strtolower($tag);

                if (!isset($bersih[$kunci])) {
                    $bersih[$kunci] = $tag;
                }
            }

            $hasil[$jenis] = array_slice(array_values($bersih), 0, 8);
        }

        return $hasil;
    }

    public function tambahTag(): void
    {
        $tag = trim(preg_replace('/\s+/u', ' ', strip_tags($this->tagBaru)) ?? '');

        if (mb_strlen($tag) < 2) {
            $this->tagAiError = 'Tag minimal 2 karakter.';

            return;
        }

        $jenis = array_key_exists($this->tagJenis, Berita::JENIS_TAG) ? $this->tagJenis : 'person';
        $tag = mb_substr($tag, 0, 80);
        $grup = $this->tagEntitas[$jenis] ?? [];
        $sudahAda = collect($grup)->contains(fn ($item) => mb_strtolower(trim((string) $item)) === mb_strtolower($tag));

        if (!$sudahAda) {
            if (count($grup) >= 8) {
                $this->tagAiError = 'Maksimal 8 tag per kelompok.';
                $this->tagBaru = '';

                return;
            }

            $grup[] = $tag;
            $this->tagEntitas[$jenis] = array_values($grup);
        }

        $this->tagBaru = '';
        $this->tagAiError = '';
        $this->tagAiMessage = '';
    }

    public function hapusTag(string $jenis, int $index): void
    {
        if (!isset($this->tagEntitas[$jenis][$index])) {
            return;
        }

        unset($this->tagEntitas[$jenis][$index]);
        $this->tagEntitas[$jenis] = array_values($this->tagEntitas[$jenis]);
    }

    public function autoTagAi(BeritaGeneratorService $generator): void
    {
        $this->tagAiError = '';
        $this->tagAiMessage = '';

        try {
            $hasil = $generator->tagOtomatis(
                (string) $this->judul,
                (string) $this->ringkasan,
                (string) $this->isi_konten,
            );
        } catch (\Throwable $e) {
            report($e);
            $this->tagAiError = 'Gagal membuat tag otomatis: ' . $e->getMessage();

            return;
        }

        if (!($hasil['success'] ?? false) || empty($hasil['hasil'])) {
            $this->tagAiError = (string) ($hasil['message'] ?? 'Tag otomatis tidak menghasilkan entitas.');

            return;
        }

        $ditambah = 0;

        foreach (array_keys(Berita::JENIS_TAG) as $jenis) {
            $grup = $this->tagEntitas[$jenis] ?? [];
            $kunciAda = collect($grup)->mapWithKeys(
                fn ($item, $i) => [mb_strtolower(trim((string) $item)) => $i],
            )->all();

            foreach ((array) ($hasil['hasil'][$jenis] ?? []) as $tag) {
                $tag = trim((string) $tag);
                $kunci = mb_strtolower($tag);

                if (mb_strlen($tag) < 2 || isset($kunciAda[$kunci]) || count($grup) >= 8) {
                    continue;
                }

                $grup[] = $tag;
                $kunciAda[$kunci] = count($grup) - 1;
                $ditambah++;
            }

            $this->tagEntitas[$jenis] = array_values($grup);
        }

        $this->tagAiMessage = $ditambah > 0
            ? "AI menambahkan {$ditambah} tag baru dari judul dan isi berita."
            : 'Semua tag hasil AI sudah ada di daftar.';
    }

    public function simpanDraft(): void
    {
        $this->status_publikasi = 'draft';
        $this->simpan();
    }

    public function bukaModalTambahKategori(): void
    {
        $this->kategoriBaruNama = '';
        $this->kategoriBaruWarna = '#059669';
        $this->tampilkanModalKategori = true;
    }

    public function tutupModalTambahKategori(): void
    {
        $this->tampilkanModalKategori = false;
    }

    public function simpanKategoriBaru(): void
    {
        $this->validate([
            'kategoriBaruNama' => 'required|min:3|max:100|unique:media_kategori_berita,nama_kategori',
            'kategoriBaruWarna' => 'required',
        ], [
            'kategoriBaruNama.required' => 'Nama kategori wajib diisi.',
            'kategoriBaruNama.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        $kat = KategoriBerita::create([
            'id'             => (string) Str::uuid(),
            'nama_kategori'  => trim($this->kategoriBaruNama),
            'slug'           => Str::slug($this->kategoriBaruNama),
            'kode_warna_hex' => $this->kategoriBaruWarna ?: '#059669',
        ]);

        $this->kategori_id = $kat->id;
        $this->tutupModalTambahKategori();
        session()->flash('pesan', 'Kategori baru "' . $kat->nama_kategori . '" berhasil ditambahkan.');
    }

    public function render()
    {
        return view('livewire.backend.berita.berita-form', [
            'kategoriList' => KategoriBerita::withCount('berita')->orderBy('nama_kategori')->get(),
            'penulisList'  => Pengguna::orderBy('nama_lengkap')->get(),
        ]);
    }
}

