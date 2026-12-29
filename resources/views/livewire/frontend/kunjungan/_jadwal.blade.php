@foreach(['Pilihan jadwal pertama', 'Pilihan jadwal kedua (opsional)'] as $i => $judul)
    <fieldset wire:key="jadwal-{{ $i }}">
        <legend class="text-[13px] font-medium text-slate-700 mb-1.5">{{ $judul }}</legend>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <x-kunjungan.isian class="col-span-2" label="Tanggal" name="jadwal.{{ $i }}.tanggal"><x-form.input name="jadwal.{{ $i }}.tanggal" type="date" min="{{ $paling }}" wire:model.live.blur="jadwal.{{ $i }}.tanggal" /></x-kunjungan.isian>
            <x-kunjungan.isian label="Jam mulai" name="jadwal.{{ $i }}.mulai"><x-form.input name="jadwal.{{ $i }}.mulai" type="time" wire:model="jadwal.{{ $i }}.mulai" /></x-kunjungan.isian>
            <x-kunjungan.isian label="Jam selesai" name="jadwal.{{ $i }}.selesai"><x-form.input name="jadwal.{{ $i }}.selesai" type="time" wire:model="jadwal.{{ $i }}.selesai" /></x-kunjungan.isian>
        </div>
    </fieldset>
@endforeach
<p class="text-[12.5px] text-slate-600">Paling cepat {{ \Carbon\Carbon::parse($paling)->locale('id')->isoFormat('dddd, D MMMM Y') }}. Jadwal akhir ditetapkan setelah permohonan disetujui.</p>
