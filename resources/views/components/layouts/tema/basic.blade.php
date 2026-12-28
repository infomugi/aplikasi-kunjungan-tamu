{{-- Tema Basic — layout bawaan panel admin (sidebar gelap kolapsibel + dock mobile). --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $cmsNamaSitus = \App\Models\Core\PengaturanSitus::ambil('nama_situs', 'STARTERKIT');
        $cmsLogoUrl = \App\Support\SeoSitus::logoUrl();
        $cmsFaviconUrl = \App\Support\SeoSitus::faviconUrl();
        $cmsTemaAdmin = \App\Models\Core\PengaturanSitus::ambil('warna_tema_admin', 'blue');

        $temaMap = config('tema_admin');

        $warnaAktif = $temaMap[$cmsTemaAdmin] ?? $temaMap['blue'];
    @endphp
    <title>{{ $title ?? ($cmsNamaSitus . ' - CMS Admin Panel') }}</title>
    {{-- Panel admin & autentikasi tidak boleh diindeks (FR-SEO-6); robots.txt saja
         tidak cukup karena halaman bisa masuk indeks lewat tautan eksternal. --}}
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/x-icon" href="{{ $cmsFaviconUrl }}">
    <link rel="shortcut icon" href="{{ $cmsFaviconUrl }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\SeoSitus::appleTouchIconUrl() }}">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,600;1,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        :root {
            --cms-primary: {{ $warnaAktif['primary'] }};
            --cms-primary-hover: {{ $warnaAktif['hover'] }};
            --cms-accent: {{ $warnaAktif['accent'] }};
            --cms-light: {{ $warnaAktif['light'] }};
            --cms-border-light: {{ $warnaAktif['border_light'] }};
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #FAFAFA;
        }

        /* Override primary button and theme accents in admin panel */
        .admin-theme-btn-primary,
        button.bg-\[\#0049B8\],
        a.bg-\[\#0049B8\] {
            background-color: var(--cms-primary) !important;
            border-color: var(--cms-primary) !important;
        }
        button.bg-\[\#0049B8\]:hover,
        a.bg-\[\#0049B8\]:hover {
            background-color: var(--cms-primary-hover) !important;
            border-color: var(--cms-primary-hover) !important;
        }

        /* Active Navigation Menu Gradient (Sidebar Desktop & Mobile) */
        .admin-active-menu,
        aside a[class*="from-[#0049B8]"],
        div[x-show*="mobileOpen"] a[class*="from-[#0049B8]"] {
            background-image: linear-gradient(to right, {{ $warnaAktif['gradient_from'] }}, {{ $warnaAktif['gradient_via'] }}, {{ $warnaAktif['gradient_to'] }}) !important;
            box-shadow: 0 10px 15px -3px {{ $warnaAktif['primary'] }}40 !important;
        }

        /* Active Sub-navigation Tabs (e.g. Tab Pengaturan, Profil) */
        button[class*="bg-[#0049B8]"] {
            background-color: var(--cms-primary) !important;
            border-color: var(--cms-primary) !important;
            box-shadow: 0 4px 6px -1px {{ $warnaAktif['primary'] }}35 !important;
        }

        /* Form Header Banner Gradient Dynamic Adaptation */
        .admin-form-header {
            background-color: #FFFFFF !important;
        }

        /* Form Right Sidebar Information/Preview Boxes */
        div[class*="bg-[#EDF8FF]"][class*="border-[#B5E1FF]"] {
            background-color: {{ $warnaAktif['light'] }} !important;
            border-color: {{ $warnaAktif['border_light'] }} !important;
        }
        div[class*="bg-[#EDF8FF]"][class*="border-[#B5E1FF]"] .text-\[\#0049B8\],
        div[class*="bg-[#EDF8FF]"][class*="border-[#B5E1FF]"] h4,
        div[class*="bg-[#EDF8FF]"][class*="border-[#B5E1FF]"] i {
            color: var(--cms-primary) !important;
        }

        /* Form Identity Preview Dark Card */
        div[class*="from-[#00163B]"][class*="to-[#002559]"] {
            background-image: linear-gradient(to bottom right, #0F172A, {{ $warnaAktif['hover'] }}95, var(--cms-primary)) !important;
        }
        div[class*="from-[#00163B]"][class*="to-[#002559]"] .text-\[\#85CEFF\] {
            color: {{ $warnaAktif['accent'] }} !important;
        }

        /* Selection highlight */
        ::selection {
            background-color: var(--cms-primary) !important;
            color: #ffffff !important;
        }

        /* Sidebar Dynamic Accent Elements */
        #admin-desktop-sidebar .bg-\[\#1F93FF\]\/50,
        #admin-desktop-sidebar .shadow-\[\#1F93FF\] {
            background-color: {{ $warnaAktif['accent'] }}80 !important;
            --tw-shadow-color: {{ $warnaAktif['accent'] }} !important;
        }

        #admin-desktop-sidebar .text-\[\#85CEFF\] {
            color: {{ $warnaAktif['accent'] }} !important;
        }

        #admin-desktop-sidebar .text-sky-300 {
            color: {{ $warnaAktif['accent'] }} !important;
        }

        #admin-desktop-sidebar .bg-sky-500\/20 {
            background-color: {{ $warnaAktif['accent'] }}33 !important;
        }

        #admin-desktop-sidebar .border-sky-400\/30 {
            border-color: {{ $warnaAktif['accent'] }}4d !important;
        }

        #admin-desktop-sidebar .group-hover\/profile\:text-\[\#85CEFF\]:hover {
            color: {{ $warnaAktif['accent'] }} !important;
        }

        /* Table Header Emblem Icon & Badge (x-table.header) */
        .admin-theme-header-emblem {
            background-image: linear-gradient(to top right, {{ $warnaAktif['gradient_from'] }}, {{ $warnaAktif['gradient_via'] }}, {{ $warnaAktif['gradient_to'] }}) !important;
        }
        .admin-theme-header-badge {
            background-color: {{ $warnaAktif['light'] }} !important;
            border-color: {{ $warnaAktif['border_light'] }} !important;
            color: var(--cms-primary) !important;
        }
        .admin-theme-header-dot {
            background-color: var(--cms-primary) !important;
        }
        .admin-theme-header-ambient {
            background-color: {{ $warnaAktif['primary'] }}15 !important;
        }

        .from-\[\#1F93FF\].via-\[\#0049B8\],
        .from-\[\#1F93FF\].to-\[\#0049B8\],
        div[class*="from-[#1F93FF]"][class*="to-[#0049B8]"] {
            background-image: linear-gradient(to top right, {{ $warnaAktif['gradient_from'] }}, {{ $warnaAktif['gradient_via'] }}, {{ $warnaAktif['gradient_to'] }}) !important;
        }
        .to-\[\#EDF8FF\]\/50,
        .to-\[\#EDF8FF\]\/40 {
            --tw-gradient-to: {{ $warnaAktif['light'] }} !important;
        }
        .bg-\[\#EDF8FF\],
        div[class*="bg-[#EDF8FF]"] {
            background-color: {{ $warnaAktif['light'] }} !important;
        }
        .border-\[\#B5E1FF\],
        div[class*="border-[#B5E1FF]"] {
            border-color: {{ $warnaAktif['border_light'] }} !important;
        }
        .text-\[\#0049B8\],
        span[class*="text-[#0049B8]"] {
            color: var(--cms-primary) !important;
        }
        .bg-\[\#0049B8\] {
            background-color: var(--cms-primary) !important;
        }
        .border-\[\#0049B8\] {
            border-color: var(--cms-primary) !important;
        }
        .border-\[\#0049B8\]\/30 {
            border-color: {{ $warnaAktif['primary'] }}4d !important;
        }
        .border-\[\#0049B8\]\/50 {
            border-color: {{ $warnaAktif['primary'] }}80 !important;
        }
        .ring-\[\#0049B8\] {
            --tw-ring-color: var(--cms-primary) !important;
        }
        .focus\:border-\[\#0049B8\]:focus {
            border-color: var(--cms-primary) !important;
        }
        .focus\:ring-\[\#0049B8\]\/10:focus,
        .focus\:ring-\[\#0049B8\]\/20:focus {
            --tw-ring-color: {{ $warnaAktif['primary'] }}33 !important;
        }
        .hover\:border-\[\#0049B8\]\/50:hover {
            border-color: {{ $warnaAktif['primary'] }}80 !important;
        }
        .hover\:text-\[\#0049B8\]:hover {
            color: var(--cms-primary) !important;
        }
        .group-hover\:text-\[\#0049B8\]:hover {
            color: var(--cms-primary) !important;
        }
        .hover\:bg-\[\#EDF8FF\]:hover {
            background-color: {{ $warnaAktif['light'] }} !important;
        }
        .hover\:border-\[\#B5E1FF\]:hover {
            border-color: {{ $warnaAktif['border_light'] }} !important;
        }

        #admin-desktop-sidebar a[href*="beranda"] i,
        #admin-desktop-sidebar a[href*="beranda"]:hover {
            color: {{ $warnaAktif['accent'] }} !important;
            border-color: {{ $warnaAktif['accent'] }}80 !important;
        }

        /* Sidebar Default Brand Icon & Fallback Avatar */
        #admin-desktop-sidebar .bg-gradient-to-tr.from-\[\#0049B8\],
        #admin-desktop-sidebar .bg-gradient-to-br.from-\[\#1F93FF\] {
            background-image: linear-gradient(to bottom right, {{ $warnaAktif['accent'] }}, var(--cms-primary), #0A0D20) !important;
            box-shadow: 0 4px 6px -1px {{ $warnaAktif['primary'] }}4d !important;
        }

        .ios-liquid-dock {
            background: rgba(255, 255, 255, 0.72);
            backdrop-filter: blur(28px) saturate(210%);
            -webkit-backdrop-filter: blur(28px) saturate(210%);
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow: 
                0 20px 40px -10px rgba(0, 73, 184, 0.15),
                0 1px 3px 0 rgba(0, 0, 0, 0.04),
                inset 0 1px 1px 0 rgba(255, 255, 255, 0.9),
                inset 0 -1px 2px 0 rgba(0, 0, 0, 0.03);
        }

        /* Prevent sidebar layout shift / width glitch during navigation */
        #admin-desktop-sidebar {
            view-transition-name: none !important;
        }
        html[data-sidebar-expanded="true"] #admin-desktop-sidebar {
            width: 18rem;
        }
        html[data-sidebar-expanded="false"] #admin-desktop-sidebar {
            width: 5rem;
        }
        /* Mencegah animasi transisi saat halaman pertama kali berpindah */
        html.is-navigating #admin-desktop-sidebar,
        html.is-navigating #admin-desktop-sidebar * {
            transition: none !important;
            animation: none !important;
        }
    </style>
    <script>
        // Set root attribute immediately before DOM render to prevent layout shift (FOUC)
        (function() {
            var isExpanded = localStorage.getItem('cms_sidebar_expanded') !== 'false';
            document.documentElement.setAttribute('data-sidebar-expanded', isExpanded ? 'true' : 'false');
        })();

        // Global Alpine Store for Sidebar to prevent teardown & morph glitch on wire:navigate
        document.addEventListener('alpine:init', function() {
            Alpine.store('sidebar', {
                expanded: localStorage.getItem('cms_sidebar_expanded') !== 'false',
                menuSearch: '',
                mobileOpen: false,
                toggle() {
                    this.expanded = !this.expanded;
                    localStorage.setItem('cms_sidebar_expanded', this.expanded);
                    document.documentElement.setAttribute('data-sidebar-expanded', this.expanded ? 'true' : 'false');
                }
            });
        });

        // Sync store on Livewire navigate
        document.addEventListener('livewire:navigating', function() {
            document.documentElement.classList.add('is-navigating');
            var isExpanded = localStorage.getItem('cms_sidebar_expanded') !== 'false';
            document.documentElement.setAttribute('data-sidebar-expanded', isExpanded ? 'true' : 'false');
            if (window.Alpine && Alpine.store('sidebar')) {
                Alpine.store('sidebar').menuSearch = '';
            }
        });

        document.addEventListener('livewire:navigated', function() {
            setTimeout(function() {
                document.documentElement.classList.remove('is-navigating');
            }, 30);
        });

        window.addEventListener('keydown', function(e) {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (window.Alpine && Alpine.store('sidebar')) {
                    if (!Alpine.store('sidebar').expanded) {
                        Alpine.store('sidebar').toggle();
                    }
                    setTimeout(function() {
                        var searchEl = document.getElementById('sidebarMenuSearch');
                        if (searchEl) searchEl.focus();
                    }, 50);
                }
            }
        });
    </script>
</head>

<body data-admin-layout="basic" class="bg-[#FAFAFA] text-zinc-900 min-h-screen antialiased flex" style="--tw-selection-bg: var(--cms-primary); --tw-selection-text: #fff;">

    <!-- DESKTOP COLLAPSIBLE SIDEBAR: PERSISTED ACROSS LIVEWIRE SPA NAVIGATE -->
    <aside
        id="admin-desktop-sidebar"
        wire:persist="admin-desktop-sidebar"
        class="hidden md:flex flex-col justify-between bg-gradient-to-b {{ $warnaAktif['sidebar_bg'] }} text-white {{ $warnaAktif['sidebar_border'] }} border-r sticky top-0 h-screen z-30 shrink-0 select-none shadow-[8px_0_35px_rgba(0,0,0,0.45)] relative overflow-hidden transition-[width] duration-300 ease-in-out"
        :class="$store.sidebar?.expanded ? 'w-72' : 'w-20'">

        <!-- Ultra-lux Ambient Glow Elements -->
        <div class="absolute -right-20 -top-20 w-56 h-56 bg-gradient-to-br {{ $warnaAktif['sidebar_glow1'] }} rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -left-20 top-1/2 -translate-y-1/2 w-52 h-52 {{ $warnaAktif['sidebar_glow2'] }} rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute right-0 bottom-10 w-40 h-40 {{ $warnaAktif['sidebar_glow3'] }} rounded-full blur-2xl pointer-events-none"></div>

        <!-- Upper Section: Brand + Search + Navigation List -->
        <div class="flex flex-col flex-1 min-h-0 overflow-y-auto overflow-x-hidden no-scrollbar relative z-10 w-full">

            <!-- Brand Header -->
            <div class="p-3 border-b border-white/[0.06] relative z-10 shrink-0 bg-white/[0.01]" :class="$store.sidebar?.expanded ? 'px-4 py-4' : 'px-2 py-3'">
                <div class="flex items-center gap-2" :class="$store.sidebar?.expanded ? 'justify-between' : 'flex-col justify-center'">
                    <!-- Logo / Brand Link -->
                    <a href="{{ route('admin.dashboard') }}" wire:navigate class="flex items-center gap-3 min-w-0 group" :class="$store.sidebar?.expanded ? 'flex-1' : 'justify-center'">
                        <div class="relative shrink-0">
                            @if(!empty($cmsLogoUrl))
                                <div class="w-10 h-10 rounded-xl bg-white/[0.08] p-1.5 flex items-center justify-center border border-white/15 shadow-md shadow-black/20 group-hover:border-white/30 group-hover:bg-white/[0.12] transition-all duration-300">
                                    <img src="{{ $cmsLogoUrl }}" class="w-full h-full object-contain" alt="{{ $cmsNamaSitus }}">
                                </div>
                            @elseif(!empty($cmsFaviconUrl))
                                <div class="w-10 h-10 rounded-xl bg-white/[0.08] p-1.5 flex items-center justify-center border border-white/15 shadow-md shadow-black/20 group-hover:border-white/30 group-hover:bg-white/[0.12] transition-all duration-300">
                                    <img src="{{ $cmsFaviconUrl }}" class="w-full h-full object-contain" alt="{{ $cmsNamaSitus }}">
                                </div>
                            @else
                                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#0049B8] to-[#1F93FF] flex items-center justify-center p-2 shadow-md shadow-[#0049B8]/30 border border-white/20 group-hover:scale-105 transition-all duration-300">
                                    <i data-lucide="sparkles" class="w-5 h-5 text-white"></i>
                                </div>
                            @endif
                            <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400 border-2 border-[#0F142E]"></span>
                        </div>
                        
                        <div x-show="$store.sidebar?.expanded" class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <span class="font-extrabold text-sm tracking-tight text-white uppercase truncate block leading-snug">{{ $cmsNamaSitus }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="text-[9px] font-bold text-sky-300/80 tracking-wide truncate">CMS & Web Admin</span>
                                <span class="text-[8px] font-black uppercase px-1 py-0.2 rounded bg-sky-500/20 text-sky-300 border border-sky-400/30 leading-none">PRO</span>
                            </div>
                        </div>
                    </a>

                    <!-- Sidebar Toggle Button -->
                    <button type="button" @click="$store.sidebar?.toggle()"
                        :title="$store.sidebar?.expanded ? 'Kecilkan Sidebar' : 'Perluas Sidebar'"
                        class="hidden md:flex items-center justify-center rounded-lg bg-white/[0.05] hover:bg-white/[0.12] text-slate-300 hover:text-white border border-white/10 hover:border-white/25 transition-all cursor-pointer shrink-0 active:scale-95"
                        :class="$store.sidebar?.expanded ? 'p-1.5' : 'w-7 h-7 mt-1'">
                        <i data-lucide="chevrons-left" class="w-3.5 h-3.5 transition-transform duration-300" :class="!$store.sidebar?.expanded && 'rotate-180'"></i>
                    </button>
                </div>
            </div>

            <!-- Quick Menu Search (Desktop Expanded) -->
            <div x-show="$store.sidebar?.expanded" class="px-3 pt-3.5 pb-1">
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 group-focus-within:text-sky-400 transition-colors"></i>
                    </div>
                    <input 
                        id="sidebarMenuSearch"
                        type="text" 
                        x-model="$store.sidebar.menuSearch" 
                        placeholder="Cari menu... (⌘K)" 
                        class="w-full bg-white/[0.04] hover:bg-white/[0.07] focus:bg-[#12193b] text-xs text-slate-100 placeholder-slate-400/70 pl-9 pr-8 py-2 rounded-xl border border-white/10 focus:border-sky-500/50 focus:ring-1 focus:ring-sky-500/30 focus:outline-none transition-all shadow-xs"
                    >
                    <button 
                        type="button" 
                        x-show="$store.sidebar?.menuSearch?.length > 0" 
                        @click="$store.sidebar.menuSearch = ''" 
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white p-0.5 rounded transition-colors"
                    >
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>

            <!-- Navigation Links Stack -->
            <nav class="flex flex-col gap-1.5 p-3 flex-1">
                @php
                    $user = auth()->user();
                    $isSuper = $user?->isSuperAdmin() ?? true;
                    $isEditor = $isSuper || ($user?->isEditorBerita() ?? false);
                @endphp

                <!-- 1. UTAMA (Dashboard) -->
                <div x-show="$store.sidebar?.expanded && (!$store.sidebar?.menuSearch || 'dashboard ringkasan statistik'.includes($store.sidebar?.menuSearch.toLowerCase()))" class="px-3 pt-2 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50 flex items-center justify-between">
                    <span>Utama</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1F93FF]/50 shadow-xs shadow-[#1F93FF]"></span>
                </div>

                <!-- Dashboard -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'dashboard ringkasan statistik'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.dashboard') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.dashboard') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.dashboard'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="layout-dashboard" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.dashboard') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Dashboard</span>
                    </a>
                    <!-- Tooltip when collapsed -->
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Dashboard
                    </div>
                </div>

                @if($isEditor)
                <!-- 2. LAYANAN WARGA -->
                <div x-show="$store.sidebar?.expanded && (!$store.sidebar?.menuSearch || 'layanan warga laporan kategori aduan citizen report'.includes($store.sidebar?.menuSearch.toLowerCase()))" class="px-3 pt-4 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50 flex items-center justify-between">
                    <span>Layanan Warga</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1F93FF]/50 shadow-xs shadow-[#1F93FF]"></span>
                </div>

                <!-- Laporan Warga -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'layanan laporan warga citizen report aduan'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.laporan') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs(['admin.laporan', 'admin.laporan.detail']) ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs(['admin.laporan', 'admin.laporan.detail']))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="megaphone" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs(['admin.laporan', 'admin.laporan.detail']) ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Laporan Warga</span>
                        @if($cmsJumlahLaporanBaru > 0)
                            <span class="sr-only">, {{ $cmsJumlahLaporanBaru }} laporan baru belum ditindaklanjuti</span>
                            <span x-show="$store.sidebar?.expanded" aria-hidden="true" title="{{ $cmsJumlahLaporanBaru }} laporan baru belum ditindaklanjuti"
                                class="ml-auto inline-flex h-[18px] min-w-[18px] shrink-0 items-center justify-center rounded-full bg-[#1F93FF] px-1.5 text-[10px] font-black leading-none text-white shadow-sm shadow-[#1F93FF]/40">
                                {{ $cmsJumlahLaporanBaru > 99 ? '99+' : $cmsJumlahLaporanBaru }}
                            </span>
                            <span x-show="!$store.sidebar?.expanded" aria-hidden="true"
                                class="absolute right-1 top-1 inline-flex h-3.5 min-w-[14px] items-center justify-center rounded-full bg-[#1F93FF] px-1 text-[8px] font-black leading-none text-white shadow-sm">
                                {{ $cmsJumlahLaporanBaru > 99 ? '99+' : $cmsJumlahLaporanBaru }}
                            </span>
                        @endif
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Laporan Warga{{ $cmsJumlahLaporanBaru > 0 ? ' · ' . $cmsJumlahLaporanBaru . ' baru' : '' }}
                    </div>
                </div>

                <!-- Kategori Laporan -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'kategori laporan jenis aduan klasifikasi'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.laporan.kategori') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.laporan.kategori') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.laporan.kategori'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="tag" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.laporan.kategori') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Kategori Laporan</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Kategori Laporan
                    </div>
                </div>

                <!-- 3. KONTEN & MEDIA -->
                <div x-show="$store.sidebar?.expanded && (!$store.sidebar?.menuSearch || 'konten media berita artikel galeri foto album dokumen unduhan download rekap laporan pdf'.includes($store.sidebar?.menuSearch.toLowerCase()))" class="px-3 pt-4 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50 flex items-center justify-between">
                    <span>Konten & Media</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1F93FF]/50 shadow-xs shadow-[#1F93FF]"></span>
                </div>

                <!-- Berita & Warta -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'berita artikel warta publikasi liputan'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.berita') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs(['admin.berita', 'admin.berita.import', 'admin.berita.tambah', 'admin.berita.edit', 'admin.berita.upload-foto-konten']) ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs(['admin.berita', 'admin.berita.import', 'admin.berita.tambah', 'admin.berita.edit', 'admin.berita.upload-foto-konten']))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="newspaper" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs(['admin.berita', 'admin.berita.import', 'admin.berita.tambah', 'admin.berita.edit', 'admin.berita.upload-foto-konten']) ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Berita & Warta</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Berita & Warta
                    </div>
                </div>

                <!-- Integrasi Berita -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'integrasi berita api rss sinkron sumber eksternal'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.berita.integrasi') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.berita.integrasi*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.berita.integrasi*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="plug" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.berita.integrasi*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Integrasi Berita</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Integrasi Berita
                    </div>
                </div>

                <!-- Rekap Laporan Berita -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'rekap laporan pdf unduh cetak arsip'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.berita.rekap') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.berita.rekap*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.berita.rekap*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="file-text" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.berita.rekap*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Rekap Laporan Berita</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Rekap Laporan Berita
                    </div>
                </div>

                <!-- Broadcast WhatsApp -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'broadcast whatsapp wa siaran pesan'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.berita.broadcast') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.berita.broadcast*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.berita.broadcast*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="message-circle" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.berita.broadcast*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Broadcast WhatsApp</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Broadcast WhatsApp
                    </div>
                </div>

                <!-- Galeri Foto -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'galeri foto album gambar visual'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.galeri') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.galeri*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.galeri*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="image" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.galeri*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Galeri Foto</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Galeri Foto
                    </div>
                </div>

                <!-- Dokumen Unduhan -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'unduhan dokumen berkas file download regulasi'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.unduhan') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.unduhan*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.unduhan*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="file-down" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.unduhan*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Dokumen Unduhan</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Dokumen Unduhan
                    </div>
                </div>

                <!-- Sumber Video -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'video youtube tiktok sumber sinkron shorts'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.video') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.video*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.video*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="youtube" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.video*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Sumber Video</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Sumber Video
                    </div>
                </div>

                <!-- Data Iklan -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'iklan banner adsense slot monetisasi statistik klik impresi'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.iklan') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.iklan') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.iklan'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="megaphone" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.iklan*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Data Iklan</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Data Iklan
                    </div>
                </div>

                <!-- Slot & Pengaturan Iklan -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'slot iklan penempatan AdSense layout grid pengaturan cache'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.iklan.slot') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.iklan.slot') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.iklan.slot'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="layout-grid" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.iklan*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Slot & Pengaturan Iklan</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Slot & Pengaturan Iklan
                    </div>
                </div>

                <!-- 4. MASTER DATA -->
                <div x-show="$store.sidebar?.expanded && (!$store.sidebar?.menuSearch || 'master data kategori referensi tags topik'.includes($store.sidebar?.menuSearch.toLowerCase()))" class="px-3 pt-4 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50 flex items-center justify-between">
                    <span>Master Data</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1F93FF]/50 shadow-xs shadow-[#1F93FF]"></span>
                </div>

                <!-- Master Kategori -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'master kategori tags topik jenis'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.kategori') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.kategori*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.kategori*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="tags" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.kategori*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Master Kategori</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Master Kategori
                    </div>
                </div>
                @endif

                @if($isSuper)
                <!-- 5. PENGGUNA & HAK AKSES -->
                <div x-show="$store.sidebar?.expanded && (!$store.sidebar?.menuSearch || 'otorisasi pengguna user peran role hak akses permission'.includes($store.sidebar?.menuSearch.toLowerCase()))" class="px-3 pt-4 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50 flex items-center justify-between">
                    <span>Pengguna & Akses</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1F93FF]/50 shadow-xs shadow-[#1F93FF]"></span>
                </div>

                <!-- Daftar Pengguna -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'pengguna user akun admin pengelola'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.pengguna') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.pengguna*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.pengguna*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="users-round" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.pengguna*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Daftar Pengguna</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Daftar Pengguna
                    </div>
                </div>

                <!-- Peran & Hak Akses -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'peran role hak akses permission otorisasi'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.peran') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.peran*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.peran*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="shield-check" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.peran*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Peran & Hak Akses</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Peran & Hak Akses
                    </div>
                </div>

                <!-- 6. PENGATURAN CMS -->
                <div x-show="$store.sidebar?.expanded && (!$store.sidebar?.menuSearch || 'konfigurasi sistem navigasi menu tautan link pengaturan setting website'.includes($store.sidebar?.menuSearch.toLowerCase()))" class="px-3 pt-4 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50 flex items-center justify-between">
                    <span>Pengaturan CMS</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1F93FF]/50 shadow-xs shadow-[#1F93FF]"></span>
                </div>

                <!-- Struktur Navigasi -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'menu navigasi link tautan header footer struktur'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.menu') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.menu*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.menu*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="menu" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.menu*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Struktur Navigasi</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Struktur Navigasi
                    </div>
                </div>

                <!-- Konfigurasi Situs -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'pengaturan setting konfigurasi portal profil kontak identitas'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.pengaturan') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.pengaturan*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.pengaturan*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="sliders-horizontal" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.pengaturan*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Konfigurasi Situs</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Konfigurasi Situs
                    </div>
                </div>

                @endif

                <!-- PEMANTAUAN -->
                <div x-show="$store.sidebar?.expanded && (!$store.sidebar?.menuSearch || 'pemantauan kantor agent 3d isometrik monitor qoder'.includes($store.sidebar?.menuSearch.toLowerCase()))" class="px-3 pt-4 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50 flex items-center justify-between">
                    <span>Pemantauan</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1F93FF]/50 shadow-xs shadow-[#1F93FF]"></span>
                </div>

                <!-- Kantor Agent 3D -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'kantor agent 3d isometrik monitor qoder denah meja telemetri simulasi'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.kantor-agent') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.kantor-agent*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.kantor-agent*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="building-2" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.kantor-agent*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Kantor Agent 3D</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Kantor Agent 3D
                    </div>
                </div>

                <!-- REFERENSI -->
                <div x-show="$store.sidebar?.expanded && (!$store.sidebar?.menuSearch || 'referensi dokumentasi api integrasi developer'.includes($store.sidebar?.menuSearch.toLowerCase()))" class="px-3 pt-4 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50 flex items-center justify-between">
                    <span>Referensi</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1F93FF]/50 shadow-xs shadow-[#1F93FF]"></span>
                </div>

                <!-- Dokumentasi API -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'dokumentasi api postman endpoint rss curl integrasi developer'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.dokumentasi-api') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.dokumentasi-api*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.dokumentasi-api*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="code-2" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.dokumentasi-api*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Dokumentasi API</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Dokumentasi API
                    </div>
                </div>

                <!-- 7. AKUN -->
                <div x-show="$store.sidebar?.expanded && (!$store.sidebar?.menuSearch || 'akun profil saya pribadi pengaturan'.includes($store.sidebar?.menuSearch.toLowerCase()))" class="px-3 pt-4 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50 flex items-center justify-between">
                    <span>Akun</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1F93FF]/50 shadow-xs shadow-[#1F93FF]"></span>
                </div>

                <!-- Profil Saya -->
                <div class="relative group" x-show="!$store.sidebar?.menuSearch || 'akun profil saya pribadi pengguna'.includes($store.sidebar?.menuSearch.toLowerCase())">
                    <a href="{{ route('admin.profil') }}" wire:navigate
                        class="flex items-center rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 relative overflow-hidden {{ request()->routeIs('admin.profil*') ? 'bg-gradient-to-r from-[#0049B8] via-[#005CE6] to-[#1F93FF] text-white font-extrabold shadow-lg shadow-[#0049B8]/40 border border-white/25 ring-1 ring-white/20' : 'text-blue-100/80 hover:text-white hover:bg-white/[0.08] hover:border-white/10 border border-transparent' }}"
                        :class="$store.sidebar?.expanded ? 'px-3 py-2.5 gap-3' : 'w-11 h-11 justify-center mx-auto'">
                        @if(request()->routeIs('admin.profil*'))
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-5 bg-white rounded-r-md shadow-md"></div>
                        @endif
                        <div class="w-5 h-5 flex items-center justify-center shrink-0">
                            <i data-lucide="user-round" class="w-4.5 h-4.5 transition-transform duration-200 group-hover:scale-110 {{ request()->routeIs('admin.profil*') ? 'text-white drop-shadow' : 'text-[#85CEFF] group-hover:text-white' }}"></i>
                        </div>
                        <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap">Profil Saya</span>
                    </a>
                    <div x-show="!$store.sidebar?.expanded" class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold whitespace-nowrap shadow-2xl border border-white/15 opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200 z-50">
                        Profil Saya
                    </div>
                </div>

            </nav>
        </div>

        <!-- Bottom Footer Section: Profile & Actions -->
        <div class="p-3 border-t border-white/[0.08] bg-black/40 backdrop-blur-xl flex flex-col gap-2 shrink-0 relative z-10 w-full overflow-hidden">
            <!-- Quick View Portal Button -->
            <a href="{{ route('beranda') }}" target="_blank"
                class="flex items-center rounded-xl font-bold text-xs bg-white/[0.05] hover:bg-white/[0.12] text-white/90 hover:text-white transition-all duration-200 border border-white/10 shadow-xs active:scale-[0.98] group max-w-full overflow-hidden"
                style="--portal-accent: {{ $warnaAktif['accent'] }};"
                :class="$store.sidebar?.expanded ? 'px-3.5 py-2.5 gap-2.5 w-full' : 'w-11 h-10 justify-center mx-auto'">
                <div class="w-5 h-5 flex items-center justify-center shrink-0">
                    <i data-lucide="external-link" class="w-3.5 h-3.5 transition-all duration-200 group-hover:scale-115 group-hover:rotate-[-8deg]" style="color: var(--portal-accent, #38bdf8);"></i>
                </div>
                <span x-show="$store.sidebar?.expanded" class="truncate whitespace-nowrap min-w-0 tracking-wide font-semibold text-white/90 group-hover:text-white">Lihat Portal Publik</span>
            </a>

            <!-- User Profile & Logout Box -->
            <div class="flex items-center rounded-2xl p-2 bg-gradient-to-b from-white/[0.08] to-white/[0.03] hover:from-white/[0.12] hover:to-white/[0.06] border border-white/15 backdrop-blur-xl shadow-lg shadow-black/40 transition-all duration-200 group/profile max-w-full overflow-hidden ring-1 ring-white/10"
                :class="$store.sidebar?.expanded ? 'justify-between w-full' : 'justify-center w-11 h-11 mx-auto p-1'">
                <a href="{{ route('admin.profil') }}" wire:navigate class="flex items-center gap-2.5 min-w-0 flex-1 hover:opacity-95 transition-opacity overflow-hidden" title="Edit Profil Saya">
                    <div class="relative shrink-0">
                        @if(auth()->user()?->foto_profil_url)
                            <img src="{{ auth()->user()->foto_profil_url }}" class="w-9 h-9 rounded-xl object-cover shadow-md ring-1 ring-white/30" alt="{{ auth()->user()->nama_lengkap }}">
                        @else
                            <div class="w-9 h-9 rounded-xl text-white flex items-center justify-center font-black text-xs shadow-md ring-1 ring-white/30 tracking-tight"
                                style="background: linear-gradient(135deg, {{ $warnaAktif['primary'] }} 0%, {{ $warnaAktif['hover'] }} 50%, #0b0f19 100%);">
                                {{ strtoupper(substr(auth()->user()?->nama_lengkap ?? 'AD', 0, 2)) }}
                            </div>
                        @endif
                        <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-400 border-2 border-[#0B101D] shadow-xs ring-1 ring-emerald-400/50"></span>
                    </div>
                    <div x-show="$store.sidebar?.expanded" class="min-w-0 flex-1 overflow-hidden pr-1">
                        <p class="text-xs font-black text-white truncate leading-tight group-hover/profile:text-white/100 transition-colors tracking-tight">{{ auth()->user()?->nama_lengkap ?? 'Administrator' }}</p>
                        <p class="text-[10.5px] font-semibold capitalize truncate leading-tight mt-0.5 tracking-wide" style="color: {{ $warnaAktif['accent'] }};">{{ auth()->user()?->peran?->nama_peran ?? 'Super Admin' }}</p>
                    </div>
                </a>

                <form action="{{ route('admin.keluar') }}" method="POST" class="shrink-0" :class="$store.sidebar?.expanded ? '' : 'hidden'">
                    @csrf
                    <button type="submit" title="Keluar dari CMS" class="p-2 rounded-xl text-white/50 hover:text-rose-300 hover:bg-rose-500/20 active:scale-90 transition-all duration-200 cursor-pointer">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- RIGHT MAIN WORKSPACE -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- TOP MOBILE BAR -->
        <header class="md:hidden flex items-center justify-between px-5 py-3.5 bg-gradient-to-r {{ $warnaAktif['sidebar_bg'] }} text-white {{ $warnaAktif['sidebar_border'] }} border-b sticky top-0 z-40 shadow-md">
            <div class="flex items-center gap-3 min-w-0">
                <button @click="$store.sidebar.mobileOpen = !$store.sidebar.mobileOpen" class="p-2 rounded-xl text-blue-200 hover:text-white hover:bg-white/10 focus:outline-none active:scale-95 transition-all shrink-0">
                    <i data-lucide="menu" class="w-5 h-5" x-show="!$store.sidebar?.mobileOpen"></i>
                    <i data-lucide="x" class="w-5 h-5" x-show="$store.sidebar?.mobileOpen" style="display: none;"></i>
                </button>
                @if(!empty($cmsLogoUrl))
                    <img src="{{ $cmsLogoUrl }}" class="w-7 h-7 object-contain rounded-lg bg-white/10 p-0.5 shrink-0" alt="{{ $cmsNamaSitus }}">
                @elseif(!empty($cmsFaviconUrl))
                    <img src="{{ $cmsFaviconUrl }}" class="w-7 h-7 object-contain rounded-lg bg-white/10 p-0.5 shrink-0" alt="{{ $cmsNamaSitus }}">
                @endif
                <div class="min-w-0">
                    <span class="font-black text-white text-sm tracking-tight block truncate uppercase">{{ $cmsNamaSitus }}</span>
                    <span class="text-[9px] font-bold {{ $warnaAktif['sidebar_text_sub'] }} block leading-none truncate">CMS & Web Admin</span>
                </div>
            </div>
            <a href="{{ route('beranda') }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-white/10 text-blue-100 hover:bg-white/20 font-bold text-xs flex items-center gap-1.5 active:scale-95 transition-all">
                <i data-lucide="external-link" class="w-3 h-3 {{ $warnaAktif['sidebar_text_sub'] }}"></i>
                <span>Portal</span>
            </a>
        </header>

        <!-- MOBILE MENU DRAWER -->
        <div x-show="$store.sidebar?.mobileOpen" class="md:hidden bg-gradient-to-b {{ $warnaAktif['sidebar_bg'] }} text-white {{ $warnaAktif['sidebar_border'] }} border-b px-4 py-4 space-y-1 shadow-2xl max-h-[85vh] overflow-y-auto" style="display: none;">
            <div class="px-3 pt-2 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50">Utama</div>
            <a href="{{ route('admin.dashboard') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.dashboard') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="layout-dashboard" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Dashboard
            </a>

            @if($isEditor)
            <div class="px-3 pt-3 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50">Layanan Warga</div>
            <a href="{{ route('admin.laporan') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs(['admin.laporan', 'admin.laporan.detail']) ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="megaphone" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i>
                <span>Laporan Warga</span>
                @if($cmsJumlahLaporanBaru > 0)
                    <span class="sr-only">, {{ $cmsJumlahLaporanBaru }} laporan baru belum ditindaklanjuti</span>
                    <span aria-hidden="true" title="{{ $cmsJumlahLaporanBaru }} laporan baru belum ditindaklanjuti"
                        class="ml-auto inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-[#1F93FF] px-1.5 text-[10px] font-black leading-none text-white">
                        {{ $cmsJumlahLaporanBaru > 99 ? '99+' : $cmsJumlahLaporanBaru }}
                    </span>
                @endif
            </a>
            <a href="{{ route('admin.laporan.kategori') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.laporan.kategori') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="tag" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Kategori Laporan
            </a>

            <div class="px-3 pt-3 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50">Konten & Media</div>
            <a href="{{ route('admin.berita') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs(['admin.berita', 'admin.berita.import', 'admin.berita.tambah', 'admin.berita.edit', 'admin.berita.upload-foto-konten']) ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="newspaper" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Berita & Warta
            </a>
            <a href="{{ route('admin.berita.integrasi') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.berita.integrasi*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="plug" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Integrasi Berita
            </a>
            <a href="{{ route('admin.berita.rekap') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.berita.rekap*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="file-text" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Rekap Laporan Berita
            </a>
            <a href="{{ route('admin.berita.broadcast') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.berita.broadcast*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="message-circle" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Broadcast WhatsApp
            </a>
            <a href="{{ route('admin.galeri') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.galeri*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="image" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Galeri Foto
            </a>
            <a href="{{ route('admin.unduhan') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.unduhan*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="file-down" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Dokumen Unduhan
            </a>
            <a href="{{ route('admin.iklan') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.iklan') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="megaphone" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Data Iklan
            </a>
            <a href="{{ route('admin.iklan.slot') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.iklan.slot') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="layout-grid" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Slot & Pengaturan Iklan
            </a>

            <div class="px-3 pt-3 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50">Master Data</div>
            <a href="{{ route('admin.kategori') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.kategori*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="tags" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Master Kategori
            </a>
            @endif

            @if($isSuper)
            <div class="px-3 pt-3 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50">Pengguna & Akses</div>
            <a href="{{ route('admin.pengguna') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.pengguna*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="users-round" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Daftar Pengguna
            </a>
            <a href="{{ route('admin.peran') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.peran*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="shield-check" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Peran & Hak Akses
            </a>

            <div class="px-3 pt-3 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50">Pengaturan CMS</div>
            <a href="{{ route('admin.menu') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.menu*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="menu" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Struktur Navigasi
            </a>
            <a href="{{ route('admin.pengaturan') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.pengaturan*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="sliders-horizontal" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Konfigurasi Situs
            </a>
            @endif

            <div class="px-3 pt-3 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50">Pemantauan</div>
            <a href="{{ route('admin.kantor-agent') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.kantor-agent*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="building-2" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Kantor Agent 3D
            </a>

            <div class="px-3 pt-3 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50">Referensi</div>
            <a href="{{ route('admin.dokumentasi-api') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.dokumentasi-api*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="code-2" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Dokumentasi API
            </a>

            <div class="px-3 pt-3 pb-1 text-[10px] font-black uppercase tracking-wider text-blue-200/50">Akun</div>
            <a href="{{ route('admin.profil') }}" wire:navigate @click="$store.sidebar.mobileOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold text-xs {{ request()->routeIs('admin.profil*') ? 'admin-active-menu text-white font-extrabold shadow-md' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="user-round" class="w-4 h-4 {{ $warnaAktif['sidebar_text_sub'] }}"></i> Profil Saya
            </a>
        </div>

        <!-- MAIN FULL WIDTH CONTENT CONTAINER -->
        <main class="w-full flex-1 p-4 sm:p-6 lg:p-8 min-w-0 pb-24 md:pb-8">
            {{ $slot }}
        </main>
    </div>

    <!-- MOBILE BOTTOM APP NAVIGATION BAR -->
    <div class="md:hidden fixed bottom-0 inset-x-0 z-40">
        <nav class="relative border-t border-white/80 ios-liquid-dock px-3 pt-2 pb-5 shadow-lg">
            <div class="flex items-center justify-around relative z-10 max-w-lg mx-auto">
                <a href="{{ route('admin.dashboard') }}" wire:navigate class="flex flex-col items-center justify-center flex-1 py-1 font-bold text-[10px] {{ request()->routeIs('admin.dashboard') ? 'font-black' : 'text-zinc-500' }}" style="{{ request()->routeIs('admin.dashboard') ? 'color: var(--cms-primary);' : '' }}">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 mb-0.5" style="{{ request()->routeIs('admin.dashboard') ? 'color: var(--cms-primary);' : '' }}"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('admin.berita') }}" wire:navigate class="flex flex-col items-center justify-center flex-1 py-1 font-bold text-[10px] {{ request()->routeIs(['admin.berita', 'admin.berita.import', 'admin.berita.tambah', 'admin.berita.edit', 'admin.berita.upload-foto-konten', 'admin.berita.rekap*', 'admin.berita.integrasi']) ? 'font-black' : 'text-zinc-500' }}" style="{{ request()->routeIs(['admin.berita', 'admin.berita.import', 'admin.berita.tambah', 'admin.berita.edit', 'admin.berita.upload-foto-konten', 'admin.berita.rekap*', 'admin.berita.integrasi']) ? 'color: var(--cms-primary);' : '' }}">
                    <i data-lucide="newspaper" class="w-5 h-5 mb-0.5" style="{{ request()->routeIs(['admin.berita', 'admin.berita.import', 'admin.berita.tambah', 'admin.berita.edit', 'admin.berita.upload-foto-konten', 'admin.berita.rekap*', 'admin.berita.integrasi']) ? 'color: var(--cms-primary);' : '' }}"></i>
                    <span>Berita</span>
                </a>
                <a href="{{ route('admin.galeri') }}" wire:navigate class="flex flex-col items-center justify-center flex-1 py-1 font-bold text-[10px] {{ request()->routeIs('admin.galeri*') ? 'font-black' : 'text-zinc-500' }}" style="{{ request()->routeIs('admin.galeri*') ? 'color: var(--cms-primary);' : '' }}">
                    <i data-lucide="image" class="w-5 h-5 mb-0.5" style="{{ request()->routeIs('admin.galeri*') ? 'color: var(--cms-primary);' : '' }}"></i>
                    <span>Galeri</span>
                </a>
                <a href="{{ route('admin.pengaturan') }}" wire:navigate class="flex flex-col items-center justify-center flex-1 py-1 font-bold text-[10px] {{ request()->routeIs('admin.pengaturan*') ? 'font-black' : 'text-zinc-500' }}" style="{{ request()->routeIs('admin.pengaturan*') ? 'color: var(--cms-primary);' : '' }}">
                    <i data-lucide="settings" class="w-5 h-5 mb-0.5" style="{{ request()->routeIs('admin.pengaturan*') ? 'color: var(--cms-primary);' : '' }}"></i>
                    <span>Pengaturan</span>
                </a>
            </div>
        </nav>
    </div>

    @livewireScripts
</body>
</html>
