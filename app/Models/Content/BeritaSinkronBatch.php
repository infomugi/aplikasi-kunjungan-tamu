<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use App\Models\Core\Pengguna;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat satu eksekusi sinkronisasi berita.
 */
class BeritaSinkronBatch extends ModelDasar
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_MEMPROSES = 'memproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_GAGAL = 'gagal';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    /** Pemantik run: tombol editor (`manual`) atau scheduler (`cron`). */
    public const PEMANTIK_MANUAL = 'manual';
    public const PEMANTIK_CRON = 'cron';

    protected $table = 'berita_sinkron_batch';

    protected $casts = [
        'berita_ids' => 'array',
        'log' => 'array',
        'total_ditemukan' => 'integer',
        'diimpor' => 'integer',
        'dilewati_duplikat' => 'integer',
        'dilewati_invalid' => 'integer',
        'gagal' => 'integer',
        'rewrite_dijadwalkan' => 'integer',
        'rewrite_berhasil' => 'integer',
        'rewrite_gagal' => 'integer',
        'dimulai_pada' => 'datetime',
        'selesai_pada' => 'datetime',
        'dibuat_pada' => 'datetime',
        'diperbarui_pada' => 'datetime',
    ];

    /** Run yang dipicu scheduler (dasar angka "terbit hari ini" §25.3.2). */
    public function dipicuOlehOtomatis(): bool
    {
        return (string) $this->dipicu_oleh === self::PEMANTIK_CRON;
    }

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

    /** @return Attribute<string,never> */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->status) {
            self::STATUS_MENUNGGU => 'Menunggu',
            self::STATUS_MEMPROSES => 'Sedang sinkron',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_GAGAL => 'Gagal',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        });
    }
}