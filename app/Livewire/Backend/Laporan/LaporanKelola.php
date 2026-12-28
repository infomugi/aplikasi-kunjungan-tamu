<?php

namespace App\Livewire\Backend\Laporan;

use App\Models\Content\LaporanKategori;
use App\Models\Content\LaporanWarga;
use App\Models\Content\WhatsappChat;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Laporan Warga - CMS Admin')]
class LaporanKelola extends Component
{
    use WithPagination;

    /**
     * Livewire hanya memakai middleware rute saat muat awal; pastikan
     * request berikutnya juga melewati otorisasi modul Laporan.
     */
    public function boot(): void
    {
        $pengguna = auth()->user();

        $boleh = $pengguna !== null && (
            $pengguna->isSuperAdmin()
            || $pengguna->isEditorBerita()
            || $pengguna->punyaHakAkses('editor-berita')
        );

        abort_unless($boleh, 403);
    }

    public const STATUS = [
        'baru'        => ['label' => 'Baru', 'variant' => 'sky', 'icon' => 'inbox', 'dot' => 'bg-sky-500'],
        'diproses'    => ['label' => 'Diproses', 'variant' => 'amber', 'icon' => 'loader-circle', 'dot' => 'bg-amber-500'],
        'diterbitkan' => ['label' => 'Diterbitkan', 'variant' => 'emerald', 'icon' => 'check-circle-2', 'dot' => 'bg-emerald-500'],
        'ditolak'     => ['label' => 'Ditolak', 'variant' => 'rose', 'icon' => 'x-circle', 'dot' => 'bg-rose-500'],
    ];

    #[Url(as: 'tab')]
    public string $tabAktif = 'laporan';

    public string $cari = '';
    public string $statusDipilih = 'Semua';
    public string $kategoriDipilih = 'Semua';
    public string $wilayahDipilih = 'Semua';
    public bool $hanyaTerlambat = false;
    public string $sortDirection = 'desc';
    public int $perPage = 15;

    public function setTab(string $tab): void
    {
        if (!in_array($tab, ['laporan', 'bot'], true)) {
            return;
        }

        $this->tabAktif = $tab;
    }

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function updatedKategoriDipilih(): void
    {
        $this->resetPage();
    }

    public function updatedWilayahDipilih(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedSortDirection(): void
    {
        $this->resetPage();
    }

    public function setFilterStatus(string $status): void
    {
        if ($status !== 'Semua' && !array_key_exists($status, self::STATUS)) {
            return;
        }

        $this->statusDipilih = $status;
        $this->hanyaTerlambat = false;
        $this->resetPage();
    }

    public function resetSemuaFilter(): void
    {
        $this->cari = '';
        $this->statusDipilih = 'Semua';
        $this->kategoriDipilih = 'Semua';
        $this->wilayahDipilih = 'Semua';
        $this->hanyaTerlambat = false;
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    public function tampilkanTerlambat(): void
    {
        $this->cari = '';
        $this->statusDipilih = 'baru';
        $this->kategoriDipilih = 'Semua';
        $this->wilayahDipilih = 'Semua';
        $this->hanyaTerlambat = true;
        $this->sortDirection = 'asc';
        $this->resetPage();
    }

    public function hapusFilterTerlambat(): void
    {
        $this->hanyaTerlambat = false;
        $this->resetPage();
    }

    public function ubahStatus(string $id, string $status): void
    {
        if (!array_key_exists($status, self::STATUS)) {
            return;
        }

        $laporan = LaporanWarga::findOrFail($id);
        $laporan->update(['status' => $status]);

        session()->flash('pesan', 'Status laporan "' . $laporan->nomor_laporan . '" diubah menjadi ' . self::STATUS[$status]['label'] . '.');
    }

    public function render()
    {
        // Timestamp tersimpan dalam UTC; batas hari mengikuti WIB (Asia/Jakarta).
        $awalHariIni = now('Asia/Jakarta')->startOfDay()->utc();
        $awalBesok = $awalHariIni->copy()->addDay();
        $batasTerlambat = now('Asia/Jakarta')->startOfDay()->subDays(3)->utc();

        $query = LaporanWarga::query()
            ->when($this->statusDipilih !== 'Semua', fn ($q) => $q->where('status', $this->statusDipilih))
            ->when($this->kategoriDipilih !== 'Semua', fn ($q) => $q->where('kategori', $this->kategoriDipilih))
            ->when($this->wilayahDipilih !== 'Semua', fn ($q) => $q->where('wilayah', $this->wilayahDipilih))
            ->when($this->cari, function ($q) {
                $cari = '%' . $this->cari . '%';
                $q->where(fn ($sub) => $sub
                    ->where('nomor_laporan', 'like', $cari)
                    ->orWhere('judul', 'like', $cari)
                    ->orWhere('nama_pelapor', 'like', $cari)
                    ->orWhere('email', 'like', $cari)
                    ->orWhere('telepon', 'like', $cari)
                    ->orWhere('lokasi', 'like', $cari)
                    ->orWhere('wilayah', 'like', $cari)
                    ->orWhere('kategori', 'like', $cari));
            })
            ->when($this->hanyaTerlambat, fn ($q) => $q->where('status', 'baru')->where('dibuat_pada', '<', $batasTerlambat))
            ->orderBy('dibuat_pada', $this->sortDirection);

        return view('livewire.backend.laporan.laporan-kelola', [
            'laporanList'    => $query->paginate($this->perPage),
            'statusCounts'   => LaporanWarga::query()
                ->selectRaw('status, count(*) as jumlah')
                ->groupBy('status')
                ->pluck('jumlah', 'status'),
            'totalLaporan'   => LaporanWarga::count(),
            'jumlahHariIni'  => LaporanWarga::query()
                ->where('dibuat_pada', '>=', $awalHariIni)
                ->where('dibuat_pada', '<', $awalBesok)
                ->count(),
            'jumlahTerlambat' => LaporanWarga::query()
                ->where('status', 'baru')
                ->where('dibuat_pada', '<', $batasTerlambat)
                ->count(),
            'wilayahList'    => LaporanWarga::query()->select('wilayah')->distinct()->orderBy('wilayah')->pluck('wilayah'),
            'kategoriMeta'   => LaporanKategori::query()->orderBy('urutan')->orderBy('nama_kategori')->pluck('nama_kategori', 'slug')->all(),
            'jumlahChatAktif' => WhatsappChat::query()->where('status', 'aktif')->count(),
        ]);
    }
}
