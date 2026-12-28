<?php

namespace App\Http\Controllers;

use App\Models\Content\Berita;
use App\Models\Content\BeritaGaleri;
use App\Models\Content\GaleriFoto;
use App\Models\Core\Pengguna;
use App\Support\AsetMedia;
use App\Support\SeoSitus;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Menyajikan favicon, varian ikon, robots.txt, aset branding, dan gambar konten
 * dari penyimpanan privat.
 *
 * Semua gambar dikirim lewat rute stream ini (bukan signed URL storage) supaya:
 *  - kredensial S3 (`X-Amz-Credential`) tidak pernah muncul di HTML (NFR-1);
 *  - URL ikon stabil sehingga dapat di-cache 1 tahun (`immutable`, D-02);
 *  - ikon manifest tidak kadaluarsa;
 *  - `og:image`, `<enclosure>` RSS, dan `window.PORTAL_DATA` tetap valid setelah
 *    masa berlaku signed URL 7 hari habis.
 *
 * Kegagalan baca/resize TIDAK boleh 500: ikon punya placeholder, gambar konten
 * punya 404 eksplisit (NFR-7).
 */
class SeoController extends Controller
{
    /** Pintu cache ikon dihitung sekali per request. */
    private ?bool $cacheIkon = null;

    /** Header cache untuk aset ikon (FR-FV-3). */
    private const HEADER_IKON = ['Cache-Control' => 'public, max-age=31536000, immutable'];

    /**
     * Header cache gambar konten: TANPA `immutable`, karena berkas pada path
     * yang sama bisa diganti (re-upload) dan `?v=` hanya ikut stempel baris.
     * `nosniff` + hanya raster: rute ini tidak boleh jadi asal SVG same-origin.
     */
    private const HEADER_GAMBAR = [
        'Cache-Control' => 'public, max-age=86400',
        'X-Content-Type-Options' => 'nosniff',
    ];

    /**
     * Pratinjau backend (`/admin/gambar/...`): asetnya belum layak publik, jadi
     * responsnya tidak boleh ikut tersimpan di cache bersama. `max-age` tetap
     * ada supaya modal pratinjau tidak mengunduh ulang 200 kB tiap klik.
     */
    private const HEADER_PRATINJAU = [
        'Cache-Control' => 'private, max-age=3600',
        'X-Content-Type-Options' => 'nosniff',
    ];

    /** Placeholder saat favicon belum pernah diunggah. */
    private const PLACEHOLDER_SVG = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#13522D"/><path d="M12 5a3.5 3.5 0 0 1 3.5 3.5v1h1a3.5 3.5 0 0 1 0 7h-1v1a3.5 3.5 0 0 1-7 0v-1h-1a3.5 3.5 0 0 1 0-7h1v-1A3.5 3.5 0 0 1 12 5z" fill="#C2F04E"/></svg>
SVG;

    public function favicon(): Response
    {
        return $this->saji(SeoSitus::faviconPath());
    }

    public function appleTouchIcon(): Response
    {
        return $this->saji(SeoSitus::appleIconPath());
    }

    /**
     * GET /og-image — `og:image`/`twitter:image` dari path disk privat (B1).
     *
     * Sumber berantai: `seo_og_image_path` → logo situs → favicon → placeholder.
     * Rute ini tidak boleh 404 saat gambar OG belum diunggah: `/og-image` ikut
     * daftar precache service worker, dan URL-nya bisa dipakai langsung oleh
     * pembagian tautan. `SeoSitus::ogImageUrl()` tetap null selama kunci OG
     * kosong, jadi placeholder logo/SVG tidak pernah menempel sebagai `og:image`
     * di `<head>` (tidak ada og:image yang menunjuk ke 404).
     */
    public function ogImage(): Response
    {
        return $this->saji(
            SeoSitus::ogImagePath()
                ?? SeoSitus::nilai(SeoSitus::KUNCI_LOGO)
                ?? SeoSitus::faviconPath()
        );
    }

    /** GET /publisher-logo — logo JSON-LD NewsMediaOrganization (B1). */
    public function publisherLogo(): Response
    {
        return $this->saji(SeoSitus::nilai(SeoSitus::KUNCI_SEO_PUBLISHER_LOGO), false);
    }

