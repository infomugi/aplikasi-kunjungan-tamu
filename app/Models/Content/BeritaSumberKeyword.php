<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Keyword hasil "Sinkron Keyword" (Langkah 1) untuk sumber `keyword_news`.
 *
 * Baris dibuat/diperbarui idempoten berdasarkan unik (sumber, keyword id).
 * `dipilih` menyimpan pilihan manual operator dan tidak pernah direset oleh
 * sinkron daftar keyword.
 */
class BeritaSumberKeyword extends ModelDasar
{
    protected $table = 'berita_sumber_keyword';

    protected $casts = [
        'dipilih' => 'boolean',
        'last_grabbed_at' => 'datetime',
        'sinkron_pada' => 'datetime',
        'jumlah_berita' => 'integer',
        'cek_pada' => 'datetime',
        'dibuat_pada' => 'datetime',
        'diperbarui_pada' => 'datetime',
    ];

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(BeritaSumber::class, 'berita_sumber_id');
    }

    public function scopeDipilih(Builder $query): Builder
    {
        return $query->where('dipilih', true);
    }
}