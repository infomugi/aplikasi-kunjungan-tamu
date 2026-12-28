@php
    // ===== Compact flat surfaces: hairline borders, tight rows, no heavy shadows =====
    $setCard = $hp
        ? 'bg-white border border-gray-200/90 rounded-xl'
        : 'bg-white border border-slate-200/80 rounded-xl';
    $setHead = 'flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 border-b ' . $divider;
    $setIcon = 'w-6 h-6 rounded-md border flex items-center justify-center shrink-0 ' . ($hp
        ? 'bg-hpanel-purpleLight text-hpanel-purple border-hpanel-purple/20'
        : 'bg-blue-50 text-[#0049B8] border-blue-100');
    $setTitle = $hp ? 'text-[12.5px] font-semibold text-hpanel-text' : 'text-[12.5px] font-bold text-slate-900';
    $setLabel = $hp ? 'text-[10px] font-semibold uppercase tracking-wide text-hpanel-muted' : 'text-[9.5px] font-bold uppercase tracking-wider text-slate-400';
    $setHelp = $hp ? 'text-[10px] leading-relaxed text-hpanel-muted' : 'text-[10px] leading-relaxed text-slate-400';
    $setKicker = $hp ? 'text-[9.5px] font-semibold uppercase tracking-[0.12em] text-hpanel-muted' : 'text-[9px] font-bold uppercase tracking-[0.12em] text-slate-400';
    $setInput = $hp
        ? 'w-full h-8 px-2.5 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 transition-colors'
        : 'w-full h-8 px-2.5 bg-white border border-slate-200 text-slate-800 rounded-lg text-[12px] font-medium placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] transition-colors';
    $setTextarea = $hp
        ? 'w-full px-2.5 py-2 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] leading-relaxed placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 resize-y transition-colors'
        : 'w-full px-2.5 py-2 bg-white border border-slate-200 text-slate-800 rounded-lg text-[12px] leading-relaxed placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] resize-y transition-colors';
    $setSoft = $hp
        ? 'rounded-lg border border-gray-200/80 bg-gray-50/60'
        : 'rounded-lg border border-slate-200/80 bg-slate-50/70';
    $setBtnPrimary = $hp
        ? 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-hpanel-purple text-white text-[11.5px] font-semibold hover:bg-hpanel-purpleHover transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none'
        : 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-[#0049B8] text-white text-[11px] font-bold hover:bg-[#003580] transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none';
    $setBtnSecondary = $hp
        ? 'inline-flex items-center justify-center gap-1.5 h-8 px-2.5 rounded-lg bg-white border border-gray-200/90 text-hpanel-purple text-[11.5px] font-semibold hover:bg-gray-50 transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none'
        : 'inline-flex items-center justify-center gap-1.5 h-8 px-2.5 rounded-lg bg-white border border-slate-200 text-[#0049B8] text-[11px] font-bold hover:bg-slate-50 transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none';
    $setBtnIcon = $hp
        ? 'w-7 h-7 inline-flex shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-400 hover:text-hpanel-purple hover:border-hpanel-purple/40 hover:bg-gray-50 transition-colors cursor-pointer disabled:opacity-40 disabled:pointer-events-none'
        : 'w-7 h-7 inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 hover:text-[#0049B8] hover:border-[#0049B8]/30 hover:bg-slate-50 transition-colors cursor-pointer disabled:opacity-40 disabled:pointer-events-none';
    $setBtnIconDanger = $hp
        ? 'w-7 h-7 inline-flex shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-400 hover:text-hpanel-red hover:border-rose-200 hover:bg-rose-50/60 transition-colors cursor-pointer disabled:opacity-40 disabled:pointer-events-none'
        : 'w-7 h-7 inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50/60 transition-colors cursor-pointer disabled:opacity-40 disabled:pointer-events-none';

    $statusRingkas = [
        ['label' => 'WA', 'nilai' => $stateInfo['label'], 'tone' => $stateInfo['tone']],
        ['label' => 'Bot', 'nilai' => $wa_bot_aktif ? 'Aktif' : 'Nonaktif', 'tone' => $wa_bot_aktif ? 'emerald' : 'neutral'],
        ['label' => 'OpenRouter', 'nilai' => $openrouter_key_tersimpan ? 'Tersimpan' : 'Belum diisi', 'tone' => $openrouter_key_tersimpan ? 'emerald' : 'neutral'],
    ];
@endphp

<div class="space-y-3 pb-24 sm:pb-0">

    {{-- ================= HEADER KONFIGURASI + SAVE BAR (sticky atas, compact) ================= --}}
    @php
        // Sticky toolbar mengikuti shell tiap tema: Hostinger memakai scroll container
        // <main> (top-0), Basic memakai scroll dokumen dengan header mobile sticky ±64px.
        $setStickyBar = $hp
            ? 'top-0 bg-hpanel-bg -mx-4 sm:-mx-8 px-4 sm:px-8'
            : 'top-16 md:top-0 bg-[#FAFAFA] -mx-4 sm:-mx-6 lg:-mx-8 px-4 sm:px-6 lg:px-8';
    @endphp
    <div class="sticky z-20 border-b py-2 {{ $setStickyBar }} {{ $divider }}">
        <div class="flex items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2">
                <h2 class="shrink-0 text-[15px] font-semibold tracking-tight {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">Konfigurasi Bot</h2>
                <div class="hidden md:flex shrink-0 items-center gap-1">
                    @foreach($statusRingkas as $status)
                        <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[9.5px] font-semibold {{ $toneChip[$status['tone']] }}" title="{{ $status['label'] }}: {{ $status['nilai'] }}">
                            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
                            {{ $status['label'] }}
                            <span class="font-normal opacity-75">{{ $status['nilai'] }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <p class="hidden sm:block max-w-[240px] truncate text-[10.5px] {{ $hp ? 'text-hpanel-muted' : 'text-slate-500' }}">
                    @if($errors->any())
                        <span class="font-medium text-rose-600" title="{{ $errors->first() }}">{{ \Illuminate\Support\Str::limit($errors->first(), 80) }}</span>
                    @elseif(session()->has('bot_sukses'))
                        <span class="font-medium text-emerald-600" title="{{ session('bot_sukses') }}">{{ \Illuminate\Support\Str::limit(session('bot_sukses'), 80) }}</span>
                    @else
                        <span class="hidden lg:inline">Ubahan diterapkan setelah disimpan.</span>
                    @endif
                </p>
                <button type="button" wire:click="simpanPengaturan" wire:loading.attr="disabled" wire:target="simpanPengaturan" class="{{ $setBtnPrimary }} shrink-0" aria-label="Simpan pengaturan bot">
                    <i data-lucide="save" class="h-3.5 w-3.5" wire:loading.remove wire:target="simpanPengaturan"></i>
                    <i data-lucide="loader-2" class="h-3.5 w-3.5 animate-spin" wire:loading wire:target="simpanPengaturan"></i>
                    <span>Simpan</span>
                </button>
            </div>
        </div>
    </div>

    <p class="{{ $setHelp }} px-0.5">Koneksi WhatsApp, perilaku bot, dan model AI dalam satu tempat.</p>

    {{-- ================= KONEKSI WHATSAPP ================= --}}
    <section class="{{ $setCard }}">
        <div class="{{ $setHead }}">
            <div class="flex min-w-0 items-center gap-2">
                <div class="{{ $setIcon }}">
                    <i data-lucide="plug" class="h-3.5 w-3.5"></i>
                </div>
                <h3 class="{{ $setTitle }}">Koneksi WhatsApp</h3>
                <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[9.5px] font-semibold {{ $toneChip[$stateInfo['tone']] }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
                    {{ $stateInfo['label'] }}
                </span>
            </div>
            <div class="flex shrink-0 items-center gap-1.5">
                <button type="button" wire:click="cekKoneksiWa" wire:loading.attr="disabled" wire:target="cekKoneksiWa" class="{{ $setBtnSecondary }}" title="Cek koneksi instance Evolution">
                    <i data-lucide="refresh-cw" class="h-3.5 w-3.5" wire:loading.class="animate-spin" wire:target="cekKoneksiWa"></i>
                    <span>Cek Koneksi</span>
                </button>
                <button type="button" wire:click="sinkronkanWebhook" wire:loading.attr="disabled" wire:target="sinkronkanWebhook" class="{{ $setBtnSecondary }}" title="Kirim URL webhook ke Evolution API">
                    <i data-lucide="webhook" class="h-3.5 w-3.5" wire:loading.class="animate-spin" wire:target="sinkronkanWebhook"></i>
                    <span>Sinkronkan Webhook</span>
                </button>
            </div>
        </div>
        <div class="space-y-2.5 p-3.5">
            <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                <div class="{{ $setSoft }} min-w-0 px-2.5 py-1.5">
                    <p class="{{ $setKicker }}">Instance</p>
                    <p class="mt-0.5 truncate font-mono text-[11.5px] font-medium {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}" title="{{ $waInstance }}">{{ $waInstance }}</p>
                </div>
                <div class="{{ $setSoft }} min-w-0 px-2.5 py-1.5">
                    <p class="{{ $setKicker }}">Base URL</p>
                    <p class="mt-0.5 truncate font-mono text-[11.5px] font-medium {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}" title="{{ $waBaseUrl }}">{{ $waBaseUrl }}</p>
                </div>
                @if($wa_profil_nomor !== '')
                    <div class="{{ $setSoft }} min-w-0 px-2.5 py-1.5">
                        <p class="{{ $setKicker }}">Akun Bot</p>
                        <p class="mt-0.5 truncate text-[11.5px] font-medium {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">
                            {{ $wa_profil_nama !== '' ? $wa_profil_nama : 'Tanpa nama' }}
                            <span class="ml-1 font-mono text-[10px] {{ $hp ? 'text-gray-400' : 'text-slate-400' }}">+{{ $wa_profil_nomor }}</span>
                        </p>
                    </div>
                @endif
                <div class="{{ $setSoft }} min-w-0 px-2.5 py-1.5 {{ $wa_profil_nomor === '' ? 'sm:col-span-2' : '' }}">
                    <p class="{{ $setKicker }}">Webhook Portal</p>
                    <p class="mt-0.5 truncate font-mono text-[11px] font-medium {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}" title="{{ $waWebhookUrl }}">{{ $waWebhookUrl }}</p>
                </div>
            </div>

            <div>
                <label for="wa-webhook-url" class="{{ $setLabel }}">URL Webhook Publik</label>
                <input id="wa-webhook-url" type="url" wire:model="wa_webhook_url" maxlength="255" class="{{ $setInput }} mt-1 font-mono text-[11.5px]" placeholder="https://domain-anda.com/api/webhook/whatsapp" title="Dipanggil server Evolution — alamat localhost/.test tidak terjangkau dari luar; gunakan domain publik atau tunnel.">
                @error('wa_webhook_url') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror

                @php
                    $hostWebhook = strtolower((string) parse_url($waWebhookUrl, PHP_URL_HOST));
                    $hostEvolution = strtolower((string) parse_url($waBaseUrl, PHP_URL_HOST));
                    $webhookLokal = in_array($hostWebhook, ['localhost', '127.0.0.1', '::1'], true)
                        || str_ends_with($hostWebhook, '.test')
                        || str_ends_with($hostWebhook, '.local');
                    $evolutionLokal = in_array($hostEvolution, ['localhost', '127.0.0.1', '::1'], true)
                        || str_ends_with($hostEvolution, '.test')
                        || str_ends_with($hostEvolution, '.local');
                @endphp

                @if($webhookLokal && !$evolutionLokal)
                    <p class="mt-1 flex items-start gap-1.5 text-[10px] font-medium leading-relaxed text-amber-600">
                        <i data-lucide="alert-triangle" class="mt-px h-3 w-3 shrink-0"></i>
                        <span>Webhook masih lokal — perbarui URL publik lalu klik Sinkronkan Webhook.</span>
                    </p>
                @endif

                @if($wa_state_message !== '')
                    <p class="{{ $setHelp }} mt-1">{{ $wa_state_message }}</p>
                @endif
            </div>

            <p class="{{ $setHelp }} flex items-center gap-1.5 border-t pt-2 {{ $divider }}" title="Kredensial Evolution dikelola pada menu Pengaturan Situs">
                <i data-lucide="activity" class="h-3 w-3 shrink-0 {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}"></i>
                @if(is_array($waWebhookTerakhir))
                    Webhook terakhir: <span class="font-mono">{{ $waWebhookTerakhir['event'] ?? 'unknown' }}</span>
                    • {{ $waktuLengkap($waWebhookTerakhir['waktu'] ?? null) }}
                    @if(isset($waWebhookTerakhir['durasi_detik']))
                        • {{ $waWebhookTerakhir['durasi_detik'] }} dtk
                    @endif
                    @if(($waWebhookTerakhir['status'] ?? '') === 'gagal')
                        • <span class="font-semibold text-rose-600">gagal</span>
                    @endif
                @else
                    Belum ada event webhook diterima sejak diagnostik aktif.
                @endif
            </p>
        </div>
    </section>

    {{-- ================= PERILAKU BOT ================= --}}
    <section class="{{ $setCard }}">
        <div class="{{ $setHead }}">
            <div class="flex min-w-0 items-center gap-2">
                <div class="{{ $setIcon }}">
                    <i data-lucide="bot" class="h-3.5 w-3.5"></i>
                </div>
                <h3 class="{{ $setTitle }}">Bot &amp; Perilaku</h3>
                <span class="rounded-md border px-1.5 py-0.5 text-[9.5px] font-semibold {{ $hp ? 'border-gray-200 bg-white text-hpanel-muted' : 'border-slate-200 bg-white text-slate-500' }}" title="Setiap keyword mengarah ke bot berbeda dengan prompt dan model sendiri.">
                    {{ $daftarBot->count() }} bot
                </span>
            </div>
            <label class="flex shrink-0 cursor-pointer items-center gap-1.5" title="Bot yang terpilih hanya menjawab bila aktif; nonaktif = keyword diabaikan.">
                <span class="text-[10px] font-semibold {{ $hp ? 'text-hpanel-muted' : 'text-slate-500' }}">Bot ini</span>
                <button
                    type="button"
                    role="switch"
                    aria-checked="{{ $wa_bot_aktif_bot ? 'true' : 'false' }}"
                    wire:click="$toggle('wa_bot_aktif_bot')"
                    class="relative inline-flex h-[18px] w-8 shrink-0 cursor-pointer items-center rounded-full transition-colors {{ $wa_bot_aktif_bot ? ($hp ? 'bg-hpanel-green' : 'bg-emerald-500') : ($hp ? 'bg-gray-200' : 'bg-slate-300') }}"
                    aria-label="Aktifkan atau nonaktifkan bot ini"
                >
                    <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow-sm transition-transform {{ $wa_bot_aktif_bot ? 'translate-x-[14px]' : 'translate-x-[2px]' }}"></span>
                </button>
            </label>
        </div>
        <div class="space-y-2.5 p-3.5">
            {{-- Selector bot: dropdown di mobile, segmented pills di layar lebih lebar --}}
            <div class="flex items-center gap-1.5">
                <div class="min-w-0 flex-1 sm:hidden">
                    <label for="bot-terpilih-mobile" class="sr-only">Pilih bot untuk disunting</label>
                    <select
                        id="bot-terpilih-mobile"
                        wire:change="pilihBot($event.target.value)"
                        class="h-8 w-full cursor-pointer rounded-lg border bg-white px-2 text-[11.5px] font-semibold focus:outline-none focus:ring-2 {{ $hp ? 'border-gray-200 text-hpanel-text focus:border-hpanel-purple focus:ring-hpanel-purple/10' : 'border-slate-200 text-slate-700 focus:border-[#0049B8] focus:ring-[#0049B8]/20' }}"
                    >
                        @foreach($daftarBot as $botItem)
                            <option value="{{ $botItem->id }}" @selected($botTerpilih === $botItem->id)>
                                {{ $botItem->nama }} · {{ $botItem->kata_pemicu }}{{ $botItem->aktif ? '' : ' (nonaktif)' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="hidden sm:flex min-w-0 flex-1 gap-1 overflow-x-auto scrollbar-none" role="group" aria-label="Pilih bot untuk disunting">
                    @foreach($daftarBot as $botItem)
                        @php
                            $aktifPilih = $botTerpilih === $botItem->id;
                            $itemBerita = $botItem->adalahBerita();
                            $itemSiaran = $botItem->adalahSiaran();
                        @endphp
                        <button
                            type="button"
                            wire:click="pilihBot('{{ $botItem->id }}')"
                            aria-pressed="{{ $aktifPilih ? 'true' : 'false' }}"
                            title="{{ $botItem->nama }} · pemicu {{ $botItem->kata_pemicu }} · {{ $itemSiaran ? 'siaran pers' : ($itemBerita ? 'berita 5W+1H' : 'laporan') }} · {{ $botItem->aktif ? 'aktif' : 'nonaktif' }}"
                            class="shrink-0 inline-flex h-8 items-center gap-1.5 rounded-lg border px-2 text-left transition-colors cursor-pointer {{ $aktifPilih
                                ? ($hp ? 'border-hpanel-purple/40 bg-hpanel-purpleLight text-hpanel-purple' : 'border-[#0049B8]/40 bg-blue-50 text-[#0049B8]')
                                : ($hp ? 'border-gray-200 bg-white text-hpanel-text hover:bg-gray-50' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50') }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $botItem->aktif ? 'bg-emerald-500' : 'bg-gray-300' }}"></span>
                            <span class="max-w-[120px] truncate text-[11.5px] font-semibold">{{ $botItem->nama }}</span>
                            <span class="font-mono text-[9.5px] opacity-70">{{ $botItem->kata_pemicu }}</span>
                            <span class="rounded border px-1 py-px text-[8.5px] font-bold uppercase tracking-wide {{ $itemSiaran
                                ? ($hp ? 'border-sky-200/70 bg-sky-50 text-sky-600' : 'border-sky-200 bg-sky-50 text-sky-600')
                                : ($itemBerita
                                    ? ($hp ? 'border-amber-200/70 bg-amber-50 text-amber-600' : 'border-amber-200 bg-amber-50 text-amber-600')
                                    : ($hp ? 'border-gray-200 bg-gray-50 text-gray-500' : 'border-slate-200 bg-slate-50 text-slate-500')) }}">{{ $itemSiaran ? 'siaran' : ($itemBerita ? 'berita' : 'laporan') }}</span>
                        </button>
                    @endforeach
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <button type="button" wire:click="tambahBot('laporan')" class="{{ $setBtnIcon }}" title="Tambah bot laporan baru" aria-label="Tambah bot laporan">
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                    </button>
                    <button type="button" wire:click="tambahBot('berita')" class="{{ $setBtnIcon }}" title="Tambah bot berita (5W+1H) baru" aria-label="Tambah bot berita">
                        <i data-lucide="newspaper" class="h-3.5 w-3.5"></i>
                    </button>
                    <button type="button" wire:click="tambahBot('siaran')" class="{{ $setBtnIcon }}" title="Tambah bot siaran pers baru" aria-label="Tambah bot siaran pers">
                        <i data-lucide="megaphone" class="h-3.5 w-3.5"></i>
                    </button>
                    @if($daftarBot->count() > 1)
                        <button
                            type="button"
                            wire:click="hapusBot"
                            wire:confirm="Hapus bot ini? Bot yang sudah memiliki percakapan tidak dapat dihapus."
                            class="{{ $setBtnIconDanger }}"
                            title="Hapus bot terpilih"
                            aria-label="Hapus bot terpilih"
                        >
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                        </button>
                    @endif
                </div>
            </div>

            @php
                $isBerita = $wa_bot_tipe === \App\Models\Content\WhatsappBot::TIPE_BERITA;
                $isSiaran = $wa_bot_tipe === \App\Models\Content\WhatsappBot::TIPE_SIARAN;
            @endphp

            <div class="grid grid-cols-1 gap-x-3 gap-y-2.5 sm:grid-cols-2">
                <div class="min-w-0">
                    <label for="bot-nama" class="{{ $setLabel }}">Nama Bot</label>
                    <input id="bot-nama" type="text" wire:model="wa_bot_nama" maxlength="100" class="{{ $setInput }} mt-1" placeholder="Bot Lapor Warga">
                    @error('wa_bot_nama') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="bot-pemicu" class="{{ $setLabel }}">Kata Pemicu <span class="normal-case font-normal opacity-70">— awal pesan, unik antar bot</span></label>
                    <input id="bot-pemicu" type="text" wire:model="wa_bot_pemicu" maxlength="30" class="{{ $setInput }} mt-1 font-mono" placeholder="lapor" title="Pesan yang diawali kata ini dirutekan ke bot ini. Wajib unik antar bot.">
                    @error('wa_bot_pemicu') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="bot-riwayat" class="{{ $setLabel }}">Maks Riwayat <span class="normal-case font-normal opacity-70">(4–40)</span></label>
                    <input id="bot-riwayat" type="number" min="4" max="40" wire:model="wa_bot_maks_riwayat" class="{{ $setInput }} mt-1" placeholder="16">
                    @error('wa_bot_maks_riwayat') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="bot-timeout" class="{{ $setLabel }}">Timeout (jam) <span class="normal-case font-normal opacity-70">(1–168)</span></label>
                    <input id="bot-timeout" type="number" min="1" max="168" wire:model="wa_bot_timeout_jam" class="{{ $setInput }} mt-1" placeholder="24">
                    @error('wa_bot_timeout_jam') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                @unless($isSiaran)
                <div class="min-w-0">
                    <label for="bot-model-chat" class="{{ $setLabel }}">Model Chat <span class="normal-case font-normal opacity-70">— kosong = default global</span></label>
                    <input id="bot-model-chat" type="text" list="daftar-model-openrouter" wire:model="wa_bot_model_chat" class="{{ $setInput }} mt-1 font-mono" placeholder="{{ $openrouter_model_chat }}" title="Kosong = default global: {{ $openrouter_model_chat }}">
                    @error('wa_bot_model_chat') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="bot-model-resume" class="{{ $setLabel }}">Model Resume <span class="normal-case font-normal opacity-70">— kosong = default global</span></label>
                    <input id="bot-model-resume" type="text" list="daftar-model-openrouter" wire:model="wa_bot_model_resume" class="{{ $setInput }} mt-1 font-mono" placeholder="{{ $openrouter_model_resume }}" title="Kosong = default global: {{ $openrouter_model_resume }}">
                    @error('wa_bot_model_resume') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                @endunless
            </div>

            <div x-data="{ n: {{ \Illuminate\Support\Str::length($wa_bot_sapaan) }} }">
                <div class="flex items-center justify-between gap-2">
                    <label for="bot-sapaan" class="{{ $setLabel }}">Sapaan Awal</label>
                    <span class="text-[9.5px] tabular-nums {{ $hp ? 'text-gray-400' : 'text-slate-400' }}" x-text="n + '/2000'" title="Dikirim saat kontak memulai percakapan baru dengan bot ini.">{{ \Illuminate\Support\Str::length($wa_bot_sapaan) }}/2000</span>
                </div>
                <textarea id="bot-sapaan" rows="3" wire:model="wa_bot_sapaan" maxlength="2000" class="{{ $setTextarea }} mt-1" placeholder="Halo, saya asisten Laporan Warga..." @input="n = [...$event.target.value].length">{{ $wa_bot_sapaan }}</textarea>
                <p class="mt-1 text-[10px] {{ $hp ? 'text-gray-400' : 'text-slate-400' }}">Gunakan <code class="font-mono">{nama_situs}</code> untuk menampilkan nama website dari pengaturan.</p>
                @error('wa_bot_sapaan') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div x-data="{ n: {{ \Illuminate\Support\Str::length($wa_bot_system_prompt) }} }">
                <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                    <label for="bot-prompt" class="{{ $setLabel }}">System Prompt <span class="normal-case font-normal opacity-70">({{ $isSiaran ? 'dokumentasi alur — tidak dipakai AI' : ($isBerita ? 'wawancara 5W+1H' : 'minimal 80 karakter') }})</span></label>
                    <div class="flex items-center gap-1.5">
                        @unless($isSiaran)
                        <span class="hidden sm:inline-flex flex-wrap items-center gap-1">
                            @foreach($isBerita
                                ? ['nama', 'judul', 'apa', 'siapa', 'kapan', 'di_mana', 'mengapa', 'bagaimana']
                                : ['nama', 'kategori', 'judul', 'lokasi', 'tanggal_kejadian', 'kronologi'] as $fieldLaporan)
                                <code class="rounded border px-1 py-px text-[8.5px] font-mono {{ $hp ? 'border-gray-200 bg-gray-50 text-gray-500' : 'border-slate-200 bg-slate-50 text-slate-500' }}" title="Variabel tersedia untuk prompt">{{ $fieldLaporan }}</code>
                            @endforeach
                        </span>
                        @endunless
                        <span class="text-[9.5px] tabular-nums {{ $hp ? 'text-gray-400' : 'text-slate-400' }}" x-text="n + '/20000'">{{ \Illuminate\Support\Str::length($wa_bot_system_prompt) }}/20000</span>
                    </div>
                </div>
                <textarea
                    id="bot-prompt"
                    rows="6"
                    wire:model="wa_bot_system_prompt"
                    class="{{ $setTextarea }} mt-1 font-mono text-[11.5px]"
                    placeholder="{{ $isSiaran
                        ? 'Dokumentasi SOP alur siaran pers (tidak dibaca AI) — ubah sapaan untuk mengubah instruksi ke kontak.'
                        : ($isBerita
                            ? 'Peran bot berita, gaya bahasa, aturan wawancara 5W+1H...'
                            : 'Peran bot laporan, gaya bahasa, aturan wawancara...') }}"
                    @input="n = [...$event.target.value].length"
                    title="Tulis aturan percakapan dan gaya bahasa — instruksi format JSON ditambahkan sistem otomatis."
                >{{ $wa_bot_system_prompt }}</textarea>
                @if(!$isBerita && !$isSiaran && $kategoriList !== [])
                    <p class="{{ $setHelp }} mt-1">Kategori tersedia: {{ implode(', ', $kategoriList) }}.</p>
                @endif
                @error('wa_bot_system_prompt') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    {{-- ================= MODEL AI ================= --}}
    <section class="{{ $setCard }}">
        <div class="{{ $setHead }}">
            <div class="flex min-w-0 items-center gap-2">
                <div class="{{ $setIcon }}">
                    <i data-lucide="sparkles" class="h-3.5 w-3.5"></i>
                </div>
                <h3 class="{{ $setTitle }}">Model AI</h3>
                <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[9.5px] font-semibold {{ $openrouter_key_tersimpan ? ($hp ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : 'bg-emerald-50 text-emerald-700 border-emerald-200/80') : ($hp ? 'bg-gray-100 text-gray-600 border-gray-200' : 'bg-slate-100 text-slate-600 border-slate-200') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $openrouter_key_tersimpan ? 'bg-emerald-500' : 'bg-gray-300' }}"></span>
                    {{ $openrouter_key_tersimpan ? 'API key tersimpan' : 'API key belum diisi' }}
                </span>
            </div>
        </div>
        <div class="space-y-2.5 p-3.5">
            <div class="grid grid-cols-1 gap-x-3 gap-y-2.5 sm:grid-cols-2">
                <div class="min-w-0 sm:col-span-2">
                    <label for="openrouter-key" class="{{ $setLabel }}">API Key OpenRouter</label>
                    <input
                        id="openrouter-key"
                        type="password"
                        wire:model="openrouter_api_key"
                        autocomplete="new-password"
                        class="{{ $setInput }} mt-1 font-mono"
                        placeholder="{{ $openrouter_key_tersimpan ? 'Tersimpan — kosongkan untuk mempertahankan' : 'Masukkan API key OpenRouter' }}"
                    >
                    @error('openrouter_api_key') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="openrouter-model-chat" class="{{ $setLabel }}">Default Model Chat</label>
                    <input id="openrouter-model-chat" type="text" list="daftar-model-openrouter" wire:model="openrouter_model_chat" class="{{ $setInput }} mt-1 font-mono" placeholder="{{ \App\Services\OpenRouterService::MODEL_CHAT_BAWAAN }}" title="Fallback untuk bot yang kolom Model Chat-nya dikosongkan.">
                    @error('openrouter_model_chat') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="openrouter-model-resume" class="{{ $setLabel }}">Default Model Resume</label>
                    <input id="openrouter-model-resume" type="text" list="daftar-model-openrouter" wire:model="openrouter_model_resume" class="{{ $setInput }} mt-1 font-mono" placeholder="{{ \App\Services\OpenRouterService::MODEL_RESUME_BAWAAN }}" title="Fallback untuk bot yang kolom Model Resume-nya dikosongkan.">
                    @error('openrouter_model_resume') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="openrouter-temp" class="{{ $setLabel }}">Temperature <span class="normal-case font-normal opacity-70">(0–1.5)</span></label>
                    <input id="openrouter-temp" type="number" step="0.1" min="0" max="1.5" wire:model="openrouter_temperature" class="{{ $setInput }} mt-1" placeholder="0.4" title="0 = konsisten, 1 = lebih kreatif.">
                    @error('openrouter_temperature') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="openrouter-tokens-chat" class="{{ $setLabel }}">Max Tokens Chat <span class="normal-case font-normal opacity-70">(3200–8000)</span></label>
                    <input id="openrouter-tokens-chat" type="number" min="3200" max="8000" wire:model="openrouter_max_tokens_chat" class="{{ $setInput }} mt-1" placeholder="3200" title="Untuk balasan chat dan ekstraksi data JSON. Minimal 3200 agar JSON tidak terpotong oleh token penalaran model.">
                    @error('openrouter_max_tokens_chat') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="openrouter-tokens-resume" class="{{ $setLabel }}">Max Tokens Resume <span class="normal-case font-normal opacity-70">(4000–8000)</span></label>
                    <input id="openrouter-tokens-resume" type="number" min="4000" max="8000" wire:model="openrouter_max_tokens_resume" class="{{ $setInput }} mt-1" placeholder="4000" title="Untuk resume laporan dan naskah berita. Minimal 4000 agar naskah berita tidak terpotong oleh token penalaran model.">
                    @error('openrouter_max_tokens_resume') <p class="mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <datalist id="daftar-model-openrouter">
                <option value="{{ \App\Services\OpenRouterService::MODEL_CHAT_BAWAAN }}">DeepSeek Flash</option>
                <option value="~deepseek/deepseek-flash-latest">DeepSeek Flash Latest</option>
                <option value="deepseek/deepseek-v4-flash">DeepSeek V4 Flash</option>
                <option value="deepseek/deepseek-v3.2">DeepSeek V3.2</option>
                <option value="{{ \App\Services\OpenRouterService::MODEL_RESUME_BAWAAN }}">OpenAI GPT-4o mini</option>
                <option value="openai/gpt-4o">OpenAI GPT-4o</option>
                <option value="google/gemini-2.5-flash">Google Gemini 2.5 Flash</option>
                <option value="anthropic/claude-haiku-4.5">Anthropic Claude Haiku 4.5</option>
            </datalist>

            @if($uji_openrouter_message !== '')
                <div class="flex items-start gap-2 rounded-lg border px-2.5 py-2 {{ $uji_openrouter_status === 'success' ? ($hp ? 'border-emerald-200/70 bg-emerald-50 text-emerald-800' : 'border-emerald-200/80 bg-emerald-50 text-emerald-800') : ($hp ? 'border-rose-200/70 bg-rose-50 text-rose-800' : 'border-rose-200/80 bg-rose-50 text-rose-800') }}">
                    <i data-lucide="{{ $uji_openrouter_status === 'success' ? 'check-circle-2' : 'alert-triangle' }}" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                    <p class="text-[11px] leading-relaxed break-words whitespace-pre-line">{{ $uji_openrouter_message }}</p>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-2.5 {{ $divider }}">
                <p class="{{ $setHelp }} min-w-0" title="Menguji model chat dan resume efektif bot yang sedang disunting, termasuk fallback global.">Uji model chat + resume efektif bot terpilih (termasuk fallback global).</p>
                <button type="button" wire:click="ujiOpenRouter" wire:loading.attr="disabled" wire:target="ujiOpenRouter" class="{{ $setBtnSecondary }} shrink-0">
                    <i data-lucide="zap" class="h-3.5 w-3.5" wire:loading.remove wire:target="ujiOpenRouter"></i>
                    <i data-lucide="loader-2" class="h-3.5 w-3.5 animate-spin" wire:loading wire:target="ujiOpenRouter"></i>
                    <span>Uji Model Bot</span>
                </button>
            </div>
        </div>
    </section>

</div>
