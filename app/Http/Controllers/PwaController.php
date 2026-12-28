<?php

namespace App\Http\Controllers;

use App\Support\SeoSitus;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Response;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Runtime PWA (Fase 2b): manifest, service worker, dan halaman offline.
 *
 * Ketiganya adalah RUTE, bukan berkas statis: topologi produksi Cloudflare ->
 * FrankenPHP/Caddy `try_files {path} index.php` membuat file di `public/`
 * menang atas rute, sehingga `/sw.js`, `/manifest.webmanifest`, `/offline`
 * harus dibangun dari nilai pengaturan agar ikut berubah saat admin mengubah
 * branding/nama/ikon (D-04, FR-PWA-3). Karena itu tidak ada satu pun berkas
 * statis yang dibuat di `public/`.
 *
 * Semantik gerbang: `pwa_enabled` opt-in (hanya literal '1' menyalakan). Saat
 * OFF, manifest dan SW mengembalikan 404 — browser yang masih memasang SW lama
 * ditangani skrip unregister di `components/pwa/register.blade.php`.
 */
class PwaController extends Controller
{
    /**
     * GET /manifest.webmanifest — nama rute wajib `pwa.manifest` karena
     * `components/seo/meta.blade.php:140` menggating `<link rel="manifest">`
     * pada `Route::has('pwa.manifest')`.
     */
    public function manifest(): Response
    {
        abort_unless(SeoSitus::pwaAktif(), 404);

        $data = $this->manifestSiap();

        return response(
            (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            200,
            [
                'Content-Type' => 'application/manifest+json; charset=utf-8',
                // `public` ditulis EKSPLISIT, bukan dibiarkan sebagai
                // `no-cache, must-revalidate`. Penyebabnya ada di Symfony, bukan di
                // middleware aplikasi: `ResponseHeaderBag::set()` (vendor/symfony/
                // http-foundation/ResponseHeaderBag.php:120) menyusun ulang direktif
                // lewat `HeaderBag::getCacheControlHeader()` yang melakukan `ksort`
                // (:259), lalu `computeCacheControlValue()` (:239) menempelkan
                // `, private` bila tidak ada `public`/`private`/`s-maxage`. Nilai apa
                // pun yang ditulis controller karenanya TIDAK pernah keluar utuh
                // persis seperti ditulis — dan `private` diam-diam membuat Cloudflare
                // tidak boleh menyimpan manifest, padahal rute ini bebas session.
                // Bentuk kanonis yang dijamin keluar: `must-revalidate, no-cache, public`.
                // Semantiknya tetap "selalu baca ulang": `no-cache` + `must-revalidate`
                // melarang penyajian entri tanpa validasi ke origin, jadi manifest
                // usang tidak pernah bisa melayani nama/warna/ikon lama.
                'Cache-Control' => 'no-cache, must-revalidate, public',
                'Vary' => 'Accept-Encoding',
            ]
        );
    }

    /**
     * Manifest siap-encode. Cache lintas-request bersifat OPSIONAL dan mati
     * secara bawaan: `SeoSitus::manifestTtl()` mengembalikan 0 selama baris
     * `pwa_manifest_cache_ttl` / `PWA_MANIFEST_CACHE_TTL` kosong. Pada keadaan
     * itu manifest dihitung dari nilai pengaturan terkini — dan ini sudah murah:
     * `SeoSitus::semua()` memo-kan seluruh pengaturan ke SATU query per request,
     * dan `pwa()` hanya menyusun string URL (`/icon/*` + `?v=`), tidak membaca
     * berkas ikon sama sekali.
     *
     * `Cache::tags` sengaja tidak dipakai: `CACHE_STORE=file` (bawaan image
     * Docker & produksi Vercel) tidak mendukung tag. Pilihannya justru SATU kunci
     * stabil yang menyimpan stempel isi di dalam entrinya, sehingga:
     *  - baca selalu membandingkan `manifestStempel()` (= `pwa_sw_cache_version` +
     *    `MAX(diperbarui_pada)` + jumlah baris) dengan DB yang sedang dipakai:
     *    entri warisan dari build/branch lain, dari seeder/import, atau dari DB
     *    edit langsung tidak pernah bisa melayani request — manifest portal
     *    mati/staging tidak bisa "bocor" ke produksi. Perubahan di kelompok yang
     *    tidak menaikkan versi cache juga tertangkap (contoh nyata: `nama_situs`,
     *    kelompok `umum`);
     *  - `SeoSitus::lupaCacheManifest()` (dipanggil `SeoSitus::lupaCache()`)
     *    menjadi garbage collection: kunci tidak pernah bercabang, jadi entri
     *    lama tidak menumpuk di file cache per-instance.
     *
     * Mode kunci 'sesi' tidak diperlukan: `start_url`, `scope`, `icons[].src`,
     * dan `offline_page` dipaksa RELATIF oleh `path()`, jadi isi manifest tidak
     * memuat nama host — entri yang kebetulan cocok memang benar untuk host apa pun.
     */
    private function manifestSiap(): array
    {
        $ttl = SeoSitus::manifestTtl();

        if ($ttl <= 0) {
            return $this->siapManifest(SeoSitus::pwa());
        }

        $stempel = SeoSitus::manifestStempel();
        $tersimpan = Cache::get(SeoSitus::MANIFEST_CACHE_KUNCI);

        if (is_array($tersimpan) && ($tersimpan['stempel'] ?? null) === $stempel && is_array($tersimpan['isi'] ?? null)) {
            return $tersimpan['isi'];
        }

        $isi = $this->siapManifest(SeoSitus::pwa());

        Cache::put(SeoSitus::MANIFEST_CACHE_KUNCI, ['stempel' => $stempel, 'isi' => $isi], $ttl);

        return $isi;
    }

    /**
     * GET /sw.js — service worker scope root. Tidak pernah di-precache oleh
     * dirinya sendiri; header anti-cache supaya update langsung terpakai.
     */
    public function serviceWorker(): Response
    {
        abort_unless(SeoSitus::pwaAktif(), 404);

        // Satu nilai untuk `OFFLINE` dan untuk entri pracache-nya: `caches.match()`
        // membandingkan string URL secara persis, jadi keduanya WAJIB identik
        // (termasuk sesudah admin mengisi `pwa_offline_page` absolut / tanpa slash).
        $offline = $this->path(SeoSitus::offlinePagePath(), '/offline');

        $isi = (string) view('frontend.pwa.sw', [
            'nama' => SeoSitus::namaSitus(),
            'versi' => SeoSitus::cacheVersion(),
            'offline' => $offline,
            // Yang di-precache hanya halaman offline + ikon yang direferensikannya:
            // tanpa ikon, halaman fallback justru tampak rusak. Manifest sengaja
            // tidak: `no-cache, must-revalidate, public` (keluar sebagai
            // `must-revalidate, no-cache, public`) menuntut ia dibaca ulang,
            // dan manifest usang membuat nama/warna instalasi salah bertahan.
            'pracache' => array_values(array_unique([
                $offline,
                $this->path(SeoSitus::iconUrl('size192'), '/icon/size192'),
            ])),
            'tanpaSesi' => $this->umpanTanpaSesi(),
        ])->render();

        return response($isi, 200, [
            // SecurityHeaders mengirim `X-Content-Type-Options: nosniff` global:
            // MIME salah = registrasi SW gagal dengan pesan yang membingungkan.
            'Content-Type' => 'text/javascript; charset=utf-8',
            // Bentuk kanonis yang dijamin keluar (lihat `manifest()`):
            // `must-revalidate, no-cache, no-store, private`.
            'Cache-Control' => 'no-cache, no-store, must-revalidate, private',
            'Pragma' => 'no-cache',
            'Service-Worker-Allowed' => '/',
        ]);
    }

    /**
     * GET /offline — dirender tanpa session (grup rute branding) supaya bisa
     * di-precache bersih: 0 Set-Cookie dan boleh di-cache publik.
     */
    public function offline(): Response
    {
        // Gerbang sama: kriteria terima menuntut /offline ikut 404 saat PWA OFF.
        abort_unless(SeoSitus::pwaAktif(), 404);

        $isi = (string) view('frontend.pwa.offline', [
            'nama' => SeoSitus::namaSitus(),
            'warna' => SeoSitus::themeColor(),
            'latar' => SeoSitus::backgroundColor(),
            // Relatif: halaman ini dibaca dari cache service worker, kadang saat
            // basis publik kanonik (`TautanPublik`) tidak sama dengan origin yang
            // sedang dipakai. Path relatif selalu cocok dengan entri pracache.
            'startUrl' => $this->path(SeoSitus::startUrl(), '/'),
            'ikon' => $this->path(SeoSitus::iconUrl('size192'), '/icon/size192'),
        ])->render();

        return response($isi, 200, [
            // KEPUTUSAN MIME (nit "HTML served for non-HTML page"): `text/html`.
            // `/offline` BUKAN halaman non-HTML yang disulap: ia memang halaman
            // informasi berbahasa Indonesia untuk manusia, jadi `text/html` adalah
            // label yang benar dan `application/xhtml+xml` sengaja tidak dipakai —
            // MIME itu memaksa parser XML ketat (satu tag lupa ditutup = halaman
            // fallback mati total), dan halaman fallback harus se tahan banting
            // mungkin. Aturan "konten HTML harus text/html" tetap berlaku untuk
            // seluruh halaman portal; feed & sitemap tetap XML murni dengan
            // application/rss+xml / application/xml, /sw.js text/javascript,
            // /manifest.webmanifest application/manifest+json.
            'Content-Type' => 'text/html; charset=utf-8',
            // Kanonis keluar sebagai `max-age=300, public`; `public` sah karena rute
            // ini sengaja bebas session (0 Set-Cookie) dan jawabannya identik untuk
            // semua pengunjung. `Vary` ditulis di sini agar tetap ada walau server
            // tidak mengompres; bila Caddy/nginx juga menambahkannya, nilainya
            // sama sehingga daftar token yang dihasilkan klien tetap identik.
            'Cache-Control' => 'public, max-age=300',
            'Vary' => 'Accept-Encoding',
        ]);
    }

    /**
     * Rapihan manifest: warna divalidasi #RGB/#RRGGBB, seluruh URL dipaksa
     * path relatif (origin manifest = origin aplikasi), dan ikon dijaga >= 3
     * entri dengan purpose any/maskable.
     *
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>
     */
    private function siapManifest(array $data): array
    {
        $ikon = [];

        foreach ($data['icons'] ?? [] as $entri) {
            $src = $this->path((string) ($entri['src'] ?? ''), '');

            if ($src === '' || $src === '/') {
                continue;
            }

            $purpose = in_array($entri['purpose'] ?? 'any', ['any', 'maskable', 'any maskable'], true)
                ? (string) ($entri['purpose'] ?? 'any')
                : 'any';

            $ikon[] = [
                'src' => $src,
                'sizes' => preg_match('~^\d+x\d+$~', (string) ($entri['sizes'] ?? '')) === 1
                    ? (string) $entri['sizes']
                    : '512x512',
                'type' => SeoSitus::mimeIkon($src, 'image/png'),
                'purpose' => $purpose,
            ];
        }

        // Urutan dipertahankan: 192 any, 512 any, 180 any, maskable192,
        // maskable512 (manifestIcons). Manifest tanpa ikon >= 1 gagal install,
        // dan varian /icon/* selalu merender placeholder, jadi daftar ini tidak
        // pernah kosong selama rute branding terdaftar.
        $startUrl = $this->path((string) ($data['start_url'] ?? '/'), '/');

        $manifest = [
            'name' => (string) ($data['name'] ?? SeoSitus::namaSitus()),
            'short_name' => (string) ($data['short_name'] ?? SeoSitus::namaSitus()),
            'description' => (string) ($data['description'] ?? ''),
            'id' => $startUrl,
            'start_url' => $startUrl,
            'scope' => '/',
            'display' => (string) ($data['display'] ?? 'standalone'),
            'orientation' => (string) ($data['orientation'] ?? 'portrait-primary'),
            'theme_color' => $this->warna((string) ($data['theme_color'] ?? ''), SeoSitus::TEMA_WARNA_BAWAAN),
            'background_color' => $this->warna((string) ($data['background_color'] ?? ''), SeoSitus::WARNA_LATAR_BAWAAN),
            'lang' => (string) ($data['lang'] ?? 'id-ID'),
            'dir' => (string) ($data['dir'] ?? 'ltr'),
            'categories' => array_values(array_filter((array) ($data['categories'] ?? []), 'is_string')),
            'icons' => $ikon,
            'offline_page' => $this->path(SeoSitus::offlinePagePath(), '/offline'),
        ];

        return array_filter(
            $manifest,
            fn ($nilai) => $nilai !== '' && $nilai !== [] && $nilai !== null
        );
    }

    /** @return array<string,mixed> */
    private function warna(string $nilai, string $bawaan): string
    {
        return preg_match('~^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$~', trim($nilai)) === 1 ? trim($nilai) : $bawaan;
    }

    /** Paksa nilai jadi path relatif terhadap origin; absolut diambil path+query-nya. */
    private function path(string $nilai, string $bawaan): string
    {
        $nilai = trim($nilai);

        if ($nilai === '') {
            return $bawaan;
        }

        $path = parse_url($nilai, PHP_URL_PATH) ?: '';
        $query = parse_url($nilai, PHP_URL_QUERY);

        if (! str_starts_with((string) $path, '/')) {
            $path = '/'.ltrim((string) $path, '/');
        }

        if ($path === '/') {
            return '/';
        }

        return $path.(($query !== null && $query !== '') ? '?'.$query : '');
    }

    /**
     * `/feed` dan `/sitemap.xml` hanya boleh dilayani NetworkFirst bila rute
     * sumbernya benar-benar bebas session (item 6). Selama masih mengirim
     * Set-Cookie, SW memakai NetworkOnly supaya tidak menyimpan respons
     * per-pengunjung. Diperiksa dari middleware yang benar-benar diterapkan
     * (`gatherRouteMiddleware` sudah memperhitungkan `withoutMiddleware`).
     */
    private function umpanTanpaSesi(): bool
    {
        foreach (['feed', 'sitemap'] as $nama) {
            $rute = Route::getRoutes()->getByName($nama);

            if ($rute === null) {
                return false;
            }

            $diterapkan = app('router')->gatherRouteMiddleware($rute);

            foreach ([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class] as $hindari) {
                if (in_array($hindari, $diterapkan, true)) {
                    return false;
                }
            }
        }

        return true;
    }
}
