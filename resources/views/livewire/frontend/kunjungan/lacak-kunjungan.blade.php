<x-kunjungan.publik tujuan="ajukan" judul="Lacak Kunjungan" keterangan="Lihat status, perbaiki, atau batalkan permohonan Anda.">
    <x-kunjungan.pesan />
    @php $zona = \App\Services\Kunjungan\KalenderKerja::ZONA; @endphp

    {{-- wire:key wajib: tanpa kunci, isian langkah berikutnya memakai ulang elemen langkah sebelumnya beserta wire:model-nya. --}}
    @if($langkah === 'cari')
        <x-kunjungan.panel tag="form" wire:key="langkah-buka" wire:submit="buka" novalidate>
            <x-kunjungan.isian label="Nomor kunjungan" name="nomor"><x-form.input name="nomor" wire:model="nomor" data-saring="nomor-kunjungan" autocapitalize="characters" maxlength="20" placeholder="KJ-2026-000123" /></x-kunjungan.isian>
            <x-kunjungan.isian label="Nomor WhatsApp yang didaftarkan" name="telepon"><x-form.input name="telepon" type="tel" wire:model="telepon" inputmode="numeric" data-saring="telepon" maxlength="20" autocomplete="tel" placeholder="08..." /></x-kunjungan.isian>
            <x-kunjungan.tombol type="submit" ikon="search" target="buka" class="w-full">Lihat status</x-kunjungan.tombol>
        </x-kunjungan.panel>
    @elseif($kunjungan)
        <x-kunjungan.panel wire:key="langkah-status">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><p class="font-bold text-slate-900">{{ $kunjungan->nomor }}</p><p class="text-[13.5px] text-slate-600">{{ $kunjungan->instansi?->nama }}, {{ $kunjungan->topik }}</p></div>
                <x-kunjungan.status :status="$kunjungan->status" />
            </div>
            <x-kunjungan.langkah :status="$kunjungan->status" />
            @if($catatan)<x-ui.alert type="warning" title="Catatan petugas"><p class="whitespace-pre-line">{{ $catatan }}</p></x-ui.alert>@endif
            @if($kunjungan->status === 'DIJADWALKAN' && $kunjungan->jadwalAktif)
                <p class="text-[14px] text-slate-700">{{ $kunjungan->jadwalAktif->mulai->timezone($zona)->locale('id')->isoFormat('dddd, D MMMM Y, HH.mm') }} WIB di {{ $kunjungan->jadwalAktif->ruang->nama }}.</p>
                <x-kunjungan.tombol :href="$undangan" ikon="qr-code" class="w-full">Buka undangan dan kode QR</x-kunjungan.tombol>
            @endif
        </x-kunjungan.panel>

        @if($kunjungan->status === 'PERLU_PERBAIKAN')
            <x-kunjungan.panel tag="form" judul="Perbaiki permohonan" wire:key="langkah-perbaiki" wire:submit="perbaiki" novalidate>
                @include('livewire.frontend.kunjungan._isi') @include('livewire.frontend.kunjungan._jadwal')
                @include('livewire.frontend.kunjungan._surat', ['label' => 'Surat pengganti (opsional)', 'besar' => true])
                <x-kunjungan.tombol type="submit" ikon="send" target="perbaiki,surat" class="w-full">Kirim perbaikan</x-kunjungan.tombol>
            </x-kunjungan.panel>
        @endif

        @if($bisaBatal)
            <x-kunjungan.panel tag="form" judul="Batalkan kunjungan" wire:key="langkah-batalkan" wire:submit="batalkan" wire:confirm="Batalkan kunjungan ini? Pembatalan tidak dapat diurungkan.">
                <x-kunjungan.isian label="Alasan" name="alasan_batal"><x-form.textarea name="alasan_batal" wire:model="alasan_batal" rows="2" maxlength="500" /></x-kunjungan.isian>
                <x-kunjungan.tombol type="submit" varian="bahaya" target="batalkan">Batalkan kunjungan</x-kunjungan.tombol>
            </x-kunjungan.panel>
        @endif
    @endif
</x-kunjungan.publik>
