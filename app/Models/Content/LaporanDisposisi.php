<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanDisposisi extends ModelDasar
{
    protected $table = 'portal_laporan_disposisi';

    public const PRIORITAS = [
        'rendah' => ['label' => 'Rendah', 'variant' => 'neutral'],
        'normal' => ['label' => 'Normal', 'variant' => 'sky'],
        'tinggi' => ['label' => 'Tinggi', 'variant' => 'amber'],
        'segera' => ['label' => 'Segera', 'variant' => 'rose'],
    ];

    public const STATUS = [
        'menunggu' => ['label' => 'Menunggu', 'variant' => 'amber'],
        'diproses' => ['label' => 'Diproses', 'variant' => 'sky'],
        'selesai'  => ['label' => 'Selesai', 'variant' => 'emerald'],
    ];

    protected $casts = [
        'batas_waktu' => 'date',
    ];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanWarga::class, 'laporan_id');
    }

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(LaporanTindakLanjut::class, 'disposisi_id')->latest('dibuat_pada');
    }

    public function sudahLewatBatas(): bool
    {
        return $this->status !== 'selesai'
            && $this->batas_waktu
            && $this->batas_waktu->lt(today('Asia/Jakarta'));
    }
}
