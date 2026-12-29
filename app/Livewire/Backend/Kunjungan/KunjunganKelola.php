<?php

namespace App\Livewire\Backend\Kunjungan;

use App\Models\Kunjungan\Kunjungan;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Daftar Kunjungan')]
class KunjunganKelola extends Component
{
    use WithPagination;

    #[Url]
    public string $cari = '';

    #[Url]
    public string $status = '';

    public function boot(): void
    {
        abort_unless((bool) auth()->user()?->can('viewAny', Kunjungan::class), 404);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset('cari', 'status');
        $this->resetPage();
    }

    public function render()
    {
        $kata = trim($this->cari);

        return view('livewire.backend.kunjungan.kunjungan-kelola', [
            'daftar' => Kunjungan::terlihatOleh(auth()->user())->with('instansi', 'jadwalAktif.ruang')
                ->when(isset(Kunjungan::STATUS[$this->status]), fn ($q) => $q->where('status', $this->status))
                ->when($kata !== '', fn ($q) => $q->where(fn ($w) => $w->where('nomor', 'like', "%{$kata}%")
                    ->orWhere('topik', 'like', "%{$kata}%")
                    ->orWhereHas('instansi', fn ($i) => $i->where('nama', 'like', "%{$kata}%"))))
                ->latest('dibuat_pada')->paginate(20),
        ]);
    }
}
