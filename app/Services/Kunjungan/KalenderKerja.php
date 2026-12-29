<?php

namespace App\Services\Kunjungan;

use App\Models\Core\PengaturanSitus;
use App\Models\Kunjungan\HariLibur;
use App\Models\Kunjungan\Kunjungan;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/** Hitungan hari kerja (Senin sampai Jumat, tanpa hari libur) menurut tanggal WIB. */
class KalenderKerja
{
    public const ZONA = 'Asia/Jakarta';

    /** Kunci pengaturan (kelompok "kunjungan") => [bawaan, label]. */
    public const BATAS = [
        'pengajuan' => [5, 'Pengajuan sebelum tanggal kunjungan'],
        'verifikasi' => [1, 'Verifikasi berkas'],
        'disposisi' => [1, 'Disposisi pimpinan'],
        'tanggapan' => [1, 'Tanggapan dan penunjukan PIC'],
        'laporan' => [3, 'Laporan hasil setelah kunjungan'],
    ];

    /** Status yang punya batas waktu => nama batasnya. */
    public const TAHAP = ['DIAJUKAN' => 'verifikasi', 'TERVERIFIKASI' => 'disposisi', 'DIDISPOSISI' => 'tanggapan', 'MENUNGGU_LAPORAN' => 'laporan'];

    /** @var array<string, bool>|null */
    private ?array $libur = null;

    /** Tanggal (Y-m-d) dan jam (H:i) isian petugas atau tamu selalu WIB. */
    public static function waktu(string $tanggal, string $jam): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', "{$tanggal} {$jam}", self::ZONA)->startOfMinute();
    }

    public function batas(string $nama): int
    {
        return max(0, (int) PengaturanSitus::ambil('kunjungan_batas_'.$nama, (string) self::BATAS[$nama][0]));
    }

    /** Akhir batas waktu tahap yang sedang berjalan; null bila tahapnya tanpa batas. */
    public function tenggat(Kunjungan $kunjungan): ?CarbonImmutable
    {
        $batas = self::TAHAP[$kunjungan->status] ?? null;

        return $batas === null || $kunjungan->status_sejak === null ? null
            : $this->tambah($kunjungan->status_sejak, $this->batas($batas));
    }

    public function hariKerja(DateTimeInterface $waktu): bool
    {
        $this->libur ??= HariLibur::pluck('tanggal')->mapWithKeys(fn ($t) => [$t->toDateString() => true])->all();
        $hari = CarbonImmutable::instance($waktu)->setTimezone(self::ZONA);

        return ! $hari->isWeekend() && ! isset($this->libur[$hari->toDateString()]);
    }

    /** Akhir hari kerja ke-$jumlah setelah $mulai. */
    public function tambah(DateTimeInterface $mulai, int $jumlah): CarbonImmutable
    {
        $hari = CarbonImmutable::instance($mulai)->setTimezone(self::ZONA)->startOfDay();

        for ($sisa = $jumlah, $langkah = 0; $sisa > 0 && $langkah < 1000; $langkah++) {
            $hari = $hari->addDay();
            $sisa -= $this->hariKerja($hari) ? 1 : 0;
        }

        return $hari->endOfDay();
    }
}
