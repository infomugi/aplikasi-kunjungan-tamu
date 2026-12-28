<?php

namespace Tests\Feature;

use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Support\SeoSitus;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Response;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fase 2b — RUNTIME PWA: `/manifest.webmanifest`, `/sw.js`, `/offline`,
 * skrip registrasi di head, dan pembebasan session pada `/feed` + `/sitemap.xml`.
 *
 * Semua pemeriksaan lewat HTTP sungguhan (`$this->get()`), bukan `Livewire::test`,
 * karena yang diuji justru lapisan rute + middleware + header: `abort()` harus
 * menjadi 404 sungguhan dan `Cache-Control` harus bernilai persis seperti yang
 * keluar dari kernel (Symfony menata ulang direktif — lihat `test_manifest_...`).
 */
class PwaRuntimeFase2bTest extends TestCase
{
    /** Nilai kanonis yang dijamin keluar dari ResponseHeaderBag Symfony. */
    private const HEADER_MANIFEST = 'must-revalidate, no-cache, public';

    private const HEADER_SW = 'must-revalidate, no-cache, no-store, private';

    private const HEADER_OFFLINE = 'max-age=300, public';

    protected function setUp(): void
    {
        parent::setUp();

        // Livewire menyimpan keadaan pada properti STATIS yang hanya dibersihkan
        // listener `flush-state` (SupportAutoInjectedAssets::$hasRenderedAComponentThisRequest,
        // SupportDisablingBackButtonCache::$disableBackButtonCache, dan lainnya).
        // Di aplikasi nyata `flushState()` dipanggil broker tes Livewire saat
        // render komponen; tes HTTP biasa tidak pernah memanggilnya, sehingga
        // satu tes yang merender halaman Livewire "menulari" tes berikutnya:
        // `/offline` ikut mendapat <script livewire.js data-csrf=...> + header
        // `Cache-Control: no-store, max-age=0` (bukti: request live tidak
        // pernah menampilkannya). flushState() membuat tiap tes deterministik.
        Livewire::flushState();

        // `SeoSitus::$memo` statis lintas method; `lupaCache()` juga membuang
        // cache manifest + ikon, jadi tiap tes mulai dari keadaan bersih.
        SeoSitus::lupaCache();
    }

    protected function tearDown(): void
    {
        SeoSitus::lupaCache();
        Livewire::flushState();

        parent::tearDown();
    }

    private function nyalakanPwa(array $tambahan = []): void
    {
        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_ENABLED, '1', SeoSitus::KELOMPOK_PWA);

        foreach ($tambahan as $kunci => $nilai) {
            PengaturanSitus::simpan($kunci, $nilai, SeoSitus::KELOMPOK_PWA);
        }

