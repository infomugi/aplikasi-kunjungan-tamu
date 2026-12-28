<?php

namespace Tests\Feature;

use App\Livewire\Backend\Berita\BeritaKelola;
use App\Livewire\Backend\Pengaturan\PengaturanKelola;
use App\Models\Content\Berita;
use App\Models\Content\BeritaGaleri;
use App\Models\Content\GaleriAlbum;
use App\Models\Content\GaleriFoto;
use App\Models\Content\KategoriBerita;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Models\Core\Peran;
use App\Support\AsetMedia;
use App\Support\SeoSitus;
use App\Support\TautanPublik;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fase 2a — panel Pengaturan: tab SEO / PWA / Analytics (FR-SEO-1, FR-PWA-1,
 * FR-PWA-7, FR-AN-1, FR-AN-6).
 */
class SeoPwaAnalyticsPengaturanTest extends TestCase
{
    private function adminSuper(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->first()
            ?? Pengguna::first();
    }

    /**
     * @return array<int, array{0: string, 1: string}> kunci => nilai yang diketik
     */
    private function isianForm(): array
    {
        return [
            'seo_title_default' => 'Jabar Istimewa — Portal Berita Jawa Barat',
            'seo_title_suffix' => 'Jabar Istimewa',
            'seo_description_default' => 'Deskripsi uji dari panel pengaturan SEO.',
            'seo_og_image_width' => '1200',
            'seo_og_image_height' => '630',
            'seo_twitter_handle' => 'jabaristimewa',
            'seo_robots_default' => 'index, follow, max-image-preview:large',
            'seo_indexing' => false,
            'seo_webmaster_google' => 'abcDEF1234567890=',
            'seo_webmaster_bing' => '1A2B3C4D5E6F7G8H',
            'seo_webmaster_yandex' => '9F8E7D6C5B4A3210',
            'seo_hreflang' => false,
            'seo_sitemap_aktif' => false,
            'seo_sitemap_maks' => '1500',
            'seo_feed_aktif' => false,
            'seo_landing_meta_inject' => true,
            'pwa_enabled' => true,
            'pwa_name' => 'Jabar Istimewa News',
            'pwa_short_name' => 'JabarIstimewa',
            'pwa_description' => 'Portal berita Jawa Barat dalam genggaman.',
            'pwa_start_url' => '/',
            'pwa_display' => 'standalone',
            'pwa_theme_color' => '#0B3B24',
            'pwa_background_color' => '#F5F6F9',
            'pwa_offline_page' => '/offline',
            'pwa_ios_meta' => false,
            'pwa_install_prompt' => false,
            'analytics_enabled' => true,
            'analytics_ga4_id' => 'G-TEST1234',
            'analytics_ga4_send_page_view' => false,
            'analytics_anonymize_ip' => false,
            'analytics_respect_dnt' => false,
            'analytics_consent_mode' => true,
        ];
    }

    public function test_admin_menyimpan_seluruh_kunci_seo_pwa_analytics_pada_kelompoknya(): void
    {
        $isian = $this->isianForm();

        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->call('setTab', 'seo')
            ->assertSee('Judul & Deskripsi Bawaan')
            ->assertSee('Verifikasi Pemilik Situs')
            ->call('setTab', 'pwa')
            ->assertSee('Identitas Aplikasi')
            ->call('setTab', 'analytics')
            ->assertSee('Measurement ID GA4')
            ->set($isian)
            ->call('simpan')
            ->assertHasNoErrors();

        // kunci => [kelompok, nilai tersimpan]
        $diharapkan = [
            SeoSitus::KUNCI_SEO_TITLE_DEFAULT => ['seo', 'Jabar Istimewa — Portal Berita Jawa Barat'],
            SeoSitus::KUNCI_SEO_TITLE_SUFFIX => ['seo', 'Jabar Istimewa'],
            SeoSitus::KUNCI_SEO_DESCRIPTION => ['seo', 'Deskripsi uji dari panel pengaturan SEO.'],
            SeoSitus::KUNCI_SEO_OG_IMAGE => ['seo', ''],
            SeoSitus::KUNCI_SEO_OG_WIDTH => ['seo', '1200'],
            SeoSitus::KUNCI_SEO_OG_HEIGHT => ['seo', '630'],
            SeoSitus::KUNCI_SEO_TWITTER_HANDLE => ['seo', '@jabaristimewa'],
            SeoSitus::KUNCI_SEO_ROBOTS => ['seo', 'index, follow, max-image-preview:large'],
            SeoSitus::KUNCI_SEO_INDEXING => ['seo', '0'],
            SeoSitus::KUNCI_SEO_WEBMASTER_GOOGLE => ['seo', 'abcDEF1234567890='],
            SeoSitus::KUNCI_SEO_WEBMASTER_BING => ['seo', '1A2B3C4D5E6F7G8H'],
            SeoSitus::KUNCI_SEO_WEBMASTER_YANDEX => ['seo', '9F8E7D6C5B4A3210'],
            SeoSitus::KUNCI_SEO_PUBLISHER_LOGO => ['seo', ''],
            SeoSitus::KUNCI_SEO_HREFLANG => ['seo', '0'],
            SeoSitus::KUNCI_SEO_SITEMAP => ['seo', '0'],
            SeoSitus::KUNCI_SEO_SITEMAP_MAKS => ['seo', '1500'],
            SeoSitus::KUNCI_SEO_FEED => ['seo', '0'],
            SeoSitus::KUNCI_SEO_LANDING_INJECT => ['seo', '1'],

            SeoSitus::KUNCI_APPLE_ICON => ['branding', ''],

            SeoSitus::KUNCI_PWA_ENABLED => ['pwa', '1'],
            SeoSitus::KUNCI_PWA_NAME => ['pwa', 'Jabar Istimewa News'],
            SeoSitus::KUNCI_PWA_SHORT_NAME => ['pwa', 'JabarIstimewa'],
            SeoSitus::KUNCI_PWA_DESCRIPTION => ['pwa', 'Portal berita Jawa Barat dalam genggaman.'],
            SeoSitus::KUNCI_PWA_START_URL => ['pwa', '/'],
            SeoSitus::KUNCI_PWA_DISPLAY => ['pwa', 'standalone'],
            SeoSitus::KUNCI_PWA_THEME_COLOR => ['pwa', '#0B3B24'],
            SeoSitus::KUNCI_PWA_BACKGROUND_COLOR => ['pwa', '#F5F6F9'],
            SeoSitus::KUNCI_PWA_ICON_192 => ['pwa', ''],
            SeoSitus::KUNCI_PWA_ICON_512 => ['pwa', ''],
            SeoSitus::KUNCI_PWA_ICON_MASKABLE => ['pwa', ''],
            SeoSitus::KUNCI_PWA_OFFLINE_PAGE => ['pwa', '/offline'],
            SeoSitus::KUNCI_PWA_IOS_META => ['pwa', '0'],
            SeoSitus::KUNCI_PWA_INSTALL_PROMPT => ['pwa', '0'],

            SeoSitus::KUNCI_ANALYTICS_ENABLED => ['analytics', '1'],
            SeoSitus::KUNCI_ANALYTICS_GA4_ID => ['analytics', 'G-TEST1234'],
            SeoSitus::KUNCI_ANALYTICS_PAGE_VIEW => ['analytics', '0'],
            SeoSitus::KUNCI_ANALYTICS_ANONYMIZE => ['analytics', '0'],
            SeoSitus::KUNCI_ANALYTICS_DNT => ['analytics', '0'],
            SeoSitus::KUNCI_ANALYTICS_CONSENT => ['analytics', '1'],
        ];

        foreach ($diharapkan as $kunci => [$kelompok, $nilai]) {
            $tersimpan = PengaturanSitus::where('kunci_pengaturan', $kunci)->first();

            $this->assertNotNull($tersimpan, "Kunci {$kunci} tidak tersimpan.");
            $this->assertSame($kelompok, $tersimpan->kelompok, "Kelompok kunci {$kunci} salah.");
            $this->assertSame($nilai, (string) $tersimpan->nilai_pengaturan, "Nilai kunci {$kunci} salah.");
        }

        // Helper membaca ulang dari DB, bukan dari memori form.
        $this->assertSame('1500', (string) SeoSitus::sitemapMaks());
        $this->assertFalse(SeoSitus::indexingAktif());
        $this->assertFalse(SeoSitus::sitemapAktif());
        $this->assertFalse(SeoSitus::feedAktif());
        $this->assertTrue(SeoSitus::pwaAktif());
        $this->assertTrue(SeoSitus::analyticsAktif());
        $this->assertSame('#0B3B24', SeoSitus::themeColor());
        $this->assertSame('noindex, nofollow', SeoSitus::robotsUntuk(null));
        $this->assertSame(
            [
                'google-site-verification' => 'abcDEF1234567890=',
                'msvalidate.01' => '1A2B3C4D5E6F7G8H',
                'yandex-verification' => '9F8E7D6C5B4A3210',
            ],
            SeoSitus::webmasterMeta()
        );
    }

