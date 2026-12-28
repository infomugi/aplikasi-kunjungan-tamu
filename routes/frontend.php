<?php

use App\Http\Controllers\IklanTrackingController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\SeoController;
// Livewire Frontend
use App\Http\Middleware\CanonicalBeritaFilter;
use App\Http\Middleware\TampilkanLandingHalaman;
use App\Livewire\Frontend\Beranda;
use App\Livewire\Frontend\Kontak;
use App\Livewire\Frontend\LaporJabar;
use App\Livewire\Frontend\Media\BeritaDetail;
use App\Livewire\Frontend\Media\BeritaIndex;
use App\Livewire\Frontend\Media\GaleriIndex;
use App\Livewire\Frontend\Unduhan\UnduhanIndex;
use App\Models\Content\Berita;
use App\Models\Content\PortalWilayah;
use App\Support\PortalData;
use App\Support\SeoSitus;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Frontend Routes - Portal Publik Website
|--------------------------------------------------------------------------
*/

// Pelacakan iklan (piksel impresi + redirect klik).
// Sengaja di luar group 'frontend.aktif': klik harus tetap diarahkan ke
// url_tujuan walau portal sedang ditutup, dan tanpa StartSession agar
// trafik piksel/bot tidak menulis baris session baru.
// ShareErrorsFromSession ikut dilepas: middleware itu memanggil $request->session()
// dan melempar "Session store not set on request." (HTTP 500) saat StartSession di-skip.
Route::middleware(['throttle:600,1'])
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->group(function () {
        Route::get('/iklan/impresi/{id}', [IklanTrackingController::class, 'impresi'])
            ->where('id', '[0-9a-f\-]+')
            ->name('iklan.impresi');

        Route::get('/iklan/klik/{id}', [IklanTrackingController::class, 'klik'])
            ->where('id', '[0-9a-f\-]+')
            ->name('iklan.klik');
    });

// Favicon, varian ikon, dan robots.txt.
// Sengaja di luar group 'frontend.aktif': branding & instruksi crawler harus tetap
// terlayani saat portal ditutup sementara, dan tanpa StartSession agar permintaan
// ikon (termasuk dari bot) tidak menulis baris session baru.
Route::middleware(['throttle:600,1'])
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->group(function () {
        Route::get('/favicon.ico', [SeoController::class, 'favicon'])
            ->name('seo.favicon');

        Route::get('/apple-touch-icon.png', [SeoController::class, 'appleTouchIcon'])
            ->name('seo.apple-touch-icon');

        Route::get('/icon/{varian}', [SeoController::class, 'icon'])
            ->where('varian', 'size16|size32|size180|size192|size512|maskable192|maskable512')
            ->name('seo.icon');

        // Aset gambar pengaturan yang path-nya privat di disk: selalu dilalui rute
        // stream supaya og:image / twitter:image / logo JSON-LD / logo admin tidak
        // lagi berupa signed URL ber-kredensial maupun path yang tidak terlayani (B1, B2).
        Route::get('/og-image', [SeoController::class, 'ogImage'])
            ->name('seo.og-image');

        Route::get('/publisher-logo', [SeoController::class, 'publisherLogo'])
            ->name('seo.publisher-logo');

        Route::get('/logo', [SeoController::class, 'logo'])
            ->name('seo.logo');

        // Gambar konten yang path-nya privat di disk. Sama seperti aset branding,
        // rute ini sengaja berada di luar group `frontend.aktif` dan tanpa session:
        // crawler share-preview (Facebook/WhatsApp/Twitter) tidak mengirim cookie,
        // dan tanda tangan S3 tidak boleh lagi muncul di og:image / <enclosure>.
        // Slug untuk artikel (URL share harus bagus); UUID untuk baris galeri
        // karena urutan foto bisa berubah sedangkan id tidak.
        Route::get('/gambar/berita/{slug}', [SeoController::class, 'gambarBerita'])
            ->where('slug', '[A-Za-z0-9\-]+')
            ->name('berita.gambar');

        // Gambar OG/twitter per-artikel (`media_berita.seo_image` = path disk).
        // Path tidak pernah dirakit jadi URL: rute stream yang sama seperti
        // gambar utama, hanya kolom sumbernya yang berbeda (Fase 2a-2 item 2).
        Route::get('/gambar/berita-og/{slug}', [SeoController::class, 'gambarBeritaOg'])
            ->where('slug', '[A-Za-z0-9\-]+')
            ->name('berita.og.gambar');

        Route::get('/gambar/berita-galeri/{id}', [SeoController::class, 'gambarBeritaGaleri'])
            ->where('id', '[0-9a-f\-]+')
            ->name('berita.galeri.gambar');

        Route::get('/gambar/foto/{id}', [SeoController::class, 'gambarFoto'])
            ->where('id', '[0-9a-f\-]+')
            ->name('galeri.foto.gambar');

        Route::get('/robots.txt', [SeoController::class, 'robots'])
            ->name('seo.robots');
    });

