<?php

namespace Tests\Feature\Marketing;

use App\Models\Content\WhatsappBot;
use App\Models\Content\WhatsappChat;
use App\Models\Content\WhatsappPesan;
use App\Models\Marketing\WebhookInbox;
use App\Services\Marketing\MarketingState;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Bukti produksi (2026-12-07, project Vercel `sadardigital`): setiap pesan
 * masuk menghasilkan pasangan log
 *   INFO  WhatsApp Webhook Received
 *   ERROR WhatsApp Webhook gagal disimpan: SQLSTATE[42P01] relation
 *         "portal_marketing_status" does not exist
 * karena container produksi tidak pernah menjalankan `artisan migrate`
 * (`Dockerfile.vercel` hanya `CMD frankenphp run`, tanpa `docker/entrypoint.sh`
 * dan tanpa `RUN_MIGRATIONS`). Inbox webhook + state modul marketing absent,
 * controller menelan 42P01, membalas 200, dan SEMUA bot (lapor/berita/siaran)
 * jadi diam — bukan hanya bot marketing.
 *
 * Test ini mengunci: tanpa tabel modul sekalipun pesan tetap dijawab lewat
 * jalur lama, dan dengan tabel lengkap pesan tetap diproses tepat satu kali.
 */
class WebhookTanpaSkemaMarketingTest extends MarketingTestCase
{
    private const TOKEN = 'token-uji-marketing';

    private const NOMOR = '628001110009';

    /** Tabel yang lahir dari migrasi modul marketing. */
    private const TABEL = [
        'portal_marketing_kontak',
        'portal_marketing_paket',
        'portal_marketing_kampanye',
        'portal_marketing_penerima',
        'portal_marketing_pengiriman',
        'portal_wa_webhook_inbox',
        'portal_marketing_aktivitas',
        'portal_marketing_kuota',
        'portal_marketing_status',
    ];

    /** @var array<int, string> tabel yang benar-benar disembunyikan test ini */
    private array $sembunyi = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkan();
        MarketingState::lupaPeringatan();
        Http::fake([
            'evolution.test/message/sendText/*' => fn () => Http::response(['key' => ['id' => 'WA-'.Str::random(12)], 'status' => 'OK'], 200),
            'evolution.test/message/sendButtons/*' => fn () => Http::response(['key' => ['id' => 'BTN-'.Str::random(12)], 'status' => 'OK'], 200),
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']], 200),
            '*' => Http::response(['choices' => [['message' => ['content' => '{}']]]], 200),
        ]);

        WhatsappBot::updateOrCreate(['kunci' => 'siaran'], [
            'nama' => 'Bot Siaran Uji Skema',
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

    protected function tearDown(): void
    {
        $this->munculkan();
        MarketingState::lupaPeringatan();
        $this->travelBack();
        parent::tearDown();
    }

    public function test_pesan_tetap_dijawab_saat_tabel_modul_marketing_belum_ada(): void
    {
        $this->sembunyikanSemua();

        // Key factual: tidak satu pun tabel modul tersisa.
        foreach (self::TABEL as $tabel) {
            $this->assertFalse(Schema::hasTable($tabel), "Tabel {$tabel} harus tidak ada saat uji.");
        }
        $this->assertFalse(MarketingState::tersedia(), 'State modul harus terbaca tidak tersedia.');
        $this->assertFalse(MarketingState::pekerjaHidup(), 'Tanpa state modul tidak boleh mengaku ada worker.');

        $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $this->muat('siaran', 'WA-TANPA-SKEMA-1'))->assertOk();

        $this->assertSame(1, WhatsappPesan::where('arah', 'masuk')->count(), 'Pesan masuk harus tersimpan.');
        $this->assertGreaterThanOrEqual(1, WhatsappPesan::where('arah', 'keluar')->count(), 'Bot harus menjawab walau modul marketing belum dimigrasi.');
        $this->assertCount(
            1,
            Http::recorded(fn ($r) => str_contains((string) $r->url(), 'message/send')),
            'Jalur lama mengirim tepat satu balasan, bukan menggandakan.'
        );
        $this->assertSame(1, WhatsappChat::where('nomor_whatsapp', self::NOMOR)->count());
    }

    public function test_payload_berulang_tanpa_skema_tetap_menjawab_tanpa_error(): void
    {
        $this->sembunyikanSemua();

        foreach (['WA-TANPA-SKEMA-2', 'WA-TANPA-SKEMA-3'] as $id) {
            $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $this->muat('siaran', $id))->assertOk();
        }

        $this->assertSame(2, WhatsappPesan::where('arah', 'masuk')->count());
        $this->assertGreaterThanOrEqual(2, WhatsappPesan::where('arah', 'keluar')->count());
    }

    public function test_dengan_skema_lengkap_pesan_hanya_diproses_sekali(): void
    {
        // Tidak menyembunyikan apa pun: jalur inbox normal harus tetap tunggal.
        $this->assertTrue(MarketingState::tersedia());

        $this->postJson('/api/webhook/whatsapp?token='.self::TOKEN, $this->muat('siaran', 'WA-SKEMA-LENGKAP-1'))->assertOk();

        $this->assertSame(1, WebhookInbox::count(), 'Skema lengkap memakai inbox, bukan jalur langsung.');
        $this->assertSame('selesai', WebhookInbox::first()->status);
        $this->assertSame(1, WhatsappPesan::where('arah', 'keluar')->count(), 'Jalur fallback tidak boleh ikut membalas.');
        $this->assertCount(1, Http::recorded(fn ($r) => str_contains((string) $r->url(), 'message/send')));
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

    /**
     * Pindahkan tabel modul dari jangkauan (rename, bukan drop) supaya DDL yang
     * tidak ikut rollback tetap bisa dipulihkan di tearDown.
     */
    private function sembunyikanSemua(): void
    {
        foreach (self::TABEL as $tabel) {
            if (Schema::hasTable($tabel) && ! Schema::hasTable($tabel.'_uji_absen')) {
                Schema::rename($tabel, $tabel.'_uji_absen');
                $this->sembunyi[] = $tabel;
            }
        }

        $this->assertNotSame([], $this->sembunyi, 'Minimal satu tabel modul harus berhasil disembunyikan.');
    }

    private function munculkan(): void
    {
        foreach ($this->sembunyi as $tabel) {
            if (Schema::hasTable($tabel.'_uji_absen') && ! Schema::hasTable($tabel)) {
                Schema::rename($tabel.'_uji_absen', $tabel);
            }
        }

        $this->sembunyi = [];
    }
}
