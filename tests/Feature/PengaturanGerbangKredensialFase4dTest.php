<?php

namespace Tests\Feature;

use App\Http\Middleware\CekPeran;
use App\Http\Middleware\TampilkanLandingHalaman;
use App\Livewire\Backend\Pengaturan\PengaturanKelola;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Models\Core\Peran;
use App\Support\PenyimpananSitus;
use App\Support\SeoSitus;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;
use Livewire\Mechanisms\PersistentMiddleware\PersistentMiddleware;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Fase 4d — pengunci perbaikan temuan acceptance.
 *
 * P1a: endpoint Livewire tidak berada di bawah `peran:super-admin` dari rute
 *      halaman — Livewire hanya menjalankan ulang "persistent middleware" (auth),
 *      bukan middleware peran — jadi replay snapshot oleh peran lain bisa
 *      menjalankan aksi panel. Guard kini hidup DI DALAM komponen (hook `boot`)
 *      dan dibuktikan lewat HTTP.
 * P1b: properti Livewire dikirim sebagai snapshot, jadi kredensial yang dimuat
 *      mount() ikut terbang ke klien. Kredensial jadi write-only + chip tersamar.
 * P2:  `seo_indexing = 0` harus berlaku juga pada landing HTML kustom.
 * P3:  menyimpan panel tidak boleh memindahkan kelompok `tema_layout_admin`.
 */
class PengaturanGerbangKredensialFase4dTest extends TestCase
{
    /** Nilai plaintext yang tidak boleh muncul di permukaan mana pun. */
    private const SENTINEL = [
        'evolution_api_key' => 'EVO-PLAINTEXT-UJI-9f3a',
        'openrouter_api_key' => 'sk-or-PLAINTEXT-UJI-7c11',
        'storage_key' => 'AKIAPPLAINTEXTUJI01',
        'storage_secret' => 'SecretPLAINTEXTUJI02',
        'analytics_ga4_id' => 'GPLAINTEXTUJI03',
    ];

    /** Nilai "bawaan .env" pada disk uji — sengaja beda dari nilai DB. */
    private const DARI_CONFIG = [
        'key' => 'AKIAENVFALLBACK99',
        'secret' => 'SecretEnvFallback98',
    ];

    private Pengguna $admin;

    private Pengguna $editor;

    /** @var array<string, mixed> */
    private array $configAwal = [];

    /** @var array<string, mixed> */
    private array $layananAwal = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Memo helper hidup sepanjang proses PHP, bukan per request/rollback.
        SeoSitus::lupaCache();

        $this->configAwal = (array) config('filesystems', []);
        $this->layananAwal = (array) config('services', []);

        // Uji tidak boleh bergantung pada isi .env perangkat: putuskan fallback config
        // supaya flag "tersimpan" hanya mencerminkan baris DB.
        config([
            'services.evolution.api_key' => '',
            'services.openrouter.key' => '',
        ]);

        $this->admin = $this->penggunaPeran('super-admin');
        $this->editor = $this->penggunaPeran('editor-berita');

