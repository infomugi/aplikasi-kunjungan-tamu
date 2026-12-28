<?php

namespace Tests\Feature;

use App\Livewire\Backend\Pengaturan\PengaturanKelola;
use App\Models\Content\PortalVideo;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Support\BlokBeranda;
use Livewire\Livewire;
use Tests\TestCase;

class BlokBerandaTest extends TestCase
{
    private function buatVideoContoh(): void
    {
        PortalVideo::create([
            'tipe' => 'spotlight',
            'judul' => 'Highlight Uji Blok Beranda',
            'deskripsi' => 'Video spotlight untuk uji toggle blok beranda.',
            'thumbnail' => 'https://i.ytimg.com/vi/blok-spotlight/hqdefault.jpg',
            'durasi' => '04:32',
            'jumlah_tayangan' => '184rb tayangan',
            'jumlah_tayangan_angka' => 184000,
            'urutan' => -1,
            'status_aktif' => true,
            'platform' => 'youtube',
            'video_id' => 'blok-spotlight',
        ]);

        PortalVideo::create([
            'tipe' => 'short',
            'judul' => 'Short Uji Blok Beranda',
            'thumbnail' => 'https://i.ytimg.com/vi/blok-short/hqdefault.jpg',
            'durasi' => '00:59',
            'jumlah_tayangan' => '0 tayangan',
            'urutan' => -1,
            'status_aktif' => true,
            'platform' => 'youtube',
            'video_id' => 'blok-short',
        ]);
    }

    private function adminSuper(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->first()
            ?? Pengguna::first();
    }

    public function test_default_tanpa_baris_pengaturan_kedua_blok_tampil(): void
    {
        $this->buatVideoContoh();

        $this->assertNull(PengaturanSitus::ambil(BlokBeranda::SPOTLIGHT));
        $this->assertNull(PengaturanSitus::ambil(BlokBeranda::SHORTS));

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('id="istimewaPlusSection"', false);
        $response->assertSee('id="shortVideosSection"', false);
        $response->assertSee('Tonton Tayangan Penuh');
        $response->assertSee('data-short-index', false);
    }

    public function test_spotlight_off_hilang_total_tanpa_memengaruhi_shorts(): void
    {
        $this->buatVideoContoh();
        PengaturanSitus::simpan(BlokBeranda::SPOTLIGHT, '0', BlokBeranda::KELOMPOK);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('id="istimewaPlusSection"', false);
        $response->assertDontSee('spotlightSwitcherList', false);
        $response->assertDontSee('Tonton Tayangan Penuh');

        $response->assertSee('id="shortVideosSection"', false);
        $response->assertSee('data-short-index', false);
    }

    public function test_shorts_off_hilang_total_tanpa_memengaruhi_spotlight(): void
    {
        $this->buatVideoContoh();
        PengaturanSitus::simpan(BlokBeranda::SHORTS, '0', BlokBeranda::KELOMPOK);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('id="shortVideosSection"', false);
        $response->assertDontSee('shortVideosCarousel', false);
        $response->assertDontSee('data-short-index', false);

        $response->assertSee('id="istimewaPlusSection"', false);
        $response->assertSee('Tonton Tayangan Penuh');
    }

    public function test_kedua_blok_off_halaman_tetap_200_dan_section_lain_utuh(): void
    {
        $this->buatVideoContoh();
        PengaturanSitus::simpan(BlokBeranda::SPOTLIGHT, '0', BlokBeranda::KELOMPOK);
        PengaturanSitus::simpan(BlokBeranda::SHORTS, '0', BlokBeranda::KELOMPOK);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('id="istimewaPlusSection"', false);
        $response->assertDontSee('id="shortVideosSection"', false);
        $response->assertDontSee('data-short-index', false);
        $response->assertDontSee('Tonton Tayangan Penuh');

        // Section tetangga tetap ada.
        $response->assertSee('id="newsFeedSection"', false);
        $response->assertSee('id="heroSection"', false);
    }

    public function test_nilai_selain_literal_nol_tetap_menampilkan_blok(): void
    {
        $this->buatVideoContoh();
        PengaturanSitus::simpan(BlokBeranda::SPOTLIGHT, null, BlokBeranda::KELOMPOK);
        PengaturanSitus::simpan(BlokBeranda::SHORTS, '1', BlokBeranda::KELOMPOK);

        $response = $this->get('/');

        $response->assertSee('id="istimewaPlusSection"', false);
        $response->assertSee('id="shortVideosSection"', false);
    }

    public function test_admin_menyimpan_toggle_lalu_beranda_ikut_berubah(): void
    {
        $this->buatVideoContoh();

        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->assertSet('beranda_blok_spotlight_aktif', true)
            ->assertSet('beranda_blok_shorts_aktif', true)
            ->call('setTab', 'beranda')
            ->assertSee('Blok Sorotan Istimewa (ISTIMEWA+)')
            ->assertSee('Blok Jabar Shorts (Carousel 9:16)')
            ->set('beranda_blok_spotlight_aktif', false)
            ->set('beranda_blok_shorts_aktif', false)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('0', PengaturanSitus::ambil(BlokBeranda::SPOTLIGHT));
        $this->assertSame('0', PengaturanSitus::ambil(BlokBeranda::SHORTS));
        $this->assertSame(BlokBeranda::KELOMPOK, PengaturanSitus::where('kunci_pengaturan', BlokBeranda::SPOTLIGHT)->value('kelompok'));

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertDontSee('id="istimewaPlusSection"', false);
        $response->assertDontSee('id="shortVideosSection"', false);

        // Nyalakan lagi lewat admin dan pastikan beranda kembali menampilkan blok.
        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->assertSet('beranda_blok_spotlight_aktif', false)
            ->assertSet('beranda_blok_shorts_aktif', false)
            ->set('beranda_blok_spotlight_aktif', true)
            ->set('beranda_blok_shorts_aktif', true)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('1', PengaturanSitus::ambil(BlokBeranda::SPOTLIGHT));
        $this->assertSame('1', PengaturanSitus::ambil(BlokBeranda::SHORTS));

        $this->get('/')
            ->assertSee('id="istimewaPlusSection"', false)
            ->assertSee('id="shortVideosSection"', false);
    }
}