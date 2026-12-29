<?php

namespace App\Services\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Models\Core\Pengguna;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\RiwayatStatus;
use App\Support\Kunjungan\AksesKunjungan;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya tempat status kunjungan berubah. Status, riwayat, audit, dan
 * notifikasi ditulis dalam satu transaksi.
 */
class KunjunganStateMachine
{
    private const TRANSISI = [
        'DIAJUKAN' => ['PERLU_PERBAIKAN', 'TERVERIFIKASI', 'DIBATALKAN'],
        'PERLU_PERBAIKAN' => ['DIAJUKAN', 'DIBATALKAN'],
        'TERVERIFIKASI' => ['DIDISPOSISI', 'DITOLAK', 'DIBATALKAN'],
        'DIDISPOSISI' => ['TERVERIFIKASI', 'DIJADWALKAN', 'DIBATALKAN'],
        'DIJADWALKAN' => ['DIDISPOSISI', 'BERLANGSUNG', 'TIDAK_HADIR', 'DIBATALKAN'],
        'BERLANGSUNG' => ['MENUNGGU_LAPORAN'],
        'MENUNGGU_LAPORAN' => ['SELESAI'],
    ];

    public function __construct(private AuditKunjungan $audit, private NotifikasiKunjungan $notifikasi) {}

    public static function bisa(Kunjungan $kunjungan, string $ke): bool
    {
        return in_array($ke, self::TRANSISI[$kunjungan->status] ?? [], true);
    }

    /**
     * Kunci baris kunjungan, cek versinya, lalu jalankan $kerja di transaksi yang sama.
     *
     * @template T
     * @param  Closure(Kunjungan): T  $kerja
     * @return T
     */
    public function kunci(Kunjungan $kunjungan, ?int $versi, Closure $kerja): mixed
    {
        return DB::transaction(function () use ($kunjungan, $versi, $kerja) {
            $segar = Kunjungan::whereKey($kunjungan->getKey())->lockForUpdate()->firstOrFail();

            if ($versi !== null && $segar->versi !== $versi) {
                throw new AlurKunjunganException('Data ini baru saja diubah orang lain. Periksa isinya lalu ulangi.');
            }

            return $kerja($segar);
        });
    }

    /** Dipanggil di dalam kunci(). */
    public function pindah(Kunjungan $kunjungan, string $ke, ?Pengguna $pelaku = null, ?string $alasan = null, array $ubah = []): void
    {
        if (! self::bisa($kunjungan, $ke)) {
            $label = Kunjungan::STATUS[$kunjungan->status] ?? $kunjungan->status;

            throw new AlurKunjunganException("Tindakan ini tidak dapat dilakukan karena status kunjungan: {$label}.");
        }

        $dari = $kunjungan->status;
        $kunjungan->update([...$ubah, 'status' => $ke, 'status_sejak' => now(), 'versi' => $kunjungan->versi + 1]);
        $this->catat($kunjungan, $dari, $pelaku, $alasan);
        $this->audit->catat('ubah_status', $kunjungan, ['status' => $dari], ['status' => $ke, 'alasan' => $alasan]);
    }

    /** Baris riwayat pertama atau perubahan status, beserta pesannya. */
    public function catat(Kunjungan $kunjungan, ?string $dari, ?Pengguna $pelaku, ?string $alasan = null): void
    {
        RiwayatStatus::create([
            'kunjungan_id' => $kunjungan->getKey(),
            'dari' => $dari,
            'ke' => $kunjungan->status,
            'pelaku_id' => $pelaku?->getKey(),
            'jabatan' => $pelaku ? AksesKunjungan::jabatan($pelaku) : null,
            'alasan' => $alasan,
        ]);

        $this->notifikasi->statusBerubah($kunjungan);
    }
}
