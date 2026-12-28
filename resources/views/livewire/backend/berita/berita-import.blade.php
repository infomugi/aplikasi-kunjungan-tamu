@php
    $hp = \App\Support\TemaPanel::hostinger();

    $kartu = $hp
        ? 'bg-white border border-gray-200/90 rounded-xl'
        : 'bg-white border border-slate-200/80 rounded-2xl shadow-xs';

    $label = $hp
        ? 'text-[12px] font-semibold text-hpanel-text flex items-center gap-1.5'
        : 'text-xs font-extrabold text-slate-800 tracking-tight flex items-center gap-1.5';

    $input = $hp
        ? 'w-full h-9 px-3 bg-white border border-gray-200 rounded-lg text-[13px] font-medium text-hpanel-text focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/15 transition-all'
        : 'w-full px-3.5 py-2.5 bg-slate-50/50 hover:bg-slate-50 focus:bg-white border border-slate-200 focus:border-[#0049B8] focus:ring-4 focus:ring-[#0049B8]/10 focus:outline-none text-slate-900 font-semibold text-[13px] rounded-xl transition-all';

    $tombolUtama = $hp
        ? 'inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] border border-hpanel-purple shadow-sm transition-all cursor-pointer active:scale-95 disabled:opacity-50 disabled:pointer-events-none'
        : 'inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 transition-all cursor-pointer active:scale-95 disabled:opacity-50 disabled:pointer-events-none';

    $tombolSekunder = $hp
        ? 'inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-gray-50 border border-gray-200 text-hpanel-text font-semibold text-[13px] transition-all cursor-pointer active:scale-95 disabled:opacity-50 disabled:pointer-events-none'
        : 'inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold text-xs transition-all cursor-pointer active:scale-95 disabled:opacity-50 disabled:pointer-events-none';

    $badgeWajib = $hp
        ? 'inline-flex px-1.5 py-0.5 rounded bg-hpanel-purpleLight text-hpanel-purple text-[9.5px] font-semibold uppercase tracking-wide'
        : 'inline-flex px-1.5 py-0.5 rounded bg-[#EDF8FF] border border-[#B5E1FF] text-[#0049B8] text-[9.5px] font-black uppercase tracking-wide';

    $badgeOpsional = $hp
        ? 'inline-flex px-1.5 py-0.5 rounded bg-gray-100 text-gray-500 text-[9.5px] font-semibold uppercase tracking-wide'
        : 'inline-flex px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-500 text-[9.5px] font-black uppercase tracking-wide';

    $badgeSentimen = function (?string $sentimen) use ($hp): string {
        $nilai = strtolower((string) $sentimen);

        return match (true) {
            $nilai === 'positive' => $hp
                ? 'bg-hpanel-green/10 text-hpanel-green border-hpanel-green/20'
                : 'bg-emerald-50 text-emerald-700 border-emerald-200',
            $nilai === 'negative' => $hp
                ? 'bg-hpanel-red/10 text-hpanel-red border-hpanel-red/20'
                : 'bg-rose-50 text-rose-700 border-rose-200',
            $nilai === 'neutral' => $hp
                ? 'bg-gray-100 text-gray-600 border-gray-200'
                : 'bg-slate-100 text-slate-600 border-slate-200',
            default => $hp
                ? 'bg-gray-50 text-gray-400 border-gray-200'
                : 'bg-slate-50 text-slate-400 border-slate-200',
        };
    };
@endphp

