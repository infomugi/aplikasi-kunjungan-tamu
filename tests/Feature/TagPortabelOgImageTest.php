<?php

namespace Tests\Feature;

use App\Models\Content\Berita;
use App\Models\Content\KategoriBerita;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Models\Core\Peran;
use App\Support\SeoSitus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * D-23/D-24 — portabilitas SQL kolom `tag` (MySQL JSON vs Postgres TEXT) dan
 * cadangan `/og-image` agar rute tidak pernah 404 saat gambar OG kosong.
 */
class TagPortabelOgImageTest extends TestCase
{
    private const PNG_1PX = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    // ------------------------------------------------------------- D-23: SQL tag

    public function test_ekspresi_tag_memilih_bentuk_portabel_per_driver(): void
    {
        // MySQL/SQLite: SQL lama dipertahankan apa adanya (semantik pencarian tetap).
        $this->assertSame('tag LIKE ?', Berita::ekspresiTag(false, 'mysql'));
        $this->assertSame('tag LIKE ?', Berita::ekspresiTag(false, 'sqlite'));

        // Resolusi slug tag: kapitalisasi diabaikan di semua driver.
        $this->assertSame('LOWER(CAST(tag AS CHAR)) LIKE ?', Berita::ekspresiTag(true, 'mysql'));
        $this->assertSame('LOWER(CAST(tag AS CHAR)) LIKE ?', Berita::ekspresiTag(true, 'sqlite'));

        // Postgres: CHAR = character(1) sehingga wajib TEXT (no-op bila kolom teks).
        $this->assertSame('CAST(tag AS TEXT) LIKE ?', Berita::ekspresiTag(false, 'pgsql'));
        $this->assertSame('LOWER(CAST(tag AS TEXT)) LIKE ?', Berita::ekspresiTag(true, 'pgsql'));
    }

    /**
     * SQL yang benar-benar dirender grammar MySQL dan Postgres untuk dua tempat
     * pakai: pencarian umum (klausa OR) dan resolusi slug tag (LOWER + CAST).
     * Koneksi hanya dipakai untuk kompilasi SQL, tidak pernah dihubungi.
     */
    public function test_grammar_mysql_dan_postgres_merender_sql_tag_yang_valid(): void
    {
        $this->pasangKoneksiUji();

        foreach (['mysql_uji' => 'CAST(tag AS CHAR)', 'pgsql_uji' => 'CAST(tag AS TEXT)'] as $koneksi => $bentuk) {
            $conn = DB::connection($koneksi);

            $cari = $conn->table('media_berita')
                ->where('media_berita.status_publikasi', 'published')
                ->where(function ($q) use ($bentuk) {
                    $q->where('media_berita.judul', 'like', '%cuaca%')
                        ->orWhereRaw($bentuk.' LIKE ?', ['%cuaca%']);
                })
                ->toSql();

            $this->assertStringContainsString($bentuk.' LIKE ?', $cari, "Grammar {$koneksi} tidak memakai CAST teks.");
            $this->assertStringNotContainsString('AS CHAR', $koneksi === 'pgsql_uji' ? $cari : '', 'Postgres tidak boleh memakai CHAR (character(1)).');

            $resolusi = $conn->table('media_berita')
                ->whereRaw('LOWER('.$bentuk.') LIKE ?', ['%cuaca%'])
                ->toSql();

            $this->assertStringContainsString('LOWER('.$bentuk.') LIKE ?', $resolusi);
        }

        // Bagian khas MySQL/PG ada di SQL akhir.
        $this->assertStringContainsString('CAST(tag AS TEXT)', DB::connection('pgsql_uji')->table('media_berita')->whereRaw('CAST(tag AS TEXT) LIKE ?', ['%x%'])->toSql());
    }

    public function test_halaman_tag_menampilkan_judul_dan_artikel_dari_tag_multi_kata(): void
    {
        $berita = $this->buatBeritaTerbit([
            'judul' => 'Uji Tag Portabel Cuaca Bandung Raya',
            'tag' => ['Cuaca Bandung Raya', 'BMKG'],
        ]);

        $this->get('/berita/tag/cuaca-bandung-raya')
            ->assertOk()
            ->assertSee('Berita Topik Cuaca Bandung Raya Terbaru')
            ->assertSee('Uji Tag Portabel Cuaca Bandung Raya')
            ->assertSee(route('berita.detail', $berita->slug))
            ->assertSee('1 berita terpercaya di');
    }

    public function test_halaman_tag_asing_tetap_404(): void
    {
        $this->get('/berita/tag/tag-yang-tidak-pernah-ada')->assertNotFound();
    }

