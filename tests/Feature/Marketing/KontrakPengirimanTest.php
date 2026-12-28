<?php

namespace Tests\Feature\Marketing;

use App\Models\Content\WhatsappPesan;
use App\Models\Marketing\{Pengiriman, Penerima};
use App\Services\Marketing\MarketingState;
use App\Services\WhatsappMarketingService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * PRD §3.2–§3.3 — kontrak pengiriman satu arah lewat gateway Evolution.
 * Semua respons gateway dipalsukan (Http::fake): tidak ada pesan sungguhan.
 */
class KontrakPengirimanTest extends MarketingTestCase
{
    /** Kampanye berjalan + satu outbox penawaran siap kirim. */
    private function siapKirim(array $pengaturan = []): array
    {
        $this->travelTo('2026-12-02 03:00:00');
        $this->siapkan(array_replace(['jam_mulai' => '00:00', 'jam_selesai' => '23:59', 'interval' => 0], $pengaturan));
        $this->actingAs($this->editor());
        $kontak = $this->kontak();
        $kampanye = $this->kampanye([$kontak->id], [
            'templates' => [
                'penawaran' => 'Halo {sapaan} {nama}, paket {nama_paket} dari {nama_situs}. Balas STOP untuk berhenti.',
                'followup_1' => 'Lanjutan {nama_paket} untuk {nama} di {instansi}.',
                'followup_2' => 'Penawaran terakhir untuk {nama}: {manfaat_paket}.',
            ],
        ]);
        $this->aktifkan($kampanye);
        $p = $this->penerimaAktif($kontak);
        Pengiriman::where('penerima_id', $p->id)->update(['dijadwalkan_pada' => now()->subMinute()]);

        return [$kontak->fresh(), $kampanye->fresh(), $p->fresh(), Pengiriman::where('penerima_id', $p->id)->first()];
    }

    private function jumlahKirim(): int
    {
        return count(Http::recorded(fn (Request $request) => str_contains($request->url(), 'message/sendText')));
    }

    public function test_pengiriman_sukses_mencatat_transkrip_dan_followup(): void
    {
        [$kontak, $kampanye, $p, $row] = $this->siapKirim();
        $this->gateway('open');

        app(WhatsappMarketingService::class)->send($row->id);

        $row->refresh();
        $this->assertSame('diterima_gateway', $row->status);
        $this->assertNotNull($row->accepted_at);
        $this->assertNotNull($row->provider_message_id);
        $this->assertNull($row->lease_sampai);
        $this->assertSame('berjalan', $kampanye->fresh()->status);
        $this->assertSame(1, $this->jumlahKirim());
        $this->assertSame(1, WhatsappPesan::where('marketing_pengiriman_id', $row->id)->count());
        $this->assertSame('keluar', WhatsappPesan::where('marketing_pengiriman_id', $row->id)->value('arah'));
        $this->assertNotNull($p->fresh()->chat_id, 'Percakapan dibuat saat pesan pertama diterima gateway.');
        $this->assertNotNull($kontak->fresh()->terakhir_penawaran_pada);
        $this->assertSame('dihubungi', $p->fresh()->tahap);
        $this->assertSame(1, MarketingState::kuota(50)['pakai']);
        $this->assertSame(2, Pengiriman::where('penerima_id', $p->id)->whereIn('jenis', ['followup_1', 'followup_2'])->count());
    }

    public function test_http_429_menunggu_dengan_jeda_retry_after(): void
    {
        [$kontak, $kampanye, $p, $row] = $this->siapKirim();
        Http::fake([
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']], 200),
            'evolution.test/message/sendText/*' => Http::response(['message' => 'slow down'], 429, ['Retry-After' => '120']),
            '*' => Http::response(),
        ]);

        app(WhatsappMarketingService::class)->send($row->id);

        $row->refresh();
        $this->assertSame('menunggu', $row->status, '429 harus dicoba ulang, bukan digagalkan.');
        $this->assertSame('rate_limited: HTTP 429', $row->kesalahan);
        $this->assertTrue($row->dijadwalkan_pada->between(now()->copy()->addSeconds(110), now()->copy()->addSeconds(130)),
            'Jeda ulang memakai Retry-After gateway (minimal 60 detik).');
        $this->assertNull($row->diantrekan_pada);
        $this->assertNull($row->accepted_at);
        $this->assertSame(0, WhatsappPesan::count(), 'Pesan yang ditolak gateway tidak boleh masuk transkrip.');
        $this->assertFalse($p->fresh()->perlu_admin);
    }

