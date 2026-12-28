<?php

namespace App\Livewire\Frontend\Media;

use App\Models\Content\Berita;
use App\Models\Content\KategoriBerita;
use App\Models\Content\PortalWilayah;
use App\Support\PortalData;
use App\Support\SeoSitus;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

class BeritaIndex extends Component
{
    public string $kategoriSlug = 'home';

    public string $tagSlug = '';

    #[Url(as: 'cari')]
    public string $cari = '';

    #[Url(as: 'wilayah')]
    public string $wilayah = 'Semua Wilayah';

    public int $batas = 9;

    private ?string $namaTag = null;

    public function mount(?string $kategori = null, ?string $tag = null): void
    {
        $this->kategoriSlug = $this->normalizeKategori($kategori);
        $this->tagSlug = $tag ? mb_strtolower(trim($tag)) : '';

        if ($this->tagSlug !== '' && $this->tag() === null) {
            abort(404);
        }
    }

    public function updatedCari(): void
    {
        $this->batas = 9;
    }

    public function updatedWilayah(): void
    {
        $this->batas = 9;
    }

    public function setKategori(string $slug): void
    {
        $this->batas = 9;
        $this->redirect($this->kategoriUrl($slug));
    }

    public function resetFilter(): void
    {
        $this->cari = '';
        $this->wilayah = 'Semua Wilayah';
        $this->batas = 9;

        if ($this->tagSlug !== '') {
            $this->redirect(route('berita'));

            return;
        }

        if ($this->kategoriSlug !== 'home') {
            $this->kategoriSlug = 'home';
            $this->redirect(route('berita'));
        }
    }

    public function muatLebih(): void
    {
        $this->batas += 6;
    }

    public function render()
    {
        $nav = collect(config('portal.nav_categories', []))
            ->firstWhere('slug', $this->kategoriSlug);

        $namaTag = $this->tagSlug !== '' ? $this->tag() : null;

        $query = Berita::query()
            ->terbit()
            ->with(['kategori', 'penulis'])
            ->latest('tanggal_publikasi');

        if ($namaTag !== null) {
            $query->whereJsonContains('tag', $namaTag);
        }

        if ($nav && !empty($nav['kategori'])) {
            $query->whereHas('kategori', fn ($q) => $q->where('nama_kategori', $nav['kategori']));
        } elseif (!$nav && $this->kategoriSlug !== 'home') {
            $query->whereHas('kategori', fn ($q) => $q->where('slug', $this->kategoriSlug));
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

        $total = (clone $query)->count();
        $berita = $query->take($this->batas)->get();

        $regions = PortalWilayah::aktif()->get();

        if ($regions->isEmpty()) {
            $regions = collect(config('portal.regions', []))->map(fn ($item) => (object) $item);
        }

        $labelKategori = $this->kategoriSlug === 'home'
            ? 'Berita Terbaru'
            : Str::headline(mb_strtolower($nav['label'] ?? str_replace('-', ' ', $this->kategoriSlug)));

        $judul = $this->cari !== ''
            ? 'Pencarian: "' . $this->cari . '"'
            : ($namaTag !== null ? '#' . $namaTag : $labelKategori);

        $parameterWilayah = $this->wilayah !== 'Semua Wilayah' ? ['wilayah' => $this->wilayah] : [];

        if ($namaTag !== null) {
            $canonical = route('berita.tag', array_merge(['tag' => $this->tagSlug], $parameterWilayah));
        } elseif ($this->cari !== '') {
            $canonical = route('berita');
        } elseif ($this->kategoriSlug === 'home') {
            $canonical = route('berita', $parameterWilayah);
        } else {
            $canonical = route('berita.kategori', array_merge(['kategori' => $this->kategoriSlug], $parameterWilayah));
        }

        $artikelUtama = $berita->first();

        // Fase 2a-2 item 1: merek pada judul/deskripsi/diambil dari pengaturan.
        // `namaSitus()` default-nya tetap "Jabar Istimewa", jadi head baseline
        // tidak berubah selama kunci seo_* kosong, dan AC-3 (ubah sufiks tanpa
        // deploy) ikut terpakai di tiga permukaan.
        $merek = SeoSitus::namaSitus();

        if ($this->cari !== '') {
            $deskripsi = 'Hasil pencarian "' . $this->cari . '" di portal berita ' . $merek . '.';
            $judulSeo = 'Pencarian "' . $this->cari . '"';
        } elseif ($namaTag !== null) {
            $deskripsi = 'Kumpulan berita bertopik ' . $namaTag . ' terbaru dari Jawa Barat. '
                . $total . ' berita terpercaya di ' . $merek . '.';
            $judulSeo = 'Berita Topik ' . $namaTag . ' Terbaru';
        } elseif ($this->kategoriSlug === 'home') {
            $deskripsi = 'Berita Jawa Barat terbaru dan terpercaya: Bandung Raya, Priangan Timur, Bodebek, Pantura, dan Ciayumajakuning. '
                . $total . ' berita di ' . $merek . '.';
            $judulSeo = 'Berita Jawa Barat Terbaru';
        } else {
            $deskripsi = 'Kumpulan berita ' . $judul . ' terbaru dari Jawa Barat. '
                . $total . ' berita terpercaya di ' . $merek . '.';
            $judulSeo = 'Berita ' . $judul . ' Terbaru';
        }

        $judulLayar = SeoSitus::gabungJudul($judulSeo);

        $crumbs = [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('beranda')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Berita', 'item' => route('berita')],
        ];

        if ($namaTag !== null) {
            $crumbs[] = [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => '#' . $namaTag,
                'item' => route('berita.tag', $this->tagSlug),
            ];
        } elseif ($this->kategoriSlug !== 'home') {
            $crumbs[] = [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => $labelKategori,
                'item' => route('berita.kategori', $this->kategoriSlug),
            ];
        }

        $jsonLd = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                '@id' => $canonical . '#collection',
                'url' => $canonical,
                'name' => $judulLayar,
                'description' => Str::limit($deskripsi, 155),
                'inLanguage' => 'id-ID',
                'isPartOf' => ['@id' => route('beranda') . '#website'],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => $crumbs,
            ],
        ];

