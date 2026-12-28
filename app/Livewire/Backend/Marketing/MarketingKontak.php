<?php

namespace App\Livewire\Backend\Marketing;

use App\Models\Marketing\Aktivitas;
use App\Models\Marketing\Kontak;
use App\Services\Marketing\ContactImportService;
use App\Services\Marketing\ContactService;
use App\Services\WhatsappMarketingService;
use App\Support\MarketingAccess;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class MarketingKontak extends Component
{
    use WithFileUploads, WithPagination;

    public string $cari = '';

    public string $status = '';

    public string $wilayah = '';

    public string $tag = '';

    public array $selected = [];

    public ?string $editId = null;

    public ?string $riwayatId = null;

    public array $form = [];

    public bool $editing = false;

    public $file;

    #[Locked]
    public ?string $rawToken = null;

    #[Locked]
    public ?string $previewToken = null;

    #[Locked]
    public ?string $resultToken = null;

    public array $headers = [];

    public array $mapping = [];

    public string $sumberImpor = '';

    public string $mode = 'tambah';

    public string $alasanCabut = '';

    public function updatedCari(): void
    {
        $this->resetPage('kontakPage');
    }

    public function updatedStatus(): void
    {
        $this->resetPage('kontakPage');
    }

    public function updatedWilayah(): void
    {
        $this->resetPage('kontakPage');
    }

    public function updatedTag(): void
    {
        $this->resetPage('kontakPage');
    }

    public function query()
    {
        return Kontak::query()->when($this->cari, fn ($q) => $q->where(function ($q) {
            foreach (['nama', 'jabatan', 'instansi', 'nomor_whatsapp'] as $field) {
                $q->orWhere($field, 'like', '%'.$this->cari.'%');
            }
        }))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))->when($this->wilayah, fn ($q) => $q->where('wilayah', 'like', '%'.$this->wilayah.'%'))
            // Portabel: grammar Laravel mengompilasi whereJsonContains per driver
            // (MySQL json_contains, Postgres ::jsonb @>, SQLite json_each) — tidak ada SQL mentah.
            ->when($this->tag, fn ($q) => $q->whereJsonContains('tag', $this->tag));
    }

    public function pilihSemua(): void
    {
        $this->selected = $this->query()->limit(5000)->pluck('id')->all();
    }

    public function bersihkanFilter(): void
    {
        $this->reset(['cari', 'status', 'wilayah', 'tag']);
        $this->resetPage('kontakPage');
    }

    public function tinjau(): void
    {
        $this->validate(['selected' => 'array|max:5000', 'selected.*' => 'uuid']);
        foreach (Kontak::whereIn('id', $this->selected)->where('status', 'aktif')->get() as $c) {
            $c->update(['kelayakan' => 'layak']);
            app(WhatsappMarketingService::class)->audit('kontak_ditinjau', kontak: $c);
        }
        session()->flash('marketing_ok', 'Kontak terpilih ditandai layak.');
        $this->selected = [];
    }

    public function edit(?string $id = null): void
    {
        $this->resetValidation();
        $this->editId = $id;
        $this->editing = true;
        $this->form = $id ? Kontak::findOrFail($id)->only(['nama', 'jabatan', 'instansi', 'nomor_whatsapp', 'sapaan', 'wilayah', 'tag', 'sumber', 'catatan', 'status', 'kelayakan'])
            : ['nama' => '', 'jabatan' => '', 'instansi' => '', 'nomor_whatsapp' => '', 'sapaan' => '', 'wilayah' => '', 'tag' => [], 'sumber' => '', 'catatan' => '', 'status' => 'aktif', 'kelayakan' => 'belum_ditinjau'];
        $this->form['tag'] = implode(', ', $this->form['tag'] ?: []);
    }

    public function simpan(): void
    {
        app(ContactService::class)->save($this->form, $this->editId);
        $this->editing = false;
        session()->flash('marketing_ok', 'Kontak disimpan.');
    }

    public function riwayat(string $id): void
    {
        Kontak::findOrFail($id);
        $this->riwayatId = $id;
    }

    /** Cabut penghentian (D6) — aksi eksplisit, beralasan, dan tercatat di audit. */
    public function cabut(): void
    {
        $this->validate(['alasanCabut' => 'required|string|max:500']);
        app(WhatsappMarketingService::class)->cabutBlokir((string) $this->riwayatId, trim($this->alasanCabut));
        $this->reset('alasanCabut');
        session()->flash('marketing_ok', 'Penghentian kontak dicabut; kontak kembali masuk daftar sasaran.');
    }

    public function unggah(): void
    {
        $this->validate(['file' => 'required|file|mimes:csv,txt,xlsx|max:5120']);
        if (! in_array(strtolower($this->file->getClientOriginalExtension()), ['csv', 'xlsx'], true)) {
            WhatsappMarketingService::fail('Gunakan CSV atau XLSX.');
        }
        $service = app(ContactImportService::class);
        $raw = $service->read($this->file->getRealPath());
        $this->rawToken = $service->put($raw);
        $this->headers = $raw['headers'];
        $this->mapping = [];
        foreach (ContactImportService::FIELDS as $field) {
            $index = array_search($field, array_map(fn ($s) => strtolower(trim($s)), $this->headers), true);
            $this->mapping[$field] = $index === false ? '' : (string) $index;
        }
        $this->previewToken = null;
        $this->resultToken = null;
        $this->file->delete();
        $this->file = null;
    }

    public function pratinjau(): void
    {
        $this->validate(['mode' => 'in:tambah,perbarui', 'sumberImpor' => 'nullable|string|max:200', 'mapping' => 'array']);
        foreach (['nama', 'jabatan', 'instansi', 'nomor_whatsapp'] as $field) {
            if (($this->mapping[$field] ?? '') === '') {
                WhatsappMarketingService::fail('Petakan kolom '.$field.'.');
            }
        }
        $service = app(ContactImportService::class);
        $preview = $service->prepare($service->get($this->rawToken ?? ''), $this->mapping, $this->sumberImpor, $this->mode);
        $this->previewToken = $service->put($preview);
    }

    public function impor(): void
    {
        $token = $this->previewToken;
        if (! $token) {
            return;
        }
        $lock = Cache::lock('marketing:import:'.$token, 180);
        if (! $lock->get()) {
            return;
        }
        try {
            if (Cache::has('marketing:imported:'.$token)) {
                WhatsappMarketingService::fail('Impor ini sudah disimpan. Buat pratinjau baru.');
            }
            $service = app(ContactImportService::class);
            $result = $service->persist($service->get($token));
            Cache::put('marketing:imported:'.$token, true, 86400);
            $this->resultToken = $service->put($result);
            $this->previewToken = null;
            session()->flash('marketing_ok', $result['saved'].' kontak disimpan; '.count($result['errors']).' baris dilewati/gagal.');
        } finally {
            $lock->release();
        }
    }

    public function batal(): void
    {
        $service = app(ContactImportService::class);
        foreach ([$this->rawToken, $this->previewToken] as $token) {
            if ($token) {
                $service->hapus($token);
            }
        }
        $this->reset(['rawToken', 'previewToken', 'resultToken', 'headers', 'mapping', 'file']);
    }

    // Otorisasi memakai render(): Livewire tidak memanggil method `boot()`
    // pada komponen, sehingga guard di sana tidak pernah berjalan.
    public function render()
    {
        MarketingAccess::authorize();
        $service = app(ContactImportService::class);

        return view('livewire.backend.marketing.kontak', [
            'contacts' => $this->query()->orderBy('nama')->paginate(25, pageName: 'kontakPage'),
            'preview' => $this->previewToken ? $service->get($this->previewToken) : null,
            'hasil' => $this->resultToken ? $service->get($this->resultToken) : null,
            'riwayat' => $this->riwayatId ? Kontak::find($this->riwayatId) : null,
            'history' => $this->riwayatId ? Aktivitas::where('kontak_id', $this->riwayatId)->latest('dibuat_pada')->limit(50)->get() : collect(),
        ]);
    }
}
