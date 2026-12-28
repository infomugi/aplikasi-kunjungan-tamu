<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaBroadcast extends ModelDasar
{
    public const SUMBER_MANUAL = 'manual';
    public const SUMBER_OTOMATIS = 'otomatis';

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_GAGAL = 'gagal';

    protected $table = 'portal_wa_broadcast';

    protected $casts = [
        'total_target' => 'integer',
        'total_berhasil' => 'integer',
        'total_gagal' => 'integer',
    ];

    public function berita(): BelongsTo
    {
        return $this->belongsTo(Berita::class, 'berita_id');
    }

    public function penerima(): HasMany
    {
        return $this->hasMany(WaBroadcastPenerima::class, 'broadcast_id');
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            self::STATUS_DIPROSES => 'Diproses',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_GAGAL => 'Gagal',
            default => 'Menunggu',
        };
    }
}