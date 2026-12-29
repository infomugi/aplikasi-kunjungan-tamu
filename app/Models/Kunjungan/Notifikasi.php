<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use App\Models\Core\Pengguna;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends ModelDasar
{
    protected $table = 'kunjungan_notifikasi';

    protected $casts = ['percobaan' => 'integer'];

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
