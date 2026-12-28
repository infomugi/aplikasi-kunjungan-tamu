<?php

namespace Tests\Feature;

use App\Livewire\Backend\Pengaturan\PengaturanKelola;
use App\Models\Content\Berita;
use App\Models\Content\Iklan;
use App\Models\Content\IklanSlot;
use App\Models\Content\KategoriBerita;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\IklanService;
use App\Support\BlokSisi;
use App\Support\BlokTampilan;
use App\Support\IklanSisip;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Saklar tampilan portal: strip TERKINI (BlokTampilan) dan empat kartu widget
 * sidebar (BlokSisi). Semantik yang diuji: baris pengaturan absen = tampil,
 * hanya literal '0' yang menyembunyikan, dan yang hilang hanya markup kartunya.
 */
class BlokSisiTest extends TestCase
{
    /** Kelas aside sidebar pada /berita (kolom kanan grid). */
    private const ASIDE_INDEKS = 'lg:col-span-4 space-y-4 sm:space-y-5 lg:sticky';

    /** Kolom konten /berita saat sidebar ditutup. */
    private const KONTEN_LEBAR = 'lg:col-span-12 space-y-4 min-w-0';

    private function adminSuper(): Pengguna
    {
        $admin = Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->first();

        $this->assertNotNull($admin, 'Fixture pengguna super-admin tidak ada; uji persistensi admin tidak valid.');

        return $admin;
    }

    /**
     * Beberapa berita terbit agar kartu Terpopuler/Populer benar-benar punya data,
     * sehingga "kartu tampil" diuji pada kondisi data siap.
     */
    private function siapkanBerita(): Berita
    {
        $kategori = KategoriBerita::firstOrCreate(
            ['slug' => 'kegiatan'],
            ['nama_kategori' => 'Kegiatan', 'deskripsi' => 'Berita kegiatan']
        );
        $penulis = $this->adminSuper();
        $utama = null;

        foreach ([['Rapat Koordinasi Saklar Widget A', 900], ['Bakti Sosial Saklar Widget B', 400]] as [$judul, $views]) {
            $berita = Berita::create([
                'judul' => $judul,
                'slug' => 'saklar-widget-uji-' . ($views === 900 ? 'utama' : 'kedua'),
                'ringkasan' => 'Ringkasan uji saklar widget sidebar portal.',
                'isi_konten' => '<p>Isi artikel untuk uji saklar widget sidebar portal.</p>',
                'gambar_utama' => 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800',
                'kategori_id' => $kategori->id,
                'penulis_id' => $penulis->id,
                'status_publikasi' => 'published',
                'tanggal_publikasi' => now()->subHours(2),
            ]);
            $berita->forceFill(['jumlah_dilihat' => $views])->save();
            $utama ??= $berita;
        }

        return $utama;
    }

    /**
     * Pasang iklan yang BENAR-BENAR tayang pada satu slot sidebar.
     *
     * Mengikuti jalur produksi: slot aktif + iklan sumber 'kode' dengan materi
     * non-kosong (Iklan::punyaMateri() true) lalu flushCache() seperti yang
     * dilakukan IklanKelola setelah menyimpan, agar cache kandidat 'iklan:kandidat:*'
     * tidak mengembalikan daftar kosong dari pemanggilan sebelumnya.
     */
    private function pasangIklanTayang(string $kunci, string $penanda): void
    {
        $slot = IklanSlot::where('kunci', $kunci)->first();
        $this->assertNotNull($slot, 'Slot ' . $kunci . ' tidak ada di preset; fixture iklan tidak valid.');
        $slot->forceFill(['status_aktif' => true])->save();

        Iklan::query()->create([
            'judul' => 'Iklan uji saklar ' . $kunci,
            'pengiklan' => 'UMKM Uji',
            'sumber' => Iklan::SUMBER_KODE,
            'kode_iklan' => '<div class="iklan-uji-saklar">' . $penanda . '</div>',
            'imprint' => 'UMKM Uji',
            'slot_id' => $slot->id,
            'prioritas' => 10,
            'bobot' => 1,
            'status_aktif' => true,
        ]);

        app(IklanService::class)->flushCache();

        // Memo request-scoped IklanSisip masih menyimpan hasil pemanggilan sebelumnya
        // (objek Request sama tidak berubah di dalam test), jadi dibersihkan dulu.
        IklanSisip::reset();

        $this->assertNotNull(
            IklanSisip::tampil($kunci),
            'Fixture iklan ' . $kunci . ' tidak menghasilkan tayangan; assertion akan vacuous.'
        );

        IklanSisip::reset();
    }

