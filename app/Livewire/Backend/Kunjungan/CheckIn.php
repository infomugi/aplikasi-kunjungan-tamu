<?php

namespace App\Livewire\Backend\Kunjungan;

use App\Livewire\Concerns\MenanganiAlurKunjungan;
use App\Models\Kunjungan\Jadwal;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Services\Kunjungan\JadwalService;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\TokenQrService;
use App\Support\Kunjungan\AksesKunjungan;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Check-in Tamu')]
class CheckIn extends Component
{
    use MenanganiAlurKunjungan;

    #[Locked]
    public ?string $jadwalId = null;

    public $jumlah = 1;
    public string $alasan = '';

    public function boot(): void
    {
        abort_unless(auth()->user() && AksesKunjungan::punyaPeran(auth()->user(), Penugasan::RESEPSIONIS), 404);
    }

    /** Dipanggil pemindai. Isi QR hanya token, tetapi alamat undangan juga diterima. */
    public function pindai(string $isi, TokenQrService $token): void
    {
        $isi = trim(basename(parse_url(mb_substr($isi, 0, 500), PHP_URL_PATH) ?: ''));
        $jadwal = $token->cari($isi);

        if ($jadwal === null || ! auth()->user()->can('layani', $jadwal->kunjungan)) {
            session()->now('error', 'Undangan tidak berlaku untuk hari ini atau sudah diganti. Cari nomor kunjungan di daftar.');

            return;
        }

        $this->pilih($jadwal->getKey());

        if ($jadwal->kehadiran) {
            $this->batal();
            session()->now('pesan', 'Tamu ini sudah check-in pukul '.$jadwal->kehadiran->masuk->timezone(KalenderKerja::ZONA)->format('H.i').'.');
        }
    }

    public function pilih(string $jadwalId): void
    {
        $jadwal = $this->jadwal($jadwalId);
        $this->jadwalId = $jadwal->getKey();
        $this->jumlah = $jadwal->kunjungan->jumlah_rencana;
    }

    public function batal(): void
    {
        $this->reset('jadwalId', 'jumlah');
    }

    public function checkIn(JadwalService $layanan): void
    {
        abort_if($this->jadwalId === null, 404);
        $this->validate(['jumlah' => 'required|integer|min:1|max:1000'], ['jumlah.*' => 'Isi angka 1 sampai 1000.']);

        if ($this->jalankan(fn () => $layanan->checkIn($this->jadwal($this->jadwalId), auth()->user(), (int) $this->jumlah), 'Check-in berhasil.')) {
            $this->batal();
        }
    }

    public function checkOut(string $kunjunganId, JadwalService $layanan): void
    {
        $this->validate(['alasan' => 'nullable|string|max:500']);

        if ($this->jalankan(fn () => $layanan->checkOut($this->kunjungan($kunjunganId), auth()->user(), $this->alasan), 'Check-out berhasil.')) {
            $this->reset('alasan');
        }
    }

    public function tidakHadir(string $kunjunganId, JadwalService $layanan): void
    {
        $this->jalankan(fn () => $layanan->tidakHadir($this->kunjungan($kunjunganId), auth()->user()), 'Kunjungan ditandai tidak hadir.');
    }

    private function jadwal(string $id): Jadwal
    {
        return Jadwal::with('kunjungan.instansi', 'kunjungan.kontak', 'ruang')->where('aktif', true)
            ->whereHas('kunjungan', fn ($q) => $q->terlihatOleh(auth()->user()))->findOrFail($id);
    }

    private function kunjungan(string $id): Kunjungan
    {
        return Kunjungan::terlihatOleh(auth()->user())->findOrFail($id);
    }

    public function render()
    {
        $hariIni = today(KalenderKerja::ZONA);

        return view('livewire.backend.kunjungan.check-in', [
            'dipilih' => $this->jadwalId ? $this->jadwal($this->jadwalId) : null,
            'daftar' => Jadwal::with('kunjungan.instansi', 'kunjungan.kontak', 'ruang', 'kehadiran')->where('aktif', true)
                ->whereHas('kunjungan', fn ($q) => $q->terlihatOleh(auth()->user())->whereIn('status', ['DIJADWALKAN', 'BERLANGSUNG']))
                ->orderBy('mulai')->get(),
            'awalHari' => $hariIni,
        ]);
    }
}
