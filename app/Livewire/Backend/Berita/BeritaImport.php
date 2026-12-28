<?php

namespace App\Livewire\Backend\Berita;

use App\Jobs\ProsesImportBerita;
use App\Models\Content\ImporBeritaBatch;
use App\Models\Content\KategoriBerita;
use App\Services\BeritaImportService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;
use Throwable;

#[Layout('components.layouts.admin')]
#[Title('Import Berita dari Excel - CMS Admin')]
class BeritaImport extends Component
{
    use WithFileUploads;

    /** Ambang batas baris: di atas nilai ini import diproses lewat antrean. */
    public const BATAS_ANTREAN = 50;

    /** Berkas Excel/CSV yang diunggah (berkas sementara Livewire). */
    public $berkas = null;

    /** Lokasi salinan durable berkas unggahan (disk aplikasi). */
    public ?string $pathBerkas = null;

    public ?string $namaBerkas = null;

    public ?string $diskBerkas = null;

    public ?int $ukuranBerkas = null;

    public string $kategoriId = '';

    public string $statusPublikasi = 'published';

    public bool $sudahPratinjau = false;

    /** @var array<string,mixed> */
    public array $pratinjau = [];

    /** @var array<string,mixed> */
    public array $hasil = [];

    public bool $sedangMemproses = false;

    public ?string $galat = null;

    /** ID batch saat import besar diproses di latar belakang. */
    public ?string $batchId = null;

    /** @var array<string,mixed> Ringkasan status batch untuk panel polling. */
    public array $infoBatch = [];

    /**
     * Berkas tidak divalidasi lewat rule "file"/"max" karena Livewire akan
     * memanggil file_size pada berkas sementara. Di produksi berkas sementara
     * bisa hilang saat container restart / berpindah instance sehingga memicu
     * error 500. Validasi ukuran/format dilakukan sekali saat unggahan masuk,
     * lalu pemeriksaan keberadaan dilakukan pada salinan durable.
     */
    protected function rules(): array
    {
        return [
            'kategoriId' => 'required|exists:media_kategori_berita,id',
            'statusPublikasi' => 'required|in:draft,published',
        ];
    }

    protected $messages = [
        'kategoriId.required' => 'Kategori berita wajib dipilih.',
        'kategoriId.exists' => 'Kategori yang dipilih tidak valid.',
        'statusPublikasi.required' => 'Status publikasi wajib dipilih.',
        'statusPublikasi.in' => 'Status publikasi harus Draf atau Terbit.',
    ];

    public function mount(): void
    {
        set_time_limit(120);

        $this->kategoriId = (string) (
            KategoriBerita::query()->whereRaw('LOWER(nama_kategori) = ?', ['jabar news'])->value('id')
            ?? KategoriBerita::query()->orderBy('nama_kategori')->value('id')
            ?? ''
        );

        $this->pulihkanBatchBerjalan();
    }

    /**
     * Saat halaman dibuka ulang, tampilkan lagi batch antrean yang belum selesai.
     */
    private function pulihkanBatchBerjalan(): void
    {
        $penggunaId = auth()->id();

        if (!$penggunaId) {
            return;
        }

        $batch = ImporBeritaBatch::query()
            ->where('pengguna_id', $penggunaId)
            ->whereIn('status', [ImporBeritaBatch::STATUS_MENUNGGU, ImporBeritaBatch::STATUS_MEMPROSES])
            ->where('dibuat_pada', '>=', now()->subHours(2))
            ->latest('dibuat_pada')
            ->first();

        if ($batch) {
            $this->batchId = (string) $batch->id;
            $this->infoBatch = $this->ringkasanBatch($batch);
        }
    }

    public function updatedBerkas(): void
    {
        $this->reset(['pratinjau', 'hasil', 'sudahPratinjau']);
        $this->galat = null;
        $this->resetValidation('berkas');

        $this->bersihkanBerkasTersimpan();

        if ($this->berkas) {
            $this->simpanBerkasUpload();
        }
    }

