<?php

namespace App\Models\Marketing;

use App\Models\Core\ModelDasar;

class Kuota extends ModelDasar
{
    protected $table = 'portal_marketing_kuota';
    protected $casts = ['hari' => 'date', 'terkirim_pada' => 'datetime', 'pakai' => 'integer'];
}
