{{-- Pesan hasil tindakan. Digulirkan ke layar karena tombolnya sering berada jauh di bawah. --}}
@foreach(['pesan' => 'success', 'error' => 'danger'] as $kunci => $jenis)
    @if(session()->has($kunci))
        <x-ui.alert :type="$jenis" wire:key="pesan-{{ \Illuminate\Support\Str::random(6) }}" role="{{ $kunci === 'error' ? 'alert' : 'status' }}" class="scroll-mt-24" x-init="$nextTick(() => $el.scrollIntoView({ block: 'nearest' }))">{{ session($kunci) }}</x-ui.alert>
    @endif
@endforeach