    public function test_measurement_id_ga4_diperlakukan_sebagai_secret(): void
    {
        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->set('analytics_enabled', true)
            ->set('analytics_ga4_id', 'G-RAHASIA99')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('G-RAHASIA99', PengaturanSitus::ambil(SeoSitus::KUNCI_ANALYTICS_GA4_ID));

        // Dimuat ulang: properti form kosong, hanya status + nilai tersembunyi.
        $panel = Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->assertSet('analytics_ga4_id', '')
            ->assertSet('analytics_ga4_tersimpan', true);

        $topeng = $panel->get('analytics_ga4_topeng');
        $this->assertStringNotContainsString('RAHASIA99', $topeng);
        $this->assertStringContainsString('G-RA', $topeng);

        // Kosong lalu simpan => nilai lama bertahan.
        $panel->call('simpan')->assertHasNoErrors();

        $this->assertSame('G-RAHASIA99', PengaturanSitus::ambil(SeoSitus::KUNCI_ANALYTICS_GA4_ID));

        // Nilai baru menggantikan yang lama, dan tidak valid bila formatnya salah.
        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->set('analytics_ga4_id', 'UA-000000-1')
            ->call('simpan')
            ->assertHasErrors('analytics_ga4_id');

        $this->assertSame('G-RAHASIA99', PengaturanSitus::ambil(SeoSitus::KUNCI_ANALYTICS_GA4_ID));
    }

    public function test_auto_bump_hanya_saat_nilai_benar_benar_berubah(): void
    {
        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->set('seo_title_suffix', 'Jabar Istimewa')
            ->call('simpan')
            ->assertHasNoErrors();

        $versi = PengaturanSitus::ambil(SeoSitus::KUNCI_PWA_CACHE_VERSION);
        $stempel = PengaturanSitus::ambil(SeoSitus::KUNCI_FAVICON_UPDATE);

        $this->assertNotSame('v1', $versi, 'Cache version seharusnya naik saat ada perubahan nyata.');
        $this->assertMatchesRegularExpression('/^\d{8}T\d{6}Z$/', (string) $stempel);

        // Simpan kedua tanpa perubahan => keduanya tidak boleh bergerak.
        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame($versi, PengaturanSitus::ambil(SeoSitus::KUNCI_PWA_CACHE_VERSION));
        $this->assertSame($stempel, PengaturanSitus::ambil(SeoSitus::KUNCI_FAVICON_UPDATE));

        // Satu perubahan kecil => kedua penanda ditulis ulang. Nilai lama dipaksa
        // lebih dulu supaya perbandingan tidak bergantung pada resolusi jam (1 detik).
        PengaturanSitus::simpan(SeoSitus::KUNCI_FAVICON_UPDATE, '20200101T000000Z', SeoSitus::KELOMPOK_BRANDING);
        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_CACHE_VERSION, 'v9', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();
        $versiIkonSebelum = SeoSitus::versiIkon();

        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->set('seo_title_suffix', 'Jabar Istimewa Portal')
            ->call('simpan')
            ->assertHasNoErrors();

        $versiBaru = (string) PengaturanSitus::ambil(SeoSitus::KUNCI_PWA_CACHE_VERSION);
        $stempelBaru = (string) PengaturanSitus::ambil(SeoSitus::KUNCI_FAVICON_UPDATE);

        $this->assertSame('v10', $versiBaru, 'Cache version tidak naik padahal nilai berubah.');
        $this->assertNotSame('20200101T000000Z', $stempelBaru, 'Stempel favicon tidak diperbarui padahal nilai berubah.');
        $this->assertMatchesRegularExpression('/^\d{8}T\d{6}Z$/', $stempelBaru);
        // M4: cache-buster ikon adalah md5(stempel + keenam path aset), bukan stempel
        // mentah. Nilainya tetap harus ikut berubah, dan URL harus memakainya.
        $this->assertNotSame($versiIkonSebelum, SeoSitus::versiIkon(), 'Cache-buster ikon tidak ikut berubah.');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{12}$/', SeoSitus::versiIkon());
        $this->assertStringContainsString('v='.SeoSitus::versiIkon(), SeoSitus::faviconUrl());
        $this->assertStringContainsString('v='.SeoSitus::versiIkon(), SeoSitus::iconUrl('size192'));
        // cacheVersion() dipakai nama cache service worker (Fase 2b), bukan query ikon.
        $this->assertSame($versiBaru, SeoSitus::cacheVersion());
    }

    public function test_api_pengaturan_tidak_membocorkan_kunci_branding_analytics(): void
    {
        foreach ([
            SeoSitus::KUNCI_FAVICON => 'pengaturan/favicon-SECRET.ico',
            'logo_path' => 'pengaturan/logo-SECRET.png',
            SeoSitus::KUNCI_APPLE_ICON => 'pengaturan/apple-SECRET.png',
            SeoSitus::KUNCI_SEO_OG_IMAGE => 'pengaturan/og-SECRET.png',
            SeoSitus::KUNCI_SEO_PUBLISHER_LOGO => 'pengaturan/publisher-SECRET.png',
            SeoSitus::KUNCI_SEO_WEBMASTER_GOOGLE => 'webmaster-google-SECRET',
            SeoSitus::KUNCI_SEO_WEBMASTER_BING => 'webmaster-bing-SECRET',
            SeoSitus::KUNCI_SEO_WEBMASTER_YANDEX => 'webmaster-yandex-SECRET',
            SeoSitus::KUNCI_PWA_ICON_192 => 'pengaturan/pwa192-SECRET.png',
            SeoSitus::KUNCI_PWA_ICON_512 => 'pengaturan/pwa512-SECRET.png',
            SeoSitus::KUNCI_PWA_ICON_MASKABLE => 'pengaturan/pwamask-SECRET.png',
            SeoSitus::KUNCI_ANALYTICS_GA4_ID => 'G-SECRETID123',
            SeoSitus::KUNCI_ANALYTICS_ENABLED => '1',
            SeoSitus::KUNCI_ANALYTICS_CONSENT => '1',
            'storage_secret' => 'secret-SECRET',
            'openrouter_api_key' => 'sk-or-SECRET',
        ] as $kunci => $nilai) {
            PengaturanSitus::simpan($kunci, $nilai, SeoSitus::KELOMPOK_ANALYTICS);
        }

        $response = $this->getJson('/api/v1/pengaturan')->assertOk();

        $response->assertJsonStructure(['sukses', 'pesan', 'data']);

        foreach ([
            'favicon_path', 'logo_path', 'apple_touch_icon_path', 'seo_og_image_path',
            'seo_jsonld_publisher_logo', 'seo_webmaster_google', 'seo_webmaster_bing',
            'seo_webmaster_yandex', 'pwa_icon_192_path', 'pwa_icon_512_path',
            'pwa_icon_maskable_path', 'analytics_ga4_id', 'analytics_enabled',
            'analytics_consent_mode', 'storage_secret', 'openrouter_api_key',
        ] as $kunci) {
            $response->assertJsonMissingPath('data.'.$kunci);
        }

        $this->assertStringNotContainsString('SECRET', json_encode($response->json('data')));

        // Kontrak response dan kunci publik tidak berubah.
        $response->assertJsonPath('sukses', true);
        $this->assertContains('nama_situs', array_keys($response->json('data')));
    }

