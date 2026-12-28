<?php

namespace App\Livewire\Frontend\Media;

use App\Models\Content\Berita;
use App\Support\AsetMedia;
use App\Support\PortalData;
use App\Support\SeoSitus;
use Illuminate\Support\Str;
use Livewire\Component;

class BeritaDetail extends Component
{
    public string $slug;

    public string $pesanMode = '';

    public function mount(string $slug): void
    {
        $this->slug = $slug;

        $berita = Berita::terbit()->where('slug', $slug)->firstOrFail();
        Berita::whereKey($berita->getKey())->toBase()->increment('jumlah_dilihat');
    }

    /**
     * Ubah mode tampilan galeri artikel. Hanya Super Admin yang diizinkan,
     * dan hanya menyentuh kolom mode_galeri (isi konten & galeri tidak diubah).
     */
    public function ubahModeGaleri(string $mode): void
    {
        $pengguna = auth()->user();
        abort_unless($pengguna && $pengguna->peran?->slug === 'super-admin', 403);

        abort_unless(in_array($mode, ['slide', 'pagination', 'satu_halaman'], true), 422);

        $berita = Berita::terbit()->where('slug', $this->slug)->firstOrFail();
        $berita->update(['mode_galeri' => $mode]);

        $label = match ($mode) {
            'pagination' => 'Pagination',
            'satu_halaman' => 'Satu Halaman',
            default => 'Slide',
        };

        $this->pesanMode = 'Mode galeri diperbarui ke ' . $label . '.';
    }

    public function render()
    {
        $berita = Berita::terbit()
            ->with(['kategori', 'penulis', 'galeri'])
            ->where('slug', $this->slug)
            ->firstOrFail();

        $terkait = Berita::query()
            ->terbit()
            ->with('kategori')
            ->where('kategori_id', $berita->kategori_id)
            ->whereKeyNot($berita->id)
            ->latest('tanggal_publikasi')
            ->take(4)
            ->get();

        if ($terkait->count() < 4) {
            $tambahan = Berita::query()
                ->terbit()
                ->with('kategori')
                ->whereNotIn('id', $terkait->pluck('id')->push($berita->id)->all())
                ->latest('tanggal_publikasi')
                ->take(4 - $terkait->count())
                ->get();

            $terkait = $terkait->concat($tambahan);
        }

        $deskripsiLama = Str::limit(strip_tags($berita->ringkasan ?? $berita->isi_konten), 155);
        $url = route('berita.detail', $berita->slug);
        $diterbitkan = $berita->tanggal_publikasi?->toIso8601String();
        $diperbarui = ($berita->diperbarui_pada ?? $berita->tanggal_publikasi)?->toIso8601String();
        $kategori = $berita->kategori?->nama_kategori ?? 'Jabar News';

        // Fase 2a-2 item 1+2: metadata per-artikel menang, kolom kosong jatuh
        // kembali ke perilaku lama (turunan ringkasan/isi, gambar_utama, suffix
        // dari pengaturan). Suffix tidak lagi ditulis di sini, sehingga
        // `seo_title_suffix` berlaku (AC-3) dan `noindex`/`seo_robots` per
        // artikel dihormati lewat `robotsUntuk()` (AC-4/AC-5).
        $gambar = $berita->gambar_url;
        $seoJudul = trim((string) $berita->seo_title);
        $judulSeo = SeoSitus::gabungJudul($seoJudul !== '' ? $seoJudul : $berita->judul);
        $deskripsi = trim((string) $berita->seo_description) ?: $deskripsiLama;

        // `seo_image` menyimpan path disk privat, jadi URL-nya hanya boleh
        // berasal dari rute stream `berita.og.gambar` (bukan basis().path dan
        // bukan signed URL). Rute belum terpasang => fallback ke gambar utama,
        // bukan tautan rusak.
        $gambarSeo = trim((string) $berita->seo_image) === ''
            ? $gambar
            : (AsetMedia::urlStream('berita.og.gambar', ['slug' => $berita->slug], $berita->diperbarui_pada ?? $berita->tanggal_publikasi) ?? $gambar);

        // `noindex` adalah gerbang eksplisit editor: ia menambah `noindex` di
        // depan nilai `seo_robots`, tanpa menghapus `nofollow` yang sudah dipilih.
        $robotsHalaman = trim((string) $berita->seo_robots) ?: null;

        if ($berita->noindex && stripos((string) $robotsHalaman, 'noindex') === false) {
            $robotsHalaman = 'noindex, '.(stripos((string) $robotsHalaman, 'nofollow') !== false ? 'nofollow' : 'follow');
        }

        $terpopuler = Berita::query()
            ->terbit()
            ->with('kategori')
            ->orderByDesc('jumlah_dilihat')
            ->take(5)
            ->get();

        $trending = PortalData::trending();

        $jsonLd = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'NewsArticle',
                'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
                'headline' => Str::limit($berita->judul, 110),
                'description' => $deskripsi,
                'image' => array_values(array_filter([$gambar])),
                'datePublished' => $diterbitkan,
                'dateModified' => $diperbarui,
                'articleSection' => $kategori,
                'keywords' => implode(', ', $berita->tag_list ?? []),
                'inLanguage' => 'id-ID',
                'author' => [
                    '@type' => 'Person',
                    'name' => $berita->nama_penulis_tampil,
                ],
                'publisher' => [
                    '@type' => 'NewsMediaOrganization',
                    'name' => SeoSitus::namaSitus(),
                    'url' => route('beranda'),
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('beranda')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Berita', 'item' => route('berita')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $berita->judul, 'item' => $url],
                ],
            ],
        ];

        $seo = [
            'title' => $judulSeo,
            'og_title' => $seoJudul !== '' ? $seoJudul : $berita->judul,
            'description' => $deskripsi,
            'canonical' => $url,
            'robots' => SeoSitus::robotsUntuk($robotsHalaman),
            'image' => $gambarSeo,
            'image_alt' => $berita->judul,
            'preload_image' => $gambar,
            'type' => 'article',
            'author' => $berita->nama_penulis_tampil,
            'published_time' => $diterbitkan,
            'modified_time' => $diperbarui,
            'section' => $kategori,
            'tags' => $berita->tag_list ?? [],
            'jsonLd' => $jsonLd,
        ];

        $activeLabel = collect(config('portal.nav_categories', []))
            ->firstWhere('kategori', $berita->kategori?->nama_kategori)['label']
            ?? $berita->kategori?->nama_kategori
            ?? 'HOME';

        return view('livewire.frontend.media.berita-detail', [
            'berita' => $berita,
            'terkait' => $terkait,
            'terpopuler' => $terpopuler,
            'trending' => $trending,
        ])->layout('components.layouts.portal', [
            'title' => $judulSeo,
            'activeNav' => $activeLabel,
            'portalPage' => 'berita',
            'seo' => $seo,
        ]);
    }
}
