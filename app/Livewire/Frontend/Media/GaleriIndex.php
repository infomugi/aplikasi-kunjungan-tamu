<?php

namespace App\Livewire\Frontend\Media;

use App\Models\Content\GaleriAlbum;
use App\Models\Content\GaleriFoto;
use App\Models\Content\KategoriGaleri;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Galeri Dokumentasi Foto')]
class GaleriIndex extends Component
{
    #[Url(as: 'kategori')]
    public string $kategoriDipilih = 'Semua';

    #[Url(as: 'album')]
    public string $albumDipilih = 'Semua';

    #[Url(as: 'cari')]
    public string $cari = '';

    public function filterKategori(string $slug): void
    {
        $this->kategoriDipilih = $slug;
        $this->albumDipilih = 'Semua';
    }

    public function filterAlbum(string $judul): void
    {
        $this->albumDipilih = $judul;
    }

    public function resetFilter(): void
    {
        $this->kategoriDipilih = 'Semua';
        $this->albumDipilih = 'Semua';
        $this->cari = '';
    }

    public function render()
    {
        $kategoriList = KategoriGaleri::withCount('album')
            ->orderBy('nama_kategori')
            ->get();

        $albumQuery = GaleriAlbum::withCount('foto')
            ->where('status_tampil', true);

        if ($this->kategoriDipilih !== 'Semua') {
            $albumQuery->whereHas('kategori', function ($q) {
                $q->where('slug', $this->kategoriDipilih);
            });
        }

        $albumList = $albumQuery->orderBy('judul_album')->get();

        $query = GaleriFoto::with(['album.kategori'])
            ->whereHas('album', function ($q) {
                $q->where('status_tampil', true);
            });

        if ($this->kategoriDipilih !== 'Semua') {
            $query->whereHas('album.kategori', function ($q) {
                $q->where('slug', $this->kategoriDipilih);
            });
        }

        if ($this->albumDipilih !== 'Semua') {
            $query->whereHas('album', function ($q) {
                $q->where('judul_album', $this->albumDipilih);
            });
        }

        if (!empty($this->cari)) {
            $query->where(function ($q) {
                $q->where('judul', 'like', '%' . $this->cari . '%')
                  ->orWhere('deskripsi', 'like', '%' . $this->cari . '%')
                  ->orWhereHas('album', function ($qa) {
                      $qa->where('judul_album', 'like', '%' . $this->cari . '%')
                        ->orWhereHas('kategori', function ($qk) {
                            $qk->where('nama_kategori', 'like', '%' . $this->cari . '%');
                        });
                  });
            });
        }

        $fotoList = $query->get();

        return view('livewire.frontend.media.galeri-index', [
            'kategoriList' => $kategoriList,
            'albumList' => $albumList,
            'fotoList' => $fotoList,
        ])->layout('components.layouts.frontend');
    }
}

