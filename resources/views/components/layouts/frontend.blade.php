<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    {{-- Head terpusat (D-04): meta SEO, ikon non-expiring, gtag. RSS dimatikan
         karena feed hanya berlaku untuk portal berita. --}}
    <x-seo.meta :title="$title ?? null" :rss="false" />
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600;1,700&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: #0F172A;
            background-color: #FAFAF8;
        }
        
        .hero-grid {
            background-size: 54px 54px;
            background-image: 
                linear-gradient(to right, rgba(15, 23, 42, 0.04) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(15, 23, 42, 0.04) 1px, transparent 1px);
        }

        @keyframes subtleFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-6px); }
        }
        @keyframes shimmerSlow {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(200%); }
        }
        .animate-subtle-float { animation: subtleFloat 5s ease-in-out infinite; }
        .animate-shimmer { animation: shimmerSlow 3.5s infinite; }
        
        .card-hover-lift {
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.25s ease;
        }
        .card-hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 36px -12px rgba(15, 23, 42, 0.08);
        }
    </style>
</head>
<body class="min-h-screen bg-[#FAFAF8] text-[#0F172A] transition-colors duration-300 overflow-x-hidden selection:bg-[#DBEAFE] selection:text-[#1E3A8A] font-sans antialiased">
    
    @if(session()->has('impersonator_id'))
    <div class="bg-[#0F172A] border-b border-[#2563EB]/30 text-white px-4 py-2.5 shadow-lg flex flex-wrap items-center justify-between gap-3 sticky top-0 z-[100] text-xs font-bold">
        <div class="flex items-center gap-2.5">
            <span class="px-2 py-0.5 rounded-full bg-blue-600 text-white uppercase tracking-wider text-[10px] font-black flex items-center gap-1 shrink-0">
                <span>Mode Impersonasi</span>
            </span>
            <span class="leading-tight text-zinc-200">
                Anda sedang masuk sebagai <strong class="text-white underline underline-offset-2">{{ auth()->user()?->nama_lengkap }}</strong> <span class="opacity-80">({{ auth()->user()?->peran?->nama_peran ?? 'Pengguna' }})</span>
            </span>
        </div>
        <a href="{{ route('admin.impersonate.leave') }}" class="px-3.5 py-1.5 rounded-lg bg-blue-600 text-white hover:bg-blue-500 font-black text-xs uppercase tracking-wider shadow-sm active:scale-95 transition-all">
            <span>Kembali ke Super Admin</span>
        </a>
    </div>
    @endif

    <!-- HEADER NAVBAR -->
    <livewire:layout.navbar />

    <!-- MAIN CONTENT -->
    <main class="pt-20 min-h-[75vh]">
        {{-- Iklan global header (di bawah navbar fixed, bukan di dalamnya). --}}
        <x-ui.ad-slot placement="global.header" class="mx-auto max-w-7xl px-4 sm:px-6 pt-4" />
        {{ $slot }}
    </main>

    <!-- FOOTER -->
    <x-ui.ad-slot placement="global.footer" class="mx-auto max-w-7xl px-4 sm:px-6 pb-6" />
    <livewire:layout.footer />

    {{-- FR-AN-4: consent mode butuh pita konsensus pada setiap layout yang memasang
         gtag lewat `x-seo.meta`; tanpa itu `muat()` tak pernah dipanggil (B4). --}}
    <x-analytics.consent />

    @livewireScripts
</body>
</html>
