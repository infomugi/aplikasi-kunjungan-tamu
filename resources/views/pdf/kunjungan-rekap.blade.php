<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Kunjungan</title>
    <style>
        @page { size: A4 landscape; margin: 32px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 8pt; color: #1e293b; }
        h1 { font-size: 14pt; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>Rekap Kunjungan Tamu</h1>
    <div>Periode {{ \Carbon\Carbon::parse($saring['dari'])->locale('id')->isoFormat('D MMMM Y') }} sampai {{ \Carbon\Carbon::parse($saring['sampai'])->locale('id')->isoFormat('D MMMM Y') }}. {{ count($baris) }} kunjungan. Dicetak {{ $dicetak->locale('id')->isoFormat('D MMMM Y, HH.mm') }} WIB.</div>
    <table>
        <thead><tr>@foreach($kolom as $k)<th>{{ $k }}</th>@endforeach</tr></thead>
        <tbody>@forelse($baris as $b)<tr>@foreach($b as $sel)<td>{{ $sel }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($kolom) }}">Tidak ada data.</td></tr>@endforelse</tbody>
    </table>
</body>
</html>
