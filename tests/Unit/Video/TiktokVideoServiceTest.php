<?php

namespace Tests\Unit\Video;

use App\Exceptions\VideoSumberException;
use App\Services\Video\TiktokVideoService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TiktokVideoServiceTest extends TestCase
{
    public function test_normalisasi_handle_dan_url_video(): void
    {
        $layanan = new TiktokVideoService();

        $this->assertSame('jabaristimewa', $layanan->normalisasiHandle('@jabaristimewa'));
        $this->assertSame('jabaristimewa', $layanan->normalisasiHandle('https://www.tiktok.com/@jabaristimewa?lang=id'));

        $this->assertSame('1234567890', $layanan->idVideoDariUrl('https://www.tiktok.com/@akun/video/1234567890'));
        $this->assertNull($layanan->idVideoDariUrl('https://www.tiktok.com/@akun'));

        $this->assertTrue($layanan->urlVideoValid('https://www.tiktok.com/@akun/video/1234567890'));
        $this->assertTrue($layanan->urlVideoValid('https://m.tiktok.com/@akun/video/1234567890'));
        $this->assertFalse($layanan->urlVideoValid('https://evil.com/@akun/video/1234567890'));
        $this->assertFalse($layanan->urlVideoValid('https://www.tiktok.com/@akun'));
    }

    public function test_oembed_memetakan_judul_dan_thumbnail(): void
    {
        Http::fake([
            'https://www.tiktok.com/oembed*' => Http::response([
                'title' => 'Kuliner Sunda Legendaris',
                'author_name' => 'Jabar Istimewa',
                'thumbnail_url' => 'https://p16-sign.tiktokcdn.com/foto.jpg',
                'html' => '<iframe src="https://www.tiktok.com/player/v1/1234567890"></iframe>',
            ], 200),
        ]);

        $data = (new TiktokVideoService())->ambilOembed('https://www.tiktok.com/@akun/video/1234567890');

        $this->assertSame('1234567890', $data['video_id']);
        $this->assertSame('Kuliner Sunda Legendaris', $data['judul']);
        $this->assertSame('Jabar Istimewa', $data['author']);
        $this->assertSame('https://p16-sign.tiktokcdn.com/foto.jpg', $data['thumbnail']);
    }

    public function test_oembed_tanpa_judul_dan_thumbnail_tetap_diterima(): void
    {
        Http::fake([
            'https://www.tiktok.com/oembed*' => Http::response([
                'version' => '1.0',
                'type' => 'video',
                'html' => '<iframe src="https://www.tiktok.com/player/v1/7137423965982440709"></iframe>',
                'provider_url' => 'https://www.tiktok.com',
                'provider_name' => 'TikTok',
                'embed_product_id' => '7137423965982440709',
                'embed_type' => 'video',
            ], 200),
        ]);

        $data = (new TiktokVideoService())->ambilOembed('https://www.tiktok.com/@khaby.lame/video/7137423965982440709');

        $this->assertSame('7137423965982440709', $data['video_id']);
        $this->assertSame('Video TikTok @khaby.lame', $data['judul']);
        $this->assertSame('khaby.lame', $data['author']);
        $this->assertSame('', $data['thumbnail']);
    }

    public function test_oembed_tanpa_penanda_video_ditolak(): void
    {
        Http::fake([
            'https://www.tiktok.com/oembed*' => Http::response(['version' => '1.0'], 200),
        ]);

        $this->expectException(VideoSumberException::class);

        (new TiktokVideoService())->ambilOembed('https://www.tiktok.com/@akun/video/1234567890');
    }

    public function test_oembed_menolak_host_selain_tiktok(): void
    {
        Http::fake();

        $this->expectException(VideoSumberException::class);

        (new TiktokVideoService())->ambilOembed('https://evil.com/@akun/video/1234567890');
    }

    public function test_profil_tanpa_data_memberi_pesan_jelas(): void
    {
        Http::fake([
            'https://www.tiktok.com/@jabaristimewa' => Http::response('<html><body>Silakan verifikasi</body></html>', 200),
        ]);

        try {
            (new TiktokVideoService())->ambilProfil('@jabaristimewa');
            $this->fail('Seharusnya melempar VideoSumberException.');
        } catch (VideoSumberException $e) {
            $this->assertStringContainsString('diblokir', $e->getMessage());
            $this->assertStringContainsString('URL manual', $e->getMessage());
        }
    }

    public function test_profil_memetakan_item_list_bila_tersedia(): void
    {
        $payload = [
            '__DEFAULT_SCOPE__' => [
                'webapp.user-detail' => [
                    'userInfo' => [
                        'itemList' => [
                            [
                                'id' => '987654321',
                                'desc' => 'Pesona Rancabali',
                                'createTime' => 1795000000,
                                'stats' => ['playCount' => 84000, 'diggCount' => 3150],
                                'author' => ['nickname' => 'Jabar Istimewa'],
                                'video' => ['cover' => 'https://p16-sign.tiktokcdn.com/cover.jpg'],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $html = '<html><script id="__UNIVERSAL_DATA_FOR_REHYDRATION__" type="application/json">'
            . json_encode($payload)
            . '</script></html>';

        Http::fake([
            'https://www.tiktok.com/@jabaristimewa' => Http::response($html, 200),
        ]);

        $daftar = (new TiktokVideoService())->ambilProfil('jabaristimewa');

        $this->assertCount(1, $daftar);
        $this->assertSame('987654321', $daftar[0]['video_id']);
        $this->assertSame('Pesona Rancabali', $daftar[0]['judul']);
        $this->assertSame(84000, $daftar[0]['views']);
        $this->assertSame('https://p16-sign.tiktokcdn.com/cover.jpg', $daftar[0]['thumbnail']);
    }
}