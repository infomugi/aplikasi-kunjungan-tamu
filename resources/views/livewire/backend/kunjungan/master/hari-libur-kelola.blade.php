<div class="space-y-6">
    <x-kunjungan.pesan />
    <x-table.header title="Hari Libur dan Batas Waktu" subtitle="Dipakai untuk menghitung hari kerja, pengingat, dan eskalasi." badge="Modul Kunjungan" icon="calendar-off" color="idds" />
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
        <div class="lg:col-span-2 min-w-0">
            <x-table.card title="Hari libur">
                <x-table.table>
                    <x-table.thead><tr><x-table.th>Tanggal</x-table.th><x-table.th>Keterangan</x-table.th><x-table.th align="right">Aksi</x-table.th></tr></x-table.thead>
                    <x-table.tbody>
                        @forelse($daftar as $h)
                            <x-table.tr wire:key="h-{{ $h->id }}"><x-table.td>{{ $h->tanggal->locale('id')->isoFormat('dddd, D MMMM Y') }}</x-table.td><x-table.td>{{ $h->keterangan }}</x-table.td><x-table.td align="right"><x-form.button size="sm" variant="danger" wire:click="hapus('{{ $h->id }}')" wire:confirm="Hapus hari libur ini?">Hapus</x-form.button></x-table.td></x-table.tr>
                        @empty
                            <x-table.empty colspan="3" icon="calendar-off" title="Belum ada hari libur" description="Sabtu dan Minggu sudah dihitung libur. Tambahkan libur nasional dan cuti bersama." />
                        @endforelse
                    </x-table.tbody>
                </x-table.table>
            </x-table.card>
        </div>
        <div class="space-y-5">
            <x-kunjungan.panel judul="Tambah hari libur">
                <form wire:submit="tambah" class="space-y-4">
                    <x-kunjungan.isian label="Tanggal" name="tanggal"><x-form.input name="tanggal" type="date" wire:model="tanggal" /></x-kunjungan.isian>
                    <x-kunjungan.isian label="Keterangan" name="keterangan"><x-form.input name="keterangan" wire:model="keterangan" maxlength="150" /></x-kunjungan.isian>
                    <x-form.button type="submit" loading-target="tambah">Tambah</x-form.button>
                </form>
            </x-kunjungan.panel>
            <x-kunjungan.panel judul="Batas waktu" keterangan="Dalam hari kerja.">
                <form wire:submit="simpanBatas" class="space-y-4">
                    @foreach(\App\Services\Kunjungan\KalenderKerja::BATAS as $nama => [$bawaan, $label])
                        <x-kunjungan.isian :label="$label" name="batas.{{ $nama }}"><x-form.input name="batas.{{ $nama }}" inputmode="numeric" maxlength="2" data-saring="angka" wire:model="batas.{{ $nama }}" /></x-kunjungan.isian>
                    @endforeach
                    <x-form.button type="submit" loading-target="simpanBatas">Simpan</x-form.button>
                </form>
            </x-kunjungan.panel>
        </div>
    </div>
</div>
