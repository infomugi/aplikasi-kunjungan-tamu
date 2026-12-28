<?php

namespace App\Livewire\Backend\Berita;

use App\Models\Content\KategoriBerita;
use App\Services\BeritaRekapService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.laporan')]
#[Title('Pratinjau Cetak — Rekap Laporan Berita')]
class BeritaRekapPdfPreview extends Component
{
    #[Url(as: 'dari')] public string $dari = '';
    #[Url(as: 'sampai')] public string $sampai = '';
    #[Url(as: 'q')] public string $cari = '';
    #[Url(as: 'status')] public string $statusDipilih = 'published';
    #[Url(as: 'kategori')] public string $kategoriDipilih = 'Semua';
    #[Url(as: 'urutkan')] public string $urutkan = 'terbaru';

    public string $modePeriode = 'rentang';
    public string $filterDari = '';
    public string $filterSampai = '';
    public string $filterHari = '';
    public string $filterBulan = '';
    public string $filterTahun = '';
    public string $filterKeyword = '';

    public function mount(): void
    {
        $service = app(BeritaRekapService::class);
        $normal = $service->normalisasi(['dari' => $this->dari, 'sampai' => $this->sampai]);
        $hariIni = CarbonImmutable::now('Asia/Jakarta');
        $this->filterDari = $normal['dari'] ?? '';
        $this->filterSampai = $normal['sampai'] ?? '';
        $tanggal = $normal['dari'] ? CarbonImmutable::parse($normal['dari']) : $hariIni;
        $this->filterHari = $tanggal->format('Y-m-d');
        $this->filterBulan = $tanggal->format('Y-m');
        $this->filterTahun = $tanggal->format('Y');
        $this->filterKeyword = $this->cari;

        if (! $normal['dari'] && ! $normal['sampai']) {
            $this->modePeriode = 'semua';
        } elseif ($normal['dari'] === $normal['sampai']) {
            $this->modePeriode = 'hari';
        } elseif ($normal['dari'] === $tanggal->startOfYear()->format('Y-m-d') && $normal['sampai'] === $tanggal->endOfYear()->format('Y-m-d')) {
            $this->modePeriode = 'tahun';
        } elseif ($normal['dari'] === $tanggal->startOfMonth()->format('Y-m-d') && $normal['sampai'] === $tanggal->endOfMonth()->format('Y-m-d')) {
            $this->modePeriode = 'bulan';
        }
    }

    public function terapkanFilter()
    {
        $this->validate([
            'modePeriode' => 'required|in:semua,hari,rentang,bulan,tahun',
            'filterKeyword' => 'nullable|string|max:120',
        ]);
        $dari = null;
        $sampai = null;

        switch ($this->modePeriode) {
            case 'hari':
                $this->validate(['filterHari' => 'required|date_format:Y-m-d']);
                $dari = $sampai = $this->filterHari;
                break;
            case 'rentang':
                $this->validate([
                    'filterDari' => 'required|date_format:Y-m-d',
                    'filterSampai' => 'required|date_format:Y-m-d|after_or_equal:filterDari',
                ], ['filterSampai.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
                $dari = $this->filterDari;
                $sampai = $this->filterSampai;
                break;
            case 'bulan':
                $this->validate(['filterBulan' => 'required|date_format:Y-m']);
                $tanggal = CarbonImmutable::parse($this->filterBulan . '-01');
                $dari = $tanggal->startOfMonth()->format('Y-m-d');
                $sampai = $tanggal->endOfMonth()->format('Y-m-d');
                break;
            case 'tahun':
                $this->validate(['filterTahun' => 'required|integer|between:1900,9999']);
                $dari = $this->filterTahun . '-01-01';
                $sampai = $this->filterTahun . '-12-31';
                break;
        }

        return redirect()->route('admin.berita.rekap.preview-pdf', array_filter([
            'dari' => $dari,
            'sampai' => $sampai,
            'q' => trim($this->filterKeyword),
            'status' => $this->statusDipilih,
            'kategori' => $this->kategoriDipilih,
            'urutkan' => $this->urutkan,
        ], fn ($nilai) => $nilai !== null && $nilai !== ''));
    }

    public function boot(): void
    {
        $pengguna = Auth::user();
        $boleh = $pengguna && ($pengguna->isSuperAdmin() || $pengguna->isEditorBerita() || $pengguna->punyaHakAkses('editor-berita'));
        abort_unless($boleh, 403);
    }

    public function render()
    {
        $service = app(BeritaRekapService::class);
        $filter = $service->normalisasi([
            'dari' => $this->dari,
            'sampai' => $this->sampai,
            'q' => $this->cari,
            'status' => $this->statusDipilih,
            'kategori' => $this->kategoriDipilih,
            'urutkan' => $this->urutkan,
        ]);
        $total = $service->hitung($filter)['total'];
        $terlaluLuas = $total > BeritaRekapService::BATAS_ARTIKEL;

        return view('livewire.backend.berita.berita-rekap-pdf-preview', [
            'laporan' => $total > 0 && ! $terlaluLuas ? $service->dataLaporan($filter) : null,
            'totalArtikel' => $total,
            'terlaluLuas' => $terlaluLuas,
            'batasArtikel' => BeritaRekapService::BATAS_ARTIKEL,
            'rekapUrl' => route('admin.berita.rekap', array_filter($filter, fn ($nilai) => $nilai !== null && $nilai !== '')),
            'kategoriLabel' => $filter['kategori'] ? (KategoriBerita::find($filter['kategori'])?->nama_kategori ?? 'Kategori tidak tersedia') : 'Semua kategori',
            'urutanLabel' => ['terbaru' => 'Terbaru dahulu', 'terlama' => 'Terlama dahulu', 'terpopuler' => 'Paling banyak dilihat', 'judul_asc' => 'Judul A–Z'][$filter['urutkan']],
        ]);
    }
}
