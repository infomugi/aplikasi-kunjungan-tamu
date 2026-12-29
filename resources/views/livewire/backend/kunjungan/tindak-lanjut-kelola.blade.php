<div class="space-y-6">
    <x-kunjungan.pesan />
    <x-table.header title="Tindak Lanjut" subtitle="Pekerjaan dari laporan kunjungan yang perlu dituntaskan." badge="Modul Kunjungan" icon="list-checks" color="idds" />
    <x-kunjungan.saringan model="saring" :aktif="$saring" label="Saring tindak lanjut" :opsi="[['terbuka', 'Belum tuntas'], ['terlewat', 'Melewati tenggat ('.$terlewat.')'], ['tuntas', 'Tuntas'], ['semua', 'Semua']]" />
    <x-table.card>
        <x-table.table loading-target="saring,tuntaskan">
            <x-table.thead><tr><x-table.th>Tindak lanjut</x-table.th><x-table.th>Penanggung jawab</x-table.th><x-table.th>Tenggat</x-table.th><x-table.th align="right">Status</x-table.th></tr></x-table.thead>
            <x-table.tbody>
                @forelse($daftar as $t)
                    @php $telat = $t->status !== 'TUNTAS' && $t->tenggat->toDateString() < $hariIni; @endphp
                    <x-table.tr wire:key="t-{{ $t->id }}">
                        <x-table.td><p class="text-[13px] text-slate-900">{{ $t->uraian }}</p><a href="{{ route('admin.kunjungan.detail', $t->laporan->kunjungan_id) }}" wire:navigate class="text-[12px] text-slate-600 hover:underline">{{ $t->laporan->kunjungan->nomor }}, {{ $t->laporan->kunjungan->instansi?->nama }}</a></x-table.td>
                        <x-table.td>{{ $t->unitKerja->nama }}</x-table.td>
                        <x-table.td><span class="whitespace-nowrap {{ $telat ? 'font-semibold text-rose-700' : '' }}">{{ $t->tenggat->locale('id')->isoFormat('D MMM Y') }}</span>@if($telat)<p class="text-[12px] text-rose-700">Terlewat</p>@endif</x-table.td>
                        <x-table.td align="right">
                            @if($t->status === 'TUNTAS')<x-kunjungan.lencana nada="sukses">Tuntas</x-kunjungan.lencana>
                            @elseif($bisaLapor[$t->id] || in_array($t->unit_kerja_id, $unitAdmin, true))<x-form.button size="sm" variant="secondary" class="whitespace-nowrap" wire:click="tuntaskan('{{ $t->id }}')" wire:confirm="Tandai tindak lanjut ini tuntas?">Tandai tuntas</x-form.button>
                            @else<x-kunjungan.lencana nada="tunggu">Belum tuntas</x-kunjungan.lencana>@endif
                        </x-table.td>
                    </x-table.tr>
                @empty
                    <x-table.empty colspan="4" icon="list-checks" title="Tidak ada tindak lanjut" description="Tidak ada tindak lanjut pada saringan ini." />
                @endforelse
            </x-table.tbody>
        </x-table.table>
        @if($daftar->hasPages())<div class="px-5 py-4 border-t border-slate-100">{{ $daftar->links() }}</div>@endif
    </x-table.card>
</div>
