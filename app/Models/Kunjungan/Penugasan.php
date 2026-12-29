<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use App\Models\Core\Pengguna;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penugasan extends ModelDasar
{
    protected $table = 'kunjungan_penugasan';

    public const RESEPSIONIS = 'resepsionis';
    public const VERIFIKATOR = 'verifikator';
    public const PIMPINAN = 'pimpinan';
    public const STAF_PIMPINAN = 'staf_pimpinan';
    public const ADMIN_OPD = 'admin_opd';
    public const PIC_OPD = 'pic_opd';

    public const PERAN = [
        self::RESEPSIONIS => 'Resepsionis',
        self::VERIFIKATOR => 'Verifikator Setda',
        self::PIMPINAN => 'Pimpinan',
        self::STAF_PIMPINAN => 'Staf Pimpinan',
        self::ADMIN_OPD => 'Admin OPD',
        self::PIC_OPD => 'PIC OPD',
    ];

    protected $casts = ['mulai' => 'date', 'selesai' => 'date', 'dicabut_pada' => 'datetime'];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function mewakili(): BelongsTo
    {
        return $this->belongsTo(self::class, 'mewakili_id');
    }

    /**
     * Berlaku pada tanggal hari ini (WIB), belum dicabut, dan unitnya masih aktif.
     */
    public function scopeBerlaku(Builder $query): Builder
    {
        $hariIni = today('Asia/Jakarta')->toDateString();

        return $query->whereNull('dicabut_pada')
            ->whereDate('mulai', '<=', $hariIni)
            ->where(fn (Builder $q) => $q->whereNull('selesai')->orWhereDate('selesai', '>=', $hariIni))
            ->whereHas('unitKerja', fn (Builder $q) => $q->where('aktif', true));
    }
}
