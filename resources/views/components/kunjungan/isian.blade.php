@props(['label', 'name', 'hint' => null])
@php $galat = $errors->has($name); @endphp
<div @if($galat) data-galat @endif {{ $attributes->class(['[&_input]:!border-rose-400 [&_select]:!border-rose-400 [&_[data-pilih]]:!border-rose-400 [&_textarea]:!border-rose-400' => $galat]) }}>
    <label for="{{ $name }}" class="block text-[13px] font-medium text-slate-700 mb-1.5">{{ $label }}</label>
    {{ $slot }}
    @if($hint)<p class="text-[12px] text-slate-600 mt-1">{{ $hint }}</p>@endif
    @error($name)<p role="alert" class="text-[12px] text-rose-700 mt-1">{{ $message }}</p>@enderror
</div>
