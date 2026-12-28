<?php

namespace Tests\Feature;

use App\Livewire\Backend\Berita\BeritaIntegrasi;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\KategoriBerita;
use App\Models\Content\TulisUlangItemSinkron;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\OpenRouterService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Bukti perbaikan ronde FR-21/FR-22 (PRD §33):
 * - D-1: jalur render hanya membaca cache katalog, nol permintaan HTTP.
 *   Endpoint /models hanya jalan pada aksi eksplisit (pratinjau tulis ulang,
 *   tombol muat ulang daftar model).
 * - D-5: pemilih model menghasilkan satu opsi per model, value = id apa adanya,
 *   varian `:batch` disaring, dan opsi terpilih = nilai properti.
 * - D-9: plafon harian rewrite dibaca dari pengaturan situs, bukan konstanta.
 *
 * NOL panggilan OpenRouter nyata: semua Http::fake.
 */
class BeritaIntegrasiRenderHttpTest extends TestCase
{
    private const KEY_UJI = 'sk-or-vite-TEST-JANGAN-DIPAKAI-NYATA-000000';

    private function admin(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    private function sumber(array $tambahan = []): BeritaSumber
    {
        return BeritaSumber::create(array_merge([
            'nama' => 'Sumber Render Uji',
            'jenis' => BeritaSumber::JENIS_JSON,
            'endpoint' => 'https://example.com/api/articles',
            'metode' => 'GET',
            'auth_tipe' => BeritaSumber::AUTH_NONE,
            'mapping' => ['judul' => 'title', 'isi' => 'content'],
            'kategori_id' => KategoriBerita::query()->firstOrFail()->id,
            'penulis_id' => $this->admin()->id,
            'batas_per_run' => 10,
            'maks_per_hari' => 10,
            'maks_halaman' => 1,
            'aktif' => true,
            'sinkron_otomatis' => false,
            'interval_menit' => 60,
            'url_artikel_dedup' => true,
            'auto_publish' => BeritaSumber::PUBLISH_TIDAK,
            'auto_rewrite' => false,
            'gaya_bahasa' => 'jurnalistik',
        ], $tambahan));
    }

    /** @return array<int,string> */
    private function buatItem(BeritaSumber $sumber, int $jumlah): array
    {
        $ids = [];

        for ($i = 1; $i <= $jumlah; $i++) {
            $kode = strtolower(Str::random(8));
            $ids[] = (string) BeritaSinkronItem::create([
                'berita_sumber_id' => $sumber->id,
                'kunci_sumber' => hash('sha256', 'render-'.$kode),
                'judul_asli' => 'Judul Render '.$i.' '.$kode,
                'isi_asli' => '<p>'.str_repeat('Isi naskah asli penampungan yang cukup panjang untuk lolos kelayakan rewrite. ', 6).'</p>',
                'ringkasan' => 'Ringkasan naskah uji.',
                'status' => BeritaSinkronItem::STATUS_MENUNGGU,
                'sumber_nama' => 'Media Uji',
                'url_sumber' => 'https://example.com/a/'.$kode,
                'tanggal_sumber' => now()->subDay(),
                'kategori_id' => $sumber->kategori_id,
            ])->id;
        }

        return $ids;
    }

    private function lw()
    {
        return Livewire::actingAs($this->admin())->test(BeritaIntegrasi::class);
    }

    /**
     * Katalog live dengan jebakan khas balasan OpenRouter: varian `:batch`,
     * id yang sama dengan daftar kurasi, dan dua model serumpun yang pernah
     * tertukar di layar (D-5).
     *
     * @return array<int,array<string,mixed>>
     */
    private function katalogPalsu(): array
    {
        return [
            ['id' => 'google/gemini-2.5-flash', 'name' => 'Gemini 2.5 Flash', 'pricing' => ['prompt' => '0.0000003', 'completion' => '0.0000025']],
            ['id' => 'google/gemini-2.5-flash:batch', 'name' => 'Gemini 2.5 Flash (batch)', 'pricing' => ['prompt' => '0.00000015', 'completion' => '0.0000006']],
            ['id' => 'google/gemini-2.5-pro', 'name' => 'Gemini 2.5 Pro', 'pricing' => ['prompt' => '0.00000125', 'completion' => '0.00001']],
            ['id' => 'openai/gpt-4o-mini', 'name' => 'GPT-4o mini', 'pricing' => ['prompt' => '0.00000015', 'completion' => '0.0000006']],
            ['id' => 'meta-llama/llama-3.1-8b-instruct:batch', 'name' => 'Llama 3.1 8B (batch)', 'pricing' => ['prompt' => '0.00000005', 'completion' => '0.0000001']],
            ['id' => 'mit/terkurasi-istimewa', 'name' => 'Model Global Tersimpan', 'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002']],
        ];
    }