        $this->tempelKredensialUji();
    }

    protected function tearDown(): void
    {
        config([
            'filesystems' => $this->configAwal,
            'services' => $this->layananAwal,
        ]);
        PenyimpananSitus::segarkan();
        SeoSitus::lupaCache();

        parent::tearDown();
    }

    private function penggunaPeran(string $slug): Pengguna
    {
        $peran = Peran::query()->where('slug', $slug)->firstOrFail();

        return Pengguna::create([
            'peran_id' => $peran->id,
            'nama_lengkap' => Str::title(str_replace('-', ' ', $slug)).' Uji 4d',
            'email' => $slug.'-uji-4d-'.Str::random(8).'@example.test',
            'kata_sandi' => bcrypt('password'),
            'status_aktif' => true,
        ]);
    }

    /**
     * Pasang kredensial plaintext pada lima kunci lewat jalur produksi, plus satu
     * disk S3 tiruan (config meniru .env, DB meniru overlay) supaya panel
     * penyimpanan punya nilai efektif tanpa menyentuh MinIO sungguhan.
     */
    private function tempelKredensialUji(): void
    {
        config([
            'filesystems.disks.uji-s3' => [
                'driver' => 's3',
                'key' => self::DARI_CONFIG['key'],
                'secret' => self::DARI_CONFIG['secret'],
                'region' => 'us-east-1',
                'bucket' => 'kormi-uji',
                'endpoint' => 'https://s3-uji.example.test',
                'url' => 'https://cdn-uji.example.test',
                'use_path_style_endpoint' => true,
                'visibility' => 'private',
            ],
        ]);

        PengaturanSitus::simpan('storage_disk_aktif', 'uji-s3', PenyimpananSitus::KELOMPOK);

        foreach (self::SENTINEL as $kunci => $nilai) {
            PengaturanSitus::simpan($kunci, $nilai, PengaturanKelola::KREDENSIAL[$kunci]['kelompok']);
        }

        PenyimpananSitus::segarkan();
        SeoSitus::lupaCache();
    }

    // ------------------------------------------------- P1a: gerbang peran aksi

    public function test_panel_ditolak_untuk_peran_non_super_admin(): void
    {
        // Rute halaman (peran:super-admin) — tetap 403 seperti sebelumnya.
        $this->actingAs($this->editor)->get('/admin/pengaturan')->assertForbidden();

        // Render komponen dengan SELURUH middleware rute dimatikan: guard DI DALAM
        // komponen yang harus menghentikan render, bukan hanya rute.
        $respon = $this->actingAs($this->editor)
            ->withoutMiddleware([CekPeran::class, Authenticate::class])
            ->get('/admin/pengaturan');

        $this->assertSame(403, $respon->getStatusCode(), 'Panel pengaturan bisa dirender peran non-super-admin.');
        // Tidak ada komponen yang ter-render => tidak ada snapshot di keluaran.
        $this->assertStringNotContainsString('wire:snapshot', (string) $respon->getContent());

        // Pemanggil anonim pada jalur yang sama juga ditolak.
        $this->app['auth']->forgetGuards();

        $responAnonim = $this->withoutMiddleware([CekPeran::class, Authenticate::class])->get('/admin/pengaturan');

        $this->assertSame(403, $responAnonim->getStatusCode(), 'Panel pengaturan bisa dirender pemanggil anonim.');
    }

    public function test_replay_snapshot_oleh_peran_lain_ditolak_untuk_semua_aksi(): void
    {
        // Persis skenario acceptance: snapshot diambil dari halaman super admin,
        // lalu direplay ke endpoint Livewire sebagai editor.
        $snapshot = $this->snapshotPanel($this->admin);

        $aksi = [
            ['method' => 'simpan', 'params' => []],
            ['method' => 'setTab', 'params' => ['penyimpanan']],
            ['method' => 'gantiTemplate', 'params' => ['wa-pesan']],
            ['method' => 'hapusKredensial', 'params' => ['evolution_api_key']],
            ['method' => 'ujiKoneksiStorage', 'params' => []],
            ['method' => 'sinkronkanWebhook', 'params' => []],
            ['method' => 'disconnectWa', 'params' => []],
            ['method' => 'muatDaftarModelAi', 'params' => []],
            ['method' => 'buatInstanceWa', 'params' => []],
            ['method' => 'kirimPesanTest', 'params' => []],
        ];

        $namaSebelum = PengaturanSitus::ambil('nama_situs');
        $stempelSebelum = (string) PengaturanSitus::query()
            ->where('kunci_pengaturan', 'nama_situs')
            ->value('diperbarui_pada');
        $kredensialSebelum = $this->kredensialSekarang();

        $ini = $this->actingAs($this->editor);

        foreach ($aksi as $call) {
            $respon = $ini->withHeaders(['X-Livewire' => '1'])->postJson(
                EndpointResolver::updatePath(),
                $this->payloadLivewire($snapshot, $call)
            );

            $this->assertSame(
                403,
                $respon->getStatusCode(),
                'Aksi '.$call['method'].' berjalan untuk peran editor-berita.'
            );
        }

        // Tidak ada satu pun baris pengaturan yang bergerak.
        $this->assertSame($namaSebelum, PengaturanSitus::ambil('nama_situs'));
        $this->assertSame(
            $stempelSebelum,
            (string) PengaturanSitus::query()->where('kunci_pengaturan', 'nama_situs')->value('diperbarui_pada'),
            'Aksi yang ditolak tetap menyentuh baris pengaturan.'
        );
        $this->assertSame($kredensialSebelum, $this->kredensialSekarang());
    }

    public function test_replay_snapshot_tanpa_sesi_ditolak(): void
    {
        $snapshot = $this->snapshotPanel($this->admin);
        $kredensialSebelum = $this->kredensialSekarang();

        // actingAs() di atas meninggalkan user di guard; buang supaya benar-benar anonim.
        $this->app['auth']->forgetGuards();

        $respon = $this->withHeaders(['X-Livewire' => '1'])->postJson(
            EndpointResolver::updatePath(),
            $this->payloadLivewire($snapshot, ['method' => 'simpan', 'params' => []])
        );

        // Livewire menjalankan ulang middleware `auth` dari rute halaman sebagai
        // "persistent middleware", jadi pemanggil anonim berhenti di 401 sebelum
        // mencapai guard komponen. Yang penting: tidak ada yang tersimpan.
        $this->assertContains($respon->getStatusCode(), [401, 403]);
        $this->assertStringNotContainsString('berhasil disimpan', (string) $respon->getContent());
        $this->assertSame($kredensialSebelum, $this->kredensialSekarang());
    }

    public function test_middleware_peran_memang_tidak_dijalankan_ulang_oleh_livewire(): void
    {
        // Akar masalah P1a: Livewire hanya menjalankan ulang middleware "persistent"
        // (auth & sejenisnya) pada endpoint update. Middleware peran alias `peran`
        // tidak termasuk, jadi gerbang rute halaman TIDAK melindungi aksi komponen.
        $persisten = app(PersistentMiddleware::class)->getPersistentMiddleware();

        $this->assertContains(Authenticate::class, $persisten);
        $this->assertNotContains(CekPeran::class, $persisten);
    }

    public function test_super_admin_masih_bisa_memakai_endpoint_livewire(): void
    {
        $snapshot = $this->snapshotPanel($this->admin);

        $respon = $this->actingAs($this->admin)
            ->withHeaders(['X-Livewire' => '1'])
            ->postJson(
                EndpointResolver::updatePath(),
                $this->payloadLivewire($snapshot, ['method' => 'setTab', 'params' => ['penyimpanan']])
            );

        $this->assertSame(200, $respon->getStatusCode(), 'Super admin ikut diblokir gerbang komponen.');
    }

    // ------------------------------------------------ P1b: kredensial ke klien

    public function test_properti_kredensial_kosong_saat_panel_dimuat(): void
    {
        $panel = Livewire::actingAs($this->admin)->test(PengaturanKelola::class);

        $panel->assertSet('evolution_api_key', '')
            ->assertSet('openrouter_api_key', '')
            ->assertSet('storage_key', '')
            ->assertSet('storage_secret', '')
            ->assertSet('analytics_ga4_id', '');

        // Yang dikirim ke klien hanya status ada/tidaknya + versi tersembunyi.
        foreach (['evolution_key', 'openrouter_key', 'storage_key', 'storage_secret', 'analytics_ga4'] as $grup) {
            $this->assertTrue(
                (bool) $panel->get($grup.'_tersimpan'),
                "Flag {$grup}_tersimpan tidak naik padahal kredensial ada."
            );
        }

        /** @var array<string, string> $topeng */
        $topeng = [
            'evolution_key_topeng' => (string) $panel->get('evolution_key_topeng'),
            'openrouter_key_topeng' => (string) $panel->get('openrouter_key_topeng'),
            'storage_key_topeng' => (string) $panel->get('storage_key_topeng'),
            'analytics_ga4_topeng' => (string) $panel->get('analytics_ga4_topeng'),
        ];

        foreach ($topeng as $properti => $nilai) {
            $this->assertNotSame('', $nilai, "{$properti} kosong padahal kredensial ada.");
            $this->assertStringContainsString('•', $nilai, "{$properti} tidak tersamar: {$nilai}");
        }

        $gabrung = implode('|', $topeng);

        foreach (self::SENTINEL as $kunci => $nilai) {
            $this->assertStringNotContainsString($nilai, $gabrung, "Status tersamar memuat plaintext {$kunci}.");
        }
    }

    public function test_kredensial_plaintext_tidak_keluar_di_html_dan_snapshot(): void
    {
        $html = $this->actingAs($this->admin)->get('/admin/pengaturan')->assertOk()->getContent();

        foreach (self::SENTINEL as $kunci => $nilai) {
            $this->assertSame(
                0,
                substr_count($html, $nilai),
                "Plaintext {$kunci} muncul di HTML panel (termasuk wire:snapshot)."
            );
        }

        $snapshot = $this->snapshotPanel($this->admin);
        $this->assertStringNotContainsString(self::SENTINEL['storage_key'], $snapshot);

        // Respons update (snapshot + efek HTML baru) juga harus bersih.
        $respon = $this->actingAs($this->admin)
            ->withHeaders(['X-Livewire' => '1'])
            ->postJson(
                EndpointResolver::updatePath(),
                $this->payloadLivewire($snapshot, ['method' => 'setTab', 'params' => ['penyimpanan']])
            );

        $this->assertSame(200, $respon->getStatusCode());

        foreach (self::SENTINEL as $kunci => $nilai) {
            $this->assertStringNotContainsString(
                $nilai,
                (string) $respon->getContent(),
                "Plaintext {$kunci} keluar pada respons Livewire update."
            );
        }
    }

    public function test_api_v1_pengaturan_masih_bocor_nol(): void
    {
        $respon = $this->getJson('/api/v1/pengaturan')->assertOk();

        // Kontrak amplop respons tidak berubah.
        $this->assertArrayHasKey('sukses', $respon->json());
        $this->assertArrayHasKey('pesan', $respon->json());
        $this->assertArrayHasKey('data', $respon->json());

        foreach (self::SENTINEL as $kunci => $nilai) {
            $respon->assertJsonMissingPath('data.'.$kunci);
            $this->assertStringNotContainsString($nilai, (string) $respon->getContent());
        }

        $data = (array) $respon->json('data');

        $this->assertNotEmpty($data, 'Payload API pengaturan kosong — kontrak berubah.');

        foreach (array_keys($data) as $kunci) {
            $kunci = (string) $kunci;

            foreach (['storage_', 'analytics_', 'seo_webmaster_', 'pwa_icon_'] as $imbuhan) {
                $this->assertFalse(
                    str_starts_with($kunci, $imbuhan),
                    "Kunci sensitif dengan imbuhan {$imbuhan} bocor ke API: {$kunci}"
                );
            }

            $this->assertDoesNotMatchRegularExpression(
                '/_(api_key|password|token|secret)$/',
                $kunci,
                'Kunci kredensial bocor ke API.'
            );
        }
    }

    public function test_kosong_pertahankan_dan_nilai_baru_menggantikan(): void
    {
        // Ketik nilai baru => menggantikan.
        Livewire::actingAs($this->admin)
            ->test(PengaturanKelola::class)
            ->set('evolution_api_key', 'EVO-GANTI-1122')
            ->set('storage_key', 'AKIAGANTI3344')
            ->set('storage_secret', 'SecretGanti5566')
            ->set('openrouter_api_key', 'sk-or-ganti7788')
            ->set('analytics_ga4_id', 'G-1122334455')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('EVO-GANTI-1122', PengaturanSitus::ambil('evolution_api_key'));
        $this->assertSame('AKIAGANTI3344', PengaturanSitus::ambil('storage_key'));
        $this->assertSame('SecretGanti5566', PengaturanSitus::ambil('storage_secret'));
        $this->assertSame('sk-or-ganti7788', PengaturanSitus::ambil('openrouter_api_key'));
        $this->assertSame('G-1122334455', PengaturanSitus::ambil('analytics_ga4_id'));

        // Kosong lalu simpan => nilai tersimpan bertahan, kolom form tetap kosong.
        Livewire::actingAs($this->admin)
            ->test(PengaturanKelola::class)
            ->assertSet('evolution_api_key', '')
            ->assertSet('storage_key', '')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSet('evolution_api_key', '')
            ->assertSet('storage_key', '');

        $this->assertSame('EVO-GANTI-1122', PengaturanSitus::ambil('evolution_api_key'));
        $this->assertSame('AKIAGANTI3344', PengaturanSitus::ambil('storage_key'));
        $this->assertSame('SecretGanti5566', PengaturanSitus::ambil('storage_secret'));
        $this->assertSame('sk-or-ganti7788', PengaturanSitus::ambil('openrouter_api_key'));
        $this->assertSame('G-1122334455', PengaturanSitus::ambil('analytics_ga4_id'));

        // Sisi server tetap memakai kredensial aktif walau kolomnya kosong.
        $this->assertSame('AKIAGANTI3344', PenyimpananSitus::keyEfektif('uji-s3'));
        $this->assertSame('SecretGanti5566', PenyimpananSitus::secretEfektif('uji-s3'));
    }

    public function test_aksi_hapus_kredensial_membersihkan_baris_dan_status(): void
    {
        foreach (array_keys(self::SENTINEL) as $kunci) {
            Livewire::actingAs($this->admin)
                ->test(PengaturanKelola::class)
                ->call('hapusKredensial', $kunci)
                ->assertHasNoErrors();

            $this->assertNull(
                PengaturanSitus::query()->where('kunci_pengaturan', $kunci)->value('nilai_pengaturan'),
                "Kunci {$kunci} tidak benar-benar dihapus dari basis data."
            );
        }

        // Setelah dihapus, status kembali ke nilai bawaan config (yang kita putuskan
        // kosong di setUp), bukan ke plaintext: semantik "kembali mengikuti .env".
        $panel = Livewire::actingAs($this->admin)->test(PengaturanKelola::class);

        $this->assertFalse((bool) $panel->get('evolution_key_tersimpan'));
        $this->assertFalse((bool) $panel->get('openrouter_key_tersimpan'));
        $this->assertFalse((bool) $panel->get('analytics_ga4_tersimpan'));
        $this->assertSame('', $panel->get('evolution_key_topeng'));
        $this->assertSame('', $panel->get('analytics_ga4_topeng'));
        $this->assertSame('', $panel->get('evolution_api_key'));
    }

    public function test_hapus_kredensial_hanya_untuk_daftar_putih(): void
    {
        // Lewat HTTP (bukan broker) supaya abort() benar-benar jadi status.
        $snapshot = $this->snapshotPanel($this->admin);
        $namaSebelum = PengaturanSitus::ambil('nama_situs');

        $this->actingAs($this->admin)
            ->withHeaders(['X-Livewire' => '1'])
            ->postJson(
                EndpointResolver::updatePath(),
                $this->payloadLivewire($snapshot, ['method' => 'hapusKredensial', 'params' => ['nama_situs']])
            )
            ->assertNotFound();

        $this->assertSame($namaSebelum, PengaturanSitus::ambil('nama_situs'), 'Kunci non-kredensial ikut terhapus.');

        // Kunci daftar putih tetap bisa dihapus super admin lewat jalur yang sama.
        $ini = $this->actingAs($this->admin)->withHeaders(['X-Livewire' => '1']);

        $respon = $ini->postJson(
            EndpointResolver::updatePath(),
            $this->payloadLivewire($snapshot, ['method' => 'hapusKredensial', 'params' => ['evolution_api_key']])
        );

        $this->assertSame(200, $respon->getStatusCode());
        $this->assertNull(PengaturanSitus::query()->where('kunci_pengaturan', 'evolution_api_key')->value('nilai_pengaturan'));
        $this->assertStringNotContainsString(self::SENTINEL['evolution_api_key'], (string) $respon->getContent());
    }

    public function test_kolom_kosong_tidak_menghapus_kredensial_aktif_untuk_uji_koneksi(): void
    {
        $panel = Livewire::actingAs($this->admin)->test(PengaturanKelola::class);

        $this->assertSame('uji-s3', $panel->get('storage_disk_aktif'));
        $this->assertSame('', $panel->get('storage_key'));

        $ringkas = (array) $panel->get('nilaiAktifDisk');
        $json = json_encode($ringkas, JSON_THROW_ON_ERROR);

        $this->assertSame('s3', $ringkas['driver']);
        $this->assertTrue($ringkas['punya_key']);
        $this->assertTrue($ringkas['punya_secret']);
        $this->assertStringNotContainsString(self::SENTINEL['storage_key'], $json);
        $this->assertStringNotContainsString(self::DARI_CONFIG['key'], $json);

        // Nilai efektif sisi server = overlay DB, bukan kosong.
        $this->assertSame(self::SENTINEL['storage_key'], PenyimpananSitus::keyEfektif('uji-s3'));
        $this->assertSame(self::SENTINEL['storage_secret'], PenyimpananSitus::secretEfektif('uji-s3'));

        // Uji koneksi sementara dengan kolom kosong harus tetap punya kredensial
        // (jatuh ke nilai .env/config), bukan key kosong.
        $snapshot = PenyimpananSitus::terapkanSementara([
            'storage_disk_aktif' => 'uji-s3',
            'storage_key' => '',
            'storage_secret' => '',
        ]);

        try {
            $this->assertSame(self::DARI_CONFIG['key'], PenyimpananSitus::keyEfektif('uji-s3'));
            $this->assertSame(self::DARI_CONFIG['secret'], PenyimpananSitus::secretEfektif('uji-s3'));
        } finally {
            PenyimpananSitus::pulihkan($snapshot);
        }

        $this->assertSame(self::SENTINEL['storage_key'], PenyimpananSitus::keyEfektif('uji-s3'));
    }

    // ------------------------------------------------------- P2: robots landing

    public function test_landing_kustom_ikut_noindex_saat_gerbang_indexing_off(): void
    {
        $html = "<!doctype html>\n<html lang=\"id\">\n<head>\n<title>Punya Penulis</title>\n</head>\n<body>UJI LANDING 4D</body>\n</html>";

        PengaturanSitus::simpan('mode_halaman_depan', 'landing', 'landing');
        PengaturanSitus::simpan('landing_html', $html, 'landing');
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_LANDING_INJECT, '1', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_INDEXING, '0', SeoSitus::KELOMPOK_SEO);
        SeoSitus::lupaCache();

        $isi = $this->suntikLanding();

        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $isi);
        $this->assertSame(1, substr_count($isi, 'name="robots"'));
        // `<title>` penulis tetap satu-satunya.
        $this->assertSame(1, substr_count($isi, '<title>'));

        // Tingkat HTTP: permukaan landing kustom kini benar-benar noindex.
        $this->get('/')->assertOk()->assertSee('name="robots" content="noindex, nofollow"', false);

        // Gerbang injeksi OFF => tetap byte-identik, tidak ada robots yang disuntik.
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_LANDING_INJECT, '0', SeoSitus::KELOMPOK_SEO);
        SeoSitus::lupaCache();

        $this->assertSame($html, $this->suntikLanding(), 'Gerbang injeksi OFF tetapi landing diubah.');
    }

    public function test_robots_landing_mengikuti_robots_default_saat_indexing_aktif(): void
    {
        PengaturanSitus::simpan('mode_halaman_depan', 'landing', 'landing');
        PengaturanSitus::simpan('landing_html', '<html><head></head><body>UJI</body></html>', 'landing');
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_LANDING_INJECT, '1', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_INDEXING, '1', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_ROBOTS, 'index, follow, max-image-preview:large', SeoSitus::KELOMPOK_SEO);
        SeoSitus::lupaCache();

        $isi = $this->suntikLanding();

        $this->assertSame(1, substr_count($isi, 'name="robots"'));
        $this->assertStringContainsString('<meta name="robots" content="index, follow, max-image-preview:large">', $isi);
        $this->assertStringNotContainsString('noindex', $isi);
    }

    public function test_robots_landing_tidak_menimpa_karya_penulis_dan_idempoten(): void
    {
        PengaturanSitus::simpan('mode_halaman_depan', 'landing', 'landing');
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_LANDING_INJECT, '1', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_INDEXING, '0', SeoSitus::KELOMPOK_SEO);
        SeoSitus::lupaCache();

        // Atribut terbalik sekali pun: penulis tetap menang, tidak ada duplikat.
        $punya = '<html><head><meta content="index, follow" name="robots"><title>Tetap</title></head><body>UJI</body></html>';
        PengaturanSitus::simpan('landing_html', $punya, 'landing');

        $sekali = $this->suntikLanding();
        $this->assertSame(1, substr_count($sekali, 'name="robots"'));
        $this->assertStringContainsString('content="index, follow"', $sekali);
        $this->assertStringNotContainsString('noindex', $sekali);
        $this->assertSame(1, substr_count($sekali, 'kormi-seo-landing-meta'));

        // Hasil suntikan yang disimpan lagi sebagai HTML tidak disuntik ulang.
        PengaturanSitus::simpan('landing_html', $sekali, 'landing');
        $this->assertSame($sekali, $this->suntikLanding(), 'Blok meta landing disuntik dua kali.');

        // Fragment tanpa <head>/<html>: robots tetap masuk, konten utuh.
        PengaturanSitus::simpan('landing_html', '<main>UJI FRAGMEN</main>', 'landing');
        $fragmen = $this->suntikLanding();

        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $fragmen);
        $this->assertStringStartsWith('<!-- kormi-seo-landing-meta -->', $fragmen);
        $this->assertStringEndsWith('<main>UJI FRAGMEN</main>', $fragmen);
    }

    // ------------------------------------------------- P3: kelompok tema admin

    public function test_menyimpan_panel_tidak_memindahkan_kelompok_tema_layout(): void
    {
        PengaturanSitus::simpan('tema_layout_admin', 'basic', 'tampilan');
        SeoSitus::lupaCache();

        Livewire::actingAs($this->admin)
            ->test(PengaturanKelola::class)
            ->set('tema_layout_admin', 'hostinger')
            ->call('simpan')
            ->assertHasNoErrors();

        $baris = PengaturanSitus::query()->where('kunci_pengaturan', 'tema_layout_admin')->first();

        $this->assertNotNull($baris);
        $this->assertSame('hostinger', $baris->nilai_pengaturan);
        $this->assertSame('tampilan', $baris->kelompok, 'Kelompok baris berpindah saat panel disimpan.');

        // Tema layout admin tidak menyentuh aset publik => tidak ada auto-bump.
        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_CACHE_VERSION, 'v7', SeoSitus::KELOMPOK_PWA);
        PengaturanSitus::simpan(SeoSitus::KUNCI_FAVICON_UPDATE, '20200101T000000Z', SeoSitus::KELOMPOK_BRANDING);
        SeoSitus::lupaCache();

        Livewire::actingAs($this->admin)
            ->test(PengaturanKelola::class)
            ->set('tema_layout_admin', 'basic')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('v7', PengaturanSitus::ambil(SeoSitus::KUNCI_PWA_CACHE_VERSION));
        $this->assertSame('20200101T000000Z', PengaturanSitus::ambil(SeoSitus::KUNCI_FAVICON_UPDATE));
        $this->assertSame('tampilan', PengaturanSitus::query()->where('kunci_pengaturan', 'tema_layout_admin')->value('kelompok'));

        // Kunci branding nyata masih menaikkan cache (kontrak FR-PWA-7 utuh).
        Livewire::actingAs($this->admin)
            ->test(PengaturanKelola::class)
            ->set('warna_tema_admin', 'emerald')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('v8', PengaturanSitus::ambil(SeoSitus::KUNCI_PWA_CACHE_VERSION));
        $this->assertNotSame('20200101T000000Z', PengaturanSitus::ambil(SeoSitus::KUNCI_FAVICON_UPDATE));
    }

    // ------------------------------------------------------------- utilitas uji

    /** Jalankan middleware landing terhadap `landing_html` yang tersimpan. */
    private function suntikLanding(): string
    {
        return (new TampilkanLandingHalaman)
            ->handle(Request::create('/'), fn () => new Response('x'))
            ->getContent();
    }

    /** @return array<string, string|null> */
    private function kredensialSekarang(): array
    {
        return array_map(
            fn (string $kunci) => PengaturanSitus::query()->where('kunci_pengaturan', $kunci)->value('nilai_pengaturan'),
            array_keys(self::SENTINEL)
        );
    }

    /**
     * Render halaman panel sebagai `$sebagai`, lalu ambil `wire:snapshot` milik
     * komponen PengaturanKelola — persis payload yang bisa dicuri peran lain.
     */
    private function snapshotPanel(Pengguna $sebagai): string
    {
        $html = $this->actingAs($sebagai)->get('/admin/pengaturan')->assertOk()->getContent();

        preg_match_all('~wire:snapshot="(.*?)"~s', $html, $cocok);

        foreach ($cocok[1] ?? [] as $mentah) {
            $snapshot = json_decode(html_entity_decode($mentah, ENT_QUOTES | ENT_HTML5), true);

            if (! is_array($snapshot)) {
                continue;
            }

            $nama = (string) ($snapshot['memo']['name'] ?? '');

            if ($nama === PengaturanKelola::class
                || is_a($nama, PengaturanKelola::class, true)
                || str_contains(strtolower($nama), 'pengaturan-kelola')) {
                return json_encode($snapshot);
            }
        }

        $this->fail('Snapshot komponen PengaturanKelola tidak ditemukan di HTML panel.');
    }

    /**
     * @param  array{method: string, params: array<int, mixed>}  $call
     * @return array<string, mixed>
     */
    private function payloadLivewire(string $snapshot, array $call): array
    {
        return [
            'components' => [[
                'snapshot' => $snapshot,
                'data' => [],
                'updates' => [],
                'calls' => [$call],
            ]],
        ];
    }
}
