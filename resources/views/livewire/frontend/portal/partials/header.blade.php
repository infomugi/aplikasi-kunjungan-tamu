<header id="mainHeader" class="sticky top-0 z-40 bg-white/92 dark:bg-forest-card/92 backdrop-blur-md border-b border-line dark:border-forest-border transition-all duration-200">
    <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8">
        <div class="header-main-row h-[52px] md:h-16 flex items-center justify-between gap-2 md:gap-4 min-w-0">
            <a href="{{ $portal['berandaUrl'] }}" class="flex items-center gap-2 shrink-0 group focus:outline-none">
                <div class="brand-logo-svg flex items-center gap-2 transition-transform duration-200 origin-left">
                    <svg viewBox="0 0 64 68" class="w-8 h-8 md:w-10 md:h-10 shrink-0" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <circle cx="31" cy="8.5" r="4.8" fill="#C5933A"/>
                        <circle cx="44" cy="14.5" r="3.8" fill="#C5933A"/>
                        <path d="M35.5 14.5C32.5 16 27 16 23.5 16.5C19 17 16.5 19.5 17 22.8C17.4 25.5 20.5 26 22 24.5C21 23 22 21.2 25 21.2H27.8V36.5C27.8 43.2 23.8 46.8 18.8 46.8C14.5 46.8 12.2 43.2 13.5 39.2C14.3 36.8 16.8 35.2 20 35C14 34 8.2 38.2 8.2 45.2C8.2 54.5 17 61 28.8 61C34.5 61 39.5 59.5 43.5 57C37.5 57.8 31.2 57.5 25.2 55.2C19.5 53 16.5 49.5 16.5 45.5C24.5 47.5 34.5 44 34.5 33.5V17.5C34.5 16.2 35 15.2 35.5 14.5Z" fill="#13522D" class="dark:fill-[#2B8A50]"/>
                        <path d="M38.5 22.8C41.5 22.2 45 21 47.5 19.8C46.5 22.5 46.2 26 46.2 30.5V41.5C46.2 44.5 47 46.8 48.2 48.5C44.5 47.2 41.2 44.8 41.2 40.5V27.5C41.2 25.2 40.2 23.5 38.5 22.8Z" fill="#C5933A"/>
                        <path d="M21 50.5C27.5 49.2 32.8 45.2 37.2 39.5L41.8 45.2L44.5 42.8L51.5 49.5C53.2 49.8 54.5 49.6 55.5 49.2C52.5 53 46.5 54.8 39.5 53.2C32.5 51.6 26.5 51.2 21 50.5Z" fill="#13522D" class="dark:fill-[#2B8A50]"/>
                        <path d="M36.8 42.5L34.5 46.2L37.5 44.8L38.2 46.5L36.8 42.5Z" fill="#F6F7F5"/>
                        <path d="M44.3 44.8L47.2 47.5L45.5 47.2L44.3 44.8Z" fill="#F6F7F5"/>
                        <path d="M22.5 54C30.5 52.5 39.5 53.2 47.5 57.5L44.8 59.5C38.2 55.8 30.2 55 22.5 54Z" fill="#13522D" class="dark:fill-[#2B8A50]"/>
                        <path d="M26.5 57.8C32.5 57.2 38.5 58.2 43.2 61.5L40 63.5C36.2 60.5 31.5 59.2 26.5 57.8Z" fill="#C5933A"/>
                    </svg>

                    <div class="flex flex-col leading-none">
                        <div class="flex items-center gap-1">
                            <span class="font-serif text-[17px] md:text-2xl font-extrabold tracking-[0.05em] text-forest dark:text-emerald-400">JABAR</span>
                            <span class="px-1 py-0.5 rounded bg-gold text-forest-dark text-[9px] md:text-[10px] font-extrabold tracking-wider uppercase">.id</span>
                        </div>
                        <div class="flex items-center gap-1 mt-0.5">
                            <span class="h-[1px] w-2 md:w-3 bg-gold"></span>
                            <span class="text-[8px] md:text-[9.5px] font-extrabold tracking-[0.22em] text-gold uppercase">ISTIMEWA</span>
                            <span class="h-[1px] w-2 md:w-3 bg-gold"></span>
                        </div>
                    </div>
                </div>
            </a>

            <div class="hidden md:flex flex-1 max-w-xl min-w-0">
                <button
                    data-open-search
                    class="w-full flex items-center justify-between gap-3 px-4 py-2 rounded-full border border-line dark:border-forest-border bg-alabaster dark:bg-forest-charcoal/80 hover:border-gold/70 text-left transition group"
                >
                    <div class="flex items-center gap-2.5 text-slate-500 dark:text-slate-400 min-w-0">
                        <i data-lucide="search" class="w-4 h-4 text-forest dark:text-gold-light shrink-0"></i>
                        <span class="text-sm truncate">Cari berita Jawa Barat, Persib, Tol Getaci, wisata...</span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <kbd class="px-2 py-0.5 text-[11px] font-bold rounded-md bg-white dark:bg-forest-card border border-line dark:border-forest-border text-slate-500 dark:text-slate-300">/</kbd>
                        <span class="px-3.5 py-1 rounded-full bg-forest group-hover:bg-forest-hover text-white text-xs font-bold tracking-wide transition">CARI</span>
                    </div>
                </button>
            </div>

            <div class="flex items-center gap-0.5 sm:gap-1.5 shrink-0">
                <button
                    data-open-search
                    aria-label="Cari Berita"
                    class="md:hidden w-9 h-9 rounded-full flex items-center justify-center text-slate-700 dark:text-slate-200 hover:bg-alabaster dark:hover:bg-forest-border transition"
                >
                    <i data-lucide="search" class="w-[18px] h-[18px]"></i>
                </button>

                <button
                    data-toggle-theme
                    aria-label="Mode Gelap"
                    class="md:hidden w-9 h-9 rounded-full flex items-center justify-center text-slate-700 dark:text-slate-200 hover:bg-alabaster dark:hover:bg-forest-border transition"
                >
                    <i data-lucide="moon" data-theme-icon class="w-[18px] h-[18px] text-forest"></i>
                </button>

                <button
                    data-open-saved
                    title="Berita Tersimpan"
                    class="relative w-9 h-9 md:w-10 md:h-10 rounded-full flex items-center justify-center text-slate-700 dark:text-slate-200 hover:bg-alabaster dark:hover:bg-forest-border transition"
                >
                    <i data-lucide="bookmark" class="w-[18px] h-[18px] md:w-5 md:h-5"></i>
                    <span id="savedBadgeCount" class="hidden absolute top-0.5 right-0.5 min-w-[16px] h-[16px] px-1 rounded-full bg-gold text-forest-dark text-[9px] font-extrabold flex items-center justify-center shadow">0</span>
                </button>

                @if (auth()->user()?->peran?->slug === 'super-admin' && request()->routeIs('berita.detail'))
                    <button
                        type="button"
                        role="switch"
                        data-editor-switch
                        aria-checked="false"
                        :aria-checked="editorMode ? 'true' : 'false'"
                        title="Mode Editor (khusus Super Admin)"
                        aria-label="Mode Editor"
                        @click="editorMode = !editorMode; localStorage.setItem('kormi-editor-mode', editorMode ? '1' : '0')"
                        :class="editorMode ? 'border-gold/70 ring-1 ring-gold/50' : 'border-line dark:border-forest-border'"
                        class="inline-flex items-center gap-0 sm:gap-1.5 h-8 md:h-9 pl-1.5 sm:pl-2 md:pl-2.5 pr-1.5 md:pr-2 rounded-full border bg-alabaster dark:bg-forest-charcoal/80 text-slate-700 dark:text-slate-200 hover:border-gold/70 transition shrink-0"
                    >
                        <i data-lucide="pen-line" class="hidden sm:block w-4 h-4 text-forest dark:text-gold-light shrink-0"></i>
                        <span class="hidden sm:inline text-[11.5px] font-bold tracking-wide whitespace-nowrap">Mode Editor</span>
                        <span
                            class="relative w-8 h-4 rounded-full transition-colors shrink-0"
                            :class="editorMode ? 'bg-forest dark:bg-gold' : 'bg-slate-300 dark:bg-forest-border'"
                        >
                            <span
                                class="absolute top-0.5 left-0.5 w-3 h-3 rounded-full bg-white shadow transition-transform duration-200"
                                :class="editorMode ? 'translate-x-4' : ''"
                            ></span>
                        </span>
                    </button>
                @endif

                <a
                    href="{{ route('lapor') }}"
                    class="hidden md:inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-forest hover:bg-forest-hover text-white text-sm font-bold transition shadow-sm border border-gold/40"
                >
                    <i data-lucide="megaphone" class="w-4 h-4 text-gold-light"></i>
                    <span>Lapor Aduan Warga</span>
                </a>

                <a
                    href="{{ route('lapor') }}"
                    aria-label="Lapor Aduan Warga"
                    title="Lapor Aduan Warga"
                    class="md:hidden w-9 h-9 rounded-full flex items-center justify-center bg-forest hover:bg-forest-hover text-gold-light border border-gold/40 transition"
                >
                    <i data-lucide="megaphone" class="w-[18px] h-[18px]"></i>
                </a>
            </div>
        </div>
    </div>

    <nav class="border-t border-line dark:border-forest-border bg-white/85 dark:bg-forest-card/85">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8">
            <ul id="categoryNavList" class="h-[38px] sm:h-11 flex items-center gap-1 sm:gap-2 overflow-x-auto no-scrollbar snap-x text-[12.5px] sm:text-[13px] font-bold tracking-wide">
                @foreach ($portal['nav'] as $cat)
                    @php
                        $isActive = $activeNav === $cat['label']
                            || (!empty($cat['kategori']) && $activeNav === $cat['kategori']);
                    @endphp
                    <li class="shrink-0 snap-start h-full flex items-center">
                        <a
                            href="{{ ($cat['slug'] ?? '') === 'home' ? route('berita') : route('berita.kategori', $cat['slug']) }}"
                            data-category="{{ $cat['slug'] }}"
                            data-kategori="{{ $cat['kategori'] ?? '' }}"
                            data-label="{{ $cat['label'] }}"
                            @if ($isActive) aria-current="page" @endif
                            class="relative h-full px-2.5 sm:px-3 uppercase flex items-center transition-colors {{ $isActive ? 'text-forest dark:text-gold-light' : 'text-slate-600 dark:text-slate-300 hover:text-forest dark:hover:text-gold-light' }}"
                        >
                            {{ $cat['label'] }}
                            <span class="absolute bottom-0 left-1.5 right-1.5 h-[2.5px] rounded-t-full bg-forest dark:bg-gold transition-transform duration-200 origin-center {{ $isActive ? 'scale-x-100' : 'scale-x-0' }}"></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </nav>
</header>
