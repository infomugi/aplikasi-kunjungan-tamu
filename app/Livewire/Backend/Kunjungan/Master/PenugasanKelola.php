<?php

namespace App\Livewire\Backend\Kunjungan\Master;

use App\Models\Core\Pengguna;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\UnitKerja;
use App\Services\Kunjungan\AuditKunjungan;
use App\Support\Kunjungan\AturanIsian;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Penugasan hanya ditambah atau dicabut, tidak diubah, supaya riwayat pejabat
 * dan Plt pada tanggal tertentu tetap utuh.
 */
#[Layout('components.layouts.admin')]
#[Title('Penugasan Kunjungan - CMS Admin')]
class PenugasanKelola extends Component
{
    use WithPagination;

    /** Peran yang melihat lintas unit hanya boleh ditempatkan di lingkungan Setda. */
    private const KHUSUS_SETDA = [Penugasan::VERIFIKATOR, Penugasan::RESEPSIONIS];

    public string $cari = '';
    public bool $tampilkanModal = false;
    public string $pengguna_id = '';
    public string $unit_kerja_id = '';
    public string $jabatan = '';
    public string $peran = '';
    public string $mulai = '';
    public string $selesai = '';
    public string $mewakili_id = '';

    public function boot(): void
    {
        abort_unless((bool) auth()->user()?->isSuperAdmin(), 403);
    }

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function resetCari(): void
    {
        $this->cari = '';
        $this->resetPage();
    }

    public function bukaTambah(): void
    {
        $this->resetValidation();
        $this->reset(['pengguna_id', 'unit_kerja_id', 'jabatan', 'peran', 'selesai', 'mewakili_id']);
        $this->mulai = today('Asia/Jakarta')->toDateString();
        $this->tampilkanModal = true;
    }

    public function tutup(): void
    {
        $this->tampilkanModal = false;
        $this->resetValidation();
    }

    public function simpan(AuditKunjungan $audit): void
    {
        $data = $this->validate([
            'pengguna_id' => ['required', Rule::exists('sys_pengguna', 'id')->whereNull('dihapus_pada')],
            'unit_kerja_id' => ['required', Rule::exists('ref_unit_kerja', 'id')->where('aktif', true)],
            'jabatan' => ['required', 'string', 'min:3', 'max:150', AturanIsian::TEKS],
            'peran' => ['required', Rule::in(array_keys(Penugasan::PERAN))],
            'mulai' => 'required|date_format:Y-m-d',
            'selesai' => 'nullable|date_format:Y-m-d|after_or_equal:mulai',
            'mewakili_id' => 'nullable|exists:kunjungan_penugasan,id',
        ], [
            'pengguna_id.*' => 'Pilih pengguna.',
            'unit_kerja_id.*' => 'Pilih unit kerja yang aktif.',
            'jabatan.required' => 'Jabatan wajib diisi.',
            'jabatan.*' => 'Isi jabatan dengan huruf, 3 sampai 150 karakter.',
            'peran.*' => 'Pilih peran.',
            'mulai.*' => 'Tanggal mulai wajib diisi.',
            'selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        if (Pengguna::findOrFail($data['pengguna_id'])->isSuperAdmin()) {
            $this->addError('pengguna_id', 'Super Admin tidak dapat diberi penugasan. Gunakan akun pegawai terpisah.');

            return;
        }

        $unit = UnitKerja::findOrFail($data['unit_kerja_id']);

        if (in_array($data['peran'], self::KHUSUS_SETDA, true) && ! in_array($unit->jenis, ['setda', 'asisten', 'bagian'], true)) {
            $this->addError('peran', 'Peran ini hanya untuk unit di lingkungan Sekretariat Daerah.');

            return;
        }

        $data['selesai'] = $data['selesai'] ?: null;
        $data['mewakili_id'] = $data['mewakili_id'] ?: null;

        if ($data['mewakili_id']) {
            $diwakili = Penugasan::findOrFail($data['mewakili_id']);

            if ($diwakili->unit_kerja_id !== $data['unit_kerja_id'] || $diwakili->peran !== $data['peran'] || $diwakili->pengguna_id === $data['pengguna_id']) {
                $this->addError('mewakili_id', 'Pejabat yang diwakili harus orang lain dengan unit dan peran yang sama.');

                return;
            }

            if ($data['selesai'] === null) {
                $this->addError('selesai', 'Penugasan Plt/Plh wajib memiliki tanggal selesai.');

                return;
            }
        }

        $bentrok = Penugasan::whereNull('dicabut_pada')
            ->where('pengguna_id', $data['pengguna_id'])
            ->where('unit_kerja_id', $data['unit_kerja_id'])
            ->where('peran', $data['peran'])
            ->where(fn ($q) => $q->whereNull('selesai')->orWhereDate('selesai', '>=', $data['mulai']))
            ->when($data['selesai'], fn ($q) => $q->whereDate('mulai', '<=', $data['selesai']))
            ->exists();

        if ($bentrok) {
            $this->addError('pengguna_id', 'Pengguna sudah memiliki penugasan yang sama pada rentang tanggal ini.');

            return;
        }

        DB::transaction(function () use ($data, $audit): void {
            $penugasan = Penugasan::create($data);
            $audit->catat('tambah_penugasan', $penugasan, null, $data);
        });

        $this->tampilkanModal = false;
        session()->flash('pesan', 'Penugasan berhasil ditambahkan.');
    }

    public function cabut(string $id, AuditKunjungan $audit): void
    {
        DB::transaction(function () use ($id, $audit): void {
            $penugasan = Penugasan::whereNull('dicabut_pada')->lockForUpdate()->findOrFail($id);
            $penugasan->update(['dicabut_pada' => now()]);
            $audit->catat('cabut_penugasan', $penugasan, null, ['dicabut_pada' => (string) $penugasan->dicabut_pada]);
        });

        session()->flash('pesan', 'Penugasan dicabut. Aksesnya berhenti saat ini juga.');
    }

    public function render()
    {
        $kata = trim($this->cari);
        $modal = $this->tampilkanModal;

        return view('livewire.backend.kunjungan.master.penugasan-kelola', [
            'daftar' => Penugasan::with(['pengguna', 'unitKerja', 'mewakili.pengguna'])
                ->when($kata !== '', fn ($q) => $q->where(fn ($w) => $w->where('jabatan', 'like', "%{$kata}%")
                    ->orWhereHas('pengguna', fn ($p) => $p->where('nama_lengkap', 'like', "%{$kata}%"))
                    ->orWhereHas('unitKerja', fn ($u) => $u->where('nama', 'like', "%{$kata}%"))))
                ->orderByRaw('dicabut_pada is not null')->orderByDesc('mulai')->paginate(20),
            'hariIni' => today('Asia/Jakarta')->toDateString(),
            'pilihanPengguna' => $modal
                ? Pengguna::with('peran')->where('status_aktif', true)->orderBy('nama_lengkap')->get()->reject->isSuperAdmin()
                : collect(),
            'pilihanUnit' => $modal ? UnitKerja::aktif()->orderBy('nama')->get() : collect(),
            'pilihanDiwakili' => $modal ? Penugasan::berlaku()->with(['pengguna', 'unitKerja'])->orderBy('jabatan')->get() : collect(),
        ]);
    }
}