    /**
     * Salin berkas sementara Livewire ke disk aplikasi yang durable agar
     * pratinjau/import tetap berjalan meski container restart atau berpindah
     * instance di antara beberapa request.
     */
    private function simpanBerkasUpload(): bool
    {
        if (!$this->berkas) {
            return false;
        }

        try {
            if ((int) $this->berkas->getSize() > 20480 * 1024) {
                $this->reset('berkas');
                $this->addError('berkas', 'Ukuran berkas maksimal 20 MB.');

                return false;
            }

            $ekstensi = strtolower((string) $this->berkas->getClientOriginalExtension());
            if (!in_array($ekstensi, ['xlsx', 'xls', 'csv'], true)) {
                $this->reset('berkas');
                $this->addError('berkas', 'Format berkas harus XLSX, XLS, atau CSV.');

                return false;
            }

            $disk = (string) config('filesystems.default');
            $path = $this->berkas->storeAs('import-berita/unggahan', Str::uuid()->toString() . '.' . $ekstensi, ['disk' => $disk]);

            if (!is_string($path) || $path === '') {
                throw new RuntimeException('Berkas import gagal disimpan ke penyimpanan.');
            }

            $this->diskBerkas = $disk;
            $this->pathBerkas = $path;
            $this->namaBerkas = $this->berkas->getClientOriginalName();
            $this->ukuranBerkas = (int) $this->berkas->getSize();

            return true;
        } catch (Throwable $e) {
            report($e);
            $this->reset('berkas');
            $this->galat = 'Berkas gagal diunggah ke penyimpanan server. Silakan unggah ulang.';

            return false;
        }
    }

    /**
     * Pastikan tersedia salinan durable; bila belum tersimpan (mis. hook
     * terlewat), salin sekarang selama berkas sementara masih ada.
     */
    private function pastikanBerkasTersimpan(): bool
    {
        if ($this->berkasSiap()) {
            return true;
        }

        if ($this->berkas && $this->simpanBerkasUpload()) {
            return true;
        }

        $this->galat = 'Berkas unggahan tidak tersedia atau sudah kedaluwarsa. Silakan unggah ulang berkas Excel/CSV.';
        $this->reset('berkas');

        return false;
    }

