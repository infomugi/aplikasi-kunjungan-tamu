<?php

namespace App\Livewire\Frontend;

use App\Models\Core\PengaturanSitus;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Hubungi Kami & Layanan Informasi')]
class Kontak extends Component
{
    public string $nama = '';
    public string $email = '';
    public string $telepon = '';
    public string $subjek = '';
    public string $pesan = '';
    public bool $terkirim = false;

    protected $rules = [
        'nama'    => 'required|min:3|max:100',
        'email'   => 'required|email',
        'telepon' => 'nullable|max:25',
        'subjek'  => 'required|min:3|max:150',
        'pesan'   => 'required|min:10',
    ];

    protected $messages = [
        'nama.required'   => 'Nama lengkap wajib diisi.',
        'email.required'  => 'Alamat email wajib diisi.',
        'email.email'     => 'Format email tidak valid.',
        'subjek.required' => 'Subjek keperluan wajib diisi.',
        'pesan.required'  => 'Isi pesan wajib diisi.',
        'pesan.min'       => 'Pesan minimal berisi :min karakter.',
    ];

    public function kirimPesan()
    {
        $this->validate();

        $this->terkirim = true;
        $this->reset(['nama', 'email', 'telepon', 'subjek', 'pesan']);
        session()->flash('pesan_sukses', 'Terima kasih! Pesan Anda telah kami terima dan akan segera ditindaklanjuti.');
    }

    public function render()
    {
        $settings = PengaturanSitus::pluck('nilai_pengaturan', 'kunci_pengaturan')->toArray();

        return view('livewire.frontend.kontak', [
            'alamat'     => $settings['alamat_kantor'] ?? 'Jl. Contoh Alamat Kantor Resmi No. 123',
            'telepon'    => $settings['nomor_telepon'] ?? '(021) 1234 5678',
            'email'      => $settings['email_kontak'] ?? 'info@starterkit.test',
            'jamKerja'   => $settings['jam_operasional'] ?? 'Senin - Jumat: 08:00 - 17:00 WIB',
            'instagram'  => $settings['instagram'] ?? 'https://instagram.com',
            'youtube'    => $settings['youtube'] ?? 'https://youtube.com',
            'facebook'   => $settings['facebook'] ?? 'https://facebook.com',
            'googleMaps' => $settings['gmaps_embed'] ?? '',
        ])->layout('components.layouts.app');
    }
}

