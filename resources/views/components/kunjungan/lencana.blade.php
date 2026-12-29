{{-- Satu bentuk lencana untuk semua status di modul kunjungan. --}}
@props(['nada' => 'netral'])
@php
    $warna = [
        'sukses' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'tunggu' => 'bg-amber-50 text-amber-900 border-amber-200',
        'bahaya' => 'bg-rose-50 text-rose-800 border-rose-200',
        'info' => 'bg-sky-50 text-sky-900 border-sky-200',
        'netral' => 'bg-slate-100 text-slate-700 border-slate-200',
    ][$nada];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex px-2.5 py-1 rounded-full text-[11.5px] font-semibold border whitespace-nowrap '.$warna]) }}>{{ $slot }}</span>
