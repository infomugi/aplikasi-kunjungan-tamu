<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;

class WaBroadcastTarget extends ModelDasar
{
    public const TIPE_NOMOR = 'nomor';
    public const TIPE_GRUP = 'grup';

    protected $table = 'portal_wa_broadcast_target';

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public function adalahGrup(): bool
    {
        return $this->tipe === self::TIPE_GRUP;
    }

    public function labelTipe(): string
    {
        return $this->adalahGrup() ? 'Grup WhatsApp' : 'Nomor WhatsApp';
    }
}