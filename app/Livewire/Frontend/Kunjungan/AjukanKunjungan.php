<?php

namespace App\Livewire\Frontend\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Livewire\Concerns\IsianPermohonan;
use App\Livewire\Concerns\IsianTamu;
use App\Livewire\Concerns\MenanganiAlurKunjungan;
use App\Models\Kunjungan\KontakTamu;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\PermohonanService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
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

    /** Tahap pengisian: 1 identitas, 2 rencana, 3 berkas dan persetujuan. */
    #[Locked]
    public int $tahap = 1;

    #[Locked]
    public string $nomor = '';

    public function lanjut(): void
    {
        if ($this->tahap < 3) {
            $this->validate($this->aturanTahap($this->tahap), $this->pesanIsi());
            $this->pindah($this->tahap + 1);
        }
    }

    public function kembali(): void
    {
        $this->resetErrorBag();
        $this->pindah(max(1, $this->tahap - 1));
    }

    public function ajukan(PermohonanService $layanan): void
    {
        try {
            $this->validate(array_merge(...array_map($this->aturanTahap(...), [1, 2, 3])), $this->pesanIsi());
        } catch (ValidationException $e) {
            $this->tahap = $this->tahapGalat(array_keys($e->errors()));

            throw $e;
        }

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

    private function aturanTahap(int $tahap): array
    {
        $tamu = $this->aturanTamu();
        $isi = $this->aturanIsi(suratWajib: true);

        return match ($tahap) {
            1 => Arr::except($tamu, 'setuju'),
            2 => [...Arr::except($isi, 'surat'), ...$this->aturanJadwal()],
            default => ['surat' => $isi['surat'], 'setuju' => $tamu['setuju']],
        };
    }

    /** @param  array<int, string>  $isian */
    private function tahapGalat(array $isian): int
    {
        foreach ([1, 2] as $tahap) {
            if (array_intersect($isian, array_keys($this->aturanTahap($tahap))) !== []) {
                return $tahap;
            }
        }

        return 3;
    }

    /** Fokus ke judul tahap, supaya pembaca layar dan layar kecil mulai dari atas kartu. */
    private function pindah(int $tahap): void
    {
        $this->tahap = $tahap;
        $this->js("setTimeout(() => { const el = document.getElementById('judul-tahap'); el?.focus({ preventScroll: true }); el?.closest('form')?.scrollIntoView({ block: 'nearest' }); if (el && el.getBoundingClientRect().top < 0) el.closest('form').scrollIntoView(); }, 50)");
    }

    /** @return array<string, string> */
    private function ringkasan(): array
    {
        $jadwal = collect(rescue(fn () => $this->usulan(), [], false))->map(fn (array $j) => $j[0]->locale('id')->isoFormat('dddd, D MMMM Y, HH.mm').' sampai '.$j[1]->format('H.i').' WIB');

        return array_filter([
            'Instansi' => $this->instansi,
            'Penanggung jawab' => $this->nama,
            'Nomor WhatsApp' => $this->telepon,
            'Topik' => $this->topik,
            'Rombongan' => $this->jumlah.' orang',
            'Jadwal pertama' => $jadwal[0] ?? '',
            'Jadwal kedua' => $jadwal[1] ?? '',
        ]);
    }

    public function render(KalenderKerja $kalender)
    {
        return view('livewire.frontend.kunjungan.ajukan-kunjungan', [
            'ringkasan' => $this->langkah === 'isi' && $this->tahap === 3 ? $this->ringkasan() : [],
            'paling' => $kalender->tambah(now(), $kalender->batas('pengajuan'))->toDateString(),
        ]);
    }
}
