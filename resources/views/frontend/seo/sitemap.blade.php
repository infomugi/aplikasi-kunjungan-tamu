{!! '<'.'?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach ([
        ['loc' => \App\Support\SeoSitus::routeUrl('beranda'), 'priority' => '1.0', 'changefreq' => 'hourly'],
        ['loc' => \App\Support\SeoSitus::routeUrl('berita'), 'priority' => '0.9', 'changefreq' => 'hourly'],
        ['loc' => \App\Support\SeoSitus::routeUrl('galeri'), 'priority' => '0.6', 'changefreq' => 'weekly'],
        ['loc' => \App\Support\SeoSitus::routeUrl('unduhan'), 'priority' => '0.5', 'changefreq' => 'weekly'],
        ['loc' => \App\Support\SeoSitus::routeUrl('lapor'), 'priority' => '0.6', 'changefreq' => 'monthly'],
        ['loc' => \App\Support\SeoSitus::routeUrl('kontak'), 'priority' => '0.4', 'changefreq' => 'monthly'],
    ] as $halaman)
        <url>
            <loc>{{ $halaman['loc'] }}</loc>
            @if (!empty($terakhir))
                <lastmod>{{ $terakhir->toAtomString() }}</lastmod>
            @endif
            <changefreq>{{ $halaman['changefreq'] }}</changefreq>
            <priority>{{ $halaman['priority'] }}</priority>
        </url>
    @endforeach
    @foreach ($kategori as $cat)
        <url>
            <loc>{{ \App\Support\SeoSitus::routeUrl('berita.kategori', ['kategori' => $cat['slug']]) }}</loc>
            @if (!empty($terakhir))
                <lastmod>{{ $terakhir->toAtomString() }}</lastmod>
            @endif
            <changefreq>hourly</changefreq>
            <priority>0.7</priority>
        </url>
    @endforeach
    @foreach ($wilayah as $wil)
        <url>
            <loc>{{ \App\Support\SeoSitus::routeUrl('berita', ['wilayah' => $wil->nama]) }}</loc>
            @if (!empty($terakhir))
                <lastmod>{{ $terakhir->toAtomString() }}</lastmod>
            @endif
            <changefreq>daily</changefreq>
            <priority>0.6</priority>
        </url>
    @endforeach
    @foreach ($tag as $slug)
        <url>
            <loc>{{ \App\Support\SeoSitus::routeUrl('berita.tag', ['tag' => $slug]) }}</loc>
            @if (!empty($terakhir))
                <lastmod>{{ $terakhir->toAtomString() }}</lastmod>
            @endif
            <changefreq>daily</changefreq>
            <priority>0.6</priority>
        </url>
    @endforeach
    @foreach ($berita as $item)
        <url>
            <loc>{{ \App\Support\SeoSitus::routeUrl('berita.detail', ['slug' => $item->slug]) }}</loc>
            @if ($item->diperbarui_pada ?? $item->tanggal_publikasi)
                <lastmod>{{ ($item->diperbarui_pada ?? $item->tanggal_publikasi)->toAtomString() }}</lastmod>
            @endif
            <changefreq>weekly</changefreq>
            <priority>0.8</priority>
        </url>
    @endforeach
</urlset>
