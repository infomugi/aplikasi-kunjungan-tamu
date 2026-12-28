@php
    $hp = \App\Support\TemaPanel::hostinger();

    $card = $hp
        ? 'bg-white rounded-2xl border border-gray-200/90 shadow-[0_1px_3px_rgba(0,0,0,0.02)]'
        : 'bg-white rounded-3xl border border-slate-200/80 shadow-xs';
    $inner = $hp
        ? 'rounded-xl border border-gray-200/90 bg-[#FAFBFD]'
        : 'rounded-2xl border border-slate-200/80 bg-slate-50/60';
    $muted = $hp ? 'text-hpanel-muted' : 'text-slate-500';
    $heading = $hp ? 'text-hpanel-text' : 'text-slate-900';
    $divider = $hp ? 'border-gray-100' : 'border-slate-100';
    $code = $hp
        ? 'font-mono text-[11px] text-hpanel-text bg-gray-100/90 border border-gray-200/80 rounded-md px-1.5 py-0.5'
        : 'font-mono text-[11px] text-slate-800 bg-slate-100/90 border border-slate-200/80 rounded-md px-1.5 py-0.5';
    $pre = $hp
        ? 'bg-[#FAFBFD] text-hpanel-text border border-gray-200/90 rounded-xl p-3.5 overflow-x-auto text-[11.5px] leading-relaxed whitespace-pre font-mono'
        : 'bg-slate-50 text-slate-800 border border-slate-200/80 rounded-xl p-3.5 overflow-x-auto text-[11.5px] leading-relaxed whitespace-pre font-mono';
    $method = 'inline-flex items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/80 px-2.5 py-0.5 text-[10px] font-black tracking-widest';
    $tableHead = $hp ? 'bg-gray-50/90' : 'bg-slate-50';
    $rowBorder = $hp ? 'border-gray-100' : 'border-slate-100';

    $input = $hp
        ? 'h-9 w-full rounded-lg border border-gray-200/90 bg-white px-3 text-[12px] text-hpanel-text placeholder:text-gray-400 outline-none transition focus:border-hpanel-purple/40 focus:ring-2 focus:ring-hpanel-purple/10'
        : 'h-9 w-full rounded-xl border border-slate-200/90 bg-white px-3 text-[12px] text-slate-800 placeholder:text-slate-400 outline-none transition focus:border-[#0049B8]/40 focus:ring-2 focus:ring-[#0049B8]/10';
    $iconButton = $hp
        ? 'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-gray-200/90 bg-white text-hpanel-muted transition hover:bg-gray-50 hover:text-hpanel-text'
        : 'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200/90 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-800';
    $primaryButton = $hp
        ? 'inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-hpanel-purple px-4 text-[12px] font-bold text-white shadow-sm transition hover:bg-hpanel-purpleHover disabled:cursor-wait disabled:opacity-70'
        : 'inline-flex h-9 items-center justify-center gap-1.5 rounded-xl bg-[#0049B8] px-4 text-[12px] font-extrabold uppercase tracking-wide text-white shadow-sm transition hover:bg-[#003580] disabled:cursor-wait disabled:opacity-70';
    $topTabActive = $hp ? 'bg-white text-hpanel-text shadow-sm' : 'bg-white text-slate-900 shadow-sm';
    $topTabIdle = $hp ? 'text-hpanel-muted hover:text-hpanel-text' : 'text-slate-500 hover:text-slate-800';
    $railActive = $hp
        ? 'border-hpanel-purple/20 bg-hpanel-purple/10'
        : 'border-[#0049B8]/20 bg-[#0049B8]/10';
    $railIdle = $hp ? 'border-transparent hover:bg-gray-50' : 'border-transparent hover:bg-slate-50';
    $requestTabActive = $hp ? 'bg-hpanel-purple text-white' : 'bg-slate-900 text-white';
    $requestTabIdle = $hp ? 'text-hpanel-muted hover:bg-gray-100' : 'text-slate-500 hover:bg-slate-100';
@endphp

