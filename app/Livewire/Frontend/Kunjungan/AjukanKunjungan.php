<?php

namespace App\Livewire\Frontend\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Livewire\Concerns\IsianPermohonan;
use App\Livewire\Concerns\IsianTamu;
use App\Livewire\Concerns\MenanganiAlurKunjungan;
use App\Models\Kunjungan\KontakTamu;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\PermohonanService;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.guest')]
#[Title('Ajukan Kunjungan')]
class AjukanKunjungan extends Component
{
    use IsianPermohonan, IsianTamu, MenanganiAlurKunjungan, WithFileUploads;

    #[Locked]
    public string $langkah = 'isi';

    #[Locked]
    public string $nomor = '';

    public function ajukan(PermohonanService $layanan): void
    {
        $this->validasi();

        $berhasil = $this->jalankan(function () use ($layanan): void {
            $this->batasi();
            $this->nomor = $layanan->ajukan([...$this->dataTamu(), ...$this->isi()], $this->usulan(), $this->surat)->nomor;
        });

        if ($berhasil) {
            $this->langkah = 'selesai';
        }
    }

    /** Nomor WhatsApp tidak diverifikasi, jadi pengajuan beruntun dibatasi per nomor dan per alamat IP. */
    private function batasi(): void
    {
        $batas = ['ajukan-nomor:'.KontakTamu::hashTelepon($this->telepon) => 5, 'ajukan-ip:'.request()->ip() => 20];

        foreach ($batas as $kunci => $maks) {
            if (RateLimiter::tooManyAttempts($kunci, $maks)) {
                $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);

                throw new AlurKunjunganException("Terlalu banyak permohonan. Coba lagi dalam {$menit} menit.");
            }
        }

        foreach (array_keys($batas) as $kunci) {
            RateLimiter::hit($kunci, 3600);
        }
    }

    private function validasi(): void
    {
        $this->validate([...$this->aturanTamu(), ...$this->aturanIsi(suratWajib: true), ...$this->aturanJadwal()], $this->pesanIsi());
    }

    public function render(KalenderKerja $kalender)
    {
        return view('livewire.frontend.kunjungan.ajukan-kunjungan', [
            'paling' => $kalender->tambah(now(), $kalender->batas('pengajuan'))->toDateString(),
        ]);
    }
}
