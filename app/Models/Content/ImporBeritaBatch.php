<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Casts\Attribute;

class ImporBeritaBatch extends ModelDasar
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_MEMPROSES = 'memproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_GAGAL = 'gagal';

    protected $table = 'impor_berita_batch';

    protected $casts = [
        'errors' => 'array',
        'dimulai_pada' => 'datetime',
        'selesai_pada' => 'datetime',
        'dibuat_pada' => 'datetime',
        'diperbarui_pada' => 'datetime',
        'total_baris' => 'integer',
        'siap_impor' => 'integer',
        'diimpor' => 'integer',
        'dilewati_duplikat' => 'integer',
        'dilewati_invalid' => 'integer',
        'duplikat_di_file' => 'integer',
        'duplikat_di_db' => 'integer',
    ];

    public function sudahSelesai(): bool
    {
        return in_array($this->status, [self::STATUS_SELESAI, self::STATUS_GAGAL], true);
    }

    /** @return Attribute<string,never> */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->status) {
            self::STATUS_MENUNGGU => 'Menunggu antrean',
            self::STATUS_MEMPROSES => 'Sedang diproses',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_GAGAL => 'Gagal',
            default => ucfirst((string) $this->status),
        });
    }
}
