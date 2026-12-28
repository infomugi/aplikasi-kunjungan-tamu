@php
    $hp = \App\Support\TemaPanel::hostinger();

    /* Sumbu Y dihitung dari puncak log nyata ($skalaTrend dari komponen),
       bukan dipatok pada konstanta 800 dari template demo. */
    $sumbuY = $skalaTrend > 0
        ? [number_format($skalaTrend), number_format(round($skalaTrend * 0.75)), number_format(round($skalaTrend * 0.5)), number_format(round($skalaTrend * 0.25)), '0']
        : ['-', '-', '-', '-', '0'];

    $tinggiSegmen = function (int $jumlah) use ($skalaTrend): int {
        if ($jumlah <= 0 || $skalaTrend <= 0) {
            return 0;
        }

        return (int) max(2, round(($jumlah / $skalaTrend) * 165));
    };
@endphp

<div class="space-y-5">
    <!-- Header Ringkasan & Selamat Datang (Compact & Professional) -->
    <div class="{{ $hp ? 'relative overflow-hidden rounded-2xl bg-white border border-gray-200/90 p-5 sm:p-6 shadow-[0_1px_3px_rgba(0,0,0,0.02)]' : 'relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F172A] via-[#1E293B] to-[#0F172A] border border-slate-800 p-5 sm:p-6 text-white shadow-sm' }}">
        @if(!$hp)
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute right-1/4 -top-10 w-48 h-48 bg-indigo-500/10 rounded-full blur-2xl pointer-events-none"></div>
        @endif

        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' }}">
                        <span class="{{ $hp ? 'w-1.5 h-1.5 rounded-full bg-hpanel-green' : 'w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse' }}"></span>
                        Sistem Aktif & Terhubung
                    </span>
                    <span class="{{ $hp ? 'text-xs text-gray-300 hidden sm:inline' : 'text-xs text-slate-400 hidden sm:inline' }}">&bull;</span>
                    <span class="{{ $hp ? 'text-[12px] text-gray-500 hidden sm:inline' : 'text-xs text-slate-400 hidden sm:inline' }}">{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
                <h1 class="{{ $hp ? 'text-lg sm:text-xl font-semibold tracking-tight text-hpanel-text' : 'text-xl sm:text-2xl font-black tracking-tight text-white' }}">
                    Selamat Datang, {{ auth()->user()?->nama_lengkap ?? 'Administrator' }}!
                </h1>
                <p class="{{ $hp ? 'text-[12.5px] text-gray-500 max-w-2xl leading-relaxed' : 'text-xs sm:text-sm text-slate-300 max-w-2xl leading-relaxed' }}">
                    Statistik internal CMS &mdash; bukan Google Analytics. Angka berasal dari basis data:
                    tayangan artikel terbit, unduhan berkas, dan log aktivitas panel.
                </p>
            </div>

            <!-- Quick Action Buttons Header -->
            <div class="flex items-center gap-2 shrink-0 pt-1 sm:pt-0">
                <a href="{{ route('admin.berita.tambah') }}" wire:navigate 
                   class="{{ $hp ? 'inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white text-[12.5px] font-semibold transition-colors' : 'inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-sm shadow-blue-600/30 transition-all active:scale-95' }}">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>Tulis Warta</span>
                </a>
                <a href="{{ route('beranda') }}" target="_blank" 
                   class="{{ $hp ? 'inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white hover:bg-gray-50 text-hpanel-text text-[12.5px] font-medium border border-gray-200 transition-colors' : 'inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/15 text-slate-200 hover:text-white text-xs font-bold border border-white/10 transition-all active:scale-95' }}">
                    <i data-lucide="external-link" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Kunjungi Portal</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 1. Top Analytical KPI Cards (Compact, Balanced, Clean Gradient & Subtle Accents) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- CARD 1: Tayangan artikel terbit (media_berita.jumlah_dilihat) -->
        <div class="{{ $hp ? 'relative overflow-hidden rounded-2xl bg-white border border-gray-200/90 p-4 sm:p-5 transition-colors hover:border-hpanel-purple/30 group' : 'relative overflow-hidden rounded-2xl bg-white border border-slate-200/80 p-4 sm:p-5 shadow-xs hover:shadow-md transition-all group' }}">
            <div class="flex items-center justify-between">
                <span class="{{ $hp ? 'text-[11px] font-semibold text-hpanel-muted uppercase tracking-wide' : 'text-xs font-bold text-slate-500 uppercase tracking-wider' }}">Tayangan Artikel Terbit</span>
                <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center' : 'w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center group-hover:scale-105 transition-transform' }}">
                    <i data-lucide="users" class="w-4.5 h-4.5"></i>
                </div>
            </div>

            <div class="mt-3 flex items-baseline justify-between">
                <div>
                    <h3 class="{{ $hp ? 'text-xl sm:text-2xl font-semibold text-hpanel-text tracking-tight' : 'text-2xl sm:text-3xl font-black text-slate-900 tracking-tight' }}">{{ number_format($totalViews) }}</h3>
                    <p class="{{ $hp ? 'text-[11.5px] text-gray-400 mt-0.5' : 'text-[11px] text-slate-400 mt-0.5' }}">Statistik internal &mdash; bukan Google Analytics</p>
                </div>
                <div class="{{ $hp ? 'inline-flex items-center gap-1 text-[11px] font-medium text-hpanel-green bg-hpanel-green/10 px-2 py-0.5 rounded-full border border-hpanel-green/20' : 'inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100' }}">
                    <i data-lucide="newspaper" class="w-3 h-3"></i>
                    <span>{{ $totalBeritaTerbit }} artikel aktif</span>
                </div>
            </div>

            <!-- Mini Progress Indicator -->
            <div class="{{ $hp ? 'mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11.5px]' : 'mt-3.5 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]' }}">
                <span class="{{ $hp ? 'text-gray-500 font-medium' : 'text-slate-500 font-medium' }}">Artikel di basis data</span>
                <span class="{{ $hp ? 'font-semibold text-hpanel-text' : 'font-bold text-slate-800' }}">{{ number_format($totalBerita) }} ({{ $totalBeritaTerbit }} terbit)</span>
            </div>
        </div>

        <!-- CARD 2: Entri sys_log_aktivitas pada jendela tren -->
        <div class="{{ $hp ? 'relative overflow-hidden rounded-2xl bg-white border border-gray-200/90 p-4 sm:p-5 transition-colors hover:border-hpanel-purple/30 group' : 'relative overflow-hidden rounded-2xl bg-white border border-slate-200/80 p-4 sm:p-5 shadow-xs hover:shadow-md transition-all group' }}">
            <div class="flex items-center justify-between">
                <span class="{{ $hp ? 'text-[11px] font-semibold text-hpanel-muted uppercase tracking-wide' : 'text-xs font-bold text-slate-500 uppercase tracking-wider' }}">Aktivitas {{ $hariTren }} Hari</span>
                <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-hpanel-green/10 text-hpanel-green flex items-center justify-center' : 'w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:scale-105 transition-transform' }}">
                    <i data-lucide="user-check" class="w-4.5 h-4.5"></i>
                </div>
            </div>

            <div class="mt-3 flex items-baseline justify-between">
                <div>
                    <h3 class="{{ $hp ? 'text-xl sm:text-2xl font-semibold text-hpanel-text tracking-tight' : 'text-2xl sm:text-3xl font-black text-slate-900 tracking-tight' }}">{{ number_format($aktivitasJendela) }}</h3>
                    <p class="{{ $hp ? 'text-[11.5px] text-gray-400 mt-0.5' : 'text-[11px] text-slate-400 mt-0.5' }}">Entri sys_log_aktivitas sejak {{ $tanggalLabel }}</p>
                </div>
                <div class="{{ $hp ? 'inline-flex items-center gap-1 text-[11px] font-medium text-hpanel-purple bg-hpanel-purpleLight px-2 py-0.5 rounded-full border border-hpanel-purple/20' : 'inline-flex items-center gap-1 text-[11px] font-bold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-full border border-indigo-100' }}">
                    <i data-lucide="database" class="w-3 h-3"></i>
                    <span>{{ $aktivitasSebelumnya > 0 ? number_format($aktivitasSebelumnya).' sebelumnya' : 'tanpa pembanding' }}</span>
                </div>
            </div>

            <!-- Mini Progress Indicator -->
            <div class="{{ $hp ? 'mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11.5px]' : 'mt-3.5 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]' }}">
                <span class="{{ $hp ? 'text-gray-500 font-medium' : 'text-slate-500 font-medium' }}">IP Unik Tercatat</span>
                <span class="{{ $hp ? 'font-semibold text-hpanel-text' : 'font-bold text-slate-800' }}">{{ number_format($ipUnikJendela) }} Alamat IP</span>
            </div>
        </div>

        <!-- CARD 3: Unduhan berkas (media_unduhan.jumlah_unduhan) -->
        <div class="{{ $hp ? 'relative overflow-hidden rounded-2xl bg-white border border-gray-200/90 p-4 sm:p-5 transition-colors hover:border-hpanel-purple/30 group' : 'relative overflow-hidden rounded-2xl bg-white border border-slate-200/80 p-4 sm:p-5 shadow-xs hover:shadow-md transition-all group' }}">
            <div class="flex items-center justify-between">
                <span class="{{ $hp ? 'text-[11px] font-semibold text-hpanel-muted uppercase tracking-wide' : 'text-xs font-bold text-slate-500 uppercase tracking-wider' }}">Total Unduhan Berkas</span>
                <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center' : 'w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center group-hover:scale-105 transition-transform' }}">
                    <i data-lucide="download-cloud" class="w-4.5 h-4.5"></i>
                </div>
            </div>

            <div class="mt-3 flex items-baseline justify-between">
                <div>
                    <h3 class="{{ $hp ? 'text-xl sm:text-2xl font-semibold text-hpanel-text tracking-tight' : 'text-2xl sm:text-3xl font-black text-slate-900 tracking-tight' }}">{{ number_format($totalUnduhanDownloads) }}</h3>
                    <p class="{{ $hp ? 'text-[11.5px] text-gray-400 mt-0.5' : 'text-[11px] text-slate-400 mt-0.5' }}">Akumulasi kolom jumlah_unduhan ({{ $totalUnduhan }} berkas)</p>
                </div>
                <div class="{{ $hp ? 'inline-flex items-center gap-1 text-[11px] font-medium text-hpanel-purple bg-hpanel-purpleLight px-2 py-0.5 rounded-full border border-hpanel-purple/20' : 'inline-flex items-center gap-1 text-[11px] font-bold text-purple-600 bg-purple-50 px-2 py-0.5 rounded-full border border-purple-100' }}">
                    <i data-lucide="download-cloud" class="w-3 h-3"></i>
                    <span>tanpa stempel waktu</span>
                </div>
            </div>

            <!-- Mini Progress Indicator -->
            <div class="{{ $hp ? 'mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11.5px]' : 'mt-3.5 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]' }}">
                <span class="{{ $hp ? 'text-gray-500 font-medium' : 'text-slate-500 font-medium' }}">Galeri Dokumentasi</span>
                <span class="{{ $hp ? 'font-semibold text-hpanel-text' : 'font-bold text-slate-800' }}">{{ $totalGaleriFoto }} Foto ({{ $totalGaleriAlbum }} Album)</span>
            </div>
        </div>

        <!-- CARD 4: Akun aktif + keadaan kosong statistik iklan -->
        <div class="{{ $hp ? 'relative overflow-hidden rounded-2xl bg-white border border-gray-200/90 p-4 sm:p-5 transition-colors hover:border-hpanel-purple/30 group' : 'relative overflow-hidden rounded-2xl bg-white border border-slate-200/80 p-4 sm:p-5 shadow-xs hover:shadow-md transition-all group' }}">
            <div class="flex items-center justify-between">
                <span class="{{ $hp ? 'text-[11px] font-semibold text-hpanel-muted uppercase tracking-wide' : 'text-xs font-bold text-slate-500 uppercase tracking-wider' }}">Pengguna Aktif</span>
                <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-amber-50 text-amber-500 flex items-center justify-center' : 'w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:scale-105 transition-transform' }}">
                    <i data-lucide="activity" class="w-4.5 h-4.5"></i>
                </div>
            </div>

            <div class="mt-3 flex items-baseline justify-between">
                <div>
                    <h3 class="{{ $hp ? 'text-xl sm:text-2xl font-semibold text-hpanel-text tracking-tight' : 'text-2xl sm:text-3xl font-black text-slate-900 tracking-tight' }}">{{ $totalPenggunaAktif }}/{{ $totalPengguna }}</h3>
                    <p class="{{ $hp ? 'text-[11.5px] text-gray-400 mt-0.5' : 'text-[11px] text-slate-400 mt-0.5' }}">Akun dengan status_aktif, sampah tidak dihitung</p>
                </div>
                <div class="{{ $hp ? 'inline-flex items-center gap-1 text-[11px] font-medium text-amber-600 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-100' : 'inline-flex items-center gap-1 text-[11px] font-bold text-amber-600 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-100' }}">
                    <i data-lucide="users" class="w-3 h-3"></i>
                    <span>{{ number_format($totalLogAktivitas) }} entri log</span>
                </div>
            </div>

            <!-- Mini Progress Indicator -->
            <div class="{{ $hp ? 'mt-3.5 pt-3 border-t border-gray-100 flex items-center justify-between text-[11.5px]' : 'mt-3.5 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]' }}">
                <span class="{{ $hp ? 'text-gray-500 font-medium' : 'text-slate-500 font-medium' }}">Statistik Iklan</span>
                <span class="{{ $hp ? 'font-semibold text-hpanel-text' : 'font-bold text-slate-800' }}">{{ number_format($totalIklanStatistik) }} baris media_iklan_statistik</span>
            </div>
        </div>

    </div>

    <!-- 2. Ganda diagram: aktivitas harian & komposisi jenis aksi log -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        
        <!-- Chart 1: Continuous Trend Curve (Lg: 7 cols) -->
        <div class="{{ $hp ? 'lg:col-span-7 rounded-2xl bg-white border border-gray-200/90 p-5 relative flex flex-col justify-between' : 'lg:col-span-7 rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs relative flex flex-col justify-between' }}" 
            x-data="{
                points: @js($trendPoints),
                activePoint: @js($trendPoints[count($trendPoints) - 1] ?? ['fullDate' => now()->format('d M Y'), 'aktivitas' => '0 Aktivitas', 'x' => 95, 'y' => 90]),
                selectPoint(p) {
                    this.activePoint = p;
                }
            }">
            
            <!-- Chart Header -->
            <div class="flex items-center justify-between mb-4">
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <div class="{{ $hp ? 'w-2 h-2 rounded-full bg-hpanel-purple' : 'w-2.5 h-2.5 rounded-full bg-blue-600' }}"></div>
                        <h2 class="{{ $hp ? 'text-[13.5px] font-semibold text-hpanel-text tracking-tight' : 'text-sm font-extrabold text-slate-900 tracking-tight' }}">Aktivitas Harian Panel</h2>
                    </div>
                    <p class="{{ $hp ? 'text-[12px] text-gray-500' : 'text-[11px] text-slate-500' }}">{{ $hariTren }} hari terakhir dari sys_log_aktivitas &mdash; bukan trafik pengunjung</p>
                </div>
                
                <div class="{{ $hp ? 'flex items-center gap-3 text-[12px] font-medium text-gray-500' : 'flex items-center gap-3 text-xs font-semibold text-slate-500' }}">
                    <span class="inline-flex items-center gap-1.5 text-[11px]">
                        <span class="{{ $hp ? 'w-2 h-2 rounded-full bg-hpanel-purple' : 'w-2 h-2 rounded-full bg-blue-600' }}"></span> Entri log
                    </span>
                    <span class="{{ $hp ? 'text-[10px] font-medium text-gray-400' : 'text-[10px] font-bold text-slate-400' }}">Puncak {{ number_format($puncakHarian) }}/hari</span>
                </div>
            </div>

            <!-- Chart Canvas / SVG Area -->
            <div class="relative w-full h-56 sm:h-60">
                <!-- Y-Axis Labels (skala dari data nyata) -->
                <div class="{{ $hp ? 'absolute left-0 top-0 bottom-6 w-8 flex flex-col justify-between text-[10px] font-medium text-gray-400 select-none' : 'absolute left-0 top-0 bottom-6 w-8 flex flex-col justify-between text-[10px] font-bold text-slate-400 select-none' }}">
                    @foreach($sumbuY as $tick)
                        <span>{{ $tick }}</span>
                    @endforeach
                </div>

                <!-- Plot Area -->
                <div class="absolute left-8 right-2 top-0 bottom-6">
                    <!-- Horizontal Grid Lines -->
                    <div class="w-full h-full flex flex-col justify-between pointer-events-none">
                        <div class="w-full {{ $hp ? 'border-b border-gray-100' : 'border-b border-slate-100' }}"></div>
                        <div class="w-full {{ $hp ? 'border-b border-gray-100' : 'border-b border-slate-100' }}"></div>
                        <div class="w-full {{ $hp ? 'border-b border-gray-100' : 'border-b border-slate-100' }}"></div>
                        <div class="w-full {{ $hp ? 'border-b border-gray-100' : 'border-b border-slate-100' }}"></div>
                        <div class="w-full {{ $hp ? 'border-b border-gray-200' : 'border-b border-slate-200' }}"></div>
                    </div>

                    @php
                        $svgPoints = [];
                        foreach ($trendPoints as $pt) {
                            $svgX = intval(($pt['x'] / 100) * 1000);
                            $svgY = intval(($pt['y'] / 100) * 200);
                            $svgPoints[] = "{$svgX} {$svgY}";
                        }
                        $pathD = 'M ' . implode(' L ', $svgPoints);
                        $firstPt = explode(' ', $svgPoints[0]);
                        $lastPt = explode(' ', end($svgPoints));
                        $areaD = $pathD . " L {$lastPt[0]} 200 L {$firstPt[0]} 200 Z";
                    @endphp

                    <svg viewBox="0 0 1000 200" preserveAspectRatio="none" class="absolute inset-0 w-full h-full overflow-visible">
                        <defs>
                            <linearGradient id="mainCurveGradCompact" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" style="stop-color: {{ $hp ? 'var(--cms-primary)' : '#2563EB' }};" stop-opacity="0.22"/>
                                <stop offset="100%" style="stop-color: {{ $hp ? 'var(--cms-primary)' : '#2563EB' }};" stop-opacity="0.0"/>
                            </linearGradient>
                        </defs>
                        <path d="{{ $areaD }}" fill="url(#mainCurveGradCompact)"/>
                        <path d="{{ $pathD }}" fill="none" style="stroke: {{ $hp ? 'var(--cms-primary)' : '#2563EB' }};" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>

                    <!-- Interactive Data Plot Circles -->
                    <template x-for="(pt, idx) in points" :key="idx">
                        <button 
                            type="button"
                            @click="selectPoint(pt)"
                            @mouseenter="selectPoint(pt)"
                            class="absolute -translate-x-1/2 -translate-y-1/2 w-4 h-4 rounded-full flex items-center justify-center cursor-pointer group focus:outline-none z-20"
                            :style="`left: ${pt.x}%; top: ${pt.y}%;`"
                        >
                            <span class="w-2 h-2 rounded-full {{ $hp ? 'bg-hpanel-purple' : 'bg-[#1D4ED8]' }} border-2 border-white shadow-xs group-hover:scale-150 {{ $hp ? 'group-hover:bg-hpanel-purpleHover' : 'group-hover:bg-[#2563EB]' }} transition-transform"></span>
                        </button>
                    </template>

                    <!-- Floating Tooltip Box -->
                    <div 
                        class="absolute z-30 pointer-events-none -translate-x-1/2 -translate-y-full transition-all duration-150"
                        :style="`left: ${activePoint.x}%; top: ${activePoint.y - 10}%;`"
                    >
                        <div class="bg-slate-900/95 text-white px-2.5 py-1.5 rounded-lg shadow-lg whitespace-nowrap text-center text-xs">
                            <p class="text-[10px] text-slate-300 font-medium" x-text="activePoint.fullDate"></p>
                            <p class="{{ $hp ? 'font-semibold text-purple-200 text-xs mt-0.5' : 'font-extrabold text-blue-300 text-xs mt-0.5' }}" x-text="activePoint.aktivitas"></p>
                        </div>
                    </div>
                </div>

                <!-- X-Axis Labels -->
                <div class="{{ $hp ? 'absolute left-8 right-2 bottom-0 h-5 flex justify-between items-center text-[10px] font-medium text-gray-400 select-none px-1' : 'absolute left-8 right-2 bottom-0 h-5 flex justify-between items-center text-[10px] font-bold text-slate-400 select-none px-1' }}">
                    @foreach($trendPoints as $tp)
                        <span>{{ $tp['day'] }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Chart 2: User Activity Multi-Segment Stacked Bar Chart (Lg: 5 cols) -->
        <div class="{{ $hp ? 'lg:col-span-5 rounded-2xl bg-white border border-gray-200/90 p-5 relative flex flex-col justify-between' : 'lg:col-span-5 rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs relative flex flex-col justify-between' }}">
            <!-- Header -->
            <div class="flex items-center justify-between mb-4">
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <div class="{{ $hp ? 'w-2 h-2 rounded-full bg-hpanel-purple' : 'w-2.5 h-2.5 rounded-full bg-indigo-600' }}"></div>
                        <h2 class="{{ $hp ? 'text-[13.5px] font-semibold text-hpanel-text tracking-tight' : 'text-sm font-extrabold text-slate-900 tracking-tight' }}">Komposisi Jenis Aksi</h2>
                    </div>
                    <p class="{{ $hp ? 'text-[12px] text-gray-500' : 'text-[11px] text-slate-500' }}">Pengelompokan kolom jenis_aksi per hari</p>
                </div>
                
                <span class="{{ $hp ? 'text-[10px] font-semibold text-hpanel-purple bg-hpanel-purpleLight border border-hpanel-purple/20 px-2 py-0.5 rounded-md' : 'text-[10px] font-bold text-indigo-700 bg-indigo-50 border border-indigo-100 px-2 py-0.5 rounded-md' }}">
                    {{ $hariTren }} Hari
                </span>
            </div>

            <!-- Stacked Bar Chart Area -->
            <div class="relative w-full h-56 sm:h-60">
                <!-- Y-Axis Scale (satu skala dengan chart tren) -->
                <div class="{{ $hp ? 'absolute left-0 top-0 bottom-6 w-8 flex flex-col justify-between text-[10px] font-medium text-gray-400 select-none' : 'absolute left-0 top-0 bottom-6 w-8 flex flex-col justify-between text-[10px] font-bold text-slate-400 select-none' }}">
                    @foreach($sumbuY as $tick)
                        <span>{{ $tick }}</span>
                    @endforeach
                </div>

                <!-- Bars Plot -->
                <div class="absolute left-8 right-2 top-0 bottom-6">
                    <div class="w-full h-full flex flex-col justify-between pointer-events-none">
                        <div class="w-full {{ $hp ? 'border-b border-gray-100' : 'border-b border-slate-100' }}"></div>
                        <div class="w-full {{ $hp ? 'border-b border-gray-100' : 'border-b border-slate-100' }}"></div>
                        <div class="w-full {{ $hp ? 'border-b border-gray-100' : 'border-b border-slate-100' }}"></div>
                        <div class="w-full {{ $hp ? 'border-b border-gray-100' : 'border-b border-slate-100' }}"></div>
                        <div class="w-full {{ $hp ? 'border-b border-gray-200' : 'border-b border-slate-200' }}"></div>
                    </div>

                    <!-- Multi-segment Stacked Pillar Bars -->
                    <div class="absolute inset-0 flex items-end justify-between px-1 sm:px-2">
                        @foreach($userActivityData as $bar)
                            {{-- Tinggi proporsional terhadap $skalaTrend: aksi 0 = 0 px,
                                 tidak ada floor hiasan seperti pada template demo. --}}
                            @php
                                $segmenBar = array_map($tinggiSegmen, $bar['segments']);
                            @endphp
                            
                            <div class="flex flex-col items-center justify-end h-full group relative cursor-pointer" title="{{ $bar['day'] }} - {{ $bar['total'] }} Aktivitas">
                                <div class="flex flex-col items-center justify-end gap-0.5 group-hover:scale-y-105 transition-transform duration-150 origin-bottom">
                                    @foreach(array_reverse($segmenBar, true) as $i => $h)
                                        @if($h > 0)
                                            <div class="w-2.5 sm:w-3 {{ ['bg-hpanel-purple bg-[#1D4ED8]', 'bg-hpanel-purple/70 bg-[#3B82F6]', 'bg-hpanel-purple/50 bg-[#60A5FA]', 'bg-hpanel-purple/30 bg-[#38BDF8]'][$i] }} {{ $i === 3 ? 'rounded-t-xs' : ($i === 0 ? 'rounded-b-xs' : '') }}" style="height: {{ $h }}px;"></div>
                                        @endif
                                    @endforeach
                                </div>

                                <div class="absolute -top-9 left-1/2 -translate-x-1/2 bg-slate-900 text-white text-[10px] font-bold px-2 py-0.5 rounded opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity whitespace-nowrap z-20 shadow-md">
                                    {{ $bar['total'] }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- X-Axis Labels -->
                <div class="{{ $hp ? 'absolute left-8 right-2 bottom-0 h-5 flex justify-between items-center text-[10px] font-medium text-gray-400 select-none px-1' : 'absolute left-8 right-2 bottom-0 h-5 flex justify-between items-center text-[10px] font-bold text-slate-400 select-none px-1' }}">
                    @foreach($userActivityData as $bar)
                        <span class="w-3 text-center">{{ $bar['day'] }}</span>
                    @endforeach
                </div>
            </div>

            <!-- Legend Info: nama segmen = nilai kolom jenis_aksi yang sebenarnya -->
            <div class="{{ $hp ? 'mt-2 pt-2 border-t border-gray-100 flex items-center justify-between text-[10px] text-gray-500 font-medium' : 'mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] text-slate-500 font-medium' }}">
                <span class="flex items-center gap-1"><span class="w-2 h-2 rounded {{ $hp ? 'bg-hpanel-purple' : 'bg-[#1D4ED8]' }}"></span> tambah</span>
                <span class="flex items-center gap-1"><span class="w-2 h-2 rounded {{ $hp ? 'bg-hpanel-purple/70' : 'bg-[#3B82F6]' }}"></span> ubah</span>
                <span class="flex items-center gap-1"><span class="w-2 h-2 rounded {{ $hp ? 'bg-hpanel-purple/50' : 'bg-[#60A5FA]' }}"></span> hapus</span>
                <span class="flex items-center gap-1"><span class="w-2 h-2 rounded {{ $hp ? 'bg-hpanel-purple/30' : 'bg-[#38BDF8]' }}"></span> lainnya</span>
            </div>

            @if($aktivitasJendela === 0)
                <p class="{{ $hp ? 'mt-2 text-[11px] text-gray-500' : 'mt-2 text-[11px] text-slate-500' }}">
                    Tidak ada entri log pada {{ $hariTren }} hari terakhir &mdash; grafik memang kosong, tidak diisi angka perkiraan.
                </p>
            @endif
        </div>

    </div>

    <!-- 3. Konten Berita Terkini & Manajemen Pintasan (Compact Grid 2:1) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Berita & Warta Terbaru (Lg: 2 Kolom) -->
        <div class="{{ $hp ? 'lg:col-span-2 bg-white rounded-2xl border border-gray-200/90 p-5 space-y-3' : 'lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-3' }}">
            <div class="{{ $hp ? 'flex items-center justify-between border-b border-gray-100 pb-3' : 'flex items-center justify-between border-b border-slate-100 pb-3' }}">
                <div class="space-y-0.5">
                    <h2 class="{{ $hp ? 'text-[13.5px] font-semibold text-hpanel-text' : 'text-sm font-extrabold text-slate-900' }}">Publikasi Warta Terbaru</h2>
                    <p class="{{ $hp ? 'text-[12px] text-gray-500' : 'text-[11px] text-slate-500' }}">Artikel & kegiatan aktif di portal CMS</p>
                </div>
                <a href="{{ route('admin.berita') }}" wire:navigate class="{{ $hp ? 'text-[12px] font-medium text-hpanel-purple hover:text-hpanel-purpleHover flex items-center gap-1 group' : 'text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1 group' }}">
                    <span>Kelola Semua</span>
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform"></i>
                </a>
            </div>

            <div class="{{ $hp ? 'divide-y divide-gray-100' : 'divide-y divide-slate-100' }}">
                @forelse($beritaTerbaru as $b)
                <div class="py-2.5 flex items-center justify-between gap-3 group">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($b->gambar_utama)
                            {{-- gambar_url memilih rute stream yang benar: artikel terbit
                                 -> /gambar/berita/{slug}, draft/arsip -> rute pratinjau
                                 backend yang dijaga auth. Tidak ada signed URL S3
                                 (X-Amz-Credential) lagi di dashboard. --}}
                            <img src="{{ $b->gambar_url }}" class="{{ $hp ? 'w-10 h-10 rounded-lg object-cover shrink-0 border border-gray-200' : 'w-10 h-10 rounded-xl object-cover shrink-0 border border-slate-200' }}" alt="{{ $b->judul }}">
                        @else
                            <div class="{{ $hp ? 'w-10 h-10 rounded-lg bg-gray-50 text-gray-400 flex items-center justify-center shrink-0' : 'w-10 h-10 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center shrink-0' }}">
                                <i data-lucide="newspaper" class="w-4 h-4"></i>
                            </div>
                        @endif
                        <div class="min-w-0 space-y-0.5">
                            <h3 class="{{ $hp ? 'text-[13px] font-medium text-hpanel-text truncate group-hover:text-hpanel-purple transition-colors' : 'text-xs sm:text-sm font-bold text-slate-900 truncate group-hover:text-blue-600 transition-colors' }}">{{ $b->judul }}</h3>
                            <div class="{{ $hp ? 'flex items-center gap-2 text-[11.5px] text-gray-400 font-medium' : 'flex items-center gap-2 text-[11px] text-slate-400 font-medium' }}">
                                <span class="{{ $hp ? 'text-hpanel-purple font-medium' : 'text-blue-600 font-semibold' }}">{{ $b->kategori?->nama_kategori ?? 'Umum' }}</span>
                                <span>&bull;</span>
                                <span>{{ \Carbon\Carbon::parse($b->dibuat_pada)->translatedFormat('d M Y') }}</span>
                                <span>&bull;</span>
                                <span class="flex items-center gap-1"><i data-lucide="eye" class="w-3 h-3"></i> {{ number_format($b->jumlah_dilihat ?? 0) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold {{ $b->status_publikasi === 'published' ? ($hp ? 'bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'bg-emerald-50 text-emerald-700 border border-emerald-200') : ($hp ? 'bg-amber-50 text-amber-600 border border-amber-200/70' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                            {{ ucfirst($b->status_publikasi ?? 'draft') }}
                        </span>
                        <a href="{{ route('admin.berita.edit', $b->id) }}" wire:navigate class="{{ $hp ? 'p-1.5 rounded-lg text-gray-400 hover:text-hpanel-purple hover:bg-gray-50 transition-colors' : 'p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-slate-50 transition-colors' }}">
                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                </div>
                @empty
                <div class="{{ $hp ? 'text-center py-6 text-gray-400 text-[12.5px]' : 'text-center py-6 text-slate-400 text-xs' }}">Belum ada berita yang diterbitkan.</div>
                @endforelse
            </div>
        </div>

        <!-- Kolom Kanan: Quick Shortcuts & Unduhan Populer (1 Kolom) -->
        <div class="space-y-4">
            <!-- Pintasan Cepat Compact -->
            <div class="{{ $hp ? 'bg-white rounded-2xl border border-gray-200/90 p-4 sm:p-5 space-y-3' : 'bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs space-y-3' }}">
                <div class="flex items-center justify-between">
                    <h2 class="{{ $hp ? 'text-[11px] font-semibold text-hpanel-muted uppercase tracking-wide' : 'text-xs font-black text-slate-500 uppercase tracking-wider' }}">Aksi Cepat</h2>
                    <i data-lucide="zap" class="w-3.5 h-3.5 text-amber-500"></i>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('admin.berita.tambah') }}" wire:navigate class="{{ $hp ? 'p-3 rounded-xl bg-gray-50 hover:bg-hpanel-purpleLight/60 border border-gray-100 hover:border-hpanel-purple/30 transition-colors text-left group' : 'p-3 rounded-xl bg-slate-50 hover:bg-blue-50/80 border border-slate-100 hover:border-blue-200 transition-all text-left group' }}">
                        <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center mb-1.5' : 'w-7 h-7 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center mb-1.5 group-hover:scale-105 transition-transform' }}">
                            <i data-lucide="file-plus" class="w-3.5 h-3.5"></i>
                        </div>
                        <p class="{{ $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-xs font-bold text-slate-800' }}">Tulis Berita</p>
                        <p class="{{ $hp ? 'text-[11px] text-gray-400' : 'text-[10px] text-slate-400' }}">Buat artikel</p>
                    </a>
                    <a href="{{ route('admin.galeri') }}" wire:navigate class="{{ $hp ? 'p-3 rounded-xl bg-gray-50 hover:bg-hpanel-purpleLight/60 border border-gray-100 hover:border-hpanel-purple/30 transition-colors text-left group' : 'p-3 rounded-xl bg-slate-50 hover:bg-emerald-50/80 border border-slate-100 hover:border-emerald-200 transition-all text-left group' }}">
                        <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-green/10 text-hpanel-green flex items-center justify-center mb-1.5' : 'w-7 h-7 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center mb-1.5 group-hover:scale-105 transition-transform' }}">
                            <i data-lucide="image" class="w-3.5 h-3.5"></i>
                        </div>
                        <p class="{{ $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-xs font-bold text-slate-800' }}">Unggah Foto</p>
                        <p class="{{ $hp ? 'text-[11px] text-gray-400' : 'text-[10px] text-slate-400' }}">Dokumentasi</p>
                    </a>
                    <a href="{{ route('admin.unduhan') }}" wire:navigate class="{{ $hp ? 'p-3 rounded-xl bg-gray-50 hover:bg-hpanel-purpleLight/60 border border-gray-100 hover:border-hpanel-purple/30 transition-colors text-left group' : 'p-3 rounded-xl bg-slate-50 hover:bg-purple-50/80 border border-slate-100 hover:border-purple-200 transition-all text-left group' }}">
                        <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center mb-1.5' : 'w-7 h-7 rounded-lg bg-purple-100 text-purple-600 flex items-center justify-center mb-1.5 group-hover:scale-105 transition-transform' }}">
                            <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                        </div>
                        <p class="{{ $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-xs font-bold text-slate-800' }}">Arsip Berkas</p>
                        <p class="{{ $hp ? 'text-[11px] text-gray-400' : 'text-[10px] text-slate-400' }}">Upload PDF</p>
                    </a>
                    <a href="{{ route('admin.pengaturan') }}" wire:navigate class="{{ $hp ? 'p-3 rounded-xl bg-gray-50 hover:bg-gray-100 border border-gray-100 transition-colors text-left group' : 'p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-100 hover:border-slate-300 transition-all text-left group' }}">
                        <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-gray-100 text-gray-500 flex items-center justify-center mb-1.5' : 'w-7 h-7 rounded-lg bg-slate-200 text-slate-700 flex items-center justify-center mb-1.5 group-hover:scale-105 transition-transform' }}">
                            <i data-lucide="sliders" class="w-3.5 h-3.5"></i>
                        </div>
                        <p class="{{ $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-xs font-bold text-slate-800' }}">Pengaturan</p>
                        <p class="{{ $hp ? 'text-[11px] text-gray-400' : 'text-[10px] text-slate-400' }}">Konfigurasi</p>
                    </a>
                </div>
            </div>

            <!-- Dokumen Populer Ringkas -->
            <div class="{{ $hp ? 'bg-white rounded-2xl border border-gray-200/90 p-4 sm:p-5 space-y-3' : 'bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs space-y-3' }}">
                <div class="flex items-center justify-between">
                    <h2 class="{{ $hp ? 'text-[11px] font-semibold text-hpanel-muted uppercase tracking-wide' : 'text-xs font-black text-slate-500 uppercase tracking-wider' }}">Dokumen Populer</h2>
                    <a href="{{ route('admin.unduhan') }}" wire:navigate class="{{ $hp ? 'text-[11.5px] font-medium text-hpanel-purple hover:underline' : 'text-[11px] font-bold text-blue-600 hover:underline' }}">Semua</a>
                </div>
                <div class="space-y-1.5">
                    @forelse($unduhanTerbaru as $u)
                    <div class="{{ $hp ? 'p-2.5 rounded-xl bg-gray-50 flex items-center justify-between text-[12.5px] border border-gray-100 hover:bg-hpanel-purpleLight/40 transition-colors' : 'p-2.5 rounded-xl bg-slate-50 flex items-center justify-between text-xs border border-slate-100 hover:bg-blue-50/40 transition-colors' }}">
                        <div class="flex items-center gap-2 min-w-0">
                            <i data-lucide="file-text" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400 shrink-0' : 'w-3.5 h-3.5 text-slate-400 shrink-0' }}"></i>
                            <span class="{{ $hp ? 'font-medium text-hpanel-text truncate max-w-[150px] sm:max-w-[170px]' : 'font-semibold text-slate-700 truncate max-w-[150px] sm:max-w-[170px]' }}">{{ $u->nama_dokumen }}</span>
                        </div>
                        <span class="{{ $hp ? 'font-semibold text-hpanel-purple bg-hpanel-purpleLight px-2 py-0.5 rounded-md text-[10px] shrink-0' : 'font-bold text-blue-700 bg-blue-100/70 px-2 py-0.5 rounded-md text-[10px] shrink-0' }}">{{ $u->jumlah_unduhan }}x</span>
                    </div>
                    @empty
                    <p class="{{ $hp ? 'text-[12.5px] text-gray-400 text-center py-2' : 'text-xs text-slate-400 text-center py-2' }}">Belum ada dokumen.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
