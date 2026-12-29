<?php

namespace App\Console\Commands;

use App\Models\Kunjungan\Kunjungan;
use App\Services\Kunjungan\JadwalService;
use Illuminate\Console\Command;
use Throwable;

class KunjunganTidakHadir extends Command
{
    protected $signature = 'kunjungan:tidak-hadir';

    protected $description = 'Tandai kunjungan terjadwal yang lewat tanpa check-in';

    public function handle(JadwalService $jadwal): int
    {
        $jumlah = 0;

        Kunjungan::where('status', 'DIJADWALKAN')
            ->whereHas('jadwal', fn ($q) => $q->where('aktif', true)->where('selesai', '<', now()))
            ->lazyById(100)->each(function (Kunjungan $k) use ($jadwal, &$jumlah): void {
                try {
                    $jadwal->tidakHadir($k);
                    $jumlah++;
                } catch (Throwable $e) {
                    report($e);
                }
            });

        $this->info("{$jumlah} kunjungan ditandai tidak hadir.");

        return self::SUCCESS;
    }
}
