<?php

namespace Tests\Feature\Kunjungan;

use App\Livewire\Backend\Kunjungan\KunjunganDetail;
use App\Livewire\Frontend\Kunjungan\AjukanKunjungan;
use App\Livewire\Frontend\Kunjungan\LacakKunjungan;
use App\Models\Kunjungan\Kehadiran;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Ruang;
use App\Services\Kunjungan\DisposisiService;
use App\Services\Kunjungan\JadwalService;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\LaporanService;
use App\Services\Kunjungan\PermohonanService;
use Livewire\Livewire;

class AlurKunjunganTest extends KunjunganTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanLingkungan();
    }

    public function test_opd_pertama_mengembalikan_dan_opd_kedua_menyelesaikan(): void
    {
        [$a, $b] = [$this->unit('Dinas A'), $this->unit('Dinas B')];
        $petugas = $this->petugas($b);
        $this->tugaskan($adminA = $this->pengguna(), $a, 'admin_opd');
        $mulai = KalenderKerja::waktu('2027-01-06', '09:00');
        $k = $this->permohonan($mulai);
        $this->assertSame('KJ-2026-000001', $k->nomor);

        app(PermohonanService::class)->verifikasi($k, $k->versi, $petugas['verifikator'], 'setuju', null, null);
        $this->disposisi($k->refresh(), $a, $petugas['pimpinan']);
        app(DisposisiService::class)->tanggapi($k->koordinator(), $adminA, false, 'Bukan urusan kami');
        $this->assertSame('TERVERIFIKASI', $k->refresh()->status);
        $this->assertSame(0, Kunjungan::terlihatOleh($adminA)->count());

        $this->disposisi($k, $b, $petugas['pimpinan']);
        app(DisposisiService::class)->tanggapi($k->koordinator(), $petugas['admin_opd'], true);
        app(DisposisiService::class)->tetapkanPic($k->refresh(), $k->versi, $petugas['admin_opd'], [$petugas['pic_opd']->id]);
        $ruang = Ruang::create(['nama' => 'Ruang A', 'aktif' => true]);
        $jadwal = app(JadwalService::class)->tetapkan($k->refresh(), $k->versi, $petugas['verifikator'], $ruang->id, $mulai, $mulai->addHours(2));

        $this->travelTo($mulai->utc());
        app(JadwalService::class)->checkIn($jadwal, $petugas['resepsionis'], 4);
        app(JadwalService::class)->checkIn($jadwal->refresh(), $petugas['resepsionis'], 9);
        $this->assertSame(1, Kehadiran::count());
        $this->assertSame(4, $k->refresh()->jumlah_hadir);
        app(JadwalService::class)->checkOut($k, $petugas['resepsionis']);
        app(LaporanService::class)->simpan($k->refresh(), $k->versi, $petugas['pic_opd'], 'Hasil kunjungan', null, [
            ['uraian' => 'Kirim dokumen', 'unit_kerja_id' => $b->id, 'tenggat' => '2027-01-20'],
        ], []);

        $this->assertSame('SELESAI', $k->refresh()->status);
        $this->assertSame('DITERIMA', $k->koordinator()->status);
        app(LaporanService::class)->tuntaskan($k->laporan->tindakLanjut->first(), $petugas['admin_opd']);
        $this->assertSame('SELESAI', $k->koordinator()->status);
    }

    public function test_versi_usang_ditolak_dengan_pesan(): void
    {
        $petugas = $this->petugas($this->unit('Dinas A'));
        $k = $this->permohonan(KalenderKerja::waktu('2027-01-06', '09:00'));
        $lama = Livewire::actingAs($petugas['verifikator'])->test(KunjunganDetail::class, ['id' => $k->id]);
        app(PermohonanService::class)->verifikasi($k, $k->versi, $petugas['verifikator'], 'setuju', null, null);

        $lama->set('alasan', 'Terlambat memeriksa')->call('verifikasi', 'perbaiki')->assertSee('diubah orang lain');
        $this->assertSame('TERVERIFIKASI', $k->refresh()->status);
    }

    private function isiFormulir()
    {
        return Livewire::test(AjukanKunjungan::class)
            ->set('instansi', 'DPRD Kota Uji')->set('jenis_instansi', 'legislatif')->set('nama', 'Budi')
            ->set('telepon', '081277788899')->set('email', 'tamu@uji.test')->set('setuju', true)
            ->set('topik', 'Studi tiru')->set('tujuan', 'Belajar layanan digital')->set('jumlah', 5)
            ->set('jadwal.0', ['tanggal' => '2027-01-06', 'mulai' => '09:00', 'selesai' => '11:00'])
            ->set('surat', $this->pdf());
    }

    public function test_permohonan_langsung_terbit_dan_dibatasi_per_nomor(): void
    {
        foreach (range(1, 5) as $_) {
            $this->isiFormulir()->call('ajukan')->assertHasNoErrors()->assertSet('langkah', 'selesai');
        }

        $this->isiFormulir()->call('ajukan')->assertSet('nomor', '')->assertSee('Terlalu banyak permohonan');
        $this->assertSame(5, Kunjungan::count());
    }

    public function test_lacak_memerlukan_nomor_telepon_yang_cocok(): void
    {
        $nomor = $this->isiFormulir()->call('ajukan')->get('nomor');
        $lacak = fn (string $telepon) => Livewire::test(LacakKunjungan::class)
            ->set('nomor', $nomor)->set('telepon', $telepon)->call('buka');

        $lacak('+62 812-7778-8899')->assertSet('langkah', 'lihat');

        foreach (range(1, 10) as $_) {
            $lacak('081200000000')->assertHasErrors('nomor')->assertSet('langkah', 'cari');
        }

        $lacak('081277788899')->assertSet('langkah', 'cari')->assertSee('Terlalu banyak percobaan');
    }
}
