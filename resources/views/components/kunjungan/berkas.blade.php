{{-- Pemilih berkas dengan nama berkas terpilih dan kemajuan unggah. --}}
@props(['label', 'name', 'hint' => 'PDF, JPG, atau PNG, maksimal 10 MB.', 'multiple' => false, 'besar' => false, 'terpilih' => null])
@php $aksen = \App\Support\TemaPanel::hostinger() ? 'focus-within:border-hpanel-purple' : 'focus-within:border-[var(--cms-primary,#0049B8)]'; @endphp
<x-kunjungan.isian :label="$label" :name="$name" :hint="$hint">
    <div x-data="{ nama: @js($terpilih ? [$terpilih] : []), proses: null, gagal: false }"
        x-on:livewire-upload-start="proses = 0; gagal = false"
        x-on:livewire-upload-progress="proses = $event.detail.progress"
        x-on:livewire-upload-finish="proses = null"
        x-on:livewire-upload-cancel="proses = null; nama = []"
        x-on:livewire-upload-error="proses = null; gagal = true; nama = []"
        class="relative flex items-center {{ $besar ? 'flex-col justify-center text-center gap-1 px-4 py-6' : 'gap-3 p-3.5' }} rounded-xl border border-dashed border-slate-300 bg-slate-50 hover:border-slate-400 transition-colors {{ $aksen }}">
        <span class="shrink-0" wire:ignore><i data-lucide="paperclip" class="w-4 h-4 text-slate-600"></i></span>
        <div class="min-w-0 max-w-full flex-1 text-[13px]">
            <p x-show="nama.length === 0" class="text-slate-700"><span class="font-semibold text-slate-900">Pilih berkas</span> atau tarik ke sini</p>
            <template x-for="n in nama" :key="n"><p class="font-medium text-slate-900 truncate" x-text="n"></p></template>
            <p x-show="proses !== null" x-cloak role="status" class="text-[12px] text-slate-600">Mengunggah <span x-text="proses"></span>%</p>
            <p x-show="gagal" x-cloak role="alert" class="text-[12px] text-rose-700">Berkas gagal diunggah. Periksa ukuran dan jenisnya, lalu pilih lagi.</p>
        </div>
        <span x-show="nama.length > 0 && proses === null" x-cloak class="shrink-0 text-[12.5px] font-semibold text-slate-700">Ganti</span>
        {{-- Menutupi seluruh kotak, jadi klik dan tarik-lepas memakai perilaku bawaan browser. --}}
        <input id="{{ $name }}" type="file" wire:model="{{ $name }}" accept=".pdf,.jpg,.jpeg,.png" @if($multiple) multiple @endif
            x-on:change="nama = [...$event.target.files].map(f => f.name)" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
    </div>
    {{ $slot }}
</x-kunjungan.isian>
