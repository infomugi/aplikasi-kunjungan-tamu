@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div class="{{ $hp ? 'min-h-screen w-full flex flex-col lg:flex-row bg-hpanel-bg selection:bg-hpanel-purple selection:text-white relative overflow-x-hidden font-sans' : 'min-h-screen w-full flex flex-col lg:flex-row bg-[#FAFAFA] lg:bg-white selection:bg-[#0049B8] selection:text-white relative overflow-x-hidden font-sans' }}">
    
    @php
        $cmsNamaSitus = \App\Models\Core\PengaturanSitus::ambil('nama_situs', 'Starterkit CMS');
        $cmsTagline = \App\Models\Core\PengaturanSitus::ambil('tagline_situs', 'Modern, Fast, and Scalable Web Portal');
        $cmsDeskripsi = \App\Models\Core\PengaturanSitus::ambil('deskripsi_situs', 'Platform manajemen portal dan konten digital terintegrasi.');
        // FR-FV-2: signed URL storage memuat X-Amz-Credential ke halaman publik,
        // jadi logo/ikon diambil dari rute stream SeoSitus.
        $cmsLogoUrl = \App\Support\SeoSitus::logoUrl();
        $cmsFaviconUrl = \App\Support\SeoSitus::faviconAsetUrl();
    @endphp

    <!-- LEFT PANEL (DESKTOP): THEME HERO PANEL -->
    <div class="{{ $hp ? 'hidden lg:flex lg:w-1/2 bg-white p-10 xl:p-14 flex-col justify-between relative overflow-hidden shrink-0 border-r border-gray-200' : 'hidden lg:flex lg:w-1/2 auth-hero-panel p-10 xl:p-14 flex-col justify-between relative overflow-hidden shrink-0' }}">
        
        <!-- Ambient Radial Glows -->
        <div class="{{ $hp ? 'absolute -top-24 -right-24 w-96 h-96 bg-hpanel-purple/5 rounded-full blur-3xl pointer-events-none' : 'absolute -top-24 -right-24 w-96 h-96 bg-[#0049B8]/30 rounded-full blur-3xl pointer-events-none' }}"></div>
        <div class="{{ $hp ? 'absolute -bottom-24 -left-24 w-96 h-96 bg-hpanel-purple/5 rounded-full blur-3xl pointer-events-none' : 'absolute -bottom-24 -left-24 w-96 h-96 bg-[#1F93FF]/20 rounded-full blur-3xl pointer-events-none' }}"></div>

        <!-- TOP LOGO & BRANDING (DESKTOP) -->
        <div class="relative z-10">
            <a href="{{ route('beranda') }}" wire:navigate class="inline-flex items-center gap-3.5 group">
                <div class="{{ $hp ? 'w-11 h-11 rounded-xl bg-hpanel-purpleLight border border-hpanel-purple/20 flex items-center justify-center p-2 transition-transform group-hover:scale-105' : 'w-12 h-12 rounded-2xl bg-white/95 backdrop-blur-md border border-white/80 flex items-center justify-center p-2 shadow-xl shadow-black/20 group-hover:scale-105 transition-transform' }}">
                    @if(!empty($cmsLogoUrl))
                        <img src="{{ $cmsLogoUrl }}" class="w-full h-full object-contain" alt="{{ $cmsNamaSitus }}">
                    @elseif(!empty($cmsFaviconUrl))
                        <img src="{{ $cmsFaviconUrl }}" class="w-full h-full object-contain" alt="{{ $cmsNamaSitus }}">
                    @else
                        <div class="{{ $hp ? 'w-full h-full rounded-lg bg-hpanel-purple text-white font-bold text-lg flex items-center justify-center' : 'w-full h-full rounded-xl bg-[var(--cms-primary)] text-white font-black text-xl flex items-center justify-center' }}">
                            {{ strtoupper(substr($cmsNamaSitus, 0, 1)) }}
                        </div>
                    @endif
                </div>
                <div class="{{ $hp ? 'text-hpanel-text' : 'text-white' }}">
                    <div class="flex items-center gap-2">
                        <span class="{{ $hp ? 'font-semibold text-[15px] tracking-tight leading-tight' : 'font-black text-xl tracking-tight leading-tight uppercase' }}">{{ $cmsNamaSitus }}</span>
                        <span class="{{ $hp ? 'text-[10px] font-semibold bg-hpanel-purpleLight text-hpanel-purple border border-hpanel-purple/20 px-2 py-0.5 rounded-full uppercase tracking-wider' : 'text-[9px] font-black bg-white/20 text-white px-2 py-0.5 rounded-full uppercase tracking-wider shadow-xs' }}">CMS</span>
                    </div>
                    <span class="{{ $hp ? 'block text-[11.5px] font-medium text-gray-500 mt-0.5 truncate max-w-sm' : 'block text-[11px] font-bold tracking-widest text-[#B5E1FF] uppercase mt-0.5 truncate max-w-sm' }}">{{ $cmsTagline }}</span>
                </div>
            </a>
        </div>

        <!-- HERO HEADLINE (DESKTOP) -->
        <div class="relative z-10 my-auto py-8 max-w-lg">
            <div class="{{ $hp ? 'inline-flex items-center gap-2 px-3 py-1 rounded-full bg-hpanel-purpleLight border border-hpanel-purple/20 mb-4' : 'inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/20 mb-4 shadow-xs' }}">
                <span class="{{ $hp ? 'w-2 h-2 rounded-full bg-hpanel-purple animate-pulse' : 'w-2 h-2 rounded-full bg-[#85CEFF] animate-pulse' }}"></span>
                <span class="{{ $hp ? 'text-[11px] font-semibold text-hpanel-purple uppercase tracking-wide' : 'text-[11px] font-bold text-white uppercase tracking-wide' }}">Akses Pengelola Portal</span>
            </div>
            
            <h1 class="{{ $hp ? 'text-2xl xl:text-4xl font-semibold text-hpanel-text tracking-tight leading-snug mb-3' : 'text-3xl xl:text-4xl font-extrabold text-white tracking-tight leading-snug mb-3' }}">
                Registrasi Akun Pengelola
            </h1>
            <p class="{{ $hp ? 'text-[13.5px] text-gray-500 leading-relaxed font-normal mb-6' : 'text-sm text-zinc-200 leading-relaxed font-normal mb-6' }}">
                Daftarkan akun pengelola Anda untuk koordinasi publikasi berita, galeri dokumentasi, pusat regulasi & unduhan, dan manajemen hak akses.
            </p>

            <!-- Benefit Checkpoints -->
            <div class="space-y-3">
                <div class="flex items-center gap-3">
                    <div class="{{ $hp ? 'w-6 h-6 rounded-full bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center shrink-0 border border-hpanel-purple/20' : 'w-6 h-6 rounded-full bg-white/20 text-white flex items-center justify-center shrink-0 text-xs font-black shadow-sm' }}">
                        <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                    </div>
                    <span class="{{ $hp ? 'text-[13px] text-gray-600' : 'text-zinc-100 font-medium text-xs sm:text-sm' }}">Akses Dashboard CMS Terintegrasi Realtime</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="{{ $hp ? 'w-6 h-6 rounded-full bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center shrink-0 border border-hpanel-purple/20' : 'w-6 h-6 rounded-full bg-white/20 text-white flex items-center justify-center shrink-0 text-xs font-black shadow-sm' }}">
                        <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                    </div>
                    <span class="{{ $hp ? 'text-[13px] text-gray-600' : 'text-zinc-100 font-medium text-xs sm:text-sm' }}">Manajemen Warta Berita & Repositori Unduhan</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="{{ $hp ? 'w-6 h-6 rounded-full bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center shrink-0 border border-hpanel-purple/20' : 'w-6 h-6 rounded-full bg-white/20 text-white flex items-center justify-center shrink-0 text-xs font-black shadow-sm' }}">
                        <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                    </div>
                    <span class="{{ $hp ? 'text-[13px] text-gray-600' : 'text-zinc-100 font-medium text-xs sm:text-sm' }}">Pengelolaan Peran & Otorisasi RBAC Berjenjang</span>
                </div>
            </div>
        </div>

        <!-- FLOATING SECURITY / APPROVAL INFO PREVIEW -->
        <div class="{{ $hp ? 'relative z-10 bg-gray-50 rounded-2xl p-4 border border-gray-200/90 max-w-md' : 'relative z-10 bg-white/10 backdrop-blur-md rounded-2xl p-4 border border-white/20 max-w-md text-white' }}">
            <div class="{{ $hp ? 'flex items-center justify-between pb-2.5 border-b border-gray-200' : 'flex items-center justify-between pb-2.5 border-b border-white/15' }}">
                <div class="flex items-center gap-2">
                    <div class="{{ $hp ? 'w-6 h-6 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center' : 'w-6 h-6 rounded-lg bg-white/20 text-[#85CEFF] flex items-center justify-center' }}">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    </div>
                    <span class="{{ $hp ? 'text-[11.5px] font-semibold text-hpanel-text uppercase tracking-wider' : 'text-xs font-bold text-white uppercase tracking-wider' }}">{{ $cmsNamaSitus }}</span>
                </div>
                <span class="{{ $hp ? 'text-[10px] font-semibold text-hpanel-purple bg-hpanel-purpleLight border border-hpanel-purple/20 px-2 py-0.5 rounded-md' : 'text-[10px] font-semibold text-[#B5E1FF] bg-black/20 px-2 py-0.5 rounded-md border border-white/20' }}">Approval System</span>
            </div>

            <div class="grid grid-cols-3 gap-2 pt-2.5 text-center">
                <div class="{{ $hp ? 'p-2 rounded-xl bg-white border border-gray-200' : 'p-2 rounded-xl bg-white/10 border border-white/10' }}">
                    <span class="{{ $hp ? 'text-[10px] font-medium text-gray-500 block' : 'text-[10px] font-semibold text-zinc-300 block' }}">ENKRIPSI</span>
                    <span class="{{ $hp ? 'text-[11.5px] font-semibold text-hpanel-text' : 'text-xs font-bold text-white' }}">Bcrypt</span>
                </div>
                <div class="{{ $hp ? 'p-2 rounded-xl bg-white border border-gray-200' : 'p-2 rounded-xl bg-white/10 border border-white/15' }}">
                    <span class="{{ $hp ? 'text-[10px] font-medium text-gray-500 block' : 'text-[10px] font-semibold text-[#B5E1FF] block' }}">VALIDASI</span>
                    <span class="{{ $hp ? 'text-[11.5px] font-semibold text-hpanel-text' : 'text-xs font-bold text-white' }}">Admin Approval</span>
                </div>
                <div class="{{ $hp ? 'p-2 rounded-xl bg-white border border-gray-200' : 'p-2 rounded-xl bg-white/10 border border-white/10' }}">
                    <span class="{{ $hp ? 'text-[10px] font-medium text-gray-500 block' : 'text-[10px] font-semibold text-zinc-300 block' }}">AKSES</span>
                    <span class="{{ $hp ? 'text-[11.5px] font-semibold text-hpanel-text' : 'text-xs font-bold text-white' }}">Protected</span>
                </div>
            </div>
        </div>

    </div>

    <div class="{{ $hp ? 'flex-1 bg-hpanel-bg flex flex-col justify-center items-center px-4 py-8 sm:px-8 lg:px-12 xl:px-16 min-h-screen relative z-10' : 'flex-1 auth-right-panel bg-white flex flex-col justify-center items-center px-4 py-8 sm:px-8 lg:px-12 xl:px-16 min-h-screen relative z-10' }}">
        
        <!-- Subtle Ambient Background Glow on Mobile -->
        @if(!$hp)
        <div class="lg:hidden absolute top-0 inset-x-0 h-48 bg-gradient-to-b from-[#151A38] to-transparent pointer-events-none"></div>
        @endif

        <div class="w-full max-w-md relative z-10 my-auto py-4">
            
            <!-- MOBILE HEADER BRANDING -->
            <div class="lg:hidden flex flex-col items-center text-center mb-6 pt-2">
                <a href="{{ route('beranda') }}" wire:navigate class="inline-flex items-center justify-center gap-3 mb-3 group">
                    <div class="{{ $hp ? 'w-11 h-11 rounded-xl bg-white flex items-center justify-center p-2 border border-gray-200' : 'w-12 h-12 rounded-2xl bg-white shadow-xl flex items-center justify-center p-2 border border-slate-100' }}">
                        @if(!empty($cmsLogoUrl))
                            <img src="{{ $cmsLogoUrl }}" class="w-full h-full object-contain" alt="{{ $cmsNamaSitus }}">
                        @elseif(!empty($cmsFaviconUrl))
                            <img src="{{ $cmsFaviconUrl }}" class="w-full h-full object-contain" alt="{{ $cmsNamaSitus }}">
                        @else
                            <div class="{{ $hp ? 'w-full h-full rounded-lg bg-hpanel-purple text-white font-bold text-lg flex items-center justify-center' : 'w-full h-full rounded-xl bg-[var(--cms-primary)] text-white font-black text-xl flex items-center justify-center' }}">
                                {{ strtoupper(substr($cmsNamaSitus, 0, 1)) }}
                            </div>
                        @endif
                    </div>
                </a>
                <div class="flex items-center gap-1.5 justify-center">
                    <span class="{{ $hp ? 'font-semibold text-[15px] text-hpanel-text tracking-tight' : 'font-black text-lg text-zinc-900 tracking-tight uppercase' }}">{{ $cmsNamaSitus }}</span>
                    <span class="{{ $hp ? 'text-[10px] font-semibold bg-hpanel-purpleLight text-hpanel-purple border border-hpanel-purple/20 px-1.5 py-0.5 rounded uppercase tracking-wider' : 'text-[9px] font-black bg-[var(--cms-light)] text-[var(--cms-primary)] border border-[var(--cms-border-light)] px-1.5 py-0.5 rounded uppercase tracking-wider shadow-xs' }}">CMS</span>
                </div>
                <p class="{{ $hp ? 'text-[11px] font-medium text-gray-500 mt-0.5' : 'text-[11px] font-bold text-slate-500 uppercase tracking-widest mt-0.5' }}">{{ $cmsTagline }}</p>
            </div>

            <!-- CARD CONTAINER (CRISP WHITE ON MOBILE & DESKTOP) -->
            <div class="{{ $hp ? 'bg-white rounded-2xl p-6 sm:p-8 border border-gray-200/90 shadow-[0_1px_3px_rgba(0,0,0,0.02)]' : 'bg-white rounded-3xl p-6 sm:p-8 sm:shadow-xl sm:border sm:border-slate-200/80 shadow-2xl border border-white/80' }}">
                
                <!-- TITLE HEADING -->
                <div class="mb-5 sm:mb-6">
                    <div class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-hpanel-purpleLight border border-hpanel-purple/20 text-hpanel-purple text-[10px] font-semibold uppercase tracking-wider mb-2' : 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#EDF8FF] border border-[#B5E1FF] text-[#0049B8] text-[10px] sm:text-xs font-black uppercase tracking-wider mb-2' }}">
                        <span class="{{ $hp ? 'w-1.5 h-1.5 rounded-full bg-hpanel-purple animate-pulse' : 'w-1.5 h-1.5 rounded-full bg-[#0049B8] animate-pulse' }}"></span>
                        <span>Registrasi Akun CMS</span>
                    </div>
                    <h2 class="{{ $hp ? 'text-xl sm:text-2xl font-semibold text-hpanel-text tracking-tight' : 'text-xl sm:text-2xl font-extrabold text-zinc-900 tracking-tight' }}">Daftar Akun Baru</h2>
                    <p class="{{ $hp ? 'text-[12.5px] text-gray-500 mt-1' : 'text-xs sm:text-sm text-zinc-500 font-medium mt-1' }}">Lengkapi data diri Anda untuk membuat akun pengelola CMS.</p>
                </div>

                <!-- ERROR ALERT BANNER -->
                @if ($errors->any() || session()->has('error'))
                    <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-hpanel-red/20 text-[12px] mb-4 flex items-start gap-2.5' : 'p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold mb-4 flex items-start gap-2.5 animate-in fade-in duration-200 shadow-2xs' }}">
                        <i data-lucide="alert-circle" class="w-4 h-4 {{ $hp ? 'text-hpanel-red' : 'text-rose-600' }} shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            <span class="{{ $hp ? 'font-semibold block text-hpanel-text' : 'font-bold block text-rose-900' }}">Pendaftaran Belum Berhasil</span>
                            @if(session()->has('error'))
                                <span class="{{ $hp ? 'block text-gray-500 mt-0.5 leading-snug' : 'block text-rose-700 mt-0.5 leading-snug' }}">{{ session('error') }}</span>
                            @else
                                <ul class="{{ $hp ? 'list-disc list-inside mt-0.5 space-y-0.5 text-gray-500' : 'list-disc list-inside mt-0.5 space-y-0.5 text-rose-700' }}">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- SUCCESS BANNER -->
                @if (session()->has('status') || session()->has('success'))
                    <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-hpanel-green/20 text-hpanel-text text-[12px] mb-4 flex items-center gap-2.5' : 'p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold mb-4 flex items-center gap-2.5 animate-in fade-in duration-200 shadow-2xs' }}">
                        <i data-lucide="check-circle-2" class="w-4 h-4 {{ $hp ? 'text-hpanel-green' : 'text-emerald-600' }} shrink-0"></i>
                        <span>{{ session('status') ?? session('success') }}</span>
                    </div>
                @endif

                @php
                    $hpInput = fn ($field, $pr = 'pr-3') => 'w-full h-10 pl-10 ' . $pr . ' bg-white border ' . ($errors->has($field) ? 'border-hpanel-red/40 ring-2 ring-hpanel-red/10' : 'border-gray-200 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/15') . ' rounded-lg text-[13.5px] text-hpanel-text placeholder:text-gray-400 focus:outline-none transition-all font-normal';
                @endphp

                <!-- FORM -->
                <form wire:submit="daftar" class="space-y-4">
                    <!-- Nama Lengkap Field -->
                    <div class="space-y-1.5">
                        <label for="nama_lengkap" class="{{ $hp ? 'block text-[12.5px] font-medium text-gray-600' : 'block text-xs sm:text-sm font-bold text-zinc-700' }}">
                            Nama Lengkap
                        </label>
                        <div class="relative group">
                            <div class="{{ $hp ? 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-hpanel-purple transition-colors' : 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400' }}">
                                <i data-lucide="user" class="w-4 h-4"></i>
                            </div>
                            <input 
                                type="text" 
                                id="nama_lengkap"
                                name="nama_lengkap"
                                wire:model="nama_lengkap" 
                                placeholder="Contoh: Administrator Portal" 
                                required
                                autocomplete="name"
                                class="{{ $hp ? $hpInput('nama_lengkap') : 'w-full h-11 sm:h-12 pl-10 pr-4 bg-zinc-50 hover:bg-zinc-50/80 focus:bg-white border ' . ($errors->has('nama_lengkap') ? 'border-rose-400 ring-2 ring-rose-400/20' : 'border-zinc-200 focus:border-[#0049B8] focus:ring-4 focus:ring-[#0049B8]/10') . ' rounded-xl text-xs sm:text-sm font-medium text-zinc-900 placeholder:text-zinc-400 focus:outline-none transition-all' }}"
                            >
                        </div>
                        @error('nama_lengkap') 
                            <p class="text-[11px] font-bold text-rose-600 flex items-center gap-1 mt-1">
                                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                <span>{{ $message }}</span>
                            </p> 
                        @enderror
                    </div>

                    <!-- Email Field -->
                    <div class="space-y-1.5">
                        <label for="email" class="{{ $hp ? 'block text-[12.5px] font-medium text-gray-600' : 'block text-xs sm:text-sm font-bold text-zinc-700' }}">
                            Alamat Email
                        </label>
                        <div class="relative group">
                            <div class="{{ $hp ? 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-hpanel-purple transition-colors' : 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400' }}">
                                <i data-lucide="mail" class="w-4 h-4"></i>
                            </div>
                            <input 
                                type="email" 
                                id="email"
                                name="email"
                                wire:model="email" 
                                placeholder="nama@domain.go.id" 
                                required
                                autocomplete="email"
                                class="{{ $hp ? $hpInput('email') : 'w-full h-11 sm:h-12 pl-10 pr-4 bg-zinc-50 hover:bg-zinc-50/80 focus:bg-white border ' . ($errors->has('email') ? 'border-rose-400 ring-2 ring-rose-400/20' : 'border-zinc-200 focus:border-[#0049B8] focus:ring-4 focus:ring-[#0049B8]/10') . ' rounded-xl text-xs sm:text-sm font-medium text-zinc-900 placeholder:text-zinc-400 focus:outline-none transition-all' }}"
                            >
                        </div>
                        @error('email') 
                            <p class="text-[11px] font-bold text-rose-600 flex items-center gap-1 mt-1">
                                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                <span>{{ $message }}</span>
                            </p> 
                        @enderror
                    </div>

                    <!-- Nomor Telepon / WhatsApp -->
                    <div class="space-y-1.5">
                        <label for="nomor_telepon" class="{{ $hp ? 'block text-[12.5px] font-medium text-gray-600' : 'block text-xs sm:text-sm font-bold text-zinc-700' }}">
                            Nomor WhatsApp / HP <span class="{{ $hp ? 'text-[11px] font-normal text-gray-400' : 'text-[11px] font-normal text-zinc-400' }}">(Opsional)</span>
                        </label>
                        <div class="relative group">
                            <div class="{{ $hp ? 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-hpanel-purple transition-colors' : 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400' }}">
                                <i data-lucide="phone" class="w-4 h-4"></i>
                            </div>
                            <input 
                                type="tel" 
                                id="nomor_telepon"
                                name="nomor_telepon"
                                wire:model="nomor_telepon" inputmode="numeric" data-saring="telepon"
                                placeholder="081234567890" 
                                autocomplete="tel"
                                class="{{ $hp ? $hpInput('nomor_telepon') : 'w-full h-11 sm:h-12 pl-10 pr-4 bg-zinc-50 hover:bg-zinc-50/80 focus:bg-white border ' . ($errors->has('nomor_telepon') ? 'border-rose-400 ring-2 ring-rose-400/20' : 'border-zinc-200 focus:border-[#0049B8] focus:ring-4 focus:ring-[#0049B8]/10') . ' rounded-xl text-xs sm:text-sm font-medium text-zinc-900 placeholder:text-zinc-400 focus:outline-none transition-all' }}"
                            >
                        </div>
                        @error('nomor_telepon') 
                            <p class="text-[11px] font-bold text-rose-600 flex items-center gap-1 mt-1">
                                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                <span>{{ $message }}</span>
                            </p> 
                        @enderror
                    </div>

                    <!-- Grid Kata Sandi & Konfirmasi -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <!-- Password Field -->
                        <div class="space-y-1.5">
                            <label for="kata_sandi" class="{{ $hp ? 'block text-[12.5px] font-medium text-gray-600' : 'block text-xs sm:text-sm font-bold text-zinc-700' }}">
                                Kata Sandi
                            </label>
                            <div class="relative group">
                                <div class="{{ $hp ? 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-hpanel-purple transition-colors' : 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400' }}">
                                    <i data-lucide="lock" class="w-4 h-4"></i>
                                </div>
                                <input 
                                    type="{{ $showPassword ? 'text' : 'password' }}" 
                                    id="kata_sandi"
                                    name="kata_sandi"
                                    wire:model="kata_sandi" 
                                    placeholder="Min. 6 karakter" 
                                    required
                                    autocomplete="new-password"
                                    class="{{ $hp ? $hpInput('kata_sandi', 'pr-9') : 'w-full h-11 sm:h-12 pl-10 pr-10 bg-zinc-50 hover:bg-zinc-50/80 focus:bg-white border ' . ($errors->has('kata_sandi') ? 'border-rose-400 ring-2 ring-rose-400/20' : 'border-zinc-200 focus:border-[#0049B8] focus:ring-4 focus:ring-[#0049B8]/10') . ' rounded-xl text-xs sm:text-sm font-medium text-zinc-900 placeholder:text-zinc-400 focus:outline-none transition-all' }}"
                                >
                                <button 
                                    type="button" 
                                    wire:click="toggleShowPassword" 
                                    class="{{ $hp ? 'absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-hpanel-text focus:outline-none cursor-pointer transition-colors' : 'absolute inset-y-0 right-0 pr-3 flex items-center text-zinc-400 hover:text-zinc-700 focus:outline-none cursor-pointer transition-colors' }}"
                                >
                                    @if($showPassword)
                                        <i data-lucide="eye-off" class="w-4 h-4 {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}"></i>
                                    @else
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    @endif
                                </button>
                            </div>
                            @error('kata_sandi') 
                                <p class="text-[11px] font-bold text-rose-600 flex items-center gap-1 mt-1">
                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                    <span>{{ $message }}</span>
                                </p> 
                            @enderror
                        </div>

                        <!-- Konfirmasi Password Field -->
                        <div class="space-y-1.5">
                            <label for="konfirmasi_kata_sandi" class="{{ $hp ? 'block text-[12.5px] font-medium text-gray-600' : 'block text-xs sm:text-sm font-bold text-zinc-700' }}">
                                Ulangi Sandi
                            </label>
                            <div class="relative group">
                                <div class="{{ $hp ? 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-hpanel-purple transition-colors' : 'absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400' }}">
                                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                                </div>
                                <input 
                                    type="{{ $showPassword ? 'text' : 'password' }}" 
                                    id="konfirmasi_kata_sandi"
                                    name="konfirmasi_kata_sandi"
                                    wire:model="konfirmasi_kata_sandi" 
                                    placeholder="Ulangi sandi" 
                                    required
                                    autocomplete="new-password"
                                    class="{{ $hp ? $hpInput('konfirmasi_kata_sandi') : 'w-full h-11 sm:h-12 pl-10 pr-4 bg-zinc-50 hover:bg-zinc-50/80 focus:bg-white border ' . ($errors->has('konfirmasi_kata_sandi') ? 'border-rose-400 ring-2 ring-rose-400/20' : 'border-zinc-200 focus:border-[#0049B8] focus:ring-4 focus:ring-[#0049B8]/10') . ' rounded-xl text-xs sm:text-sm font-medium text-zinc-900 placeholder:text-zinc-400 focus:outline-none transition-all' }}"
                                >
                            </div>
                            @error('konfirmasi_kata_sandi') 
                                <p class="text-[11px] font-bold text-rose-600 flex items-center gap-1 mt-1">
                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                    <span>{{ $message }}</span>
                                </p> 
                            @enderror
                        </div>
                    </div>

                    <!-- Terms & Conditions Checkbox -->
                    <div class="pt-1">
                        <label class="flex items-start gap-2.5 cursor-pointer select-none">
                            <input 
                                type="checkbox" 
                                id="terms" 
                                wire:model="setuju_syarat" 
                                class="{{ $hp ? 'w-4 h-4 mt-0.5 rounded border-gray-300 text-hpanel-purple focus:ring-hpanel-purple/20 transition-colors cursor-pointer shrink-0' : 'w-4 h-4 mt-0.5 rounded text-[#0049B8] focus:ring-[#0049B8] border-zinc-300 transition-colors cursor-pointer shrink-0' }}"
                            >
                            <span class="{{ $hp ? 'text-[12.5px] text-gray-600 leading-snug' : 'text-xs font-medium text-zinc-600 leading-snug' }}">
                                Saya menyetujui <span class="{{ $hp ? 'font-semibold text-hpanel-purple' : 'font-bold text-[#0049B8]' }}">Ketentuan Layanan</span> & <span class="{{ $hp ? 'font-semibold text-hpanel-purple' : 'font-bold text-[#0049B8]' }}">Kebijakan Privasi</span> portal.
                            </span>
                        </label>
                        @error('setuju_syarat') 
                            <p class="text-[11px] font-bold text-rose-600 flex items-center gap-1 mt-1.5 pl-6.5">
                                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                <span>{{ $message }}</span>
                            </p> 
                        @enderror
                    </div>

                    <!-- Submit Button with IDDS Brand Blue -->
                    <button 
                        type="submit" 
                        wire:target="daftar"
                        wire:loading.attr="disabled"
                        class="{{ $hp ? 'w-full h-11 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13.5px] active:scale-[0.99] transition-all flex items-center justify-center gap-2 cursor-pointer mt-2' : 'w-full h-11 sm:h-12 rounded-xl bg-[#0049B8] hover:bg-[#003580] text-white font-bold text-xs sm:text-sm uppercase tracking-wider shadow-md shadow-[#0049B8]/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer mt-2' }}"
                    >
                        <span wire:loading.remove wire:target="daftar" class="flex items-center gap-2">
                            <span>Daftar Akun CMS</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </span>
                        <span wire:loading.flex wire:target="daftar" class="items-center justify-center gap-2">
                            <svg class="animate-spin-custom w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>Memproses Pendaftaran...</span>
                        </span>
                    </button>
                </form>

                <!-- Footer Sign In Navigation -->
                <div class="{{ $hp ? 'text-center pt-5 mt-5 border-t border-gray-100 text-[12.5px] text-gray-500' : 'text-center pt-5 mt-5 border-t border-zinc-100 text-xs font-medium text-zinc-500' }}">
                    <span>Sudah memiliki akun?</span>
                    <a href="{{ route('admin.masuk') }}" wire:navigate class="{{ $hp ? 'font-semibold text-hpanel-purple hover:underline ml-1' : 'font-bold text-[#0049B8] hover:text-[#003580] hover:underline ml-1' }}">
                        Masuk Sekarang
                    </a>
                </div>

            </div>

            <!-- Bottom Copyright / Portal Back Link -->
            <div class="text-center mt-6">
                <a href="{{ route('beranda') }}" wire:navigate class="{{ $hp ? 'inline-flex items-center gap-1.5 text-[11.5px] font-medium text-gray-400 hover:text-hpanel-purple transition-colors' : 'inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 hover:text-[#0049B8] transition-colors' }}">
                    <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Portal Publik</span>
                </a>
            </div>

        </div>
    </div>

</div>
