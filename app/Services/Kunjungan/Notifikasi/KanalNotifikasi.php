<?php

namespace App\Services\Kunjungan\Notifikasi;

interface KanalNotifikasi
{
    public function siap(): bool;

    /** @throws GagalKirimException */
    public function kirim(string $tujuan, string $judul, string $isi): void;
}