    public function test_pencarian_tanpa_kata_kunci_tetap_menemukan_artikel(): void
    {
        $this->buatBeritaTerbit([
            'judul' => 'Uji Pencarian Tag Portabel',
            'ringkasan' => 'Ringkasan uji pencarian.',
            'tag' => ['Cuaca Bandung Raya'],
        ]);

        $this->get('/berita?cari=cuaca')
            ->assertOk()
            ->assertSee('Uji Pencarian Tag Portabel');

        $this->get('/berita?cari=tidakadakata')
            ->assertOk()
            ->assertSee('0 berita');
    }

    // ------------------------------------------------------------- D-24: /og-image

    public function test_og_image_melayani_logo_saat_seo_og_image_kosong(): void
    {
        $this->siapkanDisk();
        $png = base64_decode(self::PNG_1PX);
        Storage::disk('local')->put('pengaturan/logo-uji.png', $png);

        PengaturanSitus::simpan(SeoSitus::KUNCI_LOGO, 'pengaturan/logo-uji.png', SeoSitus::KELOMPOK_BRANDING);
        PengaturanSitus::where('kunci_pengaturan', SeoSitus::KUNCI_SEO_OG_IMAGE)->delete();
        SeoSitus::lupaCache();

        $this->assertNull(SeoSitus::ogImageUrl(), 'Meta harus tetap null agar tidak menempel URL yang salah.');

        $response = $this->get(route('seo.og-image'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertSame($png, $response->getContent());
    }

    public function test_og_image_tidak_pernah_404_saat_semua_aset_branding_kosong(): void
    {
        $this->siapkanDisk();

        foreach ([SeoSitus::KUNCI_SEO_OG_IMAGE, SeoSitus::KUNCI_LOGO, SeoSitus::KUNCI_FAVICON] as $kunci) {
            PengaturanSitus::where('kunci_pengaturan', $kunci)->delete();
        }

        SeoSitus::lupaCache();

        $response = $this->get(route('seo.og-image'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8');
    }

    public function test_head_berita_tidak_memuat_url_og_image_saat_aset_kosong(): void
    {
        $this->buatBeritaTerbit();

        PengaturanSitus::where('kunci_pengaturan', SeoSitus::KUNCI_SEO_OG_IMAGE)->delete();
        SeoSitus::lupaCache();

        $html = $this->get('/berita')->assertOk()->getContent();

        $this->assertStringNotContainsString('/og-image', $html, 'og:image tidak boleh menunjuk rute yang bisa 404.');
    }

    // -------------------------------------------------------------------- bantuan

    private function pasangKoneksiUji(): void
    {
        $dasar = [
            'host' => '127.0.0.1',
            'port' => 5432,
            'database' => 'uji_tanpa_koneksi',
            'username' => 'uji',
            'password' => 'uji',
            'charset' => 'utf8',
            'prefix' => '',
        ];

        config([
            'database.connections.mysql_uji' => array_merge($dasar, ['driver' => 'mysql', 'port' => 3306, 'search_path' => null, 'sslmode' => null]),
            'database.connections.pgsql_uji' => array_merge($dasar, ['driver' => 'pgsql']),
        ]);

        DB::purge('mysql_uji');
        DB::purge('pgsql_uji');
    }

    private function siapkanDisk(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local']);
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function buatBeritaTerbit(array $atribut = []): Berita
    {
        $kategori = KategoriBerita::first() ?? KategoriBerita::create([
            'nama_kategori' => 'Kategori Tag Portabel',
            'slug' => 'kategori-tag-portabel-'.Str::lower(Str::random(6)),
        ]);

        $penulis = Pengguna::first() ?? Pengguna::create([
            'peran_id' => Peran::where('slug', 'super-admin')->value('id') ?? Peran::query()->value('id'),
            'nama_lengkap' => 'Penulis Uji Tag',
            'email' => 'tag-'.Str::random(8).'@example.test',
            'kata_sandi' => bcrypt('rahasia'),
        ]);

        return Berita::create(array_merge([
            'kategori_id' => $kategori->id,
            'penulis_id' => $penulis->id,
            'judul' => 'Judul Uji Tag '.Str::random(4),
            'slug' => 'uji-tag-'.Str::lower(Str::random(8)),
            'ringkasan' => 'Ringkasan uji tag portabel.',
            'isi_konten' => '<p>Isi uji tag portabel.</p>',
            'gambar_utama' => 'https://cdn.example.test/utama-uji.jpg',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now()->subMinute(),
            'jumlah_dilihat' => 3,
            'tag' => ['Cuaca Bandung Raya'],
        ], $atribut));
    }
}
