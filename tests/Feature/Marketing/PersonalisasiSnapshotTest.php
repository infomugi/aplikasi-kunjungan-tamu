<?php

namespace Tests\Feature\Marketing;

use App\Models\Marketing\Pengiriman;
use App\Models\Marketing\Penerima;
use App\Services\Marketing\MarketingState;
use App\Services\WhatsappMarketingService;
use Illuminate\Support\Facades\Http;

/**
 * Keputusan D5: sesudah kampanye diaktifkan, satu-satunya sumber teks adalah
 * `kampanye.snapshot`. Kolom hidup (template kampanye, nama/harga paket, nama
 * kontak) tidak boleh lagi memengaruhi pesan yang masih berjalan.
 */
class PersonalisasiSnapshotTest extends MarketingTestCase
{
    /** Rabu 10.00 WIB dengan jendela kirim penuh supaya slot() = sekarang. */
    private function siapKirim(): array
    {
        $this->travelTo('2026-12-02 03:00:00');
        $this->siapkan(['jam_mulai' => '00:00', 'jam_selesai' => '23:59', 'interval' => 0]);
        $this->actingAs($this->editor());

        $kontak = $this->kontak();
        $kampanye = $this->kampanye([$kontak->id], [
            'templates' => [
                'penawaran' => 'Halo {sapaan} {nama}, paket {nama_paket} ({harga_paket}) dari {nama_situs}. Balas STOP untuk berhenti.',
                'followup_1' => 'Mengingat {nama_paket} untuk {nama}, manfaat: {manfaat_paket}.',
                'followup_2' => 'Terakhir, {nama}: paket {nama_paket} tetap tersedia di {url_situs}.',
            ],
        ]);
        $this->aktifkan($kampanye);
        $p = $this->penerimaAktif($kontak);
        Pengiriman::where('penerima_id', $p->id)->update(['dijadwalkan_pada' => now()->subMinute()]);

        return [$kontak->fresh(), $kampanye->fresh(), $p->fresh()];
    }

    public function test_followup_dibaca_dari_snapshot_bukan_template_hidup(): void
    {
        [$kontak, $kampanye, $p] = $this->siapKirim();
        $this->gateway('open');
        $row = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->first();

        // Alur nyata: penawaran dikirim, follow-up dijadwalkan dari snapshot.
        app(WhatsappMarketingService::class)->send($row->id);
        $this->assertSame('diterima_gateway', $row->fresh()->status);
        $followup = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'followup_1')->first();
        $this->assertNotNull($followup, 'Follow-up 1 tidak dijadwalkan setelah penawaran diterima.');
        $this->assertStringContainsString('Mengingat Paket Publikasi Utama', $followup->isi);
        $this->assertSame($p->id.':followup_1', $followup->idempotency_key);
        $this->assertTrue($followup->dijadwalkan_pada->gt(now()->copy()->addDays(2)),
            'Follow-up 1 seharusnya terjadwalkan +3 hari (snapshot pengaturan).');

        // Template hidup diubah sesudah aktivasi: generator tidak boleh ikut berubah.
        $kampanye->update(['templates' => ['penawaran' => 'BARU {nama}', 'followup_1' => 'BARU {nama}', 'followup_2' => '']]);
        $this->assertSame('Mengingat {nama_paket} untuk {nama}, manfaat: {manfaat_paket}.',
            $kampanye->fresh()->snapshot['templates']['followup_1']);

        Pengiriman::where('penerima_id', $p->id)->whereIn('jenis', ['followup_1', 'followup_2'])->delete();
        app(WhatsappMarketingService::class)->recordAccepted($row->fresh(), Penerima::find($p->id));

