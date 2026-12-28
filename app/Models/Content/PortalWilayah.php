<?php

namespace App\Models\Content;

use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Core\ModelDasar;

class PortalWilayah extends ModelDasar
{
    protected $table = 'portal_wilayah';

    protected $casts = [
        'status_aktif' => 'boolean',
        'urutan' => 'integer',
    ];

    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true)->orderBy('urutan');
    }

    public function berita(): HasMany
    {
        return $this->hasMany(Berita::class, 'wilayah', 'nama');
    }
}
