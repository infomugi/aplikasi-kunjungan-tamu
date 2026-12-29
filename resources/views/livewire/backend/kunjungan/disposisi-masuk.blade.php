<div class="space-y-6">
    <x-kunjungan.pesan />
    <x-table.header title="Disposisi Masuk" subtitle="Disposisi untuk unit Anda dan kunjungan yang Anda dampingi." badge="Modul Kunjungan" icon="inbox" color="idds" />

    @if($adminUnit)
        <x-table.card title="Disposisi untuk unit">
            <x-table.table>
                <x-table.thead><tr><x-table.th>Kunjungan</x-table.th><x-table.th>Unit</x-table.th><x-table.th>Tanggapan</x-table.th><x-table.th align="right">Batas waktu</x-table.th></tr></x-table.thead>
                <x-table.tbody>
                    @forelse($daftar as $p)
                        <x-table.tr wire:key="p-{{ $p->id }}">
                            <x-table.td>
                                <x-kunjungan.identitas :k="$p->disposisi->kunjungan" :tautan="$p->status !== 'DIKEMBALIKAN'" />
                            </x-table.td>
                            <x-table.td>{{ $p->unitKerja->nama }}<p class="text-[12px] text-slate-600">{{ ucfirst($p->sebagai) }}</p></x-table.td>
                            <x-table.td><x-kunjungan.tanggapan :status="$p->status" /></x-table.td>
                            <x-table.td align="right">{{ $p->disposisi->batas_waktu?->locale('id')->isoFormat('D MMM Y') ?? 'Tidak ditentukan' }}</x-table.td>
                        </x-table.tr>
                    @empty
                        <x-table.empty colspan="4" icon="inbox" title="Belum ada disposisi" description="Disposisi dari pimpinan akan muncul di sini." />
                    @endforelse
                </x-table.tbody>
            </x-table.table>
            @if($daftar->hasPages())<div class="px-5 py-4 border-t border-slate-100">{{ $daftar->links() }}</div>@endif
        </x-table.card>
    @endif

    @if($sebagaiPic !== null)
        <x-table.card title="Kunjungan yang Anda dampingi">
            <x-table.table>
                <x-table.thead><tr><x-table.th>Kunjungan</x-table.th><x-table.th>Status</x-table.th><x-table.th align="right">Jadwal</x-table.th></tr></x-table.thead>
                <x-table.tbody>
                    @forelse($sebagaiPic as $k)
                        <x-table.tr wire:key="s-{{ $k->id }}">
                            <x-table.td><x-kunjungan.identitas :k="$k" /></x-table.td>
                            <x-table.td><x-kunjungan.status :status="$k->status" /></x-table.td>
                            <x-table.td align="right">{{ $k->jadwalAktif?->mulai->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM Y, HH.mm') ?? 'Belum ada' }}</x-table.td>
                        </x-table.tr>
                    @empty
                        <x-table.empty colspan="3" icon="user-check" title="Belum ada kunjungan" description="Anda belum ditunjuk sebagai PIC." />
                    @endforelse
                </x-table.tbody>
            </x-table.table>
        </x-table.card>
    @endif
</div>
