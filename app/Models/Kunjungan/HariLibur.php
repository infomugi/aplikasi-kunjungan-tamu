<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;

class HariLibur extends ModelDasar
{
    protected $table = 'ref_hari_libur';

    protected $casts = ['tanggal' => 'date'];
}