    private function fakeModels(array $data): void
    {
        Http::fake([
            'openrouter.ai/api/v1/models' => Http::response(['data' => $data], 200),
            '*' => Http::response(['message' => 'not found'], 404),
        ]);
    }

    /**
     * Ambil opsi <select> pemilih model aksi dari HTML terender.
     *
     * @return array<int,array{value:string,attrs:string}>
     */
    private function opsiModel(string $html): array
    {
        if (! preg_match('/<select[^>]*aria-label="Model AI untuk aksi tulis ulang"[^>]*>(.*?)<\/select>/s', $html, $blok)) {
            $this->fail('Select pemilih model aksi tidak ada di HTML.');
        }

        preg_match_all('/<option\b([^>]*)>/i', $blok[1], $opsi);

        $hasil = [];

        foreach ($opsi[1] as $attrs) {
            if (! preg_match('/value="([^"]*)"/i', $attrs, $v)) {
                continue;
            }

            $hasil[] = ['value' => $v[1], 'attrs' => $attrs];
        }

        return $hasil;
    }

    // ─────────────────────────── D-1 ───────────────────────────

    public function test_render_semua_tab_tanpa_katalog_tidak_mengirim_http(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        $this->sumber();
        Http::fake();

        $halaman = $this->lw();

        foreach (['sumber', 'keyword', 'penampungan', 'antrian', 'log', 'jadwal'] as $tab) {
            $halaman->set('tabAktif', $tab)->html();
        }

        Http::assertNothingSent();
        $this->assertTrue((bool) $halaman->viewData('katalogModelAksi')['offline'], 'Cache dingin tidak ditandai offline.');
    }

    public function test_render_dengan_katalog_terisi_hanya_membaca_cache(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        $this->sumber();
        $this->fakeModels($this->katalogPalsu());

        // Aksi eksplisit: inilah satu-satunya tempat /models dipanggil.
        $halaman = $this->lw()->call('muatUlangKatalogModel');
        Http::assertSent(fn ($req): bool => str_contains($req->url(), '/api/v1/models'));

        // Reset pencatatan HTTP; cache katalog tetap terisi pada bucket kunci uji
        // (store array per tes), jadi Http::fake() berikutnya mencatat nol
        // permintaan selama render.
        Http::fake();

        foreach (['sumber', 'keyword', 'penampungan', 'antrian', 'log', 'jadwal'] as $tab) {
            $halaman->set('tabAktif', $tab)->html();
        }

        // Polling monitor antrian + render ulang tidak boleh menyentuh jaringan.
        $halaman->call('prosesItemAntrean')->call('segarkanLog')->html();

        Http::assertNothingSent();

        $datar = array_merge([], ...array_values($halaman->viewData('katalogModelAksi')['grup'] ?: [[]]));
        $this->assertArrayHasKey('google/gemini-2.5-flash', $datar, 'Katalog cache tidak dipakai render.');
        $this->assertFalse((bool) $halaman->viewData('katalogModelAksi')['offline']);
    }

