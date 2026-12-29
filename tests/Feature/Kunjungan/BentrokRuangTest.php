<?php

namespace Tests\Feature\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Models\Kunjungan\Jadwal;
use App\Models\Kunjungan\Ruang;
use App\Services\Kunjungan\JadwalService;
use App\Services\Kunjungan\KalenderKerja;

/**
 * Memeriksa aturan bentrok. Dua penyimpanan yang benar-benar bersamaan harus
 * diuji di MySQL/MariaDB dengan dua koneksi; SQLite tidak punya penguncian baris.
 */
class BentrokRuangTest extends KunjunganTestCase
{
    public function test_waktu_bertumpuk_ditolak_dan_waktu_bersambung_diterima(): void
    {
        $this->siapkanLingkungan();
        $unit = $this->unit('Dinas A');
        $petugas = $this->petugas($unit);
        $ruang = Ruang::create(['nama' => 'Ruang A', 'aktif' => true]);
        $w = fn (string $jam) => KalenderKerja::waktu('2027-01-06', $jam);
        [$a, $b] = array_map(fn () => $this->siapDijadwalkan($this->permohonan($w('09:00')), $unit, $petugas), [1, 2]);
        $layanan = app(JadwalService::class);
        $layanan->tetapkan($a, $a->versi, $petugas['verifikator'], $ruang->id, $w('09:00'), $w('11:00'));

        try {
            $layanan->tetapkan($b, $b->versi, $petugas['verifikator'], $ruang->id, $w('10:30'), $w('12:00'));
            $this->fail('Jadwal bertumpuk seharusnya ditolak.');
        } catch (AlurKunjunganException) {
            $this->assertSame('DIDISPOSISI', $b->refresh()->status);
        }

        $layanan->tetapkan($b, $b->versi, $petugas['verifikator'], $ruang->id, $w('11:00'), $w('12:00'));
        $this->assertSame(2, Jadwal::where('aktif', true)->count());
    }
}
