<?php

namespace App\Services\Kunjungan\Notifikasi;

use RuntimeException;

class GagalKirimException extends RuntimeException
{
    /** @param bool $bolehUlang true hanya bila pesan dipastikan belum terkirim */
    public function __construct(string $pesan, public readonly bool $bolehUlang = false)
    {
        parent::__construct($pesan);
    }
}