    // ------------------------------------------------------- B1: aset = rute stream

    /**
     * Path disk privat (filesystems.default = minio) tidak pernah boleh dirakit
     * menjadi basis().'/'.path (404) maupun signed URL (kredensial bocor). Untuk
     * keempat aset branding/SEO hasilnya rute stream ber-cache-buster, dan null
     * bila aset memang belum diunggah.
     */
    public function test_aset_branding_dilayani_rute_stream_dan_null_saat_belum_ada(): void
    {
        $path = [
            SeoSitus::KUNCI_FAVICON => 'pengaturan/favicon-uji.png',
            SeoSitus::KUNCI_LOGO => 'pengaturan/logo-uji.png',
            SeoSitus::KUNCI_SEO_OG_IMAGE => 'pengaturan/og-uji.png',
            SeoSitus::KUNCI_SEO_PUBLISHER_LOGO => 'pengaturan/publisher-uji.png',
        ];

        foreach ($path as $kunci => $nilai) {
            PengaturanSitus::simpan($kunci, $nilai, SeoSitus::KELOMPOK_BRANDING);
        }

        $url = [
            'ogImageUrl' => SeoSitus::ogImageUrl(),
            'publisherLogoUrl' => SeoSitus::publisherLogoUrl(),
            'logoUrl' => SeoSitus::logoUrl(),
            'faviconAsetUrl' => SeoSitus::faviconAsetUrl(),
        ];

        foreach ($url as $nama => $nilai) {
            $this->assertNotNull($nilai, "SeoSitus::{$nama}() kosong padahal path aset terisi.");
            $this->assertStringNotContainsString('X-Amz', (string) $nilai, "SeoSitus::{$nama}() masih signed URL.");
            $this->assertStringNotContainsString('pengaturan/', (string) $nilai, "SeoSitus::{$nama}() membocorkan path disk.");
        }

        $this->assertStringContainsString('/og-image?v=', $url['ogImageUrl']);
        $this->assertStringContainsString('/publisher-logo?v=', $url['publisherLogoUrl']);
        $this->assertStringContainsString('/logo?v=', $url['logoUrl']);
        $this->assertStringContainsString('/favicon.ico?v=', $url['faviconAsetUrl']);

        // URL luar dipakai apa adanya (tanpa rute stream).
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_OG_IMAGE, 'https://cdn.example.test/og.png', SeoSitus::KELOMPOK_SEO);
        $this->assertSame('https://cdn.example.test/og.png', SeoSitus::ogImageUrl());

        // Aset belum diunggah => null, bukan URL yang menghasilkan 404.
        foreach (array_keys($path) as $kunci) {
            PengaturanSitus::where('kunci_pengaturan', $kunci)->delete();
        }
        SeoSitus::lupaCache();

