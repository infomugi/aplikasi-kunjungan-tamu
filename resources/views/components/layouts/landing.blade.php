<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- Head terpusat (D-04): meta SEO, ikon non-expiring tanpa signed URL S3, gtag. --}}
    <x-seo.meta :title="$title ?? null" :rss="false" />
    
    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600;1,700&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        :root {
            --font-sans: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        body {
            font-family: var(--font-sans);
            color: #0F172A;
            background-color: #FFFFFF;
        }
        
        /* Subtle Square Grid Behind Hero */
        .hero-grid {
            background-size: 54px 54px;
            background-image: 
                linear-gradient(to right, rgba(15, 23, 42, 0.04) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(15, 23, 42, 0.04) 1px, transparent 1px);
        }

        /* Micro floating & shimmer animations */
        @keyframes subtleFloatA {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-7px) rotate(-1.5deg); }
        }
        @keyframes subtleFloatB {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-8px) rotate(1.5deg); }
        }
        @keyframes shimmerSlow {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(200%); }
        }
        @keyframes pulseGlow {
            0%, 100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.3); }
            50% { box-shadow: 0 0 0 10px rgba(37, 99, 235, 0); }
        }
        @keyframes marqueeLeft {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }
        @keyframes marqueeRight {
            0% { transform: translateX(-50%); }
            100% { transform: translateX(0); }
        }
        .animate-float-a { animation: subtleFloatA 5s ease-in-out infinite; }
        .animate-float-b { animation: subtleFloatB 6s ease-in-out infinite; }
        .animate-shimmer { animation: shimmerSlow 3.5s infinite; }
        .animate-pulse-glow { animation: pulseGlow 2.5s infinite cubic-bezier(0.4, 0, 0.6, 1); }
        .animate-marquee-left {
            display: flex;
            width: max-content;
            animation: marqueeLeft 28s linear infinite;
        }
        .animate-marquee-right {
            display: flex;
            width: max-content;
            animation: marqueeRight 28s linear infinite;
        }
        .animate-marquee-left:hover,
        .animate-marquee-right:hover {
            animation-play-state: paused;
        }
        
        .hover-lift {
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px -10px rgba(15, 23, 42, 0.08);
        }
    </style>
</head>
<body class="min-h-screen bg-[#FFFFFF] text-[#0F172A] antialiased selection:bg-[#DBEAFE] selection:text-[#1E3A8A]">
    
    @if(session()->has('impersonator_id'))
    <!-- Impersonation Banner -->
    <div class="bg-amber-500 text-white px-4 py-2 text-xs font-bold flex justify-between items-center sticky top-0 z-[100] shadow-sm">
        <span>Mode Impersonasi Aktif ({{ auth()->user()?->nama_lengkap }})</span>
        <a href="{{ route('admin.impersonate.leave') }}" class="underline hover:text-amber-100">Kembali ke Super Admin</a>
    </div>
    @endif

    <!-- Main Landing Slot -->
    <main>
        {{ $slot }}
    </main>

    {{-- FR-AN-4: halaman landing juga memasang gtag lewat `x-seo.meta`, jadi pita
         konsensus harus ada saat consent mode aktif (B4). --}}
    <x-analytics.consent />

    @livewireScripts
</body>
</html>