// Runtime PWA (Fase 2b): manifest, service worker, halaman offline.
// Sengaja rute (bukan berkas di public/): pada topologi produksi
// (Cloudflare -> FrankenPHP/Caddy `try_files {path} index.php`) berkas statis
// menang atas rute, sehingga manifest/SW statis tidak akan pernah ikut berubah
// saat admin mengganti nama, warna, atau ikon. Grup tanpa-session yang sama
// dengan branding: 0 Set-Cookie, di luar `frontend.aktif` (install/offline tetap
// terlayani saat portal ditutup), `throttle:600,1` seperti aset branding.
// Nama rute `pwa.manifest` WAJIB: components/seo/meta.blade.php menggating
// `<link rel="manifest">` pada Route::has('pwa.manifest').
Route::middleware(['throttle:600,1'])
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->group(function () {
        Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])
            ->name('pwa.manifest');

        Route::get('/sw.js', [PwaController::class, 'serviceWorker'])
            ->name('pwa.service-worker');

        Route::get('/offline', [PwaController::class, 'offline'])
            ->name('pwa.offline');
    });

// Route group yang dicek status keaktifan frontend-nya
Route::middleware(['frontend.aktif'])->group(function () {
    // 1. Beranda Utama (News Page bawaan atau Landing Page HTML kustom)
    Route::get('/', Beranda::class)
        ->middleware(TampilkanLandingHalaman::class)
        ->name('beranda');

    // 2. Publikasi & Media
    Route::get('/berita', BeritaIndex::class)
        ->middleware(CanonicalBeritaFilter::class)
        ->name('berita');
    Route::get('/berita/kategori/{kategori}', BeritaIndex::class)
        ->middleware(CanonicalBeritaFilter::class)
        ->name('berita.kategori');
    Route::get('/berita/tag/{tag}', BeritaIndex::class)
        ->where('tag', '[A-Za-z0-9\-]+')
        ->middleware(CanonicalBeritaFilter::class)
        ->name('berita.tag');
    Route::get('/berita/{slug}', BeritaDetail::class)->name('berita.detail');
    Route::get('/galeri', GaleriIndex::class)->name('galeri');

    // 3. Dokumen & Unduhan
    Route::get('/unduhan', UnduhanIndex::class)->name('unduhan');

    // 4. Lapor Jabar & Hubungi Kami
    Route::get('/lapor', LaporJabar::class)->name('lapor');
    Route::get('/kontak', Kontak::class)->name('kontak');
    Route::get('/hubungi-kami', Kontak::class);

    // 5. SEO: RSS Feed & Sitemap
    // Fase 2b item 6: keduanya adalah sumber data publik (Berita::terbit) dan
    // crawler membacanya tanpa cookie. StartSession + ShareErrorsFromSession +
    // PreventRequestForgery dilepas supaya tidak ada Set-Cookie (syarat agar
    // service worker boleh menyimpannya; lihat `PwaController::umpanTanpaSesi()`).
    // `frontend.aktif` tetap dipertahankan: saat portal ditutup, sitemap/feed
    // memang harus ikut mati. Diperiksa: kedua view tidak menyentuh session(),
    // csrf_token(), @csrf, auth(), maupun old().
    Route::get('/feed', function () {
        // Feed bisa dimatikan dari backend (FR-SEO-8).
        abort_unless(SeoSitus::feedAktif(), 404);

        $berita = Berita::query()
            ->terbit()
            ->with(['kategori', 'penulis'])
            ->latest('tanggal_publikasi')
            ->take(30)
            ->get();

        return response()
            ->view('frontend.seo.feed', ['berita' => $berita])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=300')
            ->header('Vary', 'Accept-Encoding');
    })
        ->withoutMiddleware([
            StartSession::class,
            ShareErrorsFromSession::class,
            PreventRequestForgery::class,
        ])
        ->name('feed');

    Route::get('/sitemap.xml', function () {
        // Sitemap + batas jumlah URL diatur dari backend (FR-SEO-8).
        abort_unless(SeoSitus::sitemapAktif(), 404);

        $berita = Berita::query()
            ->terbit()
            ->latest('tanggal_publikasi')
            ->take(SeoSitus::sitemapMaks())
            ->get();

        $kategori = collect(config('portal.nav_categories', []))
            ->reject(fn ($cat) => empty($cat['slug']) || $cat['slug'] === 'semua' || empty($cat['kategori']))
            ->values();

        $wilayah = PortalWilayah::aktif()->get();

        $tag = collect(PortalData::tagDipakai())
            ->map(fn (string $nama) => Str::slug($nama))
            ->values();

        return response()
            ->view('frontend.seo.sitemap', [
                'berita' => $berita,
                'kategori' => $kategori,
                'wilayah' => $wilayah,
                'tag' => $tag,
                'terakhir' => $berita->first()?->tanggal_publikasi,
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            // Sitemap berubah setiap ada artikel terbit; 5 menit cukup segar
            // dan membuat Googlebot tidak menghukum origin karena request ulang.
            ->header('Cache-Control', 'public, max-age=300')
            ->header('Vary', 'Accept-Encoding');
    })
        ->withoutMiddleware([
            StartSession::class,
            ShareErrorsFromSession::class,
            PreventRequestForgery::class,
        ])
        ->name('sitemap');
});
