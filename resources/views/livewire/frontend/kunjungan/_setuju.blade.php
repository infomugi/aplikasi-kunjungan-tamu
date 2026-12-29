<div>
    <label class="flex items-start gap-3 text-[13.5px] text-slate-700 cursor-pointer">
        <input type="checkbox" wire:model="setuju" class="mt-0.5 w-4 h-4 rounded">
        <span>{{ $teks }}</span>
    </label>
    @error('setuju')<p role="alert" class="text-[12px] text-rose-700 mt-1">{{ $message }}</p>@enderror
</div>
