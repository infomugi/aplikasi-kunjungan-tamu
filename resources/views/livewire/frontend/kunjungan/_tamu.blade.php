<x-kunjungan.isian label="Nama instansi" name="instansi"><x-form.input name="instansi" wire:model.live.blur="instansi" maxlength="200" autocomplete="organization" /></x-kunjungan.isian>
<x-kunjungan.isian label="Jenis instansi" name="jenis_instansi">
    <x-kunjungan.pilih name="jenis_instansi" wire:model.live="jenis_instansi">
        <option value="">Pilih jenis</option>
        @foreach($this::JENIS_INSTANSI as $kelompok => $pilihan)
            <optgroup label="{{ $kelompok }}">
                @foreach($pilihan as $nilai => $label)<option value="{{ $nilai }}">{{ $label }}</option>@endforeach
            </optgroup>
        @endforeach
    </x-kunjungan.pilih>
</x-kunjungan.isian>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <x-kunjungan.isian label="Provinsi (opsional)" name="provinsi">
        <x-kunjungan.pilih name="provinsi" wire:model.live="provinsi">
            <option value="">Pilih provinsi</option>
            @foreach(\App\Support\Kunjungan\WilayahIndonesia::provinsi() as $nama)<option value="{{ $nama }}">{{ $nama }}</option>@endforeach
        </x-kunjungan.pilih>
    </x-kunjungan.isian>
    <x-kunjungan.isian label="Kabupaten/kota (opsional)" name="kabupaten_kota" wire:key="kabupaten-kota-{{ $provinsi }}">
        <x-kunjungan.pilih name="kabupaten_kota" wire:model.live="kabupaten_kota" :disabled="$provinsi === ''" wire:loading.attr="disabled" wire:target="provinsi">
            <option value="">{{ $provinsi === '' ? 'Pilih provinsi dulu' : 'Pilih kabupaten/kota' }}</option>
            @foreach(\App\Support\Kunjungan\WilayahIndonesia::kabupatenKota($provinsi) as $nama)<option value="{{ $nama }}">{{ $nama }}</option>@endforeach
        </x-kunjungan.pilih>
    </x-kunjungan.isian>
    <x-kunjungan.isian label="Nama penanggung jawab" name="nama"><x-form.input name="nama" wire:model.live.blur="nama" data-saring="nama" maxlength="150" autocomplete="name" /></x-kunjungan.isian>
    <x-kunjungan.isian label="Jabatan (opsional)" name="jabatan"><x-form.input name="jabatan" wire:model.live.blur="jabatan" maxlength="150" /></x-kunjungan.isian>
    <x-kunjungan.isian label="Nomor WhatsApp" name="telepon" :hint="$petunjukTelepon ?? null"><x-form.input name="telepon" type="tel" wire:model.live.blur="telepon" inputmode="numeric" data-saring="telepon" maxlength="20" autocomplete="tel" placeholder="08..." /></x-kunjungan.isian>
    <x-kunjungan.isian label="Email (disarankan)" name="email" hint="Dipakai bila pesan WhatsApp gagal."><x-form.input name="email" type="email" wire:model.live.blur="email" inputmode="email" maxlength="150" autocomplete="email" /></x-kunjungan.isian>
</div>
