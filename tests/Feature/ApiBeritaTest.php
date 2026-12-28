<?php

namespace Tests\Feature;

use App\Models\Content\Berita;
use App\Models\Content\KategoriBerita;
use App\Models\Core\Pengguna;
use App\Models\Core\Peran;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiBeritaTest extends TestCase
{
    private const KUNCI_LIST = [
        'id',
        'judul',
        'slug',
        'ringkasan',
        'gambar_url',
        'kategori',
        'penulis',
        'wilayah',
        'tag',
        'tanggal_publikasi',
        'url',
        'jumlah_dilihat',
    ];

    private const KUNCI_DETAIL_TAMBAHAN = [
        'isi_konten',
        'isi_konten_html',
        'kutipan',
        'keterangan_gambar',
        'estimasi_menit_baca',
        'sumber_media',
        'url_sumber',
        'diperbarui_pada',
    ];

    private const KUNCI_INTERNAL = [
        'penulis_id',
        'kategori_id',
        'sumber_id',
        'dihapus_pada',
        'sentimen',
        'skor_sentimen',
        'status_publikasi',
        'status_unggulan',
        'status_headline',
        'status_pilihan_editor',
        'dibuat_pada',
        'gambar_utama',
    ];

    private Pengguna $penulis;

    private KategoriBerita $kategori;

    private int $nomor = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Jangan pernah memanggil MinIO sungguhan dari accessor gambar selama test.
        config(['filesystems.default' => 'local']);

        $peran = Peran::query()->where('slug', 'editor-berita')->firstOrFail();

        $this->penulis = Pengguna::create([
            'peran_id' => $peran->id,
            'nama_lengkap' => 'Penulis Uji '.Str::random(4),
            'email' => 'penulis-uji-'.Str::random(8).'@example.test',
            'kata_sandi' => bcrypt('password'),
            'status_aktif' => true,
        ]);

        $this->kategori = KategoriBerita::create([
            'nama_kategori' => 'Kategori Uji '.Str::random(6),
            'slug' => 'kategori-uji-'.Str::random(8),
        ]);
    }

    private function buatBerita(array $atribut = []): Berita
    {
        $this->nomor++;
        $judul = $atribut['judul'] ?? 'Berita Uji '.$this->nomor.' '.Str::random(4);

        return Berita::create(array_merge([
            'kategori_id' => $this->kategori->id,
            'penulis_id' => $this->penulis->id,
            'judul' => $judul,
            'slug' => 'berita-uji-'.$this->nomor.'-'.Str::lower(Str::random(8)),
            'ringkasan' => 'Ringkasan '.$judul,
            'isi_konten' => '<p>Isi konten '.$judul.'</p>',
            'gambar_utama' => 'https://cdn.example.test/gambar-'.$this->nomor.'.jpg',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now()->subMinutes($this->nomor),
            'jumlah_dilihat' => 0,
        ], $atribut));
    }

    private function assertEnvelope422($response): void
    {
        $response->assertStatus(422);
        $response->assertJson([
            'sukses' => false,
            'pesan' => 'Parameter tidak valid',
        ]);
        $this->assertIsArray($response->json('errors'));
        $this->assertNotEmpty($response->json('errors'));
    }

    public function test_list_200_envelope_dan_shape_pagination(): void
    {
        $this->buatBerita();

        $response = $this->getJson('/api/v1/berita');

        $response->assertOk();
        $response->assertJson([
            'sukses' => true,
        ]);
        $response->assertJsonStructure([
            'sukses',
            'pesan',
            'data' => [
                'current_page',
                'data',
                'first_page_url',
                'from',
                'last_page',
                'last_page_url',
                'links',
                'next_page_url',
                'path',
                'per_page',
                'prev_page_url',
                'to',
                'total',
            ],
        ]);

        // data.data harus array item langsung, bukan paginator bersarang (data.data.data).
        $this->assertIsArray($response->json('data.data'));
        $this->assertArrayNotHasKey('data', $response->json('data.data.0'));
        $this->assertSame(10, $response->json('data.per_page'));
        $this->assertGreaterThanOrEqual(1, $response->json('data.total'));
    }

    public function test_item_list_hanya_key_kontrak_tanpa_field_internal(): void
    {
        $this->buatBerita();

        $item = $this->getJson('/api/v1/berita')->assertOk()->json('data.data.0');

        $this->assertIsArray($item);

        $kunci = array_keys($item);
        sort($kunci);
        $harapan = self::KUNCI_LIST;
        sort($harapan);

        $this->assertSame($harapan, $kunci, 'Key item list tidak sesuai kontrak.');

        foreach (self::KUNCI_INTERNAL as $internal) {
            $this->assertArrayNotHasKey($internal, $item, "Field internal {$internal} bocor di list.");
        }

        $this->assertArrayNotHasKey('isi_konten', $item);
    }

    public function test_tanggal_wib_url_absolut_dan_relasi(): void
    {
        $berita = $this->buatBerita(['tanggal_publikasi' => now()->addMinutes(30)]);

        $items = $this->getJson('/api/v1/berita?per_page=50')->assertOk()->json('data.data');
        $item = collect($items)->firstWhere('slug', $berita->slug);
        $this->assertNotNull($item, 'Artikel uji tidak ditemukan di list.');

        $this->assertMatchesRegularExpression('/\+07:00$/', (string) $item['tanggal_publikasi']);
        $this->assertSame(
            Berita::whereKey($berita->id)->first()
                ->tanggal_publikasi->copy()->setTimezone('Asia/Jakarta')->toIso8601String(),
            $item['tanggal_publikasi']
        );

        $this->assertSame(route('berita.detail', $berita->slug), $item['url']);
        $this->assertStringStartsWith('http', $item['url']);

        $this->assertSame($this->kategori->id, $item['kategori']['id']);
        $this->assertSame($this->kategori->nama_kategori, $item['kategori']['nama_kategori']);
        $this->assertSame($this->kategori->slug, $item['kategori']['slug']);

        $this->assertSame($this->penulis->id, $item['penulis']['id']);
        $this->assertSame($this->penulis->nama_lengkap, $item['penulis']['nama_lengkap']);

        // Relasi penulis null-safe: penulis di-soft-delete => relasi null, bukan error.
        $this->penulis->delete();

        $items = $this->getJson('/api/v1/berita?per_page=50')->assertOk()->json('data.data');
        $item = collect($items)->firstWhere('slug', $berita->slug);
        $this->assertNotNull($item);
        $this->assertNull($item['penulis'], 'Penulis terhapus seharusnya null, bukan error.');
    }

    public function test_batas_per_page_dan_page(): void
    {
        $this->buatBerita();

        $response = $this->getJson('/api/v1/berita?per_page=1');
        $response->assertOk();
        $this->assertSame(1, $response->json('data.per_page'));
        $this->assertLessThanOrEqual(1, count($response->json('data.data')));

        $response = $this->getJson('/api/v1/berita?per_page=50');
        $response->assertOk();
        $this->assertSame(50, $response->json('data.per_page'));

        // per_page kosong -> default 10.
        $response = $this->getJson('/api/v1/berita?per_page=');
        $response->assertOk();
        $this->assertSame(10, $response->json('data.per_page'));

        foreach (['abc', '0', '51', '500', '1.5', '-3'] as $nilai) {
            $this->assertEnvelope422($this->getJson('/api/v1/berita?per_page='.$nilai));
        }

        $this->assertEnvelope422($this->getJson('/api/v1/berita?page=0'));
        $this->assertEnvelope422($this->getJson('/api/v1/berita?page=abc'));
    }

    public function test_urut_invalid_422_dan_populer_berdasarkan_jumlah_dilihat(): void
    {
        $this->assertEnvelope422($this->getJson('/api/v1/berita?urut=basi'));

        $this->buatBerita(['judul' => 'Populer Rendah', 'jumlah_dilihat' => 5]);
        $this->buatBerita(['judul' => 'Populer Tinggi', 'jumlah_dilihat' => 999]);
        $this->buatBerita(['judul' => 'Populer Sedang', 'jumlah_dilihat' => 77]);

        $response = $this->getJson('/api/v1/berita?urut=populer&kategori='.$this->kategori->slug.'&per_page=50');
        $response->assertOk();

        $judul = array_column($response->json('data.data'), 'judul');
        $this->assertSame(
            ['Populer Tinggi', 'Populer Sedang', 'Populer Rendah'],
            array_slice($judul, 0, 3)
        );

        $views = array_column($response->json('data.data'), 'jumlah_dilihat');
        $desc = $views;
        rsort($desc);
        $this->assertSame($desc, $views, 'urut=populer harus descending jumlah_dilihat.');
    }

    public function test_filter_kategori_wilayah_tag_dan_cari(): void
    {
        $tagUnik = 'Ekonomi Kreatif '.Str::random(4);
        $berita = $this->buatBerita([
            'wilayah' => 'Kota Depok',
            'tag' => [$tagUnik, 'Pariwisata'],
        ]);

        // Kategori
        $response = $this->getJson('/api/v1/berita?kategori='.$this->kategori->slug.'&per_page=50');
        $response->assertOk();
        foreach ($response->json('data.data') as $item) {
            $this->assertSame($this->kategori->slug, $item['kategori']['slug']);
        }
        $this->assertContains($berita->slug, array_column($response->json('data.data'), 'slug'));

        // Wilayah
        $response = $this->getJson('/api/v1/berita?wilayah=Kota%20Depok&per_page=50');
        $response->assertOk();
        foreach ($response->json('data.data') as $item) {
            $this->assertSame('Kota Depok', $item['wilayah']);
        }
        $this->assertContains($berita->slug, array_column($response->json('data.data'), 'slug'));

        // 'Semua Wilayah' diabaikan (tidak memfilter apa pun).
        $response = $this->getJson('/api/v1/berita?wilayah=Semua%20Wilayah&per_page=50');
        $response->assertOk();
        $this->assertGreaterThan(0, count($response->json('data.data')));

        // Tag (berspasi) via whereJsonContains
        $response = $this->getJson('/api/v1/berita?tag='.rawurlencode($tagUnik).'&per_page=50');
        $response->assertOk();
        $this->assertSame(
            [$berita->slug],
            array_column($response->json('data.data'), 'slug'),
            'Filter tag harus hanya mengembalikan artikel bertag tersebut.'
        );

        // cari: judul
        $token = 'TokenJudul'.Str::random(6);
        $dicari = $this->buatBerita(['judul' => 'Laporan '.$token.' Hari Ini']);
        $response = $this->getJson('/api/v1/berita?cari='.$token.'&per_page=50');
        $response->assertOk();
        $this->assertContains($dicari->slug, array_column($response->json('data.data'), 'slug'));

        // cari: ringkasan
        $token = 'TokenRingkas'.Str::random(6);
        $dicari = $this->buatBerita(['ringkasan' => 'Ringkasan memuat '.$token]);
        $response = $this->getJson('/api/v1/berita?cari='.$token.'&per_page=50');
        $response->assertOk();
        $this->assertContains($dicari->slug, array_column($response->json('data.data'), 'slug'));

        // cari: wilayah
        $token = 'TokenWilayah'.Str::random(6);
        $dicari = $this->buatBerita(['wilayah' => 'Kawasan '.$token]);
        $response = $this->getJson('/api/v1/berita?cari='.$token.'&per_page=50');
        $response->assertOk();
        $this->assertContains($dicari->slug, array_column($response->json('data.data'), 'slug'));

        // cari: tag
        $token = 'TokenTag'.Str::random(6);
        $dicari = $this->buatBerita(['tag' => [$token]]);
        $response = $this->getJson('/api/v1/berita?cari='.$token.'&per_page=50');
        $response->assertOk();
        $this->assertContains($dicari->slug, array_column($response->json('data.data'), 'slug'));

        // cari: nama kategori
        $kategoriKhusus = KategoriBerita::create([
            'nama_kategori' => 'Kategori Cari '.Str::random(6),
            'slug' => 'kategori-cari-'.Str::random(6),
        ]);
        $dicari = $this->buatBerita(['kategori_id' => $kategoriKhusus->id]);
        $response = $this->getJson('/api/v1/berita?cari='.rawurlencode($kategoriKhusus->nama_kategori).'&per_page=50');
        $response->assertOk();
        $this->assertContains($dicari->slug, array_column($response->json('data.data'), 'slug'));
    }

    public function test_next_prev_page_url_mempertahankan_query(): void
    {
        $this->buatBerita();
        $this->buatBerita();
        $this->buatBerita();

        $url = '/api/v1/berita?kategori='.$this->kategori->slug.'&per_page=2';
        $halaman1 = $this->getJson($url.'&page=1')->assertOk();
        $this->assertSame(2, $halaman1->json('data.per_page'));
        $this->assertNotNull($halaman1->json('data.next_page_url'));
        $this->assertStringContainsString('per_page=2', $halaman1->json('data.next_page_url'));
        $this->assertStringContainsString('kategori='.$this->kategori->slug, $halaman1->json('data.next_page_url'));

        $halaman2 = $this->getJson($url.'&page=2')->assertOk();
        $this->assertNotNull($halaman2->json('data.prev_page_url'));
        $this->assertStringContainsString('per_page=2', $halaman2->json('data.prev_page_url'));
        $this->assertStringContainsString('kategori='.$this->kategori->slug, $halaman2->json('data.prev_page_url'));
    }

    public function test_hanya_published_tampil_di_list(): void
    {
        $token = 'Status'.$this->kategori->slug;
        $terbit = $this->buatBerita(['judul' => 'Terbit '.$token]);
        $draf = $this->buatBerita(['judul' => 'Draf '.$token, 'status_publikasi' => 'draft']);
        $arsip = $this->buatBerita(['judul' => 'Arsip '.$token, 'status_publikasi' => 'archived']);

        $response = $this->getJson('/api/v1/berita?cari='.rawurlencode($token).'&per_page=50');
        $response->assertOk();

        $slug = array_column($response->json('data.data'), 'slug');
        $this->assertContains($terbit->slug, $slug);
        $this->assertNotContains($draf->slug, $slug);
        $this->assertNotContains($arsip->slug, $slug);
    }

    public function test_detail_200_field_lengkap_tanpa_internal(): void
    {
        $berita = $this->buatBerita([
            'kutipan' => 'Kutipan uji',
            'keterangan_gambar' => 'Keterangan gambar uji',
            'sumber_media' => 'Antara',
            'url_sumber' => 'https://contoh.test/sumber',
            'tag' => ['Satu', 'Dua'],
        ]);

        $response = $this->getJson('/api/v1/berita/'.$berita->slug);
        $response->assertOk();
        $response->assertJson([
            'sukses' => true,
        ]);

        $data = $response->json('data');
        $this->assertIsArray($data);

        $harapan = array_merge(self::KUNCI_LIST, self::KUNCI_DETAIL_TAMBAHAN);
        $kunci = array_keys($data);
        sort($kunci);
        sort($harapan);
        $this->assertSame($harapan, $kunci, 'Key detail tidak sesuai kontrak.');

        foreach (self::KUNCI_INTERNAL as $internal) {
            $this->assertArrayNotHasKey($internal, $data, "Field internal {$internal} bocor di detail.");
        }

        $this->assertSame('<p>Isi konten '.$berita->judul.'</p>', $data['isi_konten']);
        $this->assertSame('Kutipan uji', $data['kutipan']);
        $this->assertSame(['Satu', 'Dua'], $data['tag']);
        $this->assertIsInt($data['estimasi_menit_baca']);
        $this->assertMatchesRegularExpression('/\+07:00$/', (string) $data['diperbarui_pada']);
    }

    public function test_detail_404_untuk_slug_tidak_ada_draft_dan_arsip(): void
    {
        $draf = $this->buatBerita(['status_publikasi' => 'draft']);
        $arsip = $this->buatBerita(['status_publikasi' => 'archived']);

        foreach (['slug-tidak-ada-'.Str::random(8), $draf->slug, $arsip->slug] as $slug) {
            $response = $this->getJson('/api/v1/berita/'.$slug);
            $response->assertStatus(404);
            $response->assertJson([
                'sukses' => false,
                'pesan' => 'Berita tidak ditemukan',
            ]);
        }
    }

    public function test_detail_tidak_menaikkan_jumlah_dilihat(): void
    {
        $berita = $this->buatBerita(['jumlah_dilihat' => 1234]);

        $this->getJson('/api/v1/berita/'.$berita->slug)->assertOk();
        $this->getJson('/api/v1/berita/'.$berita->slug)->assertOk();

        $this->assertSame(1234, (int) Berita::whereKey($berita->id)->value('jumlah_dilihat'));
    }

    public function test_rate_limit_header_api_berita(): void
    {
        $response = $this->getJson('/api/v1/berita');
        $response->assertOk();
        $response->assertHeader('X-RateLimit-Limit', '60');
    }

    public function test_regresi_endpoint_lain_dan_halaman_publik(): void
    {
        foreach (['/api/v1/pengaturan', '/api/v1/galeri', '/api/v1/unduhan'] as $url) {
            $this->getJson($url)->assertOk()->assertJson(['sukses' => true]);
        }

        $this->get('/sitemap.xml')->assertOk();

        $berita = $this->buatBerita();

        $this->get('/berita')->assertOk();
        $this->get('/berita/'.$berita->slug)->assertOk();
    }
}