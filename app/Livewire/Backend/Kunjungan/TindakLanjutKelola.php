<?php

namespace App\Livewire\Backend\Kunjungan;

use App\Livewire\Concerns\MenanganiAlurKunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\TindakLanjut;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\LaporanService;
use App\Support\Kunjungan\AksesKunjungan;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Pemantauan tindak lanjut lintas kunjungan sampai tuntas (F-14). */
#[Layout('components.layouts.admin')]
#[Title('Tindak Lanjut')]
class TindakLanjutKelola extends Component
{
    use MenanganiAlurKunjungan, WithPagination;

    #[Url]
    public string $saring = 'terbuka';

    public function boot(): void
    {
        abort_unless(auth()->user() && AksesKunjungan::punyaPeran(auth()->user(), ...self::peran()), 404);
    }

    /** @return array<int, string> */
    public static function peran(): array
    {
        return [Penugasan::VERIFIKATOR, Penugasan::PIMPINAN, Penugasan::ADMIN_OPD, Penugasan::PIC_OPD];
    }

    public function updatedSaring(): void
    {
        $this->resetPage();
    }

    public function tuntaskan(string $id, LaporanService $layanan): void
    {
        $item = $this->kueri()->findOrFail($id);
        $this->jalankan(fn () => $layanan->tuntaskan($item, auth()->user()), 'Tindak lanjut ditandai tuntas.');
    }

    private function kueri()
    {
        // Laporan termasuk isi kunjungan, jadi resepsionis tidak ikut.
        return TindakLanjut::whereHas('laporan.kunjungan', fn ($q) => AksesKunjungan::batasi($q, auth()->user(), denganResepsionis: false));
    }

    public function render()
    {
        $hariIni = now(KalenderKerja::ZONA)->toDateString();
        $user = auth()->user();
        $daftar = $this->kueri()->with('unitKerja', 'laporan.kunjungan.instansi', 'laporan.kunjungan.pic')
            ->when($this->saring !== 'semua', fn ($q) => $q->where('status', $this->saring === 'tuntas' ? TindakLanjut::TUNTAS : TindakLanjut::TERBUKA))
            ->when($this->saring === 'terlewat', fn ($q) => $q->whereDate('tenggat', '<', $hariIni))
            ->orderBy('tenggat')->paginate(20);

        return view('livewire.backend.kunjungan.tindak-lanjut-kelola', [
            'daftar' => $daftar,
            'terlewat' => $this->kueri()->where('status', TindakLanjut::TERBUKA)->whereDate('tenggat', '<', $hariIni)->count(),
            'hariIni' => $hariIni,
            'unitAdmin' => AksesKunjungan::penugasan($user)->where('peran', Penugasan::ADMIN_OPD)->pluck('unit_kerja_id')->all(),
            'bisaLapor' => $daftar->getCollection()->mapWithKeys(fn (TindakLanjut $t) => [$t->id => $user->can('laporkan', $t->laporan->kunjungan)]),
        ]);
    }
}
