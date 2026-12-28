<?php

namespace App\Support;

use App\Models\Core\PengaturanSitus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Satu sumber kebenaran untuk favicon, meta SEO, PWA, dan analytics situs.
 *
 * Semantik toggle mengikuti konvensi kelompok `beranda` (BlokBeranda): baris
 * pengaturan tidak ada = ON, hanya literal '0' yang mematikan. Pengecualian
 * sesuai PRD §4.1: `pwa_enabled` dan `analytics_enabled` default OFF karena
 * keduanya fitur baru yang aktivasinya harus keputusan admin (D-05).
 *
 * Semua URL ikon DIARAHKAN ke rute stream `/icon/*` dan tidak pernah ke
 * `PengaturanSitus::ambilUrl()`: signed URL S3 memuat `X-Amz-Credential`,
 * berubah tiap request, dan kadaluarsa (NFR-1, D-02).
 */
final class SeoSitus
{
    /** Kelompok baris pada tabel `sys_pengaturan_situs`. */
    public const KELOMPOK_BRANDING = 'branding';

    public const KELOMPOK_SEO = 'seo';

    public const KELOMPOK_PWA = 'pwa';

    public const KELOMPOK_ANALYTICS = 'analytics';

    /** Kelompok yang memicu auto-bump cache ikon + service worker saat disimpan. */
    public const KELOMPOK_BERKEPENTINGAN_CACHE = ['branding', 'seo', 'pwa', 'analytics'];

    // Kelompok branding
    public const KUNCI_FAVICON = 'favicon_path';

    public const KUNCI_LOGO = 'logo_path';

    public const KUNCI_FAVICON_UPDATE = 'favicon_updated_at';

    public const KUNCI_APPLE_ICON = 'apple_touch_icon_path';

    // Kelompok seo
    public const KUNCI_SEO_TITLE_DEFAULT = 'seo_title_default';

    public const KUNCI_SEO_TITLE_SUFFIX = 'seo_title_suffix';

    public const KUNCI_SEO_DESCRIPTION = 'seo_description_default';

    public const KUNCI_SEO_OG_IMAGE = 'seo_og_image_path';

    public const KUNCI_SEO_OG_WIDTH = 'seo_og_image_width';

    public const KUNCI_SEO_OG_HEIGHT = 'seo_og_image_height';

    public const KUNCI_SEO_TWITTER_HANDLE = 'seo_twitter_handle';

    public const KUNCI_SEO_ROBOTS = 'seo_robots_default';

    public const KUNCI_SEO_INDEXING = 'seo_indexing';

    public const KUNCI_SEO_WEBMASTER_GOOGLE = 'seo_webmaster_google';

    public const KUNCI_SEO_WEBMASTER_BING = 'seo_webmaster_bing';

    public const KUNCI_SEO_WEBMASTER_YANDEX = 'seo_webmaster_yandex';

    public const KUNCI_SEO_PUBLISHER_LOGO = 'seo_jsonld_publisher_logo';

    public const KUNCI_SEO_HREFLANG = 'seo_hreflang';

    public const KUNCI_SEO_SITEMAP = 'seo_sitemap_aktif';

    public const KUNCI_SEO_SITEMAP_MAKS = 'seo_sitemap_maks';

    public const KUNCI_SEO_FEED = 'seo_feed_aktif';

    public const KUNCI_SEO_LANDING_INJECT = 'seo_landing_meta_inject';

    // Kelompok pwa
    public const KUNCI_PWA_ENABLED = 'pwa_enabled';

    public const KUNCI_PWA_NAME = 'pwa_name';

    public const KUNCI_PWA_SHORT_NAME = 'pwa_short_name';

    public const KUNCI_PWA_DESCRIPTION = 'pwa_description';

    public const KUNCI_PWA_START_URL = 'pwa_start_url';

    public const KUNCI_PWA_DISPLAY = 'pwa_display';

    public const KUNCI_PWA_THEME_COLOR = 'pwa_theme_color';

    public const KUNCI_PWA_BACKGROUND_COLOR = 'pwa_background_color';

    public const KUNCI_PWA_ICON_192 = 'pwa_icon_192_path';

    public const KUNCI_PWA_ICON_512 = 'pwa_icon_512_path';

    public const KUNCI_PWA_ICON_MASKABLE = 'pwa_icon_maskable_path';

