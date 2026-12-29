<?php

namespace App\Livewire\Frontend\Kunjungan;

use App\Livewire\Concerns\IsianPermohonan;
use App\Livewire\Concerns\IsianTamu;
use App\Livewire\Concerns\MenanganiAlurKunjungan;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\OtpTamuService;
use App\Services\Kunjungan\PermohonanService;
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

    public string $kode = '';

    public function kirimKode(OtpTamuService $otp, PermohonanService $layanan): void
    {
        $this->validasi();

        $terkirim = $this->jalankan(function () use ($otp, $layanan): void {
            $layanan->periksaUsulan($this->usulan());
            $otp->kirim($this->telepon, $this->email ?: null, 'ajukan');
        }, 'Kode verifikasi sudah dikirim.');

        if ($terkirim) {
            $this->langkah = 'kode';
            $this->reset('kode');
        }
    }

    public function kembali(): void
    {
        $this->langkah = 'isi';
    }

    public function ajukan(OtpTamuService $otp, PermohonanService $layanan): void
    {
        abort_unless($this->langkah === 'kode', 409);
        $this->validasi();

        if (! $otp->periksa($this->telepon, 'ajukan', $this->kode)) {
            $this->addError('kode', 'Kode salah atau sudah kedaluwarsa.');

            return;
        }

        $berhasil = $this->jalankan(function () use ($layanan): void {
            $this->nomor = $layanan->ajukan([...$this->dataTamu(), ...$this->isi()], $this->usulan(), $this->surat)->nomor;
        });
        $this->langkah = $berhasil ? 'selesai' : 'isi';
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