    /** Ambil markup <section id="heroSection"> ... </section> pada beranda. */
    private function potongHero(string $html): string
    {
        $mulai = strpos($html, 'id="heroSection"');
        $this->assertNotFalse($mulai, 'Blok #heroSection tidak ditemukan pada beranda.');
        $selesai = strpos($html, '</section>', $mulai);
        $this->assertNotFalse($selesai, 'Penutup #heroSection tidak ditemukan pada beranda.');

        return substr($html, $mulai, $selesai - $mulai);
    }

    public function test_default_tanpa_baris_pengaturan_ticker_dan_keempat_kartu_tampil(): void
    {
        $berita = $this->siapkanBerita();

        foreach ([BlokTampilan::TICKER, BlokSisi::TRENDING, BlokSisi::TERPOPULER, BlokSisi::WILAYAH, BlokSisi::LAPOR] as $kunci) {
            $this->assertNull(PengaturanSitus::ambil($kunci), 'Baris ' . $kunci . ' seharusnya belum ada (default tampil).');
        }

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('TERKINI')
            ->assertSee('breakingTickerTrack', false)
            ->assertSee('trendingTagsContainer', false)
            ->assertSee('id="terpopulerSection"', false)
            ->assertSee('Kanal Wilayah Jabar')
            ->assertSee('Buka Halaman Lapor');

        $this->get('/berita')
            ->assertStatus(200)
            ->assertSee('Topik Trending')
            ->assertSee('Terpopuler')
            ->assertSee('Kanal Wilayah')
            ->assertSee(self::ASIDE_INDEKS, false)
            ->assertDontSee(self::KONTEN_LEBAR, false);

        $this->get('/berita/' . $berita->slug)
            ->assertStatus(200)
            ->assertSee('Topik Populer')
            ->assertSee('Terpopuler')
            ->assertSee('TERKINI');
    }

    public function test_ticker_off_hanya_hilangkan_badge_dan_strip_di_halaman_portal(): void
    {
        $berita = $this->siapkanBerita();
        PengaturanSitus::simpan(BlokTampilan::TICKER, '0', BlokTampilan::KELOMPOK);

        $tanggal = now()->locale('id')->translatedFormat('l, j F Y');

        foreach (['/', '/berita', '/berita/' . $berita->slug] as $url) {
            $response = $this->get($url);
            $response->assertStatus(200);

            // Strip TERKINI hilang.
            $response->assertDontSee('TERKINI');
            $response->assertDontSee('breakingTickerTrack', false);
            $response->assertDontSee('ticker-wrapper', false);

            // Tanggal, tombol Cuaca, dan tombol mode gelap tetap dirender.
            $response->assertSee($tanggal);
            $response->assertSee('Lihat Prakiraan Cuaca Jabar');
            $response->assertSee('data-toggle-theme', false);
            $response->assertSee('id="top"', false);
        }

        // /lapor memakai layout tanpa baris atas: tidak terpengaruh saklar.
        $this->get('/lapor')->assertStatus(200);
    }

    public function test_nilai_ticker_selain_literal_nol_tetap_menampilkan_strip(): void
    {
        $this->siapkanBerita();
        PengaturanSitus::simpan(BlokTampilan::TICKER, null, BlokTampilan::KELOMPOK);

        $this->get('/')->assertStatus(200)->assertSee('breakingTickerTrack', false);

        PengaturanSitus::simpan(BlokTampilan::TICKER, '1', BlokTampilan::KELOMPOK);

        $this->get('/')->assertStatus(200)->assertSee('breakingTickerTrack', false);
    }

