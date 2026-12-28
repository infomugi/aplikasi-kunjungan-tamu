<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use App\Services\StorageService;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappPesan extends ModelDasar
{
    protected $table = 'portal_laporan_wa_pesan';

    public const ARAH_MASUK = 'masuk';
    public const ARAH_KELUAR = 'keluar';

    protected $casts = [
        'payload' => 'array',
    ];

    public function chat(): BelongsTo
    {
        return $this->belongsTo(WhatsappChat::class, 'chat_id');
    }

    /**
     * URL gambar yang diterima dari WhatsApp.
     */
    public function getMediaUrlAttribute(): ?string
    {
        $path = $this->payload['media_path'] ?? null;

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return app(StorageService::class)->getUrl($path);
    }

    /**
     * Titik shareloc pada pesan.
     *
     * @return array{lat: float|int|string, lng: float|int|string, alamat?: string}|null
     */
    public function getLokasiPetaAttribute(): ?array
    {
        $lokasi = $this->payload['lokasi'] ?? null;

        if (! is_array($lokasi) || ! isset($lokasi['lat'], $lokasi['lng'])) {
            return null;
        }

        return $lokasi;
    }
}
