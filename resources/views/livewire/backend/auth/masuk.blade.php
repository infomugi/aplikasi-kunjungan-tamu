@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div class="{{ $hp ? 'min-h-screen w-full flex flex-col lg:flex-row bg-hpanel-bg selection:bg-hpanel-purple selection:text-white relative overflow-x-hidden' : 'min-h-screen w-full flex flex-col lg:flex-row bg-[#0B0F19] selection:bg-[var(--cms-primary)] selection:text-white relative overflow-x-hidden' }}">
    
    @php
        $cmsNamaSitus = \App\Models\Core\PengaturanSitus::ambil('nama_situs', 'Starterkit CMS');
        $cmsTagline = \App\Models\Core\PengaturanSitus::ambil('tagline_situs', 'Modern, Fast, and Scalable Web Portal');
        $cmsDeskripsi = \App\Models\Core\PengaturanSitus::ambil('deskripsi_situs', 'Platform manajemen portal dan konten digital terintegrasi.');
        // FR-FV-2: signed URL storage memuat X-Amz-Credential ke halaman publik,
        // jadi logo/ikon diambil dari rute stream SeoSitus.
        $cmsLogoUrl = \App\Support\SeoSitus::logoUrl();
        $cmsFaviconUrl = \App\Support\SeoSitus::faviconAsetUrl();
        $cmsHeroJudul = \App\Models\Core\PengaturanSitus::ambil('hero_judul', 'Satu fondasi untuk mengelola konten dan ekosistem digital');
        $cmsHeroDeskripsi = \App\Models\Core\PengaturanSitus::ambil('hero_deskripsi', 'Akses panel kontrol terpadu untuk pengelolaan portal informasi publik, analitik, dan administrasi peran.');
        $izinkanRegistrasi = filter_var(\App\Models\Core\PengaturanSitus::ambil('izinkan_registrasi', '0'), FILTER_VALIDATE_BOOLEAN);
    @endphp

    <!-- LEFT PANEL: LUXURY BRANDING & STATS -->
    <div class="{{ $hp ? 'hidden lg:flex lg:w-1/2 bg-white p-12 xl:p-16 flex-col justify-between relative overflow-hidden shrink-0 z-10 border-r border-gray-200' : 'hidden lg:flex lg:w-1/2 auth-hero-panel p-12 xl:p-16 flex-col justify-between relative overflow-hidden shrink-0 z-10 border-r border-white/10' }}">
        
        <!-- Ambient Radial Glows & Grid Pattern -->
        <div class="absolute -top-32 -left-32 w-[520px] h-[520px] {{ $hp ? 'bg-hpanel-purple/5' : 'bg-[var(--cms-accent)]/20' }} rounded-full blur-[120px] pointer-events-none"></div>
        <div class="absolute -bottom-32 -right-32 w-[520px] h-[520px] {{ $hp ? 'bg-hpanel-purple/5' : 'bg-[var(--cms-primary)]/30' }} rounded-full blur-[140px] pointer-events-none"></div>
        @if(!$hp)
        <div class="absolute inset-0 bg-[radial-gradient(rgba(255,255,255,0.08)_1px,transparent_1px)] [background-size:24px_24px] opacity-40 pointer-events-none"></div>
        @endif

        <!-- TOP LOGO BRANDING -->
        <div class="relative z-10">
            <a href="{{ route('beranda') }}" wire:navigate class="inline-flex items-center gap-3.5 group">
                <div class="{{ $hp ? 'w-11 h-11 rounded-xl bg-hpanel-purpleLight p-2.5 border border-hpanel-purple/20 flex items-center justify-center group-hover:border-hpanel-purple/40 transition-colors' : 'w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md p-2.5 border border-white/20 shadow-xl flex items-center justify-center group-hover:scale-105 group-hover:border-white/40 transition-all duration-300' }}">
                    @if(!empty($cmsLogoUrl))
                        <img src="{{ $cmsLogoUrl }}" class="w-full h-full object-contain filter drop-shadow" alt="{{ $cmsNamaSitus }}">
                    @elseif(!empty($cmsFaviconUrl))
                        <img src="{{ $cmsFaviconUrl }}" class="w-full h-full object-contain" alt="{{ $cmsNamaSitus }}">
                    @else
                        <div class="{{ $hp ? 'w-full h-full rounded-lg bg-hpanel-purple text-white font-semibold text-lg flex items-center justify-center' : 'w-full h-full rounded-xl bg-gradient-to-tr from-[var(--cms-primary)] to-[var(--cms-accent)] text-white font-extrabold text-xl flex items-center justify-center shadow-inner' }}">
                            {{ strtoupper(substr($cmsNamaSitus, 0, 1)) }}
                        </div>
                    @endif
                </div>
                <div>
                    <span class="{{ $hp ? 'font-semibold text-[15px] tracking-tight text-hpanel-text block leading-tight' : 'font-extrabold text-xl tracking-tight text-white uppercase block leading-tight group-hover:text-white/95 transition-colors' }}">{{ $cmsNamaSitus }}</span>
                    <span class="{{ $hp ? 'text-[11.5px] text-gray-500 font-medium tracking-wide block mt-0.5' : 'text-xs text-white/70 font-medium tracking-wide block mt-0.5' }}">{{ $cmsTagline }}</span>
                </div>
            </a>
        </div>

        <!-- HERO CONTENT -->
        <div class="relative z-10 my-auto py-10 max-w-xl">
            <!-- Badge Status -->
            <div class="{{ $hp ? 'inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-hpanel-purpleLight border border-hpanel-purple/20 text-hpanel-purple text-[11.5px] font-medium mb-6' : 'inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/15 backdrop-blur-md text-white/90 text-xs font-medium mb-6' }}">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $hp ? 'bg-hpanel-green' : 'bg-emerald-400' }} opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 {{ $hp ? 'bg-hpanel-green' : 'bg-emerald-500' }}"></span>
                </span>
                <span>Layanan Kunjungan Tamu</span>
            </div>

            <h1 class="{{ $hp ? 'text-2xl xl:text-4xl font-semibold text-hpanel-text tracking-tight leading-[1.2] mb-4' : 'text-3xl xl:text-5xl font-extrabold text-white tracking-tight leading-[1.15] mb-5' }}">
                {{ $cmsHeroJudul }}
            </h1>
            <p class="{{ $hp ? 'text-[13px] xl:text-sm text-gray-500 leading-relaxed font-normal mb-8 max-w-lg' : 'text-sm xl:text-base text-white/75 leading-relaxed font-normal mb-10 max-w-lg' }}">
                {{ $cmsHeroDeskripsi }}
            </p>

            <!-- Feature Pills Card -->
            <div class="{{ $hp ? 'grid grid-cols-3 gap-3 pt-4 border-t border-gray-100' : 'grid grid-cols-3 gap-3.5 pt-4 border-t border-white/10' }}">
                <div class="{{ $hp ? 'p-3.5 rounded-xl bg-gray-50 border border-gray-100 hover:bg-gray-100/70 transition-colors' : 'p-3.5 rounded-xl bg-white/[0.05] border border-white/10 backdrop-blur-sm hover:bg-white/[0.08] transition-colors' }}">
                    <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-hpanel-purple mb-2' : 'w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center text-white mb-2' }}">
                        <i data-lucide="list-checks" class="w-4 h-4"></i>
                    </div>
                    <div class="{{ $hp ? 'text-hpanel-text font-medium text-[12px]' : 'text-white font-semibold text-xs' }}">Disposisi</div>
                    <div class="{{ $hp ? 'text-gray-400 text-[11px] mt-0.5' : 'text-white/60 text-[11px] mt-0.5' }}">Dari berkas sampai laporan</div>
                </div>
                <div class="{{ $hp ? 'p-3.5 rounded-xl bg-gray-50 border border-gray-100 hover:bg-gray-100/70 transition-colors' : 'p-3.5 rounded-xl bg-white/[0.05] border border-white/10 backdrop-blur-sm hover:bg-white/[0.08] transition-colors' }}">
                    <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-hpanel-purple mb-2' : 'w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center text-white mb-2' }}">
                        <i data-lucide="calendar-days" class="w-4 h-4"></i>
                    </div>
                    <div class="{{ $hp ? 'text-hpanel-text font-medium text-[12px]' : 'text-white font-semibold text-xs' }}">Jadwal ruang</div>
                    <div class="{{ $hp ? 'text-gray-400 text-[11px] mt-0.5' : 'text-white/60 text-[11px] mt-0.5' }}">Tanpa bentrok waktu</div>
                </div>
                <div class="{{ $hp ? 'p-3.5 rounded-xl bg-gray-50 border border-gray-100 hover:bg-gray-100/70 transition-colors' : 'p-3.5 rounded-xl bg-white/[0.05] border border-white/10 backdrop-blur-sm hover:bg-white/[0.08] transition-colors' }}">
                    <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-hpanel-purple mb-2' : 'w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center text-white mb-2' }}">
                        <i data-lucide="history" class="w-4 h-4"></i>
                    </div>
                    <div class="{{ $hp ? 'text-hpanel-text font-medium text-[12px]' : 'text-white font-semibold text-xs' }}">Riwayat</div>
                    <div class="{{ $hp ? 'text-gray-400 text-[11px] mt-0.5' : 'text-white/60 text-[11px] mt-0.5' }}">Setiap keputusan tercatat</div>
                </div>
            </div>
        </div>

        <!-- FOOTER BRANDING NOTE -->
        <div class="{{ $hp ? 'relative z-10 flex items-center justify-between text-[11.5px] text-gray-400 border-t border-gray-100 pt-5' : 'relative z-10 flex items-center justify-between text-xs text-white/50 border-t border-white/10 pt-5' }}">
            <div>&copy; {{ date('Y') }} {{ $cmsNamaSitus }}. Hak Cipta Dilindungi.</div>
            <div class="flex items-center gap-4">
                <a href="{{ route('beranda') }}" wire:navigate class="{{ $hp ? 'hover:text-hpanel-purple transition-colors' : 'hover:text-white transition-colors' }}">Beranda</a>
                <span>•</span>
                <span class="{{ $hp ? 'text-hpanel-green flex items-center gap-1.5 font-medium' : 'text-emerald-400 flex items-center gap-1.5 font-medium' }}">
                    <span class="{{ $hp ? 'w-1.5 h-1.5 rounded-full bg-hpanel-green' : 'w-1.5 h-1.5 rounded-full bg-emerald-400' }}"></span> Sistem Online
                </span>
            </div>
        </div>

    </div>

    <!-- RIGHT PANEL: ENTERPRISE CARD AUTH FORM -->
    <div class="{{ $hp ? 'flex-1 bg-hpanel-bg flex flex-col justify-between items-center px-6 py-10 sm:px-12 lg:px-16 min-h-screen relative z-10 overflow-y-auto' : 'flex-1 bg-slate-50 flex flex-col justify-between items-center px-6 py-10 sm:px-12 lg:px-16 min-h-screen relative z-10 overflow-y-auto' }}">
        
        <!-- Subtle Top Pattern for Right Panel -->
        @if(!$hp)
        <div class="absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-slate-200/40 to-transparent pointer-events-none"></div>
        @endif

        <!-- Main Form Container Card -->
        <div class="w-full max-w-md my-auto py-4 relative z-10">
            
            <!-- Mobile Brand Header -->
            <div class="lg:hidden flex flex-col items-center text-center mb-8">
                <a href="{{ route('beranda') }}" wire:navigate class="{{ $hp ? 'w-14 h-14 rounded-xl bg-white flex items-center justify-center p-3 border border-gray-200 mb-3 group hover:border-hpanel-purple/40 transition-colors' : 'w-14 h-14 rounded-2xl bg-white shadow-xl flex items-center justify-center p-3 border border-slate-200/80 mb-3 group hover:scale-105 transition-all' }}">
                    @if(!empty($cmsLogoUrl))
                        <img src="{{ $cmsLogoUrl }}" class="w-full h-full object-contain" alt="{{ $cmsNamaSitus }}">
                    @elseif(!empty($cmsFaviconUrl))
                        <img src="{{ $cmsFaviconUrl }}" class="w-full h-full object-contain" alt="{{ $cmsNamaSitus }}">
                    @else
                        <div class="{{ $hp ? 'w-full h-full rounded-lg bg-hpanel-purple text-white font-semibold text-lg flex items-center justify-center' : 'w-full h-full rounded-xl bg-[var(--cms-primary)] text-white font-bold text-lg flex items-center justify-center' }}">
                            {{ strtoupper(substr($cmsNamaSitus, 0, 1)) }}
                        </div>
                    @endif
                </a>
                <h2 class="{{ $hp ? 'font-semibold text-hpanel-text text-lg tracking-tight' : 'font-bold text-slate-900 text-lg tracking-tight uppercase' }}">{{ $cmsNamaSitus }}</h2>
                <p class="{{ $hp ? 'text-[12px] text-gray-500 mt-0.5' : 'text-xs text-slate-500 mt-0.5' }}">{{ $cmsTagline }}</p>
            </div>

            <!-- Header Card Box -->
            <div class="{{ $hp ? 'bg-white rounded-2xl p-7 sm:p-8 border border-gray-200/90 shadow-[0_1px_3px_rgba(0,0,0,0.02)] relative' : 'bg-white rounded-3xl p-8 sm:p-10 shadow-[0_10px_35px_-5px_rgba(15,23,42,0.06),0_0_1px_1px_rgba(15,23,42,0.04)] border border-slate-100 relative' }}">
                
                <div class="mb-7">
                    <span class="{{ $hp ? 'inline-block text-[10.5px] font-semibold tracking-wide uppercase text-hpanel-purple bg-hpanel-purpleLight border border-hpanel-purple/20 px-2 py-0.5 rounded-md mb-2.5' : 'inline-block text-[11px] font-bold tracking-wider uppercase text-[var(--cms-primary)] bg-[var(--cms-light)] border border-[var(--cms-border-light)] px-2.5 py-1 rounded-md mb-2.5' }}">
                        Autentikasi Aman
                    </span>
                    <h2 class="{{ $hp ? 'text-xl sm:text-2xl font-semibold text-hpanel-text tracking-tight' : 'text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight' }}">Selamat Datang</h2>
                    <p class="{{ $hp ? 'text-[12.5px] text-gray-500 mt-1' : 'text-xs sm:text-sm text-slate-500 mt-1' }}">Silakan masukkan email dan kata sandi Anda untuk mengakses panel.</p>
                </div>

                <!-- Error Notification -->
                @if ($errors->any() || session()->has('error'))
                    <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-hpanel-red/20 text-[12.5px] font-normal mb-6 flex items-start gap-2.5' : 'p-4 rounded-2xl bg-rose-50/90 border border-rose-200/80 text-rose-800 text-xs font-medium mb-6 flex items-start gap-3 animate-in fade-in duration-200' }}">
                        <div class="{{ $hp ? 'w-5 h-5 rounded-full bg-hpanel-red/10 flex items-center justify-center shrink-0 mt-0.5 text-hpanel-red' : 'w-5 h-5 rounded-full bg-rose-100 flex items-center justify-center shrink-0 mt-0.5 text-rose-600' }}">
                            <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                        </div>
                        <div class="{{ $hp ? 'flex-1 text-hpanel-text' : 'flex-1' }}">
                            @if(session()->has('error'))
                                <span>{{ session('error') }}</span>
                            @else
                                <ul class="list-disc list-inside space-y-0.5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Success Notification -->
                @if (session()->has('status') || session()->has('success'))
                    <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-hpanel-green/20 text-[12.5px] font-normal mb-6 flex items-center gap-2.5' : 'p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200/80 text-emerald-800 text-xs font-medium mb-6 flex items-center gap-3 animate-in fade-in duration-200' }}">
                        <div class="{{ $hp ? 'w-5 h-5 rounded-full bg-hpanel-green/10 flex items-center justify-center shrink-0 text-hpanel-green' : 'w-5 h-5 rounded-full bg-emerald-100 flex items-center justify-center shrink-0 text-emerald-600' }}">
                            <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                        </div>
                        <span class="{{ $hp ? 'text-hpanel-text' : '' }}">{{ session('status') ?? session('success') }}</span>
                    </div>
                @endif

                <!-- Form -->
                <form action="{{ route('admin.masuk.post') }}" method="POST" wire:submit="login" class="space-y-5">
                    @csrf
                    
                    <!-- Email Field -->
                    <div>
                        <label for="email" class="{{ $hp ? 'block text-[12.5px] font-medium text-gray-600 mb-1.5' : 'block text-xs font-bold text-slate-700 tracking-wide uppercase mb-2' }}">
                            Alamat Email
                        </label>
                        <div class="relative group">
                            <div class="{{ $hp ? 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-hpanel-purple transition-colors' : 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-[var(--cms-primary)] transition-colors' }}">
                                <i data-lucide="mail" class="w-4 h-4"></i>
                            </div>
                            <input 
                                type="email" 
                                id="email"
                                name="email"
                                wire:model="email" 
                                placeholder="nama@domain.com" 
                                required
                                autocomplete="email"
                                class="{{ $hp ? 'w-full h-10 pl-10 pr-3 bg-white border ' . ($errors->has('email') ? 'border-hpanel-red/40 ring-2 ring-hpanel-red/10' : 'border-gray-200 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/15') . ' rounded-lg text-[13.5px] text-hpanel-text placeholder:text-gray-400 focus:outline-none transition-all font-normal' : 'w-full h-12 pl-10 pr-4 bg-slate-50/70 hover:bg-slate-50 focus:bg-white border ' . ($errors->has('email') ? 'border-rose-300 ring-2 ring-rose-100' : 'border-slate-200 focus:border-[var(--cms-primary)] focus:ring-4 focus:ring-[var(--cms-primary)]/15') . ' rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none transition-all duration-200 font-medium' }}"
                            >
                        </div>
                        @error('email') 
                            <p class="text-[11px] font-semibold text-rose-600 mt-1.5 flex items-center gap-1.5">
                                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                <span>{{ $message }}</span>
                            </p> 
                        @enderror
                    </div>

                    <!-- Password Field -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="kata_sandi" class="{{ $hp ? 'block text-[12.5px] font-medium text-gray-600' : 'block text-xs font-bold text-slate-700 tracking-wide uppercase' }}">
                                Kata Sandi
                            </label>
                            <a 
                                href="{{ route('admin.lupa-password') }}" 
                                wire:navigate 
                                class="{{ $hp ? 'text-[12px] font-medium text-hpanel-purple hover:underline transition-colors' : 'text-xs font-semibold text-[var(--cms-primary)] hover:underline transition-all' }}"
                            >
                                Lupa Kata Sandi?
                            </a>
                        </div>
                        <div class="relative group">
                            <div class="{{ $hp ? 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-hpanel-purple transition-colors' : 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-[var(--cms-primary)] transition-colors' }}">
                                <i data-lucide="lock" class="w-4 h-4"></i>
                            </div>
                            <input 
                                type="{{ $showPassword ? 'text' : 'password' }}" 
                                id="kata_sandi"
                                name="kata_sandi"
                                wire:model="kata_sandi" 
                                placeholder="Masukkan kata sandi..." 
                                required
                                autocomplete="current-password"
                                class="{{ $hp ? 'w-full h-10 pl-10 pr-10 bg-white border ' . ($errors->has('kata_sandi') ? 'border-hpanel-red/40 ring-2 ring-hpanel-red/10' : 'border-gray-200 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/15') . ' rounded-lg text-[13.5px] text-hpanel-text placeholder:text-gray-400 focus:outline-none transition-all font-normal' : 'w-full h-12 pl-10 pr-11 bg-slate-50/70 hover:bg-slate-50 focus:bg-white border ' . ($errors->has('kata_sandi') ? 'border-rose-300 ring-2 ring-rose-100' : 'border-slate-200 focus:border-[var(--cms-primary)] focus:ring-4 focus:ring-[var(--cms-primary)]/15') . ' rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none transition-all duration-200 font-medium' }}"
                            >
                            <button 
                                type="button" 
                                wire:click="toggleShowPassword" 
                                class="{{ $hp ? 'absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-hpanel-text focus:outline-none cursor-pointer transition-colors' : 'absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-700 focus:outline-none cursor-pointer transition-colors' }}"
                            >
                                @if($showPassword)
                                    <i data-lucide="eye-off" class="w-4 h-4"></i>
                                @else
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                @endif
                            </button>
                        </div>
                        @error('kata_sandi') 
                            <p class="text-[11px] font-semibold text-rose-600 mt-1.5 flex items-center gap-1.5">
                                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                <span>{{ $message }}</span>
                            </p> 
                        @enderror
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between pt-0.5">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none group">
                            <input 
                                type="checkbox" 
                                name="ingat_saya"
                                value="1"
                                id="remember_me" 
                                wire:model="ingat_saya" 
                                class="{{ $hp ? 'w-4 h-4 rounded border-gray-300 text-hpanel-purple focus:ring-hpanel-purple/20 cursor-pointer transition-colors' : 'w-4 h-4 rounded border-slate-300 text-[var(--cms-primary)] focus:ring-[var(--cms-primary)]/20 cursor-pointer transition-colors' }}"
                            >
                            <span class="{{ $hp ? 'text-[12.5px] text-gray-600 group-hover:text-hpanel-text font-normal transition-colors' : 'text-xs text-slate-600 group-hover:text-slate-900 font-medium transition-colors' }}">Ingat sesi saya di perangkat ini</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button 
                        type="submit" 
                        wire:target="login"
                        wire:loading.attr="disabled"
                        class="{{ $hp ? 'w-full h-11 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13.5px] active:scale-[0.99] transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer mt-3' : 'w-full h-12 rounded-xl bg-gradient-to-r from-[var(--cms-primary)] to-[var(--cms-primary-hover)] text-white font-bold text-sm tracking-wide shadow-md shadow-[var(--cms-primary)]/20 hover:shadow-lg hover:shadow-[var(--cms-primary)]/30 active:scale-[0.99] transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer mt-3' }}"
                    >
                        <span wire:loading.remove wire:target="login" class="flex items-center gap-2">
                            <span>Masuk ke Akun</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </span>
                        <span wire:loading.flex wire:target="login" class="items-center justify-center gap-2">
                            <svg class="animate-spin-custom w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>Memverifikasi...</span>
                        </span>
                    </button>
                </form>

                <!-- Sign Up Link -->
                @if($izinkanRegistrasi)
                    <div class="{{ $hp ? 'text-center pt-5 mt-5 border-t border-gray-100 text-[12.5px] text-gray-500' : 'text-center pt-6 mt-6 border-t border-slate-100 text-xs text-slate-500' }}">
                        <span>Belum memiliki akun terdaftar?</span>
                        <a href="{{ route('admin.daftar') }}" wire:navigate class="{{ $hp ? 'font-semibold text-hpanel-purple hover:underline ml-1' : 'font-bold text-[var(--cms-primary)] hover:underline ml-1' }}">
                            Daftar sekarang
                        </a>
                    </div>
                @endif

            </div>

            <!-- Security Badge Footer Below Card -->
            <div class="{{ $hp ? 'mt-6 flex items-center justify-center gap-2 text-gray-400 text-[11.5px]' : 'mt-6 flex items-center justify-center gap-2 text-slate-400 text-xs' }}">
                <i data-lucide="lock" class="w-3.5 h-3.5 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                <span>Khusus pegawai yang memiliki akun</span>
            </div>

        </div>

        <!-- Right Panel Minimal Footer (Mobile) -->
        <div class="{{ $hp ? 'lg:hidden text-center text-[11px] text-gray-400 mt-6 pb-2' : 'lg:hidden text-center text-xs text-slate-400 mt-6 pb-2' }}">
            &copy; {{ date('Y') }} {{ $cmsNamaSitus }}.
        </div>

    </div>

</div>


