<div class="min-h-screen bg-[#FAFAF8] text-[#0F172A]">
    
    {{-- 1. HERO HEADER SECTION --}}
    <section class="relative pt-8 pb-10 sm:pt-12 sm:pb-14 overflow-hidden border-b border-zinc-200/60 bg-white">
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[650px] h-[260px] pointer-events-none hero-grid opacity-60 [mask-image:radial-gradient(ellipse_60%_50%_at_50%_50%,#000_60%,transparent_100%)]"></div>

        <div class="max-w-6xl mx-auto px-4 sm:px-6 relative z-10 text-center flex flex-col items-center space-y-3 sm:space-y-4">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-[#E5E9E6] shadow-xs text-[10px] sm:text-[10.5px] font-bold tracking-[0.14em] text-[#0F172A] uppercase">
                <i data-lucide="folder-down" class="w-3.5 h-3.5 text-[#0F172A]"></i>
                <span>REPOSITORI &amp; DOKUMEN RESMI</span>
            </div>
            
            <h1 class="text-2xl sm:text-4xl md:text-5xl font-extrabold tracking-tight leading-tight text-[#0F172A]">
                Pusat <span class="relative inline-block text-[#0F172A]">
                    <span>Unduhan Berkas</span>
                    <span class="absolute -bottom-1 left-0 w-full h-[4px] bg-[#2563EB] rounded-full"></span>
                </span> &amp; Regulasi
            </h1>
            
            <p class="text-xs sm:text-sm text-[#475569] font-normal max-w-xl mx-auto leading-relaxed px-2">
                Akses resmi dokumen kebijakan, surat keputusan, petunjuk teknis pelaksanaan, formulir standar, dan arsip publik starterkit.
            </p>
        </div>
    </section>

    {{-- 2. STICKY FILTER & SEARCH TOOLBAR --}}
    <section class="py-2.5 sm:py-3 bg-white/95 backdrop-blur-md sticky top-20 z-30 border-b border-zinc-200/80 shadow-xs">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-2.5 sm:gap-4">
                
                {{-- Category Tabs --}}
                <div class="flex items-center gap-1.5 overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden py-0.5">
                    <button 
                        wire:click="filterKategori('Semua')" 
                        class="px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-bold uppercase tracking-wider transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer shrink-0 {{ $kategoriDipilih === 'Semua' ? 'bg-[#0F172A] text-white shadow-xs' : 'bg-[#F0F7FF] text-[#334155] hover:bg-[#E5ECE7]' }}"
                    >
                        <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                        <span>Semua Berkas</span>
                    </button>
                    @foreach($kategoriList as $kat)
                        <button 
                            wire:click="filterKategori('{{ $kat->slug }}')" 
                            class="px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-bold uppercase tracking-wider transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer shrink-0 {{ $kategoriDipilih === $kat->slug ? 'bg-[#0F172A] text-white shadow-xs' : 'bg-[#F0F7FF] text-[#334155] hover:bg-[#E5ECE7]' }}"
                        >
                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                            <span>{{ $kat->nama_kategori }}</span>
                            @if($kat->unduhan_count > 0)
                                <span class="text-[9.5px] px-1.5 py-0.2 rounded-full font-bold {{ $kategoriDipilih === $kat->slug ? 'bg-white/20 text-white' : 'bg-black/5 text-[#64748B]' }}">
                                    {{ $kat->unduhan_count }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>

                {{-- Live Search & Sorter Box --}}
                <div class="flex items-center gap-2">
                    {{-- Search Input --}}
                    <div class="relative flex-1 md:w-72">
                        <input 
                            type="text" 
                            wire:model.live.debounce.300ms="cari" 
                            placeholder="Cari nama berkas..." 
                            class="w-full bg-[#F0F7FF] border border-zinc-200 rounded-xl px-3.5 py-2 pl-9 text-xs font-medium text-[#0F172A] placeholder:text-zinc-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0F172A]/10 focus:border-[#0F172A] transition-all shadow-xs"
                        />
                        <i data-lucide="search" class="w-3.5 h-3.5 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        @if(!empty($cari))
                            <button wire:click="$set('cari', '')" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-600">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                        @endif
                    </div>

                    {{-- Sort Selector --}}
                    <div class="flex items-center bg-[#F0F7FF] p-0.5 rounded-xl border border-zinc-200 shrink-0">
                        <button 
                            wire:click="setUrutkan('terbaru')" 
                            title="Urutkan Terbaru"
                            class="px-2.5 py-1.5 rounded-lg text-[10.5px] font-bold uppercase transition-all flex items-center gap-1 cursor-pointer {{ $urutkan === 'terbaru' ? 'bg-white text-[#0F172A] shadow-xs' : 'text-zinc-500 hover:text-zinc-800' }}"
                        >
                            <i data-lucide="clock" class="w-3 h-3"></i>
                            <span class="hidden sm:inline">Terbaru</span>
                        </button>
                        <button 
                            wire:click="setUrutkan('terpopuler')" 
                            title="Urutkan Terpopuler"
                            class="px-2.5 py-1.5 rounded-lg text-[10.5px] font-bold uppercase transition-all flex items-center gap-1 cursor-pointer {{ $urutkan === 'terpopuler' ? 'bg-white text-[#0F172A] shadow-xs' : 'text-zinc-500 hover:text-zinc-800' }}"
                        >
                            <i data-lucide="flame" class="w-3 h-3"></i>
                            <span class="hidden sm:inline">Populer</span>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- 3. CONTENT LIST SECTION --}}
    <section class="py-8 sm:py-10 min-h-[50vh] relative">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            
            {{-- Search & Result Indicator --}}
            <div class="flex items-center justify-between gap-4 mb-5">
                <div class="text-[11.5px] sm:text-xs font-semibold text-[#64748B]">
                    Menampilkan <strong class="text-[#0F172A]">{{ $dokumenList->total() }}</strong> berkas
                    @if($kategoriDipilih !== 'Semua')
                        pada kategori <span class="text-[#0F172A] font-bold uppercase">{{ $kategoriDipilih }}</span>
                    @endif
                    @if(!empty($cari))
                        dengan kata kunci "<span class="text-[#0F172A] font-bold">{{ $cari }}</span>"
                    @endif
                </div>
                <div class="text-[11px] font-semibold text-zinc-400 hidden sm:flex items-center gap-1.5">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-[#0F172A]"></i>
                    <span>Semua berkas terverifikasi resmi</span>
                </div>
            </div>

            {{-- Iklan unduhan: di atas grid berkas. --}}
            <x-ui.ad-slot placement="unduhan.top" class="mb-5" />

            {{-- Document Cards Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 sm:gap-4">
                @forelse($dokumenList as $doc)
                    @php
                        $ext = strtoupper($doc->ekstensi_berkas ?: 'PDF');
                        
                        // Badge color styling based on extension
                        $badgeBg = 'bg-rose-50 text-rose-700 border-rose-200';
                        $extIcon = 'file-text';
                        
                        if (in_array($ext, ['DOC', 'DOCX'])) {
                            $badgeBg = 'bg-blue-50 text-blue-700 border-blue-200';
                            $extIcon = 'file-text';
                        } elseif (in_array($ext, ['XLS', 'XLSX', 'CSV'])) {
                            $badgeBg = 'bg-blue-50 text-blue-700 border-blue-200';
                            $extIcon = 'sheet';
                        } elseif (in_array($ext, ['ZIP', 'RAR', '7Z'])) {
                            $badgeBg = 'bg-amber-50 text-amber-700 border-amber-200';
                            $extIcon = 'archive';
                        } elseif (in_array($ext, ['PPT', 'PPTX'])) {
                            $badgeBg = 'bg-orange-50 text-orange-700 border-orange-200';
                            $extIcon = 'presentation';
                        }
                    @endphp
                    
                    <div class="bg-white rounded-2xl border border-zinc-200/90 hover:border-[#0F172A]/40 p-4 sm:p-5 shadow-xs hover:shadow-md transition-all flex flex-col justify-between space-y-3.5">
                        
                        <div class="flex items-start gap-3.5">
                            {{-- Extension Badge Icon --}}
                            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl border {{ $badgeBg }} flex flex-col items-center justify-center shrink-0 shadow-xs">
                                <span class="text-[11px] sm:text-[11.5px] font-black uppercase tracking-wider">{{ $ext }}</span>
                            </div>

                            <div class="space-y-1 text-left min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded bg-[#F0F7FF] text-[#334155] text-[9.5px] font-bold uppercase tracking-wider">
                                        {{ $doc->kategori->nama_kategori ?? 'Dokumen' }}
                                    </span>
                                    <span class="text-[10px] text-zinc-400 font-medium">
                                        {{ \Carbon\Carbon::parse($doc->dibuat_pada ?? $doc->created_at)->translatedFormat('d M Y') }}
                                    </span>
                                </div>
                                <h3 class="text-xs sm:text-[13.5px] font-bold text-[#0F172A] leading-snug line-clamp-2">
                                    {{ $doc->judul_dokumen }}
                                </h3>
                            </div>
                        </div>

                        {{-- Card Footer & Download CTA --}}
                        <div class="pt-3 border-t border-zinc-100 flex items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-2 text-[10.5px] sm:text-[11px] font-semibold text-zinc-400">
                                <span>{{ $doc->ukuran_berkas ?? '1.0 MB' }}</span>
                                <span>&bull;</span>
                                <span class="flex items-center gap-1">
                                    <i data-lucide="download" class="w-3 h-3 text-zinc-400"></i>
                                    {{ number_format($doc->jumlah_unduhan ?? 0) }}x
                                </span>
                            </div>

                            <button 
                                wire:click="unduhBerkas('{{ $doc->id }}')" 
                                wire:loading.attr="disabled"
                                class="px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-xl bg-[#0F172A] hover:bg-[#143d34] active:scale-95 text-white font-bold text-[11px] flex items-center gap-1.5 transition-all cursor-pointer shadow-xs disabled:opacity-50 shrink-0"
                            >
                                <span wire:loading.remove wire:target="unduhBerkas('{{ $doc->id }}')" class="flex items-center gap-1.5">
                                    <i data-lucide="arrow-down-to-line" class="w-3.5 h-3.5"></i>
                                    <span>Unduh</span>
                                </span>
                                <span wire:loading wire:target="unduhBerkas('{{ $doc->id }}')" class="flex items-center gap-1.5">
                                    <svg class="animate-spin w-3.5 h-3.5 text-[#2563EB]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    <span>Mengunduh...</span>
                                </span>
                            </button>
                        </div>
                    </div>

                    {{-- Iklan dalam daftar berkas: ritme 6 kartu, maksimum 2 blok; halaman pendek tetap dapat satu celah. --}}
                    @if (\App\Support\IklanSisip::celahInFeed($loop->iteration, $dokumenList->count(), 6))
                        <x-ui.ad-slot placement="unduhan.in-list" varian="in-feed" class="md:col-span-2" />
                    @endif
                @empty
                    <div class="col-span-full py-14 sm:py-16 text-center bg-white rounded-2xl border border-dashed border-zinc-300 text-zinc-400 px-4">
                        <div class="w-12 h-12 rounded-2xl bg-zinc-100 flex items-center justify-center mx-auto mb-3 text-zinc-400">
                            <i data-lucide="folder-x" class="w-6 h-6"></i>
                        </div>
                        <p class="text-sm font-bold text-zinc-700">Belum ada berkas yang ditemukan</p>
                        <p class="text-xs text-zinc-400 mt-1">Silakan pilih kategori lain atau gunakan kata kunci pencarian yang berbeda.</p>
                    </div>
                @endforelse
            </div>

            {{-- 4. PAGINATION --}}
            <div class="mt-10 sm:mt-12 flex justify-center">
                {{ $dokumenList->links() }}
            </div>
        </div>
    </section>
</div>
