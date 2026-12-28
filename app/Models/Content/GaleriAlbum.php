<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GaleriAlbum extends ModelDasar
{
    protected $table = 'media_galeri_album';

    protected $casts = [
        'tanggal_kegiatan' => 'date',
        'status_tampil' => 'boolean',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriGaleri::class, 'kategori_id');
    }

    public function foto(): HasMany
    {
        return $this->hasMany(GaleriFoto::class, 'album_id')->orderBy('urutan', 'asc');
    }

    public function getSampulUrlAttribute(): string
    {
        if (empty($this->gambar_sampul)) {
            return 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800';
        }

        if (str_starts_with($this->gambar_sampul, 'http://') || str_starts_with($this->gambar_sampul, 'https://')) {
            return $this->gambar_sampul;
        }

        return app(\App\Services\StorageService::class)->getTemporaryUrl($this->gambar_sampul) 
            ?? 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800';
    }
}
