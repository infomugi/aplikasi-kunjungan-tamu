@props(['judul', 'keterangan' => null])
<section {{ $attributes->merge(['wire:key' => 'panel-'.\Illuminate\Support\Str::slug($judul), 'class' => 'bg-white border border-slate-200 rounded-2xl p-5 space-y-4']) }}>
    <div>
        <h2 class="text-[15px] font-semibold text-slate-900">{{ $judul }}</h2>
        @if($keterangan)<p class="text-[12.5px] text-slate-600 mt-0.5">{{ $keterangan }}</p>@endif
    </div>
    {{ $slot }}
</section>