    /** GET /logo — logo situs untuk chrome admin/guest tanpa signed URL (B2). */
    public function logo(): Response
    {
        return $this->saji(SeoSitus::nilai(SeoSitus::KUNCI_LOGO), false);
    }

    /**
     * GET /gambar/berita/{slug} — gambar utama artikel (P0-2).
     *
     * Slug, bukan UUID: URL ini masuk `og:image` dan `<enclosure>` yang dibagikan
     * ke platform pihak ketiga. Artikel draft/arsip/terhapus => 404 (`terbit()`
     * + `firstOrFail()`), dan berkas yang sudah hilang => 404, bukan signed URL.
     *
     * Pengecualian (0a): peran yang sama dengan gerbang halaman admin berita boleh
     * melihat aset belum terbit di sini. Rute publik ini sengaja tidak memuat
     * `StartSession`, jadi kondisi itu hanya terpenuhi bila identitas pemanggil
     * masih dapat dikenali (mis. sesi "ingat saya"); jalur pratinjau andalannya
     * `pratinjauGambar()` di bawah.
     */
    public function gambarBerita(string $slug): Response
    {
        return $this->sajiBerita($slug, $this->bolehPratinjau('berita'));
    }

    /**
     * GET /gambar/berita-og/{slug} — gambar OG per-artikel (`media_berita.seo_image`).
     *
     * Sumbernya kolom path yang berbeda dari `gambarBerita()`, selain itu guardnya
     * identik: hanya artikel terbit (atau editor lewat pratinjau), hanya raster,
     * path tidak pernah diambil dari input. Artikel tanpa `seo_image` => 404,
     * pemanggil meta sudah mengembalikan null bila kolomnya kosong.
     */
    public function gambarBeritaOg(string $slug): Response
    {
        return $this->sajiKolomBerita($slug, 'seo_image', $this->bolehPratinjau('berita'));
    }

    /**
     * GET /gambar/berita-galeri/{id} — foto galeri di dalam artikel.
     *
     * Id UUID (stabil terhadap urutan ulang), dan hanya dilayani bila artikel
     * induknya terbit; kolom `path` tetap berisi path mentah.
     */
    public function gambarBeritaGaleri(string $id): Response
    {
        return $this->sajiGaleriBerita($id, $this->bolehPratinjau('berita'));
    }

    /**
     * GET /gambar/foto/{id} — foto Galeri Dokumentasi.
     *
     * Album yang disembunyikan (`status_tampil` false) tidak ikut terlayani,
     * sama seperti daftar publik di `GaleriIndex`.
     */
    public function gambarFoto(string $id): Response
    {
        return $this->sajiFoto($id, $this->bolehPratinjau('galeri'));
    }

    /**
     * GET /admin/gambar/{jenis}/{id} — pratinjau backend untuk aset yang belum
     * layak publik (0a): artikel draft/arsip dan album yang disembunyikan.
     *
     * Gerbangnya MIDDLEWARE, bukan kode: rute ini dipasang di dalam group
     * `auth` + `peran:super-admin,editor-berita` pada `routes/backend.php` —
     * persis peran yang boleh membuka `/admin/berita` dan `/admin/galeri`
     * sehingga tidak ada editor yang bisa melihat halaman tapi kehilangan
     * gambarnya. Anonim tidak pernah sampai ke sini (redirect login), dan
     * tidak ada parameter/token rahasia yang bisa ditebak.
     *
     * `jenis` dibatasi regex pada rute + `match` di bawah: path disk tidak pernah
     * diambil dari input, hanya dari kolom baris yang ditemukan.
     */
    public function pratinjauGambar(string $jenis, string $id): Response
    {
        return match ($jenis) {
            'berita' => $this->sajiBerita($id, true),
            'berita-og' => $this->sajiKolomBerita($id, 'seo_image', true),
            'berita-galeri' => $this->sajiGaleriBerita($id, true),
            'foto' => $this->sajiFoto($id, true),
            default => $this->belumAda(),
        };
    }

