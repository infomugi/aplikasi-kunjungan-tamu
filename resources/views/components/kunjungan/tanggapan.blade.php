@props(['status'])
@php
    [$label, $nada] = [
        'TERKIRIM' => ['Menunggu tanggapan', 'tunggu'],
        'DITERIMA' => ['Diterima', 'info'],
        'DIKEMBALIKAN' => ['Dikembalikan', 'bahaya'],
        'DITARIK' => ['Ditarik', 'netral'],
        'SELESAI' => ['Selesai', 'sukses'],
    ][$status] ?? [$status, 'netral'];
@endphp
<x-kunjungan.lencana :nada="$nada">{{ $label }}</x-kunjungan.lencana>
