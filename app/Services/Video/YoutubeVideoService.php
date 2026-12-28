<?php

namespace App\Services\Video;

use App\Exceptions\VideoSumberException;
use App\Models\Core\PengaturanSitus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * YouTube tanpa OAuth:
 * - Resolve @handle ke channel ID dari halaman publik.
 * - Ambil video terbaru dari RSS feed (maksimal 15 entri, tanpa durasi).
 * - Durasi bersifat opsional lewat YouTube Data API v3 bila API key tersedia.
 */
class YoutubeVideoService
{
    private const POLA_CHANNEL_ID = '/^UC[\w-]{22}$/';

    private const ENDPOINT_API_VIDEOS = 'https://www.googleapis.com/youtube/v3/videos';

    public function normalisasiHandle(string $input): string
    {
        $nilai = trim($input);

        if ($nilai === '') {
            return '';
        }

        $nilai = preg_replace('/[?#].*$/', '', $nilai);

        if (preg_match('#(?:youtube\.com|youtu\.be)/#i', $nilai)) {
            if (preg_match('#/channel/(UC[\w-]{22})#i', $nilai, $cocok)) {
                return $cocok[1];
            }

            if (preg_match('#/@([\w.\-]+)#u', $nilai, $cocok)) {
                return $cocok[1];
            }

            if (preg_match('#/(?:c|user)/([\w.\-]+)#u', $nilai, $cocok)) {
                return $cocok[1];
            }
        }

        return trim(ltrim($nilai, '@'), '/');
    }

    public function adalahChannelId(string $nilai): bool
    {
        return (bool) preg_match(self::POLA_CHANNEL_ID, $nilai);
    }

    public function resolveChannelId(string $handleAtauChannel): string
    {
        $nilai = $this->normalisasiHandle($handleAtauChannel);

        if ($this->adalahChannelId($nilai)) {
            return $nilai;
        }

        if ($nilai === '') {
            throw new VideoSumberException('Handle channel YouTube wajib diisi.');
        }

        $response = VideoHttp::get('https://www.youtube.com/@' . rawurlencode($nilai));

        if (!$response->successful()) {
            throw new VideoSumberException(
                "Halaman channel YouTube @{$nilai} tidak dapat diakses (HTTP {$response->status()})."
            );
        }

        $html = $response->body();

        if (preg_match('/"externalId":"(UC[\w-]{22})"/', $html, $cocok)) {
            return $cocok[1];
        }

        if (preg_match('#/channel/(UC[\w-]{22})#', $html, $cocok)) {
            return $cocok[1];
        }

        throw new VideoSumberException(
            "Channel YouTube @{$nilai} tidak ditemukan. Periksa kembali handle atau isi Channel ID manual."
        );
    }

    /**
     * @return array<int, array{
     *     video_id: string, judul: string, deskripsi: string, thumbnail: string,
     *     url: string, dipublikasikan_pada: CarbonImmutable, views: int|null,
     *     likes: int|null, author: string
     * }>
     */
    public function ambilFeed(string $channelId): array
    {
        if (!$this->adalahChannelId($channelId)) {
            throw new VideoSumberException('Channel ID YouTube tidak valid (harus diawali UC dan 24 karakter).');
        }

        $response = VideoHttp::get('https://www.youtube.com/feeds/videos.xml', [
            'channel_id' => $channelId,
        ]);

        if (!$response->successful()) {
            throw new VideoSumberException(
                "Feed YouTube tidak dapat diambil (HTTP {$response->status()})."
            );
        }

        $xml = @simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);

        if ($xml === false) {
            throw new VideoSumberException('Format feed YouTube tidak dikenali.');
        }

        $daftar = [];