    /**
     * Peran yang boleh melihat aset belum terbit. Mekanisme peran lama:
     * `peran:super-admin,editor-berita` (routes/backend.php) dan izin modul
     * `Peran::DAFTAR_MODUL` — tidak ada API peran baru.
     */
    private function bolehPratinjau(string $modul): bool
    {
        $pengguna = auth()->user();

        return $pengguna instanceof Pengguna
            && ($pengguna->isEditorBerita() || $pengguna->punyaHakAkses($modul));
    }

    private function sajiBerita(string $slug, bool $pratinjau): Response
    {
        return $this->sajiKolomBerita($slug, 'gambar_utama', $pratinjau);
    }

    /**
     * Sajikan satu kolom gambar artikel. `kolom` datang dari kode (bukan input),
     * sehingga rute tidak pernah membaca path disk dari permintaan.
     */
    private function sajiKolomBerita(string $slug, string $kolom, bool $pratinjau): Response
    {
        $berita = Berita::query()
            ->when(! $pratinjau, fn ($q) => $q->terbit())
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->sajiGambar($berita->{$kolom}, $pratinjau);
    }

    private function sajiGaleriBerita(string $id, bool $pratinjau): Response
    {
        $foto = BeritaGaleri::query()
            ->when(! $pratinjau, fn ($q) => $q->whereHas('berita', fn ($b) => $b->terbit()))
            ->where('id', $id)
            ->firstOrFail();

        return $this->sajiGambar($foto->path, $pratinjau);
    }

    private function sajiFoto(string $id, bool $pratinjau): Response
    {
        $foto = GaleriFoto::query()
            ->when(! $pratinjau, fn ($q) => $q->whereHas('album', fn ($a) => $a->where('status_tampil', true)))
            ->where('id', $id)
            ->firstOrFail();

        return $this->sajiGambar($foto->gambar_url, $pratinjau);
    }

    /**
     * GET /icon/{varian} — ukuran tetap dari SeoSitus::VARIAN_IKON. Tidak ada
     * override `?s=`: varian lain harus lewat varian baru supaya rute tidak
     * menjadi generator resize tak terbatas dengan hasil ter-cache 1 tahun (M5).
     */
    public function icon(string $varian): Response
    {
        abort_unless(array_key_exists($varian, SeoSitus::VARIAN_IKON), 404);

        $konfig = SeoSitus::VARIAN_IKON[$varian];
        $size = $konfig['size'];
        $path = SeoSitus::sumberIkon($varian);

        if ($path === null) {
            return $this->placeholder();
        }

        if (SeoSitus::isUrlAbsolut($path)) {
            return redirect()->away($path);
        }

        // Fase 2b: hasil resize disimpan lintas-request (kunci memuat
        // `pwa_sw_cache_version` + `versiIkon()`), jadi satu ikon tidak lagi
        // dibaca dari disk + di-GD-ulang untuk setiap pengunjung. Hanya hasil
        // resize yang sukses yang di-cache: placeholder / berkas asli tidak.
        $kunci = SeoSitus::kunciCacheIkon($varian);

        if ($this->cacheIkonAktif()) {
            $tersimpan = $this->bacaIkonCache($kunci);

            if ($tersimpan !== null) {
                return $this->respons($tersimpan, 'image/png');
            }
        }

        $mentah = $this->baca($path);

        if ($mentah === null) {
            return $this->placeholder();
        }

        $hasil = $this->ubahUkuran($mentah, $size, $konfig['maskable']);

        if ($hasil === null) {
            // Sumber SVG/ICO tidak selalu terbaca GD: sajikan berkas asli dengan MIME benar.
            return $this->respons($mentah, SeoSitus::mimeIkon($path));
        }

        if ($this->cacheIkonAktif()) {
            $this->tulisIkonCache($kunci, $hasil);
        }

        return $this->respons($hasil, 'image/png');
    }