    public const KUNCI_PWA_OFFLINE_PAGE = 'pwa_offline_page';

    public const KUNCI_PWA_CACHE_VERSION = 'pwa_sw_cache_version';

    public const KUNCI_PWA_IOS_META = 'pwa_ios_meta';

    public const KUNCI_PWA_INSTALL_PROMPT = 'pwa_install_prompt';

    /**
     * Opsional: TTL (sekunder) cache manifest lintas-permintaan, dibaca
     * `PwaController::manifest()` lewat `SeoSitus::manifestTtl()`. Kosong / baris
     * tidak ada / bukan angka positif = TIDAK di-cache, sehingga manifest selalu
     * dihitung dari nilai pengaturan terkini (perilaku bawaan yang aman).
     *
     * Bila diisi, kunci cache memuat stempel isi tabel
     * (`SeoSitus::manifestStempel()` = `pwa_sw_cache_version` +
     * `MAX(diperbarui_pada)` + jumlah baris), jadi perubahan admin — termasuk
     * `nama_situs` yang berada di kelompok `umum` dan tidak menaikkan versi
     * cache — langsung memindahkan manifest ke kunci baru.
     */
    public const KUNCI_PWA_MANIFEST_CACHE = 'pwa_manifest_cache_ttl';

    public const MANIFEST_CACHE_KUNCI = 'kormi:pwa:manifest';

    // Kelompok analytics
    public const KUNCI_ANALYTICS_ENABLED = 'analytics_enabled';

    public const KUNCI_ANALYTICS_GA4_ID = 'analytics_ga4_id';

    public const KUNCI_ANALYTICS_PAGE_VIEW = 'analytics_ga4_send_page_view';

    public const KUNCI_ANALYTICS_ANONYMIZE = 'analytics_anonymize_ip';

    public const KUNCI_ANALYTICS_DNT = 'analytics_respect_dnt';

    public const KUNCI_ANALYTICS_CONSENT = 'analytics_consent_mode';

    /** Nilai bawaan yang persis menghasilkan tampilan portal hari ini. */
    public const DESKRIPSI_BAWAAN = 'Portal berita terdepan, akurat, dan berkarakter untuk masyarakat Jawa Barat. Berita Bandung Raya, Priangan Timur, Bodebek, Pantura, dan Ciayumajakuning.';

    /**
     * Label RSS baseline. Dipakai bila sufiks judul belum diisi atau sama dengan
     * nama situs, agar kanal tidak berbunyi "Nama — Nama" (M2).
     */
    public const LABEL_FEED_BAWAAN = 'Portal Berita Jawa Barat';

    /**
     * Rute stream aset gambar pengaturan — bukan signed URL, sehingga kredensial
     * penyimpanan (`X-Amz-Credential`) tidak pernah muncul di HTML (FR-FV-2).
     */
    public const RUTE_FAVICON = 'seo.favicon';

    public const RUTE_OG_IMAGE = 'seo.og-image';

    public const RUTE_PUBLISHER_LOGO = 'seo.publisher-logo';

    public const RUTE_LOGO = 'seo.logo';

    public const ROBOTS_BAWAAN = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

    public const TEMA_WARNA_BAWAAN = '#13522D';

    public const WARNA_LATAR_BAWAAN = '#FFFFFF';

    /** Pola GA4 measurement ID yang sah (FR-AN-1). */
    public const POLA_GA4 = '/^G-[A-Za-z0-9]{4,}$/';

    /**
     * Varian ikon yang dilayani rute `/icon/{varian}`.
     * `size` = sisi piksel, `maskable` = tambah safe-area ~15% pada kanvas warna tunggal.
     */
    public const VARIAN_IKON = [
        'size16' => ['size' => 16, 'maskable' => false],
        'size32' => ['size' => 32, 'maskable' => false],
        'size180' => ['size' => 180, 'maskable' => false],
        'size192' => ['size' => 192, 'maskable' => false],
        'size512' => ['size' => 512, 'maskable' => false],
        'maskable192' => ['size' => 192, 'maskable' => true],
        'maskable512' => ['size' => 512, 'maskable' => true],
    ];

    /** Cache nilai pengaturan per request agar satu render head tidak 20× query. */
    private static ?array $memo = null;