        foreach ($xml->entry as $entri) {
            $yt = $entri->children('http://www.youtube.com/xml/schemas/2015');
            $media = $entri->children('http://search.yahoo.com/mrss/');
            $grup = $media->group;

            $videoId = trim((string) $yt->videoId);

            if ($videoId === '') {
                continue;
            }

            $thumbnail = '';
            if (isset($grup->thumbnail)) {
                $atribut = $grup->thumbnail->attributes();
                $thumbnail = (string) ($atribut['url'] ?? '');
            }

            $views = null;
            if (isset($grup->community->statistics)) {
                $atribut = $grup->community->statistics->attributes();
                if (isset($atribut['views']) && is_numeric((string) $atribut['views'])) {
                    $views = (int) $atribut['views'];
                }
            }

            $likes = null;
            if (isset($grup->community->starRating)) {
                $atribut = $grup->community->starRating->attributes();
                if (isset($atribut['count']) && is_numeric((string) $atribut['count'])) {
                    $likes = (int) $atribut['count'];
                }
            }

            $tautan = (string) ($entri->link->attributes()['href'] ?? '');
            $terbit = trim((string) $entri->published);

            $daftar[] = [
                'video_id' => $videoId,
                'judul' => html_entity_decode(trim((string) $entri->title), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'deskripsi' => html_entity_decode(trim((string) $grup->description), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'thumbnail' => $thumbnail,
                'url' => $tautan !== '' ? $tautan : "https://www.youtube.com/watch?v={$videoId}",
                'dipublikasikan_pada' => $terbit !== ''
                    ? CarbonImmutable::parse($terbit)
                    : CarbonImmutable::now(),
                'views' => $views,
                'likes' => $likes,
                'author' => trim((string) ($entri->author->name ?? '')),
            ];
        }

        if ($daftar === []) {
            // Jangan anggap sukses: feed kosong dapat berarti halaman berubah,
            // dan menandai sukses akan menonaktifkan seluruh video lama.
            throw new VideoSumberException(
                'Feed YouTube tidak berisi video. Video lama dipertahankan; periksa kembali Channel ID.'
            );
        }

        return $daftar;
    }

    /**
     * Lengkapi durasi item feed lewat YouTube Data API v3 (opsional).
     *
     * Tidak pernah melempar exception fatal: kegagalan enrichment hanya
     * menghasilkan peringatan agar sinkronisasi tetap berjalan.
     *
     * @param  array<int, array<string, mixed>>  $daftar
     * @return array{daftar: array<int, array<string, mixed>>, peringatan: string|null}
     */
    public function lengkapDurasi(array $daftar): array
    {
        if ($daftar === []) {
            return ['daftar' => $daftar, 'peringatan' => null];
        }

        $kunci = $this->kunciApi();

        if ($kunci === '') {
            return ['daftar' => $daftar, 'peringatan' => null];
        }

        $idUnik = [];

        foreach ($daftar as $item) {
            $id = trim((string) ($item['video_id'] ?? ''));

            if ($id !== '') {
                $idUnik[$id] = true;
            }
        }

        if ($idUnik === []) {
            return ['daftar' => $daftar, 'peringatan' => null];
        }

        $peta = [];
        $peringatan = null;

        // Maksimal 50 id per panggilan; feed RSS hanya 15 sehingga normalnya 1 panggilan.
        foreach (array_chunk(array_keys($idUnik), 50) as $potongan) {
            try {
                $peta += $this->panggilApiDurasi($potongan, $kunci);
            } catch (VideoSumberException $e) {
                $peringatan = $e->getMessage();

                break;
            }
        }

        foreach ($daftar as &$item) {
            $id = trim((string) ($item['video_id'] ?? ''));

            if ($id !== '' && !empty($peta[$id])) {
                $item['durasi'] = $peta[$id];
            }
        }

        unset($item);

        return ['daftar' => $daftar, 'peringatan' => $peringatan];
    }

    /**
     * Parser ISO 8601 durasi YouTube menjadi MM:SS atau H:MM:SS.
     * P0D/PT0S (live/premiere) dan nilai tidak valid menjadi null.
     */
    public static function formatDurasiIso(?string $iso): ?string
    {
        $nilai = strtoupper(trim((string) $iso));

        if ($nilai === '' || !preg_match('/^P(?:(\d+)W)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/', $nilai, $cocok)) {
            return null;
        }

        $minggu = (int) ($cocok[1] ?? 0);
        $hari = (int) ($cocok[2] ?? 0);
        $jam = (int) ($cocok[3] ?? 0);
        $menit = (int) ($cocok[4] ?? 0);
        $detik = (int) ($cocok[5] ?? 0);

        $totalDetik = ((($minggu * 7 + $hari) * 24 + $jam) * 3600) + ($menit * 60) + $detik;

        if ($totalDetik <= 0) {
            return null;
        }

        $totalJam = intdiv($totalDetik, 3600);

        if ($totalJam > 0) {
            $hasil = sprintf(
                '%d:%02d:%02d',
                $totalJam,
                intdiv($totalDetik % 3600, 60),
                $totalDetik % 60
            );
        } else {
            $hasil = sprintf('%02d:%02d', intdiv($totalDetik, 60), $totalDetik % 60);
        }

        return strlen($hasil) <= 10 ? $hasil : null;
    }

    /**
     * Prioritas key: pengaturan situs (admin) lalu environment.
     * Nilai key tidak pernah dicetak atau di-log.
     */
    private function kunciApi(): string
    {
        $dariPengaturan = '';

        try {
            if (Schema::hasTable('sys_pengaturan_situs')) {
                $dariPengaturan = trim((string) PengaturanSitus::ambil('youtube_api_key', ''));
            }
        } catch (Throwable $e) {
            $dariPengaturan = '';
        }

        if ($dariPengaturan !== '') {
            return $dariPengaturan;
        }

        return trim((string) config('services.youtube.key', ''));
    }

    /**
     * @param  array<int, string>  $videoIds
     * @return array<string, string>
     */
    private function panggilApiDurasi(array $videoIds, string $kunci): array
    {
        $kueri = [
            'part' => 'contentDetails',
            'id' => implode(',', $videoIds),
            'key' => $kunci,
        ];

        $respons = null;

        // Retry 1x khusus gangguan jaringan/5xx; 4xx tidak diulang.
        for ($percobaan = 1; $percobaan <= 2; $percobaan++) {
            try {
                $respons = Http::withHeaders(['Accept' => 'application/json'])
                    ->connectTimeout(6)
                    ->timeout(15)
                    ->get(self::ENDPOINT_API_VIDEOS, $kueri);
            } catch (Throwable $e) {
                if ($percobaan === 1) {
                    usleep(200_000);

                    continue;
                }

                throw new VideoSumberException('Durasi tidak tersedia: YouTube API tidak dapat dihubungi.');
            }

            if ($respons->serverError() && $percobaan === 1) {
                usleep(200_000);

                continue;
            }

            break;
        }

        if (!$respons instanceof Response) {
            throw new VideoSumberException('Durasi tidak tersedia: YouTube API tidak dapat dihubungi.');
        }

        if (!$respons->successful()) {
            throw new VideoSumberException($this->pesanGagalApi($respons));
        }

        $data = $respons->json();

        if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
            throw new VideoSumberException('Durasi tidak tersedia: respons YouTube API tidak dapat dibaca.');
        }

        $peta = [];

        foreach ($data['items'] as $item) {
            if (!is_array($item)) {
                continue;
            }

            $id = trim((string) ($item['id'] ?? ''));
            $iso = (string) ($item['contentDetails']['duration'] ?? '');
            $durasi = self::formatDurasiIso($iso);

            if ($id !== '' && $durasi !== null) {
                $peta[$id] = $durasi;
            }
        }

        return $peta;
    }

