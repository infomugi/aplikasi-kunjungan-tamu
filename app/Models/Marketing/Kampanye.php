<?php

namespace App\Models\Marketing;

use App\Models\Core\ModelDasar;

class Kampanye extends ModelDasar
{
    protected $table = 'portal_marketing_kampanye';
    protected $casts = ['snapshot'=>'array', 'templates'=>'array', 'kontak_ids'=>'array', 'jadwal'=>'datetime', 'diaktifkan_pada'=>'datetime'];
    public function paket() { return $this->belongsTo(Paket::class, 'paket_id'); }
    public function penerima() { return $this->hasMany(Penerima::class, 'kampanye_id'); }
}
