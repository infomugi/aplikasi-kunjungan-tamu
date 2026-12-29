@foreach(['pesan' => 'border-emerald-200 bg-emerald-50 text-emerald-900', 'error' => 'border-rose-200 bg-rose-50 text-rose-900'] as $kunci => $warna)
    @if(session()->has($kunci))
        <div role="{{ $kunci === 'error' ? 'alert' : 'status' }}" class="p-3.5 rounded-xl border text-[13px] font-medium {{ $warna }}">{{ session($kunci) }}</div>
    @endif
@endforeach
