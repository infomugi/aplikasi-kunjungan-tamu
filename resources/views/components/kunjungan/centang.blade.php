@props(['model', 'nilai' => null])
<label {{ $attributes->merge(['class' => 'flex items-start gap-2.5 text-[13px] text-slate-800 cursor-pointer']) }}>
    <input type="checkbox" wire:model="{{ $model }}" @if($nilai !== null) value="{{ $nilai }}" @endif class="mt-0.5 w-4 h-4 shrink-0 cursor-pointer {{ \App\Support\TemaPanel::hostinger() ? 'accent-hpanel-purple' : 'accent-[var(--cms-primary,#0049B8)]' }}">
    <span>{{ $slot }}</span>
</label>