        $this->assertNull(SeoSitus::ogImageUrl(), 'og:image harus null saat aset belum diunggah.');
        $this->assertNull(SeoSitus::publisherLogoUrl(), 'logo JSON-LD harus null saat aset belum diunggah.');
        $this->assertNull(SeoSitus::logoUrl(), 'logo harus null saat aset belum diunggah.');
        $this->assertNull(SeoSitus::faviconAsetUrl());
    }

    // ------------------------------------------- B2: head admin/guest tanpa kredensial

    /**
     * /admin/masuk, /admin/daftar, /admin/lupa-password publik: signed URL S3/MinIO
     * memuat X-Amz-Credential (access key + endpoint + bucket) ke siapa pun, dan
     * panel admin tidak boleh masuk indeks mesin pencari.
     */
    public function test_halaman_autentikasi_tanpa_kredensial_dan_noindex(): void
    {
        foreach (['/admin/masuk', '/admin/daftar', '/admin/lupa-password'] as $url) {
            $respon = $this->get($url);

            if ($respon->isRedirect()) {
                $respon = $this->followingRedirects()->get($url);
            }

            $respon->assertOk();
            $html = strtolower($respon->getContent());

            $this->assertStringNotContainsString('x-amz-credential', $html, $url.' memuat kredensial signed URL.');
            $this->assertStringNotContainsString('x-amz-signature', $html, $url.' memuat signed URL.');
            $this->assertStringNotContainsString('x-amz-expires', $html, $url.' memuat signed URL.');
            $this->assertStringContainsString('name="robots" content="noindex, nofollow"', $html, $url.' tidak noindex.');
            $this->assertStringContainsString('/favicon.ico?v=', $html, $url.' tidak memakai rute stream ikon.');
        }
    }

    /**
     * Layout panel admin (tema basic & hostinger) adalah halaman login-belum, jadi
     * kredensial signed URL tidak boleh muncul dan tidak boleh diindeks.
     */
    public function test_head_panel_admin_bersih_saat_dua_tema(): void
    {
        $admin = $this->adminSuper();
        $this->assertNotNull($admin, 'Data uji tidak punya pengguna admin.');

        foreach (['basic', 'hostinger'] as $tema) {
            PengaturanSitus::simpan('tema_layout_admin', $tema, 'tampilan');
            // `temaLayout()` memo di container; request berikutnya di test yang sama
            // harus melihat tema baru.
            app()->forgetInstance('cms.tema_layout');

            $html = strtolower($this->actingAs($admin)->get('/admin/dashboard')->assertOk()->getContent());

            $this->assertStringNotContainsString('x-amz-credential', $html, "Tema {$tema}: signed URL di panel admin.");
            $this->assertStringNotContainsString('x-amz-signature', $html, "Tema {$tema}: signed URL di panel admin.");
            // Tidak ada `src` yang menunjuk path disk privat mentah (harus rute stream).
            $this->assertDoesNotMatchRegularExpression('~src="[^"]*pengaturan/~', $html, "Tema {$tema}: src gambar berupa path disk privat.");
            $this->assertStringContainsString('name="robots" content="noindex, nofollow"', $html, "Tema {$tema}: panel admin tidak noindex.");
            $this->assertStringContainsString('/favicon.ico?v=', $html, "Tema {$tema}: ikon bukan rute stream.");
        }
    }

    // ------------------------------------- B3 + M5: dimensi ikon benar & varian terkunci

    /**
     * `scaleDown()` tidak pernah memperbesar: sumber 500x500 menghasilkan "512x512"
     * palsu di manifest dan installability gagal. Rute harus me-render kanvas presisi,
     * dan `?s=` liar tidak boleh lagi memicu resize varian tak terbatas.
     */
    public function test_dimensi_ikon_tepat_dan_varian_liar_ditolak(): void
    {
        Storage::fake('local');

        $png500 = (string) (new ImageManager(new Driver))->create(500, 500)->fill('#0B3B24')->toPng();
        Storage::disk('local')->put('pengaturan/ikon-uji.png', $png500);

        foreach ([SeoSitus::KUNCI_FAVICON, SeoSitus::KUNCI_PWA_ICON_192, SeoSitus::KUNCI_PWA_ICON_512, SeoSitus::KUNCI_PWA_ICON_MASKABLE] as $kunci) {
            PengaturanSitus::simpan($kunci, 'pengaturan/ikon-uji.png', SeoSitus::KELOMPOK_PWA);
        }

        foreach (['size192' => 192, 'size512' => 512, 'maskable192' => 192, 'maskable512' => 512, 'size32' => 32] as $varian => $sisi) {
            $respon = $this->get('/icon/'.$varian)->assertOk();
            $this->assertSame('image/png', $respon->headers->get('Content-Type'), "/icon/{$varian} bukan PNG.");

            [$lebar, $tinggi] = $this->dimensiPng($respon->getContent());
            $this->assertSame([$sisi, $sisi], [$lebar, $tinggi], "/icon/{$varian} keluaran {$lebar}x{$tinggi}, bukan {$sisi}x{$sisi}.");
        }

        // Manifest harus jujur: `sizes:` == dimensi yang benar-benar dirender.
        $dinyatakan = [];
        foreach (SeoSitus::manifestIcons() as $ikon) {
            $dinyatakan[$ikon['sizes']] = true;
        }
        $this->assertArrayHasKey('512x512', $dinyatakan, 'Manifest tidak mendeklarasikan 512x512.');
        $this->assertArrayHasKey('192x192', $dinyatakan, 'Manifest tidak mendeklarasikan 192x192.');

        // M5: hanya 7 varian VARIAN_IKON yang dilayani; `?s=` tidak lagi dipakai.
        $this->get('/icon/size497')->assertNotFound();
        $ini = $this->get('/icon/size32?s=497')->assertOk();
        $this->assertSame([32, 32], $this->dimensiPng($ini->getContent()), '?s= masih mengubah keluaran ikon.');
    }

    /** @return array{0: int, 1: int} lebar, tinggi dari PNG IHDR */
    private function dimensiPng(string $isi): array
    {
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($isi, 0, 8), 'Keluaran bukan PNG.');
        $ukur = unpack('Nlebar/Ntinggi', substr($isi, 16, 8));

        return [(int) $ukur['lebar'], (int) $ukur['tinggi']];
    }

    // --------------------------------------- B4: pita konsensus di tiap layout ber-gtag

    /**
     * `x-seo.meta` memasang gtag dengan `consent default denied` pada 4 layout,
     * tetapi pita konsensus hanya ada di portal => halaman lain nol pageview.
     */
    public function test_pita_konsensus_terpasang_bersama_gtag(): void
    {
        PengaturanSitus::simpan(SeoSitus::KUNCI_ANALYTICS_ENABLED, '1', SeoSitus::KELOMPOK_ANALYTICS);
        PengaturanSitus::simpan(SeoSitus::KUNCI_ANALYTICS_CONSENT, '1', SeoSitus::KELOMPOK_ANALYTICS);
        PengaturanSitus::simpan(SeoSitus::KUNCI_ANALYTICS_GA4_ID, 'G-UJIKONSENT1', SeoSitus::KELOMPOK_ANALYTICS);

        $halaman = ['/' => 'portal', '/galeri' => 'frontend', '/kontak' => 'app', '/unduhan' => 'frontend'];

        foreach ($halaman as $url => $layout) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('googletagmanager.com/gtag', $html, $url.' (layout '.$layout.') tidak memuat gtag.');
            $this->assertStringContainsString("gtag('consent', 'default'", $html, $url.' (layout '.$layout.') consent mode aktif tapi tidak ada default denial.');
            $this->assertStringContainsString('kormiSetujuiAnalitik', $html, $url.' (layout '.$layout.') tidak punya hook consent.');
            $this->assertStringContainsString('kormi-konsensus', $html, $url.' (layout '.$layout.') tidak memasang pita konsensus (B4).');
        }

        // Layout landing belum dipakai rute mana pun (mode landing mengirim HTML
        // mentah dari pengaturan), jadi pemasangannya dicek pada sumber Blade.
        $sumber = (string) file_get_contents(resource_path('views/components/layouts/landing.blade.php'));
        $this->assertStringContainsString('<x-analytics.consent />', $sumber, 'Layout landing tidak memasang pita konsensus.');
        $sumberGuest = (string) file_get_contents(resource_path('views/components/layouts/guest.blade.php'));
        $this->assertStringNotContainsString('<x-analytics.consent />', $sumberGuest, 'Layout guest tidak seharusnya memuat analitik.');
    }

    // ------------------------------------------------- M2: merek dobel di feed hilang

    public function test_judul_feed_tidak_menggandakan_merek_situs(): void
    {
        PengaturanSitus::simpan('nama_situs', 'Jabar Istimewa', 'umum');
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_TITLE_SUFFIX, 'Jabar Istimewa', SeoSitus::KELOMPOK_SEO);

        $isi = $this->get('/feed')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Jabar Istimewa — Portal Berita Jawa Barat</title>', $isi, 'Label kanal tidak kembali ke baseline.');
        $this->assertStringNotContainsString('Jabar Istimewa — Jabar Istimewa', $isi, 'Merek dobel masih muncul di /feed.');

        // Sufiks yang berbeda tetap dihormati.
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_TITLE_SUFFIX, 'Kabar Tanah Sunda', SeoSitus::KELOMPOK_SEO);
        $this->assertStringContainsString('<title>Jabar Istimewa — Kabar Tanah Sunda</title>', $this->get('/feed')->assertOk()->getContent());

        // Helper umum: penggandaan dicek case-insensitive, sufiks kosong = tanpa dasbor.
        $this->assertSame('Jabar Istimewa', SeoSitus::gabungJudul('Jabar Istimewa', 'jabar istimewa'));
        $this->assertSame('Jabar Istimewa', SeoSitus::gabungJudul('Jabar Istimewa', ''));
        $this->assertSame('Judul Artikel — Kabar', SeoSitus::gabungJudul('Judul Artikel', 'Kabar'));
    }

    // ------------------------------------------------ M1: basis() hanya satu SELECT

    /**
     * `SeoSitus::url()` dipanggil ~10x per render head dan ~2000x per crawl sitemap;
     * tanpa memo tiap panggilan membayar satu SELECT `site_url`. Angka "sebelum"
     * diambil dari `hitungBasis()` (jalur tanpa memo) lewat refleksi.
     */
    public function test_basis_url_hanya_membaca_database_sekali(): void
    {
        PengaturanSitus::simpan('site_url', 'https://memo-uji.example.test', 'umum');

        $tanpaMemo = new \ReflectionMethod(TautanPublik::class, 'hitungBasis');
        $tanpaMemo->setAccessible(true);

        DB::enableQueryLog();

        TautanPublik::lupaBasis();
        DB::flushQueryLog();
        for ($i = 0; $i < 10; $i++) {
            $tanpaMemo->invoke(null);
        }
        $selectTanpaMemo = count(DB::getQueryLog());

        TautanPublik::lupaBasis();
        DB::flushQueryLog();
        for ($i = 0; $i < 10; $i++) {
            TautanPublik::basis();
            SeoSitus::url('/berita-uji-'.$i);
        }
        $selectDenganMemo = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(10, $selectTanpaMemo, 'Jalur tanpa memo seharusnya 1 SELECT per panggilan.');
        $this->assertLessThanOrEqual(1, $selectDenganMemo, '20 panggilan basis()/url() membaca '.$selectDenganMemo.' SELECT — memo M1 tidak efektif.');
        $this->assertSame('https://memo-uji.example.test', TautanPublik::basis());

        // Memo harus dibuang saat `site_url` disimpan ulang.
        PengaturanSitus::simpan('site_url', 'https://ganti-uji.example.test', 'umum');
        $this->assertSame('https://ganti-uji.example.test', TautanPublik::basis());
    }

    // --------------------------------------------- M3 + M4: tulis-baca & cache-buster

    /**
     * Memo request-scope harus ikut nilai pasca-simpan (M3), dan cache-buster ikon
     * harus diturunkan dari data (stempel + path) supaya pergantian path lewat
     * import/seed/profil penyimpanan juga mengubah URL (M4).
     */
    public function test_nilai_paska_tulis_segera_terbaca_dan_cache_buster_ikut_path(): void
    {
        // M3: nilai lama terbaca lebih dulu supaya memo terbentuk.
        SeoSitus::namaSitus();
        SeoSitus::versiIkon();

        PengaturanSitus::simpan('nama_situs', 'Nama Pasca Tulis', 'umum');
        $this->assertSame('Nama Pasca Tulis', SeoSitus::namaSitus(), 'Read-after-write gagal: memo pengaturan tidak disegarkan.');
        $this->assertStringContainsString('Nama Pasca Tulis', SeoSitus::labelFeed());

        // Kunci dikosongkan => memo dibuang, default kembali berlaku.
        PengaturanSitus::simpan('nama_situs', null, 'umum');
        $this->assertNotSame('Nama Pasca Tulis', SeoSitus::namaSitus(), 'Kunci kosong seharusnya kembali ke default.');

        // M4: stempel sengaja dipaksa tetap; hanya path aset yang berubah.
        PengaturanSitus::simpan(SeoSitus::KUNCI_FAVICON_UPDATE, '20200101T000000Z', SeoSitus::KELOMPOK_BRANDING);
        PengaturanSitus::simpan(SeoSitus::KUNCI_FAVICON, 'pengaturan/lama.png', SeoSitus::KELOMPOK_BRANDING);
        $versiLama = SeoSitus::versiIkon();
        $urlLama = SeoSitus::faviconUrl();

        PengaturanSitus::simpan(SeoSitus::KUNCI_FAVICON, 'pengaturan/baru.png', SeoSitus::KELOMPOK_BRANDING);
        $versiBaru = SeoSitus::versiIkon();

        $this->assertSame('20200101T000000Z', PengaturanSitus::ambil(SeoSitus::KUNCI_FAVICON_UPDATE), 'Stempel harus tetap agar tes ini hanya menggerakkan path.');
        $this->assertNotSame($versiLama, $versiBaru, 'Cache-buster tidak berubah padahal path ikon berganti.');
        $this->assertNotSame($urlLama, SeoSitus::faviconUrl(), 'URL ikon harus ikut berubah saat path berganti.');
        $this->assertStringContainsString('v='.$versiBaru, SeoSitus::faviconUrl());
        $this->assertStringContainsString('v='.$versiBaru, SeoSitus::iconUrl('size512'));

        // site_url pasca-simpan langsung dipakai (memo basis dibuang).
        PengaturanSitus::simpan('site_url', 'https://pasca-tulis.example.test', 'umum');
        $this->assertSame('https://pasca-tulis.example.test', TautanPublik::basis());
        $this->assertStringStartsWith('https://pasca-tulis.example.test', SeoSitus::url('/berita'));
    }

    // ------------------------ P0-2: gambar konten lewat rute stream, nol kredensial

    /**
     * Path disk privat tidak boleh lagi memakai signed URL 7 hari: tanda tangan
     * S3 memuat `X-Amz-Credential` (Access Key ID asli) dan tercetak di og:image,
     * `<link rel="preload">`, JSON-LD, `<enclosure>` RSS, `window.PORTAL_DATA`,
     * dan respons API publik.
     */
    public function test_gambar_artikel_dilayani_rute_stream_tanpa_kredensial(): void
    {
        $this->fakeSemuaDisk();
        config(['filesystems.default' => 'minio']);

        $jpeg = $this->citraUji('jpeg', 640, 360);
        Storage::disk('minio')->put('berita/uji-stream.jpg', $jpeg);

        $berita = $this->artikelUji(['gambar_utama' => 'berita/uji-stream.jpg']);

        $url = $berita->gambar_url;
        $this->assertStringContainsString('/gambar/berita/'.$berita->slug, $url, 'Accessors tidak menunjuk rute stream.');
        $this->assertStringContainsString('?v=', $url, 'Cache-buster `?v=` hilang dari URL gambar.');
        $this->assertStringNotContainsString('X-Amz', $url, 'URL gambar masih signed.');
        $this->assertStringNotContainsString('unsplash', $url, 'Artikel bergambar jatuh ke fallback bawaan.');

        $respon = $this->get('/gambar/berita/'.$berita->slug)->assertOk();
        $this->assertSame('image/jpeg', $respon->headers->get('Content-Type'));
        $this->assertSame($jpeg, $respon->getContent(), 'Berkas yang dikirim bukan isi aslinya.');

        $cache = (string) $respon->headers->get('Cache-Control');
        $this->assertStringContainsString('max-age=86400', $cache, 'Gambar konten harus ter-cache 1 hari: '.$cache);
        $this->assertStringContainsString('public', $cache);
        $this->assertStringNotContainsString('immutable', $cache, 'Path gambar bisa diganti: `immutable` salah.');
        $this->assertSame('nosniff', $respon->headers->get('X-Content-Type-Options'));
        $this->assertSame((string) strlen($jpeg), $respon->headers->get('Content-Length'));
        $this->assertNull($respon->headers->get('Set-Cookie'), 'Rute gambar tidak boleh memulai session.');

        // Permukaan publik: nol kredensial di head maupun body.
        foreach (['/', '/berita', '/berita/'.$berita->slug, '/galeri', '/feed'] as $permukaan) {
            $isi = $this->get($permukaan)->assertOk()->getContent();
            $this->assertStringNotContainsString('X-Amz', $isi, $permukaan.' masih memuat signed URL.');
        }

        // `<enclosure> length` harus byte sungguhan, bukan 0.
        $feed = $this->get('/feed')->assertOk()->getContent();
        $this->assertStringContainsString('length="'.strlen($jpeg).'"', $feed, 'Enclosure tidak memuat ukuran berkas sebenarnya.');
        $this->assertStringNotContainsString('length="0"', $feed, 'Enclosure masih memakai panjang bohong 0.');
    }

    /** Galeri di dalam artikel dan foto Galeri Dokumentasi: pola yang sama. */
    public function test_galeri_artikel_dan_foto_dilayani_rute_stream(): void
    {
        $this->fakeSemuaDisk();
        config(['filesystems.default' => 'minio']);

        Storage::disk('minio')->put('berita/foto-a.jpg', $this->citraUji('jpeg', 400, 300));
        Storage::disk('minio')->put('galeri/foto/b.webp', $this->citraUji('webp', 300, 300));

        $berita = $this->artikelUji(['gambar_utama' => 'berita/foto-a.jpg']);

        $galeri = BeritaGaleri::create([
            'berita_id' => $berita->id,
            'path' => 'berita/foto-a.jpg',
            'keterangan' => 'Foto uji',
            'urutan' => 1,
        ]);

        $this->assertStringContainsString('/gambar/berita-galeri/'.$galeri->id, $galeri->url, 'URL galeri artikel bukan rute stream.');
        $this->assertStringNotContainsString('X-Amz', $galeri->url);
        $this->get('/gambar/berita-galeri/'.$galeri->id)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $album = GaleriAlbum::create([
            'judul_album' => 'Album Uji '.Str::random(4),
            'slug' => 'album-uji-'.Str::lower(Str::random(8)),
            'status_tampil' => true,
        ]);

        $foto = GaleriFoto::create([
            'album_id' => $album->id,
            'judul_foto' => 'Foto Uji',
            'gambar_url' => 'galeri/foto/b.webp',
            'urutan' => 1,
        ]);

        $this->assertStringContainsString('/gambar/foto/'.$foto->id, $foto->foto_url, 'URL foto galeri bukan rute stream.');
        $this->assertStringNotContainsString('X-Amz', $foto->foto_url);
        $this->get('/gambar/foto/'.$foto->id)->assertOk()->assertHeader('Content-Type', 'image/webp');

        // Album yang disembunyikan tidak boleh ikut terlayani.
        $album->update(['status_tampil' => false]);
        $ini = BeritaGaleri::create([
            'berita_id' => $berita->id,
            'path' => 'berita/foto-a.jpg',
            'urutan' => 2,
        ]);
        $tersembunyi = GaleriFoto::create([
            'album_id' => $album->id,
            'judul_foto' => 'Foto Tersembunyi',
            'gambar_url' => 'galeri/foto/b.webp',
            'urutan' => 1,
        ]);
        $this->get('/gambar/foto/'.$tersembunyi->id)->assertNotFound();
        $this->get('/gambar/berita-galeri/'.$ini->id)->assertOk();

        // Artikel draft: fotonya tidak dialirkan ke publik.
        $draf = $this->artikelUji(['gambar_utama' => 'berita/foto-a.jpg', 'status_publikasi' => 'draft']);
        $fotoDraf = BeritaGaleri::create(['berita_id' => $draf->id, 'path' => 'berita/foto-a.jpg', 'urutan' => 1]);
        $this->get('/gambar/berita-galeri/'.$fotoDraf->id)->assertNotFound();
    }

    /** Slug tak dikenal, berkas hilang, non-raster, dan traversal = 404 (bukan 500). */
    public function test_rute_gambar_konten_gagal_dengan_404_bukan_500(): void
    {
        $this->fakeSemuaDisk();
        config(['filesystems.default' => 'minio']);

        $this->get('/gambar/berita/artikel-yang-tidak-ada')->assertNotFound();
        $this->get('/gambar/foto/00000000-0000-0000-0000-000000000000')->assertNotFound();
        $this->get('/gambar/berita-galeri/00000000-0000-0000-0000-000000000000')->assertNotFound();

        $hilang = $this->artikelUji(['gambar_utama' => 'berita/tidak-diunggah.jpg']);
        $ini = $this->get('/gambar/berita/'.$hilang->slug);
        $ini->assertNotFound();
        $this->assertStringNotContainsString('X-Amz', $ini->getContent());

        // SVG tidak dialirkan searah (vektor XSS same-origin), walau berekstensi .jpg.
        Storage::disk('minio')->put('berita/svg-jahat.jpg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>');
        $svg = $this->artikelUji(['gambar_utama' => 'berita/svg-jahat.jpg']);
        $this->get('/gambar/berita/'.$svg->slug)->assertNotFound();

        Storage::disk('minio')->put('berita/murni.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $svgEkst = $this->artikelUji(['gambar_utama' => 'berita/murni.svg']);
        $this->get('/gambar/berita/'.$svgEkst->slug)->assertNotFound();

        // Kolom berisi traversal tidak pernah keluar dari root disk.
        $lolos = $this->artikelUji(['gambar_utama' => '../../etc/passwd']);
        $this->get('/gambar/berita/'.$lolos->slug)->assertNotFound();
    }

    /** Gambar CDN eksternal tetap utuh; kolom kosong tetap ke fallback bawaan. */
    public function test_gambar_eksternal_dan_kosong_tidak_diubah_rute_stream(): void
    {
        $cdn = 'https://cdn.example.test/foto-berita-'.Str::lower(Str::random(6)).'.jpg';
        $berita = $this->artikelUji(['gambar_utama' => $cdn]);
        $this->assertSame($cdn, $berita->gambar_url, 'Gambar eksternal ikut ditulis ulang.');

        $kosong = $this->artikelUji(['gambar_utama' => '']);
        $this->assertSame(Berita::GAMBAR_BAWAAN, $kosong->gambar_url, 'Artikel tanpa gambar kehilangan fallback bawaan.');

        $feed = $this->get('/feed')->assertOk()->getContent();
        $this->assertStringContainsString('url="'.$cdn.'"', $feed, 'Enclosure kehilangan gambar eksternal.');
        $this->assertStringNotContainsString('length="0"', $feed);

        // AsetMedia::ukuran() hanya untuk path disk, dan null (bukan 0) bila tak diketahui.
        $this->assertNull(\App\Support\AsetMedia::ukuran($cdn));
        $this->assertNull(\App\Support\AsetMedia::ukuran(''));
        $this->assertNull(\App\Support\AsetMedia::ukuran('../../etc/passwd'));
        $this->assertSame('20261129073015', \App\Support\AsetMedia::versi('2026-11-29 07:30:15'));
        $this->assertSame('0', \App\Support\AsetMedia::versi(null));
    }

    // ------------------------------------------------- 0a: gate pratinjau backend

    /**
     * Rute `/gambar/...` sengaja TANPA session (crawler + shared cache), jadi tidak
     * bisa mengenali editor: tanpa StartSession identitas hanya bisa resolve lewat
     * recaller cookie "remember me". Karena itu aset yang belum layak publik
     * dialirkan lewat rute backend `admin.gambar.pratinjau` yang dijaga `auth` +
     * `peran:super-admin,editor-berita` — sama seperti halaman yang menampilkannya —
     * sementara postur publik (404 untuk anonim) tidak berubah sedikit pun.
     */
    public function test_gambar_belum_terbit_hanya_dipratinjau_oleh_peran_backend(): void
    {
        $this->fakeSemuaDisk();
        config(['filesystems.default' => 'minio']);

        $jpeg = $this->citraUji('jpeg', 320, 200);
        Storage::disk('minio')->put('berita/pratinjau.jpg', $jpeg);

        $draf = $this->artikelUji(['gambar_utama' => 'berita/pratinjau.jpg', 'status_publikasi' => 'draft']);
        $arsip = $this->artikelUji(['gambar_utama' => 'berita/pratinjau.jpg', 'status_publikasi' => 'archived']);
        $terbit = $this->artikelUji(['gambar_utama' => 'berita/pratinjau.jpg']);

        // Accessor memilih rute sesuai kelayakan publik.
        foreach ([$draf, $arsip] as $belum) {
            $this->assertStringContainsString(
                '/admin/gambar/berita/'.$belum->slug,
                $belum->gambar_url,
                'Artikel '.$belum->status_publikasi.' tidak diarahkan ke rute pratinjau.'
            );
            $this->assertStringNotContainsString('X-Amz', $belum->gambar_url, 'URL pratinjau ikut signed.');
        }
        $this->assertStringNotContainsString('/admin/', $terbit->gambar_url, 'Gambar artikel terbit pindah ke rute backend.');

        // Anonim: persis seperti sebelum item 0a.
        $this->get('/gambar/berita/'.$draf->slug)->assertNotFound();
        $this->get('/gambar/berita/'.$arsip->slug)->assertNotFound();
        $this->get('/gambar/berita/'.$terbit->slug)->assertOk();

        // Tamu pada rute pratinjau: diarahkan ke login, bukan dilayani.
        $this->get('/admin/gambar/berita/'.$draf->slug)->assertRedirect(route('login'));

        // Editor dan super admin mendapat byte yang sama seperti rute publik.
        foreach ([$this->editorUji(), $this->adminSuper()] as $pengguna) {
            $respon = $this->actingAs($pengguna)->get('/admin/gambar/berita/'.$draf->slug)->assertOk();
            $this->assertSame($jpeg, $respon->getContent(), 'Peran '.$pengguna->peran?->slug.' tidak menerima isi gambarnya.');
            $this->assertSame('image/jpeg', $respon->headers->get('Content-Type'));
            // Symfony menata ulang urutan direktif Cache-Control saat prepare().
            $cache = (string) $respon->headers->get('Cache-Control');
            $this->assertStringContainsString('private', $cache, 'Pratinjau boleh ter-cache bersama: '.$cache);
            $this->assertStringNotContainsString('public', $cache, 'Pratinjau ditandai cache publik: '.$cache);
            $this->assertStringContainsString('max-age=3600', $cache);
            $this->assertSame('nosniff', $respon->headers->get('X-Content-Type-Options'));
            $this->assertSame((string) strlen($jpeg), $respon->headers->get('Content-Length'));
            $this->assertStringNotContainsString('X-Amz', $respon->getContent());
        }

        // Peran lain: guard peran tetap berbicara walau sudah login.
        $tanpaHak = $this->penggunaTanpaHakBerita();
        $this->actingAs($tanpaHak)->get('/admin/gambar/berita/'.$draf->slug)->assertForbidden();

        // White-list `jenis`: berkas unduhan tidak pernah ikut terlayani.
        $this->actingAs($this->adminSuper())->get('/admin/gambar/unduhan/1')->assertNotFound();
    }

    /** Pola yang sama untuk galeri dalam artikel (induk belum terbit) dan album tersembunyi. */
    public function test_pratinjau_backend_mengikuti_pola_galeri_artikel_dan_album_tersembunyi(): void
    {
        $this->fakeSemuaDisk();
        config(['filesystems.default' => 'minio']);

        Storage::disk('minio')->put('berita/galeri-draf.jpg', $this->citraUji('jpeg', 300, 200));
        Storage::disk('minio')->put('galeri/foto/album-sembunyi.webp', $this->citraUji('webp', 300, 300));

        $editor = $this->editorUji();

        $draf = $this->artikelUji(['status_publikasi' => 'draft', 'gambar_utama' => 'berita/galeri-draf.jpg']);
        $galeri = BeritaGaleri::create([
            'berita_id' => $draf->id,
            'path' => 'berita/galeri-draf.jpg',
            'keterangan' => 'Foto uji pratinjau',
            'urutan' => 1,
        ]);

        $galeri->load('berita');
        $this->assertStringContainsString('/admin/gambar/berita-galeri/'.$galeri->id, $galeri->url, 'Galeri artikel draft tidak diarahkan ke pratinjau.');
        $this->assertStringNotContainsString('X-Amz', $galeri->url);

        $album = GaleriAlbum::create([
            'judul_album' => 'Album Sembunyi '.Str::random(4),
            'slug' => 'album-sembunyi-'.Str::lower(Str::random(8)),
            'status_tampil' => false,
        ]);
        $foto = GaleriFoto::create([
            'album_id' => $album->id,
            'judul_foto' => 'Foto Sembunyi',
            'gambar_url' => 'galeri/foto/album-sembunyi.webp',
            'urutan' => 1,
        ]);

        $foto->load('album');
        $this->assertStringContainsString('/admin/gambar/foto/'.$foto->id, $foto->foto_url, 'Foto album tersembunyi tidak diarahkan ke pratinjau.');
        $this->assertStringNotContainsString('X-Amz', $foto->foto_url);

        // Anonim: keduanya tetap tertutup (semua request tanpa login di sini).
        $this->get('/gambar/berita-galeri/'.$galeri->id)->assertNotFound();
        $this->get('/gambar/foto/'.$foto->id)->assertNotFound();

        // Editor: rute pratinjau backend melayani keduanya.
        $this->actingAs($editor)->get('/admin/gambar/berita-galeri/'.$galeri->id)
            ->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($editor)->get('/admin/gambar/foto/'.$foto->id)
            ->assertOk()->assertHeader('Content-Type', 'image/webp');

        // Album ditampilkan lagi => publik terbuka, URL tidak lagi lewat backend.
        $album->update(['status_tampil' => true]);
        $foto->unsetRelation('album')->load('album');
        $this->assertStringNotContainsString('/admin/', $foto->foto_url, 'Foto album tampil ikut dikunci di rute backend.');
        $this->jadiAnonim();
        $this->get('/gambar/foto/'.$foto->id)->assertOk();

        // Status induk tidak selalu ikut termuat/diketahui: pakai rute publik,
        // supaya gambar portal tidak pernah hilang untuk pembaca.
        $polos = BeritaGaleri::find($galeri->id);
        $this->assertFalse($polos->relationLoaded('berita'));
        $this->assertStringNotContainsString('/admin/', $polos->url, 'URL galeri berubah walau status induk tidak diketahui.');
    }

    // ------------------------------------------------------------------ 0b: noise log

    /** Default tanpa kredensial tidak pernah dicoba; konten cukup aktif + fallback sah. */
    public function test_disk_tanpa_kredensial_dilewati_sebelum_dicoba(): void
    {
        $this->fakeSemuaDisk();

        $tanpaKunci = 'tanpa-kunci-'.Str::lower(Str::random(6));
        config([
            'filesystems.default' => $tanpaKunci,
            'filesystems.disks.'.$tanpaKunci => ['driver' => 's3', 'key' => '', 'secret' => '', 'bucket' => '', 'region' => 'us-east-1'],
        ]);

        $this->assertFalse(AsetMedia::diskSiap($tanpaKunci), 'Disk S3 tanpa kredensial dianggap siap.');
        $this->assertSame(['public', 'local'], AsetMedia::diskKandidat(true), 'Penelusuran gambar konten tidak dibatasi.');

        // Aset branding (R-4) tetap menelusuri disk siap lainnya, tanpa disk mati.
        $branding = AsetMedia::diskKandidat(false);
        $this->assertNotContains($tanpaKunci, $branding);
        $this->assertContains('public', $branding);
        $this->assertContains('minio', $branding);

        // Permintaan nyata: berkas hanya ada di fallback `public`, tetap terlayani.
        $jpeg = $this->citraUji('jpeg', 240, 160);
        Storage::disk('public')->put('berita/hanya-fallback.jpg', $jpeg);
        $berita = $this->artikelUji(['gambar_utama' => 'berita/hanya-fallback.jpg']);

        $respon = $this->get('/gambar/berita/'.$berita->slug)->assertOk();
        $this->assertSame($jpeg, $respon->getContent(), 'Fallback disk `public` tidak dipakai.');
        $this->assertNull($respon->headers->get('Set-Cookie'));
    }

    /** Kegagalan baca = SATU baris `info` per path (bukan per disk, bukan per panggilan). */
    public function test_kegagalan_baca_aset_dicatat_sekali_saja(): void
    {
        $refused = [
            'driver' => 's3', 'key' => 'AKUJI', 'secret' => 'RAHASIAUJI', 'region' => 'us-east-1',
            'bucket' => 'ember', 'endpoint' => 'http://127.0.0.1:9', 'use_path_style_endpoint' => true, 'throw' => true,
        ];
        config([
            'filesystems.default' => 'uji-mati-a',
            'filesystems.disks' => ['uji-mati-a' => $refused, 'uji-mati-b' => $refused],
        ]);

        $path = 'berita/yang-tidak-ada-'.Str::lower(Str::random(8)).'.jpg';

        $this->assertSame(['uji-mati-a', 'uji-mati-b'], AsetMedia::diskKandidat(false), 'Disk S3 ber-kredensial seharusnya dicoba.');

        $pesan = [];
        Log::shouldReceive('info')->zeroOrMoreTimes()->andReturnUsing(function ($isi) use (&$pesan) {
            $pesan[] = (string) $isi;
        });
        Log::shouldReceive('warning')->never();
        Log::shouldReceive('error')->never();

        $this->assertNull(AsetMedia::baca($path));
        $this->assertNull(AsetMedia::baca($path));
        $this->assertNull(AsetMedia::baca($path, true));

        $this->assertCount(1, $pesan, 'Satu path yang hilang menghasilkan '.count($pesan).' baris log.');
        $this->assertStringContainsString('uji-mati-a', $pesan[0]);
        $this->assertStringContainsString('uji-mati-b', $pesan[0], 'Semua disk yang gagal tidak digabung dalam satu baris.');
        $this->assertStringContainsString($path, $pesan[0]);
    }

    /**
     * Titik tanpa `onerror` (berita-kelola.blade.php:1086): modal pratinjau cepat.
     * Rantainya ditutup penuh — URL yang benar-benar tercetak di <img src> dipanggil
     * balik lewat HTTP sebagai editor, bukan hanya dibandingkan dengan accessor.
     */
    public function test_modal_pratinjau_kelola_menayangkan_gambar_draft(): void
    {
        $this->fakeSemuaDisk();
        config(['filesystems.default' => 'minio']);

        $jpeg = $this->citraUji('jpeg', 300, 200);
        Storage::disk('minio')->put('berita/modal.jpg', $jpeg);

        $draf = $this->artikelUji(['gambar_utama' => 'berita/modal.jpg', 'status_publikasi' => 'draft']);

        $html = Livewire::test(BeritaKelola::class)
            ->call('bukaModalPratinjau', $draf->id)
            ->assertSee('/admin/gambar/berita/'.$draf->slug, false)
            ->html();

        $this->assertSame(1, preg_match('~<img\s+src="([^"]*?/admin/gambar/berita/'.preg_quote($draf->slug, '~').'[^"]*)"~', $html, $sumber), 'Modal tidak mencetak URL pratinjau ke <img src>.');

        // Anonim tetap tidak bisa membuka apa yang tercetak di modal itu.
        $this->get('/gambar/berita/'.$draf->slug)->assertNotFound();

        $respon = $this->actingAs($this->editorUji())->get($sumber[1])->assertOk();
        $this->assertSame('image/jpeg', $respon->headers->get('Content-Type'));
        $this->assertSame($jpeg, $respon->getContent(), 'Gambar yang dimuat modal bukan berkasnya.');
        $this->assertStringNotContainsString('X-Amz', $html, 'HTML modal memuat signed URL.');
    }

    // ------------------------------------------------------------------ P0-2 util

    /**
     * `actingAs()` menempel di instance aplikasi yang dipakai request berikutnya,
     * jadi pemeriksaan anonim setelahnya harus melepas guard lebih dulu.
     */
    private function jadiAnonim(): void
    {
        \Illuminate\Support\Facades\Auth::guard('web')->logout();
        $this->app['auth']->forgetGuards();
    }

    /** Akun editor (peran `editor-berita`) untuk menguji guard rute pratinjau. */
    private function editorUji(): Pengguna
    {
        $peran = Peran::firstOrCreate(
            ['slug' => 'editor-berita'],
            ['nama_peran' => 'Editor Konten', 'deskripsi' => 'Uji gate pratinjau', 'hak_akses' => ['berita', 'galeri', 'unduhan', 'iklan']]
        );

        return Pengguna::create([
            'peran_id' => $peran->id,
            'nama_lengkap' => 'Editor Pratinjau '.Str::random(4),
            'email' => 'editor-pratinjau-'.Str::lower(Str::random(8)).'@starterkit.test',
            'kata_sandi' => bcrypt('password'),
            'status_aktif' => true,
        ]);
    }

    /** Peran tanpa modul `berita`: login saja tidak cukup untuk membuka pratinjau. */
    private function penggunaTanpaHakBerita(): Pengguna
    {
        $peran = Peran::create([
            'slug' => 'tanpa-berita-'.Str::lower(Str::random(6)),
            'nama_peran' => 'Tanpa Hak Berita',
            'deskripsi' => 'Uji guard peran rute pratinjau',
            'hak_akses' => ['pengguna'],
        ]);

        return Pengguna::create([
            'peran_id' => $peran->id,
            'nama_lengkap' => 'Tanpa Hak '.Str::random(4),
            'email' => 'tanpa-hak-'.Str::lower(Str::random(8)).'@starterkit.test',
            'kata_sandi' => bcrypt('password'),
            'status_aktif' => true,
        ]);
    }

    /** Semua disk dibungkus fake: tes tidak pernah keluar ke MinIO/S3 sungguhan. */
    private function fakeSemuaDisk(): void
    {
        foreach (array_keys((array) config('filesystems.disks', [])) as $disk) {
            Storage::fake($disk);
        }
    }

    private function citraUji(string $format, int $lebar, int $tinggi): string
    {
        $kanvas = (new ImageManager(new Driver))->create($lebar, $tinggi)->fill('#0B3B24');

        return (string) match ($format) {
            'jpeg' => $kanvas->toJpeg(70),
            'webp' => $kanvas->toWebp(70),
            default => $kanvas->toPng(),
        };
    }

    private function kategoriUji(): KategoriBerita
    {
        return KategoriBerita::first() ?? KategoriBerita::create([
            'nama_kategori' => 'Kategori Stream '.Str::random(4),
            'slug' => 'kategori-stream-'.Str::lower(Str::random(8)),
        ]);
    }

    /** Artikel terbit minimal untuk menguji accessor + rute gambar. */
    private function artikelUji(array $atribut = []): Berita
    {
        static $nomor = 0;
        $nomor++;

        return Berita::create(array_merge([
            'kategori_id' => $this->kategoriUji()->id,
            'penulis_id' => $this->adminSuper()->id,
            'judul' => 'Artikel Stream '.$nomor.' '.Str::random(4),
            'slug' => 'artikel-stream-'.$nomor.'-'.Str::lower(Str::random(8)),
            'ringkasan' => 'Ringkasan uji rute stream gambar.',
            'isi_konten' => '<p>Isi uji rute stream gambar.</p>',
            'gambar_utama' => '',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now()->addMinutes(30 + $nomor),
            'jumlah_dilihat' => 0,
        ], $atribut));
    }
}
