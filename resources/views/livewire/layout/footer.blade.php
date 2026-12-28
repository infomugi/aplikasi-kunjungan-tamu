<footer id="footer" class="bg-[#0B1120] text-zinc-400 pt-16 pb-12 border-t border-[#1E293B]">
    <div class="max-w-6xl mx-auto px-6">
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 pb-12 border-b border-white/10">
            
            <!-- Col 1: Brand Info (4 cols) -->
            <div class="lg:col-span-4 space-y-4 text-left">
                <a href="{{ route('beranda') }}" wire:navigate class="flex items-center gap-2 group">
                    @if(!empty($logoUrl))
                        <img src="{{ $logoUrl }}" class="w-7 h-7 object-contain rounded-lg shadow-xs" alt="{{ $namaSitus }}">
                    @elseif(!empty($faviconUrl))
                        <img src="{{ $faviconUrl }}" class="w-7 h-7 object-contain rounded-lg shadow-xs" alt="{{ $namaSitus }}">
                    @else
                        <div class="w-7 h-7 rounded-lg bg-[#1E3A8A] flex items-center justify-center text-white">
                            <svg class="w-4 h-4 text-[#2563EB]" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 4a3.5 3.5 0 0 1 3.5 3.5v1h1a3.5 3.5 0 0 1 0 7h-1v1a3.5 3.5 0 0 1-7 0v-1h-1a3.5 3.5 0 0 1 0-7h1v-1A3.5 3.5 0 0 1 12 4z"/>
                            </svg>
                        </div>
                    @endif
                    <span class="text-lg font-bold text-white tracking-tight">{{ $namaSitus }}</span>
                </a>

                <p class="text-xs text-zinc-400 leading-relaxed max-w-sm">
                    {{ $deskripsiSitus }}
                </p>

                <div class="space-y-2 text-xs pt-2">
                    @if(!empty($emailKantor))
                    <div class="flex items-center gap-2 text-zinc-300">
                        <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>{{ $emailKantor }}</span>
                    </div>
                    @endif
                    @if(!empty($teleponKantor))
                    <div class="flex items-center gap-2 text-zinc-300">
                        <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        <span>{{ $teleponKantor }}</span>
                    </div>
                    @endif
                    @if(!empty($alamatKantor))
                    <div class="flex items-start gap-2 text-zinc-300 pt-1">
                        <svg class="w-3.5 h-3.5 text-zinc-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span class="leading-tight">{{ $alamatKantor }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Col 2: Modul Konten (3 cols) -->
            <div class="lg:col-span-3 space-y-3 text-left">
                <h5 class="text-xs font-bold uppercase tracking-wider text-white">Modul Konten</h5>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ route('berita') }}" wire:navigate class="hover:text-white transition-colors">Warta &amp; Publikasi</a></li>
                    <li><a href="{{ route('galeri') }}" wire:navigate class="hover:text-white transition-colors">Galeri Dokumentasi</a></li>
                    <li><a href="{{ route('unduhan') }}" wire:navigate class="hover:text-white transition-colors">Pusat Berkas &amp; Dokumen</a></li>
                    <li><a href="{{ route('kontak') }}" wire:navigate class="hover:text-white transition-colors">Layanan &amp; Kontak</a></li>
                </ul>
            </div>

            <!-- Col 3: Panel Sistem (3 cols) -->
            <div class="lg:col-span-3 space-y-3 text-left">
                <h5 class="text-xs font-bold uppercase tracking-wider text-white">Panel Sistem</h5>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ route('admin.dashboard') }}" wire:navigate class="hover:text-white transition-colors">Dashboard Utama</a></li>
                    <li><a href="{{ route('admin.berita') }}" wire:navigate class="hover:text-white transition-colors">Kelola Berita</a></li>
                    <li><a href="{{ route('admin.pengguna') }}" wire:navigate class="hover:text-white transition-colors">Manajemen Pengguna</a></li>
                    <li><a href="{{ route('admin.peran') }}" wire:navigate class="hover:text-white transition-colors">Peran &amp; Hak Akses</a></li>
                    <li><a href="{{ route('admin.menu') }}" wire:navigate class="hover:text-white transition-colors">Pengaturan Menu</a></li>
                </ul>
            </div>

            <!-- Col 4: Tautan Cepat (2 cols) -->
            <div class="lg:col-span-2 space-y-3 text-left">
                <h5 class="text-xs font-bold uppercase tracking-wider text-white">Akses Cepat</h5>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ route('login') }}" class="hover:text-white transition-colors">Masuk CMS</a></li>
                    <li>
                        <a href="{{ route('admin.dashboard') }}" wire:navigate class="hover:text-white transition-colors flex items-center gap-1.5">
                            <span>CMS Panel</span>
                            <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span>
                        </a>
                    </li>
                    <li><a href="{{ route('beranda') }}" wire:navigate class="hover:text-white transition-colors">Beranda Publik</a></li>
                </ul>
            </div>

        </div>

        <!-- Bottom Row -->
        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
            <p class="text-zinc-500">
                &copy; {{ date('Y') }} Starterkit CMS &bull; Laravel 11 &amp; Livewire 3 Starterkit. Seluruh hak cipta dilindungi.
            </p>

            <!-- Social Links -->
            <div class="flex items-center gap-4 text-zinc-400">
                @if(!empty($instagram))
                <a href="{{ $instagram }}" target="_blank" rel="noopener noreferrer" class="hover:text-white transition-colors" title="Instagram">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                </a>
                @endif
                @if(!empty($facebook))
                <a href="{{ $facebook }}" target="_blank" rel="noopener noreferrer" class="hover:text-white transition-colors" title="Facebook">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                </a>
                @endif
                @if(!empty($youtube))
                <a href="{{ $youtube }}" target="_blank" rel="noopener noreferrer" class="hover:text-white transition-colors" title="YouTube">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                </a>
                @endif
            </div>
        </div>

    </div>
</footer>
