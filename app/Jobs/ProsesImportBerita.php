<?php

namespace App\Jobs;

use App\Models\Content\ImporBeritaBatch;
use App\Services\BeritaImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ProsesImportBerita implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    public bool $failOnTimeout = true;

    public function __construct(public string $batchId)
    {
    }

    public function handle(): void
    {
        @set_time_limit(300);

        $batch = ImporBeritaBatch::find($this->batchId);

        if (!$batch || $batch->sudahSelesai()) {
            return;
        }

        $batch->forceFill([
            'status' => ImporBeritaBatch::STATUS_MEMPROSES,
            'dimulai_pada' => now(),
            'pesan' => null,
        ])->save();

        $berkasSementara = null;

        try {
            $berkasSementara = $this->unduhKeBerkasSementara($batch);

            $hasil = app(BeritaImportService::class)->impor($berkasSementara, [
                'kategori_id' => $batch->kategori_id,
                'status_publikasi' => $batch->status_publikasi,
                'penulis_id' => $batch->pengguna_id,
            ]);

            $batch->forceFill([
                'status' => ImporBeritaBatch::STATUS_SELESAI,
                'diimpor' => (int) ($hasil['diimpor'] ?? 0),
                'dilewati_duplikat' => (int) ($hasil['dilewati_duplikat'] ?? 0),
                'dilewati_invalid' => (int) ($hasil['dilewati_invalid'] ?? 0),
                'duplikat_di_file' => (int) ($hasil['duplikat_di_file'] ?? 0),
                'duplikat_di_db' => (int) ($hasil['duplikat_di_db'] ?? 0),
                'errors' => $hasil['errors'] ?? [],
                'pesan' => null,
                'selesai_pada' => now(),
            ])->save();
        } catch (Throwable $e) {
            $batch->forceFill([
                'status' => ImporBeritaBatch::STATUS_GAGAL,
                'pesan' => $e instanceof InvalidArgumentException
                    ? $e->getMessage()
                    : 'Terjadi kesalahan saat memproses import di latar belakang. Silakan coba lagi atau hubungi administrator.',
                'selesai_pada' => now(),
            ])->save();

            report($e);
        } finally {
            if (is_string($berkasSementara) && is_file($berkasSementara)) {
                @unlink($berkasSementara);
            }

            $this->hapusBerkas($batch);
        }
    }

    /**
     * Dipanggil Laravel bila worker berhenti karena timeout / proses mati.
     */
    public function failed(?Throwable $e): void
    {
        $batch = ImporBeritaBatch::find($this->batchId);

        if (!$batch) {
            return;
        }

        if (!$batch->sudahSelesai()) {
            $batch->forceFill([
                'status' => ImporBeritaBatch::STATUS_GAGAL,
                'pesan' => 'Proses import dihentikan karena melewati batas waktu pemrosesan. Pecah berkas menjadi beberapa bagian lalu coba lagi.',
                'selesai_pada' => now(),
            ])->save();
        }

        $this->hapusBerkas($batch);
    }

    private function unduhKeBerkasSementara(ImporBeritaBatch $batch): string
    {
        $disk = Storage::disk($batch->disk);

        if (!$disk->exists($batch->path)) {
            throw new RuntimeException('Berkas import tidak ditemukan di penyimpanan.');
        }

        $stream = $disk->readStream($batch->path);
        if (!is_resource($stream)) {
            throw new RuntimeException('Berkas import tidak dapat dibaca dari penyimpanan.');
        }

        $ekstensi = strtolower((string) pathinfo($batch->nama_berkas, PATHINFO_EXTENSION));
        if (!in_array($ekstensi, ['xlsx', 'xls', 'csv'], true)) {
            $ekstensi = 'xlsx';
        }

        $dasar = tempnam(sys_get_temp_dir(), 'impor-berita-');
        if ($dasar === false) {
            fclose($stream);
            throw new RuntimeException('Berkas sementara untuk import gagal dibuat.');
        }

        $path = $dasar . '.' . $ekstensi;
        $tujuan = fopen($path, 'wb');

        if ($tujuan === false) {
            fclose($stream);
            @unlink($dasar);
            throw new RuntimeException('Berkas sementara untuk import gagal dibuat.');
        }

        stream_copy_to_stream($stream, $tujuan);
        fclose($tujuan);
        fclose($stream);
        @unlink($dasar);

        return $path;
    }

    private function hapusBerkas(ImporBeritaBatch $batch): void
    {
        try {
            Storage::disk($batch->disk)->delete($batch->path);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
