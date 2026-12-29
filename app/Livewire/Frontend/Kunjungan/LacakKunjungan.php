<?php

namespace App\Livewire\Frontend\Kunjungan;

use App\Livewire\Concerns\IsianPermohonan;
use App\Livewire\Concerns\MenanganiAlurKunjungan;
use App\Models\Kunjungan\KontakTamu;
use App\Models\Kunjungan\Kunjungan;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\KunjunganStateMachine;
use App\Services\Kunjungan\PermohonanService;
use App\Services\Kunjungan\TokenQrService;
use App\Support\Kunjungan\AturanIsian;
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
    public string $alasan_batal = '';

    #[Locked]
    public string $langkah = 'cari';

    #[Locked]
    public ?string $kunjunganId = null;

    public function mount(): void
    {
        $nomor = request()->query('nomor');
        $this->nomor = is_string($nomor) ? mb_substr($nomor, 0, 20) : '';
    }

    public function buka(): void
    {
        $this->validate(['nomor' => ['required', 'string', 'regex:/^\s*KJ-\d{4}-\d{6,}\s*$/i'], 'telepon' => ['required', 'string', AturanIsian::TELEPON]], ['telepon.regex' => 'Isi nomor WhatsApp dengan angka, minimal 8 digit.'] + $this->pesanIsi());

        // Nomor kunjungan berurutan dan mudah ditebak, jadi tebakan nomor telepon dibatasi
        // per alamat IP dan per nomor kunjungan.
        $kunciIp = 'lacak-ip:'.request()->ip();
        $kunciNomor = 'lacak-nomor:'.sha1($this->nomorRapi());

        if (RateLimiter::tooManyAttempts($kunciIp, 15) || RateLimiter::tooManyAttempts($kunciNomor, 10)) {
            session()->now('error', 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.');

            return;
        }

        $kunjungan = $this->temukan();

        if ($kunjungan === null) {
            RateLimiter::hit($kunciIp, 600);
            RateLimiter::hit($kunciNomor, 600);
            // Pesannya sama untuk nomor kunjungan yang tidak ada maupun telepon yang tidak cocok.
            $this->addError('nomor', 'Nomor kunjungan dan nomor WhatsApp tidak cocok.');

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
        $this->validate(['alasan_batal' => ['required', 'string', 'min:5', 'max:500', AturanIsian::TEKS]], $this->pesanIsi());
        $this->jalankan(fn () => $layanan->batalkan($kunjungan, $this->alasan_batal), 'Kunjungan sudah dibatalkan.');
    }

    private function nomorRapi(): string
    {
        return mb_strtoupper(trim($this->nomor));
    }

    private function temukan(): ?Kunjungan
    {
        return Kunjungan::where('nomor', $this->nomorRapi())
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
