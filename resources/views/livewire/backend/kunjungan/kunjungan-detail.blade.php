@php
    $wib = fn ($t, $f = 'D MMM Y, HH.mm') => $t?->timezone('Asia/Jakarta')->locale('id')->isoFormat($f);
@endphp
<div class="space-y-5">
    <x-kunjungan.pesan />

    <div class="space-y-2">
        <a href="{{ route('admin.kunjungan') }}" wire:navigate class="inline-flex items-center gap-1.5 text-[13px] font-medium text-slate-700 hover:underline"><i data-lucide="arrow-left" class="w-3.5 h-3.5"></i><span>Daftar kunjungan</span></a>
        <x-table.header :title="$k->instansi?->nama ?? 'Tamu perorangan'" :subtitle="$k->nomor.($k->jenis === \App\Models\Kunjungan\Kunjungan::LANGSUNG ? ', tamu tanpa janji' : '').', masuk '.$wib($k->dibuat_pada)" badge="Modul Kunjungan" icon="clipboard-list" color="idds">
            <x-slot:actions><div class="flex flex-wrap items-center gap-2.5"><x-kunjungan.tenggat :tenggat="$tenggat" /><x-kunjungan.status :status="$k->status" /></div></x-slot:actions>
        </x-table.header>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
        <div class="lg:col-span-2 space-y-5 min-w-0">
            {{-- Tindakan yang menunggu petugas ini tampil paling atas --}}
            @if($hak['verifikasi'])
                <x-kunjungan.panel judul="Verifikasi permohonan">
                    @if($ganda->isNotEmpty())
                        <x-ui.alert type="warning" title="Ada permohonan lain dari instansi dan tanggal yang sama">
                            @foreach($ganda as $g)<a href="{{ route('admin.kunjungan.detail', $g->id) }}" wire:navigate class="block underline">{{ $g->nomor }}, {{ $g->topik }}</a>@endforeach
                        </x-ui.alert>
                    @endif
                    <x-kunjungan.isian label="Bidang pembina" name="bidang" hint="Menentukan Asisten yang memutuskan. Kosongkan bila langsung ke Sekretaris Daerah.">
                        <x-kunjungan.pilih name="bidang" wire:model="bidang"><option value="">Sekretaris Daerah</option>@foreach($unitBidang as $u)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endforeach</x-kunjungan.pilih>
                    </x-kunjungan.isian>
                    <x-kunjungan.isian label="Alasan atau catatan" name="alasan" hint="Wajib untuk minta perbaikan dan usul tolak. Catatan perbaikan dibaca tamu."><x-form.textarea name="alasan" wire:model="alasan" rows="3" maxlength="1000" /></x-kunjungan.isian>
                    <div class="flex flex-wrap gap-2">
                        <x-form.button wire:click="verifikasi('setuju')" loading-target="verifikasi('setuju')">Setujui berkas</x-form.button>
                        <x-form.button variant="secondary" wire:click="verifikasi('perbaiki')" loading-target="verifikasi('perbaiki')">Minta perbaikan</x-form.button>
                        <x-form.button variant="danger" wire:click="verifikasi('usul_tolak')" wire:confirm="Usulkan penolakan ke pimpinan?" loading-target="verifikasi('usul_tolak')">Usulkan penolakan</x-form.button>
                    </div>
                </x-kunjungan.panel>
            @endif

            @if($hak['konsep'])
                <x-kunjungan.panel judul="Disposisi" :keterangan="$hak['putuskan'] ? null : 'Anda menyiapkan konsep. Pengiriman dilakukan oleh pimpinan.'">
                    @if($k->usulan_keputusan === 'tolak')
                        <x-ui.alert type="warning" title="Verifikator mengusulkan penolakan"><p class="whitespace-pre-line">{{ $k->usulan_alasan }}</p></x-ui.alert>
                    @endif
                    <x-kunjungan.isian label="Unit koordinator" name="koordinator">
                        <x-kunjungan.pilih name="koordinator" wire:model.live="koordinator"><option value="">Pilih unit</option>@foreach($unitTujuan as $u)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endforeach</x-kunjungan.pilih>
                    </x-kunjungan.isian>
                    <fieldset>
                        <legend class="text-[13px] font-medium text-slate-700 mb-1.5">Unit pendukung (opsional)</legend>
                        <div class="max-h-44 overflow-y-auto border border-slate-200 rounded-xl p-3 space-y-2">
                            @foreach($unitTujuan->where('id', '!=', $koordinator) as $u)<x-kunjungan.centang wire:key="dukung-{{ $u->id }}" model="pendukung" :nilai="$u->id">{{ $u->nama }}</x-kunjungan.centang>@endforeach
                        </div>
                    </fieldset>
                    <x-kunjungan.isian label="Instruksi" name="instruksi"><x-form.textarea name="instruksi" wire:model="instruksi" rows="3" maxlength="2000" /></x-kunjungan.isian>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-kunjungan.isian label="Sifat" name="sifat"><x-form.select name="sifat" wire:model="sifat"><option value="biasa">Biasa</option><option value="segera">Segera</option><option value="rahasia">Rahasia</option></x-form.select></x-kunjungan.isian>
                        <x-kunjungan.isian label="Batas waktu (opsional)" name="batas_waktu"><x-form.input name="batas_waktu" type="date" min="{{ today('Asia/Jakarta')->toDateString() }}" wire:model="batas_waktu" /></x-kunjungan.isian>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if($hak['putuskan'])<x-form.button wire:click="kirimDisposisi" loading-target="kirimDisposisi">Kirim disposisi</x-form.button>@endif
                        <x-form.button variant="secondary" wire:click="simpanKonsep" loading-target="simpanKonsep">Simpan konsep</x-form.button>
                    </div>
                </x-kunjungan.panel>
            @endif

            @if($hak['putuskan'])
                @php $tolak = $k->status === 'TERVERIFIKASI'; @endphp
                <x-kunjungan.panel :judul="$tolak ? 'Tolak permohonan' : 'Alihkan disposisi'" :keterangan="$tolak ? 'Alasan ini dibaca tamu.' : 'Disposisi ditarik dari semua unit dan PIC dilepas.'">
                    <x-kunjungan.isian label="Alasan" name="alasan"><x-form.textarea name="alasan" wire:model="alasan" rows="2" maxlength="1000" /></x-kunjungan.isian>
                    @if($tolak)
                        <x-form.button variant="danger" wire:click="tolak" wire:confirm="Tolak permohonan ini? Keputusan tidak dapat diurungkan." loading-target="tolak">Tolak permohonan</x-form.button>
                    @else
                        <x-form.button variant="danger" wire:click="alihkan" wire:confirm="Tarik disposisi dari semua unit?" loading-target="alihkan">Tarik disposisi</x-form.button>
                    @endif
                </x-kunjungan.panel>
            @endif

            @if($k->status === 'DIDISPOSISI' || $penerimaSaya->where('status', 'DITERIMA')->isNotEmpty())
                @foreach($penerimaSaya as $p)
                    @if($p->status === 'TERKIRIM' && $k->status === 'DIDISPOSISI')
                        <x-kunjungan.panel wire:key="tanggap-{{ $p->id }}" judul="Tanggapi disposisi" :keterangan="$p->unitKerja->nama.' sebagai '.$p->sebagai">
                            <x-kunjungan.isian label="Alasan bila dikembalikan" name="alasan_kembali"><x-form.textarea name="alasan_kembali" wire:model="alasan_kembali" rows="2" maxlength="1000" /></x-kunjungan.isian>
                            <div class="flex flex-wrap gap-2">
                                <x-form.button wire:click="tanggapi('{{ $p->id }}', true)" :loading-target="'tanggapi(\''.$p->id.'\', true)'">Terima</x-form.button>
                                <x-form.button variant="danger" wire:click="tanggapi('{{ $p->id }}', false)" wire:confirm="Kembalikan disposisi ini ke pimpinan?" :loading-target="'tanggapi(\''.$p->id.'\', false)'">Kembalikan</x-form.button>
                            </div>
                        </x-kunjungan.panel>
                    @elseif($p->status === 'DITERIMA' && $terusan[$p->id]->isNotEmpty() && ! in_array($k->status, \App\Models\Kunjungan\Kunjungan::STATUS_AKHIR, true))
                        <x-kunjungan.panel wire:key="terus-{{ $p->id }}" judul="Teruskan ke unit di bawahnya" :keterangan="$p->unitKerja->nama">
                            <div class="space-y-2">@foreach($terusan[$p->id] as $u)<x-kunjungan.centang wire:key="t-{{ $u->id }}" model="unit_terusan" :nilai="$u->id">{{ $u->nama }}</x-kunjungan.centang>@endforeach</div>
                            @error('unit_terusan')<p role="alert" class="text-[12px] text-rose-700">{{ $message }}</p>@enderror
                            <x-kunjungan.isian label="Instruksi" name="instruksi_terusan"><x-form.textarea name="instruksi_terusan" wire:model="instruksi_terusan" rows="2" maxlength="2000" /></x-kunjungan.isian>
                            <x-form.button variant="secondary" wire:click="teruskan('{{ $p->id }}')" loading-target="teruskan">Teruskan</x-form.button>
                        </x-kunjungan.panel>
                    @endif
                @endforeach
            @endif

            @if($hak['pic'])
                <x-kunjungan.panel judul="PIC kunjungan" keterangan="Jadwal baru dapat ditetapkan setelah PIC ditunjuk.">
                    @forelse($calonPic as $c)
                        <x-kunjungan.centang wire:key="pic-{{ $c->pengguna_id }}" model="pic" :nilai="$c->pengguna_id">{{ $c->pengguna->nama_lengkap }}, {{ $c->jabatan }} ({{ $c->unitKerja->nama }})</x-kunjungan.centang>
                    @empty
                        <p class="text-[13px] text-slate-700">Belum ada pegawai dengan peran PIC di unit ini. Minta admin sistem menambah penugasan.</p>
                    @endforelse
                    @error('pic')<p role="alert" class="text-[12px] text-rose-700">{{ $message }}</p>@enderror
                    @if($calonPic->isNotEmpty())<x-form.button wire:click="simpanPic" loading-target="simpanPic">Simpan PIC</x-form.button>@endif
                </x-kunjungan.panel>
            @endif

            @if($hak['jadwal'] || ($hak['pic'] && $k->status === 'DIDISPOSISI'))
                <x-kunjungan.panel :judul="$hak['jadwal'] ? 'Tetapkan jadwal' : 'Usulkan jadwal'" keterangan="Waktu dalam WIB.">
                    @if($k->usulanJadwal->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach($k->usulanJadwal as $u)
                                <x-form.button size="sm" variant="secondary" wire:key="u-{{ $u->id }}" wire:click="pakaiUsulan('{{ $u->id }}')">{{ $u->pengusul === 'opd' ? 'Usulan OPD' : 'Pilihan tamu '.$u->urutan }}: {{ $wib($u->mulai) }}</x-form.button>
                            @endforeach
                        </div>
                    @endif
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <x-kunjungan.isian class="col-span-2" label="Tanggal" name="tanggal"><x-form.input name="tanggal" type="date" min="{{ today('Asia/Jakarta')->toDateString() }}" wire:model.live="tanggal" /></x-kunjungan.isian>
                        <x-kunjungan.isian label="Mulai" name="jam_mulai"><x-form.input name="jam_mulai" type="time" wire:model="jam_mulai" /></x-kunjungan.isian>
                        <x-kunjungan.isian label="Selesai" name="jam_selesai"><x-form.input name="jam_selesai" type="time" wire:model="jam_selesai" /></x-kunjungan.isian>
                    </div>
                    @if($hak['jadwal'])
                        <x-kunjungan.isian label="Ruang" name="ruang" :hint="'Rombongan '.$k->jumlah_rencana.' orang.'">
                            <x-kunjungan.pilih name="ruang" wire:model.live="ruang"><option value="">Pilih ruang</option>@foreach($daftarRuang as $r)<option value="{{ $r->id }}">{{ $r->nama }}{{ $r->kapasitas ? ' (kapasitas '.$r->kapasitas.')' : '' }}{{ isset($terpakai[$r->id]) ? ', terpakai '.$terpakai[$r->id] : '' }}</option>@endforeach</x-kunjungan.pilih>
                        </x-kunjungan.isian>
                        @php $dipilih = $daftarRuang->firstWhere('id', $ruang); @endphp
                        @if($dipilih?->kapasitas && $dipilih->kapasitas < $k->jumlah_rencana)<x-ui.alert type="warning">Rombongan melebihi kapasitas ruang ini.</x-ui.alert>@endif
                        <x-form.button wire:click="tetapkanJadwal" loading-target="tetapkanJadwal">Tetapkan dan kirim undangan</x-form.button>
                    @else
                        <x-form.button variant="secondary" wire:click="usulkanJadwal" loading-target="usulkanJadwal">Simpan usulan</x-form.button>
                    @endif
                </x-kunjungan.panel>
            @endif

            @if($hak['laporan'])
                <x-kunjungan.panel judul="Laporan hasil kunjungan">
                    <x-kunjungan.isian label="Ringkasan hasil" name="ringkasan"><x-form.textarea name="ringkasan" wire:model="ringkasan" rows="5" maxlength="5000" /></x-kunjungan.isian>
                    <x-kunjungan.isian label="Peserta (opsional)" name="peserta"><x-form.textarea name="peserta" wire:model="peserta" rows="2" maxlength="3000" /></x-kunjungan.isian>
                    <x-kunjungan.berkas label="Dokumentasi (opsional)" name="dokumentasi" hint="PDF, JPG, atau PNG, maksimal 10 berkas." multiple>
                        @error('dokumentasi.*')<p role="alert" class="text-[12px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                    </x-kunjungan.berkas>
                    @foreach($tindak_lanjut as $i => $t)
                        <fieldset wire:key="tl-{{ $i }}" class="border border-slate-200 rounded-xl p-4 space-y-3">
                            <legend class="px-1 text-[13px] font-medium text-slate-700">Tindak lanjut {{ $i + 1 }}</legend>
                            <x-kunjungan.isian label="Uraian" name="tindak_lanjut.{{ $i }}.uraian"><x-form.input name="tindak_lanjut.{{ $i }}.uraian" wire:model="tindak_lanjut.{{ $i }}.uraian" maxlength="1000" /></x-kunjungan.isian>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <x-kunjungan.isian label="Penanggung jawab" name="tindak_lanjut.{{ $i }}.unit_kerja_id"><x-kunjungan.pilih name="tindak_lanjut.{{ $i }}.unit_kerja_id" wire:model="tindak_lanjut.{{ $i }}.unit_kerja_id"><option value="">Pilih unit</option>@foreach($unitTerlibat as $u)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endforeach</x-kunjungan.pilih></x-kunjungan.isian>
                                <x-kunjungan.isian label="Tenggat" name="tindak_lanjut.{{ $i }}.tenggat"><x-form.input name="tindak_lanjut.{{ $i }}.tenggat" type="date" min="{{ today('Asia/Jakarta')->toDateString() }}" wire:model="tindak_lanjut.{{ $i }}.tenggat" /></x-kunjungan.isian>
                            </div>
                            <x-form.button size="sm" variant="danger" wire:click="hapusTindakLanjut({{ $i }})">Hapus</x-form.button>
                        </fieldset>
                    @endforeach
                    <div class="flex flex-wrap gap-2">
                        <x-form.button wire:click="simpanLaporan" loading-target="simpanLaporan,dokumentasi">Simpan laporan</x-form.button>
                        <x-form.button variant="secondary" wire:click="tambahTindakLanjut">Tambah tindak lanjut</x-form.button>
                    </div>
                </x-kunjungan.panel>
            @endif

            @if($laporan)
                <x-kunjungan.panel judul="Laporan hasil" :keterangan="$laporan->pembuat->nama_lengkap.', '.$wib($laporan->dibuat_pada)">
                    <p class="text-[13.5px] text-slate-800 whitespace-pre-line">{{ $laporan->ringkasan }}</p>
                    @if($laporan->peserta)<div><h3 class="text-[13px] font-semibold text-slate-900">Peserta</h3><p class="text-[13px] text-slate-700 whitespace-pre-line">{{ $laporan->peserta }}</p></div>@endif
                    @foreach($laporan->tindakLanjut as $t)
                        <div wire:key="tlj-{{ $t->id }}" class="flex flex-wrap items-start justify-between gap-3 border-t border-slate-100 pt-3">
                            <div class="min-w-0"><p class="text-[13px] text-slate-900">{{ $t->uraian }}</p><p class="text-[12px] text-slate-600">{{ $t->unitKerja->nama }}, tenggat {{ $t->tenggat->locale('id')->isoFormat('D MMM Y') }}</p></div>
                            @if($t->status === 'TUNTAS')<x-kunjungan.lencana nada="sukses">Tuntas</x-kunjungan.lencana>
                            @elseif($bisaLapor || in_array($t->unit_kerja_id, $unitAdmin, true))<x-form.button size="sm" variant="secondary" wire:click="tuntaskan('{{ $t->id }}')" wire:confirm="Tandai tindak lanjut ini tuntas?">Tandai tuntas</x-form.button>
                            @else<x-kunjungan.lencana nada="tunggu">Belum tuntas</x-kunjungan.lencana>@endif
                        </div>
                    @endforeach
                </x-kunjungan.panel>
            @endif

            <x-kunjungan.panel wire:key="isi-permohonan" :judul="$k->topik">
                <p class="text-[13.5px] text-slate-800 whitespace-pre-line">{{ $k->tujuan }}</p>
                @foreach($berkas as $b)
                    <div wire:key="b-{{ $b->id }}" class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                        <div class="min-w-0"><p class="text-[13px] font-medium text-slate-900 break-all">{{ $b->nama_asli }}</p><p class="text-[12px] text-slate-600">{{ $b->jenis === 'surat' ? 'Surat permohonan' : 'Dokumentasi' }}, {{ number_format(ceil($b->ukuran / 1024), 0, ',', '.') }} KB</p></div>
                        @if($b->status_pindai === \App\Models\Kunjungan\BerkasKunjungan::BERSIH)<x-form.button size="sm" variant="secondary" wire:click="unduh('{{ $b->id }}')">Unduh</x-form.button>
                        @else<x-kunjungan.lencana :nada="$b->status_pindai === \App\Models\Kunjungan\BerkasKunjungan::MENUNGGU ? 'tunggu' : 'bahaya'">{{ [\App\Models\Kunjungan\BerkasKunjungan::MENUNGGU => 'Sedang dipindai', \App\Models\Kunjungan\BerkasKunjungan::TERINFEKSI => 'Diblokir: terdeteksi malware'][$b->status_pindai] ?? 'Pemindaian gagal' }}</x-kunjungan.lencana>@endif
                    </div>
                @endforeach
            </x-kunjungan.panel>

            @if($rantai->isNotEmpty())
                <x-kunjungan.panel judul="Rantai disposisi">
                    @foreach($rantai as $d)
                        <article wire:key="d-{{ $d->id }}" class="border-t border-slate-100 pt-3 first-of-type:border-0 first-of-type:pt-0 {{ $d->induk_id ? 'ml-5' : '' }}">
                            <p class="text-[13px] font-semibold text-slate-900">{{ $d->pengirim->nama_lengkap }}</p>
                            <p class="text-[12px] text-slate-600">{{ $d->jabatan_pengirim }}, {{ $wib($d->dikirim_pada) }}{{ $d->sifat !== 'biasa' ? ', '.$d->sifat : '' }}{{ $d->batas_waktu ? ', batas '.$d->batas_waktu->locale('id')->isoFormat('D MMM Y') : '' }}</p>
                            <p class="text-[13px] text-slate-800 whitespace-pre-line mt-1.5">{{ $d->instruksi }}</p>
                            <ul class="mt-2.5 space-y-2 text-[13px] text-slate-800">
                                @foreach($d->penerima as $p)<li class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1"><span>{{ $p->unitKerja->nama }} ({{ $p->sebagai }})</span><x-kunjungan.tanggapan :status="$p->status" />@if($p->alasan)<span class="basis-full text-[12px] text-slate-600">{{ $p->alasan }}</span>@endif</li>@endforeach
                            </ul>
                        </article>
                    @endforeach
                </x-kunjungan.panel>
            @endif
        </div>

        <aside class="space-y-5 min-w-0">
            @if(! in_array($k->status, \App\Models\Kunjungan\Kunjungan::STATUS_AKHIR, true))
                <x-kunjungan.panel judul="Tahap"><x-kunjungan.langkah :status="$k->status" /></x-kunjungan.panel>
            @endif
            @if($k->jadwalAktif)
                <x-kunjungan.panel judul="Jadwal">
                    <div class="text-[13px] text-slate-800"><p class="font-semibold">{{ $wib($k->jadwalAktif->mulai, 'dddd, D MMMM Y') }}</p><p>{{ $wib($k->jadwalAktif->mulai, 'HH.mm') }} sampai {{ $wib($k->jadwalAktif->selesai, 'HH.mm') }} WIB</p><p>{{ $k->jadwalAktif->ruang->nama }}</p></div>
                    @if($hak['ubahJadwal'])
                        <x-kunjungan.isian label="Alasan perubahan" name="alasan"><x-form.textarea name="alasan" wire:model="alasan" rows="2" maxlength="1000" /></x-kunjungan.isian>
                        <x-form.button size="sm" variant="secondary" wire:click="ubahJadwal" wire:confirm="Cabut jadwal ini? Kode QR yang sudah dikirim tidak berlaku lagi." loading-target="ubahJadwal">Ubah jadwal</x-form.button>
                    @endif
                </x-kunjungan.panel>
            @endif
            <x-kunjungan.panel judul="Tamu">
                <dl class="space-y-2.5 text-[13px]">
                    @foreach($k->kontak as $c)
                        <div><dt class="text-slate-600">Penanggung jawab</dt><dd class="font-medium text-slate-900">{{ $c->nama }}{{ $c->jabatan ? ', '.$c->jabatan : '' }}</dd>
                            @if($lihatIsi)@if($c->telepon)<dd class="text-slate-700">{{ $c->telepon }}</dd>@endif @if($c->email)<dd class="text-slate-700 break-all">{{ $c->email }}</dd>@endif @endif</div>
                    @endforeach
                    <div><dt class="text-slate-600">Rombongan</dt><dd class="font-medium text-slate-900">{{ $k->jumlah_rencana }} orang{{ $k->jumlah_hadir ? ', hadir '.$k->jumlah_hadir : '' }}</dd></div>
                    @if($bisaKirimUlang)<div><x-form.button size="sm" variant="secondary" wire:click="kirimUlang" wire:confirm="Kirim ulang pesan terakhir ke tamu?" loading-target="kirimUlang">{{ $k->status === 'DIJADWALKAN' ? 'Kirim ulang undangan' : 'Kirim ulang pesan status' }}</x-form.button></div>@endif
                    @if($k->unitBidang)<div><dt class="text-slate-600">Bidang pembina</dt><dd class="font-medium text-slate-900">{{ $k->unitBidang->nama }}</dd></div>@endif
                    @if($k->pic->isNotEmpty())<div><dt class="text-slate-600">PIC</dt>@foreach($k->pic as $p)<dd class="font-medium text-slate-900">{{ $p->pengguna->nama_lengkap }}, {{ $p->unitKerja->nama }}</dd>@endforeach</div>@endif
                </dl>
            </x-kunjungan.panel>
            @if($notifikasiGagal->isNotEmpty())
                <x-kunjungan.panel judul="Notifikasi gagal">
                    <ul class="space-y-2 text-[12.5px] text-slate-700">@foreach($notifikasiGagal as $n)<li>{{ $n->pengguna?->nama_lengkap ?? 'Tamu' }} lewat {{ $n->kanal }}, {{ $wib($n->dibuat_pada) }}: {{ $n->galat }}</li>@endforeach</ul>
                </x-kunjungan.panel>
            @endif
            <x-kunjungan.panel judul="Riwayat">
                <ol class="space-y-3">
                    @foreach($k->riwayat as $r)
                        <li wire:key="r-{{ $r->id }}" class="text-[12.5px]"><p class="font-semibold text-slate-900">{{ \App\Models\Kunjungan\Kunjungan::STATUS[$r->ke] ?? $r->ke }}</p>
                            <p class="text-slate-600">{{ $wib($r->dibuat_pada) }}, {{ $r->pelaku ? $r->pelaku->nama_lengkap.($r->jabatan ? ' ('.$r->jabatan.')' : '') : 'tamu atau sistem' }}</p>
                            @if($lihatIsi && $r->alasan)<p class="text-slate-700 whitespace-pre-line">{{ $r->alasan }}</p>@endif</li>
                    @endforeach
                </ol>
            </x-kunjungan.panel>
        </aside>
    </div>
</div>
