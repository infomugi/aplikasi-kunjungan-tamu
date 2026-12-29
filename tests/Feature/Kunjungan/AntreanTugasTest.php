<?php

namespace Tests\Feature\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Notifikasi;
use App\Services\Kunjungan\DisposisiService;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\NotifikasiKunjungan;
use App\Services\Kunjungan\PermohonanService;
use App\Services\Kunjungan\RekapService;

class AntreanTugasTest extends KunjunganTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanLingkungan();
    }

    public function test_tugas_berpindah_mengikuti_tahap(): void
    {
        $unit = $this->unit('Dinas A');
        $petugas = $this->petugas($unit);
        $tugas = fn (string $peran) => Kunjungan::terlihatOleh($petugas[$peran])->perluTindakan($petugas[$peran])->count();
        $k = $this->permohonan(KalenderKerja::waktu('2027-01-06', '09:00'));
        $this->assertSame([1, 0], [$tugas('verifikator'), $tugas('pimpinan')]);

        app(PermohonanService::class)->verifikasi($k, $k->versi, $petugas['verifikator'], 'setuju', null, null);
        $this->assertSame([0, 1], [$tugas('verifikator'), $tugas('pimpinan')]);

        $this->disposisi($k->refresh(), $unit, $petugas['pimpinan']);
        $this->assertSame([0, 1], [$tugas('pimpinan'), $tugas('admin_opd')]);

        app(DisposisiService::class)->tanggapi($k->koordinator(), $petugas['admin_opd'], true);
        app(DisposisiService::class)->tetapkanPic($k->refresh(), $k->versi, $petugas['admin_opd'], [$petugas['pic_opd']->id]);
        $this->assertSame([0, 1], [$tugas('admin_opd'), $tugas('verifikator')]);
    }

    public function test_ketepatan_tanggapan_dihitung_per_opd(): void
    {
        $unit = $this->unit('Dinas A');
        $petugas = $this->petugas($unit);
        [$tepat, $telat] = [$this->permohonan(KalenderKerja::waktu('2027-01-20', '09:00')), $this->permohonan(KalenderKerja::waktu('2027-01-21', '09:00'))];

        foreach ([$tepat, $telat] as $k) {
            app(PermohonanService::class)->verifikasi($k, $k->versi, $petugas['verifikator'], 'setuju', null, null);
            $this->disposisi($k->refresh(), $unit, $petugas['pimpinan']);
        }

        app(DisposisiService::class)->tanggapi($tepat->koordinator(), $petugas['admin_opd'], true);
        $this->travelTo(KalenderKerja::waktu('2026-12-30', '09:00')->utc());
        app(DisposisiService::class)->tanggapi($telat->koordinator(), $petugas['admin_opd'], true);

        $hasil = app(RekapService::class)->ketepatan(Kunjungan::terlihatOleh($petugas['pimpinan']));
        $this->assertSame([2, 1, 50], [$hasil['dinilai'], $hasil['tepat'], $hasil['persen']]);
    }

    public function test_kirim_ulang_pesan_tamu_dibatasi(): void
    {
        $petugas = $this->petugas($this->unit('Dinas A'));
        $k = $this->permohonan(KalenderKerja::waktu('2027-01-06', '09:00'));
        $layanan = app(NotifikasiKunjungan::class);

        foreach (range(1, 3) as $_) {
            $layanan->kirimUlang($k, $petugas['verifikator']);
        }

        $this->assertSame(4, Notifikasi::whereNull('pengguna_id')->where('templat', 'DIAJUKAN')->count());
        $this->expectException(AlurKunjunganException::class);
        $layanan->kirimUlang($k, $petugas['verifikator']);
    }
}
