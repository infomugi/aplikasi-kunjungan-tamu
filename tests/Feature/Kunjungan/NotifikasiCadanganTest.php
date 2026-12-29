<?php

namespace Tests\Feature\Kunjungan;

use App\Services\EvolutionWhatsappService;
use App\Services\Kunjungan\KalenderKerja;

class NotifikasiCadanganTest extends KunjunganTestCase
{
    public function test_whatsapp_gagal_dilanjutkan_email_dan_status_tetap_benar(): void
    {
        $this->siapkanLingkungan();
        $this->mock(EvolutionWhatsappService::class, function ($mock): void {
            $mock->shouldReceive('getApiKey')->andReturn('kunci-uji');
            $mock->shouldReceive('sendTextMessage')->andReturn(['success' => false, 'message' => 'Layanan mati', 'failure_kind' => 'permanent']);
        });

        $k = $this->permohonan(KalenderKerja::waktu('2027-01-06', '09:00'));

        $this->assertSame('DIAJUKAN', $k->refresh()->status);
        $this->assertSame(['email' => 'terkirim', 'whatsapp' => 'gagal'], $k->notifikasi()->whereNull('pengguna_id')->pluck('status', 'kanal')->sortKeys()->all());

        foreach (app('mailer')->getSymfonyTransport()->messages() as $pesan) {
            $this->assertStringNotContainsString('Studi tiru', $pesan->getOriginalMessage()->getTextBody());
        }
    }
}
