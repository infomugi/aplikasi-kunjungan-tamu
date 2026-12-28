<nav x-data="{ scrolled: false }" @scroll.window="scrolled = (window.pageYOffset > 20)" :class="{ 'py-3 shadow-lg bg-white/95 border-zinc-200/80': scrolled, 'py-4 bg-white/90 border-zinc-100': !scrolled }" class="fixed top-0 left-0 w-full z-50 transition-all duration-300 border-b backdrop-blur-md">
    <div class="max-w-7xl mx-auto px-6 sm:px-10 flex justify-between items-center">
        <!-- Brand Logo -->
        <a href="{{ route('beranda') }}" wire:navigate class="flex items-center gap-2.5 group">
            @if(!empty($logoUrl))
                <img src="{{ $logoUrl }}" class="w-8 h-8 object-contain rounded-lg shadow-xs" alt="{{ $namaSitus }}">
            @elseif(!empty($faviconUrl))
                <img src="{{ $faviconUrl }}" class="w-8 h-8 object-contain rounded-lg shadow-xs" alt="{{ $namaSitus }}">
            @else
                <div class="w-8 h-8 rounded-lg bg-[#0F172A] flex items-center justify-center text-white shadow-xs group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5 text-[#2563EB]" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 4a3.5 3.5 0 0 1 3.5 3.5v1h1a3.5 3.5 0 0 1 0 7h-1v1a3.5 3.5 0 0 1-7 0v-1h-1a3.5 3.5 0 0 1 0-7h1v-1A3.5 3.5 0 0 1 12 4z"/>
                    </svg>
                </div>
            @endif
            <div class="flex items-center gap-1.5">
                <span class="text-xl font-bold tracking-tight text-[#0F172A]">{{ $namaSitus }}</span>
                <span class="px-1.5 py-0.5 rounded bg-[#EFF6FF] text-[#0F172A] text-[10px] font-extrabold uppercase tracking-wider border border-[#DBEAFE]">PORTAL</span>
            </div>
        </a>

        <!-- Desktop Menu -->
        <div class="hidden lg:flex items-center gap-8">
            @foreach($menuItems as $item)
                @php
                    $isActive = false;
                    if (isset($item['link']) && $item['link'] !== '#' && !str_starts_with($item['link'], '#')) {
                        $isActive = (url()->current() === $item['link']);
                    }
                    if (isset($item['sub'])) {
                        foreach ($item['sub'] as $sub) {
                            if (url()->current() === $sub['link']) {
                                $isActive = true;
                                break;
                            }
                        }
                    }
                @endphp
                <div class="relative group py-2" x-data="{ openSub: false }" @click.away="openSub = false">
                    @if(isset($item['sub']))
                        <button @click="openSub = !openSub" class="flex items-center gap-1.5 text-[13.5px] font-medium transition-colors cursor-pointer {{ $isActive ? 'text-[#0F172A] font-bold' : 'text-[#334155] hover:text-[#0F172A]' }}">
                            <span>{{ $item['name'] }}</span>
                            <svg class="w-3.5 h-3.5 text-zinc-400 transition-transform duration-200" :class="{ 'rotate-180': openSub }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="openSub" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="absolute top-full left-1/2 -translate-x-1/2 mt-2 w-60 bg-white rounded-xl shadow-xl border border-zinc-100 p-2 z-50" style="display: none;">
                            @foreach($item['sub'] as $sub)
                                @php
                                    $isSubActive = (url()->current() === $sub['link']);
                                    $isExternal = $sub['external'] ?? false;
                                @endphp
                                <a href="{{ $sub['link'] }}" {{ $isExternal ? '' : 'wire:navigate' }} @click="openSub = false" class="block px-3.5 py-2 text-xs rounded-lg transition-all {{ $isSubActive ? 'bg-[#EFF6FF] text-[#0F172A] font-bold' : 'text-zinc-600 font-medium hover:bg-[#F0F7FF] hover:text-[#0F172A]' }}">
                                    {{ $sub['name'] }}
                                </a>
                            @endforeach
                        </div>
                    @else
                        <a href="{{ $item['link'] ?? '#' }}" {{ ($item['external'] ?? false) || str_starts_with($item['link'] ?? '', '#') ? '' : 'wire:navigate' }} class="flex items-center gap-1.5 text-[13.5px] font-medium transition-colors cursor-pointer {{ $isActive ? 'text-[#0F172A] font-bold' : 'text-[#334155] hover:text-[#0F172A]' }}">
                            <span>{{ $item['name'] }}</span>
                        </a>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            @auth
                <div class="hidden lg:flex items-center gap-2 pl-3 border-l border-zinc-200">
                    <a href="{{ route('admin.dashboard') }}" wire:navigate class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#EFF6FF] text-[#0F172A] hover:bg-[#DDE7E1] text-xs font-bold transition-colors">
                        <i data-lucide="layout-dashboard" class="w-3.5 h-3.5 text-[#0F172A]"></i>
                        <span>Panel CMS</span>
                    </a>
                    <form action="{{ route('admin.keluar') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" title="Keluar / Logout" class="inline-flex items-center justify-center p-2 rounded-lg text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                            <i data-lucide="log-out" class="w-4 h-4"></i>
                        </button>
                    </form>
                </div>
            @else
                <div class="hidden lg:flex items-center gap-2">
                    <a href="{{ route('login') }}" class="px-3 py-2 text-xs font-semibold text-slate-700 hover:text-black transition-colors">
                        Masuk
                    </a>
                    @if($izinkanRegistrasi ?? true)
                        <a href="{{ route('admin.daftar') }}" wire:navigate class="px-3.5 py-2 rounded-lg border border-slate-300 hover:border-slate-400 bg-white hover:bg-slate-50 text-xs font-bold text-slate-800 shadow-2xs transition-all active:scale-95">
                            Daftar
                        </a>
                    @endif
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#0F172A] hover:bg-[#143d34] text-white text-xs font-semibold shadow-xs transition-all active:scale-95">
                        <span>Akses CMS</span>
                    </a>
                </div>
            @endauth

            <button @click="$wire.toggleMenu()" class="lg:hidden p-2 text-zinc-700 hover:text-black cursor-pointer" aria-label="Toggle menu">
                <i data-lucide="menu" class="w-6 h-6"></i>
            </button>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div x-show="$wire.isMenuOpen" x-transition.opacity class="fixed inset-0 z-[100] bg-black/40 backdrop-blur-sm lg:hidden" @click="$wire.toggleMenu()" style="display: none;"></div>
    
    <div x-show="$wire.isMenuOpen" x-transition:enter="transition ease-out duration-300 transform" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-300 transform" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full" class="fixed top-0 right-0 h-screen w-[85%] max-w-sm bg-white z-[101] shadow-2xl lg:hidden overflow-y-auto p-6" style="display: none;">
        <div class="flex justify-between items-center mb-8">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-[#0F172A] flex items-center justify-center text-white">
                    <svg class="w-4 h-4 text-[#2563EB]" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 4a3.5 3.5 0 0 1 3.5 3.5v1h1a3.5 3.5 0 0 1 0 7h-1v1a3.5 3.5 0 0 1-7 0v-1h-1a3.5 3.5 0 0 1 0-7h1v-1A3.5 3.5 0 0 1 12 4z"/>
                    </svg>
                </div>
                <h1 class="text-base font-bold tracking-tight text-[#0F172A]">{{ $namaSitus }}</h1>
            </div>
            <button @click="$wire.toggleMenu()" class="p-2 text-zinc-400 hover:text-zinc-700 rounded-full" aria-label="Close menu">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="space-y-4">
            @foreach($menuItems as $item)
                @php
                    $isActiveMobile = false;
                    if (isset($item['link']) && $item['link'] !== '#' && !str_starts_with($item['link'], '#')) {
                        $isActiveMobile = (url()->current() === $item['link']);
                    }
                    if (isset($item['sub'])) {
                        foreach ($item['sub'] as $sub) {
                            if (url()->current() === $sub['link']) {
                                $isActiveMobile = true;
                                break;
                            }
                        }
                    }
                @endphp
                <div class="border-b border-zinc-100 pb-3 last:border-0">
                    <a href="{{ $item['link'] ?? '#' }}" {{ isset($item['sub']) || ($item['external'] ?? false) || str_starts_with($item['link'] ?? '', '#') ? '' : 'wire:navigate' }} @click="!{{ isset($item['sub']) ? 'true' : 'false' }} && $wire.toggleMenu()" class="flex items-center justify-between text-sm font-semibold {{ $isActiveMobile ? 'text-[#0F172A] font-bold' : 'text-zinc-700 hover:text-[#0F172A]' }}">
                        <span>{{ $item['name'] }}</span>
                    </a>
                    @if(isset($item['sub']))
                        <div class="pl-4 space-y-2 mt-2.5 border-l-2 border-zinc-100">
                            @foreach($item['sub'] as $sub)
                                @php
                                    $isSubActiveMobile = (url()->current() === $sub['link']);
                                    $isExternalSub = $sub['external'] ?? false;
                                @endphp
                                <a href="{{ $sub['link'] }}" {{ $isExternalSub ? '' : 'wire:navigate' }} @click="$wire.toggleMenu()" class="block py-1 text-xs font-medium transition-colors {{ $isSubActiveMobile ? 'text-[#0F172A] font-bold' : 'text-zinc-500 hover:text-[#0F172A]' }}">
                                    {{ $sub['name'] }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @auth
            <div class="mt-8 pt-6 border-t border-zinc-100 space-y-3">
                <a href="{{ route('admin.dashboard') }}" wire:navigate @click="$wire.toggleMenu()" class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-[#EFF6FF] text-[#0F172A] font-bold text-xs transition-colors">
                    <i data-lucide="layout-dashboard" class="w-4 h-4 text-[#0F172A]"></i>
                    <span>Buka Panel CMS</span>
                </a>

                <form action="{{ route('admin.keluar') }}" method="POST" class="w-full">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 font-bold text-xs transition-colors cursor-pointer">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        <span>Keluar (Logout)</span>
                    </button>
                </form>
            </div>
        @else
            <div class="mt-8 pt-6 border-t border-zinc-100 space-y-2.5">
                <a href="{{ route('login') }}" class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-slate-100 text-slate-800 font-bold text-xs shadow-xs transition-all">
                    <span>Masuk (Login CMS)</span>
                </a>
                @if($izinkanRegistrasi ?? true)
                    <a href="{{ route('admin.daftar') }}" wire:navigate @click="$wire.toggleMenu()" class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-white border border-slate-200 text-slate-800 font-bold text-xs shadow-2xs transition-all">
                        <span>Daftar Akun Baru</span>
                    </a>
                @endif
                <a href="{{ route('login') }}" class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-[#0F172A] hover:bg-[#143d34] text-white font-semibold text-xs shadow-xs transition-all">
                    <span>Akses CMS</span>
                </a>
            </div>
        @endauth
    </div>
</nav>
