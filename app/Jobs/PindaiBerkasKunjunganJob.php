<?php

namespace App\Jobs;

use App\Models\Kunjungan\BerkasKunjungan;
use App\Services\Kunjungan\AuditKunjungan;
use App\Services\Kunjungan\PemindaiClamAv;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PindaiBerkasKunjunganJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 80;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 600, 1800];

    public function __construct(public string $berkasId) {}

    public function handle(PemindaiClamAv $pemindai, AuditKunjungan $audit): void
    {
        $berkas = BerkasKunjungan::find($this->berkasId);

        if ($berkas === null || $berkas->status_pindai === BerkasKunjungan::BERSIH) {
            return;
        }

        $disk = Storage::disk(config('kunjungan.disk'));

        if (config('kunjungan.pemindai') === 'lewati' && app()->environment('local', 'testing', 'staging')) {
            $bersih = true;
        } else {
            $aliran = $disk->readStream($berkas->path)
                ?? throw new RuntimeException('Berkas kunjungan tidak ditemukan di penyimpanan.');

            try {
                $bersih = $pemindai->bersih($aliran);
            } finally {
                if (is_resource($aliran)) {
                    fclose($aliran);
                }
            }
        }

        $this->tandai($berkas, $bersih ? BerkasKunjungan::BERSIH : BerkasKunjungan::TERINFEKSI, $audit);

        if (! $bersih) {
            $disk->delete($berkas->path);
        }
    }

    /** Pemindaian gagal: berkas tetap tidak dapat diunduh. */
    public function failed(?Throwable $e): void
    {
        $berkas = BerkasKunjungan::find($this->berkasId);

        if ($berkas !== null && $berkas->status_pindai === BerkasKunjungan::MENUNGGU) {
            $this->tandai($berkas, BerkasKunjungan::GAGAL, app(AuditKunjungan::class));
        }
    }

    private function tandai(BerkasKunjungan $berkas, string $status, AuditKunjungan $audit): void
    {
        DB::transaction(function () use ($berkas, $status, $audit): void {
            $lama = $berkas->status_pindai;
            $berkas->update(['status_pindai' => $status]);
            $audit->catat('pindai_berkas', $berkas, ['status_pindai' => $lama], ['status_pindai' => $status]);
        });
    }
}