    private function berkasSiap(): bool
    {
        if (!$this->pathBerkas || !$this->diskBerkas) {
            return false;
        }

        try {
            return Storage::disk($this->diskBerkas)->exists($this->pathBerkas);
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /**
     * Unduh salinan durable ke berkas lokal agar bisa dibaca PhpSpreadsheet.
     */
    private function buatSalinanLokal(): ?string
    {
        if (!$this->berkasSiap()) {
            return null;
        }

        $stream = Storage::disk($this->diskBerkas)->readStream($this->pathBerkas);
        if (!is_resource($stream)) {
            return null;
        }

        $ekstensi = strtolower((string) pathinfo((string) $this->namaBerkas, PATHINFO_EXTENSION));
        if (!in_array($ekstensi, ['xlsx', 'xls', 'csv'], true)) {
            $ekstensi = 'xlsx';
        }

        $dasar = tempnam(sys_get_temp_dir(), 'impor-berita-');
        if ($dasar === false) {
            fclose($stream);

            return null;
        }

        $lokal = $dasar . '.' . $ekstensi;
        $tujuan = @fopen($lokal, 'wb');

        if ($tujuan === false) {
            fclose($stream);
            @unlink($dasar);

            return null;
        }

        stream_copy_to_stream($stream, $tujuan);
        fclose($tujuan);
        fclose($stream);
        @unlink($dasar);

        return $lokal;
    }

    /**
     * Hapus salinan durable yang masih menjadi milik komponen. Berkas batch
     * antrean tidak dihapus di sini karena sudah diserahkan ke job.
     */
    private function bersihkanBerkasTersimpan(): void
    {
        if ($this->pathBerkas && $this->diskBerkas) {
            try {
                Storage::disk($this->diskBerkas)->delete($this->pathBerkas);
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->reset(['pathBerkas', 'namaBerkas', 'diskBerkas', 'ukuranBerkas']);
    }

    public function updatedKategoriId(): void
    {
        $this->reset(['pratinjau', 'hasil', 'sudahPratinjau']);
    }

    public function updatedStatusPublikasi(): void
    {
        $this->reset(['pratinjau', 'hasil', 'sudahPratinjau']);
    }

    /**
     * Parsing read-only untuk pratinjau sebelum konfirmasi import.
     *
     * Nama method sengaja tidak "pratinjau" karena bertabrakan dengan
     * properti publik $pratinjau; Livewire akan memanggil properti (array)
     * alih-alih method sehingga tombol tidak mengirim request apa pun.
     */
    public function prosesPratinjau(): void
    {
        set_time_limit(120);

        $this->galat = null;
        $this->validate();
        $this->resetValidation('berkas');

        if (!$this->pastikanBerkasTersimpan()) {
            return;
        }

        $lokal = $this->buatSalinanLokal();

        if ($lokal === null) {
            $this->galat = 'Berkas unggahan tidak dapat dibaca. Silakan unggah ulang.';
            $this->sudahPratinjau = false;
            $this->pratinjau = [];

            return;
        }

        try {
            $this->pratinjau = app(BeritaImportService::class)->analisa($lokal);
            $this->sudahPratinjau = true;
            $this->hasil = [];
        } catch (InvalidArgumentException $e) {
            $this->sudahPratinjau = false;
            $this->pratinjau = [];
            $this->galat = $e->getMessage();
        } catch (Throwable $e) {
            report($e);
            $this->sudahPratinjau = false;
            $this->pratinjau = [];
            $this->galat = 'Terjadi kesalahan saat membaca berkas. Periksa kembali format file lalu coba lagi.';
        } finally {
            @unlink($lokal);
        }
    }

    /**
     * Import file. Berkas di atas BATAS_ANTREAN baris diproses lewat antrean,
     * sisanya diproses langsung pada permintaan ini.
     */
    public function impor(): void
    {
        set_time_limit(120);

        $this->galat = null;

        if ($this->batchId !== null) {
            $this->galat = 'Masih ada import yang sedang diproses di latar belakang. Tunggu hingga selesai.';

            return;
        }

        $this->validate();
        $this->resetValidation('berkas');

        if (!$this->pastikanBerkasTersimpan()) {
            return;
        }

        if (!($this->sudahPratinjau && $this->pratinjau !== [])) {
            $lokal = $this->buatSalinanLokal();

            if ($lokal === null) {
                $this->galat = 'Berkas unggahan tidak dapat dibaca. Silakan unggah ulang.';

                return;
            }

            try {
                $info = app(BeritaImportService::class)->analisa($lokal);
            } catch (InvalidArgumentException $e) {
                $this->galat = $e->getMessage();

                return;
            } catch (Throwable $e) {
                report($e);
                $this->galat = 'Terjadi kesalahan saat membaca berkas. Periksa kembali format file lalu coba lagi.';

                return;
            } finally {
                @unlink($lokal);
            }
        } else {
            $info = $this->pratinjau;
        }

        if ((int) ($info['total'] ?? 0) > self::BATAS_ANTREAN) {
            try {
                $this->jadwalkanImport($info);
            } catch (Throwable $e) {
                report($e);
                $this->galat = 'Import gagal dijadwalkan ke antrean. Silakan coba lagi atau hubungi administrator.';
            }

            return;
        }

        $this->sedangMemproses = true;

        $lokal = $this->buatSalinanLokal();

        if ($lokal === null) {
            $this->sedangMemproses = false;
            $this->galat = 'Berkas unggahan tidak dapat dibaca. Silakan unggah ulang.';

            return;
        }

        try {
            $this->hasil = app(BeritaImportService::class)->impor($lokal, [
                'kategori_id' => $this->kategoriId,
                'status_publikasi' => $this->statusPublikasi,
                'penulis_id' => auth()->id(),
            ]);

            $this->sudahPratinjau = false;
            $this->pratinjau = [];
            $this->bersihkanBerkasTersimpan();
            $this->reset('berkas');

            session()->flash(
                'pesan',
                'Import selesai: ' . number_format((int) ($this->hasil['diimpor'] ?? 0), 0, ',', '.') . ' berita berhasil ditambahkan.'
            );
        } catch (InvalidArgumentException $e) {
            $this->galat = $e->getMessage();
        } catch (Throwable $e) {
            report($e);
            $this->galat = 'Terjadi kesalahan saat menyimpan hasil import. Silakan coba lagi atau hubungi administrator.';
        } finally {
            @unlink($lokal);
            $this->sedangMemproses = false;
        }
    }

    /**
     * Simpan berkas ke penyimpanan durable lalu jadwalkan job antrean.
     *
     * @param array<string,mixed> $info Hasil analisa service.
     */
    private function jadwalkanImport(array $info): void
    {
        $disk = $this->diskBerkas ?? (string) config('filesystems.default');
        $path = $this->pathBerkas;

        if (!$path) {
            throw new RuntimeException('Berkas import tidak tersedia di penyimpanan.');
        }

        try {
            $duplikatFile = (int) ($info['duplikat_di_file'] ?? 0);
            $duplikatDb = (int) ($info['duplikat_di_db'] ?? 0);

            $batch = ImporBeritaBatch::create([
                'pengguna_id' => auth()->id(),
                'kategori_id' => $this->kategoriId,
                'status_publikasi' => $this->statusPublikasi,
                'nama_berkas' => $this->namaBerkas ?: basename($path),
                'disk' => $disk,
                'path' => $path,
                'status' => ImporBeritaBatch::STATUS_MENUNGGU,
                'total_baris' => (int) ($info['total'] ?? 0),
                'siap_impor' => (int) ($info['importable'] ?? 0),
                'dilewati_duplikat' => $duplikatFile + $duplikatDb,
                'dilewati_invalid' => (int) ($info['invalid'] ?? 0),
                'duplikat_di_file' => $duplikatFile,
                'duplikat_di_db' => $duplikatDb,
                'errors' => $info['errors'] ?? [],
            ]);

            ProsesImportBerita::dispatch((string) $batch->id);
        } catch (Throwable $e) {
            try {
                Storage::disk($disk)->delete($path);
            } catch (Throwable $galatHapus) {
                report($galatHapus);
            }

            $this->reset(['pathBerkas', 'namaBerkas', 'diskBerkas', 'ukuranBerkas']);

            throw $e;
        }

        $this->batchId = (string) $batch->id;
        $this->infoBatch = $this->ringkasanBatch($batch->fresh() ?? $batch);

        // Kepemilikan berkas berpindah ke job/batch, jangan dihapus komponen.
        $this->reset(['berkas', 'pathBerkas', 'namaBerkas', 'diskBerkas', 'ukuranBerkas', 'pratinjau', 'sudahPratinjau', 'hasil']);

        session()->flash(
            'pesan',
            'Import ' . number_format((int) ($info['total'] ?? 0), 0, ',', '.') . ' baris dijadwalkan dan diproses di latar belakang.'
        );

        // Bila koneksi antrean = sync (tanpa worker), job sudah selesai di sini.
        $this->cekStatusBatch();
    }

    /**
     * Dipanggil berkala oleh wire:poll untuk memantau job antrean.
     */
    public function cekStatusBatch(): void
    {
        if ($this->batchId === null) {
            return;
        }

        $batch = ImporBeritaBatch::find($this->batchId);

        if (!$batch) {
            $this->batchId = null;
            $this->infoBatch = [];
            $this->galat = 'Data proses import tidak ditemukan. Silakan ulangi import.';

            return;
        }

        $this->infoBatch = $this->ringkasanBatch($batch);

        // Antisipasi worker mati tanpa sempat menandai gagal.
        if (
            $batch->status === ImporBeritaBatch::STATUS_MEMPROSES
            && $batch->dimulai_pada
            && $batch->dimulai_pada->lt(now()->subMinutes(10))
        ) {
            $batch->forceFill([
                'status' => ImporBeritaBatch::STATUS_GAGAL,
                'pesan' => 'Proses import tidak lagi aktif. Silakan jalankan ulang import.',
                'selesai_pada' => now(),
            ])->save();

            $this->infoBatch = $this->ringkasanBatch($batch);
        }

        if ($batch->status === ImporBeritaBatch::STATUS_SELESAI) {
            $this->hasil = [
                'total' => (int) $batch->total_baris,
                'diimpor' => (int) $batch->diimpor,
                'dilewati_duplikat' => (int) $batch->dilewati_duplikat,
                'dilewati_invalid' => (int) $batch->dilewati_invalid,
                'duplikat_di_file' => (int) $batch->duplikat_di_file,
                'duplikat_di_db' => (int) $batch->duplikat_di_db,
                'errors' => $batch->errors ?? [],
            ];

            $this->batchId = null;
            $this->infoBatch = [];

            session()->flash(
                'pesan',
                'Import latar belakang selesai: ' . number_format((int) $batch->diimpor, 0, ',', '.') . ' berita berhasil ditambahkan.'
            );

            return;
        }

        if ($batch->status === ImporBeritaBatch::STATUS_GAGAL) {
            $this->galat = $batch->pesan ?: 'Proses import di latar belakang gagal. Silakan coba lagi.';
            $this->batchId = null;
            $this->infoBatch = [];
        }
    }

    public function mulaiImportBaru(): void
    {
        $this->bersihkanBerkasTersimpan();
        $this->reset(['batchId', 'infoBatch', 'hasil', 'pratinjau', 'sudahPratinjau', 'berkas', 'galat']);
        $this->resetValidation();
    }

    /** @return array<string,mixed> */
    private function ringkasanBatch(ImporBeritaBatch $batch): array
    {
        return [
            'id' => (string) $batch->id,
            'status' => (string) $batch->status,
            'status_label' => (string) $batch->status_label,
            'nama_berkas' => (string) $batch->nama_berkas,
            'total_baris' => (int) $batch->total_baris,
            'siap_impor' => (int) $batch->siap_impor,
            'diimpor' => (int) $batch->diimpor,
            'dilewati_duplikat' => (int) $batch->dilewati_duplikat,
            'dilewati_invalid' => (int) $batch->dilewati_invalid,
            'pesan' => $batch->pesan,
            'dibuat_pada' => optional($batch->dibuat_pada)->translatedFormat('d M Y H:i'),
            'selesai_pada' => optional($batch->selesai_pada)->translatedFormat('d M Y H:i'),
        ];
    }

    public function batalkanPratinjau(): void
    {
        $this->reset(['pratinjau', 'sudahPratinjau', 'hasil']);
        $this->galat = null;
    }

    public function kembaliKeDaftar(): void
    {
        $this->redirect(route('admin.berita'), navigate: true);
    }

    public function render()
    {
        return view('livewire.backend.berita.berita-import', [
            'kategoriList' => KategoriBerita::query()->orderBy('nama_kategori')->get(),
        ]);
    }
}