<div class="space-y-5" x-data="apiExplorer(@js($config))" x-cloak
    @keydown.window="if (tab === 'console' && (event.ctrlKey || event.metaKey) && event.key === 'Enter') { event.preventDefault(); kirim(); }">

    <span class="sr-only" aria-live="polite" x-text="copied ? 'Teks berhasil disalin ke papan klip.' : ''"></span>

    <x-form.header
        title="API Explorer"
        subtitle="Uji endpoint berita dan RSS langsung dari CMS. Atur parameter, kirim permintaan, periksa respons, lalu salin cURL ke Postman atau terminal."
        badge="API v1 & RSS 2.0 • GET Publik"
        icon="code-2"
    >
        <x-slot:actions>
            <button
                type="button"
                @click="salin('base-url', baseUrl)"
                class="{{ $hp ? 'inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-gray-50 border border-gray-200/90 text-hpanel-text font-semibold text-[13px] transition-colors cursor-pointer' : 'inline-flex items-center justify-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-white hover:bg-slate-100 border border-slate-200/90 text-slate-700 font-bold text-xs uppercase tracking-wider transition-all cursor-pointer' }}"
            >
                <i data-lucide="link" class="w-3.5 h-3.5"></i>
                <span x-text="copied === 'base-url' ? 'Tersalin' : 'Salin Base URL'">Salin Base URL</span>
            </button>

            <a href="{{ $feedUrl }}" target="_blank" rel="noopener noreferrer"
                class="{{ $hp ? 'inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-colors cursor-pointer' : 'inline-flex items-center justify-center gap-2 px-4 sm:px-5 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 hover:shadow-lg transition-all cursor-pointer active:scale-95' }}">
                <i data-lucide="rss" class="w-4 h-4"></i>
                <span>Buka Feed</span>
            </a>
        </x-slot:actions>
    </x-form.header>

    <!-- TAB HALAMAN -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl border p-1 {{ $hp ? 'border-gray-200/90 bg-gray-100/70' : 'border-slate-200/80 bg-slate-100/70' }}" role="tablist" aria-label="Mode halaman API">
            <button type="button" role="tab" :aria-selected="tab === 'console'" @click="tab = 'console'"
                :class="tab === 'console' ? '{{ $topTabActive }}' : '{{ $topTabIdle }}'"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[11.5px] font-bold transition">
                <i data-lucide="play-circle" class="w-3.5 h-3.5"></i>
                Konsol Uji
            </button>
            <button type="button" role="tab" :aria-selected="tab === 'panduan'" @click="tab = 'panduan'"
                :class="tab === 'panduan' ? '{{ $topTabActive }}' : '{{ $topTabIdle }}'"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[11.5px] font-bold transition">
                <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                Panduan
            </button>
        </div>

        <div class="flex items-center gap-2 text-[10.5px] font-semibold {{ $muted }}">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            <span x-text="endpoints.length + ' endpoint publik'"></span>
            <span class="opacity-40">•</span>
            <span>Tanpa autentikasi</span>
        </div>
    </div>

    <!-- KONSOL -->
    <div x-show="tab === 'console'" class="grid grid-cols-1 gap-4 xl:grid-cols-[250px_minmax(0,1fr)]">

        <!-- KOLEKSI -->
        <aside class="{{ $card }} h-fit p-2.5 xl:sticky xl:top-4">
            <div class="flex items-center justify-between px-2 pb-2 pt-1">
                <p class="text-[10px] font-black uppercase tracking-[0.16em] {{ $heading }}">Koleksi</p>
                <span class="rounded-full px-1.5 py-0.5 text-[9.5px] font-black {{ $hp ? 'bg-gray-100 text-hpanel-muted' : 'bg-slate-100 text-slate-500' }}" x-text="endpoints.length"></span>
            </div>

            <template x-for="group in groups" :key="group.name">
                <div>
                    <p class="px-2 pb-1 pt-2.5 text-[9.5px] font-black uppercase tracking-[0.16em] {{ $muted }}" x-text="group.name"></p>
                    <template x-for="ep in group.items" :key="ep.id">
                        <button type="button" @click="pilih(ep.id)"
                            :class="activeId === ep.id ? '{{ $railActive }}' : '{{ $railIdle }}'"
                            class="mb-1 flex w-full items-center gap-2 rounded-lg border px-2 py-2 text-left transition">
                            <span class="{{ $method }} shrink-0" x-text="ep.method"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[11.5px] font-bold {{ $heading }}" x-text="ep.name"></span>
                                <span class="block truncate font-mono text-[9.5px] {{ $muted }}" x-text="ep.path"></span>
                            </span>
                        </button>
                    </template>
                </div>
            </template>

            <div class="mt-1 border-t px-2 pt-2.5 {{ $divider }}">
                <p class="text-[9.5px] font-black uppercase tracking-[0.16em] {{ $muted }}">Base URL</p>
                <button type="button" @click="salin('base-url', baseUrl)"
                    class="mt-1 flex w-full items-center gap-1.5 rounded-md px-1 py-1 text-left transition {{ $hp ? 'hover:bg-gray-50' : 'hover:bg-slate-50' }}">
                    <span class="min-w-0 flex-1 truncate font-mono text-[9.5px] {{ $muted }}" x-text="baseUrl"></span>
                    <i data-lucide="copy" class="h-3 w-3 shrink-0 {{ $muted }}"></i>
                </button>
            </div>
        </aside>

        <!-- WORKSPACE -->
        <section class="min-w-0 space-y-3">

            <!-- REQUEST BAR -->
            <div class="{{ $card }} overflow-hidden">
                <div class="border-b p-3 sm:p-4 {{ $divider }}">
                    <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap">
                        <span class="{{ $method }} h-9 shrink-0 px-3" x-text="endpoint.method"></span>

                        <div class="min-w-0 flex-1">
                            <input type="text" :value="requestUrl" readonly aria-label="URL permintaan"
                                class="{{ $hp ? 'h-9 w-full rounded-lg border border-gray-200/90 bg-[#FAFBFD] px-3 font-mono text-[11px] text-hpanel-text outline-none' : 'h-9 w-full rounded-xl border border-slate-200/90 bg-slate-50 px-3 font-mono text-[11px] text-slate-700 outline-none' }}">
                        </div>

                        <button type="button" @click="salin('request-url', requestUrl)" title="Salin URL" aria-label="Salin URL permintaan"
                            class="{{ $iconButton }}">
                            <i data-lucide="copy" class="h-3.5 w-3.5" x-show="copied !== 'request-url'"></i>
                            <i data-lucide="check" class="h-3.5 w-3.5" x-show="copied === 'request-url'" style="display: none;"></i>
                        </button>
                        <button type="button" @click="salin('curl', curl)" title="Salin cURL" aria-label="Salin cURL"
                            class="{{ $iconButton }}">
                            <i data-lucide="terminal" class="h-3.5 w-3.5" x-show="copied !== 'curl'"></i>
                            <i data-lucide="check" class="h-3.5 w-3.5" x-show="copied === 'curl'" style="display: none;"></i>
                        </button>
                        <a :href="requestUrl" target="_blank" rel="noopener noreferrer" title="Buka di tab baru" aria-label="Buka permintaan di tab baru"
                            class="{{ $iconButton }}">
                            <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                        </a>
                        <button type="button" @click="kirim()" :disabled="loading"
                            class="{{ $primaryButton }}">
                            <i data-lucide="send" class="h-3.5 w-3.5" x-show="!loading"></i>
                            <svg x-show="loading" class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"></circle>
                                <path d="M22 12a10 10 0 0 1-10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                            </svg>
                            <span x-text="loading ? 'Mengirim' : 'Kirim'">Kirim</span>
                        </button>
                    </div>

                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[10px] {{ $muted }}">
                        <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                            <span class="font-semibold" x-text="endpoint.name"></span>
                            <span class="opacity-40">•</span>
                            <span class="font-mono" x-text="endpoint.path"></span>
                            <span class="opacity-40">•</span>
                            <span>Accept <code class="{{ $code }}" x-text="endpoint.accept"></code></span>
                        </div>
                        <span class="hidden sm:inline">Ctrl / ⌘ + Enter untuk mengirim</span>
                    </div>
                </div>

                <!-- TAB REQUEST -->
                <div class="flex items-center gap-1 overflow-x-auto border-b px-3 pt-2 sm:px-4 {{ $divider }}">
                    <button type="button" @click="requestTab = 'params'"
                        :class="requestTab === 'params' ? '{{ $requestTabActive }}' : '{{ $requestTabIdle }}'"
                        class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-2.5 py-1.5 text-[10.5px] font-bold transition">
                        Params
                        <span x-show="activeParamCount > 0" x-text="activeParamCount" class="inline-flex min-w-[16px] justify-center rounded-full bg-emerald-500/15 px-1 text-[9px] font-black text-emerald-600"></span>
                    </button>
                    <button type="button" @click="requestTab = 'headers'"
                        :class="requestTab === 'headers' ? '{{ $requestTabActive }}' : '{{ $requestTabIdle }}'"
                        class="whitespace-nowrap rounded-lg px-2.5 py-1.5 text-[10.5px] font-bold transition">
                        Headers
                    </button>
                    <button type="button" @click="requestTab = 'curl'"
                        :class="requestTab === 'curl' ? '{{ $requestTabActive }}' : '{{ $requestTabIdle }}'"
                        class="whitespace-nowrap rounded-lg px-2.5 py-1.5 text-[10.5px] font-bold transition">
                        cURL
                    </button>
                    <button type="button" @click="requestTab = 'docs'"
                        :class="requestTab === 'docs' ? '{{ $requestTabActive }}' : '{{ $requestTabIdle }}'"
                        class="whitespace-nowrap rounded-lg px-2.5 py-1.5 text-[10.5px] font-bold transition">
                        Dokumentasi
                    </button>

                    <div class="ml-auto flex shrink-0 items-center pl-2">
                        <button type="button" x-show="requestTab === 'params' && params.length > 0" @click="resetParams()"
                            class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-[9.5px] font-bold transition {{ $hp ? 'text-hpanel-muted hover:bg-gray-100 hover:text-hpanel-text' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800' }}">
                            <i data-lucide="rotate-ccw" class="h-3 w-3"></i>
                            Reset
                        </button>
                    </div>
                </div>

                <!-- PANEL PARAMS -->
                <div x-show="requestTab === 'params'" class="space-y-3 p-3 sm:p-4">
                    <template x-if="endpoint.slug">
                        <div class="{{ $inner }} p-3">
                            <label class="flex items-center gap-1 text-[10px] font-black uppercase tracking-[0.14em] {{ $heading }}">
                                Slug berita
                                <span class="text-rose-500">*</span>
                            </label>
                            <div class="mt-1.5 flex flex-col gap-2 sm:flex-row">
                                <input type="text" x-model="slug" :placeholder="endpoint.slug.placeholder" class="{{ $input }} font-mono">
                                <button type="button" @click="slug = slugDefault"
                                    class="{{ $hp ? 'inline-flex h-9 shrink-0 items-center justify-center rounded-lg border border-gray-200/90 bg-white px-3 text-[10.5px] font-bold text-hpanel-text transition hover:bg-gray-50' : 'inline-flex h-9 shrink-0 items-center justify-center rounded-xl border border-slate-200/90 bg-white px-3 text-[10.5px] font-bold text-slate-700 transition hover:bg-slate-50' }}">
                                    Gunakan terbaru
                                </button>
                            </div>
                            <p class="mt-1.5 text-[10px] {{ $muted }}" x-text="endpoint.slug.description"></p>
                        </div>
                    </template>

                    <div x-show="params.length > 0">
                        <div class="mb-2 flex items-center justify-between">
                            <p class="text-[10px] font-black uppercase tracking-[0.14em] {{ $heading }}">Query parameter</p>
                            <span class="text-[10px] font-semibold {{ $muted }}" x-text="activeParamCount + ' aktif'"></span>
                        </div>

                        <div class="overflow-x-auto {{ $inner }}">
                            <table class="w-full min-w-[620px] text-left">
                                <thead class="{{ $tableHead }}">
                                    <tr class="text-[9.5px] uppercase tracking-[0.12em] {{ $muted }}">
                                        <th class="w-10 px-2 py-2"></th>
                                        <th class="px-2 py-2 font-black">Key</th>
                                        <th class="w-52 px-2 py-2 font-black">Value</th>
                                        <th class="px-2 py-2 font-black">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(p, index) in params" :key="p.key">
                                        <tr class="border-t {{ $rowBorder }}">
                                            <td class="px-2 py-2 align-top">
                                                <input type="checkbox" x-model="p.enabled" :aria-label="'Aktifkan parameter ' + p.key"
                                                    class="mt-2 h-3.5 w-3.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                            </td>
                                            <td class="px-2 py-2 align-top">
                                                <code class="{{ $code }}" x-text="p.key"></code>
                                            </td>
                                            <td class="px-2 py-2 align-top">
                                                <template x-if="p.type === 'select'">
                                                    <select x-model="p.value" :aria-label="'Nilai parameter ' + p.key" class="{{ $input }}">
                                                        <template x-for="opt in p.options" :key="opt">
                                                            <option :value="opt" x-text="opt"></option>
                                                        </template>
                                                    </select>
                                                </template>
                                                <template x-if="p.type !== 'select'">
                                                    <input :type="p.type === 'number' ? 'number' : 'text'" x-model="p.value" :placeholder="p.placeholder" :aria-label="'Nilai parameter ' + p.key" class="{{ $input }}">
                                                </template>
                                            </td>
                                            <td class="px-2 py-2 align-top text-[10.5px] leading-relaxed {{ $muted }}" x-text="p.description"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div x-show="params.length === 0 && !endpoint.slug" class="{{ $inner }} px-4 py-8 text-center">
                        <i data-lucide="inbox" class="mx-auto h-6 w-6 {{ $muted }}"></i>
                        <p class="mt-2 text-[12px] font-bold {{ $heading }}">Tanpa parameter</p>
                        <p class="mt-0.5 text-[10.5px] {{ $muted }}">Endpoint ini tidak memerlukan query parameter. Tekan Kirim untuk melihat respons.</p>
                    </div>

                    <p x-show="endpoint.slug && params.length === 0" class="text-[10.5px] {{ $muted }}">Endpoint ini hanya memakai path parameter di atas.</p>
                    <p x-show="formError" x-text="formError" class="rounded-lg border border-rose-200/80 bg-rose-50 px-3 py-2 text-[10.5px] font-semibold text-rose-700"></p>
                    <p x-show="params.length > 0" class="text-[10px] {{ $muted }}">Parameter nonaktif tidak dikirim. Nilai kosong diabaikan.</p>
                </div>

                <!-- PANEL HEADERS -->
                <div x-show="requestTab === 'headers'" class="space-y-3 p-3 sm:p-4">
                    <div class="overflow-x-auto {{ $inner }}">
                        <table class="w-full min-w-[480px] text-left">
                            <thead class="{{ $tableHead }}">
                                <tr class="text-[9.5px] uppercase tracking-[0.12em] {{ $muted }}">
                                    <th class="px-3 py-2 font-black">Header</th>
                                    <th class="px-3 py-2 font-black">Nilai</th>
                                    <th class="px-3 py-2 font-black">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="text-[11px]">
                                <tr class="border-t {{ $rowBorder }}">
                                    <td class="px-3 py-2"><code class="{{ $code }}">Accept</code></td>
                                    <td class="px-3 py-2"><code class="{{ $code }}" x-text="endpoint.accept"></code></td>
                                    <td class="px-3 py-2 {{ $muted }}">Wajib, menentukan format respons.</td>
                                </tr>
                                <tr class="border-t {{ $rowBorder }}">
                                    <td class="px-3 py-2"><code class="{{ $code }}">Content-Type</code></td>
                                    <td class="px-3 py-2 {{ $muted }}">—</td>
                                    <td class="px-3 py-2 {{ $muted }}">Tidak ada body pada permintaan.</td>
                                </tr>
                                <tr class="border-t {{ $rowBorder }}">
                                    <td class="px-3 py-2"><code class="{{ $code }}">Authorization</code></td>
                                    <td class="px-3 py-2 {{ $muted }}">—</td>
                                    <td class="px-3 py-2 {{ $muted }}">Endpoint publik, tanpa token.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-[10.5px] leading-relaxed {{ $muted }}">
                        Permintaan dijalankan langsung dari browser ini ke origin yang sama, tanpa token API tambahan. Tidak ada data formulir CMS yang dikirim.
                    </p>
                </div>

                <!-- PANEL CURL -->
                <div x-show="requestTab === 'curl'" class="space-y-2 p-3 sm:p-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-[10px] font-black uppercase tracking-[0.14em] {{ $heading }}">cURL siap tempel</p>
                        <button type="button" @click="salin('curl-panel', curl)"
                            class="{{ $hp ? 'inline-flex items-center gap-1.5 rounded-lg border border-gray-200/90 bg-white px-2.5 py-1.5 text-[10px] font-bold text-hpanel-text transition hover:bg-gray-50' : 'inline-flex items-center gap-1.5 rounded-xl border border-slate-200/90 bg-white px-2.5 py-1.5 text-[10px] font-bold text-slate-700 transition hover:bg-slate-50' }}">
                            <i data-lucide="copy" class="h-3 w-3" x-show="copied !== 'curl-panel'"></i>
                            <i data-lucide="check" class="h-3 w-3" x-show="copied === 'curl-panel'" style="display: none;"></i>
                            <span x-text="copied === 'curl-panel' ? 'Tersalin' : 'Salin'">Salin</span>
                        </button>
                    </div>
                    <pre class="{{ $pre }}" x-text="curl"></pre>
                    <p class="text-[10.5px] {{ $muted }}">URL mengikuti parameter yang aktif dan slug yang diisi.</p>
                </div>

                <!-- PANEL DOKUMENTASI ENDPOINT -->
                <div x-show="requestTab === 'docs'" class="space-y-4 p-3 sm:p-4">
                    <p class="text-[12px] leading-relaxed {{ $heading }}" x-text="endpoint.description"></p>

                    <template x-if="endpoint.slug">
                        <div>
                            <p class="mb-1.5 text-[10px] font-black uppercase tracking-[0.14em] {{ $heading }}">Path parameter</p>
                            <div class="{{ $inner }} flex flex-col gap-1 p-3 sm:flex-row sm:items-center sm:gap-3">
                                <code class="{{ $code }} w-fit">slug</code>
                                <p class="text-[10.5px] leading-relaxed {{ $muted }}" x-text="endpoint.slug.description"></p>
                            </div>
                        </div>
                    </template>

                    <div>
                        <p class="mb-1.5 text-[10px] font-black uppercase tracking-[0.14em] {{ $heading }}">Status</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="s in endpoint.statuses" :key="s.code">
                                <span :class="statusClass(s.code)" class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[10px] font-bold">
                                    <span x-text="s.code"></span>
                                    <span class="font-semibold opacity-80" x-text="s.label"></span>
                                </span>
                            </template>
                        </div>
                    </div>

                    <div>
                        <p class="mb-1.5 text-[10px] font-black uppercase tracking-[0.14em] {{ $heading }}">Field respons</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="field in endpoint.fields" :key="field">
                                <code class="{{ $code }}" x-text="field"></code>
                            </template>
                        </div>
                    </div>

                    <div>
                        <p class="mb-1.5 text-[10px] font-black uppercase tracking-[0.14em] {{ $heading }}">Catatan</p>
                        <ul class="space-y-1.5">
                            <template x-for="note in endpoint.notes" :key="note">
                                <li class="flex gap-2 text-[10.5px] leading-relaxed {{ $muted }}">
                                    <span class="mt-[5px] h-1 w-1 shrink-0 rounded-full bg-emerald-500"></span>
                                    <span x-text="note"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <template x-if="endpoint.params.length > 0">
                        <div class="overflow-x-auto {{ $inner }}">
                            <table class="w-full min-w-[540px] text-left">
                                <thead class="{{ $tableHead }}">
                                    <tr class="text-[9.5px] uppercase tracking-[0.12em] {{ $muted }}">
                                        <th class="px-3 py-2 font-black">Parameter</th>
                                        <th class="px-3 py-2 font-black">Tipe</th>
                                        <th class="px-3 py-2 font-black">Default</th>
                                        <th class="px-3 py-2 font-black">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="p in endpoint.params" :key="p.key">
                                        <tr class="border-t {{ $rowBorder }}">
                                            <td class="px-3 py-2"><code class="{{ $code }}" x-text="p.key"></code></td>
                                            <td class="px-3 py-2 text-[10.5px] {{ $muted }}" x-text="p.type"></td>
                                            <td class="px-3 py-2 text-[10.5px] {{ $muted }}" x-text="p.default || '—'"></td>
                                            <td class="px-3 py-2 text-[10.5px] leading-relaxed {{ $muted }}" x-text="p.description"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </div>
            </div>

            <!-- RESPONS -->
            <div class="{{ $card }} overflow-hidden" :aria-busy="loading ? 'true' : 'false'">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b px-3 py-2.5 sm:px-4 {{ $divider }}">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <p class="mr-1 text-[10px] font-black uppercase tracking-[0.14em] {{ $heading }}">Respons</p>

                        <template x-if="response && !response.error">
                            <span :class="statusClass(response.status)" class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[10px] font-black">
                                <span x-text="response.status"></span>
                                <span class="font-semibold opacity-80" x-text="response.statusText"></span>
                            </span>
                        </template>
                        <span x-show="response" class="rounded-md border px-2 py-0.5 text-[10px] font-bold {{ $hp ? 'border-gray-200/90 bg-gray-50 text-hpanel-muted' : 'border-slate-200/80 bg-slate-50 text-slate-500' }}" x-text="response ? response.ms + ' ms' : ''"></span>
                        <span x-show="response && !response.error" class="rounded-md border px-2 py-0.5 text-[10px] font-bold {{ $hp ? 'border-gray-200/90 bg-gray-50 text-hpanel-muted' : 'border-slate-200/80 bg-slate-50 text-slate-500' }}" x-text="response && response.size != null ? formatBytes(response.size) : ''"></span>
                        <span x-show="response && response.error" class="text-[10px] font-bold text-rose-600">Gagal</span>
                    </div>

                    <button type="button" x-show="response && !response.error" @click="salin('response', response.text)"
                        class="{{ $hp ? 'inline-flex items-center gap-1.5 rounded-lg border border-gray-200/90 bg-white px-2.5 py-1.5 text-[10px] font-bold text-hpanel-text transition hover:bg-gray-50' : 'inline-flex items-center gap-1.5 rounded-xl border border-slate-200/90 bg-white px-2.5 py-1.5 text-[10px] font-bold text-slate-700 transition hover:bg-slate-50' }}">
                        <i data-lucide="copy" class="h-3 w-3" x-show="copied !== 'response'"></i>
                        <i data-lucide="check" class="h-3 w-3" x-show="copied === 'response'" style="display: none;"></i>
                        <span x-text="copied === 'response' ? 'Tersalin' : 'Salin'">Salin</span>
                    </button>
                </div>

                <div x-show="response && !response.error" class="flex flex-wrap items-center justify-between gap-2 border-b px-3 py-1.5 sm:px-4 {{ $divider }}">
                    <div class="flex items-center gap-1">
                        <button type="button" @click="responseTab = 'pretty'"
                            :class="responseTab === 'pretty' ? '{{ $requestTabActive }}' : '{{ $requestTabIdle }}'"
                            class="rounded-md px-2 py-1 text-[10px] font-bold transition">Pretty</button>
                        <button type="button" @click="responseTab = 'raw'"
                            :class="responseTab === 'raw' ? '{{ $requestTabActive }}' : '{{ $requestTabIdle }}'"
                            class="rounded-md px-2 py-1 text-[10px] font-bold transition">Raw</button>
                        <button type="button" @click="responseTab = 'headers'"
                            :class="responseTab === 'headers' ? '{{ $requestTabActive }}' : '{{ $requestTabIdle }}'"
                            class="rounded-md px-2 py-1 text-[10px] font-bold transition">Headers</button>
                    </div>
                    <p class="min-w-0 max-w-full truncate font-mono text-[9.5px] {{ $muted }}" :title="response?.url" x-text="response?.url"></p>
                </div>

                <!-- KOSONG -->
                <div x-show="!response && !loading" class="px-4 py-10 text-center">
                    <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl {{ $hp ? 'bg-gray-100 text-hpanel-muted' : 'bg-slate-100 text-slate-500' }}">
                        <i data-lucide="send" class="h-4 w-4"></i>
                    </div>
                    <p class="mt-2.5 text-[12px] font-bold {{ $heading }}">Belum ada respons</p>
                    <p class="mx-auto mt-0.5 max-w-sm text-[10.5px] leading-relaxed {{ $muted }}">Pilih endpoint, atur parameter bila perlu, lalu tekan Kirim. Hasil muncul di sini lengkap dengan status, waktu, dan ukuran.</p>
                </div>

                <!-- LOADING -->
                <div x-show="loading" class="px-4 py-10 text-center">
                    <svg class="mx-auto h-6 w-6 animate-spin {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"></circle>
                        <path d="M22 12a10 10 0 0 1-10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                    </svg>
                    <p class="mt-2.5 text-[11px] font-bold {{ $heading }}">Mengirim permintaan</p>
                    <p class="mt-0.5 text-[10px] {{ $muted }}">Menunggu respons dari server.</p>
                </div>

                <!-- ERROR JARINGAN -->
                <div x-show="response && response.error" class="p-3 sm:p-4">
                    <div class="rounded-xl border border-rose-200/80 bg-rose-50 p-3.5">
                        <p class="text-[11.5px] font-black text-rose-700">Permintaan gagal</p>
                        <p class="mt-0.5 text-[10.5px] leading-relaxed text-rose-700/90" x-text="response?.error"></p>
                        <p class="mt-1.5 break-all font-mono text-[9.5px] text-rose-700/60" x-text="response?.url"></p>
                        <p class="mt-1.5 text-[10px] leading-relaxed text-rose-700/70">Periksa koneksi, status server, dan pastikan halaman diakses dari domain yang sama.</p>
                    </div>
                </div>

                <!-- BODY -->
                <div x-show="response && !response.error" class="p-3 sm:p-4">
                    <div x-show="responseTab === 'pretty'" class="overflow-hidden rounded-xl border border-slate-800/80 bg-[#0B1220]">
                        <pre x-show="response?.text !== ''" class="max-h-[420px] overflow-auto p-4 font-mono text-[11px] leading-relaxed text-slate-100 whitespace-pre" x-html="prettyHtml"></pre>
                        <p x-show="response?.text === ''" class="p-4 text-[11px] text-slate-400">Respons kosong (tanpa body).</p>
                    </div>

                    <pre x-show="responseTab === 'raw'" class="max-h-[420px] overflow-auto rounded-xl border border-slate-800/80 bg-[#0B1220] p-4 font-mono text-[11px] leading-relaxed text-slate-100 whitespace-pre" x-text="response?.text"></pre>

                    <div x-show="responseTab === 'headers'" class="overflow-hidden rounded-xl border border-slate-800/80 bg-[#0B1220]">
                        <div class="max-h-[420px] overflow-auto">
                            <table class="w-full text-left">
                                <thead class="sticky top-0 bg-[#111B2E]">
                                    <tr class="text-[9.5px] uppercase tracking-[0.12em] text-slate-400">
                                        <th class="px-3 py-2 font-black">Header</th>
                                        <th class="px-3 py-2 font-black">Nilai</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(header, index) in responseHeaders" :key="index">
                                        <tr class="border-t border-slate-800/80">
                                            <td class="px-3 py-1.5 align-top font-mono text-[10.5px] text-sky-300" x-text="header[0]"></td>
                                            <td class="px-3 py-1.5 align-top font-mono text-[10.5px] text-slate-200 break-all" x-text="header[1]"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- PANDUAN -->
    <div x-show="tab === 'panduan'" class="grid grid-cols-1 gap-4 lg:grid-cols-2">

        <div class="{{ $card }} p-4 sm:p-5">
            <div class="flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg {{ $hp ? 'bg-gray-100 text-hpanel-text' : 'bg-slate-100 text-slate-700' }}">
                    <i data-lucide="link" class="h-3.5 w-3.5"></i>
                </span>
                <h3 class="text-[12px] font-black {{ $heading }}">Dasar integrasi</h3>
            </div>

            <div class="mt-3 space-y-2.5">
                <div class="{{ $inner }} p-3">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[9.5px] font-black uppercase tracking-[0.14em] {{ $muted }}">Base URL API</p>
                        <button type="button" @click="salin('base-url', baseUrl)" class="inline-flex items-center gap-1 text-[9.5px] font-bold {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}">
                            <i data-lucide="copy" class="h-3 w-3"></i>
                            <span x-text="copied === 'base-url' ? 'Tersalin' : 'Salin'">Salin</span>
                        </button>
                    </div>
                    <code class="mt-1 block break-all font-mono text-[11px] {{ $heading }}">{{ $apiBase }}</code>
                </div>

                <div class="{{ $inner }} p-3">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[9.5px] font-black uppercase tracking-[0.14em] {{ $muted }}">Feed RSS</p>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="salin('feed-url', feedUrl)" class="inline-flex items-center gap-1 text-[9.5px] font-bold {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}">
                                <i data-lucide="copy" class="h-3 w-3"></i>
                                <span x-text="copied === 'feed-url' ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>
                            <a href="{{ $feedUrl }}" target="_blank" rel="noopener noreferrer" class="text-[9.5px] font-bold {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}">Buka</a>
                        </div>
                    </div>
                    <code class="mt-1 block break-all font-mono text-[11px] {{ $heading }}">{{ $feedUrl }}</code>
                </div>
            </div>

            <p class="mt-3 text-[10.5px] leading-relaxed {{ $muted }}">
                Semua endpoint bersifat publik dan hanya menerima GET. Tidak ada API key, token, atau header khusus yang diperlukan.
            </p>
        </div>

        <div class="{{ $card }} p-4 sm:p-5">
            <div class="flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg {{ $hp ? 'bg-gray-100 text-hpanel-text' : 'bg-slate-100 text-slate-700' }}">
                    <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                </span>
                <h3 class="text-[12px] font-black {{ $heading }}">Aturan akses & format</h3>
            </div>

            <ul class="mt-3 space-y-2">
                <li class="flex gap-2 text-[10.5px] leading-relaxed {{ $muted }}">
                    <span class="mt-[5px] h-1 w-1 shrink-0 rounded-full bg-emerald-500"></span>
                    <span>Rate limit <strong class="{{ $heading }}">60 permintaan per menit</strong> per alamat IP.</span>
                </li>
                <li class="flex gap-2 text-[10.5px] leading-relaxed {{ $muted }}">
                    <span class="mt-[5px] h-1 w-1 shrink-0 rounded-full bg-emerald-500"></span>
                    <span>Respons JSON memakai amplop <code class="{{ $code }}">{sukses, pesan, data}</code>.</span>
                </li>
                <li class="flex gap-2 text-[10.5px] leading-relaxed {{ $muted }}">
                    <span class="mt-[5px] h-1 w-1 shrink-0 rounded-full bg-emerald-500"></span>
                    <span>Waktu pada respons JSON memakai ISO 8601 zona <strong class="{{ $heading }}">Asia/Jakarta (+07:00)</strong>.</span>
                </li>
                <li class="flex gap-2 text-[10.5px] leading-relaxed {{ $muted }}">
                    <span class="mt-[5px] h-1 w-1 shrink-0 rounded-full bg-emerald-500"></span>
                    <span>URL gambar lokal bertanda tangan berlaku 7 hari; ambil ulang dari respons berikutnya bila kedaluwarsa.</span>
                </li>
                <li class="flex gap-2 text-[10.5px] leading-relaxed {{ $muted }}">
                    <span class="mt-[5px] h-1 w-1 shrink-0 rounded-full bg-emerald-500"></span>
                    <span>Feed RSS berisi maksimal <strong class="{{ $heading }}">30 artikel</strong> dengan header cache 5 menit.</span>
                </li>
            </ul>
        </div>

        <div class="{{ $card }} p-4 sm:p-5">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                        <i data-lucide="alert-triangle" class="h-3.5 w-3.5"></i>
                    </span>
                    <h3 class="text-[12px] font-black {{ $heading }}">422 — Parameter tidak valid</h3>
                </div>
                <button type="button" @click="salin('error-422', $refs.error422.textContent)" class="inline-flex items-center gap-1 text-[9.5px] font-bold {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}">
                    <i data-lucide="copy" class="h-3 w-3"></i>
                    <span x-text="copied === 'error-422' ? 'Tersalin' : 'Salin'">Salin</span>
                </button>
            </div>
            <pre x-ref="error422" class="{{ $pre }} mt-3">{{ $contohError422 }}</pre>
            <p class="mt-2 text-[10.5px] leading-relaxed {{ $muted }}">Terjadi bila tipe atau batas parameter dilanggar, misalnya <code class="{{ $code }}">per_page=100</code>. Periksa isi <code class="{{ $code }}">errors</code> untuk field yang bermasalah.</p>
        </div>

        <div class="{{ $card }} p-4 sm:p-5">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                        <i data-lucide="search-x" class="h-3.5 w-3.5"></i>
                    </span>
                    <h3 class="text-[12px] font-black {{ $heading }}">404 — Berita tidak ditemukan</h3>
                </div>
                <button type="button" @click="salin('error-404', $refs.error404.textContent)" class="inline-flex items-center gap-1 text-[9.5px] font-bold {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}">
                    <i data-lucide="copy" class="h-3 w-3"></i>
                    <span x-text="copied === 'error-404' ? 'Tersalin' : 'Salin'">Salin</span>
                </button>
            </div>
            <pre x-ref="error404" class="{{ $pre }} mt-3">{{ $contohError404 }}</pre>
            <p class="mt-2 text-[10.5px] leading-relaxed {{ $muted }}">Slug tidak ada, salah ketik, atau artikel belum terbit. Ambil slug terbaru dari endpoint daftar berita.</p>
        </div>

        <div class="{{ $card }} p-4 sm:p-5 lg:col-span-2">
            <div class="flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg {{ $hp ? 'bg-gray-100 text-hpanel-text' : 'bg-slate-100 text-slate-700' }}">
                    <i data-lucide="list-checks" class="h-3.5 w-3.5"></i>
                </span>
                <h3 class="text-[12px] font-black {{ $heading }}">Catatan integrasi</h3>
            </div>

            <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div class="{{ $inner }} p-3">
                    <p class="text-[10px] font-black {{ $heading }}">Pagination</p>
                    <p class="mt-0.5 text-[10.5px] leading-relaxed {{ $muted }}"><code class="{{ $code }}">per_page</code> dibatasi 1–50. Gunakan <code class="{{ $code }}">page</code> dan <code class="{{ $code }}">last_page</code> dari respons.</p>
                </div>
                <div class="{{ $inner }} p-3">
                    <p class="text-[10px] font-black {{ $heading }}">Filter</p>
                    <p class="mt-0.5 text-[10.5px] leading-relaxed {{ $muted }}"><code class="{{ $code }}">kategori</code>, <code class="{{ $code }}">wilayah</code>, dan <code class="{{ $code }}">tag</code> dicocokkan persis. <code class="{{ $code }}">cari</code> mencari di beberapa kolom sekaligus.</p>
                </div>
                <div class="{{ $inner }} p-3">
                    <p class="text-[10px] font-black {{ $heading }}">Konten HTML</p>
                    <p class="mt-0.5 text-[10.5px] leading-relaxed {{ $muted }}"><code class="{{ $code }}">isi_konten_html</code> disiapkan untuk render web. Gunakan <code class="{{ $code }}">isi_konten</code> untuk teks mentah.</p>
                </div>
                <div class="{{ $inner }} p-3">
                    <p class="text-[10px] font-black {{ $heading }}">Cakupan halaman</p>
                    <p class="mt-0.5 text-[10.5px] leading-relaxed {{ $muted }}">Halaman ini mendokumentasikan modul berita dan feed RSS. Modul API lain tidak ditampilkan di sini.</p>
                </div>
            </div>
        </div>
    </div>
</div>