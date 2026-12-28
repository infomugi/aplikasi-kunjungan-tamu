<?php

namespace App\Livewire\Backend\Marketing;

use App\Models\Marketing\Paket;
use App\Models\Marketing\Penerima;
use App\Models\Marketing\Pengiriman;
use App\Services\Marketing\MarketingSettings;
use App\Services\Marketing\MarketingState;
use App\Services\WhatsappMarketingPublicationService;
use App\Services\WhatsappMarketingService;
use App\Support\MarketingAccess;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Kontrol prospek (D3) yang tampil di sisi transkrip Percakapan, khusus
 * percakapan bot bertipe marketing. Enam aksi sesuai PRD §2.7.
 */
class MarketingPercakapan extends Component
{
    public string $chat = '';

    public string $alasan = '';

    public bool $formKesepakatan = false;

    public string $paketId = '';

    public string $harga = '';

    public bool $menyimpang = false;

    public string $alasanSesuai = '';

    public bool $formBlokir = false;

    public bool $formBalasan = false;

    public ?array $draft = null;

    public string $balasan = '';

    public const TAHAP = [
        'baru' => 'Baru', 'dihubungi' => 'Dihubungi', 'merespons' => 'Merespons',
        'tertarik' => 'Tertarik', 'sepakat' => 'Sepakat', 'mengumpulkan_bahan' => 'Mengumpulkan bahan',
        'draf' => 'Draf', 'terbit' => 'Terbit', 'tidak_berminat' => 'Tidak berminat', 'dibatalkan' => 'Dibatalkan',
    ];

    /** Penerima milik percakapan ini; `chat` dari browser selalu diverifikasi ulang. */
    private function penerima(): ?Penerima
    {
        if (! is_string($this->chat) || $this->chat === '' || ! Str::isUuid($this->chat)) {
            return null;
        }

        return app(WhatsappMarketingService::class)->penerimaUntukChat($this->chat);
    }

    public function ambilAlih(): void
    {
        $p = $this->penerima();
        $this->guard($p);
        app(WhatsappMarketingService::class)->handover($p->id, false, 'Diambil alih admin dari panel percakapan.');
        $this->reset('alasan');
    }

    public function aktifkanAi(): void
    {
        $p = $this->penerima();
        $this->guard($p);
        app(WhatsappMarketingService::class)->handover($p->id, true);
    }

    public function tandaiTertarik(): void
    {
        $p = $this->penerima();
        $this->guard($p);
        app(WhatsappMarketingService::class)->tandaiTertarik($p->id);
    }

    public function tidakBerminat(): void
    {
        $p = $this->penerima();
        $this->guard($p);
        $alasan = trim($this->alasan) !== '' ? trim($this->alasan) : 'Ditandai admin dari panel percakapan.';
        app(WhatsappMarketingService::class)->tidakBerminat($p->id, $alasan);
        $this->reset('alasan', 'formBlokir');
    }

    public function janganHubungi(): void
    {
        $p = $this->penerima();
        $this->guard($p);
        app(WhatsappMarketingService::class)->stop($p->kontak, 'Dihentikan admin dari panel percakapan.');
        $this->reset('alasan', 'formBlokir');
    }

    public function bukaBlokir(): void
    {
        $p = $this->penerima();
        $this->guard($p);
        $this->validate(['alasan' => 'required|string|max:500']);
        app(WhatsappMarketingService::class)->cabutBlokir($p->kontak_id, trim($this->alasan));
        $this->reset('alasan', 'formBlokir');
    }

    public function bukaFormKesepakatan(): void
    {
        $p = $this->penerima();
        $this->guard($p);
        if ($p->status !== 'aktif') {
            WhatsappMarketingService::fail('Pendekatan sudah selesai.');
        }
        $kesepakatan = $p->kesepakatan ?: [];
        $this->paketId = (string) ($kesepakatan['paket_id'] ?? $p->kampanye?->paket_id ?? '');
        $this->harga = (string) ($kesepakatan['harga_rupiah'] ?? '');
        $this->menyimpang = (bool) ($kesepakatan['menyimpang'] ?? false);
        $this->alasanSesuai = (string) ($kesepakatan['alasan'] ?? '');
        $this->formKesepakatan = true;
    }

