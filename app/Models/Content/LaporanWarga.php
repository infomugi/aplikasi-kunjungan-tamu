<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use App\Services\StorageService;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanWarga extends ModelDasar
{
    protected $table = 'portal_laporan_warga';

    protected $casts = [
        'tanggal_kejadian' => 'date',
        'sembunyikan_identitas' => 'boolean',
    ];

    public function scopeBaru($query)
    {
        return $query->where('status', 'baru');
    }

    public function disposisi(): HasMany
    {
        return $this->hasMany(LaporanDisposisi::class, 'laporan_id')->latest('dibuat_pada');
    }

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(LaporanTindakLanjut::class, 'laporan_id')->latest('dibuat_pada');
    }

    /**
     * Percakapan WhatsApp yang menjadi sumber laporan ini.
     */
    public function waChat(): BelongsTo
    {
        return $this->belongsTo(WhatsappChat::class, 'wa_chat_id');
    }

    public function getFotoUrlAttribute(): ?string
    {
        if (empty($this->foto_path)) {
            return null;
        }

        return app(StorageService::class)->getTemporaryUrl($this->foto_path);
    }

    /**
     * Semua URL foto laporan: lampiran laporan dan media percakapan WhatsApp.
     *
     * @return array<int, string>
     */
    public function getFotoUrlsAttribute(): array
    {
        $paths = [];

        if (! empty($this->foto_path)) {
            $paths[] = $this->foto_path;
        }

        $chat = $this->waChat;

        if ($chat !== null) {
            $data = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];

            foreach ((array) ($data['foto_paths'] ?? []) as $path) {
                if (is_string($path)) {
                    $paths[] = $path;
                }
            }

            if (is_string($data['foto_path'] ?? null)) {
                $paths[] = $data['foto_path'];
            }

            foreach ($chat->pesan as $pesan) {
                $path = $pesan->payload['media_path'] ?? null;

                if (is_string($path)) {
                    $paths[] = $path;
                }
            }
        }

        $paths = array_values(array_unique(array_filter(array_map('trim', $paths))));
        $storage = app(StorageService::class);

        return array_values(array_filter(array_map(
            fn (string $path) => $storage->getUrl($path),
            $paths
        )));
    }

    /**
     * Titik shareloc pelapor dari percakapan WhatsApp.
     *
     * @return array{lat: float|int|string, lng: float|int|string, alamat?: string}|null
     */
    public function getLokasiPetaAttribute(): ?array
    {
        $chat = $this->waChat;

        if ($chat === null) {
            return null;
        }

        $data = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];
        $lokasi = $data['lokasi_peta'] ?? null;

        if (! is_array($lokasi) || ! isset($lokasi['lat'], $lokasi['lng'])) {
            $lokasi = null;

            foreach ($chat->pesan as $pesan) {
                $kandidat = $pesan->payload['lokasi'] ?? null;

                if (is_array($kandidat) && isset($kandidat['lat'], $kandidat['lng'])) {
                    $lokasi = $kandidat;
                }
            }
        }

        return $lokasi;
    }
}
