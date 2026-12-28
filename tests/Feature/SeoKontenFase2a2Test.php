<?php

namespace Tests\Feature;

use App\Livewire\Backend\Berita\BeritaForm;
use App\Livewire\Backend\Dashboard;
use App\Models\Content\Berita;
use App\Models\Content\KategoriBerita;
use App\Models\Core\LogAktivitas;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Models\Core\Peran;
use App\Http\Middleware\TampilkanLandingHalaman;
use App\Support\SeoSitus;
use App\Support\TautanPublik;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fase 2a-2 — wiring konten SEO per-halaman/per-artikel, injeksi head landing,
 * dan KPI dashboard riil (FR-SEO-2..7, FR-AN-5 / AC-11).
 *
 * Semua angka dan URL diuji dari sisi keluaran HTML publik: baseline harus tetap
 * byte-identik saat 40 kunci kosong, dan tiap kunci yang diisi harus bergerak ke
 * permukaan yang tepat tanpa pernah memunculkan kredensial penyimpanan.
 */
class SeoKontenFase2a2Test extends TestCase
{
    private KategoriBerita $kategori;

    private Pengguna $admin;

    private int $nomor = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // `SeoSitus::$memo` hidup sepanjang proses PHP, bukan per request: tanpa
        // dibuang di sini, kunci yang ditulis method uji sebelumnya tetap terbaca
        // walau barisnya sudah di-rollback transaksi.
        SeoSitus::lupaCache();

