<?php

namespace Tests\Feature\Marketing;

use App\Livewire\Backend\Marketing\MarketingKampanye;
use App\Models\Content\WhatsappBot;
use App\Models\Core\PengaturanSitus;
use App\Models\Marketing\Aktivitas;
use App\Models\Marketing\Kampanye;
use App\Models\Marketing\Penerima;
use App\Models\Marketing\Pengiriman;
use App\Services\WhatsappMarketingService;
use Livewire\Livewire;

/**
 * PRD §5.3 — siklus hidup kampanye: gerbang aktivasi, pembekuan snapshot,
 * matriks status, dan duplikasi sebagai satu-satunya jalur perubahan pasca-aktif.
 */
class KampanyeSiklusHidupTest extends MarketingTestCase
{
    public function test_aktivasi_ditolak_sampel_semua_sakelar_naik(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());

        // 1. pengiriman marketing mati
        $this->pengaturanMarketing(['dispatch_aktif' => false]);
        $k1 = $this->kampanye();
        $this->expectsValidation('Pengaturan Marketing', fn () => $this->aktifkan($k1));
        $this->assertSame('draft', $k1->fresh()->status);
        $this->assertSame(0, Penerima::count());
        $this->pengaturanMarketing(['dispatch_aktif' => true]);

        // 2. bot global mati
        PengaturanSitus::simpan('wa_bot_aktif', '0', 'whatsapp');
        $k2 = $this->kampanye();
        $this->expectsValidation('Pengaturan Marketing', fn () => $this->aktifkan($k2));
        PengaturanSitus::simpan('wa_bot_aktif', '1', 'whatsapp');

        // 3. bot marketing mati
        WhatsappBot::where('kunci', 'marketing')->update(['aktif' => false]);
        $k3 = $this->kampanye();
        $this->expectsValidation('Pengaturan Marketing', fn () => $this->aktifkan($k3));
        WhatsappBot::where('kunci', 'marketing')->update(['aktif' => true]);

        // 4. token webhook belum ada
        PengaturanSitus::simpan('wa_bot_webhook_token', null, 'whatsapp');
        $k4 = $this->kampanye();
        $this->expectsValidation('token webhook', fn () => $this->aktifkan($k4));
        PengaturanSitus::simpan('wa_bot_webhook_token', 'token-uji-marketing', 'whatsapp');

