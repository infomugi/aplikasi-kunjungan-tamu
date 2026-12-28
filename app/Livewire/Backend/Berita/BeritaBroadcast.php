<?php

namespace App\Livewire\Backend\Berita;

use App\Models\Content\Berita;
use App\Models\Content\WaBroadcast;
use App\Models\Content\WaBroadcastTarget;
use App\Services\WhatsappBroadcastService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Broadcast WhatsApp - CMS Admin')]
class BeritaBroadcast extends Component
{
    #[Url(as: 'tab')]
    public string $tab = 'target';

    // Target siaran
    public bool $formTargetTerbuka = false;
    public ?string $targetId = null;
    public string $namaTarget = '';
    public string $tipeTarget = WaBroadcastTarget::TIPE_NOMOR;
    public string $tujuanTarget = '';
    public string $keteranganTarget = '';
    public bool $aktifTarget = true;
    public string $cariTarget = '';
    public string $filterTipe = 'semua';

    // Kirim manual
    public string $beritaId = '';
    public string $modeTarget = 'semua';
    public array $targetIds = [];
    public string $pesanManual = '';

    // Kontak personal
    public array $kontakDipilih = [];
    public string $cariKontak = '';
    public bool $kontakSiap = false;
    public bool $simpanKontakSebagaiTarget = true;

    // Pengaturan
    public bool $otomatis = false;
    public string $template = '';

    // Riwayat
    public ?string $detailBroadcastId = null;

    public function boot(): void
    {
        $pengguna = auth()->user();

        $boleh = $pengguna !== null && (
            $pengguna->isSuperAdmin()
            || $pengguna->isEditorBerita()
            || $pengguna->punyaHakAkses('editor-berita')
        );

        abort_unless($boleh, 403);
    }