        if ($berita->isNotEmpty()) {
            $jsonLd[] = [
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                'name' => $judulSeo,
                'numberOfItems' => $total,
                'itemListOrder' => 'https://schema.org/ItemListOrderDescending',
                'itemListElement' => $berita->values()->map(fn ($art, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'url' => route('berita.detail', $art->slug),
                    'name' => $art->judul,
                ])->all(),
            ];
        }

        // Halaman pencarian tetap noindex, tapi nilai robots-nya lewat SeoSitus
        // agar `seo_robots_default` dan gerbang `seo_indexing` berlaku (FR-SEO-6).
        // `robotsUntuk(null)` = ROBOTS_BAWAAN, jadi head baseline tidak berubah.
        $ogGlobal = SeoSitus::ogImageUrl();

        $seo = [
            'title' => $judulLayar,
            'description' => Str::limit($deskripsi, 155),
            'canonical' => $canonical,
            'robots' => SeoSitus::robotsUntuk($this->cari !== '' ? 'noindex, follow' : null),
            'image' => $ogGlobal ?? $artikelUtama?->gambar_url,
            'image_alt' => $ogGlobal !== null ? $judulLayar : $artikelUtama?->judul,
            'preload_image' => $artikelUtama?->gambar_url,
            'type' => 'website',
            'jsonLd' => $jsonLd,
        ];

        return view('livewire.frontend.media.berita-index', [
            'berita' => $berita,
            'total' => $total,
            'navAktif' => $nav,
            'judul' => $judul,
            'labelKategori' => $this->kategoriSlug === 'home' ? null : $labelKategori,
            'labelTag' => $namaTag,
            'regions' => $regions,
            'navCategories' => config('portal.nav_categories', []),
            'trending' => PortalData::trending(8),
            'terpopuler' => Berita::terbit()->with('kategori')->orderByDesc('jumlah_dilihat')->take(5)->get(),
        ])->layout('components.layouts.portal', [
            'title' => $judulLayar,
            'activeNav' => $nav['label'] ?? 'HOME',
            'portalPage' => 'berita',
            'seo' => $seo,
        ]);
    }

    private function normalizeKategori(?string $slug): string
    {
        $slug = $slug ? mb_strtolower(trim($slug)) : 'home';

        if (in_array($slug, ['home', 'semua'], true)) {
            return 'home';
        }

        $nav = collect(config('portal.nav_categories', []))->firstWhere('slug', $slug);

        if ($nav) {
            return $nav['slug'];
        }

        if (KategoriBerita::query()->where('slug', $slug)->exists()) {
            return $slug;
        }

        abort(404);
    }

    private function kategoriUrl(string $slug): string
    {
        return in_array($slug, ['home', 'semua'], true)
            ? route('berita')
            : route('berita.kategori', $slug);
    }

    /**
     * Nama tag aslinya tidak disimpan (hanya slug yang ada di URL), jadi dicari
     * lewat penyaringan longgar pada kolom `tag` lalu dicocokkan persis di PHP.
     */
    private function tag(): ?string
    {
        if ($this->namaTag !== null) {
            return $this->namaTag;
        }

        $kata = array_values(array_filter(explode('-', $this->tagSlug)));

        if ($kata === []) {
            return null;
        }

        $pola = '%' . implode('%', array_map('mb_strtolower', $kata)) . '%';

        // Penyaring longgar pada kolom `tag` lewat ekspresi portabel: MySQL
        // menyimpan `tag` sebagai JSON (LIKE harus lewat CAST teks), sedangkan
        // Postgres memetakan CHAR ke character(1) sehingga wajib TEXT. Tanpa ini
        // kandidat selalu kosong di Neon dan setiap halaman tag berakhir 404.
        $kandidat = Berita::query()
            ->terbit()
            ->whereNotNull('tag')
            ->whereRaw(Berita::ekspresiTag(true), [$pola])
            ->pluck('tag')
            ->flatten()
            ->filter()
            ->unique();

        foreach ($kandidat as $nama) {
            if (Str::slug((string) $nama) === $this->tagSlug) {
                return $this->namaTag = (string) $nama;
            }
        }

        return null;
    }
}
