<?php

namespace App\Livewire\Backend\Berita;

use App\Jobs\ProsesTagAi;
use App\Jobs\ProsesTulisUlangAi;
use App\Models\Content\Berita;
use App\Models\Content\BeritaGaleri;
use App\Models\Content\BeritaSumber;
use App\Models\Content\KategoriBerita;
use App\Models\Content\RiwayatTulisUlangBerita;
use App\Models\Content\TagAiBatch;
use App\Models\Content\TulisUlangAiBatch;
use App\Models\Core\Pengguna;
use App\Services\Berita\PublikasiBerita;
use App\Services\BeritaGeneratorService;
use App\Services\OpenRouterService;
use App\Services\StorageService;
use App\Support\BedaTeks;
use App\Support\PortalData;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Kelola Berita & Publikasi - CMS Admin')]
class BeritaKelola extends Component
{
    use WithFileUploads, WithPagination;

    // View state
    public string $mode = 'tabel'; // 'tabel' atau 'form'

    public string $tampilanMode = 'tabel'; // 'tabel' atau 'grid'

    // Filter & Search
    #[Url(as: 'q')]
    public string $cari = '';

    #[Url(as: 'kat')]
    public string $kategoriDipilih = 'Semua';

    #[Url(as: 'status')]
    public string $statusDipilih = 'Semua';

    #[Url(as: 'unggulan')]
    public string $unggulanDipilih = 'Semua';

    /** Filter asal artikel: Semua, Manual, API, atau UUID sumber tertentu. */
    #[Url(as: 'sumber')]
    public string $sumberDipilih = 'Semua';

    #[Url(as: 'urut')]
    public string $urutkan = 'terbaru'; // terbaru, terlama, terpopuler, judul_asc

    #[Url(as: 'sort_field')]
    public string $sortField = 'dibuat_pada';

    #[Url(as: 'sort_dir')]
    public string $sortDirection = 'desc';

    public int $perPage = 10;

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

    // Checkbox Bulk Selection
    public array $selectedBerita = [];

    public bool $pilihSemua = false;

    // Bulk edit kategori / tanggal / penerbit
    public bool $tampilkanModalBulkEdit = false;

    public bool $bulkEditKategori = false;

    public string $bulkKategoriId = '';

    public bool $bulkEditTanggal = false;

    public string $bulkTanggal = '';

    public bool $bulkEditPenulis = false;

    public ?string $bulkPenulisId = null;

    // Bulk Tulis Ulang AI (antrean latar belakang)
    public const BATAS_AI = 25;

    public bool $tampilkanModalAi = false;

    public string $gayaAi = BeritaGeneratorService::GAYA_BAHASA_BAWAAN;

    public int $aiTotalPilihan = 0;

    public int $aiDilewati = 0;

    public string $aiModel = '';

    public ?string $batchAiId = null;

    public array $infoBatchAi = [];

    public bool $aiSelesaiDiumumkan = false;

    // Bulk Tag AI (antrean latar belakang)
    public const BATAS_TAG_AI = 50;

    public bool $tampilkanModalTagAi = false;

    public int $tagAiTotalPilihan = 0;

    public int $tagAiDilewati = 0;

    public string $tagAiModel = '';

    public ?string $tagBatchId = null;

    public array $infoBatchTagAi = [];

    public bool $tagSelesaiDiumumkan = false;

    // Riwayat permanen Tulis Ulang AI per artikel
    public bool $tampilkanModalRiwayatAi = false;

    public ?string $riwayatBeritaId = null;

    public string $riwayatJudul = '';

    public array $riwayatAi = [];

    // Form fields
    public ?string $beritaId = null;

    public string $judul = '';

    public string $slug = '';

    public string $kategori_id = '';

    public ?string $penulis_id = null;

    public string $ringkasan = '';

    public string $isi_konten = '';

    public string $gambar_utama = '';

    public string $keterangan_gambar = '';

    public string $status_publikasi = 'published';

    public bool $status_unggulan = false;

    public ?string $tanggal_publikasi = null;

    public string $tabEditor = 'editor'; // 'editor' atau 'preview'

    // File upload
    public $uploadGambar = null;

    // Modals
    public bool $tampilkanModal = false; // Backward compatibility

    public bool $tampilkanModalHapus = false;

    public ?string $hapusId = null;

    public ?string $hapusJudul = null;

    public bool $tampilkanModalPratinjau = false;

    public ?Berita $pratinjauBerita = null;

    public bool $tampilkanModalKategori = false;

    public string $kategoriBaruNama = '';

    public string $kategoriBaruWarna = '#4f46e5';

    // Modal Kelola Kategori (edit & hapus)
    public bool $tampilkanModalKelolaKategori = false;

    public ?string $editKategoriId = null;

    public string $editKategoriNama = '';

    public string $editKategoriWarna = '#4f46e5';

    public ?string $hapusKategoriId = null;

    public ?string $hapusKategoriNama = null;

    public int $hapusKategoriJumlah = 0;

    public string $pesanKelolaKategori = '';

    public string $errorKelolaKategori = '';

    protected function rules(): array
    {
        $rules = [
            'judul' => 'required|min:5|max:255',
            'slug' => 'required|max:255',
            'kategori_id' => 'required|exists:media_kategori_berita,id',
            'ringkasan' => 'required|max:500',
            'isi_konten' => 'required|min:10',
            'status_publikasi' => 'required|in:draft,published,archived',
            'penulis_id' => 'nullable|exists:sys_pengguna,id',
            'keterangan_gambar' => 'nullable|max:255',
            'tanggal_publikasi' => 'nullable|date',
        ];

        if (! $this->beritaId && empty($this->gambar_utama)) {
            $rules['uploadGambar'] = 'required|image|mimes:jpg,jpeg,png,webp|max:5120';
        } else {
            $rules['uploadGambar'] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120';
        }

        return $rules;
    }

    protected $messages = [
        'judul.required' => 'Judul artikel berita wajib diisi.',
        'judul.min' => 'Judul minimal 5 karakter.',
        'slug.required' => 'Slug URL wajib diisi.',
        'kategori_id.required' => 'Kategori berita wajib dipilih.',
        'kategori_id.exists' => 'Kategori yang dipilih tidak valid.',
        'ringkasan.required' => 'Ringkasan / sinopsis berita wajib diisi.',
        'ringkasan.max' => 'Ringkasan maksimal 500 karakter.',
        'isi_konten.required' => 'Naskah isi konten berita wajib diisi.',
        'uploadGambar.required' => 'Gambar utama / thumbnail wajib diunggah untuk berita baru.',
        'uploadGambar.image' => 'File harus berupa file gambar.',
        'uploadGambar.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
        'uploadGambar.max' => 'Ukuran gambar maksimal 5 MB.',
    ];

    public function mount(): void
    {
        // Set default penulis jika ada user login
        $this->penulis_id = auth()->id() ?? Pengguna::first()?->id;

        $this->pulihkanBatchAi();
        $this->pulihkanBatchTagAi();
    }

