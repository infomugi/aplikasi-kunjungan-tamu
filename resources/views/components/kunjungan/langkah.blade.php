{{-- Tahap kunjungan yang sama untuk tamu dan petugas. --}}
@props(['status'])
@php $posisi = ['DIAJUKAN' => 0, 'PERLU_PERBAIKAN' => 0, 'TERVERIFIKASI' => 1, 'DIDISPOSISI' => 2, 'DIJADWALKAN' => 3, 'BERLANGSUNG' => 4, 'MENUNGGU_LAPORAN' => 5, 'SELESAI' => 5][$status] ?? null; @endphp
@if($posisi !== null)
    <ol {{ $attributes->merge(['class' => 'space-y-2 text-[13px]']) }}>
        @foreach(['Pemeriksaan berkas', 'Keputusan pimpinan', 'Persiapan unit terkait', 'Jadwal ditetapkan', 'Kunjungan berlangsung'] as $i => $nama)
            <li @if($i === $posisi) aria-current="step" @endif class="flex items-center gap-2.5 {{ $i === $posisi ? 'font-semibold text-slate-900' : ($i < $posisi ? 'text-slate-700' : 'text-slate-500') }}">
                <span aria-hidden="true" class="w-5 h-5 shrink-0 rounded-full border flex items-center justify-center text-[11px] {{ $i < $posisi ? 'bg-emerald-700 border-emerald-700 text-white' : ($i === $posisi ? 'border-slate-900' : 'border-slate-300') }}">{{ $i < $posisi ? '✓' : $i + 1 }}</span>
                <span>{{ $nama }}<span class="sr-only">{{ $i < $posisi ? ' (selesai)' : ($i === $posisi ? ' (sekarang)' : '') }}</span></span>
            </li>
        @endforeach
    </ol>
@endif
