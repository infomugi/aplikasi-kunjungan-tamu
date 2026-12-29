<?php

namespace App\Livewire\Backend\Kunjungan;

use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\UnitKerja;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\RekapService;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Rekap Kunjungan')]
class KunjunganRekap extends Component
{
    public string $dari = '';
    public string $sampai = '';
    public string $status = '';
    public string $asal = '';
    public string $unit = '';

    public function boot(): void
    {
        abort_unless(RekapService::boleh(auth()->user()), 404);
    }

    public function mount(): void
    {
        $this->dari = now(KalenderKerja::ZONA)->startOfMonth()->toDateString();
        $this->sampai = now(KalenderKerja::ZONA)->toDateString();
    }

    public function render(RekapService $rekap)
    {
        $saring = $this->only('dari', 'sampai', 'status', 'asal', 'unit');
        $sah = Validator::make($saring, RekapService::aturan())->passes();
        $kueri = $sah ? $rekap->kueri(auth()->user(), $saring) : null;
        $perStatus = $kueri ? (clone $kueri)->toBase()->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status') : collect();

        return view('livewire.backend.kunjungan.kunjungan-rekap', [
            'sah' => $sah,
            'perStatus' => collect(Kunjungan::STATUS)->mapWithKeys(fn ($label, $kode) => [$label => (int) ($perStatus[$kode] ?? 0)])->filter(),
            'total' => (int) $perStatus->sum(),
            'hadir' => $kueri ? (int) (clone $kueri)->sum('jumlah_hadir') : 0,
            'baris' => $kueri ? $rekap->baris((clone $kueri)->limit(50)) : [],
            'ketepatan' => $kueri ? $rekap->ketepatan($kueri) : null,
            'daftarUnit' => UnitKerja::whereIn('jenis', ['bagian', 'opd', 'kecamatan'])->orderBy('nama')->get(['id', 'nama']),
            'tautan' => fn (string $format) => route('admin.kunjungan.rekap.unduh', ['format' => $format, ...array_filter($saring)]),
        ]);
    }
}
