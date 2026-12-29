<div class="space-y-6">
    @if(session()->has('pesan'))
        <div role="status" class="p-3.5 rounded-xl bg-white border border-emerald-200 text-emerald-800 text-[13px] font-medium">{{ session('pesan') }}</div>
    @endif

    <x-table.header title="Penugasan Kunjungan" subtitle="Menentukan data kunjungan yang boleh dilihat tiap pegawai. Untuk mengubah penugasan, cabut lalu buat yang baru." badge="Modul Kunjungan" icon="user-check" color="idds">
        <x-slot:actions>
            <x-form.button icon="plus-circle" wire:click="bukaTambah">Tambah Penugasan</x-form.button>
        </x-slot:actions>
    </x-table.header>

    <x-table.filter-bar search-placeholder="Cari nama, jabatan, atau unit..." search-model="cari" />

    <x-table.card>
        <x-table.table loading-target="cari,simpan,cabut">
            <x-table.thead>
                <tr>
                    <x-table.th>Pegawai</x-table.th>
                    <x-table.th>Unit</x-table.th>
                    <x-table.th>Peran</x-table.th>
                    <x-table.th>Masa Berlaku</x-table.th>
                    <x-table.th align="center">Status</x-table.th>
                    <x-table.th align="right">Aksi</x-table.th>
                </tr>
            </x-table.thead>
            <x-table.tbody>
                @forelse($daftar as $p)
                    @php
                        [$status, $warna] = match (true) {
                            $p->dicabut_pada !== null => ['Dicabut', 'bg-slate-100 text-slate-600 border-slate-200'],
                            $p->selesai && $p->selesai->toDateString() < $hariIni => ['Berakhir', 'bg-slate-100 text-slate-600 border-slate-200'],
                            $p->mulai->toDateString() > $hariIni => ['Belum mulai', 'bg-amber-50 text-amber-800 border-amber-200'],
                            ! $p->unitKerja->aktif => ['Unit nonaktif', 'bg-amber-50 text-amber-800 border-amber-200'],
                            default => ['Berlaku', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                        };
                    @endphp
                    <x-table.tr wire:key="penugasan-{{ $p->id }}">
                        <x-table.td>
                            <p class="text-[13px] font-semibold text-slate-900">{{ $p->pengguna?->nama_lengkap ?? 'Akun dihapus' }}</p>
                            <p class="text-[11.5px] text-slate-500">{{ $p->jabatan }}@if($p->mewakili), mewakili {{ $p->mewakili->pengguna?->nama_lengkap ?? 'akun dihapus' }}@endif</p>
                        </x-table.td>
                        <x-table.td>{{ $p->unitKerja->nama }}</x-table.td>
                        <x-table.td>{{ \App\Models\Kunjungan\Penugasan::PERAN[$p->peran] ?? $p->peran }}</x-table.td>
                        <x-table.td>{{ $p->mulai->isoFormat('D MMM Y') }} s.d. {{ $p->selesai?->isoFormat('D MMM Y') ?? 'seterusnya' }}</x-table.td>
                        <x-table.td align="center">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-semibold border whitespace-nowrap {{ $warna }}">{{ $status }}</span>
                        </x-table.td>
                        <x-table.td align="right">
                            @if(in_array($status, ['Berlaku', 'Belum mulai', 'Unit nonaktif'], true))
                                <x-form.button size="sm" variant="danger" wire:click="cabut('{{ $p->id }}')" wire:confirm="Cabut penugasan ini? Akses pegawai berhenti saat ini juga.">Cabut</x-form.button>
                            @endif
                        </x-table.td>
                    </x-table.tr>
                @empty
                    <x-table.empty colspan="6" icon="user-check" title="Belum ada penugasan" description="Tambahkan penugasan agar pegawai dapat membuka data kunjungan." resetAction="resetCari" />
                @endforelse
            </x-table.tbody>
        </x-table.table>
        @if($daftar->hasPages())<div class="p-4">{{ $daftar->links() }}</div>@endif
    </x-table.card>

    @if($tampilkanModal)
        <x-ui.dialog title="Tambah Penugasan" max-width="max-w-[600px]" on-close="tutup">
            <form wire:submit="simpan" class="space-y-4">
                <div>
                    <label for="pengguna_id" class="block text-[13px] font-medium text-slate-700 mb-1.5">Pegawai</label>
                    <x-form.select name="pengguna_id" wire:model="pengguna_id">
                        <option value="">Pilih pegawai</option>
                        @foreach($pilihanPengguna as $u)<option value="{{ $u->id }}">{{ $u->nama_lengkap }} ({{ $u->email }})</option>@endforeach
                    </x-form.select>
                    @error('pengguna_id') <p role="alert" class="text-[12px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="unit_kerja_id" class="block text-[13px] font-medium text-slate-700 mb-1.5">Unit kerja</label>
                        <x-form.select name="unit_kerja_id" wire:model="unit_kerja_id">
                            <option value="">Pilih unit</option>
                            @foreach($pilihanUnit as $u)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endforeach
                        </x-form.select>
                        @error('unit_kerja_id') <p role="alert" class="text-[12px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="peran" class="block text-[13px] font-medium text-slate-700 mb-1.5">Peran</label>
                        <x-form.select name="peran" wire:model="peran">
                            <option value="">Pilih peran</option>
                            @foreach(\App\Models\Kunjungan\Penugasan::PERAN as $nilai => $label)<option value="{{ $nilai }}">{{ $label }}</option>@endforeach
                        </x-form.select>
                        @error('peran') <p role="alert" class="text-[12px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label for="jabatan" class="block text-[13px] font-medium text-slate-700 mb-1.5">Jabatan</label>
                    <x-form.input name="jabatan" wire:model="jabatan" maxlength="150" required />
                    @error('jabatan') <p role="alert" class="text-[12px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="mulai" class="block text-[13px] font-medium text-slate-700 mb-1.5">Mulai</label>
                        <x-form.input name="mulai" type="date" wire:model="mulai" required />
                        @error('mulai') <p role="alert" class="text-[12px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="selesai" class="block text-[13px] font-medium text-slate-700 mb-1.5">Selesai (opsional)</label>
                        <x-form.input name="selesai" type="date" wire:model="selesai" />
                        @error('selesai') <p role="alert" class="text-[12px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label for="mewakili_id" class="block text-[13px] font-medium text-slate-700 mb-1.5">Mewakili pejabat (untuk Plt/Plh)</label>
                    <x-form.select name="mewakili_id" wire:model="mewakili_id">
                        <option value="">Bukan Plt/Plh</option>
                        @foreach($pilihanDiwakili as $d)<option value="{{ $d->id }}">{{ $d->pengguna?->nama_lengkap }}, {{ $d->jabatan }} ({{ $d->unitKerja->nama }})</option>@endforeach
                    </x-form.select>
                    @error('mewakili_id') <p role="alert" class="text-[12px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-2.5 pt-3">
                    <x-form.button variant="secondary" wire:click="tutup">Batal</x-form.button>
                    <x-form.button type="submit" loading-target="simpan">Simpan</x-form.button>
                </div>
            </form>
        </x-ui.dialog>
    @endif
</div>