    public function test_http_400_permanen_menyerahkan_ke_admin(): void
    {
        [$kontak, $kampanye, $p, $row] = $this->siapKirim();
        Http::fake([
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']], 200),
            'evolution.test/message/sendText/*' => Http::response(['message' => 'invalid number'], 400),
            '*' => Http::response(),
        ]);

        app(WhatsappMarketingService::class)->send($row->id);

        $row->refresh();
        $this->assertSame('gagal', $row->status);
        $this->assertSame('permanent: HTTP 400', $row->kesalahan);
        $this->assertSame(0, Pengiriman::where('penerima_id', $p->id)->whereIn('jenis', ['followup_1', 'followup_2'])->count(),
            'Follow-up tidak boleh dijadwalkan dari pesan yang gagal permanen.');
        $p->refresh();
        $this->assertTrue($p->perlu_admin);
        $this->assertFalse($p->ai_aktif);
        $this->assertFalse($p->followup_aktif);
        $this->assertStringContainsString('Pengiriman gagal', (string) $p->alasan_admin);
        $this->assertDatabaseHas('portal_marketing_aktivitas', ['penerima_id' => $p->id, 'jenis' => 'ambil_alih']);
    }

    public function test_koneksi_gagal_dicoba_ulang_lalu_diserahkan(): void
    {
        [$kontak, $kampanye, $p, $row] = $this->siapKirim();
        Http::fake([
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']], 200),
            'evolution.test/message/sendText/*' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('cURL error 7: Failed to connect to gateway port 443');
            },
            '*' => Http::response(),
        ]);

        app(WhatsappMarketingService::class)->send($row->id);
        $row->refresh();
        $this->assertSame('menunggu', $row->status, 'Gagal koneksi (pesan pasti tidak terkirim) boleh dicoba ulang.');
        $this->assertSame(1, $row->percobaan);
        $this->assertSame('not_sent: HTTP —', $row->kesalahan);

