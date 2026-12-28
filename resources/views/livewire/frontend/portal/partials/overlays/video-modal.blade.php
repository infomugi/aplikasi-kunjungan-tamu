<div id="videoModal" class="hidden fixed inset-0 z-50 bg-black/85 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-forest-charcoal text-white w-full max-w-3xl rounded-2xl border border-gold/40 shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-white/10">
            <div class="flex items-center gap-2">
                <span class="font-serif font-extrabold text-base tracking-wide">ISTIMEWA<span class="text-gold-light">+</span></span>
                <span class="text-xs text-emerald-200/70">• Tayangan Pilihan Jabar</span>
            </div>
            <button data-close-video class="p-1.5 rounded-lg bg-white/10 hover:bg-red-600 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <div class="relative aspect-video bg-black overflow-hidden">
            <div id="videoEmbedWrap" class="hidden absolute inset-0 bg-black z-20"></div>
            <img id="videoModalThumb" src="" alt="Video Preview" class="w-full h-full object-cover opacity-80" />
            <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent"></div>

            <button data-toggle-video-play class="absolute inset-0 flex items-center justify-center group">
                <div id="videoPlayIconWrap" class="w-16 h-16 rounded-full bg-forest/90 border-2 border-gold group-hover:scale-110 transition flex items-center justify-center shadow-xl">
                    <i data-lucide="pause" class="w-7 h-7 text-gold-light fill-current"></i>
                </div>
            </button>

            <div class="absolute bottom-0 inset-x-0 p-4 space-y-2">
                <div class="w-full h-1.5 bg-white/25 rounded-full overflow-hidden">
                    <div id="videoProgressBar" class="h-full bg-gold w-1/4 transition-all duration-300"></div>
                </div>
                <div class="flex items-center justify-between text-xs text-emerald-100">
                    <div class="flex items-center gap-3">
                        <button data-toggle-video-play class="font-bold hover:text-gold-light" id="videoStatusText">Sedang Memutar...</button>
                        <span id="videoDurationLabel" class="text-emerald-200/70">04:32</span>
                    </div>
                    <span class="px-2 py-0.5 rounded bg-gold/20 text-gold-light font-bold text-[10px] border border-gold/40">HD 1080p</span>
                </div>
            </div>
        </div>

        <div class="p-5 space-y-2">
            <h3 id="videoModalTitle" class="text-lg font-extrabold text-white"></h3>
            <p id="videoModalDesc" class="text-sm text-emerald-100/75 leading-relaxed"></p>
        </div>
    </div>
</div>