    public function test_trending_off_hilang_di_beranda_indeks_detail_tanpa_mengurus_kartu_saudara(): void
    {
        $berita = $this->siapkanBerita();
        PengaturanSitus::simpan(BlokSisi::TRENDING, '0', BlokSisi::KELOMPOK);

        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('trendingTagsContainer', false)
            ->assertDontSee('aria-label="Topik Trending"', false)
            ->assertSee('id="terpopulerSection"', false)
            ->assertSee('Kanal Wilayah Jabar')
            ->assertSee('Buka Halaman Lapor')
            ->assertSee('TERKINI');

        $this->get('/berita')
            ->assertStatus(200)
            ->assertDontSee('Topik Trending')
            ->assertSee('Terpopuler')
            ->assertSee('Kanal Wilayah')
            ->assertSee(self::ASIDE_INDEKS, false);

        $this->get('/berita/' . $berita->slug)
            ->assertStatus(200)
            ->assertDontSee('Topik Populer')
            ->assertSee('Terpopuler');
    }

    public function test_terpopuler_off_hilang_di_beranda_indeks_detail(): void
    {
        $berita = $this->siapkanBerita();
        PengaturanSitus::simpan(BlokSisi::TERPOPULER, '0', BlokSisi::KELOMPOK);

        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('id="terpopulerSection"', false)
            ->assertDontSee('terpopulerList', false)
            ->assertSee('trendingTagsContainer', false)
            ->assertSee('Kanal Wilayah Jabar')
            ->assertSee('Buka Halaman Lapor')
            ->assertSee('TERKINI');

        $this->get('/berita')
            ->assertStatus(200)
            ->assertDontSee('Terpopuler')
            ->assertDontSee('rank-numeral', false)
            ->assertSee('Topik Trending')
            ->assertSee('Kanal Wilayah')
            ->assertSee(self::ASIDE_INDEKS, false);

        // Label "Terpopuler" unik untuk kartu Populer di sidebar detail; kartu artikel
        // lain di badan halaman (data-open-article) memang tidak ikut disakelari.
        $this->get('/berita/' . $berita->slug)
            ->assertStatus(200)
            ->assertDontSee('Terpopuler')
            ->assertSee('Topik Populer');
    }

    public function test_terpopuler_off_hero_melebar_penuh_dan_navigasi_bawah_tetap_rap(): void
    {
        $this->siapkanBerita();

        // Kondisi ON (default): hero 8 kolom, tombol Populer ada, grid 5 kolom.
        $heroOn = $this->potongHero($this->get('/')->assertStatus(200)->getContent());
        $this->assertStringContainsString('lg:col-span-8 bg-white', $heroOn);
        $this->assertStringContainsString('lg:col-span-4 bg-white', $heroOn);
        $this->assertStringContainsString('data-mobile-nav="terpopulerSection"', $this->get('/')->getContent());
        $this->assertStringContainsString('grid grid-cols-5 h-full', $this->get('/')->getContent());

        PengaturanSitus::simpan(BlokSisi::TERPOPULER, '0', BlokSisi::KELOMPOK);

        $html = $this->get('/')->assertStatus(200)->getContent();
        $heroOff = $this->potongHero($html);

        // Hero mengambil lebar penuh; tidak ada kolom yatim 8/4 di dalam #heroSection.
        $this->assertStringContainsString('lg:col-span-12 bg-white', $heroOff);
        $this->assertStringNotContainsString('lg:col-span-8', $heroOff);
        $this->assertStringNotContainsString('lg:col-span-4', $heroOff);
        $this->assertStringNotContainsString('lg:col-span-8 bg-white', $html);

        // Tombol "Populer" pada navigasi bawah ikut hilang & jumlah kolom grid disesuaikan.
        $this->assertStringNotContainsString('data-mobile-nav="terpopulerSection"', $html);
        $this->assertStringContainsString('grid grid-cols-4 h-full', $html);
    }

