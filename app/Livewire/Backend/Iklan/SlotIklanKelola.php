<?php

namespace App\Livewire\Backend\Iklan;

use App\Models\Content\Iklan;
use App\Models\Content\IklanSlot;
use App\Models\Content\IklanStatistik;
use App\Models\Core\PengaturanSitus;
use App\Services\IklanService;
use App\Support\PetaSlotIklan;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Slot & Pengaturan Iklan - CMS Admin')]
class SlotIklanKelola extends Component
{
    #[Url(as: 'q')]
    public string $cari = '';

    #[Url(as: 'kelompok')]
    public string $kelompokDipilih = 'Semua';

    public string $statusDipilih = 'Semua'; // Semua | aktif | nonaktif

    // Form slot
    public bool $tampilkanForm = false;
    public ?string $slotId = null;
    public string $kunci = '';
    public string $nama = '';
    public string $kelompok = 'global';
    public string $format = 'responsive';
    public ?string $lebar = '';
    public ?string $tinggi = '';
    public ?string $lebar_mobile = '';
    public ?string $tinggi_mobile = '';
    public string $kode_jaringan = '';
    public string $ad_client = '';
    public string $ad_slot = '';
    public string $ad_format = 'auto';
    public bool $status_aktif = true;
    public bool $muat_lazy = true;
    public int $urutan = 0;

    // Pengaturan umum modul iklan
    public string $iklan_master_aktif = '1';
    public string $iklan_ad_client = '';
    public string $iklan_label = 'Iklan';
    public string $iklan_cache_detik = '60';
    public string $iklan_paragraf_min = '3';

    /** Bucket zona waktu laporan harian (kolom `tanggal` media_iklan_statistik). */
    public string $iklan_tz_pelaporan = IklanStatistik::ZONA_BAWAAN;

    /** Pilihan zona waktu yang ditampilkan di <select> panel. */
    public const ZONA_PILIHAN = ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura', 'UTC'];

    /**
     * Daftar opsi <select>: pilihan bawaan + nilai tersimpan bila merupakan
     * identifier PHP yang sah tapi di luar daftar (agar tetap bisa diperbaiki).
     *
     * @return array<int, string>
     */
    public function zonaPelaporanList(): array
    {
        $tersedia = \DateTimeZone::listIdentifiers();
        $opsi = array_values(array_filter(self::ZONA_PILIHAN, fn ($z) => in_array($z, $tersedia, true)));

        if (!in_array($this->iklan_tz_pelaporan, $opsi, true) && in_array($this->iklan_tz_pelaporan, $tersedia, true)) {
            $opsi[] = $this->iklan_tz_pelaporan;
        }

        return $opsi;
    }

    public function rules(): array
    {
        // Placement key bersifat kanonik: boleh dibuat, tidak boleh diganti setelah dipakai blade.
        $aturanKunci = 'required|max:100|regex:/^[a-z0-9\.\-]+$/|unique:media_iklan_slot,kunci'
            . ($this->slotId ? ',' . $this->slotId : '');

        return [
            'kunci' => $aturanKunci,
            'nama' => 'required|min:3|max:150',
            'kelompok' => 'required|in:' . implode(',', IklanSlot::KELOMPOK),
            'format' => 'required|in:' . implode(',', IklanSlot::FORMAT),
            'lebar' => 'nullable|integer|min:1|max:4000',
            'tinggi' => 'nullable|integer|min:1|max:4000',
            'lebar_mobile' => 'nullable|integer|min:1|max:4000',
            'tinggi_mobile' => 'nullable|integer|min:1|max:4000',
            'kode_jaringan' => 'nullable|max:20000',
            'ad_client' => 'nullable|max:150',
            'ad_slot' => 'nullable|max:100',
            'ad_format' => 'nullable|max:50',
            'urutan' => 'nullable|integer|min:0|max:9999',
        ];
    }

