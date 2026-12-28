@props([
    'placement' => null,
    'label' => null,
    'lazy' => null,
    'minHeight' => null,
    'varian' => 'banner', // 'banner' | 'native' | 'in-feed'
])

@php
    // Null-safe: service/backend boleh belum ada. Tanpa iklan => string kosong murni.
    $ads = \App\Support\IklanSisip::tampil($placement);
    if (!is_array($ads)) {
        $ads = null;
    }

    $hp = $ads ? \App\Support\IklanSisip::tema() : false;
    $mode = strtolower((string) ($ads['mode'] ?? 'banner'));

    // 'slot' bisa berupa model IklanSlot: kunci diambil prop 'kunci' / fallback placement.
    $slotKunci = \App\Support\IklanSisip::kunci($ads, (string) $placement);

    // Varian mengikuti format slot (leaderboard/rectangle/skyscraper/responsive -> banner).
    $formatSlot = strtolower((string) ($ads['format'] ?? ''));
    if ($varian === 'banner' && in_array($formatSlot, ['native', 'in-feed'], true)) {
        $varian = $formatSlot;
    }

    $gambar = trim((string) ($ads['gambar'] ?? ''));
    $kode = trim((string) ($ads['html'] ?? ''));
    $url = trim((string) ($ads['url'] ?? ''));
    $klik = trim((string) ($ads['klik_url'] ?? ''));
    if ($klik === '') {
        $klik = (string) \App\Support\IklanSisip::tautanLacak('iklan.klik', array_filter([
            'id' => \App\Support\IklanSisip::id($ads),
            's' => $slotKunci,
        ]));
    }
    $href = $klik !== '' ? $klik : $url;

    $target = in_array((string) ($ads['target'] ?? ''), ['_self', '_blank'], true) ? (string) $ads['target'] : '_blank';
    $rel = trim((string) ($ads['rel'] ?? '')) ?: 'nofollow sponsored noopener';
    if (!str_contains($rel, 'noopener')) {
        $rel .= ' noopener';
    }

    $labelIklan = trim((string) ($label ?? ($ads['label'] ?? ''))) ?: 'Iklan';
    $imprint = trim((string) ($ads['imprint'] ?? ''));
    // imprint yang identik dengan label hanya mengulang teks ("Iklan · Iklan") => jangan dirender.
    if ($imprint !== '' && mb_strtolower($imprint) === mb_strtolower($labelIklan)) {
        $imprint = '';
    }
    $lazyAktif = is_null($lazy) ? (bool) ($ads['lazy'] ?? true) : (bool) $lazy;

    $tinggi = \App\Support\IklanSisip::px($minHeight ?: ($ads['tinggi'] ?? null));
    $tinggiMobile = \App\Support\IklanSisip::px($ads['tinggi_mobile'] ?? null) ?: $tinggi;
    // Lebar maksimum unit iklan pada breakpoint mobile (dipakai boot CSS via --ad-w).
    $lebarMobile = \App\Support\IklanSisip::px($ads['lebar_mobile'] ?? null);
    $lebarImg = (int) ($ads['width'] ?? 0);
    $tinggiImg = (int) ($ads['height'] ?? 0);

    $judulIklan = \App\Support\IklanSisip::teks($ads, ['judul', 'judul_iklan', 'nama', 'alt']);
    $gantiAlt = \App\Support\IklanSisip::teks($ads, ['alt', 'alt_teks']) ?: $judulIklan;
    $deskripsiIklan = \App\Support\IklanSisip::teks($ads, ['pengiklan', 'deskripsi', 'ringkasan', 'imprint', 'catatan']);
    $ctaIklan = \App\Support\IklanSisip::teks($ads, ['teks_tombol', 'cta', 'call_to_action']) ?: 'Pelajari';

    $fingerprint = (string) ($ads['impresi_url'] ?? '');
    if ($fingerprint === '') {
        $fingerprint = (string) \App\Support\IklanSisip::tautanLacak('iklan.impresi', array_filter([
            'id' => \App\Support\IklanSisip::id($ads),
            's' => $slotKunci,
        ]));
    }
    $rekamImpresi = $fingerprint !== '' && \App\Support\IklanSisip::bolehImpresi($slotKunci . '|' . $fingerprint);

    // CSS var saja (tanpa Tailwind dynamic class) supaya aman dari purge.
    $gaya = '';
    if ($tinggiMobile || $tinggi) {
        $gaya .= $tinggiMobile ? '--ad-h:' . $tinggiMobile . ';' : '';
        $gaya .= $tinggi ? '--ad-h-lg:' . $tinggi . ';' : '';
    }
    if ($lebarMobile) {
        $gaya .= '--ad-w:' . $lebarMobile . ';';
    }

    $adaVisual = $mode === 'kode'
        ? $kode !== ''
        : ($gambar !== '' || $kode !== '' || $judulIklan !== '');

    // Route tampilan: embed (kode jaringan) | gambar (banner statis) | kartu (native/in-feed).
    $pakaiEmbed = $mode === 'kode' || ($gambar === '' && $kode !== '');
    $pakaiGambar = !$pakaiEmbed && $varian === 'banner' && $gambar !== '';
    $tautanKartu = $href;

    $wadahDasar = $hp
        ? 'bg-white/70 border border-gray-200/80 rounded-2xl'
        : 'bg-slate-50/70 dark:bg-forest-card/50 border border-line/70 dark:border-forest-border/70 rounded-lg';

    if ($varian === 'banner') {
        $rootClass = 'relative w-full overflow-hidden py-2 '.$wadahDasar;
    } elseif ($varian === 'in-feed') {
        $rootClass = 'relative w-full overflow-hidden py-0';
    } else {
        $rootClass = 'relative w-full overflow-hidden py-0';
    }