<div class="space-y-4 sm:space-y-5">

    <!-- HEADER -->
    <div class="{{ $hp ? 'bg-white border border-gray-200/90 px-4 py-3 sm:px-5 sm:py-3.5 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3' : 'bg-gradient-to-r from-[#0F142E] via-[#151D44] to-[#0049B8] px-4 py-3 sm:px-6 sm:py-4 rounded-xl sm:rounded-2xl text-white shadow-md relative overflow-hidden flex flex-col sm:flex-row sm:items-center justify-between gap-3 border border-white/10' }}">
        @if(!$hp)
            <div class="absolute -right-10 -top-10 w-48 h-48 bg-[#1F93FF]/20 rounded-full blur-2xl pointer-events-none"></div>
        @endif

        <div class="relative z-10 flex items-center gap-3 min-w-0">
            <a
                href="{{ route('admin.berita') }}"
                wire:navigate
                class="{{ $hp ? 'w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-500 flex items-center justify-center transition-colors cursor-pointer shrink-0 border border-gray-200' : 'w-8.5 h-8.5 sm:w-9.5 sm:h-9.5 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-all cursor-pointer shrink-0 border border-white/15 active:scale-95 shadow-2xs' }}"
                title="Kembali ke Daftar Berita"
            >
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
            </a>
            <div class="min-w-0">
                <div class="{{ $hp ? 'flex items-center gap-1.5 text-[10px] font-semibold text-gray-400 uppercase tracking-wider leading-none mb-1' : 'flex items-center gap-1.5 text-[9px] sm:text-[10px] font-black text-[#85CEFF] uppercase tracking-widest leading-none mb-1' }}">
                    <span>PUBLIKASI MEDIA</span>
                    <span class="{{ $hp ? 'text-gray-300' : 'text-white/30' }}">•</span>
                    <span class="{{ $hp ? 'text-hpanel-purple font-semibold bg-hpanel-purpleLight px-1.5 py-0.5 rounded' : 'text-white font-extrabold bg-[#0049B8] px-1.5 py-0.2 rounded' }}">IMPORT EXCEL</span>
                </div>
                <h1 class="{{ $hp ? 'text-base sm:text-lg lg:text-xl font-semibold tracking-tight leading-tight truncate text-hpanel-text' : 'text-base sm:text-xl lg:text-2xl font-black tracking-tight leading-tight truncate' }}">
                    Import Berita dari Excel
                </h1>
            </div>
        </div>

        <div class="relative z-10 flex items-center gap-2 self-end sm:self-auto shrink-0">
            <a href="{{ route('admin.berita') }}" wire:navigate class="{{ $hp ? 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-gray-200 text-hpanel-text font-semibold text-[12px] hover:bg-gray-50 transition-colors' : 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold text-[11px] transition-colors' }}">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    <!-- GALAT GLOBAL -->
    @if($galat)
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-hpanel-red/30 text-hpanel-text flex items-start gap-3' : 'p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs sm:text-sm font-bold flex items-start gap-3 shadow-xs' }}">
            <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-hpanel-red/10 text-hpanel-red flex items-center justify-center shrink-0' : 'w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 shadow-sm' }}">
                <i data-lucide="alert-triangle" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <p class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'font-extrabold text-rose-950' }}">Import gagal diproses</p>
                <p class="{{ $hp ? 'text-[12px] text-hpanel-muted font-normal' : 'text-xs text-rose-800 font-medium' }}">{{ $galat }}</p>
            </div>
        </div>
    @endif

    <!-- PROSES LATAR BELAKANG (ANTREAN) -->
    @if($batchId && !empty($infoBatch))
        @php
            $statusBatch = (string) ($infoBatch['status'] ?? 'menunggu');
            $batchBerjalan = in_array($statusBatch, ['menunggu', 'memproses'], true);
            $labelBatch = $statusBatch === 'menunggu'
                ? 'Menunggu antrean'
                : ($statusBatch === 'memproses' ? 'Sedang diproses' : ucfirst($statusBatch));
        @endphp

        <div class="{{ $kartu }} overflow-hidden">
            <div class="{{ $hp ? 'p-4 sm:p-5 border-b border-gray-200/90 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3' : 'p-4 sm:p-5 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3' }}">
                <div class="flex items-start gap-3 min-w-0">
                    <div class="{{ $hp ? 'w-10 h-10 rounded-xl bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center shrink-0' : 'w-10 h-10 rounded-xl bg-[#EDF8FF] text-[#0049B8] flex items-center justify-center shrink-0' }}">
                        <i data-lucide="{{ $statusBatch === 'memproses' ? 'loader-2' : 'clock' }}" class="w-5 h-5 {{ $statusBatch === 'memproses' ? 'animate-spin' : '' }}"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="{{ $hp ? 'text-[15px] font-semibold text-hpanel-text' : 'text-base font-extrabold text-slate-900' }}">Import diproses di latar belakang</h2>
                        <p class="{{ $hp ? 'text-[12px] text-hpanel-muted' : 'text-xs text-slate-500 font-medium' }}">
                            {{ $infoBatch['nama_berkas'] ?? 'Berkas import' }} · {{ number_format((int) ($infoBatch['total_baris'] ?? 0), 0, ',', '.') }} baris
                        </p>
                        <p class="{{ $hp ? 'text-[11px] text-gray-400 mt-1' : 'text-[11px] text-slate-400 font-medium mt-1' }}">
                            Dijadwalkan {{ $infoBatch['dibuat_pada'] ?? '—' }}. Halaman ini memperbarui status otomatis; jangan tutup sebelum selesai.
                        </p>
                    </div>
                </div>

                <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-hpanel-purpleLight text-hpanel-purple text-[10.5px] font-semibold border border-hpanel-purple/20 self-start' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 text-[10.5px] font-black border border-amber-200 uppercase tracking-wide self-start' }}">
                    <i data-lucide="timer" class="w-3 h-3"></i>
                    {{ $labelBatch }}
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3 p-4 sm:p-5">
                <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50 p-3' : 'rounded-xl border border-slate-200 bg-slate-50/70 p-3' }}">
                    <p class="{{ $hp ? 'text-[9.5px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'text-[9px] font-black uppercase tracking-wider text-slate-400' }}">Total Baris</p>
                    <p class="{{ $hp ? 'text-lg font-semibold text-hpanel-text' : 'text-xl font-black text-slate-900' }}">{{ number_format((int) ($infoBatch['total_baris'] ?? 0), 0, ',', '.') }}</p>
                </div>
                <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50 p-3' : 'rounded-xl border border-slate-200 bg-slate-50/70 p-3' }}">
                    <p class="{{ $hp ? 'text-[9.5px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'text-[9px] font-black uppercase tracking-wider text-slate-400' }}">Siap Impor</p>
                    <p class="{{ $hp ? 'text-lg font-semibold text-hpanel-text' : 'text-xl font-black text-slate-900' }}">{{ number_format((int) ($infoBatch['siap_impor'] ?? 0), 0, ',', '.') }}</p>
                </div>
                <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50 p-3' : 'rounded-xl border border-slate-200 bg-slate-50/70 p-3' }}">
                    <p class="{{ $hp ? 'text-[9.5px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'text-[9px] font-black uppercase tracking-wider text-slate-400' }}">Duplikat</p>
                    <p class="{{ $hp ? 'text-lg font-semibold text-hpanel-text' : 'text-xl font-black text-slate-900' }}">{{ number_format((int) ($infoBatch['dilewati_duplikat'] ?? 0), 0, ',', '.') }}</p>
                </div>
                <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50 p-3' : 'rounded-xl border border-slate-200 bg-slate-50/70 p-3' }}">
                    <p class="{{ $hp ? 'text-[9.5px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'text-[9px] font-black uppercase tracking-wider text-slate-400' }}">Tidak Valid</p>
                    <p class="{{ $hp ? 'text-lg font-semibold text-hpanel-text' : 'text-xl font-black text-slate-900' }}">{{ number_format((int) ($infoBatch['dilewati_invalid'] ?? 0), 0, ',', '.') }}</p>
                </div>
            </div>

            @if($batchBerjalan)
                <div class="{{ $hp ? 'px-4 sm:px-5 pb-4' : 'px-4 sm:px-5 pb-5' }}">
                    <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 flex items-center gap-2.5' : 'rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 flex items-center gap-2.5' }}">
                        <i data-lucide="loader-2" class="{{ $hp ? 'w-4 h-4 text-hpanel-purple animate-spin shrink-0' : 'w-4 h-4 text-[#0049B8] animate-spin shrink-0' }}"></i>
                        <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted' : 'text-[11.5px] text-slate-500 font-medium' }}">
                            Status diperbarui otomatis setiap 4 detik. Import tetap berjalan meskipun halaman ditutup.
                        </p>
                    </div>
                </div>
                <div wire:poll.4s="cekStatusBatch" class="hidden"></div>
            @endif
        </div>
    @endif

    <!-- HASIL IMPORT -->
    @if(!empty($hasil))
        @php
            $berhasilImpor = (int) ($hasil['diimpor'] ?? 0);
            $totalSkipped = (int) ($hasil['dilewati_duplikat'] ?? 0) + (int) ($hasil['dilewati_invalid'] ?? 0);
        @endphp

        <div class="{{ $kartu }} overflow-hidden">
            <div class="{{ $hp ? 'p-4 sm:p-5 border-b border-gray-200/90 flex items-start gap-3' : 'p-4 sm:p-5 border-b border-slate-200/80 flex items-start gap-3' }}">
                <div class="{{ $berhasilImpor > 0 ? ($hp ? 'bg-hpanel-green/10 text-hpanel-green' : 'bg-emerald-500 text-white shadow-sm') : ($hp ? 'bg-amber-50 text-amber-600' : 'bg-amber-500 text-white shadow-sm') }} w-10 h-10 rounded-xl flex items-center justify-center shrink-0">
                    <i data-lucide="{{ $berhasilImpor > 0 ? 'check' : 'info' }}" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="{{ $hp ? 'text-[15px] font-semibold text-hpanel-text' : 'text-base font-extrabold text-slate-900' }}">
                        {{ $berhasilImpor > 0 ? 'Import berhasil diselesaikan' : 'Tidak ada berita baru yang diimpor' }}
                    </h2>
                    <p class="{{ $hp ? 'text-[12px] text-hpanel-muted' : 'text-xs text-slate-500 font-medium' }}">
                        {{ number_format($berhasilImpor, 0, ',', '.') }} berita ditambahkan, {{ number_format($totalSkipped, 0, ',', '.') }} baris dilewati dari total {{ number_format((int) ($hasil['total'] ?? 0), 0, ',', '.') }} baris.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3 p-4 sm:p-5">
                <div class="{{ $hp ? 'rounded-xl border border-hpanel-green/20 bg-hpanel-green/5 p-3.5' : 'rounded-xl border border-emerald-200 bg-emerald-50/60 p-3.5' }}">
                    <p class="{{ $hp ? 'text-[10px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'text-[9.5px] font-black uppercase tracking-wider text-emerald-700' }}">Berhasil Diimpor</p>
                    <p class="{{ $hp ? 'text-xl font-semibold text-hpanel-green' : 'text-2xl font-black text-emerald-900' }}">{{ number_format($berhasilImpor, 0, ',', '.') }}</p>
                </div>
                <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50 p-3.5' : 'rounded-xl border border-slate-200 bg-slate-50/70 p-3.5' }}">
                    <p class="{{ $hp ? 'text-[10px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'text-[9.5px] font-black uppercase tracking-wider text-slate-500' }}">Dilewati Duplikat</p>
                    <p class="{{ $hp ? 'text-xl font-semibold text-hpanel-text' : 'text-2xl font-black text-slate-900' }}">{{ number_format((int) ($hasil['dilewati_duplikat'] ?? 0), 0, ',', '.') }}</p>
                    <p class="{{ $hp ? 'text-[10px] text-gray-400' : 'text-[10px] text-slate-400 font-semibold' }}">
                        {{ number_format((int) ($hasil['duplikat_di_file'] ?? 0), 0, ',', '.') }} di file / {{ number_format((int) ($hasil['duplikat_di_db'] ?? 0), 0, ',', '.') }} di database
                    </p>
                </div>
                <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50 p-3.5' : 'rounded-xl border border-slate-200 bg-slate-50/70 p-3.5' }}">
                    <p class="{{ $hp ? 'text-[10px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'text-[9.5px] font-black uppercase tracking-wider text-slate-500' }}">Dilewati Tidak Valid</p>
                    <p class="{{ $hp ? 'text-xl font-semibold text-hpanel-text' : 'text-2xl font-black text-slate-900' }}">{{ number_format((int) ($hasil['dilewati_invalid'] ?? 0), 0, ',', '.') }}</p>
                </div>
            </div>

            @if(!empty($hasil['errors']))
                <div class="{{ $hp ? 'px-4 sm:px-5 pb-4' : 'px-4 sm:px-5 pb-5' }}">
                    <div class="{{ $hp ? 'rounded-xl border border-amber-200 bg-amber-50/70 p-3.5' : 'rounded-xl border border-amber-200 bg-amber-50/80 p-3.5' }}">
                        <p class="{{ $hp ? 'text-[12px] font-semibold text-amber-700 mb-2' : 'text-xs font-extrabold text-amber-800 mb-2' }}">Sebagian baris tidak dapat diproses:</p>
                        <ul class="space-y-1">
                            @foreach($hasil['errors'] as $error)
                                <li class="{{ $hp ? 'text-[11.5px] text-amber-700' : 'text-[11.5px] text-amber-800 font-medium' }}">
                                    <span class="font-bold">Baris {{ $error['baris'] }}</span>
                                    <span class="opacity-70">·</span>
                                    {{ $error['judul'] }}
                                    <span class="opacity-70">—</span>
                                    {{ $error['alasan'] }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div class="{{ $hp ? 'px-4 sm:px-5 py-3.5 bg-gray-50/70 border-t border-gray-200/90 flex flex-wrap items-center justify-end gap-2' : 'px-4 sm:px-5 py-4 bg-slate-50/70 border-t border-slate-200/80 flex flex-wrap items-center justify-end gap-2' }}">
                <button type="button" wire:click="mulaiImportBaru" class="{{ $tombolSekunder }}">
                    <i data-lucide="upload" class="w-4 h-4"></i>
                    <span>Import Berita Lain</span>
                </button>
                <a href="{{ route('berita') }}" target="_blank" rel="noopener" class="{{ $tombolSekunder }}">
                    <i data-lucide="newspaper" class="w-4 h-4"></i>
                    <span>Lihat Berita</span>
                </a>
                <button type="button" wire:click="kembaliKeDaftar" class="{{ $tombolUtama }}">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Kembali ke Admin Berita</span>
                </button>
            </div>
        </div>
    @endif

    @if(empty($hasil))
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">

            <!-- FORM UPLOAD -->
            <div class="lg:col-span-8 space-y-4">
                <form wire:submit.prevent="prosesPratinjau" class="{{ $kartu }} p-4 sm:p-6 space-y-4 sm:space-y-5">

                    <div class="flex items-center gap-2">
                        <span class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center' : 'w-7 h-7 rounded-lg bg-[#EDF8FF] text-[#0049B8] flex items-center justify-center' }}">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <h2 class="{{ $hp ? 'text-[14px] font-semibold text-hpanel-text' : 'text-sm font-extrabold text-slate-900' }}">Berkas Monitoring Berita</h2>
                            <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted' : 'text-[11.5px] text-slate-500 font-medium' }}">Format XLSX, XLS, atau CSV — maksimal 20 MB. Berkas di atas 50 baris diproses di latar belakang.</p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="inputBerkasImport" class="{{ $label }}">
                            <span class="{{ $hp ? 'w-2 h-2 rounded-full bg-hpanel-purple' : 'w-2 h-2 rounded-full bg-emerald-500' }}"></span>
                            <span>Pilih Berkas Excel <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span></span>
                        </label>
                        <input
                            id="inputBerkasImport"
                            type="file"
                            wire:model="berkas"
                            accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                            class="{{ $hp ? 'block w-full text-[12.5px] text-hpanel-text file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-hpanel-purpleLight file:text-hpanel-purple file:font-semibold file:text-[12px] hover:file:bg-hpanel-purple/15 cursor-pointer' : 'block w-full text-xs text-slate-600 file:mr-3 file:py-2.5 file:px-3.5 file:rounded-xl file:border file:border-slate-200 file:bg-slate-50 file:text-slate-700 file:font-bold file:text-[11px] hover:file:bg-slate-100 cursor-pointer' }}"
                        >
                        <div class="flex items-center gap-2 min-h-[18px] min-w-0">
                            <span wire:loading wire:target="berkas" class="{{ $hp ? 'text-[11px] text-hpanel-muted' : 'text-[11px] text-slate-500 font-semibold' }}">
                                <i data-lucide="loader-2" class="w-3 h-3 inline animate-spin"></i>
                                Mengunggah berkas...
                            </span>
                            @if($namaBerkas)
                                <span class="{{ $hp ? 'text-[11px] text-hpanel-muted truncate min-w-0' : 'text-[11px] text-slate-500 font-semibold truncate min-w-0' }}">
                                    {{ $namaBerkas }} · {{ number_format(($ukuranBerkas ?? 0) / 1024, 0, ',', '.') }} KB
                                </span>
                            @else
                                <span class="{{ $hp ? 'text-[11px] text-gray-400' : 'text-[11px] text-slate-400 font-medium' }}">Belum ada berkas dipilih.</span>
                            @endif
                        </div>
                        @error('berkas')
                            <span class="{{ $hp ? 'text-[11.5px] text-hpanel-red font-medium block' : 'text-[11.5px] text-rose-600 font-bold block' }}">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        <div class="space-y-1.5">
                            <label for="selectKategoriImport" class="{{ $label }}">
                                <span class="{{ $hp ? 'w-2 h-2 rounded-full bg-hpanel-purple' : 'w-2 h-2 rounded-full bg-emerald-500' }}"></span>
                                <span>Kategori Berita <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span></span>
                            </label>
                            <select id="selectKategoriImport" wire:model="kategoriId" class="{{ $input }}">
                                <option value="">— Pilih kategori —</option>
                                @foreach($kategoriList as $kategori)
                                    <option value="{{ $kategori->id }}">{{ $kategori->nama_kategori }}</option>
                                @endforeach
                            </select>
                            @error('kategoriId')
                                <span class="{{ $hp ? 'text-[11.5px] text-hpanel-red font-medium block' : 'text-[11.5px] text-rose-600 font-bold block' }}">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="selectStatusImport" class="{{ $label }}">
                                <span class="{{ $hp ? 'w-2 h-2 rounded-full bg-hpanel-purple' : 'w-2 h-2 rounded-full bg-emerald-500' }}"></span>
                                <span>Status Publikasi <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span></span>
                            </label>
                            <select id="selectStatusImport" wire:model="statusPublikasi" class="{{ $input }}">
                                <option value="published">Terbit (Published)</option>
                                <option value="draft">Draf (Draft)</option>
                            </select>
                            <p class="{{ $hp ? 'text-[10.5px] text-gray-400' : 'text-[10.5px] text-slate-400 font-medium' }}">
                                Kolom Status pada file diabaikan; status mengikuti pilihan ini.
                            </p>
                            @error('statusPublikasi')
                                <span class="{{ $hp ? 'text-[11.5px] text-hpanel-red font-medium block' : 'text-[11.5px] text-rose-600 font-bold block' }}">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3' : 'rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3' }}">
                        <div class="flex items-start gap-2 min-w-0">
                            <i data-lucide="shield-check" class="{{ $hp ? 'w-4 h-4 text-hpanel-green shrink-0 mt-0.5' : 'w-4 h-4 text-emerald-600 shrink-0 mt-0.5' }}"></i>
                            <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted leading-relaxed' : 'text-[11.5px] text-slate-500 font-medium leading-relaxed' }}">
                                Pratinjau bersifat read-only. Konten disanitasi, tanggal dibaca sebagai WIB, dan duplikat URL otomatis dilewati saat import.
                            </p>
                        </div>
                        <button type="submit" class="{{ $tombolUtama }} w-full sm:w-auto shrink-0" wire:loading.attr="disabled" wire:target="prosesPratinjau,berkas">
                            <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                            <span>Pratinjau Data</span>
                        </button>
                    </div>
                </form>

                <!-- HASIL PRATINJAU -->
                @if($sudahPratinjau && !empty($pratinjau))
                    @php
                        $totalBaris = (int) ($pratinjau['total'] ?? 0);
                        $totalValid = (int) ($pratinjau['valid'] ?? 0);
                        $totalImportable = (int) ($pratinjau['importable'] ?? 0);
                        $totalInvalid = (int) ($pratinjau['invalid'] ?? 0);
                        $totalDuplikat = (int) ($pratinjau['duplikat_di_file'] ?? 0) + (int) ($pratinjau['duplikat_di_db'] ?? 0);
                    @endphp

                    <div class="{{ $kartu }} p-4 sm:p-6 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h2 class="{{ $hp ? 'text-[14px] font-semibold text-hpanel-text' : 'text-sm font-extrabold text-slate-900' }}">Pratinjau Data</h2>
                                <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted' : 'text-[11.5px] text-slate-500 font-medium' }}">
                                    {{ number_format($totalBaris, 0, ',', '.') }} baris terbaca dari berkas. Belum ada data yang ditulis ke database.
                                </p>
                            </div>
                            <span class="{{ $hp ? 'inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-amber-50 text-amber-700 text-[10.5px] font-semibold border border-amber-200' : 'inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-amber-50 text-amber-700 text-[10.5px] font-black border border-amber-200 uppercase tracking-wide' }}">
                                <i data-lucide="eye" class="w-3 h-3"></i>
                                Read-only
                            </span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                            <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50 p-3' : 'rounded-xl border border-slate-200 bg-slate-50/70 p-3' }}">
                                <p class="{{ $hp ? 'text-[9.5px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'text-[9px] font-black uppercase tracking-wider text-slate-400' }}">Total Baris</p>
                                <p class="{{ $hp ? 'text-lg font-semibold text-hpanel-text' : 'text-xl font-black text-slate-900' }}">{{ number_format($totalBaris, 0, ',', '.') }}</p>
                            </div>
                            <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50 p-3' : 'rounded-xl border border-slate-200 bg-slate-50/70 p-3' }}">
                                <p class="{{ $hp ? 'text-[9.5px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'text-[9px] font-black uppercase tracking-wider text-slate-400' }}">Valid</p>
                                <p class="{{ $hp ? 'text-lg font-semibold text-hpanel-text' : 'text-xl font-black text-slate-900' }}">{{ number_format($totalValid, 0, ',', '.') }}</p>
                            </div>
                            <div class="{{ $hp ? 'rounded-xl border border-hpanel-green/20 bg-hpanel-green/5 p-3' : 'rounded-xl border border-emerald-200 bg-emerald-50/70 p-3' }}">
                                <p class="{{ $hp ? 'text-[9.5px] font-semibold uppercase tracking-wider text-hpanel-green' : 'text-[9px] font-black uppercase tracking-wider text-emerald-700' }}">Siap Impor</p>
                                <p class="{{ $hp ? 'text-lg font-semibold text-hpanel-green' : 'text-xl font-black text-emerald-900' }}">{{ number_format($totalImportable, 0, ',', '.') }}</p>
                            </div>
                            <div class="{{ $hp ? 'rounded-xl border border-amber-200 bg-amber-50/70 p-3' : 'rounded-xl border border-amber-200 bg-amber-50/70 p-3' }}">
                                <p class="{{ $hp ? 'text-[9.5px] font-semibold uppercase tracking-wider text-amber-700' : 'text-[9px] font-black uppercase tracking-wider text-amber-800' }}">Duplikat</p>
                                <p class="{{ $hp ? 'text-lg font-semibold text-amber-700' : 'text-xl font-black text-amber-900' }}">{{ number_format($totalDuplikat, 0, ',', '.') }}</p>
                                <p class="{{ $hp ? 'text-[9.5px] text-amber-600' : 'text-[9px] text-amber-700 font-semibold' }}">
                                    {{ number_format((int) ($pratinjau['duplikat_di_file'] ?? 0), 0, ',', '.') }} file / {{ number_format((int) ($pratinjau['duplikat_di_db'] ?? 0), 0, ',', '.') }} DB
                                </p>
                            </div>
                            <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50 p-3' : 'rounded-xl border border-slate-200 bg-slate-50/70 p-3' }}">
                                <p class="{{ $hp ? 'text-[9.5px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'text-[9px] font-black uppercase tracking-wider text-slate-400' }}">Tidak Valid</p>
                                <p class="{{ $hp ? 'text-lg font-semibold ' . ($totalInvalid > 0 ? 'text-hpanel-red' : 'text-hpanel-text') : 'text-xl font-black ' . ($totalInvalid > 0 ? 'text-rose-700' : 'text-slate-900') }}">{{ number_format($totalInvalid, 0, ',', '.') }}</p>
                            </div>
                        </div>

                        @if($totalImportable === 0)
                            <div class="{{ $hp ? 'rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 flex items-start gap-2.5' : 'rounded-xl border border-amber-200 bg-amber-50/80 p-3.5 flex items-start gap-2.5' }}">
                                <i data-lucide="alert-triangle" class="{{ $hp ? 'w-4 h-4 text-amber-600 shrink-0 mt-0.5' : 'w-4 h-4 text-amber-700 shrink-0 mt-0.5' }}"></i>
                                <p class="{{ $hp ? 'text-[11.5px] text-amber-700' : 'text-[11.5px] text-amber-800 font-semibold' }}">
                                    Tidak ada baris baru yang bisa diimpor. Semua baris duplikat, tidak valid, atau berkas kosong.
                                </p>
                            </div>
                        @endif

                        @if(!empty($pratinjau['preview']))
                            <div class="{{ $hp ? 'border border-gray-200 rounded-xl overflow-hidden' : 'border border-slate-200 rounded-xl overflow-hidden' }}">
                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-[720px] text-left">
                                        <thead class="{{ $hp ? 'bg-gray-50 border-b border-gray-200' : 'bg-slate-50 border-b border-slate-200' }}">
                                            <tr>
                                                <th class="{{ $hp ? 'px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'px-3 py-2 text-[9.5px] font-black uppercase tracking-wider text-slate-500' }}">#</th>
                                                <th class="{{ $hp ? 'px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'px-3 py-2 text-[9.5px] font-black uppercase tracking-wider text-slate-500' }}">Judul</th>
                                                <th class="{{ $hp ? 'px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'px-3 py-2 text-[9.5px] font-black uppercase tracking-wider text-slate-500' }}">Media</th>
                                                <th class="{{ $hp ? 'px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'px-3 py-2 text-[9.5px] font-black uppercase tracking-wider text-slate-500' }}">Tanggal (WIB)</th>
                                                <th class="{{ $hp ? 'px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'px-3 py-2 text-[9.5px] font-black uppercase tracking-wider text-slate-500' }}">Sentimen</th>
                                                <th class="{{ $hp ? 'px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-hpanel-muted' : 'px-3 py-2 text-[9.5px] font-black uppercase tracking-wider text-slate-500' }}">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y {{ $hp ? 'divide-gray-100' : 'divide-slate-100' }}">
                                            @foreach($pratinjau['preview'] as $i => $baris)
                                                <tr class="{{ $hp ? 'hover:bg-gray-50/70' : 'hover:bg-slate-50/70' }}">
                                                    <td class="{{ $hp ? 'px-3 py-2.5 text-[11.5px] text-gray-400 font-mono' : 'px-3 py-2.5 text-[11px] text-slate-400 font-bold' }}">{{ $i + 1 }}</td>
                                                    <td class="{{ $hp ? 'px-3 py-2.5 text-[12px] text-hpanel-text max-w-[260px]' : 'px-3 py-2.5 text-[12px] text-slate-800 font-semibold max-w-[260px]' }}">
                                                        <p class="line-clamp-2">{{ $baris['judul'] }}</p>
                                                        <p class="{{ $hp ? 'text-[10px] text-gray-400 font-mono truncate' : 'text-[10px] text-slate-400 font-medium truncate' }}">{{ $baris['slug'] }}</p>
                                                    </td>
                                                    <td class="{{ $hp ? 'px-3 py-2.5 text-[11.5px] text-hpanel-muted' : 'px-3 py-2.5 text-[11.5px] text-slate-600 font-medium' }}">{{ $baris['media'] }}</td>
                                                    <td class="{{ $hp ? 'px-3 py-2.5 text-[11.5px] text-hpanel-muted whitespace-nowrap' : 'px-3 py-2.5 text-[11.5px] text-slate-600 font-medium whitespace-nowrap' }}">{{ $baris['tanggal'] }}</td>
                                                    <td class="px-3 py-2.5">
                                                        <span class="inline-flex px-2 py-0.5 rounded-full border text-[9.5px] font-bold uppercase tracking-wide {{ $badgeSentimen($baris['sentimen']) }}">
                                                            {{ $baris['sentimen'] }}
                                                        </span>
                                                    </td>
                                                    <td class="{{ $hp ? 'px-3 py-2.5 text-[11px] text-gray-400' : 'px-3 py-2.5 text-[11px] text-slate-400 font-semibold' }}">{{ $baris['status'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <p class="{{ $hp ? 'text-[10.5px] text-gray-400' : 'text-[10.5px] text-slate-400 font-medium' }}">
                                Menampilkan {{ count($pratinjau['preview']) }} baris pertama dari {{ number_format($totalImportable, 0, ',', '.') }} baris yang siap diimpor.
                            </p>
                        @endif

                        @if(!empty($pratinjau['errors']))
                            <div class="{{ $hp ? 'rounded-xl border border-amber-200 bg-amber-50/70 p-3.5' : 'rounded-xl border border-amber-200 bg-amber-50/80 p-3.5' }}">
                                <p class="{{ $hp ? 'text-[12px] font-semibold text-amber-700 mb-2' : 'text-xs font-extrabold text-amber-800 mb-2' }}">
                                    Baris yang akan dilewati ({{ number_format($totalInvalid, 0, ',', '.') }}):
                                </p>
                                <ul class="space-y-1">
                                    @foreach($pratinjau['errors'] as $error)
                                        <li class="{{ $hp ? 'text-[11.5px] text-amber-700' : 'text-[11.5px] text-amber-800 font-medium' }}">
                                            <span class="font-bold">Baris {{ $error['baris'] }}</span>
                                            <span class="opacity-70">·</span>
                                            {{ $error['judul'] }}
                                            <span class="opacity-70">—</span>
                                            {{ $error['alasan'] }}
                                        </li>
                                    @endforeach
                                </ul>
                                @if($totalInvalid > count($pratinjau['errors']))
                                    <p class="{{ $hp ? 'text-[10.5px] text-amber-600 mt-1.5' : 'text-[10.5px] text-amber-700 font-semibold mt-1.5' }}">
                                        Dan {{ number_format($totalInvalid - count($pratinjau['errors']), 0, ',', '.') }} baris tidak valid lainnya.
                                    </p>
                                @endif
                            </div>
                        @endif

                        <div class="{{ $hp ? 'pt-3 border-t border-gray-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5' : 'pt-3 border-t border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5' }}">
                            <p class="{{ $hp ? 'text-[11px] text-hpanel-muted' : 'text-[11px] text-slate-500 font-medium' }}">
                                Tujuan: <span class="font-bold">{{ $kategoriList->firstWhere('id', $kategoriId)?->nama_kategori ?? '—' }}</span>
                                · Status: <span class="font-bold">{{ $statusPublikasi === 'published' ? 'Terbit' : 'Draf' }}</span>
                                @if($totalBaris > \App\Livewire\Backend\Berita\BeritaImport::BATAS_ANTREAN)
                                    <span class="block {{ $hp ? 'text-hpanel-purple font-semibold mt-0.5' : 'text-[#0049B8] font-bold mt-0.5' }}">
                                        {{ number_format($totalBaris, 0, ',', '.') }} baris — akan diproses di antrean latar belakang.
                                    </span>
                                @endif
                            </p>
                            <div class="flex flex-wrap items-center gap-2 justify-end">
                                <button type="button" wire:click="batalkanPratinjau" class="{{ $tombolSekunder }}">
                                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                    <span>Batal</span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="impor"
                                    wire:confirm="Import {{ number_format($totalImportable, 0, ',', '.') }} berita ke database sekarang?"
                                    wire:loading.attr="disabled"
                                    wire:target="impor"
                                    @disabled($totalImportable < 1)
                                    class="{{ $tombolUtama }}"
                                >
                                    <i data-lucide="download" class="w-4 h-4"></i>
                                    <span wire:loading.remove wire:target="impor">Import {{ number_format($totalImportable, 0, ',', '.') }} Berita</span>
                                    <span wire:loading wire:target="impor">Memproses...</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- PANEL INFORMASI -->
            <div class="lg:col-span-4 space-y-4">
                <div class="{{ $kartu }} p-4 sm:p-5 space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="{{ $hp ? 'w-7 h-7 rounded-lg bg-gray-100 text-gray-500 flex items-center justify-center' : 'w-7 h-7 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center' }}">
                            <i data-lucide="list-checks" class="w-4 h-4"></i>
                        </span>
                        <h3 class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-xs font-extrabold text-slate-900 uppercase tracking-wider' }}">Format Kolom Didukung</h3>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="{{ $hp ? 'text-[12px] text-hpanel-text' : 'text-[12px] text-slate-700 font-semibold' }}">Judul Berita</span>
                            <span class="{{ $badgeWajib }}">Wajib</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="{{ $hp ? 'text-[12px] text-hpanel-text' : 'text-[12px] text-slate-700 font-semibold' }}">Summary</span>
                            <span class="{{ $badgeWajib }}">Wajib</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="{{ $hp ? 'text-[12px] text-hpanel-text' : 'text-[12px] text-slate-700 font-semibold' }}">Content</span>
                            <span class="{{ $badgeWajib }}">Wajib</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="{{ $hp ? 'text-[12px] text-hpanel-text' : 'text-[12px] text-slate-700 font-semibold' }}">URL Sumber</span>
                            <span class="{{ $badgeWajib }}">Wajib</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="{{ $hp ? 'text-[12px] text-hpanel-text' : 'text-[12px] text-slate-700 font-semibold' }}">Tanggal Terbit</span>
                            <span class="{{ $badgeWajib }}">Wajib</span>
                        </div>
                        @foreach(['ID', 'Media Sumber', 'Sentimen', 'Skor Sentimen', 'Status', 'Keywords', 'Catatan'] as $opsional)
                            <div class="flex items-center justify-between gap-2">
                                <span class="{{ $hp ? 'text-[12px] text-hpanel-muted' : 'text-[12px] text-slate-600 font-medium' }}">{{ $opsional }}</span>
                                <span class="{{ $badgeOpsional }}">Opsional</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="{{ $kartu }} p-4 sm:p-5 space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="{{ $hp ? 'w-7 h-7 rounded-lg bg-gray-100 text-gray-500 flex items-center justify-center' : 'w-7 h-7 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center' }}">
                            <i data-lucide="info" class="w-4 h-4"></i>
                        </span>
                        <h3 class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-xs font-extrabold text-slate-900 uppercase tracking-wider' }}">Aturan Import</h3>
                    </div>
                    <ul class="space-y-2">
                        <li class="flex items-start gap-2">
                            <i data-lucide="check" class="{{ $hp ? 'w-3.5 h-3.5 text-hpanel-green shrink-0 mt-0.5' : 'w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5' }}"></i>
                            <span class="{{ $hp ? 'text-[11.5px] text-hpanel-muted leading-relaxed' : 'text-[11.5px] text-slate-500 font-medium leading-relaxed' }}">Judul dipotong maksimal 255 karakter; slug dibuat otomatis dan unik.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check" class="{{ $hp ? 'w-3.5 h-3.5 text-hpanel-green shrink-0 mt-0.5' : 'w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5' }}"></i>
                            <span class="{{ $hp ? 'text-[11.5px] text-hpanel-muted leading-relaxed' : 'text-[11.5px] text-slate-500 font-medium leading-relaxed' }}">Ringkasan dibatasi 500 karakter; jika kosong diambil dari konten.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check" class="{{ $hp ? 'w-3.5 h-3.5 text-hpanel-green shrink-0 mt-0.5' : 'w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5' }}"></i>
                            <span class="{{ $hp ? 'text-[11.5px] text-hpanel-muted leading-relaxed' : 'text-[11.5px] text-slate-500 font-medium leading-relaxed' }}">Tanggal dibaca sebagai WIB lalu disimpan dalam UTC agar tampil tepat di portal.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check" class="{{ $hp ? 'w-3.5 h-3.5 text-hpanel-green shrink-0 mt-0.5' : 'w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5' }}"></i>
                            <span class="{{ $hp ? 'text-[11.5px] text-hpanel-muted leading-relaxed' : 'text-[11.5px] text-slate-500 font-medium leading-relaxed' }}">URL Sumber dan ID yang sama (termasuk arsip terhapus) dilewati otomatis.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check" class="{{ $hp ? 'w-3.5 h-3.5 text-hpanel-green shrink-0 mt-0.5' : 'w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5' }}"></i>
                            <span class="{{ $hp ? 'text-[11.5px] text-hpanel-muted leading-relaxed' : 'text-[11.5px] text-slate-500 font-medium leading-relaxed' }}">HTML dari sumber luar disanitasi: script/iframe/form dibuang, hanya tautan aman yang dipertahankan.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check" class="{{ $hp ? 'w-3.5 h-3.5 text-hpanel-green shrink-0 mt-0.5' : 'w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5' }}"></i>
                            <span class="{{ $hp ? 'text-[11.5px] text-hpanel-muted leading-relaxed' : 'text-[11.5px] text-slate-500 font-medium leading-relaxed' }}">Cover berita memakai gambar fallback; gambar dari sumber tidak diunduh.</span>
                        </li>
                    </ul>
                </div>

                <div class="{{ $hp ? 'rounded-xl border border-gray-200 bg-gray-50/70 p-4' : 'rounded-xl border border-slate-200/80 bg-slate-50/70 p-4' }}">
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="clock" class="{{ $hp ? 'w-4 h-4 text-hpanel-purple shrink-0 mt-0.5' : 'w-4 h-4 text-[#0049B8] shrink-0 mt-0.5' }}"></i>
                        <div>
                            <p class="{{ $hp ? 'text-[12px] font-semibold text-hpanel-text' : 'text-[12px] text-slate-800 font-bold' }}">Import besar diproses antrean</p>
                            <p class="{{ $hp ? 'text-[11px] text-hpanel-muted leading-relaxed' : 'text-[11px] text-slate-500 font-medium leading-relaxed' }}">
                                Berkas dengan lebih dari 50 baris dijadwalkan ke antrean latar belakang. Status dan hasil ditampilkan otomatis di halaman ini; berkas ≤ 50 baris tetap diproses langsung.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
