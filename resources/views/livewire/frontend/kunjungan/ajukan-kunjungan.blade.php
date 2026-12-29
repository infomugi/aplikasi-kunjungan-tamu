<x-kunjungan.publik judul="Ajukan Kunjungan" keterangan="Isi tiga langkah berikut. Nomor kunjungan terbit setelah permohonan terkirim.">
    <x-kunjungan.pesan />

    {{-- wire:key per tahap wajib: tanpa kunci, isian tahap berikutnya memakai ulang elemen tahap sebelumnya beserta wire:model-nya. --}}
    @if($langkah === 'isi')
        <form wire:key="langkah-ajukan-{{ $tahap }}" wire:submit="{{ $tahap < 3 ? 'lanjut' : 'ajukan' }}" class="kartu-tamu overflow-hidden" novalidate>
            <x-kunjungan.tahapan :daftar="[1 => 'Identitas', 2 => 'Rencana', 3 => 'Berkas']" :aktif="$tahap" />

            <div class="p-4 sm:p-6 space-y-4">
                @php [$judulTahap, $ketTahap] = [
                    1 => ['Instansi dan kontak', 'Data kontak hanya dilihat petugas yang memproses kunjungan.'],
                    2 => ['Rencana kunjungan', 'Tujuan, jumlah rombongan, dan pilihan jadwal.'],
                    3 => ['Surat dan persetujuan', 'Periksa ringkasan, lalu unggah surat permohonan.'],
                ][$tahap]; @endphp
                <div>
                    <h2 id="judul-tahap" tabindex="-1" class="text-[15px] font-extrabold text-slate-900 focus:outline-none">{{ $judulTahap }}</h2>
                    <p class="mt-0.5 text-[12px] text-slate-600">{{ $ketTahap }}</p>
                </div>

                @if($tahap === 1)
                    @include('livewire.frontend.kunjungan._tamu', ['petunjukTelepon' => 'Pastikan benar, karena dipakai untuk melacak permohonan.'])
                @elseif($tahap === 2)
                    @include('livewire.frontend.kunjungan._isi')
                    @include('livewire.frontend.kunjungan._jadwal')
                @else
                    <dl class="rounded-xl border border-line bg-alabaster/60 px-4 divide-y divide-line text-[13px]">
                        @foreach($ringkasan as $nama => $isi)
                            <div class="py-2.5 sm:grid sm:grid-cols-[9rem_1fr] sm:gap-3"><dt class="text-slate-600">{{ $nama }}</dt><dd class="font-semibold text-slate-900 break-words">{{ $isi }}</dd></div>
                        @endforeach
                    </dl>
                    @include('livewire.frontend.kunjungan._surat', ['besar' => true])
                    <div class="rounded-xl border border-line bg-alabaster/60 p-3.5">
                        @include('livewire.frontend.kunjungan._setuju', ['teks' => 'Saya setuju data kontak ini dipakai untuk memproses kunjungan. Data kontak dihapus '.config('kunjungan.simpan_kontak_bulan').' bulan setelah kunjungan berakhir.'])
                    </div>
                @endif
            </div>

            <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3.5 border-t border-line">
                @if($tahap > 1)<x-kunjungan.tombol varian="sekunder" ikon="arrow-left" wire:click="kembali">Kembali</x-kunjungan.tombol>@endif
                <div class="flex flex-1 items-center justify-end gap-3">
                    <span class="hidden sm:inline text-[11.5px] font-semibold text-slate-500">Langkah {{ $tahap }} dari 3</span>
                    @if($tahap < 3)
                        <x-kunjungan.tombol type="submit" ikon-akhir="arrow-right" target="lanjut" class="flex-1 sm:flex-none">Lanjut</x-kunjungan.tombol>
                    @else
                        <x-kunjungan.tombol type="submit" ikon="send" target="ajukan,surat" class="flex-1 sm:flex-none">Ajukan kunjungan</x-kunjungan.tombol>
                    @endif
                </div>
            </div>
        </form>
    @else
        <section wire:key="langkah-selesai" role="status" class="kartu-tamu p-6 sm:p-8 text-center">
            <span class="inline-flex w-12 h-12 rounded-full bg-forest text-gold-light items-center justify-center"><i data-lucide="check" class="w-6 h-6"></i></span>
            <h2 class="mt-4 text-xl font-extrabold text-slate-900">Permohonan terkirim</h2>
            <p class="mt-1.5 text-[13px] text-slate-600">Simpan nomor ini untuk melacak permohonan.</p>
            <div x-data="{ tersalin: false }">
                <div class="mt-4 inline-flex flex-col items-center gap-0.5 px-5 py-3 rounded-xl border border-dashed border-gold/50 bg-gold-tint">
                    <span class="text-[11.5px] font-bold text-slate-600">Nomor kunjungan</span>
                    <span class="font-mono text-lg font-extrabold tracking-wide text-forest">{{ $nomor }}</span>
                </div>
                <div class="mt-5 flex flex-col sm:flex-row justify-center gap-2">
                    <x-kunjungan.tombol varian="sekunder" ikon="copy" x-show="window.isSecureContext" x-on:click="navigator.clipboard.writeText('{{ $nomor }}').then(() => tersalin = true)"><span x-text="tersalin ? 'Tersalin' : 'Salin nomor'">Salin nomor</span></x-kunjungan.tombol>
                    <x-kunjungan.tombol :href="route('kunjungan.lacak', ['nomor' => $nomor])" ikon-akhir="arrow-right">Lacak permohonan</x-kunjungan.tombol>
                </div>
            </div>
            <div class="mt-6 pt-5 border-t border-line text-left">
                <h3 class="text-[13px] font-extrabold text-slate-900 mb-2.5">Tahap berikutnya</h3>
                <x-kunjungan.langkah status="DIAJUKAN" />
            </div>
        </section>
    @endif
</x-kunjungan.publik>
