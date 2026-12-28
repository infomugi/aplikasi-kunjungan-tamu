@props([
    'judul' => null,
    'alt' => null,
    'deskripsi' => null,
    'gambar' => null,
    'url' => null,
    'target' => '_blank',
    'rel' => 'nofollow sponsored noopener',
    'label' => 'Iklan',
    'cta' => 'Pelajari',
    'lazy' => true,
    'varian' => 'native', // 'native' | 'in-feed'
    'temaHp' => false,
])

@php
    // Komponen presentasi iklan native: dipakai x-ui.ad-slot, tapi aman dipanggil
    // langsung selama tidak ada data iklan (tanpa url/gambar/judul -> tidak render).
    $hp = (bool) $temaHp;
    $ada = trim((string) $url) !== '' || trim((string) $gambar) !== '' || trim((string) $judul) !== '';
    $punyaTautan = trim((string) $url) !== '';
    $teksAlt = trim((string) $alt) ?: (trim((string) $judul) ?: trim((string) $label));
    $inFeed = $varian === 'in-feed';
    $radius = $hp ? 'rounded-2xl' : 'rounded-xl sm:rounded-2xl';

    $wadahKelas = 'group block w-full overflow-hidden border ' . $radius . ' '
        . ($hp
            ? 'bg-white border-gray-200/90'
            : 'bg-white dark:bg-forest-card border-line dark:border-forest-border')
        . ($inFeed ? ' p-2 sm:p-2.5 flex items-stretch gap-3' : ' p-3')
        . ' transition-colors'
        . ($punyaTautan ? ' hover:border-gold/60 dark:hover:border-gold/50' : '');
@endphp

@if($ada)
    {{-- Tanpa URL tujuan: <a> tanpa href = elemen statis (tidak focusable), bukan tautan kosong ke "#". --}}
    <a {{ $attributes->merge(['class' => $wadahKelas]) }}
       @if($punyaTautan) href="{{ $url }}" target="{{ $target }}" rel="{{ $rel }}" @endif
       data-ad-native="{{ $varian }}">
        @if(trim((string) $gambar) !== '')
            <img src="{{ $gambar }}" alt="{{ $teksAlt }}"
                 loading="{{ $lazy ? 'lazy' : 'eager' }}" decoding="async" fetchpriority="low"
                 class="{{ $inFeed ? 'w-[92px] sm:w-[132px] shrink-0 aspect-[4/3] object-cover rounded-lg bg-slate-100 dark:bg-forest-border' : 'w-full aspect-[16/9] object-cover rounded-lg bg-slate-100 dark:bg-forest-border' }}" />
        @endif

        <div class="{{ $inFeed ? 'min-w-0 flex-1 flex flex-col justify-between gap-1' : 'mt-2.5 space-y-1' }}">
            <div>
                <span class="text-[11px] uppercase tracking-wide opacity-60 {{ $hp ? 'text-hpanel-muted font-medium' : 'text-slate-500 dark:text-slate-400 font-semibold' }}">{{ $label }}</span>
                @if(trim((string) $judul) !== '')
                    <p class="{{ $inFeed ? 'text-[13px] sm:text-sm' : 'text-sm sm:text-[15px]' }} font-bold leading-snug text-slate-900 dark:text-slate-100 line-clamp-2">{{ $judul }}</p>
                @endif
                @if(trim((string) $deskripsi) !== '' && !$inFeed)
                    <p class="text-[12px] text-slate-500 dark:text-slate-400 leading-relaxed line-clamp-2">{{ $deskripsi }}</p>
                @endif
            </div>

            @if(trim((string) $cta) !== '')
                {{-- Sengaja bukan tombol brand: tautan teks ber-garis bawah agar tidak meniru CTA konten. --}}
                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400 underline underline-offset-2 decoration-slate-300 dark:decoration-forest-border group-hover:text-forest dark:group-hover:text-gold-light transition-colors">
                    <span>{{ $cta }}</span>
                    <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                </span>
            @endif
        </div>
    </a>
@endif
