<div class="space-y-6">
    <x-table.header title="Rekap Kunjungan" subtitle="Menurut tanggal permohonan masuk." badge="Modul Kunjungan" icon="file-text" color="idds">
        @if($sah)
            <x-slot:actions>
                <x-form.button variant="secondary" :href="$tautan('xlsx')">Unduh XLSX</x-form.button>
                <x-form.button variant="secondary" :href="$tautan('pdf')">Unduh PDF</x-form.button>
            </x-slot:actions>
        @endif
    </x-table.header>

    <x-kunjungan.panel judul="Saringan">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-3">
            <x-kunjungan.isian label="Dari" name="dari"><x-form.input name="dari" type="date" wire:model.live="dari" /></x-kunjungan.isian>
            <x-kunjungan.isian label="Sampai" name="sampai"><x-form.input name="sampai" type="date" wire:model.live="sampai" /></x-kunjungan.isian>
            <x-kunjungan.isian label="Asal" name="asal"><x-form.input name="asal" wire:model.live.debounce.400ms="asal" maxlength="100" placeholder="Instansi atau daerah" /></x-kunjungan.isian>
            <x-kunjungan.isian label="OPD koordinator" name="unit"><x-kunjungan.pilih name="unit" wire:model.live="unit"><option value="">Semua</option>@foreach($daftarUnit as $u)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endforeach</x-kunjungan.pilih></x-kunjungan.isian>
            <x-kunjungan.isian label="Status" name="status"><x-kunjungan.pilih name="status" wire:model.live="status"><option value="">Semua</option>@foreach(\App\Models\Kunjungan\Kunjungan::STATUS as $n => $l)<option value="{{ $n }}">{{ $l }}</option>@endforeach</x-kunjungan.pilih></x-kunjungan.isian>
        </div>
        @unless($sah)<p role="alert" class="text-[13px] text-rose-700">Periode tidak sah. Tanggal akhir harus sama atau setelah tanggal awal.</p>@endunless
    </x-kunjungan.panel>

    @if($sah)
        <p class="text-[14px] text-slate-800"><strong>{{ $total }}</strong> kunjungan, <strong>{{ $hadir }}</strong> tamu hadir.@foreach($perStatus as $label => $jumlah) {{ $label }}: {{ $jumlah }}{{ $loop->last ? '.' : ',' }}@endforeach</p>
        @if($ketepatan['unit']->isNotEmpty())
            <x-table.card title="Ketepatan tanggapan OPD">
                <p class="px-5 py-3 text-[13px] text-slate-700">{{ $ketepatan['persen'] === null ? 'Belum ada disposisi yang dapat dinilai.' : $ketepatan['tepat'].' dari '.$ketepatan['dinilai'].' disposisi ditanggapi tepat waktu ('.$ketepatan['persen'].'%). Target uji coba 90%.' }}</p>
                <x-table.table>
                    <x-table.thead><tr><x-table.th>OPD koordinator</x-table.th><x-table.th align="right">Tepat waktu</x-table.th><x-table.th align="right">Menunggu</x-table.th><x-table.th align="right">Dikembalikan</x-table.th></tr></x-table.thead>
                    <x-table.tbody>
                        @foreach($ketepatan['unit'] as $u)
                            <x-table.tr wire:key="kt-{{ $loop->index }}"><x-table.td>{{ $u['unit'] }}</x-table.td><x-table.td align="right"><span class="{{ $u['persen'] !== null && $u['persen'] < 90 ? 'font-semibold text-rose-700' : '' }}">{{ $u['persen'] === null ? 'Belum dinilai' : $u['persen'].'% ('.$u['tepat'].' dari '.$u['dinilai'].')' }}</span></x-table.td><x-table.td align="right">{{ $u['menunggu'] }}</x-table.td><x-table.td align="right">{{ $u['dikembalikan'] }}</x-table.td></x-table.tr>
                        @endforeach
                    </x-table.tbody>
                </x-table.table>
            </x-table.card>
        @endif
        <x-table.card>
            <x-table.table loading-target="dari,sampai,status,asal,unit">
                <x-table.thead><tr>@foreach(\App\Services\Kunjungan\RekapService::KOLOM as $kolom)<x-table.th>{{ $kolom }}</x-table.th>@endforeach</tr></x-table.thead>
                <x-table.tbody>
                    @forelse($baris as $b)
                        <x-table.tr wire:key="b-{{ $b[0] }}">@foreach($b as $sel)<x-table.td class="{{ str_contains((string) $sel, ' ') ? '' : 'whitespace-nowrap' }}">{{ $sel === '' ? '-' : $sel }}</x-table.td>@endforeach</x-table.tr>
                    @empty
                        <x-table.empty colspan="10" icon="file-text" title="Tidak ada data" description="Tidak ada kunjungan pada saringan ini." />
                    @endforelse
                </x-table.tbody>
            </x-table.table>
        </x-table.card>
        @if($total > 50)<p class="text-[13px] text-slate-600">Menampilkan 50 baris pertama. Unduhan memuat semuanya.</p>@endif
    @endif
</div>
