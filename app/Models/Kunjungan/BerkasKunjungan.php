<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BerkasKunjungan extends ModelDasar
{
    protected $table = 'kunjungan_berkas';

    public const MENUNGGU = 'menunggu';
    public const BERSIH = 'bersih';
    public const TERINFEKSI = 'terinfeksi';
    public const GAGAL = 'gagal';

    protected $casts = ['ukuran' => 'integer'];
    protected $hidden = ['path'];

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_id');
    }
}
