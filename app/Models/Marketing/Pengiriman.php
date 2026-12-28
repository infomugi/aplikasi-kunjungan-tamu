<?php

namespace App\Models\Marketing;

use App\Models\Core\ModelDasar;

class Pengiriman extends ModelDasar
{
    protected $table = 'portal_marketing_pengiriman';
    protected $casts = ['dijadwalkan_pada'=>'datetime', 'lease_sampai'=>'datetime', 'diantrekan_pada'=>'datetime', 'accepted_at'=>'datetime', 'delivered_at'=>'datetime', 'read_at'=>'datetime', 'versi_konteks'=>'integer', 'percobaan'=>'integer'];
    public function penerima() { return $this->belongsTo(Penerima::class, 'penerima_id'); }
}
