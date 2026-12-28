@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div class="space-y-3.5 sm:space-y-5">

    <!-- 1. TOP HEADER BANNER (Ultra Pro & Compact IDDS) -->
    <div class="{{ $hp ? 'bg-white border border-gray-200/90 px-4 py-3 sm:px-5 sm:py-3.5 rounded-xl relative overflow-hidden flex flex-col sm:flex-row sm:items-center justify-between gap-3' : 'bg-gradient-to-r from-[#0F142E] via-[#151D44] to-[#0049B8] px-4 py-3 sm:px-6 sm:py-4 rounded-xl sm:rounded-2xl text-white shadow-md relative overflow-hidden flex flex-col sm:flex-row sm:items-center justify-between gap-3 border border-white/10' }}">
        @if(!$hp)
        <div class="absolute -right-10 -top-10 w-48 h-48 bg-[#1F93FF]/20 rounded-full blur-2xl pointer-events-none"></div>
        @endif
        
        <div class="relative z-10 flex items-center gap-3 min-w-0">
            <a 
                href="{{ route('admin.berita') }}" 
                wire:navigate
                class="{{ $hp ? 'w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-500 flex items-center justify-center transition-colors cursor-pointer shrink-0 border border-gray-200' : 'w-8.5 h-8.5 sm:w-9.5 sm:h-9.5 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-all cursor-pointer shrink-0 border border-white/15 active:scale-95 shadow-2xs' }}"
                title="Kembali ke Daftar Berita"
            >
                <i data-lucide="arrow-left" class="w-4 h-4 sm:w-4.5 sm:h-4.5"></i>
            </a>
            <div class="min-w-0">
                <div class="{{ $hp ? 'flex items-center gap-1.5 text-[10px] font-semibold text-gray-400 uppercase tracking-wider leading-none mb-1' : 'flex items-center gap-1.5 text-[9px] sm:text-[10px] font-black text-[#85CEFF] uppercase tracking-widest leading-none mb-1' }}">
                    <span>PUBLIKASI MEDIA</span>
                    <span class="{{ $hp ? 'text-gray-300' : 'text-white/30' }}">•</span>
                    <span class="{{ $hp ? 'text-hpanel-purple font-semibold bg-hpanel-purpleLight px-1.5 py-0.5 rounded' : 'text-white font-extrabold bg-[#0049B8] px-1.5 py-0.2 rounded' }}">{{ $beritaId ? 'MODE EDIT' : 'DRAF BARU' }}</span>
                </div>
                <h1 class="{{ $hp ? 'text-base sm:text-lg lg:text-xl font-semibold tracking-tight leading-tight truncate text-hpanel-text' : 'text-base sm:text-xl lg:text-2xl font-black tracking-tight leading-tight truncate' }}">
                    {{ $beritaId ? 'Sunting Naskah Berita' : 'Tulis Publikasi Berita' }}
                </h1>
            </div>
        </div>

        <!-- Quick Top Action Group -->
        <div class="relative z-10 flex items-center gap-2 self-end sm:self-auto shrink-0">
            @if($beritaId)
                <x-form.button
                    type="button"
                    wire:click="bukaRiwayatAi"
                    variant="ghost"
                    size="sm"
                    icon="history"
                    loadingTarget="bukaRiwayatAi"
                    title="Riwayat Tulis Ulang AI"
                >
                    <span>Riwayat AI</span>
                </x-form.button>
            @endif

            <x-form.button 
                :href="route('admin.berita')" 
                variant="ghost" 
                size="sm" 
                icon="x"
                wire:navigate
            >
                <span>Batal</span>
            </x-form.button>

            <x-form.button 
                type="button" 
                wire:click="simpanDraft" 
                variant="draft" 
                size="sm" 
                icon="file-edit"
                loadingTarget="simpanDraft"
            >
                <span>Draf</span>
            </x-form.button>

            <x-form.button 
                type="button" 
                wire:click="simpan" 
                variant="primary" 
                size="sm" 
                icon="check-circle"
                loadingTarget="simpan"
            >
                <span>{{ $beritaId ? 'Perbarui' : 'Terbitkan' }}</span>
            </x-form.button>
        </div>
    </div>

    <!-- FLASH NOTIFICATION -->
    @if(session()->has('pesan'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text text-[13px] font-medium flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-3 sm:p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-1 duration-150' }}">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="{{ $hp ? 'w-6 h-6 rounded-lg bg-hpanel-green/10 text-hpanel-green flex items-center justify-center shrink-0' : 'w-6 h-6 rounded-lg bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-2xs' }}">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                </div>
                <p class="{{ $hp ? 'text-[13px] text-hpanel-text font-medium truncate' : 'text-xs text-emerald-900 font-medium truncate' }}">{{ session('pesan') }}</p>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1 rounded-lg cursor-pointer shrink-0' : 'text-emerald-700 hover:text-emerald-950 p-1 rounded-lg cursor-pointer shrink-0' }}">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    @endif

    <!-- MAIN FORM GRID (8 Cols Content / 4 Cols Meta) -->
    <form wire:submit.prevent="simpan" class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 sm:gap-5 items-start">
        
        <!-- ========================================================= -->
        <!-- LEFT 8-COLS: ARTICLE TITLE, SLUG & RICH CONTENT           -->
        <!-- ========================================================= -->
        <div class="lg:col-span-8 space-y-3.5 sm:space-y-4">

            <!-- Card 1: Judul, Slug & Sinopsis (Clean & Ultra Sleek) -->
            <div class="{{ $hp ? 'bg-white border border-gray-200/90 rounded-2xl p-4 sm:p-6 space-y-4' : 'bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-6 shadow-xs space-y-4' }}">
                
                <!-- Judul Artikel -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <label for="inputJudulBerita" class="{{ $hp ? 'font-semibold text-hpanel-text tracking-tight flex items-center gap-1.5' : 'font-extrabold text-slate-800 tracking-tight flex items-center gap-1.5' }}">
                            <span class="{{ $hp ? 'w-2 h-2 rounded-full bg-hpanel-purple' : 'w-2 h-2 rounded-full bg-emerald-500' }}"></span>
                            <span>Judul Artikel Berita <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span></span>
                        </label>
                        <span class="{{ $hp ? 'text-[11px] font-medium text-gray-400 font-mono' : 'text-[11px] font-bold text-slate-400 font-mono' }}">{{ strlen($judul) }}/255</span>
                    </div>
                    <input 
                        id="inputJudulBerita"
                        type="text" 
                        wire:model.live.debounce.300ms="judul"
                        placeholder="Tulis judul berita yang menarik dan informatif..." 
                        class="{{ $hp ? 'w-full px-3.5 py-2.5 bg-white border border-gray-200 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/15 focus:outline-none text-hpanel-text font-medium text-[13.5px] rounded-lg transition-all placeholder:text-gray-400' : 'w-full px-4 py-3 bg-slate-50/50 hover:bg-slate-50 focus:bg-white border border-slate-200 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10 focus:outline-none text-slate-900 font-bold text-sm sm:text-base rounded-xl transition-all placeholder:font-normal placeholder:text-slate-400 shadow-2xs' }}"
                    >
                    @error('judul') <span class="text-xs {{ $hp ? 'text-hpanel-red font-medium' : 'text-rose-600 font-bold' }} block mt-1">{{ $message }}</span> @enderror
                </div>

                <!-- Slug & Permalink URL (Clean Inline Pill) -->
                <div class="{{ $hp ? 'p-2.5 bg-gray-50 rounded-xl border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs' : 'p-2 sm:p-2.5 bg-slate-50/80 rounded-xl border border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs' }}">
                    <div class="flex items-center gap-1.5 min-w-0 flex-1">
                        <span class="{{ $hp ? 'text-[10px] font-semibold uppercase tracking-wider text-gray-400 shrink-0 flex items-center gap-1 px-1' : 'text-[10px] font-extrabold uppercase tracking-wider text-slate-400 shrink-0 flex items-center gap-1 px-1' }}">
                            <i data-lucide="link-2" class="{{ $hp ? 'w-3.5 h-3.5 text-hpanel-purple' : 'w-3.5 h-3.5 text-emerald-600' }}"></i>
                            <span class="hidden sm:inline">Permalink:</span>
                        </span>
                        <div class="{{ $hp ? 'flex items-center flex-1 min-w-0 bg-white px-2.5 py-1 rounded-lg border border-gray-200 font-mono text-[11px]' : 'flex items-center flex-1 min-w-0 bg-white px-2.5 py-1 rounded-lg border border-slate-200/90 font-mono text-[11px]' }}">
                            <span class="{{ $hp ? 'text-gray-400 font-medium select-none' : 'text-slate-400 font-semibold select-none' }}">/berita/</span>
                            <input 
                                type="text" 
                                wire:model.live.debounce.300ms="slug" 
                                placeholder="slug-url-artikel" 
                                class="{{ $hp ? 'w-full bg-transparent border-0 p-0 text-hpanel-text font-medium focus:outline-none focus:ring-0 text-[11px] pl-0.5' : 'w-full bg-transparent border-0 p-0 text-slate-800 font-bold focus:outline-none focus:ring-0 text-[11px] pl-0.5' }}"
                            >
                        </div>
                    </div>
                    <button 
                        type="button" 
                        wire:click="generateSlugOtomatis" 
                        class="{{ $hp ? 'text-[10px] font-semibold text-hpanel-purple hover:bg-hpanel-purpleLight bg-white px-2.5 py-1 rounded-lg border border-hpanel-purple/20 transition-colors cursor-pointer flex items-center justify-center gap-1 shrink-0' : 'text-[10px] font-extrabold text-emerald-700 hover:text-emerald-900 bg-emerald-50 hover:bg-emerald-100/80 px-2.5 py-1 rounded-lg border border-emerald-200/60 transition-all cursor-pointer flex items-center justify-center gap-1 shrink-0 active:scale-95' }}"
                        title="Perbarui slug mengikuti judul"
                    >
                        <i data-lucide="refresh-cw" class="w-2.5 h-2.5"></i>
                        <span>Sinkron Judul</span>
                    </button>
                </div>
                @error('slug') <span class="text-xs {{ $hp ? 'text-hpanel-red font-medium' : 'text-rose-600 font-bold' }} block">{{ $message }}</span> @enderror

                <!-- Sinopsis / Ringkasan -->
                <div class="space-y-1.5 pt-1">
                    <div class="flex items-center justify-between text-xs">
                        <label for="textareaRingkasan" class="{{ $hp ? 'font-semibold text-hpanel-text tracking-tight flex items-center gap-1.5' : 'font-extrabold text-slate-800 tracking-tight flex items-center gap-1.5' }}">
                            <span class="{{ $hp ? 'w-2 h-2 rounded-full bg-hpanel-purple/60' : 'w-2 h-2 rounded-full bg-teal-500' }}"></span>
                            <span>Sinopsis / Cuplikan Singkat <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span></span>
                        </label>
                        <div class="flex items-center gap-2">
                            <button 
                                type="button" 
                                wire:click="generateRingkasanOtomatis" 
                                class="{{ $hp ? 'text-[10px] text-hpanel-purple hover:underline font-semibold cursor-pointer flex items-center gap-1' : 'text-[10px] text-emerald-700 hover:text-emerald-900 font-extrabold hover:underline cursor-pointer flex items-center gap-1 active:scale-95' }}"
                                title="Ekstrak 1-2 kalimat awal dari naskah berita"
                            >
                                <i data-lucide="sparkles" class="{{ $hp ? 'w-3 h-3 text-hpanel-purple' : 'w-3 h-3 text-emerald-600' }}"></i>
                                <span>Ekstrak Naskah</span>
                            </button>
                            <span class="{{ $hp ? 'text-gray-300' : 'text-slate-300' }}">•</span>
                            <span class="{{ $hp ? 'text-[11px] font-medium text-gray-400 font-mono' : 'text-[11px] font-bold text-slate-400 font-mono' }}">{{ strlen($ringkasan) }}/500</span>
                        </div>
                    </div>
                    <textarea 
                        id="textareaRingkasan"
                        wire:model.live.debounce.300ms="ringkasan" 
                        rows="2" 
                        placeholder="Tulis sinopsis ringkas 1-2 kalimat padat sebagai cuplikan di beranda dan meta deskripsi Google..." 
                        class="{{ $hp ? 'w-full px-3.5 py-2.5 bg-white border border-gray-200 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/15 focus:outline-none text-hpanel-text font-normal text-[13px] rounded-lg transition-all placeholder:text-gray-400 leading-relaxed' : 'w-full px-3.5 py-2.5 bg-slate-50/50 hover:bg-slate-50 focus:bg-white border border-slate-200 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10 focus:outline-none text-slate-900 font-medium text-xs sm:text-sm rounded-xl transition-all placeholder:text-slate-400 leading-relaxed shadow-2xs' }}"
                    ></textarea>
                    @error('ringkasan') <span class="text-xs {{ $hp ? 'text-hpanel-red font-medium' : 'text-rose-600 font-bold' }} block mt-1">{{ $message }}</span> @enderror
                </div>

            </div>

            <!-- Card 2: Naskah Editor Lengkap & Mode Switcher (Ultra Sleek & Premium) -->
            <div 
                x-data="kormiEditor($wire.entangle('isi_konten'))"
                @keydown.window.escape="if(isFullscreen) toggleFullscreen()"
                x-on:berita-ditulis-ulang.window="
                    content = $event.detail.isi;
                    const ta = document.getElementById('textareaNaskahBerita');
                    if (ta) ta.value = $event.detail.isi;
                    const ve = document.getElementById('visualEditorContainer');
                    if (editorMode === 'visual') {
                        syncToVisual();
                    } else if (ve) {
                        ve.innerHTML = $event.detail.isi || '<p><br></p>';
                    }
                "
                class="relative"
            >
                <div 
                    :class="isFullscreen 
                        ? 'fixed inset-0 z-[100] bg-white flex flex-col animate-in fade-in duration-150' 
                        : '{{ $hp ? 'bg-white border border-gray-200/90 rounded-2xl overflow-hidden transition-all' : 'bg-white border border-slate-200/80 rounded-2xl shadow-xs overflow-hidden transition-all' }}'"
                >
                    <!-- Compact Editor Header -->
                    <div 
                        class="{{ $hp ? 'px-3.5 py-2 border-b space-y-2 border-gray-200 bg-gray-50/70' : 'px-3.5 py-2 border-b space-y-2 border-slate-200 bg-slate-50/80' }}"
                    >
                        <!-- Row 1: Label + quick controls -->
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="{{ $hp ? 'w-2 h-2 rounded-full bg-hpanel-purple ring-4 ring-hpanel-purple/15' : 'w-2 h-2 rounded-full bg-emerald-500 ring-4 ring-emerald-500/20' }}"></span>
                                <span class="{{ $hp ? 'text-[12px] font-semibold uppercase tracking-wide text-hpanel-text' : 'text-xs font-black uppercase tracking-wider text-slate-800' }}">
                                    Naskah Berita <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span>
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5 ml-auto">
                                <!-- Find & Replace Toggle Button -->
                                <button 
                                    type="button" 
                                    @click="showFindReplace = !showFindReplace"
                                    class="w-7 h-7 flex items-center justify-center rounded-md border transition-all cursor-pointer shrink-0"
                                    :class="showFindReplace 
                                        ? '{{ $hp ? 'bg-hpanel-purple text-white border-hpanel-purple' : 'bg-emerald-600 text-white border-emerald-600 shadow-xs' }}' 
                                        : '{{ $hp ? 'bg-white border-gray-200 text-gray-500 hover:text-hpanel-text hover:bg-gray-50' : 'bg-white border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50' }}'"
                                    title="Cari dan Ganti Kata"
                                >
                                    <i data-lucide="search" class="w-3.5 h-3.5"></i>
                                </button>

                                <!-- Font Size Selector -->
                                <div class="{{ $hp ? 'flex items-center rounded-lg border border-gray-200 bg-white p-0.5' : 'flex items-center rounded-lg border border-slate-200 bg-white p-0.5' }}">
                                    <button type="button" @click="fontSize = 'text-xs'" :class="fontSize === 'text-xs' ? '{{ $hp ? 'bg-hpanel-purple text-white font-semibold' : 'bg-slate-900 text-white shadow-xs font-black' }}' : '{{ $hp ? 'text-gray-400 hover:text-hpanel-text' : 'text-slate-400 hover:text-slate-700' }}'" class="h-6 px-1.5 rounded text-[10px] transition-all cursor-pointer">S</button>
                                    <button type="button" @click="fontSize = 'text-sm'" :class="fontSize === 'text-sm' ? '{{ $hp ? 'bg-hpanel-purple text-white font-semibold' : 'bg-slate-900 text-white shadow-xs font-black' }}' : '{{ $hp ? 'text-gray-400 hover:text-hpanel-text' : 'text-slate-400 hover:text-slate-700' }}'" class="h-6 px-1.5 rounded text-[10px] transition-all cursor-pointer">M</button>
                                    <button type="button" @click="fontSize = 'text-base'" :class="fontSize === 'text-base' ? '{{ $hp ? 'bg-hpanel-purple text-white font-semibold' : 'bg-slate-900 text-white shadow-xs font-black' }}' : '{{ $hp ? 'text-gray-400 hover:text-hpanel-text' : 'text-slate-400 hover:text-slate-700' }}'" class="h-6 px-1.5 rounded text-[10px] transition-all cursor-pointer">L</button>
                                </div>

                                <!-- Fullscreen Mode Button -->
                                <button 
                                    type="button" 
                                    @click="toggleFullscreen()" 
                                    class="h-7 px-2 rounded-md border transition-all cursor-pointer flex items-center gap-1 text-[10.5px] font-medium active:scale-95"
                                    :class="isFullscreen 
                                        ? '{{ $hp ? 'bg-gray-900 text-white border-gray-900 hover:bg-gray-800' : 'bg-slate-900 text-white border-slate-900 hover:bg-slate-800' }}' 
                                        : '{{ $hp ? 'bg-white border-gray-200 text-gray-600 hover:bg-gray-50' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50 shadow-2xs' }}'"
                                    :title="isFullscreen ? 'Keluar Fullscreen (Esc)' : 'Mode Layar Penuh'"
                                >
                                    <i :data-lucide="isFullscreen ? 'minimize-2' : 'maximize-2'" class="{{ $hp ? 'w-3.5 h-3.5 text-hpanel-purple' : 'w-3.5 h-3.5 text-emerald-600' }}" :class="isFullscreen ? '!text-white' : ''"></i>
                                    <span class="hidden lg:inline" x-text="isFullscreen ? 'Keluar' : 'Fokus'"></span>
                                </button>
                            </div>
                        </div>

                        <!-- Row 2: Template presets + mode tabs -->
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <!-- Preset Template Pills -->
                            <div class="{{ $hp ? 'flex items-center gap-1 overflow-x-auto scrollbar-none' : 'flex items-center gap-1 overflow-x-auto scrollbar-none' }}">
                                <span class="{{ $hp ? 'text-[9px] font-semibold uppercase tracking-wider text-gray-400 mr-0.5' : 'text-[9px] font-extrabold uppercase tracking-wider text-slate-400 mr-0.5' }}">Template:</span>
                                <button 
                                    type="button" 
                                    wire:click="terapkanTemplate('liputan')" 
                                    class="{{ $hp ? 'px-2 py-0.5 rounded-md whitespace-nowrap bg-white hover:bg-hpanel-purpleLight text-hpanel-purple border border-hpanel-purple/20 text-[10px] font-medium transition-colors cursor-pointer' : 'px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100/80 text-emerald-700 border border-emerald-200/60 text-[10px] font-bold transition-all cursor-pointer active:scale-95' }}"
                                >
                                    Liputan
                                </button>
                                <button 
                                    type="button" 
                                    wire:click="terapkanTemplate('siaran_pers')" 
                                    class="{{ $hp ? 'px-2 py-0.5 rounded-md whitespace-nowrap bg-white hover:bg-hpanel-purpleLight text-hpanel-purple border border-hpanel-purple/20 text-[10px] font-medium transition-colors cursor-pointer' : 'px-2 py-0.5 rounded-md bg-teal-50 hover:bg-teal-100/80 text-teal-700 border border-teal-200/60 text-[10px] font-bold transition-all cursor-pointer active:scale-95' }}"
                                >
                                    Siaran Pers
                                </button>
                                <button 
                                    type="button" 
                                    wire:click="terapkanTemplate('pengumuman')" 
                                    class="{{ $hp ? 'px-2 py-0.5 rounded-md whitespace-nowrap bg-white hover:bg-amber-50 text-amber-600 border border-amber-200/70 text-[10px] font-medium transition-colors cursor-pointer' : 'px-2 py-0.5 rounded-md bg-amber-50 hover:bg-amber-100/80 text-amber-700 border border-amber-200/60 text-[10px] font-bold transition-all cursor-pointer active:scale-95' }}"
                                >
                                    Pengumuman
                                </button>
                            </div>

                            <div class="flex items-center gap-1.5 ml-auto">
                                <!-- Premium Segmented Tab Mode Switcher (Visual, HTML, MD, View, Split) -->
                                <div class="{{ $hp ? 'flex items-center p-0.5 rounded-lg border bg-gray-100/90 border-gray-200' : 'flex items-center p-0.5 rounded-lg border bg-slate-100/90 border-slate-200' }}">
                                    <!-- Visual Mode -->
                                    <button 
                                        type="button" 
                                        @click="setMode('visual')" 
                                        class="h-6 px-1.5 rounded-md text-[10.5px] font-semibold transition-all cursor-pointer flex items-center gap-1"
                                        :class="editorMode === 'visual' ? '{{ $hp ? 'bg-white text-hpanel-purple font-semibold' : 'bg-white text-emerald-700 shadow-2xs font-extrabold' }}' : '{{ $hp ? 'text-gray-500 hover:text-hpanel-text' : 'text-slate-500 hover:text-slate-800' }}'"
                                        title="Mode Visual WYSIWYG (Langsung format naskah seperti Microsoft Word)"
                                    >
                                        <i data-lucide="layout-template" class="w-3.5 h-3.5"></i>
                                        <span>Visual</span>
                                    </button>
                                    <!-- HTML Mode -->
                                    <button 
                                        type="button" 
                                        @click="setMode('html')" 
                                        class="h-6 px-1.5 rounded-md text-[10.5px] font-semibold transition-all cursor-pointer flex items-center gap-1"
                                        :class="editorMode === 'html' ? '{{ $hp ? 'bg-white text-hpanel-purple font-semibold' : 'bg-white text-emerald-700 shadow-2xs font-extrabold' }}' : '{{ $hp ? 'text-gray-500 hover:text-hpanel-text' : 'text-slate-500 hover:text-slate-800' }}'"
                                        title="Mode HTML (Edit kode HTML / Auto Paste Markdown jadi Clean HTML)"
                                    >
                                        <i data-lucide="code-2" class="w-3.5 h-3.5"></i>
                                        <span>HTML</span>
                                    </button>
                                    <!-- MD Mode -->
                                    <button 
                                        type="button" 
                                        @click="setMode('md')" 
                                        class="h-6 px-1.5 rounded-md text-[10.5px] font-semibold transition-all cursor-pointer flex items-center gap-1"
                                        :class="editorMode === 'md' ? '{{ $hp ? 'bg-white text-hpanel-purple font-semibold' : 'bg-white text-emerald-700 shadow-2xs font-extrabold' }}' : '{{ $hp ? 'text-gray-500 hover:text-hpanel-text' : 'text-slate-500 hover:text-slate-800' }}'"
                                        title="Mode Markdown (Sintaks #, **, >)"
                                    >
                                        <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                        <span>MD</span>
                                    </button>
                                    <!-- View Mode -->
                                    <button 
                                        type="button" 
                                        @click="setMode('view')" 
                                        class="h-6 px-1.5 rounded-md text-[10.5px] font-semibold transition-all cursor-pointer flex items-center gap-1"
                                        :class="editorMode === 'view' ? '{{ $hp ? 'bg-white text-hpanel-purple font-semibold' : 'bg-white text-emerald-700 shadow-2xs font-extrabold' }}' : '{{ $hp ? 'text-gray-500 hover:text-hpanel-text' : 'text-slate-500 hover:text-slate-800' }}'"
                                        title="Mode Pratinjau Visual Artikel Penuh"
                                    >
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        <span>View</span>
                                    </button>
                                    <!-- Split Mode -->
                                    <button 
                                        type="button" 
                                        @click="setMode('split')" 
                                        class="h-6 px-1.5 rounded-md text-[10.5px] font-semibold transition-all cursor-pointer hidden md:flex items-center gap-1"
                                        :class="editorMode === 'split' ? '{{ $hp ? 'bg-white text-hpanel-purple font-semibold' : 'bg-white text-emerald-700 shadow-2xs font-extrabold' }}' : '{{ $hp ? 'text-gray-500 hover:text-hpanel-text' : 'text-slate-500 hover:text-slate-800' }}'"
                                        title="Tampilan Editor & Pratinjau Berdampingan"
                                    >
                                        <i data-lucide="columns-2" class="w-3.5 h-3.5"></i>
                                        <span>Split</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Hidden file input for direct in-content image upload -->
                            <input 
                                type="file" 
                                id="inputUploadFotoArtikel" 
                                accept="image/png,image/jpeg,image/webp,image/jpg" 
                                class="hidden" 
                                @change="handleDirectImageUpload($event)"
                            >
                        </div>
                    </div>

                    <!-- Inline Alerts: Hasil Tulis Ulang AI -->
                    @if($rewriteError !== '')
                        <div class="{{ $hp ? 'px-3.5 py-2 bg-hpanel-red/5 border-b border-hpanel-red/20 text-hpanel-red text-[12px] font-medium flex items-center justify-between gap-2' : 'px-3.5 py-2 bg-rose-50 border-b border-rose-200 text-rose-700 text-[11.5px] font-bold flex items-center justify-between gap-2' }}">
                            <div class="flex items-center gap-2 min-w-0">
                                <i data-lucide="alert-triangle" class="w-3.5 h-3.5 shrink-0"></i>
                                <span class="leading-snug">{{ $rewriteError }}</span>
                            </div>
                            <button type="button" wire:click="$set('rewriteError', '')" class="{{ $hp ? 'p-1 rounded-md hover:bg-hpanel-red/10 transition-colors cursor-pointer shrink-0' : 'p-1 rounded-md hover:bg-rose-100 transition-colors cursor-pointer shrink-0' }}" title="Tutup pesan">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    @endif

                    @if($rewriteMessage !== '')
                        <div class="{{ $hp ? 'px-3.5 py-2 bg-hpanel-green/5 border-b border-hpanel-green/20 text-hpanel-green text-[12px] font-medium flex items-center justify-between gap-2' : 'px-3.5 py-2 bg-emerald-50 border-b border-emerald-200 text-emerald-800 text-[11.5px] font-bold flex items-center justify-between gap-2' }}">
                            <div class="flex items-center gap-2 min-w-0">
                                <i data-lucide="check-circle-2" class="w-3.5 h-3.5 shrink-0"></i>
                                <span class="leading-snug">{{ $rewriteMessage }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                @if($naskahSebelum !== [])
                                    <button
                                        type="button"
                                        wire:click="kembalikanNaskah"
                                        wire:loading.attr="disabled"
                                        wire:target="kembalikanNaskah"
                                        class="{{ $hp ? 'h-6 px-2 rounded-md border border-hpanel-green/30 bg-white text-hpanel-green hover:bg-hpanel-green/10 text-[10.5px] font-semibold cursor-pointer flex items-center gap-1 transition-colors disabled:opacity-60 disabled:cursor-not-allowed' : 'h-6 px-2 rounded-md border border-emerald-300 bg-white text-emerald-800 hover:bg-emerald-100 text-[10.5px] font-bold cursor-pointer flex items-center gap-1 transition-colors disabled:opacity-60 disabled:cursor-not-allowed' }}"
                                    >
                                        <i data-lucide="undo-2" class="w-3 h-3" wire:loading.remove wire:target="kembalikanNaskah"></i>
                                        <i data-lucide="loader-2" class="w-3 h-3 animate-spin" wire:loading wire:target="kembalikanNaskah"></i>
                                        <span>Kembalikan naskah sebelumnya</span>
                                    </button>
                                @endif
                                <button type="button" wire:click="$set('rewriteMessage', '')" class="{{ $hp ? 'p-1 rounded-md hover:bg-hpanel-green/10 transition-colors cursor-pointer shrink-0' : 'p-1 rounded-md hover:bg-emerald-100 transition-colors cursor-pointer shrink-0' }}" title="Tutup pesan">
                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </div>
                    @endif

                    <!-- Expandable Find & Replace Bar -->
                    <div x-show="showFindReplace" x-transition.duration.150ms class="{{ $hp ? 'p-3 border-b flex flex-col sm:flex-row items-stretch sm:items-center gap-2 bg-gray-50/70 border-gray-200' : 'p-3 border-b flex flex-col sm:flex-row items-stretch sm:items-center gap-2 bg-slate-50/80 border-slate-200' }}">
                        <div class="{{ $hp ? 'flex items-center gap-1.5 flex-1 min-w-0 bg-white px-3 py-1.5 rounded-lg border border-gray-200' : 'flex items-center gap-1.5 flex-1 min-w-0 bg-white px-3 py-1.5 rounded-lg border border-slate-200' }}">
                            <i data-lucide="search" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400 shrink-0' : 'w-3.5 h-3.5 text-slate-400 shrink-0' }}"></i>
                            <input 
                                type="text" 
                                x-model="searchWord" 
                                placeholder="Cari kata/frasa dalam naskah..." 
                                class="{{ $hp ? 'w-full text-[12.5px] font-normal focus:outline-none text-hpanel-text' : 'w-full text-xs font-semibold focus:outline-none text-slate-800' }}"
                            >
                        </div>
                        <div class="{{ $hp ? 'flex items-center gap-1.5 flex-1 min-w-0 bg-white px-3 py-1.5 rounded-lg border border-gray-200' : 'flex items-center gap-1.5 flex-1 min-w-0 bg-white px-3 py-1.5 rounded-lg border border-slate-200' }}">
                            <i data-lucide="replace" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400 shrink-0' : 'w-3.5 h-3.5 text-slate-400 shrink-0' }}"></i>
                            <input 
                                type="text" 
                                x-model="replaceWord" 
                                placeholder="Ganti dengan kata..." 
                                class="{{ $hp ? 'w-full text-[12.5px] font-normal focus:outline-none text-hpanel-text' : 'w-full text-xs font-semibold focus:outline-none text-slate-800' }}"
                            >
                        </div>
                        <button 
                            type="button" 
                            @click="findAndReplaceAll()" 
                            class="{{ $hp ? 'px-3.5 py-1.5 bg-hpanel-purple hover:bg-hpanel-purpleHover text-white rounded-lg text-[12px] font-semibold transition-colors cursor-pointer shrink-0' : 'px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition-all cursor-pointer shrink-0 active:scale-95 shadow-2xs' }}"
                        >
                            Ganti Semua
                        </button>
                    </div>

                    <!-- PRO RICH FORMATTING TOOLBAR -->
                    <div 
                        x-show="editorMode === 'visual' || editorMode === 'html' || editorMode === 'md' || editorMode === 'split'" 
                        class="{{ $hp ? 'px-2.5 py-1.5 border-b flex items-center justify-between gap-1.5 flex-wrap select-none bg-white border-gray-200' : 'px-2.5 py-1.5 border-b flex items-center justify-between gap-1.5 flex-wrap select-none bg-white border-slate-200' }}"
                    >
                        <!-- Left Group: Formatting Icons -->
                        <div class="flex items-center gap-0.5 flex-wrap">
                            <!-- Bold -->
                            <button type="button" @click="editorMode === 'html' ? insertFormat('<strong>', '</strong>', 'Teks Tebal') : insertFormat('**', '**', 'Teks Tebal')" class="w-7 h-7 rounded-md {{ $hp ? 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-transparent' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }} font-black text-xs cursor-pointer text-slate-800 flex items-center justify-center transition-all active:scale-90" title="Tebal (Ctrl+B)">
                                <b>B</b>
                            </button>
                            <!-- Italic -->
                            <button type="button" @click="editorMode === 'html' ? insertFormat('<em>', '</em>', 'Teks Miring') : insertFormat('*', '*', 'Teks Miring')" class="w-7 h-7 rounded-md {{ $hp ? 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-transparent' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }} font-serif italic font-bold text-xs cursor-pointer text-slate-800 flex items-center justify-center transition-all active:scale-90" title="Miring (Ctrl+I)">
                                <i>I</i>
                            </button>
                            <!-- Highlighter -->
                            <button type="button" @click="insertFormat('<mark>', '</mark>', 'Sorotan')" class="w-7 h-7 rounded-md {{ $hp ? 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-transparent' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }} text-xs cursor-pointer text-amber-600 flex items-center justify-center transition-all active:scale-90" title="Sorotan Warna Kuning">
                                <i data-lucide="highlighter" class="w-3.5 h-3.5"></i>
                            </button>
                            <!-- Strikethrough -->
                            <button type="button" @click="editorMode === 'html' ? insertFormat('<del>', '</del>', 'Coret') : insertFormat('~~', '~~', 'Coret')" class="w-7 h-7 rounded-md {{ $hp ? 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-transparent' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }} font-bold text-xs cursor-pointer text-slate-500 line-through flex items-center justify-center transition-all active:scale-90" title="Coret Teks">
                                S
                            </button>

                            <div class="h-4 w-px {{ $hp ? 'bg-gray-200' : 'bg-slate-200 dark:bg-slate-700' }} mx-1.5"></div>

                            <!-- Headings Group -->
                            <div class="flex items-center gap-0.5">
                                <button type="button" @click="insertLineFormat('## ', 'h2')" class="{{ $hp ? 'w-7 h-7 rounded-md hover:bg-gray-100 font-semibold text-[10px] cursor-pointer text-hpanel-text' : 'w-7 h-7 rounded-md hover:bg-gray-100 font-black text-[10px] cursor-pointer text-slate-800' }}" title="Heading 2">H2</button>
                                <button type="button" @click="insertLineFormat('### ', 'h3')" class="{{ $hp ? 'w-7 h-7 rounded-md hover:bg-gray-100 font-semibold text-[10px] cursor-pointer text-hpanel-text' : 'w-7 h-7 rounded-md hover:bg-gray-100 font-black text-[10px] cursor-pointer text-slate-800' }}" title="Heading 3">H3</button>
                                <button type="button" @click="insertLineFormat('#### ', 'h4')" class="{{ $hp ? 'w-7 h-7 rounded-md hover:bg-gray-100 font-medium text-[10px] cursor-pointer text-gray-500' : 'w-7 h-7 rounded-md hover:bg-gray-100 font-bold text-[10px] cursor-pointer text-slate-600' }}" title="Heading 4">H4</button>
                            </div>

                            <div class="h-4 w-px {{ $hp ? 'bg-gray-200' : 'bg-slate-200 dark:bg-slate-700' }} mx-1.5"></div>

                            <!-- Lists -->
                            <button type="button" @click="insertList('ul')" class="w-7 h-7 rounded-md {{ $hp ? 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-transparent' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }} font-bold text-xs cursor-pointer text-slate-700 flex items-center justify-center transition-all active:scale-90" title="Daftar Poin">
                                <i data-lucide="list" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" @click="insertList('ol')" class="w-7 h-7 rounded-md {{ $hp ? 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-transparent' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }} font-bold text-xs cursor-pointer text-slate-700 flex items-center justify-center transition-all active:scale-90" title="Daftar Nomor">
                                <i data-lucide="list-ordered" class="w-3.5 h-3.5"></i>
                            </button>

                            <div class="h-4 w-px {{ $hp ? 'bg-gray-200' : 'bg-slate-200 dark:bg-slate-700' }} mx-1.5"></div>

                            <!-- Elements: Quote, Table, Divider -->
                            <button type="button" @click="insertCallout('quote')" class="w-7 h-7 rounded-md {{ $hp ? 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-transparent' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }} text-xs cursor-pointer text-indigo-700 flex items-center justify-center transition-all active:scale-90" title="Kutipan Wawancara">
                                <i data-lucide="quote" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" @click="insertCallout('info')" class="w-7 h-7 rounded-md {{ $hp ? 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-transparent' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }} text-xs cursor-pointer text-teal-700 flex items-center justify-center transition-all active:scale-90" title="Kotak Info">
                                <i data-lucide="info" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" @click="insertTable()" class="w-7 h-7 rounded-md {{ $hp ? 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-transparent' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }} text-xs cursor-pointer text-slate-700 flex items-center justify-center transition-all active:scale-90" title="Sisipkan Tabel">
                                <i data-lucide="table" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" @click="insertDivider()" class="w-7 h-7 rounded-md {{ $hp ? 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-transparent' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }} text-xs cursor-pointer text-slate-500 flex items-center justify-center transition-all active:scale-90" title="Garis Pembatas">
                                <i data-lucide="minus" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>

                        <!-- Right Group: Tulis Ulang AI, Clean HTML, Links, Images & Eraser -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <!-- Tulis Ulang AI -->
                            <button 
                                type="button" 
                                wire:click="tulisUlangDenganAi" 
                                wire:confirm="Tulis ulang naskah? Judul dan isi saat ini akan diganti. Ringkasan tidak diubah. Gunakan tombol Kembalikan jika hasil tidak sesuai."
                                wire:loading.attr="disabled"
                                wire:target="tulisUlangDenganAi"
                                aria-label="Tulis ulang naskah dengan AI"
                                class="{{ $hp ? 'h-7 px-2 rounded-md bg-hpanel-purple hover:bg-hpanel-purpleHover text-white border border-hpanel-purple text-[10.5px] font-semibold cursor-pointer flex items-center gap-1 transition-colors disabled:opacity-60 disabled:cursor-not-allowed' : 'h-7 px-2 rounded-md bg-[#0049B8] hover:bg-[#003580] text-white border border-[#0049B8] text-[10.5px] font-black cursor-pointer flex items-center gap-1 transition-all active:scale-90 disabled:opacity-60 disabled:cursor-not-allowed shadow-2xs' }}"
                                title="Tulis ulang naskah dengan {{ $modelRewriteAktif }} dari Pengaturan"
                            >
                                <i data-lucide="sparkles" class="w-3 h-3 shrink-0" wire:loading.remove wire:target="tulisUlangDenganAi"></i>
                                <i data-lucide="loader-2" class="w-3 h-3 shrink-0 animate-spin" wire:loading wire:target="tulisUlangDenganAi"></i>
                                <span class="hidden sm:inline" wire:loading.remove wire:target="tulisUlangDenganAi">Tulis Ulang AI</span>
                                <span class="hidden sm:inline" wire:loading wire:target="tulisUlangDenganAi">Menulis...</span>
                            </button>

                            <!-- Clean HTML Format Button -->
                            <button 
                                type="button" 
                                @click="konversiKeHtmlBersih()" 
                                class="{{ $hp ? 'h-7 px-2 rounded-md bg-hpanel-purpleLight hover:bg-hpanel-purple/15 text-hpanel-purple border border-hpanel-purple/20 text-[10.5px] font-semibold cursor-pointer flex items-center gap-1 transition-colors' : 'h-7 px-2 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10.5px] font-extrabold cursor-pointer flex items-center gap-1 transition-all active:scale-90' }}" 
                                title="Rapikan naskah dan format ke Clean Semantic HTML"
                            >
                                <i data-lucide="sparkles" class="{{ $hp ? 'w-3 h-3 text-hpanel-purple' : 'w-3 h-3 text-emerald-600' }}"></i>
                                <span>Clean HTML</span>
                            </button>

                            <button type="button" @click="insertLink()" class="h-7 px-2 rounded-md {{ $hp ? 'bg-transparent hover:bg-gray-100 border border-transparent' : 'bg-transparent hover:bg-slate-100 border border-transparent' }} text-[10.5px] {{ $hp ? 'font-medium text-hpanel-purple cursor-pointer flex items-center gap-1 transition-colors' : 'font-bold text-blue-700 cursor-pointer flex items-center gap-1 transition-all active:scale-90' }}" title="Sisipkan Link">
                                <i data-lucide="link" class="w-3 h-3"></i>
                                <span class="hidden sm:inline">Link</span>
                            </button>

                            <button type="button" @click="insertEmbedImage()" class="h-7 px-2 rounded-md {{ $hp ? 'bg-transparent hover:bg-gray-100 border border-transparent' : 'bg-transparent hover:bg-slate-100 border border-transparent' }} text-[10.5px] {{ $hp ? 'font-medium text-hpanel-purple cursor-pointer flex items-center gap-1 transition-colors' : 'font-bold text-emerald-700 cursor-pointer flex items-center gap-1 transition-all active:scale-90' }}" title="Sisipkan Foto Eksternal">
                                <i data-lucide="image-plus" class="w-3 h-3"></i>
                                <span class="hidden sm:inline">Foto</span>
                            </button>

                            <button type="button" @click="bersihkanFormat()" class="w-7 h-7 rounded-md {{ $hp ? 'hover:bg-rose-50 border border-transparent text-gray-400 hover:text-hpanel-red cursor-pointer flex items-center justify-center transition-colors' : 'hover:bg-rose-50 border border-transparent text-slate-400 hover:text-rose-600 cursor-pointer flex items-center justify-center transition-all active:scale-90' }}" title="Bersihkan Format Tag">
                                <i data-lucide="eraser" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Batas & Syarat Tulis Ulang AI -->
                    <div class="{{ $hp ? 'px-3 py-1.5 bg-white border-b border-gray-200 text-[10.5px] text-gray-500 flex items-center gap-1.5' : 'px-3 py-1.5 bg-white border-b border-slate-200 text-[10.5px] text-slate-500 flex items-center gap-1.5' }}">
                        <i data-lucide="info" class="w-3 h-3 shrink-0 {{ $hp ? 'text-hpanel-purple' : 'text-slate-400' }}"></i>
                        <span>Gambar, tautan, dan tabel dipertahankan. Teks yang ditulis ulang maksimal 8.000 karakter.</span>
                    </div>

                    <!-- Notification Banner: Paste Markdown Converted -->
                    <div 
                        x-show="notifPasteMd" 
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-2"
                        class="{{ $hp ? 'px-4 py-2 bg-hpanel-green text-white text-[12px] font-medium flex items-center justify-between' : 'px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 text-white text-xs font-bold flex items-center justify-between shadow-xs' }}"
                    >
                        <div class="flex items-center gap-2">
                            <i data-lucide="check-check" class="w-4 h-4 {{ $hp ? 'text-white/75' : 'text-emerald-200' }}"></i>
                            <span x-text="notifMessage"></span>
                        </div>
                        <button type="button" @click="notifPasteMd = false" class="text-white/80 hover:text-white cursor-pointer p-0.5">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>

                    <!-- Loading Banner for Image Upload -->
                    <div 
                        x-show="isUploadingImage" 
                        x-transition 
                        class="{{ $hp ? 'px-4 py-2.5 bg-hpanel-purple text-white text-[12px] font-medium flex items-center justify-between animate-pulse' : 'px-4 py-2.5 bg-emerald-600 text-white text-xs font-bold flex items-center justify-between shadow-xs animate-pulse' }}"
                    >
                        <div class="flex items-center gap-2">
                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                            <span>Sedang mengunggah foto ke storage server... Mohon tunggu sebentar...</span>
                        </div>
                    </div>

                    <!-- MAIN WORKSPACE: VISUAL, SINGLE (HTML/MD), SPLIT OR FULL PREVIEW (VIEW) -->
                    <div 
                        class="grid gap-0 transition-all flex-1 min-h-0" 
                        :class="[
                            editorMode === 'split' ? 'grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-slate-100' : 'grid-cols-1',
                            isFullscreen ? 'overflow-hidden' : ''
                        ]"
                    >
                        <!-- 1. Visual WYSIWYG ContentEditable Panel -->
                        <div 
                            x-show="editorMode === 'visual'" 
                            class="relative flex flex-col flex-1 min-h-[380px] p-4 sm:p-6 bg-white overflow-y-auto" 
                            :class="isFullscreen ? 'h-full min-h-0 bg-white text-slate-800' : ''"
                        >
                            <div 
                                id="visualEditorContainer"
                                wire:ignore
                                contenteditable="true"
                                @input="syncFromVisual()"
                                @blur="syncFromVisual()"
                                class="w-full flex-1 prose prose-slate max-w-none text-sm sm:text-base leading-relaxed focus:outline-none min-h-[350px] font-normal text-slate-800"
                                :class="[fontSize, isFullscreen ? 'mx-auto w-full max-w-3xl' : '']"
                            ></div>
                        </div>

                        <!-- 2. Textarea Editor Panel (HTML & MD) -->
                        <div 
                            x-show="editorMode === 'html' || editorMode === 'md' || editorMode === 'split'" 
                            class="relative flex flex-col flex-1 min-h-[380px]" 
                            :class="isFullscreen ? 'h-full min-h-0 bg-white' : ''"
                        >
                            <textarea 
                                id="textareaNaskahBerita"
                                wire:model.live.debounce.300ms="isi_konten" 
                                @paste="handlePaste($event)"
                                rows="16" 
                                :placeholder="editorMode === 'md' 
                                    ? '# Judul Berita\n\nTulis naskah dalam format Markdown — otomatis dikonversi ke Clean HTML saat beralih ke mode HTML.'
                                    : 'Tulis naskah berita di sini — tempel teks Markdown atau HTML, otomatis dirapikan menjadi Clean HTML.'" 
                                class="w-full flex-1 p-4 sm:p-5 bg-white focus:bg-white border-0 focus:ring-0 focus:outline-none text-slate-900 font-normal leading-relaxed placeholder:text-slate-400 font-sans resize-y min-h-[380px]"
                                :class="[
                                    fontSize, 
                                    isFullscreen ? 'h-full min-h-0 resize-none bg-white text-slate-900 mx-auto w-full max-w-4xl px-5 sm:px-8' : ''
                                ]"
                                @keydown.ctrl.b.prevent="editorMode === 'html' ? insertFormat('<strong>', '</strong>') : insertFormat('**', '**')"
                                @keydown.ctrl.i.prevent="editorMode === 'html' ? insertFormat('<em>', '</em>') : insertFormat('*', '*')"
                                @keydown.ctrl.k.prevent="insertLink()"
                            ></textarea>
                            
                            @error('isi_konten') 
                                <div class="{{ $hp ? 'bg-hpanel-red/5 text-hpanel-red font-medium border-t border-hpanel-red/20' : 'bg-rose-50 text-rose-600 font-bold border-t border-rose-100' }} px-4 py-2 text-xs flex items-center gap-1">
                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i> {{ $message }}
                                </div> 
                            @enderror
                        </div>

                        <!-- Live Interactive Article Preview Panel (VIEW & SPLIT) -->
                        <div 
                            x-show="editorMode === 'view' || editorMode === 'split'" 
                            class="{{ $hp ? 'p-5 sm:p-7 bg-gray-50/70 overflow-y-auto max-h-[600px] space-y-4' : 'p-5 sm:p-7 bg-slate-50/70 overflow-y-auto max-h-[600px] space-y-4' }}" 
                            :class="isFullscreen ? '{{ $hp ? 'bg-gray-50/70' : 'bg-slate-50/70' }} h-full max-h-none text-slate-800' : ''"
                        >
                            <!-- Header Info Simulation -->
                            <div class="{{ $hp ? 'space-y-2 pb-4 border-b border-gray-200' : 'space-y-2 pb-4 border-b border-slate-200/80' }}">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="{{ $hp ? 'px-2.5 py-0.5 rounded-full text-[9px] font-semibold uppercase tracking-wider bg-hpanel-purple text-white' : 'px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-emerald-600 text-white shadow-2xs' }}">
                                        {{ $kategoriList->firstWhere('id', $kategori_id)?->nama_kategori ?? 'Kategori Berita' }}
                                    </span>
                                    @if($status_unggulan)
                                        <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-amber-500 text-white flex items-center gap-1 shadow-2xs">
                                            <i data-lucide="star" class="w-2.5 h-2.5 fill-white"></i>
                                            <span>Headline</span>
                                        </span>
                                    @endif
                                    <span class="{{ $hp ? 'text-[11px] font-medium ml-auto text-gray-400' : 'text-[11px] font-bold ml-auto text-slate-400' }}">
                                        {{ Carbon\Carbon::now()->translatedFormat('d F Y') }}
                                    </span>
                                </div>

                                <h2 class="{{ $hp ? 'text-lg sm:text-xl font-semibold leading-snug tracking-tight text-hpanel-text' : 'text-xl sm:text-2xl font-black leading-snug tracking-tight text-slate-900' }}">
                                    {{ $judul ?: 'Judul Naskah Berita Anda' }}
                                </h2>

                                @if($ringkasan)
                                    <div class="{{ $hp ? 'p-3.5 rounded-xl bg-hpanel-purpleLight/60 border-l-4 border-hpanel-purple text-[12.5px] font-medium leading-relaxed italic text-hpanel-text' : 'p-3.5 rounded-xl bg-emerald-500/10 border-l-4 border-emerald-600 text-xs sm:text-sm font-semibold leading-relaxed italic text-slate-800' }}">
                                        {{ $ringkasan }}
                                    </div>
                                @endif
                            </div>

                            <!-- Thumbnail Preview in Article -->
                            <div class="{{ $hp ? 'rounded-xl overflow-hidden border border-gray-200 bg-white' : 'rounded-xl overflow-hidden border border-slate-200 bg-white shadow-2xs' }}">
                                @if($uploadGambar)
                                    <img src="{{ $uploadGambar->temporaryUrl() }}" class="w-full h-44 sm:h-64 object-cover" alt="Pratinjau Foto">
                                @elseif($gambar_utama)
                                    @php $prevUrl = app(\App\Services\StorageService::class)->getTemporaryUrl($gambar_utama) ?? $gambar_utama @endphp
                                    <img src="{{ $prevUrl }}" class="w-full h-44 sm:h-64 object-cover" alt="Foto Berita">
                                @else
                                    <div class="{{ $hp ? 'h-32 bg-gray-50 flex flex-col items-center justify-center text-gray-400 gap-1' : 'h-32 bg-slate-100 flex flex-col items-center justify-center text-slate-400 gap-1' }}">
                                        <i data-lucide="image" class="{{ $hp ? 'w-6 h-6 text-gray-300' : 'w-6 h-6 text-slate-300' }}"></i>
                                        <span class="text-[11px] font-bold">(Thumbnail Foto Utama)</span>
                                    </div>
                                @endif
                                @if($keterangan_gambar)
                                    <div class="px-3 py-1.5 bg-slate-900/80 text-white text-[10px] font-medium italic text-center">
                                        {{ $keterangan_gambar }}
                                    </div>
                                @endif
                            </div>

                            <!-- Rendered HTML Live Article Content -->
                            <div class="prose prose-slate max-w-none text-xs sm:text-sm leading-relaxed font-normal text-slate-800">
                                @if(!empty(trim($isi_konten)))
                                    {!! $isi_konten !!}
                                @else
                                    <p class="text-slate-400 italic">Naskah isi konten berita yang Anda tulis akan muncul secara live di sini...</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- PRO STATUS BAR & METRICS (Ultra Clean) -->
                    @php
                        $wordCount = str_word_count(strip_tags($isi_konten));
                        $charCount = mb_strlen($isi_konten);
                        $parCount = !empty(trim($isi_konten)) ? count(preg_split('/\n+/', trim($isi_konten))) : 0;
                        $estRead = max(1, (int) ceil($wordCount / 200));
                    @endphp
                    <div 
                        class="{{ $hp ? 'px-3.5 py-2 border-t border-gray-200 flex items-center justify-between text-[11px] font-normal flex-wrap gap-2 shrink-0 bg-gray-50/70 text-gray-500' : 'px-3.5 py-2 border-t border-slate-200 flex items-center justify-between text-[11px] font-medium flex-wrap gap-2 shrink-0 bg-slate-50/80 text-slate-600' }}"
                    >
                        <div class="flex items-center gap-2.5 font-semibold flex-wrap">
                            <span class="{{ $hp ? 'flex items-center gap-1.5 text-hpanel-text' : 'flex items-center gap-1.5 text-slate-900' }}">
                                <i data-lucide="file-text" class="{{ $hp ? 'w-3.5 h-3.5 text-hpanel-purple' : 'w-3.5 h-3.5 text-emerald-600' }}"></i>
                                <span><b>{{ number_format($wordCount) }}</b> Kata</span>
                            </span>
                            <span class="{{ $hp ? 'text-gray-300' : 'text-slate-300' }}">•</span>
                            <span><b>{{ number_format($charCount) }}</b> Karakter</span>
                            <span class="{{ $hp ? 'text-gray-300' : 'text-slate-300' }}">•</span>
                            <span><b>{{ $parCount }}</b> Paragraf</span>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <div class="{{ $hp ? 'flex items-center gap-1 text-hpanel-purple font-medium bg-hpanel-purpleLight border border-hpanel-purple/20 px-2 py-0.5 rounded-md text-[10px]' : 'flex items-center gap-1 text-emerald-700 font-bold bg-emerald-50 border border-emerald-200/60 px-2 py-0.5 rounded-md text-[10px]' }}">
                                <i data-lucide="clock" class="{{ $hp ? 'w-3 h-3 text-hpanel-purple' : 'w-3 h-3 text-emerald-600' }}"></i>
                                <span>Estimasi: ~{{ $estRead }} menit baca</span>
                            </div>
                            <div class="hidden {{ $hp ? 'items-center gap-1 text-gray-400 text-[10px]' : 'items-center gap-1 text-slate-400 text-[10px]' }}" :class="isFullscreen ? 'flex' : 'hidden'">
                                <i data-lucide="keyboard" class="w-3 h-3"></i>
                                <span>Esc untuk keluar</span>
                            </div>
                            <div class="{{ $hp ? 'hidden sm:flex items-center gap-1 text-gray-400 text-[10px]' : 'hidden sm:flex items-center gap-1 text-slate-400 text-[10px]' }}">
                                <span>Shortcut: <b>Ctrl+B</b>, <b>Ctrl+I</b>, <b>Ctrl+K</b></span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Card 3: Galeri Foto Artikel (Multi-Foto + 3 Mode Tampilan) -->
            <x-form.card
                title="Galeri Foto Artikel"
                subtitle="Unggah banyak foto tambahan dan pilih cara menampilkannya di halaman publik."
                icon="images"
                :badge="count($galeri) . ' / ' . \App\Livewire\Backend\Berita\BeritaForm::MAKS_GALERI . ' Foto'"
            >
                @php
                    $modeGaleriOptions = [
                        ['value' => 'slide', 'label' => 'Slide Gambar', 'desc' => 'Carousel yang bisa digeser untuk melihat foto berikutnya.', 'icon' => 'image'],
                        ['value' => 'pagination', 'label' => 'Mode Pagination', 'desc' => 'Satu foto per halaman dengan tombol "Lihat halaman selanjutnya".', 'icon' => 'files'],
                        ['value' => 'satu_halaman', 'label' => '1 Halaman', 'desc' => 'Foto disisipkan otomatis ke dalam badan artikel.', 'icon' => 'file-text'],
                    ];
                @endphp

                <!-- Pemilih Mode Tampilan -->
                <div class="space-y-1.5">
                    <p class="{{ $hp ? 'text-[11px] font-semibold uppercase tracking-wide text-gray-400' : 'text-[10px] font-extrabold uppercase tracking-wider text-slate-400' }}">Mode Tampilan Galeri</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        @foreach ($modeGaleriOptions as $opsi)
                            @php $aktif = $mode_galeri === $opsi['value']; @endphp
                            <label
                                class="relative cursor-pointer rounded-xl border p-3 transition-all select-none {{ $aktif
                                    ? ($hp ? 'border-hpanel-purple bg-hpanel-purpleLight ring-1 ring-hpanel-purple/20' : 'border-emerald-500 bg-emerald-50/70 ring-1 ring-emerald-500/20 shadow-2xs')
                                    : ($hp ? 'border-gray-200 bg-white hover:border-hpanel-purple/40 hover:bg-gray-50' : 'border-slate-200 bg-white hover:border-emerald-400/60 hover:bg-slate-50') }}"
                            >
                                <input type="radio" wire:model.live="mode_galeri" value="{{ $opsi['value'] }}" class="sr-only">
                                <span class="flex items-center gap-1.5">
                                    <i data-lucide="{{ $opsi['icon'] }}" class="w-3.5 h-3.5 shrink-0 {{ $aktif ? ($hp ? 'text-hpanel-purple' : 'text-emerald-600') : ($hp ? 'text-gray-400' : 'text-slate-400') }}"></i>
                                    <span class="{{ $hp ? 'text-[12px] font-semibold' : 'text-[11.5px] font-black' }} {{ $aktif ? ($hp ? 'text-hpanel-text' : 'text-emerald-900') : ($hp ? 'text-gray-500' : 'text-slate-600') }}">{{ $opsi['label'] }}</span>
                                    @if ($aktif)
                                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5 ml-auto shrink-0 {{ $hp ? 'text-hpanel-purple' : 'text-emerald-600' }}"></i>
                                    @endif
                                </span>
                                <span class="mt-1 block text-[10.5px] leading-snug {{ $hp ? 'text-gray-400' : 'text-slate-400' }}">{{ $opsi['desc'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('mode_galeri') <span class="text-xs block mt-1 {{ $hp ? 'text-hpanel-red font-medium' : 'text-rose-600 font-bold' }}">{{ $message }}</span> @enderror
                </div>

                <!-- Dropzone Multi-Upload -->
                <div
                    x-data="{
                        isDragging: false,
                        memilihGaleri(files) {
                            if (!files || files.length === 0) return;
                            @this.uploadMultiple('unggahGaleri', files, () => {
                                this.isDragging = false;
                                $wire.prosesUnggahGaleri();
                            }, () => { this.isDragging = false; });
                        }
                    }"
                    class="space-y-2"
                >
                    <div
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="isDragging = false; memilihGaleri($event.dataTransfer.files)"
                        @click="$refs.galeriFileInput.click()"
                        class="w-full px-4 py-6 rounded-xl border-2 border-dashed transition-all flex flex-col items-center justify-center text-center cursor-pointer select-none group"
                        :class="isDragging
                            ? 'border-emerald-500 bg-emerald-50/70 ring-4 ring-emerald-500/10'
                            : '{{ $hp ? 'border-gray-200 bg-gray-50/70 hover:border-hpanel-purple/50 hover:bg-hpanel-purpleLight/40' : 'border-slate-200 bg-slate-50/60 hover:border-emerald-400/80 hover:bg-slate-100/70' }}'"
                    >
                        <div class="{{ $hp ? 'w-10 h-10 rounded-xl bg-white border border-gray-200 text-hpanel-purple' : 'w-10 h-10 rounded-xl bg-white border border-slate-200 text-emerald-600' }} flex items-center justify-center mb-2 shadow-2xs group-hover:scale-105 transition-transform">
                            <i data-lucide="cloud-upload" class="w-5 h-5"></i>
                        </div>
                        <p class="{{ $hp ? 'text-[12.5px] font-semibold text-hpanel-text' : 'text-xs font-black text-slate-900' }}">Seret & lepaskan banyak foto di sini, atau klik untuk memilih</p>
                        <p class="{{ $hp ? 'text-[10.5px] text-gray-400 mt-0.5' : 'text-[10px] text-slate-400 mt-0.5' }}">JPG, PNG, atau WEBP • maks. 10 MB per foto • maks. {{ \App\Livewire\Backend\Berita\BeritaForm::MAKS_GALERI }} foto</p>
                    </div>

                    <input
                        x-ref="galeriFileInput"
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        class="hidden"
                        @change="memilihGaleri($event.target.files); $event.target.value = ''"
                    >

                    <div wire:loading wire:target="unggahGaleri,prosesUnggahGaleri" class="flex items-center gap-1.5 {{ $hp ? 'text-hpanel-purple' : 'text-emerald-700' }} text-[11px] font-semibold">
                        <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i>
                        <span>Mengunggah dan memproses foto galeri...</span>
                    </div>

                    @error('unggahGaleri')
                        <span class="text-xs block {{ $hp ? 'text-hpanel-red font-medium' : 'text-rose-600 font-bold' }}">{{ $message }}</span>
                    @enderror
                    @error('unggahGaleri.*')
                        <span class="text-xs block {{ $hp ? 'text-hpanel-red font-medium' : 'text-rose-600 font-bold' }}">{{ $message }}</span>
                    @enderror
                    @if ($galeriError !== '')
                        <span class="text-xs block {{ $hp ? 'text-hpanel-red font-medium' : 'text-rose-600 font-bold' }}">{{ $galeriError }}</span>
                    @endif
                </div>

                <!-- Daftar Foto Galeri -->
                @if (empty($galeri))
                    <div class="{{ $hp ? 'rounded-xl border border-dashed border-gray-200 bg-gray-50/60 p-5 text-center' : 'rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-5 text-center' }}">
                        <i data-lucide="images" class="w-5 h-5 mx-auto {{ $hp ? 'text-gray-300' : 'text-slate-300' }}"></i>
                        <p class="{{ $hp ? 'text-[11.5px] text-gray-400 mt-1.5' : 'text-[11px] text-slate-400 mt-1.5' }}">Belum ada foto galeri. Unggah beberapa foto untuk memperkaya artikel.</p>
                    </div>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach ($galeri as $i => $foto)
                            <div wire:key="galeri-{{ $galeriVersi }}-{{ $i }}-{{ $foto['path'] }}" class="{{ $hp ? 'rounded-xl border border-gray-200 bg-white p-2 space-y-1.5' : 'rounded-xl border border-slate-200 bg-white p-2 space-y-1.5 shadow-2xs' }}">
                                <div class="relative group">
                                    <img
                                        src="{{ $foto['url'] }}"
                                        alt="Foto galeri {{ $i + 1 }}"
                                        loading="lazy"
                                        class="w-full aspect-[4/3] object-cover rounded-lg bg-slate-100 dark:bg-forest-border"
                                    >
                                    <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded-md bg-black/60 text-white text-[9px] font-bold">{{ $i + 1 }}</span>
                                    <button
                                        type="button"
                                        wire:click="hapusFotoGaleri({{ $i }})"
                                        wire:confirm="Hapus foto ini dari galeri artikel?"
                                        title="Hapus foto"
                                        class="absolute top-1.5 right-1.5 w-6 h-6 rounded-md bg-white/95 text-rose-600 hover:bg-rose-600 hover:text-white flex items-center justify-center transition-colors cursor-pointer shadow-2xs"
                                    >
                                        <i data-lucide="trash-2" class="w-3 h-3"></i>
                                    </button>
                                </div>

                                <input
                                    type="text"
                                    wire:model.blur="galeri.{{ $i }}.keterangan"
                                    maxlength="255"
                                    placeholder="Keterangan foto..."
                                    class="{{ $hp ? 'w-full px-2 py-1.5 bg-white border border-gray-200 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/15 focus:outline-none text-hpanel-text text-[11px] rounded-md transition-all placeholder:text-gray-400' : 'w-full px-2 py-1.5 bg-slate-50/60 border border-slate-200 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/10 focus:outline-none text-slate-900 text-[11px] rounded-md transition-all placeholder:text-slate-400' }}"
                                >
                                @error('galeri.' . $i . '.keterangan') <span class="text-[10px] block {{ $hp ? 'text-hpanel-red font-medium' : 'text-rose-600 font-bold' }}">{{ $message }}</span> @enderror

                                <div class="flex items-center justify-between gap-1">
                                    <div class="flex items-center gap-1">
                                        <button
                                            type="button"
                                            wire:click="naikkanGaleri({{ $i }})"
                                            @disabled($i === 0)
                                            title="Naikkan urutan"
                                            class="{{ $hp ? 'w-6 h-6 rounded-md border border-gray-200 bg-white text-gray-500 hover:text-hpanel-purple hover:border-hpanel-purple/40' : 'w-6 h-6 rounded-md border border-slate-200 bg-white text-slate-500 hover:text-emerald-700 hover:border-emerald-400/60' }} flex items-center justify-center transition-colors cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed"
                                        >
                                            <i data-lucide="chevron-up" class="w-3 h-3"></i>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="turunkanGaleri({{ $i }})"
                                            @disabled($i === count($galeri) - 1)
                                            title="Turunkan urutan"
                                            class="{{ $hp ? 'w-6 h-6 rounded-md border border-gray-200 bg-white text-gray-500 hover:text-hpanel-purple hover:border-hpanel-purple/40' : 'w-6 h-6 rounded-md border border-slate-200 bg-white text-slate-500 hover:text-emerald-700 hover:border-emerald-400/60' }} flex items-center justify-center transition-colors cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed"
                                        >
                                            <i data-lucide="chevron-down" class="w-3 h-3"></i>
                                        </button>
                                    </div>
                                    <span class="{{ $hp ? 'text-[9.5px] text-gray-400' : 'text-[9px] text-slate-400' }}">Urutan {{ $i + 1 }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-form.card>
        </div>

        <!-- ========================================================= -->
        <!-- RIGHT 4-COLS: PUBLISHING META, MEDIA & SEO AUDITOR        -->
        <!-- ========================================================= -->
        <div class="lg:col-span-4 space-y-3.5 sm:space-y-4">

            <!-- Card A: Status Publikasi & Jadwal (Ultra Clean) -->
            <div class="{{ $hp ? 'bg-white border border-gray-200/90 rounded-2xl p-4 sm:p-5 space-y-4' : 'bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs space-y-4' }}">
                
                <div class="{{ $hp ? 'flex items-center gap-2 pb-2.5 border-b border-gray-100' : 'flex items-center gap-2 pb-2.5 border-b border-slate-100' }}">
                    <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center shrink-0' : 'w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0' }}">
                        <i data-lucide="send" class="w-3.5 h-3.5"></i>
                    </div>
                    <div>
                        <h3 class="{{ $hp ? 'text-[12px] font-semibold text-hpanel-text uppercase tracking-wide' : 'text-xs font-black text-slate-900 uppercase tracking-wider' }}">Status & Jadwal</h3>
                        <p class="{{ $hp ? 'text-[11px] text-gray-400' : 'text-[10px] text-slate-400' }}">Pengaturan penayangan artikel</p>
                    </div>
                </div>

                <!-- Status Publikasi -->
                <x-form.field label="Status Publikasi" name="status_publikasi" required>
                    @php
                        $statusOptions = [
                            ['value' => 'published', 'label' => 'Published (Tayang Publik)', 'badge' => 'Live', 'color' => '#10b981'],
                            ['value' => 'draft', 'label' => 'Draft (Konsep Internal)', 'badge' => 'Draf', 'color' => '#f59e0b'],
                            ['value' => 'archived', 'label' => 'Archived (Diarsipkan)', 'badge' => 'Arsip', 'color' => '#64748b'],
                        ];
                    @endphp
                    <x-form.searchable-select 
                        name="status_publikasi"
                        wire:model="status_publikasi"
                        :options="$statusOptions"
                        placeholder="Pilih Status..."
                        searchPlaceholder="Cari status..."
                        :required="true"
                    />
                </x-form.field>

                <!-- Jadwal Tanggal Terbit dengan Flatpickr -->
                <x-form.field label="Jadwal Rilis" name="tanggal_publikasi">
                    <x-form.datepicker 
                        name="tanggal_publikasi"
                        wire:model="tanggal_publikasi"
                        placeholder="Pilih tanggal & waktu..."
                        size="sm"
                        :enableTime="true"
                    />
                </x-form.field>

                <!-- Penulis / Kontributor -->
                <x-form.field label="Penulis / Kontributor" name="penulis_id">
                    @php
                        $penulisOptions = $penulisList->map(fn($p) => [
                            'value' => (string) $p->id,
                            'label' => $p->nama_lengkap,
                            'description' => $p->email,
                            'badge' => $p->peran?->nama_peran ?? 'Kontributor',
                        ])->toArray();
                    @endphp
                    <x-form.searchable-select 
                        name="penulis_id"
                        wire:model="penulis_id"
                        :options="$penulisOptions"
                        placeholder="Pilih Penulis..."
                        searchPlaceholder="Cari nama atau email..."
                    />
                </x-form.field>

                <!-- Headline Switch (Clean Minimalist Design) -->
                <div class="{{ $hp ? 'p-3 rounded-xl bg-amber-50/60 border border-amber-200/60 flex items-start gap-2.5 transition-colors' : 'p-3 rounded-xl bg-amber-50/60 border border-amber-200/80 flex items-start gap-2.5 transition-all' }}">
                    <input 
                        type="checkbox" 
                        id="formUnggulanBerita" 
                        wire:model="status_unggulan" 
                        class="w-4 h-4 mt-0.5 rounded text-amber-600 focus:ring-amber-500 cursor-pointer"
                    >
                    <label for="formUnggulanBerita" class="cursor-pointer select-none min-w-0">
                        <span class="{{ $hp ? 'block text-[12px] font-semibold text-amber-900 flex items-center gap-1' : 'block text-xs font-black text-amber-950 flex items-center gap-1' }}">
                            <i data-lucide="star" class="w-3.5 h-3.5 text-amber-500 fill-amber-400 shrink-0"></i>
                            <span>Jadikan Berita Utama (Headline)</span>
                        </span>
                        <span class="block text-[10px] text-amber-800/80 font-medium mt-0.5 leading-snug">
                            Tampilkan di carousel headline banner beranda portal.
                        </span>
                    </label>
                </div>
            </div>

            <!-- Card B: Kategori Berita -->
            <x-form.card 
                title="Kategori Berita" 
                icon="tag"
            >
                <x-slot:headerActions>
                    <button 
                        type="button" 
                        wire:click="bukaModalTambahKategori" 
                        class="{{ $hp ? 'text-[10px] text-hpanel-purple hover:underline font-semibold cursor-pointer flex items-center gap-1' : 'text-[10px] text-emerald-700 hover:text-emerald-900 font-extrabold cursor-pointer flex items-center gap-1 hover:underline active:scale-95' }}"
                    >
                        <i data-lucide="plus-circle" class="w-3 h-3"></i>
                        <span>+ Kategori Baru</span>
                    </button>
                </x-slot:headerActions>

                <x-form.field name="kategori_id" required>
                    @php
                        $katOptions = $kategoriList->map(fn($k) => [
                            'value' => (string) $k->id,
                            'label' => $k->nama_kategori,
                            'badge' => $k->berita_count . ' post',
                            'color' => $k->kode_warna_hex ?? '#059669',
                        ])->toArray();
                    @endphp
                    <x-form.searchable-select 
                        name="kategori_id"
                        wire:model="kategori_id"
                        :options="$katOptions"
                        placeholder="Pilih Kategori..."
                        searchPlaceholder="Ketik untuk mencari kategori..."
                        :required="true"
                    />
                </x-form.field>
            </x-form.card>

            <!-- Card B2: Tag & Entitas -->
            <x-form.card title="Tag & Entitas" icon="tags">
                <x-slot:headerActions>
                    <button
                        type="button"
                        wire:click="autoTagAi"
                        wire:loading.attr="disabled"
                        wire:target="autoTagAi"
                        class="{{ $hp ? 'text-[10px] text-hpanel-purple hover:underline font-semibold cursor-pointer flex items-center gap-1 disabled:opacity-50' : 'text-[10px] text-emerald-700 hover:text-emerald-900 font-extrabold cursor-pointer flex items-center gap-1 hover:underline active:scale-95 disabled:opacity-50' }}"
                    >
                        <span wire:loading.remove wire:target="autoTagAi" class="flex items-center gap-1">
                            <i data-lucide="sparkles" class="w-3 h-3"></i>
                            <span>Auto Tag AI</span>
                        </span>
                        <span wire:loading wire:target="autoTagAi" class="flex items-center gap-1">
                            <i data-lucide="loader-2" class="w-3 h-3 animate-spin"></i>
                            <span>Menganalisis...</span>
                        </span>
                    </button>
                </x-slot:headerActions>

                <p class="text-[10px] text-slate-500 leading-relaxed mb-2.5">
                    Kelompokkan entitas berita. Auto Tag AI membaca judul & isi lalu mengelompokkan otomatis.
                </p>

                @if($tagAiMessage)
                    <div class="mb-2.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[10px] font-semibold text-emerald-700 flex items-center gap-1.5">
                        <i data-lucide="check-circle-2" class="w-3 h-3 shrink-0"></i>
                        <span>{{ $tagAiMessage }}</span>
                    </div>
                @endif
                @if($tagAiError)
                    <div class="mb-2.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[10px] font-semibold text-rose-700 flex items-center gap-1.5">
                        <i data-lucide="alert-circle" class="w-3 h-3 shrink-0"></i>
                        <span>{{ $tagAiError }}</span>
                    </div>
                @endif

                <div class="space-y-2">
                    @foreach(\App\Models\Content\Berita::JENIS_TAG as $jenisTag => $labelTag)
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-bold uppercase tracking-wide text-slate-500">{{ $labelTag }}</span>
                                <span class="text-[9px] font-semibold text-slate-400">{{ count($tagEntitas[$jenisTag] ?? []) }}/8</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1 min-h-[24px] rounded-lg border border-slate-200 bg-slate-50/70 px-1.5 py-1">
                                @forelse($tagEntitas[$jenisTag] ?? [] as $idxTag => $nilaiTag)
                                    <span class="inline-flex items-center gap-1 rounded-md bg-white border border-slate-200 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700 shadow-sm">
                                        <span class="max-w-[130px] truncate">{{ $nilaiTag }}</span>
                                        <button
                                            type="button"
                                            wire:click="hapusTag('{{ $jenisTag }}', {{ $idxTag }})"
                                            class="text-slate-400 hover:text-rose-600 cursor-pointer"
                                            title="Hapus tag"
                                        >
                                            <i data-lucide="x" class="w-2.5 h-2.5"></i>
                                        </button>
                                    </span>
                                @empty
                                    <span class="text-[9px] italic text-slate-400">Belum ada tag</span>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-2.5 flex items-stretch gap-1.5">
                    <input
                        type="text"
                        wire:model="tagBaru"
                        wire:keydown.enter.prevent="tambahTag"
                        placeholder="Tambah tag..."
                        class="flex-1 min-w-0 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[11px] text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                    />
                    <select
                        wire:model="tagJenis"
                        class="rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-[10px] font-semibold text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-200 cursor-pointer"
                    >
                        @foreach(\App\Models\Content\Berita::JENIS_TAG as $jenisTag => $labelTag)
                            <option value="{{ $jenisTag }}">{{ $labelTag }}</option>
                        @endforeach
                    </select>
                    <button
                        type="button"
                        wire:click="tambahTag"
                        class="shrink-0 rounded-lg px-2.5 py-1.5 text-[10px] font-bold text-white {{ $hp ? 'bg-hpanel-purple hover:brightness-110' : 'bg-emerald-600 hover:bg-emerald-700' }} cursor-pointer active:scale-95"
                    >
                        Tambah
                    </button>
                </div>
            </x-form.card>

            <!-- Card C: Thumbnail & Foto Media (Dropzone + Client-Side Compress) -->
            <x-form.card 
                title="Thumbnail & Foto Utama" 
                icon="image"
            >
                <x-form.image-upload 
                    :upload="$uploadGambar"
                    :savedPath="$gambar_utama"
                    name="uploadGambar"
                    inputId="uploadGambarBerita"
                    placeholderText="{{ $beritaId ? 'Ganti Berkas Foto' : 'Pilih Berkas Foto Utama' }}"
                    aspectRatio="h-32 sm:h-40"
                />

                <!-- Caption Foto -->
                <x-form.field label="Keterangan / Sumber Foto" name="keterangan_gambar">
                    <x-form.input 
                        name="keterangan_gambar"
                        wire:model="keterangan_gambar" 
                        placeholder="Contoh: Dok. Humas KORMI Kab. Bandung..." 
                        size="sm"
                    />
                </x-form.field>
            </x-form.card>

            <!-- Card C-2: Metadata SEO per Artikel (FR-SEO-7 / AC-4) -->
            <x-form.card
                title="Metadata SEO Artikel"
                icon="search-check"
            >
                <x-slot:headerActions>
                    <span class="{{ $hp ? 'text-[11px] font-medium text-gray-400' : 'text-[10px] font-bold text-slate-400' }}">
                        Kosong = ikut pola situs
                    </span>
                </x-slot:headerActions>

                <x-form.field
                    label="SEO Title"
                    name="seo_title"
                    hint="Judul yang dipakai di <title> dan og:title. Sufiks situs ditambahkan otomatis."
                >
                    <x-form.input
                        name="seo_title"
                        wire:model="seo_title"
                        placeholder="{{ $judul !== '' ? $judul : 'Contoh: Juara Porprov 2026, KORMI Bandung Dapat Bonus' }}"
                        size="sm"
                    />
                </x-form.field>

                <x-form.field
                    label="Meta Description"
                    name="seo_description"
                    hint="Ringkasan untuk hasil pencarian dan share-preview. Maksimal 320 karakter."
                >
                    <x-form.textarea
                        name="seo_description"
                        wire:model="seo_description"
                        rows="3"
                        size="sm"
                        placeholder="{{ $ringkasan !== '' ? \Illuminate\Support\Str::limit(strip_tags($ringkasan), 155) : 'Kosong = otomatis dari ringkasan/isi artikel.' }}"
                    />
                </x-form.field>

                <x-form.field label="Gambar Share-Preview (og:image)" name="uploadSeoImage">
                    <x-form.image-upload
                        :upload="$uploadSeoImage"
                        :savedPath="$seo_image"
                        name="uploadSeoImage"
                        inputId="uploadSeoImageBerita"
                        placeholderText="{{ $seo_image ? 'Ganti Gambar SEO' : 'Pilih Gambar (opsional)' }}"
                        aspectRatio="h-24 sm:h-28"
                    />

                    @if($seo_image)
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <span class="{{ $hp ? 'text-[11px] text-gray-500 truncate' : 'text-[10px] font-semibold text-slate-500 truncate' }}">
                                Path tersimpan: {{ $seo_image }}
                            </span>
                            <button
                                type="button"
                                wire:click="hapusSeoImage"
                                class="shrink-0 rounded-lg border border-slate-200 bg-white px-2 py-1 text-[10px] font-bold text-slate-600 hover:bg-slate-50 cursor-pointer"
                            >
                                Hapus
                            </button>
                        </div>
                    @endif
                </x-form.field>

                <div class="{{ $hp ? 'grid grid-cols-1 sm:grid-cols-2 gap-3 items-end' : 'grid grid-cols-1 sm:grid-cols-2 gap-3 items-end' }}">
                    <x-form.field label="Robots Halaman" name="seo_robots">
                        <select
                            name="seo_robots"
                            wire:model="seo_robots"
                            class="w-full rounded-lg border border-slate-200 bg-white px-1.5 py-2 text-[11px] font-semibold text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-200 cursor-pointer"
                        >
                            @foreach(\App\Models\Content\Berita::SEO_ROBOTS_PILIHAN as $nilaiRobots => $labelRobots)
                                <option value="{{ $nilaiRobots }}">{{ $labelRobots }}</option>
                            @endforeach
                        </select>
                    </x-form.field>

                    <div class="{{ $hp ? 'p-3 rounded-xl bg-rose-50/60 border border-rose-200/60 flex items-start gap-2.5 transition-colors' : 'p-3 rounded-xl bg-rose-50/60 border border-rose-200/80 flex items-start gap-2.5 transition-all' }}">
                        <input
                            type="checkbox"
                            id="formNoindexBerita"
                            wire:model="noindex"
                            class="w-4 h-4 mt-0.5 rounded text-rose-600 focus:ring-rose-500 cursor-pointer"
                        >
                        <label for="formNoindexBerita" class="cursor-pointer select-none min-w-0">
                            <span class="{{ $hp ? 'block text-[12px] font-semibold text-rose-900 flex items-center gap-1' : 'block text-xs font-black text-rose-950 flex items-center gap-1' }}">
                                <i data-lucide="eye-off" class="w-3.5 h-3.5 text-rose-500 shrink-0"></i>
                                <span>Sembunyikan dari pencarian (noindex)</span>
                            </span>
                            <span class="block text-[10px] text-rose-800/80 font-medium mt-0.5 leading-snug">
                                Artikel tetap terbit di portal, tapi mesin pencari tidak mengindeksnya.
                            </span>
                        </label>
                    </div>
                </div>
            </x-form.card>

            <!-- Card D: SEO Auditor & SERP Simulator -->
            <x-form.card>
                <x-form.seo-auditor
                    :score="$seoScore"
                    :checklist="$seoChecklist"
                    :slug="$seoPratinjau['slug'] ?? $slug"
                    :title="$seoPratinjau['title'] ?? $judul"
                    :description="$seoPratinjau['description'] ?? $ringkasan"
                    :robots="$seoPratinjau['robots'] ?? null"
                    :image="$seoPratinjau['image'] ?? null"
                />
            </x-form.card>

        </div>

        <!-- ========================================================= -->
        <!-- BOTTOM FIXED STICKY ACTION BAR                            -->
        <!-- ========================================================= -->
        <x-form.action-bar :backUrl="route('admin.berita')">
            <x-form.button 
                type="button" 
                wire:click="simpanDraft" 
                variant="draft" 
                size="default" 
                icon="file-edit"
                loadingTarget="simpanDraft"
            >
                <span class="hidden xs:inline">Simpan Draf</span>
                <span class="xs:hidden">Draf</span>
            </x-form.button>

            <x-form.button 
                type="submit" 
                variant="primary" 
                size="default" 
                icon="check"
                loadingTarget="simpan"
            >
                <span>{{ $beritaId ? 'Perbarui Publikasi' : 'Terbitkan Sekarang' }}</span>
            </x-form.button>
        </x-form.action-bar>

    </form>

    <!-- ========================================================= -->
    <!-- MODAL TAMBAH KATEGORI CEPAT                               -->
    <!-- ========================================================= -->
    <x-form.modal 
        :show="$tampilkanModalKategori"
        title="Tambah Kategori Berita"
        subtitle="Buat klasifikasi berita baru langsung"
        onClose="tutupModalTambahKategori"
    >
        <form wire:submit.prevent="simpanKategoriBaru" class="space-y-3.5">
            <x-form.field label="Nama Kategori" name="kategoriBaruNama" required>
                <x-form.input 
                    name="kategoriBaruNama"
                    wire:model="kategoriBaruNama" 
                    placeholder="Contoh: Liputan Khusus, Raker..." 
                />
            </x-form.field>

            <x-form.field label="Warna Aksen Kategori" name="kategoriBaruWarna" required>
                <div class="flex items-center gap-2.5">
                    <input 
                        type="color" 
                        wire:model.live="kategoriBaruWarna" 
                        class="{{ $hp ? 'w-10 h-9 rounded-lg border border-gray-200 p-1 cursor-pointer bg-white' : 'w-10 h-9 rounded-xl border border-slate-200 p-1 cursor-pointer bg-white' }}"
                    >
                    <x-form.input 
                        name="kategoriBaruWarna"
                        wire:model="kategoriBaruWarna" 
                        placeholder="#059669" 
                        class="font-mono uppercase font-bold"
                    />
                </div>
            </x-form.field>

            <div class="{{ $hp ? 'flex items-center justify-end gap-2 pt-3 border-t border-gray-100' : 'flex items-center justify-end gap-2 pt-3 border-t border-slate-100' }}">
                <x-form.button 
                    type="button" 
                    wire:click="tutupModalTambahKategori" 
                    variant="secondary" 
                    size="sm"
                >
                    Batal
                </x-form.button>
                
                <x-form.button 
                    type="submit" 
                    variant="primary" 
                    size="sm"
                >
                    Simpan Kategori
                </x-form.button>
            </div>
        </form>
    </x-form.modal>

    @include('livewire.backend.berita.partials.riwayat-ai', [
        'tutupMethod' => 'tutupRiwayatAi',
        'tampilkanTautanArtikel' => false,
    ])

</div>
