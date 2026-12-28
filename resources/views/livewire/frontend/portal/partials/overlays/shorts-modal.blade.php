<div id="shortsModal" class="hidden fixed inset-0 z-50 bg-black/90 backdrop-blur-md flex items-center justify-center p-4">
    <div class="relative flex items-center gap-4">
        <button data-step-short="-1" aria-label="Short Sebelumnya" class="hidden sm:flex w-11 h-11 rounded-full bg-white/10 hover:bg-gold hover:text-forest-dark text-white items-center justify-center transition">
            <i data-lucide="chevron-left" class="w-6 h-6"></i>
        </button>

        <div class="relative w-[320px] sm:w-[360px] h-[580px] sm:h-[640px] max-h-[88vh] rounded-3xl overflow-hidden bg-black border-2 border-gold/40 shadow-2xl">
            <div id="shortsEmbedWrap" class="hidden absolute inset-0 bg-black z-20"></div>
            <img id="shortsModalThumb" src="" alt="Jabar Short" class="w-full h-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-t from-black/95 via-black/20 to-black/40"></div>

            <div class="absolute top-3 inset-x-3 space-y-2">
                <div class="w-full h-1 bg-white/25 rounded-full overflow-hidden">
                    <div id="shortsProgressBar" class="h-full bg-gold w-1/3 transition-all duration-300"></div>
                </div>
                <div class="flex items-center justify-between">
                    <span class="px-2.5 py-0.5 rounded-full bg-forest/80 border border-gold/40 text-[10px] font-extrabold text-gold-light uppercase">Jabar Shorts</span>
                    <button data-close-shorts class="p-1.5 rounded-full bg-black/50 text-white hover:bg-red-600 transition">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <div class="absolute right-3 bottom-28 flex flex-col items-center gap-4 text-white">
                <button data-short-like class="flex flex-col items-center gap-1 group">
                    <div id="shortsLikeCircle" class="w-11 h-11 rounded-full bg-black/55 backdrop-blur-sm flex items-center justify-center border border-white/20 group-hover:scale-110 transition">
                        <i data-lucide="heart" class="w-5 h-5"></i>
                    </div>
                    <span id="shortsLikeCount" class="text-[11px] font-bold">1.2rb</span>
                </button>

                <button data-short-share class="flex flex-col items-center gap-1 group">
                    <div class="w-11 h-11 rounded-full bg-black/55 backdrop-blur-sm flex items-center justify-center border border-white/20 group-hover:scale-110 transition">
                        <i data-lucide="share-2" class="w-5 h-5"></i>
                    </div>
                    <span class="text-[11px] font-bold">Bagikan</span>
                </button>

                <div class="flex sm:hidden flex-col gap-2 pt-2">
                    <button data-step-short="-1" class="w-9 h-9 rounded-full bg-black/60 flex items-center justify-center border border-white/20">
                        <i data-lucide="chevron-up" class="w-4 h-4"></i>
                    </button>
                    <button data-step-short="1" class="w-9 h-9 rounded-full bg-black/60 flex items-center justify-center border border-white/20">
                        <i data-lucide="chevron-down" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <div class="absolute bottom-4 left-4 right-16 text-white space-y-1.5">
                <div class="flex items-center gap-2 text-[11px] text-gold-light font-bold">
                    <span id="shortsViewsLabel">48rb tayangan</span>
                    <span id="shortsMetaSeparator">•</span>
                    <span id="shortsDurationLabel">01:13</span>
                </div>
                <h3 id="shortsModalTitle" class="text-sm font-extrabold leading-snug"></h3>
                <p id="shortsModalDesc" class="text-xs text-slate-300 line-clamp-2"></p>
            </div>
        </div>

        <button data-step-short="1" aria-label="Short Berikutnya" class="hidden sm:flex w-11 h-11 rounded-full bg-white/10 hover:bg-gold hover:text-forest-dark text-white items-center justify-center transition">
            <i data-lucide="chevron-right" class="w-6 h-6"></i>
        </button>
    </div>
</div>
