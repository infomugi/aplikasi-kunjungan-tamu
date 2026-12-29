<x-kunjungan.publik judul="Ajukan kunjungan" keterangan="Isi data berikut. Nomor kunjungan terbit setelah permohonan terkirim. Pastikan nomor WhatsApp benar, karena dipakai untuk melacak permohonan.">
    <x-kunjungan.pesan />
    @php $kartu = 'bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 space-y-4'; @endphp

    {{-- wire:key wajib: tanpa kunci, isian langkah berikutnya memakai ulang elemen langkah sebelumnya beserta wire:model-nya. --}}
    @if($langkah === 'isi')
        <form wire:key="langkah-ajukan" wire:submit="ajukan" class="space-y-5" novalidate>
            <section class="{{ $kartu }}"><h2 class="font-semibold text-slate-900">Instansi dan kontak</h2>@include('livewire.frontend.kunjungan._tamu')</section>
            <section class="{{ $kartu }}"><h2 class="font-semibold text-slate-900">Rencana kunjungan</h2>@include('livewire.frontend.kunjungan._isi') @include('livewire.frontend.kunjungan._jadwal') @include('livewire.frontend.kunjungan._surat')</section>
            <section class="{{ $kartu }}">
                @include('livewire.frontend.kunjungan._setuju', ['teks' => 'Saya setuju data kontak ini dipakai untuk memproses kunjungan. Data kontak dihapus '.config('kunjungan.simpan_kontak_bulan').' bulan setelah kunjungan berakhir.'])
                @if($errors->any())<p role="alert" class="text-[13px] text-rose-700">Beberapa isian perlu diperbaiki. Periksa keterangan di bawah tiap isian.</p>@endif
                <x-form.button type="submit" size="lg" class="w-full justify-center" loading-target="ajukan">Ajukan kunjungan</x-form.button>
            </section>
        </form>
    @else
        <div class="{{ $kartu }} text-center" role="status">
            <p class="text-[14px] text-slate-700">Permohonan Anda sudah kami terima. Simpan nomor ini:</p>
            <p class="text-2xl font-bold text-slate-900 tracking-tight">{{ $nomor }}</p>
            <a href="{{ route('kunjungan.lacak') }}" class="inline-block font-semibold text-[14px] text-slate-900 underline underline-offset-4">Lacak permohonan</a>
        </div>
    @endif
</x-kunjungan.publik>
