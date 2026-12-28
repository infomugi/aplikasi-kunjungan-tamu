<?php

namespace App\Livewire\Backend\Marketing;

use App\Models\Marketing\Kampanye;
use App\Models\Marketing\Kontak;
use App\Models\Marketing\Paket;
use App\Models\Marketing\Penerima;
use App\Services\Marketing\MarketingSettings;
use App\Services\Marketing\MarketingState;
use App\Services\WhatsappMarketingAiService;
use App\Services\WhatsappMarketingPublicationService;
use App\Services\WhatsappMarketingService;
use App\Support\MarketingAccess;
use App\Support\TautanPublik;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Kampanye marketing: daftar, wizard empat tahap (PRD §2.5), pemantauan,
 * kontrol status, dan aksi publikasi (pratinjau draf / simpan sebagai draf).
 */
class MarketingKampanye extends Component
{
    use WithPagination;

    #[Url(as: 'kampanye')]
    public ?string $kampanyeId = null;

    public int $langkah = 1;

    public array $form = [];

    public ?string $editId = null;

    public bool $menyusun = false;

    public string $cariKontak = '';

    public string $pratinjauKontak = '';

    public array $pratinjau = [];

    public ?array $draftPratinjau = null;

    public ?string $draftPenerima = null;

    public const STATUS = [
        'draft' => ['label' => 'Draf', 'chip' => 'bg-slate-100 text-slate-600 border-slate-200'],
        'terjadwal' => ['label' => 'Terjadwal', 'chip' => 'bg-sky-50 text-sky-700 border-sky-200/80'],
        'berjalan' => ['label' => 'Berjalan', 'chip' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80'],
        'dijeda' => ['label' => 'Dijeda', 'chip' => 'bg-amber-50 text-amber-700 border-amber-200/80'],
        'selesai' => ['label' => 'Selesai', 'chip' => 'bg-gray-100 text-gray-600 border-gray-200'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'chip' => 'bg-rose-50 text-rose-700 border-rose-200/80'],
    ];

    public function mount(): void
    {
        if (! is_string($this->kampanyeId) || ! Str::isUuid($this->kampanyeId) || ! Kampanye::whereKey($this->kampanyeId)->exists()) {
            $this->kampanyeId = null;
        }
    }

    public function buka(?string $id = null): void
    {
        $this->resetErrorBag();
        $this->draftPratinjau = null;
        $this->draftPenerima = null;

        if ($id === null || $id === '') {
            $this->reset(['editId', 'pratinjauKontak']);
            $this->pratinjau = [];
            $this->form = [
                'nama' => '', 'tujuan' => '', 'paket_id' => '', 'jadwal' => '',
                'kontak_ids' => [],
                'templates' => ['penawaran' => WhatsappMarketingService::TEMPLATE, 'followup_1' => '', 'followup_2' => ''],
            ];
            $this->editId = null;
            $this->langkah = 1;
            $this->menyusun = true;

            return;
        }

        $c = Kampanye::with('paket')->findOrFail($id);
        $this->kampanyeId = $c->id;
        $this->editId = $c->id;
        $this->form = [
            'nama' => $c->nama, 'tujuan' => $c->tujuan, 'paket_id' => $c->paket_id,
            'jadwal' => $c->jadwal?->format('Y-m-d\TH:i') ?? '',
            'kontak_ids' => array_values($c->kontak_ids ?: []),
            'templates' => array_replace(['penawaran' => '', 'followup_1' => '', 'followup_2' => ''], $c->templates ?: []),
        ];
        $this->langkah = 1;
        $this->menyusun = true;
    }

    public function tutup(): void
    {
        $this->reset(['menyusun', 'editId', 'draftPratinjau', 'draftPenerima']);
        $this->kampanyeId = null;
    }

    public function lanjut(): void
    {
        $langkah = min($this->langkah, 3);
        $this->validasiLangkah($langkah);
        if ($this->langkahTergalat($langkah)) {
            return;
        }
        $this->langkah = min(4, $this->langkah + 1);
    }

    public function kembali(): void
    {
        $this->langkah = max(1, $this->langkah - 1);
    }

    public function lompat(int $langkah): void
    {
        if ($langkah < $this->langkah) {
            $this->langkah = max(1, min(4, $langkah));

            return;
        }
        $this->lanjut();
    }

    /** Isian yang membuat satu langkah dianggap belum lengkap. */
    private const KUNCI_LANGKAH = [
        1 => ['form.nama', 'form.tujuan', 'form.paket_id', 'form.jadwal'],
        2 => ['form.kontak_ids'],
        3 => ['form.templates.penawaran', 'form.templates.followup_1', 'form.templates.followup_2'],
    ];

    /** Sebagian penolakan wizard hanya lewat addError() (paket arsip, nol penerima
     *  layak, placeholder template asing) sehingga tidak melempar exception.
     *  Selama isian langkah itu masih bertanda galat, langkah tidak boleh naik
     *  dan kampanye tidak boleh disimpan. */
    private function langkahTergalat(int $langkah): bool
    {
        foreach (self::KUNCI_LANGKAH[$langkah] ?? [] as $kunci) {
            if ($this->getErrorBag()->has($kunci)) {
                return true;
            }
        }

        return false;
    }

    private function validasiLangkah(int $langkah): void
    {
        if ($langkah === 1) {
            $this->validate([
                'form.nama' => 'required|string|max:150',
                'form.tujuan' => 'required|string|max:2000',
                'form.paket_id' => 'required|uuid|exists:portal_marketing_paket,id',
                'form.jadwal' => 'nullable|date',
            ]);
            $paket = Paket::find($this->form['paket_id']);
            if ($paket && $paket->status !== 'aktif') {
                $this->addError('form.paket_id', 'Paket sudah diarsipkan; pilih paket aktif.');
            }
        }

        if ($langkah === 2) {
            $this->validate(['form.kontak_ids' => 'required|array|min:1|max:5000', 'form.kontak_ids.*' => 'uuid']);
            if ($this->penerimaLayak() === []) {
                $this->addError('form.kontak_ids', 'Tidak ada penerima layak pada pilihan ini.');
            }
        }

        if ($langkah === 3) {
            $this->validate([
                'form.templates.penawaran' => 'required|string|max:4000',
                'form.templates.followup_1' => 'nullable|string|max:4000',
                'form.templates.followup_2' => 'nullable|string|max:4000',
            ]);
            // Kunci snapshot paket adalah `harga` (bukan `harga_paket`); cek ke
            // model langsung supaya paket berbayar tanpa harga tidak lolos wizard.
            $paket = $this->paket();
            if ($paket && $paket->jenis !== 'gratis' && (int) $paket->harga <= 0) {
                $this->addError('form.templates.penawaran', 'Paket berbayar wajib memiliki harga.');
            }            $this->isiPratinjau();
        }
    }

    private function paket(): ?Paket
    {
        return ($this->form['paket_id'] ?? '') ? Paket::find($this->form['paket_id']) : null;
    }

    /** Snapshot paket untuk pratinjau wizard (belum dibekukan ke kampanye). */
    private function snapshotPaket(): array
    {
        $paket = $this->paket();

        return $paket ? app(WhatsappMarketingService::class)->snapshot($paket) : [];
    }

    /** Kontak terpilih yang benar-benar dapat menerima kampanye, beserta alasan. */
    public function penerimaLayak(): array
    {
        $service = app(WhatsappMarketingService::class);
        $layak = [];
        foreach (Kontak::whereIn('id', $this->form['kontak_ids'] ?? [])->orderBy('nama')->get() as $kontak) {
            if ($service->alasan($kontak) === null) {
                $layak[] = $kontak->id;
            }
        }

        return $layak;
    }

    public function alasanList(): array
    {
        $service = app(WhatsappMarketingService::class);
        $alasan = [];
        foreach (Kontak::whereIn('id', $this->form['kontak_ids'] ?? [])->orderBy('nama')->get() as $kontak) {
            if (($kenapa = $service->alasan($kontak)) !== null) {
                $alasan[$kontak->id] = ['nama' => $kontak->nama, 'instansi' => $kontak->instansi, 'alasan' => $kenapa];
            }
        }

        return $alasan;
    }

    /** Pratinjau personal untuk beberapa kontak pada langkah 3 (PRD §2.5). */
    private function isiPratinjau(): void
    {
        $layak = $this->penerimaLayak();
        if ($layak === []) {
            $this->pratinjau = [];

            return;
        }

        $id = $this->pratinjauKontak && in_array($this->pratinjauKontak, $layak, true) ? $this->pratinjauKontak : $layak[0];
        $kontak = Kontak::find($id);
        $snapshot = $this->snapshotPaket();
        $identitas = $kontak?->only(['nama', 'jabatan', 'instansi', 'sapaan', 'nomor_whatsapp']) ?: [];
        $hasil = [];
        foreach (WhatsappMarketingService::CAMPAIGN_TYPES as $jenis) {
            $template = (string) ($this->form['templates'][$jenis] ?? '');
            if (trim($template) === '') {
                continue;
            }
            try {
                $hasil[$jenis] = app(WhatsappMarketingService::class)->renderPesan($template, $identitas, $snapshot);
            } catch (ValidationException $e) {
                $this->addError('form.templates.'.$jenis, collect($e->errors())->flatten()->first() ?: 'Template belum dapat dipersonalisasi.');
                $hasil[$jenis] = null;
            }
        }
        $this->pratinjau = array_filter($hasil, fn ($v) => is_string($v));
        $this->pratinjauKontak = $id;
    }

    public function ubahPratinjau(string $kontakId): void
    {
        $this->pratinjauKontak = $kontakId;
        $this->isiPratinjau();
    }

    public function templateAi(): void
    {
        $this->validate(['form.tujuan' => 'required|string|max:2000']);
        $paket = $this->snapshotPaket();
        $teks = app(WhatsappMarketingAiService::class)->template((string) $this->form['tujuan'], $paket);
        $this->form['templates']['penawaran'] = $teks;
        $this->isiPratinjau();
        session()->flash('marketing_ok', 'Template AI tersimpan pada form; periksa lalu simpan kampanye.');
    }

    /** Simpan wizard tanpa mengaktifkan (tetap draf). */
    public function simpan(): void
    {
        if ($this->validasiWizard() !== null) {
            return;
        }
        $this->simpanKampanye();
        session()->flash('marketing_ok', 'Kampanye disimpan sebagai draf.');
    }

    /** Simpan lalu aktifkan: snapshot penerima, identitas, paket, template dibekukan. */
    public function simpanAktifkan(): void
    {
        if ($this->validasiWizard() !== null) {
            return;
        }
        $id = $this->simpanKampanye();
        app(WhatsappMarketingService::class)->activate($id);
        session()->flash('marketing_ok', 'Kampanye diaktifkan dan masuk antrean pengiriman.');
    }

    /** Periksa langkah 1–3; kembalikan nomor langkah yang gagal (null bila bersih)
     *  agar wizard menampilkan galatnya di tempat yang benar. */
    private function validasiWizard(): ?int
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->validasiLangkah($i);
            if ($this->langkahTergalat($i)) {
                $this->langkah = $i;
                $this->addError('marketing', 'Lengkapi langkah '.$i.' sebelum menyimpan kampanye.');

                return $i;
            }
        }

