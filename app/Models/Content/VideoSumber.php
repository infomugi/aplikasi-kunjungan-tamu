<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VideoSumber extends ModelDasar
{
    protected $table = 'video_sumber';

    protected $fillable = [
        'platform',
        'tipe_target',
        'handle',
        'channel_id',
        'aktif',
        'sinkron_otomatis',
        'terakhir_sinkron_at',
        'terakhir_status',
        'pesan_error',
        'pesan_peringatan',
        'terakhir_jumlah',
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'sinkron_otomatis' => 'boolean',
        'terakhir_sinkron_at' => 'datetime',
        'terakhir_jumlah' => 'integer',
    ];

    public function videos(): HasMany
    {
        return $this->hasMany(PortalVideo::class, 'sumber_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public function scopePlatform($query, string $platform)
    {
        return $query->where('platform', $platform);
    }

    public function labelTarget(): string
    {
        return $this->tipe_target === 'short' ? 'Jabar Shorts' : 'ISTIMEWA+';
    }

    public function labelPlatform(): string
    {
        return $this->platform === 'tiktok' ? 'TikTok' : 'YouTube';
    }
}