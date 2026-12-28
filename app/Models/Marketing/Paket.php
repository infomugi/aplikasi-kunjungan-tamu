<?php

namespace App\Models\Marketing;

use App\Models\Core\ModelDasar;

class Paket extends ModelDasar
{
    protected $table = 'portal_marketing_paket';
    protected $casts = ['harga'=>'integer', 'contoh_berita'=>'array'];
    public function kampanye() { return $this->hasMany(Kampanye::class, 'paket_id'); }
    
}
