<?php

namespace Tests\Feature\Marketing;

use App\Models\Content\WhatsappBot;
use App\Models\Content\WhatsappChat;
use App\Models\Content\WhatsappPesan;
use App\Models\Marketing\Pengiriman;
use App\Models\Marketing\WebhookInbox;
use App\Services\Marketing\MarketingState;
use App\Services\Marketing\WebhookInboxService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

/**
 * Addendum 2 task #9 — bot "tidak berfungsi" karena runtime, bukan niat:
 *
 * A. Heartbeat `wa.queue_heartbeat` dulu ditulis jalur inline sehingga satu
 *    pesan membuat 90 detik berikutnya hanya diantrekan ke worker yang tidak
 *    ada. Test mengunci: pesan berurutan <90 detik tanpa worker semuanya
 *    diproses dan heartbeat pekerja tetap kosong.
 * C. Event yang tertahan (`menunggu` basi, lease `diproses` kedaluwarsa) harus
 *    disapu ulang otomatis, tetap idempoten (satu balasan per pesan).
 * B. `GET /api/cron/marketing/dispatch` menjalankan `marketing:dispatch
 *    --inline` tanpa worker supaya outbox kampanye tidak menggantung.
 *
 * Semua HTTP dipalsukan: nol pengiriman WhatsApp dan nol panggilan AI nyata.
 */
class WebhookPemulihanTest extends MarketingTestCase
{
    private const TOKEN = 'token-uji-marketing';

    private const NOMOR = '628001110002';

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkan();
        Http::fake([
            'evolution.test/message/sendText/*' => fn () => Http::response(['key' => ['id' => 'WA-'.Str::random(12)], 'status' => 'OK'], 200),
            'evolution.test/message/sendButtons/*' => fn () => Http::response(['key' => ['id' => 'BTN-'.Str::random(12)], 'status' => 'OK'], 200),
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']], 200),
            '*' => Http::response(['choices' => [['message' => ['content' => '{}']]]], 200),
        ]);

