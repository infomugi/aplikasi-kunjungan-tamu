<?php

namespace App\Services\Marketing;

/**
 * Event masuk tidak dapat diproses sekarang karena kontak sedang diklaim
 * pemrosesan lain. Bukan kegagalan bisnis: antrean memberi jeda lalu mencoba
 * lagi, dan jalur inline mengembalikan HTTP 200 agar gateway tidak mengirim
 * ulang event yang sama.
 */
class MarketingSibuk extends \RuntimeException
{
    public string $kontakId = '';

    public static function buat(string $kontakId): self
    {
        $exception = new self('Percakapan marketing sedang diproses.');
        $exception->kontakId = $kontakId;

        return $exception;
    }
}
