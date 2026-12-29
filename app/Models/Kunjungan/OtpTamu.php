<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;

class OtpTamu extends ModelDasar
{
    protected $table = 'kunjungan_otp';

    protected $casts = ['percobaan' => 'integer', 'kedaluwarsa_pada' => 'datetime', 'dipakai_pada' => 'datetime'];
    protected $hidden = ['kode_hash', 'tujuan_hash'];
}
