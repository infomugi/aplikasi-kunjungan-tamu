<?php

namespace App\Livewire\Frontend\Unduhan;

use App\Models\Content\KategoriUnduhan;
use App\Models\Content\Unduhan;
use App\Services\StorageService;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Pusat Unduhan Berkas & Regulasi')]
class UnduhanIndex extends Component
{
    use WithPagination;

    #[Url(as: 'cari')]
    public string $cari = '';

    #[Url(as: 'kategori')]
    public string $kategoriDipilih = 'Semua';

    #[Url(as: 'urutkan')]
    public string $urutkan = 'terbaru'; // terbaru, terpopuler

    public function updatingCari(): void
    {
        $this->resetPage();
    }

    public function filterKategori(string $slug): void
    {
        $this->kategoriDipilih = $slug;
        $this->resetPage();
    }

    public function setUrutkan(string $tipe): void
    {
        $this->urutkan = $tipe;
        $this->resetPage();
    }

    public function unduhBerkas(string $id, StorageService $storageService)
    {
        $dokumen = Unduhan::findOrFail($id);
        $dokumen->increment('jumlah_unduhan');

        if (!empty($dokumen->berkas_path)) {
            if (str_starts_with($dokumen->berkas_path, 'http://') || str_starts_with($dokumen->berkas_path, 'https://')) {
                return redirect()->away($dokumen->berkas_path);
            }

            $url = $storageService->getTemporaryUrl($dokumen->berkas_path);
            if ($url) {
                return redirect()->away($url);
            }
        }

        session()->flash('info', 'Berkas sedang dipersiapkan untuk diunduh.');
    }

    public function render()
    {
        $kategoriList = KategoriUnduhan::withCount('unduhan')
            ->orderBy('nama_kategori')
            ->get();

        $query = Unduhan::with('kategori')
            ->where('status_publik', true);

        if ($this->kategoriDipilih !== 'Semua') {
            $query->whereHas('kategori', fn ($k) => $k->where('slug', $this->kategoriDipilih));
        }

        if (!empty($this->cari)) {
            $query->where('judul_dokumen', 'like', '%' . $this->cari . '%');
        }

        if ($this->urutkan === 'terpopuler') {
            $query->orderByDesc('jumlah_unduhan')->orderByDesc('dibuat_pada');
        } else {
            $query->orderByDesc('dibuat_pada');
        }

        $dokumenList = $query->paginate(10);

        return view('livewire.frontend.unduhan.unduhan-index', [
            'kategoriList' => $kategoriList,
            'dokumenList' => $dokumenList,
        ])->layout('components.layouts.frontend');
    }
}
