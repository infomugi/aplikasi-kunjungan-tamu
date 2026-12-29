@props(['model', 'nilai'])
<label class="flex items-start gap-2.5 text-[13px] text-slate-800 cursor-pointer">
    <input type="checkbox" wire:model="{{ $model }}" value="{{ $nilai }}" class="mt-0.5 w-4 h-4 rounded">
    <span>{{ $slot }}</span>
</label>
