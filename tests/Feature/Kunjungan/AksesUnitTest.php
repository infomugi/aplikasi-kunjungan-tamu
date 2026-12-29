<?php

namespace Tests\Feature\Kunjungan;

use App\Livewire\Backend\Kunjungan\Master\PenugasanKelola;
use App\Livewire\Backend\Kunjungan\Master\UnitKerjaKelola;
use App\Models\Kunjungan\Disposisi;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

class AksesUnitTest extends KunjunganTestCase
{
    public function test_admin_opd_hanya_melihat_unitnya(): void
    {
        [$a, $b] = [$this->unit('Dinas A'), $this->unit('Dinas B')];
        $admin = $this->pengguna();
        $this->tugaskan($admin, $a, Penugasan::ADMIN_OPD);

        $milikA = $this->kunjungan();
        $this->disposisikan($milikA, $a);
        $milikB = $this->kunjungan();
        $this->disposisikan($milikB, $b);
        $konsep = $this->kunjungan();
        $this->disposisikan($konsep, $a, terkirim: false);
        $ditarik = $this->kunjungan();
        $this->disposisikan($ditarik, $a, status: 'DITARIK');

        $this->assertSame([$milikA->id], Kunjungan::terlihatOleh($admin)->pluck('id')->all());
        $this->assertSame([$milikA->id], Disposisi::terlihatOleh($admin)->pluck('kunjungan_id')->all());
        $this->assertTrue(Gate::forUser($admin)->allows('view', $milikA));
        $this->assertSame(404, Gate::forUser($admin)->inspect('view', $milikB)->status());
    }

    public function test_super_admin_tidak_dapat_membuka_disposisi_walau_punya_penugasan(): void
    {
        $super = $this->pengguna('super-admin');
        $this->tugaskan($super, $this->setda(), Penugasan::PIMPINAN);
        $kunjungan = $this->kunjungan();
        $this->disposisikan($kunjungan, $this->unit('Dinas A'));

        $this->assertSame(0, Kunjungan::terlihatOleh($super)->count());
        $this->assertSame(0, Disposisi::terlihatOleh($super)->count());
        $this->assertFalse(Gate::forUser($super)->allows('lihatIsi', $kunjungan));
    }

    public function test_impersonasi_tidak_membuka_data_kunjungan(): void
    {
        $pimpinan = $this->pengguna();
        $this->tugaskan($pimpinan, $this->setda(), Penugasan::PIMPINAN);
        $this->kunjungan();

        $this->actingAs($pimpinan);
        $this->assertSame(1, Kunjungan::terlihatOleh($pimpinan)->count());

        session()->put('impersonator_id', $this->pengguna('super-admin')->id);
        $this->assertSame(0, Kunjungan::terlihatOleh($pimpinan)->count());
    }

    public function test_penugasan_di_luar_masa_berlaku_tidak_memberi_akses(): void
    {
        $this->kunjungan();
        $kemarin = today('Asia/Jakarta')->subDay()->toDateString();
        $besok = today('Asia/Jakarta')->addDay()->toDateString();

        foreach ([['selesai' => $kemarin], ['mulai' => $besok], ['dicabut_pada' => now()]] as $ubah) {
            $pengguna = $this->pengguna();
            $this->tugaskan($pengguna, $this->setda(), Penugasan::VERIFIKATOR, $ubah);
            $this->assertSame(0, Kunjungan::terlihatOleh($pengguna)->count());
        }

        $this->assertSame(0, Kunjungan::terlihatOleh($this->pengguna())->count());
    }

    public function test_asisten_melihat_bidangnya_dan_resepsionis_tidak_melihat_disposisi(): void
    {
        $asisten = $this->unit('Asisten I', 'asisten');
        $bagian = $this->unit('Bagian X', 'bagian', $asisten);
        $pejabat = $this->pengguna();
        $this->tugaskan($pejabat, $asisten, Penugasan::PIMPINAN);
        $masuk = $this->kunjungan(['unit_bidang_id' => $bagian->id]);
        $this->kunjungan();
        $this->assertSame([$masuk->id], Kunjungan::terlihatOleh($pejabat)->pluck('id')->all());

        $resepsionis = $this->pengguna();
        $this->tugaskan($resepsionis, $this->setda(), Penugasan::RESEPSIONIS);
        $langsung = $this->kunjungan(['jenis' => Kunjungan::LANGSUNG]);
        $this->disposisikan($langsung, $bagian);
        $this->assertSame([$langsung->id], Kunjungan::terlihatOleh($resepsionis)->pluck('id')->all());
        $this->assertSame(0, Disposisi::terlihatOleh($resepsionis)->count());
        $this->assertFalse(Gate::forUser($resepsionis)->allows('lihatIsi', $langsung));
    }

    public function test_halaman_master_khusus_super_admin_dan_menolak_penugasan_super_admin(): void
    {
        $this->actingAs($this->pengguna());
        Livewire::test(UnitKerjaKelola::class)->assertForbidden();
        Livewire::test(PenugasanKelola::class)->assertForbidden();

        $super = $this->pengguna('super-admin');
        $this->actingAs($super);
        Livewire::test(UnitKerjaKelola::class)->call('bukaTambah')
            ->set('nama', 'Dinas Uji')->set('jenis', 'opd')->call('simpan')->assertHasNoErrors();
        $this->assertDatabaseHas('sys_log_aktivitas', ['jenis_aksi' => 'tambah_unit', 'nama_tabel' => 'ref_unit_kerja']);

        $isi = fn (string $id) => Livewire::test(PenugasanKelola::class)->call('bukaTambah')
            ->set('pengguna_id', $id)->set('unit_kerja_id', $this->setda()->id)
            ->set('jabatan', 'Sekda')->set('peran', Penugasan::PIMPINAN)->call('simpan');
        $isi($super->id)->assertHasErrors('pengguna_id');
        $isi($pegawai = $this->pengguna()->id)->assertHasNoErrors();
        $isi($pegawai)->assertHasErrors('pengguna_id');
    }
}
