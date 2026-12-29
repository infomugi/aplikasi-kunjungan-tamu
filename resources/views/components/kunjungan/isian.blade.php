@props(['label', 'name', 'hint' => null])

<div {{ $attributes }}>
    <label for="{{ $name }}" class="block text-[13px] font-medium text-slate-700 mb-1.5">{{ $label }}</label>
    {{ $slot }}
    @if($hint)<p class="text-[12px] text-slate-600 mt-1">{{ $hint }}</p>@endif
    @error($name)<p role="alert" class="text-[12px] text-rose-700 mt-1">{{ $message }}</p>@enderror
</div>
