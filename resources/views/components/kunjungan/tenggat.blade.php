@props(['tenggat'])
@if($tenggat)
    <p {{ $attributes->merge(['class' => 'text-[12px] whitespace-nowrap '.($tenggat->isPast() ? 'font-semibold text-rose-700' : 'text-slate-600')]) }}>{{ $tenggat->isPast() ? 'Lewat batas' : 'Batas' }} {{ $tenggat->locale('id')->isoFormat('D MMM') }}</p>
@endif
