@props([
    'seo' => [],
    'title' => null,
    'jsonLd' => [],
    'rss' => true,
    'gtag' => true,
    'icons' => true,
])

@php
    // Kontrak $seo portal dipertahankan apa adanya (B-6): kunci yang sudah ada
    // tetap dipakai, default kini berasal dari pengaturan backend, bukan string
    // hardcoded, dan tidak ada halaman yang perlu ditulis ulang.
    $s = is_array($seo) ? $seo : [];

    $judul = trim((string) ($s['title'] ?? ''))
        ?: trim((string) ($title ?? ''))
        ?: trim(strip_tags((string) $slot))
        ?: \App\Support\SeoSitus::titleDefault();

    $title = $judul;
    $description = trim((string) ($s['description'] ?? '')) ?: \App\Support\SeoSitus::descriptionDefault();
    $canonical = trim((string) ($s['canonical'] ?? '')) ?: \App\Support\SeoSitus::currentUrl();
    $robots = \App\Support\SeoSitus::robotsUntuk($s['robots'] ?? null);
    $type = $s['type'] ?? 'website';
    $ogTitle = $s['og_title'] ?? $title;

    $absolut = function ($nilai) {
        if (! is_string($nilai) || trim($nilai) === '') {
            return null;
        }

        return \App\Support\SeoSitus::isUrlAbsolut($nilai) ? $nilai : \App\Support\SeoSitus::url('/'.ltrim($nilai, '/'));
    };

    $image = $absolut($s['image'] ?? null) ?? \App\Support\SeoSitus::ogImageUrl();
    $imageAlt = $s['image_alt'] ?? $title;
    $preload = $absolut($s['preload_image'] ?? null);

    $siteName = \App\Support\SeoSitus::namaSitus();
    $twitter = \App\Support\SeoSitus::twitterHandle();
    $webmaster = \App\Support\SeoSitus::webmasterMeta();
    $hreflang = \App\Support\SeoSitus::hreflangAktif();
    $pwa = \App\Support\SeoSitus::pwaAktif();
    $ikonVarian = ['size16' => '16x16', 'size32' => '32x32', 'size192' => '192x192'];
@endphp

<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
@if (! empty($s['author']))
    <meta name="author" content="{{ $s['author'] }}">
@endif
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonical }}">
@if ($hreflang)
    <link rel="alternate" hreflang="id-ID" href="{{ $canonical }}">
    <link rel="alternate" hreflang="x-default" href="{{ $canonical }}">
@endif

{{-- Ikon non-expiring + cache-buster (FR-FV-1, FR-FV-4). --}}
@if ($icons)
    <link rel="icon" href="{{ \App\Support\SeoSitus::faviconUrl() }}" sizes="any">
    @foreach ($ikonVarian as $varian => $dimensi)
        <link rel="icon" type="image/png" href="{{ \App\Support\SeoSitus::iconUrl($varian) }}" sizes="{{ $dimensi }}">
    @endforeach
    <link rel="apple-touch-icon" href="{{ \App\Support\SeoSitus::appleTouchIconUrl() }}">
@endif

<meta name="theme-color" content="{{ \App\Support\SeoSitus::themeColor() }}">

@foreach ($webmaster as $nama => $nilai)
    <meta name="{{ $nama }}" content="{{ $nilai }}">
@endforeach

@if ($preload)
    <link rel="preload" as="image" href="{{ $preload }}" fetchpriority="high">
@endif

<meta property="og:locale" content="id_ID">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
@if ($image)
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:alt" content="{{ $imageAlt }}">
    <meta property="og:image:width" content="{{ \App\Support\SeoSitus::ogImageWidth() }}">
    <meta property="og:image:height" content="{{ \App\Support\SeoSitus::ogImageHeight() }}">
@endif
@if (! empty($s['published_time']))
    <meta property="article:published_time" content="{{ $s['published_time'] }}">
@endif
@if (! empty($s['modified_time']))
    <meta property="article:modified_time" content="{{ $s['modified_time'] }}">
@endif
@if (! empty($s['section']))
    <meta property="article:section" content="{{ $s['section'] }}">
@endif
@foreach (($s['tags'] ?? []) as $tag)
    <meta property="article:tag" content="{{ $tag }}">
@endforeach

<meta name="twitter:card" content="summary_large_image">
@if ($twitter)
    <meta name="twitter:site" content="{{ $twitter }}">
@endif
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $description }}">
@if ($image)
    <meta name="twitter:image" content="{{ $image }}">
    <meta name="twitter:image:alt" content="{{ $imageAlt }}">
@endif

@if ($rss && \App\Support\SeoSitus::feedAktif())
    <link rel="alternate" type="application/rss+xml" title="{{ \App\Support\SeoSitus::labelFeed() }} | RSS Feed" href="{{ \App\Support\SeoSitus::routeUrl('feed') }}">
@endif

@php
    // Kontrak input JSON-LD: DAFTAR blok (kunci numerik) -> satu <script> per
    // elemen, TETAPI satu OBJEK graph (kunci string, mis. ['@context' => ...,
    // '@graph' => [...]] seperti $defaultJsonLd layout portal) harus tetap utuh
    // sebagai satu blok. `array_merge` saja memecah objek itu menjadi dua blok
    // — `"https://schema.org"` telanjang (bukan JSON-LD sah) plus array tanpa
    // pembungkus @graph — sehingga bentuk structured-data baseline berubah.
    $blokDari = function ($nilai) {
        if (! is_array($nilai) || $nilai === []) {
            return [];
        }

        return array_keys($nilai) === range(0, count($nilai) - 1) ? $nilai : [$nilai];
    };

    $blokir = array_merge($blokDari($jsonLd), $blokDari($s['jsonLd'] ?? null));
@endphp
@foreach ($blokir as $ld)
    <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endforeach

@if (\Illuminate\Support\Facades\Route::has('pwa.manifest'))
    {{-- Fase 2b: tautan manifest + iOS meta HANYA saat pwa_enabled opt-in ON,
         sedangkan komponen registrasi selalu dirender. Alasannya: saat admin
         mematikan PWA, markup manifest memang harus hilang, tetapi skrip
         pencabutan registrasi service worker justru wajib berjalan (tanpa itu
         SW yang terlanjur terpasang mengendalikan fetch selamanya). --}}
    @if ($pwa)
        {{-- Path relatif, bukan URL kanonik absolut: `start_url`/`scope` manifest
             harus satu origin dengan dokumen. `routeUrl()` memakai basis publik
             kanonik yang saat development/tunnel bisa beda dari host halaman,
             sehingga manifest diabaikan browser. --}}
        <link rel="manifest" href="{{ route('pwa.manifest', [], false) }}">
        @if (\App\Support\SeoSitus::iosMetaAktif())
            <meta name="mobile-web-app-capable" content="yes">
            <meta name="apple-mobile-web-app-capable" content="yes">
            <meta name="apple-mobile-web-app-status-bar-style" content="default">
            <meta name="apple-mobile-web-app-title" content="{{ \App\Support\SeoSitus::pwa()['short_name'] }}">
        @endif
    @endif

    <x-pwa.register :aktif="$pwa" />
@endif

@if ($gtag)
    @include('components.analytics.gtag')
@endif
