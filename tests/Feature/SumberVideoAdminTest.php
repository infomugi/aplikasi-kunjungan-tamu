<?php

namespace Tests\Feature;

use App\Livewire\Backend\Video\SumberVideoKelola;
use App\Models\Content\PortalVideo;
use App\Models\Content\VideoSumber;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\Video\SinkronkanVideoSumber;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class SumberVideoAdminTest extends TestCase
{
    private function kanalId(): string
    {
        return 'UC' . str_repeat('b', 22);
    }

    private function sumberYoutube(array $tambahan = []): VideoSumber
    {
        return VideoSumber::create(array_merge([
            'platform' => 'youtube',
            'tipe_target' => 'spotlight',
            'handle' => 'JabarIstimewa',
            'channel_id' => $this->kanalId(),
            'aktif' => true,
            'sinkron_otomatis' => true,
        ], $tambahan));
    }

    public function test_halaman_sumber_video_dapat_diakses_admin(): void
    {
        $admin = Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->first()
            ?? Pengguna::first();

        $this->actingAs($admin)->get('/admin/video')->assertStatus(200);
    }

    public function test_simpan_sumber_youtube_lalu_sinkron_membuat_video_dan_urutan(): void
    {
        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($this->fixtureRss(), 200),
        ]);

        Livewire::test(SumberVideoKelola::class)
            ->call('bukaFormTambah')
            ->set('platform', 'youtube')
            ->set('handle', '@JabarIstimewa')
            ->set('tipe_target', 'spotlight')
            ->set('channel_id', $this->kanalId())
            ->call('simpan')
            ->assertHasNoErrors();

        $sumber = VideoSumber::where('platform', 'youtube')->first();
        $this->assertNotNull($sumber);
        $this->assertSame('JabarIstimewa', $sumber->handle);
        $this->assertSame('ok', $sumber->terakhir_status);
        $this->assertSame(2, $sumber->terakhir_jumlah);
        $this->assertNotNull($sumber->terakhir_sinkron_at);

        $this->assertSame(2, PortalVideo::where('platform', 'youtube')->count());

        $video = PortalVideo::where('video_id', 'vid-aaa111')->first();
        $this->assertNotNull($video);
        $this->assertSame('spotlight', $video->tipe);
        $this->assertTrue((bool) $video->status_aktif);
        $this->assertSame($sumber->id, $video->sumber_id);
        $this->assertSame('1rb tayangan', $video->jumlah_tayangan);
        $this->assertSame(1000, $video->jumlah_tayangan_angka);
        $this->assertSame(120, $video->jumlah_suka);

        // Synced videos diletakkan di depan video manual/seed.
        $duaTeratas = PortalVideo::aktif()->tipe('spotlight')->orderBy('urutan')->take(2)->pluck('platform')->all();
        $this->assertSame(['youtube', 'youtube'], $duaTeratas);

        $urutan = PortalVideo::aktif()->tipe('spotlight')->orderBy('urutan')->pluck('urutan')->all();
        $this->assertSame(range(0, count($urutan) - 1), $urutan);
    }

    public function test_sinkron_ulang_idempoten_tidak_menduplikasi_video(): void
    {
        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($this->fixtureRss(), 200),
        ]);

        $sumber = $this->sumberYoutube();
        $layanan = app(SinkronkanVideoSumber::class);

        $layanan->sinkron($sumber);
        $layanan->sinkron($sumber->fresh());

        $this->assertSame(2, PortalVideo::where('sumber_id', $sumber->id)->where('status_aktif', true)->count());
        $this->assertSame(2, PortalVideo::where('platform', 'youtube')->count());
    }

    public function test_fetch_gagal_tidak_menonaktifkan_atau_menghapus_video_lama(): void
    {
        Http::fakeSequence('https://www.youtube.com/feeds/*')
            ->push($this->fixtureRss(), 200)
            ->push('', 500)
            ->push('', 500)
            ->push('', 500);

        $sumber = $this->sumberYoutube();
        app(SinkronkanVideoSumber::class)->sinkron($sumber);

        $this->assertSame(2, PortalVideo::where('sumber_id', $sumber->id)->where('status_aktif', true)->count());

        Livewire::test(SumberVideoKelola::class)
            ->call('sinkronSekarang', $sumber->id);

        $sumber->refresh();
        $this->assertSame('error', $sumber->terakhir_status);
        $this->assertNotEmpty($sumber->pesan_error);
        $this->assertSame(2, PortalVideo::where('sumber_id', $sumber->id)->where('status_aktif', true)->count());
    }

    public function test_cegah_duplikat_platform_dan_handle(): void
    {
        $this->sumberYoutube();

        Livewire::test(SumberVideoKelola::class)
            ->call('bukaFormTambah')
            ->set('platform', 'youtube')
            ->set('handle', 'JabarIstimewa')
            ->set('channel_id', 'UC' . str_repeat('c', 22))
            ->call('simpan')
            ->assertHasErrors(['handle']);

        $this->assertSame(1, VideoSumber::where('platform', 'youtube')->count());
    }

    public function test_validasi_format_channel_id(): void
    {
        Livewire::test(SumberVideoKelola::class)
            ->call('bukaFormTambah')
            ->set('platform', 'youtube')
            ->set('handle', 'JabarIstimewa')
            ->set('channel_id', 'bukan-channel-id')
            ->call('simpan')
            ->assertHasErrors(['channel_id']);

        $this->assertSame(0, VideoSumber::count());
    }

    public function test_tambah_video_manual_tiktok_lewat_oembed(): void
    {
        Http::fake([
            'https://www.tiktok.com/oembed*' => Http::response([
                'title' => 'Pesona Kebun Teh Rancabali',
                'author_name' => 'Jabar Istimewa',
                'thumbnail_url' => 'https://p16-sign.tiktokcdn.com/cover.jpg',
                'html' => '<iframe></iframe>',
            ], 200),
        ]);

        $sumber = VideoSumber::create([
            'platform' => 'tiktok',
            'tipe_target' => 'short',
            'handle' => 'jabaristimewa',
            'aktif' => true,
            'sinkron_otomatis' => false,
        ]);

        Livewire::test(SumberVideoKelola::class)
            ->call('bukaManual', $sumber->id)
            ->set('manualUrl', 'https://www.tiktok.com/@jabaristimewa/video/7551234567890123456')
            ->call('simpanManual')
            ->assertHasNoErrors();

        $video = PortalVideo::where('platform', 'tiktok')->first();
        $this->assertNotNull($video);
        $this->assertSame('short', $video->tipe);
        $this->assertSame('7551234567890123456', $video->video_id);
        $this->assertSame($sumber->id, $video->sumber_id);
        $this->assertSame('Pesona Kebun Teh Rancabali', $video->judul);
        $this->assertTrue((bool) $video->status_aktif);
    }

    public function test_tambah_video_manual_tanpa_metadata_memakai_placeholder(): void
    {
        Http::fake([
            'https://www.tiktok.com/oembed*' => Http::response([
                'version' => '1.0',
                'type' => 'video',
                'html' => '<iframe src="https://www.tiktok.com/player/v1/7551234567890123456"></iframe>',
                'provider_url' => 'https://www.tiktok.com',
                'provider_name' => 'TikTok',
                'embed_product_id' => '7551234567890123456',
                'embed_type' => 'video',
            ], 200),
        ]);

        $sumber = VideoSumber::create([
            'platform' => 'tiktok',
            'tipe_target' => 'short',
            'handle' => 'jabaristimewa',
            'aktif' => true,
            'sinkron_otomatis' => false,
        ]);

        Livewire::test(SumberVideoKelola::class)
            ->call('bukaManual', $sumber->id)
            ->set('manualUrl', 'https://www.tiktok.com/@jabaristimewa/video/7551234567890123456')
            ->call('simpanManual')
            ->assertHasNoErrors();

        $video = PortalVideo::where('platform', 'tiktok')->first();

        $this->assertNotNull($video);
        $this->assertSame('Video TikTok @jabaristimewa', $video->judul);
        $this->assertSame(SinkronkanVideoSumber::THUMBNAIL_PLACEHOLDER, $video->thumbnail);
        $this->assertTrue((bool) $video->status_aktif);
    }

    public function test_manual_menolak_url_bukan_tiktok(): void
    {
        Http::fake();

        $sumber = VideoSumber::create([
            'platform' => 'tiktok',
            'tipe_target' => 'short',
            'handle' => 'jabaristimewa',
            'aktif' => true,
        ]);

        Livewire::test(SumberVideoKelola::class)
            ->call('bukaManual', $sumber->id)
            ->set('manualUrl', 'https://evil.com/@akun/video/7551234567890123456')
            ->call('simpanManual')
            ->assertHasErrors(['manualUrl']);

        $this->assertSame(0, PortalVideo::where('platform', 'tiktok')->count());
    }

    public function test_hapus_sumber_menonaktifkan_video_hasil_sinkron(): void
    {
        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($this->fixtureRss(), 200),
        ]);

        $sumber = $this->sumberYoutube();
        app(SinkronkanVideoSumber::class)->sinkron($sumber);

        Livewire::test(SumberVideoKelola::class)->call('hapus', $sumber->id);

        $this->assertNull(VideoSumber::find($sumber->id));
        $this->assertSame(0, PortalVideo::where('status_aktif', true)->whereNotNull('sumber_id')->count());
        $this->assertSame(0, PortalVideo::where('sumber_id', $sumber->id)->count());
    }

    public function test_command_sinkron_memproses_sumber_otomatis(): void
    {
        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($this->fixtureRss(), 200),
        ]);

        $this->sumberYoutube();

        $this->artisan('video:sinkron')->assertExitCode(0);

        $this->assertSame(2, PortalVideo::where('platform', 'youtube')->count());
    }

    public function test_sync_dengan_api_key_mengisi_durasi(): void
    {
        config(['services.youtube.key' => 'kunci-env-durasi']);

        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($this->fixtureRss(), 200),
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [
                    ['id' => 'vid-aaa111', 'contentDetails' => ['duration' => 'PT4M32S']],
                    ['id' => 'vid-bbb222', 'contentDetails' => ['duration' => 'PT45S']],
                ],
            ], 200),
        ]);

        $sumber = $this->sumberYoutube();
        app(SinkronkanVideoSumber::class)->sinkron($sumber);

        $this->assertSame('04:32', PortalVideo::where('video_id', 'vid-aaa111')->value('durasi'));
        $this->assertSame('00:45', PortalVideo::where('video_id', 'vid-bbb222')->value('durasi'));

        $sumber->refresh();
        $this->assertSame('ok', $sumber->terakhir_status);
        $this->assertNull($sumber->pesan_peringatan);
    }

    public function test_sync_tanpa_api_key_tidak_memanggil_googleapis(): void
    {
        config(['services.youtube.key' => '']);
        PengaturanSitus::simpan('youtube_api_key', null, 'video');

        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($this->fixtureRss(), 200),
        ]);

        $sumber = $this->sumberYoutube();
        app(SinkronkanVideoSumber::class)->sinkron($sumber);

        $this->assertNull(PortalVideo::where('video_id', 'vid-aaa111')->value('durasi'));
        $this->assertSame('ok', $sumber->fresh()->terakhir_status);

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'googleapis'));
    }

    public function test_key_invalid_tidak_menghapus_durasi_lama(): void
    {
        config(['services.youtube.key' => 'kunci-env-durasi']);

        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($this->fixtureRss(), 200),
            'https://www.googleapis.com/youtube/v3/videos*' => Http::sequence()
                ->push([
                    'items' => [
                        ['id' => 'vid-aaa111', 'contentDetails' => ['duration' => 'PT4M32S']],
                        ['id' => 'vid-bbb222', 'contentDetails' => ['duration' => 'PT45S']],
                    ],
                ], 200)
                ->push([
                    'error' => [
                        'code' => 400,
                        'message' => 'API key not valid. Please pass a valid API key.',
                        'status' => 'INVALID_ARGUMENT',
                        'errors' => [['reason' => 'keyInvalid']],
                    ],
                ], 400),
        ]);

        $sumber = $this->sumberYoutube();
        app(SinkronkanVideoSumber::class)->sinkron($sumber);

        $this->assertSame('04:32', PortalVideo::where('video_id', 'vid-aaa111')->value('durasi'));

        app(SinkronkanVideoSumber::class)->sinkron($sumber->fresh());

        $sumber->refresh();
        $this->assertSame('ok', $sumber->terakhir_status);
        $this->assertStringContainsString('keyInvalid', (string) $sumber->pesan_peringatan);
        $this->assertSame('04:32', PortalVideo::where('video_id', 'vid-aaa111')->value('durasi'));
        $this->assertSame('00:45', PortalVideo::where('video_id', 'vid-bbb222')->value('durasi'));
    }

    public function test_prioritas_key_db_di_atas_environment(): void
    {
        PengaturanSitus::simpan('youtube_api_key', 'kunci-db-uji', 'video');
        config(['services.youtube.key' => 'kunci-env-uji']);

        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($this->fixtureRss(), 200),
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response(['items' => []], 200),
        ]);

        app(SinkronkanVideoSumber::class)->sinkron($this->sumberYoutube());

        Http::assertSent(function ($request) {
            if (!str_contains($request->url(), 'googleapis')) {
                return false;
            }

            return ($request->data()['key'] ?? null) === 'kunci-db-uji';
        });
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'googleapis')
            && ($request->data()['key'] ?? null) === 'kunci-env-uji');
    }

    public function test_admin_menyimpan_dan_memasker_api_key(): void
    {
        $kunci = 'AIzaSyUJI1234567890abcdefghijklmnop';

        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response(['items' => []], 200),
        ]);

        Livewire::test(SumberVideoKelola::class)
            ->set('youtubeKeyBaru', $kunci)
            ->call('simpanKunciYoutube')
            ->assertHasNoErrors()
            ->assertSet('youtubeKeyBaru', '')
            ->assertDontSee($kunci);

        $this->assertSame($kunci, PengaturanSitus::ambil('youtube_api_key', ''));

        Livewire::test(SumberVideoKelola::class)
            ->assertSee('mnop')
            ->assertDontSee($kunci);
    }

    public function test_admin_menolak_key_invalid_tanpa_menimpa_key_lama(): void
    {
        $lama = 'AIzaSyLAMA1234567890abcdefghijkl';
        $baru = 'AIzaSyBARU1234567890abcdefghijkl';

        PengaturanSitus::simpan('youtube_api_key', $lama, 'video');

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

        Livewire::test(SumberVideoKelola::class)
            ->set('youtubeKeyBaru', $baru)
            ->call('simpanKunciYoutube')
            ->assertHasErrors(['youtubeKeyBaru'])
            ->assertSet('youtubeKeyBaru', '')
            ->assertDontSee($baru);

        $this->assertSame($lama, PengaturanSitus::ambil('youtube_api_key', ''));
    }

    public function test_admin_tetap_menyimpan_key_saat_kuota_habis(): void
    {
        $kunci = 'AIzaSyKUOTA1234567890abcdefghijkl';

        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response([
                'error' => [
                    'code' => 403,
                    'message' => 'The request cannot be completed because you have exceeded your quota.',
                    'status' => 'RESOURCE_EXHAUSTED',
                    'errors' => [['reason' => 'quotaExceeded']],
                ],
            ], 403),
        ]);

        Livewire::test(SumberVideoKelola::class)
            ->set('youtubeKeyBaru', $kunci)
            ->call('simpanKunciYoutube')
            ->assertHasNoErrors()
            ->assertSet('youtubeKeyBaru', '')
            ->assertSee('belum dapat diverifikasi');

        $this->assertSame($kunci, PengaturanSitus::ambil('youtube_api_key', ''));
    }

    public function test_admin_menghapus_api_key(): void
    {
        PengaturanSitus::simpan('youtube_api_key', 'AIzaSyHAPUS1234567890abcdefghij', 'video');

        Livewire::test(SumberVideoKelola::class)->call('hapusKunciYoutube');

        $this->assertSame('', (string) PengaturanSitus::ambil('youtube_api_key', ''));
    }

    public function test_api_pengaturan_tidak_membocorkan_youtube_api_key(): void
    {
        $kunci = 'AIzaSyRAHASIA1234567890abcdefghij';

        PengaturanSitus::simpan('youtube_api_key', $kunci, 'video');

        $respons = $this->getJson('/api/v1/pengaturan');

        $respons->assertOk();
        $this->assertStringNotContainsString($kunci, $respons->getContent());
    }

    public function test_manual_tiktok_dengan_durasi_tersimpan(): void
    {
        Http::fake([
            'https://www.tiktok.com/oembed*' => Http::response([
                'title' => 'Pesona Kebun Teh Rancabali',
                'author_name' => 'Jabar Istimewa',
                'thumbnail_url' => 'https://p16-sign.tiktokcdn.com/cover.jpg',
                'html' => '<iframe></iframe>',
            ], 200),
        ]);

        $sumber = VideoSumber::create([
            'platform' => 'tiktok',
            'tipe_target' => 'short',
            'handle' => 'jabaristimewa',
            'aktif' => true,
            'sinkron_otomatis' => false,
        ]);

        Livewire::test(SumberVideoKelola::class)
            ->call('bukaManual', $sumber->id)
            ->set('manualUrl', 'https://www.tiktok.com/@jabaristimewa/video/7551234567890123456')
            ->set('manualDurasi', '1:02:03')
            ->call('simpanManual')
            ->assertHasNoErrors();

        $this->assertSame('1:02:03', PortalVideo::where('platform', 'tiktok')->value('durasi'));
    }

    public function test_manual_menolak_durasi_tidak_valid(): void
    {
        Http::fake();

        $sumber = VideoSumber::create([
            'platform' => 'tiktok',
            'tipe_target' => 'short',
            'handle' => 'jabaristimewa',
            'aktif' => true,
        ]);

        Livewire::test(SumberVideoKelola::class)
            ->call('bukaManual', $sumber->id)
            ->set('manualUrl', 'https://www.tiktok.com/@jabaristimewa/video/7551234567890123456')
            ->set('manualDurasi', '99:99')
            ->call('simpanManual')
            ->assertHasErrors(['manualDurasi']);

        $this->assertSame(0, PortalVideo::where('platform', 'tiktok')->count());
    }

    private function fixtureRss(): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">
  <entry>
    <yt:videoId>vid-aaa111</yt:videoId>
    <title>Highlight Uji Satu</title>
    <link rel="alternate" href="https://www.youtube.com/watch?v=vid-aaa111"/>
    <author><name>Jabar Istimewa</name></author>
    <published>2026-11-27T10:00:00+00:00</published>
    <media:group>
      <media:thumbnail url="https://i.ytimg.com/vi/vid-aaa111/hqdefault.jpg"/>
      <media:description>Deskripsi satu</media:description>
      <media:community>
        <media:starRating count="120" average="5.00" min="1" max="5"/>
        <media:statistics views="1000"/>
      </media:community>
    </media:group>
  </entry>
  <entry>
    <yt:videoId>vid-bbb222</yt:videoId>
    <title>Highlight Uji Dua</title>
    <link rel="alternate" href="https://www.youtube.com/watch?v=vid-bbb222"/>
    <author><name>Jabar Istimewa</name></author>
    <published>2026-11-26T10:00:00+00:00</published>
    <media:group>
      <media:thumbnail url="https://i.ytimg.com/vi/vid-bbb222/hqdefault.jpg"/>
      <media:description>Deskripsi dua</media:description>
      <media:community>
        <media:statistics views="250"/>
      </media:community>
    </media:group>
  </entry>
</feed>
XML;
    }
}