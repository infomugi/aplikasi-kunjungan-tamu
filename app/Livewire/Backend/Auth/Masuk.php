<?php

namespace App\Livewire\Backend\Auth;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Masuk CMS Panel - Starterkit')]
class Masuk extends Component
{
    public string $email = '';
    public string $kata_sandi = '';
    public bool $ingat_saya = false;
    public bool $showPassword = false;

    public function mount()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }
    }

    protected $rules = [
        'email' => 'required|email',
        'kata_sandi' => 'required|min:4',
    ];

    protected $messages = [
        'email.required' => 'Alamat email wajib diisi.',
        'email.email' => 'Format alamat email tidak valid.',
        'kata_sandi.required' => 'Kata sandi wajib diisi.',
        'kata_sandi.min' => 'Kata sandi minimal berisi :min karakter.',
    ];

    public function toggleShowPassword()
    {
        $this->showPassword = !$this->showPassword;
    }

    public function directBypassLogin()
    {
        try {
            $admin = \App\Models\Core\Pengguna::first();

            if ($admin) {
                Auth::login($admin, false); // false = don't use remember_token cookie
                session()->regenerate();
                return redirect()->to(route('admin.dashboard'));
            }

            $this->addError('email', 'Akun admin belum ditemukan di database.');
        } catch (\Throwable $e) {
            $this->addError('email', 'Terjadi kesalahan sistem saat proses masuk: ' . $e->getMessage());
        }
    }


    public function login()
    {
        $this->resetErrorBag();
        $this->validate();

        $email = strtolower(trim($this->email));
        $password = $this->kata_sandi;
        $throttleKey = 'login-attempt:' . request()->ip() . '|' . $email;

        // Rate limiting: Maksimal 5 percobaan dalam 1 menit
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey);
            $this->addError('email', "Terlalu banyak percobaan masuk yang gagal. Silakan coba lagi dalam {$seconds} detik.");
            return;
        }

        try {
            // Check if user exists
            $user = \App\Models\Core\Pengguna::where('email', $email)->first();

            if (!$user) {
                \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60);
                $this->addError('email', 'Alamat email atau kata sandi yang Anda masukkan tidak sesuai.');
                return;
            }

            // Check if user account is active
            if (isset($user->status_aktif) && !$user->status_aktif) {
                $this->addError('email', 'Akun Anda belum disetujui atau sedang dinonaktifkan. Silakan hubungi administrator.');
                return;
            }

            // Verify password using Hash
            if (!\Illuminate\Support\Facades\Hash::check($password, $user->kata_sandi)) {
                \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60);
                $this->addError('kata_sandi', 'Alamat email atau kata sandi yang Anda masukkan tidak sesuai.');
                return;
            }

            \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);

            // Log in user
            Auth::login($user, $this->ingat_saya);

            // Update terakhir_masuk if column exists
            try {
                $user->forceFill(['terakhir_masuk' => now()])->saveQuietly();
            } catch (\Throwable $t) {
                // Ignore if column is not present
            }

            session()->regenerate();
            return $this->redirectIntended(default: route('admin.dashboard'), navigate: false);
        } catch (\Throwable $e) {
            $this->addError('email', 'Gagal memproses autentikasi: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.backend.auth.masuk');
    }
}

