<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use App\Support\AsetMedia;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GaleriFoto extends ModelDasar
{
    /** Gambar cadangan lama, dipertahankan agar tampilan tidak berubah. */
    const FOTO_BAWAAN = 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800';

    protected $table = 'media_galeri_foto';

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function album(): BelongsTo
    {
        return $this->belongsTo(GaleriAlbum::class, 'album_id');
    }

    /**
     * URL foto untuk galeri publik.
     *
     * Path disk diambil dari rute stream `/gambar/foto/{id}` — bukan signed URL
     * 7 hari yang memuat `X-Amz-Credential` di halaman `/galeri`. Kolom
     * `gambar_url` tetap menyimpan path mentah; URL eksternal dibiarkan utuh.
     *
     * Album yang disembunyikan tidak dilayani rute publik (lihat
     * `SeoController::sajiFoto`), jadi di panel admin — `GaleriKelola` selalu
     * eager-load `album` — URL-nya pindah ke rute stream backend
     * `admin.gambar.pratinjau` yang dijaga `auth`+`peran` (0a).
     */
    public function getFotoUrlAttribute(): string
    {
        $gambar = trim((string) ($this->gambar_url ?? ''));

        if ($gambar === '') {
            return self::FOTO_BAWAAN;
        }

        if (str_starts_with($gambar, 'http://') || str_starts_with($gambar, 'https://')) {
            return $gambar;
        }

        // Status album tidak selalu ikut termuat; bila tidak diketahui, pakai
        // rute publik agar tampilan portal tidak berubah.
        $tampil = ! $this->relationLoaded('album') || (bool) ($this->album?->status_tampil ?? true);

        return AsetMedia::urlAset(
            'galeri.foto.gambar',
            ['id' => (string) $this->id],
            $tampil ? null : 'admin.gambar.pratinjau',
            ['jenis' => 'foto', 'id' => (string) $this->id],
            $this->diperbarui_pada ?? $this->dibuat_pada
        ) ?? self::FOTO_BAWAAN;
    }
}
