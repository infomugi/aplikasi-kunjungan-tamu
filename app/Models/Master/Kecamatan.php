<?php

namespace App\Models\Master;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kecamatan extends ModelDasar
{
    protected $table = 'ref_kecamatan';

    public function desaKelurahan(): HasMany
    {
        return $this->hasMany(DesaKelurahan::class, 'kecamatan_id');
    }
}
