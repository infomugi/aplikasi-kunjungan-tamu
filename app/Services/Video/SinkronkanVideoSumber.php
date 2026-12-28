<?php

namespace App\Services\Video;

use App\Exceptions\VideoSumberException;
use App\Models\Content\PortalVideo;
use App\Models\Content\VideoSumber;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Menarik video dari satu sumber lalu menyimpannya ke portal_video.
 *
 * Aturan penting:
 * - Hanya baris hasil sinkron (sumber_id terisi) yang dinonaktifkan sebelum upsert.
 * - Fetch gagal tidak menyentuh video lama sama sekali.
 * - Idempoten: upsert berdasarkan (platform, video_id).
 */
class SinkronkanVideoSumber
{
    /**
     * oEmbed TikTok kerap tidak menyertakan thumbnail; kartu depan memakai
     * gambar netral ini agar tidak ada <img> rusak.
     */
    public const THUMBNAIL_PLACEHOLDER = '/assets/image/video-placeholder.svg';

    private ?string $peringatanEnrichment = null;

    public function __construct(
        private readonly YoutubeVideoService $youtube,
        private readonly TiktokVideoService $tiktok,
    ) {
    }

    public function sinkron(VideoSumber $sumber): int
    {
        $this->peringatanEnrichment = null;

        $lock = Cache::lock('video-sumber:' . $sumber->id, 120);

        if (!$lock->get()) {
            throw new VideoSumberException('Sinkronisasi sumber ini sedang berjalan. Coba lagi sebentar.');
        }

        try {
            $daftar = $this->ambilDaftar($sumber);

            return DB::transaction(function () use ($sumber, $daftar) {
                $jumlah = $this->simpanDaftar($sumber, $daftar);

                $sumber->forceFill([
                    'terakhir_sinkron_at' => now(),
                    'terakhir_status' => 'ok',
                    'pesan_error' => null,
                    'pesan_peringatan' => $this->peringatanEnrichment !== null
                        ? Str::limit($this->peringatanEnrichment, 500, '')
                        : null,
                    'terakhir_jumlah' => $jumlah,
                ])->save();

                $this->rapikanUrutan($sumber->tipe_target);

                return $jumlah;
            });
        } catch (Throwable $e) {
            $pesan = $e instanceof VideoSumberException
                ? $e->getMessage()
                : 'Sinkronisasi gagal karena kesalahan internal. Silakan coba lagi.';

            $sumber->forceFill([
                'terakhir_sinkron_at' => now(),
                'terakhir_status' => 'error',
                'pesan_error' => Str::limit($pesan, 500, ''),
                'pesan_peringatan' => null,
            ])->save();

            if (!$e instanceof VideoSumberException) {
                Log::error('Sinkronisasi video gagal', [
                    'sumber_id' => $sumber->id,
                    'platform' => $sumber->platform,
                    'error' => $e->getMessage(),
                ]);
            }

            throw $e instanceof VideoSumberException ? $e : new VideoSumberException($pesan, 0, $e);
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function ambilDaftar(VideoSumber $sumber): array
    {
        if ($sumber->platform === 'youtube') {
            $channelId = trim((string) $sumber->channel_id);

            if ($channelId === '') {
                $channelId = $this->youtube->resolveChannelId($sumber->handle);
                $sumber->forceFill(['channel_id' => $channelId])->save();
            }

            $daftar = $this->youtube->ambilFeed($channelId);
            $hasil = $this->youtube->lengkapDurasi($daftar);
            $this->peringatanEnrichment = $hasil['peringatan'];

            return $hasil['daftar'];
        }

        if ($sumber->platform === 'tiktok') {
            return $this->tiktok->ambilProfil($sumber->handle);
        }

        throw new VideoSumberException('Platform sumber video tidak dikenali.');
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftar
     */
    private function simpanDaftar(VideoSumber $sumber, array $daftar): int
    {
        PortalVideo::query()
            ->where('sumber_id', $sumber->id)
            ->update(['status_aktif' => false]);

        $jumlah = 0;

        foreach ($daftar as $item) {
            $tersimpan = $this->simpanItem($sumber, $item);

            if ($tersimpan !== null) {
                $jumlah++;
            }
        }

        if ($jumlah === 0 && $daftar !== []) {
            // Batalkan transaksi agar video lama tidak ikut ternonaktifkan.
            throw new VideoSumberException(
                'Feed terbaca, tetapi tidak ada video dengan thumbnail yang valid. Video lama dipertahankan.'
            );
        }

        return $jumlah;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public function simpanItem(VideoSumber $sumber, array $item, ?string $urlPaksa = null, bool $izinkanTanpaThumbnail = false): ?PortalVideo
    {
        $videoId = trim((string) ($item['video_id'] ?? ''));
        $thumbnail = trim((string) ($item['thumbnail'] ?? ''));

        if ($videoId === '') {
            return null;
        }

        if ($thumbnail === '' && $izinkanTanpaThumbnail) {
            $thumbnail = self::THUMBNAIL_PLACEHOLDER;
        }

        if ($thumbnail === '') {
            Log::warning('Video dilewati karena thumbnail kosong', [
                'sumber_id' => $sumber->id,
                'video_id' => $videoId,
            ]);

            return null;
        }

        $data = [
            'tipe' => $sumber->tipe_target,
            'platform' => $sumber->platform,
            'video_id' => Str::limit($videoId, 64, ''),
            'url' => Str::limit($urlPaksa ?? (string) ($item['url'] ?? ''), 500, ''),
            'sumber_id' => $sumber->id,
            'tag' => Str::limit((string) ($item['author'] ?? ''), 100, ''),
            'judul' => Str::limit((string) ($item['judul'] ?? 'Video'), 255, ''),
            'deskripsi' => (string) ($item['deskripsi'] ?? ''),
            'thumbnail' => Str::limit($thumbnail, 500, ''),
            'status_aktif' => true,
            'dipublikasikan_pada' => $item['dipublikasikan_pada'] ?? null,
        ];

        // Jangan pernah mengosongkan durasi lama ketika enrichment gagal/API key tidak ada.
        $durasi = trim((string) ($item['durasi'] ?? ''));

        if ($durasi !== '') {
            $data['durasi'] = Str::limit($durasi, 10, '');
        }

        if (array_key_exists('views', $item) && $item['views'] !== null) {
            $angka = (int) $item['views'];
            $data['jumlah_tayangan_angka'] = $angka;
            $data['jumlah_tayangan'] = self::formatTayangan($angka);
        }

        // Jangan reset likes ke 0 saat feed tidak menyertakan data.
        if (array_key_exists('likes', $item) && $item['likes'] !== null) {
            $data['jumlah_suka'] = (int) $item['likes'];
        }

        return PortalVideo::updateOrCreate(
            ['platform' => $sumber->platform, 'video_id' => $data['video_id']],
            $data
        );
    }

    public function simpanManual(VideoSumber $sumber, array $item, string $url): PortalVideo
    {
        $video = $this->simpanItem($sumber, $item, $url, izinkanTanpaThumbnail: true);

        if ($video === null) {
            throw new VideoSumberException('Video tidak dapat disimpan karena data thumbnail tidak tersedia.');
        }

        $this->rapikanUrutan($sumber->tipe_target);

        return $video;
    }

    /**
     * Urutkan ulang satu section: hasil sinkron dulu (terbaru dipublikasikan),
     * lalu video manual dengan urutan relatif yang dipertahankan. Idempoten.
     */
    public function rapikanUrutan(string $tipe): void
    {
        $sinkron = PortalVideo::query()
            ->where('tipe', $tipe)
            ->where('status_aktif', true)
            ->whereNotNull('sumber_id')
            ->orderByDesc('dipublikasikan_pada')
            ->orderBy('judul')
            ->pluck('id');

        $manual = PortalVideo::query()
            ->where('tipe', $tipe)
            ->where('status_aktif', true)
            ->whereNull('sumber_id')
            ->orderBy('urutan')
            ->orderBy('dibuat_pada')
            ->pluck('id');

        foreach ($sinkron->merge($manual)->values() as $urutan => $id) {
            PortalVideo::query()->whereKey($id)->update(['urutan' => $urutan]);
        }
    }

    public static function formatTayangan(int $angka): string
    {
        if ($angka >= 1_000_000_000) {
            return number_format($angka / 1_000_000_000, 1, ',', '.') . ' miliar tayangan';
        }

        if ($angka >= 1_000_000) {
            return number_format($angka / 1_000_000, 1, ',', '.') . ' jt tayangan';
        }

        if ($angka >= 1_000) {
            return number_format($angka / 1_000, 0, ',', '.') . 'rb tayangan';
        }

        return $angka . ' tayangan';
    }
}