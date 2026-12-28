<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanKategori extends ModelDasar
{
    protected $table = 'portal_laporan_kategori';

    protected $casts = [
        'aktif' => 'boolean',
        'urutan' => 'integer',
    ];

    public function laporan(): HasMany
    {
        return $this->hasMany(LaporanWarga::class, 'kategori', 'slug');
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public function scopeUrut($query)
    {
        return $query->orderBy('urutan')->orderBy('nama_kategori');
    }
}
