<?php

namespace Tests\Feature;

use App\Livewire\Backend\Berita\BeritaIntegrasi;
use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronBatch;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\BeritaSumberKeyword;
use App\Models\Content\KategoriBerita;
use App\Models\Core\Pengguna;
use App\Models\Core\PengaturanSitus;
use App\Services\Berita\SinkronkanBeritaSumber;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Integrasi sumber nyata Simanis / Infomugi (mode keyword → news).
 *
 * Bentuk fixture mengikuti respons asli yang diverifikasi PM pada 2026-11-29:
 * - parent: /api/v1/simanis/keywords → data.items[] (id, label, query, category)
 * - detail: /api/v1/simanis/keywords/{id}/news?month=YYYY-MM&per_page=20
 *   → data.items[] + data.pagination
 * Tidak ada panggilan jaringan/API berbayar; semua respons di-fake.
 */
class BeritaIntegrasiSimanisTest extends TestCase
{
    private const BASE = 'https://example.com';

    private function admin(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    private function kategori(): KategoriBerita
    {
        return KategoriBerita::query()->firstOrFail();
    }

    /**
     * @return array<string,mixed>
     */
    private function presetMapping(): array
    {
        return [
            'judul' => 'generated_title|title',
            'isi' => 'content',
            'ringkasan' => 'summary',
            'tanggal' => 'published_at',
            'gambar' => 'image_url',
            'gambar_credit' => 'credit|image_credit',
            'url' => 'source_url',
            'sumber_id' => 'id',
            'sumber_media' => 'source_name',
            'sentimen' => 'sentiment',
            'skor_sentimen' => 'sentiment_score',
            'nama_penerbit' => 'author',
            'tag' => ['keyword', '__parent.category'],
        ];
    }

    /**
     * @param  array<string,mixed>  $tambahan
     */
    private function sumberSimanis(array $tambahan = []): BeritaSumber
    {
        return BeritaSumber::create(array_merge([
            'nama' => 'Simanis Uji',
            'jenis' => BeritaSumber::JENIS_JSON,
            'endpoint' => '/api/v1/simanis/keywords',
            'base_url' => self::BASE,
            'mode' => BeritaSumber::MODE_KEYWORD_NEWS,
            'parent_path' => '/api/v1/simanis/keywords',
            'parent_items_path' => 'data.items',
            'detail_path' => '/api/v1/simanis/keywords/{id}/news',
            'items_path' => 'data.items',
            'detail_query' => ['month' => '{bulan}', 'per_page' => '20'],
            'mode_bulan' => BeritaSumber::MODE_BULAN_BERJALAN,
            'batas_keyword' => 5,
            'maks_halaman_per_keyword' => 1,
            'bulan_sumber_halaman' => true,
            'bersihkan_boilerplate' => true,
            'metode' => 'GET',
            'auth_tipe' => BeritaSumber::AUTH_NONE,
            'mapping' => $this->presetMapping(),
            'mapping_kategori' => ['instansi' => $this->kategori()->id],
            'kategori_id' => $this->kategori()->id,
            'penulis_id' => $this->admin()->id,
            'batas_per_run' => 10,
            'maks_halaman' => 1,
            'aktif' => true,
            'sinkron_otomatis' => false,
            'url_artikel_dedup' => true,
            'auto_rewrite' => false,
            'gaya_bahasa' => 'jurnalistik',
        ], $tambahan));
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function parentSimanis(string $id, string $label, string $category = 'instansi'): array
    {
        return [
            'id' => $id,
            'label' => $label,
            'query' => $label,
            'exclude_query' => null,
            'category' => $category,
            'last_grabbed_at' => '2026-11-28T12:00:00+07:00',
        ];
    }

    /**
     * @param  array<string,mixed>  $tambahan
     * @return array<string,mixed>
     */
    private function itemSimanis(string $id, array $tambahan = []): array
    {
        return array_merge([
            'id' => $id,
            'title' => 'Judul Asli ' . $id,
            'generated_title' => null,
            'content' => '<a href="https://www.antaranews.com/">Terkini</a> _ **Jakarta** '
                . '<span>Minggu 09 Agu 2026, 14:17 WIB</span>'
                . '<p>Paragraf isi berita eksternal ' . $id . ' yang cukup panjang untuk lolos ambang rewrite. '
                . 'Kalimat tambahan agar panjang naskah melewati seratus karakter setelah dibersihkan. '
                . '<a href="https://www.antaranews.com/berita/' . $id . '">tautan badan</a></p>'
                . '<p>Terkait Terpopuler</p><p>Topik Terkait</p><p>Berita Terkini</p>'
                . '<p>COPYRIGHT © ANTARA</p>',
            'summary' => 'Ringkasan berita ' . $id,
            'ai_analysis' => null,
            'image_url' => 'https://cdn.antaranews.com/' . $id . '.jpg',
            'source_name' => 'ANTARA News',
            'source_url' => 'https://www.antaranews.com/berita/' . $id,
            'author' => 'Redaksi Antara',
            'keyword' => 'infrastruktur',
            'published_at' => '2026-11-28T10:00:00+07:00',
            'extracted_at' => '2026-11-28T11:00:00+07:00',
            'sentiment' => 'positive',
            'sentiment_score' => 0.87,
            'sentiment_confidence' => 0.9,
            'status' => 'processed',
            'notes' => null,
        ], $tambahan);
    }

    /**
     * Fake endpoint parent + detail dengan callback per (id, halaman).
     *
     * @param  array<int,array<string,mixed>>  $parents
     * @param  callable(string,int,array<string,mixed>):array<int,array<string,mixed>>  $detail
     */
    private function fakeSimanis(array $parents, callable $detail): void
    {
        Http::fake(function (Request $request) use ($parents, $detail) {
            $url = $request->url();
            $path = (string) parse_url($url, PHP_URL_PATH);
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

            if (preg_match('~^/api/v1/simanis/keywords/([^/]+)/news$~', $path, $cocok) === 1) {
                $halaman = max(1, (int) ($query['page'] ?? 1));
                $item = $detail(urldecode($cocok[1]), $halaman, $query);

                return Http::response([
                    'data' => [
                        'keyword' => null,
                        'filters' => $query,
                        'available_media' => ['ANTARA News'],
                        'pagination' => [
                            'total' => count($item),
                            'per_page' => 20,
                            'current_page' => $halaman,
                            'last_page' => 2,
                            'from' => 1,
                            'to' => count($item),
                        ],
                        'items' => $item,
                    ],
                ]);
            }

            if ($path === '/api/v1/simanis/keywords') {
                return Http::response([
                    'data' => ['total' => count($parents), 'items' => $parents],
                ]);
            }

            return Http::response(['message' => 'not found'], 404);
        });
    }

    /**
     * FR-19.5 §25.3.1 — `dipilih` sekarang berarti "diaktifkan untuk integrasi
     * otomatis": sinkron tanpa seleksi eksplisit hanya memakai baris berstatus aktif
     * dan tidak lagi jatuh ke `batas_keyword` teratas. Helper ini mengisi baris
     * tersebut dari daftar parent yang di-fake (setara langkah Sinkron Keyword +
     * mencentang keyword di tab Keyword).
     *
     * @param  array<int,array<string,mixed>>  $parents
     */
    private function aktifkanKeyword(BeritaSumber $sumber, array $parents): void
    {
        foreach ($parents as $parent) {
            BeritaSumberKeyword::query()->updateOrCreate(
                [
                    'berita_sumber_id' => (string) $sumber->id,
                    'keyword_id' => (string) $parent['id'],
                ],
                [
                    'label' => (string) ($parent['label'] ?? ''),
                    'query' => (string) ($parent['query'] ?? ''),
                    'category' => (string) ($parent['category'] ?? ''),
                    'last_grabbed_at' => $parent['last_grabbed_at'] ?? null,
                    'dipilih' => true,
                    'sinkron_pada' => now(),
                ]
            );
        }
    }

    /**
     * Sumber keyword_news yang keyword-nya sudah DIANGKETKAN untuk integrasi
     * otomatis (§25.3.1). Tanpa angketaan, sinkron tidak mengambil apa pun.
     *
     * @param  array<int,array<string,mixed>>  $parents
     * @param  array<string,mixed>  $tambahan
     */
    private function sumberSimanisAktif(array $parents, array $tambahan = []): BeritaSumber
    {
        $sumber = $this->sumberSimanis($tambahan);
        $this->aktifkanKeyword($sumber, $parents);

        return $sumber;
    }

    public function test_preset_simanis_mengisi_form_dan_tersimpan_utuh(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(BeritaIntegrasi::class)
            ->call('bukaFormTambah')
            ->call('terapkanPresetSimanis')
            ->assertSet('nama', 'Simanis (Infomugi)')
            ->assertSet('jenis', 'json')
            ->assertSet('endpoint', '/api/v1/simanis/keywords')
            ->assertSet('baseUrl', '')
            ->assertSet('mode', 'keyword_news')
            ->assertSet('parentPath', '/api/v1/simanis/keywords')
            ->assertSet('parentItemsPath', 'data.items')
            ->assertSet('detailPath', '/api/v1/simanis/keywords/{id}/news')
            ->assertSet('itemsPath', 'data.items')
            ->assertSet('detailQueryJson', '{"month":"{bulan}","per_page":"20"}')
            ->assertSet('modeBulan', 'berjalan')
            ->assertSet('batasKeyword', '5')
            ->assertSet('maksHalamanPerKeyword', '1')
            ->assertSet('batasPerRun', '10')
            ->assertSet('mappingJudul', 'generated_title|title')
            ->assertSet('mappingIsi', 'content')
            ->assertSet('mappingGambar', 'image_url')
            ->assertSet('mappingGambarCredit', 'credit|image_credit')
            ->assertSet('mappingSentimen', 'sentiment')
            ->assertSet('mappingSkorSentimen', 'sentiment_score')
            ->assertSet('mappingNamaPenerbit', 'author')
            ->assertSet('mappingSumberMedia', 'source_name')
            ->assertSet('mappingTag', 'keyword, __parent.category')
            ->assertSet('bersihkanBoilerplate', true)
            ->assertSet('autoRewrite', true);

        Livewire::test(BeritaIntegrasi::class)
            ->call('bukaFormTambah')
            ->call('terapkanPresetSimanis')
            ->set('kategoriId', $this->kategori()->id)
            ->set('penulisId', $this->admin()->id)
            ->call('simpan')
            ->assertHasNoErrors();

        $sumber = BeritaSumber::query()->where('nama', 'Simanis (Infomugi)')->firstOrFail();

        $this->assertSame('json', $sumber->jenis);
        $this->assertSame('keyword_news', $sumber->mode);
        $this->assertNull($sumber->base_url);
        $this->assertSame('/api/v1/simanis/keywords/{id}/news', $sumber->detail_path);
        $this->assertSame(['month' => '{bulan}', 'per_page' => '20'], $sumber->detail_query);
        $this->assertSame('generated_title|title', $sumber->mapping['judul'] ?? null);
        $this->assertSame(['keyword', '__parent.category'], $sumber->mapping['tag'] ?? null);
        $this->assertTrue((bool) $sumber->bersihkan_boilerplate);
        // base_url kosong = ikut pengaturan global (bawaan Simanis/Infomugi).
        $this->assertSame(BeritaSumber::BASE_URL_BAWAAN, $sumber->baseUrlEfektif());
    }

    public function test_keyword_news_menggabungkan_parent_dan_memakai_parameter_halaman(): void
    {
        $parents = [
            $this->parentSimanis('11111111-1111-4111-8111-111111111111', 'infrastruktur'),
            $this->parentSimanis('22222222-2222-4222-8222-222222222222', 'pendidikan'),
        ];

        $halamanDiminta = [];

        $this->fakeSimanis($parents, function (string $id, int $halaman, array $query) use (&$halamanDiminta) {
            $halamanDiminta[$id][] = $halaman;

            $this->assertSame('2026-11', $query['month'] ?? null);

            return [$this->itemSimanis($id . '-hal-' . $halaman, [
                'title' => 'Berita ' . $id . ' halaman ' . $halaman,
            ])];
        });

        $sumber = $this->sumberSimanis([
            'maks_halaman_per_keyword' => 2,
            'mode_bulan' => BeritaSumber::MODE_BULAN_TETAP,
            'bulan_tetap' => '2026-11',
        ]);
        $this->aktifkanKeyword($sumber, $parents);

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($sumber);

        $this->assertSame(BeritaSinkronBatch::STATUS_SELESAI, $batch->status);
        $this->assertSame(4, $batch->diimpor);
        $this->assertSame(0, Berita::query()->where('sumber_media', 'ANTARA News')->count());
        $this->assertSame(4, BeritaSinkronItem::query()->where('sumber_nama', 'ANTARA News')->count());
        $this->assertSame([1, 2], array_values(array_unique($halamanDiminta[$parents[0]['id']])));
        // 1 panggilan parent + 2 keyword × 2 halaman.
        Http::assertSentCount(5);
    }

    public function test_panel_langkah_satu_memuat_keyword_walau_kandidatnya_nol(): void
    {
        $infrastruktur = $this->parentSimanis('11111111-1111-4111-8111-111111111111', 'infrastruktur');
        $kesehatan = $this->parentSimanis('33333333-3333-4333-8333-333333333333', 'kesehatan');

        $this->fakeSimanis([$infrastruktur, $kesehatan], function (string $id) use ($infrastruktur) {
            return $id === $infrastruktur['id']
                ? [$this->itemSimanis('artikel-infrastruktur')]
                : [];
        });

        $sumber = $this->sumberSimanis();
        $this->aktifkanKeyword($sumber, [$infrastruktur, $kesehatan]);

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($sumber);

        $entri = collect($batch->log)->first(fn ($e) => ($e['status'] ?? '') === 'keyword');
        $this->assertNotNull($entri, 'Log batch harus memuat ringkasan Langkah 1 — Keyword.');

        $peta = collect($entri['keywords'] ?? [])->keyBy('id');
        $this->assertCount(2, $peta, 'Keyword tanpa kandidat tetap harus tampil di panel.');
        $this->assertSame(1, (int) $peta[$infrastruktur['id']]['jumlah_kandidat']);
        $this->assertSame(0, (int) $peta[$kesehatan['id']]['jumlah_kandidat']);
        $this->assertSame('2026-11-28T12:00:00+07:00', $peta[$kesehatan['id']]['last_grabbed_at']);
    }

    public function test_judul_memakai_generated_title_lalu_fallback_ke_title(): void
    {
        $parent = $this->parentSimanis('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', 'ekonomi');

        $this->fakeSimanis([$parent], function () {
            return [
                $this->itemSimanis('judul-null'),
                $this->itemSimanis('judul-ai', ['generated_title' => 'Judul Hasil AI']),
            ];
        });

        $sumber = $this->sumberSimanis();
        $this->aktifkanKeyword($sumber, [$parent]);

        app(SinkronkanBeritaSumber::class)->sinkron($sumber);

        $this->assertDatabaseHas('berita_sinkron_item', ['judul_asli' => 'Judul Asli judul-null']);
        $this->assertDatabaseHas('berita_sinkron_item', ['judul_asli' => 'Judul Hasil AI']);
    }

    public function test_published_at_zona_wib_disimpan_sebagai_utc(): void
    {
        $parent = $this->parentSimanis('bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb', 'politik');

        $this->fakeSimanis([$parent], function () {
            return [$this->itemSimanis('zona-wib')];
        });

        app(SinkronkanBeritaSumber::class)->sinkron($this->sumberSimanisAktif([$parent]));

        $item = BeritaSinkronItem::query()->where('sumber_nama', 'ANTARA News')->firstOrFail();

        $this->assertSame(
            '2026-11-28 03:00:00',
            $item->tanggal_sumber->timezone('UTC')->format('Y-m-d H:i:s')
        );
    }

    public function test_sentimen_skor_penerbit_media_dan_tag_terisi(): void
    {
        $parent = $this->parentSimanis('cccccccc-cccc-4ccc-8ccc-cccccccccccc', 'lingkungan');

        $this->fakeSimanis([$parent], function () {
            return [$this->itemSimanis('metadata', [
                'sentiment' => 'negative',
                'sentiment_score' => 1.4, // di luar rentang: harus di-clamp 1.0
            ])];
        });

        app(SinkronkanBeritaSumber::class)->sinkron($this->sumberSimanisAktif([$parent]));

        $item = BeritaSinkronItem::query()->where('sumber_nama', 'ANTARA News')->firstOrFail();

        $this->assertSame('negative', $item->sentimen);
        $this->assertEqualsWithDelta(1.0, (float) $item->skor_sentimen, 0.0001);
        $this->assertSame('Redaksi Antara', $item->nama_penerbit);
        // Tanpa kredit eksplisit, caption memakai nama media sumber (FR-13).
        $this->assertSame('Foto: ANTARA News', $item->caption_gambar);
        $this->assertSame(['infrastruktur', 'instansi'], $item->tag);
    }

    public function test_isi_konten_dibersihkan_dari_navigasi_dan_ekor_situs_lain(): void
    {
        $parent = $this->parentSimanis('dddddddd-dddd-4ddd-8ddd-dddddddddddd', 'hukum');

        $this->fakeSimanis([$parent], function () {
            return [$this->itemSimanis('bersih')];
        });

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($this->sumberSimanisAktif([$parent]));

        $item = BeritaSinkronItem::query()->where('sumber_nama', 'ANTARA News')->firstOrFail();
        $isi = (string) $item->isi_asli;

        $this->assertStringNotContainsString('Terkini', $isi);
        $this->assertStringNotContainsString('Terpopuler', $isi);
        $this->assertStringNotContainsString('Topik Terkait', $isi);
        $this->assertStringNotContainsString('COPYRIGHT', $isi);
        $this->assertStringNotContainsString('antaranews.com/">Terkini', $isi);

        $this->assertStringContainsString('Paragraf isi berita eksternal bersih', $isi);
        // Tautan pada badan berita tetap dipertahankan setelah sanitasi.
        $this->assertStringContainsString('https://www.antaranews.com/berita/bersih', $isi);
        $this->assertStringContainsString('<a ', $isi);

        // FR-14: log per item membuktikan pembersihan benar-benar terjadi dan
        // alasan rewrite tercatat (di sini auto_rewrite sumber dimatikan).
        $entri = collect($batch->log)->firstWhere('status', 'tampung');
        $this->assertNotNull($entri);
        $this->assertTrue((bool) ($entri['bersih'] ?? false));
        $this->assertGreaterThan(0, (int) $entri['char_sebelum_bersih']);
        $this->assertLessThan((int) $entri['char_sebelum_bersih'], (int) $entri['char_sesudah_bersih']);
        $this->assertSame('nonaktif', $entri['rewrite'] ?? null);
        $this->assertSame('Auto rewrite sumber ini dimatikan.', $entri['alasan_rewrite'] ?? null);
    }

    public function test_log_per_item_mencatat_rewrite_dijadwalkan_dan_caption_sumber(): void
    {
        // Job rewrite tidak boleh benar-benar dieksekusi (tidak ada panggilan AI).
        config(['queue.default' => 'database']);
        PengaturanSitus::simpan('integrasi_berita_aktif', '1', 'integrasi_berita');

        $parent = $this->parentSimanis('ffffffff-1111-4111-8111-111111111111', 'infrastruktur');

        $this->fakeSimanis([$parent], function () {
            return [$this->itemSimanis('log-rewrite', ['credit' => 'Dok. Biro Humas'])];
        });

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($this->sumberSimanisAktif([$parent], ['auto_rewrite' => true]));

        $this->assertSame(1, $batch->rewrite_dijadwalkan);

        $entri = collect($batch->log)->firstWhere('status', 'tampung');
        $this->assertNotNull($entri);
        $this->assertTrue((bool) $entri['bersih']);
        $this->assertLessThan((int) $entri['char_sebelum_bersih'], (int) $entri['char_sesudah_bersih']);
        $this->assertSame('dijadwalkan', $entri['rewrite'] ?? null);
        $this->assertNull($entri['alasan_rewrite'] ?? null);
        $this->assertTrue((bool) ($entri['caption_tersedia'] ?? false));
        $this->assertSame('diisi', $entri['alasan_caption'] ?? null);

        $item = BeritaSinkronItem::query()->where('sumber_nama', 'ANTARA News')->firstOrFail();
        $this->assertSame('Foto: Dok. Biro Humas', $item->caption_gambar);
        $this->assertSame(BeritaSinkronItem::REWRITE_DIJADWALKAN, $item->status_rewrite);
        $this->assertSame(0, Berita::query()->where('sumber_media', 'ANTARA News')->count());
    }

    public function test_sinkron_kedua_melewati_semua_item_sebagai_duplikat(): void
    {
        $parent = $this->parentSimanis('eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee', 'olahraga');

        $this->fakeSimanis([$parent], function () {
            return [$this->itemSimanis('dup-1'), $this->itemSimanis('dup-2')];
        });

        $sumber = $this->sumberSimanis();
        $this->aktifkanKeyword($sumber, [$parent]);
        $layanan = app(SinkronkanBeritaSumber::class);

        $pertama = $layanan->sinkron($sumber);
        $this->assertSame(2, $pertama->diimpor);

        $kedua = $layanan->sinkron($sumber->refresh());
        $this->assertSame(0, $kedua->diimpor);
        $this->assertSame(2, $kedua->dilewati_duplikat);
        $this->assertSame(2, BeritaSinkronItem::query()->where('sumber_nama', 'ANTARA News')->count());
    }

    /**
     * FR-19.5 §25.3.1 — tidak ada keyword yang diaktifkan = tidak ada panggilan
     * API sama sekali dan tidak ada baris penampungan (fallback `batas_keyword`
     * teratas dihapus).
     */
    public function test_tanpa_keyword_aktif_sinkron_tanpa_panggilan_api_dan_tanpa_baris(): void
    {
        $parents = [
            $this->parentSimanis('aaaaaaaa-0000-4000-8000-000000000001', 'satu'),
            $this->parentSimanis('aaaaaaaa-0000-4000-8000-000000000002', 'dua'),
        ];

        $this->fakeSimanis($parents, function (string $id) {
            return [$this->itemSimanis($id)];
        });

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($this->sumberSimanis());

        $this->assertSame(0, (int) $batch->diimpor);
        $this->assertSame(0, (int) $batch->total_ditemukan);
        $this->assertSame(0, BeritaSinkronItem::query()->count());
        Http::assertSentCount(0);

        $alasan = collect($batch->log)->firstWhere('judul', 'Keyword otomatis')['alasan'] ?? '';
        $this->assertStringContainsString('Belum ada keyword yang diaktifkan', $alasan);
    }

    /**
     * FR-19.5 §25.3.1 — hanya keyword berstatus aktif yang ditarik; keyword lain
     * tidak disentuh meski tersedia di endpoint parent.
     */
    public function test_hanya_keyword_aktif_yang_ditarik(): void
    {
        $parents = [];
        for ($i = 1; $i <= 5; $i++) {
            $parents[] = $this->parentSimanis(sprintf('ffffffff-ffff-4fff-8fff-%012d', $i), 'keyword-' . $i);
        }

        $this->fakeSimanis($parents, function (string $id) {
            return [$this->itemSimanis($id)];
        });

        $sumber = $this->sumberSimanis(['batas_keyword' => 2]);
        $this->aktifkanKeyword($sumber, array_slice($parents, 0, 2));

        app(SinkronkanBeritaSumber::class)->sinkron($sumber);

        // 1 panggilan daftar keyword + hanya 2 detail keyword aktif.
        Http::assertSentCount(3);
        $this->assertSame(2, BeritaSinkronItem::query()->where('sumber_nama', 'ANTARA News')->count());
    }

    public function test_semua_artikel_hasil_sinkron_menunggu_di_penampungan(): void
    {
        $parents = [
            $this->parentSimanis('99999999-9999-4999-8999-999999999991', 'satu'),
            $this->parentSimanis('99999999-9999-4999-8999-999999999992', 'dua'),
        ];

        $this->fakeSimanis($parents, function (string $id) {
            return [$this->itemSimanis($id)];
        });

        app(SinkronkanBeritaSumber::class)->sinkron($this->sumberSimanisAktif($parents));

        $daftar = BeritaSinkronItem::query()->where('sumber_nama', 'ANTARA News')->get();

        $this->assertCount(2, $daftar);
        foreach ($daftar as $item) {
            $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, $item->status);
        }
        $this->assertSame(0, Berita::query()->where('sumber_media', 'ANTARA News')->count());
    }

    public function test_sinkron_keyword_menyimpan_daftar_idempoten_dan_hanya_menarik_terpilih(): void
    {
        $this->actingAs($this->admin());

        $parents = [
            $this->parentSimanis('kw-a', 'Alpha'),
            $this->parentSimanis('kw-b', 'Beta', 'instansi nasional'),
        ];

        $this->fakeSimanis($parents, fn (string $id) => [$this->itemSimanis('news-' . $id)]);

        $sumber = $this->sumberSimanis(['batas_keyword' => 1]);

        Livewire::test(BeritaIntegrasi::class)
            ->call('sinkronKeyword', $sumber->id)
            ->assertSet('tabAktif', 'keyword')
            ->assertSet('keywordSumberId', (string) $sumber->id)
            ->assertSet('pesanKeywordError', '')
            ->assertSet('pesanKeywordInfo', '2 keyword ditambahkan/diperbarui dari endpoint sumber.')
            ->assertSee('Alpha')
            ->assertSee('kw-a')
            ->assertSee('Beta')
            ->assertSee('Aktifkan hasil filter');

        $this->assertSame(2, BeritaSumberKeyword::query()->where('berita_sumber_id', $sumber->id)->count());
        $this->assertSame(0, BeritaSumberKeyword::query()->where('berita_sumber_id', $sumber->id)->where('dipilih', true)->count());

        $barisAlpha = BeritaSumberKeyword::query()
            ->where('berita_sumber_id', $sumber->id)
            ->where('keyword_id', 'kw-a')
            ->firstOrFail();
        $this->assertSame('Alpha', $barisAlpha->query);
        $this->assertSame('instansi', $barisAlpha->category);
        $this->assertNotNull($barisAlpha->last_grabbed_at);

        // Idempoten: sinkron ulang tidak menggandakan baris dan tidak
        // menghapus pilihan manual.
        BeritaSumberKeyword::query()
            ->where('berita_sumber_id', $sumber->id)
            ->where('keyword_id', 'kw-a')
            ->update(['dipilih' => true]);

        Livewire::test(BeritaIntegrasi::class)
            ->call('sinkronKeyword', $sumber->id)
            ->assertSet('pesanKeywordError', '');

        $this->assertSame(2, BeritaSumberKeyword::query()->where('berita_sumber_id', $sumber->id)->count());
        $this->assertTrue((bool) BeritaSumberKeyword::query()
            ->where('berita_sumber_id', $sumber->id)
            ->where('keyword_id', 'kw-a')
            ->value('dipilih'));

        // Pilih keyword kedua lalu tarik news: hanya 2 id terpilih, dan seleksi
        // eksplisit TIDAK dipotong batas_keyword (di sini batas_keyword=1).
        Livewire::test(BeritaIntegrasi::class)
            ->call('sinkronKeyword', $sumber->id)
            ->call('toggleKeyword', 'kw-b')
            ->call('sinkronKeywordTerpilih')
            ->assertSet('tabAktif', 'penampungan')
            ->assertHasNoErrors();

        $idNews = collect(Http::recorded())
            ->map(fn (array $pasangan): string => (string) parse_url($pasangan[0]->url(), PHP_URL_PATH))
            ->filter(fn (string $path): bool => str_ends_with($path, '/news'))
            ->values();

        $this->assertCount(2, $idNews);
        $this->assertTrue($idNews->contains(fn (string $path): bool => str_contains($path, '/keywords/kw-a/news')));
        $this->assertTrue($idNews->contains(fn (string $path): bool => str_contains($path, '/keywords/kw-b/news')));
        $this->assertFalse($idNews->contains(fn (string $path): bool => str_contains($path, '/keywords/kw-c/news')));

        $batch = BeritaSinkronBatch::query()->orderByDesc('dibuat_pada')->firstOrFail();
        $log = collect((array) $batch->log);

        $this->assertTrue($log->contains(fn ($entri): bool => ($entri['status'] ?? '') === 'keyword'
            && ($entri['judul'] ?? '') === 'sinkron keyword: 1 item'
            && ($entri['keyword_id'] ?? '') === 'kw-a'));
        $this->assertTrue($log->contains(fn ($entri): bool => ($entri['status'] ?? '') === 'keyword'
            && ($entri['judul'] ?? '') === 'sinkron keyword: 1 item'
            && ($entri['keyword_id'] ?? '') === 'kw-b'));

        $this->assertSame(2, BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->count());

        $atribusi = BeritaSinkronItem::query()
            ->where('berita_sumber_id', $sumber->id)
            ->pluck('keyword_label', 'keyword_id')
            ->all();
        $this->assertSame(['kw-a' => 'Alpha', 'kw-b' => 'Beta'], $atribusi);
    }

    public function test_pilih_semua_hasil_filter_hanya_memilih_baris_yang_tampil(): void
    {
        $this->actingAs($this->admin());

        $sumber = $this->sumberSimanis(['batas_keyword' => 5]);

        foreach ([
            ['kw-a', 'Alpha', 'instansi'],
            ['kw-b', 'Beta', 'instansi'],
            ['kw-c', 'Gamma', 'tematik'],
        ] as [$id, $label, $kategori]) {
            BeritaSumberKeyword::create([
                'berita_sumber_id' => $sumber->id,
                'keyword_id' => $id,
                'label' => $label,
                'category' => $kategori,
                'dipilih' => false,
                'sinkron_pada' => now(),
            ]);
        }

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'keyword')
            ->set('cariKeyword', '')
            ->set('filterKategoriKeyword', 'instansi')
            ->call('pilihSemuaKeyword')
            ->assertSee('2 diaktifkan dari 3');

        $dipilih = BeritaSumberKeyword::query()
            ->where('berita_sumber_id', $sumber->id)
            ->where('dipilih', true)
            ->pluck('keyword_id')
            ->all();

        sort($dipilih);
        $this->assertSame(['kw-a', 'kw-b'], $dipilih);
    }

