<?php

namespace App\Console\Commands;

use App\Models\Kunjungan\Disposisi;
use App\Models\Kunjungan\Kunjungan;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\NotifikasiKunjungan;
use App\Services\Kunjungan\PelaksanaKunjungan;
use Illuminate\Console\Command;

class KunjunganPengingat extends Command
{
    protected $signature = 'kunjungan:pengingat';

    protected $description = 'Kirim pengingat dan eskalasi kunjungan yang melewati batas waktu';

    private const TAHAP = ['DIAJUKAN' => 'verifikasi', 'TERVERIFIKASI' => 'disposisi', 'DIDISPOSISI' => 'tanggapan', 'MENUNGGU_LAPORAN' => 'laporan'];

    public function handle(KalenderKerja $kalender, NotifikasiKunjungan $notifikasi, PelaksanaKunjungan $pelaksana): int
    {
        if (! $kalender->hariKerja(now())) {
            $this->info('Bukan hari kerja.');

            return self::SUCCESS;
        }

        $jumlah = 0;

        Kunjungan::whereIn('status', array_keys(self::TAHAP))->whereNotNull('status_sejak')
            ->lazyById(200)->each(function (Kunjungan $k) use ($kalender, $notifikasi, $pelaksana, &$jumlah): void {
                $batas = $kalender->tambah($k->status_sejak, $kalender->batas(self::TAHAP[$k->status]));

                if ($batas->isFuture()) {
                    return;
                }

                // Kunci memakai awal status, jadi satu pengingat per tahap.
                $pembeda = $k->status.'-'.$k->status_sejak->timestamp;
                $notifikasi->pegawai($k, $pelaksana->untuk($k), 'pengingat', $pembeda);
                $jumlah++;

                if ($kalender->tambah($batas, 1)->isPast()) {
                    $pengirim = Disposisi::with('pengirim')->where('kunjungan_id', $k->getKey())
                        ->whereNull('induk_id')->whereNotNull('dikirim_pada')->latest('dikirim_pada')->first()?->pengirim;

                    if ($pengirim && in_array($k->status, ['DIDISPOSISI', 'MENUNGGU_LAPORAN'], true)) {
                        $notifikasi->pegawai($k, [$pengirim], 'eskalasi', $pembeda);
                    }
                }
            });

        $this->info("{$jumlah} kunjungan melewati batas waktu.");

        return self::SUCCESS;
    }
}