        return null;
    }

    private function simpanKampanye(): string
    {
        $service = app(WhatsappMarketingService::class);
        $kontakIds = array_values(array_unique($this->form['kontak_ids'] ?? []));
        $jadwal = ! empty($this->form['jadwal']) ? Carbon::parse($this->form['jadwal'])->utc() : null;

        $kampanye = $this->editId ? Kampanye::findOrFail($this->editId) : new Kampanye;
        $kampanye->fill([
            'nama' => $this->form['nama'],
            'tujuan' => $this->form['tujuan'],
            'paket_id' => $this->form['paket_id'],
            'kontak_ids' => $kontakIds,
            'templates' => [
                'penawaran' => (string) $this->form['templates']['penawaran'],
                'followup_1' => (string) ($this->form['templates']['followup_1'] ?? ''),
                'followup_2' => (string) ($this->form['templates']['followup_2'] ?? ''),
            ],
            'jadwal' => $jadwal,
        ])->save();

        if (! $kampanye->dibuat_oleh) {
            $kampanye->update(['dibuat_oleh' => auth()->id()]);
        }
        $this->editId = $kampanye->id;
        $this->kampanyeId = $kampanye->id;
        $service->audit('kampanye_disimpan', ['nama' => $kampanye->nama, 'penerima' => count($kontakIds)], kampanye: $kampanye);

        return $kampanye->id;
    }

    public function aktifkan(): void
    {
        $id = $this->editId ?: $this->kampanyeId;
        if (! is_string($id) || ! Str::isUuid($id)) {
            WhatsappMarketingService::fail('Kampanye belum dipilih.');
        }
        app(WhatsappMarketingService::class)->activate($id);
        session()->flash('marketing_ok', 'Kampanye diaktifkan.');
    }

    public function ubahStatus(string $status): void
    {
        if (! in_array($status, ['dijeda', 'berjalan', 'dibatalkan'], true) || ! is_string($this->kampanyeId) || $this->kampanyeId === '') {
            WhatsappMarketingService::fail('Perubahan status kampanye tidak diizinkan.');
        }
        app(WhatsappMarketingService::class)->campaignStatus($this->kampanyeId, $status);
        session()->flash('marketing_ok', 'Status kampanye diperbarui.');
    }

    public function gandakan(): void
    {
        $baru = app(WhatsappMarketingService::class)->duplikasi((string) $this->kampanyeId);
        $this->buka($baru->id);
        session()->flash('marketing_ok', 'Kampanye disalin menjadi draf baru.');
    }

    public function pilihKampanye(?string $id): void
    {
        $this->kampanyeId = $id && Str::isUuid($id) && Kampanye::whereKey($id)->exists() ? $id : null;
        $this->reset(['menyusun', 'draftPratinjau', 'draftPenerima']);
    }

    public function kirimPratinjau(string $penerimaId): void
    {
        $this->draftPenerima = $penerimaId;
        $this->draftPratinjau = app(WhatsappMarketingPublicationService::class)->preview(Penerima::findOrFail($penerimaId));
    }

    public function simpanDraf(string $penerimaId): void
    {
        $pratinjau = $this->draftPratinjau;
        if (! is_array($pratinjau) || ($this->draftPenerima ?? '') !== $penerimaId) {
            WhatsappMarketingService::fail('Buat pratinjau draf terlebih dahulu.');
        }
        $id = app(WhatsappMarketingPublicationService::class)->save($penerimaId, $pratinjau);
        $this->draftPenerima = null;
        $this->draftPratinjau = null;
        session()->flash('marketing_ok', 'Draf berita tersimpan untuk ditinjau redaksi ('.$id.').');
    }

    public function kirimUlang(string $pengirimanId): void
    {
        app(WhatsappMarketingService::class)->retryManual($pengirimanId);
        session()->flash('marketing_ok', 'Pengiriman dijadwalkan ulang secara manual.');
    }

    // Otorisasi memakai render(): Livewire tidak memanggil method `boot()`
    // pada komponen, sehingga guard di sana tidak pernah berjalan.
    public function render()
    {
        MarketingAccess::authorize();
        $detail = $this->kampanyeId && ! $this->menyusun ? Kampanye::with('paket')->find($this->kampanyeId) : null;

        if ($detail && $this->langkah === 1 && $this->editId === null) {
            $this->editId = $detail->id;
        }

        $penerima = collect();
        if ($detail) {
            $penerima = Penerima::where('kampanye_id', $detail->id)
                ->with(['kontak', 'chat', 'berita', 'pengiriman' => fn ($q) => $q->orderByDesc('dijadwalkan_pada')])
                ->orderBy('dibuat_pada')->limit(200)->get();
        }

        $daftar = Kampanye::withCount('penerima')->with('paket')->latest('dibuat_pada')->paginate(25, pageName: 'kampanyeHalaman');
        $settings = MarketingSettings::all();
        $layak = $this->penerimaLayak();

        return view('livewire.backend.marketing.kampanye', [
            'daftar' => $daftar,
            'detail' => $detail,
            'penerima' => $penerima,
            'pakets' => Paket::where('status', 'aktif')->orderBy('nama')->get(),
            'kontakLayak' => Kontak::where('status', 'aktif')->where('kelayakan', 'layak')
                ->whereNull('penerima_aktif_id')
                ->when($this->cariKontak, fn ($q) => $q->where(fn ($s) => $s->where('nama', 'like', '%'.$this->cariKontak.'%')->orWhere('instansi', 'like', '%'.$this->cariKontak.'%')))
                ->orderBy('nama')->limit(400)->get(),
            'pratinjauKontakList' => $this->langkah >= 3 ? Kontak::whereIn('id', $this->form['kontak_ids'] ?? [])->orderBy('nama')->limit(8)->get() : collect(),
            'estimasi' => $this->estimasi(count($layak), $settings),
            'layak' => $layak,
            'alasan' => $this->alasanList(),
            'settings' => $settings,
            'statusMeta' => self::STATUS,
            'tautanArtikel' => $detail ? $penerima->filter(fn ($p) => $p->berita)->mapWithKeys(fn ($p) => [$p->id => TautanPublik::artikel($p->berita)]) : collect(),
        ]);
    }

    /** Estimasi penyelesaian dari kuota harian (PRD §2.5 tahap 4). */
    private function estimasi(int $jumlah, array $settings): array
    {
        $kuota = max(1, (int) $settings['kuota']);
        $sisa = MarketingState::kuota($kuota)['sisa'];
        if ($jumlah === 0) {
            return ['hari' => 0, 'selesai' => null, 'sisa' => $sisa];
        }

        $pertama = MarketingSettings::slot(now());
        $tersediaHariIni = max(0, $sisa);
        $sisaSetelahHariIni = max(0, $jumlah - $tersediaHariIni);
        $hariTambahan = (int) ceil($sisaSetelahHariIni / $kuota);
        $selesai = MarketingSettings::slot($pertama->copy()->addDays($hariTambahan));

        return ['hari' => 1 + $hariTambahan, 'selesai' => $selesai, 'sisa' => $tersediaHariIni];
    }
}
