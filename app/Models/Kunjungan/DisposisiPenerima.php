<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisposisiPenerima extends ModelDasar
{
    protected $table = 'kunjungan_disposisi_penerima';

    public const TERKIRIM = 'TERKIRIM';
    public const DITERIMA = 'DITERIMA';
    public const DIKEMBALIKAN = 'DIKEMBALIKAN';
    public const DITARIK = 'DITARIK';
    public const SELESAI = 'SELESAI';

    public const KOORDINATOR = 'koordinator';
    public const PENDUKUNG = 'pendukung';

    protected $casts = ['dibaca_pada' => 'datetime', 'ditanggapi_pada' => 'datetime'];

    public function disposisi(): BelongsTo
    {
        return $this->belongsTo(Disposisi::class, 'disposisi_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }
}
