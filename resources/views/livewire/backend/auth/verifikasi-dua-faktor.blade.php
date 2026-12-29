<div class="min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-sm bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <h1 class="text-xl font-bold text-slate-900">Verifikasi dua langkah</h1>
        <p class="text-sm text-slate-600 mt-1">Masukkan 6 digit kode dari aplikasi autentikator di ponsel Anda.</p>

        <form wire:submit="periksa" class="mt-5 space-y-4">
            <div>
                <label for="kode" class="block text-sm font-semibold text-slate-700 mb-1.5">Kode</label>
                <x-form.input name="kode" size="lg" wire:model="kode" inputmode="numeric" autocomplete="one-time-code" maxlength="7" autofocus required />
                @error('kode') <p role="alert" class="text-sm text-rose-600 mt-1.5">{{ $message }}</p> @enderror
            </div>
            <x-form.button type="submit" class="w-full justify-center" loading-target="periksa">Lanjutkan</x-form.button>
        </form>

        <form method="POST" action="{{ route('admin.keluar') }}" class="mt-5 text-center">
            @csrf
            <button type="submit" class="text-sm text-slate-600 hover:underline cursor-pointer">Keluar dan masuk dengan akun lain</button>
        </form>
        <p class="text-xs text-slate-500 mt-4 text-center">Kehilangan ponsel? Hubungi admin sistem untuk mereset 2FA.</p>
    </div>
</div>
