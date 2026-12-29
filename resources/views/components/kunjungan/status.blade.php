@props(['status'])
@php
    $warna = match ($status) {
        'SELESAI', 'BERLANGSUNG' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'DITOLAK', 'DIBATALKAN', 'TIDAK_HADIR' => 'bg-slate-100 text-slate-700 border-slate-200',
        'PERLU_PERBAIKAN' => 'bg-rose-50 text-rose-800 border-rose-200',
        'DIJADWALKAN' => 'bg-sky-50 text-sky-900 border-sky-200',
        default => 'bg-amber-50 text-amber-900 border-amber-200',
    };
@endphp
<span class="inline-flex px-2.5 py-1 rounded-full text-[11.5px] font-semibold border whitespace-nowrap {{ $warna }}">{{ \App\Models\Kunjungan\Kunjungan::STATUS[$status] ?? $status }}</span>
