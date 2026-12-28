<?php

namespace App\Livewire\Backend\Kategori;

use App\Models\Content\Berita;
use App\Models\Content\GaleriAlbum;
use App\Models\Content\KategoriBerita;
use App\Models\Content\KategoriGaleri;
use App\Models\Content\KategoriUnduhan;
use App\Models\Content\Unduhan;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Master Kategori - CMS Admin')]
class KategoriKelola extends Component
{
    use WithPagination;

    // View state
    public string $tampilanMode = 'tabel'; // 'tabel' atau 'grid'

    #[Url(as: 'tab')]
    public string $tabAktif = 'berita'; // 'berita', 'galeri', 'unduhan'

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url(as: 'sort_field')]
    public string $sortField = 'dibuat_pada';

    #[Url(as: 'sort_dir')]
    public string $sortDirection = 'desc';

    #[Url(as: 'urut')]
    public string $urutkan = 'terbaru'; // terbaru, terlama, nama_asc, nama_desc, terbanyak

    public int $perPage = 10;

    // Checkbox Bulk Selection
    public array $selectedKategori = [];

    public bool $pilihSemua = false;

    // Form Modal
    public bool $tampilkanModalForm = false;

    public ?string $editKategoriId = null;

    public string $tipeKategori = 'berita'; // 'berita', 'galeri', 'unduhan'

    public string $nama_kategori = '';

    public string $slug = '';

    public string $kode_warna_hex = '#10B981';

    public string $deskripsi = '';

    public bool $slugManual = false;

    // Delete Modal
    public bool $tampilkanModalHapus = false;

    public ?string $hapusKategoriId = null;

    public string $hapusTipeKategori = 'berita';

    public string $hapusKategoriNama = '';

    public int $hapusLinkedCount = 0;

    public int $hapusSampahCount = 0;

    public string $hapusLabelItem = 'item';

    // Preset Warna
    public array $presetWarna = [
        '#10B981' => 'Emerald Green',
        '#0049B8' => 'Primary Blue',
        '#0284C7' => 'Sky Cyan',
        '#8B5CF6' => 'Purple Violet',
        '#EC4899' => 'Rose Pink',
        '#D97706' => 'Amber Orange',
        '#DC2626' => 'Ruby Red',
        '#0C2B24' => 'Dark Forest',
        '#475569' => 'Slate Grey',
        '#1E293B' => 'Midnight Slate',
    ];

    public function updatedCari(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedUrutkan(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['berita', 'galeri', 'unduhan'])) {
            $this->tabAktif = $tab;
            $this->resetPage();
            $this->cari = '';
            $this->resetSelection();
        }
    }

    public function resetSemuaFilter(): void
    {
        $this->reset(['cari', 'urutkan', 'sortField', 'sortDirection']);
        $this->sortField = 'dibuat_pada';
        $this->sortDirection = 'desc';
        $this->urutkan = 'terbaru';
        $this->resetPage();
        $this->resetSelection();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
    }

    // ==========================================
    // SELECTION & BULK ACTIONS
    // ==========================================

    public function updatedPilihSemua(bool $value): void
    {
        if ($value) {
            $this->selectedKategori = $this->getKategoriQuery()->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        } else {
            $this->selectedKategori = [];
        }
    }

    public function resetSelection(): void
    {
        $this->selectedKategori = [];
        $this->pilihSemua = false;
    }

    public function bulkDelete(): void
    {
        if (empty($this->selectedKategori)) {
            return;
        }

        $gagal = 0;
        $sukses = 0;
        $terhapusSampah = 0;

        foreach ($this->selectedKategori as $id) {
            $linked = $this->getLinkedCount($this->tabAktif, $id);
            if ($linked > 0) {
                $gagal++;

                continue;
            }

            $hasil = $this->hapusKategoriTerhubung($this->tabAktif, $id);
            if ($hasil === null) {
                $gagal++;

                continue;
            }

            $sukses++;
            $terhapusSampah += $hasil['sampah'];
        }

        if ($sukses > 0) {
            $catatan = $terhapusSampah > 0
                ? " {$terhapusSampah} {$this->getLabelItem($this->tabAktif)} di tempat sampah ikut dihapus permanen."
                : '';
            session()->flash('pesan', "{$sukses} kategori {$this->tabAktif} berhasil dihapus.".$catatan);
        }
        if ($gagal > 0) {
            session()->flash('error', "{$gagal} kategori gagal dihapus karena masih terhubung dengan data konten.");
        }

        $this->sesuaikanHalamanAktif();
        $this->resetSelection();
    }

    // ==========================================
    // INLINE EDITING SUPPORT
    // ==========================================

    public function updateFieldInline(string $id, string $field, $value): void
    {
        $kategori = $this->getModelInstance($this->tabAktif, $id);
        if (! $kategori) {
            return;
        }

        if (! in_array($field, ['nama_kategori', 'slug', 'deskripsi', 'kode_warna_hex'])) {
            return;
        }

        if ($field === 'nama_kategori') {
            $value = trim((string) $value);
            if (strlen($value) < 2) {
                session()->flash('error', 'Gagal: Nama kategori minimal harus 2 karakter.');

                return;
            }
            $kategori->nama_kategori = $value;
            $kategori->slug = Str::slug($value);
        } elseif ($field === 'slug') {
            $kategori->slug = Str::slug((string) $value);
        } elseif ($field === 'deskripsi') {
            $kategori->deskripsi = trim((string) $value);
        } elseif ($field === 'kode_warna_hex') {
            $kategori->kode_warna_hex = (string) $value;
        }

        $kategori->save();
        session()->flash('pesan', 'Berhasil memperbarui '.ucwords(str_replace('_', ' ', $field)).' untuk kategori "'.$kategori->nama_kategori.'".');
    }

    public function updatedNamaKategori(): void
    {
        if (! $this->slugManual) {
            $this->slug = Str::slug($this->nama_kategori);
        }
    }

    public function setKodeWarna(string $hex): void
    {
        $this->kode_warna_hex = $hex;
    }

    public function bukaModalTambah(?string $tipe = null): void
    {
        $this->resetValidation();
        $this->editKategoriId = null;
        $this->tipeKategori = $tipe ?? $this->tabAktif;
        $this->nama_kategori = '';
        $this->slug = '';
        $this->deskripsi = '';
        $this->slugManual = false;

        // Default warna per jenis
        if ($this->tipeKategori === 'berita') {
            $this->kode_warna_hex = '#10B981';
        } elseif ($this->tipeKategori === 'galeri') {
            $this->kode_warna_hex = '#0049B8';
        } else {
            $this->kode_warna_hex = '#D97706';
        }

        $this->tampilkanModalForm = true;
    }

    public function bukaModalEdit(string $tipe, string $id): void
    {
        $this->resetValidation();
        $this->editKategoriId = $id;
        $this->tipeKategori = $tipe;
        $this->slugManual = true;

        $model = $this->getModelInstance($tipe, $id);
        if (! $model) {
            session()->flash('error', 'Data kategori tidak ditemukan.');

            return;
        }

        $this->nama_kategori = $model->nama_kategori;
        $this->slug = $model->slug;
        $this->kode_warna_hex = $model->kode_warna_hex ?? '#10B981';
        $this->deskripsi = $model->deskripsi ?? '';
        $this->tampilkanModalForm = true;
    }

    public function tutupModalForm(): void
    {
        $this->tampilkanModalForm = false;
        $this->resetValidation();
    }

    public function simpan(): void
    {
        $table = match ($this->tipeKategori) {
            'berita' => 'media_kategori_berita',
            'galeri' => 'media_kategori_galeri',
            'unduhan' => 'media_kategori_unduhan',
            default => 'media_kategori_berita',
        };

        $slugUniqueRule = 'required|max:100|unique:'.$table.',slug';
        if ($this->editKategoriId) {
            $slugUniqueRule .= ','.$this->editKategoriId;
        }

        $this->validate([
            'nama_kategori' => 'required|min:2|max:100',
            'slug' => $slugUniqueRule,
            'kode_warna_hex' => 'nullable|max:10',
            'deskripsi' => 'nullable|max:500',
            'tipeKategori' => 'required|in:berita,galeri,unduhan',
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.min' => 'Nama kategori minimal 2 karakter.',
            'slug.required' => 'Slug URL kategori wajib diisi.',
            'slug.unique' => 'Slug URL ini sudah digunakan pada kategori '.$this->tipeKategori.'.',
        ]);

        $slug = Str::slug($this->slug ?: $this->nama_kategori);
        $warna = $this->kode_warna_hex ?: '#10B981';

        $data = [
            'nama_kategori' => trim($this->nama_kategori),
            'slug' => $slug,
            'kode_warna_hex' => $warna,
            'deskripsi' => trim($this->deskripsi),
        ];

        if ($this->editKategoriId) {
            $kategori = $this->getModelInstance($this->tipeKategori, $this->editKategoriId);
            if ($kategori) {
                $kategori->update($data);
                session()->flash('pesan', 'Kategori '.ucfirst($this->tipeKategori).' "'.$kategori->nama_kategori.'" berhasil diperbarui.');
            }
        } else {
            $modelClass = match ($this->tipeKategori) {
                'berita' => KategoriBerita::class,
                'galeri' => KategoriGaleri::class,
                'unduhan' => KategoriUnduhan::class,
            };
            $modelClass::create($data);
            session()->flash('pesan', 'Kategori '.ucfirst($this->tipeKategori).' baru berhasil ditambahkan.');
        }

        $this->tutupModalForm();
    }

    public function konfirmasiHapus(string $tipe, string $id): void
    {
        $kategori = $this->getModelInstance($tipe, $id);
        if (! $kategori) {
            session()->flash('error', 'Kategori tidak ditemukan.');

            return;
        }

        $this->hapusTipeKategori = $tipe;
        $this->hapusKategoriId = $id;
        $this->hapusKategoriNama = $kategori->nama_kategori;
        $this->hapusLinkedCount = $this->getLinkedCount($tipe, $id);
        $this->hapusSampahCount = $this->getSampahCount($tipe, $id);
        $this->hapusLabelItem = $this->getLabelItem($tipe);
        $this->tampilkanModalHapus = true;
    }

    public function batalHapus(): void
    {
        $this->tampilkanModalHapus = false;
        $this->hapusKategoriId = null;
    }

    public function eksekusiHapus(): void
    {
        if (! $this->hapusKategoriId) {
            return;
        }

        $kategori = $this->getModelInstance($this->hapusTipeKategori, $this->hapusKategoriId);
        if (! $kategori) {
            session()->flash('error', 'Kategori tidak ditemukan.');
            $this->batalHapus();

            return;
        }

        $linkedCount = $this->getLinkedCount($this->hapusTipeKategori, $this->hapusKategoriId);
        if ($linkedCount > 0) {
            session()->flash('error', 'Tidak dapat menghapus kategori "'.$kategori->nama_kategori.'" karena masih terhubung dengan '.$linkedCount.' '.$this->hapusLabelItem.'. Pindahkan atau hapus data terkait terlebih dahulu.');
            $this->batalHapus();

            return;
        }

        $hasil = $this->hapusKategoriTerhubung($this->hapusTipeKategori, $this->hapusKategoriId);
        if ($hasil === null) {
            session()->flash('error', 'Kategori "'.$kategori->nama_kategori.'" gagal dihapus karena datanya masih dipakai sistem. Silakan hubungi administrator basis data.');
            $this->batalHapus();

            return;
        }

        $catatan = $hasil['sampah'] > 0
            ? ' '.$hasil['sampah'].' '.$this->hapusLabelItem.' di tempat sampah ikut dihapus permanen.'
            : '';
        session()->flash('pesan', 'Kategori "'.$hasil['nama'].'" berhasil dihapus.'.$catatan);
        $this->batalHapus();
        $this->sesuaikanHalamanAktif();
    }

    /**
     * Hapus kategori beserta baris konten yang sudah di-trash tetapi masih
     * memegang foreign key RESTRICT ke kategori tersebut.
     *
     * @return array{nama:string,sampah:int}|null null bila basis data menolak penghapusan
     */
    protected function hapusKategoriTerhubung(string $tipe, string $id): ?array
    {
        try {
            return DB::transaction(function () use ($tipe, $id) {
                $sampah = match ($tipe) {
                    'berita' => Berita::onlyTrashed()->where('kategori_id', $id)->forceDelete(),
                    'unduhan' => Unduhan::onlyTrashed()->where('kategori_id', $id)->forceDelete(),
                    default => 0,
                };

                $kategori = $this->getModelInstance($tipe, $id);
                if (! $kategori) {
                    throw new \RuntimeException("Kategori {$id} tidak ditemukan.");
                }

                $nama = $kategori->nama_kategori;
                $kategori->delete();

                return ['nama' => $nama, 'sampah' => $sampah];
            });
        } catch (QueryException|\RuntimeException $e) {
            report($e);

            return null;
        }
    }

    protected function getSampahCount(string $tipe, string $id): int
    {
        return match ($tipe) {
            'berita' => Berita::onlyTrashed()->where('kategori_id', $id)->count(),
            'unduhan' => Unduhan::onlyTrashed()->where('kategori_id', $id)->count(),
            default => 0,
        };
    }

    protected function getLabelItem(string $tipe): string
    {
        return match ($tipe) {
            'berita' => 'artikel berita',
            'galeri' => 'album galeri foto',
            'unduhan' => 'dokumen unduhan',
            default => 'item',
        };
    }

    protected function sesuaikanHalamanAktif(): void
    {
        $total = $this->getKategoriQuery()->count();
        $halamanTerakhir = max(1, (int) ceil($total / max(1, $this->perPage)));

        if ((int) $this->getPage() > $halamanTerakhir) {
            $this->setPage($halamanTerakhir);
        }
    }

    protected function getModelInstance(string $tipe, string $id)
    {
        return match ($tipe) {
            'berita' => KategoriBerita::find($id),
            'galeri' => KategoriGaleri::find($id),
            'unduhan' => KategoriUnduhan::find($id),
            default => null,
        };
    }

    protected function getLinkedCount(string $tipe, string $id): int
    {
        return match ($tipe) {
            'berita' => Berita::where('kategori_id', $id)->count(),
            'galeri' => GaleriAlbum::where('kategori_id', $id)->count(),
            'unduhan' => Unduhan::where('kategori_id', $id)->count(),
            default => 0,
        };
    }

    protected function getKategoriQuery()
    {
        $query = match ($this->tabAktif) {
            'berita' => KategoriBerita::withCount('berita'),
            'galeri' => KategoriGaleri::withCount('album'),
            'unduhan' => KategoriUnduhan::withCount('unduhan'),
            default => KategoriBerita::withCount('berita'),
        };

        if (! empty($this->cari)) {
            $cari = trim($this->cari);
            $query->where(function ($q) use ($cari) {
                $q->where('nama_kategori', 'like', '%'.$cari.'%')
                    ->orWhere('slug', 'like', '%'.$cari.'%')
                    ->orWhere('deskripsi', 'like', '%'.$cari.'%');
            });
        }

        $direction = strtolower($this->sortDirection) === 'asc' ? 'asc' : 'desc';

        if (in_array($this->sortField, ['nama_kategori', 'slug', 'dibuat_pada'])) {
            return $query->orderBy($this->sortField, $direction);
        }

        return match ($this->urutkan) {
            'terlama' => $query->orderBy('dibuat_pada', 'asc'),
            'nama_asc' => $query->orderBy('nama_kategori', 'asc'),
            'nama_desc' => $query->orderBy('nama_kategori', 'desc'),
            default => $query->orderBy('dibuat_pada', 'desc'),
        };
    }

    public function render()
    {
        // Counts for tab badges & stats
        $totalKategoriBerita = KategoriBerita::count();
        $totalKategoriGaleri = KategoriGaleri::count();
        $totalKategoriUnduhan = KategoriUnduhan::count();
        $totalSemuaKategori = $totalKategoriBerita + $totalKategoriGaleri + $totalKategoriUnduhan;

        $totalBerita = Berita::count();
        $totalGaleriAlbum = GaleriAlbum::count();
        $totalUnduhan = Unduhan::count();
        $totalSemuaItem = $totalBerita + $totalGaleriAlbum + $totalUnduhan;

        $kategoriList = $this->getKategoriQuery()->paginate($this->perPage);

        return view('livewire.backend.kategori.kategori-kelola', [
            'kategoriList' => $kategoriList,
            'totalKategoriBerita' => $totalKategoriBerita,
            'totalKategoriGaleri' => $totalKategoriGaleri,
            'totalKategoriUnduhan' => $totalKategoriUnduhan,
            'totalSemuaKategori' => $totalSemuaKategori,
            'totalBerita' => $totalBerita,
            'totalGaleriAlbum' => $totalGaleriAlbum,
            'totalUnduhan' => $totalUnduhan,
            'totalSemuaItem' => $totalSemuaItem,
        ]);
    }
}
