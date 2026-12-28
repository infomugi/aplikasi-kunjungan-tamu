<?php

namespace App\Services\Video;

use App\Exceptions\VideoSumberException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * TikTok tanpa OAuth.
 *
 * Ambil daftar video profil bersifat best-effort: halaman publik sering diblokir
 * anti-bot. Kegagalan dikembalikan sebagai pesan jelas, bukan diakali dengan
 * signature/X-Bogus. Alternatif yang didukung: input URL video manual + oEmbed.
 */
class TiktokVideoService
{
    public function normalisasiHandle(string $input): string
    {
        $nilai = trim($input);

        if ($nilai === '') {
            return '';
        }

        $nilai = preg_replace('/[?#].*$/', '', $nilai);

        if (preg_match('#tiktok\.com/@([\w.\-]+)#i', $nilai, $cocok)) {
            return $cocok[1];
        }

        return trim(ltrim($nilai, '@'), '/');
    }

    public function idVideoDariUrl(string $url): ?string
    {
        return preg_match('#/video/(\d{5,})#', $url, $cocok) ? $cocok[1] : null;
    }

    public function urlVideoValid(string $url): bool
    {
        $host = strtolower((string) parse_url(trim($url), PHP_URL_HOST));

        if ($host !== 'tiktok.com' && !str_ends_with($host, '.tiktok.com')) {
            return false;
        }

        return $this->idVideoDariUrl($url) !== null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ambilProfil(string $handle): array
    {
        $handle = $this->normalisasiHandle($handle);

        if ($handle === '') {
            throw new VideoSumberException('Username TikTok wajib diisi.');
        }

        $response = VideoHttp::get('https://www.tiktok.com/@' . rawurlencode($handle));

        if (!$response->successful()) {
            throw new VideoSumberException(
                "Halaman profil TikTok @{$handle} tidak dapat diakses (HTTP {$response->status()}). Tambahkan video lewat URL manual."
            );
        }

        $html = $response->body();
        $daftarMentah = [];

        foreach (['__UNIVERSAL_DATA_FOR_REHYDRATION__', 'SIGI_STATE'] as $idSkrip) {
            if (!preg_match('#<script[^>]+id="' . preg_quote($idSkrip, '#') . '"[^>]*>(.*?)</script>#s', $html, $cocok)) {
                continue;
            }

            $json = json_decode(html_entity_decode($cocok[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);

            if (!is_array($json)) {
                $json = json_decode($cocok[1], true);
            }

            if (is_array($json)) {
                $daftarMentah = $this->cariItemList($json);

                if ($daftarMentah !== []) {
                    break;
                }
            }
        }

        if ($daftarMentah === []) {
            throw new VideoSumberException(
                'Halaman profil TikTok tidak mengembalikan daftar video (kemungkinan diblokir anti-bot). Tambahkan video lewat URL manual.'
            );
        }

        $hasil = [];

        foreach ($daftarMentah as $item) {
            if (!is_array($item)) {
                continue;
            }

            $terpetakan = $this->petakanItem($item, $handle);

            if ($terpetakan !== null) {
                $hasil[] = $terpetakan;
            }
        }

        if ($hasil === []) {
            throw new VideoSumberException(
                'Daftar video TikTok ditemukan tetapi tidak ada yang dapat dibaca. Tambahkan video lewat URL manual.'
            );
        }

        return $hasil;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function petakanItem(array $item, string $handle): ?array
    {
        $videoId = trim((string) ($item['id'] ?? ''));

        if ($videoId === '') {
            return null;
        }

        $video = is_array($item['video'] ?? null) ? $item['video'] : [];
        $thumbnail = (string) ($video['cover'] ?? $video['originCover'] ?? $video['dynamicCover'] ?? '');

        if ($thumbnail === '') {
            $gambar = $item['imagePost']['images'][0]['imageURL']['urlList'][0] ?? '';
            $thumbnail = (string) $gambar;
        }

        $desc = trim((string) ($item['desc'] ?? ''));
        $author = trim((string) ($item['author']['nickname'] ?? '')) ?: $handle;
        $waktu = $item['createTime'] ?? null;

        return [
            'video_id' => $videoId,
            'judul' => $desc !== '' ? $desc : 'Video TikTok',
            'deskripsi' => $desc,
            'thumbnail' => $thumbnail,
            'url' => 'https://www.tiktok.com/@' . $handle . '/video/' . $videoId,
            'dipublikasikan_pada' => is_numeric($waktu) ? CarbonImmutable::createFromTimestamp((int) $waktu) : null,
            'views' => isset($item['stats']['playCount']) ? (int) $item['stats']['playCount'] : 0,
            'likes' => isset($item['stats']['diggCount']) ? (int) $item['stats']['diggCount'] : 0,
            'author' => $author,
        ];
    }

    /**
     * Ambil metadata video tunggal lewat oEmbed resmi (tanpa autentikasi).
     *
     * @return array{video_id: string, judul: string, deskripsi: string, thumbnail: string, url: string, author: string, html: string}
     */
    public function ambilOembed(string $url): array
    {
        $url = trim($url);

        if (!$this->urlVideoValid($url)) {
            throw new VideoSumberException(
                'URL harus berupa tautan video TikTok, contoh https://www.tiktok.com/@akun/video/1234567890.'
            );
        }

        $response = VideoHttp::get('https://www.tiktok.com/oembed', ['url' => $url]);

        if (!$response->successful()) {
            throw new VideoSumberException(
                "Metadata video TikTok tidak dapat diambil (HTTP {$response->status()})."
            );
        }

        $data = $response->json();

        if (!is_array($data)) {
            throw new VideoSumberException('Respons oEmbed TikTok tidak berisi data video yang dikenali.');
        }

        $videoId = $this->idVideoDariUrl($url)
            ?? (string) ($data['embed_product_id'] ?? '');

        // Sejak 2026 oEmbed TikTok sering hanya mengembalikan html + embed_product_id
        // tanpa title/author/thumbnail. Terima bentuk tersebut selama ada salah satu
        // penanda video yang valid.
        if ($videoId === '' || (empty($data['html']) && empty($data['embed_product_id']))) {
            throw new VideoSumberException('Respons oEmbed TikTok tidak berisi data video yang dikenali.');
        }

        $handle = $this->normalisasiHandle($url);
        $judul = trim((string) ($data['title'] ?? ''));
        $judul = $judul !== '' ? $judul : ('Video TikTok @' . ($handle !== '' ? $handle : 'tiktok'));

        return [
            'video_id' => $videoId,
            'judul' => Str::limit($judul, 255, ''),
            'deskripsi' => Str::limit((string) ($data['title'] ?? ''), 1000, ''),
            'thumbnail' => (string) ($data['thumbnail_url'] ?? ''),
            'url' => $url,
            'author' => (string) ($data['author_name'] ?? '') ?: $handle,
            'html' => (string) ($data['html'] ?? ''),
        ];
    }

    /**
     * Telusuri struktur JSON TikTok untuk menemukan itemList.
     *
     * @return array<int, mixed>
     */
    private function cariItemList(array $data): array
    {
        foreach ($data as $kunci => $nilai) {
            if ($kunci === 'itemList' && is_array($nilai) && $nilai !== []) {
                return array_values($nilai);
            }

            if (is_array($nilai)) {
                $hasil = $this->cariItemList($nilai);

                if ($hasil !== []) {
                    return $hasil;
                }
            }
        }

        return [];
    }
}