<?php

namespace App\Livewire\Frontend;

use App\Models\Content\Berita;
use App\Models\Content\PortalVideo;
use App\Models\Content\PortalWilayah;
use App\Support\BlokBeranda;
use App\Support\PortalData;
use App\Support\SeoSitus;
use Livewire\Attributes\On;
use Livewire\Component;

class Beranda extends Component
{
    public string $kategori = 'HOME';

    public string $tab = 'Semua';

    public string $wilayah = 'Semua Wilayah';

    public string $cari = '';

    public string $mode = 'list';

    public int $batas = 8;

    #[On('portal-set-category')]
    public function setKategori(string $category = 'HOME'): void
    {
        $this->kategori = $category ?: 'HOME';
        $this->batas = 8;
    }

    #[On('portal-set-tab')]
    public function setTab(string $tab = 'Semua'): void
    {
        $this->tab = $tab ?: 'Semua';
        $this->batas = 8;
    }

    #[On('portal-set-region')]
    public function setWilayah(string $region = 'Semua Wilayah'): void
    {
        $this->wilayah = $region ?: 'Semua Wilayah';
        $this->batas = 8;
    }

    #[On('portal-apply-search')]
    public function terapkanPencarian(string $query = ''): void
    {
        $this->cari = trim($query);
        $this->kategori = 'HOME';
        $this->tab = 'Semua';
        $this->batas = 12;
    }

    #[On('portal-set-view')]
    public function setMode(string $mode = 'list'): void
    {
        $this->mode = $mode === 'grid' ? 'grid' : 'list';
    }

    public function updatedWilayah(): void
    {
        $this->batas = 8;
    }

    public function resetFilter(): void
    {
        $this->kategori = 'HOME';
        $this->tab = 'Semua';
        $this->wilayah = 'Semua Wilayah';
        $this->cari = '';
        $this->batas = 8;
    }

    public function muatLebih(): void
    {
        $this->batas += 6;
    }