    /**
     * Buang cache request-scope. Untuk tulis lewat model tidak diperlukan lagi
     * (`PengaturanSitus::simpan()` menyegarkan memo via `segar()`, M3); panggil
     * manual setelah tabel ditulis di luar model — seeder, import, atau DB edit.
     *
     * Fase 2b: sekalian menjadi titik pembersihan cache lintas-request milik
     * lapisan ini (manifest + hasil resize ikon). Kebenaran isi tidak bergantung
     * pada panggilan ini — entri cache selalu diverifikasi terhadap
     * `manifestStempel()` saat dibaca — jadi fungsi sebenarnya adalah garbage
     * collection agar entri lama tidak menumpuk di `CACHE_STORE=file`.
     */
    public static function lupaCache(): void
    {
        self::$memo = null;
        TautanPublik::lupaBasis();

        self::lupaCacheManifest();
        self::lupaIkonCache();
    }

    /**
     * Segarkan satu kunci pada memo request-setelah tulis (M3). Memo yang belum
     * terbentuk sengaja tidak dipaksa: baca berikutnya sudah mengambil nilai baru.
     */
    public static function segar(string $kunci, ?string $nilai): void
    {
        if (self::$memo === null) {
            return;
        }

        if ($nilai === null || trim((string) $nilai) === '') {
            unset(self::$memo[$kunci]);

            return;
        }

        self::$memo[$kunci] = (string) $nilai;
    }

    /**
     * Nilai mentah satu kunci. Tabel belum ada (install awal / migrate) => default.
     */
    public static function nilai(string $kunci, ?string $default = null): ?string
    {
        $semua = self::semua();
        $nilai = $semua[$kunci] ?? null;

        if ($nilai === null || trim((string) $nilai) === '') {
            return $default;
        }

        return (string) $nilai;
    }

    /**
     * Semantik toggle warisan: baris absen = ON, literal '0' = OFF.
     */
    public static function gerbang(string $kunci, bool $default = true): bool
    {
        $nilai = self::semua()[$kunci] ?? null;

        if ($nilai === null || trim((string) $nilai) === '') {
            return $default;
        }

        return trim((string) $nilai) !== '0';
    }

    /**
     * Semantik toggle fitur baru: default OFF, hanya literal '1' yang menyalakan.
     */
    public static function gerbangOptIn(string $kunci): bool
    {
        return self::nilai($kunci, '0') === '1';
    }

    private static function semua(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        try {
            self::$memo = PengaturanSitus::query()
                ->pluck('nilai_pengaturan', 'kunci_pengaturan')
                ->all();
        } catch (\Throwable) {
            // Basis data belum siap (migration berjalan / setup awal): head tetap terisi default.
            self::$memo = [];
        }

        return self::$memo;
    }

    // ---------------------------------------------------------------- branding

    public static function faviconPath(): ?string
    {
        return self::nilai(self::KUNCI_FAVICON);
    }

    public static function appleIconPath(): ?string
    {
        return self::nilai(self::KUNCI_APPLE_ICON) ?? self::faviconPath();
    }

    /**
     * Penanda perubahan aset ikon. Bukan sekadar `favicon_updated_at`: path aset
     * ikut dikunci sehingga aset yang berpindah lewat import/seed/pergantian profil
     * penyimpanan tetap memaksa browser menyegar URL yang di-cache 1 tahun (M4).
     */
    public static function versiIkon(): string
    {
        $stempel = (string) (self::nilai(self::KUNCI_FAVICON_UPDATE) ?? 'bawaan');

        $bahan = $stempel.'|'
            .self::nilai(self::KUNCI_FAVICON, '').'|'
            .self::nilai(self::KUNCI_APPLE_ICON, '').'|'
            .self::nilai(self::KUNCI_PWA_ICON_192, '').'|'
            .self::nilai(self::KUNCI_PWA_ICON_512, '').'|'
            .self::nilai(self::KUNCI_PWA_ICON_MASKABLE, '');

        return substr(md5($bahan), 0, 12);
    }

    /**
     * URL ikon non-expiring + cache-buster (D-02, FR-FV-4). Ukuran ditentukan
     * varian saja: `?s=` dibuang supaya rute tidak jadi generator resize tak
     * terbatas yang hasilnya ikut ter-cache publik 1 tahun (M5).
     */
    public static function iconUrl(string $varian): string
    {
        if (! array_key_exists($varian, self::VARIAN_IKON)) {
            $varian = 'size32';
        }

        return self::url('/icon/'.$varian, ['v' => self::versiIkon()]);
    }

