<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WhatsappChat extends ModelDasar
{
    protected $table = 'portal_laporan_wa_chat';

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DITUTUP = 'ditutup';

    protected $casts = [
        'data_terkumpul' => 'array',
        'bot_aktif' => 'boolean',
        'terakhir_pesan_pada' => 'datetime',
    ];

    public function pesan(): HasMany
    {
        return $this->hasMany(WhatsappPesan::class, 'chat_id')->orderBy('dibuat_pada');
    }

    public function pesanTerakhir(): HasOne
    {
        return $this->hasOne(WhatsappPesan::class, 'chat_id')
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id');
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanWarga::class, 'laporan_id');
    }

    public function bot(): BelongsTo
    {
        return $this->belongsTo(WhatsappBot::class, 'bot_id');
    }

    public function berita(): BelongsTo
    {
        return $this->belongsTo(Berita::class, 'berita_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('status', self::STATUS_AKTIF);
    }
}
