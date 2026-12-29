<?php

namespace App\Jobs;

use App\Models\Kunjungan\Notifikasi;
use App\Services\Kunjungan\Notifikasi\GagalKirimException;
use App\Services\Kunjungan\NotifikasiKunjungan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class KirimNotifikasiKunjunganJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 45;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 600];

    public function __construct(public string $notifikasiId) {}

    public function handle(NotifikasiKunjungan $layanan): void
    {
        $baris = Notifikasi::with('kunjungan', 'pengguna')->find($this->notifikasiId);

        if ($baris === null || $baris->status !== 'antre') {
            return;
        }

        $tujuan = $layanan->tujuan($baris->kunjungan, $baris->pengguna)[$baris->kanal];
        $baris->increment('percobaan');

        try {
            if ($tujuan === null) {
                throw new GagalKirimException('Alamat tujuan tidak tersedia.');
            }

            NotifikasiKunjungan::kanal($baris->kanal)->kirim($tujuan, ...$layanan->pesan($baris));
            $baris->update(['status' => 'terkirim', 'galat' => null]);
        } catch (GagalKirimException $e) {
            // Antrean sync tidak dapat mengulang; melempar di sana menggagalkan permintaan pengguna.
            $antrean = $this->job !== null && $this->job->getConnectionName() !== 'sync';

            if ($e->bolehUlang && $antrean && $this->attempts() < $this->tries) {
                throw $e;
            }

            $this->tutup($baris, $e->getMessage());
        }
    }

    public function failed(?Throwable $e): void
    {
        $baris = Notifikasi::find($this->notifikasiId);

        if ($baris?->status === 'antre') {
            $this->tutup($baris, 'Pengiriman gagal.');
        }
    }

    /** WhatsApp yang gagal dilanjutkan lewat email. */
    private function tutup(Notifikasi $baris, string $galat): void
    {
        $baris->update(['status' => 'gagal', 'galat' => mb_substr($galat, 0, 250)]);
        $layanan = app(NotifikasiKunjungan::class);

        if ($baris->kanal === 'whatsapp' && $layanan->tujuan($baris->kunjungan, $baris->pengguna)['email'] !== null) {
            $layanan->antrekan($baris->kunjungan, $baris->pengguna, $baris->templat, explode(':', $baris->kunci_unik)[3], 'email');
        }
    }
}
