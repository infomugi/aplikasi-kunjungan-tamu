<?php

namespace App\Livewire\Backend\Iklan;

use App\Models\Content\Iklan;
use App\Models\Content\IklanSlot;
use App\Models\Content\IklanStatistik;
use App\Services\IklanService;
use App\Services\StorageService;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Kelola Iklan - CMS Admin')]
class IklanKelola extends Component
{
    use WithPagination, WithFileUploads;

    public string $mode = 'tabel'; // 'tabel' | 'form'

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url(as: 'slot')]
    public string $slotDipilih = 'Semua';

    public string $sumberDipilih = 'Semua';   // Semua | banner | kode
    public string $statusDipilih = 'Semua';    // Semua | aktif | nonaktif | terjadwal
    public string $sortField = 'dibuat_pada';
    public string $sortDirection = 'desc';
    public int $perPage = 10;

    // Bulk selection
    public array $selectedIklan = [];
    public bool $pilihSemua = false;

    // Form fields
    public ?string $iklanId = null;
    public string $judul = '';
    public string $pengiklan = '';
    public string $sumber = Iklan::SUMBER_BANNER;
    public string $gambar = '';
    public string $url_tujuan = '';
    public string $alt_teks = '';
    public string $kode_iklan = '';
    public string $imprint = '';
    public string $slot_id = '';
    public int $prioritas = 0;
    public int $bobot = 1;
    public ?string $batas_impresi = '';
    public ?string $tanggal_mulai = '';
    public ?string $tanggal_selesai = '';
    public bool $status_aktif = false;
    public string $catatan = '';

    /** File upload banner sementara (Livewire) */
    public $uploadGambar = null;

    /** Detail statistik satu iklan (panel modal) */
    public bool $tampilkanStatistik = false;
    public ?string $statistikIklanId = null;
    public string $statistikJudul = '';
    public array $statistikHarian = [];
    public array $statistikRingkas = [];

    public function rules(): array
    {
        return [
            'judul' => 'required|min:3|max:150',
            'pengiklan' => 'nullable|max:150',
            'sumber' => 'required|in:banner,kode',
            'slot_id' => 'nullable|exists:media_iklan_slot,id',
            'url_tujuan' => 'nullable|url|max:500',
            'alt_teks' => 'nullable|max:255',
            'imprint' => 'nullable|max:100',
            'prioritas' => 'nullable|integer|min:0|max:999',
            'bobot' => 'nullable|integer|min:1|max:999',
            'batas_impresi' => 'nullable|integer|min:1',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'catatan' => 'nullable|max:2000',
            'uploadGambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];
    }

    protected $messages = [
        'judul.required' => 'Judul iklan wajib diisi.',
        'judul.min' => 'Judul iklan minimal 3 karakter.',
        'judul.max' => 'Judul iklan maksimal 150 karakter.',
        'sumber.required' => 'Sumber materi iklan wajib dipilih.',
        'sumber.in' => 'Sumber iklan harus banner atau kode.',
        'slot_id.exists' => 'Slot yang dipilih tidak valid.',
        'url_tujuan.url' => 'URL tujuan harus format tautan lengkap (https://...).',
        'url_tujuan.max' => 'URL tujuan maksimal 500 karakter.',
        'bobot.min' => 'Bobot rotasi minimal 1.',
        'batas_impresi.min' => 'Batas impresi minimal 1.',
        'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        'uploadGambar.image' => 'Berkas banner harus berupa gambar.',
        'uploadGambar.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
        'uploadGambar.max' => 'Ukuran gambar banner maksimal 5 MB.',
    ];

    // ==========================================
    // FILTER & URUT
    // ==========================================

    public function updatedCari(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedSlotDipilih(): void
    {
        $this->resetPage();
    }

    public function updatedSumberDipilih(): void
    {
        $this->resetPage();
    }

    public function updatedStatusDipilih(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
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

    public function setFilterSlot(string $slot): void
    {
        $this->slotDipilih = $slot;
        $this->resetPage();
    }

    public function setFilterSumber(string $sumber): void
    {
        $this->sumberDipilih = $sumber;
        $this->resetPage();
    }

    public function setFilterStatus(string $status): void
    {
        $this->statusDipilih = $status;
        $this->resetPage();
    }

    public function resetSemuaFilter(): void
    {
        $this->cari = '';
        $this->slotDipilih = 'Semua';
        $this->sumberDipilih = 'Semua';
        $this->statusDipilih = 'Semua';
        $this->sortField = 'dibuat_pada';
        $this->sortDirection = 'desc';
        $this->resetPage();
        $this->resetSelection();
    }

    // ==========================================
    // BULK ACTIONS
    // ==========================================

    public function updatedPilihSemua(bool $value): void
    {
        $this->selectedIklan = $value
            ? $this->query()->pluck('id')->map(fn ($id) => (string) $id)->toArray()
            : [];
    }

    public function resetSelection(): void
    {
        $this->selectedIklan = [];
        $this->pilihSemua = false;
    }

    public function bulkAktifkan(): void
    {
        if (empty($this->selectedIklan)) {
            return;
        }

        $jumlah = count($this->selectedIklan);
        Iklan::whereIn('id', $this->selectedIklan)->update(['status_aktif' => true]);
        app(IklanService::class)->flushCache();
        $this->resetSelection();

        session()->flash('pesan', "{$jumlah} iklan berhasil diaktifkan.");
    }

    public function bulkNonaktifkan(): void
    {
        if (empty($this->selectedIklan)) {
            return;
        }

        $jumlah = count($this->selectedIklan);
        Iklan::whereIn('id', $this->selectedIklan)->update(['status_aktif' => false]);
        app(IklanService::class)->flushCache();
        $this->resetSelection();

        session()->flash('pesan', "{$jumlah} iklan berhasil dinonaktifkan.");
    }

    public function bulkDelete(): void
    {
        if (empty($this->selectedIklan)) {
            return;
        }

        $jumlah = count($this->selectedIklan);
        Iklan::whereIn('id', $this->selectedIklan)->get()->each->delete();
        app(IklanService::class)->flushCache();
        $this->resetSelection();

        session()->flash('pesan', "{$jumlah} iklan berhasil dihapus.");
    }

    // ==========================================
    // FORM CRUD
    // ==========================================

    public function bukaFormTambah(): void
    {
        $this->resetForm();
        $this->mode = 'form';
        $this->resetErrorBag();
    }

    public function bukaFormEdit(string $id): void
    {
        $iklan = Iklan::findOrFail($id);

        $this->resetForm();
        $this->iklanId = $iklan->id;
        $this->judul = $iklan->judul;
        $this->pengiklan = (string) $iklan->pengiklan;
        $this->sumber = $iklan->sumber ?: Iklan::SUMBER_BANNER;
        $this->gambar = (string) $iklan->gambar;
        $this->url_tujuan = (string) $iklan->url_tujuan;
        $this->alt_teks = (string) $iklan->alt_teks;
        $this->kode_iklan = (string) $iklan->kode_iklan;
        $this->imprint = (string) $iklan->imprint;
        $this->slot_id = (string) $iklan->slot_id;
        $this->prioritas = (int) $iklan->prioritas;
        $this->bobot = max(1, (int) $iklan->bobot);
        $this->batas_impresi = $iklan->batas_impresi === null ? '' : (string) $iklan->batas_impresi;
        $this->tanggal_mulai = $iklan->tanggal_mulai?->format('Y-m-d\TH:i') ?? '';
        $this->tanggal_selesai = $iklan->tanggal_selesai?->format('Y-m-d\TH:i') ?? '';
        $this->status_aktif = (bool) $iklan->status_aktif;
        $this->catatan = (string) $iklan->catatan;

        $this->mode = 'form';
        $this->resetErrorBag();
    }

    public function kembaliKeTabel(): void
    {
        $this->mode = 'tabel';
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->resetValidation();
        $this->iklanId = null;
        $this->judul = '';
        $this->pengiklan = '';
        $this->sumber = Iklan::SUMBER_BANNER;
        $this->gambar = '';
        $this->url_tujuan = '';
        $this->alt_teks = '';
        $this->kode_iklan = '';
        $this->imprint = '';
        $this->slot_id = '';
        $this->prioritas = 0;
        $this->bobot = 1;
        $this->batas_impresi = '';
        $this->tanggal_mulai = '';
        $this->tanggal_selesai = '';
        $this->status_aktif = false;
        $this->catatan = '';
        $this->uploadGambar = null;
    }

    /**
     * Bersihkan banner tersimpan (gambar lama dihapus dari storage saat simpan).
     */
    public function hapusGambar(): void
    {
        if (!empty($this->gambar) && !Str::startsWith($this->gambar, ['http://', 'https://'])) {
            app(StorageService::class)->hapusFile($this->gambar);
        }

        $this->gambar = '';
        $this->uploadGambar = null;
    }

    public function simpan(): void
    {
        $this->validate();

        if ($this->sumber === Iklan::SUMBER_BANNER && empty($this->gambar) && !$this->uploadGambar) {
            $this->addError('uploadGambar', 'Banner wajib diunggah untuk sumber iklan "Banner internal".');

            return;
        }

        if ($this->sumber === Iklan::SUMBER_KODE && trim($this->kode_iklan) === '') {
            $this->addError('kode_iklan', 'Kode jaringan/snippet wajib diisi untuk sumber iklan "Kode jaringan".');

            return;
        }

        $storage = app(StorageService::class);
        $pathGambar = $this->gambar;

        if ($this->uploadGambar) {
            try {
                if ($this->iklanId && !empty($this->gambar) && !$storage->isUrlEksternal($this->gambar)) {
                    $storage->hapusFile($this->gambar);
                }
                $pathGambar = $storage->uploadGambar($this->uploadGambar, 'iklan/banner');
            } catch (\InvalidArgumentException $e) {
                $this->addError('uploadGambar', $e->getMessage());

                return;
            } catch (\Throwable $e) {
                $this->addError('uploadGambar', 'Gagal mengunggah banner: ' . $e->getMessage());

                return;
            }
        }

        $data = [
            'judul' => trim($this->judul),
            'pengiklan' => trim($this->pengiklan) ?: null,
            'sumber' => $this->sumber,
            'gambar' => $pathGambar ?: null,
            'url_tujuan' => trim($this->url_tujuan) ?: null,
            'alt_teks' => trim($this->alt_teks) ?: null,
            'kode_iklan' => $this->sumber === Iklan::SUMBER_KODE ? trim($this->kode_iklan) : null,
            'imprint' => trim($this->imprint) ?: null,
            'slot_id' => $this->slot_id ?: null,
            'prioritas' => (int) $this->prioritas,
            'bobot' => max(1, (int) $this->bobot),
            'batas_impresi' => $this->batas_impresi === '' ? null : (int) $this->batas_impresi,
            'tanggal_mulai' => $this->tanggal_mulai ?: null,
            'tanggal_selesai' => $this->tanggal_selesai ?: null,
            'status_aktif' => (bool) $this->status_aktif,
            'catatan' => trim($this->catatan) ?: null,
        ];

        if ($this->iklanId) {
            Iklan::findOrFail($this->iklanId)->update($data);
            session()->flash('pesan', 'Iklan "' . $data['judul'] . '" berhasil diperbarui.');
        } else {
            $data['impresi_total'] = 0;
            $data['klik_total'] = 0;
            Iklan::create($data);
            session()->flash('pesan', 'Iklan "' . $data['judul'] . '" berhasil ditambahkan.');
        }

        app(IklanService::class)->flushCache();
        $this->kembaliKeTabel();
    }

    public function toggleStatusAktif(string $id): void
    {
        $iklan = Iklan::findOrFail($id);
        $iklan->update(['status_aktif' => !$iklan->status_aktif]);
        app(IklanService::class)->flushCache();

        session()->flash('pesan', 'Status iklan "' . Str::limit($iklan->judul, 40) . '" diperbarui.');
    }

    public function hapus(string $id): void
    {
        $iklan = Iklan::findOrFail($id);
        $judul = $iklan->judul;

        if (!empty($iklan->gambar)) {
            app(StorageService::class)->hapusFile($iklan->gambar);
        }

        $iklan->delete();
        app(IklanService::class)->flushCache();

        session()->flash('pesan', 'Iklan "' . Str::limit($judul, 40) . '" berhasil dihapus.');
    }

    // ==========================================
    // STATISTIK
    // ==========================================

    public function bukaStatistik(string $id): void
    {
        $iklan = Iklan::with('slot')->findOrFail($id);
        $service = app(IklanService::class);

        $harian = IklanStatistik::query()
            ->where('iklan_id', $iklan->id)
            ->orderByDesc('tanggal')
            ->limit(14)
            ->get();

        // Pratinjau layout hanya bermakna bila iklan ditautkan ke slot spesifik.
        $pratinjau = $iklan->slot
            ? collect($service->tampil((string) $iklan->slot->kunci) ?? [])->only(['mode', 'gambar', 'url'])->all()
            : [];

        $this->statistikIklanId = $iklan->id;
        $this->statistikJudul = $iklan->judul;
        $this->statistikRingkas = [
            'impresi' => (int) $iklan->impresi_total,
            'klik' => (int) $iklan->klik_total,
            'ctr' => $iklan->ctr(),
            'slot' => $iklan->slot?->nama ?? 'Semua slot',
            'kunci' => $iklan->slot?->kunci ?? '-',
            'mode' => $iklan->sumber === Iklan::SUMBER_KODE ? 'Kode jaringan' : 'Banner internal',
            'pratinjau' => $pratinjau,
        ];
        $this->statistikHarian = $harian->map(fn ($row) => [
            'tanggal' => optional($row->tanggal)->format('d/m/Y'),
            'impresi' => (int) $row->impresi,
            'klik' => (int) $row->klik,
        ])->all();

        $this->tampilkanStatistik = true;
    }

    public function tutupStatistik(): void
    {
        $this->tampilkanStatistik = false;
        $this->statistikIklanId = null;
        $this->statistikHarian = [];
    }

    // ==========================================
    // QUERY & RENDER
    // ==========================================

    protected function query()
    {
        $sekarang = now();

        return Iklan::query()
            ->with('slot')
            ->when($this->cari, function ($q) {
                $cari = trim($this->cari);
                $q->where(function ($sub) use ($cari) {
                    $sub->where('judul', 'like', '%' . $cari . '%')
                        ->orWhere('pengiklan', 'like', '%' . $cari . '%')
                        ->orWhere('url_tujuan', 'like', '%' . $cari . '%')
                        ->orWhere('imprint', 'like', '%' . $cari . '%')
                        ->orWhere('catatan', 'like', '%' . $cari . '%');
                });
            })
            ->when($this->slotDipilih !== 'Semua', function ($q) {
                if ($this->slotDipilih === 'tanpa') {
                    $q->whereNull('slot_id');

                    return;
                }
                $q->where('slot_id', $this->slotDipilih);
            })
            ->when($this->sumberDipilih !== 'Semua', fn ($q) => $q->where('sumber', $this->sumberDipilih))
            ->when($this->statusDipilih === 'aktif', fn ($q) => $q->where('status_aktif', true))
            ->when($this->statusDipilih === 'nonaktif', fn ($q) => $q->where('status_aktif', false))
            ->when($this->statusDipilih === 'tayang', function ($q) use ($sekarang) {
                $q->aktif()
                    ->where(function ($sub) use ($sekarang) {
                        $sub->whereNull('tanggal_mulai')->orWhere('tanggal_mulai', '<=', $sekarang);
                    })
                    ->where(function ($sub) use ($sekarang) {
                        $sub->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $sekarang);
                    });
            })
            ->when($this->statusDipilih === 'terjadwal', function ($q) use ($sekarang) {
                $q->whereNotNull('tanggal_mulai')->where('tanggal_mulai', '>', $sekarang);
            })
            ->orderBy(
                in_array($this->sortField, ['judul', 'pengiklan', 'prioritas', 'bobot', 'impresi_total', 'klik_total', 'dibuat_pada', 'tanggal_mulai'], true)
                    ? $this->sortField : 'dibuat_pada',
                $this->sortDirection === 'asc' ? 'asc' : 'desc'
            );
    }

    public function render()
    {
        $slotList = IklanSlot::orderBy('urutan')->orderBy('kunci')->get();

        return view('livewire.backend.iklan.iklan-kelola', [
            'iklanList' => $this->query()->paginate($this->perPage),
            'slotList' => $slotList,
            'totalIklan' => Iklan::count(),
            'totalAktif' => Iklan::where('status_aktif', true)->count(),
            'totalBanner' => Iklan::where('sumber', Iklan::SUMBER_BANNER)->count(),
            'totalKode' => Iklan::where('sumber', Iklan::SUMBER_KODE)->count(),
            'totalImpresi' => (int) Iklan::sum('impresi_total'),
            'totalKlik' => (int) Iklan::sum('klik_total'),
        ]);
    }
}
