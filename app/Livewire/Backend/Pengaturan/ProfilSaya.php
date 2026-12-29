<?php

namespace App\Livewire\Backend\Pengaturan;

use App\Models\Core\Pengguna;
use App\Services\StorageService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Edit Profil Saya - CMS Starterkit')]
class ProfilSaya extends Component
{
    use WithFileUploads;

    public string $tabAktif = 'profil'; // 'profil' atau 'password'

    // Form Profil
    public string $nama_lengkap = '';
    public string $email = '';
    public string $nomor_telepon = '';
    public string $foto_profil = '';
    public $uploadFotoProfil = null;

    // Form Password
    public string $kata_sandi_lama = '';
    public string $kata_sandi_baru = '';
    public string $konfirmasi_kata_sandi = '';
    public bool $showCurrentPassword = false;
    public bool $showNewPassword = false;

    public function mount(): void
    {
        /** @var Pengguna|null $user */
        $user = Auth::user();
        if (!$user) {
            $this->redirectRoute('login');
            return;
        }

        $this->nama_lengkap = $user->nama_lengkap ?? '';
        $this->email = $user->email ?? '';
        $this->nomor_telepon = $user->nomor_telepon ?? '';
        $this->foto_profil = $user->foto_profil ?? '';
    }

    public function toggleShowCurrentPassword(): void
    {
        $this->showCurrentPassword = !$this->showCurrentPassword;
    }

    public function toggleShowNewPassword(): void
    {
        $this->showNewPassword = !$this->showNewPassword;
    }

    public function setTab(string $tab): void
    {
        $this->tabAktif = $tab;
        $this->resetErrorBag();
    }

    public function simpanProfil(): void
    {
        /** @var Pengguna $user */
        $user = Auth::user();

        $this->validate([
            'nama_lengkap' => 'required|min:3|max:100',
            'email' => 'required|email|unique:sys_pengguna,email,' . $user->id . ',id,dihapus_pada,NULL',
            'nomor_telepon' => ['nullable', \App\Support\Kunjungan\AturanIsian::TELEPON],
            'uploadFotoProfil' => 'nullable|image|max:5120', // Maks 5MB
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan oleh pengguna lain.',
            'nomor_telepon.regex' => 'Isi nomor telepon dengan angka, 8 sampai 15 digit.',
            'uploadFotoProfil.image' => 'Berkas foto profil harus berupa format gambar (JPG, PNG, WEBP).',
            'uploadFotoProfil.max' => 'Ukuran foto profil maksimal 5MB.',
        ]);

        /** @var StorageService $storage */
        $storage = app(StorageService::class);

        $pathFoto = $this->foto_profil ?: null;
        if ($this->uploadFotoProfil) {
            if (!empty($this->foto_profil)) {
                $storage->hapusFile($this->foto_profil);
            }
            $pathFoto = $storage->uploadGambar($this->uploadFotoProfil, 'pengguna/profil');
            $this->foto_profil = $pathFoto;
            $this->uploadFotoProfil = null;
        }

        $user->update([
            'nama_lengkap' => trim($this->nama_lengkap),
            'email' => strtolower(trim($this->email)),
            'nomor_telepon' => trim($this->nomor_telepon),
            'foto_profil' => $pathFoto,
        ]);

        session()->flash('pesan_profil', 'Informasi profil dan foto berhasil diperbarui!');
    }

    public function hapusFoto(): void
    {
        /** @var Pengguna $user */
        $user = Auth::user();

        if (!empty($user->foto_profil)) {
            /** @var StorageService $storage */
            $storage = app(StorageService::class);
            $storage->hapusFile($user->foto_profil);

            $user->update(['foto_profil' => null]);
            $this->foto_profil = '';
            $this->uploadFotoProfil = null;

            session()->flash('pesan_profil', 'Foto profil berhasil dihapus.');
        }
    }

    public function perbaruiPassword(): void
    {
        /** @var Pengguna $user */
        $user = Auth::user();

        $this->validate([
            'kata_sandi_lama' => 'required',
            'kata_sandi_baru' => 'required|min:6|different:kata_sandi_lama',
            'konfirmasi_kata_sandi' => 'required|same:kata_sandi_baru',
        ], [
            'kata_sandi_lama.required' => 'Kata sandi saat ini wajib diisi.',
            'kata_sandi_baru.required' => 'Kata sandi baru wajib diisi.',
            'kata_sandi_baru.min' => 'Kata sandi baru minimal 6 karakter.',
            'kata_sandi_baru.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            'konfirmasi_kata_sandi.required' => 'Konfirmasi kata sandi baru wajib diisi.',
            'konfirmasi_kata_sandi.same' => 'Konfirmasi kata sandi tidak cocok dengan kata sandi baru.',
        ]);

        if (!Hash::check($this->kata_sandi_lama, $user->kata_sandi)) {
            $this->addError('kata_sandi_lama', 'Kata sandi saat ini yang Anda masukkan salah.');
            return;
        }

        $user->update([
            'kata_sandi' => Hash::make($this->kata_sandi_baru),
        ]);

        $this->reset(['kata_sandi_lama', 'kata_sandi_baru', 'konfirmasi_kata_sandi']);
        session()->flash('pesan_password', 'Kata sandi akun Anda berhasil diperbarui!');
    }

    public function render()
    {
        return view('livewire.backend.pengaturan.profil-saya', [
            'user' => Auth::user(),
        ]);
    }
}