@endphp

@if($ads && $adaVisual)
    <div {{ $attributes->merge(['class' => $rootClass]) }}
         data-ad-slot="{{ $slotKunci }}"
         data-ad-varian="{{ $varian }}"
         data-ad-mode="{{ $mode }}"
         @if($gaya) style="{{ $gaya }}" @endif>
        <div class="flex items-center gap-1.5 px-0.5 pb-1.5">
            <span class="text-[11px] uppercase tracking-wide opacity-60 {{ $hp ? 'text-hpanel-muted font-medium' : 'text-slate-500 dark:text-slate-400 font-semibold' }}">{{ $labelIklan }}</span>
            @if($imprint !== '')
                <span class="text-[11px] uppercase tracking-wide opacity-60 {{ $hp ? 'text-hpanel-muted font-normal' : 'text-slate-400 dark:text-slate-500 font-medium' }} truncate">&middot; {{ $imprint }}</span>
            @endif
        </div>

        @if($pakaiEmbed)
            <div class="ad-embed w-full flex justify-center" data-ad-embed data-ad-media data-ad-lazy="{{ $lazyAktif ? 1 : 0 }}">
                @if($lazyAktif)
                    <template data-ad-code>{!! $kode !!}</template>
                @else
                    {!! $kode !!}
                @endif
            </div>
        @elseif($pakaiGambar)
            <div class="flex justify-center" data-ad-media>
                @if($href !== '')
                    <a href="{{ $href }}" target="{{ $target }}" rel="{{ $rel }}" class="block max-w-full">
                @endif
                <img src="{{ $gambar }}" alt="{{ $gantiAlt !== '' ? $gantiAlt : $labelIklan . ' — ' . $slotKunci }}"
                     @if($lebarImg > 0) width="{{ $lebarImg }}" @endif
                     @if($tinggiImg > 0) height="{{ $tinggiImg }}" @endif
                     loading="{{ $lazyAktif ? 'lazy' : 'eager' }}" decoding="async" fetchpriority="low"
                     class="block mx-auto max-w-full h-auto object-contain" />
                @if($href !== '')
                    </a>
                @endif
            </div>
        @else
            <x-ui.ad-native
                :judul="$judulIklan"
                :alt="$gantiAlt"
                :deskripsi="$deskripsiIklan"
                :gambar="$gambar"
                :url="$tautanKartu"
                :target="$target"
                :rel="$rel"
                :label="$labelIklan"
                :cta="$ctaIklan"
                :lazy="$lazyAktif"
                :varian="$varian"
                :tema-hp="$hp"
            />
        @endif

        @if($rekamImpresi)
            <img data-ad-impresi
                 data-ad-src="{{ $fingerprint }}"
                 data-ad-key="{{ $slotKunci }}"
                 width="1" height="1" alt="" aria-hidden="true" loading="lazy" decoding="async"
                 class="absolute w-px h-px opacity-0 pointer-events-none" />
            <noscript><img src="{{ $fingerprint }}" width="1" height="1" alt="" aria-hidden="true" class="absolute w-px h-px opacity-0 pointer-events-none" /></noscript>
        @endif
    </div>

    {!! \App\Support\IklanSisip::boot() !!}
@endif
