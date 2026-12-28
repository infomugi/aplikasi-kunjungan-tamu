@php
    // Judul kanal memakai SeoSitus::labelFeed() (M2): nama situs + label baseline,
    // bukan `$namaSitus — $titleSuffix` yang menghasilkan "Jabar Istimewa — Jabar Istimewa".
    // MIME gambar diturunkan dari ekstensi path/URL, default JPEG.
    $mimeGambar = function (?string $path): string {
        $ekstensi = strtolower(pathinfo((string) parse_url((string) $path, PHP_URL_PATH), PATHINFO_EXTENSION));

        return match ($ekstensi) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/jpeg',
        };
    };
@endphp
{!! '<'.'?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:media="http://search.yahoo.com/mrss/">
    <channel>
        <title>{{ \App\Support\SeoSitus::labelFeed() }}</title>
        <link>{{ \App\Support\SeoSitus::routeUrl('beranda') }}</link>
        <description>{{ \App\Support\SeoSitus::descriptionDefault() }}</description>
        <language>id-ID</language>
        @if ($berita->isNotEmpty())
            <lastBuildDate>{{ ($berita->first()->diperbarui_pada ?? $berita->first()->tanggal_publikasi)?->toRssString() }}</lastBuildDate>
        @endif
        <atom:link href="{{ \App\Support\SeoSitus::routeUrl('feed') }}" rel="self" type="application/rss+xml" />
        @foreach ($berita as $item)
            @php($gambarMentah = trim((string) ($item->gambar_utama ?? '')))
            {{-- `length` wajib diisi byte sungguhan: nilai 0 dulu dipakai sebagai
                 tempat kosong. Ukuran dibaca sekali per berkas lalu di-cache
                 sehari (AsetMedia::ukuran). Untuk gambar CDN eksternal ukuran tidak
                 dapat dipastikan tanpa request jaringan, jadi atributnya DILEPAS —
                 enclosure tanpa length lebih jujur daripada angka palsu, dan
                 `media:content` tetap ada untuk pembaca yang memakai mrss. --}}
            @php($ukuranGambar = $gambarMentah !== '' ? \App\Support\AsetMedia::ukuran($gambarMentah) : null)
            <item>
                <title>{{ $item->judul }}</title>
                <link>{{ \App\Support\SeoSitus::routeUrl('berita.detail', ['slug' => $item->slug]) }}</link>
                <guid isPermaLink="true">{{ \App\Support\SeoSitus::routeUrl('berita.detail', ['slug' => $item->slug]) }}</guid>
                @if ($item->tanggal_publikasi)
                    <pubDate>{{ $item->tanggal_publikasi->toRssString() }}</pubDate>
                @endif
                @if ($gambarMentah !== '')
                    <enclosure url="{{ $item->gambar_url }}" type="{{ $mimeGambar($gambarMentah) }}"@if ($ukuranGambar !== null) length="{{ $ukuranGambar }}"@endif />
                    <media:content url="{{ $item->gambar_url }}" medium="image" type="{{ $mimeGambar($gambarMentah) }}" />
                @endif
                @if ($item->kategori)
                    <category>{{ $item->kategori->nama_kategori }}</category>
                @endif
                @foreach ($item->tag_list as $tag)
                    @if (is_scalar($tag) && trim((string) $tag) !== '')
                        <category>{{ trim((string) $tag) }}</category>
                    @endif
                @endforeach
                <dc:creator>{{ $item->nama_penulis_tampil }}</dc:creator>
                @php($deskripsiItem = \Illuminate\Support\Str::limit(strip_tags($item->ringkasan ?? $item->isi_konten), 300))
                <description><![CDATA[{{ str_replace(']]>', ']]]]><![CDATA[>', $deskripsiItem) }}]]></description>
            </item>
        @endforeach
    </channel>
</rss>