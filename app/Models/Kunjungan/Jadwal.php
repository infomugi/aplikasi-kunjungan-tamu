<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Jadwal extends ModelDasar
{
    protected $table = 'kunjungan_jadwal';

    protected $casts = ['mulai' => 'datetime', 'selesai' => 'datetime', 'aktif' => 'boolean'];
    protected $hidden = ['token_qr_hash'];

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_id');
    }

    public function ruang(): BelongsTo
    {
        return $this->belongsTo(Ruang::class, 'ruang_id');
    }

    public function kehadiran(): HasOne
    {
        return $this->hasOne(Kehadiran::class, 'jadwal_id');
    }
}
