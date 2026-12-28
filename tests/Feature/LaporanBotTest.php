<?php

namespace Tests\Feature;

use App\Models\Content\LaporanWarga;
use App\Models\Content\WhatsappBot;
use App\Models\Content\WhatsappChat;
use App\Models\Content\WhatsappPesan;
use App\Services\WhatsappBotService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Feature\Marketing\MarketingTestCase;

/**
 * Addendum 2 task #9 — jalur submit laporan warga (bot `lapor`, termasuk bot
 * kustom berpemicu `sadardigital`) harus tetap menyimpan laporan.
 *
 * Yang diuji bukan hanya "tidak 500": laporan benar-benar tersimpan dengan
 * nomor, chat ditutup, konfirmasi terkirim sekali, dan pengulangan tidak
 * membuat laporan ganda. SQL yang dipakai jalur ini hanya Eloquent portabel
 * (tanpa JSON path / CAST MySQL), sehingga aman di Postgres produksi.
 * Nol HTTP nyata: gateway dan OpenRouter dipalsukan; tanpa API key tidak ada
 * panggilan AI sama sekali.
 */
class LaporanBotTest extends MarketingTestCase
{
    private const NOMOR = '628001110003';

    private const DATA = [
        'nama' => 'Siti Nurhaliza',
        'email' => 'siti.uji@contoh.test',
        'kategori' => 'Infrastruktur',
        'judul' => '',
        'lokasi' => 'Jl. Merdeka No. 10, Kecamatan Cibiru',
        'kronologi' => 'Lampu penerangan jalan di sepanjang Jl. Merdeka mati sejak tiga hari lalu. '
            .'Warga khawatir keselamatan pengendara pada malam hari dan meminta perbaikan segera.',
        'tanggal_kejadian' => '2026-11-30',
        'provinsi' => 'Jawa Barat',
        'kabupaten' => 'Kota Bandung',
        'kecamatan' => 'Cibiru',
        'desa' => 'Cipadung',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkan(['dispatch_aktif' => false]);
        Http::fake([
            'evolution.test/message/sendText/*' => fn () => Http::response(['key' => ['id' => 'WA-'.Str::random(12)], 'status' => 'OK'], 200),
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']], 200),
            '*' => Http::response(['choices' => [['message' => ['content' => '{}']]]], 200),
        ]);
    }

    public function test_submit_laporan_menyimpan_laporan_menutup_chat_dan_idempoten(): void
    {
        $bot = $this->bot('lapor');
        $chat = $this->chat($bot);

        $hasil = app(WhatsappBotService::class)->buatLaporanDariChat($chat, $bot);

        $this->assertTrue($hasil['success'], 'Submit laporan tidak boleh gagal: '.($hasil['message'] ?? ''));
        $laporan = $hasil['laporan'];
        $this->assertInstanceOf(LaporanWarga::class, $laporan);
        $this->assertMatchesRegularExpression('/^LJ-\d{6}-[A-Z]{4}$/', (string) $laporan->nomor_laporan);

        $tersimpan = LaporanWarga::find($laporan->id);
        $this->assertNotNull($tersimpan, 'Laporan harus tersimpan di database.');
        $this->assertSame('Siti Nurhaliza', $tersimpan->nama_pelapor);
        $this->assertSame('siti.uji@contoh.test', $tersimpan->email);
        $this->assertSame(self::NOMOR, $tersimpan->telepon);
        $this->assertSame('baru', $tersimpan->status);
        $this->assertSame('whatsapp', $tersimpan->sumber);
        $this->assertSame($chat->id, $tersimpan->wa_chat_id);
        $this->assertSame('Cipadung', $tersimpan->desa);
        $this->assertStringContainsString('Lampu penerangan jalan', (string) $tersimpan->kronologi);
        $this->assertNotSame('', (string) $tersimpan->judul, 'Judul diturunkan dari kronologi bila kosong.');

        $chat->refresh();
        $this->assertSame(WhatsappChat::STATUS_SELESAI, $chat->status);
        $this->assertSame($laporan->id, $chat->laporan_id);

        $keluar = WhatsappPesan::where('chat_id', $chat->id)->where('arah', 'keluar')->get();
        $this->assertCount(1, $keluar, 'Konfirmasi ke pelapor dikirim sekali.');
        $this->assertStringContainsString('telah kami terima dengan nomor '.$laporan->nomor_laporan, (string) $keluar->first()->isi);

        // Pengulangan (pesan penutup ganda) tidak membuat laporan kedua.
        $ulang = app(WhatsappBotService::class)->buatLaporanDariChat($chat->fresh(), $bot);
        $this->assertTrue($ulang['success']);
        $this->assertStringContainsString('sudah dibuat', $ulang['message']);
        $this->assertSame(1, LaporanWarga::where('wa_chat_id', $chat->id)->count());
        $this->assertSame(1, WhatsappPesan::where('chat_id', $chat->id)->where('arah', 'keluar')->count());

        // Tanpa API key tidak ada panggilan AI berbayar pada jalur ini.
        $this->assertCount(0, Http::recorded(fn ($r) => str_contains($r->url(), 'openrouter.ai')));
    }

    public function test_bot_kustom_sadardigital_memakai_jalur_laporan_yang_sama(): void
    {
        $bot = $this->bot('sadardigital');
        $chat = $this->chat($bot);

        $hasil = app(WhatsappBotService::class)->buatLaporanDariChat($chat, $bot);

        $this->assertTrue($hasil['success'], 'Bot kustom tidak boleh berbeda perilaku: '.($hasil['message'] ?? ''));
        $this->assertSame('sadardigital', $bot->fresh()->kunci);
        $this->assertSame(1, LaporanWarga::where('wa_chat_id', $chat->id)->where('sumber', 'whatsapp')->count());
    }

    // ==================== bantuan ====================

    private function bot(string $kunci): WhatsappBot
    {
        return WhatsappBot::updateOrCreate(['kunci' => $kunci], [
            'nama' => 'Bot '.Str::headline($kunci).' Uji',
            'tipe' => WhatsappBot::TIPE_LAPORAN,
            'aktif' => true,
            'kata_pemicu' => $kunci,
            'sapaan' => 'Kanal laporan warga uji.',
            'system_prompt' => 'uji',
            'maks_riwayat' => 16,
            'timeout_jam' => 24,
            'urutan' => 3,
        ]);
    }

    private function chat(WhatsappBot $bot): WhatsappChat
    {
        return WhatsappChat::create([
            'nomor_whatsapp' => self::NOMOR,
            'nama_kontak' => 'Siti Nurhaliza',
            'bot_id' => $bot->id,
            'bot_aktif' => true,
            'status' => WhatsappChat::STATUS_AKTIF,
            'data_terkumpul' => self::DATA,
            'resume' => '',
            'terakhir_pesan_pada' => now(),
        ]);
    }
}
