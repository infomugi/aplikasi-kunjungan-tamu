{{-- Isi kolom "Kunjungan" di semua tabel. Slot dipakai untuk keterangan tambahan di ponsel. --}}
@props(['k', 'tautan' => true])
<div class="min-w-[120px]">
    @if($tautan)<a href="{{ route('admin.kunjungan.detail', $k->id) }}" wire:navigate class="text-[13px] font-semibold text-slate-900 hover:underline">{{ $k->instansi?->nama ?? 'Tamu perorangan' }}</a>
    @else<p class="text-[13px] font-semibold text-slate-900">{{ $k->instansi?->nama ?? 'Tamu perorangan' }}</p>@endif
    <p class="text-[12px] text-slate-600 line-clamp-2">{{ $k->topik }}</p>
    <p class="text-[12px] text-slate-600 whitespace-nowrap">{{ $k->nomor }}{{ $k->jenis === \App\Models\Kunjungan\Kunjungan::LANGSUNG ? ', tanpa janji' : '' }}</p>
    {{ $slot }}
</div>
