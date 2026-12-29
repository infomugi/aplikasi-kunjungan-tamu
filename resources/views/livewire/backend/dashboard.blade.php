@php
    $hp = \App\Support\TemaPanel::hostinger();
    $aksen = $hp ? 'bg-hpanel-purple' : 'bg-[#0049B8]';
    $tautan = $hp ? 'text-hpanel-purple' : 'text-[#0049B8]';
    $sekarang = now('Asia/Jakarta');
@endphp

<div class="space-y-6">
    <x-table.header
        title="Halo, {{ $pengguna->nama_lengkap }}"
        :subtitle="$sekarang->locale('id')->isoFormat('dddd, D MMMM Y')"
        icon="layout-dashboard"
        color="idds"
    />

    @if($mode === 'kosong')
        <x-table.card>
            <div class="px-6 py-12 text-center">
                <i data-lucide="user-check" class="w-8 h-8 text-slate-400 mx-auto"></i>
                @if($impersonasi)
                    <p class="mt-3 text-[15px] font-semibold text-slate-900">Data kunjungan tidak ditampilkan</p>
                    <p class="mt-1 text-[13px] text-slate-600">Anda sedang masuk sebagai pengguna lain. Data kunjungan hanya dapat dibuka oleh pemilik akun.</p>
                @else
                    <p class="mt-3 text-[15px] font-semibold text-slate-900">Anda belum memiliki penugasan</p>
                    <p class="mt-1 text-[13px] text-slate-600">Hubungi admin sistem agar akun ini diberi peran di modul kunjungan tamu.</p>
                @endif
            </div>
        </x-table.card>
    @elseif($mode === 'kunjungan')
        <p class="text-[13px] text-slate-600">
            Penugasan Anda:
            {{ $penugasan->map(fn ($p) => (\App\Models\Kunjungan\Penugasan::PERAN[$p->peran] ?? $p->peran).' di '.$p->unitKerja->nama)->join(', ', ', dan ') }}
        </p>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <x-table.stats-card title="Menunggu Anda" :value="$menunggu" subtitle="Berada di tahap Anda" icon="inbox" color="amber" />
            <x-table.stats-card title="Masih Berjalan" :value="$berjalan" subtitle="Belum selesai" icon="loader" color="idds" />
            <x-table.stats-card title="Berlangsung" :value="$berlangsung" subtitle="Tamu sudah check-in" icon="users" color="cyan" />
            <x-table.stats-card title="Selesai" :value="$selesai" subtitle="Laporan sudah disimpan" icon="check-circle-2" color="emerald" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <x-table.card title="Perlu Tindakan Anda" class="lg:col-span-2">
                <x-table.table>
                    <x-table.thead>
                        <tr>
                            <x-table.th>Kunjungan</x-table.th>
                            <x-table.th>Status</x-table.th>
                            <x-table.th align="right">Masuk</x-table.th>
                        </tr>
                    </x-table.thead>
                    <x-table.tbody>
                        @forelse($antrean as $k)
                            <x-table.tr wire:key="kunjungan-{{ $k->id }}">
                                <x-table.td>
                                    <a href="{{ route('admin.kunjungan.detail', $k->id) }}" wire:navigate class="text-[13px] font-semibold text-slate-900 hover:underline">{{ $k->instansi?->nama ?? 'Tamu perorangan' }}</a>
                                    <p class="text-[12px] text-slate-600 line-clamp-1">{{ $k->nomor }}, {{ $k->topik }}</p>
                                </x-table.td>
                                <x-table.td><x-kunjungan.status :status="$k->status" /><x-kunjungan.tenggat :tenggat="$kalender->tenggat($k)" class="mt-1" /></x-table.td>
                                <x-table.td align="right"><span class="whitespace-nowrap">{{ $k->dibuat_pada->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM, HH.mm') }}</span></x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty colspan="3" icon="inbox" title="Tidak ada yang menunggu" description="Kunjungan yang perlu Anda tindak lanjuti akan muncul di sini." />
                        @endforelse
                    </x-table.tbody>
                </x-table.table>
                <a href="{{ route('admin.kunjungan', $menunggu > 0 ? ['tugas' => 1] : []) }}" wire:navigate class="block px-5 py-3.5 border-t border-slate-100 text-[13px] font-semibold hover:underline {{ $tautan }}">{{ $menunggu > 0 ? 'Lihat semua tugas' : 'Lihat daftar kunjungan' }}</a>
            </x-table.card>

            <x-table.card title="Menurut Status">
                @php $terbanyak = max(1, (int) $perStatus->max()); @endphp
                <ul class="p-5 space-y-3.5">
                    @foreach(\App\Models\Kunjungan\Kunjungan::STATUS as $kode => $label)
                        @php $jumlah = (int) $perStatus->get($kode, 0); @endphp
                        <li>
                            <div class="flex justify-between text-[13px]">
                                <span class="text-slate-700">{{ $label }}</span>
                                <span class="font-semibold text-slate-900 tabular-nums">{{ $jumlah }}</span>
                            </div>
                            <div class="mt-1 h-1.5 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true">
                                <div class="h-full rounded-full {{ $aksen }}" style="width: {{ round($jumlah / $terbanyak * 100) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-table.card>
        </div>
    @else
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <x-table.stats-card title="Penugasan Berlaku" :value="$jumlahPenugasan" subtitle="Per hari ini" icon="user-check" color="idds" />
            <x-table.stats-card title="Unit Kerja Aktif" :value="$jumlahUnit" subtitle="Termasuk Setda" icon="network" color="cyan" />
            <x-table.stats-card title="Pengguna Aktif" :value="$jumlahPengguna" subtitle="Semua akun panel" icon="users-round" color="emerald" />
            <x-table.stats-card title="Belum Memasang 2FA" :value="$tanpa2fa" subtitle="Dari akun aktif" icon="smartphone" color="amber" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <x-table.card title="Perlu Disiapkan">
                <ul class="divide-y divide-slate-100 text-[13px]">
                    @foreach($peranKosong as $label)
                        <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                            <span class="text-slate-700">Belum ada {{ $label }} yang bertugas</span>
                            <a href="{{ route('admin.penugasan') }}" wire:navigate class="shrink-0 font-semibold hover:underline {{ $tautan }}">Tugaskan</a>
                        </li>
                    @endforeach
                    @unless($adaUnitOpd)
                        <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                            <span class="text-slate-700">Belum ada OPD, bagian, atau kecamatan yang terdaftar</span>
                            <a href="{{ route('admin.unit-kerja') }}" wire:navigate class="shrink-0 font-semibold hover:underline {{ $tautan }}">Tambah unit</a>
                        </li>
                    @endunless
                    @if($unitTanpaAdmin->isNotEmpty())
                        <li class="flex items-start justify-between gap-3 px-5 py-3.5">
                            <span class="text-slate-700">
                                {{ $unitTanpaAdmin->count() }} unit belum memiliki Admin OPD:
                                {{ $unitTanpaAdmin->take(5)->join(', ') }}{{ $unitTanpaAdmin->count() > 5 ? ', dan '.($unitTanpaAdmin->count() - 5).' lainnya' : '' }}
                            </span>
                            <a href="{{ route('admin.penugasan') }}" wire:navigate class="shrink-0 font-semibold hover:underline {{ $tautan }}">Tugaskan</a>
                        </li>
                    @endif
                    @unless($adaRuang)
                        <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                            <span class="text-slate-700">Belum ada ruang untuk jadwal kunjungan</span>
                            <a href="{{ route('admin.ruang') }}" wire:navigate class="shrink-0 font-semibold hover:underline {{ $tautan }}">Tambah ruang</a>
                        </li>
                    @endunless
                    @if($notifikasiGagal > 0)
                        <li class="px-5 py-3.5 text-slate-700">{{ $notifikasiGagal }} notifikasi gagal terkirim dalam 7 hari terakhir. Periksa pengaturan WhatsApp dan email.</li>
                    @endif
                    @if($peranKosong === [] && $adaUnitOpd && $unitTanpaAdmin->isEmpty() && $adaRuang && $notifikasiGagal === 0)
                        <li class="px-5 py-8 text-center text-slate-600">Semua peran utama dan unit sudah memiliki petugas.</li>
                    @endif
                </ul>
            </x-table.card>

            <x-table.card title="Penugasan Segera Berakhir">
                <ul class="divide-y divide-slate-100 text-[13px]">
                    @forelse($segeraBerakhir as $p)
                        <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                            <span class="min-w-0">
                                <span class="block font-semibold text-slate-900 truncate">{{ $p->pengguna->nama_lengkap }}</span>
                                <span class="block text-slate-600 truncate">{{ $p->jabatan }}, {{ $p->unitKerja->nama }}</span>
                            </span>
                            <span class="shrink-0 text-slate-700">{{ $p->selesai->locale('id')->isoFormat('D MMM Y') }}</span>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-slate-600">Tidak ada yang berakhir dalam 14 hari ke depan.</li>
                    @endforelse
                </ul>
            </x-table.card>
        </div>

        <p class="text-[12.5px] text-slate-600">Admin sistem hanya mengelola konfigurasi. Data dan disposisi kunjungan hanya terlihat oleh pegawai yang bertugas.</p>
    @endif
</div>
