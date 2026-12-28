@props([
    'score' => 0,
    'checklist' => [],
    'slug' => '',
    'title' => '',
    'description' => '',
    'robots' => null,
    'image' => null,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $scorePill = $hp
        ? ($score >= 75
            ? 'bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20'
            : ($score >= 40
                ? 'bg-amber-50 text-amber-700 border border-amber-200'
                : 'bg-hpanel-red/10 text-hpanel-red border border-hpanel-red/20'))
        : ($score >= 75 ? 'bg-emerald-100 text-emerald-800' : ($score >= 40 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800'));

    $scoreBar = $score >= 75 ? ($hp ? 'bg-hpanel-green' : 'bg-emerald-500') : ($score >= 40 ? 'bg-amber-500' : ($hp ? 'bg-hpanel-red' : 'bg-rose-500'));
@endphp

<div class="space-y-3.5 sm:space-y-4" x-data="{ bukaSeoDetail: false }">
    <!-- Header with dynamic score pill -->
    <div class="flex items-center justify-between">
        <h3 class="{{ $hp ? 'text-[12px] font-semibold text-hpanel-text tracking-normal normal-case flex items-center gap-2' : 'text-xs font-black text-slate-900 uppercase tracking-wider flex items-center gap-2' }}">
            <i data-lucide="gauge" class="w-4 h-4 {{ $hp ? 'text-hpanel-purple' : 'text-emerald-600' }}"></i>
            <span>Audit SEO & Keterbacaan</span>
        </h3>
        <span class="text-[11px] sm:text-xs {{ $hp ? 'font-semibold' : 'font-black' }} px-2.5 py-0.5 rounded-full {{ $scorePill }}">
            {{ $score }}/100
        </span>
    </div>

    <!-- Progress Bar SEO -->
    <div class="w-full h-1.5 sm:h-2 {{ $hp ? 'bg-gray-100' : 'bg-slate-100' }} rounded-full overflow-hidden">
        <div class="h-full rounded-full transition-all duration-300 {{ $scoreBar }}" style="width: {{ $score }}%;"></div>
    </div>

    <!-- SEO Checklist Items -->
    <div class="space-y-1.5 sm:space-y-2 text-xs">
        @foreach($checklist as $item)
            <div class="flex items-center gap-2 {{ $item['pass'] ? ($hp ? 'text-hpanel-text font-medium' : 'text-emerald-800 font-semibold') : ($hp ? 'text-gray-400 font-normal' : 'text-slate-400 font-medium') }}">
                <i data-lucide="{{ $item['pass'] ? 'check-circle-2' : 'circle' }}" class="w-3.5 h-3.5 {{ $item['pass'] ? ($hp ? 'text-hpanel-green shrink-0' : 'text-emerald-600 shrink-0') : ($hp ? 'text-gray-300 shrink-0' : 'text-slate-300 shrink-0') }}"></i>
                <span class="text-[10px] sm:text-[11px] leading-tight">{{ $item['label'] }}</span>
            </div>
        @endforeach
    </div>

    <!-- Google Search Simulation Toggle Button on Mobile -->
    <div class="pt-2 border-t {{ $hp ? 'border-gray-100' : 'border-slate-100' }}">
        <button 
            type="button" 
            @click="bukaSeoDetail = !bukaSeoDetail"
            class="w-full flex items-center justify-between text-[11px] {{ $hp ? 'font-medium text-gray-500 hover:text-hpanel-text' : 'font-bold text-slate-500 hover:text-slate-800' }} py-1 cursor-pointer select-none"
        >
            <span class="{{ $hp ? '' : 'uppercase tracking-wider' }}">Simulasi Google Snippet</span>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200" :class="bukaSeoDetail ? 'rotate-180' : ''"></i>
        </button>
        
        <div x-show="bukaSeoDetail" x-transition.opacity class="mt-2 p-3 {{ $hp ? 'bg-gray-50 rounded-xl border border-gray-200' : 'bg-slate-50 rounded-xl sm:rounded-2xl border border-slate-200/80' }} space-y-1 font-sans">
            <div class="flex items-center gap-1.5 text-[9px] sm:text-[10px] {{ $hp ? 'text-gray-500' : 'text-slate-500' }}">
                <span class="w-3 h-3 rounded-full {{ $hp ? 'bg-hpanel-purple' : 'bg-[#0049B8]' }} text-white text-[7px] flex items-center justify-center {{ $hp ? 'font-semibold' : 'font-black' }}">P</span>
                <span class="truncate">portal.go.id &rsaquo; berita &rsaquo; {{ $slug ?: 'url-berita' }}</span>
            </div>
            <h4 class="text-[11px] sm:text-xs font-bold {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }} line-clamp-1">
                {{ $title ?: 'Judul Artikel Publikasi Portal' }}
            </h4>
            <p class="text-[10px] sm:text-[11px] {{ $hp ? 'text-gray-600' : 'text-slate-600' }} line-clamp-2 leading-relaxed">
                {{ $description ?: 'Ringkasan cuplikan warta akan tampil sebagai meta deskripsi pada hasil penelusuran mesin pencari...' }}
            </p>

            {{-- Baris hasil wiring kolom SEO per-artikel: robots & og:image yang
                 benar-benar akan terbit, bukan perkiraan dari judul/ringkasan. --}}
            @if($robots)
                <div class="pt-1.5 mt-1 border-t {{ $hp ? 'border-gray-200' : 'border-slate-200' }} space-y-1">
                    <div class="flex items-start gap-1.5 text-[9px] sm:text-[10px] {{ $hp ? 'text-gray-500' : 'text-slate-500' }}">
                        <i data-lucide="robot" class="w-3 h-3 shrink-0 {{ str_contains(mb_strtolower($robots), 'noindex') ? 'text-rose-500' : ($hp ? 'text-hpanel-green' : 'text-emerald-600') }}"></i>
                        <span class="break-all">robots: {{ $robots }}</span>
                    </div>
                    <div class="flex items-start gap-1.5 text-[9px] sm:text-[10px] {{ $hp ? 'text-gray-500' : 'text-slate-500' }}">
                        <i data-lucide="image" class="w-3 h-3 shrink-0 {{ $hp ? 'text-hpanel-purple' : 'text-slate-400' }}"></i>
                        <span class="truncate">og:image: {{ $image ?: 'gambar utama artikel' }}</span>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
