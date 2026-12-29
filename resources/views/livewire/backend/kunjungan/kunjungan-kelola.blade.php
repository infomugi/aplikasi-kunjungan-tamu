<div class="space-y-6">
    <x-kunjungan.pesan />
    <x-table.header title="Daftar Kunjungan" subtitle="Kunjungan yang terlihat mengikuti penugasan Anda." badge="Modul Kunjungan" icon="clipboard-list" color="idds" />

    <x-kunjungan.saringan model="tugas" :aktif="$tugas" label="Lingkup daftar" :opsi="[[true, 'Perlu tindakan saya ('.$jumlahTugas.')'], [false, 'Semua kunjungan']]" />

    <x-table.filter-bar search-placeholder="Cari nomor, instansi, atau topik..." search-model="cari">
        <x-kunjungan.pilih name="status" wire:model.live="status" aria-label="Status">
            <option value="">Semua status</option>
            @foreach(\App\Models\Kunjungan\Kunjungan::STATUS as $nilai => $label)<option value="{{ $nilai }}">{{ $label }}</option>@endforeach
        </x-kunjungan.pilih>
    </x-table.filter-bar>

    <x-table.card>
        <x-table.table loading-target="cari,status,tugas">
            <x-table.thead>
                <tr>
                    <x-table.th>Kunjungan</x-table.th>
                    <x-table.th>Status</x-table.th>
                    <x-table.th class="hidden sm:table-cell">Jadwal</x-table.th>
                    <x-table.th align="right" class="hidden sm:table-cell">Masuk</x-table.th>
                </tr>
            </x-table.thead>
            <x-table.tbody>
                @forelse($daftar as $k)
                    <x-table.tr wire:key="k-{{ $k->id }}">
                        <x-table.td>
                            <x-kunjungan.identitas :k="$k">
                                @if($k->jadwalAktif)<p class="sm:hidden text-[12px] text-slate-800">{{ $k->jadwalAktif->mulai->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM Y, HH.mm') }}, {{ $k->jadwalAktif->ruang->nama }}</p>@endif
                            </x-kunjungan.identitas>
                        </x-table.td>
                        <x-table.td><x-kunjungan.status :status="$k->status" /><x-kunjungan.tenggat :tenggat="$kalender->tenggat($k)" class="mt-1" /></x-table.td>
                        <x-table.td class="hidden sm:table-cell">
                            @if($k->jadwalAktif)
                                <span class="whitespace-nowrap">{{ $k->jadwalAktif->mulai->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM Y, HH.mm') }}</span>
                                <p class="text-[12px] text-slate-600">{{ $k->jadwalAktif->ruang->nama }}</p>
                            @else<span class="text-slate-600">Belum ada</span>@endif
                        </x-table.td>
                        <x-table.td align="right" class="hidden sm:table-cell"><span class="whitespace-nowrap">{{ $k->dibuat_pada->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM Y') }}</span></x-table.td>
                    </x-table.tr>
                @empty
                    @if($cari !== '' || $status !== '')
                        <x-table.empty colspan="4" icon="inbox" title="Kunjungan tidak ditemukan" description="Tidak ada kunjungan yang cocok dengan saringan ini." resetAction="resetFilter" resetText="Hapus saringan" />
                    @elseif($tugas)
                        <x-table.empty colspan="4" icon="inbox" title="Tidak ada yang menunggu" description="Kunjungan yang perlu Anda tindak lanjuti akan muncul di sini." />
                    @else
                        <x-table.empty colspan="4" icon="inbox" title="Belum ada kunjungan" description="Permohonan yang masuk akan muncul di sini." />
                    @endif
                @endforelse
            </x-table.tbody>
        </x-table.table>
        @if($daftar->hasPages())<div class="px-5 py-4 border-t border-slate-100">{{ $daftar->links() }}</div>@endif
    </x-table.card>
</div>
