<div class="min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <h1 class="text-xl font-bold text-slate-900">Verifikasi dua langkah</h1>

        @if($aktif)
            <p class="text-sm text-slate-600 mt-1">2FA aktif untuk akun ini. Masukkan kata sandi bila ingin menonaktifkannya, misalnya saat berganti ponsel.</p>
            <form wire:key="form-nonaktifkan" wire:submit="nonaktifkan" class="mt-5 space-y-4">
                <div>
                    <label for="kata_sandi" class="block text-sm font-semibold text-slate-700 mb-1.5">Kata sandi</label>
                    <x-form.input name="kata_sandi" type="password" wire:model="kata_sandi" autocomplete="current-password" required />
                    @error('kata_sandi') <p role="alert" class="text-sm text-rose-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <x-form.button type="submit" variant="danger" class="w-full justify-center" loading-target="nonaktifkan">Nonaktifkan 2FA</x-form.button>
            </form>
        @else
            <p class="text-sm text-slate-600 mt-1">Pindai kode QR dengan aplikasi autentikator, misalnya Google Authenticator, lalu masukkan kode yang muncul.</p>

            <div class="flex justify-center my-5" role="img" aria-label="Kode QR untuk aplikasi autentikator">{!! $qr !!}</div>
            <p class="text-xs text-slate-600 text-center">Tidak bisa memindai? Ketik kunci ini:</p>
            <p class="font-mono text-sm text-slate-900 text-center break-all mt-1">{{ trim(chunk_split($rahasia, 4, ' ')) }}</p>

            <form wire:key="form-aktifkan" wire:submit="aktifkan" class="mt-5 space-y-4">
                <div>
                    <label for="kode" class="block text-sm font-semibold text-slate-700 mb-1.5">Kode 6 digit</label>
                    <x-form.input name="kode" wire:model="kode" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required />
                    @error('kode') <p role="alert" class="text-sm text-rose-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="kata_sandi" class="block text-sm font-semibold text-slate-700 mb-1.5">Kata sandi akun</label>
                    <x-form.input name="kata_sandi" type="password" wire:model="kata_sandi" autocomplete="current-password" required />
                    @error('kata_sandi') <p role="alert" class="text-sm text-rose-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <x-form.button type="submit" class="w-full justify-center" loading-target="aktifkan">Aktifkan 2FA</x-form.button>
            </form>
        @endif

        @if($aktif || ! config('kunjungan.wajib_2fa'))
            <a href="{{ route('admin.profil') }}" class="block text-center text-sm text-slate-600 hover:underline mt-5">Kembali ke profil</a>
        @endif
    </div>
</div>
