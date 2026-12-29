<?php

namespace App\Services\Kunjungan;

use App\Models\Kunjungan\Jadwal;
use App\Models\Kunjungan\KontakTamu;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Token undangan dibentuk dengan HMAC dari id jadwal, jadi basis data cukup
 * menyimpan hash-nya dan undangan tetap bisa dikirim ulang. Jadwal baru punya id
 * baru, sehingga token lama otomatis gugur.
 */
class TokenQrService
{
    public function token(string $jadwalId): string
    {
        return rtrim(strtr(base64_encode(hash_hmac('sha256', 'undangan|'.$jadwalId, KontakTamu::kunciHash(), true)), '+/', '-_'), '=');
    }

    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public function cari(string $token): ?Jadwal
    {
        return Jadwal::with('kunjungan.instansi', 'ruang', 'kehadiran')
            ->where('token_qr_hash', $this->hash(trim($token)))->where('aktif', true)->first();
    }

    public function svg(string $token): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(260, 2), new SvgImageBackEnd)))->writeString($token);

        return trim(substr($svg, (int) strpos($svg, '<svg')));
    }
}
