<div class="space-y-6">
    <x-kunjungan.pesan />
    <x-table.header title="Daftar Kunjungan" subtitle="Kunjungan yang terlihat mengikuti penugasan Anda." badge="Modul Kunjungan" icon="clipboard-list" color="idds" />

    <div class="flex flex-wrap gap-2" role="group" aria-label="Lingkup daftar">
        @foreach([['true', 'Perlu tindakan saya ('.$jumlahTugas.')', $tugas], ['false', 'Semua kunjungan', ! $tugas]] as [$nilai, $label, $aktif])
            <button type="button" wire:click="$set('tugas', {{ $nilai }})" aria-pressed="{{ $aktif ? 'true' : 'false' }}" class="px-3.5 py-2 rounded-xl border text-[13px] font-semibold cursor-pointer {{ $aktif ? 'bg-slate-900 border-slate-900 text-white' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}">{{ $label }}</button>
        @endforeach
    </div>

    <x-table.filter-bar search-placeholder="Cari nomor, instansi, atau topik..." search-model="cari">
        <x-form.select name="status" wire:model.live="status" aria-label="Status">
            <option value="">Semua status</option>
            @foreach(\App\Models\Kunjungan\Kunjungan::STATUS as $nilai => $label)<option value="{{ $nilai }}">{{ $label }}</option>@endforeach
        </x-form.select>
    </x-table.filter-bar>

    <x-table.card>
        <x-table.table loading-target="cari,status,tugas">
            <x-table.thead>
                <tr>
                    <x-table.th>Kunjungan</x-table.th>
                    <x-table.th>Status</x-table.th>
                    <x-table.th>Jadwal</x-table.th>
                    <x-table.th align="right">Masuk</x-table.th>
                </tr>
            </x-table.thead>
            <x-table.tbody>
                @forelse($daftar as $k)
                    <x-table.tr wire:key="k-{{ $k->id }}">
                        <x-table.td>
                            <a href="{{ route('admin.kunjungan.detail', $k->id) }}" wire:navigate class="text-[13px] font-semibold text-slate-900 hover:underline">{{ $k->instansi?->nama ?? 'Tamu perorangan' }}</a>
                            <p class="text-[12px] text-slate-600">{{ $k->nomor }}{{ $k->jenis === \App\Models\Kunjungan\Kunjungan::LANGSUNG ? ' (tanpa janji)' : '' }}, {{ $k->topik }}</p>
                        </x-table.td>
                        <x-table.td><x-kunjungan.status :status="$k->status" /><x-kunjungan.tenggat :tenggat="$kalender->tenggat($k)" class="mt-1" /></x-table.td>
                        <x-table.td>
                            @if($k->jadwalAktif)
                                <span class="whitespace-nowrap">{{ $k->jadwalAktif->mulai->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM Y, HH.mm') }}</span>
                                <p class="text-[12px] text-slate-600">{{ $k->jadwalAktif->ruang->nama }}</p>
                            @else - @endif
                        </x-table.td>
                        <x-table.td align="right"><span class="whitespace-nowrap">{{ $k->dibuat_pada->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM Y') }}</span></x-table.td>
                    </x-table.tr>
                @empty
                    <x-table.empty colspan="4" icon="inbox" title="Belum ada kunjungan" description="Tidak ada kunjungan yang cocok dengan saringan ini." resetAction="resetFilter" />
                @endforelse
            </x-table.tbody>
        </x-table.table>
        @if($daftar->hasPages())<div class="px-5 py-4 border-t border-slate-100">{{ $daftar->links() }}</div>@endif
    </x-table.card>
</div>
