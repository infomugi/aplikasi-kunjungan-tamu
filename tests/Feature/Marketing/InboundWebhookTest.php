<?php

namespace Tests\Feature\Marketing;

use App\Jobs\BalasMarketingAiJob;
use App\Jobs\ProsesWebhookWhatsappJob;
use App\Models\Content\{WhatsappBot, WhatsappPesan};
use App\Models\Core\PengaturanSitus;
use App\Models\Marketing\{Aktivitas, Penerima, Pengiriman, WebhookInbox};
use App\Services\Marketing\{MarketingSettings, MarketingState, WebhookInboxService};
use App\Services\{WhatsappMarketingAiService, WhatsappMarketingService};
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

/**
 * PRD §5.4 + keputusan D1: webhook masuk disimpan idempoten, diproses sekali,
 * dan tidak pernah hilang senyap — lewat pekerja antrean maupun fallback inline.
 *
 * Semua HTTP diarahkan ke host palsu (Http::fake): tidak ada pesan sungguhan.
 * Dispatch job memakai koneksi `marketing` (database, after_commit) sehingga di
 * dalam tes event diproses lewat `WebhookInboxService::process()` — persis yang
 * dilakukan pekerja antrean di produksi.
 */
class InboundWebhookTest extends MarketingTestCase
{
    private const TOKEN = 'token-uji-marketing';

    /** Jawaban AI yang dikembalikan host palsu (lihat stub()). */
    private array $jawabanAi = [
        'intent' => 'lainnya', 'reply' => 'Terima kasih atas jawabannya.',
        'needs_human' => false, 'reason' => null, 'collected_fields' => [],
    ];

