<div class="space-y-6">
    <x-kunjungan.pesan />
    <x-table.header title="Check-in Tamu" subtitle="Pindai kode QR undangan, atau pilih tamu dari daftar hari ini." badge="Modul Kunjungan" icon="scan-line" color="idds" />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
        <x-kunjungan.panel judul="Pindai QR">
            <div wire:ignore data-pemindai class="space-y-3">
                <video data-video class="hidden w-full aspect-square object-cover rounded-xl bg-slate-900" muted playsinline></video>
                <p data-pesan role="status" class="text-[13px] text-slate-700">Kamera belum aktif.</p>
                <x-form.button data-tombol class="w-full">Buka kamera</x-form.button>
            </div>
        </x-kunjungan.panel>

        <div class="lg:col-span-2 space-y-5 min-w-0">
            @if($dipilih)
                <x-kunjungan.panel judul="Konfirmasi kedatangan">
                    <div class="text-[13.5px] text-slate-800"><p class="font-semibold">{{ $dipilih->kunjungan->instansi?->nama }}</p><p>{{ $dipilih->kunjungan->kontak->first()?->nama }}</p><p class="text-slate-600">{{ $dipilih->kunjungan->nomor }}, {{ $dipilih->mulai->timezone('Asia/Jakarta')->format('H.i') }} di {{ $dipilih->ruang->nama }}</p></div>
                    <form wire:submit="checkIn" class="space-y-4">
                        <x-kunjungan.isian label="Jumlah tamu yang hadir" name="jumlah"><x-form.input name="jumlah" inputmode="numeric" maxlength="4" data-saring="angka" wire:model="jumlah" /></x-kunjungan.isian>
                        <div class="flex gap-2"><x-form.button type="submit" loading-target="checkIn">Check-in</x-form.button><x-form.button variant="secondary" wire:click="batal">Batal</x-form.button></div>
                    </form>
                </x-kunjungan.panel>
            @endif

            <x-table.card title="Tamu hari ini">
                <x-table.table>
                    <x-table.thead><tr><x-table.th>Tamu</x-table.th><x-table.th>Jadwal</x-table.th><x-table.th align="right">Aksi</x-table.th></tr></x-table.thead>
                    <x-table.tbody>
                        @forelse($daftar as $j)
                            @php $terlewat = $j->kehadiran && $j->kehadiran->masuk->lt($awalHari); @endphp
                            <x-table.tr wire:key="j-{{ $j->id }}">
                                <x-table.td><p class="text-[13px] font-semibold text-slate-900">{{ $j->kunjungan->instansi?->nama }}</p><p class="text-[12px] text-slate-600">{{ $j->kunjungan->nomor }}, {{ $j->kunjungan->kontak->first()?->nama }}</p></x-table.td>
                                <x-table.td><span class="whitespace-nowrap">{{ $j->mulai->timezone('Asia/Jakarta')->format('H.i') }} - {{ $j->selesai->timezone('Asia/Jakarta')->format('H.i') }}</span><p class="text-[12px] text-slate-600">{{ $j->ruang->nama }}</p>
                                    @if($j->kehadiran)<x-kunjungan.lencana class="mt-1" :nada="$terlewat ? 'bahaya' : 'sukses'">Masuk {{ $j->kehadiran->masuk->timezone('Asia/Jakarta')->locale('id')->isoFormat($terlewat ? 'D MMM, HH.mm' : 'HH.mm') }}</x-kunjungan.lencana>@endif</x-table.td>
                                <x-table.td align="right">
                                    @if($j->kehadiran)
                                        @if($terlewat)<div class="mb-2"><x-form.input size="sm" name="alasan-{{ $j->id }}" wire:model="alasan" maxlength="500" placeholder="Alasan terlambat check-out" aria-label="Alasan terlambat check-out" /></div>@endif
                                        <x-form.button size="sm" variant="secondary" class="whitespace-nowrap" wire:click="checkOut('{{ $j->kunjungan_id }}')" :loading-target="'checkOut(\''.$j->kunjungan_id.'\')'">Check-out</x-form.button>
                                    @else
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <x-form.button size="sm" class="whitespace-nowrap" wire:click="pilih('{{ $j->id }}')">Check-in</x-form.button>
                                            @if($j->selesai->isPast())<x-form.button size="sm" variant="danger" wire:click="tidakHadir('{{ $j->kunjungan_id }}')" wire:confirm="Tandai tamu ini tidak hadir?">Tidak hadir</x-form.button>@endif
                                        </div>
                                    @endif
                                </x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty colspan="3" icon="calendar-days" title="Tidak ada tamu terjadwal" description="Belum ada kunjungan dengan jadwal hari ini." />
                        @endforelse
                    </x-table.tbody>
                </x-table.table>
            </x-table.card>
        </div>
    </div>
    @vite('resources/js/checkin.js')
</div>
