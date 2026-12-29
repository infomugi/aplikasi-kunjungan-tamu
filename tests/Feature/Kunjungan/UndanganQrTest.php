<?php

namespace Tests\Feature\Kunjungan;

use App\Livewire\Backend\Kunjungan\CheckIn;
use App\Models\Kunjungan\Ruang;
use App\Services\Kunjungan\JadwalService;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\TokenQrService;
use Livewire\Livewire;

class UndanganQrTest extends KunjunganTestCase
{
    public function test_qr_lama_gugur_setelah_jadwal_berubah(): void
    {
        $this->siapkanLingkungan();
        $unit = $this->unit('Dinas A');
        $petugas = $this->petugas($unit);
        $mulai = KalenderKerja::waktu('2027-01-06', '09:00');
        $k = $this->siapDijadwalkan($this->permohonan($mulai), $unit, $petugas);
        $ruang = Ruang::create(['nama' => 'Ruang A', 'aktif' => true]);
        $layanan = app(JadwalService::class);
        $qr = app(TokenQrService::class);

        $lama = $qr->token($layanan->tetapkan($k, $k->versi, $petugas['verifikator'], $ruang->id, $mulai, $mulai->addHour())->id);
        $this->get(route('kunjungan.undangan', $lama))->assertOk()->assertSee('Ruang A')->assertSee('<svg', false);

        $layanan->ubah($k->refresh(), $k->versi, $petugas['verifikator'], 'Ruang dipakai rapat');
        $jadwal = $layanan->tetapkan($k->refresh(), $k->versi, $petugas['verifikator'], $ruang->id, $mulai->addHour(), $mulai->addHours(2));
        $this->assertDatabaseMissing('kunjungan_jadwal', ['token_qr_hash' => $qr->token($jadwal->id)]);
        $this->get(route('kunjungan.undangan', $lama))->assertNotFound();

        $this->travelTo($mulai->utc());
        Livewire::actingAs($petugas['resepsionis'])->test(CheckIn::class)
            ->call('pindai', $lama)->assertSet('jadwalId', null)
            ->call('pindai', $qr->token($jadwal->id))->assertSet('jadwalId', $jadwal->id);
    }
}
