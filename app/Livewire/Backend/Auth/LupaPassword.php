<?php

namespace App\Livewire\Backend\Auth;

use App\Models\Core\Pengguna;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Reset kata sandi lewat tautan bertoken yang dikirim ke email pemilik akun.
 * Token memakai broker bawaan Laravel (tabel password_reset_tokens, 60 menit).
 */
#[Layout('components.layouts.guest')]
#[Title('Lupa Password - Starterkit CMS')]
class LupaPassword extends Component
{
    public string $email = '';
    public string $kata_sandi_baru = '';
    public string $konfirmasi_kata_sandi = '';
    public bool $isSuccess = false;
    public bool $showPassword = false;

    #[Locked]
    public string $token = '';

    public function mount()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        if (request()->routeIs('admin.reset-password')) {
            $this->token = (string) request()->query('token', '');
            $this->email = (string) request()->query('email', '');
        }
    }

    public function toggleShowPassword(): void
    {
        $this->showPassword = ! $this->showPassword;
    }

    public function kirimTautan(): void
    {
        $this->resetErrorBag();
        $this->validate(['email' => 'required|email'], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        if ($this->terlaluSering('reset-tautan:'.request()->ip())) {
            return;
        }

        try {
            Password::sendResetLink(['email' => strtolower(trim($this->email))]);
        } catch (\Throwable $e) {
            Log::error('Email reset kata sandi gagal dikirim: '.$e->getMessage());
        }

        // Jawaban sama untuk semua email, supaya daftar akun tidak bisa ditebak.
        session()->flash('status', 'Jika email tersebut terdaftar, tautan untuk membuat kata sandi baru sudah dikirim. Tautan berlaku 60 menit.');
    }

    public function resetPassword(): void
    {
        $this->resetErrorBag();
        $this->validate([
            'email' => 'required|email',
            'kata_sandi_baru' => 'required|min:8|same:konfirmasi_kata_sandi',
            'konfirmasi_kata_sandi' => 'required',
        ], [
            'email.required' => 'Tautan tidak lengkap. Minta tautan baru.',
            'email.email' => 'Tautan tidak lengkap. Minta tautan baru.',
            'kata_sandi_baru.required' => 'Kata sandi baru wajib diisi.',
            'kata_sandi_baru.min' => 'Kata sandi baru minimal berisi :min karakter.',
            'kata_sandi_baru.same' => 'Konfirmasi kata sandi tidak cocok.',
            'konfirmasi_kata_sandi.required' => 'Konfirmasi kata sandi wajib diisi.',
        ]);

        if ($this->terlaluSering('reset-sandi:'.request()->ip())) {
            return;
        }

        $status = Password::reset([
            'email' => strtolower(trim($this->email)),
            'token' => $this->token,
            'password' => $this->kata_sandi_baru,
        ], function (Pengguna $pengguna, string $kataSandi): void {
            $pengguna->forceFill(['kata_sandi' => $kataSandi, 'remember_token' => Str::random(60)])->save();

            // Keluarkan semua sesi lama akun ini.
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $pengguna->getKey())->delete();
            }
        });

        $this->reset(['kata_sandi_baru', 'konfirmasi_kata_sandi']);

        if ($status !== Password::PASSWORD_RESET) {
            $this->addError('email', 'Tautan tidak berlaku atau sudah kedaluwarsa. Minta tautan baru.');

            return;
        }

        $this->token = '';
        $this->isSuccess = true;
        session()->flash('status', 'Kata sandi berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.');
    }

    private function terlaluSering(string $kunci): bool
    {
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $this->addError('email', 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.');

            return true;
        }

        RateLimiter::hit($kunci, 300);

        return false;
    }

    public function render()
    {
        return view('livewire.backend.auth.lupa-password');
    }
}
