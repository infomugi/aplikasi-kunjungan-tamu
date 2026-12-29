<?php

namespace App\Livewire\Backend\Auth;

use App\Models\Core\Pengguna;
use App\Services\Keamanan\DuaFaktorService;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Verifikasi Dua Langkah')]
class VerifikasiDuaFaktor extends Component
{
    public string $kode = '';

    public function mount()
    {
        $pengguna = $this->pengguna();

        if (! $pengguna->dua_faktor_aktif_pada || session(DuaFaktorService::SESI) === $pengguna->getKey()) {
            return redirect()->route('admin.dashboard');
        }
    }

    public function periksa(DuaFaktorService $layanan)
    {
        $pengguna = $this->pengguna();
        $kunci = 'dua-faktor:'.$pengguna->getKey();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $this->addError('kode', 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.');

            return null;
        }

        RateLimiter::hit($kunci, 300);

        if (! $layanan->verifikasi($pengguna, $this->kode)) {
            $this->reset('kode');
            $this->addError('kode', 'Kode salah atau sudah dipakai. Tunggu kode berikutnya lalu coba lagi.');

            return null;
        }

        RateLimiter::clear($kunci);
        session()->regenerate();
        session()->put(DuaFaktorService::SESI, $pengguna->getKey());

        return $this->redirectIntended(default: route('admin.dashboard'), navigate: false);
    }

    private function pengguna(): Pengguna
    {
        return session()->has('impersonator_id')
            ? Pengguna::findOrFail(session('impersonator_id'))
            : auth()->user();
    }

    public function render()
    {
        return view('livewire.backend.auth.verifikasi-dua-faktor');
    }
}
