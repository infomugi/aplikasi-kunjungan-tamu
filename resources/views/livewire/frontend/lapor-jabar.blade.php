@php
    $inputClass = 'w-full h-10 px-3 rounded-lg border border-line dark:border-forest-border bg-white dark:bg-forest-charcoal text-[13px] text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-gold/40 focus:border-gold/60 transition';
    $labelClass = 'block text-[11.5px] font-bold text-slate-700 dark:text-slate-300 mb-1.5';
    $errorClass = 'mt-1 text-[11px] font-semibold text-red-600 dark:text-red-400';
    $langkahLabel = [1 => 'Identitas', 2 => 'Peristiwa', 3 => 'Bukti'];
@endphp

<div class="mx-auto w-full max-w-2xl px-4 sm:px-6 py-7 sm:py-10">

    <div class="mb-5 flex items-center justify-between gap-3">
        <a href="{{ route('beranda') }}" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-line dark:border-forest-border bg-white dark:bg-forest-card text-[11.5px] font-bold text-slate-600 dark:text-slate-300 hover:border-forest dark:hover:border-gold hover:text-forest dark:hover:text-gold-light transition">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            Beranda
        </a>
        <span class="font-serif text-[12px] font-extrabold tracking-wider text-forest dark:text-gold-light">JABAR ISTIMEWA</span>
    </div>

    <header class="text-center">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-gold-tint dark:bg-forest-charcoal border border-gold/30 text-[10px] font-extrabold uppercase tracking-[0.14em] text-forest dark:text-gold-light">
            <i data-lucide="megaphone" class="w-3 h-3"></i>
            Jurnalisme Warga
        </span>
        <h1 class="mt-3 font-serif text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">Lapor Aduan Warga</h1>
        <p class="mt-1.5 text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">
            Kirim peristiwa di sekitar Anda langsung ke meja redaksi Jabar Istimewa.
        </p>
    </header>

    @if ($terkirim)
        <div aria-live="polite" class="mt-6 bg-white dark:bg-forest-card rounded-2xl border border-t-2 border-line border-t-gold dark:border-forest-border dark:border-t-gold p-6 sm:p-8 text-center">
            <span class="inline-flex w-12 h-12 rounded-full bg-forest text-gold-light items-center justify-center shadow">
                <i data-lucide="check" class="w-6 h-6"></i>
            </span>
            <h2 class="mt-4 text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white">Laporan Anda sudah masuk</h2>
            <p class="mt-1.5 text-[12.5px] leading-relaxed text-slate-600 dark:text-slate-300 max-w-md mx-auto">
                Terima kasih sudah menjadi bagian dari Jabar Istimewa. Tim redaksi akan memverifikasi laporan Anda dalam 1×24 jam.
            </p>

            <div class="mt-4 inline-flex flex-col items-center gap-0.5 px-5 py-3 rounded-xl border border-dashed border-gold/50 bg-gold-tint dark:bg-forest-charcoal">
                <span class="text-[9.5px] font-extrabold uppercase tracking-[0.16em] text-slate-500 dark:text-slate-400">Nomor laporan</span>
                <span class="font-mono text-base font-extrabold tracking-wide text-forest dark:text-gold-light">{{ $nomorLaporan }}</span>
            </div>
            <p class="mt-2 text-[10.5px] text-slate-400">Simpan nomor ini untuk menanyakan tindak lanjut ke redaksi.</p>

            <div class="mt-5 flex flex-col sm:flex-row items-center justify-center gap-2">
                <button type="button" wire:click="kirimLagi" class="inline-flex items-center justify-center gap-1.5 h-10 px-4 rounded-lg border border-line dark:border-forest-border text-[12.5px] font-bold text-slate-700 dark:text-slate-200 hover:border-forest dark:hover:border-gold hover:text-forest dark:hover:text-gold-light transition">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Kirim laporan lain
                </button>
                <a href="{{ route('berita') }}" class="inline-flex items-center justify-center gap-1.5 h-10 px-4 rounded-lg bg-forest hover:bg-forest-hover text-white text-[12.5px] font-extrabold transition">
                    Baca berita terbaru
                    <i data-lucide="arrow-right" class="w-4 h-4 text-gold-light"></i>
                </a>
            </div>

            @if ($emailRedaksi)
                <p class="mt-4 text-[10.5px] text-slate-500 dark:text-slate-400">
                    Pertanyaan? Hubungi <a href="mailto:{{ $emailRedaksi }}" class="font-bold text-forest dark:text-gold-light hover:underline">{{ $emailRedaksi }}</a>
                </p>
            @endif
        </div>
    @else
        <form wire:submit="kirim" class="mt-6 bg-white dark:bg-forest-card rounded-2xl border border-t-2 border-line border-t-gold dark:border-forest-border dark:border-t-gold overflow-hidden">

            <ol class="flex items-center gap-2 px-4 sm:px-6 py-3.5 border-b border-line dark:border-forest-border" aria-label="Langkah pengisian laporan">
                @foreach ($langkahLabel as $n => $label)
                    <li class="flex flex-1 items-center gap-1.5 last:flex-none" @if ($langkah === $n) aria-current="step" @endif>
                        <span class="flex items-center gap-1.5 shrink-0">
                            <span class="w-5 h-5 rounded-full text-[10px] font-extrabold flex items-center justify-center shrink-0 {{ $langkah >= $n ? 'bg-forest text-gold-light' : 'bg-alabaster dark:bg-forest-charcoal border border-line dark:border-forest-border text-slate-400' }}">
                                @if ($langkah > $n)
                                    <i data-lucide="check" class="w-3 h-3"></i>
                                @else
                                    {{ $n }}
                                @endif
                            </span>
                            <span class="text-[10.5px] font-extrabold uppercase tracking-wide {{ $langkah === $n ? 'text-forest dark:text-gold-light' : 'text-slate-400' }}">{{ $label }}</span>
                        </span>
                        @unless ($loop->last)
                            <span aria-hidden="true" class="h-px flex-1 rounded-full {{ $langkah > $n ? 'bg-forest/40 dark:bg-gold/40' : 'bg-line dark:bg-forest-border' }}"></span>
                        @endunless
                    </li>
                @endforeach
            </ol>

            <div class="p-4 sm:p-6 space-y-4">

                @if ($langkah === 1)
                    <section class="space-y-4">
                        <div>
                            <h2 class="text-[14px] font-extrabold text-slate-900 dark:text-white">Identitas pelapor</h2>
                            <p class="mt-0.5 text-[11.5px] text-slate-500 dark:text-slate-400">Hanya dilihat tim redaksi untuk verifikasi.</p>
                        </div>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="namaPelapor" class="{{ $labelClass }}">Nama lengkap <span class="text-red-500">*</span></label>
                                <input id="namaPelapor" type="text" wire:model="nama" autocomplete="name" placeholder="Contoh: Kang Ridwan"
                                    class="{{ $inputClass }} @error('nama') border-red-400 dark:border-red-500 @enderror" />
                                @error('nama')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="emailPelapor" class="{{ $labelClass }}">Email</label>
                                <input id="emailPelapor" type="email" wire:model="email" autocomplete="email" placeholder="nama@email.com"
                                    class="{{ $inputClass }} @error('email') border-red-400 dark:border-red-500 @enderror" />
                                @error('email')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="teleponPelapor" class="{{ $labelClass }}">No. WhatsApp</label>
                                <input id="teleponPelapor" type="tel" wire:model="telepon" autocomplete="tel" placeholder="0812 3456 7890"
                                    class="{{ $inputClass }} @error('telepon') border-red-400 dark:border-red-500 @enderror" />
                                @error('telepon')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <p class="text-[10.5px] text-slate-400">Isi minimal salah satu: email atau nomor WhatsApp.</p>

                        <label class="flex items-start gap-2.5 rounded-xl border border-line dark:border-forest-border bg-alabaster/60 dark:bg-forest-charcoal/60 p-3 cursor-pointer">
                            <input type="checkbox" wire:model="sembunyikanIdentitas" class="mt-0.5 h-4 w-4 rounded border-line dark:border-forest-border text-forest focus:ring-gold/50" />
                            <span class="text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-300">Sembunyikan identitas saya di laporan yang dipublikasikan.</span>
                        </label>
                    </section>
                @endif

                @if ($langkah === 2)
                    <section class="space-y-4">
                        <div>
                            <h2 class="text-[14px] font-extrabold text-slate-900 dark:text-white">Detail peristiwa</h2>
                            <p class="mt-0.5 text-[11.5px] text-slate-500 dark:text-slate-400">Waktu, lokasi, dan kronologi singkat.</p>
                        </div>

                        <fieldset>
                            <legend class="{{ $labelClass }}">Jenis laporan <span class="text-red-500">*</span></legend>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                                @foreach ($kategoriOptions as $value => $label)
                                    <label class="relative cursor-pointer">
                                        <input type="radio" wire:model="kategori" value="{{ $value }}" class="peer sr-only" />
                                        <span title="{{ $label }}" class="flex items-center gap-1.5 h-9 px-2.5 rounded-lg border border-line dark:border-forest-border bg-white dark:bg-forest-charcoal text-[11.5px] font-semibold text-slate-600 dark:text-slate-300 transition hover:border-gold/60 peer-checked:bg-forest peer-checked:border-forest peer-checked:text-gold-light peer-focus-visible:ring-2 peer-focus-visible:ring-gold/50">
                                            <i data-lucide="{{ $kategoriIcons[$value] ?? 'circle' }}" class="w-3.5 h-3.5 shrink-0"></i>
                                            <span class="truncate">{{ $label }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('kategori')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                        </fieldset>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="provinsiLaporan" class="{{ $labelClass }}">Provinsi <span class="text-red-500">*</span></label>
                                <select id="provinsiLaporan" wire:model.live="provinsi" class="{{ $inputClass }} @error('provinsi') border-red-400 dark:border-red-500 @enderror">
                                    <option value="">Pilih provinsi</option>
                                    @foreach ($provinsiOptions as $provinsiItem)
                                        <option value="{{ $provinsiItem->kode }}">{{ $provinsiItem->nama }}</option>
                                    @endforeach
                                </select>
                                @error('provinsi')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="kabupatenLaporan" class="{{ $labelClass }}">Kabupaten/Kota <span class="text-red-500">*</span></label>
                                <select id="kabupatenLaporan" wire:model.live="kabupaten" @disabled(empty($provinsi)) class="{{ $inputClass }} disabled:opacity-60 disabled:cursor-not-allowed @error('kabupaten') border-red-400 dark:border-red-500 @enderror">
                                    <option value="">Pilih kabupaten/kota</option>
                                    @foreach ($kabupatenOptions as $kabupatenItem)
                                        <option value="{{ $kabupatenItem->kode }}">{{ $kabupatenItem->nama }}</option>
                                    @endforeach
                                </select>
                                @error('kabupaten')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="kecamatanLaporan" class="{{ $labelClass }}">Kecamatan <span class="text-red-500">*</span></label>
                                <select id="kecamatanLaporan" wire:model.live="kecamatan" @disabled(empty($kabupaten)) class="{{ $inputClass }} disabled:opacity-60 disabled:cursor-not-allowed @error('kecamatan') border-red-400 dark:border-red-500 @enderror">
                                    <option value="">Pilih kecamatan</option>
                                    @foreach ($kecamatanOptions as $kecamatanItem)
                                        <option value="{{ $kecamatanItem->kode }}">{{ $kecamatanItem->nama }}</option>
                                    @endforeach
                                </select>
                                @error('kecamatan')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="desaLaporan" class="{{ $labelClass }}">Desa/Kelurahan <span class="text-red-500">*</span></label>
                                <select id="desaLaporan" wire:model="desa" @disabled(empty($kecamatan)) class="{{ $inputClass }} disabled:opacity-60 disabled:cursor-not-allowed @error('desa') border-red-400 dark:border-red-500 @enderror">
                                    <option value="">Pilih desa/kelurahan</option>
                                    @foreach ($desaOptions as $desaItem)
                                        <option value="{{ $desaItem->kode }}">{{ $desaItem->nama }}</option>
                                    @endforeach
                                </select>
                                @error('desa')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <p class="text-[10.5px] text-slate-400">Pilih bertahap: provinsi → kabupaten/kota → kecamatan → desa/kelurahan.</p>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="tanggalKejadian" class="{{ $labelClass }}">Tanggal kejadian <span class="text-red-500">*</span></label>
                                <input id="tanggalKejadian" type="date" wire:model="tanggalKejadian" max="{{ now()->toDateString() }}"
                                    class="{{ $inputClass }} @error('tanggalKejadian') border-red-400 dark:border-red-500 @enderror" />
                                @error('tanggalKejadian')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="lokasiKejadian" class="{{ $labelClass }}">Lokasi detail <span class="text-red-500">*</span></label>
                                <input id="lokasiKejadian" type="text" wire:model="lokasi" placeholder="Contoh: Jl. Soekarno-Hatta KM 12"
                                    class="{{ $inputClass }} @error('lokasi') border-red-400 dark:border-red-500 @enderror" />
                                @error('lokasi')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div>
                            <label for="judulLaporan" class="{{ $labelClass }}">Judul laporan <span class="text-red-500">*</span></label>
                            <input id="judulLaporan" type="text" wire:model="judul" maxlength="120" placeholder="Ringkas dalam satu kalimat"
                                class="{{ $inputClass }} @error('judul') border-red-400 dark:border-red-500 @enderror" />
                            @error('judul')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <label for="kronologiLaporan" class="{{ $labelClass }}">Kronologi peristiwa <span class="text-red-500">*</span></label>
                                <span class="text-[10px] text-slate-400">min. 40 karakter</span>
                            </div>
                            <textarea id="kronologiLaporan" wire:model="kronologi" rows="5" maxlength="2000"
                                placeholder="Ceritakan urutan kejadian: apa yang terjadi, kapan, siapa yang terlibat, dan kondisi terkini di lokasi…"
                                class="w-full px-3 py-2.5 rounded-lg border border-line dark:border-forest-border bg-white dark:bg-forest-charcoal text-[13px] leading-relaxed text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-gold/40 focus:border-gold/60 transition @error('kronologi') border-red-400 dark:border-red-500 @enderror"></textarea>
                            @error('kronologi')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                        </div>
                    </section>
                @endif

                @if ($langkah === 3)
                    <section class="space-y-4">
                        <div>
                            <h2 class="text-[14px] font-extrabold text-slate-900 dark:text-white">Foto pendukung</h2>
                            <p class="mt-0.5 text-[11.5px] text-slate-500 dark:text-slate-400">Opsional, tetapi sangat membantu verifikasi.</p>
                        </div>

                        <label for="fotoLaporan" class="flex flex-col items-center justify-center gap-1 px-4 py-6 rounded-xl border border-dashed border-line dark:border-forest-border bg-alabaster dark:bg-forest-charcoal/60 cursor-pointer hover:border-gold/60 transition text-center">
                            <i data-lucide="image-plus" class="w-5 h-5 text-forest dark:text-gold-light"></i>
                            <span class="text-[12px] font-bold text-slate-700 dark:text-slate-200">Klik untuk pilih foto</span>
                            <span class="text-[10.5px] text-slate-500 dark:text-slate-400">JPG, PNG, atau WEBP • maks. 5 MB</span>
                            <input id="fotoLaporan" type="file" wire:model="foto" accept="image/jpeg,image/png,image/webp" class="sr-only" />
                        </label>

                        <p wire:loading wire:target="foto" class="text-[11px] font-semibold text-forest dark:text-gold-light">Mengunggah foto…</p>

                        @if ($foto)
                            <div class="relative rounded-xl overflow-hidden border border-line dark:border-forest-border">
                                <img src="{{ $foto->temporaryUrl() }}" alt="Pratinjau foto laporan" class="w-full h-44 object-cover" />
                                <button type="button" wire:click="$set('foto', null)" aria-label="Hapus foto"
                                    class="absolute top-2 right-2 w-7 h-7 rounded-full bg-black/60 text-white flex items-center justify-center hover:bg-black/80 transition">
                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        @endif

                        @error('foto')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror

                        <label class="flex items-start gap-2.5 rounded-xl border border-line dark:border-forest-border bg-alabaster/60 dark:bg-forest-charcoal/60 p-3 cursor-pointer">
                            <input type="checkbox" wire:model="setuju" class="mt-0.5 h-4 w-4 rounded border-line dark:border-forest-border text-forest focus:ring-gold/50" />
                            <span class="text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-300">
                                Saya menyatakan data dan foto yang dikirim benar, bukan hoaks, dan tidak melanggar privasi orang lain. Redaksi berhak menyunting laporan sebelum dipublikasikan. <span class="text-red-500">*</span>
                            </span>
                        </label>
                        @error('setuju')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror

                        <p class="text-center text-[10px] text-slate-400">Laporan Anda masuk ke meja redaksi, bukan publikasi otomatis.</p>
                    </section>
                @endif
            </div>

            <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3.5 border-t border-line dark:border-forest-border">
                <button type="button" wire:click="kembali" class="{{ $langkah === 1 ? 'invisible' : '' }} inline-flex items-center justify-center gap-1.5 h-10 px-3.5 rounded-lg border border-line dark:border-forest-border text-[12px] font-bold text-slate-700 dark:text-slate-200 hover:border-forest dark:hover:border-gold hover:text-forest dark:hover:text-gold-light transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Kembali
                </button>

                <div class="flex flex-1 items-center justify-end gap-3 sm:flex-none">
                    <span class="hidden sm:inline text-[10.5px] font-semibold text-slate-400">Langkah {{ $langkah }} dari 3</span>

                    @if ($langkah < 3)
                        <button type="button" wire:click="lanjut" wire:loading.attr="disabled" wire:target="lanjut"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 h-10 px-4 rounded-lg bg-forest hover:bg-forest-hover text-white text-[12.5px] font-extrabold transition disabled:opacity-60 disabled:cursor-wait">
                            Lanjut
                            <i data-lucide="arrow-right" class="w-4 h-4 text-gold-light"></i>
                        </button>
                    @else
                        <button type="submit" wire:loading.attr="disabled" wire:target="kirim"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-forest hover:bg-forest-hover text-white text-[12.5px] font-extrabold transition shadow-sm disabled:opacity-60 disabled:cursor-wait">
                            <span wire:loading.remove wire:target="kirim" class="inline-flex items-center gap-2">
                                <i data-lucide="send" class="w-4 h-4 text-gold-light"></i>
                                Kirim Laporan
                            </span>
                            <span wire:loading wire:target="kirim" class="inline-flex items-center gap-2">
                                <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                                Mengirim…
                            </span>
                        </button>
                    @endif
                </div>
            </div>
        </form>

        {{-- Iklan lapor: setelah blok form (tidak diantarai field/tombol submit).
             Slot global.header/global.footer sengaja tidak ada di halaman ini: layout
             portal dipakai dengan `bare` => chrome situs (header/nav/footer/overlays)
             disembunyikan sebagai mode fokus form warga. Lihat LaporJabar::render(). --}}
        <x-ui.ad-slot placement="lapor.top" class="mt-6" />

        @if ($emailRedaksi)
            <p class="mt-4 text-center text-[10.5px] text-slate-500 dark:text-slate-400">
                Ada kendala? Hubungi redaksi di <a href="mailto:{{ $emailRedaksi }}" class="font-bold text-forest dark:text-gold-light hover:underline">{{ $emailRedaksi }}</a>
            </p>
        @endif
    @endif
</div>
