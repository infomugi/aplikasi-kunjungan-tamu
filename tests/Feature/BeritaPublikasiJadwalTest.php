<?php

namespace Tests\Feature;

use App\Livewire\Backend\Berita\BeritaIntegrasi;
use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\KategoriBerita;
use App\Models\Content\TulisUlangAiBatch;
use App\Models\Core\LogAktivitas;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\Berita\PublikasiBerita;
use App\Services\Berita\SinkronkanBeritaSumber;
use App\Services\BeritaGeneratorService;
use App\Services\WhatsappBroadcastService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Fase 2 — publikasi otomatis terjadwal, gaya judul/isi terpisah, panel
 * pengaturan, dan invarian anti dobel-terbit.
 */
class BeritaPublikasiJadwalTest extends TestCase
{
    private function admin(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    /**
     * @param  array<string,mixed>  $tambahan
     */
    private function sumber(array $tambahan = []): BeritaSumber
    {
        return BeritaSumber::create(array_merge([
            'nama' => 'Sumber Publikasi Uji',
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
            'kategori_id' => KategoriBerita::query()->firstOrFail()->id,
            'penulis_id' => $this->admin()->id,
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
     * @param  array<string,mixed>  $tambahan
     */
    private function draft(BeritaSumber $sumber, array $tambahan = []): Berita
    {
        $kode = strtolower(Str::random(8));

        return Berita::create(array_merge([
            'kategori_id' => $sumber->kategori_id,
            'penulis_id' => $sumber->penulis_id,
            'judul' => 'Artikel Uji ' . $kode,
            'slug' => 'artikel-uji-' . $kode,
            'ringkasan' => 'Ringkasan artikel uji publikasi.',
            'isi_konten' => '<p>Isi artikel uji yang cukup panjang untuk kebutuhan pengujian.</p>',
            'gambar_utama' => 'https://example.com/gambar-' . $kode . '.jpg',
            'status_publikasi' => 'draft',
            'berita_sumber_id' => $sumber->id,
        ], $tambahan));
    }

    /**
     * @return array<string,mixed>
     */
    private function itemJson(int $nomor): array
    {
        return [
            'id' => 'remote-' . $nomor,
            'title' => 'Judul Berita Eksternal ' . $nomor,
            'content' => '<p>' . str_repeat('Paragraf isi berita eksternal nomor ' . $nomor . '. ', 3) . '</p>',
            'excerpt' => 'Ringkasan berita eksternal ' . $nomor,
            'published_at' => '2026-11-28 10:00:00',
            'thumbnail' => 'https://example.com/gambar-' . $nomor . '.jpg',
            'url' => 'https://example.com/artikel/' . $nomor,
        ];
    }

    public function test_mode_publikasi_menentukan_jadwal_saat_sinkron(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $fake = [];

        foreach (['manual', 'langsung', 'terjadwal'] as $slug) {
            $item = $this->itemJson(1);
            $item['url'] = 'https://example.com/artikel/' . $slug;
            $item['id'] = 'remote-' . $slug;

            $fake['https://example.com/api/' . $slug] = Http::response([
                'data' => ['items' => [$item]],
            ], 200);
        }

        Http::fake($fake);

        $manual = $this->sumber([
            'nama' => 'Sumber Manual',
            'endpoint' => 'https://example.com/api/manual',
            'auto_publish' => BeritaSumber::PUBLISH_TIDAK,
        ]);
        $langsung = $this->sumber([
            'nama' => 'Sumber Langsung',
            'endpoint' => 'https://example.com/api/langsung',
            'auto_publish' => BeritaSumber::PUBLISH_LANGSUNG,
        ]);
        $terjadwal = $this->sumber([
            'nama' => 'Sumber Terjadwal',
            'endpoint' => 'https://example.com/api/terjadwal',
            'auto_publish' => BeritaSumber::PUBLISH_TERJADWAL,
            'jadwal_offset_menit' => 120,
        ]);

        $layanan = app(SinkronkanBeritaSumber::class);

        $layanan->sinkron($manual);
        $layanan->sinkron($langsung);
        $layanan->sinkron($terjadwal);

        // Manual: item hanya ditampung, belum ada baris media_berita.
        $itemManual = BeritaSinkronItem::query()->where('berita_sumber_id', $manual->id)->firstOrFail();
        $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, $itemManual->status);
        $this->assertNull($itemManual->media_berita_id);
        $this->assertSame(0, Berita::query()->where('sumber_media', 'Sumber Manual')->count());

        // Langsung + sakelar global aktif: promosi otomatis dan terbit.
        $itemLangsung = BeritaSinkronItem::query()->where('berita_sumber_id', $langsung->id)->firstOrFail();
        $this->assertSame(BeritaSinkronItem::STATUS_TERBIT, $itemLangsung->status);
        $beritaLangsung = Berita::query()->where('sumber_media', 'Sumber Langsung')->firstOrFail();
        $this->assertSame('published', $beritaLangsung->status_publikasi);
        $this->assertSame(BeritaSumber::SUMBER_PUBLIKASI_API, $beritaLangsung->sumber_publikasi);

        // Terjadwal: dipromosikan sebagai draft dengan jadwal offset 120 menit.
        $itemTerjadwal = BeritaSinkronItem::query()->where('berita_sumber_id', $terjadwal->id)->firstOrFail();
        $this->assertSame(BeritaSinkronItem::STATUS_DRAFT, $itemTerjadwal->status);
        $beritaTerjadwal = Berita::query()->where('sumber_media', 'Sumber Terjadwal')->firstOrFail();
        $this->assertSame('draft', $beritaTerjadwal->status_publikasi);
        $this->assertNotNull($beritaTerjadwal->jadwal_publikasi_pada);
        $this->assertTrue(
            $beritaTerjadwal->jadwal_publikasi_pada->between(now()->addMinutes(119), now()->addMinutes(121)),
            'Mode terjadwal harus menambahkan jeda offset 120 menit.'
        );

        // Marker Fase 1 tetap ada + marker promosi Fase 4 masuk log 'tampung'.
        $log = (array) $terjadwal->batch()->first()->log;
        $entri = collect($log)->firstWhere('status', 'tampung');
        $this->assertNotNull($entri);
        $this->assertSame(BeritaSumber::PUBLISH_TERJADWAL, $entri['publikasi'] ?? null);
        $this->assertNotNull($entri['jadwal_publikasi'] ?? null);
        $this->assertSame((string) $beritaTerjadwal->id, $entri['media_berita_id'] ?? null);
        $this->assertArrayHasKey('bersih', $entri);
        $this->assertArrayHasKey('char_sebelum_bersih', $entri);
    }

    public function test_perintah_terbitkan_hanya_menerbitkan_artikel_jatuh_tempo(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $sumber = $this->sumber(['auto_publish' => BeritaSumber::PUBLISH_LANGSUNG]);
        $jatuhTempo = $this->draft($sumber, ['jadwal_publikasi_pada' => now()->subMinutes(5)]);
        $belumWaktunya = $this->draft($sumber, ['jadwal_publikasi_pada' => now()->addHours(3)]);

        $this->artisan('berita:terbitkan')->assertExitCode(0);

        $jatuhTempo->refresh();
        $this->assertSame('published', $jatuhTempo->status_publikasi);
        $this->assertSame(BeritaSumber::SUMBER_PUBLIKASI_CRON, $jatuhTempo->sumber_publikasi);
        $this->assertNotNull($jatuhTempo->dipublikasikan_pada);
        $this->assertNotNull($jatuhTempo->tanggal_publikasi);
        $this->assertNull($jatuhTempo->jadwal_publikasi_pada);

        $belumWaktunya->refresh();
        $this->assertSame('draft', $belumWaktunya->status_publikasi);
        $this->assertNotNull($belumWaktunya->jadwal_publikasi_pada);
    }

    public function test_sakelar_global_mati_tidak_menerbitkan_satu_artikel_pun(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '0', 'integrasi_berita');

        $sumber = $this->sumber(['auto_publish' => BeritaSumber::PUBLISH_LANGSUNG]);
        $berita = $this->draft($sumber, ['jadwal_publikasi_pada' => now()->subMinutes(10)]);

        $kode = Artisan::call('berita:terbitkan');
        $keluaran = Artisan::output();

        $this->assertSame(0, $kode);
        $this->assertStringContainsString('sakelar global mati', $keluaran);
        $this->assertSame('draft', $berita->refresh()->status_publikasi);
        $this->assertNotNull($berita->jadwal_publikasi_pada);
    }

    public function test_publikasi_ganda_hanya_menghasilkan_satu_transisi_dan_satu_broadcast(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $this->mock(WhatsappBroadcastService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('kirimOtomatis')->once();
        });

        $sumber = $this->sumber([
            'auto_publish' => BeritaSumber::PUBLISH_LANGSUNG,
            'publish_broadcast' => true,
        ]);
        $berita = $this->draft($sumber, ['jadwal_publikasi_pada' => now()->subMinute()]);

        $this->artisan('berita:terbitkan')->assertExitCode(0);
        $waktuTerbit = $berita->refresh()->dipublikasikan_pada;
        $this->assertNotNull($waktuTerbit);

        // Eksekusi kedua (cron) dan pemanggilan manual tidak mengubah apa pun.
        $this->artisan('berita:terbitkan')->assertExitCode(0);
        $this->assertFalse(app(PublikasiBerita::class)->terbitkan($berita->refresh(), BeritaSumber::SUMBER_PUBLIKASI_MANUAL));

        $berita->refresh();
        $this->assertSame('published', $berita->status_publikasi);
        $this->assertEquals($waktuTerbit->toDateTimeString(), $berita->dipublikasikan_pada?->toDateTimeString());
        $this->assertSame(1, LogAktivitas::query()
            ->where('nama_tabel', 'media_berita')
            ->where('id_entitas', $berita->id)
            ->where('jenis_aksi', 'ubah')
            ->count());
    }

    public function test_broadcast_tidak_dipanggil_bila_sumber_mematikan_broadcast(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $this->mock(WhatsappBroadcastService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('kirimOtomatis');
        });

        $sumber = $this->sumber([
            'auto_publish' => BeritaSumber::PUBLISH_LANGSUNG,
            'publish_broadcast' => false,
        ]);
        $berita = $this->draft($sumber, ['jadwal_publikasi_pada' => now()->subMinute()]);

        $this->artisan('berita:terbitkan')->assertExitCode(0);

        $this->assertSame('published', $berita->refresh()->status_publikasi);
    }

    public function test_artikel_yang_menunggu_rewrite_ai_tidak_diterbitkan(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $sumber = $this->sumber(['auto_publish' => BeritaSumber::PUBLISH_LANGSUNG]);
        $berita = $this->draft($sumber, ['jadwal_publikasi_pada' => now()->subMinute()]);

        TulisUlangAiBatch::create([
            'status' => TulisUlangAiBatch::STATUS_MENUNGGU,
            'asal' => 'sinkron_api',
            'sumber_id' => $sumber->id,
            'berita_ids' => [$berita->id],
            'total' => 1,
            'diproses' => 0,
            'berhasil' => 0,
            'gagal' => 0,
            'gaya_bahasa' => 'jurnalistik',
            'gaya_judul' => 'jurnalistik',
            'gaya_isi' => 'jurnalistik',
        ]);

        $kode = Artisan::call('berita:terbitkan');
        $keluaran = Artisan::output();

        $this->assertSame(0, $kode);
        $this->assertStringContainsString('menunggu rewrite AI', $keluaran);
        $this->assertSame('draft', $berita->refresh()->status_publikasi);
    }

    public function test_gaya_judul_dan_isi_berbeda_dikirim_dalam_satu_panggilan_ai(): void
    {
        $this->siapkanOpenRouter(['finish_reason' => 'stop']);

        $hasil = app(BeritaGeneratorService::class)->tulisUlang(
            'Judul Awal Berita',
            'Ringkasan awal berita.',
            '<p>' . str_repeat('Isi asli berita yang akan ditulis ulang oleh AI. ', 4) . '</p>',
            'model-uji',
            'jurnalistik',
            'populer',
            'padat'
        );

        $this->assertTrue($hasil['success'], (string) ($hasil['message'] ?? ''));
        Http::assertSentCount(1);

        $instruksiPopuler = BeritaGeneratorService::GAYA_BAHASA['populer']['instruksi'];
        $instruksiPadat = BeritaGeneratorService::GAYA_BAHASA['padat']['instruksi'];

        Http::assertSent(function ($request) use ($instruksiPopuler, $instruksiPadat): bool {
            $sistem = (string) ($request['messages'][0]['content'] ?? '');

            return str_contains($sistem, 'Gaya JUDUL yang diminta: ' . $instruksiPopuler)
                && str_contains($sistem, 'Gaya ISI yang diminta: ' . $instruksiPadat)
                && str_contains($sistem, 'Jangan mengubah struktur naskah');
        });
    }

    public function test_pemanggil_lama_satu_gaya_tetap_berjalan_dan_hanya_satu_panggilan(): void
    {
        $this->siapkanOpenRouter(['finish_reason' => 'stop']);

        $hasil = app(BeritaGeneratorService::class)->tulisUlang(
            'Judul Awal Berita',
            'Ringkasan awal berita.',
            '<p>' . str_repeat('Isi asli berita yang akan ditulis ulang oleh AI. ', 4) . '</p>',
            'model-uji',
            'naratif'
        );

        $this->assertTrue($hasil['success'], (string) ($hasil['message'] ?? ''));
        Http::assertSentCount(1);

        $instruksi = BeritaGeneratorService::GAYA_BAHASA['naratif']['instruksi'];
        Http::assertSent(function ($request) use ($instruksi): bool {
            $sistem = (string) ($request['messages'][0]['content'] ?? '');

            return str_contains($sistem, 'Gaya JUDUL yang diminta: ' . $instruksi)
                && str_contains($sistem, 'Gaya ISI yang diminta: ' . $instruksi);
        });
    }

    public function test_balasan_ai_terpotong_ditolak_tanpa_menyimpan_sebagian(): void
    {
        $this->siapkanOpenRouter(['finish_reason' => 'length']);

        $hasil = app(BeritaGeneratorService::class)->tulisUlang(
            'Judul Awal Berita',
            'Ringkasan awal berita.',
            '<p>' . str_repeat('Isi asli berita yang akan ditulis ulang oleh AI. ', 4) . '</p>',
            'model-uji',
            'jurnalistik',
            'populer',
            'padat'
        );

        $this->assertFalse($hasil['success']);
        $this->assertNull($hasil['hasil']);
        $this->assertStringContainsString('terpotong', strtolower((string) $hasil['message']));
        Http::assertSentCount(1);
    }

    public function test_form_sumber_menyimpan_publikasi_otomatis_dan_gaya_terpisah(): void
    {
        $this->actingAs($this->admin());
        $kategori = KategoriBerita::query()->firstOrFail();
        $penulis = $this->admin();

        Livewire::test(BeritaIntegrasi::class)
            ->call('bukaFormTambah')
            ->set('nama', 'Sumber Publikasi Form')
            ->set('jenis', 'json')
            ->set('endpoint', 'https://example.com/api/articles')
            ->set('kategoriId', $kategori->id)
            ->set('penulisId', $penulis->id)
            ->set('gayaBahasa', 'padat')
            ->set('gayaJudul', 'populer')
            ->set('autoPublish', BeritaSumber::PUBLISH_TERJADWAL)
            ->set('jadwalOffsetMenit', '45')
            ->set('publishBroadcast', true)
            ->call('simpan')
            ->assertHasNoErrors();

        $sumber = BeritaSumber::query()->where('nama', 'Sumber Publikasi Form')->firstOrFail();
        $this->assertSame('padat', $sumber->gaya_isi);
        $this->assertSame('populer', $sumber->gaya_judul);
        $this->assertSame('padat', $sumber->gaya_bahasa);
        $this->assertSame(BeritaSumber::PUBLISH_TERJADWAL, $sumber->auto_publish);
        $this->assertSame(45, $sumber->jadwal_offset_menit);
        $this->assertTrue($sumber->publish_broadcast);
    }

    public function test_panel_penjadwalan_menyimpan_bawaan_publikasi_otomatis(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'jadwal')
            ->set('autoPublishGlobal', true)
            ->set('autoPublishDefault', BeritaSumber::PUBLISH_TERJADWAL)
            ->set('jadwalOffsetDefault', '90')
            ->set('publishBroadcastDefault', true)
            ->set('autoRewriteMaks', '2')
            ->call('simpanPengaturan')
            ->assertHasNoErrors();

        $this->assertSame('1', PengaturanSitus::ambil('integrasi_berita_auto_publish_aktif'));
        $this->assertSame(BeritaSumber::PUBLISH_TERJADWAL, PengaturanSitus::ambil('integrasi_berita_auto_publish'));
        $this->assertSame('90', PengaturanSitus::ambil('integrasi_berita_jadwal_offset_menit'));
        $this->assertSame('1', PengaturanSitus::ambil('integrasi_berita_publish_broadcast'));
        $this->assertSame('2', PengaturanSitus::ambil('integrasi_berita_auto_rewrite_maks'));
    }

    public function test_buka_detail_log_yang_tidak_ada_memberi_pesan_dan_tidak_membuka_panel(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'log')
            ->call('bukaDetail', (string) Str::uuid())
            ->assertSet('detailBatchId', null)
            ->assertSee('Log sinkron tidak ditemukan');
    }

    private function siapkanOpenRouter(array $opsiBalasan): void
    {
        PengaturanSitus::simpan('openrouter_api_key', 'kunci-uji-lokal', 'ai');
        PengaturanSitus::simpan('openrouter_model_berita', 'model-uji', 'ai');

        $isiPanjang = '<p>' . str_repeat('Naskah hasil tulis ulang AI yang cukup panjang. ', 6) . '</p>';

        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'judul' => 'Judul Baru Hasil Tulis Ulang',
                            'isi_konten' => $isiPanjang,
                        ], JSON_UNESCAPED_UNICODE),
                    ],
                    'finish_reason' => $opsiBalasan['finish_reason'],
                ]],
                'usage' => ['total_tokens' => 100],
            ], 200),
        ]);
    }
}