        $ulang = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'followup_1')->first();
        $this->assertNotNull($ulang, 'Follow-up 1 tidak dibuat dari snapshot.');
        $this->assertStringContainsString('Mengingat Paket Publikasi Utama', $ulang->isi);
        $this->assertStringNotContainsString('BARU', $ulang->isi, 'Generator follow-up membaca template hidup.');
        $kedua = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'followup_2')->first();
        $this->assertNotNull($kedua, 'Follow-up 2 harus tetap dibuat dari snapshot walau template hidup dikosongkan.');
        $this->assertStringNotContainsString('BARU', $kedua->isi);

        // Pemrosesan ulang tidak boleh menduplikasi baris yang sama.
        app(WhatsappMarketingService::class)->recordAccepted($row->fresh(), Penerima::find($p->id));
        $this->assertSame(1, Pengiriman::where('penerima_id', $p->id)->where('jenis', 'followup_1')->count());
        $this->assertSame(1, \App\Models\Content\WhatsappPesan::where('marketing_pengiriman_id', $row->id)->count(),
            'Satu pengiriman hanya boleh menulis satu pesan keluar.');
    }

    public function test_snapshot_membekukan_paket_dan_identitas_kontak(): void
    {
        [$kontak, $kampanye, $p] = $this->siapKirim();

        $kontak->update(['nama' => 'Nama Diganti', 'instansi' => 'Instansi Diganti']);
        $kampanye->paket->update(['nama' => 'Paket Diganti', 'harga' => 9999999]);

        $penawaran = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->value('isi');
        $this->assertStringContainsString('Rina Kartika', $penawaran);
        $this->assertStringContainsString('Rp 1.500.000', $penawaran);
        $this->assertStringNotContainsString('Nama Diganti', $penawaran);
        $this->assertStringNotContainsString('Paket Diganti', $penawaran);
        $this->assertSame('Rina Kartika', $p->fresh()->identitas['nama'], 'Identitas penerima ikut berubah.');
    }

    public function test_placeholder_asing_dan_kosong_ditolak(): void
    {
        $this->siapkan();
        $service = app(WhatsappMarketingService::class);
        $snapshot = $service->snapshot($this->paket());
        $identitas = ['sapaan' => 'Ibu', 'nama' => 'Rina', 'jabatan' => '', 'instansi' => 'Dinas', 'nomor_whatsapp' => '6281234567890'];

        $this->expectsValidation('Placeholder tidak dikenal atau kosong: {email}.',
            fn () => $service->renderPesan('Halo {email}.', $identitas, $snapshot));
        $this->expectsValidation('Placeholder tidak dikenal atau kosong: {jabatan}.',
            fn () => $service->renderPesan('Halo {jabatan}.', $identitas, $snapshot));

        $this->assertSame('Halo Rina, Paket Publikasi Utama Rp 1.500.000.',
            $service->renderPesan('Halo {nama}, {nama_paket} {harga_paket}.', $identitas, $snapshot));

        $gratis = $service->snapshot($this->paket(['jenis' => 'gratis', 'harga' => 0]));
        $this->assertSame('Gratis', $service->renderPesan('{harga_paket}', $identitas, $gratis));

        // Tanpa kurung sama sekali: pesan utuh, tanpa error.
        $this->assertSame('Teks biasa tanpa placeholder.',
            $service->renderPesan('Teks biasa tanpa placeholder.', $identitas, $snapshot));
    }

    public function test_pesan_lebih_dari_4000_karakter_setelah_personalisasi_ditolak(): void
    {
        $this->siapkan();
        $service = app(WhatsappMarketingService::class);
        $snapshot = $service->snapshot($this->paket());
        $identitas = ['sapaan' => 'Ibu', 'nama' => str_repeat('a', 5000), 'jabatan' => 'Kabag', 'instansi' => 'Dinas'];

        $this->expectsValidation('Pesan harus berisi 1–4.000 karakter setelah personalisasi.',
            fn () => $service->renderPesan('{nama}', $identitas, $snapshot));
    }

    public function test_kampanye_tanpa_penawaran_ditolak_saat_aktivasi(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $kampanye = $this->kampanye([$this->kontak()->id], ['templates' => ['penawaran' => '', 'followup_1' => 'Ikuti {nama}.']]);

        $this->expectsValidation('Penawaran awal wajib diisi.', fn () => $this->aktifkan($kampanye));
        $this->assertSame('draft', $kampanye->fresh()->status);
        $this->assertSame(0, Penerima::count(), 'Aktivasi gagal tidak boleh meninggalkan penerima.');
        $this->assertSame(0, Pengiriman::count(), 'Aktivasi gagal tidak boleh meninggalkan outbox.');
    }

    public function test_jenis_template_asing_ditolak_saat_aktivasi(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $kampanye = $this->kampanye([$this->kontak()->id], ['templates' => ['penawaran' => 'Halo {nama}.', 'spam' => 'Buang {nama}.']]);

        $this->expectsValidation('Jenis template tidak dikenali.', fn () => $this->aktifkan($kampanye));
        $this->assertSame(0, Penerima::count());
    }

    public function test_kuota_habis_menjadwalkan_ulang_tanpa_permintaan_kirim(): void
    {
        [$kontak, $kampanye, $p] = $this->siapKirim();
        $this->gateway('open');
        $row = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->first();

        // Batas harian 1: hanya satu pesan yang boleh keluar, sisanya dijadwalkan ulang.
        $this->pengaturanMarketingHanya(['kuota' => 1]);
        app(WhatsappMarketingService::class)->send($row->id);
        $this->assertSame('diterima_gateway', $row->fresh()->status);

        $kedua = app(WhatsappMarketingService::class)->outbox($p, 'followup_1', 'Tindak lanjut uji', 'uji:kuota', now()->subMinute());
        app(WhatsappMarketingService::class)->send($kedua->id);
        $this->assertSame('menunggu', $kedua->fresh()->status, 'Kuota habis tidak boleh mengubah status.');
        $this->assertTrue($kedua->fresh()->dijadwalkan_pada->gt(now()), 'Kuota habis harus dijadwalkan ulang, bukan dibatalkan.');
        $this->assertNull($kedua->fresh()->diantrekan_pada);
        $this->assertCount(1, Http::recorded(fn ($request) => str_contains($request->url(), 'message/sendText')),
            'Pengiriman kedua tidak boleh menyentuh gateway.');

        // Setelah kuota dinaikkan, baris yang sama dikirim dan kuota bertambah sekali.
        // Catatan: `send()` mengubah baris lewat instance lain, jadi jadwal dibuka
        // ulang lewat query (bukan `$kedua->update()`) agar nilai basi tidak menulis.
        $this->pengaturanMarketingHanya(['kuota' => 50]);
        Pengiriman::whereKey($kedua->id)->update(['dijadwalkan_pada' => now()->subMinute()]);
        app(WhatsappMarketingService::class)->send($kedua->id);
        $this->assertSame('diterima_gateway', $kedua->fresh()->status);
        $this->assertCount(2, Http::recorded(fn ($request) => str_contains($request->url(), 'message/sendText')));
        $this->assertSame(2, MarketingState::kuota(50)['pakai'], 'Kuota dihitung per pengiriman yang diterima gateway.');
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }
}
