<?php

namespace App\Livewire\Frontend\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Livewire\Concerns\IsianPermohonan;
use App\Livewire\Concerns\MenanganiAlurKunjungan;
use App\Models\Kunjungan\KontakTamu;
use App\Models\Kunjungan\Kunjungan;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\KunjunganStateMachine;
use App\Services\Kunjungan\OtpTamuService;
use App\Services\Kunjungan\PermohonanService;
use App\Services\Kunjungan\TokenQrService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Tamu hanya melihat status, catatan yang ditujukan kepadanya, dan jadwal. */
#[Layout('components.layouts.guest')]
#[Title('Lacak Kunjungan')]
class LacakKunjungan extends Component
{
    use IsianPermohonan, MenanganiAlurKunjungan, WithFileUploads;

    public string $nomor = '';
    public string $telepon = '';
    public string $kode = '';
    public string $alasan_batal = '';

    #[Locked]
    public string $langkah = 'cari';

    #[Locked]
    public ?string $kunjunganId = null;

    public function kirimKode(OtpTamuService $otp): void
    {
        $this->validate(['nomor' => 'required|string|max:20', 'telepon' => 'required|string|max:20'], $this->pesanIsi());
        $kunci = 'lacak-ip:'.request()->ip();

        if (RateLimiter::tooManyAttempts($kunci, 15)) {
            session()->now('error', 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.');

            return;
        }

        RateLimiter::hit($kunci, 600);
        $kunjungan = $this->temukan();

        // Jawaban dan lama prosesnya dibuat sama untuk nomor yang tidak cocok, supaya
        // keberadaan data tidak bisa ditebak. Pengiriman dilakukan setelah respons.
        if ($kunjungan !== null) {
            $telepon = $this->telepon;
            defer(function () use ($otp, $telepon, $kunjungan): void {
                try {
                    $otp->kirim($telepon, $kunjungan->kontak()->first()?->email, 'lacak');
                } catch (AlurKunjunganException $e) {
                    Log::warning('Kode lacak tidak terkirim: '.$e->getMessage());
                }
            });
        }

        $this->langkah = 'kode';
        $this->reset('kode');
        session()->now('pesan', 'Jika nomor kunjungan dan telepon cocok, kode verifikasi segera dikirim.');
    }

    public function buka(OtpTamuService $otp): void
    {
        $kunjungan = $this->temukan();

        if ($this->langkah !== 'kode' || $kunjungan === null || ! $otp->periksa($this->telepon, 'lacak', $this->kode)) {
            $this->addError('kode', 'Kode salah atau sudah kedaluwarsa.');

            return;
        }

        $this->kunjunganId = $kunjungan->getKey();
        $this->langkah = 'lihat';
        $this->topik = $kunjungan->topik;
        $this->tujuan = $kunjungan->tujuan;
        $this->jumlah = $kunjungan->jumlah_rencana;

        foreach ($kunjungan->usulanJadwal()->where('pengusul', 'tamu')->get()->values() as $i => $u) {
            $mulai = $u->mulai->timezone(KalenderKerja::ZONA);
            $this->jadwal[$i] = ['tanggal' => $mulai->toDateString(), 'mulai' => $mulai->format('H:i'), 'selesai' => $u->selesai->timezone(KalenderKerja::ZONA)->format('H:i')];
        }
    }

    public function ulangi(): void
    {
        $this->reset();
        $this->resetErrorBag();
    }

    public function perbaiki(PermohonanService $layanan): void
    {
        $kunjungan = $this->milikTamu();
        $this->validate([...$this->aturanIsi(suratWajib: false), ...$this->aturanJadwal()], $this->pesanIsi());

        if ($this->jalankan(fn () => $layanan->perbaiki($kunjungan, $this->isi(), $this->usulan(), $this->surat), 'Perbaikan sudah dikirim dan akan diperiksa kembali.')) {
            $this->surat = null;
        }
    }

    public function batalkan(PermohonanService $layanan): void
    {
        $kunjungan = $this->milikTamu();
        $this->validate(['alasan_batal' => 'required|string|min:5|max:500'], $this->pesanIsi());
        $this->jalankan(fn () => $layanan->batalkan($kunjungan, $this->alasan_batal), 'Kunjungan sudah dibatalkan.');
    }

    private function temukan(): ?Kunjungan
    {
        return Kunjungan::where('nomor', mb_strtoupper(trim($this->nomor)))
            ->whereHas('kontak', fn ($q) => $q->where('telepon_hash', KontakTamu::hashTelepon($this->telepon)))->first();
    }

    private function milikTamu(): Kunjungan
    {
        abort_unless($this->langkah === 'lihat' && $this->kunjunganId !== null, 404);

        return Kunjungan::findOrFail($this->kunjunganId);
    }

    public function render(TokenQrService $token, KalenderKerja $kalender)
    {
        $kunjungan = $this->kunjunganId ? Kunjungan::with('instansi', 'jadwalAktif.ruang')->find($this->kunjunganId) : null;
        $catatan = $kunjungan && in_array($kunjungan->status, ['PERLU_PERBAIKAN', 'DITOLAK'], true)
            ? $kunjungan->riwayat()->where('ke', $kunjungan->status)->reorder()->latest('dibuat_pada')->latest('id')->value('alasan') : null;

        return view('livewire.frontend.kunjungan.lacak-kunjungan', [
            'kunjungan' => $kunjungan,
            'catatan' => $catatan,
            'bisaBatal' => $kunjungan && KunjunganStateMachine::bisa($kunjungan, 'DIBATALKAN'),
            'undangan' => $kunjungan?->status === 'DIJADWALKAN' && $kunjungan->jadwalAktif
                ? route('kunjungan.undangan', $token->token($kunjungan->jadwalAktif->getKey())) : null,
            'paling' => $kalender->tambah(now(), $kalender->batas('pengajuan'))->toDateString(),
        ]);
    }
}