    private function pesanGagalApi(Response $respons): string
    {
        $data = $respons->json();
        $alasan = '';
        $pesan = '';
        $status = '';

        if (is_array($data)) {
            $alasan = (string) ($data['error']['errors'][0]['reason'] ?? $data['error']['details'][0]['reason'] ?? '');
            $pesan = (string) ($data['error']['message'] ?? '');
            $status = (string) ($data['error']['status'] ?? '');
        }

        $gabungan = strtolower($alasan . ' ' . $pesan . ' ' . $status);

        if (str_contains($gabungan, 'keyinvalid')
            || str_contains($gabungan, 'api_key_invalid')
            || str_contains($gabungan, 'invalid api key')
            || str_contains($gabungan, 'api key not valid')
        ) {
            return 'Durasi tidak tersedia: API key YouTube ditolak (keyInvalid).';
        }

        if (str_contains($gabungan, 'quota')
            || str_contains($gabungan, 'dailylimit')
            || str_contains($gabungan, 'ratelimit')
            || str_contains($gabungan, 'resource_exhausted')
        ) {
            return 'Durasi tidak tersedia: kuota YouTube API habis. Coba lagi nanti.';
        }

        return "Durasi tidak tersedia: YouTube API mengembalikan HTTP {$respons->status()}.";
    }
}