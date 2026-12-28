<?php

namespace Tests\Feature\Marketing;

use App\Livewire\Backend\Marketing\{MarketingKampanye, MarketingKontak, MarketingPaket, MarketingPanel, MarketingPercakapan};
use App\Models\Content\WhatsappChat;
use App\Models\Marketing\Pengiriman;
use App\Services\WhatsappMarketingService;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * PRD §5.7 + keputusan D7 — gerbang otorisasi modul marketing: halaman,
 * komponen, dan endpoint unduhan CSV hanya untuk super admin / editor berita.
 * Role lain tidak melihat markup dan tidak dapat memanggil jalur langsung.
 */
class AksesMarketingTest extends MarketingTestCase
{
    /** @return list<string> nama komponen Livewire area marketing */
    private function komponen(): array
    {
        return [MarketingPanel::class, MarketingKontak::class, MarketingPaket::class, MarketingKampanye::class, MarketingPercakapan::class];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        foreach (['/admin/laporan?tab=bot&sub=marketing', route('admin.laporan.marketing.unduh', 'kontak')] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_role_non_redaksi_ditolak_di_halaman_dan_unduhan(): void
    {
        $this->siapkan();
        $this->actingAs($this->pembaca());

        // Halaman hanya menampilkan tab marketing bila diizinkan; di sini middleware menutup duluan.
        $this->get('/admin/laporan?tab=bot&sub=marketing')->assertForbidden();
        foreach (['template', 'kontak', 'errors', 'kampanye'] as $jenis) {
            $this->get(route('admin.laporan.marketing.unduh', $jenis))->assertForbidden();
        }
        $this->assertSame(0, Pengiriman::count(), 'Permintaan yang ditolak tidak boleh mengubah data.');
    }

    public function test_setiap_komponen_menolak_pemanggilan_langsung_role_lain(): void
    {
        $this->siapkan();
        $chat = WhatsappChat::create(['nomor_whatsapp' => '6281234561099', 'bot_id' => \App\Models\Content\WhatsappBot::where('kunci', 'marketing')->value('id'), 'status' => 'aktif']);

        foreach ($this->komponen() as $komponen) {
            // Guard dipasang di render(): Livewire tidak memanggil boot() pada
            // komponen. withoutExceptionHandling() dipakai agar abort(403) tidak
            // diubah menjadi payload kosong oleh harness Livewire.
            $ini = $komponen === MarketingPercakapan::class ? ['chat' => $chat->id] : [];
            $this->withoutExceptionHandling();
            try {
                Livewire::actingAs($this->pembaca())->test($komponen, $ini);
                $this->fail('Komponen '.$komponen.' seharusnya menolak role tanpa hak akses.');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode(), $komponen.' menolak dengan kode yang salah.');
            } finally {
                $this->withExceptionHandling();
            }
        }
    }

    public function test_editor_dapat_membuka_panel_dan_unduh_berkas(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());

        $this->get('/admin/laporan?tab=bot&sub=marketing')->assertOk()
            ->assertSee('Ringkasan')->assertSee('Kampanye');

        $unduh = $this->get(route('admin.laporan.marketing.unduh', 'template'))->assertOk();
        $isi = (string) $unduh->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi, 'Ekspor memakai BOM agar Excel membaca UTF-8.');
        $this->assertStringContainsString('nomor_whatsapp', $isi);
        $this->assertStringContainsString('no-store', (string) $unduh->headers->get('Cache-Control'), 'Ekspor tidak boleh masuk cache browser bersama data kontak.');
    }

    public function test_ekspor_kontak_dan_kampanye_menahan_sisipan_rumus(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $this->gateway();

        $berbahaya = $this->kontak(['nama' => '=SUM(1+9)', 'instansi' => '+Dinas', 'catatan' => '-catatan', 'wilayah' => '@lokasi']);
        $csv = (string) $this->get(route('admin.laporan.marketing.unduh', 'kontak'))->assertOk()->streamedContent();
        foreach (["'=SUM(1+9)", "'+Dinas", "'-catatan", "'@lokasi"] as $nilai) {
            $this->assertStringContainsString($nilai, $csv, 'Sel yang diawali = + - @ harus dipetik agar tidak dieksekusi.');
        }

        // Ekspor kampanye memakai identitas beku, bukan baris kontak saat ini.
        $kampanye = $this->kampanye([$berbahaya->id]);
        $this->aktifkan($kampanye);
        $p = $this->penerimaAktif($berbahaya);
        app(WhatsappMarketingService::class)->konfirmasiKesepakatan($p->id, $kampanye->paket_id, 2500000);
        $hasil = (string) $this->get(route('admin.laporan.marketing.unduh', 'kampanye').'?kampanye='.$kampanye->id)->assertOk()->streamedContent();
        $this->assertStringContainsString('kesepakatan_rupiah', $hasil);
        $this->assertStringContainsString('2500000', $hasil);
        $this->assertStringContainsString("'=SUM(1+9)", $hasil, 'Nama dari snapshot juga dibersihkan.');
    }

    public function test_jenis_unduhan_di_luar_daftar_menghasilkan_404(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $this->get(route('admin.laporan.marketing.unduh', 'rahasia'))->assertNotFound();
        $this->get('/admin/laporan/marketing/'.rawurlencode('../../'))->assertNotFound();
    }
}
