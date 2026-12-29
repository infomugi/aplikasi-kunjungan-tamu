<?php

namespace App\Livewire\Backend\Kunjungan\Master;

use App\Models\Kunjungan\UnitKerja;
use App\Services\Kunjungan\AuditKunjungan;
use App\Support\Kunjungan\AturanIsian;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Unit Kerja - CMS Admin')]
class UnitKerjaKelola extends Component
{
    public string $cari = '';
    public bool $tampilkanModal = false;

    #[Locked]
    public ?string $editId = null;

    public string $nama = '';
    public string $singkatan = '';
    public string $jenis = 'opd';
    public string $induk_id = '';

    /** Diperiksa ulang pada setiap permintaan Livewire, bukan hanya saat halaman dibuka. */
    public function boot(): void
    {
        abort_unless((bool) auth()->user()?->isSuperAdmin(), 403);
    }

    public function resetCari(): void
    {
        $this->cari = '';
    }

    public function bukaTambah(): void
    {
        $this->resetValidation();
        $this->reset(['editId', 'nama', 'singkatan', 'jenis']);
        $this->induk_id = (string) UnitKerja::where('jenis', UnitKerja::SETDA)->value('id');
        $this->tampilkanModal = true;
    }

    public function bukaEdit(string $id): void
    {
        $this->resetValidation();
        $unit = UnitKerja::findOrFail($id);
        $this->editId = $unit->id;
        $this->nama = $unit->nama;
        $this->singkatan = (string) $unit->singkatan;
        $this->jenis = $unit->jenis;
        $this->induk_id = (string) $unit->induk_id;
        $this->tampilkanModal = true;
    }

    public function tutup(): void
    {
        $this->tampilkanModal = false;
        $this->resetValidation();
    }

    public function simpan(AuditKunjungan $audit): void
    {
        $unit = $this->editId ? UnitKerja::findOrFail($this->editId) : new UnitKerja(['aktif' => true]);
        $puncak = $unit->jenis === UnitKerja::SETDA;

        // Pimpinan di unit jenis setda melihat semua kunjungan, jadi unit puncak hanya satu.
        $jenis = $puncak ? [UnitKerja::SETDA] : array_diff(array_keys(UnitKerja::JENIS), [UnitKerja::SETDA]);

        $data = $this->validate([
            'nama' => ['required', 'string', 'min:3', 'max:150', AturanIsian::TEKS, Rule::unique('ref_unit_kerja', 'nama')->ignore($this->editId)],
            'singkatan' => ['nullable', 'string', 'max:30', AturanIsian::TEKS],
            'jenis' => ['required', Rule::in($jenis)],
            'induk_id' => $puncak ? 'nullable' : 'required|exists:ref_unit_kerja,id',
        ], [
            'nama.required' => 'Nama unit wajib diisi.',
            'nama.regex' => 'Nama unit harus memuat huruf.',
            'singkatan.regex' => 'Singkatan harus memuat huruf.',
            'nama.min' => 'Nama unit minimal 3 karakter.',
            'nama.unique' => 'Nama unit sudah dipakai.',
            'jenis.in' => 'Jenis unit tidak dapat dipilih.',
            'induk_id.required' => 'Unit induk wajib dipilih.',
            'induk_id.exists' => 'Unit induk tidak ditemukan.',
        ]);

        if ($this->editId && ! $puncak && in_array($data['induk_id'], UnitKerja::denganTurunan([$this->editId]), true)) {
            $this->addError('induk_id', 'Unit induk tidak boleh unit ini sendiri atau unit di bawahnya.');

            return;
        }

        $data = [
            'nama' => trim($data['nama']),
            'singkatan' => trim((string) $data['singkatan']) ?: null,
            'jenis' => $data['jenis'],
            'induk_id' => $puncak ? null : $data['induk_id'],
        ];

        DB::transaction(function () use ($unit, $data, $audit): void {
            $lama = $unit->exists ? $unit->only(array_keys($data)) : null;
            $unit->fill($data)->save();
            $audit->catat($lama === null ? 'tambah_unit' : 'ubah_unit', $unit, $lama, $data);
        });

        $this->tampilkanModal = false;
        session()->flash('pesan', 'Unit kerja berhasil disimpan.');
    }

    public function ubahAktif(string $id, AuditKunjungan $audit): void
    {
        $unit = UnitKerja::findOrFail($id);

        if ($unit->jenis === UnitKerja::SETDA) {
            session()->flash('error', 'Sekretariat Daerah tidak dapat dinonaktifkan.');

            return;
        }

        DB::transaction(function () use ($unit, $audit): void {
            $lama = $unit->aktif;
            $unit->update(['aktif' => ! $lama]);
            $audit->catat('ubah_unit', $unit, ['aktif' => $lama], ['aktif' => ! $lama]);
        });

        session()->flash('pesan', $unit->aktif ? 'Unit diaktifkan.' : 'Unit dinonaktifkan. Penugasan di unit ini tidak berlaku sampai unit diaktifkan lagi.');
    }

    public function render()
    {
        $kata = trim($this->cari);

        return view('livewire.backend.kunjungan.master.unit-kerja-kelola', [
            'daftar' => UnitKerja::with('induk')
                ->when($kata !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$kata}%")->orWhere('singkatan', 'like', "%{$kata}%")))
                ->orderBy('nama')->get(),
            'pilihanInduk' => $this->tampilkanModal
                ? UnitKerja::aktif()->when($this->editId, fn ($q) => $q->whereKeyNot($this->editId))->orderBy('nama')->get()
                : collect(),
        ]);
    }
}