    protected $messages = [
        'kunci.required' => 'Placement key wajib diisi.',
        'kunci.unique' => 'Placement key sudah dipakai slot lain.',
        'kunci.regex' => 'Placement key hanya boleh huruf kecil, angka, titik, dan tanda hubung (contoh: berita.detail.top).',
        'nama.required' => 'Nama slot wajib diisi.',
        'nama.min' => 'Nama slot minimal 3 karakter.',
        'kelompok.required' => 'Kelompok halaman wajib dipilih.',
        'kelompok.in' => 'Kelompok halaman tidak dikenali.',
        'format.in' => 'Format slot tidak dikenali.',
        'lebar.max' => 'Ukuran lebar tidak masuk akal (maks 4000px).',
    ];

    public function mount(): void
    {
        $this->muatPengaturan();
    }

    public function muatPengaturan(): void
    {
        $this->iklan_master_aktif = PengaturanSitus::ambil('iklan_master_aktif', '1') === '0' ? '0' : '1';
        $this->iklan_ad_client = (string) PengaturanSitus::ambil('iklan_ad_client', '');
        $this->iklan_label = (string) PengaturanSitus::ambil('iklan_label', 'Iklan');
        $this->iklan_cache_detik = (string) PengaturanSitus::ambil('iklan_cache_detik', '60');
        $this->iklan_paragraf_min = (string) PengaturanSitus::ambil('iklan_paragraf_min', '3');
        $this->iklan_tz_pelaporan = IklanStatistik::zonaSah((string) PengaturanSitus::ambil(
            IklanStatistik::KEY_ZONA,
            IklanStatistik::ZONA_BAWAAN
        ));
    }

    // ==========================================
    // FILTER
    // ==========================================

    public function updatedCari(): void
    {
        // Reset tampilan saja; daftar slot tidak dipaginasi.
    }

    public function setFilterKelompok(string $kelompok): void
    {
        $this->kelompokDipilih = $kelompok;
    }

    public function setFilterStatus(string $status): void
    {
        $this->statusDipilih = $status;
    }

    public function resetSemuaFilter(): void
    {
        $this->cari = '';
        $this->kelompokDipilih = 'Semua';
        $this->statusDipilih = 'Semua';
    }

    // ==========================================
    // CRUD SLOT
    // ==========================================

    public function bukaFormTambah(): void
    {
        $this->resetForm();
        $this->tampilkanForm = true;
        $this->resetErrorBag();
    }

    public function bukaFormEdit(string $id): void
    {
        $slot = IklanSlot::findOrFail($id);

        $this->resetForm();
        $this->slotId = $slot->id;
        $this->kunci = $slot->kunci;
        $this->nama = $slot->nama;
        $this->kelompok = $slot->kelompok ?: 'global';
        $this->format = $slot->format ?: 'responsive';
        $this->lebar = $slot->lebar === null ? '' : (string) $slot->lebar;
        $this->tinggi = $slot->tinggi === null ? '' : (string) $slot->tinggi;
        $this->lebar_mobile = $slot->lebar_mobile === null ? '' : (string) $slot->lebar_mobile;
        $this->tinggi_mobile = $slot->tinggi_mobile === null ? '' : (string) $slot->tinggi_mobile;
        $this->kode_jaringan = (string) $slot->kode_jaringan;
        $this->ad_client = (string) $slot->ad_client;
        $this->ad_slot = (string) $slot->ad_slot;
        $this->ad_format = (string) ($slot->ad_format ?: 'auto');
        $this->status_aktif = (bool) $slot->status_aktif;
        $this->muat_lazy = (bool) $slot->muat_lazy;
        $this->urutan = (int) $slot->urutan;

        $this->tampilkanForm = true;
        $this->resetErrorBag();
    }

    public function tutupForm(): void
    {
        $this->tampilkanForm = false;
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->resetValidation();
        $this->slotId = null;
        $this->kunci = '';
        $this->nama = '';
        $this->kelompok = 'global';
        $this->format = 'responsive';
        $this->lebar = '';
        $this->tinggi = '';
        $this->lebar_mobile = '';
        $this->tinggi_mobile = '';
        $this->kode_jaringan = '';
        $this->ad_client = '';
        $this->ad_slot = '';
        $this->ad_format = 'auto';
        $this->status_aktif = true;
        $this->muat_lazy = true;
        $this->urutan = 0;
    }

