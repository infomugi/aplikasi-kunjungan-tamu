<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TindakLanjut extends ModelDasar
{
    protected $table = 'kunjungan_tindak_lanjut';

    public const TERBUKA = 'TERBUKA';
    public const TUNTAS = 'TUNTAS';

    protected $casts = ['tenggat' => 'date'];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'laporan_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }
}
