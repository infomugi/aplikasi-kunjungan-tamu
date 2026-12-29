<div class="space-y-6 max-w-3xl">
    <x-kunjungan.pesan />
    <x-table.header title="Tamu Tanpa Janji" subtitle="Daftarkan tamu yang datang langsung. Permohonan masuk ke antrean pimpinan." badge="Modul Kunjungan" icon="user-plus" color="idds" />
    <form wire:submit="simpan" class="space-y-5" novalidate>
        <x-kunjungan.panel judul="Instansi dan kontak">@include('livewire.frontend.kunjungan._tamu')</x-kunjungan.panel>
        <x-kunjungan.panel judul="Keperluan">
            @include('livewire.frontend.kunjungan._isi')
            @include('livewire.frontend.kunjungan._surat', ['label' => 'Surat (opsional)'])
            @include('livewire.frontend.kunjungan._setuju', ['teks' => 'Tamu sudah diberi tahu dan setuju data kontaknya dipakai untuk memproses kunjungan.'])
            <x-form.button type="submit" loading-target="simpan,surat">Daftarkan tamu</x-form.button>
        </x-kunjungan.panel>
    </form>
</div>