    public function render()
    {
        $hero = Berita::query()
            ->terbit()
            ->headline()
            ->with('kategori')
            ->latest('tanggal_publikasi')
            ->take(3)
            ->get();

        if ($hero->isEmpty()) {
            $hero = Berita::query()
                ->terbit()
                ->with('kategori')
                ->latest('tanggal_publikasi')
                ->take(3)
                ->get();
        }

        $subHeadline = Berita::query()
            ->terbit()
            ->with('kategori')
            ->whereNotIn('id', $hero->pluck('id'))
            ->latest('tanggal_publikasi')
            ->take(3)
            ->get();

        $terpopuler = Berita::query()
            ->terbit()
            ->with('kategori')
            ->orderByDesc('jumlah_dilihat')
            ->take(5)
            ->get();

        $feedQuery = $this->queryFeed();
        $totalFeed = (clone $feedQuery)->count();
        $feed = $feedQuery->take($this->batas)->get();

        // Batasi agar layout hero/playlist (±4) dan carousel shorts (±10) tetap parity
        // walau feed YouTube membawa 15 item.
        $spotlight = PortalVideo::query()->aktif()->tipe('spotlight')->orderBy('urutan')->take(5)->get();
        $shorts = PortalVideo::query()->aktif()->tipe('short')->orderBy('urutan')->take(10)->get();

        $tampilSpotlight = BlokBeranda::spotlightAktif();
        $tampilShorts = BlokBeranda::shortsAktif();

        $regions = PortalWilayah::aktif()->get();

        if ($regions->isEmpty()) {
            $regions = collect(config('portal.regions', []))->map(fn ($item) => (object) $item);
        }

        $activeLabel = $this->activeNavLabel();

        $heroUtama = $hero->first();

        // Fase 2a-2 item 1: merek, judul, dan deskripsi beranda tidak lagi ditulis
        // di sini. Sufiks/nama/tagline/deskripsi/default judul diambil dari
        // pengaturan (SeoSitus), dan halaman hanya menjadi fallback ketika kunci
        // `seo_description_default` masih kosong supaya head baseline tetap sama
        // byte dengan sebelumnya.
        $judulBeranda = SeoSitus::titleDefault();
        $deskripsiBeranda = SeoSitus::nilai(SeoSitus::KUNCI_SEO_DESCRIPTION)
            ?: 'Berita terbaru dan terpercaya seputar Jawa Barat: Bandung Raya, Priangan Timur, Bodebek, Pantura, dan Ciayumajakuning. Politik, ekonomi, Persib, wisata, dan cek fakta.';

        // og:image: `seo_og_image_path` yang dikonfigurasi mendahului gambar hero
        // (PRD §4 "null → gambar pertama/hero"). `preload_image` tetap hero nyata
        // karena itulah yang benar-benar digambar di LCP beranda.
        $ogGlobal = SeoSitus::ogImageUrl();

        $seo = [
            'title' => $judulBeranda,
            'description' => $deskripsiBeranda,
            'canonical' => route('beranda'),
            'robots' => SeoSitus::robotsUntuk(null),
            'image' => $ogGlobal ?? $heroUtama?->gambar_url,
            'image_alt' => $ogGlobal !== null ? $judulBeranda : $heroUtama?->judul,
            'preload_image' => $heroUtama?->gambar_url,
            'type' => 'website',
            'jsonLd' => [[
                '@context' => 'https://schema.org',
                '@type' => 'WebPage',
                '@id' => route('beranda') . '#webpage',
                'url' => route('beranda'),
                'name' => $judulBeranda,
                'isPartOf' => ['@id' => route('beranda') . '#website'],
                'inLanguage' => 'id-ID',
            ]],
        ];

        return view('livewire.frontend.beranda', [
            'hero' => $hero,
            'subHeadline' => $subHeadline,
            'terpopuler' => $terpopuler,
            'feed' => $feed,
            'totalFeed' => $totalFeed,
            'spotlight' => $spotlight,
            'shorts' => $shorts,
            'tampilSpotlight' => $tampilSpotlight,
            'tampilShorts' => $tampilShorts,
            'regions' => $regions,
            'weather' => config('portal.weather', []),
            'prayer' => config('portal.prayer_times', []),
            'feedTabs' => config('portal.feed_tabs', []),
            'trending' => PortalData::trending(),
        ])->layout('components.layouts.portal', [
            'title' => $judulBeranda,
            'activeNav' => $activeLabel,
            'portalPage' => 'beranda',
            'seo' => $seo,
        ]);
    }

    private function queryFeed()
    {
        $query = Berita::query()
            ->terbit()
            ->with('kategori')
            ->latest('tanggal_publikasi');

        if ($this->kategori !== 'HOME' && $this->kategori !== 'ISTIMEWA+') {
            $query->whereHas('kategori', fn ($q) => $q->where('nama_kategori', $this->kategori));
        }

        if ($this->tab === 'Pilihan Editor') {
            $query->where('status_pilihan_editor', true);
        }

        if ($this->wilayah !== 'Semua Wilayah') {
            $query->where('wilayah', $this->wilayah);
        }

        if ($this->cari !== '') {
            $like = '%' . $this->cari . '%';

            $query->where(function ($q) use ($like) {
                $q->where('judul', 'like', $like)
                    ->orWhere('ringkasan', 'like', $like)
                    ->orWhere('wilayah', 'like', $like)
                    ->orWhereRaw(Berita::ekspresiTag(), [$like])
                    ->orWhereHas('kategori', fn ($k) => $k->where('nama_kategori', 'like', $like));
            });
        }

        return $query;
    }

    private function activeNavLabel(): string
    {
        if ($this->kategori === 'HOME') {
            return 'HOME';
        }

        return collect(config('portal.nav_categories', []))
            ->firstWhere('kategori', $this->kategori)['label']
            ?? $this->kategori;
    }
}
