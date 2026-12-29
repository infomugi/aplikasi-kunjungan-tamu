@php $zona = \App\Services\Kunjungan\KalenderKerja::ZONA; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Undangan {{ $kunjungan->nomor }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@800&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-alabaster font-sans text-slate-900 antialiased">
    <main class="max-w-md mx-auto p-4 sm:py-10">
        <div class="kartu-tamu p-6">
            <h1 class="font-serif text-2xl font-extrabold">Undangan kunjungan</h1>
            <p class="text-[14px] text-slate-600">{{ $kunjungan->nomor }}, {{ $kunjungan->instansi?->nama }}</p>
            <div class="flex justify-center my-5" role="img" aria-label="Kode QR untuk check-in">{!! $qr !!}</div>
            <p class="text-center text-[13px] text-slate-600">Tunjukkan kode ini kepada resepsionis saat datang.</p>
            <dl class="mt-5 divide-y divide-slate-100 text-[14px]">
                <div class="py-3"><dt class="text-slate-600">Waktu</dt><dd class="font-semibold">{{ $jadwal->mulai->timezone($zona)->locale('id')->isoFormat('dddd, D MMMM Y') }}, {{ $jadwal->mulai->timezone($zona)->format('H.i') }} sampai {{ $jadwal->selesai->timezone($zona)->format('H.i') }} WIB</dd></div>
                <div class="py-3"><dt class="text-slate-600">Lokasi</dt><dd class="font-semibold">{{ $jadwal->ruang->nama }}</dd>@if($jadwal->ruang->lokasi)<dd class="text-slate-600">{{ $jadwal->ruang->lokasi }}</dd>@endif</div>
                <div class="py-3"><dt class="text-slate-600">Pendamping</dt>@foreach($pic as $p)<dd class="font-semibold">{{ $p->pengguna->nama_lengkap }}, {{ $p->unitKerja->nama }}</dd>@endforeach</div>
            </dl>
        </div>
    </main>
</body>
</html>
