<?php

namespace App\Console\Commands;

use App\Models\Kunjungan\Disposisi;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\TindakLanjut;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\NotifikasiKunjungan;
use App\Services\Kunjungan\PelaksanaKunjungan;
use Illuminate\Console\Command;

class KunjunganPengingat extends Command
{
    protected $signature = 'kunjungan:pengingat';

    protected $description = 'Kirim pengingat dan eskalasi kunjungan yang melewati batas waktu';

    public function handle(KalenderKerja $kalender, NotifikasiKunjungan $notifikasi, PelaksanaKunjungan $pelaksana): int
    {
        if (! $kalender->hariKerja(now())) {
            $this->info('Bukan hari kerja.');

            return self::SUCCESS;
        }

        $jumlah = 0;

        Kunjungan::whereIn('status', array_keys(KalenderKerja::TAHAP))->whereNotNull('status_sejak')
            ->lazyById(200)->each(function (Kunjungan $k) use ($kalender, $notifikasi, $pelaksana, &$jumlah): void {
                $batas = $kalender->tenggat($k);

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

        $terlewat = 0;
        TindakLanjut::with('laporan.kunjungan.pic.pengguna')->where('status', TindakLanjut::TERBUKA)
            ->whereDate('tenggat', '<', now(KalenderKerja::ZONA)->toDateString())
            ->lazyById(200)->each(function (TindakLanjut $t) use ($notifikasi, $pelaksana, &$terlewat): void {
                $k = $t->laporan->kunjungan;
                $penerima = $pelaksana->bertugas(Penugasan::ADMIN_OPD, [$t->unit_kerja_id])->concat($k->pic->pluck('pengguna')->filter());
                $notifikasi->pegawai($k, $penerima, 'tindak_lanjut', 'tl-'.substr($t->getKey(), -12));
                $terlewat++;
            });
        $this->info("{$terlewat} tindak lanjut melewati tenggat.");

        return self::SUCCESS;
    }
}
