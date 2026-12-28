<div class="min-h-screen bg-[#FAFAF8] text-[#0F172A]">
    
    {{-- 1. HERO HEADER SECTION --}}
    <section class="relative pt-12 pb-14 overflow-hidden border-b border-zinc-200/60 bg-white">
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[700px] h-[280px] pointer-events-none hero-grid opacity-60 [mask-image:radial-gradient(ellipse_60%_50%_at_50%_50%,#000_60%,transparent_100%)]"></div>

        <div class="max-w-6xl mx-auto px-6 relative z-10 text-center flex flex-col items-center space-y-4">
            <div class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-white border border-[#E5E9E6] shadow-xs text-[10.5px] font-bold tracking-[0.14em] text-[#0F172A] uppercase">
                <i data-lucide="message-square" class="w-3.5 h-3.5 text-[#0F172A]"></i>
                <span>LAYANAN ASPIRASI &amp; INFORMASI</span>
            </div>
            
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-[-0.03em] leading-tight text-[#0F172A]">
                Pusat Bantuan &amp; <span class="relative inline-block text-[#0F172A]">
                    <span>Hubungi Kami</span>
                    <span class="absolute -bottom-1 left-0 w-full h-[4px] bg-[#2563EB] rounded-full"></span>
                </span>
            </h1>
            
            <p class="text-xs sm:text-sm text-[#475569] font-normal max-w-xl mx-auto leading-relaxed">
                Sampaikan pertanyaan, permohonan informasi publik, usulan kemitraan, atau saran pengembangan portal kepada tim kami.
            </p>
        </div>
    </section>

    {{-- Iklan kontak: di bawah hero, sebelum blok informasi & form. --}}
    <x-ui.ad-slot placement="kontak.top" class="mx-auto max-w-6xl px-6 pt-6" />

    {{-- 2. MAIN CONTENT SECTION --}}
    <section class="py-14 relative">
        <div class="max-w-6xl mx-auto px-6">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                
                {{-- LEFT COLUMN: CONTACT INFO & SOCIAL CARDS --}}
                <div class="lg:col-span-5 space-y-6">
                    <div>
                        <span class="text-[10.5px] font-bold uppercase tracking-widest text-[#64748B] block mb-1">Sekretariat Resmi</span>
                        <h2 class="text-xl sm:text-2xl font-bold text-[#0F172A] tracking-tight">Saluran Informasi Terpadu</h2>
                        <p class="text-xs text-[#64748B] mt-1.5 leading-relaxed font-normal">
                            Layanan terbuka untuk seluruh masyarakat, instansi kemitraan, serta pemangku kepentingan.
                        </p>
                    </div>

                    {{-- Info Cards --}}
                    <div class="space-y-3.5">
                        <div class="bg-white rounded-2xl border border-zinc-200 p-5 shadow-xs flex items-start gap-4">
                            <div class="w-11 h-11 rounded-xl bg-[#EFF6FF] text-[#0F172A] flex items-center justify-center shrink-0 border border-[#DBEAFE]">
                                <i data-lucide="map-pin" class="w-5 h-5 text-[#0F172A]"></i>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-widest text-zinc-400 block mb-0.5">Alamat Kantor</span>
                                <p class="text-xs sm:text-sm font-semibold text-[#0F172A] leading-relaxed">{{ $alamat }}</p>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-zinc-200 p-5 shadow-xs flex items-start gap-4">
                            <div class="w-11 h-11 rounded-xl bg-[#EFF6FF] text-[#0F172A] flex items-center justify-center shrink-0 border border-[#DBEAFE]">
                                <i data-lucide="phone-call" class="w-5 h-5 text-[#0F172A]"></i>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-widest text-zinc-400 block mb-0.5">Telepon / WhatsApp</span>
                                <p class="text-xs sm:text-sm font-semibold text-[#0F172A] leading-relaxed">{{ $telepon }}</p>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-zinc-200 p-5 shadow-xs flex items-start gap-4">
                            <div class="w-11 h-11 rounded-xl bg-[#EFF6FF] text-[#0F172A] flex items-center justify-center shrink-0 border border-[#DBEAFE]">
                                <i data-lucide="mail" class="w-5 h-5 text-[#0F172A]"></i>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-widest text-zinc-400 block mb-0.5">Email Resmi</span>
                                <p class="text-xs sm:text-sm font-semibold text-[#0F172A] leading-relaxed">{{ $email }}</p>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-zinc-200 p-5 shadow-xs flex items-start gap-4">
                            <div class="w-11 h-11 rounded-xl bg-[#EFF6FF] text-[#0F172A] flex items-center justify-center shrink-0 border border-[#DBEAFE]">
                                <i data-lucide="clock" class="w-5 h-5 text-[#0F172A]"></i>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-widest text-zinc-400 block mb-0.5">Jam Pelayanan</span>
                                <p class="text-xs sm:text-sm font-semibold text-[#0F172A] leading-relaxed">{{ $jamKerja }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- Social Links Card --}}
                    <div class="bg-[#1E3A8A] rounded-2xl p-6 text-white shadow-md space-y-3">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-[#2563EB] block">Kanal Media Sosial</span>
                        <h3 class="text-sm font-bold text-white">Ikuti Perkembangan Terkini</h3>
                        <div class="flex items-center gap-2.5 flex-wrap pt-1">
                            @if(!empty($instagram))
                                <a href="{{ $instagram }}" target="_blank" rel="noopener" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold transition-all inline-flex items-center gap-2 border border-white/10">
                                    <i data-lucide="instagram" class="w-4 h-4 text-[#2563EB]"></i>
                                    <span>Instagram</span>
                                </a>
                            @endif
                            @if(!empty($youtube))
                                <a href="{{ $youtube }}" target="_blank" rel="noopener" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold transition-all inline-flex items-center gap-2 border border-white/10">
                                    <i data-lucide="youtube" class="w-4 h-4 text-red-400"></i>
                                    <span>YouTube</span>
                                </a>
                            @endif
                            @if(!empty($facebook))
                                <a href="{{ $facebook }}" target="_blank" rel="noopener" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold transition-all inline-flex items-center gap-2 border border-white/10">
                                    <i data-lucide="facebook" class="w-4 h-4 text-blue-400"></i>
                                    <span>Facebook</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- RIGHT COLUMN: CONTACT FORM --}}
                <div class="lg:col-span-7 bg-white rounded-3xl border border-zinc-200 p-6 sm:p-10 shadow-xs">
                    <div class="mb-6">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-[#64748B] block mb-1">Formulir Pesan</span>
                        <h2 class="text-xl sm:text-2xl font-bold text-[#0F172A]">Kirimkan Aspirasi / Pesan</h2>
                        <p class="text-xs text-[#64748B] mt-1 font-normal">
                            Silakan lengkapi formulir di bawah ini. Tim kami akan segera menanggapi melalui email yang Anda daftarkan.
                        </p>
                    </div>

                    @if (session()->has('sukses'))
                        <div class="mb-6 p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-800 text-xs font-bold flex items-center gap-2.5">
                            <i data-lucide="check-circle" class="w-5 h-5 text-blue-600 shrink-0"></i>
                            <span>{{ session('sukses') }}</span>
                        </div>
                    @endif

                    <form wire:submit="kirimPesan" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-[#0F172A] mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                                <input 
                                    type="text" 
                                    wire:model="nama" 
                                    placeholder="Nama Anda"
                                    class="w-full px-4 py-2.5 rounded-xl border border-zinc-200 text-xs font-medium text-[#0F172A] bg-[#F0F7FF] focus:bg-white focus:outline-none focus:border-[#0F172A] focus:ring-2 focus:ring-[#0F172A]/10 transition-all"
                                >
                                @error('nama') <span class="text-[11px] text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[#0F172A] mb-1.5">Alamat Email <span class="text-rose-500">*</span></label>
                                <input 
                                    type="email" 
                                    wire:model="emailUser" 
                                    placeholder="email@domain.com"
                                    class="w-full px-4 py-2.5 rounded-xl border border-zinc-200 text-xs font-medium text-[#0F172A] bg-[#F0F7FF] focus:bg-white focus:outline-none focus:border-[#0F172A] focus:ring-2 focus:ring-[#0F172A]/10 transition-all"
                                >
                                @error('emailUser') <span class="text-[11px] text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-[#0F172A] mb-1.5">Nomor Telepon / WA</label>
                                <input 
                                    type="text" 
                                    wire:model="teleponUser" 
                                    placeholder="081234567890"
                                    class="w-full px-4 py-2.5 rounded-xl border border-zinc-200 text-xs font-medium text-[#0F172A] bg-[#F0F7FF] focus:bg-white focus:outline-none focus:border-[#0F172A] focus:ring-2 focus:ring-[#0F172A]/10 transition-all"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[#0F172A] mb-1.5">Kategori Subjek <span class="text-rose-500">*</span></label>
                                <select 
                                    wire:model="kategori" 
                                    class="w-full px-4 py-2.5 rounded-xl border border-zinc-200 text-xs font-medium text-[#0F172A] bg-[#F0F7FF] focus:bg-white focus:outline-none focus:border-[#0F172A] focus:ring-2 focus:ring-[#0F172A]/10 transition-all cursor-pointer"
                                >
                                    <option value="Aspirasi">Aspirasi / Masukan</option>
                                    <option value="Informasi">Permohonan Informasi</option>
                                    <option value="Kemitraan">Kerjasama & Kemitraan</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#0F172A] mb-1.5">Judul Pesan <span class="text-rose-500">*</span></label>
                            <input 
                                type="text" 
                                wire:model="subjek" 
                                placeholder="Tuliskan subjek pesan secara ringkas"
                                class="w-full px-4 py-2.5 rounded-xl border border-zinc-200 text-xs font-medium text-[#0F172A] bg-[#F0F7FF] focus:bg-white focus:outline-none focus:border-[#0F172A] focus:ring-2 focus:ring-[#0F172A]/10 transition-all"
                            >
                            @error('subjek') <span class="text-[11px] text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#0F172A] mb-1.5">Isi Pesan / Aspirasi <span class="text-rose-500">*</span></label>
                            <textarea 
                                wire:model="pesan" 
                                rows="5" 
                                placeholder="Tuliskan detail pertanyaan, saran, atau permohonan Anda..."
                                class="w-full px-4 py-2.5 rounded-xl border border-zinc-200 text-xs font-medium text-[#0F172A] bg-[#F0F7FF] focus:bg-white focus:outline-none focus:border-[#0F172A] focus:ring-2 focus:ring-[#0F172A]/10 transition-all"
                            ></textarea>
                            @error('pesan') <span class="text-[11px] text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="pt-2">
                            <button 
                                type="submit" 
                                class="w-full py-3 px-6 rounded-xl bg-[#0F172A] hover:bg-[#143d34] text-white font-bold text-xs uppercase tracking-wider transition-all active:scale-95 cursor-pointer shadow-sm flex items-center justify-center gap-2"
                            >
                                <i data-lucide="send" class="w-4 h-4"></i>
                                <span>Kirimkan Pesan Sekarang</span>
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </section>

</div>
