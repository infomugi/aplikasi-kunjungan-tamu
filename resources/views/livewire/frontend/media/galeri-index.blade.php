<div x-data="{ 
    lightbox: null, 
    currentIndex: 0,
    items: [],
    viewMode: 'grid', // 'grid' or 'masonry'
    open(img, title, album, date, index) { 
        this.lightbox = { img, title, album, date }; 
        this.currentIndex = index;
        document.body.style.overflow = 'hidden';
    },
    close() {
        this.lightbox = null;
        document.body.style.overflow = 'auto';
    },
    next() {
        if (!this.items.length) return;
        this.currentIndex = (this.currentIndex + 1) % this.items.length;
        const nextItem = this.items[this.currentIndex];
        this.lightbox = { 
            img: nextItem.img, 
            title: nextItem.title, 
            album: nextItem.album, 
            date: nextItem.date 
        };
    },
    prev() {
        if (!this.items.length) return;
        this.currentIndex = (this.currentIndex - 1 + this.items.length) % this.items.length;
        const prevItem = this.items[this.currentIndex];
        this.lightbox = { 
            img: prevItem.img, 
            title: prevItem.title, 
            album: prevItem.album, 
            date: prevItem.date 
        };
    }
}" 
x-init="
    $watch('lightbox', value => {
        if (value && window.lucide) {
            setTimeout(() => window.lucide.createIcons(), 50);
        }
    })