    public static function faviconUrl(): string
    {
        return self::url('/favicon.ico', ['v' => self::versiIkon()]);
    }

    public static function appleTouchIconUrl(): string
    {
        return self::url('/apple-touch-icon.png', ['v' => self::versiIkon()]);
    }

    /**
     * URL absolut aset gambar pengaturan. URL luar dipakai apa adanya; path disk
     * dilayani rute stream ber-cache-buster. Null = aset memang belum ada, sehingga
     * pemanggil tidak pernah menempelkan URL rusak ke `<head>` (B1, FR-FV-2).
     */
    private static function asetUrl(?string $path, string $namaRute): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        if (self::isUrlAbsolut($path)) {
            return $path;
        }

        if (! Route::has($namaRute)) {
            return null;
        }

        return self::routeUrl($namaRute, ['v' => self::versiIkon()]);
    }

    /** Logo situs untuk tampilan admin/guest tanpa signed URL (FR-FV-2). */
    public static function logoUrl(): ?string
    {
        return self::asetUrl(self::nilai(self::KUNCI_LOGO), self::RUTE_LOGO);
    }

    /**
     * Ikon situs yang benar-benar terunggah, untuk cadangan logo Navbar/Footer.
     * `faviconUrl()` selalu berisi URL (rutenya memberi placeholder), jadi tidak
     * cocok untuk pola `@if($faviconUrl)` yang mengharapkan null bila belum ada.
     */
    public static function faviconAsetUrl(): ?string
    {
        return self::asetUrl(self::nilai(self::KUNCI_FAVICON), self::RUTE_FAVICON);
    }

    // --------------------------------------------------------------------- seo

    public static function namaSitus(): string
    {
        return (string) (self::nilai('nama_situs') ?? 'Jabar Istimewa');
    }

    public static function tagline(): string
    {
        return (string) (self::nilai('tagline_situs') ?? 'Portal Berita Jawa Barat');
    }

    public static function titleSuffix(): string
    {
        return self::nilai(self::KUNCI_SEO_TITLE_SUFFIX) ?? self::namaSitus();
    }

    /**
     * "Utama — Sufiks" tanpa penggandaan merek: sufiks bawaan sama dengan nama
     * situs, jadi hasil "Jabar Istimewa — Jabar Istimewa" mustahil terjadi (M2).
     */
    public static function gabungJudul(string $utama, ?string $suffix = null): string
    {
        $utama = trim($utama);
        $suffix = trim((string) ($suffix ?? self::titleSuffix()));

        if ($suffix === '' || strcasecmp($suffix, $utama) === 0) {
            return $utama;
        }

        return $utama.' — '.$suffix;
    }

    /**
     * Label kanal RSS. Bila admin belum mengisi sufiks yang berbeda dari nama
     * situs, ekor kembali ke label baseline `Portal Berita Jawa Barat` (M2).
     */
    public static function labelFeed(): string
    {
        $nama = self::namaSitus();
        $suffix = trim((string) self::nilai(self::KUNCI_SEO_TITLE_SUFFIX, ''));

        return $nama.' — '.($suffix === '' || strcasecmp($suffix, $nama) === 0
            ? self::LABEL_FEED_BAWAAN
            : $suffix);
    }

    public static function titleDefault(): string
    {
        $tersimpan = self::nilai(self::KUNCI_SEO_TITLE_DEFAULT);

        if ($tersimpan !== null) {
            return $tersimpan;
        }

        // `gabungJudul()` mencegah nama situs dan tagline yang sama terduplikasi.
        return self::gabungJudul(self::namaSitus(), self::tagline());
    }

    /**
     * Prioritas: kunci SEO > `deskripsi_situs` > konstanta bawaan portal.
     */
    public static function descriptionDefault(): string
    {
        return self::nilai(self::KUNCI_SEO_DESCRIPTION)
            ?? self::nilai('deskripsi_situs')
            ?? self::DESKRIPSI_BAWAAN;
    }

    public static function ogImagePath(): ?string
    {
        return self::nilai(self::KUNCI_SEO_OG_IMAGE);
    }

    /**
     * `og:image` / `twitter:image`. Path disk privat (minio/S3) TIDAK pernah
     * dirakit jadi `basis() . '/' . $path` — path itu tidak publik dan signed URL
     * membocorkan kredensial. Aset dilayani rute stream `seo.og-image` (B1).
     */
    public static function ogImageUrl(): ?string
    {
        return self::asetUrl(self::ogImagePath(), self::RUTE_OG_IMAGE);
    }

    public static function ogImageWidth(): int
    {
        return max(1, (int) (self::nilai(self::KUNCI_SEO_OG_WIDTH) ?? 1200));
    }

    public static function ogImageHeight(): int
    {
        return max(1, (int) (self::nilai(self::KUNCI_SEO_OG_HEIGHT) ?? 630));
    }

    public static function twitterHandle(): ?string
    {
        return self::nilai(self::KUNCI_SEO_TWITTER_HANDLE);
    }

    public static function indexingAktif(): bool
    {
        return self::gerbang(self::KUNCI_SEO_INDEXING, true);
    }

    /**
     * `robots` sitewide. Saat indexing dimatikan, nilai situs dipaksa noindex
     * (FR-SEO-6) tanpa mengubah halaman admin yang memang sudah noindex.
     */
    public static function robotsDefault(): string
    {
        if (! self::indexingAktif()) {
            return 'noindex, nofollow';
        }

        return self::nilai(self::KUNCI_SEO_ROBOTS) ?? self::ROBOTS_BAWAAN;
    }

    /**
     * Gabungkan robots halaman dengan gerbang sitewide: '0' indexing menang,
     * dan `noindex` eksplisit pada halaman tetap dipertahankan.
     */
    public static function robotsUntuk(?string $nilaiHalaman): string
    {
        if (! self::indexingAktif()) {
            return 'noindex, nofollow';
        }

        $nilai = trim((string) $nilaiHalaman);

        return $nilai !== '' ? $nilai : self::robotsDefault();
    }

    /**
     * Meta verifikasi webmaster (google/bing/yandex), hanya nilai terisi.
     *
     * @return array<string, string>
     */
    public static function webmasterMeta(): array
    {
        $peta = [
            'google-site-verification' => self::KUNCI_SEO_WEBMASTER_GOOGLE,
            'msvalidate.01' => self::KUNCI_SEO_WEBMASTER_BING,
            'yandex-verification' => self::KUNCI_SEO_WEBMASTER_YANDEX,
        ];

        $hasil = [];

        foreach ($peta as $nama => $kunci) {
            $nilai = self::nilai($kunci);

            if ($nilai !== null && preg_match('/^[\w=+\-.]{4,128}$/', $nilai) === 1) {
                $hasil[$nama] = $nilai;
            }
        }

        return $hasil;
    }

    public static function hreflangAktif(): bool
    {
        return self::gerbang(self::KUNCI_SEO_HREFLANG, true);
    }

    public static function sitemapAktif(): bool
    {
        return self::gerbang(self::KUNCI_SEO_SITEMAP, true);
    }

    public static function sitemapMaks(): int
    {
        $nilai = (int) (self::nilai(self::KUNCI_SEO_SITEMAP_MAKS) ?? 2000);

        return $nilai > 0 ? min($nilai, 50000) : 2000;
    }

    public static function feedAktif(): bool
    {
        return self::gerbang(self::KUNCI_SEO_FEED, true);
    }

    /** Gerbang injeksi head ke output landing HTML mentah; default OFF (B-8). */
    public static function landingMetaInject(): bool
    {
        return self::gerbang(self::KUNCI_SEO_LANDING_INJECT, false);
    }

    /**
     * Logo penerbit untuk JSON-LD. Sengaja TIDAK fall-back ke `logo_path`
     * karena path itu hanya punya signed URL (bocorkan X-Amz-* di <head>).
     * Path disk dilayani rute stream `seo.publisher-logo` (B1); null bila
     * aset belum diunggah agar blok `logo` di-skip, bukan disuruh 404.
     */
    public static function publisherLogoUrl(): ?string
    {
        return self::asetUrl(self::nilai(self::KUNCI_SEO_PUBLISHER_LOGO), self::RUTE_PUBLISHER_LOGO);
    }

    // --------------------------------------------------------------------- pwa

    public static function pwaAktif(): bool
    {
        return self::gerbangOptIn(self::KUNCI_PWA_ENABLED);
    }

    public static function themeColor(): string
    {
        return self::nilai(self::KUNCI_PWA_THEME_COLOR) ?? self::TEMA_WARNA_BAWAAN;
    }

    public static function backgroundColor(): string
    {
        return self::nilai(self::KUNCI_PWA_BACKGROUND_COLOR) ?? self::WARNA_LATAR_BAWAAN;
    }

    public static function cacheVersion(): string
    {
        $nilai = preg_replace('/[^A-Za-z0-9._\-]/', '', (string) self::nilai(self::KUNCI_PWA_CACHE_VERSION));

        return $nilai !== '' ? $nilai : 'v1';
    }

    /**
     * TTL cache manifest lintas-request (detik). 0 = tidak di-cache: manifest
     * dihitung ulang dari nilai pengaturan pada tiap request. Sumber nilai:
     * baris `pwa_manifest_cache_ttl` (bisa diisi admin), lalu
     * `config('portal.pwa.manifest_cache_ttl')` / `PWA_MANIFEST_CACHE_TTL` untuk
     * pemilik yang tidak mau ada baris kredensial-adjacent di DB.
     */
    public static function manifestTtl(): int
    {
        $nilai = (int) trim((string) self::nilai(self::KUNCI_PWA_MANIFEST_CACHE, ''));

        return $nilai > 0 ? $nilai : max(0, (int) config('portal.pwa.manifest_cache_ttl', 0));
    }

    /**
     * Stempel isi tabel pengaturan. `pwa_sw_cache_version` saja tidak cukup:
     * `nama_situs` disimpan pada kelompok `umum` sehingga pergantian nama situs
     * TIDAK menaikkan versi cache. Satu query agregat ini membuat entri cache
     * selalu bisa membuktikan dirinya masih cocok dengan DB yang sedang dipakai
     * — termasuk untuk tulis langsung via SQL/import/seed.
     */
    public static function manifestStempel(): string
    {
        try {
            $baris = PengaturanSitus::query()
                ->selectRaw("COALESCE(MAX(diperbarui_pada), '0') as ubah, COUNT(*) as jumlah")
                ->first();
        } catch (\Throwable) {
            // Tabel belum ada (install awal) => manifest tetap dibangun dari default.
            return self::cacheVersion().'|0|0';
        }

        return self::cacheVersion().'|'.($baris->ubah ?? '0').'|'.(string) ($baris->jumlah ?? '0');
    }

    /**
     * Buang entri cache manifest pada versi yang sedang aktif. Entri versi lama
     * tidak bisa ditebak kunci-nya; ia dibatasi TTL (satu kunci manifest hanya
     * beberapa ratus byte, jadi tidak ada risiko penumpukan).
     */
    public static function lupaCacheManifest(): void
    {
        Cache::forget(self::MANIFEST_CACHE_KUNCI);
    }

    /**
     * Cache hasil resize ikon (Fase 2b item 1/7): rute `/icon/{varian}` tidak
     * boleh membaca berkas sumber + menjalankan GD pada SETIAP request.
     *
     * `Cache::tags` tidak dipakai: `CACHE_STORE=file` (bawaan image Docker dan
     * produksi Vercel) tidak mendukung tag — hanya array/redis/memcached.
     * Invalidasinya dua lapis dan bekerja di semua store:
     *  1. kunci memuat `versiIkonCache()` = `pwa_sw_cache_version` + `versiIkon()`.
     *     Versi PWA naik otomatis setiap kali kelompok branding/seo/pwa/analytics
     *     disimpan (`PengaturanKelola::bumpCacheKonten()`), dan `versiIkon()`
     *     berubah bila path/kunci aset ikon berubah (termasuk import & penggantian
     *     profil penyimpanan) — jadi warna kanvas maskable, favicon, maupun path
     *     aset yang berpindah semuanya memaksa kunci baru;
     *  2. `lupaIkonCache()` membuang entri versi LAMA memakai pointer versi,
     *     sehingga hasil resize lama tidak menumpuk di file cache selamanya.
     *
     * TTL tetap dibatasi 30 hari (bukan `forever`) supaya entri yatim dari varian
     * yang tidak pernah diminta lagi punya batas hidup.
     */
    public const IKON_CACHE_KUNCI = 'kormi:ikon';

    public const IKON_CACHE_POINTER = 'kormi:ikon:versi';

    public const IKON_CACHE_TTL = 2592000;

    /** Kombinasi versi yang menentukan isi berkas ikon yang dihasilkan. */
    public static function versiIkonCache(): string
    {
        return self::cacheVersion().'-'.self::versiIkon();
    }

    public static function kunciCacheIkon(string $varian): string
    {
        return self::IKON_CACHE_KUNCI.':'.$varian.':'.self::versiIkonCache();
    }

    /**
     * Buang hasil resize satu varian (atau semua) untuk versi aktif, plus versi
     * lama yang tercatat pada pointer.
     */
    public static function lupaIkonCache(?string $varian = null): void
    {
        $cache = Cache::getFacadeRoot();

        if ($cache === null) {
            return;
        }

        $lama = $cache->get(self::IKON_CACHE_POINTER);
        $sekarang = self::versiIkonCache();
        $daftar = $varian === null ? array_keys(self::VARIAN_IKON) : [$varian];

        foreach ($daftar as $satu) {
            $cache->forget(self::IKON_CACHE_KUNCI.':'.$satu.':'.$sekarang);

            if (is_string($lama) && $lama !== '' && $lama !== $sekarang) {
                $cache->forget(self::IKON_CACHE_KUNCI.':'.$satu.':'.$lama);
            }
        }

        if ($lama !== $sekarang) {
            $cache->forever(self::IKON_CACHE_POINTER, $sekarang);
        }
    }

    public static function iosMetaAktif(): bool
    {
        return self::gerbang(self::KUNCI_PWA_IOS_META, true);
    }

    public static function installPromptAktif(): bool
    {
        return self::gerbang(self::KUNCI_PWA_INSTALL_PROMPT, true);
    }

    /**
     * Nilai path dari admin selalu dipakai dengan slash awal — KECUALI bila ia
     * mengisi URL absolut. Tanpa pengecualian ini, `'beranda'` dan
     * `'https://situs-lain.test/berita'` sama-sama diberi prefix sehingga yang
     * kedua menjadi `/https://situs-lain.test/berita`: bukan path, bukan URL,
     * dan `start_url`/`offline_page` manifest tidak dapat dipakai browser
     * (service worker menolak navigasi di luar scope). URL absolut dibiarkan
     * apa adanya di sini; `PwaController::path()` yang mereduksinya jadi path.
     */
    private static function jaminPath(string $nilai): string
    {
        return (str_starts_with($nilai, '/') || self::isUrlAbsolut($nilai)) ? $nilai : '/'.$nilai;
    }

    public static function offlinePagePath(): string
    {
        return self::jaminPath(self::nilai(self::KUNCI_PWA_OFFLINE_PAGE) ?? '/offline');
    }

    public static function startUrl(): string
    {
        return self::jaminPath(self::nilai(self::KUNCI_PWA_START_URL) ?? '/');
    }

    public static function display(): string
    {
        $nilai = self::nilai(self::KUNCI_PWA_DISPLAY) ?? 'standalone';

        return in_array($nilai, ['fullscreen', 'standalone', 'minimal-ui', 'browser'], true)
            ? $nilai
            : 'standalone';
    }

    /**
     * Manifest PWA: satu sumber kebenaran untuk JSON `/manifest.webmanifest`
     * dan untuk tag `<link rel="manifest">` / ikon di head (D-04).
     *
     * @return array<string, mixed>
     */
    public static function pwa(): array
    {
        $nama = self::nilai(self::KUNCI_PWA_NAME) ?? self::namaSitus();
        $shortName = self::nilai(self::KUNCI_PWA_SHORT_NAME) ?? Str::limit($nama, 12, '');
        $deskripsi = self::nilai(self::KUNCI_PWA_DESCRIPTION) ?? self::descriptionDefault();

        return [
            'name' => $nama,
            'short_name' => $shortName,
            'description' => $deskripsi,
            'id' => self::startUrl(),
            'start_url' => self::startUrl(),
            'scope' => '/',
            'display' => self::display(),
            'orientation' => 'portrait-primary',
            'theme_color' => self::themeColor(),
            'background_color' => self::backgroundColor(),
            'lang' => 'id-ID',
            'dir' => 'ltr',
            'categories' => ['news', 'magazine'],
            'icons' => self::manifestIcons(),
        ];
    }

    /**
     * Ikon manifest. Unggahan khusus admin menang; selain itu varian dirender
     * otomatis dari favicon lewat rute `/icon/*` (FR-PWA-3).
     *
     * @return array<int, array<string, string>>
     */
    public static function manifestIcons(): array
    {
        $ikon = [];

        foreach (['size192' => '192x192', 'size512' => '512x512', 'size180' => '180x180'] as $varian => $dimensi) {
            $ikon[] = [
                'src' => self::iconUrl($varian),
                'sizes' => $dimensi,
                'type' => 'image/png',
                'purpose' => 'any',
            ];
        }

        foreach (['maskable192' => '192x192', 'maskable512' => '512x512'] as $varian => $dimensi) {
            $ikon[] = [
                'src' => self::iconUrl($varian),
                'sizes' => $dimensi,
                'type' => 'image/png',
                'purpose' => 'maskable',
            ];
        }

        return $ikon;
    }

    /**
     * Sumber berkas mentah untuk satu varian ikon: unggahan spesifik varian
     * bila ada, selain itu favicon (atau apple-touch-icon) situs.
     */
    public static function sumberIkon(string $varian): ?string
    {
        $kunciPerVarian = [
            'size192' => self::KUNCI_PWA_ICON_192,
            'size512' => self::KUNCI_PWA_ICON_512,
            'maskable192' => self::KUNCI_PWA_ICON_MASKABLE,
            'maskable512' => self::KUNCI_PWA_ICON_MASKABLE,
        ];

        $kunci = $kunciPerVarian[$varian] ?? null;

        if ($kunci !== null) {
            $khusus = self::nilai($kunci);

            if ($khusus !== null) {
                return $khusus;
            }
        }

        if ($varian === 'size180') {
            return self::appleIconPath();
        }

        return self::faviconPath();
    }

    // --------------------------------------------------------------- analytics

    public static function ga4Id(): ?string
    {
        $id = trim((string) self::nilai(self::KUNCI_ANALYTICS_GA4_ID, ''));

        return preg_match(self::POLA_GA4, $id) === 1 ? $id : null;
    }

    /**
     * GA hanya boleh dirender bila master ON dan measurement ID valid (FR-AN-2).
     */
    public static function analyticsAktif(): bool
    {
        return self::gerbangOptIn(self::KUNCI_ANALYTICS_ENABLED) && self::ga4Id() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function analyticsConfig(): array
    {
        return [
            'id' => self::ga4Id(),
            'send_page_view' => self::gerbang(self::KUNCI_ANALYTICS_PAGE_VIEW, true),
            'anonymize_ip' => self::gerbang(self::KUNCI_ANALYTICS_ANONYMIZE, true),
            'respect_dnt' => self::gerbang(self::KUNCI_ANALYTICS_DNT, true),
            'consent_mode' => self::gerbang(self::KUNCI_ANALYTICS_CONSENT, false),
        ];
    }

    // ------------------------------------------------------------------- urls

    /**
     * URL absolut bersistem `TautanPublik::basis()` — host request tidak dipakai
     * supaya URL tunnel/staging tidak ikut terindex (FR-SEO-5).
     */
    public static function url(string $path = '', array $query = []): string
    {
        $basis = TautanPublik::basis();

        if ($path === '' || $path === '/') {
            return $path === '/' ? $basis.'/' : $basis;
        }

        $url = $basis.'/'.ltrim($path, '/');

        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?').http_build_query($query);
        }

        return $url;
    }

    /** URL kanonik halaman yang sedang diminta, berbasis `TautanPublik::basis()`. */
    public static function currentUrl(): string
    {
        $request = request();

        if ($request === null) {
            return self::url('/');
        }

        $path = '/'.ltrim($request->path(), '/');
        $query = $request->query();

        return self::url($path, is_array($query) ? $query : []);
    }

    /**
     * URL absolut sebuah rute memakai basis publik, bukan host request.
     * `route(..., false)` mengembalikan path+query sehingga aman digabung basis.
     */
    public static function routeUrl(string $nama, array $parameter = []): string
    {
        return self::url(route($nama, $parameter, false));
    }

    public static function isUrlAbsolut(?string $nilai): bool
    {
        return is_string($nilai) && Str::startsWith($nilai, ['http://', 'https://']);
    }

    /**
     * Content-Type untuk path/URL aset gambar; SVG dan ICO ditangani eksplisit.
     */
    public static function mimeIkon(string $path, string $default = 'image/png'): string
    {
        $ekstensi = strtolower((string) pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION));

        return match ($ekstensi) {
            'ico' => 'image/x-icon',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => $default,
        };
    }
}
