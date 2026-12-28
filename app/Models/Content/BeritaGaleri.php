<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use App\Support\AsetMedia;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BeritaGaleri extends ModelDasar
{
    protected $table = 'media_berita_galeri';

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function berita(): BelongsTo
    {
        return $this->belongsTo(Berita::class, 'berita_id');
    }

    /**
     * URL siap pakai untuk ditampilkan di admin maupun portal.
     *
     * Path disk dilayani lewat rute stream `/gambar/berita-galeri/{id}`: signed
     * URL 7 hari memuat `X-Amz-Credential` dan bocor ke HTML publik + JSON
     * `window.PORTAL_DATA`. URL eksternal dan path mentah tetap dikembalikan
     * apa adanya, sama seperti sebelumnya.
     *
     * Foto milik artikel yang belum terbit diarahkan ke rute stream backend
     * `admin.gambar.pratinjau` (0a) — rute publik menolak artikel induk non-terbit.
     */
    public function getUrlAttribute(): string
    {
        if (empty($this->path)) {
            return '';
        }

        if (str_starts_with($this->path, 'http://') || str_starts_with($this->path, 'https://')) {
            return $this->path;
        }

        // Relasi induk tidak selalu ikut termuat: bila status tidak diketahui,
        // pakai rute publik agar tampilan portal tidak berubah.
        $induk = $this->relationLoaded('berita') ? $this->berita : null;
        $terbit = $induk === null || $induk->status_publikasi === 'published';

        return AsetMedia::urlAset(
            'berita.galeri.gambar',
            ['id' => (string) $this->id],
            $terbit ? null : 'admin.gambar.pratinjau',
            ['jenis' => 'berita-galeri', 'id' => (string) $this->id],
            $this->diperbarui_pada ?? $this->dibuat_pada
        ) ?? $this->path;
    }
}