" class="min-h-screen bg-[#FAFAF8] text-[#0F172A] pb-16 font-sans">
    
    {{-- ========================================================================= --}}
    {{-- 1. HERO HEADER SECTION (MOBILE COMPACT & MODERN)                          --}}
    {{-- ========================================================================= --}}
    <section class="bg-white border-b border-zinc-200/80 pt-6 pb-5 sm:pt-10 sm:pb-8 relative overflow-hidden">
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[700px] h-[260px] pointer-events-none hero-grid opacity-60 [mask-image:radial-gradient(ellipse_60%_50%_at_50%_50%,#000_60%,transparent_100%)]"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 relative z-10 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4 sm:gap-6">
            <div class="space-y-1.5 text-center md:text-left">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full bg-[#EFF6FF] border border-[#DBEAFE] text-[#0F172A] text-[9.5px] sm:text-[10px] font-extrabold tracking-wider uppercase">
                    <i data-lucide="camera" class="w-3 h-3 text-[#0F172A]"></i>
                    <span>Dokumentasi Visual Resmi</span>
                </div>
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight text-[#0F172A] leading-tight">
                    Galeri <span class="relative inline-block text-[#0F172A]">
                        <span>Foto</span>
                        <span class="absolute -bottom-1 left-0 w-full h-[3px] sm:h-[4px] bg-[#2563EB] rounded-full"></span>
                    </span> &amp; Dokumentasi
                </h1>
                <p class="text-xs sm:text-sm text-[#475569] max-w-xl font-normal hidden sm:block">
                    Arsip foto resmi kegiatan, peliputan lapangan, dan momen penting ekosistem portal.
                </p>
            </div>

            <!-- Search Bar -->
            <div class="w-full md:w-80 relative shrink-0">
                <input 
                    type="text" 
                    wire:model.live.debounce.300ms="cari" 
                    placeholder="Cari dokumentasi foto..." 
                    class="w-full pl-9 pr-8 py-2.5 sm:py-3 rounded-xl sm:rounded-2xl text-xs font-semibold bg-[#F0F7FF] border border-zinc-200 focus:bg-white focus:outline-none focus:border-[#0F172A] focus:ring-2 focus:ring-[#0F172A]/10 transition-all text-[#0F172A] shadow-xs placeholder:text-zinc-400"
                >
                <i data-lucide="search" class="w-4 h-4 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                @if(!empty($cari))
                    <button wire:click="$set('cari', '')" class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-700 cursor-pointer">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                @endif
            </div>
        </div>
    </section>

    {{-- ========================================================================= --}}
    {{-- 2. STICKY FILTER BAR (KATEGORI & ALBUM CHIPS)                             --}}
    {{-- ========================================================================= --}}
    <nav class="sticky top-20 z-30 bg-white/95 backdrop-blur-md border-b border-zinc-200/80 shadow-xs py-2 sm:py-2.5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-2">
            <!-- Row 1: Kategori Master Filter Pills -->
            <div class="flex items-center gap-1.5 overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden py-0.5 w-full">
                <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 shrink-0 mr-1 flex items-center gap-1">
                    <i data-lucide="tag" class="w-3 h-3"></i>
                    <span>Kategori:</span>
                </span>

                <button 
                    type="button"
                    wire:click="filterKategori('Semua')"
                    class="px-2.5 py-1 rounded-lg text-[10px] sm:text-[11px] font-bold tracking-wider transition-all cursor-pointer whitespace-nowrap {{ $kategoriDipilih === 'Semua' ? 'bg-[#0F172A] text-white shadow-xs' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200/80' }}"
                >
                    Semua Kategori
                </button>

                @foreach($kategoriList as $kat)
                    <button 
                        type="button"
                        wire:click="filterKategori('{{ $kat->slug }}')"
                        class="px-2.5 py-1 rounded-lg text-[10px] sm:text-[11px] font-bold tracking-wider transition-all cursor-pointer whitespace-nowrap flex items-center gap-1.5 {{ $kategoriDipilih === $kat->slug ? 'bg-[#0049B8] text-white shadow-xs' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200/80' }}"
                    >
                        @if($kat->kode_warna_hex)
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $kat->kode_warna_hex }}"></span>
                        @endif
                        <span>{{ $kat->nama_kategori }}</span>
                        <span class="px-1 py-0.1 rounded-full text-[8.5px] font-black {{ $kategoriDipilih === $kat->slug ? 'bg-white/20 text-white' : 'bg-zinc-200 text-zinc-600' }}">
                            {{ $kat->album_count }}
                        </span>
                    </button>
                @endforeach
            </div>

            <!-- Row 2: Album Filter List -->
            @if($albumList->isNotEmpty())
                <div class="flex items-center justify-between gap-4 pt-1 border-t border-zinc-100">
                    <div class="flex items-center gap-1.5 overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden py-0.5 w-full sm:w-auto">
                        <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 shrink-0 mr-1 flex items-center gap-1">
                            <i data-lucide="folder" class="w-3 h-3"></i>
                            <span>Album:</span>
                        </span>

                        <button 
                            type="button"
                            wire:click="filterAlbum('Semua')"
                            class="px-2.5 py-1 rounded-lg text-[10px] sm:text-[11px] font-bold transition-all cursor-pointer whitespace-nowrap {{ $albumDipilih === 'Semua' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                        >
                            Semua Album
                        </button>

                        @foreach($albumList as $album)
                            <button 
                                type="button"
                                wire:click="filterAlbum('{{ $album->judul_album }}')"
                                class="px-2.5 py-1 rounded-lg text-[10px] sm:text-[11px] font-bold transition-all cursor-pointer whitespace-nowrap flex items-center gap-1.5 {{ $albumDipilih === $album->judul_album ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                            >
                                <span>{{ $album->judul_album }}</span>
                                <span class="px-1 py-0.1 rounded-full text-[8.5px] font-black {{ $albumDipilih === $album->judul_album ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $album->foto_count }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <div class="hidden lg:flex items-center gap-2 text-xs font-bold text-[#64748B] shrink-0">
                        <span class="w-2 h-2 rounded-full bg-[#0F172A]"></span>
                        <span>Total <strong class="text-[#0F172A]">{{ $fotoList->count() }}</strong> Foto</span>
                    </div>
                </div>
            @endif
        </div>
    </nav>

    {{-- ========================================================================= --}}
    {{-- 3. PHOTO SHOWCASE GRID (COMPACT MOBILE 2-COL, DESKTOP 4-COL)              --}}
    {{-- ========================================================================= --}}
    <main class="max-w-7xl mx-auto px-4 sm:px-6 mt-6 sm:mt-8">
        
        <!-- Header Info Bar -->
        <div class="flex items-center justify-between pb-3 mb-4 sm:mb-6 border-b border-zinc-200">
            <div class="flex items-center gap-2">
                <i data-lucide="images" class="w-4 h-4 text-[#0F172A]"></i>
                <h2 class="text-sm sm:text-base font-extrabold text-[#0F172A]">
                    @if(!empty($cari))
                        Hasil Pencarian: "{{ $cari }}"
                    @elseif($albumDipilih !== 'Semua')
                        Album: {{ $albumDipilih }}
                    @else
                        Seluruh Dokumentasi Foto
                    @endif
                </h2>
            </div>
            <span class="text-[11px] font-semibold text-zinc-400">
                {{ $fotoList->count() }} Foto
            </span>
        </div>

        {{-- Iklan galeri: di atas grid foto (setelah info bar). --}}
        <x-ui.ad-slot placement="galeri.top" class="mb-4 sm:mb-6" />

        <!-- Photos Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-5">
            @forelse($fotoList as $index => $foto)
                @php
                    $imgPath = $foto->foto_url;
                    $fotoTitle = addslashes($foto->judul ?: 'Dokumentasi Foto');
                    $albumTitle = addslashes($foto->album->judul_album ?? 'Umum');
                    $fotoDate = \Carbon\Carbon::parse($foto->created_at)->translatedFormat('d M Y');
                @endphp
                <div 
                    x-data
                    x-init="items.push({ img: '{{ $imgPath }}', title: '{{ $fotoTitle }}', album: '{{ $albumTitle }}', date: '{{ $fotoDate }}' })"
                    @click="open('{{ $imgPath }}', '{{ $fotoTitle }}', '{{ $albumTitle }}', '{{ $fotoDate }}', {{ $index }})"
                    class="group relative rounded-xl sm:rounded-2xl overflow-hidden bg-white border border-zinc-200 hover:border-[#0F172A]/40 shadow-xs hover:shadow-xl transition-all duration-300 cursor-pointer flex flex-col justify-between card-hover-lift"
                >
                    <!-- Image Thumbnail Container -->
                    <div class="aspect-4/3 overflow-hidden bg-zinc-100 relative">
                        <img 
                            src="{{ $imgPath }}" 
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" 
                            alt="{{ $foto->judul }}" 
                            loading="lazy"
                            onerror="this.src='https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800'"
                        />
                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-2.5 sm:p-3">
                            <span class="text-white text-[10px] sm:text-[11px] font-bold truncate">{{ $foto->judul }}</span>
                        </div>
                        <div class="absolute top-2 left-2 flex flex-wrap gap-1 items-center">
                            @if(optional($foto->album)->kategori)
                                <span class="bg-[#0049B8]/90 backdrop-blur-xs text-white text-[7.5px] sm:text-[8px] font-bold px-1.5 py-0.5 rounded-md uppercase tracking-wider shadow-sm">
                                    {{ $foto->album->kategori->nama_kategori }}
                                </span>
                            @endif
                            <span class="bg-[#0F172A]/90 backdrop-blur-xs text-white text-[7.5px] sm:text-[8px] font-bold px-1.5 py-0.5 rounded-md uppercase tracking-wider shadow-sm">
                                {{ $foto->album->judul_album ?? 'Umum' }}
                            </span>
                        </div>
                    </div>

                    <!-- Meta Details -->
                    <div class="p-2.5 sm:p-3.5 space-y-0.5 sm:space-y-1 text-left">
                        <h4 class="text-[11px] sm:text-xs font-bold text-[#0F172A] truncate leading-tight group-hover:text-black">
                            {{ $foto->judul ?: 'Dokumentasi Foto' }}
                        </h4>
                        <span class="text-[9px] sm:text-[10px] font-medium text-zinc-400 block truncate">
                            {{ $fotoDate }}
                        </span>
                    </div>
                </div>

                {{-- Iklan dalam grid galeri: ritme 8 foto, maksimum 2 blok; album pendek tetap dapat satu celah. --}}
                @if (\App\Support\IklanSisip::celahInFeed($loop->iteration, $fotoList->count(), 8))
                    <x-ui.ad-slot placement="galeri.in-grid" varian="in-feed" class="col-span-2 sm:col-span-1 lg:col-span-2" />
                @endif
            @empty
                <div class="col-span-full py-16 text-center bg-white rounded-2xl border border-dashed border-zinc-300 text-zinc-400 space-y-2">
                    <i data-lucide="image-off" class="w-10 h-10 mx-auto text-zinc-300"></i>
                    <p class="text-xs sm:text-sm font-bold text-zinc-700">Belum ada foto dalam album atau pencarian ini.</p>
                    <p class="text-[11px] sm:text-xs text-zinc-400">Silakan pilih album lain atau bersihkan kotak pencarian.</p>
                </div>
            @endforelse
        </div>
    </main>

    {{-- ========================================================================= --}}
    {{-- 4. LIGHTBOX MODAL (SWIPE/KEYBOARD FRIENDLY & MODERN BACKDROP)             --}}
    {{-- ========================================================================= --}}
    <div 
        x-show="lightbox" 
        x-transition:enter="transition ease-out duration-200" 
        x-transition:enter-start="opacity-0 scale-95" 
        x-transition:enter-end="opacity-100 scale-100" 
        x-transition:leave="transition ease-in duration-150" 
        x-transition:leave-start="opacity-100 scale-100" 
        x-transition:leave-end="opacity-0 scale-95" 
        class="fixed inset-0 z-[100] bg-black/95 backdrop-blur-md flex items-center justify-center p-3 sm:p-6"
        style="display: none;"
        @keydown.escape.window="close()"
        @keydown.left.window="prev()"
        @keydown.right.window="next()"
    >
        <!-- Close Button -->
        <button @click="close()" class="absolute top-4 right-4 sm:top-6 sm:right-6 text-white/80 hover:text-white p-2 rounded-full bg-white/10 hover:bg-white/20 z-50 transition-colors cursor-pointer" title="Tutup (Esc)">
            <i data-lucide="x" class="w-6 h-6"></i>
        </button>

        <!-- Previous Button -->
        <button @click="prev()" class="absolute left-2 sm:left-6 top-1/2 -translate-y-1/2 text-white/80 hover:text-white p-2.5 sm:p-3 rounded-full bg-white/10 hover:bg-white/20 z-50 transition-colors cursor-pointer" title="Foto Sebelumnya (Panah Kiri)">
            <i data-lucide="chevron-left" class="w-5 h-5 sm:w-6 sm:h-6"></i>
        </button>

        <!-- Next Button -->
        <button @click="next()" class="absolute right-2 sm:right-6 top-1/2 -translate-y-1/2 text-white/80 hover:text-white p-2.5 sm:p-3 rounded-full bg-white/10 hover:bg-white/20 z-50 transition-colors cursor-pointer" title="Foto Berikutnya (Panah Kanan)">
            <i data-lucide="chevron-right" class="w-5 h-5 sm:w-6 sm:h-6"></i>
        </button>

        <!-- Lightbox Content Container -->
        <div class="max-w-5xl max-h-[88vh] flex flex-col items-center justify-center space-y-3 px-8" @click.away="close()">
            <img :src="lightbox?.img" :alt="lightbox?.title" class="max-w-full max-h-[72vh] object-contain rounded-xl sm:rounded-2xl shadow-2xl">
            <div class="text-center text-white space-y-1 max-w-xl">
                <h3 class="text-sm sm:text-base font-bold leading-snug" x-text="lightbox?.title"></h3>
                <div class="flex items-center justify-center gap-2 text-xs text-zinc-400">
                    <span class="px-2 py-0.5 rounded bg-white/10 text-[10px] font-bold text-[#2563EB] uppercase" x-text="lightbox?.album"></span>
                    <span>&bull;</span>
                    <span x-text="lightbox?.date"></span>
                </div>
            </div>
        </div>
    </div>

</div>
