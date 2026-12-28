<?php

namespace App\Models\Master;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesaKelurahan extends ModelDasar
{
    protected $table = 'ref_desa_kelurahan';

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_id');
    }
}
