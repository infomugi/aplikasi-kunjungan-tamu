@php
    $navUser = auth()->user();
    $isSuper = $navUser?->isSuperAdmin() ?? true;

    $link = 'flex items-center gap-3 px-3 py-2 rounded-lg transition-colors';
    $linkIdle = 'hover:bg-black/[0.04]';
    $linkActive = 'bg-white text-hpanel-text font-semibold shadow-[0_1px_2px_rgba(0,0,0,0.05)]';
    $iconIdle = 'text-[#5B5E6D]';

    $menuUtama = [
        ['label' => 'Dashboard', 'url' => route('admin.dashboard'), 'pattern' => 'admin.dashboard', 'icon' => 'layout-dashboard'],
    ];

    // Menu CMS bawaan starterkit (berita, galeri, iklan, laporan warga, dll.) sengaja
    // tidak ditampilkan. Rutenya tetap ada dan masih dapat dibuka lewat pencarian cepat.
    $grup = [];
    if ($menuKunjungan = \App\Support\Kunjungan\MenuKunjungan::untuk($navUser)) {
        $grup[] = ['key' => 'kunjungan', 'label' => 'Kunjungan Tamu', 'items' => $menuKunjungan];
    }
    if ($isSuper) {
        $grup[] = [
            'key' => 'akses',
            'label' => 'Pengguna & Akses',
            'items' => [
                ['label' => 'Daftar Pengguna', 'url' => route('admin.pengguna'), 'pattern' => 'admin.pengguna*', 'icon' => 'users-round'],
                ['label' => 'Peran & Hak Akses', 'url' => route('admin.peran'), 'pattern' => 'admin.peran*', 'icon' => 'shield-check'],
            ],
        ];
        $grup[] = [
            'key' => 'cms',
            'label' => 'Pengaturan',
            'items' => [
                ['label' => 'Konfigurasi Situs', 'url' => route('admin.pengaturan'), 'pattern' => 'admin.pengaturan*', 'icon' => 'sliders-horizontal'],
            ],
        ];
    }
    $grup[] = [
        'key' => 'akun',
        'label' => 'Akun',
        'items' => [
            ['label' => 'Profil Saya', 'url' => route('admin.profil'), 'pattern' => 'admin.profil*', 'icon' => 'user-round'],
        ],
    ];
@endphp

