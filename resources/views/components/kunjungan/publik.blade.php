@props(['judul', 'keterangan' => null])
<div class="min-h-screen bg-slate-50">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-2xl mx-auto px-4 py-3.5 flex items-center justify-between gap-4">
            <a href="{{ route('kunjungan.ajukan') }}" class="font-bold text-[15px] text-slate-900">Kunjungan Tamu</a>
            <nav aria-label="Menu tamu" class="flex gap-4 text-[13.5px] font-medium">
                @foreach(['kunjungan.ajukan' => 'Ajukan', 'kunjungan.lacak' => 'Lacak'] as $rute => $label)
                    <a href="{{ route($rute) }}" @if(request()->routeIs($rute)) aria-current="page" @endif class="{{ request()->routeIs($rute) ? 'text-slate-900 underline underline-offset-4' : 'text-slate-600 hover:text-slate-900' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </header>
    <main class="max-w-2xl mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">{{ $judul }}</h1>
        @if($keterangan)<p class="text-[14px] text-slate-600 mt-1">{{ $keterangan }}</p>@endif
        <div class="mt-6 space-y-5">{{ $slot }}</div>
    </main>
    <footer class="max-w-2xl mx-auto px-4 pb-8 text-[12.5px] text-slate-600">Sekretariat Daerah Kabupaten Bandung. Petugas? <a href="{{ route('login') }}" class="font-semibold text-slate-900 underline underline-offset-4">Masuk ke panel</a></footer>
</div>
