<?php

namespace App\Livewire\Backend\Kunjungan;

use App\Models\Kunjungan\DisposisiPenerima;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Support\Kunjungan\AksesKunjungan;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Disposisi Masuk')]
class DisposisiMasuk extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(auth()->user() && AksesKunjungan::punyaPeran(auth()->user(), Penugasan::ADMIN_OPD, Penugasan::PIC_OPD), 404);
    }

    public function render()
    {
        $user = auth()->user();
        $tugas = AksesKunjungan::penugasan($user);
        $unit = $tugas->where('peran', Penugasan::ADMIN_OPD)->pluck('unit_kerja_id');

        return view('livewire.backend.kunjungan.disposisi-masuk', [
            'daftar' => DisposisiPenerima::with('unitKerja', 'disposisi.kunjungan.instansi')
                ->whereIn('unit_kerja_id', $unit)->where('status', '!=', DisposisiPenerima::DITARIK)
                ->whereHas('disposisi', fn ($q) => $q->whereNotNull('dikirim_pada'))
                ->orderByRaw("CASE WHEN status = 'TERKIRIM' THEN 0 ELSE 1 END")->latest('dibuat_pada')->paginate(20),
            'sebagaiPic' => $tugas->contains('peran', Penugasan::PIC_OPD)
                ? Kunjungan::terlihatOleh($user)->with('instansi', 'jadwalAktif.ruang')
                    ->whereHas('pic', fn ($q) => $q->where('pengguna_id', $user->getKey()))
                    ->whereNotIn('status', Kunjungan::STATUS_AKHIR)->latest('dibuat_pada')->limit(50)->get()
                : null,
            'adminUnit' => $unit->isNotEmpty(),
        ]);
    }
}