        // 5. paket diarsipkan
        $paket = $this->paket(['status' => 'arsip']);
        $k5 = $this->kampanye([], ['paket_id' => $paket->id]);
        $this->expectsValidation('Paket sudah diarsipkan', fn () => $this->aktifkan($k5));
    }

    public function test_aktivasi_membekukan_snapshot_dan_hanya_mengirim_yang_layak(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());

        $layak = $this->kontak();
        $belumDitinjau = $this->kontak(['kelayakan' => 'belum_ditinjau']);
        $berhenti = $this->kontak(['status' => 'jangan_hubungi']);
        $jeda = $this->kontak(['terakhir_penawaran_pada' => now()->subDays(2)]);

        $kampanye = $this->kampanye([$layak->id, $belumDitinjau->id, $berhenti->id, $jeda->id]);
        $this->aktifkan($kampanye);

        $kampanye->refresh();
        $this->assertSame('terjadwal', $kampanye->status);
        $this->assertSame(1, $kampanye->penerima()->count(), 'Hanya kontak layak yang boleh menjadi penerima.');

        // Snapshot membekukan paket + template + bot + pengaturan (D5).
        $this->assertArrayHasKey('templates', $kampanye->snapshot);
        $this->assertArrayHasKey('penawaran', $kampanye->snapshot['templates']);
        $this->assertSame(WhatsappBot::where('kunci', 'marketing')->value('id'), $kampanye->snapshot['bot_id']);
        $this->assertSame('Paket Publikasi Utama', $kampanye->snapshot['nama']);
        $this->assertTrue($kampanye->snapshot['pengaturan']['dispatch_aktif']);

        $penerima = $kampanye->penerima()->first();
        $this->assertSame($layak->nomor_whatsapp, $penerima->identitas['nomor_whatsapp'], 'Identitas dibekukan saat aktivasi.');
        $this->assertSame($penerima->id, $layak->fresh()->penerima_aktif_id);

        $outbox = Pengiriman::where('penerima_id', $penerima->id)->get();
        $this->assertCount(1, $outbox);
        $this->assertSame('penawaran', $outbox[0]->jenis);
        $this->assertSame('menunggu', $outbox[0]->status);
        $this->assertSame($penerima->id.':penawaran', $outbox[0]->idempotency_key);
        $this->assertStringContainsString($penerima->identitas['nama'], $outbox[0]->isi);

        $this->assertDatabaseHas('portal_marketing_aktivitas', ['kampanye_id' => $kampanye->id, 'jenis' => 'kampanye_diaktifkan']);
    }

    public function test_kampanye_yang_sudah_diaktifkan_tidak_dapat_diaktifkan_ulang(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $kampanye = $this->kampanye();
        $this->aktifkan($kampanye);

        $this->expectsValidation('Hanya kampanye draf', fn () => app(WhatsappMarketingService::class)->activate($kampanye->id));
        $this->assertSame(1, Penerima::count(), 'Aktivasi ganda tidak boleh menambah penerima.');
    }

    public function test_matriks_perubahan_status_hanya_ikut_diagram_resmi(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $service = app(WhatsappMarketingService::class);

        // terjadwal -> dijeda -> berjalan -> dijeda -> dibatalkan
        $k = $this->kampanye();
        $this->aktifkan($k);
        $service->campaignStatus($k->id, 'dijeda');
        $this->assertSame('dijeda', $k->fresh()->status);
        $service->campaignStatus($k->id, 'berjalan');
        $this->assertSame('berjalan', $k->fresh()->status);
        $service->campaignStatus($k->id, 'dijeda');
        $service->campaignStatus($k->id, 'dibatalkan');
        $this->assertSame('dibatalkan', $k->fresh()->status);

        // Pembatalan menutup seluruh penerima dan membatalkan antrean yang menunggu.
        $p = Penerima::where('kampanye_id', $k->id)->first();
        $this->assertSame('selesai', $p->status);
        $this->assertSame('dibatalkan', $p->pengiriman()->first()->status);
        $this->assertNull($p->kontak->fresh()->penerima_aktif_id);
        $this->expectsValidation('tidak diizinkan', fn () => $service->campaignStatus($k->id, 'berjalan'));

        // draf tidak bisa langsung dijeda/dilanjutkan.
        $draf = $this->kampanye();
        $this->expectsValidation('tidak diizinkan', fn () => $service->campaignStatus($draf->id, 'dijeda'));
        $this->expectsValidation('tidak diizinkan', fn () => $service->campaignStatus($draf->id, 'berjalan'));
        $service->campaignStatus($draf->id, 'dibatalkan');
        $this->assertSame('dibatalkan', $draf->fresh()->status);

        // aksi tidak dikenal ditolak.
        $this->expectsValidation('tidak diizinkan', fn () => $service->campaignStatus($draf->id, 'selesai'));
    }

    public function test_duplikasi_menyalin_ke_draf_baru_tanpa_penerima(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $asli = $this->kampanye();
        $this->aktifkan($asli);

        $baru = app(WhatsappMarketingService::class)->duplikasi($asli->id);

        $this->assertNotSame($asli->id, $baru->id);
        $this->assertSame('draft', $baru->status);
        $this->assertSame($asli->templates, $baru->templates, 'Template harus tersalin apa adanya.');
        $this->assertSame($asli->kontak_ids, $baru->kontak_ids);
        $this->assertSame(1, Penerima::where('kampanye_id', $asli->id)->count());
        $this->assertSame(0, Penerima::where('kampanye_id', $baru->id)->count());
    }

    public function test_wizard_empat_tahap_menahan_langkah_yang_belum_lengkap(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());

        $t = Livewire::test(MarketingKampanye::class)->call('buka');
        $t->assertSet('langkah', 1)->assertSet('menyusun', true);

        // Langkah 1 butuh nama + paket.
        $t->call('lanjut')->assertHasErrors();
        $t->assertSet('langkah', 1);

        $paket = $this->paket();
        $t->set('form.nama', 'Kampanye Wizard')->set('form.tujuan', 'Uji wizard.')
            ->set('form.paket_id', $paket->id)->call('lanjut')->assertSet('langkah', 2);

        // Langkah 2 butuh minimal satu kontak layak.
        $t->call('lanjut')->assertHasErrors();
        $t->assertSet('langkah', 2);

        $kontak = $this->kontak();
        $t->set('form.kontak_ids', [$kontak->id])->call('lanjut')->assertSet('langkah', 3);

        // Langkah 3 menolak placeholder tidak dikenal.
        $t->set('form.templates.penawaran', 'Halo {tidak_keadaan}.')->call('lanjut')->assertHasErrors('form.templates.penawaran');
        $t->assertSet('langkah', 3);

        $t->set('form.templates.penawaran', 'Halo {nama}, paket {nama_paket}. Balas STOP untuk berhenti.')
            ->call('lanjut')->assertSet('langkah', 4);

        $t->call('simpan');
        $kampanye = Kampanye::where('nama', 'Kampanye Wizard')->first();
        $this->assertNotNull($kampanye);
        $this->assertSame('draft', $kampanye->status);
        $this->assertSame([$kontak->id], $kampanye->kontak_ids);

        // Aktifkan dari panel tetap memakai gerbang service (flash/error bag Livewire).
        $this->pengaturanMarketing(['dispatch_aktif' => false]);
        $detail = Livewire::test(MarketingKampanye::class, ['kampanyeId' => $kampanye->id]);
        $detail->call('aktifkan')->assertHasErrors('marketing');
        $this->assertSame('draft', $kampanye->fresh()->status);
        $this->assertStringContainsString('Pengaturan Marketing', implode(' ', $detail->errors()->get('marketing')));
        $this->assertStringContainsString('Pengaturan Marketing', $detail->html());
    }

    public function test_kampanye_selesai_otomatis_saat_tidak_ada_penerima_aktif(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $kampanye = $this->kampanye();
        $this->aktifkan($kampanye);

        foreach ($kampanye->penerima as $p) app(WhatsappMarketingService::class)->end($p, 'terbit');
        $this->artisan('marketing:dispatch')->assertSuccessful();

        $this->assertSame('selesai', $kampanye->fresh()->status);
        $this->assertDatabaseHas('portal_marketing_status', ['kunci' => 'marketing.scheduler']);
    }
}
