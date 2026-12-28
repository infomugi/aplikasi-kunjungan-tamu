<?php

namespace App\Livewire\Backend\Berita;

use App\Models\Content\KategoriBerita;
use App\Services\BeritaRekapService;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Rekap Laporan Berita - CMS Admin')]
class BeritaRekap extends Component
{
    use WithPagination;

    /** Pilihan jumlah baris per halaman yang diizinkan. */
    public const OPSI_PER_HALAMAN = [10, 25, 50];

    /** Pilihan tampilan: tabel data (default) atau kartu laporan. */
    public const TAMPILAN_SAH = ['tabel', 'grid'];

    #[Url(as: 'dari')]
    public string $dari = '';

    #[Url(as: 'sampai')]
    public string $sampai = '';

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url(as: 'status')]
    public string $statusDipilih = 'published';

    #[Url(as: 'kategori')]
    public string $kategoriDipilih = 'Semua';

    #[Url(as: 'urutkan')]
    public string $urutkan = 'terbaru';

    #[Url(as: 'per')]
    public int $perPage = 10;

    #[Url(as: 'tampilan')]
    public string $tampilanMode = 'tabel';

    /**
     * Livewire hanya memakai middleware rute saat muat awal; pastikan
     * request berikutnya juga melewati otorisasi modul Berita.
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

    public function mount(): void
    {
        $hariIni = now('Asia/Jakarta');

        if (trim($this->dari) === '') {
            $this->dari = $hariIni->copy()->startOfMonth()->toDateString();
        }

        if (trim($this->sampai) === '') {
            $this->sampai = $hariIni->toDateString();
        }

        if (! in_array($this->statusDipilih, BeritaRekapService::STATUS_SAH, true)) {
            $this->statusDipilih = 'published';
        }

        if (! in_array($this->urutkan, BeritaRekapService::URUTAN_SAH, true)) {
            $this->urutkan = 'terbaru';
        }

        if (! in_array($this->perPage, self::OPSI_PER_HALAMAN, true)) {
            $this->perPage = 10;
        }

        if (! in_array($this->tampilanMode, self::TAMPILAN_SAH, true)) {
            $this->tampilanMode = 'tabel';
        }

        if (! $this->kategoriSah($this->kategoriDipilih)) {
            $this->kategoriDipilih = 'Semua';
        }

        $this->cari = trim($this->cari);
    }

    protected function rules(): array
    {
        $sampai = ['nullable', 'date_format:Y-m-d'];

        if ($this->dari !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->dari)) {
            $sampai[] = 'after_or_equal:dari';
        }

        return [
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => $sampai,
            'cari' => ['nullable', 'string', 'max:120'],
            'statusDipilih' => ['required', 'in:published,draft,archived,Semua'],
        ];
    }

    protected $messages = [
        'dari.date_format' => 'Tanggal awal harus berformat tanggal yang valid.',
        'sampai.date_format' => 'Tanggal akhir harus berformat tanggal yang valid.',
        'sampai.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        'cari.max' => 'Kata kunci maksimal 120 karakter.',
        'statusDipilih.in' => 'Status publikasi yang dipilih tidak valid.',
    ];

    public function updatedDari(): void
    {
        $this->validate();
        $this->resetPage();
    }

    public function updatedSampai(): void
    {
        $this->validate();
        $this->resetPage();
    }

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function updatedStatusDipilih(): void
    {
        if (! in_array($this->statusDipilih, BeritaRekapService::STATUS_SAH, true)) {
            $this->statusDipilih = 'published';
        }

        $this->resetPage();
    }

    public function updatedKategoriDipilih(): void
    {
        if (! $this->kategoriSah($this->kategoriDipilih)) {
            $this->kategoriDipilih = 'Semua';
        }

        $this->resetPage();
    }

    public function updatedUrutkan(): void
    {
        if (! in_array($this->urutkan, BeritaRekapService::URUTAN_SAH, true)) {
            $this->urutkan = 'terbaru';
        }

        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, self::OPSI_PER_HALAMAN, true)) {
            $this->perPage = 10;
        }

        $this->resetPage();
    }

    public function updatedTampilanMode(): void
    {
        if (! in_array($this->tampilanMode, self::TAMPILAN_SAH, true)) {
            $this->tampilanMode = 'tabel';
        }
    }

    public function setFilterStatus(string $status): void
    {
        if (! in_array($status, BeritaRekapService::STATUS_SAH, true)) {
            return;
        }

        $this->statusDipilih = $status;
        $this->resetValidation();
        $this->resetPage();
    }

    public function setFilterKategori(string $id): void
    {
        if (! $this->kategoriSah($id)) {
            return;
        }

        $this->kategoriDipilih = $id;
        $this->resetValidation();
        $this->resetPage();
    }

    /**
     * Chip cepat rentang tanggal (dihitung dari hari ini WIB).
     */
    public function pilihRentang(string $rentang): void
    {
        $hariIni = now('Asia/Jakarta');

        [$this->dari, $this->sampai] = match ($rentang) {
            'bulan-ini' => [$hariIni->copy()->startOfMonth()->toDateString(), $hariIni->toDateString()],
            '7-hari' => [$hariIni->copy()->subDays(6)->toDateString(), $hariIni->toDateString()],
            '30-hari' => [$hariIni->copy()->subDays(29)->toDateString(), $hariIni->toDateString()],
            'bulan-lalu' => [
                $hariIni->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                $hariIni->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
            default => [$this->dari, $this->sampai],
        };

        $this->resetValidation();
        $this->resetPage();
    }

    /**
     * Kembalikan semua filter ke kondisi awal halaman.
     */
    public function resetSemuaFilter(): void
    {
        $hariIni = now('Asia/Jakarta');

        $this->dari = $hariIni->copy()->startOfMonth()->toDateString();
        $this->sampai = $hariIni->toDateString();
        $this->cari = '';
        $this->statusDipilih = 'published';
        $this->kategoriDipilih = 'Semua';
        $this->urutkan = 'terbaru';
        $this->perPage = 10;

        $this->resetValidation();
        $this->resetPage();
    }

    /**
     * Alias lama agar tautan/aksi lama tetap bekerja.
     */
    public function resetFilter(): void
    {
        $this->resetSemuaFilter();
    }

    protected function kategoriSah(string $id): bool
    {
        if ($id === 'Semua' || $id === '') {
            return $id === 'Semua';
        }

        return Str::isUuid($id) && KategoriBerita::whereKey($id)->exists();
    }

    public function render()
    {
        $service = app(BeritaRekapService::class);

        $filter = [
            'dari' => $this->dari,
            'sampai' => $this->sampai,
            'q' => $this->cari,
            'status' => $this->statusDipilih,
            'kategori' => $this->kategoriDipilih,
            'urutkan' => $this->urutkan,
        ];

        $normal = $service->normalisasi($filter);
        $hitung = $service->hitung($normal);
        $statistik = $service->statistik($normal);

        return view('livewire.backend.berita.berita-rekap', [
            'daftarBerita' => $service->query($normal)->paginate($this->perPage),
            'total' => $hitung['total'],
            'denganGambar' => $statistik['dengan_gambar'],
            'statistik' => $statistik,
            'kategoriList' => KategoriBerita::orderBy('nama_kategori')->get(['id', 'nama_kategori', 'kode_warna_hex']),
            'batas' => BeritaRekapService::BATAS_ARTIKEL,
            'periodeLabel' => $service->labelPeriode($normal['dari'], $normal['sampai']),
            'dariAktif' => $normal['dari'],
            'sampaiAktif' => $normal['sampai'],
            'kataKunciAktif' => $normal['q'],
            'kategoriAktif' => $normal['kategori'] ?? 'Semua',
            'urutkanAktif' => $normal['urutkan'],
            'statusLabel' => BeritaRekapService::STATUS_LABEL,
            'statusAktif' => $normal['status'],
            'namaSitus' => (string) (\App\Models\Core\PengaturanSitus::ambil('nama_situs', config('app.name', 'Jabar Istimewa')) ?? 'Jabar Istimewa'),
        ]);
    }
}