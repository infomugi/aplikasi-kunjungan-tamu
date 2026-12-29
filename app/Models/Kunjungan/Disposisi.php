<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use App\Models\Core\Pengguna;
use App\Support\Kunjungan\AksesKunjungan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Disposisi extends ModelDasar
{
    protected $table = 'kunjungan_disposisi';

    protected $casts = ['batas_waktu' => 'date', 'dikirim_pada' => 'datetime'];

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_id');
    }

    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'induk_id');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengirim_id');
    }

    public function penerima(): HasMany
    {
        return $this->hasMany(DisposisiPenerima::class, 'disposisi_id');
    }

    /**
     * Isi disposisi yang boleh dibaca. Konsep (belum dikirim) hanya terlihat
     * oleh pimpinan dan stafnya.
     */
    public function scopeTerlihatOleh(Builder $query, Pengguna $pengguna): Builder
    {
        $query->whereHas('kunjungan', fn (Builder $q) => AksesKunjungan::batasi($q, $pengguna, denganResepsionis: false));

        if (! AksesKunjungan::punyaPeran($pengguna, Penugasan::PIMPINAN, Penugasan::STAF_PIMPINAN)) {
            $query->whereNotNull('dikirim_pada');
        }

        return $query;
    }
}
