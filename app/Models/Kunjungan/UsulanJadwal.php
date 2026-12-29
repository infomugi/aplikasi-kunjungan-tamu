<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsulanJadwal extends ModelDasar
{
    protected $table = 'kunjungan_usulan_jadwal';

    protected $casts = ['mulai' => 'datetime', 'selesai' => 'datetime', 'urutan' => 'integer'];

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_id');
    }
}