    public function test_semua_widget_off_indeks_berita_tidak_meninggalkan_kolom_hampa(): void
    {
        $this->siapkanBerita();
        foreach ([BlokSisi::TRENDING, BlokSisi::TERPOPULER, BlokSisi::WILAYAH] as $kunci) {
            PengaturanSitus::simpan($kunci, '0', BlokSisi::KELOMPOK);
        }

        // Tidak ada iklan pada slot berita.index.sidebar di basis data uji => aside ditutup,
        // daftar berita memakai lebar penuh.
        $this->assertNull(IklanSisip::tampil('berita.index.sidebar'));

        $this->get('/berita')
            ->assertStatus(200)
            ->assertDontSee(self::ASIDE_INDEKS, false)
            ->assertSee(self::KONTEN_LEBAR, false)
            ->assertSee('Rapat Koordinasi Saklar Widget A');

        // Cukup satu kartu mati => sidebar masih dibutuhkan (kolom tetap terbuka).
        PengaturanSitus::simpan(BlokSisi::TERPOPULER, '1', BlokSisi::KELOMPOK);

        $this->get('/berita')
            ->assertStatus(200)
            ->assertSee(self::ASIDE_INDEKS, false)
            ->assertDontSee(self::KONTEN_LEBAR, false)
            ->assertSee('Terpopuler');
    }

    public function test_iklan_tayang_menahan_aside_indeks_saat_semua_widget_sidebar_mati(): void
    {
        $this->siapkanBerita();
        foreach ([BlokSisi::TRENDING, BlokSisi::TERPOPULER, BlokSisi::WILAYAH] as $kunci) {
            PengaturanSitus::simpan($kunci, '0', BlokSisi::KELOMPOK);
        }

        // Bukti sebelum iklan: tanpa widget dan tanpa iklan => aside kolaps (bukti cabang kosong).
        $this->assertNull(IklanSisip::tampil('berita.index.sidebar'));
        $this->get('/berita')
            ->assertStatus(200)
            ->assertDontSee(self::ASIDE_INDEKS, false)
            ->assertSee(self::KONTEN_LEBAR, false)
            ->assertDontSee('data-ad-slot="berita.index.sidebar"', false);

        // Bukti sesudah iklan tayang: aside TETAP dibuka, markup iklan TETAP ter-render,
        // dan kelas konten-lebar-penuh tidak dipakai. Iklan tidak pernah hilang diam-diam.
        $this->pasangIklanTayang('berita.index.sidebar', 'IKLAN-UJI-SIDEBAR-INDEKS');

        $this->get('/berita')
            ->assertStatus(200)
            ->assertSee(self::ASIDE_INDEKS, false)
            ->assertDontSee(self::KONTEN_LEBAR, false)
            ->assertSee('data-ad-slot="berita.index.sidebar"', false)
            ->assertSee('IKLAN-UJI-SIDEBAR-INDEKS')
            ->assertDontSee('Topik Trending')
            ->assertDontSee('Kanal Wilayah');
    }

