<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanTindakLanjut extends ModelDasar
{
    protected $table = 'portal_laporan_tindaklanjut';

    public const STATUS = [
        'proses'  => ['label' => 'Diproses', 'variant' => 'amber'],
        'selesai' => ['label' => 'Selesai', 'variant' => 'emerald'],
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanWarga::class, 'laporan_id');
    }

    public function disposisi(): BelongsTo
    {
        return $this->belongsTo(LaporanDisposisi::class, 'disposisi_id');
    }
}
