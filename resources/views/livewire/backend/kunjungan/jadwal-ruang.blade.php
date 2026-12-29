<div class="space-y-6">
    <x-table.header title="Jadwal Ruang" subtitle="{{ $hari[0]->locale('id')->isoFormat('D MMMM') }} sampai {{ $hari[6]->locale('id')->isoFormat('D MMMM Y') }}" badge="Modul Kunjungan" icon="calendar-days" color="idds">
        <x-slot:actions>
            <x-form.button variant="secondary" wire:click="geser(-1)">Minggu lalu</x-form.button>
            <x-form.button variant="secondary" wire:click="mingguIni">Minggu ini</x-form.button>
            <x-form.button variant="secondary" wire:click="geser(1)">Minggu depan</x-form.button>
        </x-slot:actions>
    </x-table.header>
    <div class="max-w-[220px]"><x-form.input name="tanggal" type="date" wire:model.live="tanggal" aria-label="Pilih minggu" /></div>

    <x-table.card>
        <x-table.table loading-target="geser,mingguIni,tanggal">
            <x-table.thead><tr><x-table.th>Ruang</x-table.th>@foreach($hari as $h)<x-table.th class="whitespace-nowrap"><span class="{{ $h->isToday() ? 'font-semibold text-slate-900' : '' }}">{{ $h->locale('id')->isoFormat('ddd, D MMM') }}@if($h->isToday())<span class="block text-[11.5px]">Hari ini</span>@endif</span></x-table.th>@endforeach</tr></x-table.thead>
            <x-table.tbody>
                @forelse($ruang as $r)
                    <x-table.tr wire:key="r-{{ $r->id }}">
                        <x-table.td><span class="block min-w-[120px] text-[13px] font-semibold text-slate-900">{{ $r->nama }}</span></x-table.td>
                        @foreach($hari as $h)
                            <x-table.td class="{{ $h->isToday() ? 'bg-slate-50' : '' }}">
                                @foreach($jadwal->get($r->id.'|'.$h->toDateString(), collect()) as $j)
                                    <div class="mb-1.5 px-2 py-1.5 rounded-lg bg-sky-50 border border-sky-200 text-[12px] text-sky-950 min-w-[110px]">
                                        <p class="font-semibold whitespace-nowrap">{{ $j->mulai->timezone('Asia/Jakarta')->format('H.i') }} - {{ $j->selesai->timezone('Asia/Jakarta')->format('H.i') }}</p>
                                        @if($terlihat->has($j->kunjungan_id))<a href="{{ route('admin.kunjungan.detail', $j->kunjungan_id) }}" wire:navigate class="hover:underline">{{ $j->kunjungan->instansi?->nama }}</a>@else<span>Terpakai</span>@endif
                                    </div>
                                @endforeach
                            </x-table.td>
                        @endforeach
                    </x-table.tr>
                @empty
                    <x-table.empty colspan="8" icon="door-open" title="Belum ada ruang" description="Admin sistem perlu menambahkan ruang lebih dulu." />
                @endforelse
            </x-table.tbody>
        </x-table.table>
    </x-table.card>
</div>