    public function simpanKesepakatan(): void
    {
        $p = $this->penerima();
        $this->guard($p);
        $this->validate([
            'paketId' => 'nullable|uuid|exists:portal_marketing_paket,id',
            'harga' => 'required|integer|min:0|max:999999999999',
            'menyimpang' => 'boolean',
            'alasanSesuai' => 'nullable|string|max:500',
        ]);
        app(WhatsappMarketingService::class)->konfirmasiKesepakatan(
            $p->id,
            $this->paketId !== '' ? $this->paketId : null,
            (int) $this->harga,
            $this->menyimpang,
            $this->alasanSesuai !== '' ? $this->alasanSesuai : null
        );
        $this->formKesepakatan = false;
    }

    public function pratinjauDraf(): void
    {
        $p = $this->penerima();
        $this->guard($p);
        $this->draft = app(WhatsappMarketingPublicationService::class)->preview($p);
    }

    public function simpanDraf(): void
    {
        $p = $this->penerima();
        $this->guard($p);
        if (! is_array($this->draft)) {
            WhatsappMarketingService::fail('Buat pratinjau draf terlebih dahulu.');
        }
        app(WhatsappMarketingPublicationService::class)->save($p->id, $this->draft);
        $this->draft = null;
    }

    public function kirimUlang(string $pengirimanId): void
    {
        $p = $this->penerima();
        $this->guard($p);
        abort_unless(Pengiriman::whereKey($pengirimanId)->where('penerima_id', $p->id)->exists(), 404);
        app(WhatsappMarketingService::class)->retryManual($pengirimanId);
    }

    /**
     * Balasan admin (jenis `balasan_admin`). Nomor tujuan TIDAK pernah diambil
     * dari isian bebas: selalu kontak di balik penerima percakapan ini, dan
     * gerbang `assertLayakKirim()` memeriksa ulang kelayakannya di server.
     */
    public function kirimBalasan(): void
    {
        $p = $this->penerima();
        $this->guard($p);
        $data = $this->validate(['balasan' => 'required|string|max:4000']);
        app(WhatsappMarketingService::class)->manual($p, trim($data['balasan']));
        $this->balasan = '';
        session()->flash('marketing_ok', 'Balasan admin masuk antrean kirim.');
    }

    private function guard(?Penerima $p): void
    {
        if (! $p) {
            abort(404);
        }
        if (! $p->chat?->bot?->adalahMarketing()) {
            abort(404);
        }
    }

    // Otorisasi memakai render(): Livewire tidak memanggil method `boot()`
    // pada komponen, sehingga guard di sana tidak pernah berjalan.
    public function render()
    {
        MarketingAccess::authorize();
        $p = $this->penerima();
        if ($p && ! $p->chat?->bot?->adalahMarketing()) {
            $p = null;
        }
        $aktif = (bool) ($p && $p->status === 'aktif');

        return view('livewire.backend.marketing.percakapan', [
            'p' => $p,
            'kontak' => $p?->kontak,
            'aktif' => $aktif,
            'diblokir' => $p?->kontak?->status === 'jangan_hubungi',
            'pakets' => Paket::where('status', 'aktif')->orderBy('nama')->get(),
            'pengiriman' => $p ? Pengiriman::where('penerima_id', $p->id)->orderByDesc('dibuat_pada')->limit(6)->get() : collect(),
            'hargaPaket' => $p?->kampanye?->paket?->harga ? 'Rp '.number_format((int) $p->kampanye->paket->harga, 0, ',', '.') : null,
            'tahapLabel' => self::TAHAP[$p?->tahap ?? ''] ?? (string) $p?->tahap,
            'bateraiAi' => $p ? MarketingState::kuota((int) MarketingSettings::all()['batas_ai'], 'ai:'.$p->kontak_id)['sisa'] : null,
        ]);
    }
}
