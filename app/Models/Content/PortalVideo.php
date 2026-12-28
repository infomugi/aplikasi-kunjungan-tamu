<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalVideo extends ModelDasar
{
    protected $table = 'portal_video';

    protected $casts = [
        'status_aktif' => 'boolean',
        'jumlah_suka' => 'integer',
        'jumlah_tayangan_angka' => 'integer',
        'urutan' => 'integer',
        'dipublikasikan_pada' => 'datetime',
    ];

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(VideoSumber::class, 'sumber_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true);
    }

    public function scopeTipe($query, string $tipe)
    {
        return $query->where('tipe', $tipe);
    }
}