<x-kunjungan.publik judul="Lacak kunjungan" keterangan="Lihat status, perbaiki, atau batalkan permohonan Anda.">
    <x-kunjungan.pesan />
    @php $kartu = 'bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 space-y-4'; $zona = \App\Services\Kunjungan\KalenderKerja::ZONA; @endphp

    @if($langkah === 'cari')
        <form wire:submit="kirimKode" class="{{ $kartu }}">
            <x-kunjungan.isian label="Nomor kunjungan" name="nomor"><x-form.input name="nomor" wire:model="nomor" maxlength="20" placeholder="KJ-2026-000123" /></x-kunjungan.isian>
            <x-kunjungan.isian label="Nomor WhatsApp yang didaftarkan" name="telepon"><x-form.input name="telepon" type="tel" wire:model="telepon" maxlength="20" autocomplete="tel" /></x-kunjungan.isian>
            <x-form.button type="submit" size="lg" class="w-full justify-center" loading-target="kirimKode">Kirim kode verifikasi</x-form.button>
        </form>
    @elseif($langkah === 'kode')
        <form wire:submit="buka" class="{{ $kartu }}">
            <x-kunjungan.isian label="Kode verifikasi" name="kode" hint="6 digit, berlaku 5 menit."><x-form.input name="kode" size="lg" wire:model="kode" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus /></x-kunjungan.isian>
            <x-form.button type="submit" size="lg" class="w-full justify-center" loading-target="buka">Lihat status</x-form.button>
            <button type="button" wire:click="ulangi" class="text-[13.5px] text-slate-700 hover:underline cursor-pointer">Ganti nomor</button>
        </form>
    @elseif($kunjungan)
        <section class="{{ $kartu }}">
            <div class="flex items-start justify-between gap-3">
                <div><p class="font-bold text-slate-900">{{ $kunjungan->nomor }}</p><p class="text-[13.5px] text-slate-600">{{ $kunjungan->instansi?->nama }}, {{ $kunjungan->topik }}</p></div>
                <x-kunjungan.status :status="$kunjungan->status" />
            </div>
            @php $posisi = ['DIAJUKAN' => 0, 'PERLU_PERBAIKAN' => 0, 'TERVERIFIKASI' => 1, 'DIDISPOSISI' => 2, 'DIJADWALKAN' => 3, 'BERLANGSUNG' => 4, 'MENUNGGU_LAPORAN' => 5, 'SELESAI' => 5][$kunjungan->status] ?? null; @endphp
            @if($posisi !== null)
                <ol class="space-y-2 text-[13.5px]">
                    @foreach(['Pemeriksaan berkas', 'Keputusan pimpinan', 'Persiapan unit terkait', 'Jadwal ditetapkan', 'Kunjungan berlangsung'] as $i => $langkahnya)
                        <li @if($i === $posisi) aria-current="step" @endif class="flex items-center gap-2.5 {{ $i === $posisi ? 'font-semibold text-slate-900' : ($i < $posisi ? 'text-slate-700' : 'text-slate-500') }}">
                            <span aria-hidden="true" class="w-5 h-5 shrink-0 rounded-full border flex items-center justify-center text-[11px] {{ $i < $posisi ? 'bg-emerald-700 border-emerald-700 text-white' : ($i === $posisi ? 'border-slate-900' : 'border-slate-300') }}">{{ $i < $posisi ? '✓' : $i + 1 }}</span>
                            {{ $langkahnya }}<span class="sr-only">{{ $i < $posisi ? ' (selesai)' : ($i === $posisi ? ' (sekarang)' : '') }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
            @if($catatan)<div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-[13.5px] text-amber-950"><p class="font-semibold">Catatan petugas</p><p class="whitespace-pre-line">{{ $catatan }}</p></div>@endif
            @if($kunjungan->status === 'DIJADWALKAN' && $kunjungan->jadwalAktif)
                <p class="text-[14px] text-slate-700">{{ $kunjungan->jadwalAktif->mulai->timezone($zona)->locale('id')->isoFormat('dddd, D MMMM Y, HH.mm') }} WIB di {{ $kunjungan->jadwalAktif->ruang->nama }}.</p>
                <a href="{{ $undangan }}" class="inline-block font-semibold text-[14px] text-slate-900 underline underline-offset-4">Buka undangan dan kode QR</a>
            @endif
        </section>

        @if($kunjungan->status === 'PERLU_PERBAIKAN')
            <form wire:submit="perbaiki" class="{{ $kartu }}" novalidate>
                <h2 class="font-semibold text-slate-900">Perbaiki permohonan</h2>
                @include('livewire.frontend.kunjungan._isi') @include('livewire.frontend.kunjungan._jadwal')
                @include('livewire.frontend.kunjungan._surat', ['label' => 'Surat pengganti (opsional)'])
                <x-form.button type="submit" class="w-full justify-center" loading-target="perbaiki">Kirim perbaikan</x-form.button>
            </form>
        @endif

        @if($bisaBatal)
            <form wire:submit="batalkan" wire:confirm="Batalkan kunjungan ini? Pembatalan tidak dapat diurungkan." class="{{ $kartu }}">
                <h2 class="font-semibold text-slate-900">Batalkan kunjungan</h2>
                <x-kunjungan.isian label="Alasan" name="alasan_batal"><x-form.textarea name="alasan_batal" wire:model="alasan_batal" rows="2" maxlength="500" /></x-kunjungan.isian>
                <x-form.button type="submit" variant="danger" loading-target="batalkan">Batalkan kunjungan</x-form.button>
            </form>
        @endif
    @endif
</x-kunjungan.publik>
