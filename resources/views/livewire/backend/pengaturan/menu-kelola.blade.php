@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div class="space-y-6">

    <!-- FLASH NOTIFICATIONS -->
    @if (session()->has('success') || session()->has('pesan'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text text-[13px] font-medium flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2 duration-200' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-green/10 text-hpanel-green flex items-center justify-center shrink-0' : 'w-7 h-7 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0' }}">
                    <i data-lucide="check" class="w-4 h-4"></i>
                </div>
                <span>{{ session('success') ?? session('pesan') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-emerald-500 hover:text-emerald-800 p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if (session()->has('info'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text text-[13px] font-medium flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-[#EDF8FF] border border-[#B5E1FF] text-[#0049B8] text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2 duration-200' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center shrink-0' : 'w-7 h-7 rounded-xl bg-blue-100 text-[#0049B8] flex items-center justify-center shrink-0' }}">
                    <i data-lucide="info" class="w-4 h-4"></i>
                </div>
                <span>{{ session('info') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-[#0049B8]/70 hover:text-[#0049B8] p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- 1. HEADER & PRIMARY ACTION (COMPACT PRO COMPONENT) -->
    <x-table.header
        title="Manajemen Menu Navigasi"
        subtitle="Atur struktur menu frontend & backend, urutan (drag & drop / panah), edit langsung di tabel (inline), dan duplikasi menu dalam 1 klik."
        badge="Pengaturan Sistem • Navigasi & Tautan"
        icon="menu"
        color="idds"
    >
        <x-slot:actions>
            <button 
                type="button" 
                wire:click="resetKeDefault" 
                wire:confirm="Apakah Anda yakin ingin memulihkan susunan menu bawaan sistem untuk grup ini? Perubahan kustom akan ditimpa."
                class="{{ $hp ? 'inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-hpanel-purpleLight/30 border border-gray-200/90 hover:border-hpanel-purple/50 text-hpanel-text font-semibold text-[13px] transition-colors cursor-pointer' : 'inline-flex items-center justify-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-white hover:bg-slate-100 border border-slate-200/90 text-slate-700 font-bold text-xs uppercase tracking-wider transition-all cursor-pointer' }}"
            >
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                <span>Pulihkan Default</span>
            </button>

            <button 
                type="button" 
                wire:click="bukaModalTambah" 
                class="{{ $hp ? 'inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-colors cursor-pointer' : 'inline-flex items-center justify-center gap-2 px-4 sm:px-5 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 hover:shadow-lg transition-all cursor-pointer active:scale-95 group' }}"
            >
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>Tambah Menu Baru</span>
            </button>
        </x-slot:actions>
    </x-table.header>

    <!-- ========================================================================= -->
    <!-- LOCATION TABS & CONTROLS                                                  -->
    <!-- ========================================================================= -->
    <div class="{{ $hp ? 'bg-white rounded-2xl p-4 sm:p-5 border border-gray-200/90 shadow-[0_1px_3px_rgba(0,0,0,0.02)] space-y-4' : 'bg-white rounded-3xl p-4 sm:p-6 border border-slate-100 shadow-sm space-y-5' }}">
        
        <div class="{{ $hp ? 'flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 pb-4 border-b border-gray-100' : 'flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-4 border-b border-slate-100' }}">
            <!-- Group Tabs -->
            <div class="{{ $hp ? 'flex items-center gap-1 p-1 bg-gray-100/80 rounded-xl overflow-x-auto' : 'flex items-center gap-1.5 p-1.5 bg-slate-100/80 rounded-2xl overflow-x-auto' }}">
                <button 
                    type="button" 
                    wire:click="setGrup('frontend_header')" 
                    class="{{ $hp ? 'flex items-center gap-2 px-3 py-1.5 rounded-lg font-semibold text-[12.5px] transition-colors whitespace-nowrap ' . ($grup === 'frontend_header' ? 'bg-white shadow-sm ring-1 ring-gray-200/60 text-hpanel-purple' : 'text-gray-500 hover:text-hpanel-text') : 'flex items-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl font-bold text-xs uppercase tracking-wider transition-all whitespace-nowrap ' . ($grup === 'frontend_header' ? 'bg-white shadow-sm ring-1 ring-slate-200/50' : 'text-slate-600 hover:text-slate-900') }}"
                    @if(!$hp) style="{{ $grup === 'frontend_header' ? 'color: var(--cms-primary);' : '' }}" @endif
                >
                    <i data-lucide="layout-template" class="w-4 h-4" @if(!$hp) style="{{ $grup === 'frontend_header' ? 'color: var(--cms-primary);' : '' }}" @endif></i>
                    <span>Navbar Frontend</span>
                    <span class="{{ $hp ? 'px-2 py-0.5 rounded-full text-[10px] font-semibold ' . ($grup === 'frontend_header' ? 'bg-hpanel-purpleLight text-hpanel-purple' : 'bg-gray-200 text-gray-600') : 'px-2 py-0.5 rounded-full text-[10px] font-black ' . ($grup === 'frontend_header' ? '' : 'bg-slate-200 text-slate-700') }}" @if(!$hp) style="{{ $grup === 'frontend_header' ? 'background-color: var(--cms-light); color: var(--cms-primary);' : '' }}" @endif>
                        {{ \App\Models\Core\Menu::grup('frontend_header')->count() }}
                    </span>
                </button>

                <button 
                    type="button" 
                    wire:click="setGrup('frontend_footer')" 
                    class="{{ $hp ? 'flex items-center gap-2 px-3 py-1.5 rounded-lg font-semibold text-[12.5px] transition-colors whitespace-nowrap ' . ($grup === 'frontend_footer' ? 'bg-white shadow-sm ring-1 ring-gray-200/60 text-hpanel-purple' : 'text-gray-500 hover:text-hpanel-text') : 'flex items-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl font-bold text-xs uppercase tracking-wider transition-all whitespace-nowrap ' . ($grup === 'frontend_footer' ? 'bg-white shadow-sm ring-1 ring-slate-200/50' : 'text-slate-600 hover:text-slate-900') }}"
                    @if(!$hp) style="{{ $grup === 'frontend_footer' ? 'color: var(--cms-primary);' : '' }}" @endif
                >
                    <i data-lucide="panel-bottom" class="w-4 h-4" @if(!$hp) style="{{ $grup === 'frontend_footer' ? 'color: var(--cms-primary);' : '' }}" @endif></i>
                    <span>Footer Frontend</span>
                    <span class="{{ $hp ? 'px-2 py-0.5 rounded-full text-[10px] font-semibold ' . ($grup === 'frontend_footer' ? 'bg-hpanel-purpleLight text-hpanel-purple' : 'bg-gray-200 text-gray-600') : 'px-2 py-0.5 rounded-full text-[10px] font-black ' . ($grup === 'frontend_footer' ? '' : 'bg-slate-200 text-slate-700') }}" @if(!$hp) style="{{ $grup === 'frontend_footer' ? 'background-color: var(--cms-light); color: var(--cms-primary);' : '' }}" @endif>
                        {{ \App\Models\Core\Menu::grup('frontend_footer')->count() }}
                    </span>
                </button>

                <button 
                    type="button" 
                    wire:click="setGrup('backend_sidebar')" 
                    class="{{ $hp ? 'flex items-center gap-2 px-3 py-1.5 rounded-lg font-semibold text-[12.5px] transition-colors whitespace-nowrap ' . ($grup === 'backend_sidebar' ? 'bg-white shadow-sm ring-1 ring-gray-200/60 text-hpanel-purple' : 'text-gray-500 hover:text-hpanel-text') : 'flex items-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl font-bold text-xs uppercase tracking-wider transition-all whitespace-nowrap ' . ($grup === 'backend_sidebar' ? 'bg-white shadow-sm ring-1 ring-slate-200/50' : 'text-slate-600 hover:text-slate-900') }}"
                    @if(!$hp) style="{{ $grup === 'backend_sidebar' ? 'color: var(--cms-primary);' : '' }}" @endif
                >
                    <i data-lucide="sidebar" class="w-4 h-4" @if(!$hp) style="{{ $grup === 'backend_sidebar' ? 'color: var(--cms-primary);' : '' }}" @endif></i>
                    <span>Sidebar Backend</span>
                    <span class="{{ $hp ? 'px-2 py-0.5 rounded-full text-[10px] font-semibold ' . ($grup === 'backend_sidebar' ? 'bg-hpanel-purpleLight text-hpanel-purple' : 'bg-gray-200 text-gray-600') : 'px-2 py-0.5 rounded-full text-[10px] font-black ' . ($grup === 'backend_sidebar' ? '' : 'bg-slate-200 text-slate-700') }}" @if(!$hp) style="{{ $grup === 'backend_sidebar' ? 'background-color: var(--cms-light); color: var(--cms-primary);' : '' }}" @endif>
                        {{ \App\Models\Core\Menu::grup('backend_sidebar')->count() }}
                    </span>
                </button>
            </div>

            <!-- Search & Filters -->
            <div class="flex items-center gap-3">
                <div class="relative w-full sm:w-64">
                    <div class="{{ $hp ? 'absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400' : 'absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400' }}">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                    <input 
                        type="text" 
                        wire:model.live.debounce.300ms="pencarian" 
                        placeholder="Cari label / URL menu..." 
                        class="{{ $hp ? 'w-full h-9 pl-9 pr-3 text-[13px] bg-white border border-gray-200 rounded-xl focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none transition-colors text-hpanel-text placeholder:text-gray-400' : 'w-full h-10 pl-9 pr-3 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/20 focus:outline-none transition-all' }}"
                    >
                </div>
            </div>
        </div>

        <!-- BULK ACTIONS BAR (When selected) -->
        @if(count($selectedIds) > 0)
            <div class="{{ $hp ? 'p-3 rounded-xl bg-hpanel-purpleLight border border-hpanel-purple/20 flex flex-wrap items-center justify-between gap-3 animate-in fade-in duration-200' : 'p-3.5 rounded-2xl bg-[#EDF8FF] border border-[#B5E1FF] flex flex-wrap items-center justify-between gap-3 animate-in fade-in duration-200 shadow-2xs' }}">
                <div class="{{ $hp ? 'flex items-center gap-2 text-[12.5px] font-semibold text-hpanel-purple' : 'flex items-center gap-2 text-xs font-bold text-[#0049B8]' }}">
                    <i data-lucide="check-square" class="{{ $hp ? 'w-4 h-4 text-hpanel-purple' : 'w-4 h-4 text-[#0049B8]' }}"></i>
                    <span>{{ count($selectedIds) }} menu terpilih</span>
                </div>
                <div class="flex items-center gap-2">
                    <button 
                        type="button" 
                        wire:click="bulkToggleStatus(true)" 
                        class="{{ $hp ? 'px-3 py-1.5 rounded-lg bg-white border border-gray-200 hover:border-hpanel-purple/40 hover:bg-hpanel-purpleLight/40 text-hpanel-text text-[12px] font-semibold transition-colors cursor-pointer' : 'px-3.5 py-1.5 rounded-xl bg-white border border-[#B5E1FF] hover:bg-[#EDF8FF] text-[#0049B8] text-xs font-bold transition-all cursor-pointer shadow-2xs active:scale-95' }}"
                    >
                        Aktifkan
                    </button>
                    <button 
                        type="button" 
                        wire:click="bulkToggleStatus(false)" 
                        class="{{ $hp ? 'px-3 py-1.5 rounded-lg bg-white border border-gray-200 hover:border-gray-300 text-hpanel-muted text-[12px] font-semibold transition-colors cursor-pointer' : 'px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold transition-all cursor-pointer shadow-2xs active:scale-95' }}"
                    >
                        Nonaktifkan
                    </button>
                    <button 
                        type="button" 
                        wire:click="bulkHapus" 
                        wire:confirm="Yakin ingin menghapus seluruh menu yang dipilih?"
                        class="{{ $hp ? 'px-3 py-1.5 rounded-lg bg-hpanel-red hover:opacity-90 text-white text-[12px] font-semibold transition-colors cursor-pointer' : 'px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all cursor-pointer shadow-2xs active:scale-95' }}"
                    >
                        Hapus Terpilih
                    </button>
                </div>
            </div>
        @endif

        <!-- TIPS BAR -->
        <div class="{{ $hp ? 'flex items-center justify-between text-[11.5px] text-gray-500 bg-gray-50 px-4 py-2.5 rounded-xl border border-gray-100' : 'flex items-center justify-between text-xs text-slate-600 bg-slate-50/80 px-4 py-2.5 rounded-2xl border border-slate-100' }}">
            <div class="flex items-center gap-2">
                <i data-lucide="sparkles" class="w-4 h-4 text-amber-500 shrink-0"></i>
                <span class="font-medium">
                    <strong class="{{ $hp ? 'text-hpanel-text font-semibold' : 'text-slate-800' }}">Tips Navigasi:</strong> Anda dapat mengedit teks Nama, URL, Icon, & Urutan langsung di tabel (inline edit), klik tombol <strong>Duplikat</strong> untuk menggandakan menu, atau seret icon titik 6 untuk reorder.
                </span>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- MENU LIST / TREE TABLE                                                    -->
        <!-- ========================================================================= -->
        <div 
            class="space-y-3"
            x-data="{
                draggedId: null,
                initDragAndDrop() {
                    // Native HTML5 Drag and Drop handler
                },
                onDragStart(e, id) {
                    this.draggedId = id;
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', id);
                },
                onDragOver(e) {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'move';
                },
                onDrop(e, targetId) {
                    e.preventDefault();
                    if (!this.draggedId || this.draggedId === targetId) return;
                    
                    const rows = Array.from(document.querySelectorAll('[data-menu-id]'));
                    const ids = rows.map(el => el.getAttribute('data-menu-id'));
                    const fromIndex = ids.indexOf(this.draggedId);
                    const toIndex = ids.indexOf(targetId);
                    
                    if (fromIndex !== -1 && toIndex !== -1) {
                        ids.splice(fromIndex, 1);
                        ids.splice(toIndex, 0, this.draggedId);
                        $wire.updateUrutan(ids);
                    }
                    this.draggedId = null;
                }
            }"
        >
            @forelse($menus as $menu)
                <!-- PARENT ITEM ROW -->
                <div 
                    data-menu-id="{{ $menu->id }}"
                    draggable="true"
                    @dragstart="onDragStart($event, '{{ $menu->id }}')"
                    @dragover="onDragOver($event)"
                    @drop="onDrop($event, '{{ $menu->id }}')"
                    class="{{ $hp ? 'group bg-white border border-gray-200/90 hover:border-hpanel-purple/40 rounded-xl p-3.5 transition-colors relative ' . (!$menu->status_aktif ? 'opacity-70 bg-gray-50/50' : '') : 'group bg-white border border-slate-200/90 hover:border-[#0049B8]/50 rounded-2xl p-3.5 sm:p-4 transition-all shadow-xs hover:shadow-md relative ' . (!$menu->status_aktif ? 'opacity-70 bg-slate-50/50' : '') }}"
                >
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                        
                        <!-- Left: Drag Handle, Select, Icon, Inline Name & URL -->
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <!-- Drag Handle -->
                            <div class="{{ $hp ? 'cursor-grab active:cursor-grabbing text-gray-300 hover:text-hpanel-purple p-1 rounded-lg transition-colors' : 'cursor-grab active:cursor-grabbing text-slate-300 hover:text-[#0049B8] p-1 rounded-lg transition-colors' }}" title="Tarik untuk memindahkan urutan">
                                <i data-lucide="grip-vertical" class="w-4 h-4"></i>
                            </div>

                            <!-- Selection Checkbox -->
                            <input 
                                type="checkbox" 
                                value="{{ $menu->id }}" 
                                wire:model.live="selectedIds"
                                class="{{ $hp ? 'w-4 h-4 rounded text-hpanel-purple focus:ring-hpanel-purple border-gray-300 transition-colors cursor-pointer shrink-0' : 'w-4 h-4 rounded text-[#0049B8] focus:ring-[#0049B8] border-slate-300 transition-colors cursor-pointer shrink-0' }}"
                            >

                            <!-- Icon Preview / Badge -->
                            <div class="{{ $hp ? 'w-9 h-9 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center shrink-0' : 'w-9 h-9 rounded-xl bg-[#EDF8FF] border border-[#B5E1FF] text-[#0049B8] flex items-center justify-center shrink-0 shadow-2xs' }}">
                                @if($menu->icon)
                                    <i data-lucide="{{ $menu->icon }}" class="w-4 h-4"></i>
                                @else
                                    <i data-lucide="link" class="w-4 h-4"></i>
                                @endif
                            </div>

                            <!-- Inline Inputs Container -->
                            <div class="flex-1 grid grid-cols-1 sm:grid-cols-12 gap-2 min-w-0 items-center">
                                
                                <!-- Nama Menu (Inline Edit) -->
                                <div class="sm:col-span-5">
                                    <input 
                                        type="text" 
                                        value="{{ $menu->nama }}" 
                                        wire:change="updateInline('{{ $menu->id }}', 'nama', $event.target.value)"
                                        title="Klik untuk mengubah nama menu langsung"
                                        class="{{ $hp ? 'w-full text-[13px] font-semibold text-hpanel-text bg-transparent hover:bg-gray-50 focus:bg-white border border-transparent hover:border-gray-200 focus:border-hpanel-purple rounded-lg px-2 py-1 focus:outline-none focus:ring-2 focus:ring-hpanel-purple/10 transition-colors truncate' : 'w-full text-xs sm:text-sm font-black text-slate-900 bg-transparent hover:bg-slate-50 focus:bg-white border border-transparent hover:border-slate-200 focus:border-[#0049B8] rounded-lg px-2 py-1 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/10 transition-all truncate' }}"
                                    >
                                </div>

                                <!-- Tautan / URL (Inline Edit) -->
                                <div class="sm:col-span-4">
                                    <input 
                                        type="text" 
                                        value="{{ $menu->tautan }}" 
                                        wire:change="updateInline('{{ $menu->id }}', 'tautan', $event.target.value)"
                                        title="Klik untuk mengubah URL/Route langsung"
                                        class="{{ $hp ? 'w-full text-[12px] font-medium text-gray-500 bg-transparent hover:bg-gray-50 focus:bg-white border border-transparent hover:border-gray-200 focus:border-hpanel-purple rounded-lg px-2 py-1 focus:outline-none focus:ring-2 focus:ring-hpanel-purple/10 transition-colors truncate font-mono' : 'w-full text-xs font-medium text-slate-500 bg-transparent hover:bg-slate-50 focus:bg-white border border-transparent hover:border-slate-200 focus:border-[#0049B8] rounded-lg px-2 py-1 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/10 transition-all truncate font-mono' }}"
                                    >
                                </div>

                                <!-- Target / Badge Indicators -->
                                <div class="sm:col-span-3 flex items-center gap-1.5 flex-wrap">
                                    @if($menu->target === '_blank')
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 text-[10px] font-medium border border-amber-200' : 'px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 text-[10px] font-bold border border-amber-200' }}" title="Buka di tab baru">
                                             _blank
                                        </span>
                                    @endif
                                    @if($menu->badge)
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-hpanel-purpleLight text-hpanel-purple border border-hpanel-purple/20 text-[10px] font-semibold uppercase' : 'px-2 py-0.5 rounded-md bg-[#EDF8FF] text-[#0049B8] border border-[#B5E1FF] text-[10px] font-black uppercase' }}">
                                             {{ $menu->badge }}
                                        </span>
                                    @endif
                                    @if($menu->anak && $menu->anak->count() > 0)
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-full bg-gray-50 text-gray-500 border border-gray-200 text-[10px] font-medium' : 'px-2 py-0.5 rounded-full bg-[#EDF8FF] text-[#0049B8] border border-[#B5E1FF] text-[10px] font-black' }}">
                                            {{ $menu->anak->count() }} Sub-menu
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Right: Urutan, Quick Move, Status Toggle, Actions -->
                        <div class="flex items-center gap-1.5 shrink-0 self-end md:self-center">
                            
                            <!-- Urutan Input -->
                            <div class="{{ $hp ? 'flex items-center gap-1 bg-gray-50 px-2 py-1 rounded-lg border border-gray-200' : 'flex items-center gap-1 bg-slate-100/90 px-2 py-1 rounded-xl border border-slate-200/50' }}">
                                <span class="{{ $hp ? 'text-[10px] font-medium text-gray-400' : 'text-[10px] font-bold text-slate-400' }}">#</span>
                                <input 
                                    type="number" 
                                    value="{{ $menu->urutan }}" 
                                    wire:change="updateInline('{{ $menu->id }}', 'urutan', $event.target.value)"
                                    class="{{ $hp ? 'w-9 text-[12px] font-semibold text-hpanel-text text-center bg-transparent border-0 p-0 focus:outline-none focus:ring-0' : 'w-10 text-xs font-black text-center bg-transparent border-0 p-0 focus:outline-none focus:ring-0' }}"
                                    title="Ubah nomor urutan"
                                >
                            </div>

                            <!-- Move Up / Down Buttons -->
                            <div class="{{ $hp ? 'flex items-center gap-0.5 bg-gray-50 p-0.5 rounded-lg border border-gray-200' : 'flex items-center gap-0.5 bg-slate-100 p-0.5 rounded-xl border border-slate-200/50' }}">
                                <button 
                                    type="button" 
                                    wire:click="pindahUrutan('{{ $menu->id }}', 'atas')" 
                                    class="{{ $hp ? 'p-1 text-gray-500 hover:text-hpanel-purple hover:bg-white rounded-md transition-colors cursor-pointer' : 'p-1 text-slate-500 hover:text-[#0049B8] hover:bg-white rounded-lg transition-colors cursor-pointer' }}"
                                    title="Pindahkan Ke Atas"
                                >
                                    <i data-lucide="arrow-up" class="w-3.5 h-3.5"></i>
                                </button>
                                <button 
                                    type="button" 
                                    wire:click="pindahUrutan('{{ $menu->id }}', 'bawah')" 
                                    class="{{ $hp ? 'p-1 text-gray-500 hover:text-hpanel-purple hover:bg-white rounded-md transition-colors cursor-pointer' : 'p-1 text-slate-500 hover:text-[#0049B8] hover:bg-white rounded-lg transition-colors cursor-pointer' }}"
                                    title="Pindahkan Ke Bawah"
                                >
                                    <i data-lucide="arrow-down" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>

                            <!-- Status Toggle Button -->
                            <button 
                                type="button" 
                                wire:click="toggleAktif('{{ $menu->id }}')" 
                                class="{{ $hp ? 'flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-[12px] font-medium bg-white border border-gray-200 text-hpanel-text hover:border-gray-300 transition-colors cursor-pointer' : 'flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer active:scale-95 ' . ($menu->status_aktif ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border border-slate-200/80 hover:bg-slate-200') }}"
                                title="Klik untuk mengaktifkan / menonaktifkan menu"
                            >
                                @if($hp)
                                    <i data-lucide="{{ $menu->status_aktif ? 'check-circle-2' : 'x-circle' }}" class="w-3.5 h-3.5 {{ $menu->status_aktif ? 'text-hpanel-green' : 'text-hpanel-red' }}"></i>
                                @else
                                    <span class="w-2 h-2 rounded-full {{ $menu->status_aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                @endif
                                <span>{{ $menu->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                            </button>

                            <!-- Add Submenu Button -->
                            <button 
                                type="button" 
                                wire:click="bukaModalTambah('{{ $menu->id }}')" 
                                class="{{ $hp ? 'p-2 rounded-lg bg-gray-50 hover:bg-hpanel-purpleLight text-gray-500 hover:text-hpanel-purple border border-transparent hover:border-hpanel-purple/20 transition-colors cursor-pointer' : 'p-2 rounded-xl bg-slate-100 hover:bg-[#EDF8FF] text-slate-600 hover:text-[#0049B8] border border-transparent hover:border-[#B5E1FF] transition-all cursor-pointer active:scale-95' }}"
                                title="Tambah Sub-Menu di bawah {{ $menu->nama }}"
                            >
                                <i data-lucide="corner-down-right" class="w-4 h-4"></i>
                            </button>

                            <!-- Clone / Duplicate Button -->
                            <button 
                                type="button" 
                                wire:click="duplikatMenu('{{ $menu->id }}')" 
                                class="{{ $hp ? 'p-2 rounded-lg bg-gray-50 hover:bg-hpanel-purpleLight text-gray-500 hover:text-hpanel-purple border border-transparent hover:border-hpanel-purple/20 transition-colors cursor-pointer' : 'p-2 rounded-xl bg-slate-100 hover:bg-[#EDF8FF] text-slate-600 hover:text-[#0049B8] border border-transparent hover:border-[#B5E1FF] transition-all cursor-pointer active:scale-95' }}"
                                title="Duplikat / Clone Menu Ini"
                            >
                                <i data-lucide="copy" class="w-4 h-4"></i>
                            </button>

                            <!-- Edit Button -->
                            <button 
                                type="button" 
                                wire:click="bukaModalEdit('{{ $menu->id }}')" 
                                class="{{ $hp ? 'p-2 rounded-lg bg-gray-50 hover:bg-amber-50 text-gray-500 hover:text-amber-700 border border-transparent hover:border-amber-200 transition-colors cursor-pointer' : 'p-2 rounded-xl bg-slate-100 hover:bg-amber-50 text-slate-600 hover:text-amber-700 border border-transparent hover:border-amber-200 transition-all cursor-pointer active:scale-95' }}"
                                title="Edit Detail Menu"
                            >
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </button>

                            <!-- Delete Button -->
                            <button 
                                type="button" 
                                wire:click="hapus('{{ $menu->id }}')" 
                                wire:confirm="Apakah Anda yakin ingin menghapus menu '{{ $menu->nama }}' beserta sub-menunya?"
                                class="{{ $hp ? 'p-2 rounded-lg bg-gray-50 hover:bg-rose-50 text-gray-500 hover:text-hpanel-red border border-transparent hover:border-rose-100 transition-colors cursor-pointer' : 'p-2 rounded-xl bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 border border-transparent hover:border-rose-200 transition-all cursor-pointer active:scale-95' }}"
                                title="Hapus Menu"
                            >
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>

                    <!-- ========================================================================= -->
                    <!-- SUB-MENUS (CHILDREN) TREE                                                 -->
                    <!-- ========================================================================= -->
                    @if($menu->anak && $menu->anak->count() > 0)
                        <div class="{{ $hp ? 'mt-3 pt-3 border-t border-gray-100 border-l-2 border-l-hpanel-purple/20 pl-4 sm:pl-8 space-y-2 ml-2' : 'mt-3 pt-3 border-t border-slate-100 pl-4 sm:pl-8 space-y-2 border-l-2 border-[#0049B8]/30 ml-2' }}">
                            @foreach($menu->anak as $sub)
                                <div 
                                    data-menu-id="{{ $sub->id }}"
                                    class="{{ $hp ? 'bg-gray-50/80 hover:bg-white border border-gray-200/90 rounded-lg p-2.5 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-2 ' . (!$sub->status_aktif ? 'opacity-70' : '') : 'bg-slate-50/80 hover:bg-white border border-slate-200/70 hover:border-[#0049B8]/50 rounded-xl p-2.5 sm:p-3 transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-2 ' . (!$sub->status_aktif ? 'opacity-70' : '') }}"
                                >
                                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                                        <div class="{{ $hp ? 'text-gray-400' : 'text-slate-400' }}">
                                            <i data-lucide="corner-down-right" class="{{ $hp ? 'w-3.5 h-3.5 text-hpanel-purple' : 'w-3.5 h-3.5 text-[#0049B8]' }}"></i>
                                        </div>

                                        <input 
                                            type="checkbox" 
                                            value="{{ $sub->id }}" 
                                            wire:model.live="selectedIds"
                                            class="{{ $hp ? 'w-3.5 h-3.5 rounded text-hpanel-purple focus:ring-hpanel-purple border-gray-300 transition-colors cursor-pointer shrink-0' : 'w-3.5 h-3.5 rounded text-[#0049B8] focus:ring-[#0049B8] border-slate-300 transition-colors cursor-pointer shrink-0' }}"
                                        >

                                        <div class="{{ $hp ? 'w-7 h-7 rounded-md bg-white border border-gray-200 text-hpanel-purple flex items-center justify-center shrink-0' : 'w-7 h-7 rounded-lg bg-white border border-slate-200 text-[#0049B8] flex items-center justify-center shrink-0' }}">
                                            @if($sub->icon)
                                                <i data-lucide="{{ $sub->icon }}" class="w-3.5 h-3.5"></i>
                                            @else
                                                <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                            @endif
                                        </div>

                                        <!-- Inline Submenu Name -->
                                        <div class="flex-1 grid grid-cols-1 sm:grid-cols-12 gap-2 min-w-0 items-center">
                                            <div class="sm:col-span-6">
                                                <input 
                                                    type="text" 
                                                    value="{{ $sub->nama }}" 
                                                    wire:change="updateInline('{{ $sub->id }}', 'nama', $event.target.value)"
                                                    class="{{ $hp ? 'w-full text-[12px] font-medium text-hpanel-text bg-transparent hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-hpanel-purple rounded-md px-2 py-0.5 focus:outline-none transition-colors truncate' : 'w-full text-xs font-bold text-slate-800 bg-transparent hover:bg-white focus:bg-white border border-transparent hover:border-slate-200 focus:border-[#0049B8] rounded-lg px-2 py-0.5 focus:outline-none transition-all truncate' }}"
                                                >
                                            </div>
                                            <div class="sm:col-span-6">
                                                <input 
                                                    type="text" 
                                                    value="{{ $sub->tautan }}" 
                                                    wire:change="updateInline('{{ $sub->id }}', 'tautan', $event.target.value)"
                                                    class="{{ $hp ? 'w-full text-[11px] font-medium text-gray-500 bg-transparent hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-hpanel-purple rounded-md px-2 py-0.5 focus:outline-none transition-colors truncate font-mono' : 'w-full text-[11px] font-medium text-slate-500 bg-transparent hover:bg-white focus:bg-white border border-transparent hover:border-slate-200 focus:border-[#0049B8] rounded-lg px-2 py-0.5 focus:outline-none transition-all truncate font-mono' }}"
                                                >
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Submenu Controls -->
                                    <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                                        <!-- Urutan -->
                                        <input 
                                            type="number" 
                                            value="{{ $sub->urutan }}" 
                                            wire:change="updateInline('{{ $sub->id }}', 'urutan', $event.target.value)"
                                            class="{{ $hp ? 'w-8 text-[11px] font-medium text-hpanel-text text-center bg-white border border-gray-200 rounded-md py-0.5' : 'w-8 text-[11px] font-bold text-center bg-white border border-slate-200 rounded-md py-0.5' }}"
                                            title="Nomor urutan sub-menu"
                                        >

                                        <!-- Up / Down -->
                                        <button 
                                            type="button" 
                                            wire:click="pindahUrutan('{{ $sub->id }}', 'atas')" 
                                            class="{{ $hp ? 'p-1 text-gray-400 hover:text-hpanel-purple cursor-pointer' : 'p-1 text-slate-400 hover:text-[#0049B8] cursor-pointer' }}"
                                            title="Ke Atas"
                                        >
                                            <i data-lucide="arrow-up" class="w-3 h-3"></i>
                                        </button>
                                        <button 
                                            type="button" 
                                            wire:click="pindahUrutan('{{ $sub->id }}', 'bawah')" 
                                            class="{{ $hp ? 'p-1 text-gray-400 hover:text-hpanel-purple cursor-pointer' : 'p-1 text-slate-400 hover:text-[#0049B8] cursor-pointer' }}"
                                            title="Ke Bawah"
                                        >
                                            <i data-lucide="arrow-down" class="w-3 h-3"></i>
                                        </button>

                                        <!-- Status Toggle -->
                                        <button 
                                            type="button" 
                                            wire:click="toggleAktif('{{ $sub->id }}')" 
                                            class="{{ $hp ? 'flex items-center gap-1 px-2 py-1 rounded-md text-[10.5px] font-medium bg-white border border-gray-200 text-hpanel-text hover:border-gray-300 cursor-pointer transition-colors' : 'p-1 px-2 rounded-lg text-[10px] font-bold cursor-pointer transition-all active:scale-95 ' . ($sub->status_aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600') }}"
                                        >
                                            @if($hp)
                                                <i data-lucide="{{ $sub->status_aktif ? 'check-circle-2' : 'x-circle' }}" class="w-3 h-3 {{ $sub->status_aktif ? 'text-hpanel-green' : 'text-hpanel-red' }}"></i>
                                            @endif
                                            {{ $sub->status_aktif ? 'Aktif' : ($hp ? 'Nonaktif' : 'Mati') }}
                                        </button>

                                        <!-- Clone -->
                                        <button 
                                            type="button" 
                                            wire:click="duplikatMenu('{{ $sub->id }}')" 
                                            class="{{ $hp ? 'p-1 text-gray-400 hover:text-hpanel-purple cursor-pointer' : 'p-1 text-slate-400 hover:text-[#0049B8] cursor-pointer' }}"
                                            title="Duplikat Sub-menu"
                                        >
                                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                        </button>

                                        <!-- Edit -->
                                        <button 
                                            type="button" 
                                            wire:click="bukaModalEdit('{{ $sub->id }}')" 
                                            class="{{ $hp ? 'p-1 text-gray-400 hover:text-amber-700 cursor-pointer' : 'p-1 text-slate-400 hover:text-amber-700 cursor-pointer' }}"
                                            title="Edit Sub-menu"
                                        >
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        </button>

                                        <!-- Delete -->
                                        <button 
                                            type="button" 
                                            wire:click="hapus('{{ $sub->id }}')" 
                                            wire:confirm="Yakin ingin menghapus sub-menu '{{ $sub->nama }}'?"
                                            class="{{ $hp ? 'p-1 text-gray-400 hover:text-hpanel-red cursor-pointer' : 'p-1 text-slate-400 hover:text-rose-600 cursor-pointer' }}"
                                            title="Hapus Sub-menu"
                                        >
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                </div>
            @empty
                <div class="{{ $hp ? 'p-12 text-center bg-white rounded-2xl border border-dashed border-gray-200' : 'p-12 text-center bg-slate-50/70 rounded-3xl border border-dashed border-slate-200' }}">
                    <div class="{{ $hp ? 'w-12 h-12 rounded-full bg-gray-50 border border-gray-200 text-gray-400 flex items-center justify-center mx-auto mb-3' : 'w-12 h-12 rounded-2xl bg-[#EDF8FF] text-[#0049B8] flex items-center justify-center mx-auto mb-3' }}">
                        <i data-lucide="folder-plus" class="w-5 h-5"></i>
                    </div>
                    <h3 class="{{ $hp ? 'text-sm font-semibold text-hpanel-text' : 'text-sm font-bold text-slate-800' }}">Belum ada data menu untuk grup ini</h3>
                    <p class="{{ $hp ? 'text-xs text-gray-500 mt-1 max-w-sm mx-auto' : 'text-xs text-slate-500 mt-1 max-w-sm mx-auto' }}">
                        Klik tombol "Tambah Menu Baru" atau "Pulihkan Default" untuk menambahkan item navigasi.
                    </p>
                    <div class="mt-4 flex items-center justify-center gap-2">
                        <button 
                            type="button" 
                            wire:click="bukaModalTambah" 
                            class="{{ $hp ? 'px-4 py-2 rounded-xl bg-hpanel-purple hover:bg-hpanel-purpleHover text-white text-[12.5px] font-semibold transition-colors cursor-pointer' : 'px-4 py-2 rounded-xl bg-[#0049B8] hover:bg-[#003580] text-white text-xs font-bold transition-colors cursor-pointer shadow-sm shadow-[#0049B8]/20' }}"
                        >
                            Tambah Menu
                        </button>
                        <button 
                            type="button" 
                            wire:click="resetKeDefault" 
                            class="{{ $hp ? 'px-4 py-2 rounded-xl bg-white hover:bg-gray-50 border border-gray-200 text-hpanel-text text-[12.5px] font-semibold transition-colors cursor-pointer' : 'px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold transition-colors cursor-pointer' }}"
                        >
                            Muat Default
                        </button>
                    </div>
                </div>
            @endforelse
        </div>

    </div>

    <!-- ========================================================================= -->
    <!-- MODAL FORM CREATE / EDIT MENU                                             -->
    <!-- ========================================================================= -->
    @if($showModal)
        <x-ui.dialog
            :title="$editId ? 'Edit Pengaturan Menu' : 'Formulir Menu Navigasi'"
            :subtitle="$editId ? 'Ubah menu' : 'Tambah menu baru'"
            max-width="max-w-2xl"
            on-close="tutupModal"
            backdrop-close="tutupModal">
                <form wire:submit="simpan" class="space-y-4">
                    
                    <!-- Lokasi Grup & Induk Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Grup -->
                        <div class="space-y-1.5">
                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text' : 'block text-xs font-bold text-slate-700' }}">
                                Lokasi / Grup Menu <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span>
                            </label>
                            <select 
                                wire:model.live="grup" 
                                class="{{ $hp ? 'w-full h-10 px-3 bg-white border border-gray-200 rounded-xl text-[13.5px] text-hpanel-text focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none transition-colors' : 'w-full h-11 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/20 focus:outline-none' }}"
                            >
                                <option value="frontend_header">Frontend Navbar (Header)</option>
                                <option value="frontend_footer">Frontend Footer</option>
                                <option value="backend_sidebar">Backend Sidebar CMS</option>
                            </select>
                            @error('grup') <span class="{{ $hp ? 'text-[11.5px] font-medium text-hpanel-red' : 'text-[11px] font-bold text-rose-600' }}">{{ $message }}</span> @enderror
                        </div>

                        <!-- Menu Induk (Parent) -->
                        <div class="space-y-1.5">
                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text' : 'block text-xs font-bold text-slate-700' }}">
                                Menu Induk (Hierarki)
                            </label>
                            <select 
                                wire:model="induk_id" 
                                class="{{ $hp ? 'w-full h-10 px-3 bg-white border border-gray-200 rounded-xl text-[13.5px] text-hpanel-text focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none transition-colors' : 'w-full h-11 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/20 focus:outline-none' }}"
                            >
                                <option value="">-- Menu Utama (Tanpa Induk) --</option>
                                @foreach($parentOptions as $parent)
                                    <option value="{{ $parent->id }}">{{ $parent->nama }}</option>
                                @endforeach
                            </select>
                            @error('induk_id') <span class="{{ $hp ? 'text-[11.5px] font-medium text-hpanel-red' : 'text-[11px] font-bold text-rose-600' }}">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Nama Label & Icon Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                        <!-- Nama Label -->
                        <div class="sm:col-span-7 space-y-1.5">
                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text' : 'block text-xs font-bold text-slate-700' }}">
                                Nama / Label Menu <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span>
                            </label>
                            <input 
                                type="text" 
                                wire:model="nama" 
                                placeholder="Contoh: Berita & Artikel" 
                                required
                                class="{{ $hp ? 'w-full h-10 px-3 bg-white border border-gray-200 rounded-xl text-[13.5px] text-hpanel-text placeholder:text-gray-400 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none transition-colors' : 'w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-bold text-slate-800 focus:bg-white focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/20 focus:outline-none' }}"
                            >
                            @error('nama') <span class="{{ $hp ? 'text-[11.5px] font-medium text-hpanel-red' : 'text-[11px] font-bold text-rose-600' }}">{{ $message }}</span> @enderror
                        </div>

                        <!-- Icon Lucide -->
                        <div class="sm:col-span-5 space-y-1.5">
                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text' : 'block text-xs font-bold text-slate-700' }}">
                                Icon Lucide
                            </label>
                            <div class="relative">
                                <div class="{{ $hp ? 'absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-hpanel-purple' : 'absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#0049B8]' }}">
                                    @if($icon)
                                        <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
                                    @else
                                        <i data-lucide="sparkles" class="{{ $hp ? 'w-4 h-4 text-gray-400' : 'w-4 h-4 text-slate-400' }}"></i>
                                    @endif
                                </div>
                                <input 
                                    type="text" 
                                    wire:model.live.debounce.200ms="icon" 
                                    placeholder="contoh: home, trophy" 
                                    class="{{ $hp ? 'w-full h-10 pl-9 pr-3 bg-white border border-gray-200 rounded-xl text-[13.5px] text-hpanel-text placeholder:text-gray-400 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none transition-colors' : 'w-full h-11 pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/20 focus:outline-none' }}"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Quick Icon Picker Chips -->
                    <div class="{{ $hp ? 'p-3 rounded-xl bg-gray-50 border border-gray-100' : 'p-3 rounded-2xl bg-slate-50 border border-slate-100' }}">
                        <span class="{{ $hp ? 'text-[10px] font-medium text-gray-400 uppercase tracking-wider block mb-1.5' : 'text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1.5' }}">Pilihan Icon Populer:</span>
                        <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
                            @foreach($popularIcons as $pIcon)
                                <button 
                                    type="button" 
                                    wire:click="$set('icon', '{{ $pIcon }}')"
                                    class="{{ $hp ? 'p-1.5 px-2 rounded-md text-xs flex items-center gap-1 font-medium transition-colors cursor-pointer ' . ($icon === $pIcon ? 'bg-hpanel-purple text-white border border-hpanel-purple' : 'bg-white hover:bg-hpanel-purpleLight text-hpanel-text border border-gray-200') : 'p-1.5 px-2 rounded-lg text-xs flex items-center gap-1 font-medium transition-colors cursor-pointer ' . ($icon === $pIcon ? 'bg-[#0049B8] text-white' : 'bg-white hover:bg-[#EDF8FF] hover:border-[#B5E1FF] text-slate-700 border border-slate-200') }}"
                                >
                                    <i data-lucide="{{ $pIcon }}" class="w-3.5 h-3.5"></i>
                                    <span class="text-[10px]">{{ $pIcon }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Tautan / URL & Target Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                        <!-- Tautan -->
                        <div class="sm:col-span-8 space-y-1.5">
                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text' : 'block text-xs font-bold text-slate-700' }}">
                                Tautan / URL / Route Name <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span>
                            </label>
                            <input 
                                type="text" 
                                wire:model="tautan" 
                                placeholder="Contoh: /berita, admin.berita, atau https://..." 
                                required
                                class="{{ $hp ? 'w-full h-10 px-3 bg-white border border-gray-200 rounded-xl text-[13px] font-mono text-hpanel-text placeholder:text-gray-400 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none transition-colors' : 'w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 focus:bg-white focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/20 focus:outline-none' }}"
                            >
                            @error('tautan') <span class="{{ $hp ? 'text-[11.5px] font-medium text-hpanel-red' : 'text-[11px] font-bold text-rose-600' }}">{{ $message }}</span> @enderror
                        </div>

                        <!-- Target -->
                        <div class="sm:col-span-4 space-y-1.5">
                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text' : 'block text-xs font-bold text-slate-700' }}">
                                Target Jendela
                            </label>
                            <select 
                                wire:model="target" 
                                class="{{ $hp ? 'w-full h-10 px-3 bg-white border border-gray-200 rounded-xl text-[13.5px] text-hpanel-text focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none transition-colors' : 'w-full h-11 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/20 focus:outline-none' }}"
                            >
                                <option value="_self">_self (Halaman Sama)</option>
                                <option value="_blank">_blank (Tab Baru)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Urutan, Badge & Status Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- Urutan -->
                        <div class="space-y-1.5">
                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text' : 'block text-xs font-bold text-slate-700' }}">
                                Nomor Urutan <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span>
                            </label>
                            <input 
                                type="number" 
                                wire:model="urutan" 
                                min="0" 
                                required
                                class="{{ $hp ? 'w-full h-10 px-3 bg-white border border-gray-200 rounded-xl text-[13.5px] text-hpanel-text focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none transition-colors' : 'w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/20 focus:outline-none' }}"
                            >
                        </div>

                        <!-- Badge -->
                        <div class="space-y-1.5">
                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text' : 'block text-xs font-bold text-slate-700' }}">
                                Teks Badge (Opsional)
                            </label>
                            <input 
                                type="text" 
                                wire:model="badge" 
                                placeholder="Contoh: Bedas, Baru" 
                                class="{{ $hp ? 'w-full h-10 px-3 bg-white border border-gray-200 rounded-xl text-[13.5px] text-hpanel-text placeholder:text-gray-400 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none transition-colors' : 'w-full h-11 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/20 focus:outline-none' }}"
                            >
                        </div>

                        <!-- Status Aktif Toggle -->
                        <div class="space-y-1.5">
                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text' : 'block text-xs font-bold text-slate-700' }}">
                                Status Visibilitas
                            </label>
                            <div class="h-10 flex items-center">
                                <label class="flex items-center gap-2 cursor-pointer select-none">
                                    <input 
                                        type="checkbox" 
                                        wire:model="status_aktif" 
                                        class="{{ $hp ? 'w-4 h-4 rounded text-hpanel-purple focus:ring-hpanel-purple border-gray-300 transition-colors cursor-pointer' : 'w-4 h-4 rounded text-[#0049B8] focus:ring-[#0049B8] border-slate-300 transition-colors cursor-pointer' }}"
                                    >
                                    <span class="{{ $hp ? 'text-[12.5px] text-hpanel-text' : 'text-xs font-bold text-slate-700' }}">
                                        {{ $status_aktif ? 'Tampilkan Menu (Aktif)' : 'Sembunyikan Menu' }}
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Hak Akses (Khusus Sidebar Backend) -->
                    @if($grup === 'backend_sidebar')
                        <div class="space-y-1.5">
                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text' : 'block text-xs font-bold text-slate-700' }}">
                                Hak Akses Peran Khusus (Opsional)
                            </label>
                            <select 
                                wire:model="hak_akses" 
                                class="{{ $hp ? 'w-full h-10 px-3 bg-white border border-gray-200 rounded-xl text-[13.5px] text-hpanel-text focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none transition-colors' : 'w-full h-11 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/20 focus:outline-none' }}"
                            >
                                <option value="">-- Terbuka Untuk Semua Pengguna CMS --</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->slug }}">{{ $role->nama_peran }} ({{ $role->slug }})</option>
                                @endforeach
                            </select>
                            <p class="{{ $hp ? 'text-[11.5px] text-gray-500' : 'text-[11px] text-slate-400' }}">Kosongkan jika menu dapat dilihat oleh semua peran admin.</p>
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-2.5 pt-5">
                        <button 
                            type="button" 
                            wire:click="tutupModal" 
                            class="{{ $hp ? 'h-9 px-4 rounded-lg bg-white border border-gray-200 text-hpanel-text hover:bg-gray-50 font-semibold text-[13px] transition-colors cursor-pointer' : 'px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-wider transition-colors cursor-pointer' }}"
                        >
                            Batal
                        </button>

                        <button 
                            type="submit" 
                            wire:loading.attr="disabled"
                            class="{{ $hp ? 'h-9 px-4 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] transition-colors flex items-center gap-2 cursor-pointer' : 'px-6 py-2.5 rounded-xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 active:scale-95 transition-all flex items-center gap-2 cursor-pointer' }}"
                        >
                            <span wire:loading.remove wire:target="simpan">{{ $editId ? 'Simpan Perubahan' : 'Tambah Menu' }}</span>
                            <span wire:loading.flex wire:target="simpan" class="items-center gap-2">
                                <svg class="animate-spin-custom w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Menyimpan...</span>
                            </span>
                        </button>
                    </div>

                </form>
        </x-ui.dialog>
    @endif

</div>
