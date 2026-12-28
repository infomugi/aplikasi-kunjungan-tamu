@php
    $tutupMethod = $tutupMethod ?? 'tutupRiwayatAi';
    $tampilkanTautanArtikel = $tampilkanTautanArtikel ?? true;
@endphp

@if($tampilkanModalRiwayatAi)
    <x-ui.dialog
        wire:key="modal-riwayat-ai"
        title="Riwayat Tulis Ulang AI"
        subtitle="Rekaman permanen perubahan naskah per artikel."
        max-width="max-w-[680px]"
        on-close="{{ $tutupMethod }}"
        body-class="px-6 py-5"
    >
        <div class="space-y-4">
            <div class="p-3 rounded-xl bg-gray-50 border border-gray-200">
                <p class="text-[9.5px] font-black uppercase tracking-wider text-slate-400">Artikel</p>
                <p class="text-[13px] font-semibold text-hpanel-text leading-snug mt-0.5">{{ $riwayatJudul }}</p>
            </div>

            @if(empty($riwayatAi))
                <div class="py-10 text-center">
                    <div class="w-11 h-11 rounded-full bg-gray-50 border border-gray-200 text-slate-300 flex items-center justify-center mx-auto mb-3">
                        <i data-lucide="history" class="w-5 h-5"></i>
                    </div>
                    <p class="text-[12.5px] font-semibold text-hpanel-text">Belum ada riwayat tulis ulang AI</p>
                    <p class="text-[11.5px] text-hpanel-muted mt-1">Artikel ini belum pernah ditulis ulang melalui Bulk AI Writer maupun halaman edit.</p>
                </div>
            @else
                <p class="text-[11px] text-hpanel-muted flex items-center gap-1.5">
                    <i data-lucide="mouse-pointer-click" class="w-3 h-3"></i>
                    Klik entri untuk melihat detail sebelum &amp; sesudah perubahan.
                </p>

                <div class="space-y-2">
                    @foreach($riwayatAi as $riwayat)
                        <div
                            x-data="{ buka: {{ $loop->first ? 'true' : 'false' }} }"
                            wire:key="riwayat-ai-{{ $riwayat['id'] }}"
                            class="rounded-xl border border-gray-200 bg-white overflow-hidden"
                        >
                            <button
                                type="button"
                                @click="buka = !buka"
                                class="w-full text-left p-3 flex items-start gap-2.5 hover:bg-gray-50 transition-colors cursor-pointer"
                            >
                                <i data-lucide="{{ $riwayat['status'] === 'berhasil' ? 'check-circle-2' : 'x-circle' }}" class="w-3.5 h-3.5 shrink-0 mt-0.5 {{ $riwayat['status'] === 'berhasil' ? 'text-emerald-500' : 'text-rose-500' }}"></i>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12px] font-semibold text-hpanel-text line-clamp-1">{{ $riwayat['judul_baru'] }}</p>
                                    <p class="text-[11px] text-hpanel-muted leading-snug mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                                        <span>{{ $riwayat['waktu'] }}</span>
                                        <span class="text-slate-300">·</span>
                                        <span>{{ $riwayat['sumber'] }}</span>
                                        @if($riwayat['gaya_label'] !== '-')
                                            <span class="text-slate-300">·</span>
                                            <span>{{ $riwayat['gaya_label'] }}</span>
                                        @endif
                                        @if($riwayat['model'] !== '')
                                            <span class="text-slate-300">·</span>
                                            <span>{{ $riwayat['model'] }}</span>
                                        @endif
                                        @if($riwayat['durasi'] > 0)
                                            <span class="text-slate-300">·</span>
                                            <span>{{ $riwayat['durasi'] }} dtk</span>
                                        @endif
                                    </p>
                                </div>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    <span class="px-1.5 py-0.5 rounded-md border text-[9.5px] font-semibold {{ $riwayat['status'] === 'berhasil' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-600 border-rose-200' }}">{{ ucfirst($riwayat['status']) }}</span>
                                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="buka ? 'rotate-180' : ''"></i>
                                </span>
                            </button>

                            <div x-show="buka" x-cloak class="border-t border-gray-200 px-3 py-3 space-y-3 bg-slate-50/60">
                                @if($riwayat['banding'])
                                    <div>
                                        <p class="text-[9.5px] font-black uppercase tracking-wider text-slate-400 mb-1">Judul</p>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <div class="rounded-lg border border-rose-200 bg-white p-2">
                                                <p class="text-[9px] font-bold uppercase tracking-wider text-rose-500 mb-0.5">Sebelum</p>
                                                <p class="text-[11.5px] leading-snug text-slate-600">{!! $riwayat['banding']['judul']['lama'] !!}</p>
                                            </div>
                                            <div class="rounded-lg border border-emerald-200 bg-white p-2">
                                                <p class="text-[9px] font-bold uppercase tracking-wider text-emerald-600 mb-0.5">Sesudah</p>
                                                <p class="text-[11.5px] leading-snug text-slate-600">{!! $riwayat['banding']['judul']['baru'] !!}</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-[9.5px] font-black uppercase tracking-wider text-slate-400 mb-1">Isi Konten</p>
                                        <div class="space-y-2">
                                            <div class="rounded-lg border border-rose-200 bg-white p-2.5 max-h-40 overflow-y-auto">
                                                <p class="text-[9px] font-bold uppercase tracking-wider text-rose-500 mb-1">Sebelum</p>
                                                <div class="text-[11.5px] leading-relaxed text-slate-600">{!! $riwayat['banding']['isi']['lama'] !!}</div>
                                            </div>
                                            <div class="rounded-lg border border-emerald-200 bg-white p-2.5 max-h-40 overflow-y-auto">
                                                <p class="text-[9px] font-bold uppercase tracking-wider text-emerald-600 mb-1">Sesudah</p>
                                                <div class="text-[11.5px] leading-relaxed text-slate-600">{!! $riwayat['banding']['isi']['baru'] !!}</div>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <p class="text-[11px] text-hpanel-muted">
                                        Tidak ada detail perubahan tersimpan untuk entri ini{{ $riwayat['pesan'] !== '' ? ': ' . $riwayat['pesan'] : '.' }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="flex items-center justify-between gap-2.5 pt-1">
                @if($tampilkanTautanArtikel && $riwayatBeritaId)
                    <a
                        href="{{ route('admin.berita.edit', $riwayatBeritaId) }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[12.5px] transition-colors"
                    >
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        Buka artikel
                    </a>
                @else
                    <span></span>
                @endif
                <button
                    type="button"
                    wire:click="{{ $tutupMethod }}"
                    class="h-9 px-4 rounded-lg bg-hpanel-purple hover:hpanel-purpleHover text-white font-semibold text-[13px] transition-colors cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </x-ui.dialog>
@endif