    public function simpan(): void
    {
        $this->validate();

        $data = [
            'nama' => trim($this->nama),
            'kelompok' => $this->kelompok,
            'format' => $this->format,
            'lebar' => $this->lebar === '' ? null : (int) $this->lebar,
            'tinggi' => $this->tinggi === '' ? null : (int) $this->tinggi,
            'lebar_mobile' => $this->lebar_mobile === '' ? null : (int) $this->lebar_mobile,
            'tinggi_mobile' => $this->tinggi_mobile === '' ? null : (int) $this->tinggi_mobile,
            'kode_jaringan' => trim($this->kode_jaringan) ?: null,
            'ad_client' => trim($this->ad_client) ?: null,
            'ad_slot' => trim($this->ad_slot) ?: null,
            'ad_format' => trim($this->ad_format) ?: null,
            'status_aktif' => (bool) $this->status_aktif,
            'muat_lazy' => (bool) $this->muat_lazy,
            'urutan' => (int) $this->urutan,
        ];

        if ($this->slotId) {
            // Placement key dikunci: kodenya sudah dirujuk blade halaman publik.
            IklanSlot::findOrFail($this->slotId)->update($data);
            session()->flash('pesan', 'Slot "' . $data['nama'] . '" berhasil diperbarui.');
        } else {
            $data['kunci'] = trim($this->kunci);
            IklanSlot::create($data);
            session()->flash('pesan', 'Slot baru "' . $data['kunci'] . '" berhasil ditambahkan.');
        }

        app(IklanService::class)->flushCache($this->slotId ? null : $data['kunci']);
        $this->tutupForm();
    }

    public function toggleStatusAktif(string $id): void
    {
        $slot = IklanSlot::findOrFail($id);
        $slot->update(['status_aktif' => !$slot->status_aktif]);
        app(IklanService::class)->flushCache($slot->kunci);

        session()->flash('pesan', 'Status slot "' . $slot->kunci . '" diperbarui.');
    }

    public function toggleMuatLazy(string $id): void
    {
        $slot = IklanSlot::findOrFail($id);
        $slot->update(['muat_lazy' => !$slot->muat_lazy]);
        app(IklanService::class)->flushCache($slot->kunci);

        session()->flash('pesan', 'Mode lazy-load slot "' . $slot->kunci . '" diperbarui.');
    }

    public function hapus(string $id): void
    {
        $slot = IklanSlot::withCount('iklan')->findOrFail($id);

        if ((int) $slot->iklan_count > 0) {
            session()->flash('error', 'Slot "' . $slot->kunci . '" masih dipakai ' . $slot->iklan_count . ' iklan. Pindahkan atau hapus iklan terkait terlebih dahulu.');

            return;
        }

        $kunci = $slot->kunci;
        $slot->delete();
        app(IklanService::class)->flushCache($kunci);

        session()->flash('pesan', 'Slot "' . $kunci . '" berhasil dihapus.');
    }

    // ==========================================
    // ISIAN DEFAULT SEMUA SLOT (1 KLIK)
    // ==========================================

    /**
     * Isi konfigurasi default seluruh slot preset portal dalam satu klik.
     *
     * Non-destruktif: hanya kolom yang masih kosong/null yang ditulis, sehingga
     * nilai hasil kerja admin (termasuk `ad_slot` dan `kode_jaringan` yang tidak
     * pernah disentuh aksi ini) tetap utuh. Idempoten: klik kedua melapor
     * "0 slot diperbarui".
     */
    public function isiDefaultSemua(): void
    {
        $presetList = IklanSlot::presetPenempatan();
        $adClientGlobal = trim((string) PengaturanSitus::ambil('iklan_ad_client', ''));
        $adClientGlobal = $adClientGlobal !== '' ? $adClientGlobal : null;

        $slotDiperbarui = 0;
        $kolomDiisi = 0;

        // Satu query baca; tulis lewat model (bukan mass update) agar observer cache tetap jalan.
        foreach (IklanSlot::query()->orderBy('urutan')->get() as $slot) {
            $isi = $this->kolomKosongDefault($slot, $presetList[$slot->kunci] ?? null, $adClientGlobal);

            if ($isi === []) {
                continue;
            }

            $slot->update($isi);
            $slotDiperbarui++;
            $kolomDiisi += count($isi);
        }

        app(IklanService::class)->flushCache();

        if ($slotDiperbarui === 0) {
            session()->flash('pesan', '0 slot diperbarui: seluruh kolom konfigurasi sudah terisi.');

            return;
        }

        session()->flash('pesan', $slotDiperbarui . ' slot diperbarui: ' . $kolomDiisi
            . ' kolom kosong diisi default. Nilai yang sudah Anda isi tidak ditimpa.');
    }

