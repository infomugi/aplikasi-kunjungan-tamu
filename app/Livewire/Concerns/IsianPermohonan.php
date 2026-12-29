<?php

namespace App\Livewire\Concerns;

use App\Services\Kunjungan\KalenderKerja;
use Carbon\CarbonImmutable;

/** Isian yang dipakai bersama oleh formulir pengajuan, perbaikan, dan tamu tanpa janji. */
trait IsianPermohonan
{
    public string $topik = '';
    public string $tujuan = '';
    public $jumlah = 1;
    public $surat = null;

    /** @var array<int, array{tanggal: string, mulai: string, selesai: string}> */
    public array $jadwal = [
        ['tanggal' => '', 'mulai' => '', 'selesai' => ''],
        ['tanggal' => '', 'mulai' => '', 'selesai' => ''],
    ];

    protected function aturanIsi(bool $suratWajib): array
    {
        return [
            'topik' => 'required|string|min:5|max:200',
            'tujuan' => 'required|string|min:10|max:2000',
            'jumlah' => 'required|integer|min:1|max:1000',
            'surat' => [$suratWajib ? 'required' : 'nullable', 'file', 'max:'.config('kunjungan.maks_berkas_kb'), 'mimes:pdf,jpg,jpeg,png'],
        ];
    }

    protected function aturanJadwal(): array
    {
        return [
            'jadwal' => 'array|size:2',
            'jadwal.0.tanggal' => 'required|date_format:Y-m-d',
            'jadwal.0.mulai' => 'required|date_format:H:i',
            'jadwal.0.selesai' => 'required|date_format:H:i|after:jadwal.0.mulai',
            'jadwal.1.tanggal' => 'nullable|date_format:Y-m-d',
            'jadwal.1.mulai' => 'nullable|required_with:jadwal.1.tanggal|date_format:H:i',
            'jadwal.1.selesai' => 'nullable|required_with:jadwal.1.tanggal|date_format:H:i|after:jadwal.1.mulai',
        ];
    }

    protected function pesanIsi(): array
    {
        return [
            'required' => 'Bagian ini wajib diisi.',
            'required_with' => 'Lengkapi jam untuk pilihan kedua.',
            'min.string' => 'Isi minimal :min karakter.',
            'max.string' => 'Isi maksimal :max karakter.',
            'jumlah.*' => 'Isi jumlah orang, minimal 1.',
            'surat.required' => 'Unggah surat permohonan.',
            'surat.max' => 'Ukuran berkas maksimal 10 MB.',
            'surat.mimes' => 'Berkas harus PDF, JPG, atau PNG.',
            'email' => 'Format email tidak sah.',
            'regex' => 'Format nomor telepon tidak sah.',
            'accepted' => 'Persetujuan ini diperlukan.',
            'date_format' => 'Format tidak sah.',
            'after' => 'Jam selesai harus setelah jam mulai.',
            'in' => 'Pilihan tidak sah.',
        ];
    }

    /** @return array<int, array{0: CarbonImmutable, 1: CarbonImmutable}> */
    protected function usulan(): array
    {
        return collect($this->jadwal)->filter(fn (array $j) => filled($j['tanggal']))
            ->map(fn (array $j) => [KalenderKerja::waktu($j['tanggal'], $j['mulai']), KalenderKerja::waktu($j['tanggal'], $j['selesai'])])->values()->all();
    }

    protected function isi(): array
    {
        return ['topik' => trim($this->topik), 'tujuan' => trim($this->tujuan), 'jumlah' => (int) $this->jumlah];
    }
}
