<?php

namespace App\Models\Marketing;

use App\Models\Core\ModelDasar;

class Penerima extends ModelDasar
{
    protected $table = 'portal_marketing_penerima';
    protected $casts = ['identitas'=>'array', 'kesepakatan'=>'array', 'balasan_pertama_pada'=>'datetime', 'tertarik_pada'=>'datetime', 'konteks_sampai'=>'datetime', 'perlu_admin'=>'boolean', 'ai_aktif'=>'boolean', 'followup_aktif'=>'boolean', 'versi_konteks'=>'integer'];
    public function kontak() { return $this->belongsTo(Kontak::class, 'kontak_id'); }
    public function kampanye() { return $this->belongsTo(Kampanye::class, 'kampanye_id'); }
    public function chat() { return $this->belongsTo(\App\Models\Content\WhatsappChat::class, 'chat_id'); }
    public function berita() { return $this->belongsTo(\App\Models\Content\Berita::class, 'berita_id'); }
    public function pengiriman() { return $this->hasMany(Pengiriman::class, 'penerima_id'); }
}
