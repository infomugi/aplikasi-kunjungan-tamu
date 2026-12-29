<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitKerja extends ModelDasar
{
    protected $table = 'ref_unit_kerja';

    /** Unit puncak; pimpinan di unit ini melihat semua kunjungan. */
    public const SETDA = 'setda';

    public const JENIS = [
        'setda' => 'Sekretariat Daerah',
        'asisten' => 'Asisten',
        'bagian' => 'Bagian Setda',
        'opd' => 'OPD',
        'kecamatan' => 'Kecamatan',
        'lainnya' => 'Lainnya',
    ];

    protected $casts = ['aktif' => 'boolean'];

    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'induk_id');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'induk_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Id unit beserta seluruh unit di bawahnya. Aman bila data terlanjur melingkar.
     *
     * @param  array<int, string>  $ids
     * @return array<int, string>
     */
    public static function denganTurunan(array $ids): array
    {
        $semua = array_fill_keys($ids, true);
        $lapis = $ids;

        while ($lapis !== []) {
            $lapis = static::query()->whereIn('induk_id', $lapis)->pluck('id')
                ->reject(fn (string $id) => isset($semua[$id]))->values()->all();
            $semua += array_fill_keys($lapis, true);
        }

        return array_keys($semua);
    }
}
