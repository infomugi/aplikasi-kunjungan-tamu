<?php

namespace Tests\Feature;

use App\Exceptions\SumberBeritaException;
use App\Livewire\Backend\Berita\BeritaIntegrasi;
use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronBatch;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\KategoriBerita;
use App\Models\Content\TulisUlangItemSinkron;
use App\Models\Core\Peran;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\Berita\SinkronkanBeritaSumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class BeritaIntegrasiTest extends TestCase
{
    private function admin(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    private function editor(): Pengguna
    {
        $peran = Peran::query()->where('slug', 'editor-berita')->firstOrFail();

        return Pengguna::create([
            'peran_id' => $peran->id,
            'nama_lengkap' => 'Editor Integrasi Berita',
            'email' => 'editor-integrasi-' . Str::random(8) . '@example.test',
            'kata_sandi' => bcrypt('password'),
            'status_aktif' => true,
        ]);
    }

    /**
     * @param  array<string,mixed>  $tambahan
     */
    private function sumberJson(array $tambahan = []): BeritaSumber
    {
        $kategori = KategoriBerita::query()->firstOrFail();
        $penulis = Pengguna::query()->firstOrFail();

        return BeritaSumber::create(array_merge([
            'nama' => 'Sumber Uji JSON',
            'jenis' => BeritaSumber::JENIS_JSON,
            'endpoint' => 'https://example.com/api/articles',
            'metode' => 'GET',
            'auth_tipe' => BeritaSumber::AUTH_NONE,
            'mapping' => [
                'judul' => 'title',
                'slug' => 'id',
                'isi' => 'content',
                'ringkasan' => 'excerpt',
                'tanggal' => 'published_at',
                'gambar' => 'thumbnail',
                'url' => 'url',
                'sumber_id' => 'id',
            ],
            'kategori_id' => $kategori->id,
            'penulis_id' => $penulis->id,
            'batas_per_run' => 10,
            'maks_halaman' => 1,
            'aktif' => true,
            'sinkron_otomatis' => false,
            'interval_menit' => 60,
            'url_artikel_dedup' => true,
            'gaya_bahasa' => 'jurnalistik',
        ], $tambahan));
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function itemJson(int $nomor): array
    {
        return [
            'id' => 'remote-' . $nomor,
            'title' => 'Judul Berita Eksternal ' . $nomor,
            'content' => '<p>Paragraf isi berita eksternal nomor ' . $nomor . '.</p>',
            'excerpt' => 'Ringkasan berita eksternal ' . $nomor,
            'published_at' => '2026-11-28 10:00:00',
            'thumbnail' => 'https://example.com/gambar-' . $nomor . '.jpg',
            'url' => 'https://example.com/artikel/' . $nomor,
        ];
    }

    public function test_halaman_integrasi_dapat_diakses_super_admin_dan_editor_serta_ditolak_peran_lain(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/berita/integrasi')
            ->assertStatus(200)
            ->assertSee('Integrasi Berita');

        $this->actingAs($this->editor())
            ->get('/admin/berita/integrasi')
            ->assertStatus(200);

        $peranLain = Peran::create([
            'nama_peran' => 'Kontributor Lepas',
            'slug' => 'kontributor-lepas-' . Str::random(4),
            'hak_akses' => [],
        ]);
        $penggunaLain = Pengguna::create([
            'peran_id' => $peranLain->id,
            'nama_lengkap' => 'Kontributor Lepas',
            'email' => 'kontributor-' . Str::random(8) . '@example.test',
            'kata_sandi' => bcrypt('password'),
            'status_aktif' => true,
        ]);

        $this->actingAs($penggunaLain)
            ->get('/admin/berita/integrasi')
            ->assertStatus(403);
    }

    public function test_sinkron_json_menampung_item_dan_sinkron_kedua_melewati_duplikat(): void
    {
        Http::fake([
            'https://example.com/api/articles*' => Http::response([
                'data' => ['items' => [$this->itemJson(1), $this->itemJson(2)]],
            ], 200),
        ]);

        $sumber = $this->sumberJson();
        $layanan = app(SinkronkanBeritaSumber::class);

        $batchPertama = $layanan->sinkron($sumber);
        $this->assertSame(BeritaSinkronBatch::STATUS_SELESAI, $batchPertama->status);
        $this->assertSame(2, $batchPertama->diimpor);

        // Gate penuh: hasil sinkron hanya masuk penampungan.
        $this->assertSame(0, Berita::query()->where('sumber_media', 'Sumber Uji JSON')->count());
        $this->assertSame(2, BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->count());

        foreach (BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->get() as $item) {
            $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, $item->status);
            $this->assertSame('Sumber Uji JSON', $item->sumber_nama);
            $this->assertNotEmpty($item->kunci_sumber);
            $this->assertSame(64, strlen((string) $item->kunci_sumber));
            $this->assertNull($item->media_berita_id);
        }

        $batchKedua = $layanan->sinkron($sumber->refresh());
        $this->assertSame(0, $batchKedua->diimpor);
        $this->assertSame(2, $batchKedua->dilewati_duplikat);
        $this->assertSame(2, BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->count());
    }

    public function test_sinkron_rss_memakai_pemetaan_bawaan(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
     xmlns:content="http://purl.org/rss/1.0/modules/content/"
     xmlns:media="http://search.yahoo.com/mrss/">
    <channel>
        <title>Contoh RSS</title>
        <item>
            <title>Judul Berita dari RSS</title>
            <link>https://example.com/rss/artikel-1</link>
            <guid isPermaLink="false">rss-guid-1</guid>
            <description><![CDATA[Ringkasan singkat RSS.]]></description>
            <content:encoded><![CDATA[<p>Isi penuh artikel RSS untuk diuji.</p>]]></content:encoded>
            <pubDate>Sat, 28 Nov 2026 10:00:00 +0700</pubDate>
            <enclosure url="https://example.com/rss/gambar.jpg" type="image/jpeg" />
        </item>
    </channel>
</rss>
XML;

        Http::fake([
            'https://example.com/feed.xml' => Http::response($xml, 200, ['Content-Type' => 'application/rss+xml']),
        ]);

        $kategori = KategoriBerita::query()->firstOrFail();
        $sumber = BeritaSumber::create([
            'nama' => 'Sumber Uji RSS',
            'jenis' => BeritaSumber::JENIS_RSS,
            'endpoint' => 'https://example.com/feed.xml',
            'metode' => 'GET',
            'auth_tipe' => BeritaSumber::AUTH_NONE,
            'mapping' => null,
            'kategori_id' => $kategori->id,
            'penulis_id' => $this->admin()->id,
            'batas_per_run' => 10,
            'maks_halaman' => 1,
            'aktif' => true,
            'url_artikel_dedup' => true,
        ]);

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($sumber);

        $this->assertSame(1, $batch->diimpor);
        $this->assertSame(0, Berita::query()->where('sumber_media', 'Sumber Uji RSS')->count());

        $item = BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->firstOrFail();
        $this->assertSame('Judul Berita dari RSS', $item->judul_asli);
        $this->assertStringContainsString('Isi penuh artikel RSS', (string) $item->isi_asli);
        $this->assertSame('https://example.com/rss/artikel-1', $item->url_sumber);
        $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, $item->status);
    }

    public function test_ssrf_loopback_ditolak_tanpa_mengirim_request(): void
    {
        Http::fake();

        $sumber = $this->sumberJson(['endpoint' => 'http://127.0.0.1/internal']);

        try {
            app(SinkronkanBeritaSumber::class)->sinkron($sumber);
            $this->fail('Sinkron ke loopback seharusnya ditolak.');
        } catch (SumberBeritaException $e) {
            $this->assertStringContainsString('internal', strtolower($e->getMessage()));
        }

        Http::assertNothingSent();
    }

    public function test_ssrf_link_local_metadata_ditolak_tanpa_mengirim_request(): void
    {
        Http::fake();

        $sumber = $this->sumberJson(['endpoint' => 'http://169.254.169.254/latest/meta-data/']);

        try {
            app(SinkronkanBeritaSumber::class)->sinkron($sumber);
            $this->fail('Sinkron ke alamat metadata cloud seharusnya ditolak.');
        } catch (SumberBeritaException $e) {
            $this->assertStringContainsString('internal', strtolower($e->getMessage()));
        }

        Http::assertNothingSent();
    }

    public function test_rewrite_otomatis_menjadwalkan_batch_penampungan_dan_melewati_isi_terlalu_panjang(): void
    {
        config(['queue.default' => 'database']);
        PengaturanSitus::simpan('integrasi_berita_aktif', '1', 'integrasi_berita');

        $isiNormal = '<p>' . str_repeat('Paragraf berita eksternal yang cukup panjang untuk rewrite. ', 4) . '</p>';
        $isiPanjang = '<p>' . str_repeat('Kata panjang untuk uji batas rewrite. ', 300) . '</p>';

        Http::fake([
            'https://example.com/api/articles*' => Http::response([
                'data' => ['items' => [
                    array_merge($this->itemJson(1), ['content' => $isiNormal]),
                    array_merge($this->itemJson(2), ['content' => $isiPanjang]),
                ]],
            ], 200),
        ]);

        $sumber = $this->sumberJson([
            'auto_rewrite' => true,
            'gaya_bahasa' => 'populer',
        ]);

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($sumber);

        $this->assertSame(2, $batch->diimpor);
        $this->assertSame(1, $batch->rewrite_dijadwalkan);

        $tulisUlang = TulisUlangItemSinkron::query()
            ->where('asal', TulisUlangItemSinkron::ASAL_SINKRON_TAMPUNG)
            ->first();
        $this->assertNotNull($tulisUlang);
        $this->assertSame(1, (int) $tulisUlang->total);
        $this->assertSame('populer', $tulisUlang->gaya_bahasa);
        $this->assertCount(1, (array) $tulisUlang->item_ids);

        // Item yang dijadwalkan menunggu rewrite, bukan langsung ke media_berita.
        $this->assertSame(0, Berita::query()->where('berita_sumber_id', $sumber->id)->count());
        $dijadwalkan = BeritaSinkronItem::query()
            ->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)
            ->count();
        $this->assertSame(1, $dijadwalkan);

        // Queue database: job tersimpan, tidak dieksekusi (tidak memanggil API AI asli).
        $this->assertSame(1, DB::table('jobs')->count());
    }

    public function test_form_sumber_dapat_menyimpan_dan_mengubah_tanpa_menimpa_key_kosong(): void
    {
        $this->actingAs($this->admin());
        $kategori = KategoriBerita::query()->firstOrFail();
        $penulis = $this->admin();

        Livewire::test(BeritaIntegrasi::class)
            ->call('bukaFormTambah')
            ->set('nama', 'Sumber Baru Form')
            ->set('jenis', 'json')
            ->set('endpoint', 'https://example.com/api/articles')
            ->set('auth_tipe', 'header')
            ->set('auth_nama', 'X-Api-Key')
            ->set('apiKeyBaru', 'kunci-form-awal')
            ->set('headersJson', '{"Accept":"application/json"}')
            ->set('kategoriId', $kategori->id)
            ->set('penulisId', $penulis->id)
            ->call('simpan')
            ->assertHasNoErrors();

        $sumber = BeritaSumber::query()->where('nama', 'Sumber Baru Form')->firstOrFail();
        $this->assertSame('https://example.com/api/articles', $sumber->endpoint);
        $this->assertSame('X-Api-Key', $sumber->auth_nama);
        $this->assertSame(['Accept' => 'application/json'], $sumber->headers);
        $this->assertSame('kunci-form-awal', $sumber->ambilApiKey());

        Livewire::test(BeritaIntegrasi::class)
            ->call('bukaFormEdit', $sumber->id)
            ->set('nama', 'Sumber Baru Form Diubah')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('Sumber Baru Form Diubah', $sumber->refresh()->nama);
        $this->assertSame('kunci-form-awal', $sumber->ambilApiKey());
    }

    public function test_api_key_sumber_tidak_pernah_tampil_di_html_halaman_maupun_form(): void
    {
        $kunci = 'RAHASIA-KUNCI-INTEGRASI-98765';
        $sumber = $this->sumberJson([
            'auth_tipe' => BeritaSumber::AUTH_HEADER,
            'auth_nama' => 'X-Api-Key',
        ]);
        $sumber->simpanApiKey($kunci);

        $html = $this->actingAs($this->admin())
            ->get('/admin/berita/integrasi')
            ->assertStatus(200)
            ->getContent();

        $this->assertStringNotContainsString($kunci, $html);

        $this->actingAs($this->admin());
        Livewire::test(BeritaIntegrasi::class)
            ->call('bukaFormEdit', $sumber->id)
            ->assertSet('apiKeyBaru', '')
            ->assertDontSee($kunci)
            ->assertSee('••••••••');
    }
}