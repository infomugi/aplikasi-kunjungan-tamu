<?php

namespace App\Livewire\Backend\Marketing;

use App\Models\Content\Berita;
use App\Models\Marketing\Kampanye;
use App\Models\Marketing\Paket;
use App\Services\WhatsappMarketingService;
use App\Support\MarketingAccess;
use Livewire\Component;

class MarketingPaket extends Component
{
    public ?string $editId = null;

    public bool $editing = false;

    public array $form = [];

    public string $cariBerita = '';

    public function edit(?string $id = null): void
    {
        $this->resetValidation();
        $this->editId = $id;
        $this->editing = true;
        $this->form = $id ? Paket::findOrFail($id)->only(['nama', 'jenis', 'harga', 'deskripsi', 'manfaat', 'persyaratan', 'ketentuan', 'estimasi', 'contoh_berita', 'status'])
            : ['nama' => '', 'jenis' => 'gratis', 'harga' => 0, 'deskripsi' => '', 'manfaat' => '', 'persyaratan' => '', 'ketentuan' => '', 'estimasi' => '', 'contoh_berita' => [], 'status' => 'aktif'];
        $this->form['contoh_berita'] ??= [];
    }

    public function simpan(): void
    {
        if (($this->form['jenis'] ?? '') === 'gratis') {
            $this->form['harga'] = 0;
        }
        $data = $this->validate([
            'form.nama' => 'required|string|max:150', 'form.jenis' => 'required|in:gratis,berbayar', 'form.harga' => 'required|integer|min:0|max:999999999999',
            'form.deskripsi' => 'required|string|max:5000', 'form.manfaat' => 'required|string|max:5000', 'form.persyaratan' => 'required|string|max:5000',
            'form.ketentuan' => 'required|string|max:5000', 'form.estimasi' => 'required|string|max:200', 'form.status' => 'required|in:aktif,arsip',
            'form.contoh_berita' => 'array|max:3', 'form.contoh_berita.*' => 'uuid|distinct|exists:media_berita,id',
        ])['form'];
        if ($data['jenis'] === 'berbayar' && (int) $data['harga'] <= 0) {
            WhatsappMarketingService::fail('Harga paket berbayar wajib lebih dari nol.');
        }
        if (Berita::whereIn('id', $data['contoh_berita'])->where('status_publikasi', 'published')->count() !== count($data['contoh_berita'])) {
            WhatsappMarketingService::fail('Contoh artikel harus sudah terbit.');
        }
        $paket = $this->editId ? Paket::findOrFail($this->editId) : new Paket;
        $paket->fill($data)->save();
        app(WhatsappMarketingService::class)->audit('paket_disimpan', ['paket_id' => $paket->id]);
        $this->editing = false;
        session()->flash('marketing_ok', 'Paket disimpan.');
    }

    public function ubahStatus(string $id): void
    {
        $paket = Paket::findOrFail($id);
        $paket->update(['status' => $paket->status === 'aktif' ? 'arsip' : 'aktif']);
        app(WhatsappMarketingService::class)->audit('paket_diubah_status', ['paket_id' => $paket->id, 'status' => $paket->status]);
        session()->flash('marketing_ok', 'Paket '.($paket->status === 'aktif' ? 'diaktifkan' : 'diarsipkan').'.');
    }

    public function hapus(string $id): void
    {
        $paket = Paket::findOrFail($id);
        if (Kampanye::where('paket_id', $paket->id)->exists()) {
            WhatsappMarketingService::fail('Paket dipakai kampanye. Arsipkan agar tidak terpilih lagi.');
        }
        $paket->delete();
        app(WhatsappMarketingService::class)->audit('paket_dihapus', ['nama' => $paket->nama]);
        session()->flash('marketing_ok', 'Paket dihapus.');
    }

    // Otorisasi memakai render(): Livewire tidak memanggil method `boot()`
    // pada komponen, sehingga guard di sana tidak pernah berjalan.
    public function render()
    {
        MarketingAccess::authorize();

        return view('livewire.backend.marketing.paket', [
            'pakets' => Paket::withCount('kampanye')->orderBy('nama')->get(),
            'articles' => Berita::where('status_publikasi', 'published')->where(function ($q) {
                $q->where('judul', 'like', '%'.$this->cariBerita.'%')->orWhereIn('id', $this->form['contoh_berita'] ?? []);
            })->latest('dibuat_pada')->limit(50)->get(),
        ]);
    }
}