    public function mount(): void
    {
        $service = app(WhatsappBroadcastService::class);
        $this->otomatis = $service->otomatisAktif();
        $this->template = $service->template();

        $beritaId = (string) request()->query('berita', '');
        if ($beritaId !== '' && Berita::whereKey($beritaId)->exists()) {
            $this->beritaId = $beritaId;
            $this->tab = 'kirim';
            $this->pesanManual = $service->susunPesan(Berita::find($beritaId));
        }
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['target', 'kirim', 'riwayat', 'pengaturan'], true)) {
            $this->tab = $tab;
            $this->detailBroadcastId = null;
        }
    }

    public function lihatTarget(string $filter = 'semua'): void
    {
        $this->filterTipe = in_array($filter, ['nomor', 'grup'], true) ? $filter : 'semua';
        $this->tab = 'target';
        $this->detailBroadcastId = null;
    }

    // ========================= TARGET =========================

    public function bukaFormTarget(?string $id = null): void
    {
        $this->resetErrorBag();
        $this->formTargetTerbuka = true;

        if ($id) {
            $target = WaBroadcastTarget::findOrFail($id);
            $this->targetId = $target->id;
            $this->namaTarget = $target->nama;
            $this->tipeTarget = $target->tipe;
            $this->tujuanTarget = $target->tujuan;
            $this->keteranganTarget = (string) $target->keterangan;
            $this->aktifTarget = (bool) $target->aktif;
        } else {
            $this->targetId = null;
            $this->namaTarget = '';
            $this->tipeTarget = WaBroadcastTarget::TIPE_NOMOR;
            $this->tujuanTarget = '';
            $this->keteranganTarget = '';
            $this->aktifTarget = true;
        }
    }

    public function tutupFormTarget(): void
    {
        $this->formTargetTerbuka = false;
        $this->targetId = null;
        $this->resetErrorBag();
    }

    public function simpanTarget(): void
    {
        $this->namaTarget = trim($this->namaTarget);
        $this->tujuanTarget = trim($this->tujuanTarget);

        $validator = Validator::make([
            'namaTarget' => $this->namaTarget,
            'tipeTarget' => $this->tipeTarget,
            'tujuanTarget' => $this->tujuanTarget,
        ], [
            'namaTarget' => 'required|string|max:100',
            'tipeTarget' => 'required|in:nomor,grup',
            'tujuanTarget' => 'required|string|max:191',
        ], [
            'namaTarget.required' => 'Nama target wajib diisi.',
            'tujuanTarget.required' => 'Nomor atau ID grup wajib diisi.',
        ]);

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());

            return;
        }

        if ($this->tipeTarget === WaBroadcastTarget::TIPE_NOMOR) {
            $nomor = preg_replace('/[^0-9]/', '', $this->tujuanTarget);
            if (str_starts_with($nomor, '0')) {
                $nomor = '62' . substr($nomor, 1);
            }
            if (! preg_match('/^62\d{8,14}$/', $nomor)) {
                $this->addError('tujuanTarget', 'Nomor WhatsApp tidak valid. Gunakan format 08xx atau 62xx.');

                return;
            }
            $this->tujuanTarget = $nomor;
        } elseif (! str_contains($this->tujuanTarget, '@g.us')) {
            $this->addError('tujuanTarget', 'ID grup tidak valid. Gunakan tombol "Sinkron Grup" atau tempel ID berakhiran @g.us.');

            return;
        }

        $duplikat = WaBroadcastTarget::where('tipe', $this->tipeTarget)
            ->where('tujuan', $this->tujuanTarget)
            ->when($this->targetId, fn ($q) => $q->where('id', '!=', $this->targetId))
            ->exists();

        if ($duplikat) {
            $this->addError('tujuanTarget', 'Target ini sudah terdaftar.');

            return;
        }

        WaBroadcastTarget::updateOrCreate(
            ['id' => $this->targetId ?: (string) Str::uuid()],
            [
                'nama' => $this->namaTarget,
                'tipe' => $this->tipeTarget,
                'tujuan' => $this->tujuanTarget,
                'keterangan' => trim($this->keteranganTarget) ?: null,
                'aktif' => $this->aktifTarget,
            ]
        );

        session()->flash('pesan', 'Target broadcast berhasil disimpan.');
        $this->tutupFormTarget();
    }

    public function hapusTarget(string $id): void
    {
        WaBroadcastTarget::findOrFail($id)->delete();
        session()->flash('pesan', 'Target broadcast dihapus.');
    }

    public function toggleAktifTarget(string $id): void
    {
        $target = WaBroadcastTarget::findOrFail($id);
        $target->update(['aktif' => ! $target->aktif]);
    }

    public function sinkronGrup(): void
    {
        $hasil = app(WhatsappBroadcastService::class)->sinkronGrup();

        if ($hasil['success']) {
            session()->flash('pesan', $hasil['message']);
        } else {
            session()->flash('galat', 'Gagal sinkron grup: ' . $hasil['message']);
        }
    }

    // ========================= KIRIM MANUAL =========================

    public function updatedBeritaId(): void
    {
        if ($this->beritaId === '') {
            return;
        }

        $berita = Berita::find($this->beritaId);
        if ($berita) {
            $this->pesanManual = app(WhatsappBroadcastService::class)->susunPesan($berita);
        }
    }

    public function pilihSemuaTarget(): void
    {
        $this->targetIds = WaBroadcastTarget::aktif()->pluck('id')->all();
    }

    public function kosongkanTarget(): void
    {
        $this->targetIds = [];
    }

    public function pilihModeKontak(): void
    {
        $this->modeTarget = 'kontak';

        if (! $this->kontakSiap) {
            $this->muatKontak();
        }
    }

    public function muatKontak(bool $paksa = false): void
    {
        $this->resetErrorBag('kontakDipilih');
        $this->modeTarget = 'kontak';

        $hasil = app(WhatsappBroadcastService::class)->daftarKontak($paksa);

        if (! ($hasil['success'] ?? false)) {
            $this->kontakSiap = false;
            $this->addError('kontakDipilih', 'Gagal memuat kontak WhatsApp: ' . ($hasil['message'] ?? 'Gateway tidak merespons.'));

            return;
        }

        $this->kontakSiap = true;

        $nomorTersedia = array_column(app(WhatsappBroadcastService::class)->kontakTersimpan(), 'nomor');
        $this->kontakDipilih = array_values(array_intersect($this->kontakDipilih, $nomorTersedia));
    }

    public function pilihSemuaKontak(): void
    {
        $this->kontakDipilih = $this->kontakTampil()->take(150)->pluck('nomor')->all();
    }

    public function kosongkanKontak(): void
    {
        $this->kontakDipilih = [];
    }

    public function simpanKontakTarget(): void
    {
        $kontak = $this->kontakTerpilih();

        if ($kontak === []) {
            $this->addError('kontakDipilih', 'Pilih minimal satu kontak personal untuk disimpan sebagai target.');

            return;
        }

        $hasil = app(WhatsappBroadcastService::class)->simpanKontakSebagaiTarget($kontak);
        $this->resetErrorBag('kontakDipilih');

        if ($hasil['baru'] === 0) {
            session()->flash('pesan', 'Semua kontak terpilih sudah terdaftar sebagai target siaran.');

            return;
        }

        $teks = "{$hasil['baru']} kontak disimpan sebagai target siaran.";
        if ($hasil['ada'] > 0) {
            $teks .= " {$hasil['ada']} kontak sudah terdaftar sebelumnya.";
        }

        session()->flash('pesan', $teks);
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{nama: string, nomor: string}>
     */
    protected function kontakTampil(): \Illuminate\Support\Collection
    {
        $kontak = collect($this->kontakSiap ? app(WhatsappBroadcastService::class)->kontakTersimpan() : []);
        $cari = trim($this->cariKontak);

        if ($cari === '') {
            return $kontak->values();
        }

        $teks = Str::lower($cari);
        $angka = preg_replace('/\D+/', '', $cari);

        return $kontak
            ->filter(function ($k) use ($teks, $angka) {
                if (Str::contains(Str::lower((string) $k['nama']), $teks)) {
                    return true;
                }

                return $angka !== '' && str_contains((string) $k['nomor'], $angka);
            })
            ->values();
    }

    /**
     * @return array<int, array{nama: string, nomor: string}>
     */
    protected function kontakTerpilih(): array
    {
        if (! $this->kontakSiap || $this->kontakDipilih === []) {
            return [];
        }

        $dipilih = array_flip(array_map('strval', $this->kontakDipilih));

        return array_values(array_filter(
            app(WhatsappBroadcastService::class)->kontakTersimpan(),
            fn ($k) => isset($dipilih[(string) $k['nomor']])
        ));
    }

    public function kirimBroadcast(): void
    {
        $validator = Validator::make([
            'beritaId' => $this->beritaId,
            'pesanManual' => $this->pesanManual,
        ], [
            'beritaId' => 'required|exists:media_berita,id',
            'pesanManual' => 'required|string|max:4000',
        ], [
            'beritaId.required' => 'Pilih artikel berita yang akan dibroadcast.',
            'beritaId.exists' => 'Artikel berita tidak ditemukan.',
            'pesanManual.required' => 'Isi pesan broadcast terlebih dahulu.',
        ]);

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());

            return;
        }

        $layanan = app(WhatsappBroadcastService::class);
        $berita = Berita::find($this->beritaId);
        $disimpan = null;

        if ($this->modeTarget === 'kontak') {
            $kontak = $this->kontakTerpilih();

            if ($kontak === []) {
                $this->addError('kontakDipilih', 'Pilih minimal satu kontak personal.');

                return;
            }

            if ($this->simpanKontakSebagaiTarget) {
                $disimpan = $layanan->simpanKontakSebagaiTarget($kontak);
            }

            $broadcast = $layanan->kirimManual($berita, [], $this->pesanManual, $kontak);
        } else {
            $targetIds = $this->modeTarget === 'pilih' ? array_values($this->targetIds) : null;

            if ($this->modeTarget === 'pilih' && empty($targetIds)) {
                $this->addError('targetIds', 'Pilih minimal satu target.');

                return;
            }

            $broadcast = $layanan->kirimManual($berita, $targetIds, $this->pesanManual);
        }

        if (! $broadcast) {
            $this->addError(
                $this->modeTarget === 'kontak' ? 'kontakDipilih' : 'targetIds',
                'Belum ada penerima aktif untuk dikirimi broadcast.'
            );

            return;
        }

        $pesanSukses = "Broadcast selesai: {$broadcast->total_berhasil} terkirim, {$broadcast->total_gagal} gagal dari {$broadcast->total_target} target.";

        if ($disimpan && $disimpan['baru'] > 0) {
            $pesanSukses .= " {$disimpan['baru']} kontak disimpan sebagai target siaran.";
        }

        session()->flash('pesan', $pesanSukses);

        $this->tab = 'riwayat';
        $this->detailBroadcastId = $broadcast->id;
        $this->targetIds = [];
        $this->kontakDipilih = [];
    }

    // ========================= PENGATURAN =========================

    public function pakaiTemplateBawaan(): void
    {
        $this->template = WhatsappBroadcastService::TEMPLATE_BAWAAN;
    }

    public function simpanPengaturan(): void
    {
        $this->validate([
            'template' => 'required|string|max:4000',
        ], [
            'template.required' => 'Template pesan wajib diisi.',
        ]);

        app(WhatsappBroadcastService::class)->simpanPengaturan($this->otomatis, $this->template);
        session()->flash('pesan', 'Pengaturan broadcast WhatsApp disimpan.');
    }

    // ========================= RIWAYAT =========================

    public function lihatDetail(string $id): void
    {
        $this->detailBroadcastId = $this->detailBroadcastId === $id ? null : $id;
    }

    public function kirimUlang(string $id): void
    {
        $broadcast = WaBroadcast::findOrFail($id);
        $broadcast = app(WhatsappBroadcastService::class)->ulangi($broadcast);

        session()->flash(
            'pesan',
            "Broadcast diproses ulang: {$broadcast->total_berhasil} terkirim, {$broadcast->total_gagal} gagal."
        );
    }

    public function render()
    {
        $targetQuery = WaBroadcastTarget::query()
            ->when($this->filterTipe !== 'semua', fn ($q) => $q->where('tipe', $this->filterTipe))
            ->when(trim($this->cariTarget) !== '', function ($q) {
                $cari = '%' . trim($this->cariTarget) . '%';
                $q->where(fn ($sub) => $sub->where('nama', 'like', $cari)->orWhere('tujuan', 'like', $cari));
            })
            ->orderBy('tipe')
            ->orderBy('nama');

        $detail = $this->detailBroadcastId
            ? WaBroadcast::with(['penerima' => fn ($q) => $q->orderBy('status')->orderBy('nama')])->find($this->detailBroadcastId)
            : null;

        $contohBerita = Berita::query()
            ->where('status_publikasi', 'published')
            ->orderByDesc('tanggal_publikasi')
            ->orderByDesc('dibuat_pada')
            ->first();

        $layanan = app(WhatsappBroadcastService::class);
        $kontakTampil = $this->kontakTampil();

        return view('livewire.backend.berita.berita-broadcast', [
            'daftarTarget' => $targetQuery->get(),
            'jumlahAktif' => WaBroadcastTarget::aktif()->count(),
            'jumlahNomor' => WaBroadcastTarget::where('tipe', WaBroadcastTarget::TIPE_NOMOR)->count(),
            'jumlahGrup' => WaBroadcastTarget::where('tipe', WaBroadcastTarget::TIPE_GRUP)->count(),
            'contohPesan' => $contohBerita
                ? $layanan->susunPesan($contohBerita, $this->template)
                : null,
            'kontakTampil' => $kontakTampil->take(150)->values()->all(),
            'jumlahKontakTersedia' => $this->kontakSiap ? count($layanan->kontakTersimpan()) : 0,
            'jumlahKontakHasil' => $kontakTampil->count(),
            'daftarBerita' => Berita::query()
                ->where('status_publikasi', 'published')
                ->orderByDesc('tanggal_publikasi')
                ->orderByDesc('dibuat_pada')
                ->limit(100)
                ->get(['id', 'judul', 'slug', 'tanggal_publikasi']),
            'riwayat' => WaBroadcast::query()->orderByDesc('dibuat_pada')->limit(30)->get(),
            'detailBroadcast' => $detail,
        ]);
    }
}