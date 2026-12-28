<?php

namespace App\Livewire\Backend\Laporan;

use App\Models\Content\LaporanKategori;
use App\Models\Content\LaporanWarga;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Kategori Laporan - CMS Admin')]
class KategoriLaporanKelola extends Component
{
    public const PILIHAN_IKON = [
        'tag', 'car-front', 'cloud-lightning', 'building-2', 'leaf',
        'shield-alert', 'users', 'more-horizontal', 'megaphone',
        'alert-triangle', 'heart-pulse', 'droplets', 'traffic-cone',
        'briefcase', 'graduation-cap', 'trash-2',
    ];

    public const PRESET_WARNA = [
        '#0049B8', '#0284C7', '#10B981', '#D97706',
        '#DC2626', '#8B5CF6', '#EC4899', '#475569',
    ];

    public string $cari = '';

    public bool $tampilkanModalForm = false;
    public ?string $editKategoriId = null;
    public string $nama_kategori = '';
    public string $slug = '';
    public string $ikon = 'tag';
    public string $kode_warna_hex = '#0049B8';
    public string $deskripsi = '';
    public $urutan = 0;
    public bool $aktif = true;
    public bool $slugManual = false;

    public bool $tampilkanModalHapus = false;
    public ?string $hapusKategoriId = null;
    public string $hapusKategoriNama = '';
    public int $hapusLinkedCount = 0;

    public function resetCari(): void
    {
        $this->cari = '';
    }

    public function updatedNamaKategori(): void
    {
        if (!$this->slugManual) {
            $this->slug = Str::slug($this->nama_kategori);
        }
    }

    public function setSlugManual(): void
    {
        $this->slugManual = true;
    }

    public function setIkon(string $ikon): void
    {
        $this->ikon = $ikon;
    }

    public function setKodeWarna(string $hex): void
    {
        $this->kode_warna_hex = $hex;
    }

    public function bukaModalTambah(): void
    {
        $this->resetValidation();
        $this->reset(['editKategoriId', 'nama_kategori', 'slug', 'deskripsi', 'slugManual']);
        $this->ikon = 'tag';
        $this->kode_warna_hex = '#0049B8';
        $this->urutan = (int) LaporanKategori::max('urutan') + 1;
        $this->aktif = true;
        $this->tampilkanModalForm = true;
    }

    public function bukaModalEdit(string $id): void
    {
        $this->resetValidation();
        $kategori = LaporanKategori::findOrFail($id);

        $this->editKategoriId = $kategori->id;
        $this->nama_kategori = $kategori->nama_kategori;
        $this->slug = $kategori->slug;
        $this->ikon = $kategori->ikon ?: 'tag';
        $this->kode_warna_hex = $kategori->kode_warna_hex ?: '#0049B8';
        $this->deskripsi = $kategori->deskripsi ?? '';
        $this->urutan = (int) $kategori->urutan;
        $this->aktif = (bool) $kategori->aktif;
        $this->slugManual = true;
        $this->tampilkanModalForm = true;
    }

    public function tutupModalForm(): void
    {
        $this->tampilkanModalForm = false;
        $this->resetValidation();
    }

