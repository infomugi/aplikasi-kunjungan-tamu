<?php

namespace Tests\Feature;

use App\Livewire\Backend\Berita\BeritaIntegrasi;
use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\BeritaSumberKeyword;
use App\Models\Content\KategoriBerita;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\Berita\PromosiSinkronBerita;
use App\Services\WhatsappBroadcastService;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

/**
 * FR-20.1 / §26 — penutup temuan review F-8 (boilerplatemarker), F-1 (hapus
 * sumber cascade) dan F-5 (batas aksi massal + broadcast). Semua HTTP di-fake:
 * tidak ada panggilan AI maupun WhatsApp yang benar-benar keluar.
 */
class BeritaIntegrasiFase201Test extends TestCase
{
    private function admin(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    private function kategori(): KategoriBerita
    {
        return KategoriBerita::query()->firstOrFail();
    }

    /**
     * @param  array<string,mixed>  $tambahan
     */
    private function sumber(array $tambahan = []): BeritaSumber
    {
        return BeritaSumber::create(array_merge([
            'nama' => 'Sumber Fase 201',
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
            'kategori_id' => $this->kategori()->id,
            'penulis_id' => $this->admin()->id,
            'batas_per_run' => 20,
            'maks_halaman' => 1,
            'aktif' => true,
            'sinkron_otomatis' => false,
            'interval_menit' => 60,
            'auto_publish' => BeritaSumber::PUBLISH_TIDAK,
            'auto_rewrite' => false,
            'gaya_bahasa' => 'jurnalistik',
        ], $tambahan));
    }

    /**
     * Item penampungan siap uji (tanpa hasil rewrite).
     *
     * @param  array<string,mixed>  $tambahan
     */
    private function item(BeritaSumber $sumber, array $tambahan = []): BeritaSinkronItem
    {
        $kode = strtolower(\Illuminate\Support\Str::random(10));

        return BeritaSinkronItem::create(array_merge([
            'berita_sumber_id' => $sumber->id,
            'kunci_sumber' => hash('sha256', 'fase201-'.$kode),
            'judul_asli' => 'Judul Asli Item '.$kode,
            'isi_asli' => '<p>'.str_repeat('Isi berita yang harus tetap ada di dalam artikel. ', 8).'</p>',
            'ringkasan' => 'Ringkasan item.',
            'status_rewrite' => BeritaSinkronItem::REWRITE_NONAKTIF,
            'status' => BeritaSinkronItem::STATUS_MENUNGGU,
            'image_url' => 'https://example.com/gambar-'.$kode.'.jpg',
            'sumber_nama' => 'Media Uji',
            'url_sumber' => 'https://example.com/artikel/'.$kode,
            'tanggal_sumber' => now()->subDay(),
            'kategori_id' => $sumber->kategori_id,
        ], $tambahan));
    }

    // ---- F-8 / §26.2a: marker boilerplate tidak boleh ikut ke Berita ----

    public function test_marker_boilerplate_dalam_anchor_dibuang_sebelum_masuk_berita(): void
    {
        $sumber = $this->sumber();
        $isi = '<p>'.str_repeat('Isi berita yang harus tetap ada di dalam artikel. ', 8).'</p>'
            .'<p><a href="https://example.com/terbaru" target="_blank"><br>### Terbaru Lainnya ###</a></p>'
            .'<p>'.str_repeat('Paragraf penutup artikel yang tetap dipertahankan. ', 8).'</p>';

        $item = $this->item($sumber, ['isi_asli' => $isi]);

        $berita = app(PromosiSinkronBerita::class)->terima($item, false, null, $this->admin());

        $this->assertStringNotContainsString('###', (string) $berita->isi_konten);
        $this->assertStringNotContainsString('Terbaru Lainnya', (string) $berita->isi_konten);
        $this->assertStringNotContainsString('example.com/terbaru', (string) $berita->isi_konten);
        $this->assertStringContainsString('Isi berita yang harus tetap ada', (string) $berita->isi_konten);

        // Naskah asli di penampungan tidak pernah ditimpa oleh jalur promosi.
        $this->assertSame($isi, (string) $item->refresh()->isi_asli);
    }

    public function test_boilerplate_pada_hasil_rewrite_dibersihkan_sebelum_disimpan(): void
    {
        config(['queue.default' => 'sync']);
        PengaturanSitus::simpan('openrouter_api_key', 'kunci-uji-lokal', 'ai');
        PengaturanSitus::simpan('openrouter_model_berita', 'model-uji', 'ai');
        PengaturanSitus::simpan('integrasi_berita_aktif', '1', 'integrasi_berita');

        $sumber = $this->sumber();
        $item = $this->item($sumber, [
            'isi_asli' => '<p>'.str_repeat('Naskah asli yang cukup panjang untuk bahan tulis ulang oleh model AI. ', 6).'</p>',
            'status_rewrite' => BeritaSinkronItem::REWRITE_DIJADWALKAN,
            'judul_hasil' => null,
            'isi_hasil' => null,
        ]);

        Http::fake([
            '*openrouter*' => Http::response([
                'choices' => [[
                    'message' => ['content' => json_encode([
                        'judul' => 'Judul Hasil Tulis Ulang',
                        'isi_konten' => '<p>'.str_repeat('Naskah hasil tulis ulang AI yang cukup panjang isinya. ', 6).'</p>'
                            .'<p><a href="https://example.com/lainnya">### Berita Lainnya ###</a></p>',
                    ], JSON_UNESCAPED_UNICODE)],
                    'finish_reason' => 'stop',
                ]],
                'usage' => ['total_tokens' => 100],
            ], 200),
        ]);

        $batch = \App\Models\Content\TulisUlangItemSinkron::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'item_ids' => [(string) $item->id],
            'gaya_bahasa' => 'jurnalistik',
            'status' => \App\Models\Content\TulisUlangItemSinkron::STATUS_MENUNGGU,
            'diproses' => 0,
            'berhasil' => 0,
            'gagal' => 0,
            'log' => [],
        ]);

