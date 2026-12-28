<footer class="mt-8 sm:mt-12 bg-forest-dark text-emerald-50 border-t-4 border-gold pb-20 md:pb-8">
    <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 pt-8 sm:pt-10">
        <div class="grid grid-cols-2 md:grid-cols-12 gap-6 sm:gap-8 pb-7 border-b border-white/15">
            <div class="col-span-2 md:col-span-4 space-y-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-white/10 border border-gold/40 flex items-center justify-center">
                        <span class="font-serif text-lg font-extrabold text-gold-light">Ji</span>
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="font-serif text-lg font-extrabold tracking-wider text-white">JABAR</span>
                            <span class="px-1.5 py-0.5 rounded bg-gold text-forest-dark text-[9px] font-extrabold">.id</span>
                        </div>
                        <p class="text-[8.5px] font-bold tracking-[0.24em] text-gold-light uppercase">— ISTIMEWA —</p>
                    </div>
                </div>
                <p class="text-xs sm:text-sm text-emerald-100/80 leading-relaxed">
                    Portal berita terdepan, akurat, dan berkarakter untuk masyarakat Jawa Barat. Dari Bandung Raya hingga Cirebon dan Pangandaran.
                </p>
                <div class="flex items-center gap-2">
                    <button onclick="window.portalToast('Mengikuti Instagram @jabaristimewa.id')" class="w-8 h-8 rounded-full bg-white/10 hover:bg-gold hover:text-forest-dark flex items-center justify-center transition" aria-label="Instagram">
                        <svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg>
                    </button>
                    <button onclick="window.portalToast('Mengikuti X / Twitter @jabaristimewa')" class="w-8 h-8 rounded-full bg-white/10 hover:bg-gold hover:text-forest-dark flex items-center justify-center transition" aria-label="Twitter">
                        <svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="currentColor" aria-hidden="true"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3l-4.9-6.4L6.4 22H3.3l7.3-8.3L1.5 2h6.5l4.4 5.9L18.9 2zm-1.1 18.1h1.7L6.9 3.8H5l12.8 16.3z"/></svg>
                    </button>
                    <button onclick="window.portalToast('Membuka YouTube Jabar Istimewa TV')" class="w-8 h-8 rounded-full bg-white/10 hover:bg-gold hover:text-forest-dark flex items-center justify-center transition" aria-label="YouTube">
                        <svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="currentColor" aria-hidden="true"><path d="M23 7.2a3 3 0 0 0-2.1-2.1C19 4.5 12 4.5 12 4.5s-7 0-8.9.6A3 3 0 0 0 1 7.2 31 31 0 0 0 .5 12 31 31 0 0 0 1 16.8a3 3 0 0 0 2.1 2.1c1.9.6 8.9.6 8.9.6s7 0 8.9-.6a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .5-4.8 31 31 0 0 0-.5-4.8zM9.8 15.3V8.7L15.5 12z"/></svg>
                    </button>
                </div>
            </div>

            <div class="col-span-1 md:col-span-3 space-y-2.5">
                <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-gold-light">Jaringan Wilayah</h4>
                <ul class="space-y-1.5 text-xs sm:text-sm text-emerald-100/80">
                    @foreach ($portal['regions'] as $region)
                        <li><button data-region="{{ $region['nama'] }}" class="hover:text-gold-light transition">{{ $region['nama'] }}</button></li>
                    @endforeach
                </ul>
            </div>

            <div class="col-span-1 md:col-span-2 space-y-2.5">
                <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-gold-light">Redaksi</h4>
                <ul class="space-y-1.5 text-xs sm:text-sm text-emerald-100/80">
                    <li><a href="{{ route('lapor') }}" class="hover:text-gold-light transition">Lapor Aduan Warga</a></li>
                    <li><button onclick="window.portalToast('Susunan Redaksi jabaristimewa.id')" class="hover:text-gold-light transition">Tentang Kami</button></li>
                    <li><button onclick="window.portalToast('Pedoman Pemberitaan Media Siber')" class="hover:text-gold-light transition">Pedoman Siber</button></li>
                    <li><button onclick="window.portalToast('Info Kerja Sama & Iklan')" class="hover:text-gold-light transition">Info Iklan</button></li>
                    <li><button onclick="window.portalToast('Kebijakan Privasi & Disclaimer')" class="hover:text-gold-light transition">Disclaimer</button></li>
                </ul>
            </div>

            <div class="col-span-2 md:col-span-3 space-y-2">
                <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-gold-light">Kantor Redaksi</h4>
                <p class="text-xs sm:text-sm text-emerald-100/80 leading-relaxed">{{ $portal['settings']['alamat'] }}</p>
                <p class="text-xs font-semibold text-gold-light">{{ $portal['settings']['email'] }} • {{ $portal['settings']['telepon'] }}</p>
            </div>
        </div>

        {{-- Iklan global footer: sebelum baris copyright, tetap terbaca di dark mode. --}}
        <x-ui.ad-slot placement="global.footer" class="pt-4" />

        <div class="pt-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] sm:text-xs text-emerald-200/75 text-center sm:text-left">
            <p>&copy; {{ now()->year }} <strong class="text-white">jabaristimewa.id</strong> — PT Jabar Istimewa Media Nusantara.</p>
            <p class="flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full bg-gold-light"></span>
                Terverifikasi Dewan Pers
            </p>
        </div>
    </div>
</footer>
