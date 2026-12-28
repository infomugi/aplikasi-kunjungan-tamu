<?php

namespace Tests\Feature;

use App\Models\Content\PortalVideo;
use App\Support\PortalData;
use Tests\TestCase;

class VideoBerandaTest extends TestCase
{
    public function test_payload_portal_memuat_platform_video_id_dan_url(): void
    {
        PortalVideo::create([
            'tipe' => 'spotlight',
            'judul' => 'Video Integrasi YouTube',
            'deskripsi' => 'Uji payload',
            'thumbnail' => 'https://i.ytimg.com/vi/vid-yt-123/hqdefault.jpg',
            'durasi' => null,
            'jumlah_tayangan' => '1rb tayangan',
            'jumlah_tayangan_angka' => 1000,
            'urutan' => -1,
            'status_aktif' => true,
            'platform' => 'youtube',
            'video_id' => 'vid-yt-123',
            'url' => 'https://www.youtube.com/watch?v=vid-yt-123',
        ]);

        $payload = PortalData::videoJson('spotlight');

        $this->assertSame('youtube', $payload[0]['platform']);
        $this->assertSame('vid-yt-123', $payload[0]['videoId']);
        $this->assertSame('https://www.youtube.com/watch?v=vid-yt-123', $payload[0]['url']);
    }

    public function test_beranda_merender_video_hasil_sinkron_dan_payload(): void
    {
        PortalVideo::create([
            'tipe' => 'spotlight',
            'judul' => 'Video Integrasi YouTube',
            'deskripsi' => 'Uji render',
            'thumbnail' => 'https://i.ytimg.com/vi/vid-yt-123/hqdefault.jpg',
            'durasi' => null,
            'jumlah_tayangan' => '1rb tayangan',
            'jumlah_tayangan_angka' => 1000,
            'urutan' => -1,
            'status_aktif' => true,
            'platform' => 'youtube',
            'video_id' => 'vid-yt-123',
            'url' => 'https://www.youtube.com/watch?v=vid-yt-123',
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Video Integrasi YouTube');
        $response->assertSee('"platform":"youtube"', false);
        $response->assertSee('"videoId":"vid-yt-123"', false);
    }

    public function test_shorts_dibatasi_sepuluh_item_agar_layout_tidak_melebar(): void
    {
        for ($i = 0; $i < 12; $i++) {
            PortalVideo::create([
                'tipe' => 'short',
                'judul' => 'Short Uji ' . $i,
                'thumbnail' => 'https://i.ytimg.com/vi/short-' . $i . '/hqdefault.jpg',
                'durasi' => null,
                'jumlah_tayangan' => '0 tayangan',
                'urutan' => $i + 20,
                'status_aktif' => true,
                'platform' => 'youtube',
                'video_id' => 'short-' . $i,
            ]);
        }

        $this->assertCount(10, PortalData::videoJson('short', 10));
        $this->assertCount(10, PortalData::layout()['shorts']);
    }
}