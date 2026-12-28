@php
    $hp = \App\Support\TemaPanel::hostinger();

    $labelStatus = [
        'ok' => ['teks' => 'Terhubung', 'kelas' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'error' => ['teks' => 'Gagal', 'kelas' => 'bg-rose-50 text-rose-700 border-rose-200'],
        'belum' => ['teks' => 'Belum sinkron', 'kelas' => 'bg-slate-100 text-slate-600 border-slate-200'],
    ];

    $targetLabel = fn (string $target) => $target === 'short' ? 'Jabar Shorts (9:16)' : 'ISTIMEWA+ (Hero)';
@endphp

<div class="space-y-6">

    @if(session()->has('pesan'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text flex items-center justify-between shadow-sm' : 'p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs' }}">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                    <i data-lucide="check" class="w-4 h-4"></i>
                </span>
                <span>{{ session('pesan') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 p-1.5 rounded-lg cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if(session()->has('error'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-hpanel-red/25 text-hpanel-text flex items-center justify-between shadow-sm' : 'p-4 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-800 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs' }}">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </span>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-600 hover:text-rose-900 p-1.5 rounded-lg cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <x-table.header
        title="Sumber Video Beranda"
        subtitle="Hubungkan akun YouTube/TikTok, lalu video terbaru tersinkron ke hero ISTIMEWA+ dan carousel Jabar Shorts."
        badge="Video Hub • Integrasi Platform"
        icon="video"
        color="idds"
    >
        <x-slot:actions>
            <button
                type="button"
                wire:click="bukaFormTambah"
                class="inline-flex items-center justify-center gap-2 px-4 py-2 sm:px-5 sm:py-2.5 rounded-xl sm:rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 transition-all cursor-pointer active:scale-95"
            >
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Sumber</span>
            </button>
        </x-slot:actions>
    </x-table.header>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
        <div class="bg-white dark:bg-forest-card rounded-2xl border border-slate-200/80 p-4">
            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Sumber Terdaftar</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ $totalSumber }}</p>
            <p class="text-[11px] text-slate-500">Akun YouTube & TikTok</p>
        </div>
        <div class="bg-white dark:bg-forest-card rounded-2xl border border-slate-200/80 p-4">
            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Video Tersinkron</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ $totalVideoAktif }}</p>
            <p class="text-[11px] text-slate-500">Aktif di beranda dari sumber</p>
        </div>
        <div class="bg-white dark:bg-forest-card rounded-2xl border border-slate-200/80 p-4">
            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Video Manual/Kurasi</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ $totalVideoManual }}</p>
            <p class="text-[11px] text-slate-500">Tidak tersentuh sinkronisasi</p>
        </div>
    </div>

    <div class="bg-white dark:bg-forest-card rounded-2xl border border-slate-200/80 p-4 sm:p-5 space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900">API Key YouTube (opsional)</h2>
                <p class="text-[11px] text-slate-500">Hanya untuk melengkapi durasi video. Feed RSS tetap jalur utama sinkronisasi.</p>
            </div>
            <span class="inline-flex px-2 py-0.5 rounded-full border text-[10px] font-extrabold
                {{ $kunciSumber === 'pengaturan' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($kunciSumber === 'environment' ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-slate-100 text-slate-600 border-slate-200') }}">
                {{ $kunciSumber === 'pengaturan' ? 'Tersimpan di Pengaturan' : ($kunciSumber === 'environment' ? 'Dari environment' : 'Belum diset') }}
            </span>
        </div>

        @if($kunciMask !== '')
            <p class="text-[11px] font-mono text-slate-600">{{ $kunciMask }}</p>
        @endif

        <div class="flex flex-col sm:flex-row gap-2">
            <input
                type="password"
                wire:model.blur="youtubeKeyBaru"
                autocomplete="new-password"
                placeholder="{{ $kunciSumber === 'belum' ? 'AIza...' : 'Masukkan key baru untuk mengganti' }}"
                class="flex-1 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]"
            >
            <button
                type="button"
                wire:click="simpanKunciYoutube"
                wire:loading.attr="disabled"
                wire:target="simpanKunciYoutube"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-[#0049B8] hover:bg-[#003580] text-white text-[11px] font-extrabold cursor-pointer disabled:opacity-60"
            >
                <i data-lucide="save" class="w-3.5 h-3.5"></i>
                <span wire:loading.remove wire:target="simpanKunciYoutube">Simpan &amp; Uji</span>
                <span wire:loading wire:target="simpanKunciYoutube">Menguji...</span>
            </button>
            @if($kunciDbTersimpan)
                <button
                    type="button"
                    wire:click="hapusKunciYoutube"
                    wire:confirm="Hapus API key YouTube dari pengaturan? Key environment (bila ada) tetap dipakai."
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-extrabold hover:bg-rose-100 cursor-pointer"
                >
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    Hapus key
                </button>
            @endif
        </div>

        @error('youtubeKeyBaru') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror

        <p class="text-[10.5px] text-slate-500 leading-snug">
            Durasi hanya terisi bila key valid. 1 panggilan API per sinkron per channel (±1 unit kuota).
            Sebaiknya batasi key ke YouTube Data API v3 saja{{ $kunciDariEnv && ! $kunciDbTersimpan ? '; fallback key environment sedang aktif' : '' }}.
        </p>
    </div>

    @if($formTerbuka)
        <div class="bg-white dark:bg-forest-card rounded-2xl border border-slate-200/80 p-4 sm:p-5 space-y-4" wire:key="form-sumber-video">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900">{{ $editId ? 'Ubah Sumber Video' : 'Tambah Sumber Video' }}</h2>
                    <p class="text-[11px] text-slate-500">Cukup masukkan username/@handle. Untuk YouTube, channel ID diisi otomatis bila kosong.</p>
                </div>
                <button type="button" wire:click="tutupForm" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg cursor-pointer" aria-label="Tutup form">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Platform</label>
                    <select wire:model.live="platform" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                        <option value="youtube">YouTube</option>
                        <option value="tiktok">TikTok</option>
                    </select>
                    @error('platform') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Username / @Handle</label>
                    <input type="text" wire:model="handle" placeholder="{{ $platform === 'youtube' ? '@JabarIstimewa atau URL channel' : '@jabaristimewa atau URL profil' }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                    @error('handle') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Section Tujuan</label>
                    <select wire:model="tipe_target" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                        <option value="spotlight">ISTIMEWA+ (Hero & Playlist)</option>
                        <option value="short">Jabar Shorts (9:16)</option>
                    </select>
                    @error('tipe_target') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                @if($platform === 'youtube')
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Channel ID (opsional)</label>
                        <input type="text" wire:model="channel_id" placeholder="UCxxxxxxxxxxxxxxxxxxxxxx" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                        @error('channel_id') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div class="flex items-end">
                        <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 leading-snug">
                            TikTok tanpa OAuth: sinkron profil bisa diblokir. Gunakan tombol "Tambah Video" (URL manual) sebagai fallback.
                        </p>
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-600 cursor-pointer">
                    <input type="checkbox" wire:model="aktif" class="rounded border-slate-300 text-[#0049B8] focus:ring-[#0049B8]">
                    Sumber aktif
                </label>
                <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-600 cursor-pointer">
                    <input type="checkbox" wire:model="sinkron_otomatis" class="rounded border-slate-300 text-[#0049B8] focus:ring-[#0049B8]">
                    Sinkron otomatis tiap 6 jam
                </label>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button type="button" wire:click="simpan" wire:loading.attr="disabled" wire:target="simpan" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0049B8] hover:bg-[#003580] text-white text-xs font-extrabold shadow-sm cursor-pointer disabled:opacity-60">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span wire:loading.remove wire:target="simpan">Simpan & Sinkron</span>
                    <span wire:loading wire:target="simpan">Menyimpan...</span>
                </button>
                <button type="button" wire:click="tutupForm" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 cursor-pointer">
                    Batal
                </button>
            </div>
        </div>
    @endif

    <div class="bg-white dark:bg-forest-card rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left">
                <thead class="bg-slate-50/80 border-b border-slate-200/80">
                    <tr class="text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3">Sumber</th>
                        <th class="px-4 py-3">Section</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Video Aktif</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($daftar as $sumber)
                        <tr class="align-top" wire:key="sumber-{{ $sumber->id }}">
                            <td class="px-4 py-3">
                                <div class="flex items-start gap-2.5">
                                    <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $sumber->platform === 'youtube' ? 'bg-rose-50 text-rose-600' : 'bg-slate-900 text-white' }}">
                                        <i data-lucide="{{ $sumber->platform === 'youtube' ? 'youtube' : 'music-2' }}" class="w-4.5 h-4.5"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold text-slate-900 truncate">{{ $sumber->labelPlatform() }} · {{ '@'.$sumber->handle }}</p>
                                        @if($sumber->channel_id)
                                            <p class="text-[10px] text-slate-500 font-mono truncate">{{ $sumber->channel_id }}</p>
                                        @endif
                                        <p class="text-[10px] text-slate-500 mt-0.5">
                                            Sinkron terakhir:
                                            {{ $sumber->terakhir_sinkron_at ? $sumber->terakhir_sinkron_at->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : 'belum pernah' }}
                                        </p>
                                        @if($sumber->terakhir_status === 'error' && $sumber->pesan_error)
                                            <p class="text-[10px] text-rose-600 mt-1 max-w-md">{{ $sumber->pesan_error }}</p>
                                        @endif
                                        @if($sumber->pesan_peringatan)
                                            <p class="text-[10px] text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2 py-1 mt-1 max-w-md flex items-start gap-1.5">
                                                <i data-lucide="alert-triangle" class="w-3 h-3 shrink-0 mt-0.5"></i>
                                                <span>{{ $sumber->pesan_peringatan }}</span>
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex px-2 py-0.5 rounded-full bg-[#EDF8FF] border border-[#B5E1FF] text-[10px] font-extrabold text-[#0049B8]">
                                    {{ $targetLabel($sumber->tipe_target) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 space-y-1.5">
                                @php $status = $labelStatus[$sumber->terakhir_status] ?? $labelStatus['belum']; @endphp
                                <span class="inline-flex px-2 py-0.5 rounded-full border text-[10px] font-extrabold {{ $status['kelas'] }}">
                                    {{ $status['teks'] }}
                                </span>
                                <div class="flex items-center gap-3 text-[10px] text-slate-500">
                                    <button type="button" wire:click="toggleAktif('{{ $sumber->id }}')" class="font-bold hover:text-[#0049B8] cursor-pointer">
                                        {{ $sumber->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                    <button type="button" wire:click="toggleSinkronOtomatis('{{ $sumber->id }}')" class="font-bold hover:text-[#0049B8] cursor-pointer">
                                        Auto: {{ $sumber->sinkron_otomatis ? 'on' : 'off' }}
                                    </button>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-sm font-black text-slate-900">{{ $sumber->jumlah_aktif }}</p>
                                <p class="text-[10px] text-slate-500">Terakhir: {{ $sumber->terakhir_jumlah }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="sinkronSekarang('{{ $sumber->id }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="sinkronSekarang('{{ $sumber->id }}')"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#0049B8] hover:bg-[#003580] text-white text-[10px] font-extrabold cursor-pointer disabled:opacity-60"
                                    >
                                        <i data-lucide="refresh-cw" class="w-3 h-3"></i>
                                        <span wire:loading.remove wire:target="sinkronSekarang('{{ $sumber->id }}')">Sinkron sekarang</span>
                                        <span wire:loading wire:target="sinkronSekarang('{{ $sumber->id }}')">Menyinkron...</span>
                                    </button>

                                    @if($sumber->platform === 'tiktok')
                                        <button type="button" wire:click="bukaManual('{{ $sumber->id }}')" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-extrabold cursor-pointer">
                                            <i data-lucide="link" class="w-3 h-3"></i>
                                            Tambah Video
                                        </button>
                                    @endif

                                    <button type="button" wire:click="bukaFormEdit('{{ $sumber->id }}')" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 text-[10px] font-extrabold hover:bg-slate-50 cursor-pointer">
                                        <i data-lucide="pencil" class="w-3 h-3"></i>
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="hapus('{{ $sumber->id }}')"
                                        wire:confirm="Hapus sumber ini? Video hasil sinkron akan dinonaktifkan (tidak dihapus) dan tidak tampil di beranda."
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-extrabold hover:bg-rose-100 cursor-pointer"
                                    >
                                        <i data-lucide="trash-2" class="w-3 h-3"></i>
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>

                        @if($manualUntukId === $sumber->id)
                            <tr class="bg-amber-50/40" wire:key="manual-{{ $sumber->id }}">
                                <td colspan="5" class="px-4 py-3">
                                    <div class="rounded-xl border border-amber-200 bg-white p-3 space-y-2">
                                        <div class="flex items-center justify-between gap-3">
                                            <p class="text-[11px] font-extrabold text-slate-800">Tambah video manual ke {{ $targetLabel($sumber->tipe_target) }}</p>
                                            <button type="button" wire:click="tutupManual" class="text-slate-400 hover:text-slate-700 p-1 rounded cursor-pointer" aria-label="Tutup panel">
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>
                                        <p class="text-[10.5px] text-slate-500">Tempel URL video TikTok. Embed diambil dari oEmbed resmi; bila metadata (judul/thumbnail) tidak dikirim TikTok, sistem memakai judul dan gambar pengganti yang netral.</p>
                                        <div class="flex flex-col sm:flex-row gap-2">
                                            <input
                                                type="url"
                                                wire:model="manualUrl"
                                                placeholder="https://www.tiktok.com/@akun/video/1234567890"
                                                class="flex-1 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]"
                                            >
                                            <input
                                                type="text"
                                                wire:model="manualDurasi"
                                                placeholder="Durasi 04:32 (opsional)"
                                                class="w-full sm:w-40 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]"
                                            >
                                            <button
                                                type="button"
                                                wire:click="simpanManual"
                                                wire:loading.attr="disabled"
                                                wire:target="simpanManual"
                                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-[#0049B8] hover:bg-[#003580] text-white text-[11px] font-extrabold cursor-pointer disabled:opacity-60"
                                            >
                                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                                <span>Simpan Video</span>
                                            </button>
                                        </div>
                                        @error('manualUrl') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                        @error('manualDurasi') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <p class="text-sm font-extrabold text-slate-700">Belum ada sumber video</p>
                                <p class="text-[11px] text-slate-500 mt-1">Tambahkan akun YouTube/TikTok agar video terbaru tampil otomatis di beranda.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4 text-[11px] text-slate-600 leading-relaxed">
        <p class="font-extrabold text-slate-700 mb-1">Catatan teknis</p>
        <ul class="list-disc pl-4 space-y-1">
            <li>YouTube memakai feed RSS resmi: maksimal 15 video terbaru. Durasi dilengkapi opsional lewat YouTube Data API v3 bila API key valid (1 panggilan per sinkron per channel); tanpa key badge durasi disembunyikan. Video lama yang hilang dari feed akan dinonaktifkan, bukan dihapus.</li>
            <li>TikTok: pengambilan profil publik bersifat best-effort dan dapat diblokir anti-bot. Bila gagal, status sumber akan berisi pesan jelas dan video lama tetap tampil.</li>
            <li>Konten manual (mis. seed/tambah URL) tidak pernah diubah atau dihapus oleh sinkronisasi.</li>
        </ul>
    </div>
</div>