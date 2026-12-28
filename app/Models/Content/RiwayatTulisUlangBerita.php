<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use App\Models\Core\Pengguna;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatTulisUlangBerita extends ModelDasar
{
    public const STATUS_BERHASIL = 'berhasil';
    public const STATUS_GAGAL = 'gagal';

    protected $table = 'riwayat_tulis_ulang_berita';

    protected $casts = [
        'sebelum' => 'array',
        'sesudah' => 'array',
        'durasi' => 'integer',
        'dibuat_pada' => 'datetime',
        'diperbarui_pada' => 'datetime',
    ];

    /** @return BelongsTo<Berita, self> */
    public function berita(): BelongsTo
    {
        return $this->belongsTo(Berita::class, 'berita_id');
    }

    /** @return BelongsTo<Pengguna, self> */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}