        // Percobaan keempat tidak lagi diizinkan (maksimal tiga).
        Pengiriman::whereKey($row->id)->update(['percobaan' => 3, 'dijadwalkan_pada' => now()->subMinute()]);
        app(WhatsappMarketingService::class)->send($row->id);
        $this->assertSame('gagal', $row->fresh()->status, 'Percobaan keempat harus berhenti, bukan selamanya diulang.');
        $this->assertTrue($p->fresh()->perlu_admin);
    }

    public function test_respons_tidak_pasti_dan_kirim_ulang_eksplisit(): void
    {
        [$kontak, $kampanye, $p, $row] = $this->siapKirim();
        Http::fake([
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']], 200),
            'evolution.test/message/sendText/*' => Http::response('<html>502 bad gateway</html>', 502),
            '*' => Http::response(),
        ]);

        app(WhatsappMarketingService::class)->send($row->id);
        $row->refresh();
        $this->assertSame('tidak_pasti', $row->status, 'HTTP 5xx tanpa keterangan dianggap tidak pasti.');
        $this->assertSame('unknown: HTTP 502', $row->kesalahan);
        $this->assertTrue($p->fresh()->perlu_admin);

        // Kirim ulang otomatis oleh antrean tidak boleh: hanya lewat retryManual.
        app(WhatsappMarketingService::class)->send($row->id);
        $this->assertSame('tidak_pasti', $row->fresh()->status, 'Baris tidak_pasti tidak boleh dikirim otomatis ulang.');
        $this->assertSame(1, $this->jumlahKirim());

        app(WhatsappMarketingService::class)->retryManual($row->id);
        $row->refresh();
        $this->assertSame('menunggu', $row->status);
        $this->assertNull($row->lease_sampai);
        $this->assertNull($row->kesalahan);
        $this->assertTrue($row->dijadwalkan_pada->lte(now()));

        // retryManual hanya untuk status tidak_pasti.
        $this->expectsValidation('tidak pasti', fn () => app(WhatsappMarketingService::class)->retryManual($row->id));
        $this->assertSame('menunggu', $row->fresh()->status);
    }

    public function test_gateway_terputus_tidak_memakai_kuota(): void
    {
        [$kontak, $kampanye, $p, $row] = $this->siapKirim();
        $this->gateway('close');

        app(WhatsappMarketingService::class)->send($row->id);

        $this->assertSame('menunggu', $row->fresh()->status);
        $this->assertSame(0, $this->jumlahKirim());
        $this->assertSame(0, MarketingState::kuota(50)['pakai'], 'Klaim kuota tidak boleh terjadi bila gateway mati.');
        $this->assertSame(0, Penerima::where('perlu_admin', true)->count());
        $this->assertSame('close', MarketingState::baca(MarketingState::STATUS_GATEWAY)['state']);
        $this->assertSame(0, WhatsappPesan::count());
    }

    public function test_di_luar_jam_kirim_dijadwalkan_ke_slot_berikutnya(): void
    {
        [$kontak, $kampanye, $p, $row] = $this->siapKirim(['jam_mulai' => '09:00', 'jam_selesai' => '10:00']);
        $this->gateway('open');

        // 10.00 WIB — jendela 09.00–10.00 sudah lewat.
        $this->travelTo('2026-12-02 04:30:00');
        app(WhatsappMarketingService::class)->send($row->id);

        $row->refresh();
        $this->assertSame('menunggu', $row->status);
        $this->assertTrue($row->dijadwalkan_pada->gt(now()), 'Di luar jam kerja pesan harus digeser ke slot berikutnya.');
        $this->assertSame(0, $this->jumlahKirim());
        $this->assertSame(0, MarketingState::kuota(50)['pakai']);
        $this->assertSame('2026-12-03', $row->dijadwalkan_pada->timezone('Asia/Jakarta')->toDateString());
    }

    public function test_baris_yang_sedang_diproses_worker_lain_tidak_dikirim_dua_kali(): void
    {
        [$kontak, $kampanye, $p, $row] = $this->siapKirim();
        $this->gateway('open');

        // Klaim atomik: status diubah menjadi diproses dengan lease masih berlaku.
        Pengiriman::whereKey($row->id)->update(['status' => 'diproses', 'lease_sampai' => now()->addMinutes(2)]);
        app(WhatsappMarketingService::class)->send($row->id);
        $this->assertSame(0, $this->jumlahKirim(), 'Baris ber-lease aktif tidak boleh dikirim ulang.');
        $this->assertSame('diproses', $row->fresh()->status);

        // Klaim kuota hanya memberi satu slot meski dipanggil berkali-kali.
        $this->pengaturanMarketingHanya(['kuota' => 1]);
        $this->assertTrue(MarketingState::klaimKuota(1));
        $this->assertFalse(MarketingState::klaimKuota(1), 'Dua worker tidak boleh memakai slot yang sama.');
        $this->assertSame(1, MarketingState::kuota(1)['pakai']);

        // Jarak antar kirim juga diklaim sekali (D4, berbasis DB).
        $this->assertNull(MarketingState::klaimJarak(60));
        $tunggu = MarketingState::klaimJarak(60);
        $this->assertNotNull($tunggu, 'Klaim jarak kedua harus menunggu, bukan mengirim.');
        $this->assertLessThanOrEqual(60, $tunggu);
    }

    public function test_pengiriman_dibatalkan_saat_kontak_berhenti_kampanye_batal_atau_sudah_merespons(): void
    {
        // Kontak dihentikan sesudah aktivasi.
        [$kontak, $kampanye, $p, $row] = $this->siapKirim();
        $kontak->update(['status' => 'jangan_hubungi']);
        $this->gateway('open');
        app(WhatsappMarketingService::class)->send($row->id);
        $this->assertSame('dibatalkan', $row->fresh()->status);
        $this->assertSame(0, $this->jumlahKirim());

        // Kampanye dibatalkan: pesan tertunda pada penerima lain ikut batal.
        [$k2, $kampanye2, $p2, $row2] = $this->siapKirim();
        app(WhatsappMarketingService::class)->campaignStatus($kampanye2->id, 'dibatalkan');
        app(WhatsappMarketingService::class)->send($row2->id);
        $this->assertSame('dibatalkan', $row2->fresh()->status);
        $this->assertSame(0, $this->jumlahKirim());

        // Follow-up mati begitu kontak menjawab (balasan_pertama_pada terisi).
        [$k3, $kampanye3, $p3, $row3] = $this->siapKirim();
        $followup = app(WhatsappMarketingService::class)->outbox($p3, 'followup_1', 'Menindaklanjuti penawaran.', $p3->id.':followup_1', now()->subMinute());
        $p3->update(['balasan_pertama_pada' => now()]);
        app(WhatsappMarketingService::class)->send($followup->id);
        $this->assertSame('dibatalkan', $followup->fresh()->status, 'Follow-up tidak boleh menyusul balasan kontak.');
        $this->assertSame(0, $this->jumlahKirim());
    }

    public function test_balasan_ai_hanya_saat_ai_aktif_dan_versi_konteks_sama(): void
    {
        [$kontak, $kampanye, $p, $row] = $this->siapKirim();
        $this->gateway('open');
        app(WhatsappMarketingService::class)->send($row->id);

        // Balasan AI pada versi konteks lama (admin sudah mengambil alih) batal.
        $lama = app(WhatsappMarketingService::class)->outbox($p, 'balasan_ai', 'Jawaban AI lama.', 'ai:lama', now()->subMinute(), $p->versi_konteks + 5);
        app(WhatsappMarketingService::class)->send($lama->id);
        $this->assertSame('dibatalkan', $lama->fresh()->status);
        $this->assertSame(1, $this->jumlahKirim());

        // Versi sama tetapi ai_aktif mati: juga batal.
        $baru = app(WhatsappMarketingService::class)->outbox($p, 'balasan_ai', 'Jawaban AI baru.', 'ai:baru', now()->subMinute(), $p->fresh()->versi_konteks);
        $p->update(['ai_aktif' => false]);
        app(WhatsappMarketingService::class)->send($baru->id);
        $this->assertSame('dibatalkan', $baru->fresh()->status);
        $this->assertSame(1, $this->jumlahKirim());

        // Ai aktif + versi sama: terkirim dan memakai kuota AI per kontak, bukan kuota kampanye.
        // Baris lama sudah berstatus dibatalkan (tidak pernah diulang otomatis), jadi
        // baris baru dibuat untuk jalur positif.
        $p->update(['ai_aktif' => true]);
        $ketiga = app(WhatsappMarketingService::class)->outbox($p->fresh(), 'balasan_ai', 'Jawaban AI berikutnya.', 'ai:ketiga', now()->subMinute(), $p->fresh()->versi_konteks);
        app(WhatsappMarketingService::class)->send($ketiga->id);
        $this->assertSame('diterima_gateway', $ketiga->fresh()->status);
        $this->assertSame(2, $this->jumlahKirim());
        $this->assertSame(1, WhatsappPesan::where('marketing_pengiriman_id', $ketiga->id)->count());
        $this->assertSame(1, MarketingState::kuota(20, 'ai:'.$kontak->id)['pakai'], 'Batas AI dihitung per kontak.');
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }
}