    public function test_aside_detail_hanya_kolaps_saat_widget_terkait_dan_iklan_sama_sekali_kosong(): void
    {
        $kolomTetap = 'grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_336px] gap-8 lg:gap-12';
        $kolomPenuh = 'grid grid-cols-1 gap-8 lg:gap-12';
        $berita = $this->siapkanBerita();

        // Bukti kondisi default/ON: grid tetap berskala tetap dan aside ter-render.
        $this->get('/berita/' . $berita->slug)
            ->assertStatus(200)
            ->assertSee('Topik Populer')
            ->assertSee($kolomTetap, false)
            ->assertSee('min-w-0 space-y-8 lg:sticky', false);

        // Kedua widget mati, tetapi kartu "Jabar Hari Ini" masih berisi artikel terkait
        // => aside tidak boleh kolaps.
        PengaturanSitus::simpan(BlokSisi::TRENDING, '0', BlokSisi::KELOMPOK);
        PengaturanSitus::simpan(BlokSisi::TERPOPULER, '0', BlokSisi::KELOMPOK);

        $this->get('/berita/' . $berita->slug)
            ->assertStatus(200)
            ->assertDontSee('Topik Populer')
            ->assertSee('Jabar Hari Ini')
            ->assertSee($kolomTetap, false)
            ->assertSee('min-w-0 space-y-8 lg:sticky', false);

        // Kosongkan artikel terkait lewat data: hanya satu berita yang terbit, jadi
        // query $terkait (kategori sama + padding berita lain) benar-benar menghasilkan
        // koleksi kosong. Tidak ada iklan di kedua slot sidebar => aside kolaps,
        // artikel mengambil kolom penuh (tidak ada kolom tetap 336px).
        Berita::where('id', '!=', $berita->id)->update(['status_publikasi' => 'draft']);
        $this->assertNull(IklanSisip::tampil('global.sidebar'));
        $this->assertNull(IklanSisip::tampil('berita.detail.sidebar'));

        $this->get('/berita/' . $berita->slug)
            ->assertStatus(200)
            ->assertDontSee('Jabar Hari Ini')
            ->assertDontSee('min-w-0 space-y-8 lg:sticky', false)
            ->assertDontSee('336px', false)
            ->assertSee($kolomPenuh, false);

        // Bukti dua sisinya: pasang iklan yang tayang di slot sidebar detail => aside
        // dan kolom 336px kembali, tanpa menyalakan saklar apa pun.
        $this->pasangIklanTayang('berita.detail.sidebar', 'IKLAN-UJI-SIDEBAR-DETAIL');

        $this->get('/berita/' . $berita->slug)
            ->assertStatus(200)
            ->assertSee($kolomTetap, false)
            ->assertSee('min-w-0 space-y-8 lg:sticky', false)
            ->assertSee('data-ad-slot="berita.detail.sidebar"', false)
            ->assertSee('IKLAN-UJI-SIDEBAR-DETAIL')
            ->assertDontSee('Topik Populer');
    }

    public function test_wilayah_off_hanya_kartu_wilayah_filter_dan_footer_tetap_ada(): void
    {
        $this->siapkanBerita();
        PengaturanSitus::simpan(BlokSisi::WILAYAH, '0', BlokSisi::KELOMPOK);

        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('id="daerahSection"', false)
            ->assertDontSee('Kanal Wilayah Jabar')
            ->assertSee('Jaringan Wilayah')
            ->assertSee('trendingTagsContainer', false)
            ->assertSee('id="terpopulerSection"', false)
            ->assertSee('Buka Halaman Lapor');

        $this->get('/berita')
            ->assertStatus(200)
            ->assertDontSee('Kanal Wilayah')
            ->assertSee('Topik Trending')
            ->assertSee('Terpopuler')
            ->assertSee(self::ASIDE_INDEKS, false);

        // Filter wilayah via URL tetap berfungsi (halaman tetap 200).
        $this->get('/berita?wilayah=Bandung')->assertStatus(200);
        $this->get('/')->assertStatus(200);
    }

    public function test_lapor_off_hanya_kartu_ajakan_beranda_halaman_lapor_tetap_utuh(): void
    {
        $this->siapkanBerita();
        PengaturanSitus::simpan(BlokSisi::LAPOR, '0', BlokSisi::KELOMPOK);

        $beranda = $this->get('/')->assertStatus(200);
        $beranda->assertDontSee('Buka Halaman Lapor')
            ->assertDontSee('Jurnalisme Warga')
            ->assertSee('id="terpopulerSection"', false)
            ->assertSee('id="daerahSection"', false)
            ->assertSee('trendingTagsContainer', false);

        // Tautan /lapor di chrome portal (header/footer) tidak ikut hilang.
        $this->assertStringContainsString('/lapor', $beranda->getContent());

        // /lapor wizard 3 langkah: langkah pertama (identitas + lokasi) tetap utuh.
        $this->get('/lapor')
            ->assertStatus(200)
            ->assertSee('Lapor Aduan Warga')
            ->assertSee('namaPelapor', false)
            ->assertSee('emailPelapor', false)
            ->assertSee('wire:submit="kirim"', false)
            ->assertSee('Langkah 1 dari 3');
    }

