@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div class="space-y-6">

    <!-- FLASH NOTIFICATIONS -->
    @if(session()->has('pesan_profil'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text text-[13px] font-medium flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2 duration-200' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-green/10 text-hpanel-green flex items-center justify-center shrink-0' : 'w-7 h-7 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0' }}">
                    <i data-lucide="check" class="w-4 h-4"></i>
                </div>
                <span>{{ session('pesan_profil') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-emerald-500 hover:text-emerald-800 p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if(session()->has('pesan_password'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text text-[13px] font-medium flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2 duration-200' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-green/10 text-hpanel-green flex items-center justify-center shrink-0' : 'w-7 h-7 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0' }}">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                </div>
                <span>{{ session('pesan_password') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-emerald-500 hover:text-emerald-800 p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- 1. HEADER BANNER STANDARD FORM -->
    <x-form.header
        title="Pengaturan Akun & Profil"
        subtitle="Kelola identitas pribadi, foto profil akun, dan perbarui kata sandi keamanan Anda untuk akses CMS."
        badge="Profil Pengguna CMS"
        icon="user-cog"
    >
        <x-slot:actions>
            @if($tabAktif === 'profil')
                <x-form.button 
                    type="button" 
                    variant="primary" 
                    size="default" 
                    icon="save" 
                    loading-target="simpanProfil"
                    wire:click="simpanProfil"
                >
                    Simpan Profil & Foto
                </x-form.button>
            @else
                <x-form.button 
                    type="button" 
                    variant="primary" 
                    size="default" 
                    icon="lock" 
                    loading-target="perbaruiPassword"
                    wire:click="perbaruiPassword"
                >
                    Perbarui Kata Sandi
                </x-form.button>
            @endif
        </x-slot:actions>
    </x-form.header>

    <!-- 2. SUB-NAVIGATION TABS KONSISTEN -->
    <div class="{{ $hp ? 'flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-none border-b border-gray-200' : 'flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none border-b border-slate-200' }}">
        <button 
            type="button" 
            wire:click="setTab('profil')"
            class="{{ $hp ? 'px-3.5 py-2 rounded-lg text-[12.5px] font-semibold transition-colors flex items-center gap-2 cursor-pointer shrink-0 ' . ($tabAktif === 'profil' ? 'bg-hpanel-purpleLight text-hpanel-purple border border-hpanel-purple/20' : 'bg-white text-gray-500 hover:text-hpanel-text hover:bg-gray-50 border border-gray-200') : 'px-4 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider transition-all flex items-center gap-2 cursor-pointer shrink-0 ' . ($tabAktif === 'profil' ? 'text-white shadow-md' : 'bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200/80') }}"
            @if(!$hp) style="{{ $tabAktif === 'profil' ? 'background-color: var(--cms-primary); border: 1px solid var(--cms-primary); box-shadow: 0 4px 12px -2px var(--cms-primary);' : '' }}" @endif
        >
            <i data-lucide="user" class="w-4 h-4 {{ $hp ? ($tabAktif === 'profil' ? 'text-hpanel-purple' : 'text-gray-400') : ($tabAktif === 'profil' ? 'text-white' : 'text-slate-400') }}"></i>
            <span>Informasi Profil & Foto</span>
        </button>

        <button 
            type="button" 
            wire:click="setTab('password')"
            class="{{ $hp ? 'px-3.5 py-2 rounded-lg text-[12.5px] font-semibold transition-colors flex items-center gap-2 cursor-pointer shrink-0 ' . ($tabAktif === 'password' ? 'bg-hpanel-purpleLight text-hpanel-purple border border-hpanel-purple/20' : 'bg-white text-gray-500 hover:text-hpanel-text hover:bg-gray-50 border border-gray-200') : 'px-4 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider transition-all flex items-center gap-2 cursor-pointer shrink-0 ' . ($tabAktif === 'password' ? 'text-white shadow-md' : 'bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200/80') }}"
            @if(!$hp) style="{{ $tabAktif === 'password' ? 'background-color: var(--cms-primary); border: 1px solid var(--cms-primary); box-shadow: 0 4px 12px -2px var(--cms-primary);' : '' }}" @endif
        >
            <i data-lucide="key-round" class="w-4 h-4 {{ $hp ? ($tabAktif === 'password' ? 'text-hpanel-purple' : 'text-gray-400') : ($tabAktif === 'password' ? 'text-white' : 'text-slate-400') }}"></i>
            <span>Ubah Kata Sandi</span>
        </button>
    </div>

    <!-- 3. FORM CONTENT GRID (8 Cols Form, 4 Cols Preview & Info) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- Left Column (8 cols): Form Fields -->
        <div class="lg:col-span-8 space-y-6">

            <!-- TAB 1: INFORMASI PROFIL & FOTO -->
            @if($tabAktif === 'profil')
                <form wire:submit.prevent="simpanProfil" class="space-y-6">
                    <!-- Card Foto Profil -->
                    <x-form.card 
                        title="Foto Profil Pengguna" 
                        subtitle="Unggah foto avatar resmi Anda. Format PNG, JPG, atau WEBP dengan rasio 1:1."
                        icon="image"
                    >
                        <x-form.image-upload
                            :upload="$uploadFotoProfil"
                            :saved-path="$foto_profil"
                            name="uploadFotoProfil"
                            input-id="uploadFotoProfilInput"
                            empty-title="Unggah Foto Profil"
                            empty-subtitle="Format JPG, PNG, WEBP (Maksimal 5MB)"
                        />
                    </x-form.card>

                    <!-- Card Biodata Diri -->
                    <x-form.card 
                        title="Informasi Biodata Diri" 
                        subtitle="Identitas dasar pengguna untuk keperluan administrasi dan atribusi konten."
                        icon="user-check"
                    >
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Nama Lengkap -->
                            <x-form.field label="Nama Lengkap" name="nama_lengkap" :required="true">
                                <x-form.input 
                                    name="nama_lengkap" 
                                    wire:model="nama_lengkap" 
                                    placeholder="Masukkan nama lengkap Anda..." 
                                    icon="user"
                                />
                            </x-form.field>

                            <!-- Alamat Email -->
                            <x-form.field label="Alamat Email Akun" name="email" :required="true" hint="Digunakan untuk masuk login ke CMS">
                                <x-form.input 
                                    type="email"
                                    name="email" 
                                    wire:model="email" 
                                    placeholder="nama@domain.com" 
                                    icon="mail"
                                />
                            </x-form.field>

                            <!-- Nomor Telepon / WA -->
                            <x-form.field label="Nomor WhatsApp / HP" name="nomor_telepon" hint="Format: 0812xxxxxxxx">
                                <x-form.input 
                                    type="tel"
                                    name="nomor_telepon" 
                                    wire:model="nomor_telepon" inputmode="numeric" data-saring="telepon"
                                    placeholder="081234567890" 
                                    icon="phone"
                                />
                            </x-form.field>

                            <!-- Peran Akun (Read-only) -->
                            <x-form.field label="Peran / Hak Akses Sistem" hint="Ditetapkan oleh Super Administrator">
                                <div class="relative">
                                    <i data-lucide="shield-check" class="{{ $hp ? 'w-4 h-4 text-hpanel-purple' : 'w-4 h-4 text-[#0049B8]' }} absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                    <input 
                                        type="text" 
                                        value="{{ $user->peran?->nama_peran ?? 'Pengguna CMS' }}" 
                                        disabled
                                        class="{{ $hp ? 'w-full h-10 pl-10 pr-3 rounded-xl bg-gray-50 border border-gray-200 text-[13.5px] text-hpanel-text cursor-not-allowed select-none' : 'w-full pl-10 pr-4 py-2.5 rounded-2xl bg-slate-100 border border-slate-200 text-xs sm:text-sm font-bold text-slate-700 cursor-not-allowed select-none shadow-xs' }}"
                                    >
                                </div>
                            </x-form.field>
                        </div>
                    </x-form.card>

                    <!-- Bottom Action Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <x-form.button 
                            type="submit" 
                            variant="primary" 
                            size="default" 
                            icon="save" 
                            loading-target="simpanProfil"
                        >
                            Simpan Perubahan Profil
                        </x-form.button>
                    </div>
                </form>
            @endif

            <!-- TAB 2: UBAH KATA SANDI -->
            @if($tabAktif === 'password')
                <form wire:submit.prevent="perbaruiPassword" class="space-y-6">
                    <x-form.card 
                        title="Keamanan Kata Sandi" 
                        subtitle="Perbarui kata sandi akun Anda secara berkala demi menjaga keamanan data portal."
                        icon="shield-lock"
                    >
                        <!-- Security Info Box -->
                        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-amber-50/60 border border-amber-100 text-gray-600 text-[12px] flex items-start gap-2.5 mb-4' : 'p-4 rounded-2xl bg-amber-50 border border-amber-200/80 text-amber-800 text-xs flex items-start gap-3 mb-4' }}">
                            <i data-lucide="shield-alert" class="{{ $hp ? 'w-4 h-4 mt-0.5 text-amber-500 shrink-0' : 'w-4.5 h-4.5 mt-0.5 text-amber-600 shrink-0' }}"></i>
                            <div class="space-y-1">
                                <p class="{{ $hp ? 'font-semibold text-amber-800' : 'font-bold text-amber-900' }}">Ketentuan Keamanan Sandi:</p>
                                <p class="{{ $hp ? 'text-amber-700/90 leading-relaxed' : 'text-amber-700 leading-relaxed' }}">
                                    Gunakan kombinasi minimal 6 karakter. Pastikan kata sandi baru tidak sama dengan kata sandi sebelumnya untuk mencegah akses tidak sah.
                                </p>
                            </div>
                        </div>

                        <div class="space-y-4 max-w-xl">
                            <!-- Kata Sandi Lama -->
                            <x-form.field label="Kata Sandi Saat Ini" name="kata_sandi_lama" :required="true">
                                <div class="relative">
                                    <i data-lucide="lock" class="{{ $hp ? 'w-4 h-4 text-gray-400' : 'w-4 h-4 text-slate-400' }} absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                    <input 
                                        type="{{ $showCurrentPassword ? 'text' : 'password' }}" 
                                        wire:model="kata_sandi_lama" 
                                        placeholder="Ketik kata sandi saat ini..."
                                        class="{{ $hp ? 'w-full h-10 pl-10 pr-9 rounded-xl bg-white border border-gray-200 text-[13.5px] text-hpanel-text focus:ring-2 focus:ring-hpanel-purple/15 focus:border-hpanel-purple transition-all' : 'w-full pl-10 pr-10 py-2.5 rounded-2xl bg-white border border-slate-200 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] transition-all shadow-xs' }}"
                                    >
                                    <button 
                                        type="button" 
                                        wire:click="toggleShowCurrentPassword" 
                                        class="{{ $hp ? 'absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-hpanel-text cursor-pointer focus:outline-none p-1' : 'absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer focus:outline-none p-1' }}"
                                    >
                                        <i data-lucide="{{ $showCurrentPassword ? 'eye-off' : 'eye' }}" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </x-form.field>

                            <!-- Kata Sandi Baru -->
                            <x-form.field label="Kata Sandi Baru" name="kata_sandi_baru" :required="true" hint="Minimal 6 karakter">
                                <div class="relative">
                                    <i data-lucide="key" class="{{ $hp ? 'w-4 h-4 text-gray-400' : 'w-4 h-4 text-slate-400' }} absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                    <input 
                                        type="{{ $showNewPassword ? 'text' : 'password' }}" 
                                        wire:model="kata_sandi_baru" 
                                        placeholder="Masukkan kata sandi baru..."
                                        class="{{ $hp ? 'w-full h-10 pl-10 pr-9 rounded-xl bg-white border border-gray-200 text-[13.5px] text-hpanel-text focus:ring-2 focus:ring-hpanel-purple/15 focus:border-hpanel-purple transition-all' : 'w-full pl-10 pr-10 py-2.5 rounded-2xl bg-white border border-slate-200 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] transition-all shadow-xs' }}"
                                    >
                                    <button 
                                        type="button" 
                                        wire:click="toggleShowNewPassword" 
                                        class="{{ $hp ? 'absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-hpanel-text cursor-pointer focus:outline-none p-1' : 'absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer focus:outline-none p-1' }}"
                                    >
                                        <i data-lucide="{{ $showNewPassword ? 'eye-off' : 'eye' }}" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </x-form.field>

                            <!-- Konfirmasi Kata Sandi Baru -->
                            <x-form.field label="Konfirmasi Kata Sandi Baru" name="konfirmasi_kata_sandi" :required="true">
                                <div class="relative">
                                    <i data-lucide="check-check" class="{{ $hp ? 'w-4 h-4 text-gray-400' : 'w-4 h-4 text-slate-400' }} absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                    <input 
                                        type="{{ $showNewPassword ? 'text' : 'password' }}" 
                                        wire:model="konfirmasi_kata_sandi" 
                                        placeholder="Ketik ulang kata sandi baru..."
                                        class="{{ $hp ? 'w-full h-10 pl-10 pr-3 rounded-xl bg-white border border-gray-200 text-[13.5px] text-hpanel-text focus:ring-2 focus:ring-hpanel-purple/15 focus:border-hpanel-purple transition-all' : 'w-full pl-10 pr-4 py-2.5 rounded-2xl bg-white border border-slate-200 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] transition-all shadow-xs' }}"
                                    >
                                </div>
                            </x-form.field>
                        </div>
                    </x-form.card>

                    <!-- Bottom Action Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <x-form.button 
                            type="submit" 
                            variant="primary" 
                            size="default" 
                            icon="lock" 
                            loading-target="perbaruiPassword"
                        >
                            Perbarui Kata Sandi
                        </x-form.button>
                    </div>
                </form>
            @endif

        </div>

        <!-- Right Column (4 cols): User Card Preview & Account Status Widget -->
        <div class="lg:col-span-4 space-y-6">
            
            <!-- Live Profile Card Preview -->
            <x-form.card 
                title="Kartu Akun CMS" 
                subtitle="Pratinjau profil yang tersemat pada sistem."
                icon="id-card"
            >
                <div class="{{ $hp ? 'p-5 rounded-2xl bg-white border border-gray-200/90 space-y-4 relative overflow-hidden' : 'p-6 rounded-3xl bg-gradient-to-br from-[#00163B] via-[#0A1633] to-[#002559] border border-white/10 shadow-xl space-y-5 text-white relative overflow-hidden' }}">
                    <!-- Background Accent Glow -->
                    @if(!$hp)
                    <div class="absolute -right-8 -top-8 w-32 h-32 bg-[#1F93FF]/20 rounded-full blur-2xl pointer-events-none"></div>
                    @endif

                    <!-- Avatar & Name -->
                    <div class="flex items-center gap-4 relative z-10">
                        <div class="relative shrink-0">
                            @if($uploadFotoProfil)
                                <img src="{{ $uploadFotoProfil->temporaryUrl() }}" class="{{ $hp ? 'w-14 h-14 rounded-xl object-cover ring-2 ring-hpanel-purple' : 'w-16 h-16 rounded-2xl object-cover ring-2 ring-[#1F93FF] shadow-lg' }}" alt="Preview Foto">
                            @elseif($foto_profil || $user->foto_profil_url)
                                <img src="{{ $user->foto_profil_url ?: $foto_profil }}" class="{{ $hp ? 'w-14 h-14 rounded-xl object-cover ring-1 ring-gray-200' : 'w-16 h-16 rounded-2xl object-cover ring-2 ring-white/20 shadow-lg' }}" alt="{{ $user->nama_lengkap }}">
                            @else
                                <div class="{{ $hp ? 'w-14 h-14 rounded-xl bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center font-bold text-lg ring-1 ring-hpanel-purple/20' : 'w-16 h-16 rounded-2xl bg-gradient-to-br from-[#1F93FF] via-[#0049B8] to-[#0A0D20] text-white flex items-center justify-center font-black text-xl shadow-lg ring-2 ring-white/20' }}">
                                    {{ strtoupper(substr($nama_lengkap ?: 'AD', 0, 2)) }}
                                </div>
                            @endif
                            <span class="{{ $hp ? 'absolute -bottom-1 -right-1 w-3.5 h-3.5 rounded-full bg-hpanel-green border-2 border-white' : 'absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-emerald-500 border-2 border-[#0A1633] shadow-xs' }}" title="Akun Aktif"></span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <h4 class="{{ $hp ? 'text-[14px] font-semibold text-hpanel-text truncate' : 'text-sm font-black text-white truncate tracking-tight' }}">
                                {{ $nama_lengkap ?: 'Administrator' }}
                            </h4>
                            <p class="{{ $hp ? 'text-[12px] text-gray-500 font-medium truncate mt-0.5' : 'text-[11px] text-[#85CEFF] font-bold truncate mt-0.5' }}">
                                {{ $user->peran?->nama_peran ?? 'Super Admin' }}
                            </p>
                            <span class="{{ $hp ? 'inline-block mt-1.5 text-[10px] font-semibold px-2 py-0.5 rounded-md bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'inline-block mt-1 text-[9px] font-black uppercase px-2 py-0.5 rounded-md bg-[#1F93FF]/20 text-[#85CEFF] border border-[#1F93FF]/40' }}">
                                Status: Aktif
                            </span>
                        </div>
                    </div>

                    <!-- Contact Details in Card -->
                    <div class="{{ $hp ? 'space-y-2.5 pt-4 border-t border-gray-100 text-[12.5px] text-gray-500 relative z-10' : 'space-y-2.5 pt-4 border-t border-white/10 text-xs text-blue-100/90 relative z-10' }}">
                        <div class="flex items-center gap-2.5 truncate">
                            <i data-lucide="mail" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400 shrink-0' : 'w-3.5 h-3.5 text-[#85CEFF] shrink-0' }}"></i>
                            <span class="truncate">{{ $email ?: 'nama@domain.com' }}</span>
                        </div>
                        <div class="flex items-center gap-2.5 truncate">
                            <i data-lucide="phone" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400 shrink-0' : 'w-3.5 h-3.5 text-[#85CEFF] shrink-0' }}"></i>
                            <span>{{ $nomor_telepon ?: 'Belum diatur' }}</span>
                        </div>
                        <div class="{{ $hp ? 'flex items-center gap-2.5 text-[11px] text-gray-400 pt-1' : 'flex items-center gap-2.5 text-[11px] text-blue-200/70 pt-1' }}">
                            <i data-lucide="calendar" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400 shrink-0' : 'w-3.5 h-3.5 text-blue-300 shrink-0' }}"></i>
                            <span>Terdaftar: {{ $user->dibuat_pada ? $user->dibuat_pada->isoFormat('D MMMM Y') : '2026' }}</span>
                        </div>
                    </div>
                </div>
            </x-form.card>

            <!-- Activity & Access Summary Card -->
            <x-form.card 
                title="Informasi Sesi & Akses" 
                subtitle="Ringkasan aktivitas autentikasi akun Anda."
                icon="shield"
            >
                <div class="space-y-3 text-xs">
                    <div class="{{ $hp ? 'flex items-center justify-between p-3 rounded-xl bg-gray-50 border border-gray-100 text-[12.5px]' : 'flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200/70' }}">
                        <div class="{{ $hp ? 'flex items-center gap-2 text-gray-500' : 'flex items-center gap-2 text-slate-600' }}">
                            <i data-lucide="clock" class="{{ $hp ? 'w-4 h-4 text-gray-400' : 'w-4 h-4 text-slate-400' }}"></i>
                            <span>Terakhir Masuk</span>
                        </div>
                        <span class="{{ $hp ? 'font-semibold text-hpanel-text' : 'font-bold text-slate-800' }}">
                            {{ $user->terakhir_masuk ? $user->terakhir_masuk->diffForHumans() : 'Sesi aktif saat ini' }}
                        </span>
                    </div>

                    <div class="{{ $hp ? 'flex items-center justify-between p-3 rounded-xl bg-gray-50 border border-gray-100 text-[12.5px]' : 'flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200/70' }}">
                        <div class="{{ $hp ? 'flex items-center gap-2 text-gray-500' : 'flex items-center gap-2 text-slate-600' }}">
                            <i data-lucide="fingerprint" class="{{ $hp ? 'w-4 h-4 text-gray-400' : 'w-4 h-4 text-slate-400' }}"></i>
                            <span>ID Pengguna</span>
                        </div>
                        <span class="{{ $hp ? 'font-mono text-[11px] font-semibold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-md truncate max-w-[150px]' : 'font-mono text-[11px] font-bold text-slate-700 bg-slate-200/70 px-2 py-0.5 rounded-lg truncate max-w-[150px]' }}">
                            {{ substr($user->id, 0, 8) }}...
                        </span>
                    </div>

                    <div class="{{ $hp ? 'flex items-center justify-between p-3 rounded-xl bg-gray-50 border border-gray-100 text-[12.5px]' : 'flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200/70' }}">
                        <div class="{{ $hp ? 'flex items-center gap-2 text-gray-500' : 'flex items-center gap-2 text-slate-600' }}">
                            <i data-lucide="shield-alert" class="{{ $hp ? 'w-4 h-4 text-gray-400' : 'w-4 h-4 text-slate-400' }}"></i>
                            <span>Hak Pengelolaan</span>
                        </div>
                        <span class="{{ $hp ? 'font-semibold text-hpanel-green bg-hpanel-green/10 px-2 py-0.5 rounded-md border border-hpanel-green/20 text-[11px]' : 'font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-200 text-[11px]' }}">
                            {{ $user->isSuperAdmin() ? 'Akses Penuh' : 'Akses Khusus' }}
                        </span>
                    </div>
                    <a href="{{ route('admin.2fa.atur') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200/70 hover:border-slate-300 transition-colors">
                        <span class="flex items-center gap-2 text-slate-600">
                            <i data-lucide="smartphone" class="w-4 h-4 text-slate-400"></i>
                            <span>Verifikasi Dua Langkah</span>
                        </span>
                        <span class="font-semibold text-slate-800">{{ $user->dua_faktor_aktif_pada ? 'Aktif' : 'Pasang' }}</span>
                    </a>
                </div>
            </x-form.card>

        </div>

    </div>

</div>
