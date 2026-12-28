<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use App\Models\Core\Pengguna;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Batch tulis ulang AI untuk item penampungan sinkron (Fase 4).
 */
class TulisUlangItemSinkron extends ModelDasar
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_MEMPROSES = 'memproses';
    public const STATUS_DIJEDA = 'dijeda';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_GAGAL = 'gagal';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const ASAL_SINKRON_TAMPUNG = 'sinkron_tampung';
    public const ASAL_MANUAL = 'manual';

    protected $table = 'tulis_ulang_item_sinkron';

    protected $casts = [
        'item_ids' => 'array',
        'log' => 'array',
        'total' => 'integer',
        'diproses' => 'integer',
        'berhasil' => 'integer',
        'gagal' => 'integer',
        'dimulai_pada' => 'datetime',
        'selesai_pada' => 'datetime',
        'dibuat_pada' => 'datetime',
        'diperbarui_pada' => 'datetime',
    ];

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(BeritaSumber::class, 'sumber_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function sudahSelesai(): bool
    {
        return in_array($this->status, [
            self::STATUS_SELESAI,
            self::STATUS_GAGAL,
            self::STATUS_DIBATALKAN,
        ], true);
    }

    /**
     * Status `dijeda` berarti batch dihentikan operator: masih hidup (dapat
     * dilanjutkan) tetapi tidak boleh dikuras browser. Karena itu ia tidak ikut
     * `sudahSelesai()` dan tidak ikut jalur finalisasi.
     */
    public function sudahDijeda(): bool
    {
        return $this->status === self::STATUS_DIJEDA;
    }

    /** @return Attribute<string,never> */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->status) {
            self::STATUS_MEMPROSES => 'Sedang ditulis ulang',
            self::STATUS_DIJEDA => 'Dijeda',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_GAGAL => 'Gagal',
            self::STATUS_DIBATALKAN => 'Dihentikan',
            default => 'Menunggu antrean',
        });
    }
}