    /**
     * Bungkus byte PNG supaya bisa disimpan store mana pun.
     *
     * WAJIB, bukan opsional: `CACHE_STORE=database` (bawaan `.env` dev di mesin
     * ini) menulis ke kolom `cache.value` bertipe TEXT dengan utf8mb4, dan
     * header PNG `‰PNG\r\n\x1a\n` BUKAN UTF-8 yang valid. Tanpa encoding, tiap
     * `/icon/{varian}` melempar
     * `SQLSTATE[HY000]: General error: 1366 Incorrect string value: '\x89PNG...'
     *  for column 'value'` → 500 untuk favicon/apple-touch/ikon manifest, bukan
     * sekadar cache yang gagal. Base64 murni ASCII sehingga file/database/
     * redis/sqlite sama-sama menerimanya; biaya +33% ukuran pada ikon 5–30 KB
     * jauh lebih murah daripada satu panggilan GD.
     */
    private function bungkusIkon(string $png): string
    {
        return 'b64:'.base64_encode($png);
    }

    /**
     * @return string|null byte PNG, atau null bila entri tidak bisa dipakai
     */
    private function uraiIkon(mixed $tersimpan): ?string
    {
        if (! is_string($tersimpan) || $tersimpan === '') {
            return null;
        }

        if (str_starts_with($tersimpan, 'b64:')) {
            $urai = base64_decode(substr($tersimpan, 4), true);

            return $urai === false ? null : $urai;
        }

        // Entri lama (byte mentah) hanya bisa ada pada store biner-safe seperti
        // `file`/`array`: baca apa adanya, digantikan pada penulisan berikutnya.
        return $tersimpan;
    }

