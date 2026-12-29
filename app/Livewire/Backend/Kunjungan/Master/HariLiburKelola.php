<?php

namespace App\Livewire\Backend\Kunjungan\Master;

use App\Models\Core\PengaturanSitus;
use App\Models\Kunjungan\HariLibur;
use App\Services\Kunjungan\AuditKunjungan;
use App\Services\Kunjungan\KalenderKerja;
use App\Support\Kunjungan\AturanIsian;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Hari Libur dan Batas Waktu')]
class HariLiburKelola extends Component
{
    public string $tanggal = '';
    public string $keterangan = '';

    /** @var array<string, int|string> */
    public array $batas = [];

    public function boot(): void
    {
        abort_unless((bool) auth()->user()?->isSuperAdmin(), 403);
    }

    public function mount(KalenderKerja $kalender): void
    {
        foreach (array_keys(KalenderKerja::BATAS) as $nama) {
            $this->batas[$nama] = $kalender->batas($nama);
        }
    }

    public function tambah(AuditKunjungan $audit): void
    {
        $data = $this->validate([
            'tanggal' => 'required|date_format:Y-m-d',
            'keterangan' => ['required', 'string', 'min:3', 'max:150', AturanIsian::TEKS],
        ], ['tanggal.*' => 'Pilih tanggal.', 'keterangan.*' => 'Isi keterangan dengan huruf, minimal 3 karakter.']);

        if (HariLibur::whereDate('tanggal', $data['tanggal'])->exists()) {
            $this->addError('tanggal', 'Tanggal ini sudah terdaftar.');

            return;
        }

        DB::transaction(fn () => $audit->catat('tambah_hari_libur', HariLibur::create($data), null, $data));
        $this->reset('tanggal', 'keterangan');
        session()->now('pesan', 'Hari libur ditambahkan.');
    }

    public function hapus(string $id, AuditKunjungan $audit): void
    {
        DB::transaction(function () use ($id, $audit): void {
            $libur = HariLibur::findOrFail($id);
            $audit->catat('hapus_hari_libur', $libur, ['tanggal' => $libur->tanggal->toDateString(), 'keterangan' => $libur->keterangan]);
            $libur->delete();
        });
        session()->now('pesan', 'Hari libur dihapus.');
    }

    public function simpanBatas(KalenderKerja $kalender, AuditKunjungan $audit): void
    {
        $aturan = [];

        foreach (array_keys(KalenderKerja::BATAS) as $nama) {
            $aturan["batas.{$nama}"] = 'required|integer|min:'.($nama === 'pengajuan' ? 0 : 1).'|max:60';
        }

        $this->validate($aturan, ['batas.pengajuan.*' => 'Isi 0 sampai 60 hari kerja.', 'batas.*' => 'Isi 1 sampai 60 hari kerja.']);

        DB::transaction(function () use ($kalender, $audit): void {
            $lama = $baru = [];

            foreach (array_keys(KalenderKerja::BATAS) as $nama) {
                $lama[$nama] = $kalender->batas($nama);
                $baru[$nama] = (int) $this->batas[$nama];
                PengaturanSitus::simpan('kunjungan_batas_'.$nama, (string) $baru[$nama], 'kunjungan');
            }

            $audit->catat('ubah_batas_waktu', auth()->user(), $lama, $baru);
        });
        session()->now('pesan', 'Batas waktu disimpan.');
    }

    public function render()
    {
        return view('livewire.backend.kunjungan.master.hari-libur-kelola', [
            'daftar' => HariLibur::whereDate('tanggal', '>=', now(KalenderKerja::ZONA)->startOfYear()->toDateString())->orderBy('tanggal')->get(),
        ]);
    }
}