    public function test_admin_tab_widget_sidebar_menyimpan_kelima_saklar_dengan_kelompok_benar(): void
    {
        $this->siapkanBerita();
        $admin = $this->adminSuper();

        Livewire::actingAs($admin)
            ->test(PengaturanKelola::class)
            ->call('setTab', 'sisi')
            ->assertSee('Widget Sidebar')
            ->assertSee('Strip Berita Terkini (Badge TERKINI + Ticker)')
            ->assertSee('Widget Topik Trending')
            ->assertSee('Widget Terpopuler')
            ->assertSee('Widget Kanal Wilayah')
            ->assertSee('Kartu Ajakan Lapor (Beranda)')
            ->assertSet('tampilan_ticker_terkini_aktif', true)
            ->assertSet('sisi_widget_trending_aktif', true)
            ->assertSet('sisi_widget_terpopuler_aktif', true)
            ->assertSet('sisi_widget_wilayah_aktif', true)
            ->assertSet('sisi_widget_lapor_aktif', true)
            ->set('tampilan_ticker_terkini_aktif', false)
            ->set('sisi_widget_trending_aktif', false)
            ->set('sisi_widget_terpopuler_aktif', false)
            ->set('sisi_widget_wilayah_aktif', false)
            ->set('sisi_widget_lapor_aktif', false)
            ->call('simpan')
            ->assertHasNoErrors();

        $peta = [
            BlokTampilan::TICKER => BlokTampilan::KELOMPOK,
            BlokSisi::TRENDING => BlokSisi::KELOMPOK,
            BlokSisi::TERPOPULER => BlokSisi::KELOMPOK,
            BlokSisi::WILAYAH => BlokSisi::KELOMPOK,
            BlokSisi::LAPOR => BlokSisi::KELOMPOK,
        ];

        foreach ($peta as $kunci => $kelompok) {
            $this->assertSame('0', PengaturanSitus::ambil($kunci), 'Nilai tersimpan ' . $kunci . ' harus literal 0.');
            $this->assertSame(
                $kelompok,
                PengaturanSitus::where('kunci_pengaturan', $kunci)->value('kelompok'),
                'Kelompok ' . $kunci . ' salah.'
            );
        }

        // Muat ulang halaman publik: seluruh markup saklar benar-benar hilang.
        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('TERKINI')
            ->assertDontSee('trendingTagsContainer', false)
            ->assertDontSee('id="terpopulerSection"', false)
            ->assertDontSee('id="daerahSection"', false)
            ->assertDontSee('Buka Halaman Lapor')
            ->assertSee('id="newsFeedSection"', false);

        // Nyalakan kembali sebagian lewat admin: yang ON tampil lagi, yang OFF tetap mati.
        Livewire::actingAs($admin)
            ->test(PengaturanKelola::class)
            ->assertSet('tampilan_ticker_terkini_aktif', false)
            ->assertSet('sisi_widget_trending_aktif', false)
            ->set('tampilan_ticker_terkini_aktif', true)
            ->set('sisi_widget_terpopuler_aktif', true)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('1', PengaturanSitus::ambil(BlokTampilan::TICKER));
        $this->assertSame('1', PengaturanSitus::ambil(BlokSisi::TERPOPULER));
        $this->assertSame('0', PengaturanSitus::ambil(BlokSisi::TRENDING));
        $this->assertSame('0', PengaturanSitus::ambil(BlokSisi::WILAYAH));
        $this->assertSame('0', PengaturanSitus::ambil(BlokSisi::LAPOR));

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('TERKINI')
            ->assertSee('id="terpopulerSection"', false)
            ->assertDontSee('trendingTagsContainer', false)
            ->assertDontSee('id="daerahSection"', false)
            ->assertDontSee('Buka Halaman Lapor');
    }
}
