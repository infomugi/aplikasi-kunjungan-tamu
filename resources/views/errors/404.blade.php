@php
    $siteName = 'Jabar Istimewa';

    // Halaman error tidak boleh ikut gagal saat database/cache bermasalah.
    try {
        $trending = \App\Support\PortalData::trending(6);
    } catch (\Throwable) {
        $trending = array_slice(config('portal.trending', []), 0, 6);
    }
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Halaman Tidak Ditemukan — {{ $siteName }}</title>
    <meta name="robots" content="noindex, follow">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <meta name="theme-color" content="#13522D">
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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/portal.css'])
</head>
<body class="min-h-screen bg-alabaster dark:bg-forest-charcoal text-slate-900 dark:text-slate-100 font-sans antialiased flex flex-col">

    <header class="sticky top-0 z-40 bg-white/92 dark:bg-forest-card/92 backdrop-blur-md border-b border-line dark:border-forest-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-[52px] md:h-16 flex items-center justify-between gap-3">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2 focus:outline-none">
                <span class="font-serif text-[17px] md:text-2xl font-extrabold tracking-[0.05em] text-forest dark:text-emerald-400">JABAR</span>
                <span class="px-1 py-0.5 rounded bg-gold text-forest-dark text-[9px] md:text-[10px] font-extrabold tracking-wider uppercase">.id</span>
                <span class="hidden sm:inline text-[9.5px] font-extrabold tracking-[0.22em] text-gold uppercase">ISTIMEWA</span>
            </a>
            <button id="themeToggle" type="button" aria-label="Ganti tema" class="w-9 h-9 rounded-full flex items-center justify-center text-slate-700 dark:text-slate-200 hover:bg-alabaster dark:hover:bg-forest-border transition">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
            </button>
        </div>
    </header>

    <main class="flex-1 w-full max-w-3xl mx-auto px-4 sm:px-6 py-10 sm:py-16">
        <div class="bg-white dark:bg-forest-card rounded-2xl border border-line dark:border-forest-border p-6 sm:p-10 text-center">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-gold-tint dark:bg-forest-charcoal border border-gold/30 text-[10.5px] font-extrabold uppercase tracking-wider text-forest dark:text-gold-light">
                Error 404
            </span>

            <p class="mt-4 font-serif text-[64px] sm:text-[88px] leading-none font-extrabold text-forest dark:text-gold-light">404</p>
            <h1 class="mt-2 text-lg sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Halaman tidak ditemukan</h1>
            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                Tautan yang Anda tuju mungkin sudah dipindahkan, dihapus, atau tidak pernah ada. Coba cari berita yang Anda butuhkan.
            </p>

            <form action="{{ route('berita') }}" method="GET" class="mt-6 max-w-md mx-auto">
                <div class="flex items-center gap-2 h-10 px-3.5 rounded-full border border-line dark:border-forest-border bg-alabaster dark:bg-forest-charcoal focus-within:border-gold/60 transition">
                    <svg class="w-4 h-4 text-forest dark:text-gold-light shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="search" name="cari" placeholder="Cari judul berita, wilayah, atau topik..." class="flex-1 min-w-0 bg-transparent text-[13px] focus:outline-none text-slate-900 dark:text-white placeholder-slate-400" />
                    <button type="submit" class="px-3.5 h-7 rounded-full bg-forest hover:bg-forest-hover text-white text-[11px] font-bold transition">Cari</button>
                </div>
            </form>

            <div class="mt-6 flex flex-wrap items-center justify-center gap-1.5">
                @foreach ($trending as $tag)
                    <a href="{{ route('berita.tag', \Illuminate\Support\Str::slug($tag)) }}" class="px-2.5 py-1 rounded-full bg-alabaster dark:bg-forest-charcoal border border-line dark:border-forest-border text-[11px] font-semibold text-slate-600 dark:text-slate-300 hover:border-gold hover:text-forest dark:hover:text-gold-light transition">#{{ $tag }}</a>
                @endforeach
            </div>

            <div class="mt-8 pt-6 border-t border-line dark:border-forest-border grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach ([
                    ['Beranda', route('beranda')],
                    ['Berita', route('berita')],
                    ['Galeri', route('galeri')],
                    ['Kontak', route('kontak')],
                ] as [$label, $url])
                    <a href="{{ $url }}" class="inline-flex items-center justify-center gap-1.5 h-9 rounded-lg border border-line dark:border-forest-border text-[12px] font-bold text-slate-700 dark:text-slate-200 hover:border-forest dark:hover:border-gold hover:text-forest dark:hover:text-gold-light transition">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
    </main>

    <footer class="border-t border-line dark:border-forest-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 text-center text-[11px] text-slate-500 dark:text-slate-400">
            &copy; {{ date('Y') }} {{ $siteName }} — Portal Berita Jawa Barat
        </div>
    </footer>

    <script>
        document.getElementById('themeToggle')?.addEventListener('click', function () {
            var root = document.documentElement;
            var dark = root.classList.toggle('dark');
            try { localStorage.setItem('ji_theme_v3', dark ? 'dark' : 'light'); } catch (e) {}
        });
    </script>
</body>
</html>
