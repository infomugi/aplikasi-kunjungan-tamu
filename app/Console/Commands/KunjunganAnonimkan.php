<?php

namespace App\Console\Commands;

use App\Models\Kunjungan\KontakTamu;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\OtpTamu;
use App\Services\Kunjungan\AuditKunjungan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class KunjunganAnonimkan extends Command
{
    protected $signature = 'kunjungan:anonimkan';

    protected $description = 'Hapus identitas kontak tamu setelah masa simpan dan buang OTP lama';

    public function handle(AuditKunjungan $audit): int
    {
        $jumlah = 0;
        $batas = now()->subMonths((int) config('kunjungan.simpan_kontak_bulan'));

        KontakTamu::whereNotNull('telepon_hash')
            ->whereHas('kunjungan', fn ($q) => $q->whereIn('status', Kunjungan::STATUS_AKHIR)->where('status_sejak', '<', $batas))
            ->lazyById(200)->each(function (KontakTamu $kontak) use ($audit, &$jumlah): void {
                DB::transaction(function () use ($kontak, $audit): void {
                    $kontak->update(['nama' => 'Dianonimkan', 'jabatan' => null, 'telepon' => null, 'email' => null]);
                    $audit->catat('anonimkan_kontak', $kontak);
                });
                $jumlah++;
            });

        OtpTamu::where('kedaluwarsa_pada', '<', now()->subDay())->delete();
        $this->info("{$jumlah} kontak dianonimkan.");

        return self::SUCCESS;
    }
}