    /**
     * Hitung kolom default yang masih kosong untuk satu slot.
     *
     * `ad_slot` dan `kode_jaringan` tidak pernah ikut diisi: keduanya berisi ID
     * unit/snippet jaringan iklan yang bersifat per-akun dan tidak bisa ditebak;
     * nilai karangan hanya menghasilkan snippet rusak. `ad_client` boleh diwarisi
     * dari pengaturan global. `status_aktif` tidak diubah.
     *
     * @param  array<string, mixed>|null  $preset
     * @return array<string, mixed>
     */
    protected function kolomKosongDefault(IklanSlot $slot, ?array $preset, ?string $adClientGlobal): array
    {
        $isi = [];

        if ($preset !== null) {
            foreach (['kelompok', 'format'] as $kolom) {
                $nilai = trim((string) ($preset[$kolom] ?? ''));

                if ($nilai !== '' && $this->kolomKosong($slot->{$kolom})) {
                    $isi[$kolom] = $nilai;
                }
            }

            foreach (['lebar', 'tinggi', 'lebar_mobile', 'tinggi_mobile'] as $kolom) {
                $nilai = $preset[$kolom] ?? null;

                if ($nilai !== null && $slot->{$kolom} === null) {
                    $isi[$kolom] = (int) $nilai;
                }
            }

            // 0 = default migrasi (belum diatur). Preset portal selalu > 0 sehingga aksi tetap idempoten.
            $urutanPreset = (int) ($preset['urutan'] ?? 0);
            if ($urutanPreset > 0 && (int) $slot->urutan === 0) {
                $isi['urutan'] = $urutanPreset;
            }

            // Lazy dimatikan HANYA untuk slot di atas the fold yang belum pernah disentuh.
            $lazyDefault = IklanSlot::muatLazyDefault($slot->kunci);
            if (!$lazyDefault && (bool) $slot->muat_lazy) {
                $isi['muat_lazy'] = false;
            }
        }

        // Fallback jaringan: berlaku untuk semua slot (termasuk kunci custom di luar preset).
        if ($this->kolomKosong($slot->ad_format)) {
            $isi['ad_format'] = 'auto';
        }

        if ($adClientGlobal !== null && $this->kolomKosong($slot->ad_client)) {
            $isi['ad_client'] = $adClientGlobal;
        }

        return $isi;
    }

    /**
     * Null atau string kosong dianggap belum diisi.
     */
    protected function kolomKosong(mixed $nilai): bool
    {
        return trim((string) $nilai) === '';
    }

    // ==========================================
    // PENGATURAN UMUM
    // ==========================================

    public function simpanPengaturan(): void
    {
        $data = $this->validate([
            'iklan_master_aktif' => 'required|in:0,1',
            'iklan_ad_client' => 'nullable|max:150',
            'iklan_label' => 'nullable|max:50',
            'iklan_cache_detik' => 'nullable|integer|min:0|max:3600',
            'iklan_paragraf_min' => 'nullable|integer|min:1|max:50',
            'iklan_tz_pelaporan' => 'required|in:' . implode(',', $this->zonaPelaporanList()),
        ], [
            'iklan_ad_client.max' => 'Ad client maksimal 150 karakter.',
            'iklan_label.max' => 'Label iklan maksimal 50 karakter.',
            'iklan_cache_detik.min' => 'Durasi cache minimal 0 detik.',
            'iklan_paragraf_min.min' => 'Minimal 1 paragraf.',
            'iklan_tz_pelaporan.required' => 'Zona waktu pelaporan wajib dipilih.',
            'iklan_tz_pelaporan.in' => 'Zona waktu pelaporan tidak dikenali.',
        ]);

        PengaturanSitus::simpan('iklan_master_aktif', ($data['iklan_master_aktif'] ?? '1') === '1' ? '1' : '0', IklanService::KELOMPOK);
        PengaturanSitus::simpan('iklan_ad_client', trim((string) ($data['iklan_ad_client'] ?? '')), IklanService::KELOMPOK);
        PengaturanSitus::simpan('iklan_label', trim((string) ($data['iklan_label'] ?? '')) ?: 'Iklan', IklanService::KELOMPOK);
        PengaturanSitus::simpan('iklan_cache_detik', (string) max(0, (int) ($data['iklan_cache_detik'] ?? 60)), IklanService::KELOMPOK);
        PengaturanSitus::simpan('iklan_paragraf_min', (string) max(1, (int) ($data['iklan_paragraf_min'] ?? 3)), IklanService::KELOMPOK);
        PengaturanSitus::simpan(
            IklanStatistik::KEY_ZONA,
            IklanStatistik::zonaSah((string) ($data['iklan_tz_pelaporan'] ?? '')),
            IklanService::KELOMPOK
        );

        app(IklanService::class)->flushCache();

        session()->flash('pesan', 'Pengaturan iklan berhasil disimpan.');
    }

