@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div class="space-y-6">

    <!-- FLASH NOTIFICATIONS -->
    @if (session()->has('pesan'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text text-[13px] flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2 duration-200' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-green/10 text-hpanel-green flex items-center justify-center shrink-0' : 'w-7 h-7 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0' }}">
                    <i data-lucide="check" class="w-4 h-4"></i>
                </div>
                <span>{{ session('pesan') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-emerald-500 hover:text-emerald-800 p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-hpanel-red/25 text-hpanel-text text-[13px] flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-800 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2 duration-200' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-red/10 text-hpanel-red flex items-center justify-center shrink-0' : 'w-7 h-7 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0' }}">
                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                </div>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-red p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-rose-500 hover:text-rose-800 p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if($mode === 'tabel')
        <!-- ========================================== -->
        <!-- VIEW MODE: TABEL & DAFTAR PENGGUNA         -->
        <!-- ========================================== -->
        <div wire:key="pengguna-view-tabel" class="space-y-6">

            <!-- 1. HEADER & PRIMARY ACTION (COMPACT PRO COMPONENT) -->
            <x-table.header
                title="Kelola Pengguna CMS"
                subtitle="Manajemen hak akses, role administrator, kredensial login, dan akun pengelola portal website."
                badge="Administrasi Sistem • Manajemen Pengguna"
                icon="users"
                color="idds"
            >
                <x-slot:actions>
                    <div class="flex items-center gap-2.5">
                        <a 
                            href="{{ route('admin.peran') }}" 
                            wire:navigate
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl {{ $hp ? 'bg-white hover:bg-hpanel-purpleLight/30 text-hpanel-purple border border-gray-200 hover:border-hpanel-purple/50 font-semibold text-[13px] shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'sm:px-4 sm:py-2.5 sm:rounded-2xl bg-[#EDF8FF] hover:bg-blue-100 text-[#0049B8] font-bold text-xs uppercase tracking-wider border border-[#B5E1FF]' }} transition-all cursor-pointer"
                        >
                            <i data-lucide="shield-check" class="w-4 h-4 {{ $hp ? '' : 'text-[#0049B8]' }}"></i>
                            <span>Peran & Hak Akses</span>
                        </a>
                        <button 
                            type="button" 
                            wire:click="bukaFormTambah"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl {{ $hp ? 'bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] border border-hpanel-purple shadow-sm' : 'sm:px-5 sm:py-2.5 sm:rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 hover:shadow-lg' }} transition-all cursor-pointer active:scale-95 group"
                        >
                            <i data-lucide="user-plus" class="w-4 h-4 transition-transform group-hover:scale-110 duration-200"></i>
                            <span>Tambah Pengguna Baru</span>
                        </button>
                    </div>
                </x-slot:actions>
            </x-table.header>

            <!-- 2. FULL-WIDTH KPI METRIC STATS (4 Cards Symmetric Grid) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 w-full">
                <x-table.stats-card
                    title="Total Pengguna"
                    :value="number_format($totalPengguna)"
                    unit="User"
                    subtitle="Semua akun terdaftar"
                    icon="users"
                    color="slate"
                    :active="$peranDipilih === 'Semua' && $statusDipilih === 'Semua'"
                    loading-target="resetSemuaFilter, setFilterPeran, setFilterStatus"
                    wire:click="resetSemuaFilter"
                />

                <x-table.stats-card
                    title="Akun Aktif"
                    :value="number_format($totalAktif)"
                    unit="User"
                    subtitle="Bisa login ke CMS"
                    icon="user-check"
                    color="emerald"
                    :pulse="true"
                    :active="$statusDipilih === 'Aktif'"
                    loading-target="setFilterStatus"
                    wire:click="setFilterStatus('Aktif')"
                />

                <x-table.stats-card
                    title="Akun Non-Aktif"
                    :value="number_format($totalNonAktif)"
                    unit="User"
                    subtitle="Akses login ditutup"
                    icon="user-x"
                    color="rose"
                    :active="$statusDipilih === 'Non-Aktif'"
                    loading-target="setFilterStatus"
                    wire:click="setFilterStatus('Non-Aktif')"
                />

                <x-table.stats-card
                    title="Role Admin"
                    :value="number_format($totalAdmin)"
                    unit="Akun"
                    subtitle="Hak akses struktural"
                    icon="shield-check"
                    color="idds"
                    :active="$peranDipilih !== 'Semua'"
                    loading-target="setFilterPeran, resetSemuaFilter"
                    wire:click="$set('peranDipilih', 'Semua')"
                />
            </div>

            <!-- 3. FILTER & SEARCH TOOLBAR -->
            <x-table.filter-bar search-placeholder="Cari nama, email, nomor WhatsApp..." search-model="cari">
                <x-slot:top>

                        <!-- Status Filter Pills -->
                        <div class="inline-flex items-center p-0.5 bg-gray-100 rounded-lg border border-gray-200 gap-1 overflow-x-auto scrollbar-none shrink-0 h-8">
                            <button 
                                type="button"
                                wire:click="setFilterStatus('Semua')" 
                                class="px-2 py-1 rounded-md text-[11.5px] font-medium border transition-all cursor-pointer flex items-center gap-1.5 shrink-0 {{ $statusDipilih === 'Semua' ? ($hp ? 'bg-hpanel-purpleLight text-hpanel-purple border-hpanel-purple/25' : 'bg-[#EDF8FF] text-[#0049B8] border-[#0049B8]/20') : 'text-hpanel-muted border-transparent hover:bg-white hover:text-hpanel-text' }}"
                            >
                                <span>Semua</span>
                                <span class="text-[10.5px] px-1.5 py-0.5 rounded-md font-semibold {{ $statusDipilih === 'Semua' ? ($hp ? 'bg-white text-hpanel-purple' : 'bg-white text-[#0049B8]') : 'bg-slate-200 text-slate-600' }}">{{ $totalPengguna }}</span>
                            </button>
                            <button 
                                type="button"
                                wire:click="setFilterStatus('Aktif')" 
                                class="px-2 py-1 rounded-md text-[11.5px] font-medium border transition-all cursor-pointer flex items-center gap-1.5 shrink-0 {{ $statusDipilih === 'Aktif' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'text-hpanel-muted border-transparent hover:bg-white hover:text-hpanel-text' }}"
                            >
                                <span class="w-1.5 h-1.5 rounded-full {{ $statusDipilih === 'Aktif' ? 'bg-emerald-600' : 'bg-emerald-500' }}"></span>
                                <span>Aktif</span>
                                <span class="text-[10.5px] px-1.5 py-0.5 rounded-md font-semibold {{ $statusDipilih === 'Aktif' ? 'bg-white text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $totalAktif }}</span>
                            </button>
                            <button 
                                type="button"
                                wire:click="setFilterStatus('Non-Aktif')" 
                                class="px-2 py-1 rounded-md text-[11.5px] font-medium border transition-all cursor-pointer flex items-center gap-1.5 shrink-0 {{ $statusDipilih === 'Non-Aktif' ? 'bg-rose-50 text-rose-600 border-rose-200' : 'text-hpanel-muted border-transparent hover:bg-white hover:text-hpanel-text' }}"
                            >
                                <span class="w-1.5 h-1.5 rounded-full {{ $statusDipilih === 'Non-Aktif' ? 'bg-rose-600' : 'bg-rose-500' }}"></span>
                                <span>Non-Aktif</span>
                                <span class="text-[10.5px] px-1.5 py-0.5 rounded-md font-semibold {{ $statusDipilih === 'Non-Aktif' ? 'bg-white text-rose-600' : 'bg-slate-200 text-slate-600' }}">{{ $totalNonAktif }}</span>
                            </button>
                        </div>

                        <!-- Reset Active Filter Pill -->
                        @if($cari || $peranDipilih !== 'Semua' || $statusDipilih !== 'Semua')
                            <button 
                                type="button" 
                                wire:click="resetSemuaFilter"
                                class="inline-flex items-center gap-1.5 h-7 px-2 rounded-lg bg-white hover:bg-rose-50 border border-gray-200 hover:border-rose-200 text-rose-600 text-[11.5px] font-medium transition-all cursor-pointer shrink-0"
                                title="Reset Semua Filter"
                            >
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                <span class="hidden sm:inline">Reset Filter</span>
                            </button>
                        @endif
                </x-slot:top>

                <x-slot:actions>
                        <!-- Role Filter -->
                        <div class="relative">
                            <select 
                                wire:model.live="peranDipilih" 
                                class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'h-10 pl-3 pr-8 bg-slate-50/80 hover:bg-slate-100/80 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] shadow-2xs' }} transition-all cursor-pointer appearance-none"
                            >
                                <option value="Semua">Semua Role</option>
                                @foreach($peranList as $p)
                                    <option value="{{ $p->id }}">{{ $p->nama_peran }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>

                        <!-- Sort By -->
                        <div class="relative">
                            <select wire:model.live="sortField" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'h-10 pl-3 pr-8 bg-slate-50/80 hover:bg-slate-100/80 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] shadow-2xs' }} transition-all cursor-pointer appearance-none">
                                <option value="dibuat_pada">Waktu Daftar</option>
                                <option value="nama_lengkap">Nama Lengkap</option>
                                <option value="email">Email</option>
                                <option value="status_aktif">Status</option>
                            </select>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>

                        <!-- Direction -->
                        <div class="relative">
                            <select wire:model.live="sortDirection" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'h-10 pl-3 pr-8 bg-slate-50/80 hover:bg-slate-100/80 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] shadow-2xs' }} transition-all cursor-pointer appearance-none">
                                <option value="desc">Terbaru</option>
                                <option value="asc">Terlama</option>
                            </select>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>

                        <!-- Per Page -->
                        <div class="relative">
                            <select wire:model.live="perPage" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'h-10 pl-3 pr-7 bg-slate-50/80 hover:bg-slate-100/80 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] shadow-2xs' }} transition-all cursor-pointer appearance-none">
                                <option value="10">10 / hal</option>
                                <option value="20">20 / hal</option>
                                <option value="50">50 / hal</option>
                            </select>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>

                        <!-- View Switcher (Clean Segmented Control) -->
                        <div 
                            x-data="{
                                mode: localStorage.getItem('kormi_pengguna_view') || @js($tampilanMode),
                                setMode(val) {
                                    this.mode = val;
                                    localStorage.setItem('kormi_pengguna_view', val);
                                    $wire.set('tampilanMode', val);
                                }
                            }"
                            x-init="
                                if (localStorage.getItem('kormi_pengguna_view') && localStorage.getItem('kormi_pengguna_view') !== @js($tampilanMode)) {
                                    $wire.set('tampilanMode', localStorage.getItem('kormi_pengguna_view'));
                                }
                            "
                            class="{{ $hp ? 'inline-flex items-center p-0.5 bg-gray-100 rounded-lg border border-gray-200 gap-0.5 shrink-0 h-8' : 'inline-flex items-center p-1 bg-slate-100/90 rounded-2xl border border-slate-200/80 gap-1 shrink-0 h-10 shadow-2xs' }}"
                        >
                            <button 
                                type="button" 
                                @click="setMode('tabel')" 
                                :class="mode === 'tabel' ? '{{ $hp ? 'bg-white text-hpanel-purple shadow-sm border border-gray-200' : 'bg-white text-[#0049B8] shadow-xs border border-slate-200/90' }}' : '{{ $hp ? 'text-hpanel-muted hover:text-hpanel-text hover:bg-white border border-transparent' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 border border-transparent' }}'"
                                class="{{ $hp ? 'h-6 px-2 rounded-md text-[11px] font-medium' : 'h-8 px-2.5 rounded-xl text-xs font-bold' }} transition-all cursor-pointer flex items-center gap-1.5"
                                title="Tampilan Tabel"
                            >
                                <i data-lucide="list" class="{{ $hp ? 'w-3.5 h-3.5' : 'w-4 h-4' }}"></i>
                                <span class="hidden sm:inline text-[11px]">Tabel</span>
                            </button>
                            <button 
                                type="button" 
                                @click="setMode('grid')" 
                                :class="mode === 'grid' ? '{{ $hp ? 'bg-white text-hpanel-purple shadow-sm border border-gray-200' : 'bg-white text-[#0049B8] shadow-xs border border-slate-200/90' }}' : '{{ $hp ? 'text-hpanel-muted hover:text-hpanel-text hover:bg-white border border-transparent' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 border border-transparent' }}'"
                                class="{{ $hp ? 'h-6 px-2 rounded-md text-[11px] font-medium' : 'h-8 px-2.5 rounded-xl text-xs font-bold' }} transition-all cursor-pointer flex items-center gap-1.5"
                                title="Tampilan Grid"
                            >
                                <i data-lucide="layout-grid" class="{{ $hp ? 'w-3.5 h-3.5' : 'w-4 h-4' }}"></i>
                                <span class="hidden sm:inline text-[11px]">Grid</span>
                            </button>
                        </div>
                </x-slot:actions>
            </x-table.filter-bar>

            <!-- 4. FLOATING BULK ACTIONS BAR -->
            <x-table.bulk-bar :count="count($selectedUsers)" label="Pengguna dipilih" reset-action="$set('selectedUsers', [])">
                <button 
                    type="button" 
                    wire:click="bulkEnableLogin" 
                    class="{{ $hp ? 'px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[12px] font-semibold text-hpanel-green hover:border-hpanel-green/50 hover:bg-hpanel-green/5 transition-all cursor-pointer flex items-center gap-1.5 shadow-sm' : 'px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 shadow-xs' }}"
                >
                    <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                    <span>Enable Login</span>
                </button>

                <button 
                    type="button" 
                    wire:click="bulkDisableLogin" 
                    wire:confirm="Nonaktifkan akses login untuk akun pengguna terpilih?"
                    class="{{ $hp ? 'px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[12px] font-semibold text-hpanel-text hover:border-gray-300 hover:bg-gray-50 transition-all cursor-pointer flex items-center gap-1.5 shadow-sm' : 'px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 shadow-xs' }}"
                >
                    <i data-lucide="user-x" class="w-3.5 h-3.5"></i>
                    <span>Disable Login</span>
                </button>

                <button 
                    type="button" 
                    wire:click="bukaModalBulkResetPassword" 
                    class="{{ $hp ? 'px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[12px] font-semibold text-hpanel-purple hover:border-hpanel-purple/50 hover:bg-hpanel-purpleLight/30 transition-all cursor-pointer flex items-center gap-1.5 shadow-sm' : 'px-3 py-1.5 rounded-xl bg-[#0049B8] hover:bg-[#003580] text-white text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 shadow-xs' }}"
                >
                    <i data-lucide="key" class="w-3.5 h-3.5"></i>
                    <span>Reset Password</span>
                </button>

                <button 
                    type="button" 
                    wire:click="bulkHapus" 
                    wire:confirm="Yakin ingin menghapus seluruh akun pengguna terpilih secara permanen?"
                    class="{{ $hp ? 'px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[12px] font-semibold text-hpanel-red hover:border-hpanel-red/50 hover:bg-hpanel-red/5 transition-all cursor-pointer flex items-center gap-1.5 shadow-sm' : 'px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 shadow-xs' }}"
                >
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    <span>Hapus Terpilih</span>
                </button>
            </x-table.bulk-bar>

            <!-- 5. CONTENT (DATATABLE & GRID CARDS) -->
            @if($tampilanMode === 'tabel')
                <x-table.card>
                    <x-table.table loading-target="cari, peranDipilih, statusDipilih, sortField, sortDirection, perPage, gotoPage, nextPage, previousPage">
                        <x-table.thead>
                            <tr>
                                <x-table.th align="center" class="w-12 !px-3" compact>
                                    <input 
                                        type="checkbox" 
                                        wire:model.live="selectAll" 
                                        class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-[#0049B8] focus:ring-[#0049B8] cursor-pointer border-slate-300' }}"
                                    >
                                </x-table.th>
                                <x-table.th 
                                    compact
                                    sortable 
                                    sort-field="nama_lengkap" 
                                    :current-sort="$sortField" 
                                    :current-direction="$sortDirection"
                                >
                                    Profil & Akun
                                </x-table.th>
                                <x-table.th compact>Role & Wewenang</x-table.th>
                                <x-table.th compact>Kontak WhatsApp</x-table.th>
                                <x-table.th 
                                    compact
                                    align="center"
                                    sortable 
                                    sort-field="status_aktif" 
                                    :current-sort="$sortField" 
                                    :current-direction="$sortDirection"
                                >
                                    Status Akun
                                </x-table.th>
                                <x-table.th 
                                    compact
                                    sortable 
                                    sort-field="dibuat_pada" 
                                    :current-sort="$sortField" 
                                    :current-direction="$sortDirection"
                                >
                                    Terdaftar
                                </x-table.th>
                                <x-table.th compact align="center" class="w-44">Tindakan</x-table.th>
                            </tr>
                        </x-table.thead>

                        <x-table.tbody>
                            @forelse($penggunaList as $user)
                                <x-table.tr :selected="in_array((string)$user->id, $selectedUsers)" class="{{ $hp ? 'hover:bg-[#FAFBFD]' : 'hover:bg-slate-50/80' }} transition-colors group">
                                    <!-- Checkbox -->
                                    <x-table.td align="center" class="!px-3 py-3" compact>
                                        <input 
                                            type="checkbox" 
                                            value="{{ (string) $user->id }}"
                                            wire:model.live="selectedUsers" 
                                            class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-[#0049B8] focus:ring-[#0049B8] cursor-pointer border-slate-300' }}"
                                        >
                                    </x-table.td>

                                    <!-- User Info & Avatar -->
                                    <x-table.td compact class="py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="relative shrink-0">
                                                <div class="{{ $hp ? 'w-9 h-9 rounded-lg bg-hpanel-purpleLight text-hpanel-purple border-gray-200' : 'w-10 h-10 rounded-2xl bg-gradient-to-br from-slate-100 to-slate-200/90 text-slate-700 border-slate-200/90' }} font-bold text-xs flex items-center justify-center border overflow-hidden shadow-2xs group-hover:border-[#0049B8]/40 transition-all">
                                                    @if($user->foto_profil_url)
                                                        <img src="{{ $user->foto_profil_url }}" alt="{{ $user->nama_lengkap }}" class="w-full h-full object-cover">
                                                    @else
                                                        <span class="{{ $hp ? 'text-hpanel-purple font-semibold' : 'text-[#0049B8] bg-[#EDF8FF] font-extrabold' }} w-full h-full flex items-center justify-center tracking-tight">{{ strtoupper(substr($user->nama_lengkap, 0, 2)) }}</span>
                                                    @endif
                                                </div>
                                                <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full border-2 border-white shadow-xs {{ $user->status_aktif ? 'bg-emerald-500' : 'bg-slate-300' }}" title="{{ $user->status_aktif ? 'Akun Aktif' : 'Akun Non-Aktif' }}"></span>
                                            </div>

                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="{{ $hp ? 'font-semibold text-hpanel-text text-[13px] group-hover:text-hpanel-purple' : 'font-extrabold text-slate-800 text-xs group-hover:text-[#0049B8]' }} tracking-tight transition-colors truncate">
                                                        {{ $user->nama_lengkap }}
                                                    </span>
                                                    @if(auth()->id() === $user->id)
                                                        <span class="{{ $hp ? 'inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-medium bg-hpanel-purpleLight text-hpanel-purple border border-[var(--cms-border-light)]' : 'inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-black bg-[#EDF8FF] text-[#0049B8] border border-[#B5E1FF]' }}">Anda</span>
                                                    @endif
                                                </div>
                                                <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted' : 'text-[11px] text-slate-400' }} mt-0.5 flex items-center gap-1.5 font-normal truncate">
                                                    <i data-lucide="mail" class="w-3 h-3 {{ $hp ? 'text-hpanel-muted/70' : 'text-slate-400/80' }} shrink-0"></i>
                                                    <span class="truncate {{ $hp ? 'hover:text-hpanel-text' : 'hover:text-slate-600' }} transition-colors font-mono">{{ $user->email }}</span>
                                                </p>
                                            </div>
                                        </div>
                                    </x-table.td>

                                    <!-- Role -->
                                    <x-table.td compact class="py-3">
                                        @php
                                            $peranNama = $user->peran->nama_peran ?? 'Pengguna';
                                            $roleBadge = match($peranNama) {
                                                'Super Admin' => 'bg-purple-50 text-purple-700 border-purple-200/90 shadow-2xs',
                                                'Admin', 'Admin KORCAM', 'Admin INORGA' => 'bg-blue-50 text-blue-700 border-blue-200/90 shadow-2xs',
                                                'Editor Konten' => 'bg-amber-50 text-amber-700 border-amber-200/90 shadow-2xs',
                                                default => 'bg-slate-50 text-slate-600 border-slate-200'
                                            };
                                        @endphp
                                        <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10.5px] font-semibold tracking-normal border' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider border' }} {{ $roleBadge }}">
                                            <span class="w-1.5 h-1.5 rounded-full bg-current opacity-80"></span>
                                            <span>{{ $peranNama }}</span>
                                        </span>
                                    </x-table.td>

                                    <!-- Telepon -->
                                    <x-table.td compact class="py-3">
                                        @if($user->nomor_telepon)
                                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $user->nomor_telepon) }}" target="_blank" class="{{ $hp ? 'inline-flex items-center gap-1.5 text-[12px] text-hpanel-text hover:text-[#00876F]' : 'inline-flex items-center gap-1.5 text-xs text-slate-600 hover:text-emerald-600' }} transition-colors group/tel font-medium" title="Kirim Pesan WhatsApp">
                                                <div class="{{ $hp ? 'w-5 h-5 rounded-md bg-[#F3FBF9] text-[#00876F] border-[#CFEDE4]' : 'w-5 h-5 rounded-md bg-emerald-50 text-emerald-600 border-emerald-100' }} flex items-center justify-center shrink-0 border group-hover/tel:bg-emerald-600 group-hover/tel:text-white transition-all">
                                                    <i data-lucide="phone" class="w-2.5 h-2.5"></i>
                                                </div>
                                                <span class="font-mono {{ $hp ? 'text-[11.5px]' : 'text-[11px]' }}">{{ $user->nomor_telepon }}</span>
                                            </a>
                                        @else
                                            <span class="text-slate-300 text-xs font-mono">-</span>
                                        @endif
                                    </x-table.td>

                                    <!-- Status -->
                                    <x-table.td align="center" compact class="py-3">
                                        <button 
                                            type="button" 
                                            wire:click="toggleStatus('{{ $user->id }}')" 
                                            class="{{ $hp ? 'inline-flex items-center gap-1.5 text-[12.5px] font-medium text-hpanel-text hover:text-hpanel-purple transition-colors cursor-pointer' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold tracking-wide transition-all cursor-pointer border shadow-2xs ' . ($user->status_aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80 hover:bg-emerald-100 hover:border-emerald-300' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200/80 hover:border-slate-300') }}"
                                            title="Klik untuk mengubah status aktif akun"
                                        >
                                            @if($hp)
                                                <i data-lucide="{{ $user->status_aktif ? 'check-circle-2' : 'x-circle' }}" class="w-3.5 h-3.5 shrink-0 {{ $user->status_aktif ? 'text-hpanel-green' : 'text-hpanel-red' }}"></i>
                                            @else
                                                <span class="w-1.5 h-1.5 rounded-full {{ $user->status_aktif ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                                            @endif
                                            <span>{{ $user->status_aktif ? 'Aktif' : 'Non-Aktif' }}</span>
                                        </button>
                                    </x-table.td>

                                    <!-- Tanggal Terdaftar -->
                                    <x-table.td compact class="py-3">
                                        <div class="flex flex-col">
                                            <span class="{{ $hp ? 'text-[12px] text-hpanel-text font-medium' : 'text-[11px] text-slate-700 font-bold' }} leading-tight flex items-center gap-1">
                                                <i data-lucide="calendar" class="w-3 h-3 {{ $hp ? 'text-hpanel-muted' : 'text-slate-400' }}"></i>
                                                {{ \Carbon\Carbon::parse($user->dibuat_pada)->format('d M Y') }}
                                            </span>
                                            <span class="{{ $hp ? 'text-[11px] text-hpanel-muted' : 'text-[10px] text-slate-400' }} font-normal mt-0.5 pl-4">
                                                {{ \Carbon\Carbon::parse($user->dibuat_pada)->format('H:i') }} WIB
                                            </span>
                                        </div>
                                    </x-table.td>

                                    <!-- Actions -->
                                    <x-table.td align="center" compact class="py-3">
                                        <div class="{{ $hp ? 'inline-flex items-center justify-center gap-1' : 'inline-flex items-center justify-center p-1 bg-slate-50/80 border border-slate-200/80 rounded-2xl gap-1 shadow-2xs' }}">
                                            @if(auth()->id() !== $user->id)
                                                <button 
                                                    type="button" 
                                                    wire:click="impersonate('{{ $user->id }}')" 
                                                    wire:confirm="Masuk (Autologin / Impersonate) sebagai '{{ $user->nama_lengkap }}' ({{ $user->peran->nama_peran ?? 'Pengguna' }})?"
                                                    class="{{ $hp ? 'h-8 px-2.5 rounded-lg text-hpanel-purple bg-white hover:bg-gray-50 border border-gray-200 hover:border-hpanel-purple font-medium text-[11.5px]' : 'h-8 px-2.5 rounded-xl text-emerald-700 bg-white hover:bg-emerald-600 hover:text-white border border-emerald-200/90 text-xs font-bold shadow-2xs' }} transition-all cursor-pointer flex items-center gap-1.5 active:scale-95 group/login"
                                                    title="Masuk sebagai akun ini (Impersonate / Autologin)"
                                                >
                                                    <i data-lucide="log-in" class="w-3.5 h-3.5 {{ $hp ? 'text-hpanel-purple' : 'text-emerald-600 group-hover/login:text-white' }} transition-colors"></i>
                                                    <span>Login</span>
                                                </button>
                                            @endif

                                            <button 
                                                type="button" 
                                                wire:click="bukaFormEdit('{{ $user->id }}')" 
                                                class="{{ $hp ? 'w-8 h-8 rounded-lg bg-white text-hpanel-muted hover:text-hpanel-purple hover:bg-gray-50 border border-gray-200 hover:border-hpanel-purple' : 'w-8 h-8 rounded-xl bg-white text-slate-600 hover:text-[#0049B8] hover:bg-blue-50 border border-slate-200/90 hover:border-blue-200' }} transition-all cursor-pointer flex items-center justify-center shadow-2xs active:scale-95"
                                                title="Edit Pengguna"
                                            >
                                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                            </button>

                                            <button 
                                                type="button" 
                                                wire:click="bukaModalResetPassword('{{ $user->id }}')" 
                                                class="{{ $hp ? 'w-8 h-8 rounded-lg bg-white text-hpanel-muted hover:text-amber-600 hover:bg-amber-50 border border-gray-200 hover:border-amber-300' : 'w-8 h-8 rounded-xl bg-white text-slate-600 hover:text-amber-600 hover:bg-amber-50 border border-slate-200/90 hover:border-amber-200' }} transition-all cursor-pointer flex items-center justify-center shadow-2xs active:scale-95"
                                                title="Reset Kata Sandi"
                                            >
                                                <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
                                            </button>

                                            @if(auth()->id() !== $user->id)
                                                <button 
                                                    type="button" 
                                                    wire:click="hapus('{{ $user->id }}')" 
                                                    wire:confirm="Yakin ingin menghapus pengguna '{{ $user->nama_lengkap }}'?" 
                                                    class="{{ $hp ? 'w-8 h-8 rounded-lg bg-white text-hpanel-muted hover:text-[#D63163] hover:bg-[#FDECF1] border border-gray-200 hover:border-[#F6CBDA]' : 'w-8 h-8 rounded-xl bg-white text-slate-600 hover:text-rose-600 hover:bg-rose-50 border border-slate-200/90 hover:border-rose-200' }} transition-all cursor-pointer flex items-center justify-center shadow-2xs active:scale-95"
                                                    title="Hapus Pengguna"
                                                >
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </x-table.td>
                                </x-table.tr>
                            @empty
                                <x-table.empty 
                                    colspan="7" 
                                    icon="users" 
                                    title="Belum ada pengguna ditemukan" 
                                    description="Silakan sesuaikan kata kunci pencarian atau tambah akun administrator baru."
                                    reset-action="resetSemuaFilter"
                                />
                            @endforelse
                        </x-table.tbody>
                    </x-table.table>

                    @if($penggunaList->hasPages())
                        <div class="{{ $hp ? 'px-5 py-3 border-t border-gray-100 bg-white' : 'px-5 py-3.5 border-t border-slate-100 bg-slate-50/50' }}">
                            {{ $penggunaList->links() }}
                        </div>
                    @endif
                </x-table.card>
            @else
                <!-- Grid View Mode -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @forelse($penggunaList as $user)
                        @php
                            $peranNama = $user->peran->nama_peran ?? 'Pengguna';
                            $roleBadge = match($peranNama) {
                                'Super Admin' => 'bg-purple-50 text-purple-700 border-purple-200/90 shadow-2xs',
                                'Admin', 'Admin KORCAM', 'Admin INORGA' => 'bg-blue-50 text-blue-700 border-blue-200/90 shadow-2xs',
                                'Editor Konten' => 'bg-amber-50 text-amber-700 border-amber-200/90 shadow-2xs',
                                default => 'bg-slate-50 text-slate-600 border-slate-200'
                            };
                        @endphp
                        <div wire:key="grid-user-{{ $user->id }}" class="bg-white rounded-3xl border border-slate-200/80 shadow-[0_2px_12px_-2px_rgba(0,0,0,0.04)] hover:shadow-[0_8px_24px_-4px_rgba(0,0,0,0.08)] transition-all p-5 flex flex-col justify-between group {{ in_array((string)$user->id, $selectedUsers) ? 'ring-2 ring-[#0049B8] bg-blue-50/20' : '' }}">
                            <div>
                                <div class="flex items-start justify-between gap-3 mb-4">
                                    <div class="flex items-center gap-2">
                                        <input 
                                            type="checkbox" 
                                            value="{{ (string) $user->id }}"
                                            wire:model.live="selectedUsers" 
                                            class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-[#0049B8] focus:ring-[#0049B8] cursor-pointer shadow-2xs border-slate-300' }}"
                                        >
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider border {{ $roleBadge }}">
                                            <span class="w-1.5 h-1.5 rounded-full bg-current opacity-80"></span>
                                            <span>{{ $peranNama }}</span>
                                        </span>
                                    </div>

                                    <button 
                                        type="button" 
                                        wire:click="toggleStatus('{{ $user->id }}')" 
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider border transition-all cursor-pointer shadow-2xs {{ $user->status_aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}"
                                        title="Ubah Status Akun"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full {{ $user->status_aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <span>{{ $user->status_aktif ? 'Aktif' : 'Non-Aktif' }}</span>
                                    </button>
                                </div>

                                <div class="flex items-center gap-3.5 mb-4">
                                    <div class="w-13 h-13 rounded-2xl bg-[#EDF8FF] text-[#0049B8] font-black text-sm flex items-center justify-center shrink-0 border border-[#B5E1FF] overflow-hidden shadow-2xs group-hover:scale-105 transition-transform">
                                        @if($user->foto_profil_url)
                                            <img src="{{ $user->foto_profil_url }}" alt="{{ $user->nama_lengkap }}" class="w-full h-full object-cover">
                                        @else
                                            <span>{{ strtoupper(substr($user->nama_lengkap, 0, 2)) }}</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <h3 class="text-sm font-extrabold text-slate-900 group-hover:text-[#0049B8] transition-colors truncate">{{ $user->nama_lengkap }}</h3>
                                            @if(auth()->id() === $user->id)
                                                <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold bg-[#EDF8FF] text-[#0049B8] border border-[#B5E1FF]">Anda</span>
                                            @endif
                                        </div>
                                        <span class="text-xs text-slate-400 font-mono font-medium truncate block mt-0.5" title="{{ $user->email }}">{{ $user->email }}</span>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-slate-100 space-y-1.5 text-xs text-slate-500">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-slate-400 flex items-center gap-1.5 text-[11px]">
                                            <i data-lucide="phone" class="w-3.5 h-3.5 text-slate-400"></i>
                                            WhatsApp
                                        </span>
                                        @if($user->nomor_telepon)
                                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $user->nomor_telepon) }}" target="_blank" class="font-mono text-[11px] text-emerald-600 hover:text-emerald-700 font-bold flex items-center gap-1">
                                                <span>{{ $user->nomor_telepon }}</span>
                                                <i data-lucide="external-link" class="w-3 h-3"></i>
                                            </a>
                                        @else
                                            <span class="text-slate-300 font-mono text-[11px]">-</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-slate-400 flex items-center gap-1.5 text-[11px]">
                                            <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                                            Terdaftar
                                        </span>
                                        <span class="text-slate-700 font-medium text-[11px]">{{ \Carbon\Carbon::parse($user->dibuat_pada)->format('d M Y') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-end gap-1.5">
                                @if(auth()->id() !== $user->id)
                                    <button 
                                        type="button" 
                                        wire:click="impersonate('{{ $user->id }}')" 
                                        wire:confirm="Masuk (Autologin / Impersonate) sebagai '{{ $user->nama_lengkap }}' ({{ $user->peran->nama_peran ?? 'Pengguna' }})?"
                                        class="{{ $hp ? 'h-8 px-2.5 rounded-lg bg-white border border-gray-200 text-hpanel-green hover:border-hpanel-green/50 hover:bg-hpanel-green/5 transition-colors cursor-pointer flex items-center gap-1 text-[11.5px] font-semibold' : 'h-8 px-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-600 hover:text-white transition-all cursor-pointer flex items-center gap-1 text-[11px] font-bold shadow-2xs active:scale-95' }}" 
                                        title="Masuk sebagai akun ini (Impersonate / Autologin)"
                                    >
                                        <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                                        <span>Login</span>
                                    </button>
                                @endif
                                <button wire:click="bukaFormEdit('{{ $user->id }}')" title="Edit Pengguna" class="w-8 h-8 rounded-xl bg-slate-50 border border-slate-200/90 text-slate-600 hover:bg-[#EDF8FF] hover:text-[#0049B8] hover:border-blue-200 transition-all cursor-pointer flex items-center justify-center shadow-2xs active:scale-95">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </button>
                                <button wire:click="bukaModalResetPassword('{{ $user->id }}')" title="Reset Password" class="w-8 h-8 rounded-xl bg-slate-50 border border-slate-200/90 text-slate-600 hover:bg-amber-50 hover:text-amber-600 hover:border-amber-200 transition-all cursor-pointer flex items-center justify-center shadow-2xs active:scale-95">
                                    <i data-lucide="key" class="w-3.5 h-3.5"></i>
                                </button>
                                @if(auth()->id() !== $user->id)
                                    <button wire:click="hapus('{{ $user->id }}')" wire:confirm="Yakin ingin menghapus pengguna ini?" title="Hapus Pengguna" class="w-8 h-8 rounded-xl bg-slate-50 border border-slate-200/90 text-slate-600 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 transition-all cursor-pointer flex items-center justify-center shadow-2xs active:scale-95">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-16 text-center bg-white rounded-3xl border border-slate-200 shadow-2xs">
                            <div class="w-14 h-14 rounded-2xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                <i data-lucide="users" class="w-7 h-7 text-slate-400"></i>
                            </div>
                            <h4 class="text-sm font-bold text-slate-700">Belum ada data pengguna yang sesuai</h4>
                            <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">Coba sesuaikan kata kunci pencarian atau reset filter yang sedang aktif.</p>
                            <div class="mt-4 flex items-center justify-center gap-2">
                                <button type="button" wire:click="resetSemuaFilter" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer transition-colors">
                                    Reset Filter
                                </button>
                                <button type="button" wire:click="bukaFormTambah" class="px-4 py-2 rounded-xl bg-[#0049B8] hover:bg-[#003580] text-white font-bold text-xs cursor-pointer shadow-xs transition-colors">
                                    + Tambah Pengguna
                                </button>
                            </div>
                        </div>
                    @endforelse
                </div>

                <div class="mt-4">
                    {{ $penggunaList->links() }}
                </div>
            @endif

        </div>

    @elseif($mode === 'form')
        <!-- ========================================== -->
        <!-- VIEW MODE: IN-PAGE FORM PENGGUNA (UI KIT)  -->
        <!-- ========================================== -->
        <div wire:key="pengguna-view-form" class="space-y-6 animate-in fade-in duration-150 max-w-7xl mx-auto">
            <!-- 1. FORM HEADER BANNER -->
            <x-form.header
                :title="$penggunaId ? 'Edit Data Pengguna CMS' : 'Registrasi Akun Pengguna Baru'"
                subtitle="Atur identitas akun, role hak akses, nomor kontak WhatsApp, dan kata sandi login."
                :badge="$penggunaId ? 'Mode Edit Akun' : 'Akun Baru'"
                icon="user"
            />

            <!-- 2. MAIN FORM CONTENT (2 Columns: 8 cols Metadata + 4 cols Foto & Info) -->
            <form wire:submit.prevent="simpan" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Left Column (8 cols): Data Akun & Akses -->
                    <div class="lg:col-span-8 space-y-6">
                        <x-form.card 
                            title="Informasi Akun & Kredensial" 
                            subtitle="Identitas nama, email login, nomor kontak WhatsApp, dan hak akses."
                            icon="user-check"
                        >
                            <!-- Nama Lengkap -->
                            <x-form.field label="Nama Lengkap Pengguna" name="nama_lengkap" :required="true">
                                <x-form.input 
                                    name="nama_lengkap" 
                                    wire:model="nama_lengkap" 
                                    placeholder="Contoh: Budi Santoso, S.Pd." 
                                    size="lg"
                                    class="font-black text-slate-900"
                                />
                            </x-form.field>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- Email -->
                                <x-form.field label="Alamat Email Login" name="email" :required="true">
                                    <x-form.input 
                                        type="email" 
                                        name="email" 
                                        wire:model="email" 
                                        placeholder="nama@kormikabbdg.or.id" 
                                        icon="mail"
                                    />
                                </x-form.field>

                                <!-- Nomor Telepon -->
                                <x-form.field label="Nomor Telepon / WhatsApp" name="nomor_telepon">
                                    <x-form.input 
                                        type="tel" 
                                        name="nomor_telepon" 
                                        wire:model="nomor_telepon" inputmode="numeric" data-saring="telepon"
                                        placeholder="08123456789" 
                                        icon="phone"
                                    />
                                </x-form.field>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- Role / Hak Akses -->
                                <x-form.field label="Peran / Hak Akses (Role)" name="peran_id" :required="true">
                                    <x-form.select name="peran_id" wire:model="peran_id">
                                        <option value="">-- Pilih Peran --</option>
                                        @foreach($peranList as $p)
                                            <option value="{{ $p->id }}">{{ $p->nama_peran }}</option>
                                        @endforeach
                                    </x-form.select>
                                </x-form.field>

                                <!-- Kata Sandi -->
                                <x-form.field 
                                    :label="$penggunaId ? 'Kata Sandi Baru (Kosongkan jika tetap)' : 'Kata Sandi Login'" 
                                    name="kata_sandi" 
                                    :required="!$penggunaId"
                                >
                                    <div class="relative">
                                        <x-form.input 
                                            :type="$showPassword ? 'text' : 'password'" 
                                            name="kata_sandi" 
                                            wire:model="kata_sandi" 
                                            :placeholder="$penggunaId ? 'Biarkan kosong bila tidak berubah' : 'Minimal 6 karakter'" 
                                            icon="lock"
                                        />
                                        <button 
                                            type="button" 
                                            wire:click="toggleShowPassword" 
                                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer z-10"
                                        >
                                            <i data-lucide="{{ $showPassword ? 'eye-off' : 'eye' }}" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                </x-form.field>
                            </div>

                            <!-- Status Aktif Toggle -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                                <div class="space-y-0.5">
                                    <label for="statusAktifPengguna" class="text-xs font-black text-slate-900 cursor-pointer">Status Akun Aktif</label>
                                    <p class="text-xs text-slate-500">Pengguna dengan status aktif dapat masuk ke dashboard CMS KORMI.</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" id="statusAktifPengguna" wire:model="status_aktif" class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#0049B8]"></div>
                                </label>
                            </div>
                        </x-form.card>
                    </div>

                    <!-- Right Column (4 cols): Foto Profil & Guide -->
                    <div class="lg:col-span-4 space-y-6">
                        <!-- Foto Profil Card -->
                        <x-form.card 
                            title="Foto Profil Pengguna" 
                            subtitle="Visual avatar akun pengelola CMS."
                            icon="image"
                        >
                            <x-form.image-upload
                                :upload="$uploadFotoProfil"
                                :saved-path="$foto_profil"
                                name="uploadFotoProfil"
                                input-id="uploadFotoProfilPengguna"
                                empty-title="Unggah Foto Profil"
                                empty-subtitle="Format JPG, PNG, WEBP (Maksimal 5MB)"
                                :max-size-m-b="5"
                                aspect-ratio="h-48 sm:h-56"
                            />
                        </x-form.card>

                        <!-- Guide Information Card -->
                        <div class="bg-gradient-to-br from-[#EDF8FF] to-blue-50/60 border border-[#B5E1FF]/80 rounded-3xl p-5 sm:p-6 space-y-4 shadow-2xs">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-white text-[#0049B8] border border-[#B5E1FF] flex items-center justify-center shrink-0 shadow-2xs">
                                    <i data-lucide="shield-check" class="w-5 h-5 text-[#0049B8]"></i>
                                </div>
                                <div>
                                    <h4 class="text-xs font-black text-[#0049B8] uppercase tracking-wider">Keamanan Akun CMS</h4>
                                    <p class="text-[11px] text-slate-500 font-medium">Standar Enkripsi & Wewenang</p>
                                </div>
                            </div>
                            <div class="space-y-2.5 text-xs text-slate-600 leading-relaxed pt-2 border-t border-[#B5E1FF]/60 font-medium">
                                <div class="flex items-start gap-2">
                                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 mt-0.5 shrink-0"></i>
                                    <span>Kata sandi dienkripsi menggunakan hashing Bcrypt yang aman.</span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 mt-0.5 shrink-0"></i>
                                    <span>Email harus unik dan digunakan sebagai kredensial autentikasi.</span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 mt-0.5 shrink-0"></i>
                                    <span>Nomor WhatsApp digunakan untuk komunikasi notifikasi sistem.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. ACTION BAR -->
                <x-form.action-bar>
                    <x-form.button 
                        type="button" 
                        variant="secondary" 
                        wire:click="kembaliKeTabel"
                    >
                        Batal
                    </x-form.button>

                    <x-form.button 
                        type="submit" 
                        variant="primary" 
                        icon="save" 
                        loading-target="simpan"
                    >
                        {{ $penggunaId ? 'Perbarui Pengguna' : 'Simpan Pengguna' }}
                    </x-form.button>
                </x-form.action-bar>
            </form>
        </div>
    @endif

    <!-- MODAL SINGLE RESET PASSWORD -->
    @if($tampilkanModalReset)
        <x-ui.dialog
            title="Reset Kata Sandi"
            :subtitle="'Pengguna: ' . $resetUserName"
            max-width="max-w-[480px]"
            on-close="kembaliKeTabel">
                <div class="space-y-4">
                    <div>
                        <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 mb-1.5' }}">Kata Sandi Baru yang Dihasilkan</label>
                        <div class="relative" x-data="{ copied: false }">
                            <input 
                                type="text" 
                                id="inputResetPasswordBaru"
                                wire:model="resetPasswordBaru" 
                                class="{{ $hp ? 'w-full h-10 pl-3.5 pr-24 bg-amber-50/70 border border-amber-200/90 rounded-xl text-[13px] font-mono font-medium text-amber-950 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20' : 'w-full pl-4 pr-24 py-3 bg-amber-50/70 border border-amber-200/90 rounded-2xl text-sm font-mono font-bold text-amber-950 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20 shadow-2xs' }}"
                            >
                            <button 
                                type="button" 
                                @click="
                                    navigator.clipboard.writeText($wire.resetPasswordBaru);
                                    copied = true;
                                    setTimeout(() => copied = false, 2000);
                                "
                                class="{{ $hp ? 'absolute right-2 top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-lg bg-white hover:bg-amber-100 border border-amber-200 text-amber-800 text-[12px] font-semibold' : 'absolute right-2 top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-xl bg-white hover:bg-amber-100 border border-amber-200 text-amber-800 text-xs font-bold shadow-2xs' }} transition-all cursor-pointer flex items-center gap-1 active:scale-95"
                            >
                                <i :data-lucide="copied ? 'check' : 'copy'" class="w-3.5 h-3.5"></i>
                                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>
                        </div>
                        <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted mt-2' : 'text-[11px] text-slate-400 mt-2' }} flex items-center gap-1">
                            <i data-lucide="info" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                            <span>Salin dan berikan password baru ini secara aman kepada pengguna terkait.</span>
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-5">
                        <button 
                            type="button" 
                            wire:click="kembaliKeTabel" 
                            class="{{ $hp ? 'h-9 px-4 bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text rounded-lg font-semibold text-[13px]' : 'px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs' }} cursor-pointer transition-colors active:scale-95"
                        >
                            Batal
                        </button>
                        <button 
                            type="button" 
                            wire:click="simpanResetPassword" 
                            class="{{ $hp ? 'h-9 px-4 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-semibold text-[13px] shadow-sm' : 'px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-extrabold text-xs shadow-md shadow-amber-600/20' }} cursor-pointer transition-all active:scale-95 flex items-center gap-1.5"
                        >
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>Terapkan Password</span>
                        </button>
                    </div>
                </div>
        </x-ui.dialog>
    @endif

    <!-- MODAL BULK RESET PASSWORD -->
    @if($tampilkanModalBulkReset)
        <x-ui.dialog
            title="Reset Password Massal"
            :subtitle="'Untuk ' . count($selectedUsers) . ' akun yang dipilih'"
            max-width="max-w-[480px]"
            on-close="kembaliKeTabel">
                <div class="space-y-4">
                    <div>
                        <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 mb-1.5' }}">Kata Sandi Baru Massal</label>
                        <div class="relative" x-data="{ copied: false }">
                            <input 
                                type="text" 
                                wire:model="bulkPasswordBaru" 
                                placeholder="Minimal 6 karakter"
                                class="{{ $hp ? 'w-full h-10 pl-3.5 pr-24 bg-amber-50/70 border border-amber-200/90 rounded-xl text-[13px] font-mono font-medium text-amber-950 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20' : 'w-full pl-4 pr-24 py-3 bg-amber-50/70 border border-amber-200/90 rounded-2xl text-sm font-mono font-bold text-amber-950 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20 shadow-2xs' }}"
                            >
                            <button 
                                type="button" 
                                @click="
                                    navigator.clipboard.writeText($wire.bulkPasswordBaru);
                                    copied = true;
                                    setTimeout(() => copied = false, 2000);
                                "
                                class="{{ $hp ? 'absolute right-2 top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-lg bg-white hover:bg-amber-100 border border-amber-200 text-amber-800 text-[12px] font-semibold' : 'absolute right-2 top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-xl bg-white hover:bg-amber-100 border border-amber-200 text-amber-800 text-xs font-bold shadow-2xs' }} transition-all cursor-pointer flex items-center gap-1 active:scale-95"
                            >
                                <i :data-lucide="copied ? 'check' : 'copy'" class="w-3.5 h-3.5"></i>
                                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>
                        </div>
                        @error('bulkPasswordBaru') <span class="{{ $hp ? 'text-[11.5px] text-hpanel-red font-medium mt-1.5 block' : 'text-[11px] text-rose-500 font-semibold mt-1.5 block' }}">{{ $message }}</span> @enderror
                        <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted mt-2' : 'text-[11px] text-slate-400 mt-2' }} flex items-center gap-1">
                            <i data-lucide="info" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                            <span>Semua akun yang dipilih akan diatur kata sandinya dengan nilai ini.</span>
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-5">
                        <button 
                            type="button" 
                            wire:click="kembaliKeTabel" 
                            class="{{ $hp ? 'h-9 px-4 bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text rounded-lg font-semibold text-[13px]' : 'px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs' }} cursor-pointer transition-colors active:scale-95"
                        >
                            Batal
                        </button>
                        <button 
                            type="button" 
                            wire:click="simpanBulkResetPassword" 
                            class="{{ $hp ? 'h-9 px-4 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-semibold text-[13px] shadow-sm' : 'px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-extrabold text-xs shadow-md shadow-amber-600/20' }} cursor-pointer transition-all active:scale-95 flex items-center gap-1.5"
                        >
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>Reset Sekarang</span>
                        </button>
                    </div>
                </div>
        </x-ui.dialog>
    @endif

</div>