<nav aria-label="Navigasi utama" class="flex-1 overflow-y-auto px-3 py-3.5 space-y-0.5 text-[13px] font-medium text-[#2F323A]">
    @foreach($menuUtama as $item)
        @php $aktif = request()->routeIs($item['pattern']); @endphp
        <a href="{{ $item['url'] }}" wire:navigate @click="mobileOpen = false"
            @if($aktif) aria-current="page" @endif
            class="{{ $link }} {{ $aktif ? $linkActive : $linkIdle }}">
            <i data-lucide="{{ $item['icon'] }}" class="w-[18px] h-[18px] shrink-0 {{ $aktif ? 'text-hpanel-text' : $iconIdle }}"></i>
            <span class="truncate">{{ $item['label'] }}</span>
            @if((int) ($item['badge'] ?? 0) > 0)
                <span class="sr-only">, {{ $item['badge'] }} laporan baru belum ditindaklanjuti</span>
                <span aria-hidden="true" title="{{ $item['badge'] }} laporan baru belum ditindaklanjuti"
                    class="ml-auto inline-flex h-[18px] min-w-[18px] shrink-0 items-center justify-center rounded-full bg-hpanel-purple px-1.5 text-[10px] font-semibold leading-none text-white">
                    {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                </span>
            @endif
        </a>
    @endforeach

    @foreach($grup as $g)
        @php $grupAktif = collect($g['items'])->contains(fn ($i) => request()->routeIs($i['pattern'])); @endphp
        <div class="border-t border-gray-200/90 my-3"></div>

        <div x-data="{ open: {{ $grupAktif ? 'true' : 'false' }} || localStorage.getItem('cms_nav_{{ $g['key'] }}') !== '0' }">
            <button type="button"
                @click="open = !open; localStorage.setItem('cms_nav_{{ $g['key'] }}', open ? '1' : '0')"
                :aria-expanded="open.toString()"
                class="w-full flex items-center justify-between px-3 py-1.5 text-[11.5px] font-medium text-gray-500 hover:text-gray-700 transition-colors cursor-pointer">
                <span>{{ $g['label'] }}</span>
                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="!open && '-rotate-90'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="open" x-cloak class="mt-0.5 space-y-0.5">
                @foreach($g['items'] as $item)
                    @php $aktif = request()->routeIs($item['pattern']); @endphp
                    <a href="{{ $item['url'] }}" @unless($item['penuh'] ?? false) wire:navigate @endunless @click="mobileOpen = false"
                        @if($aktif) aria-current="page" @endif
                        class="{{ $link }} {{ $aktif ? $linkActive : $linkIdle }}">
                        <i data-lucide="{{ $item['icon'] }}" class="w-[18px] h-[18px] shrink-0 {{ $aktif ? 'text-hpanel-text' : $iconIdle }}"></i>
                        <span class="truncate">{{ $item['label'] }}</span>
                        @if((int) ($item['badge'] ?? 0) > 0)
                            <span class="sr-only">, {{ $item['badge'] }} laporan baru belum ditindaklanjuti</span>
                            <span aria-hidden="true" title="{{ $item['badge'] }} laporan baru belum ditindaklanjuti"
                                class="ml-auto inline-flex h-[18px] min-w-[18px] shrink-0 items-center justify-center rounded-full bg-hpanel-purple px-1.5 text-[10px] font-semibold leading-none text-white">
                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>

<div class="shrink-0 border-t border-gray-200/80 px-3 pt-2.5 pb-1">
    <div class="h-8 flex items-center justify-between">
        <span class="text-[12px] font-medium text-gray-500">Lebar Konten</span>
        <div class="flex items-center gap-0.5 rounded-md bg-black/[0.04] p-0.5">
            <button type="button" @click="setContentWidth('center')" title="Konten di tengah"
                :aria-pressed="(contentWidth === 'center').toString()"
                :class="contentWidth === 'center' ? 'bg-white text-hpanel-text shadow-[0_1px_2px_rgba(0,0,0,0.06)]' : 'text-gray-500 hover:text-hpanel-text'"
                class="w-6 h-5 rounded flex items-center justify-center transition-colors cursor-pointer">
                <i data-lucide="align-center-horizontal" class="w-3 h-3"></i>
            </button>
            <button type="button" @click="setContentWidth('full')" title="Konten penuh (full width)"
                :aria-pressed="(contentWidth === 'full').toString()"
                :class="contentWidth === 'full' ? 'bg-white text-hpanel-text shadow-[0_1px_2px_rgba(0,0,0,0.06)]' : 'text-gray-500 hover:text-hpanel-text'"
                class="w-6 h-5 rounded flex items-center justify-center transition-colors cursor-pointer">
                <i data-lucide="stretch-horizontal" class="w-3 h-3"></i>
            </button>
        </div>
    </div>
    <div class="h-8 flex items-center justify-between">
        <span class="text-[12px] font-medium text-gray-500">Pencarian Cepat</span>
        <button type="button" @click="toggleSearch()" role="switch" :aria-checked="searchVisible.toString()"
            :class="searchVisible ? 'bg-hpanel-purple' : 'bg-gray-200 hover:bg-gray-300'"
            class="relative w-8 h-[18px] rounded-full transition-colors shrink-0 cursor-pointer"
            title="Tampilkan/sembunyikan bilah pencarian"
            aria-label="Tampilkan bilah pencarian cepat">
            <span :class="searchVisible ? 'translate-x-[16px]' : 'translate-x-[2px]'"
                class="absolute top-[2px] left-0 w-3.5 h-3.5 rounded-full bg-white shadow-[0_1px_2px_rgba(0,0,0,0.15)] transition-transform"></span>
        </button>
    </div>
</div>