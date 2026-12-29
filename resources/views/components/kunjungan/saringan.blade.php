{{-- Saringan cepat di atas tabel. opsi: [[nilai, label], ...] --}}
@props(['model', 'opsi', 'aktif', 'label'])
<div role="group" aria-label="{{ $label }}" {{ $attributes->merge(['class' => 'inline-flex flex-wrap gap-1 p-1 bg-slate-100 border border-slate-200 rounded-xl max-w-full']) }}>
    @foreach($opsi as [$nilai, $teks])
        <button type="button" wire:click="$set('{{ $model }}', {{ json_encode($nilai) }})" aria-pressed="{{ $aktif === $nilai ? 'true' : 'false' }}"
            class="px-3 py-1.5 rounded-lg text-[13px] cursor-pointer transition-colors {{ $aktif === $nilai ? 'bg-white text-slate-900 font-semibold shadow-sm' : 'text-slate-700 font-medium hover:text-slate-900' }}">{{ $teks }}</button>
    @endforeach
</div>
