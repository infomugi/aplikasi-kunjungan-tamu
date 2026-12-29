<?php

namespace App\Livewire\Backend\Auth;

use App\Services\Keamanan\DuaFaktorService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Atur Verifikasi Dua Langkah')]
class AturDuaFaktor extends Component
{
    private const CALON = 'dua_faktor_calon';

    public string $kode = '';
    public string $kata_sandi = '';

    /** Dijalankan pada setiap permintaan, termasuk pembaruan Livewire. */
    public function boot(): void
    {
        abort_if(session()->has('impersonator_id'), 403, 'Tidak tersedia saat impersonasi.');
    }

    public function mount(DuaFaktorService $layanan)
    {
        if ($this->aktif()) {
            return session(DuaFaktorService::SESI) === auth()->id() ? null : redirect()->route('admin.2fa.verifikasi');
        }

        if (! session()->has(self::CALON)) {
            session()->put(self::CALON, Crypt::encryptString($layanan->buatRahasia()));
        }
    }

    public function aktifkan(DuaFaktorService $layanan)
    {
        abort_if($this->aktif() || ! session()->has(self::CALON), 403);

        if (! $this->sandiBenar()) {
            return null;
        }

        if (! $layanan->aktifkan(auth()->user(), Crypt::decryptString(session(self::CALON)), $this->kode)) {
            $this->addError('kode', 'Kode tidak cocok. Pastikan jam ponsel Anda tepat.');

            return null;
        }

        session()->forget(self::CALON);
        session()->regenerate();
        session()->put(DuaFaktorService::SESI, auth()->id());
        session()->flash('pesan_profil', 'Verifikasi dua langkah sudah aktif.');

        return $this->redirectRoute('admin.profil');
    }

    public function nonaktifkan(DuaFaktorService $layanan)
    {
        abort_unless($this->aktif() && session(DuaFaktorService::SESI) === auth()->id(), 403);

        if (! $this->sandiBenar()) {
            return null;
        }

        $layanan->reset(auth()->user());
        session()->forget(DuaFaktorService::SESI);

        return $this->redirectRoute('admin.2fa.atur');
    }

    private function sandiBenar(): bool
    {
        $kunci = 'dua-faktor-sandi:'.auth()->id();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $this->addError('kata_sandi', 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.');

            return false;
        }

        $benar = Hash::check($this->kata_sandi, auth()->user()->kata_sandi);
        $this->reset('kata_sandi');

        if (! $benar) {
            RateLimiter::hit($kunci, 300);
            $this->addError('kata_sandi', 'Kata sandi salah.');
        } else {
            RateLimiter::clear($kunci);
        }

        return $benar;
    }

    private function aktif(): bool
    {
        return auth()->user()->dua_faktor_aktif_pada !== null;
    }

    public function render(DuaFaktorService $layanan)
    {
        $rahasia = ! $this->aktif() && session()->has(self::CALON) ? Crypt::decryptString(session(self::CALON)) : null;

        return view('livewire.backend.auth.atur-dua-faktor', [
            'aktif' => $this->aktif(),
            'rahasia' => $rahasia,
            'qr' => $rahasia ? $layanan->qrSvg(auth()->user(), $rahasia) : null,
        ]);
    }
}
