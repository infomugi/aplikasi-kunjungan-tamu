@php
    $hp = \App\Support\TemaPanel::hostinger();
    $softBox = $hp ? 'rounded-lg border border-gray-200/90 bg-gray-50/60 p-2' : 'rounded-lg border border-slate-200/80 bg-slate-50/70 p-2';
    $divider = $hp ? 'border-gray-100' : 'border-slate-100';
    $label = $hp ? 'text-[10.5px] font-medium uppercase tracking-wide text-hpanel-muted' : 'text-[9.5px] font-black uppercase tracking-wider text-slate-400';
    $muted = $hp ? 'text-[11px] text-hpanel-muted' : 'text-[10.5px] font-medium text-slate-400';
    $input = $hp
        ? 'w-full h-8 px-2.5 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10'
        : 'w-full h-8 px-2.5 bg-white border border-slate-200 text-slate-800 rounded-lg text-[11.5px] font-medium placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]';
    $btnSecondary = $hp
        ? 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-white border border-gray-200/90 text-hpanel-purple text-[12px] font-semibold hover:bg-gray-50 transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none'
        : 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-white border border-slate-200 text-[#0049B8] text-[11px] font-bold hover:bg-slate-50 transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none';
    $btnPrimary = $hp
        ? 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-hpanel-purple text-white text-[12px] font-semibold hover:bg-hpanel-purpleHover transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none'
        : 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-[#0049B8] text-white text-[11px] font-bold hover:bg-[#003580] transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none';
    $chipNetral = $hp
        ? 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-medium bg-gray-100 text-gray-600'
        : 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9.5px] font-bold uppercase tracking-wider bg-slate-100 text-slate-500';
    $rupiah = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $waktuWib = fn ($w) => $w ? \Carbon\Carbon::parse($w)->timezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') . ' WIB' : '—';
@endphp

<div class="space-y-2.5" wire:key="mk-prospek-{{ $p?->id ?? 'kosong' }}">
    @if(! $p)
        <div class="{{ $softBox }}">
            <p class="{{ $label }} mb-1">Kontak marketing</p>
            <p class="text-[11px] {{ $muted }}">Percakapan ini belum tertaut ke kontak marketing. Data kontak tidak diubah dari panel ini.</p>
        </div>
    @else
        @if(session()->has('marketing_ok'))
            <div class="flex items-start gap-2 rounded-lg border border-emerald-200/80 bg-emerald-50 px-3 py-2 text-[11.5px] font-medium text-emerald-800">
                <i data-lucide="check-circle-2" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                <span class="min-w-0 break-words">{{ session('marketing_ok') }}</span>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-1.5">
            <p class="{{ $label }}">Prospek · {{ $p->kontak->nama ?? ($p->identitas['nama'] ?? 'Kontak') }}</p>
            <div class="flex flex-wrap items-center gap-1">
                <span class="{{ $chipNetral }}">{{ $tahapLabel }}</span>
                <span class="{{ $chipNetral }} {{ $aktif ? 'bg-emerald-50 text-emerald-700' : '' }}">{{ $aktif ? 'Aktif' : 'Selesai' }}</span>
                <span class="{{ $chipNetral }} {{ $p->ai_aktif ? 'bg-emerald-50 text-emerald-700' : '' }}">{{ $p->ai_aktif ? 'AI aktif' : 'Mode admin' }}</span>
            </div>
        </div>

        <div class="{{ $softBox }} space-y-1 text-[11px] {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">
            <p class="flex flex-wrap items-center justify-between gap-1"><span class="{{ $muted }}">Nomor</span><span class="font-mono">{{ $p->identitas['nomor_whatsapp'] ?? '—' }}</span></p>
            <p class="flex flex-wrap items-center justify-between gap-1"><span class="{{ $muted }}">Kampanye</span><span class="truncate font-semibold">{{ $p->kampanye->nama ?? '—' }}</span></p>
            <p class="flex flex-wrap items-center justify-between gap-1"><span class="{{ $muted }}">Balasan pertama</span><span>{{ $waktuWib($p->balasan_pertama_pada) }}</span></p>
            <p class="flex flex-wrap items-center justify-between gap-1"><span class="{{ $muted }}">Konteks hingga</span><span>{{ $waktuWib($p->konteks_sampai) }}{{ $bateraiAi !== null ? ' · sisa AI ' . $bateraiAi : '' }}</span></p>
            @if($p->perlu_admin && $p->alasan_admin)
                <p class="rounded-md border border-amber-200/80 bg-amber-50 px-2 py-1 text-[11px] font-medium text-amber-800">{{ $p->alasan_admin }}</p>
            @endif
        </div>

        @if($p->kesepakatan)
            <div class="{{ $softBox }} space-y-1">
                <p class="{{ $label }}">Kesepakatan</p>
                <p class="text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ $p->kesepakatan['nama_paket'] ?? '—' }} · {{ $rupiah($p->kesepakatan['harga_rupiah'] ?? 0) }}</p>
                <p class="{{ $muted }}">
                    {{ ($p->kesepakatan['menyimpang'] ?? false) ? 'Menyimpang dari harga paket: ' . ($p->kesepakatan['alasan'] ?? '—') : 'Sesuai harga paket' . ($hargaPaket ? ' (' . $hargaPaket . ')' : '') }}
                </p>
                <p class="{{ $muted }}">Dikonfirmasi {{ $waktuWib($p->kesepakatan['dikonfirmasi_pada'] ?? null) }}</p>
            </div>
        @endif

        @if($pengiriman->isNotEmpty())
            <div class="{{ $softBox }} space-y-1">
                <p class="{{ $label }}">Antrean &amp; riwayat kirim</p>
                @foreach($pengiriman as $kirim)
                    <p class="flex flex-wrap items-center justify-between gap-1 text-[11px]">
                        <span class="min-w-0 truncate {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ \Illuminate\Support\Str::headline((string) $kirim->jenis) }} · {{ $waktuWib($kirim->dijadwalkan_pada) }}</span>
                        <span class="flex shrink-0 items-center gap-1">
                            <span class="{{ $chipNetral }}">{{ $kirim->status }}</span>
                            @if($kirim->status === 'tidak_pasti')
                                <button type="button" wire:click="kirimUlang('{{ $kirim->id }}')" class="{{ $btnSecondary }} !h-7 !px-2" title="Kirim ulang manual">
                                    <i data-lucide="refresh-ccw" class="h-3.5 w-3.5"></i><span>Ulangi</span>
                                </button>
                            @endif
                        </span>
                    </p>
                    @if($kirim->kesalahan)<p class="{{ $muted }}">{{ $kirim->kesalahan }}</p>@endif
                @endforeach
            </div>
        @endif

        {{-- ================= ENAM KONTROL PROSPEK (D3) ================= --}}
        <div class="flex flex-wrap items-center gap-1.5">
            @if($p->ai_aktif)
                <button type="button" wire:click="ambilAlih" class="{{ $btnSecondary }}" title="Hentikan balasan AI dan serahkan ke admin">
                    <i data-lucide="hand" class="h-3.5 w-3.5"></i><span>Ambil alih</span>
                </button>
            @else
                <button type="button" wire:click="aktifkanAi" class="{{ $btnPrimary }}" title="Serahkan kembali ke balasan AI">
                    <i data-lucide="bot" class="h-3.5 w-3.5"></i><span>Aktifkan AI</span>
                </button>
            @endif
            <button type="button" wire:click="tandaiTertarik" @disabled(! $aktif) class="{{ $btnSecondary }}">
                <i data-lucide="star" class="h-3.5 w-3.5"></i><span>Tandai tertarik</span>
            </button>
            <button type="button" wire:click="bukaFormKesepakatan" @disabled(! $aktif) class="{{ $btnSecondary }}">
                <i data-lucide="file-signature" class="h-3.5 w-3.5"></i><span>Konfirmasi kesepakatan</span>
            </button>
            <button type="button" wire:click="tidakBerminat" @disabled(! $aktif) wire:confirm="Tandai kontak ini tidak berminat? Pengingat aktif dibatalkan." class="{{ $btnSecondary }}">
                <i data-lucide="thumbs-down" class="h-3.5 w-3.5"></i><span>Tidak berminat</span>
            </button>
            <button type="button" wire:click="$set('formBlokir', {{ $formBlokir ? 'false' : 'true' }})" @disabled($diblokir) class="{{ $btnSecondary }}">
                <i data-lucide="shield-off" class="h-3.5 w-3.5"></i><span>{{ $diblokir ? 'Sudah dihentikan' : 'Jangan hubungi' }}</span>
            </button>
        </div>

        @if($formBlokir && ! $diblokir)
            <div class="{{ $softBox }} space-y-1.5">
                <label for="mk-alasan-prospek" class="{{ $label }} block">Alasan (opsional, tercatat di audit)</label>
                <input type="text" id="mk-alasan-prospek" wire:model="alasan" class="{{ $input }}" placeholder="mis. menolak melalui telepon">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" wire:click="janganHubungi" wire:confirm="Hentikan semua penawaran ke kontak ini lintas kampanye?" class="{{ $btnPrimary }}">
                        <i data-lucide="shield-off" class="h-3.5 w-3.5"></i><span>Simpan penghentian</span>
                    </button>
                    <button type="button" wire:click="$set('formBlokir', false)" class="{{ $btnSecondary }}">Batal</button>
                </div>
            </div>
        @elseif($diblokir)
            <div class="{{ $softBox }} space-y-1.5">
                <p class="text-[11px] font-medium text-rose-700">Kontak berstatus jangan hubungi: {{ $kontak->alasan_penghentian ?: '—' }} · {{ $waktuWib($kontak->dihentikan_pada) }}</p>
                <div class="flex flex-wrap items-center gap-1.5">
                    <input type="text" wire:model="alasan" aria-label="Alasan pencabutan penghentian" class="{{ $input }} min-w-[180px] flex-1" placeholder="Alasan pencabutan (wajib)">
                    <button type="button" wire:click="bukaBlokir" class="{{ $btnSecondary }}">Cabut penghentian</button>
                </div>
            </div>
        @endif

        {{-- ============ BALASAN ADMIN — tujuan selalu kontak terdaftar ============ --}}
        <div class="border-t border-gray-200/80 pt-2.5">
            <button type="button" wire:click="$set('formBalasan', {{ $formBalasan ? 'false' : 'true' }})" class="{{ $btnSecondary }}">
                <i data-lucide="reply" class="h-3.5 w-3.5"></i><span>{{ $formBalasan ? 'Tutup balasan' : 'Balas sebagai admin' }}</span>
            </button>
            @if($formBalasan)
                <div class="{{ $softBox }} mt-2 space-y-1.5">
                    <p class="{{ $muted }}">
                        Tujuan: <span class="font-semibold">{{ $kontak->nama }}</span>
                        <span class="font-mono">{{ $p->identitas['nomor_whatsapp'] ?? $kontak->nomor_whatsapp }}</span>
                        — diambil dari daftar kontak, tidak dapat diubah di sini.
                    </p>
                    <label for="mk-balasan-admin" class="{{ $label }} block">Isi pesan (maks 4.000 karakter)</label>
                    <textarea id="mk-balasan-admin" wire:model="balasan" rows="3" class="{{ $input }}" placeholder="Tulis balasan singkat untuk kontak ini"></textarea>
                    @error('balasan')<p class="text-[11px] font-medium text-rose-700">{{ $message }}</p>@enderror
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" wire:click="kirimBalasan" wire:confirm="Kirim balasan admin ke kontak ini?" class="{{ $btnPrimary }}">
                            <i data-lucide="send" class="h-3.5 w-3.5"></i><span>Kirim balasan</span>
                        </button>
                        <button type="button" wire:click="$set('formBalasan', false)" class="{{ $btnSecondary }}">Batal</button>
                    </div>
                </div>
            @endif
        </div>

        {{-- ================= FORM KESEPAKATAN ================= --}}
        @if($formKesepakatan)
            <form wire:submit="simpanKesepakatan" class="{{ $softBox }} space-y-2">
                <p class="{{ $label }}">Konfirmasi kesepakatan</p>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <div>
                        <label for="mk-ksp-paket" class="{{ $label }} mb-1 block">Paket</label>
                        <select id="mk-ksp-paket" wire:model="paketId" class="{{ $input }}">
                            <option value="">Ikuti paket kampanye</option>
                            @foreach($pakets as $paket)
                                <option value="{{ $paket->id }}">{{ $paket->nama }} — {{ $paket->jenis === 'gratis' ? 'gratis' : $rupiah($paket->harga) }}</option>
                            @endforeach
                        </select>
                        @error('paketId')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="mk-ksp-harga" class="{{ $label }} mb-1 block">Harga disepakati (rupiah) *</label>
                        <input type="number" min="0" step="10000" id="mk-ksp-harga" wire:model="harga" class="{{ $input }} tabular-nums" placeholder="{{ (int) ($p->kampanye->paket->harga ?? 0) }}">
                        @error('harga')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                        @if($hargaPaket)<p class="{{ $muted }} mt-1">Harga paket resmi: {{ $hargaPaket }}</p>@endif
                    </div>
                </div>
                <label class="flex items-start gap-2">
                    <input type="checkbox" wire:model.live="menyimpang" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#0049B8] focus:ring-[#0049B8]/20">
                    <span class="{{ $muted }}">Harga menyimpang dari paket (diskon/kompromi) — wajib disertai alasan.</span>
                </label>
                @if($menyimpang)
                    <div>
                        <label for="mk-ksp-alasan" class="{{ $label }} mb-1 block">Alasan penyimpangan *</label>
                        <input type="text" id="mk-ksp-alasan" wire:model="alasanSesuai" class="{{ $input }}">
                        @error('alasanSesuai')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @endif
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="submit" class="{{ $btnPrimary }}" wire:loading.attr="disabled"><i data-lucide="save" class="h-3.5 w-3.5"></i><span>Simpan kesepakatan</span></button>
                    <button type="button" wire:click="$set('formKesepakatan', false)" class="{{ $btnSecondary }}">Batal</button>
                </div>
                @error('marketing')<p class="text-[11px] font-medium text-rose-700">{{ $message }}</p>@enderror
            </form>
        @endif

        {{-- ================= PUBLIKASI ================= --}}
        @if($aktif && $p->kesepakatan)
            <div class="{{ $softBox }} space-y-1.5">
                <p class="{{ $label }}">Publikasi</p>
                @if($p->berita_id)
                    <p class="text-[11.5px] {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">
                        Draf tersimpan · status {{ $p->berita->status_publikasi ?? 'draft' }}
                        @if(($p->berita->status_publikasi ?? '') === 'published' && $p->berita->slug)
                            · <a href="{{ \App\Support\TautanPublik::artikel($p->berita) }}" target="_blank" rel="noopener" class="font-bold text-[#0049B8] hover:underline">Lihat artikel</a>
                        @endif
                    </p>
                @else
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" wire:click="pratinjauDraf" wire:loading.attr="disabled" wire:target="pratinjauDraf" class="{{ $btnSecondary }}">
                            <i data-lucide="file-pen-line" class="h-3.5 w-3.5"></i><span>Buat pratinjau draf</span>
                        </button>
                        @if($draft)
                            <button type="button" wire:click="simpanDraf" wire:loading.attr="disabled" wire:confirm="Simpan sebagai draf berita untuk ditinjau redaksi?" class="{{ $btnPrimary }}">
                                <i data-lucide="save" class="h-3.5 w-3.5"></i><span>Simpan sebagai draf</span>
                            </button>
                        @endif
                    </div>
                    @if($draft)
                        <p class="text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ $draft['judul'] ?? '—' }}</p>
                        <p class="text-[11px] leading-relaxed {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($draft['ringkasan'] ?? '')), 200) }}</p>
                    @else
                        <p class="{{ $muted }}">Pratinjau memakai bahan 5W+1H yang terkumpul; draf masuk antrean redaksi dan tidak terbit otomatis.</p>
                    @endif
                @endif
                @error('marketing')<p class="text-[11px] font-medium text-rose-700">{{ $message }}</p>@enderror
            </div>
        @endif
    @endif
</div>
