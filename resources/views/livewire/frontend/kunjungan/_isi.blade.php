<x-kunjungan.isian label="Topik" name="topik"><x-form.input name="topik" wire:model.live.blur="topik" maxlength="200" placeholder="Contoh: Studi tiru layanan digital" /></x-kunjungan.isian>
<x-kunjungan.isian label="Tujuan kunjungan" name="tujuan"><x-form.textarea name="tujuan" wire:model.live.blur="tujuan" rows="4" maxlength="2000" /></x-kunjungan.isian>
<x-kunjungan.isian label="Jumlah rombongan" name="jumlah"><x-form.input name="jumlah" inputmode="numeric" maxlength="4" data-saring="angka" wire:model.live.blur="jumlah" /></x-kunjungan.isian>
