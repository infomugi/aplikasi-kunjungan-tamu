<?php

namespace Tests\Feature\Marketing;

use App\Models\Marketing\Kontak;
use App\Services\Marketing\ContactService;
use App\Services\WhatsappMarketingService;

/**
 * PRD §5.1 — kanonisasi nomor dan keunikkannya. Nomor adalah kunci kontak,
 * jadi satu nomor dalam berbagai gaya tulis harus tetap satu orang.
 */
class NomorKontakTest extends MarketingTestCase
{
    public function test_semua_gaya_tulis_idensial_di_kanonisasi_ke_format_62(): void
    {
        $this->assertSame('6281234567890', WhatsappMarketingService::nomor('0812-3456 7890'));
        $this->assertSame('6281234567890', WhatsappMarketingService::nomor('+62 812-3456-7890'));
        $this->assertSame('6281234567890', WhatsappMarketingService::nomor('6281234567890'));
        $this->assertSame('622181234567', WhatsappMarketingService::nomor('(021) 8123 4567'));
    }

    public function test_nomor_tidak_valid_ditolak_dengan_pesan_bahasa_indonesia(): void
    {
        $this->expectsValidation('Format nomor WhatsApp tidak valid.', fn () => WhatsappMarketingService::nomor('0812-ABC'));
        $this->expectsValidation('Nomor WhatsApp harus 8–15 digit.', fn () => WhatsappMarketingService::nomor('0812'));
        $this->expectsValidation('Nomor internasional harus diawali +kode negara.', fn () => WhatsappMarketingService::nomor('81234567890'));
        $this->expectsValidation('Nomor WhatsApp harus 8–15 digit.', fn () => WhatsappMarketingService::nomor('+628123456789012345'));
    }

    public function test_kontak_tersimpan_dengan_nomor_kanonik_dan_duplikat_ditolak(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());

        $kontak = app(ContactService::class)->save([
            'nama' => 'Dedi Kurniawan', 'jabatan' => 'Kabag', 'instansi' => 'Dinas Uji',
            'nomor_whatsapp' => '0812-3456-0001', 'sumber' => 'Uji', 'status' => 'aktif', 'kelayakan' => 'layak',
        ]);
        $this->assertSame('6281234560001', $kontak->nomor_whatsapp);
        $this->assertDatabaseHas('portal_marketing_kontak', ['id' => $kontak->id, 'nomor_whatsapp' => '6281234560001']);

        // Penulisan berbeda dengan nomor yang sama tidak boleh membuat kontak baru.
        $this->expectsValidation('Nomor WhatsApp sudah dipakai', function () use ($kontak) {
            app(ContactService::class)->save([
                'nama' => 'Dedi Kurniawan', 'jabatan' => 'Kabag', 'instansi' => 'Dinas Uji',
                'nomor_whatsapp' => '+62 812-3456-0001', 'sumber' => 'Uji', 'status' => 'aktif', 'kelayakan' => 'layak',
            ]);
        });
        $this->assertSame(1, Kontak::count());

        // Menyunting kontak yang sama bukan duplikat.
        $disimpan = app(ContactService::class)->save([
            'nama' => 'Dedi Kurniawan', 'jabatan' => 'Kabid', 'instansi' => 'Dinas Uji',
            'nomor_whatsapp' => '0812-3456-0001', 'sumber' => 'Uji', 'status' => 'aktif', 'kelayakan' => 'layak',
        ], $kontak->id);
        $this->assertSame($kontak->id, $disimpan->id);
        $this->assertSame('Kabid', $disimpan->fresh()->jabatan);
    }
}
