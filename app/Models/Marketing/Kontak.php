<?php

namespace App\Models\Marketing;

use App\Models\Core\ModelDasar;

class Kontak extends ModelDasar
{
    protected $table = 'portal_marketing_kontak';
    protected $casts = ['tag'=>'array', 'dihentikan_pada'=>'datetime', 'terakhir_penawaran_pada'=>'datetime'];
    public function penerima() { return $this->hasMany(Penerima::class, 'kontak_id'); }
}
