<?php

namespace App\Services\Video;

use App\Exceptions\VideoSumberException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Klien HTTP bersama untuk pengambilan data YouTube/TikTok.
 * Semua kegagalan koneksi diterjemahkan menjadi pesan Indonesia yang aman ditampilkan.
 */
class VideoHttp
{
    public const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

    public static function get(string $url, array $query = []): Response
    {
        try {
            return Http::withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'id-ID,id;q=0.9,en;q=0.8',
            ])
                ->connectTimeout(6)
                ->timeout(15)
                ->retry(2, 200)
                ->get($url, $query);
        } catch (Throwable $e) {
            $host = parse_url($url, PHP_URL_HOST) ?: $url;

            throw new VideoSumberException(
                "Tidak dapat menghubungi {$host}. Periksa koneksi server lalu coba lagi.",
                0,
                $e
            );
        }
    }
}