        WhatsappBot::updateOrCreate(['kunci' => 'siaran'], [
            'nama' => 'Bot Siaran Uji',
            'tipe' => WhatsappBot::TIPE_SIARAN,
            'aktif' => true,
            'kata_pemicu' => 'siaran',
            'sapaan' => 'Kanal Siaran Pers Uji.',
            'system_prompt' => 'uji',
            'maks_riwayat' => 16,
            'timeout_jam' => 24,
            'urutan' => 2,
        ]);
    }

    // ==================== A: pesan berurutan tanpa worker ====================

    public function test_pesan_berurutan_di_bawah_90_detik_semua_diproses_tanpa_worker(): void
    {
        // Tiga pesan berjarak 10 detik, jauh di bawah jendela heartbeat 90 detik.
        foreach (['siaran', 'Naskah siaran pers uji untuk alur berurutan.', 'publish'] as $i => $teks) {
            $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $this->muat($teks, 'WA-BERURUT-'.$i))->assertOk();
            if ($i < 2) {
                $this->travelTo(now()->addSeconds(10));
            }
        }

        $this->assertSame(3, WebhookInbox::count());
        $this->assertSame(0, WebhookInbox::where('status', '!=', 'selesai')->count(), 'Semua pesan harus selesai pada request-nya.');
        $this->assertSame(3, WhatsappPesan::where('arah', 'masuk')->count());

        $chat = WhatsappChat::where('nomor_whatsapp', self::NOMOR)->orderByDesc('dibuat_pada')->first();
        $this->assertNotNull($chat);
        $this->assertSame('konfirmasi', $chat->data_terkumpul['tahap'] ?? null, 'Pesan ketiga harus diproses, bukan menganggur menunggu worker.');
        $this->assertNull(MarketingState::umur(MarketingState::DENYUT_PEKERJA), 'Jalur inline tidak boleh mengaku sebagai worker.');
    }

    public function test_denyut_pekerja_hanya_ditulis_pekerja_sungguhan(): void
    {
        $baris = WebhookInbox::create([
            'instance' => 'portal-uji',
            'dedup_key' => hash('sha256', 'WA-WORKER-1'),
            'event' => 'messages.upsert',
            'payload' => ['instance' => 'portal-uji', 'event' => 'messages.upsert', 'data' => $this->muat('siaran', 'WA-WORKER-1')['data']],
            'status' => 'menunggu',
        ]);

        $this->assertNull(MarketingState::umur(MarketingState::DENYUT_PEKERJA));

        // Pekerja antrean sungguhan: memproses dengan penanda worker.
        app(WebhookInboxService::class)->process($baris->id, true);

        $this->assertSame('selesai', $baris->fresh()->status);
        $umur = MarketingState::umur(MarketingState::DENYUT_PEKERJA);
        $this->assertNotNull($umur, 'Pekerja sungguhan harus menulis denyut.');
        $this->assertLessThanOrEqual(5, $umur);
    }

    // ==================== C: duplikat & pemulihan ====================

    public function test_payload_dobel_hanya_satu_balasan(): void
    {
        $payload = $this->muat('siaran', 'WA-DOBEL-1');

        foreach ([1, 2, 3] as $i) {
            $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $payload)->assertOk();
        }

        $this->assertSame(1, WebhookInbox::count(), 'Payload kembar harus memakai satu baris inbox.');
        $this->assertSame(1, WhatsappChat::where('nomor_whatsapp', self::NOMOR)->count());
        $this->assertSame(1, WhatsappPesan::where('arah', 'masuk')->count());
        $this->assertSame(1, WhatsappPesan::where('arah', 'keluar')->count());
        $this->assertCount(1, Http::recorded(fn ($r) => str_contains($r->url(), 'message/sendText')), 'Satu pesan masuk hanya boleh dibalas sekali.');
    }

    public function test_baris_menunggu_yang_tertahan_dipulihkan_dan_tetap_idempoten(): void
    {
        // Worker "hidup" (heartbeat segar): event hanya diantrekan, tidak diproses.
        MarketingState::tulis(MarketingState::DENYUT_PEKERJA);
        Queue::fake();
        $payload = $this->muat('siaran', 'WA-TERTAHAN-1');
        $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $payload)->assertOk();

        $baris = WebhookInbox::first();
        $this->assertSame('menunggu', $baris->status);
        $this->assertSame(0, WhatsappChat::where('nomor_whatsapp', self::NOMOR)->count());

        // Worker ternyata mati: heartbeat basi, Evolution mengirim ulang payload
        // yang sama. Baris lama (dedup) harus diproses, bukan diabaikan.
        $this->travelTo(now()->addMinutes(2));
        $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $payload)->assertOk();

        $this->assertSame('selesai', $baris->fresh()->status);
        $this->assertSame(1, WhatsappChat::where('nomor_whatsapp', self::NOMOR)->count());
        $this->assertSame(1, WhatsappPesan::where('wa_message_id', 'WA-TERTAHAN-1')->count());

        // Retry Evolution berikutnya: baris sudah selesai, tidak ada balasan ganda.
        $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $payload)->assertOk();
        $this->assertSame(1, WhatsappPesan::where('arah', 'keluar')->count());
    }

    public function test_lease_diproses_kedaluwarsa_disapu_pada_event_berikutnya(): void
    {
        $payload = $this->muat('siaran', 'WA-LEASE-1');
        $basi = WebhookInbox::create([
            'instance' => 'portal-uji',
            'dedup_key' => hash('sha256', 'WA-LEASE-1'),
            'event' => 'messages.upsert',
            'payload' => [
                'instance' => 'portal-uji',
                'event' => 'messages.upsert',
                'data' => $payload['data'],
            ],
            'status' => 'diproses',
            'lease_sampai' => now()->subMinute(),
            'percobaan' => 1,
        ]);

        // Event baru apa pun memicu sapuan baris tertahan lain.
        $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $this->muat('halo', 'WA-PEMICU-1'))->assertOk();

        $this->assertSame('selesai', $basi->fresh()->status, 'Lease kedaluwarsa harus disapu ulang.');
        $this->assertSame(1, WhatsappPesan::where('wa_message_id', 'WA-LEASE-1')->count());
    }

    // ==================== B: pemicu cron marketing ====================

    public function test_cron_marketing_dispatch_wajib_secret(): void
    {
        config(['services.cron.secret' => '']);

        $this->getJson('/api/cron/marketing/dispatch')->assertStatus(503);
    }

    public function test_cron_marketing_dispatch_menolak_token_salah(): void
    {
        config(['services.cron.secret' => 'rahasia-uji']);

        $this->getJson('/api/cron/marketing/dispatch', ['Authorization' => 'Bearer salah'])->assertStatus(401);
    }

    public function test_cron_marketing_dispatch_mengirim_outbox_tanpa_worker(): void
    {
        $this->travelTo('2026-12-02 03:00:00');
        $this->pengaturanMarketingHanya(['jam_mulai' => '00:00', 'jam_selesai' => '23:59', 'interval' => 0]);
        config(['services.cron.secret' => 'rahasia-uji']);

        $kontak = $this->kontak();
        $kampanye = $this->kampanye([$kontak->id]);
        $this->aktifkan($kampanye);
        $penerima = $this->penerimaAktif($kontak);
        Pengiriman::where('penerima_id', $penerima->id)->update(['dijadwalkan_pada' => now()->subMinute()]);

        $this->getJson('/api/cron/marketing/dispatch', ['Authorization' => 'Bearer rahasia-uji'])->assertOk();

        $this->assertSame(0, Pengiriman::where('penerima_id', $penerima->id)->where('status', 'menunggu')->count());
        $this->assertSame(1, Pengiriman::where('penerima_id', $penerima->id)->where('status', 'diterima_gateway')->count());
        $this->assertNotNull(MarketingState::umur(MarketingState::DENYUT_SCHEDULER), 'Pemicu cron harus menandai scheduler.');
        $this->assertNull(MarketingState::umur(MarketingState::DENYUT_PEKERJA), 'Mode inline tidak boleh menulis denyut worker.');
    }

    // ==================== bantuan ====================

    private function muat(string $teks, string $id): array
    {
        return ['event' => 'messages.upsert', 'instance' => 'portal-uji', 'data' => [
            'key' => ['remoteJid' => self::NOMOR.'@s.whatsapp.net', 'fromMe' => false, 'id' => $id],
            'message' => ['conversation' => $teks],
            'pushName' => 'Jurnalis Uji',
        ]];
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }
}
