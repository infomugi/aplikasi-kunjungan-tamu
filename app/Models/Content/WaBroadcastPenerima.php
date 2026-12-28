<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaBroadcastPenerima extends ModelDasar
{
    protected $table = 'portal_wa_broadcast_penerima';

    protected $casts = [
        'terkirim_pada' => 'datetime',
    ];

    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(WaBroadcast::class, 'broadcast_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(WaBroadcastTarget::class, 'target_id');
    }
}