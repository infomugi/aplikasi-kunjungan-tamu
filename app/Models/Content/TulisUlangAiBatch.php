<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Casts\Attribute;

class TulisUlangAiBatch extends ModelDasar
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_MEMPROSES = 'memproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_GAGAL = 'gagal';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $table = 'tulis_ulang_ai_batch';

    protected $casts = [
        'berita_ids' => 'array',
        'log' => 'array',
        'dimulai_pada' => 'datetime',
        'selesai_pada' => 'datetime',
        'dibuat_pada' => 'datetime',
        'diperbarui_pada' => 'datetime',
        'total' => 'integer',
        'diproses' => 'integer',
        'berhasil' => 'integer',
        'gagal' => 'integer',
    ];

    public function sudahSelesai(): bool
    {
        return in_array($this->status, [
            self::STATUS_SELESAI,
            self::STATUS_GAGAL,
            self::STATUS_DIBATALKAN,
        ], true);
    }

    /** @return Attribute<string,never> */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->status) {
            self::STATUS_MENUNGGU => 'Menunggu antrean',
            self::STATUS_MEMPROSES => 'Sedang ditulis ulang',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_GAGAL => 'Gagal',
            self::STATUS_DIBATALKAN => 'Dihentikan',
            default => ucfirst((string) $this->status),
        });
    }
}