    /**
     * Semua permintaan keluar dipalsukan; AI memberi jawaban dari $jawabanAi.
     *
     * `Http::fake()` hanya boleh dipanggil sekali per tes: tiap pola disimpan
     * sebagai closure tambahan dan pola pertama yang cocok menang, sehingga stub
     * ke dua tidak pernah dipakai. Ganti isi lewat gantiAi() daripada fake ulang.
     */
    private function stub(string $state = 'open'): void
    {
        PengaturanSitus::simpan('openrouter_api_key', 'kunci-uji-ai', 'ai');
        Http::fake([
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => $state]], 200),
            'evolution.test/message/sendText/*' => fn () => Http::response(['key' => ['id' => 'WA-'.Str::random(12)], 'status' => 'OK'], 200),
            'openrouter.ai/*' => fn () => Http::response(['choices' => [['message' => ['content' => json_encode($this->jawabanAi, JSON_UNESCAPED_UNICODE)]]]], 200),
            '*' => Http::response(['choices' => [['message' => ['content' => '{}']]]], 200),
        ]);
    }

    /** Ubah respons AI tanpa mendaftarkan stub baru. */
    private function gantiAi(array $jawaban): void
    {
        $this->jawabanAi = array_replace($this->jawabanAi, $jawaban);
    }

    private function muat(string $nomor, string $teks, string $id): array
    {
        return ['event' => 'messages.upsert', 'instance' => 'portal-uji', 'data' => [
            'key' => ['remoteJid' => $nomor.'@s.whatsapp.net', 'fromMe' => false, 'id' => $id],
            'message' => ['conversation' => $teks],
            'pushName' => 'Rina',
        ]];
    }

    /** Terima event lewat HTTP sungguhan, lalu proses baris inbox seperti pekerja. */
    private function terima(array $payload): string
    {
        $sebelum = WebhookInbox::pluck('id')->all();
        Queue::fake();
        $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $payload)->assertOk();
        $id = WebhookInbox::whereNotIn('id', $sebelum)->value('id');
        $this->assertNotNull($id, 'Event tidak tersimpan di inbox webhook.');
        app(WebhookInboxService::class)->process((string) $id);

        return (string) $id;
    }

    /** Kampanye berjalan + percakapan nyata (chat dibuat oleh pengiriman pertama). */
    private function siapChat(): array
    {
        $this->travelTo('2026-12-02 03:00:00');
        $this->siapkan(['jam_mulai' => '00:00', 'jam_selesai' => '23:59', 'interval' => 0]);
        $this->actingAs($this->editor());
        $this->stub();

        $kontak = $this->kontak();
        $kampanye = $this->kampanye([$kontak->id], ['templates' => [
            'penawaran' => 'Halo {nama}, paket {nama_paket}. Balas STOP untuk berhenti.',
            'followup_1' => 'Lanjutan {nama_paket} untuk {nama}.',
            'followup_2' => 'Penawaran terakhir untuk {nama}: {manfaat_paket}.',
        ]]);
        $this->aktifkan($kampanye);
        $p = $this->penerimaAktif($kontak);
        Pengiriman::where('penerima_id', $p->id)->update(['dijadwalkan_pada' => now()->subMinute()]);
        app(WhatsappMarketingService::class)->send(Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->value('id'));
        $this->assertSame('diterima_gateway', Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->value('status'));

        return [$kontak->fresh(), $kampanye->fresh(), Penerima::with('chat')->find($p->id)];
    }

    public function test_webhook_kembar_hanya_memproses_sekali(): void
    {
        [$kontak] = $this->siapChat();
        Queue::fake();
        $payload = $this->muat($kontak->nomor_whatsapp, 'Saya tertarik', 'WA-DEDUP-1');

        foreach ([1, 2, 3] as $i) {
            $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $payload)->assertOk();
        }

        $this->assertSame(1, WebhookInbox::count(), 'Webhook kembar harus memakai satu baris inbox.');
        // Tanpa worker, event diproses pada request: tidak boleh ada job yang
        // menggantung di antrean yang tidak pernah dikuras.
        Queue::assertNotPushed(ProsesWebhookWhatsappJob::class);
        $this->assertNull(MarketingState::umur(MarketingState::DENYUT_PEKERJA), 'Jalur inline tidak boleh menulis denyut pekerja.');
        $baris = WebhookInbox::first();

        // Dua kali proses baris yang sama (mis. pekerja kembar) = satu pesan masuk.
        app(WebhookInboxService::class)->process($baris->id);
        app(WebhookInboxService::class)->process($baris->id);
        $this->assertSame('selesai', $baris->fresh()->status);
        $this->assertSame(1, WhatsappPesan::where('wa_message_id', 'WA-DEDUP-1')->count());
        $this->assertSame(1, (int) $baris->fresh()->percobaan, 'Event selesai tidak boleh dicoba ulang.');
    }

    public function test_token_salah_dan_instance_asing_ditolak(): void
    {
        $this->siapkan();
        Queue::fake();

        $this->postJson('/api/webhook/whatsapp?token=palsu', $this->muat('6281234567890', 'halo', 'WA-TOKEN-1'))->assertForbidden();
        $this->postJson('/api/webhook/whatsapp', $this->muat('6281234567890', 'halo', 'WA-TOKEN-2'))->assertForbidden();
        $ini = $this->muat('6281234567890', 'halo', 'WA-TOKEN-3');
        $ini['instance'] = 'instance-lain';
        $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $ini)->assertForbidden();

        $this->assertSame(0, WebhookInbox::count(), 'Event yang ditolak tidak boleh masuk inbox.');
        Queue::assertNothingPushed();

        // Token via header juga diterima (kontrak Evolution alternate).
        $this->postJson('/api/webhook/whatsapp', $this->muat('6281234567890', 'halo', 'WA-TOKEN-4'), ['X-Bot-Token' => self::TOKEN])->assertOk();
        $this->assertSame(1, WebhookInbox::count());
    }

    public function test_balasan_membatalkan_followup_dan_naik_versi_konteks(): void
    {
        [$kontak, $kampanye, $p] = $this->siapChat();
        app(WhatsappMarketingService::class)->recordAccepted(
            Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->first(), $p);
        $queue = Pengiriman::where('penerima_id', $p->id)->whereIn('jenis', ['followup_1', 'followup_2'])->get();
        $this->assertCount(2, $queue);

        $versi = (int) $p->versi_konteks;
        $this->terima($this->muat($kontak->nomor_whatsapp, 'Boleh kirim detailnya', 'WA-BALAS-1'));
        Queue::assertPushed(BalasMarketingAiJob::class, fn (BalasMarketingAiJob $job) => $job->versiKonteks === $versi + 1);

        $p->refresh();
        $this->assertSame('merespons', $p->tahap);
        $this->assertNotNull($p->balasan_pertama_pada);
        $this->assertFalse($p->followup_aktif, 'Follow-up otomatis mati begitu kontak menjawab.');
        $this->assertSame($versi + 1, (int) $p->versi_konteks);
        foreach ($queue as $row) $this->assertSame('dibatalkan', $row->fresh()->status);
        $this->assertSame('masuk', WhatsappPesan::where('wa_message_id', 'WA-BALAS-1')->value('arah'));
        $this->assertSame($p->chat_id, WhatsappPesan::where('wa_message_id', 'WA-BALAS-1')->value('chat_id'));
    }

    public function test_inferensi_dengan_versi_lama_tidak_mengubah_apa_pun(): void
    {
        [$kontak, $kampanye, $p] = $this->siapChat();
        $pesan = WhatsappPesan::create(['chat_id' => $p->chat_id, 'arah' => 'masuk', 'tipe' => 'teks', 'isi' => 'Tanya harga', 'ai_status' => 'menunggu']);

        // Admin mengambil alih: versi konteks naik, jawaban AI versi lama no-op.
        app(WhatsappMarketingService::class)->handover($p->id, false, 'Diambil alih admin.');
        app(WhatsappMarketingAiService::class)->reply($pesan->id, 1);

        $this->assertSame(0, Pengiriman::where('penerima_id', $p->id)->where('jenis', 'balasan_ai')->count());
        $this->assertSame('menunggu', $pesan->fresh()->ai_status, 'Pesan tidak boleh ditandai oleh versi basi.');
        $this->assertCount(0, Http::recorded(fn ($request) => str_contains($request->url(), 'openrouter.ai')), 'Versi basi tidak boleh memanggil AI.');
    }

    public function test_inferensi_valid_balas_dan_menyerahkan_saat_perlu_admin(): void
    {
        [$kontak, $kampanye, $p] = $this->siapChat();
        $pesan = WhatsappPesan::create(['chat_id' => $p->chat_id, 'arah' => 'masuk', 'tipe' => 'teks', 'isi' => 'Berapa harganya?', 'ai_status' => 'menunggu']);

        app(WhatsappMarketingAiService::class)->reply($pesan->id, (int) $p->versi_konteks);
        $balasan = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'balasan_ai')->first();
        $this->assertNotNull($balasan, 'Balasan AI tidak dibuat.');
        $this->assertSame('Terima kasih atas jawabannya.', $balasan->isi);
        $this->assertSame('ai:'.$pesan->id, $balasan->idempotency_key);
        $this->assertSame('selesai', $pesan->fresh()->ai_status);
        $this->assertFalse($p->fresh()->perlu_admin);

        // needs_human: tidak menambah balasan, serahkan ke admin.
        $lain = WhatsappPesan::create(['chat_id' => $p->chat_id, 'arah' => 'masuk', 'tipe' => 'teks', 'isi' => 'Saya mau komplain', 'ai_status' => 'menunggu']);
        $this->gantiAi(['intent' => 'minta_admin', 'reply' => 'Baik.', 'needs_human' => true, 'reason' => 'Komplain di luar lingkup bot.']);
        app(WhatsappMarketingAiService::class)->reply($lain->id, (int) $p->fresh()->versi_konteks);
        $this->assertTrue($p->fresh()->perlu_admin, 'needs_human harus menandai perlu_admin.');
        $this->assertSame('selesai', $lain->fresh()->ai_status);
        $this->assertSame(1, Pengiriman::where('penerima_id', $p->id)->where('jenis', 'balasan_ai')->count());
    }

    public function test_stop_dari_inbox_menutup_semua_pendekatan_sekali_saja(): void
    {
        [$kontak, $kampanye, $p] = $this->siapChat();

        // Pendekatan kedua pada kontak yang sama (kampanye lain) untuk bukti lintas kampanye.
        $kampanyeLain = $this->kampanye([], ['nama' => 'Kampanye Lain', 'status' => 'terjadwal', 'snapshot' => $kampanye->snapshot]);
        $penerimaLain = Penerima::create(['kampanye_id' => $kampanyeLain->id, 'kontak_id' => $kontak->id, 'identitas' => $p->identitas, 'tahap' => 'dihubungi']);
        app(WhatsappMarketingService::class)->outbox($penerimaLain, 'penawaran', 'Penawaran lain', $penerimaLain->id.':penawaran');

        $ini = $this->terima($this->muat($kontak->nomor_whatsapp, 'stop', 'WA-STOP-1'));

        $kontak->refresh();
        $this->assertSame('jangan_hubungi', $kontak->status);
        $this->assertSame('STOP', $kontak->alasan_penghentian);
        $this->assertNotNull($kontak->dihentikan_pada);
        $this->assertSame('selesai', $p->fresh()->status);
        $this->assertSame('selesai', $penerimaLain->fresh()->status, 'STOP harus menutup semua pendekatan kontak.');
        $this->assertSame(0, Pengiriman::whereIn('penerima_id', [$p->id, $penerimaLain->id])->where('status', 'menunggu')->count());
        $this->assertSame(0, WhatsappPesan::where('wa_message_id', 'WA-STOP-1')->count(), 'STOP tidak ditulis sebagai pesan marketing.');
        $this->assertSame(1, Aktivitas::where('kontak_id', $kontak->id)->where('jenis', 'jangan_hubungi')->count());

        // Event sama sekali lagi: tidak ada perubahan dan tidak ada audit ganda.
        app(WebhookInboxService::class)->process($ini);
        $this->assertSame(1, Aktivitas::where('kontak_id', $kontak->id)->where('jenis', 'jangan_hubungi')->count());
        $this->assertSame('selesai', WebhookInbox::find($ini)->status);
    }

    public function test_pemicu_bot_lain_melepas_kepemilikan_marketing(): void
    {
        [$kontak, $kampanye, $p] = $this->siapChat();
        WhatsappBot::updateOrCreate(['kunci' => 'laporan'], [
            'nama' => 'Bot Laporan Uji', 'tipe' => WhatsappBot::TIPE_LAPORAN, 'aktif' => true,
            'kata_pemicu' => 'LAPOR', 'system_prompt' => 'uji',
        ]);

        $this->terima($this->muat($kontak->nomor_whatsapp, 'LAPOR jalan rusak', 'WA-LAPOR-1'));

        $this->assertSame('selesai', $p->fresh()->status, 'Perintah bot lain harus menutup pendekatan marketing.');
        $this->assertSame('dibatalkan', $p->fresh()->tahap);
        $this->assertNull($kontak->fresh()->penerima_aktif_id, 'Kepemilikan kontak dilepas.');
        $this->assertSame(0, Pengiriman::where('penerima_id', $p->id)->where('status', 'menunggu')->count());
        $this->assertSame(1, WhatsappPesan::where('wa_message_id', 'WA-LAPOR-1')->count(), 'Pesan laporan tetap tercatat sekali.');
    }

    public function test_kunci_percakapan_menunda_event_tanpa_kegagalan_http(): void
    {
        [$kontak] = $this->siapChat();
        Queue::fake();

        // Pegang lock kontak seperti pemrosesan lain, lalu buat heartbeat basi
        // supaya jalur inline dipakai (keputusan D1).
        $lock = Cache::lock('marketing:contact:'.$kontak->id, 900);
        $this->assertTrue($lock->get());
        $this->travelTo(now()->addMinutes(3));

        $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $this->muat($kontak->nomor_whatsapp, 'Halo lagi', 'WA-SIBUK-1'))->assertOk();

        $baris = WebhookInbox::where('event', 'messages.upsert')->first();
        $this->assertSame('menunggu', $baris->status, 'Event yang tertunda tidak boleh ditandai gagal.');
        $this->assertStringContainsString('menunggu', strtolower((string) $baris->kesalahan));
        $this->assertSame(0, WhatsappPesan::where('wa_message_id', 'WA-SIBUK-1')->count());

        // Setelah lock lepas, event yang sama diproses dan pesan tercatat sekali.
        $lock->release();
        app(WebhookInboxService::class)->process($baris->id);
        $this->assertSame('selesai', $baris->fresh()->status);
        $this->assertSame(1, WhatsappPesan::where('wa_message_id', 'WA-SIBUK-1')->count());
    }

    public function test_fallback_inline_hanya_saat_denyut_pekerja_basi(): void
    {
        [$kontak] = $this->siapChat();
        Queue::fake();

        // Denyut basi (tidak ada pekerja): event diproses pada request ini.
        $this->travelTo(now()->addMinutes(3));
        $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $this->muat($kontak->nomor_whatsapp, 'Kirim brosur', 'WA-INLINE-1'))->assertOk();
        Queue::assertNotPushed(ProsesWebhookWhatsappJob::class, 'Inline tidak boleh mengantrekan ulang event yang sudah diproses.');
        $this->assertSame('selesai', WebhookInbox::where('event', 'messages.upsert')->value('status'));
        $this->assertSame(1, WhatsappPesan::where('wa_message_id', 'WA-INLINE-1')->count());

        // Denyut segar: hanya diantrekan, worker yang memproses.
        MarketingState::tulis(MarketingState::DENYUT_PEKERJA);
        $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $this->muat($kontak->nomor_whatsapp, 'Terima kasih', 'WA-INLINE-2'))->assertOk();
        $this->assertSame('menunggu', WebhookInbox::where('status', 'menunggu')->value('status'));
        $this->assertSame(0, WhatsappPesan::where('wa_message_id', 'WA-INLINE-2')->count());
        Queue::assertPushed(ProsesWebhookWhatsappJob::class, 1);
        $this->assertTrue(MarketingState::pekerjaHidup(), 'Denyut disimpan di DB (keputusan D4) dan masih segar.');
    }

    public function test_event_delivery_dan_connection_dipetakan_tanpa_mengirim_pesan(): void
    {
        [$kontak, $kampanye, $p] = $this->siapChat();
        $row = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->first();
        Pengiriman::whereKey($row->id)->update(['provider_message_id' => 'WA-DELIV-1', 'instance' => 'portal-uji']);

        $this->terima(['event' => 'messages.update', 'instance' => 'portal-uji',
            'data' => [['key' => ['id' => 'WA-DELIV-1'], 'update' => ['status' => 'READ']]]]);
        $row->refresh();
        $this->assertSame('dibaca', $row->status);
        $this->assertNotNull($row->read_at);
        $this->assertNotNull($row->delivered_at);

        $this->terima(['event' => 'connection.update', 'instance' => 'portal-uji', 'data' => ['state' => 'close']]);
        $this->assertSame('close', MarketingState::baca(MarketingState::STATUS_GATEWAY)['state']);
        $this->assertSame(0, WhatsappPesan::where('arah', 'masuk')->count());
    }

    public function test_kontak_asing_diserahkan_ke_router_lama(): void
    {
        $this->travelTo('2026-12-02 03:00:00');
        $this->siapkan();
        $this->stub();

        $ini = $this->terima($this->muat('62899977766', 'halo', 'WA-ASING-1'));

        $this->assertSame('selesai', WebhookInbox::find($ini)->status);
        $this->assertSame(0, Penerima::count(), 'Nomor di luar daftar kontak marketing tidak boleh dibuatkan penerima.');
        $this->assertSame(0, \App\Models\Marketing\Kontak::where('nomor_whatsapp', '62899977766')->count());
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }
}
