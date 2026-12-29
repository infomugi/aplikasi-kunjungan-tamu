<?php

namespace Tests\Feature\Kunjungan;

use App\Models\Core\LogAktivitas;
use App\Models\Kunjungan\BerkasKunjungan;
use App\Models\Kunjungan\KontakTamu;
use App\Models\Kunjungan\Penugasan;
use App\Services\Kunjungan\AuditKunjungan;
use App\Services\Kunjungan\BerkasKunjunganService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class BerkasDanAuditTest extends KunjunganTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('kunjungan');
        config(['kunjungan.pemindai' => 'lewati']);
    }

    private function pdf(string $nama = 'surat.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
    }

    public function test_unduh_butuh_tautan_sah_unit_yang_benar_dan_hasil_pindai_bersih(): void
    {
        [$a, $b] = [$this->unit('Dinas A'), $this->unit('Dinas B')];
        [$adminA, $adminB] = [$this->pengguna(), $this->pengguna()];
        $this->tugaskan($adminA, $a, Penugasan::ADMIN_OPD);
        $this->tugaskan($adminB, $b, Penugasan::ADMIN_OPD);
        $kunjungan = $this->kunjungan();
        $this->disposisikan($kunjungan, $a);

        $layanan = app(BerkasKunjunganService::class);
        $berkas = $layanan->simpan($kunjungan, $this->pdf(), 'surat')->refresh();
        $this->assertSame(BerkasKunjungan::BERSIH, $berkas->status_pindai);
        $tautan = $layanan->tautan($berkas);

        $this->get($tautan)->assertRedirect();
        $this->actingAs($adminA)->get($tautan)->assertOk();
        $this->assertDatabaseHas('sys_log_aktivitas', ['jenis_aksi' => 'unduh_berkas', 'id_entitas' => $berkas->id]);
        $this->get(route('admin.kunjungan.berkas', $berkas->id))->assertForbidden();
        $this->actingAs($adminB)->get($tautan)->assertNotFound();
        $this->actingAs($this->pengguna('super-admin'))->get($tautan)->assertNotFound();

        $berkas->update(['status_pindai' => BerkasKunjungan::MENUNGGU]);
        $this->actingAs($adminA)->get($tautan)->assertNotFound();
        $this->travel(6)->minutes();
        $this->get($tautan)->assertForbidden();
    }

    public function test_jenis_berkas_diperiksa_dari_isinya(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(BerkasKunjunganService::class)->simpan(
            $this->kunjungan(), UploadedFile::fake()->createWithContent('surat.pdf', '<?php echo 1;'), 'surat'
        );
    }

    public function test_audit_menyamarkan_data_pribadi_dan_wajib_dalam_transaksi(): void
    {
        $kontak = KontakTamu::create([
            'kunjungan_id' => $this->kunjungan()->id, 'nama' => 'Tamu Rahasia', 'telepon' => '0812-3456-7890', 'email' => 'Tamu@Uji.test',
        ]);
        $mentah = DB::table('kunjungan_kontak')->first();
        $this->assertStringNotContainsString('3456', $mentah->telepon);
        $this->assertSame(KontakTamu::hashTelepon('+62 812 3456 7890'), $mentah->telepon_hash);

        DB::transaction(fn () => app(AuditKunjungan::class)->catat('uji_audit', $kontak, null, $kontak->toArray()));
        $isi = json_encode(LogAktivitas::where('jenis_aksi', 'uji_audit')->firstOrFail()->data_baru);
        foreach (['Tamu Rahasia', '3456', 'Uji.test'] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $isi);
        }
    }
}
