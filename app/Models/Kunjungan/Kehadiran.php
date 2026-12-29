<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use App\Models\Core\Pengguna;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kehadiran extends ModelDasar
{
    protected $table = 'kunjungan_kehadiran';

    protected $casts = ['masuk' => 'datetime', 'keluar' => 'datetime'];

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'petugas_id');
    }
}
