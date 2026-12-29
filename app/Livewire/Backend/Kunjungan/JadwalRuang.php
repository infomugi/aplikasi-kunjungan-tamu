<?php

namespace App\Livewire\Backend\Kunjungan;

use App\Models\Kunjungan\Jadwal;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\Ruang;
use App\Services\Kunjungan\KalenderKerja;
use App\Support\Kunjungan\AksesKunjungan;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Pemakaian ruang per minggu. */
#[Layout('components.layouts.admin')]
#[Title('Jadwal Ruang')]
class JadwalRuang extends Component
{
    public string $tanggal = '';

    public function boot(): void
    {
        abort_unless(auth()->user() && AksesKunjungan::punyaPeran(auth()->user(), Penugasan::VERIFIKATOR, Penugasan::PIMPINAN), 404);
    }

    public function mount(): void
    {
        $this->tanggal = now(KalenderKerja::ZONA)->toDateString();
    }

    public function mingguIni(): void
    {
        $this->mount();
    }

    public function geser(int $minggu): void
    {
        $this->tanggal = $this->awal()->addWeeks($minggu <=> 0)->toDateString();
    }

    private function awal(): CarbonImmutable
    {
        $sah = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->tanggal) && strtotime($this->tanggal) !== false;

        return CarbonImmutable::parse($sah ? $this->tanggal : 'now', KalenderKerja::ZONA)->startOfWeek(CarbonImmutable::MONDAY);
    }

    public function render()
    {
        $awal = $this->awal();

        return view('livewire.backend.kunjungan.jadwal-ruang', [
            'hari' => collect(range(0, 6))->map(fn (int $i) => $awal->addDays($i)),
            'ruang' => Ruang::where('aktif', true)->orderBy('nama')->get(),
            // Asisten hanya melihat isi kunjungan bidangnya; slot lain tampil sebagai "Terpakai".
            'jadwal' => Jadwal::with('kunjungan.instansi')->where('mulai', '>=', $awal->utc())->where('mulai', '<', $awal->addWeek()->utc())
                ->where(fn ($q) => $q->where('aktif', true)->orWhereHas('kehadiran'))->orderBy('mulai')->get()
                ->groupBy(fn (Jadwal $j) => $j->ruang_id.'|'.$j->mulai->timezone(KalenderKerja::ZONA)->toDateString()),
            'terlihat' => \App\Models\Kunjungan\Kunjungan::terlihatOleh(auth()->user())
                ->whereHas('jadwal', fn ($q) => $q->where('mulai', '>=', $awal->utc())->where('mulai', '<', $awal->addWeek()->utc()))->pluck('id')->flip(),
        ]);
    }
}
