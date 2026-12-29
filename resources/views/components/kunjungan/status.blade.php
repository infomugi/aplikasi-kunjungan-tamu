@props(['status'])
@php
    $nada = match ($status) {
        'SELESAI', 'BERLANGSUNG' => 'sukses',
        'DITOLAK', 'DIBATALKAN', 'TIDAK_HADIR' => 'netral',
        'PERLU_PERBAIKAN' => 'bahaya',
        'DIJADWALKAN' => 'info',
        default => 'tunggu',
    };
@endphp
<x-kunjungan.lencana :nada="$nada">{{ \App\Models\Kunjungan\Kunjungan::STATUS[$status] ?? $status }}</x-kunjungan.lencana>