    public function test_tab_keyword_menolak_seleksi_lebih_dari_25_tanpa_memanggil_http(): void
    {
        $this->actingAs($this->admin());

        $sumber = $this->sumberSimanis(['batas_keyword' => 5]);

        foreach (range(1, 26) as $i) {
            BeritaSumberKeyword::create([
                'berita_sumber_id' => $sumber->id,
                'keyword_id' => 'kw-' . $i,
                'label' => 'Keyword ' . $i,
                'category' => 'instansi',
                'dipilih' => true,
                'sinkron_pada' => now(),
            ]);
        }

        Http::fake();

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'keyword')
            ->call('sinkronKeywordTerpilih')
            ->assertSet('tabAktif', 'keyword')
            ->assertSet('pesanKeywordError', SinkronkanBeritaSumber::PESAN_MAKS_KEYWORD_TERPILIH)
            ->assertSee(SinkronkanBeritaSumber::PESAN_MAKS_KEYWORD_TERPILIH);

        Http::assertNothingSent();
        $this->assertSame(0, BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->count());
    }

    public function test_cek_jumlah_berita_mengisi_kolom_tanpa_ai_dan_tanpa_job(): void
    {
        $this->actingAs($this->admin());

        $sumber = $this->sumberSimanis(['batas_keyword' => 5]);

        BeritaSumberKeyword::create([
            'berita_sumber_id' => $sumber->id,
            'keyword_id' => 'kw-a',
            'label' => 'Alpha',
            'category' => 'instansi',
            'dipilih' => false,
            'sinkron_pada' => now(),
        ]);

        $detailUrl = rtrim($sumber->base_url, '/') . str_replace('{id}', 'kw-a', (string) $sumber->detail_path);
        Http::fake([
            $detailUrl . '*' => Http::response([
                'status' => 'success',
                'data' => ['pagination' => ['total' => 37]],
            ], 200),
        ]);

        $jobAwal = DB::table('jobs')->count();

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'keyword')
            ->call('cekJumlahBerita', 'kw-a')
            ->assertSet('pesanKeywordError', '')
            ->assertSee('37');

        $baris = BeritaSumberKeyword::query()
            ->where('berita_sumber_id', $sumber->id)
            ->where('keyword_id', 'kw-a')
            ->firstOrFail();

        $this->assertSame(37, (int) $baris->jumlah_berita);
        $this->assertNotNull($baris->cek_pada);
        $this->assertSame($jobAwal, DB::table('jobs')->count());
        Http::assertSentCount(1);
    }

    public function test_sinkron_terjadwal_memakai_keyword_dipilih_lalu_berhenti_tanpa_fallback(): void
    {
        $parents = [
            $this->parentSimanis('kw-a', 'Alpha'),
            $this->parentSimanis('kw-b', 'Beta'),
        ];

        $this->fakeSimanis($parents, fn (string $id) => [$this->itemSimanis('news-' . $id)]);

        // batas_keyword sengaja 1: seleksi dari daftar aktif tidak boleh dipotong
        // olehnya, dan tidak ada fallback ke keyword teratas.
        $sumber = $this->sumberSimanis(['batas_keyword' => 1, 'sinkron_otomatis' => true]);

        BeritaSumberKeyword::create([
            'berita_sumber_id' => $sumber->id,
            'keyword_id' => 'kw-b',
            'label' => 'Beta',
            'category' => 'instansi',
            'dipilih' => true,
            'sinkron_pada' => now(),
        ]);

        app(SinkronkanBeritaSumber::class)->sinkron($sumber, null, 'cron');

        $pertama = BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->get();
        $this->assertCount(1, $pertama);
        $this->assertStringContainsString('news-kw-b', (string) $pertama->first()->url_sumber);

        // §25.3.1 — tidak ada keyword aktif = run berhenti sebelum panggilan API.
        // Fallback ke `batas_keyword` teratas (kw-a) dihapus.
        BeritaSumberKeyword::query()->where('berita_sumber_id', $sumber->id)->update(['dipilih' => false]);
        $dikirimSebelum = count(Http::recorded());

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($sumber->refresh(), null, 'cron');

        $this->assertSame(0, (int) $batch->diimpor);
        $this->assertCount($dikirimSebelum, Http::recorded(), 'Run tanpa keyword aktif tidak boleh memanggil API.');
        $this->assertSame(1, BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->count());
    }

    public function test_tombol_sinkron_keyword_tidak_muncul_untuk_mode_list_dan_gagal_tampil_rapi(): void
    {
        $this->actingAs($this->admin());

        $this->sumberSimanis([
            'nama' => 'Sumber Datar',
            'mode' => BeritaSumber::MODE_LIST,
            'endpoint' => '/api/v1/artikel',
            'items_path' => 'data.items',
        ]);

        Livewire::test(BeritaIntegrasi::class)
            ->assertDontSee('Sinkron Keyword');

        $sumber = $this->sumberSimanis(['nama' => 'Simanis Mati']);
        Http::fake([
            '*/api/v1/simanis/keywords*' => Http::response('down', 500),
        ]);

        Livewire::test(BeritaIntegrasi::class)
            ->assertSee('Sinkron Keyword')
            ->call('sinkronKeyword', $sumber->id)
            ->assertSet('tabAktif', 'keyword')
            ->assertSet('pesanKeywordError', 'Gagal mengambil daftar keyword: Sumber merespons HTTP 500.')
            ->assertSee('Gagal mengambil daftar keyword');
    }
}