<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;

class WilayahAdministratif extends ModelDasar
{
    protected $table = 'portal_wilayah_administratif';

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function scopeTingkat($query, string $tingkat)
    {
        return $query->where('tingkat', $tingkat);
    }

    public function scopeAnak($query, ?string $parentKode)
    {
        return $query->where('parent_kode', $parentKode);
    }

    public static function opsi(string $tingkat, ?string $parentKode = null)
    {
        return self::query()
            ->where('tingkat', $tingkat)
            ->when($parentKode !== null, fn ($q) => $q->where('parent_kode', $parentKode))
            ->orderBy('nama')
            ->get(['kode', 'nama']);
    }
}
