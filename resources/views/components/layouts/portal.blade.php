@php
    $portal = \App\Support\PortalData::layout();
    $activeNav = $activeNav ?? 'HOME';
    $portalPage = $portalPage ?? 'beranda';
    $cuacaUtama = array_key_first($portal['weather']) ?? 'Bandung';

    $seo = $seo ?? [];
    $siteName = \App\Support\SeoSitus::namaSitus();
    $siteTagline = \App\Support\SeoSitus::tagline();

    $socialLinks = array_values(array_filter([
        $portal['settings']['instagram'] ?? null,
        $portal['settings']['facebook'] ?? null,
        $portal['settings']['youtube'] ?? null,
    ], fn ($url) => is_string($url) && \Illuminate\Support\Str::startsWith($url, ['http://', 'https://'])));

    $beranda = \App\Support\SeoSitus::routeUrl('beranda');
    $publisherLogo = \App\Support\SeoSitus::publisherLogoUrl();

    $defaultJsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                '@id' => $beranda . '#website',
                'url' => $beranda,
                'name' => $siteName,
                'description' => $siteTagline,
                'inLanguage' => 'id-ID',
                'publisher' => ['@id' => $beranda . '#organization'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => [
                        '@type' => 'EntryPoint',
                        'urlTemplate' => \App\Support\SeoSitus::routeUrl('berita') . '?cari={search_term_string}',
                    ],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@type' => 'NewsMediaOrganization',
                '@id' => $beranda . '#organization',
                'name' => $siteName,
                'alternateName' => $siteName,
                'url' => $beranda,
                ...($publisherLogo ? ['logo' => ['@type' => 'ImageObject', 'url' => $publisherLogo]] : []),
                'email' => $portal['settings']['email'] ?? null,
                'telephone' => $portal['settings']['telepon'] ?? null,
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $portal['settings']['alamat'] ?? null,
                    'addressRegion' => 'Jawa Barat',
                    'addressCountry' => 'ID',
                ],
                'sameAs' => $socialLinks,
            ],
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-seo.meta :seo="$seo" :json-ld="$defaultJsonLd" />

    @isset($meta)
        {!! $meta !!}
    @endisset

    <script>
        (function () {
            try {
                var tema = localStorage.getItem('ji_theme_v3');
                if (tema === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://images.unsplash.com" crossorigin>
    <link rel="dns-prefetch" href="https://images.unsplash.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/portal.css', 'resources/js/portal.js'])
    @livewireStyles
</head>
<body class="bg-alabaster dark:bg-forest-charcoal text-slate-900 dark:text-slate-100 font-sans antialiased" data-portal-page="{{ $portalPage }}" x-data="{ editorMode: localStorage.getItem('kormi-editor-mode') === '1' }">

    <div id="pageProgress" aria-hidden="true" class="fixed top-0 inset-x-0 z-[80] h-0.5 pointer-events-none opacity-0 transition-opacity duration-200">
        <div class="h-full w-0 bg-gradient-to-r from-forest via-gold to-gold-light"></div>
    </div>

    @include('livewire.frontend.portal.partials.overlays.toast')

    {{-- Mode `$bare` = halaman fokus TANPA chrome situs: topbar, header/nav, footer,
         bottom-nav, dan seluruh overlays di-skip (bukan hanya header). Karena chrome-nya
         tidak ada, slot `global.header` dan `global.footer` — yang pada mode normal menempel
         ke header dan partial footer — memang tidak dipasang di cabang ini; ini by design,
         bukan slot yang hilang. Halaman bare memakai placement miliknya sendiri, mis.
         `lapor.top` pada livewire.frontend.lapor-jabar. --}}
    @unless ($bare ?? false)
        @include('livewire.frontend.portal.partials.topbar', ['portal' => $portal])
        @include('livewire.frontend.portal.partials.header', ['portal' => $portal, 'activeNav' => $activeNav])

        {{-- Iklan global: di bawah header sticky, tidak menutupi navigasi utama. --}}
        <x-ui.ad-slot placement="global.header" class="mx-auto max-w-7xl px-3.5 sm:px-6 lg:px-8 mt-3" />
    @endunless

    {{ $slot }}

    @unless ($bare ?? false)
        @include('livewire.frontend.portal.partials.footer', ['portal' => $portal])
        @include('livewire.frontend.portal.partials.mobile-bottom-nav')
        @include('livewire.frontend.portal.partials.overlays.search', ['portal' => $portal])
        @include('livewire.frontend.portal.partials.overlays.saved-drawer')
        @include('livewire.frontend.portal.partials.overlays.region-sheet')
        @include('livewire.frontend.portal.partials.overlays.video-modal')
        @include('livewire.frontend.portal.partials.overlays.shorts-modal')

        <button
            id="backToTopBtn"
            onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
            aria-label="Kembali ke atas"
            class="hidden fixed bottom-[70px] md:bottom-6 right-4 z-30 w-10 h-10 rounded-full bg-forest hover:bg-forest-hover text-gold-light border border-gold/50 shadow-xl flex items-center justify-center transition-all duration-300"
        >
            <i data-lucide="arrow-up" class="w-4 h-4"></i>
        </button>
    @endunless

    @php
        $portalPayload = [
            'page' => $portalPage,
            'berandaUrl' => $portal['berandaUrl'],
            'beritaUrl' => $portal['beritaUrl'],
            'articles' => $portal['articles'],
            'spotlight' => $portal['spotlight'],
            'shorts' => $portal['shorts'],
            'regions' => $portal['regions'],
            'weather' => $portal['weather'],
            'trending' => $portal['trending'],
        ];
    @endphp
    <script>
        window.PORTAL_DATA = @json($portalPayload);
    </script>

    <x-analytics.consent />

    @livewireScripts
</body>
</html>
