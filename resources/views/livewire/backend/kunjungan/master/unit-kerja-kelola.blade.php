<div class="space-y-6">
    @foreach(['pesan' => 'border-emerald-200 text-emerald-800', 'error' => 'border-rose-200 text-rose-800'] as $kunci => $warna)
        @if(session()->has($kunci))
            <div role="status" class="p-3.5 rounded-xl bg-white border text-[13px] font-medium {{ $warna }}">{{ session($kunci) }}</div>
        @endif
    @endforeach

    <x-table.header title="Unit Kerja" subtitle="Struktur Setda, Asisten, Bagian, dan OPD. Unit induk menentukan kunjungan yang terlihat oleh Asisten." badge="Modul Kunjungan" icon="network" color="idds">
        <x-slot:actions>
            <x-form.button icon="plus-circle" wire:click="bukaTambah">Tambah Unit</x-form.button>
        </x-slot:actions>
    </x-table.header>

    <x-table.filter-bar search-placeholder="Cari nama atau singkatan unit..." search-model="cari" />

    <x-table.card>
        <x-table.table loading-target="cari,simpan,ubahAktif">
            <x-table.thead>
                <tr>
                    <x-table.th>Unit</x-table.th>
                    <x-table.th>Jenis</x-table.th>
                    <x-table.th>Unit Induk</x-table.th>
                    <x-table.th align="center">Status</x-table.th>
                    <x-table.th align="right">Aksi</x-table.th>
                </tr>
            </x-table.thead>
            <x-table.tbody>
                @forelse($daftar as $unit)
                    <x-table.tr wire:key="unit-{{ $unit->id }}">
                        <x-table.td>
                            <p class="text-[13px] font-semibold text-slate-900">{{ $unit->nama }}</p>
                            @if($unit->singkatan)<p class="text-[11.5px] text-slate-500">{{ $unit->singkatan }}</p>@endif
                        </x-table.td>
                        <x-table.td>{{ \App\Models\Kunjungan\UnitKerja::JENIS[$unit->jenis] ?? $unit->jenis }}</x-table.td>
                        <x-table.td>{{ $unit->induk?->nama ?? '-' }}</x-table.td>
                        <x-table.td align="center">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $unit->aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">{{ $unit->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </x-table.td>
                        <x-table.td align="right">
                            <div class="flex items-center justify-end gap-1.5">
                                <x-form.button size="sm" variant="secondary" wire:click="bukaEdit('{{ $unit->id }}')">Ubah</x-form.button>
                                @if($unit->jenis !== \App\Models\Kunjungan\UnitKerja::SETDA)
                                    <x-form.button size="sm" variant="{{ $unit->aktif ? 'danger' : 'secondary' }}" wire:click="ubahAktif('{{ $unit->id }}')"
                                        wire:confirm="{{ $unit->aktif ? 'Nonaktifkan unit ini? Semua penugasan di unit ini berhenti berlaku.' : 'Aktifkan unit ini? Penugasannya berlaku kembali.' }}">{{ $unit->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</x-form.button>
                                @endif
                            </div>
                        </x-table.td>
                    </x-table.tr>
                @empty
                    <x-table.empty colspan="5" icon="network" title="Unit tidak ditemukan" description="Ubah kata pencarian atau tambahkan unit baru." resetAction="resetCari" />
                @endforelse
            </x-table.tbody>
        </x-table.table>
    </x-table.card>

    @if($tampilkanModal)
        <x-ui.dialog :title="$editId ? 'Ubah Unit Kerja' : 'Tambah Unit Kerja'" max-width="max-w-[560px]" on-close="tutup">
            <form wire:submit="simpan" class="space-y-4">
                <div>
                    <label for="nama" class="block text-[13px] font-medium text-slate-700 mb-1.5">Nama unit</label>
                    <x-form.input name="nama" wire:model="nama" maxlength="150" required />
                    @error('nama') <p role="alert" class="text-[12px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="singkatan" class="block text-[13px] font-medium text-slate-700 mb-1.5">Singkatan (opsional)</label>
                    <x-form.input name="singkatan" wire:model="singkatan" maxlength="30" />
                    @error('singkatan') <p role="alert" class="text-[12px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                @if($jenis !== \App\Models\Kunjungan\UnitKerja::SETDA)
                    <div>
                        <label for="jenis" class="block text-[13px] font-medium text-slate-700 mb-1.5">Jenis</label>
                        <x-form.select name="jenis" wire:model="jenis">
                            @foreach(\App\Models\Kunjungan\UnitKerja::JENIS as $nilai => $label)
                                @continue($nilai === \App\Models\Kunjungan\UnitKerja::SETDA)
                                <option value="{{ $nilai }}">{{ $label }}</option>
                            @endforeach
                        </x-form.select>
                        @error('jenis') <p role="alert" class="text-[12px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="induk_id" class="block text-[13px] font-medium text-slate-700 mb-1.5">Unit induk</label>
                        <x-form.select name="induk_id" wire:model="induk_id">
                            <option value="">Pilih unit induk</option>
                            @foreach($pilihanInduk as $induk)
                                <option value="{{ $induk->id }}">{{ $induk->nama }}</option>
                            @endforeach
                        </x-form.select>
                        @error('induk_id') <p role="alert" class="text-[12px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endif
                <div class="flex justify-end gap-2.5 pt-3">
                    <x-form.button variant="secondary" wire:click="tutup">Batal</x-form.button>
                    <x-form.button type="submit" loading-target="simpan">Simpan</x-form.button>
                </div>
            </form>
        </x-ui.dialog>
    @endif
</div>
