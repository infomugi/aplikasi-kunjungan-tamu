<?php

namespace Tests\Unit\Video;

use App\Services\Video\YoutubeVideoService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class YoutubeVideoServiceTest extends TestCase
{
    private function kanalId(): string
    {
        return 'UC' . str_repeat('a', 22);
    }

    public function test_normalisasi_handle_dari_berbagai_bentuk_input(): void
    {
        $layanan = new YoutubeVideoService();

        $this->assertSame('JabarIstimewa', $layanan->normalisasiHandle('@JabarIstimewa'));
        $this->assertSame('JabarIstimewa', $layanan->normalisasiHandle('  JabarIstimewa  '));
        $this->assertSame('JabarIstimewa', $layanan->normalisasiHandle('https://www.youtube.com/@JabarIstimewa'));
        $this->assertSame('JabarIstimewa', $layanan->normalisasiHandle('https://www.youtube.com/@JabarIstimewa/videos?view=0'));
        $this->assertSame($this->kanalId(), $layanan->normalisasiHandle('https://www.youtube.com/channel/' . $this->kanalId()));
        $this->assertSame('JabarTV', $layanan->normalisasiHandle('https://www.youtube.com/c/JabarTV'));
        $this->assertSame('', $layanan->normalisasiHandle('   '));
    }

    public function test_resolve_channel_id_dari_halaman_handle(): void
    {
        Http::fake([
            'https://www.youtube.com/@JabarIstimewa' => Http::response(
                '<html><script>{"externalId":"' . $this->kanalId() . '"}</script></html>',
                200
            ),
        ]);

        $layanan = new YoutubeVideoService();

        $this->assertSame($this->kanalId(), $layanan->resolveChannelId('@JabarIstimewa'));
    }

    public function test_resolve_channel_id_langsung_saat_input_sudah_channel_id(): void
    {
        Http::fake();

        $layanan = new YoutubeVideoService();

        $this->assertSame($this->kanalId(), $layanan->resolveChannelId($this->kanalId()));
        Http::assertNothingSent();
    }

    public function test_parser_rss_memetakan_metadata_video(): void
    {
        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($this->fixtureRss(), 200),
        ]);

        $daftar = (new YoutubeVideoService())->ambilFeed($this->kanalId());

        $this->assertCount(2, $daftar);

        $pertama = $daftar[0];
        $this->assertSame('abc123', $pertama['video_id']);
        $this->assertSame('Highlight Persib & Persebaya', $pertama['judul']);
        $this->assertSame('https://i.ytimg.com/vi/abc123/hqdefault.jpg', $pertama['thumbnail']);
        $this->assertSame(184000, $pertama['views']);
        $this->assertSame(120, $pertama['likes']);
        $this->assertSame('Jabar Istimewa', $pertama['author']);
        $this->assertSame('Deskripsi video pertama', $pertama['deskripsi']);
        $this->assertSame('2026-11-27', $pertama['dipublikasikan_pada']->format('Y-m-d'));

        $this->assertNull($daftar[1]['views']);
        $this->assertNull($daftar[1]['likes']);
    }

    public function test_feed_kosong_dianggap_gagal_agar_video_lama_tidak_terhapus(): void
    {
        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response(
                '<?xml version="1.0"?><feed xmlns="http://www.w3.org/2005/Atom"></feed>',
                200
            ),
        ]);

        $this->expectException(\App\Exceptions\VideoSumberException::class);

        (new YoutubeVideoService())->ambilFeed($this->kanalId());
    }

    public function test_parser_durasi_iso_8601(): void
    {
        $this->assertSame('04:32', YoutubeVideoService::formatDurasiIso('PT4M32S'));
        $this->assertSame('00:45', YoutubeVideoService::formatDurasiIso('PT45S'));
        $this->assertSame('1:02:03', YoutubeVideoService::formatDurasiIso('PT1H2M3S'));
        $this->assertSame('26:00:00', YoutubeVideoService::formatDurasiIso('P1DT2H'));
        $this->assertSame('1:30:00', YoutubeVideoService::formatDurasiIso('PT90M'));
        $this->assertNull(YoutubeVideoService::formatDurasiIso('P0D'));
        $this->assertNull(YoutubeVideoService::formatDurasiIso('PT0S'));
        $this->assertNull(YoutubeVideoService::formatDurasiIso(''));
        $this->assertNull(YoutubeVideoService::formatDurasiIso('bukan-durasi'));
    }

    public function test_lengkap_durasi_tanpa_key_tidak_memanggil_googleapis(): void
    {
        config(['services.youtube.key' => '']);
        \App\Models\Core\PengaturanSitus::simpan('youtube_api_key', null, 'video');
        Http::fake();

        $hasil = (new YoutubeVideoService())->lengkapDurasi([
            ['video_id' => 'abc123'],
            ['video_id' => 'def456'],
        ]);

        $this->assertNull($hasil['peringatan']);
        $this->assertArrayNotHasKey('durasi', $hasil['daftar'][0]);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'googleapis'));
    }

    public function test_lengkap_durasi_dengan_key_mengisi_durasi(): void
    {
        config(['services.youtube.key' => 'kunci-env-uji']);

        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [
                    ['id' => 'abc123', 'contentDetails' => ['duration' => 'PT4M32S']],
                    ['id' => 'def456', 'contentDetails' => ['duration' => 'PT45S']],
                ],
            ], 200),
        ]);

        $hasil = (new YoutubeVideoService())->lengkapDurasi([
            ['video_id' => 'abc123'],
            ['video_id' => 'def456'],
        ]);

        $this->assertNull($hasil['peringatan']);
        $this->assertSame('04:32', $hasil['daftar'][0]['durasi']);
        $this->assertSame('00:45', $hasil['daftar'][1]['durasi']);
    }

    public function test_lengkap_durasi_error_keyinvalid_memberi_peringatan_tanpa_melempar(): void
    {
        config(['services.youtube.key' => 'kunci-salah']);

        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response([
                'error' => [
                    'code' => 400,
                    'message' => 'API key not valid. Please pass a valid API key.',
                    'status' => 'INVALID_ARGUMENT',
                    'errors' => [['reason' => 'keyInvalid']],
                ],
            ], 400),
        ]);

        $daftar = [
            ['video_id' => 'abc123'],
            ['video_id' => 'def456'],
        ];

        $hasil = (new YoutubeVideoService())->lengkapDurasi($daftar);

        $this->assertCount(2, $hasil['daftar']);
        $this->assertStringContainsString('keyInvalid', (string) $hasil['peringatan']);
        $this->assertArrayNotHasKey('durasi', $hasil['daftar'][0]);
    }

    private function fixtureRss(): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">
  <title>Jabar Istimewa</title>
  <entry>
    <id>yt:video:abc123</id>
    <yt:videoId>abc123</yt:videoId>
    <yt:channelId>{$this->kanalId()}</yt:channelId>
    <title>Highlight Persib &amp; Persebaya</title>
    <link rel="alternate" href="https://www.youtube.com/watch?v=abc123"/>
    <author><name>Jabar Istimewa</name></author>
    <published>2026-11-27T10:00:00+00:00</published>
    <media:group>
      <media:thumbnail url="https://i.ytimg.com/vi/abc123/hqdefault.jpg" width="480" height="360"/>
      <media:description>Deskripsi video pertama</media:description>
      <media:community>
        <media:starRating count="120" average="5.00" min="1" max="5"/>
        <media:statistics views="184000"/>
      </media:community>
    </media:group>
  </entry>
  <entry>
    <id>yt:video:def456</id>
    <yt:videoId>def456</yt:videoId>
    <yt:channelId>{$this->kanalId()}</yt:channelId>
    <title>Wisata Pangandaran</title>
    <link rel="alternate" href="https://www.youtube.com/watch?v=def456"/>
    <author><name>Jabar Istimewa</name></author>
    <published>2026-11-26T08:30:00+00:00</published>
    <media:group>
      <media:thumbnail url="https://i.ytimg.com/vi/def456/hqdefault.jpg"/>
      <media:description>Deskripsi video kedua</media:description>
    </media:group>
  </entry>
</feed>
XML;
    }
}