    /**
     * Gagal baca tidak boleh mengubah respons ikon: anggap miss.
     */
    private function bacaIkonCache(string $kunci): ?string
    {
        try {
            return $this->uraiIkon(Cache::get($kunci));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Gagal tulis juga tidak boleh mematikan rute (mis. store menolak nilai
     * >1 MB pada memcached, atau kolom TEXT penuh): tulis-saja-kalau-bisa.
     */
    private function tulisIkonCache(string $kunci, string $hasil): void
    {
        try {
            Cache::put($kunci, $this->bungkusIkon($hasil), SeoSitus::IKON_CACHE_TTL);
        } catch (\Throwable) {
            // Sengaja diam: rute tetap melayani PNG hasil GD request ini.
        }
    }

    /**
     * Pintu cache ikon: `IKON_CACHE_TTL` (konstan > 0) dan
     * `config('portal.pwa.ikon_cache')` yang bisa dikosongkan pemilik lewat
     * `PWA_IKON_CACHE=false`.
     *
     * Keandalan store TIDAK ikut dicek di sini — tidak ada driver probe yang
     * murah, dan kegagalan store sudah ditangani langsung oleh
     * `bacaIkonCache()`/`tulisIkonCache()` yang fail-open, sementara payloadnya
     * dibuat lewat `bungkusIkon()` sehingga bisa disimpan store bertipe teks.
     */
    private function cacheIkonAktif(): bool
    {
        if ($this->cacheIkon === null) {
            $this->cacheIkon = SeoSitus::IKON_CACHE_TTL > 0
                && (bool) config('portal.pwa.ikon_cache', true);
        }

        return $this->cacheIkon;
    }

    /**
     * robots.txt dinamis + baris Sitemap (FR-SEO-6).
     */
    public function robots(): Response
    {
        $baris = ['User-agent: *'];

        if (! SeoSitus::indexingAktif()) {
            $baris[] = 'Disallow: /';
        } else {
            $baris[] = 'Allow: /';

            foreach (['/admin', '/admin/', '/livewire', '/api/'] as $larang) {
                $baris[] = 'Disallow: '.$larang;
            }

            if (SeoSitus::sitemapAktif()) {
                $baris[] = '';
                $baris[] = 'Sitemap: '.SeoSitus::url('/sitemap.xml');
            }
        }

        return response(implode("\n", $baris)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    /**
     * Sajikan berkas ikon mentah (tanpa resize) dari disk aktif.
     *
     * @param  bool  $pakaiPlaceholder  false = 404 untuk aset yang memang belum
     *                                  diunggah (og-image/logo), agar tidak ada
     *                                  SVG placeholder yang menyamar jadi foto.
     */
    private function saji(?string $path, bool $pakaiPlaceholder = true): Response
    {
        if ($path === null || trim($path) === '') {
            return $pakaiPlaceholder ? $this->placeholder() : $this->belumAda();
        }

        if (SeoSitus::isUrlAbsolut($path)) {
            return redirect()->away($path);
        }

        $mentah = $this->baca($path);

        if ($mentah === null) {
            return $pakaiPlaceholder ? $this->placeholder() : $this->belumAda();
        }

        return $this->respons($mentah, SeoSitus::mimeIkon($path));
    }

    /**
     * Sajikan gambar konten raster dari path disk privat.
     *
     * Berbeda dengan `saji()`: tidak ada placeholder SVG (foto artikel tidak boleh
     * menyamar menjadi branding) dan tidak ada `redirect()->away()` — rute ini
     * hanya dipakai untuk path disk, sehingga tidak pernah menjadi open redirect.
     * Berkas hilang / format bukan raster => 404.
     *
     * `$pratinjau` hanya mengubah POSTUR CACHE (private vs public) dan cara
     * `AsetMedia` memilih disk; keamanan aset belum terbit dijamin middlewares
     * rute, bukan oleh fungsi ini.
     */
    private function sajiGambar(?string $kolom, bool $pratinjau = false): Response
    {
        $path = AsetMedia::pathDisk($kolom);

        if ($path === null) {
            return $this->belumAda();
        }

        $mentah = $this->baca($path, true);

        if ($mentah === null) {
            return $this->belumAda();
        }

        $mime = AsetMedia::mimeGambar($path, $mentah);

        if ($mime === null) {
            return $this->belumAda();
        }

        return response($mentah, 200, array_merge(
            $pratinjau ? self::HEADER_PRATINJAU : self::HEADER_GAMBAR,
            [
                'Content-Type' => $mime,
                'Content-Length' => (string) strlen($mentah),
            ]
        ));
    }

    /**
     * Resize ke kanvas tepat `$size` piksel (B3). `scaleDown()` tidak pernah
     * memperbesar, sehingga ikon sumber 500px menghasilkan "512x512" palsu di
     * manifest dan installability gagal. Kanvas presisi + aspect-fit menjaga
     * `sizes:` manifest selalu sesuai dimensi keluaran.
     */
    private function ubahUkuran(string $mentah, int $size, bool $maskable): ?string
    {
        try {
            $manajer = new ImageManager(new Driver);
            $sisiIsi = $maskable ? (int) floor($size * 0.7) : $size;
            $isi = $manajer->read($mentah)->scale($sisiIsi, $sisiIsi);

            $kanvas = $maskable
                ? $manajer->create($size, $size)->fill($this->warnaKanvas())
                : $manajer->create($size, $size);

            return (string) $kanvas->place($isi, 'center', 0, 0)->toPng();
        } catch (\Throwable $e) {
            Log::warning('SeoController: gagal mengubah ukuran ikon ('.$e->getMessage().'), memakai berkas asli.');

            return null;
        }
    }

    private function warnaKanvas(): string
    {
        $warna = (string) SeoSitus::backgroundColor();

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $warna) === 1 ? $warna : SeoSitus::WARNA_LATAR_BAWAAN;
    }

    /**
     * Baca berkas dari disk aktif lalu disk cadangan; gagal = null.
     *
     * Mekanisme sebenarnya ada di `AsetMedia` agar rute branding dan rute gambar
     * konten memakai satu guard traversal & satu urutan disk (item 1 P0-2).
     * `$konten = true` mempersempit disk cadangan (0b): aset konten tidak dicari
     * ke semua disk S3 yang belum tentu ber-kredensial.
     */
    private function baca(string $path, bool $konten = false): ?string
    {
        return AsetMedia::baca($path, $konten);
    }

    private function respons(string $isi, string $mime): Response
    {
        return response($isi, 200, array_merge([
            'Content-Type' => $mime,
            'Content-Length' => (string) strlen($isi),
        ], self::HEADER_IKON));
    }

    private function placeholder(): Response
    {
        return response(self::PLACEHOLDER_SVG, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /** Aset opsional (og-image/logo penerbit/logo) memang belum diunggah. */
    private function belumAda(): never
    {
        abort(404, 'Aset gambar belum diunggah.');
    }
}