    public function updatedCari(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedKategoriDipilih(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedStatusDipilih(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedUnggulanDipilih(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedSumberDipilih(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedUrutkan(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedJudul(string $value): void
    {
        if (empty($this->beritaId) || empty($this->slug)) {
            $this->slug = Str::slug($value);
        }
    }

    public function generateSlugOtomatis(): void
    {
        $this->slug = Str::slug($this->judul);
    }

    public function setFilterKategori(string $id): void
    {
        $this->kategoriDipilih = $id;
        $this->resetPage();
        $this->resetSelection();
    }

    public function setFilterStatus(string $status): void
    {
        $this->statusDipilih = $status;
        $this->resetPage();
        $this->resetSelection();
    }

    public function setFilterUnggulan(string $val): void
    {
        $this->unggulanDipilih = $val;
        $this->resetPage();
        $this->resetSelection();
    }

    public function resetSemuaFilter(): void
    {
        $this->reset(['cari', 'kategoriDipilih', 'statusDipilih', 'unggulanDipilih', 'sumberDipilih', 'urutkan']);
        $this->resetPage();
        $this->resetSelection();
    }

    // ==========================================
    // SELECTION & BULK ACTIONS
    // ==========================================

    public function updatedPilihSemua(bool $value): void
    {
        if ($value) {
            $this->selectedBerita = $this->getBeritaQuery()->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        } else {
            $this->selectedBerita = [];
        }
    }

    public function resetSelection(): void
    {
        $this->selectedBerita = [];
        $this->pilihSemua = false;
    }

    public function bulkPublish(): void
    {
        if (empty($this->selectedBerita)) {
            return;
        }

        $publikasi = app(PublikasiBerita::class);
        $berhasil = 0;
        $total = count($this->selectedBerita);

        foreach (Berita::whereIn('id', $this->selectedBerita)->get() as $berita) {
            if ($publikasi->terbitkan($berita, BeritaSumber::SUMBER_PUBLIKASI_MANUAL)) {
                $berhasil++;
            }
        }

        $pesan = $berhasil > 0
            ? "{$berhasil} dari {$total} artikel berita berhasil dipublikasikan!"
            : 'Tidak ada artikel yang berubah status (mungkin sudah terbit).';
        session()->flash('pesan', $pesan);
        $this->resetSelection();
    }

    public function bulkDraft(): void
    {
        if (empty($this->selectedBerita)) {
            return;
        }

        // Lewat jalur tunggal agar penanda publikasi ikut dibersihkan dan item
        // penampungan tertaut kembali ke draft (tidak ada artikel "setengah tayang").
        $publikasi = app(PublikasiBerita::class);
        foreach (Berita::whereIn('id', $this->selectedBerita)->get() as $berita) {
            $publikasi->batalkanPublikasi($berita);
        }

        // Update massal lewat query builder tidak memicu observer BeritaTagObserver.
        PortalData::lupaTag();

        session()->flash('pesan', count($this->selectedBerita).' artikel berita diubah menjadi Draf.');
        $this->resetSelection();
    }

    public function bulkArchive(): void
    {
        if (empty($this->selectedBerita)) {
            return;
        }

        Berita::whereIn('id', $this->selectedBerita)->update([
            'status_publikasi' => 'archived',
        ]);

        PortalData::lupaTag();

        session()->flash('pesan', count($this->selectedBerita).' artikel berita diarsipkan.');
        $this->resetSelection();
    }

    public function bulkToggleUnggulan(bool $status): void
    {
        if (empty($this->selectedBerita)) {
            return;
        }

        Berita::whereIn('id', $this->selectedBerita)->update([
            'status_unggulan' => $status,
        ]);

        $label = $status ? 'dijadikan Berita Utama' : 'dihapus dari Berita Utama';
        session()->flash('pesan', count($this->selectedBerita).' artikel '.$label.'!');
        $this->resetSelection();
    }

    public function bulkDelete(): void
    {
        if (empty($this->selectedBerita)) {
            return;
        }

        $count = count($this->selectedBerita);
        $beritas = Berita::whereIn('id', $this->selectedBerita)->with('galeri')->get();
        $storage = app(StorageService::class);

        foreach ($beritas as $b) {
            foreach ($b->galeri as $foto) {
                $storage->hapusFile($foto->path);
            }
            BeritaGaleri::where('berita_id', $b->id)->delete();
            $storage->hapusFile($b->gambar_utama);
            $storage->hapusFile($b->seo_image);
            $b->delete();
        }

        session()->flash('pesan', $count.' artikel berita berhasil dihapus dari sistem!');
        $this->resetSelection();
    }

    // ==========================================
    // BULK EDIT KATEGORI / TANGGAL / PENERBIT
    // ==========================================

    public function bukaModalBulkEdit(): void
    {
        if (empty($this->selectedBerita)) {
            session()->flash('pesan', 'Pilih minimal satu artikel untuk diedit massal.');

            return;
        }

        $this->bulkEditKategori = false;
        $this->bulkKategoriId = '';
        $this->bulkEditTanggal = false;
        $this->bulkTanggal = '';
        $this->bulkEditPenulis = false;
        $this->bulkPenulisId = null;
        $this->tampilkanModalBulkEdit = true;
    }

    public function tutupModalBulkEdit(): void
    {
        $this->tampilkanModalBulkEdit = false;
    }

    public function terapkanBulkEdit(): void
    {
        if (empty($this->selectedBerita)) {
            session()->flash('pesan', 'Tidak ada artikel yang dipilih.');

            return;
        }

        $data = [];

        if ($this->bulkEditKategori) {
            if ($this->bulkKategoriId === '' || ! KategoriBerita::whereKey($this->bulkKategoriId)->exists()) {
                session()->flash('pesan', 'Gagal: pilih kategori yang valid.');

                return;
            }
            $data['kategori_id'] = $this->bulkKategoriId;
        }

        if ($this->bulkEditTanggal) {
            try {
                $tanggal = Carbon::createFromFormat('Y-m-d', $this->bulkTanggal)->startOfDay();
            } catch (\Throwable $e) {
                session()->flash('pesan', 'Gagal: format tanggal publikasi tidak valid.');

                return;
            }
            $data['tanggal_publikasi'] = $tanggal;
        }

        if ($this->bulkEditPenulis) {
            if ($this->bulkPenulisId === null || ! Pengguna::whereKey($this->bulkPenulisId)->exists()) {
                session()->flash('pesan', 'Gagal: pilih penerbit yang valid.');

                return;
            }
            $data['penulis_id'] = $this->bulkPenulisId;
        }

        if ($data === []) {
            session()->flash('pesan', 'Pilih minimal satu kolom yang ingin diubah.');

            return;
        }

        $jumlah = count($this->selectedBerita);
        Berita::whereIn('id', $this->selectedBerita)->update($data);

        $this->tampilkanModalBulkEdit = false;
        session()->flash('pesan', $jumlah.' artikel berhasil diperbarui secara massal.');
        $this->resetSelection();
    }

    /**
     * Tebak kategori seluruh artikel terpilih lewat satu permintaan AI.
     */
    public function bulkKategoriAi(OpenRouterService $openRouter): void
    {
        if (empty($this->selectedBerita)) {
            session()->flash('pesan', 'Pilih minimal satu artikel untuk dikategorikan dengan AI.');

            return;
        }

        $kategori = KategoriBerita::orderBy('nama_kategori')->get(['id', 'nama_kategori']);

        if ($kategori->isEmpty()) {
            session()->flash('pesan', 'Belum ada kategori. Tambahkan kategori terlebih dahulu.');

            return;
        }

        $artikel = Berita::whereIn('id', $this->selectedBerita)->get(['id', 'judul', 'ringkasan']);

        if ($artikel->isEmpty()) {
            session()->flash('pesan', 'Artikel terpilih tidak ditemukan.');

            return;
        }

        $daftar = $artikel->values()->map(fn (Berita $b, int $i) => [
            'nomor' => $i + 1,
            'judul' => mb_substr(trim((string) $b->judul), 0, 200),
            'ringkasan' => mb_substr(trim(strip_tags((string) $b->ringkasan)), 0, 300),
        ])->all();

        $messages = [
            [
                'role' => 'system',
                'content' => 'Anda editor berita daerah yang teliti. Tugas Anda: pilih tepat satu kategori paling sesuai dari daftar kategori yang diberikan untuk setiap artikel. '
                    .'Gunakan nama kategori persis seperti pada daftar, tanpa mengarang kategori baru. '
                    .'Balas HANYA JSON dengan format {"hasil":[{"nomor":1,"kategori":"<nama kategori>"}]} untuk semua nomor artikel.',
            ],
            [
                'role' => 'user',
                'content' => 'Daftar kategori yang tersedia: '.$kategori->pluck('nama_kategori')->implode(', ')
                    ."\n\nDaftar artikel:\n".json_encode($daftar, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ],
        ];

        try {
            $hasil = $openRouter->chatJson($messages, [
                'model' => $openRouter->getModelBerita(),
                'temperature' => 0.2,
                'max_tokens' => 1500,
            ]);
        } catch (\Throwable $e) {
            report($e);
            session()->flash('pesan', 'Gagal menghubungi layanan AI. Periksa koneksi dan API key OpenRouter.');

            return;
        }

        if (! ($hasil['success'] ?? false)) {
            session()->flash('pesan', (string) ($hasil['message'] ?? 'AI gagal menentukan kategori.'));

            return;
        }

        $data = $hasil['data'] ?? [];
        $baris = $data['hasil'] ?? ($data['artikel'] ?? $data);

        if (! is_array($baris)) {
            session()->flash('pesan', 'Balasan AI tidak berisi daftar kategori yang dapat dibaca.');

            return;
        }

        $petaKategori = $kategori->keyBy(fn (KategoriBerita $k) => mb_strtolower(trim((string) $k->nama_kategori)));
        $berhasil = 0;
        $gagal = 0;

        foreach ($baris as $item) {
            if (! is_array($item)) {
                continue;
            }

            $nomor = (int) ($item['nomor'] ?? 0);
            $nama = mb_strtolower(trim((string) ($item['kategori'] ?? '')));
            $target = $artikel->values()->get($nomor - 1);

            if (! $target) {
                continue;
            }

            $cocok = $nama !== ''
                ? ($petaKategori->get($nama)
                    ?? $kategori->first(fn (KategoriBerita $k) => mb_strpos($nama, mb_strtolower(trim((string) $k->nama_kategori))) !== false))
                : null;

            if (! $cocok) {
                $gagal++;

                continue;
            }

            Berita::whereKey($target->id)->update(['kategori_id' => $cocok->id]);
            $berhasil++;
        }

        $gagal += max(0, $artikel->count() - $berhasil - $gagal);

        if ($berhasil === 0) {
            session()->flash('pesan', 'AI tidak menghasilkan kategori yang cocok. Coba lagi atau pilih kategori manual.');
        } else {
            session()->flash('pesan', $berhasil.' artikel diperbarui kategorinya oleh AI'
                .($gagal > 0 ? ', '.$gagal.' artikel tidak dapat dipetakan.' : '.'));
            $this->resetSelection();
        }
    }

    // ==========================================
    // BULK TULIS ULANG AI
    // ==========================================

    public function bukaModalAi(): void
    {
        if ($this->batchAiId !== null) {
            $batch = TulisUlangAiBatch::find($this->batchAiId);

            // Lanjutkan tampilan progres/summary batch yang belum ditutup pengguna.
            if ($batch && ! $this->aiSelesaiDiumumkan) {
                $this->infoBatchAi = $this->ringkasanBatchAi($batch);
                $this->tampilkanModalAi = true;

                return;
            }
        }

        if (empty($this->selectedBerita)) {
            session()->flash('pesan', 'Pilih minimal satu artikel untuk ditulis ulang dengan AI.');

            return;
        }

        $this->batchAiId = null;
        $this->infoBatchAi = [];
        $this->aiSelesaiDiumumkan = false;
        $this->aiDilewati = max(0, count($this->selectedBerita) - self::BATAS_AI);
        $this->aiTotalPilihan = min(count($this->selectedBerita), self::BATAS_AI);
        $this->aiModel = app(OpenRouterService::class)->getModelBerita();
        $this->tampilkanModalAi = true;
    }

    public function mulaiBatchAi(): void
    {
        $ids = array_slice(array_values($this->selectedBerita), 0, self::BATAS_AI);

        if ($ids === []) {
            session()->flash('pesan', 'Pilih minimal satu artikel untuk ditulis ulang dengan AI.');

            return;
        }

        $gaya = array_key_exists($this->gayaAi, BeritaGeneratorService::GAYA_BAHASA)
            ? $this->gayaAi
            : BeritaGeneratorService::GAYA_BAHASA_BAWAAN;
        $model = app(OpenRouterService::class)->getModelBerita();

        $batch = TulisUlangAiBatch::create([
            'pengguna_id' => auth()->id(),
            'gaya_bahasa' => $gaya,
            'model' => $model,
            'status' => TulisUlangAiBatch::STATUS_MENUNGGU,
            'total' => count($ids),
            'berita_ids' => $ids,
            'log' => [],
        ]);

        ProsesTulisUlangAi::dispatch((string) $batch->id);

        $this->batchAiId = (string) $batch->id;
        $this->aiModel = $model;
        $this->aiSelesaiDiumumkan = false;
        $this->infoBatchAi = $this->ringkasanBatchAi($batch->fresh() ?? $batch);

        // Bila antrean memakai driver sync, job sudah selesai pada titik ini.
        $this->cekStatusBatchAi();
    }

    public function cekStatusBatchAi(): void
    {
        if ($this->batchAiId === null) {
            return;
        }

        $batch = TulisUlangAiBatch::find($this->batchAiId);

        if (! $batch) {
            $this->batchAiId = null;
            $this->infoBatchAi = [];

            return;
        }

        // Antisipasi worker mati tanpa sempat menandai gagal.
        if (
            $batch->status === TulisUlangAiBatch::STATUS_MEMPROSES
            && $batch->dimulai_pada
            && $batch->dimulai_pada->lt(now()->subMinutes(20))
        ) {
            $batch->forceFill([
                'status' => TulisUlangAiBatch::STATUS_GAGAL,
                'pesan' => 'Proses tidak lagi aktif. Silakan jalankan ulang Tulis Ulang AI.',
                'selesai_pada' => now(),
            ])->save();
        }

        $this->infoBatchAi = $this->ringkasanBatchAi($batch);

        if ($batch->sudahSelesai() && ! $this->aiSelesaiDiumumkan) {
            $this->aiSelesaiDiumumkan = true;
            $this->gayaAi = (string) $batch->gaya_bahasa;

            if ($batch->berhasil > 0) {
                $this->resetSelection();
            }

            $pesan = match ($batch->status) {
                TulisUlangAiBatch::STATUS_GAGAL => 'Tulis Ulang AI gagal diproses. '.(int) $batch->berhasil.' artikel sempat berhasil.',
                TulisUlangAiBatch::STATUS_DIBATALKAN => 'Antrean Tulis Ulang AI dihentikan. '.(int) $batch->diproses.' artikel telah diproses.',
                default => 'Tulis Ulang AI selesai: '.(int) $batch->berhasil.' berhasil, '.(int) $batch->gagal.' gagal.',
            };

            session()->flash('pesan', $pesan);
        }
    }

    public function hentikanBatchAi(): void
    {
        if ($this->batchAiId === null) {
            return;
        }

        $batch = TulisUlangAiBatch::find($this->batchAiId);

        if (! $batch || $batch->sudahSelesai()) {
            return;
        }

        $batch->forceFill([
            'status' => TulisUlangAiBatch::STATUS_DIBATALKAN,
            'pesan' => 'Dihentikan oleh pengguna. Artikel yang sedang ditulis tetap diselesaikan.',
            'selesai_pada' => now(),
        ])->save();

        $this->aiSelesaiDiumumkan = true;
        $this->infoBatchAi = $this->ringkasanBatchAi($batch);

        if ($batch->berhasil > 0) {
            $this->resetSelection();
        }

        session()->flash(
            'pesan',
            'Antrean Tulis Ulang AI dihentikan. '.(int) $batch->diproses.' artikel telah diproses.'
        );
    }

    public function tutupModalAi(): void
    {
        $this->tampilkanModalAi = false;

        $status = (string) ($this->infoBatchAi['status'] ?? '');
        $berjalan = in_array($status, [
            TulisUlangAiBatch::STATUS_MENUNGGU,
            TulisUlangAiBatch::STATUS_MEMPROSES,
        ], true);

        // Batch yang masih berjalan tetap dipantau lewat banner dan bisa dibuka lagi.
        if (! $berjalan) {
            $this->batchAiId = null;
            $this->infoBatchAi = [];
            $this->aiSelesaiDiumumkan = false;
        }

        $this->aiTotalPilihan = 0;
        $this->aiDilewati = 0;
    }

    protected function pulihkanBatchAi(): void
    {
        $penggunaId = auth()->id();

        if (! $penggunaId) {
            return;
        }

        $batch = TulisUlangAiBatch::query()
            ->where('pengguna_id', $penggunaId)
            ->whereIn('status', [TulisUlangAiBatch::STATUS_MENUNGGU, TulisUlangAiBatch::STATUS_MEMPROSES])
            ->where('dibuat_pada', '>=', now()->subHours(2))
            ->latest('dibuat_pada')
            ->first();

        if (! $batch) {
            return;
        }

        $this->batchAiId = (string) $batch->id;
        $this->infoBatchAi = $this->ringkasanBatchAi($batch);
        $this->gayaAi = (string) $batch->gaya_bahasa;
        $this->aiModel = (string) ($batch->model ?? '');
    }

    // ==========================================
    // BULK TAG AI (ANTREAN LATAR BELAKANG)
    // ==========================================

    public function bukaModalTagAi(): void
    {
        if ($this->tagBatchId !== null) {
            $batch = TagAiBatch::find($this->tagBatchId);

            if ($batch && ! $this->tagSelesaiDiumumkan) {
                $this->infoBatchTagAi = $this->ringkasanBatchTagAi($batch);
                $this->tampilkanModalTagAi = true;

                return;
            }
        }

        if (empty($this->selectedBerita)) {
            session()->flash('pesan', 'Pilih minimal satu artikel untuk diberi tag AI.');

            return;
        }

        $this->tagBatchId = null;
        $this->infoBatchTagAi = [];
        $this->tagSelesaiDiumumkan = false;
        $this->tagAiDilewati = max(0, count($this->selectedBerita) - self::BATAS_TAG_AI);
        $this->tagAiTotalPilihan = min(count($this->selectedBerita), self::BATAS_TAG_AI);
        $this->tagAiModel = app(OpenRouterService::class)->getModelBerita();
        $this->tampilkanModalTagAi = true;
    }

    public function mulaiBatchTagAi(): void
    {
        $ids = array_slice(array_values($this->selectedBerita), 0, self::BATAS_TAG_AI);

        if ($ids === []) {
            session()->flash('pesan', 'Pilih minimal satu artikel untuk diberi tag AI.');

            return;
        }

        $model = app(OpenRouterService::class)->getModelBerita();

        $batch = TagAiBatch::create([
            'pengguna_id' => auth()->id(),
            'model' => $model,
            'status' => TagAiBatch::STATUS_MENUNGGU,
            'total' => count($ids),
            'berita_ids' => $ids,
            'log' => [],
        ]);

        ProsesTagAi::dispatch((string) $batch->id);

        $this->tagBatchId = (string) $batch->id;
        $this->tagAiModel = $model;
        $this->tagSelesaiDiumumkan = false;
        $this->infoBatchTagAi = $this->ringkasanBatchTagAi($batch->fresh() ?? $batch);

        $this->cekStatusBatchTagAi();
    }

    public function cekStatusBatchTagAi(): void
    {
        if ($this->tagBatchId === null) {
            return;
        }

        $batch = TagAiBatch::find($this->tagBatchId);

        if (! $batch) {
            $this->tagBatchId = null;
            $this->infoBatchTagAi = [];

            return;
        }

        if (
            $batch->status === TagAiBatch::STATUS_MEMPROSES
            && $batch->dimulai_pada
            && $batch->dimulai_pada->lt(now()->subMinutes(30))
        ) {
            $batch->forceFill([
                'status' => TagAiBatch::STATUS_GAGAL,
                'pesan' => 'Proses tidak lagi aktif. Silakan jalankan ulang Tag AI.',
                'selesai_pada' => now(),
            ])->save();
        }

        $this->infoBatchTagAi = $this->ringkasanBatchTagAi($batch);

        if ($batch->sudahSelesai() && ! $this->tagSelesaiDiumumkan) {
            $this->tagSelesaiDiumumkan = true;

            if ($batch->berhasil > 0) {
                $this->resetSelection();
            }

            $pesan = match ($batch->status) {
                TagAiBatch::STATUS_GAGAL => 'Tag AI gagal diproses. '.(int) $batch->berhasil.' artikel sempat berhasil.',
                TagAiBatch::STATUS_DIBATALKAN => 'Antrean Tag AI dihentikan. '.(int) $batch->diproses.' artikel telah diproses.',
                default => 'Tag AI selesai: '.(int) $batch->berhasil.' berhasil, '.(int) $batch->gagal.' gagal.',
            };

            session()->flash('pesan', $pesan);
        }
    }

    public function hentikanBatchTagAi(): void
    {
        if ($this->tagBatchId === null) {
            return;
        }

        $batch = TagAiBatch::find($this->tagBatchId);

        if (! $batch || $batch->sudahSelesai()) {
            return;
        }

        $batch->forceFill([
            'status' => TagAiBatch::STATUS_DIBATALKAN,
            'selesai_pada' => now(),
        ])->save();

        $this->infoBatchTagAi = $this->ringkasanBatchTagAi($batch);

        session()->flash(
            'pesan',
            'Antrean Tag AI dihentikan. '.(int) $batch->diproses.' artikel telah diproses.'
        );
    }

    public function tutupModalTagAi(): void
    {
        $this->tampilkanModalTagAi = false;

        $status = (string) ($this->infoBatchTagAi['status'] ?? '');
        $berjalan = in_array($status, [
            TagAiBatch::STATUS_MENUNGGU,
            TagAiBatch::STATUS_MEMPROSES,
        ], true);

        if (! $berjalan) {
            $this->tagBatchId = null;
            $this->infoBatchTagAi = [];
            $this->tagSelesaiDiumumkan = false;
        }

        $this->tagAiTotalPilihan = 0;
        $this->tagAiDilewati = 0;
    }

    protected function pulihkanBatchTagAi(): void
    {
        $penggunaId = auth()->id();

        if (! $penggunaId) {
            return;
        }

        $batch = TagAiBatch::query()
            ->where('pengguna_id', $penggunaId)
            ->whereIn('status', [TagAiBatch::STATUS_MENUNGGU, TagAiBatch::STATUS_MEMPROSES])
            ->where('dibuat_pada', '>=', now()->subHours(2))
            ->latest('dibuat_pada')
            ->first();

        if (! $batch) {
            return;
        }

        $this->tagBatchId = (string) $batch->id;
        $this->infoBatchTagAi = $this->ringkasanBatchTagAi($batch);
        $this->tagAiModel = (string) ($batch->model ?? '');
    }

    protected function ringkasanBatchTagAi(TagAiBatch $batch): array
    {
        return [
            'id' => (string) $batch->id,
            'status' => (string) $batch->status,
            'status_label' => (string) $batch->status_label,
            'model' => (string) ($batch->model ?? ''),
            'total' => (int) $batch->total,
            'diproses' => (int) $batch->diproses,
            'berhasil' => (int) $batch->berhasil,
            'gagal' => (int) $batch->gagal,
            'log' => is_array($batch->log) ? $batch->log : [],
            'pesan' => (string) ($batch->pesan ?? ''),
            'dibuat_pada' => optional($batch->dibuat_pada)->translatedFormat('d M Y H:i') ?? '',
            'selesai_pada' => optional($batch->selesai_pada)->translatedFormat('d M Y H:i') ?? '',
        ];
    }

    // ==========================================
    // RIWAYAT TULIS ULANG AI PER ARTIKEL
    // ==========================================

    public function bukaRiwayatAi(string $id): void
    {
        $berita = Berita::find($id);

        if (! $berita) {
            session()->flash('pesan', 'Artikel tidak ditemukan.');

            return;
        }

        $this->riwayatBeritaId = (string) $berita->id;
        $this->riwayatJudul = (string) $berita->judul;
        $this->muatRiwayatAi();
        $this->tampilkanModalRiwayatAi = true;
    }

    public function tutupRiwayatAi(): void
    {
        $this->tampilkanModalRiwayatAi = false;
        $this->riwayatBeritaId = null;
        $this->riwayatJudul = '';
        $this->riwayatAi = [];
    }

    protected function muatRiwayatAi(): void
    {
        if ($this->riwayatBeritaId === null) {
            $this->riwayatAi = [];

            return;
        }

        $this->riwayatAi = RiwayatTulisUlangBerita::query()
            ->where('berita_id', $this->riwayatBeritaId)
            ->orderByDesc('dibuat_pada')
            ->limit(50)
            ->get()
            ->map(function (RiwayatTulisUlangBerita $riwayat): array {
                $sebelum = is_array($riwayat->sebelum) ? $riwayat->sebelum : null;
                $sesudah = is_array($riwayat->sesudah) ? $riwayat->sesudah : null;
                $adaBeda = $sebelum !== null && $sesudah !== null;

                return [
                    'id' => (string) $riwayat->id,
                    'status' => (string) $riwayat->status,
                    'pesan' => (string) ($riwayat->pesan ?? ''),
                    'durasi' => (int) $riwayat->durasi,
                    'model' => (string) ($riwayat->model ?? ''),
                    'sumber' => $riwayat->sumber ?: ($riwayat->batch_id ? 'Bulk AI Writer' : 'Halaman edit'),
                    'gaya_label' => $riwayat->gaya_bahasa
                        ? (BeritaGeneratorService::GAYA_BAHASA[$riwayat->gaya_bahasa]['label'] ?? '-')
                        : '-',
                    'waktu' => optional($riwayat->dibuat_pada)->translatedFormat('d M Y H:i') ?? '',
                    'judul_baru' => (string) ($sesudah['judul'] ?? ($sebelum['judul'] ?? '')),
                    'banding' => $adaBeda ? [
                        'judul' => BedaTeks::kata($sebelum['judul'] ?? '', $sesudah['judul'] ?? ''),
                        'isi' => BedaTeks::paragraf($sebelum['isi_konten'] ?? '', $sesudah['isi_konten'] ?? ''),
                    ] : null,
                ];
            })
            ->all();
    }

    protected function ringkasanBatchAi(TulisUlangAiBatch $batch): array
    {
        return [
            'id' => (string) $batch->id,
            'status' => (string) $batch->status,
            'status_label' => (string) $batch->status_label,
            'gaya_bahasa' => (string) $batch->gaya_bahasa,
            'gaya_label' => BeritaGeneratorService::GAYA_BAHASA[$batch->gaya_bahasa]['label'] ?? '-',
            'model' => (string) ($batch->model ?? ''),
            'total' => (int) $batch->total,
            'diproses' => (int) $batch->diproses,
            'berhasil' => (int) $batch->berhasil,
            'gagal' => (int) $batch->gagal,
            'log' => is_array($batch->log) ? $batch->log : [],
            'pesan' => (string) ($batch->pesan ?? ''),
            'dibuat_pada' => optional($batch->dibuat_pada)->translatedFormat('d M Y H:i') ?? '',
            'selesai_pada' => optional($batch->selesai_pada)->translatedFormat('d M Y H:i') ?? '',
        ];
    }

    // ==========================================
    // FORM CRUD OPERATIONS
    // ==========================================

    public function bukaFormTambah(): void
    {
        $this->redirect(route('admin.berita.tambah'), navigate: true);
    }

    public function bukaModalTambah(): void
    {
        $this->bukaFormTambah();
    }

    public function bukaFormEdit(string $id): void
    {
        $this->redirect(route('admin.berita.edit', $id), navigate: true);
    }

    public function bukaModalEdit(string $id): void
    {
        $this->bukaFormEdit($id);
    }

    public function kembaliKeTabel(): void
    {
        $this->mode = 'tabel';
        $this->tampilkanModal = false;
        $this->reset([
            'beritaId', 'judul', 'slug', 'ringkasan', 'isi_konten',
            'gambar_utama', 'keterangan_gambar', 'uploadGambar',
        ]);
        $this->resetErrorBag();
    }

    public function simpan(): void
    {
        $this->validate();

        /** @var StorageService $storage */
        $storage = app(StorageService::class);

        $penulisId = $this->penulis_id ?: (auth()->id() ?? Pengguna::first()?->id ?? Berita::first()?->penulis_id);

        // Upload gambar baru ke MinIO jika ada
        $pathGambar = $this->gambar_utama;
        if ($this->uploadGambar) {
            // Hapus gambar lama jika ada dan bukan URL eksternal
            if ($this->beritaId && ! empty($this->gambar_utama)) {
                $storage->hapusFile($this->gambar_utama);
            }
            $pathGambar = $storage->uploadGambar($this->uploadGambar, 'berita');
        }

        // Generate slug unik jika duplikat
        $finalSlug = Str::slug($this->slug ?: $this->judul);
        $slugCount = Berita::where('slug', $finalSlug)
            ->when($this->beritaId, fn ($q) => $q->where('id', '!=', $this->beritaId))
            ->count();

        if ($slugCount > 0) {
            $finalSlug .= '-'.rand(100, 999);
        }

        $tanggalPublikasi = $this->tanggal_publikasi
            ? Carbon::parse($this->tanggal_publikasi)
            : ($this->status_publikasi === 'published' ? now() : null);

        $inginTerbit = $this->status_publikasi === 'published';

        $data = [
            'judul' => $this->judul,
            'slug' => $finalSlug,
            'kategori_id' => $this->kategori_id,
            'penulis_id' => $penulisId,
            'ringkasan' => $this->ringkasan,
            'isi_konten' => $this->isi_konten,
            'gambar_utama' => $pathGambar,
            'keterangan_gambar' => $this->keterangan_gambar ?: null,
            'status_unggulan' => $this->status_unggulan,
            'tanggal_publikasi' => $tanggalPublikasi,
        ];

        $sebelumnyaTerbit = false;
        $beritaObjek = null;

        if ($this->beritaId) {
            $berita = Berita::findOrFail($this->beritaId);
            $sebelumnyaTerbit = $berita->status_publikasi === 'published';
            $berita->update($data);
            $beritaObjek = $berita;
            session()->flash('pesan', 'Berita "'.Str::limit($this->judul, 40).'" berhasil diperbarui!');
        } else {
            $data['id'] = (string) Str::uuid();
            $data['jumlah_dilihat'] = 0;
            $data['status_publikasi'] = 'draft';
            $beritaObjek = Berita::create($data);
            session()->flash('pesan', 'Berita baru "'.Str::limit($this->judul, 40).'" berhasil diterbitkan!');
        }

        if ($inginTerbit) {
            app(PublikasiBerita::class)->terbitkan($beritaObjek, BeritaSumber::SUMBER_PUBLIKASI_MANUAL);
        } elseif ($sebelumnyaTerbit) {
            app(PublikasiBerita::class)->batalkanPublikasi($beritaObjek);
        }

        $this->kembaliKeTabel();
    }

    public function simpanDraft(): void
    {
        $this->status_publikasi = 'draft';
        $this->simpan();
    }

    // ==========================================

    public function toggleUnggulan(string $id): void
    {
        $berita = Berita::findOrFail($id);
        $berita->status_unggulan = ! $berita->status_unggulan;
        $berita->save();

        $pesan = $berita->status_unggulan ? 'dijadikan Berita Utama (Headline)!' : 'dilepas dari Berita Utama.';
        session()->flash('pesan', 'Status Berita "'.Str::limit($berita->judul, 30).'" '.$pesan);
    }

    public function updateFieldInline(string $id, string $field, $value): void
    {
        $berita = Berita::findOrFail($id);
        $terbitkanSekarang = false;

        if (! in_array($field, ['judul', 'ringkasan', 'kategori_id', 'status_publikasi', 'jumlah_dilihat', 'status_unggulan', 'tanggal_publikasi', 'penulis_id'])) {
            return;
        }

        if ($field === 'judul') {
            $value = trim((string) $value);
            if (strlen($value) < 5) {
                session()->flash('pesan', 'Gagal: Judul artikel minimal harus 5 karakter.');

                return;
            }
            $berita->judul = $value;
            // Update slug jika berita belum pernah diubah manual
            $berita->slug = Str::slug($value);
        } elseif ($field === 'ringkasan') {
            $berita->ringkasan = trim((string) $value);
        } elseif ($field === 'kategori_id') {
            if (KategoriBerita::where('id', $value)->exists()) {
                $berita->kategori_id = $value;
            }
        } elseif ($field === 'status_publikasi') {
            if (in_array($value, ['published', 'draft', 'archived'])) {
                if ($value === 'published') {
                    // Transisi ke terbit ditangani PublikasiBerita setelah simpan.
                    $terbitkanSekarang = true;
                } else {
                    $berita->status_publikasi = $value;
                }
            }
        } elseif ($field === 'jumlah_dilihat') {
            $berita->jumlah_dilihat = max(0, (int) $value);
        } elseif ($field === 'tanggal_publikasi') {
            $nilai = trim((string) $value);

            if ($nilai === '') {
                $berita->tanggal_publikasi = null;
            } else {
                try {
                    $tanggalBaru = Carbon::createFromFormat('Y-m-d', $nilai);
                } catch (\Throwable $e) {
                    session()->flash('pesan', 'Gagal: format tanggal publikasi tidak valid.');

                    return;
                }

                if ($berita->tanggal_publikasi) {
                    $tanggalBaru->setTimeFrom($berita->tanggal_publikasi);
                } else {
                    $tanggalBaru->setTime(now()->hour, now()->minute, 0);
                }

                $berita->tanggal_publikasi = $tanggalBaru;
            }
        } elseif ($field === 'penulis_id') {
            if (Pengguna::whereKey($value)->exists()) {
                $berita->penulis_id = $value;
            }
        }

        $berita->save();

        if ($terbitkanSekarang) {
            app(PublikasiBerita::class)->terbitkan($berita, BeritaSumber::SUMBER_PUBLIKASI_MANUAL);
        }

        $labelField = match ($field) {
            'tanggal_publikasi' => 'Tanggal Publikasi',
            'penulis_id' => 'Penerbit',
            default => ucwords(str_replace('_', ' ', $field)),
        };

        session()->flash('pesan', 'Berhasil memperbarui '.$labelField.' untuk berita "'.Str::limit($berita->judul, 30).'"');
    }

    public function toggleStatus(string $id): void
    {
        $berita = Berita::findOrFail($id);
        $nextStatus = match ($berita->status_publikasi) {
            'published' => 'draft',
            'draft' => 'published',
            'archived' => 'published',
            default => 'published',
        };

        if ($nextStatus === 'published') {
            app(PublikasiBerita::class)->terbitkan($berita, BeritaSumber::SUMBER_PUBLIKASI_MANUAL);
        } else {
            app(PublikasiBerita::class)->batalkanPublikasi($berita);

            if ($berita->status_publikasi !== $nextStatus) {
                $berita->forceFill(['status_publikasi' => $nextStatus])->save();
            }
        }

        session()->flash('pesan', 'Status berita diubah menjadi: '.strtoupper($nextStatus));
    }

    public function duplikatBerita(string $id): void
    {
        $sumber = Berita::findOrFail($id);

        $duplikat = $sumber->replicate();
        $duplikat->id = (string) Str::uuid();
        $duplikat->judul = '[Salinan] '.$sumber->judul;
        $duplikat->slug = Str::slug($duplikat->judul).'-'.rand(100, 999);
        $duplikat->status_publikasi = 'draft';
        $duplikat->status_unggulan = false;
        $duplikat->jumlah_dilihat = 0;
        $duplikat->tanggal_publikasi = null;
        $duplikat->save();

        session()->flash('pesan', 'Berita berhasil diduplikasi sebagai draf baru.');
    }

    public function konfirmasiHapus(string $id): void
    {
        $berita = Berita::findOrFail($id);
        $this->hapusId = $berita->id;
        $this->hapusJudul = $berita->judul;
        $this->tampilkanModalHapus = true;
    }

    public function batalHapus(): void
    {
        $this->hapusId = null;
        $this->hapusJudul = null;
        $this->tampilkanModalHapus = false;
    }

    public function prosesHapus(): void
    {
        if ($this->hapusId) {
            $this->hapus($this->hapusId);
            $this->batalHapus();
        }
    }

    public function hapus(string $id): void
    {
        $berita = Berita::with('galeri')->findOrFail($id);
        $judul = $berita->judul;

        // Hapus gambar utama, SEO, & seluruh foto galeri dari MinIO
        $storage = app(StorageService::class);

        foreach ($berita->galeri as $foto) {
            $storage->hapusFile($foto->path);
        }
        BeritaGaleri::where('berita_id', $berita->id)->delete();
        $storage->hapusFile($berita->gambar_utama);
        $storage->hapusFile($berita->seo_image);

        $berita->delete();
        session()->flash('pesan', 'Berita "'.Str::limit($judul, 35).'" berhasil dihapus dari sistem.');
        $this->resetSelection();
    }

    // Modal Live Preview
    public function bukaModalPratinjau(string $id): void
    {
        $this->pratinjauBerita = Berita::with('kategori', 'penulis')->findOrFail($id);
        $this->tampilkanModalPratinjau = true;
    }

    public function tutupModalPratinjau(): void
    {
        $this->pratinjauBerita = null;
        $this->tampilkanModalPratinjau = false;
    }

    // Modal Tambah Kategori Cepat
    public function bukaModalTambahKategori(): void
    {
        $this->tampilkanModalKelolaKategori = false;
        $this->reset(['editKategoriId', 'hapusKategoriId', 'hapusKategoriNama', 'hapusKategoriJumlah', 'pesanKelolaKategori', 'errorKelolaKategori']);
        $this->kategoriBaruNama = '';
        $this->kategoriBaruWarna = '#4f46e5';
        $this->tampilkanModalKategori = true;
        $this->resetErrorBag(['kategoriBaruNama']);
    }

    public function tutupModalTambahKategori(): void
    {
        $this->tampilkanModalKategori = false;
    }

    public function simpanKategoriBaru(): void
    {
        $this->validate([
            'kategoriBaruNama' => 'required|min:3|max:100|unique:media_kategori_berita,nama_kategori',
            'kategoriBaruWarna' => 'required|regex:/^#[a-fA-F0-9]{6}$/',
        ], [
            'kategoriBaruNama.required' => 'Nama kategori wajib diisi.',
            'kategoriBaruNama.unique' => 'Nama kategori sudah ada.',
            'kategoriBaruWarna.regex' => 'Format kode warna harus heksadesimal (contoh: #4f46e5).',
        ]);

        $kategori = KategoriBerita::create([
            'id' => (string) Str::uuid(),
            'nama_kategori' => trim($this->kategoriBaruNama),
            'slug' => Str::slug($this->kategoriBaruNama),
            'kode_warna_hex' => $this->kategoriBaruWarna ?: '#4f46e5',
        ]);

        $this->kategori_id = $kategori->id;
        $this->tutupModalTambahKategori();
        session()->flash('pesan', 'Kategori "'.$kategori->nama_kategori.'" berhasil ditambahkan!');
    }

    // Modal Kelola Kategori (edit & hapus)
    public function bukaModalKelolaKategori(): void
    {
        $this->reset([
            'editKategoriId', 'hapusKategoriId', 'hapusKategoriNama',
            'hapusKategoriJumlah', 'pesanKelolaKategori', 'errorKelolaKategori',
        ]);
        $this->resetValidation(['editKategoriNama', 'editKategoriWarna']);
        $this->tampilkanModalKelolaKategori = true;
    }

    public function tutupModalKelolaKategori(): void
    {
        $this->tampilkanModalKelolaKategori = false;
        $this->reset([
            'editKategoriId', 'hapusKategoriId', 'hapusKategoriNama',
            'hapusKategoriJumlah', 'pesanKelolaKategori', 'errorKelolaKategori',
        ]);
    }

    public function mulaiEditKategori(string $id): void
    {
        $kategori = KategoriBerita::find($id);
        if (! $kategori) {
            $this->errorKelolaKategori = 'Kategori tidak ditemukan.';

            return;
        }

        $this->editKategoriId = $kategori->id;
        $this->editKategoriNama = $kategori->nama_kategori;
        $this->editKategoriWarna = $kategori->kode_warna_hex ?: '#4f46e5';
        $this->hapusKategoriId = null;
        $this->hapusKategoriNama = null;
        $this->hapusKategoriJumlah = 0;
        $this->pesanKelolaKategori = '';
        $this->errorKelolaKategori = '';
        $this->resetValidation(['editKategoriNama', 'editKategoriWarna']);
    }

    public function batalEditKategori(): void
    {
        $this->editKategoriId = null;
        $this->resetValidation(['editKategoriNama', 'editKategoriWarna']);
    }

    public function simpanEditKategori(): void
    {
        if (! $this->editKategoriId) {
            return;
        }

        $this->pesanKelolaKategori = '';
        $this->errorKelolaKategori = '';

        $this->validate([
            'editKategoriNama' => 'required|min:3|max:100|unique:media_kategori_berita,nama_kategori,'.$this->editKategoriId,
            'editKategoriWarna' => 'required|regex:/^#[a-fA-F0-9]{6}$/',
        ], [
            'editKategoriNama.required' => 'Nama kategori wajib diisi.',
            'editKategoriNama.min' => 'Nama kategori minimal 3 karakter.',
            'editKategoriNama.unique' => 'Nama kategori sudah ada.',
            'editKategoriWarna.regex' => 'Format kode warna harus heksadesimal (contoh: #4f46e5).',
        ]);

        $kategori = KategoriBerita::find($this->editKategoriId);
        if (! $kategori) {
            $this->batalEditKategori();
            $this->errorKelolaKategori = 'Kategori tidak ditemukan.';

            return;
        }

        $nama = trim($this->editKategoriNama);

        $kategori->update([
            'nama_kategori' => $nama,
            'kode_warna_hex' => $this->editKategoriWarna,
        ]);

        $this->editKategoriId = null;
        $this->pesanKelolaKategori = 'Kategori "'.$nama.'" berhasil diperbarui.';
    }

    public function konfirmasiHapusKategori(string $id): void
    {
        $kategori = KategoriBerita::withCount('berita')->find($id);
        if (! $kategori) {
            $this->errorKelolaKategori = 'Kategori tidak ditemukan.';

            return;
        }

        $this->hapusKategoriId = $kategori->id;
        $this->hapusKategoriNama = $kategori->nama_kategori;
        $this->hapusKategoriJumlah = (int) $kategori->berita_count;
        $this->editKategoriId = null;
        $this->pesanKelolaKategori = '';
        $this->errorKelolaKategori = '';
    }

    public function batalHapusKategori(): void
    {
        $this->hapusKategoriId = null;
        $this->hapusKategoriNama = null;
        $this->hapusKategoriJumlah = 0;
        $this->errorKelolaKategori = '';
    }

    public function hapusKategori(): void
    {
        if (! $this->hapusKategoriId) {
            return;
        }

        $kategori = KategoriBerita::withCount('berita')->find($this->hapusKategoriId);
        if (! $kategori) {
            $this->batalHapusKategori();
            $this->errorKelolaKategori = 'Kategori tidak ditemukan.';

            return;
        }

        if ($kategori->berita_count > 0) {
            $this->hapusKategoriJumlah = (int) $kategori->berita_count;
            $this->errorKelolaKategori = 'Tidak dapat menghapus kategori "'.$kategori->nama_kategori.'" karena masih terhubung dengan '.$kategori->berita_count.' artikel berita. Pindahkan artikelnya terlebih dahulu.';

            return;
        }

        $nama = $kategori->nama_kategori;
        $id = $kategori->id;
        $kategori->delete();

        if ($this->kategoriDipilih === $id) {
            $this->kategoriDipilih = 'Semua';
            $this->resetPage();
            $this->resetSelection();
        }

        $this->hapusKategoriId = null;
        $this->hapusKategoriNama = null;
        $this->hapusKategoriJumlah = 0;
        $this->pesanKelolaKategori = 'Kategori "'.$nama.'" berhasil dihapus.';
    }

    // ==========================================
    // QUERY BUILDER & RENDER
    // ==========================================

    protected function getBeritaQuery()
    {
        $query = Berita::with('kategori', 'penulis', 'sumberIntegrasi')
            ->when($this->kategoriDipilih !== 'Semua', fn ($q) => $q->where('kategori_id', $this->kategoriDipilih))
            ->when($this->statusDipilih !== 'Semua', fn ($q) => $q->where('status_publikasi', $this->statusDipilih))
            ->when($this->unggulanDipilih !== 'Semua', fn ($q) => $q->where('status_unggulan', (bool) $this->unggulanDipilih))
            ->when($this->sumberDipilih === 'Manual', fn ($q) => $q->whereNull('berita_sumber_id'))
            ->when($this->sumberDipilih === 'API', fn ($q) => $q->whereNotNull('berita_sumber_id'))
            ->when(
                ! in_array($this->sumberDipilih, ['Semua', 'Manual', 'API'], true),
                fn ($q) => $q->where('berita_sumber_id', $this->sumberDipilih)
            )
            ->when($this->cari, function ($q) {
                $term = '%'.trim($this->cari).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('judul', 'like', $term)
                        ->orWhere('ringkasan', 'like', $term)
                        ->orWhere('isi_konten', 'like', $term);
                });
            });

        // Apply sorting based on sortField if specified
        $direction = strtolower($this->sortDirection) === 'asc' ? 'asc' : 'desc';

        if (in_array($this->sortField, ['judul', 'dibuat_pada', 'tanggal_publikasi', 'jumlah_dilihat', 'status_publikasi'])) {
            return $query->orderBy($this->sortField, $direction);
        }

        return match ($this->urutkan) {
            'terlama' => $query->orderBy('dibuat_pada', 'asc'),
            'terpopuler' => $query->orderBy('jumlah_dilihat', 'desc'),
            'judul_asc' => $query->orderBy('judul', 'asc'),
            default => $query->orderBy('dibuat_pada', 'desc'),
        };
    }

    public function render()
    {
        $kategoriList = KategoriBerita::withCount('berita')->orderBy('nama_kategori')->get();
        $penulisList = Pengguna::where('status_aktif', true)->orderBy('nama_lengkap')->get();
        $sumberList = BeritaSumber::query()->orderBy('nama')->get(['id', 'nama']);

        $beritaList = $this->getBeritaQuery()->paginate($this->perPage);

        $totalBerita = Berita::count();
        $totalPublished = Berita::where('status_publikasi', 'published')->count();
        $totalDraft = Berita::where('status_publikasi', 'draft')->count();
        $totalArchived = Berita::where('status_publikasi', 'archived')->count();
        $totalUnggulan = Berita::where('status_unggulan', true)->count();
        $totalViews = (int) Berita::sum('jumlah_dilihat');
        $rataRataViews = $totalBerita > 0 ? round($totalViews / $totalBerita) : 0;

        return view('livewire.backend.berita.berita-kelola', [
            'kategoriList' => $kategoriList,
            'penulisList' => $penulisList,
            'sumberList' => $sumberList,
            'beritaList' => $beritaList,
            'totalBerita' => $totalBerita,
            'totalPublished' => $totalPublished,
            'totalDraft' => $totalDraft,
            'totalArchived' => $totalArchived,
            'totalUnggulan' => $totalUnggulan,
            'totalViews' => $totalViews,
            'rataRataViews' => $rataRataViews,
            'gayaBahasaList' => BeritaGeneratorService::GAYA_BAHASA,
        ]);
    }
}