        SeoSitus::lupaCache();
    }

    // ------------------------------------------------ item 1/2/3: gerbang OFF

    /**
     * `pwa_enabled` opt-in: tanpa baris, dengan baris kosong, dan dengan '0'
     * semuanya harus 404 — bukan 200 dengan manifest default.
     */
    public function test_pwa_mati_menolak_manifest_service_worker_dan_offline(): void
    {
        $this->assertFalse(SeoSitus::pwaAktif(), 'Tanpa baris pwa_enabled, PWA harus OFF.');

        foreach (['/manifest.webmanifest', '/sw.js', '/offline'] as $url) {
            $this->get($url)->assertNotFound();
        }

        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_ENABLED, '0', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();

        foreach (['/manifest.webmanifest', '/sw.js', '/offline'] as $url) {
            $this->get($url)->assertNotFound();
        }

        // Nilai truthy PHP yang BUKAN '1' (mis. 'true', 'ya') tidak menyalakan.
        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_ENABLED, 'true', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();

        $this->assertFalse(SeoSitus::pwaAktif());
        $this->get('/manifest.webmanifest')->assertNotFound();
    }

    /**
     * Saat OFF: `<link rel="manifest">` dan registrasi hilang, TETAPI skrip
     * pembatalan registrasi wajib tetap ada di head portal — tanpa itu SW yang
     * terlanjur terpasang mengendalikan seluruh fetch selamanya.
     */
    public function test_head_portal_saat_off_tanpa_manifest_tapi_dengan_skrip_pembatalan(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('rel="manifest"', $html, 'Manifest masih ditautkan saat PWA OFF.');
        $this->assertStringNotContainsString('serviceWorker.register(', $html, 'Registrasi SW masih dipasang saat PWA OFF.');
        $this->assertStringContainsString('serviceWorker.getRegistrations()', $html, 'Skrip pembatalan registrasi tidak dijalankan saat PWA OFF.');
        $this->assertStringContainsString("indexOf('kormi-')", $html, 'Pembatalan ikut membuang cache kormi-* milik portal.');
    }

    // -------------------------------------------------------- item 1: manifest

    public function test_manifest_terlayani_dengan_header_tepat_dan_siap_install(): void
    {
        $this->punyaIkonSumber();

        $this->nyalakanPwa([
            SeoSitus::KUNCI_PWA_NAME => 'Portal Uji Fase 2b',
            SeoSitus::KUNCI_PWA_SHORT_NAME => 'PortalUji',
            SeoSitus::KUNCI_PWA_THEME_COLOR => '#0B7A4B',
            SeoSitus::KUNCI_PWA_BACKGROUND_COLOR => '#F2F7F4',
        ]);

        /** @var Response $respon */
        $respon = $this->get('/manifest.webmanifest')->assertOk();

        $this->assertSame('application/manifest+json; charset=utf-8', $respon->headers->get('Content-Type'));
        $this->assertSame(self::HEADER_MANIFEST, $respon->headers->get('Cache-Control'), 'Cache-Control manifest tidak persis kanonis.');
        $this->assertStringContainsString('Accept-Encoding', (string) $respon->headers->get('Vary'));
        $this->assertNull($respon->headers->get('Set-Cookie'), 'Manifest harus bebas session (0 Set-Cookie).');

        $data = json_decode($respon->getContent(), true);

        $this->assertSame('Portal Uji Fase 2b', $data['name']);
        $this->assertSame('PortalUji', $data['short_name']);
        $this->assertSame('#0B7A4B', $data['theme_color']);
        $this->assertSame('#F2F7F4', $data['background_color']);
        $this->assertSame('/', $data['scope']);
        $this->assertArrayHasKey('id', $data, 'Manifest tanpa `id` membuat instalasi Chrome tidak stabil.');

        // >= 3 ikon, semua path relatif (origin manifest = origin aplikasi).
        $this->assertGreaterThanOrEqual(3, count($data['icons']));

        foreach ($data['icons'] as $ikon) {
            $this->assertStringStartsWith('/icon/', $ikon['src'], 'src ikon harus relatif: '.$ikon['src']);
            $this->assertMatchesRegularExpression('~^\d+x\d+$~', $ikon['sizes']);
            $this->assertContains($ikon['purpose'], ['any', 'maskable', 'any maskable']);
            $this->assertSame('image/png', $ikon['type']);
        }

        $this->assertStringContainsString('maskable', implode(' ', array_column($data['icons'], 'purpose')), 'Manifest harus punya varian maskable.');
        $this->assertSame('/offline', $data['offline_page']);

        // Setiap entri manifest harus benar-benar terlayani (bukan 404/500).
        foreach ($data['icons'] as $ikon) {
            $aset = $this->get($ikon['src'])->assertOk();
            $this->assertSame('image/png', $aset->headers->get('Content-Type'));
            $this->assertSame($ikon['sizes'], $this->dimensi($aset->getContent()));
        }
    }

    /**
     * Warna & start_url adalah input bebas admin: warna salah tidak boleh
     * lolos ke manifest, dan URL absolut harus dipotong jadi path relatif.
     */
    public function test_warna_salah_dibawa_ke_default_dan_url_absolut_dipaksa_relatif(): void
    {
        $this->nyalakanPwa([
            SeoSitus::KUNCI_PWA_THEME_COLOR => 'merah',
            SeoSitus::KUNCI_PWA_BACKGROUND_COLOR => '#12G45',
            SeoSitus::KUNCI_PWA_START_URL => 'https://situs-lain.example.test/berita?utm=x',
        ]);

        $data = json_decode($this->get('/manifest.webmanifest')->assertOk()->getContent(), true);

        $this->assertSame(SeoSitus::TEMA_WARNA_BAWAAN, $data['theme_color']);
        $this->assertSame(SeoSitus::WARNA_LATAR_BAWAAN, $data['background_color']);
        $this->assertSame('/berita?utm=x', $data['start_url'], 'start_url masih absolut / query hilang.');
        $this->assertSame('/berita?utm=x', $data['id']);
        $this->assertStringNotContainsString('situs-lain.example.test', $this->get('/manifest.webmanifest')->getContent(), 'Origin asing bocor ke manifest.');

        // #RGB pendek tetap valid.
        $this->nyalakanPwa([SeoSitus::KUNCI_PWA_THEME_COLOR => '#0A8']);
        $this->assertSame('#0A8', json_decode($this->get('/manifest.webmanifest')->getContent(), true)['theme_color']);
    }

    /**
     * `pwa_offline_page` yang diisi admin tanpa slash awal tetap menjadi path
     * relatif yang sah, dan entri precache SW ikut nilai itu.
     */
    public function test_halaman_offline_kustom_ikut_di_manifest_dan_pracache(): void
    {
        $this->nyalakanPwa([SeoSitus::KUNCI_PWA_OFFLINE_PAGE => 'offline-portal']);

        $this->assertSame('/offline-portal', json_decode($this->get('/manifest.webmanifest')->getContent(), true)['offline_page']);
        $this->assertStringContainsString('"/offline-portal"', $this->get('/sw.js')->getContent(), 'SW tidak mem-precache halaman offline kustom.');
    }

    // ------------------------------------------------------ item 2: service worker

    public function test_service_worker_dilayani_untuk_scope_root_dengan_anti_cache(): void
    {
        $this->nyalakanPwa();

        /** @var Response $respon */
        $respon = $this->get('/sw.js')->assertOk();

        $this->assertSame('text/javascript; charset=utf-8', $respon->headers->get('Content-Type'), 'MIME salah + nosniff global = registrasi SW gagal.');
        $this->assertSame(self::HEADER_SW, $respon->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $respon->headers->get('Pragma'));
        $this->assertSame('/', $respon->headers->get('Service-Worker-Allowed'));
        $this->assertNull($respon->headers->get('Set-Cookie'));
    }

    /**
     * Mekanisme invalidasi yang bisa diuji: SW mengikat SELURUH nama cache pada
     * `pwa_sw_cache_version` lewat konstanta `VERSI`. Naikkan versi => isi `/sw.js`
     * berubah => browser mengganti worker => `activate` membuang cache bernama lama.
     * (Bukti perangkanya ada di CDP: `caches.keys()` berubah dari
     * `kormi-*-<lama>` ke `kormi-*-<baru>`, lihat laporan Fase 2b.)
     */
    public function test_nama_cache_service_worker_mengikat_versi_dan_berubah_saat_versi_naik(): void
    {
        $this->nyalakanPwa();

        $versi = SeoSitus::cacheVersion();
        $isi = $this->get('/sw.js')->assertOk()->getContent();

        $this->assertStringContainsString('const VERSI = "'.$versi.'";', $isi, 'Konstanta VERSI tidak memuat pwa_sw_cache_version.');

        foreach (['kormi-pracache-', 'kormi-build-', 'kormi-vendor-', 'kormi-ikon-', 'kormi-gambar-', 'kormi-umpan-'] as $prefix) {
            $this->assertStringContainsString("'".$prefix."' + VERSI", $isi, 'Nama cache '.$prefix.'tidak dirangkai dari VERSI.');
        }

        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_CACHE_VERSION, 'fase2b-9', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();

        $baru = $this->get('/sw.js')->assertOk()->getContent();
        $this->assertStringContainsString('const VERSI = "fase2b-9";', $baru, 'Versi baru tidak tercermin di service worker.');
        $this->assertStringNotContainsString('const VERSI = "'.$versi.'";', $baru, 'Nama cache lama masih bisa melayani.');
    }

    /**
     * Isi SW: aturan inti yang tidak boleh hilang. Dicek pada teks yang
     * dihasilkan, karena perilaku cache hanya bisa dibuktikan di browser (CDP).
     */
    public function test_service_worker_mengandung_strategi_dan_denylist_yang_disyaratkan(): void
    {
        $this->nyalakanPwa();
        $this->aktifkanUmpan();

        $isi = $this->get('/sw.js')->assertOk()->getContent();

        $this->assertStringContainsString("permintaan.method !== 'GET'", $isi, 'Non-GET harus NetworkOnly.');
        $this->assertStringContainsString("permintaan.headers.has('X-Livewire')", $isi, 'Update Livewire tidak boleh ikut cache.');
        $this->assertStringContainsString('(?:\\/admin|\\/api', $isi, 'Denylist panel/API hilang.');
        $this->assertStringContainsString("indexOf('/livewire') === 0", $isi, 'Denylist /livewire hilang.');
        $this->assertStringContainsString("res.status === 200 && res.type === 'basic'", $isi, 'Penulisan cache tidak dijaga status+tipe.');
        $this->assertStringContainsString('url.origin === self.location.origin', $isi, 'Pemeriksaan same-origin hilang.');
        $this->assertStringContainsString("'/build/assets/'", $isi);
        $this->assertStringContainsString('/vendor/livewire/livewire.js', $isi);
        $this->assertStringContainsString("indexOf('/icon/') === 0", $isi);
        $this->assertStringContainsString("indexOf('/gambar/') === 0", $isi);

        // Feed/sitemap boleh NetworkFirst hanya karena rutenya sudah bebas session.
        $this->assertStringContainsString('const UMPAN_BOLEH_CACHE = true;', $isi, 'SW menganggap umpan masih bersesi.');
        $this->assertStringContainsString("networkFirst(permintaan, 'umpan')", $isi);

        // Halaman offline + ikonnya di-precache; SW tidak boleh mem-precache dirinya.
        $this->assertMatchesRegularExpression('~const PRACACHE = \[[^\]]*"/offline"~', $isi, 'Pracache tidak memuat /offline.');
        $this->assertMatchesRegularExpression('~const PRACACHE = \[[^\]]*"/icon/size192~', $isi, 'Ikon halaman offline tidak di-precache.');
        $this->assertDoesNotMatchRegularExpression('~const PRACACHE = \[[^\]]*sw\.js~', $isi, 'SW mem-precache dirinya sendiri.');
        $this->assertDoesNotMatchRegularExpression('~const PRACACHE = \[[^\]]*webmanifest~', $isi, 'Manifest tidak boleh di-precache (no-cache).');
    }

    /**
     * Sisi lain dari gerbang SW: `UMPAAN_BOLEH_CACHE` dihitung dari middleware
     * yang BENAR-BENAR diterapkan (`gatherRouteMiddleware`, bukan
     * `gatherMiddleware()` yang mengabaikan `withoutMiddleware`). Karena rute
     * umpan & PWA sudah lepas dari session, SW boleh menyimpannya.
     */
    public function test_rute_umpan_dan_pwa_bebas_middleware_session(): void
    {
        $this->nyalakanPwa();

        $pengatur = $this->app['router'];
        $namaAsli = ['feed', 'sitemap', 'pwa.manifest', 'pwa.service-worker', 'pwa.offline'];

        foreach ($namaAsli as $nama) {
            $rute = $pengatur->getRoutes()->getByName($nama);
            $this->assertNotNull($rute, 'Rute '.$nama.' hilang.');

            // Kondisi fase 2b item 6: middleware sesi benar-benar dilepas.
            $diterapkan = $pengatur->gatherRouteMiddleware($rute);

            foreach ([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class] as $hindari) {
                $this->assertNotContains($hindari, $diterapkan, 'Rute '.$nama.' masih memakai '.$hindari.'.');
            }
        }

        $this->assertStringContainsString('const UMPAN_BOLEH_CACHE = true;', $this->get('/sw.js')->getContent());
    }

    // ------------------------------------------------------- item 3: offline

    public function test_halaman_offline_standalone_informatif_dan_bebas_session(): void
    {
        $this->nyalakanPwa();
        // Halaman offline memakai `nama_situs` (identitas portal), bukan
        // `pwa_name` (label instalasi OS), karena ia dibaca pengunjung portal.
        PengaturanSitus::simpan('nama_situs', 'Portal Offline 2b', 'umum');
        SeoSitus::lupaCache();

        /** @var Response $respon */
        $respon = $this->get('/offline')->assertOk();

        // KEPUTUSAN (item 3): `text/html`. Halaman ini memang dokumen HTML untuk
        // manusia, bukan konten non-HTML yang disulap; `application/xhtml+xml`
        // memaksa parser XML ketat sehingga satu tag lupa ditutup membunuh
        // fallback. Aturan "konten HTML harus text/html" karenanya tetap utuh.
        $this->assertSame('text/html; charset=utf-8', $respon->headers->get('Content-Type'));
        $this->assertSame(self::HEADER_OFFLINE, $respon->headers->get('Cache-Control'));
        $this->assertNull($respon->headers->get('Set-Cookie'), 'Halaman pracache tidak boleh menempel cookie.');

        $html = $respon->getContent();

        $this->assertStringContainsString('Koneksi terputus', $html);
        $this->assertStringContainsString('Portal Offline 2b', $html);
        $this->assertStringContainsString('Coba lagi', $html);
        $this->assertStringContainsString('noindex', $html);

        // Tidak ada dependensi yang belum tentu ada di cache.
        $rendah = strtolower($html);
        $this->assertStringNotContainsString('csrf', $rendah);
        $this->assertStringNotContainsString('<livewire', $html);
        $this->assertStringNotContainsString('/build/assets/', $html, 'Halaman offline masih menarik aset Vite.');
        $this->assertStringContainsString('src="/icon/size192', $html, 'Ikon harus path relatif yang sama dengan entri pracache.');
        $this->assertMatchesRegularExpression('~<a class="tombol" href="(/|/[a-z0-9\-/_]*)~', $html, 'Tautan Coba lagi harus relatif.');
    }

    // ------------------------------------------------- item 4/5: registrasi

    /**
     * Saat ON: head portal memuat tautan manifest + skrip registrasi scope '/',
     * dan tombol pasang mengikuti kunci lama `pwa_install_prompt`.
     */
    public function test_head_portal_memuat_manifest_dan_registrasi_saat_on(): void
    {
        $this->nyalakanPwa([SeoSitus::KUNCI_PWA_INSTALL_PROMPT => '1']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<link rel="manifest" href="/manifest.webmanifest">', $html);
        // `@json` (Js::from) meng-escape garis miring: `"/sw.js"` -> `"\/sw.js"`.
        $this->assertStringContainsString('var alamat = "\\/sw.js";', $html, 'Service worker harus diregistrasi lewat path relatif, bukan URL kanonik.');
        $this->assertStringContainsString("navigator.serviceWorker.register(alamat, { scope: '/' })", $html, 'Registrasi tanpa scope root tidak bisa meng-cover /offline.');
        $this->assertStringContainsString('beforeinstallprompt', $html);
        // Label tombol HANYA boleh muncul pada baris pembentuknya (komentar Blade
        // sudah ditulis ulang supaya tidak meniru teksnya): itulah yang
        // membuktikan blok @if ($pasang) ikut hilang saat saklar OFF.
        $this->assertStringContainsString("t.textContent = 'Pasang aplikasi';", $html, 'Saklar pwa_install_prompt ON tidak memunculkan tombol pasang.');

        // Tombol dipasang lewat DOM API inline: `npm run build` tidak dijalankan,
        // jadi kelas Tailwind baru tidak boleh jadi satu-satunya gaya.
        $this->assertStringContainsString('t.style.cssText', $html);

        // Saklar OFF => tetap registrasi, tanpa tombol.
        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_INSTALL_PROMPT, '0', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();

        $tanpa = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString("navigator.serviceWorker.register(alamat, { scope: '/' })", $tanpa);
        $this->assertStringNotContainsString('Pasang aplikasi', $tanpa);
        $this->assertStringNotContainsString('beforeinstallprompt', $tanpa, 'Saklar pwa_install_prompt OFF masih mencetak kode tombol pasang.');
    }

    /**
     * Panel admin & halaman autentikasi tidak boleh memasang SW (fallback
     * navigasi akan menyajikan halaman offline ke editor), tetapi tetap
     * mencabut SW lama saat PWA dimatikan.
     */
    public function test_panel_admin_tidak_memasang_service_worker(): void
    {
        $this->nyalakanPwa();

        $html = $this->actingAs($this->adminSuper())->get('/admin/pengaturan')->assertOk()->getContent();

        $this->assertStringNotContainsString('serviceWorker.register(', $html, 'Panel admin memasang service worker.');
        $this->assertStringNotContainsString('rel="manifest"', $html, 'Panel admin menautkan manifest portal.');
    }

    // -------------------------------------------- item 6: feed & sitemap bersih

    public function test_feed_dan_sitemap_tanpa_set_cookie_dengan_header_cache(): void
    {
        $this->aktifkanUmpan();

        foreach (['/feed', '/sitemap.xml'] as $url) {
            /** @var Response $respon */
            $respon = $this->get($url)->assertOk();

            $this->assertNull($respon->headers->get('Set-Cookie'), $url.' masih mengirim Set-Cookie.');
            $this->assertStringContainsString('max-age=300', (string) $respon->headers->get('Cache-Control'), $url.' tanpa Cache-Control eksplisit.');
            $this->assertStringContainsString('public', (string) $respon->headers->get('Cache-Control'));
            $this->assertStringContainsString('Accept-Encoding', (string) $respon->headers->get('Vary'), $url.' tanpa Vary.');
        }

        // Sitemap tetap XML, feed tetap RSS: aturan "HTML harus text/html" berarti
        // konten XML tidak dikirim sebagai text/html.
        $this->assertStringStartsWith('application/rss+xml', (string) $this->get('/feed')->headers->get('Content-Type'));
        $this->assertStringStartsWith('application/xml', (string) $this->get('/sitemap.xml')->headers->get('Content-Type'));
    }

    /**
     * Item 6 dibatasi pada rute data: halaman HTML portal TIDAK boleh ikut
     * kehilangan StartSession (form lapor/konten butuh csrf + sesi).
     */
    public function test_rute_halaman_pivot_tetap_mempertahankan_session(): void
    {
        foreach (['beranda', 'berita', 'berita.detail', 'lapor', 'kontak'] as $nama) {
            $rute = Route::getRoutes()->getByName($nama);

            if ($rute === null) {
                continue;
            }

            $this->assertContains(
                StartSession::class,
                app('router')->gatherRouteMiddleware($rute),
                'Rute halaman '.$nama.' kehilangan StartSession (item 6 hanya untuk rute data).'
            );
        }

        $this->assertContains(StartSession::class, app('router')->gatherRouteMiddleware(Route::getRoutes()->getByName('beranda')));
    }

    // ------------------------------------------------ item 7: cache manifest

    /**
     * Bawaan TTL 0: manifest tidak pernah disimpan lintas request, sehingga
     * tidak ada peluang manifest situs lain / build lama ikut melayani.
     */
    public function test_manifest_tidak_di_cache_saat_ttl_nol(): void
    {
        $this->nyalakanPwa();
        config(['portal.pwa.manifest_cache_ttl' => 0]);

        $this->get('/manifest.webmanifest')->assertOk();

        $this->assertNull(Cache::get(SeoSitus::MANIFEST_CACHE_KUNCI), 'Entri manifest ditulis padahal TTL 0.');
    }

    /**
     * Dengan TTL > 0, entri harus tetap membuktikan dirinya cocok dengan DB:
     * `nama_situs` ada di kelompok `umum` sehingga TIDAK menaikkan
     * `pwa_sw_cache_version`. Tanpa stempel isi, perubahan nama tidak terlihat.
     */
    public function test_cache_manifest_bertumpu_pada_stempel_isi_bukan_hanya_versi(): void
    {
        $this->nyalakanPwa();
        config(['portal.pwa.manifest_cache_ttl' => 120]);

        PengaturanSitus::simpan('nama_situs', 'Portal Nama Satu', 'umum');
        SeoSitus::lupaCache();

        $awal = $this->get('/manifest.webmanifest')->assertOk();
        $this->assertSame('Portal Nama Satu', json_decode($awal->getContent(), true)['name']);

        $tersimpan = Cache::get(SeoSitus::MANIFEST_CACHE_KUNCI);
        $this->assertIsArray($tersimpan, 'Cache manifest tidak terisi padahal TTL 120.');
        $this->assertSame(SeoSitus::manifestStempel(), $tersimpan['stempel']);

        $versiSebelum = SeoSitus::cacheVersion();
        $stempelSebelum = SeoSitus::manifestStempel();

        // Waktu dimajukan: stempel isi = `cacheVersion|MAX(diperbarui_pada)|COUNT(*)`.
        // Dua tulis dalam detik yang sama menghasilkan stempel identik, jadi tanpa
        // `travelTo` tes ini menguji nasib, bukan mekanisme.
        $this->travelTo(now()->addSeconds(10));

        // Tulis nama (kelompok `umum`) tanpa menyentuh kelompok ber-cache.
        PengaturanSitus::simpan('nama_situs', 'Portal Nama Dua', 'umum');
        SeoSitus::lupaCache();

        $this->assertSame($versiSebelum, SeoSitus::cacheVersion(), 'Prasyarat tes: nama_situs tidak boleh menaikkan versi cache.');
        $this->assertNotSame($stempelSebelum, SeoSitus::manifestStempel(), 'Prasyarat tes: stempel isi tidak berubah.');

        $sesudah = json_decode($this->get('/manifest.webmanifest')->assertOk()->getContent(), true);
        $this->assertSame('Portal Nama Dua', $sesudah['name'], 'Entri cache basi melayani manifest.');

        // Naik versi (dilakukan panel via `PengaturanKelola::bumpCacheKonten()` saat
        // kelompok pwa/branding disimpan) => stempel & manifest ikut berubah.
        $this->travelTo(now()->addSeconds(10));
        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_THEME_COLOR, '#102030', SeoSitus::KELOMPOK_PWA);
        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_CACHE_VERSION, 'fase2b-2', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();

        $this->assertNotSame($versiSebelum, SeoSitus::cacheVersion());
        $this->assertSame('#102030', json_decode($this->get('/manifest.webmanifest')->getContent(), true)['theme_color']);

        // `lupaCacheManifest()` = jalur garbage-collection saat admin menyimpan.
        $this->assertIsArray(Cache::get(SeoSitus::MANIFEST_CACHE_KUNCI));
        SeoSitus::lupaCacheManifest();
        $this->assertNull(Cache::get(SeoSitus::MANIFEST_CACHE_KUNCI));

        $this->travelBack();
    }

    /**
     * Baris DB mengalahkan config: pemilik bisa menyalakan/mematikan cache manifest
     * per situs tanpa menyentuh env.
     */
    public function test_ttl_manifest_dibaca_dari_baris_pengaturan_lebih_dulu(): void
    {
        $this->nyalakanPwa();
        config(['portal.pwa.manifest_cache_ttl' => 0]);
        $this->assertSame(0, SeoSitus::manifestTtl());

        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_MANIFEST_CACHE, '300', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();
        $this->assertSame(300, SeoSitus::manifestTtl());

        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_MANIFEST_CACHE, '0', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();
        $this->assertSame(0, SeoSitus::manifestTtl(), 'Baris kosong/nol harus kembali ke config.');
    }

    // ----------------------------------------- item 7: cache hasil resize ikon

    /**
     * `/icon/{varian}` adalah satu-satunya rute PWA yang membaca berkas +
     * menjalankan GD. Hasil resize harus dilayani dari cache, dan invalidasi
     * harus bekerja (bukti: setelah dilupakan, berkas sumber yang hilang
     * kembali menghasilkan placeholder, bukan PNG basi).
     */
    public function test_hasil_resize_ikon_disimpan_lintas_request_dan_teringreditasi(): void
    {
        foreach (array_keys((array) config('filesystems.disks', [])) as $disk) {
            Storage::fake($disk);
        }

        config(['filesystems.default' => 'minio']);

        $sumber = (string) (new ImageManager(new Driver))->create(300, 300)->fill('#0B3B24')->toPng();
        Storage::disk('minio')->put('pengaturan/ikon-2b.png', $sumber);
        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_ICON_192, 'pengaturan/ikon-2b.png', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();

        $pertama = $this->get('/icon/size192')->assertOk();
        $this->assertSame('image/png', $pertama->headers->get('Content-Type'));
        $this->assertSame('192x192', $this->dimensi($pertama->getContent()));
        // Bentuk kanonis Symfony (`ksort` direktif): `immutable, max-age=..., public`.
        $this->assertSame('immutable, max-age=31536000, public', $pertama->headers->get('Cache-Control'));

        $kunci = SeoSitus::kunciCacheIkon('size192');
        $this->assertIsString(Cache::get($kunci), 'Hasil resize tidak masuk cache.');

        // Berkas sumber dihapus: respons kedua TETAP PNG identik => dilayani cache.
        // `SeoSitus::lupaCache()` sengaja TIDAK dipanggil di sini: fungsi itu
        // ikut memanggil `lupaIkonCache()` sehingga entri yang sedang diuji
        // dibuang lebih dulu dan tesnya menjadi bukti palsu.
        Storage::disk('minio')->delete('pengaturan/ikon-2b.png');

        $kedua = $this->get('/icon/size192')->assertOk();
        $this->assertSame($pertama->getContent(), $kedua->getContent(), 'Cache ikon tidak dipakai pada request kedua.');

        // Invalidation: buang entri => rute kembali membaca disk (kosong) dan
        // jatuh ke placeholder SVG, bukan menyajikan PNG basi.
        SeoSitus::lupaIkonCache('size192');
        $this->assertNull(Cache::get($kunci));

        $ketiga = $this->get('/icon/size192')->assertOk();
        $this->assertStringStartsWith('image/svg+xml', (string) $ketiga->headers->get('Content-Type'));
        $this->assertNotSame($pertama->getContent(), $ketiga->getContent());
    }

    /**
     * Regresi bug nyata di lingkungan dev/produksi: dengan `CACHE_STORE=database`
     * (bawaan `.env` mesin ini) kolom `cache.value` bertipe TEXT/utf8mb4, dan
     * header PNG `‰PNG\r\n\x1a\n` bukan UTF-8 valid. Tulis byte mentah =>
     * `SQLSTATE[HY000] 1366 Incorrect string value` => SEMUA `/icon/{varian}`
     * 500 (favicon, apple-touch, ikon manifest). Bukti lokal ada di `storage/logs`
     * sebelum perbaikan.
     *
     * sqlite (koneksi tes) bersifat biner-aman sehingga tidak bisa Meniru error
     * MySQL itu; karena itu yang ditegakkan adalah PROPRTINYA: entri cache harus
     * teks ASCII murni (valid UTF-8, tanpa byte kontrol) sehingga store
     * bertipe-teks mana pun menerimanya, dan harus tetap menjadi PNG identik
     * setelah diurai.
     */
    public function test_entri_cache_ikon_berupa_teks_amank_store_teks(): void
    {
        foreach (array_keys((array) config('filesystems.disks', [])) as $disk) {
            Storage::fake($disk);
        }

        config(['filesystems.default' => 'minio']);

        $sumber = (string) (new ImageManager(new Driver))->create(300, 300)->fill('#0B3B24')->toPng();
        Storage::disk('minio')->put('pengaturan/ikon-ascii.png', $sumber);
        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_ICON_192, 'pengaturan/ikon-ascii.png', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();

        $png = $this->get('/icon/size192')->assertOk()->getContent();
        $this->assertStringStartsWith("\x89PNG", $png, 'Respons rute bukan PNG.');

        $entri = Cache::get(SeoSitus::kunciCacheIkon('size192'));
        $this->assertIsString($entri);
        $this->assertTrue(mb_check_encoding($entri, 'UTF-8'), 'Entri cache bukan UTF-8 valid — akan ditolak kolom TEXT MySQL.');
        $this->assertSame(1, preg_match('/\A[[:print:]]+\z/', $entri), 'Entri cache memuat byte non-printable — tidak aman untuk store teks.');
        $this->assertStringNotContainsString("\x89PNG", $entri, 'Byte PNG mentah masih tersimpan di cache.');

        // Round-trip: yang dilayani dari cache harus byte-identik dengan hasil GD.
        Storage::disk('minio')->delete('pengaturan/ikon-ascii.png');
        $this->assertSame($png, $this->get('/icon/size192')->assertOk()->getContent());
    }

    /**
     * Saklar `portal.pwa.ikon_cache` = false => tetap melayani PNG (jalur
     * langsung baca disk + GD) tetapi tidak menulis entri cache.
     *
     * TES HARUS TERPISAH dari tes cache di atas: `Route::getController()`
     * memoisasi instance controller pada objek Route
     * (vendor/laravel/framework/.../Routing/Route.php:294-298), dan koleksi rute
     * tidak dibangun ulang antar `$this->get()` dalam satu method tes — bukti:
     * `spl_object_id($route->getController())` sama untuk request pertama dan
     * kedua. Properti `private ?bool $cacheIkon` di `SeoController` karena itu
     * "membeku" sejak request pertama method: menaruh `config()` di tengah
     * method tidak pernah terwujud dan assertionnya jadi palsu. Di produksi
     * tidak terpengaruh (app + rute dibangun ulang per request, dan
     * `PWA_IKON_CACHE` hanya bisa diubah lewat env + restart).
     */
    public function test_saklar_ikon_cache_meniadakan_penulisan_cache(): void
    {
        foreach (array_keys((array) config('filesystems.disks', [])) as $disk) {
            Storage::fake($disk);
        }

        config(['filesystems.default' => 'minio', 'portal.pwa.ikon_cache' => false]);

        $sumber = (string) (new ImageManager(new Driver))->create(300, 300)->fill('#0B3B24')->toPng();
        Storage::disk('minio')->put('pengaturan/ikon-saklar.png', $sumber);
        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_ICON_192, 'pengaturan/ikon-saklar.png', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();

        $this->assertFalse((bool) config('portal.pwa.ikon_cache'));

        $respon = $this->get('/icon/size192')->assertOk();

        $this->assertSame('image/png', $respon->headers->get('Content-Type'));
        $this->assertSame('192x192', $this->dimensi($respon->getContent()));
        $this->assertNull(Cache::get(SeoSitus::kunciCacheIkon('size192')), 'Cache ikon tetap menulis walau saklarnya OFF.');
    }

    /**
     * Varian ikon adalah daftar tertutup: tidak ada `?s=` bebas yang membuat
     * rute menjadi generator resize tak-terbatas, dan varian liar 404.
     */
    public function test_varian_ikon_liar_ditolak_dan_tanpa_berkas_tetap_melayani(): void
    {
        $this->nyalakanPwa();
        foreach (array_keys((array) config('filesystems.disks', [])) as $disk) {
            Storage::fake($disk);
        }
        config(['filesystems.default' => 'minio']);
        SeoSitus::lupaCache();

        $this->get('/icon/size9999')->assertNotFound();
        $this->get('/icon/size192?s=64')->assertOk();

        // Tanpa satu pun berkas ikon, manifest tetap installable (placeholder).
        $src = json_decode($this->get('/manifest.webmanifest')->getContent(), true)['icons'][0]['src'];
        $this->get($src)->assertOk()->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8');
    }

    // ------------------------------------------------------------------ util

    /**
     * Umpan hanya boleh dilayani bila gerbangnya ON; tes tidak bergantung pada
     * nilai seed default.
     */
    private function aktifkanUmpan(): void
    {
        PengaturanSitus::simpan('seo_feed_aktif', '1', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan('seo_sitemap_aktif', '1', SeoSitus::KELOMPOK_SEO);
        SeoSitus::lupaCache();
    }

    /**
     * Sumber ikon nyata pada disk. Tanpa ini `SeoSitus::sumberIkon()` null dan
     * `/icon/{varian}` melayani placeholder SVG — kriteria terima menuntut
     * setiap entri manifest benar-benar `image/png` pada dimensi yang claimed.
     */
    private function punyaIkonSumber(int $sisi = 300): void
    {
        foreach (array_keys((array) config('filesystems.disks', [])) as $disk) {
            Storage::fake($disk);
        }

        config(['filesystems.default' => 'minio']);

        $png = (string) (new ImageManager(new Driver))->create($sisi, $sisi)->fill('#0B3B24')->toPng();
        Storage::disk('minio')->put('pengaturan/favicon-2b.png', $png);
        PengaturanSitus::simpan(SeoSitus::KUNCI_FAVICON, 'pengaturan/favicon-2b.png', SeoSitus::KELOMPOK_BRANDING);
        SeoSitus::lupaCache();
    }

    /** Dimensi "WxH" dari isi gambar respons (baca lewat GD, bukan header). */
    private function dimensi(string $isi): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'pwa2b-').'.png';
        file_put_contents($tmp, $isi);
        $info = @getimagesize($tmp);
        @unlink($tmp);

        return $info === false ? 'bukan-gambar' : $info[0].'x'.$info[1];
    }

    private function adminSuper(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->first()
            ?? Pengguna::first();
    }
}