    public function kosongkanCache(): void
    {
        app(IklanService::class)->flushCache();

        session()->flash('pesan', 'Cache iklan dibersihkan. Slot & kandidat iklan dimuat ulang dari database.');
    }

    // ==========================================
    // RENDER
    // ==========================================

    protected function querySlot()
    {
        return IklanSlot::query()
            ->withCount(['iklan as iklan_aktif_count' => fn ($q) => $q->where('status_aktif', true)])
            ->when($this->cari, function ($q) {
                $cari = trim($this->cari);
                $q->where(function ($sub) use ($cari) {
                    $sub->where('kunci', 'like', '%' . $cari . '%')
                        ->orWhere('nama', 'like', '%' . $cari . '%')
                        ->orWhere('kelompok', 'like', '%' . $cari . '%');
                });
            })
            ->when($this->kelompokDipilih !== 'Semua', fn ($q) => $q->where('kelompok', $this->kelompokDipilih))
            ->when($this->statusDipilih === 'aktif', fn ($q) => $q->where('status_aktif', true))
            ->when($this->statusDipilih === 'nonaktif', fn ($q) => $q->where('status_aktif', false))
            ->orderBy('urutan')
            ->orderBy('kelompok')
            ->orderBy('kunci');
    }

    /**
     * Ringkasan impresi/klik per slot dari tabel statistik.
     */
    protected function statistikSlot(): array
    {
        $baris = IklanStatistik::query()
            ->selectRaw('slot_id, sum(impresi) as total_impresi, sum(klik) as total_klik')
            ->groupBy('slot_id')
            ->get();

        $hasil = [];
        foreach ($baris as $row) {
            $hasil[$row->slot_id ?? 'tanpa'] = [
                'impresi' => (int) $row->total_impresi,
                'klik' => (int) $row->total_klik,
            ];
        }

        return $hasil;
    }

    public function render()
    {
        $slotList = $this->querySlot()->get();
        $statistik = $this->statistikSlot();

        $iklanTanpaSlot = Iklan::whereNull('slot_id')->where('status_aktif', true)->count();
        $tanpaSlot = $statistik['tanpa'] ?? ['impresi' => 0, 'klik' => 0];

        return view('livewire.backend.iklan.slot-iklan-kelola', [
            'slotList' => $slotList,
            'statistikSlot' => $statistik,
            'kelompokList' => IklanSlot::KELOMPOK,
            'zonaPelaporanList' => $this->zonaPelaporanList(),
            'formatList' => IklanSlot::FORMAT,
            'totalSlot' => IklanSlot::count(),
            'totalSlotAktif' => IklanSlot::where('status_aktif', true)->count(),
            'iklanTanpaSlot' => $iklanTanpaSlot,
            'statistikTanpaSlot' => $tanpaSlot,
            'totalImpresi' => array_sum(array_column($statistik, 'impresi')),
            'totalKlik' => array_sum(array_column($statistik, 'klik')),
            'masterAktif' => $this->iklan_master_aktif === '1',
            'petaHalaman' => PetaSlotIklan::halaman(),
            'petaKunciTerpetakan' => array_values(array_unique(PetaSlotIklan::kunciTerpetakan())),
            'slotPeta' => PetaSlotIklan::statusSlot(),
        ]);
    }
}