        $this->admin = $this->adminSuper();
        $this->kategori = KategoriBerita::first() ?? KategoriBerita::create([
            'nama_kategori' => 'Kategori 2a-2',
            'slug' => 'kategori-2a-2-'.Str::lower(Str::random(8)),
        ]);
    }

    protected function tearDown(): void
    {
        SeoSitus::lupaCache();

        parent::tearDown();
    }

    private function adminSuper(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->first()
            ?? Pengguna::first()
            ?? Pengguna::create([
                'peran_id' => Peran::where('slug', 'super-admin')->value('id'),
                'nama_lengkap' => 'Admin 2a-2',
                'email' => 'admin-2a2-'.Str::random(8).'@example.test',
                'kata_sandi' => bcrypt('password'),
                'status_aktif' => true,
            ]);
    }

    /** Artikel terbit minimal; kolom SEO M-1 sengaja tidak diisi di jalur bawaan. */
    private function artikel(array $atribut = []): Berita
    {
        $this->nomor++;

        return Berita::create(array_merge([
            'kategori_id' => $this->kategori->id,
            'penulis_id' => $this->admin->id,
            'judul' => 'Judul Artikel '.$this->nomor,
            'slug' => 'artikel-2a2-'.$this->nomor.'-'.Str::lower(Str::random(8)),
            'ringkasan' => 'Ringkasan artikel '.$this->nomor.' untuk uji derivasi meta description.',
            'isi_konten' => '<p>Isi artikel '.$this->nomor.'</p>',
            'gambar_utama' => 'https://cdn.example.test/utama-'.$this->nomor.'.jpg',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now()->addMinutes(30 + $this->nomor),
            'jumlah_dilihat' => 11,
        ], $atribut));
    }

    /**
     * Ambil satu tag dari HTML. `false` untuk match case-sensitive-ish yang cukup
     * untuk perbandingan byte.
     */
    private function tag(string $html, string $pola): ?string
    {
        return preg_match($pola, $html, $kocok) === 1 ? $kocok[1] : null;
    }

    // ------------------------------------------------- AC-3: baseline + sufiks

    /**
     * Belum ada satu pun kunci SEO yang diisi => keluaran harus sama persis dengan
     * headline baseline (M1). Ini yang membuat AC-3 lulus tanpa deploy.
     */
    public function test_baseline_head_tetap_saat_kunci_seo_kosong(): void
    {
        $berita = $this->artikel();

        // Kunci kelompok `seo` semuanya kosong => komposisi judul harus sama persis
        // dengan yang dulu dihasilkan string hardcoded. Merek dibaca mentah dari DB
        // supaya uji ini tidak membandingkan SeoSitus dengan dirinya sendiri.
        $merek = (string) PengaturanSitus::ambil('nama_situs');
        $tagline = (string) PengaturanSitus::ambil('tagline_situs');
        $this->assertNotSame('', $merek);

        $beranda = $this->get('/')->assertOk()->getContent();
        $indeks = $this->get('/berita')->assertOk()->getContent();
        $detail = $this->get('/berita/'.$berita->slug)->assertOk()->getContent();

        $this->assertSame(
            $merek.' — '.$tagline,
            $this->tag($beranda, '~<title>(.*?)</title>~s'),
            'Judul beranda bergeser padahal kunci SEO kosong.'
        );
        $this->assertSame(
            'Berita Jawa Barat Terbaru — '.$merek,
            $this->tag($indeks, '~<title>(.*?)</title>~s'),
            'Judul /berita bergeser padahal kunci SEO kosong.'
        );
        $this->assertSame(
            'Judul Artikel 1 — '.$merek,
            $this->tag($detail, '~<title>(.*?)</title>~s'),
            'Judul detail bergeser padahal kunci SEO kosong.'
        );

        foreach (['/beranda' => $beranda, '/berita' => $indeks, 'detail' => $detail] as $label => $html) {
            $this->assertSame(
                SeoSitus::ROBOTS_BAWAAN,
                $this->tag($html, '~<meta name="robots" content="(.*?)"~s'),
                "robots pada {$label} tidak sama dengan bawaan portal."
            );
            $this->assertSame(
                SeoSitus::TEMA_WARNA_BAWAAN,
                $this->tag($html, '~<meta name="theme-color" content="(.*?)"~s'),
                "theme-color pada {$label} bukan bawaan."
            );
        }

        // Label feed tidak boleh berubah bentuk saat sufiks kosong (M2).
        $feed = $this->get('/feed')->assertOk()->getContent();
        $this->assertStringContainsString(
            $merek.' — '.SeoSitus::LABEL_FEED_BAWAAN,
            $this->tag($feed, '~<title>(.*?)</title>~s') ?? '',
            'Label RSS berubah padahal seo_title_suffix kosong.'
        );

        // Derivasi lama tetap: deskripsi detail = ringkasan yang dipotong.
        $this->assertStringContainsString('Ringkasan artikel 1', $detail);
    }

    /**
     * AC-3: kunci SEO yang diisi bergerak ke permukaan yang tepat. `seo_title_suffix`
     * dipakai halaman bergaya "judul halaman — merek"; judul beranda mengikuti
     * `seo_title_default` karena halaman itu memang pemilik judul utama.
     */
    public function test_kunci_seo_bergerak_ke_permukaan_publik(): void
    {
        $berita = $this->artikel();

        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_TITLE_SUFFIX, 'UJI-2A2', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_TITLE_DEFAULT, 'Beranda UJI-2A2', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_DESCRIPTION, 'Deskripsi global UJI-2A2.', SeoSitus::KELOMPOK_SEO);

        $beranda = $this->get('/')->assertOk()->getContent();
        $indeks = $this->get('/berita')->assertOk()->getContent();
        $detail = $this->get('/berita/'.$berita->slug)->assertOk()->getContent();
        $feed = $this->get('/feed')->assertOk()->getContent();

        $this->assertSame('Beranda UJI-2A2', $this->tag($beranda, '~<title>(.*?)</title>~s'));
        $this->assertSame('Berita Jawa Barat Terbaru — UJI-2A2', $this->tag($indeks, '~<title>(.*?)</title>~s'));
        $this->assertSame('Judul Artikel 1 — UJI-2A2', $this->tag($detail, '~<title>(.*?)</title>~s'));

        // Deskripsi global hanya masuk ke halaman yang tidak punya deskripsi sendiri.
        $this->assertSame('Deskripsi global UJI-2A2.', $this->tag($beranda, '~<meta name="description" content="(.*?)"~s'));
        $this->assertStringContainsString('Ringkasan artikel 1', $detail);

        $this->assertStringContainsString((string) PengaturanSitus::ambil('nama_situs').' — UJI-2A2', $this->tag($feed, '~<title>(.*?)</title>~s'));

        // Sufiks tidak boleh membuat merek terduplikasi di halaman mana pun.
        $this->assertStringNotContainsString('UJI-2A2 — UJI-2A2', $indeks.$detail.$feed);

        // JSON-LD publisher ikut nama situs, bukan string hardcoded baru.
        $this->assertStringContainsString('"name":"'.(string) PengaturanSitus::ambil('nama_situs').'"', $beranda);
    }

    /**
     * Pengaturan judul/robots sitewide harus tetap bisa dimatikan (FR-SEO-6):
     * `seo_indexing = '0'` menang atas halaman yang sudah noindex eksplisit.
     */
    public function test_gerbang_indexing_menang_atas_halaman(): void
    {
        $berita = $this->artikel();
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_INDEXING, '0', SeoSitus::KELOMPOK_SEO);

        foreach (['/', '/berita', '/berita/'.$berita->slug] as $url) {
            $this->assertSame(
                'noindex, nofollow',
                $this->tag($this->get($url)->assertOk()->getContent(), '~<meta name="robots" content="(.*?)"~s'),
                $url.' masih mengindeks padahal seo_indexing dimatikan.'
            );
        }
    }

    // ------------------------------------- AC-4: kolom SEO per-artikel menang

    /**
     * AC-4: `media_berita.seo_title/seo_description/seo_robots/noindex` mengalahkan
     * turunan lama, dan artikel tanpa isian tetap memakai turunan lama.
     */
    public function test_kolom_seo_artikel_mengalahkan_nilai_global(): void
    {
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_TITLE_SUFFIX, 'Global', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_DESCRIPTION, 'Deskripsi global.', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_ROBOTS, 'index, follow', SeoSitus::KELOMPOK_SEO);

        $kosong = $this->artikel(['slug' => 'seo-kosong-'.Str::lower(Str::random(6))]);
        $penuh = $this->artikel([
            'slug' => 'seo-penuh-'.Str::lower(Str::random(6)),
            'seo_title' => 'Judul SEO Artikel',
            'seo_description' => 'Deskripsi SEO artikel yang dipakai persis di meta.',
            'seo_robots' => 'index, nofollow',
        ]);

        $htmlKosong = $this->get('/berita/'.$kosong->slug)->assertOk()->getContent();
        $htmlPenuh = $this->get('/berita/'.$penuh->slug)->assertOk()->getContent();

        // Tanpa isian: turunan lama (judul artikel + ringkasan + robots global).
        $this->assertSame('Judul Artikel 1 — Global', $this->tag($htmlKosong, '~<title>(.*?)</title>~s'));
        $this->assertStringContainsString('Ringkasan artikel 1', $htmlKosong);
        $this->assertSame('index, follow', $this->tag($htmlKosong, '~<meta name="robots" content="(.*?)"~s'));

        // Dengan isian: kolom artikel menang, tanpa duplikasi merek.
        $this->assertSame('Judul SEO Artikel — Global', $this->tag($htmlPenuh, '~<title>(.*?)</title>~s'));
        $this->assertSame(
            'Deskripsi SEO artikel yang dipakai persis di meta.',
            $this->tag($htmlPenuh, '~<meta name="description" content="(.*?)"~s')
        );
        $this->assertSame('index, nofollow', $this->tag($htmlPenuh, '~<meta name="robots" content="(.*?)"~s'));

        // og:title = judul SEO mentah (tanpa sufiks), <title> = dengan sufiks.
        $this->assertSame('Judul SEO Artikel', $this->tag($htmlPenuh, '~<meta property="og:title" content="(.*?)"~s'));

        // Bentuk URL publik artikel tidak berubah karena SEO: tetap /berita/{slug}.
        $this->assertStringContainsString(
            TautanPublik::basis().'/berita/'.$penuh->slug,
            $this->tag($htmlPenuh, '~<link rel="canonical" href="(.*?)"~s')
        );
    }

    /**
     * `noindex` per-artikel digabung dengan pilihan robots yang sudah ada, bukan
     * menimpa `nofollow`-nya.
     */
    public function test_bendera_noindex_artikel_digabung_dengan_robots(): void
    {
        $polos = $this->artikel(['slug' => 'seo-noindex-'.Str::lower(Str::random(6))]);
        $this->assertStringNotContainsString(
            'noindex',
            (string) $this->tag($this->get('/berita/'.$polos->slug)->getContent(), '~<meta name="robots" content="(.*?)"~s'),
            'Artikel tanpa isian SEO tidak boleh langsung noindex.'
        );

        $hanya = $this->artikel([
            'slug' => 'seo-noindex-flag-'.Str::lower(Str::random(6)),
            'noindex' => true,
        ]);
        $this->assertSame(
            'noindex, follow',
            $this->tag($this->get('/berita/'.$hanya->slug)->getContent(), '~<meta name="robots" content="(.*?)"~s')
        );

        $kombinasi = $this->artikel([
            'slug' => 'seo-noindex-robots-'.Str::lower(Str::random(6)),
            'seo_robots' => 'noindex, nofollow',
            'noindex' => true,
        ]);
        $this->assertSame(
            'noindex, nofollow',
            $this->tag($this->get('/berita/'.$kombinasi->slug)->getContent(), '~<meta name="robots" content="(.*?)"~s'),
            'Bendera noindex tidak boleh menduplikasi nilai robots.'
        );
    }

    /**
     * `seo_image` adalah path disk privat: keluarannya wajib rute stream
     * `/gambar/berita-og/{slug}`, bukan signed URL, bukan `basis() . '/' . path`.
     */
    public function test_seo_image_dilayani_rute_stream_tanpa_kredensial(): void
    {
        $this->fakeSemuaDisk();
        config(['filesystems.default' => 'minio']);

        $jpeg = $this->citraUji('jpeg', 800, 418);
        Storage::disk('minio')->put('berita/seo/og-uji.jpg', $jpeg);

        $terbit = $this->artikel([
            'slug' => 'seo-gambar-'.Str::lower(Str::random(6)),
            'seo_image' => 'berita/seo/og-uji.jpg',
        ]);
        $draf = $this->artikel([
            'slug' => 'seo-gambar-draf-'.Str::lower(Str::random(6)),
            'status_publikasi' => 'draft',
            'seo_image' => 'berita/seo/og-uji.jpg',
        ]);

        $html = $this->get('/berita/'.$terbit->slug)->assertOk()->getContent();
        $ogImage = $this->tag($html, '~<meta property="og:image" content="(.*?)"~s');

        $this->assertNotNull($ogImage, 'og:image hilang padahal seo_image terisi.');
        $this->assertStringContainsString('/gambar/berita-og/'.$terbit->slug, $ogImage);
        $this->assertStringContainsString('?v=', $ogImage, 'Cache-buster `?v=` harus ada pada URL stream.');
        $this->assertStringNotContainsString('X-Amz', $html, 'Respons detail masih memuat signed URL.');
        $this->assertStringNotContainsString('berita/seo/og-uji.jpg', $ogImage, 'Path disk dirakit jadi URL publik.');

        // Rutenya benar-benar menyajikan berkas yang sama.
        $respon = $this->get('/gambar/berita-og/'.$terbit->slug)->assertOk();
        $this->assertSame($jpeg, $respon->getContent());
        $this->assertSame('image/jpeg', $respon->headers->get('Content-Type'));
        $this->assertNull($respon->headers->get('Set-Cookie'), 'Rute gambar publik tidak boleh memulai session.');

        // Artikel draft: anonim 404, editor lewat rute pratinjau.
        $this->get('/gambar/berita-og/'.$draf->slug)->assertNotFound();
        $this->get('/berita/'.$draf->slug)->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/gambar/berita-og/'.$draf->slug)->assertOk();

        // gambar_utama tetap jadi sumber <link rel="preload"> (poster di player).
        $this->assertStringContainsString(
            'https://cdn.example.test/utama-',
            $this->tag($html, '~<link rel="preload" as="image" href="(.*?)"~s') ?? ''
        );
    }

    // ------------------------------------------- FR-SEO-7: injeksi head landing

    /**
     * Gerbang OFF (default) => badan respons harus byte-identik dengan `landing_html`.
     */
    public function test_landing_html_tetap_byte_identik_saat_gerbang_off(): void
    {
        $html = "<!doctype html>\n<html lang=\"id\">\n<head><title>Punya Penulis</title></head>\n<body>UJI LANDING</body>\n</html>";

        PengaturanSitus::simpan('mode_halaman_depan', 'landing', 'landing');
        PengaturanSitus::simpan('landing_html', $html, 'landing');

        // Tingkat middleware: keluaran harus persis bytes yang disimpan admin.
        $mentah = (new TampilkanLandingHalaman)->handle(Request::create('/'), fn () => new Response('x'));
        $this->assertSame($html, $mentah->getContent(), 'Gerbang OFF tetapi landing diubah.');
        $this->assertStringNotContainsString('kormi-seo-landing-meta', $mentah->getContent());

        // Tingkat HTTP: tidak ada blok SEO sama sekali (aset Livewire sendiri
        // memang selalu disuntikkan ke respons HTML, perilaku pra-2a-2).
        $isi = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('kormi-seo-landing-meta', $isi);
        $this->assertStringNotContainsString('name="theme-color"', $isi);
        $this->assertStringContainsString('UJI LANDING', $isi);
    }

    /**
     * Gerbang ON tetapi HTML sudah punya blok sendiri => tidak disuntik dua kali.
     */
    public function test_landing_meta_inject_idempoten(): void
    {
        PengaturanSitus::simpan('mode_halaman_depan', 'landing', 'landing');
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_LANDING_INJECT, '1', SeoSitus::KELOMPOK_SEO);

        $sudah = "<html><head><!-- kormi-seo-landing-meta -->\n<title>Tetap</title></head><body>UJI</body></html>";
        PengaturanSitus::simpan('landing_html', $sudah, 'landing');

        $isi = (new TampilkanLandingHalaman)->handle(Request::create('/'), fn () => new Response('x'))->getContent();
        $this->assertSame($sudah, $isi, 'Blok SEO landing disuntik ulang.');

        // `<head>` lengkap: blok masuk setelah <head> dan sebelum </head>.
        PengaturanSitus::simpan('landing_html', "<html><head>
<title>Tetap</title></head><body>UJI</body></html>", 'landing');
        $baru = (new TampilkanLandingHalaman)->handle(Request::create('/'), fn () => new Response('x'))->getContent();
        $this->assertSame(1, substr_count($baru, 'kormi-seo-landing-meta'));
        $this->assertGreaterThan(strpos($baru, '<head>'), strpos($baru, 'kormi-seo-landing-meta'));
        $this->assertLessThan(strpos($baru, '</head>'), strpos($baru, 'kormi-seo-landing-meta'));
        // `<title>` penulis tetap satu-satunya; tag lain yang absen baru ditambah.
        $this->assertSame(1, substr_count($baru, '<title>'));
        $this->assertStringContainsString('<title>Tetap</title>', $baru);
    }

    /**
     * Gerbang ON => head minimal ditambahkan, hanya tag yang belum ada, dan tidak
     * pernah dobel walau middleware dipakai dua kali.
     */
    public function test_landing_meta_inject_hanya_menambah_tag_yang_belum_ada(): void
    {
        PengaturanSitus::simpan('mode_halaman_depan', 'landing', 'landing');
        PengaturanSitus::simpan('landing_html', "<!doctype html>\n<html lang=\"id\">\n<head>\n<title>Punya Penulis</title>\n</head>\n<body>UJI LANDING</body>\n</html>", 'landing');
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_LANDING_INJECT, '1', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_TITLE_SUFFIX, 'UJI-2A2', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan(SeoSitus::KUNCI_ANALYTICS_ENABLED, '1', SeoSitus::KELOMPOK_ANALYTICS);
        PengaturanSitus::simpan(SeoSitus::KUNCI_ANALYTICS_GA4_ID, 'G-UJI2A2', SeoSitus::KELOMPOK_ANALYTICS);

        $isi = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('kormi-seo-landing-meta', $isi);
        // `<title>` penulis menang: tidak boleh ada dua judul.
        $this->assertSame(1, substr_count($isi, '<title>'));
        $this->assertStringContainsString('Punya Penulis', $isi);
        $this->assertStringNotContainsString('UJI-2A2</title>', $isi);

        // Tag yang belum ada kini ditambah.
        $this->assertSame(1, substr_count($isi, 'name="description"'));
        $this->assertSame(1, substr_count($isi, 'name="theme-color"'));
        $this->assertStringContainsString(SeoSitus::TEMA_WARNA_BAWAAN, $isi);
        $this->assertStringContainsString('rel="icon"', $isi);
        // Fragment gtag membaca ID dari variabel JS, jadi kedua bagian diuji terpisah.
        $this->assertStringContainsString('googletagmanager.com/gtag/js', $isi, 'gtag tidak ikut disuntik saat analytics ON.');
        $this->assertStringContainsString("'G-UJI2A2'", $isi, 'Measurement ID analytics tidak ikut masuk ke landing.');

        // Blok masuk ke <head>, bukan ke <body>, dan tetap sekali.
        $this->assertLessThan(strpos($isi, '</head>'), strpos($isi, 'kormi-seo-landing-meta'));

        // Deskripsi global masuk persis sekali dan tidak kosong.
        $this->assertSame(1, preg_match('~<meta name="description" content="[^"]{10,}">~', $isi));
    }

    /**
     * Analytics OFF => tidak ada gtag di landing, tapi head lain tetap masuk.
     */
    public function test_landing_inject_tanpa_analytics(): void
    {
        PengaturanSitus::simpan('mode_halaman_depan', 'landing', 'landing');
        PengaturanSitus::simpan('landing_html', '<main>UJI</main>', 'landing');
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_LANDING_INJECT, '1', SeoSitus::KELOMPOK_SEO);

        $isi = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('googletagmanager', $isi);
        // Tanpa `<head>` sama sekali: blok diletakkan di paling depan, konten utuh.
        $this->assertStringStartsWith('<!-- kormi-seo-landing-meta -->', $isi);
        $this->assertStringEndsWith('<main>UJI</main>', $isi);
    }

    // --------------------------------------------- FR-AN-5 / AC-11: dashboard

    /**
     * Semua angka dashboard berasal dari baris nyata; hari tanpa log tetap 0 dan
     * tidak ada konstanta hiasan template demo.
     */
    public function test_dashboard_hanya_dari_angka_sql(): void
    {
        // Tiga artikel baru + satu di antaranya sengaja dilempar ke tempat sampah:
        // baris 9000 tayangan tidak boleh masuk angka apa pun.
        $this->artikel(['jumlah_dilihat' => 40]);
        $this->artikel(['jumlah_dilihat' => 5]);
        $this->artikel(['jumlah_dilihat' => 9000])->delete();

        $awalJendela = now()->startOfDay()->subDays(12);

        $log = LogAktivitas::create([
            'pengguna_id' => $this->admin->id,
            'jenis_aksi' => 'tambah',
            'nama_tabel' => 'media_berita',
            'alamat_ip' => '203.0.113.9',
        ]);
        $log->dibuat_pada = now();
        $log->save();

        // Entri 30 hari lalu: hanya boleh masuk hitungan total, bukan jendela tren.
        $lama = LogAktivitas::create([
            'pengguna_id' => $this->admin->id,
            'jenis_aksi' => 'unggah',
            'nama_tabel' => 'media_unduhan',
            'alamat_ip' => '203.0.113.10',
        ]);
        $lama->dibuat_pada = now()->subDays(30);
        $lama->save();

        // Angka pembanding diambil dari SQL terpisah (bukan salinan kode komponen).
        $terbitTanpaSampah = (int) Berita::whereNull('dihapus_pada')
            ->where('status_publikasi', 'published')->sum('jumlah_dilihat');
        $terbitDenganSampah = (int) Berita::withTrashed()
            ->where('status_publikasi', 'published')->sum('jumlah_dilihat');
        $entriJendela = (int) LogAktivitas::where('dibuat_pada', '>=', $awalJendela)->count();
        $entriHariIni = (int) LogAktivitas::whereDate('dibuat_pada', now()->toDateString())->count();

        Livewire::actingAs($this->admin)
            ->test(Dashboard::class)
            ->assertViewHas('totalViews', $terbitTanpaSampah)
            ->assertViewHas('aktivitasJendela', $entriJendela)
            ->assertViewHas('puncakHarian', fn (int $puncak) => $puncak >= $entriHariIni)
            // Sumbu Y mengikuti data (bukan dipatok 800) dan tetap angka bulat.
            ->assertViewHas('skalaTrend', function (int $skala) use ($entriHariIni, $entriJendela) {
                return $skala % 5 === 0
                    && $skala >= $entriHariIni
                    && ($entriJendela === 0 ? $skala === 0 : $skala > 0);
            })
            ->assertViewHas('ipUnikJendela', fn (int $ip) => $ip >= 1)
            ->assertViewHas('totalBerita', Berita::whereNull('dihapus_pada')->count())
            ->assertViewHas('totalIklanStatistik', (int) DB::table('media_iklan_statistik')->count())
            ->assertViewHas('hariTren', 13)
            ->assertViewHas('trendPoints', function (array $p) use ($entriJendela, $entriHariIni) {
                $jumlahTitik = array_sum(array_column($p, 'val'));
                $hariIni = end($p);

                return count($p) === 13
                    && $jumlahTitik === $entriJendela
                    && (int) $hariIni['val'] === $entriHariIni
                    // Titik hari ini mendarat di atas garis dasar hanya bila ada log.
                    && ($entriHariIni === 0 ? (float) $hariIni['y'] === 90.0 : (float) $hariIni['y'] < 90.0);
            })
            ->assertViewHas('userActivityData', function (array $bar) use ($entriJendela) {
                $segmen = array_sum(array_map(fn (array $b) => array_sum($b['segments']), $bar));
                $total = array_sum(array_column($bar, 'total'));

                return count($bar) === 13 && $segmen === $total && $total === $entriJendela;
            });

        // Guard soft-delete benar-benar bekerja: 9000 tayangan artikel sampah hilang.
        $this->assertGreaterThan($terbitTanpaSampah, $terbitDenganSampah);
        $this->assertLessThan(9000, $terbitTanpaSampah);
    }

    /**
     * Angka 0 harus tampil apa adanya: tidak ada floor 1250, kurva sinus, rasio
     * karangan, maupun klaim tren Google Analytics.
     */
    public function test_dashboard_kosong_tampil_jujur(): void
    {
        DB::enableQueryLog();
        $komponen = Livewire::actingAs($this->admin)->test(Dashboard::class);
        $sql = collect(DB::getQueryLog())->map(fn ($q) => $q['query'])->implode("\n");
        DB::disableQueryLog();

        $isi = $komponen->html();

        foreach (['+12.5%', '+9.2%', '+14.8%', '68.4%', 'Estimasi', 'Tren Kunjungan', 'Pengunjung Unik', 'Tingkat Interaksi', 'Total Pengunjung', 'Visitor'] as $klaim) {
            $this->assertStringNotContainsString($klaim, $isi, 'Dashboard masih memuat klaim hiasan: '.$klaim);
        }

        $this->assertStringContainsString('Statistik internal', $isi);
        $this->assertStringContainsString('bukan Google Analytics', $isi);

        // SQL agregat harus menulis guard soft-delete pada tabel yang punya kolomnya.
        $this->assertMatchesRegularExpression('~media_berita.*dihapus_pada~is', $sql);
        $this->assertMatchesRegularExpression('~DATE\(dibuat_pada\)~i', $sql);

        // Tanpa log pada jendela tren, keadaan kosong dinyatakan eksplisit.
        if ((int) LogAktivitas::where('dibuat_pada', '>=', now()->startOfDay()->subDays(12))->count() === 0) {
            $this->assertStringContainsString('Tidak ada entri log', $isi);
        }
    }

    /**
     * Panel bawah dashboard tidak boleh lagi menyuntik signed URL untuk thumbnail.
     */
    public function test_dashboard_thumbnail_tanpa_signed_url(): void
    {
        $this->fakeSemuaDisk();
        config(['filesystems.default' => 'minio']);
        Storage::disk('minio')->put('berita/uji-thumb.jpg', $this->citraUji('jpeg', 120, 90));
        $this->artikel(['gambar_utama' => 'berita/uji-thumb.jpg']);

        $isi = Livewire::actingAs($this->admin)->test(Dashboard::class)->html();

        $this->assertStringNotContainsString('X-Amz', $isi, 'Thumbnail dashboard memakai signed URL.');
        $this->assertStringContainsString('/gambar/berita/', $isi);
    }

    /**
     * Nilai robots mengandung koma. Aturan `in:` versi string memecah parameter
     * pada koma, sehingga whitelist wajib berbentuk array — tanpa itu pilihan sah
     * "index, follow" selalu ditolak dan AC-4 tidak bisa diisi dari backend.
     */
    public function test_form_seo_menyimpan_kolom_dan_menerima_nilai_robots_berkoma(): void
    {
        $berita = $this->artikel(['slug' => 'form-seo-'.Str::lower(Str::random(6))]);

        Livewire::actingAs($this->admin)
            ->test(BeritaForm::class, ['id' => $berita->id])
            ->set('seo_title', 'Judul SEO Form')
            ->set('seo_description', 'Deskripsi SEO form yang panjangnya cukup untuk lulus audit 50-160 karakter.')
            ->set('seo_robots', 'index, nofollow')
            ->set('noindex', true)
            ->call('simpan')
            ->assertHasNoErrors();

        $berita->refresh();

        $this->assertSame('Judul SEO Form', $berita->seo_title);
        $this->assertSame('Deskripsi SEO form yang panjangnya cukup untuk lulus audit 50-160 karakter.', $berita->seo_description);
        $this->assertSame('index, nofollow', $berita->seo_robots);
        $this->assertTrue((bool) $berita->noindex);
        $this->assertNull($berita->seo_image, 'seo_image tidak diisi tetapi ikut tersimpan.');

        // Pilihan sah lain diterima, nilai di luar whitelist ditolak.
        Livewire::actingAs($this->admin)
            ->test(BeritaForm::class, ['id' => $berita->id])
            ->set('seo_robots', 'noindex, nofollow')
            ->call('simpan')
            ->assertHasNoErrors(['seo_robots']);

        Livewire::actingAs($this->admin)
            ->test(BeritaForm::class, ['id' => $berita->id])
            ->set('seo_robots', 'index, semua')
            ->call('simpan')
            ->assertHasErrors(['seo_robots']);

        // Batas lebar kolom ditegakkan, bukan dipotong diam-diam oleh database.
        Livewire::actingAs($this->admin)
            ->test(BeritaForm::class, ['id' => $berita->id])
            ->set('seo_title', str_repeat('a', 192))
            ->call('simpan')
            ->assertHasErrors(['seo_title' => 'max']);
    }

    /**
     * AC-4 ujung ke ujung lewat satu URL: kolom dari form mengalahkan isian global,
     * dan dikosongkan lagi harus kembali ke turunan lama.
     */
    public function test_isian_form_seo_bergerak_ke_sisi_publik_dan_kembali_ke_turunan(): void
    {
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_TITLE_SUFFIX, 'Sufiks', SeoSitus::KELOMPOK_SEO);
        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_ROBOTS, 'index, follow', SeoSitus::KELOMPOK_SEO);

        $berita = $this->artikel(['slug' => 'form-ke-publik-'.Str::lower(Str::random(6))]);

        Livewire::actingAs($this->admin)
            ->test(BeritaForm::class, ['id' => $berita->id])
            ->set('seo_title', 'Judul SEO Terbit')
            ->set('seo_description', 'Deskripsi SEO yang terbit di meta description halaman publik.')
            ->set('seo_robots', 'index, nofollow')
            ->call('simpan')
            ->assertHasNoErrors();

        $isi = $this->get('/berita/'.$berita->slug)->assertOk()->getContent();
        $this->assertSame('Judul SEO Terbit — Sufiks', $this->tag($isi, '~<title>(.*?)</title>~s'));
        $this->assertSame(
            'Deskripsi SEO yang terbit di meta description halaman publik.',
            $this->tag($isi, '~<meta name="description" content="(.*?)"~s')
        );
        $this->assertSame('index, nofollow', $this->tag($isi, '~<meta name="robots" content="(.*?)"~s'));

        // Dikosongkan dari form => turunan lama dan robots global berlaku lagi.
        Livewire::actingAs($this->admin)
            ->test(BeritaForm::class, ['id' => $berita->id])
            ->set('seo_title', '')
            ->set('seo_description', '')
            ->set('seo_robots', '')
            ->call('simpan')
            ->assertHasNoErrors();

        $berita->refresh();
        $this->assertNull($berita->seo_title);
        $this->assertNull($berita->seo_description);
        $this->assertNull($berita->seo_robots);

        $kembali = $this->get('/berita/'.$berita->slug)->assertOk()->getContent();
        $this->assertSame('Judul Artikel 1 — Sufiks', $this->tag($kembali, '~<title>(.*?)</title>~s'));
        $this->assertStringContainsString('Ringkasan artikel 1', $kembali);
        $this->assertSame('index, follow', $this->tag($kembali, '~<meta name="robots" content="(.*?)"~s'));
    }

    /**
     * Auditor harus melaporkan nilai yang benar-benar terbit: judul bergaya
     * "SEO title — sufiks", robots gabungan `seo_robots` + bendera `noindex`, dan
     * og:image berupa rute stream (bukan path disk mentah).
     */
    public function test_kanvas_auditor_melaporkan_nilai_yang_benar_benar_terbit(): void
    {
        $merek = (string) PengaturanSitus::ambil('nama_situs');

        PengaturanSitus::simpan(SeoSitus::KUNCI_SEO_TITLE_SUFFIX, 'Sufiks', SeoSitus::KELOMPOK_SEO);

        $berita = $this->artikel(['slug' => 'form-kanvas-'.Str::lower(Str::random(6))]);

        $komponen = Livewire::actingAs($this->admin)
            ->test(BeritaForm::class, ['id' => $berita->id])
            ->assertSee('Metadata SEO Artikel')
            ->assertSee('Simulasi Google Snippet');

        // Kosong: auditor menilai turunan lama dan og:image = gambar utama artikel.
        $turunan = $komponen->assertSet('seoPratinjau.title', 'Judul Artikel 1 — Sufiks')
            ->assertSet('seoPratinjau.description', 'Ringkasan artikel 1 untuk uji derivasi meta description.')
            ->get('seoPratinjau');
        $this->assertStringContainsString('https://cdn.example.test/utama-', (string) $turunan['image']);

        // Gambar SEO path disk => pratinjau memakai rute stream, bukan path mentah.
        $this->fakeSemuaDisk();
        config(['filesystems.default' => 'minio']);
        Storage::disk('minio')->put('berita/seo/kanvas.jpg', $this->citraUji('jpeg', 600, 315));
        $berita->update(['seo_image' => 'berita/seo/kanvas.jpg']);

        $kanvas = Livewire::actingAs($this->admin)
            ->test(BeritaForm::class, ['id' => $berita->id])
            ->get('seoPratinjau');
        $this->assertStringContainsString('/gambar/berita-og/'.$berita->slug, (string) $kanvas['image']);
        $this->assertStringNotContainsString('X-Amz', (string) $kanvas['image']);
        $this->assertStringNotContainsString('berita/seo/kanvas.jpg', (string) $kanvas['image']);

        $berita->update(['seo_image' => null]);

        $terisi = $komponen
            ->set('seo_title', 'Judul SEO Form')
            ->set('seo_description', 'Deskripsi SEO form untuk kanvas simulasi snippet google.')
            ->set('seo_robots', 'index, nofollow')
            ->assertSet('seoPratinjau.title', 'Judul SEO Form — Sufiks')
            ->assertSet('seoPratinjau.description', 'Deskripsi SEO form untuk kanvas simulasi snippet google.')
            ->assertSet('seoPratinjau.robots', 'index, nofollow')
            ->get('seoScore');

        $tanpaNoindex = Livewire::actingAs($this->admin)
            ->test(BeritaForm::class, ['id' => $berita->id])
            ->set('seo_title', 'Judul SEO Form')
            ->set('seo_description', 'Deskripsi SEO form untuk kanvas simulasi snippet google.')
            ->set('seo_robots', 'index, nofollow')
            ->get('seoScore');

        // Indeksabilitas dinilai 15 poin dan bendera noindex menghapusnya.
        $this->assertSame($terisi, $tanpaNoindex);
        Livewire::actingAs($this->admin)
            ->test(BeritaForm::class, ['id' => $berita->id])
            ->set('seo_title', 'Judul SEO Form')
            ->set('noindex', true)
            ->assertSet('seoPratinjau.robots', 'noindex, follow')
            ->assertSet('seoScore', fn (int $skor) => $skor < $terisi);

        $this->assertNotSame('', $merek);
    }

    /**
     * Regresi bentuk JSON-LD (baseline B-6): layout portal mengirim SATU objek
     * graph `['@context' => ..., '@graph' => [...]]`, sedangkan halaman mengirim
     * DAFTAR blok. `array_merge` buta memecah objek graph menjadi dua blok —
     * `"https://schema.org"` telanjang (bukan JSON-LD sah) lalu array tanpa
     * pembungkus `@graph` — sehingga structured data publik berubah bentuk.
     */
    public function test_blok_json_ld_tetap_graph_utuh(): void
    {
        $berita = $this->artikel();

        foreach (['/', '/berita', '/berita/'.$berita->slug] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $kocok);
            $blok = $kocok[1] ?? [];
            $this->assertNotEmpty($blok, "tidak ada blok JSON-LD sama sekali di {$url}");

            $jumlahGraph = 0;
            foreach ($blok as $isi) {
                $data = json_decode($isi, true);
                $this->assertIsArray($data, "blok JSON-LD bukan objek di {$url}: ".substr($isi, 0, 40));
                $this->assertArrayHasKey('@context', $data, "blok JSON-LD kehilangan @context di {$url}");
                $this->assertFalse(array_is_list($data), "blok JSON-LD berupa list tanpa pembungkus @graph di {$url}");
                $jumlahGraph += array_key_exists('@graph', $data) ? 1 : 0;
            }

            $this->assertGreaterThan(0, $jumlahGraph, "tidak ada blok @graph di {$url}");
            $this->assertStringNotContainsString('<script type="application/ld+json">"', $html,
                "blok JSON-LD string telanjang muncul di {$url}");
        }
    }

    // ------------------------------------------------------------ alat bantu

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
}
