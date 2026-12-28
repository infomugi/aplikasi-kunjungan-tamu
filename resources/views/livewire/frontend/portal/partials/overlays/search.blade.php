<div id="searchOverlay" role="dialog" aria-modal="true" aria-label="Pencarian berita" class="hidden fixed inset-0 z-50 bg-forest-charcoal/75 backdrop-blur-sm flex items-start justify-center pt-4 sm:pt-20 px-3 sm:px-4">
    <div class="bg-white dark:bg-forest-card w-full max-w-2xl rounded-2xl shadow-2xl border border-line dark:border-forest-border overflow-hidden">
        <div class="flex items-center gap-2.5 px-3.5 sm:px-4 py-3 border-b border-line dark:border-forest-border">
            <i data-lucide="search" class="w-4 h-4 sm:w-5 sm:h-5 text-forest dark:text-gold-light shrink-0"></i>
            <input
                id="overlaySearchInput"
                type="text"
                autocomplete="off"
                placeholder="Cari berita Jawa Barat, Persib, wilayah..."
                class="flex-1 min-w-0 bg-transparent text-sm sm:text-base text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none"
            />
            <button id="clearSearchBtn" data-clear-search class="hidden p-1 rounded-full hover:bg-alabaster dark:hover:bg-forest-border text-slate-400">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
            <button data-close-search class="px-2 py-1 rounded-md text-[10px] font-bold bg-alabaster dark:bg-forest-charcoal text-slate-500 border border-line dark:border-forest-border">TUTUP</button>
        </div>

        <div class="px-3.5 sm:px-4 py-2.5 bg-alabaster/70 dark:bg-forest-charcoal/50 border-b border-line dark:border-forest-border flex items-center gap-2 overflow-x-auto no-scrollbar">
            <span class="text-[11px] font-bold text-slate-500 shrink-0">Populer:</span>
            <div id="overlayTrendingChips" class="flex items-center gap-1.5 shrink-0">
                @foreach ($portal['trending'] as $tag)
                    <a href="{{ route('berita.tag', \Illuminate\Support\Str::slug($tag)) }}" class="px-2.5 py-0.5 rounded-full bg-white dark:bg-forest-charcoal border border-line dark:border-forest-border text-[10px] font-semibold text-slate-600 dark:text-slate-300 hover:border-gold transition whitespace-nowrap">
                        #{{ $tag }}
                    </a>
                @endforeach
            </div>
        </div>

        <div id="overlaySearchResults" class="max-h-[55vh] overflow-y-auto divide-y divide-line dark:divide-forest-border"></div>

        <div class="px-3.5 sm:px-4 py-2.5 bg-alabaster dark:bg-forest-charcoal text-[11px] text-slate-500 flex items-center justify-between border-t border-line dark:border-forest-border">
            <span class="hidden sm:inline">Tekan <strong>Enter</strong> untuk menerapkan filter ke halaman utama</span>
            <button data-apply-search class="font-bold text-forest dark:text-gold-light hover:underline ml-auto">Terapkan ke Feed &rarr;</button>
        </div>
    </div>
</div>