    public function test_pratinjau_rewrite_mengirim_satu_permanaan_models_dan_nol_chat(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 2);
        $this->fakeModels($this->katalogPalsu());

        $this->lw()
            ->set('tabAktif', 'penampungan')
            ->set('pilihItem', $ids)
            ->call('siapkanBulkRewrite')
            ->assertHasNoErrors();

        $models = collect(Http::recorded())
            ->filter(fn (array $p): bool => str_contains($p[0]->url(), '/api/v1/models'))
            ->count();
        $chat = collect(Http::recorded())
            ->filter(fn (array $p): bool => str_contains($p[0]->url(), 'chat/completions'))
            ->count();

        $this->assertSame(1, $models, 'Pratinjau harus mengunduh katalog tepat satu kali.');
        $this->assertSame(0, $chat, 'Pratinjau tidak boleh memanggil model.');
    }

    // ─────────────────────────── D-5 ───────────────────────────

    public function test_opsi_model_unik_tanpa_batch_dan_terpilih_sesuai_properti(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        PengaturanSitus::simpan('openrouter_model_berita', 'mit/terkurasi-istimewa', 'integrasi_berita');
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 1);
        $this->fakeModels($this->katalogPalsu());

        $halaman = $this->lw()
            ->set('tabAktif', 'penampungan')
            ->set('modelAksiRewrite', 'google/gemini-2.5-flash')
            ->set('pilihItem', $ids)
            ->call('siapkanBulkRewrite');

        $opsi = $this->opsiModel($halaman->html());
        $nilai = array_column($opsi, 'value');

        $this->assertSame(count($nilai), count(array_unique($nilai)), 'Ada nilai <option> ganda di pemilih model.');
        $this->assertSame([], array_values(array_filter($nilai, fn (string $v): bool => str_ends_with($v, ':batch'))), 'Varian :batch masih muncul sebagai model.');
        $this->assertContains('google/gemini-2.5-flash', $nilai);
        $this->assertContains('openai/gpt-4o-mini', $nilai, 'Model kurasi bawaan hilang dari pemilih.');
        $this->assertContains('mit/terkurasi-istimewa', $nilai, 'Model global tersimpan hilang dari pemilih.');

        $terpilih = array_values(array_filter($opsi, fn (array $o): bool => str_contains($o['attrs'], 'selected')));
        $this->assertCount(1, $terpilih, 'Harus tepat satu opsi terpilih.');
        $this->assertSame('google/gemini-2.5-flash', $terpilih[0]['value'], 'Opsi terpilih bukan model yang dipilih operator.');

        // Nilai properti tidak berubah diam-diam saat katalog dirender.
        $this->assertSame('google/gemini-2.5-flash', (string) $halaman->get('modelAksiRewrite'));
        $this->assertSame('google/gemini-2.5-flash', (string) $halaman->viewData('konfirmasiRewrite')['model']);

        // Daftar kurasi tetap utuh (opsi pertama = "ikuti sumber/global").
        $this->assertGreaterThanOrEqual(
            count(OpenRouterService::DAFTAR_MODEL_BAWAAN),
            count($nilai) - 1,
            'Daftar model kurasi tidak utuh di pemilih model.'
        );
    }

    // ─────────────────────────── D-6 ───────────────────────────

    public function test_katalog_harga_diambil_dengan_kunci_api_terkonfigurasi(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        PengaturanSitus::simpan('openrouter_model_berita', 'openai/gpt-4o-mini', 'integrasi_berita');
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 1);
        $this->fakeModels($this->katalogPalsu());

        $halaman = $this->lw()
            ->set('tabAktif', 'penampungan')
            ->set('pilihItem', $ids)
            ->call('siapkanBulkRewrite');

        // Harga dibaca dari bucket akun (key terkirim), bukan katalog publik tanpa key.
        Http::assertSent(fn ($req): bool => str_contains($req->url(), '/api/v1/models')
            && $req->hasHeader('Authorization', 'Bearer '.self::KEY_UJI));

        $konfirmasi = $halaman->viewData('konfirmasiRewrite');
        $this->assertTrue((bool) $konfirmasi['harga_tersedia'], 'Harga model tidak terbaca dari katalog berkunci.');
        $this->assertGreaterThan(0.0, (float) $konfirmasi['usd']);

        // Kunci tidak boleh bocor ke HTML maupun properti Livewire.
        $this->assertStringNotContainsString(self::KEY_UJI, $halaman->html());
        $this->assertStringNotContainsString(
            self::KEY_UJI,
            (string) json_encode($halaman->instance()->all(), JSON_UNESCAPED_UNICODE)
        );
    }

    // ─────────────────────────── D-9 ───────────────────────────

    public function test_plafon_harian_rewrite_dibaca_dari_pengaturan_situs(): void
    {
        PengaturanSitus::simpan('integrasi_berita_rewrite_maks_per_hari', '4', 'integrasi_berita');
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 6);

        $komponen = $this->lw()->set('pilihItem', $ids);
        $this->assertSame(4, $komponen->instance()->rewriteMaksPerHari(), 'Plafon harian tidak mengikuti pengaturan situs.');
        $this->assertSame(4, $komponen->instance()->sisaRewriteHariIni());

        $batchAwal = TulisUlangItemSinkron::query()->pluck('id')->all();
        $respon = $komponen->call('jalankanBulkRewrite')->assertHasNoErrors();

        $batch = TulisUlangItemSinkron::query()->whereNotIn('id', $batchAwal)->latest('id')->first();
        $this->assertNotNull($batch);
        $this->assertCount(4, (array) $batch->item_ids, 'Plafon dari pengaturan tidak memotong antrean.');
        $this->assertSame(4, BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count());
        $this->assertSame(2, BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_NONAKTIF)->count());
        // Flash dirender pada respons yang sama (lihat blade baris ~106).
        $respon->assertSee('plafon harian 4 item', false);

        // Nilai tetap terbaca lewat UI pengaturan global halaman (tanpa migrasi).
        $this->lw()->set('tabAktif', 'jadwal')->set('rewriteMaksPerHariGlobal', '7')->call('simpanPengaturan');
        $this->assertSame('7', (string) PengaturanSitus::ambil('integrasi_berita_rewrite_maks_per_hari', '-'));
        $this->assertSame(7, $this->lw()->instance()->rewriteMaksPerHari());
    }

    public function test_plafon_harian_bawaan_seratus_saat_kunci_kosong(): void
    {
        $this->assertSame(
            100,
            $this->lw()->instance()->rewriteMaksPerHari(),
            'Bawaan plafon harian harus tetap 100 saat kunci pengaturan belum ada.'
        );

        PengaturanSitus::simpan('integrasi_berita_rewrite_maks_per_hari', '0', 'integrasi_berita');
        $this->assertSame(100, $this->lw()->instance()->rewriteMaksPerHari(), 'Nilai di luar rentang harus jatuh ke bawaan.');

        PengaturanSitus::simpan('integrasi_berita_rewrite_maks_per_hari', '999999', 'integrasi_berita');
        $this->assertSame(100, $this->lw()->instance()->rewriteMaksPerHari(), 'Nilai di atas rentang harus jatuh ke bawaan.');

        // Angka di layar mengikuti pengaturan situs, bukan konstanta di kode.
        PengaturanSitus::simpan('integrasi_berita_rewrite_maks_per_hari', '3', 'integrasi_berita');
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 1);
        Http::fake();

        $this->lw()
            ->set('tabAktif', 'penampungan')
            ->set('pilihItem', $ids)
            ->call('siapkanBulkRewrite')
            ->assertSee('Sisa plafon harian 3 dari 3 item', false);
    }
}
