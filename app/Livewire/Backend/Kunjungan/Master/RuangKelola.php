<?php

namespace App\Livewire\Backend\Kunjungan\Master;

use App\Models\Kunjungan\Jadwal;
use App\Models\Kunjungan\Ruang;
use App\Services\Kunjungan\AuditKunjungan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Ruang')]
class RuangKelola extends Component
{
    public bool $tampilkanModal = false;

    #[Locked]
    public ?string $editId = null;

    public string $nama = '';
    public string $lokasi = '';
    public $kapasitas = null;

    public function boot(): void
    {
        abort_unless((bool) auth()->user()?->isSuperAdmin(), 403);
    }

    public function buka(?string $id = null): void
    {
        $this->resetValidation();
        $this->reset('editId', 'nama', 'lokasi', 'kapasitas');

        if ($id !== null) {
            $ruang = Ruang::findOrFail($id);
            $this->editId = $ruang->id;
            $this->nama = $ruang->nama;
            $this->lokasi = (string) $ruang->lokasi;
            $this->kapasitas = $ruang->kapasitas;
        }

        $this->tampilkanModal = true;
    }

    public function tutup(): void
    {
        $this->tampilkanModal = false;
    }

    public function simpan(AuditKunjungan $audit): void
    {
        $data = $this->validate([
            'nama' => ['required', 'string', 'min:2', 'max:100', Rule::unique('ref_ruang', 'nama')->ignore($this->editId)],
            'lokasi' => 'nullable|string|max:200',
            'kapasitas' => 'nullable|integer|min:1|max:10000',
        ], ['nama.required' => 'Nama ruang wajib diisi.', 'nama.min' => 'Nama ruang minimal 2 karakter.', 'nama.unique' => 'Nama ruang sudah dipakai.', 'kapasitas.*' => 'Isi angka 1 sampai 10000.']);
        $data = ['nama' => trim($data['nama']), 'lokasi' => trim((string) $data['lokasi']) ?: null, 'kapasitas' => $data['kapasitas'] ? (int) $data['kapasitas'] : null];

        DB::transaction(function () use ($data, $audit): void {
            $ruang = $this->editId ? Ruang::findOrFail($this->editId) : new Ruang(['aktif' => true]);
            $lama = $ruang->exists ? $ruang->only(array_keys($data)) : null;
            $ruang->fill($data)->save();
            $audit->catat($lama === null ? 'tambah_ruang' : 'ubah_ruang', $ruang, $lama, $data);
        });

        $this->tampilkanModal = false;
        session()->now('pesan', 'Ruang berhasil disimpan.');
    }

    public function ubahAktif(string $id, AuditKunjungan $audit): void
    {
        $ruang = Ruang::findOrFail($id);

        if ($ruang->aktif && Jadwal::where('ruang_id', $id)->where('aktif', true)->where('selesai', '>', now())->exists()) {
            session()->now('error', 'Ruang ini masih dipakai pada jadwal mendatang. Pindahkan jadwalnya lebih dulu.');

            return;
        }

        DB::transaction(function () use ($ruang, $audit): void {
            $lama = $ruang->aktif;
            $ruang->update(['aktif' => ! $lama]);
            $audit->catat('ubah_ruang', $ruang, ['aktif' => $lama], ['aktif' => ! $lama]);
        });
        session()->now('pesan', $ruang->aktif ? 'Ruang diaktifkan.' : 'Ruang dinonaktifkan.');
    }

    public function render()
    {
        return view('livewire.backend.kunjungan.master.ruang-kelola', ['daftar' => Ruang::orderBy('nama')->get()]);
    }
}