        \App\Jobs\ProsesRewriteItemSinkron::dispatchSync((string) $batch->id);

        $item->refresh();
        $this->assertSame(BeritaSinkronItem::REWRITE_BERHASIL, $item->status_rewrite, 'alasan: '.(string) $item->alasan_rewrite);
        $this->assertStringNotContainsString('###', (string) $item->isi_hasil);
        $this->assertStringNotContainsString('Berita Lainnya', (string) $item->isi_hasil);
        $this->assertStringContainsString('Naskah hasil tulis ulang AI', (string) $item->isi_hasil);
    }

    public function test_tagar_dan_fragmen_url_tidak_ikut_dibuang_pembersih(): void
    {
        $sumber = $this->sumber();
        $isi = '<p>'.str_repeat('Berita tentang adopsi teknologi di daerah. ', 8).'</p>'
            .'<p>Diskusi tagar #AI #Teknologi dan tautan https://example.com/berita#bagian-2 dibiarkan utuh.</p>';

        $item = $this->item($sumber, ['isi_asli' => $isi]);
        $berita = app(PromosiSinkronBerita::class)->terima($item, false, null, $this->admin());

        $this->assertStringContainsString('#AI', (string) $berita->isi_konten);
        $this->assertStringContainsString('#Teknologi', (string) $berita->isi_konten);
        $this->assertStringContainsString('#bagian-2', (string) $berita->isi_konten);
    }

    // ---- F-1 / §26.2b: hapus sumber membutuhkan konfirmasi kedua ----

    public function test_hapus_sumber_diblokir_lalu_dihapus_pada_konfirmasi_kedua(): void
    {
        $sumber = $this->sumber(['nama' => 'Media Yang Dihapus']);
        $item = $this->item($sumber);
        BeritaSumberKeyword::create([
            'berita_sumber_id' => $sumber->id,
            'keyword_id' => 'kw-201',
            'label' => 'bandung',
            'category' => 'instansi',
            'dipilih' => false,
            'sinkron_pada' => now(),
        ]);
        $sumber->simpanApiKey('kunci-rahasia-uji-201');

        /** @var array<int,MessageLogged> $dicatat */
        $dicatat = [];
        Log::listen(function (MessageLogged $event) use (&$dicatat): void {
            $dicatat[] = $event;
        });

        $this->actingAs($this->admin());

        $ui = Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'sumber')
            ->call('hapus', (string) $sumber->id)
            ->assertSet('hapusMenungguId', (string) $sumber->id)
            ->assertSee('ditahan: 1 item penampungan dan 1 keyword ikut terhapus permanen', false);

        // Aksi pertama tidak menghapus apa pun.
        $this->assertDatabaseHas('berita_sumber', ['id' => (string) $sumber->id]);
        $this->assertDatabaseHas('berita_sinkron_item', ['id' => (string) $item->id]);

        // Konfirmasi kedua pada baris yang sama (klik "Hapus sumber" sekali lagi).
        $ui->call('hapus', (string) $sumber->id)
            ->assertSet('hapusMenungguId', null)
            ->assertSee('ikut terhapus permanen; artikel Berita yang sudah masuk tetap tersimpan', false);

        $this->assertDatabaseMissing('berita_sumber', ['id' => $sumber->id]);
        // Cascade ON DELETE: item penampungan + keyword ikut hilang.
        $this->assertSame(0, BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->count());
        $this->assertSame(0, BeritaSumberKeyword::query()->where('berita_sumber_id', $sumber->id)->count());
        // API key sumber tidak meninggalkan baris.
        $this->assertSame(0, PengaturanSitus::query()->where('kunci_pengaturan', 'berita_sumber_'.$sumber->id.'_api_key')->count());

        $audit = collect($dicatat)
            ->filter(fn (MessageLogged $e): bool => str_contains((string) $e->message, 'Integrasi Berita: sumber dihapus'))
            ->first();

        $this->assertNotNull($audit, 'jejak audit penghapusan sumber harus ada');
        $this->assertArrayNotHasKey('api_key', (array) $audit->context);
        $this->assertStringNotContainsString(
            'kunci-rahasia-uji-201',
            (string) json_encode((array) $audit->context, JSON_UNESCAPED_UNICODE)
        );
        $this->assertSame(1, (int) ($audit->context['item_penampungan_terhapus'] ?? 0));
        $this->assertSame(1, (int) ($audit->context['keyword_terhapus'] ?? 0));
    }

    public function test_sumber_kosong_dapat_dihapus_satu_kali_tanpa_konfirmasi_tambahan(): void
    {
        $sumber = $this->sumber(['nama' => 'Sumber Kosong']);

        $this->actingAs($this->admin());

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'sumber')
            ->call('hapus', (string) $sumber->id)
            ->assertSee('Tidak ada item penampungan atau keyword yang ikut terhapus', false);

        $this->assertDatabaseMissing('berita_sumber', ['id' => $sumber->id]);
    }

    public function test_batal_hapus_membatalkan_konfirmasi(): void
    {
        $sumber = $this->sumber();
        $this->item($sumber);

        $this->actingAs($this->admin());

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'sumber')
            ->call('hapus', (string) $sumber->id)
            ->call('batalHapus')
            ->assertSet('hapusMenungguId', null)
            ->assertSet('hapusDampak', []);

        $this->assertDatabaseHas('berita_sumber', ['id' => $sumber->id]);
        $this->assertSame(1, BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->count());
    }

    // ---- F-5 / §26.2c: batas aksi massal + broadcast direm ----

    public function test_promosi_massal_dibatasi_dan_broadcast_tidak_dikirim(): void
    {
        $sumber = $this->sumber(['publish_broadcast' => true]);
        $ids = [];
        for ($i = 0; $i < BeritaIntegrasi::MAKS_PROMOSI_TERPILIH + 3; $i++) {
            $ids[] = (string) $this->item($sumber)->id;
        }

        $broadcast = Mockery::spy(WhatsappBroadcastService::class);
        $this->app->instance(WhatsappBroadcastService::class, $broadcast);

        $this->actingAs($this->admin());

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'penampungan')
            ->set('pilihItem', $ids)
            ->call('promosikanTerpilih', true)
            ->assertSee('Batas '.BeritaIntegrasi::MAKS_PROMOSI_TERPILIH.' item per aksi: 3 item belum disentuh', false)
            ->assertSee('Broadcast WhatsApp tidak dikirim otomatis untuk promosi massal', false);

        $this->assertSame(BeritaIntegrasi::MAKS_PROMOSI_TERPILIH, Berita::query()->where('berita_sumber_id', $sumber->id)->count());
        $this->assertSame(3, BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->where('status', BeritaSinkronItem::STATUS_MENUNGGU)->count());
        $broadcast->shouldNotHaveReceived("kirimOtomatis");
    }

    public function test_promosi_satu_item_tetap_mengirim_broadcast_sumber(): void
    {
        $sumber = $this->sumber(['publish_broadcast' => true]);
        $item = $this->item($sumber);

        $broadcast = Mockery::spy(WhatsappBroadcastService::class);
        $this->app->instance(WhatsappBroadcastService::class, $broadcast);

        $this->actingAs($this->admin());

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'penampungan')
            ->set('pilihItem', [(string) $item->id])
            ->call('promosikanTerpilih', true)
            ->assertSee('1 item dipublikasikan.', false);

        $this->assertSame('published', (string) Berita::query()->where('berita_sumber_id', $sumber->id)->value('status_publikasi'));
        $broadcast->shouldHaveReceived("kirimOtomatis");
    }

    public function test_promosi_dengan_daftar_id_raksasa_ditolak_validasi(): void
    {
        $sumber = $this->sumber();
        $asli = $this->item($sumber);

        // Payload client yang melebihi batas "pilih semua" tidak boleh memicu
        // pekerjaan apa pun, meskipun hanya satu id yang benar-benar ada.
        $ids = [(string) $asli->id];
        for ($i = 0; $i < BeritaIntegrasi::MAKS_PILIHAN_ITEM; $i++) {
            $ids[] = sprintf('00000000-0000-4000-8000-%012d', $i);
        }

        $this->actingAs($this->admin());

        $ui = Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'penampungan')
            ->set('pilihItem', $ids)
            ->call('promosikanTerpilih', false);

        $ui->assertHasErrors('pilihItem');

        $this->assertSame(0, Berita::query()->where('berita_sumber_id', $sumber->id)->count());
        $this->assertTrue($asli->refresh()->bisaDipromosikan());
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
