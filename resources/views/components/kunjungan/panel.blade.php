@props(['judul' => null, 'keterangan' => null, 'tag' => 'section'])
<{{ $tag }} {{ $attributes->merge(['wire:key' => 'panel-'.\Illuminate\Support\Str::slug($judul ?? 'tanpa-judul'), 'class' => 'panel-kunjungan bg-white border border-slate-200 rounded-2xl p-5 space-y-4']) }}>
    @if($judul)
        <div>
            <h2 class="text-[15px] font-semibold text-slate-900">{{ $judul }}</h2>
            @if($keterangan)<p class="text-[12.5px] text-slate-600 mt-0.5">{{ $keterangan }}</p>@endif
        </div>
    @endif
    {{ $slot }}
</{{ $tag }}>
