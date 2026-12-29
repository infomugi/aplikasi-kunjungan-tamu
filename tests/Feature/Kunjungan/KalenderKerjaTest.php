<?php

namespace Tests\Feature\Kunjungan;

use App\Models\Kunjungan\HariLibur;
use App\Models\Kunjungan\Notifikasi;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\PermohonanService;

class KalenderKerjaTest extends KunjunganTestCase
{
    public function test_pengingat_dan_eskalasi_melewati_hari_libur(): void
    {
        $this->siapkanLingkungan();
        HariLibur::create(['tanggal' => '2027-01-01', 'keterangan' => 'Tahun baru']);
        $unit = $this->unit('Dinas A');
        $petugas = $this->petugas($unit);
        $k = $this->permohonan(KalenderKerja::waktu('2027-01-20', '09:00'));
        $jumlah = fn (string $templat) => Notifikasi::where('templat', $templat)->count();
        $jalankan = function (string $tanggal): void {
            $this->travelTo(KalenderKerja::waktu($tanggal, '09:00')->utc());
            $this->artisan('kunjungan:pengingat')->assertSuccessful();
        };

        // Kamis 31 Des: disposisi dikirim. Batas 1 hari kerja jatuh pada Senin 4 Jan.
        $this->travelTo(KalenderKerja::waktu('2026-12-31', '09:00')->utc());
        app(PermohonanService::class)->verifikasi($k, $k->versi, $petugas['verifikator'], 'setuju', null, null);
        $this->disposisi($k->refresh(), $unit, $petugas['pimpinan']);

        $jalankan('2027-01-01');
        $jalankan('2027-01-04');
        $this->assertSame(0, $jumlah('pengingat'));

        $jalankan('2027-01-05');
        $jalankan('2027-01-05');
        $this->assertSame(1, $jumlah('pengingat'));
        $this->assertSame(0, $jumlah('eskalasi'));

        $jalankan('2027-01-06');
        $this->assertSame([$petugas['pimpinan']->id], Notifikasi::where('templat', 'eskalasi')->pluck('pengguna_id')->all());
    }
}
