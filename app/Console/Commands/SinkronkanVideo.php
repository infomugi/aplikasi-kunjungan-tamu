<?php

namespace App\Console\Commands;

use App\Models\Content\VideoSumber;
use App\Services\Video\SinkronkanVideoSumber;
use Illuminate\Console\Command;
use Throwable;

class SinkronkanVideo extends Command
{
    protected $signature = 'video:sinkron {--sumber= : ID sumber video tertentu}';

    protected $description = 'Sinkronkan video YouTube/TikTok terbaru ke section beranda.';

    public function handle(SinkronkanVideoSumber $layanan): int
    {
        $permintaan = VideoSumber::query()->where('aktif', true);

        if ($id = $this->option('sumber')) {
            $permintaan->whereKey($id);
        } else {
            $permintaan->where('sinkron_otomatis', true);
        }

        $daftar = $permintaan->orderBy('platform')->get();

        if ($daftar->isEmpty()) {
            $this->info('Tidak ada sumber video yang perlu disinkronkan.');

            return self::SUCCESS;
        }

        foreach ($daftar as $sumber) {
            try {
                $jumlah = $layanan->sinkron($sumber);
                $this->info("[OK] {$sumber->labelPlatform()} @{$sumber->handle}: {$jumlah} video.");
            } catch (Throwable $e) {
                $this->error("[GAGAL] {$sumber->labelPlatform()} @{$sumber->handle}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}