    public function simpan(): void
    {
        $this->slug = Str::slug($this->slug ?: $this->nama_kategori);

        $slugRule = 'required|max:100|unique:portal_laporan_kategori,slug';
        if ($this->editKategoriId) {
            $slugRule .= ',' . $this->editKategoriId;
        }

        $this->validate([
            'nama_kategori'  => 'required|min:2|max:100',
            'slug'           => $slugRule,
            'ikon'           => 'required|max:50',
            'kode_warna_hex' => 'required|max:10',
            'deskripsi'      => 'nullable|max:500',
            'urutan'         => 'required|integer|min:0|max:999',
            'aktif'          => 'boolean',
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.min'      => 'Nama kategori minimal 2 karakter.',
            'slug.required'          => 'Slug kategori wajib diisi.',
            'slug.unique'            => 'Slug ini sudah dipakai kategori lain.',
        ]);

        $data = [
            'nama_kategori'  => trim($this->nama_kategori),
            'slug'           => Str::slug($this->slug ?: $this->nama_kategori),
            'ikon'           => $this->ikon ?: 'tag',
            'kode_warna_hex' => $this->kode_warna_hex ?: '#0049B8',
            'deskripsi'      => trim($this->deskripsi) ?: null,
            'urutan'         => (int) $this->urutan,
            'aktif'          => $this->aktif,
        ];

        if ($this->editKategoriId) {
            $kategori = LaporanKategori::findOrFail($this->editKategoriId);
            $slugLama = $kategori->slug;
            $kategori->update($data);

            if ($slugLama !== $data['slug']) {
                LaporanWarga::where('kategori', $slugLama)->update(['kategori' => $data['slug']]);
            }

            session()->flash('pesan', 'Kategori "' . $kategori->nama_kategori . '" berhasil diperbarui.');
        } else {
            $kategori = LaporanKategori::create($data);
            session()->flash('pesan', 'Kategori "' . $kategori->nama_kategori . '" berhasil ditambahkan.');
        }

        $this->tutupModalForm();
    }

    public function toggleAktif(string $id): void
    {
        $kategori = LaporanKategori::findOrFail($id);
        $kategori->update(['aktif' => !$kategori->aktif]);

        session()->flash('pesan', 'Kategori "' . $kategori->nama_kategori . '" ' . ($kategori->aktif ? 'diaktifkan' : 'dinonaktifkan') . '.');
    }

    public function konfirmasiHapus(string $id): void
    {
        $kategori = LaporanKategori::findOrFail($id);

        $this->hapusKategoriId = $kategori->id;
        $this->hapusKategoriNama = $kategori->nama_kategori;
        $this->hapusLinkedCount = LaporanWarga::where('kategori', $kategori->slug)->count();
        $this->tampilkanModalHapus = true;
    }

    public function batalHapus(): void
    {
        $this->tampilkanModalHapus = false;
        $this->hapusKategoriId = null;
    }

    public function eksekusiHapus(): void
    {
        if (!$this->hapusKategoriId) {
            return;
        }

        $kategori = LaporanKategori::find($this->hapusKategoriId);
        if (!$kategori) {
            session()->flash('error', 'Kategori tidak ditemukan.');
            $this->batalHapus();
            return;
        }

        $linked = LaporanWarga::where('kategori', $kategori->slug)->count();
        if ($linked > 0) {
            session()->flash('error', 'Tidak dapat menghapus kategori "' . $kategori->nama_kategori . '" karena masih digunakan oleh ' . $linked . ' laporan. Nonaktifkan kategori ini jika tidak ingin ditampilkan di form publik.');
            $this->batalHapus();
            return;
        }

        $nama = $kategori->nama_kategori;
        $kategori->delete();
        session()->flash('pesan', 'Kategori "' . $nama . '" berhasil dihapus.');
        $this->batalHapus();
    }

    public function render()
    {
        $query = LaporanKategori::query()->withCount('laporan');

        if (trim($this->cari) !== '') {
            $cari = '%' . trim($this->cari) . '%';
            $query->where(fn ($q) => $q
                ->where('nama_kategori', 'like', $cari)
                ->orWhere('slug', 'like', $cari)
                ->orWhere('deskripsi', 'like', $cari));
        }

        return view('livewire.backend.laporan.kategori-kelola', [
            'kategoriList'   => $query->orderBy('urutan')->orderBy('nama_kategori')->get(),
            'totalKategori'  => LaporanKategori::count(),
            'totalAktif'     => LaporanKategori::where('aktif', true)->count(),
            'totalNonaktif'  => LaporanKategori::where('aktif', false)->count(),
            'totalLaporan'   => LaporanWarga::count(),
        ]);
    }
}
