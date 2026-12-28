<div id="savedDrawerBackdrop" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs">
    <aside id="savedDrawerPanel" role="dialog" aria-modal="true" aria-label="Berita tersimpan" class="sheet-transition translate-y-full md:translate-y-0 md:translate-x-full fixed bottom-0 inset-x-0 md:inset-x-auto md:top-0 md:right-0 w-full md:max-w-md max-h-[82vh] md:max-h-none md:h-full rounded-t-2xl md:rounded-none bg-white dark:bg-forest-card shadow-2xl border-t md:border-t-0 md:border-l border-line dark:border-forest-border flex flex-col">
        <div class="md:hidden pt-2.5 pb-1 flex justify-center shrink-0">
            <span class="w-10 h-1 rounded-full bg-slate-300 dark:bg-forest-border"></span>
        </div>

        <div class="flex items-center justify-between px-4 sm:px-5 py-3 sm:py-4 border-b border-line dark:border-forest-border bg-alabaster/60 dark:bg-forest-charcoal/50 shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-forest text-gold-light flex items-center justify-center">
                    <i data-lucide="bookmark" class="w-4 h-4"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">Berita Tersimpan</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Daftar bacaan pribadi Anda</p>
                </div>
            </div>
            <button data-close-saved class="p-1.5 rounded-lg hover:bg-line dark:hover:bg-forest-border transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div id="savedDrawerList" class="flex-1 overflow-y-auto p-3.5 sm:p-4 space-y-2.5"></div>
    </aside>
</div>
