<div id="regionSheetBackdrop" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs">
    <aside id="regionSheetPanel" class="sheet-transition translate-y-full fixed bottom-0 inset-x-0 w-full max-h-[82vh] rounded-t-2xl bg-white dark:bg-forest-card shadow-2xl border-t border-line dark:border-forest-border flex flex-col">
        <div class="pt-2.5 pb-1 flex justify-center shrink-0">
            <span class="w-10 h-1 rounded-full bg-slate-300 dark:bg-forest-border"></span>
        </div>
        <div class="flex items-center justify-between px-4 py-3 border-b border-line dark:border-forest-border">
            <div class="flex items-center gap-2">
                <i data-lucide="map-pin" class="w-4 h-4 text-gold"></i>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Pilih Wilayah Jawa Barat</h3>
            </div>
            <button data-close-regions class="p-1.5 rounded-lg hover:bg-alabaster dark:hover:bg-forest-border">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <div id="regionSheetList" class="p-4 space-y-2 overflow-y-auto"></div>
    </aside>
</div>
