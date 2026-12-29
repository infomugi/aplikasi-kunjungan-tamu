<div class="space-y-6">
    <x-kunjungan.pesan />
    <x-table.header title="Ruang" subtitle="Ruang yang dapat dipesan untuk kunjungan." badge="Modul Kunjungan" icon="door-open" color="idds">
        <x-slot:actions><x-form.button icon="plus-circle" wire:click="buka">Tambah ruang</x-form.button></x-slot:actions>
    </x-table.header>
    <x-table.card>
        <x-table.table loading-target="simpan,ubahAktif">
            <x-table.thead><tr><x-table.th>Ruang</x-table.th><x-table.th>Kapasitas</x-table.th><x-table.th>Status</x-table.th><x-table.th align="right">Aksi</x-table.th></tr></x-table.thead>
            <x-table.tbody>
                @forelse($daftar as $r)
                    <x-table.tr wire:key="r-{{ $r->id }}">
                        <x-table.td><p class="text-[13px] font-semibold text-slate-900">{{ $r->nama }}</p>@if($r->lokasi)<p class="text-[12px] text-slate-600">{{ $r->lokasi }}</p>@endif</x-table.td>
                        <x-table.td>{{ $r->kapasitas ? $r->kapasitas.' orang' : 'Belum diisi' }}</x-table.td>
                        <x-table.td><x-kunjungan.lencana :nada="$r->aktif ? 'sukses' : 'netral'">{{ $r->aktif ? 'Aktif' : 'Nonaktif' }}</x-kunjungan.lencana></x-table.td>
                        <x-table.td align="right"><div class="flex justify-end gap-1.5"><x-form.button size="sm" variant="secondary" wire:click="buka('{{ $r->id }}')">Ubah</x-form.button><x-form.button size="sm" variant="{{ $r->aktif ? 'danger' : 'secondary' }}" wire:click="ubahAktif('{{ $r->id }}')" wire:confirm="{{ $r->aktif ? 'Nonaktifkan ruang ini? Ruang tidak dapat dipilih untuk jadwal baru.' : 'Aktifkan ruang ini?' }}">{{ $r->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</x-form.button></div></x-table.td>
                    </x-table.tr>
                @empty
                    <x-table.empty colspan="4" icon="door-open" title="Belum ada ruang" description="Tambahkan ruang sebelum menetapkan jadwal kunjungan." />
                @endforelse
            </x-table.tbody>
        </x-table.table>
    </x-table.card>
    @if($tampilkanModal)
        <x-ui.dialog :title="$editId ? 'Ubah ruang' : 'Tambah ruang'" max-width="max-w-[520px]" on-close="tutup">
            <form wire:submit="simpan" class="space-y-4">
                <x-kunjungan.isian label="Nama ruang" name="nama"><x-form.input name="nama" wire:model="nama" maxlength="100" /></x-kunjungan.isian>
                <x-kunjungan.isian label="Lokasi (opsional)" name="lokasi" hint="Dicantumkan di undangan tamu."><x-form.input name="lokasi" wire:model="lokasi" maxlength="200" /></x-kunjungan.isian>
                <x-kunjungan.isian label="Kapasitas (opsional)" name="kapasitas"><x-form.input name="kapasitas" inputmode="numeric" maxlength="5" data-saring="angka" wire:model="kapasitas" /></x-kunjungan.isian>
                <div class="flex justify-end gap-2.5 pt-3"><x-form.button variant="secondary" wire:click="tutup">Batal</x-form.button><x-form.button type="submit" loading-target="simpan">Simpan</x-form.button></div>
            </form>
        </x-ui.dialog>
    @endif
</div>
