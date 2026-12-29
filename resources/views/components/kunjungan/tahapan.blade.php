{{-- Penunjuk langkah pengisian di bagian atas kartu formulir. --}}
@props(['daftar', 'aktif'])
<ol class="flex items-center gap-2 px-4 sm:px-6 py-3.5 border-b border-line" aria-label="Langkah pengisian">
    @foreach($daftar as $n => $label)
        <li wire:key="tahap-{{ $n }}-{{ $aktif <=> $n }}" class="flex flex-1 items-center gap-1.5 last:flex-none" @if($aktif === $n) aria-current="step" @endif>
            <span class="w-5 h-5 rounded-full text-[10.5px] font-extrabold flex items-center justify-center shrink-0 {{ $aktif >= $n ? 'bg-forest text-gold-light' : 'bg-alabaster border border-line text-slate-500' }}">{{ $aktif > $n ? '✓' : $n }}</span>
            <span class="text-[11px] font-extrabold uppercase tracking-wide {{ $aktif === $n ? 'text-forest' : 'text-slate-500' }}">{{ $label }}@if($aktif > $n)<span class="sr-only"> (selesai)</span>@endif</span>
            @unless($loop->last)<span aria-hidden="true" class="h-px flex-1 {{ $aktif > $n ? 'bg-forest/40' : 'bg-line' }}"></span>@endunless
        </li>
    @endforeach
</ol>
