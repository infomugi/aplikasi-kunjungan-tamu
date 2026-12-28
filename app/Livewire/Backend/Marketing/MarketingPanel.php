<?php

namespace App\Livewire\Backend\Marketing;

use App\Models\Content\WhatsappBot;
use App\Models\Core\PengaturanSitus;
use App\Models\Marketing\Kampanye;
use App\Models\Marketing\Kontak;
use App\Models\Marketing\Penerima;
use App\Models\Marketing\Pengiriman;
use App\Models\Marketing\WebhookInbox;
use App\Services\Marketing\MarketingSettings;
use App\Services\Marketing\MarketingState;
use App\Services\Marketing\WebhookInboxService;
use App\Services\WhatsappMarketingService;
use App\Support\MarketingAccess;
use Livewire\Attributes\Url;
use Livewire\Component;

class MarketingPanel extends Component
{
    #[Url(as: 'bagian')]
    public string $bagian = 'ringkasan';

    public array $settings = [];

    public bool $botAktif = false;

    public const SECTIONS = ['ringkasan' => 'Ringkasan', 'kontak' => 'Kontak', 'paket' => 'Paket Publikasi', 'kampanye' => 'Kampanye', 'pengaturan' => 'Pengaturan'];

    public function mount(): void
    {
        if (! isset(self::SECTIONS[$this->bagian])) {
            $this->bagian = 'ringkasan';
        }
        $this->settings = MarketingSettings::all();
        $this->botAktif = (bool) WhatsappBot::where('kunci', 'marketing')->value('aktif');
    }

    public function pilih(string $part): void
    {
        if (isset(self::SECTIONS[$part])) {
            $this->bagian = $part;
        }
    }

    public function simpan(): void
    {
        $data = $this->validate([
            'settings.dispatch_aktif' => 'required|boolean', 'settings.ai_aktif' => 'required|boolean',
            'settings.jam_mulai' => 'required|date_format:H:i', 'settings.jam_selesai' => 'required|date_format:H:i|after:settings.jam_mulai',
            'settings.kuota' => 'required|integer|min:1|max:500', 'settings.interval' => 'required|integer|min:60|max:3600',
            'settings.followup_1' => 'required|integer|min:1|max:30', 'settings.followup_2' => 'required|integer|gt:settings.followup_1|max:60',
            'settings.cooldown' => 'required|integer|min:1|max:365', 'settings.konteks_hari' => 'required|integer|min:1|max:90',
            'settings.batas_ai' => 'required|integer|min:1|max:100', 'settings.faq' => 'nullable|string|max:20000', 'botAktif' => 'boolean',
        ]);
        if (($this->botAktif || $data['settings']['dispatch_aktif']) && ! PengaturanSitus::ambil('wa_bot_webhook_token')) {
            WhatsappMarketingService::fail('Simpan Pengaturan Bot terlebih dahulu agar token webhook tersedia.');
        }
        PengaturanSitus::simpan('marketing_config', json_encode(array_intersect_key($data['settings'], MarketingSettings::DEFAULTS)), 'marketing');
        WhatsappBot::where('kunci', 'marketing')->update(['aktif' => $this->botAktif]);
        app(WhatsappMarketingService::class)->audit('pengaturan_disimpan', ['dispatch_aktif' => $data['settings']['dispatch_aktif'], 'bot_aktif' => $this->botAktif]);
        session()->flash('marketing_ok', 'Pengaturan marketing disimpan.');
    }

    // Otorisasi memakai render(): Livewire tidak memanggil method `boot()`
    // pada komponen, sehingga guard di sana tidak pernah berjalan.
    public function render()
    {
        MarketingAccess::authorize();
        $accepted = Pengiriman::where('jenis', 'penawaran')->whereNotNull('accepted_at')->count();
        $responded = Penerima::whereNotNull('balasan_pertama_pada')->count();
        $interested = Penerima::whereNotNull('tertarik_pada')->count();
        $agreed = Penerima::whereNotNull('kesepakatan')->count();
        $published = Penerima::whereHas('berita', fn ($q) => $q->where('status_publikasi', 'published'))->count();
        $rate = fn ($n, $d) => $d ? round($n / $d * 100, 1) : 0;
        $settings = MarketingSettings::all();

        return view('livewire.backend.marketing.panel', [
            'counts' => ['Kontak layak' => Kontak::where('status', 'aktif')->where('kelayakan', 'layak')->count(), 'Belum ditinjau' => Kontak::where('kelayakan', 'belum_ditinjau')->count(),
                'Merespons' => $responded, 'Tertarik' => $interested, 'Sepakat' => $agreed, 'Draf' => Penerima::whereHas('berita', fn ($q) => $q->where('status_publikasi', 'draft'))->count(), 'Terbit' => $published],
            'campaignCounts' => Kampanye::selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status'),
            'sendCounts' => Pengiriman::selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status'),
            'rates' => ['Respons' => $rate($responded, $accepted), 'Minat' => $rate($interested, $responded), 'Kesepakatan' => $rate($agreed, $accepted), 'Publikasi' => $rate($published, $accepted)],
            'value' => Penerima::whereNotNull('kesepakatan')->get()->sum(fn ($p) => (int) ($p->kesepakatan['harga_rupiah'] ?? 0)),
            'needsAdmin' => Penerima::where('perlu_admin', true)->where('status', 'aktif')->with(['kontak', 'kampanye', 'chat'])->latest('diperbarui_pada')->limit(25)->get(),
            'kuota' => MarketingState::kuota((int) $settings['kuota']),
            'gateway' => MarketingState::baca(MarketingState::STATUS_GATEWAY),
            'schedulerUmur' => MarketingState::umur(MarketingState::DENYUT_SCHEDULER),
            'workerUmur' => MarketingState::umur(MarketingState::DENYUT_PEKERJA),
            'workerHidup' => MarketingState::pekerjaHidup(),
            'inboxErrors' => WebhookInbox::where('status', 'gagal')->where('percobaan', '>=', WebhookInboxService::MAKS_PERCOBAAN)->count(),
            'ambigu' => Pengiriman::where('status','tidak_pasti')->count(),
            'sectionNames' => self::SECTIONS,
        ]);
    }
}
