@props([
    'target',
    'key' => null,
    'label' => 'Salin',
    'copiedLabel' => 'Tersalin',
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
    $key = $key ?: $target;

    $kelas = $hp
        ? 'inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200/90 bg-white hover:bg-gray-50 text-hpanel-text font-semibold text-[12px] transition-colors cursor-pointer shrink-0'
        : 'inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200/90 bg-white hover:bg-slate-50 text-slate-700 font-bold text-[11px] uppercase tracking-wider transition-all cursor-pointer shrink-0';
@endphp

<button
    type="button"
    {{ $attributes->merge(['class' => $kelas]) }}
    @click="salin('{{ $key }}', $refs.{{ $target }}.textContent)"
    :aria-label="copied === '{{ $key }}' ? '{{ $copiedLabel }}' : '{{ $label }}'"
>
    <i data-lucide="copy" class="w-3.5 h-3.5" x-show="copied !== '{{ $key }}'"></i>
    <i data-lucide="check" class="w-3.5 h-3.5" x-show="copied === '{{ $key }}'" style="display: none;"></i>
    <span x-text="copied === '{{ $key }}' ? '{{ $copiedLabel }}' : '{{ $label }}'">{{ $label }}</span>
</button>