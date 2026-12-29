<x-kunjungan.publik judul="Ajukan kunjungan" keterangan="Isi data berikut. Nomor kunjungan terbit setelah permohonan terkirim.">
    <x-kunjungan.pesan />

    {{-- wire:key wajib: tanpa kunci, isian langkah berikutnya memakai ulang elemen langkah sebelumnya beserta wire:model-nya. --}}
    @if($langkah === 'isi')
        <form wire:key="langkah-ajukan" wire:submit="ajukan" class="space-y-5" novalidate>
            <x-kunjungan.panel judul="Instansi dan kontak">@include('livewire.frontend.kunjungan._tamu', ['petunjukTelepon' => 'Pastikan benar, karena dipakai untuk melacak permohonan.'])</x-kunjungan.panel>
            <x-kunjungan.panel judul="Rencana kunjungan">@include('livewire.frontend.kunjungan._isi') @include('livewire.frontend.kunjungan._jadwal') @include('livewire.frontend.kunjungan._surat')</x-kunjungan.panel>
            <x-kunjungan.panel judul="Persetujuan">
                @include('livewire.frontend.kunjungan._setuju', ['teks' => 'Saya setuju data kontak ini dipakai untuk memproses kunjungan. Data kontak dihapus '.config('kunjungan.simpan_kontak_bulan').' bulan setelah kunjungan berakhir.'])
                @if($errors->any())<p role="alert" class="text-[13px] text-rose-700">Ada {{ count($errors->keys()) }} isian yang perlu diperbaiki.</p>@endif
                <x-form.button type="submit" size="lg" class="w-full justify-center" loading-target="ajukan,surat">Ajukan kunjungan</x-form.button>
            </x-kunjungan.panel>
        </form>
    @else
        <x-kunjungan.panel wire:key="langkah-selesai" judul="Permohonan terkirim" keterangan="Simpan nomor ini untuk melacak permohonan." role="status">
            <div x-data="{ tersalin: false }" class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <p class="text-2xl font-bold text-slate-900 tracking-tight">{{ $nomor }}</p>
                <x-form.button size="sm" variant="secondary" x-show="window.isSecureContext" x-on:click="navigator.clipboard.writeText('{{ $nomor }}').then(() => tersalin = true)"><span x-text="tersalin ? 'Tersalin' : 'Salin nomor'">Salin nomor</span></x-form.button>
            </div>
            <div>
                <h3 class="text-[13px] font-semibold text-slate-900 mb-2">Tahap berikutnya</h3>
                <x-kunjungan.langkah status="DIAJUKAN" />
            </div>
            <x-form.button :href="route('kunjungan.lacak', ['nomor' => $nomor])" class="w-full justify-center">Lacak permohonan</x-form.button>
        </x-kunjungan.panel>
    @endif
</x-kunjungan.publik>
