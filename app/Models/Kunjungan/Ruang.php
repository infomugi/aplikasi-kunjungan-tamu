<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;

class Ruang extends ModelDasar
{
    protected $table = 'ref_ruang';

    protected $casts = ['aktif' => 'boolean', 'kapasitas' => 'integer'];
}
