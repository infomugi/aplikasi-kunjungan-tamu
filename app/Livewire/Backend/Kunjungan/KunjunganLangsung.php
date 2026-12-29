<?php

namespace App\Livewire\Backend\Kunjungan;

use App\Livewire\Concerns\IsianPermohonan;
use App\Livewire\Concerns\IsianTamu;
use App\Livewire\Concerns\MenanganiAlurKunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Services\Kunjungan\PermohonanService;
use App\Support\Kunjungan\AksesKunjungan;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Tamu Tanpa Janji')]
class KunjunganLangsung extends Component
{
    use IsianPermohonan, IsianTamu, MenanganiAlurKunjungan, WithFileUploads;

    public function boot(): void
    {
        abort_unless(auth()->user() && AksesKunjungan::punyaPeran(auth()->user(), Penugasan::RESEPSIONIS), 404);
    }

    public function simpan(PermohonanService $layanan): void
    {
        $this->validate([...$this->aturanTamu(), ...$this->aturanIsi(suratWajib: false)], $this->pesanIsi());
        $kunjungan = null;

        if ($this->jalankan(function () use ($layanan, &$kunjungan): void {
            $kunjungan = $layanan->daftarLangsung(auth()->user(), [...$this->dataTamu(), ...$this->isi()], $this->surat);
        })) {
            session()->flash('pesan', "Tamu terdaftar dengan nomor {$kunjungan->nomor} dan menunggu keputusan pimpinan.");
            $this->redirectRoute('admin.kunjungan.detail', $kunjungan->getKey(), navigate: true);
        }
    }

    public function render()
    {
        return view('livewire.backend.kunjungan.kunjungan-langsung');
    }
}
