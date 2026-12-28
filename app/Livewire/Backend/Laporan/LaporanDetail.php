<?php

namespace App\Livewire\Backend\Laporan;

use App\Models\Content\LaporanDisposisi;
use App\Models\Content\LaporanKategori;
use App\Models\Content\LaporanTindakLanjut;
use App\Models\Content\LaporanWarga;
use App\Models\Core\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Detail Laporan Warga - CMS Admin')]
class LaporanDetail extends Component
{
    public const STATUS = LaporanKelola::STATUS;

    public const TAB_VALID = ['detail', 'disposisi', 'tindaklanjut'];

    public string $laporanId;
    public string $tab = 'detail';

    // Form disposisi
    public string $kePenggunaId = '';
    public string $instruksi = '';
    public string $prioritas = 'normal';
    public string $batasWaktu = '';

    // Form tindak lanjut
    public string $disposisiId = '';
    public string $tanggal = '';
    public string $isi = '';
    public string $hasil = '';
    public string $statusTindakLanjut = 'proses';

    public function mount(string $id): void
    {
        $this->laporanId = LaporanWarga::findOrFail($id)->id;
        $this->tanggal = today('Asia/Jakarta')->toDateString();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, self::TAB_VALID, true)) {
            $this->tab = $tab;
        }
    }

    public function ubahStatusLaporan(string $status): void
    {
        if (!array_key_exists($status, self::STATUS)) {
            return;
        }

        $laporan = LaporanWarga::findOrFail($this->laporanId);
        $laporan->update(['status' => $status]);

        session()->flash('pesan', 'Status laporan "' . $laporan->nomor_laporan . '" diubah menjadi ' . self::STATUS[$status]['label'] . '.');
    }

    public function simpanDisposisi(): void
    {
        $this->validate([
            'kePenggunaId' => 'required|exists:sys_pengguna,id',
            'instruksi'    => 'required|min:5|max:2000',
            'prioritas'    => 'required|in:rendah,normal,tinggi,segera',
            'batasWaktu'   => 'nullable|date|after_or_equal:' . today('Asia/Jakarta')->toDateString(),
        ], [
            'kePenggunaId.required'   => 'Pilih pegawai tujuan disposisi.',
            'kePenggunaId.exists'     => 'Pegawai tujuan tidak ditemukan.',
            'instruksi.required'      => 'Instruksi disposisi wajib diisi.',
            'instruksi.min'           => 'Instruksi disposisi minimal 5 karakter.',
            'batasWaktu.after_or_equal' => 'Batas waktu tidak boleh tanggal yang sudah lewat.',
        ]);

        $laporan = LaporanWarga::findOrFail($this->laporanId);
        $tujuan = Pengguna::findOrFail($this->kePenggunaId);
        $pengirim = auth()->user();

        LaporanDisposisi::create([
            'laporan_id'       => $laporan->id,
            'dari_pengguna_id' => $pengirim?->id,
            'dari_nama'        => $pengirim?->nama_lengkap ?? 'Administrator',
            'ke_pengguna_id'   => $tujuan->id,
            'ke_nama'          => $tujuan->nama_lengkap,
            'instruksi'        => trim($this->instruksi),
            'prioritas'        => $this->prioritas,
            'batas_waktu'      => $this->batasWaktu ?: null,
            'status'           => 'menunggu',
        ]);

        if ($laporan->status === 'baru') {
            $laporan->update(['status' => 'diproses']);
        }

        $this->reset(['kePenggunaId', 'instruksi', 'prioritas', 'batasWaktu']);

        session()->flash('pesan', 'Disposisi untuk "' . $tujuan->nama_lengkap . '" berhasil dikirim.');
    }

    public function ubahStatusDisposisi(string $id, string $status): void
    {
        if (!array_key_exists($status, LaporanDisposisi::STATUS)) {
            return;
        }

        $disposisi = $this->cariDisposisi($id);
        $disposisi->update(['status' => $status]);

        session()->flash('pesan', 'Status disposisi untuk ' . $disposisi->ke_nama . ' diubah menjadi ' . LaporanDisposisi::STATUS[$status]['label'] . '.');
    }

    public function hapusDisposisi(string $id): void
    {
        $disposisi = $this->cariDisposisi($id);

        DB::transaction(function () use ($disposisi) {
            LaporanTindakLanjut::where('disposisi_id', $disposisi->id)->update(['disposisi_id' => null]);
            $disposisi->delete();
        });

        session()->flash('pesan', 'Disposisi untuk ' . $disposisi->ke_nama . ' dihapus.');
    }

    public function simpanTindakLanjut(): void
    {
        $this->validate([
            'disposisiId'        => ['nullable', Rule::exists('portal_laporan_disposisi', 'id')->where('laporan_id', $this->laporanId)],
            'tanggal'            => 'required|date',
            'isi'                => 'required|min:5|max:3000',
            'hasil'              => 'nullable|max:3000',
            'statusTindakLanjut' => 'required|in:proses,selesai',
        ], [
            'tanggal.required'   => 'Tanggal tindak lanjut wajib diisi.',
            'isi.required'       => 'Uraian tindak lanjut wajib diisi.',
            'isi.min'            => 'Uraian tindak lanjut minimal 5 karakter.',
            'disposisiId.exists' => 'Disposisi terkait tidak ditemukan.',
        ]);

        $laporan = LaporanWarga::findOrFail($this->laporanId);
        $petugas = auth()->user();

        $disposisi = null;
        if ($this->disposisiId) {
            $disposisi = $this->cariDisposisi($this->disposisiId);
        }

        LaporanTindakLanjut::create([
            'laporan_id'   => $laporan->id,
            'disposisi_id' => $disposisi?->id,
            'pengguna_id'  => $petugas?->id,
            'petugas'      => $petugas?->nama_lengkap ?? 'Administrator',
            'tanggal'      => $this->tanggal,
            'isi'          => trim($this->isi),
            'hasil'        => trim($this->hasil) ?: null,
            'status'       => $this->statusTindakLanjut,
        ]);

        if ($disposisi && $this->statusTindakLanjut === 'selesai') {
            $disposisi->update(['status' => 'selesai']);
        }

        if ($laporan->status === 'baru') {
            $laporan->update(['status' => 'diproses']);
        }

        $this->reset(['disposisiId', 'isi', 'hasil', 'statusTindakLanjut']);
        $this->tanggal = today('Asia/Jakarta')->toDateString();

        session()->flash('pesan', 'Tindak lanjut laporan "' . $laporan->nomor_laporan . '" berhasil dicatat.');
    }

    public function ubahStatusTindakLanjut(string $id, string $status): void
    {
        if (!array_key_exists($status, LaporanTindakLanjut::STATUS)) {
            return;
        }

        $tindakLanjut = $this->cariTindakLanjut($id);
        $tindakLanjut->update(['status' => $status]);

        session()->flash('pesan', 'Status tindak lanjut diperbarui menjadi ' . LaporanTindakLanjut::STATUS[$status]['label'] . '.');
    }

    public function hapusTindakLanjut(string $id): void
    {
        $this->cariTindakLanjut($id)->delete();

        session()->flash('pesan', 'Catatan tindak lanjut dihapus.');
    }

    protected function cariDisposisi(string $id): LaporanDisposisi
    {
        return LaporanDisposisi::where('laporan_id', $this->laporanId)->findOrFail($id);
    }

    protected function cariTindakLanjut(string $id): LaporanTindakLanjut
    {
        return LaporanTindakLanjut::where('laporan_id', $this->laporanId)->findOrFail($id);
    }

    public function render()
    {
        $laporan = LaporanWarga::with(['disposisi.tindakLanjut', 'tindakLanjut.disposisi', 'waChat.pesan'])->findOrFail($this->laporanId);

        return view('livewire.backend.laporan.laporan-detail', [
            'laporan'          => $laporan,
            'tab'              => $this->tab,
            'penggunaList'     => Pengguna::query()
                ->where('status_aktif', true)
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap']),
            'statusMeta'       => self::STATUS,
            'kategoriMeta'     => LaporanKategori::query()->orderBy('urutan')->orderBy('nama_kategori')->pluck('nama_kategori', 'slug')->all(),
            'prioritasMeta'    => LaporanDisposisi::PRIORITAS,
            'disposisiStatus'  => LaporanDisposisi::STATUS,
            'tindakLanjutStatus' => LaporanTindakLanjut::STATUS,
        ]);
    }
}
