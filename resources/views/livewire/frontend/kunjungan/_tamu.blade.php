<x-kunjungan.isian label="Nama instansi" name="instansi"><x-form.input name="instansi" wire:model="instansi" maxlength="200" autocomplete="organization" /></x-kunjungan.isian>
<x-kunjungan.isian label="Jenis instansi" name="jenis_instansi">
    <x-form.select name="jenis_instansi" wire:model="jenis_instansi">
        <option value="">Pilih jenis</option>
        @foreach($this::JENIS_INSTANSI as $nilai => $label)<option value="{{ $nilai }}">{{ $label }}</option>@endforeach
    </x-form.select>
</x-kunjungan.isian>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <x-kunjungan.isian label="Kabupaten/kota (opsional)" name="kabupaten_kota"><x-form.input name="kabupaten_kota" wire:model="kabupaten_kota" maxlength="100" /></x-kunjungan.isian>
    <x-kunjungan.isian label="Provinsi (opsional)" name="provinsi"><x-form.input name="provinsi" wire:model="provinsi" maxlength="100" /></x-kunjungan.isian>
    <x-kunjungan.isian label="Nama penanggung jawab" name="nama"><x-form.input name="nama" wire:model="nama" maxlength="150" autocomplete="name" /></x-kunjungan.isian>
    <x-kunjungan.isian label="Jabatan (opsional)" name="jabatan"><x-form.input name="jabatan" wire:model="jabatan" maxlength="150" /></x-kunjungan.isian>
    <x-kunjungan.isian label="Nomor WhatsApp" name="telepon" :hint="$petunjukTelepon ?? null"><x-form.input name="telepon" type="tel" wire:model="telepon" maxlength="20" autocomplete="tel" placeholder="08..." /></x-kunjungan.isian>
    <x-kunjungan.isian label="Email (disarankan)" name="email" hint="Dipakai bila pesan WhatsApp gagal."><x-form.input name="email" type="email" wire:model="email" maxlength="150" autocomplete="email" /></x-kunjungan.isian>
</div>
