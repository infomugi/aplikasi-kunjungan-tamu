<?php

namespace App\Livewire\Concerns;

use App\Services\Kunjungan\KalenderKerja;
use App\Support\Kunjungan\AturanIsian;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Validation\ValidationException;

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
            'topik' => ['required', 'string', 'min:5', 'max:200', AturanIsian::TEKS],
            'tujuan' => ['required', 'string', 'min:10', 'max:2000', AturanIsian::TEKS],
            'jumlah' => 'required|integer|min:1|max:1000',
            'surat' => [$suratWajib ? 'required' : 'nullable', 'file', 'max:'.config('kunjungan.maks_berkas_kb'), 'mimes:pdf,jpg,jpeg,png'],
        ];
    }

    protected function aturanJadwal(): array
    {
        return [
            'jadwal' => 'array|size:2',
            'jadwal.0.tanggal' => ['bail', 'required', 'date_format:Y-m-d', $this->hariBisaDipilih()],
            'jadwal.0.mulai' => 'required|date_format:H:i',
            'jadwal.0.selesai' => 'required|date_format:H:i|after:jadwal.0.mulai',
            'jadwal.1.tanggal' => ['bail', 'nullable', 'date_format:Y-m-d', $this->hariBisaDipilih()],
            'jadwal.1.mulai' => 'nullable|required_with:jadwal.1.tanggal|date_format:H:i',
            'jadwal.1.selesai' => 'nullable|required_with:jadwal.1.tanggal|date_format:H:i|after:jadwal.1.mulai',
        ];
    }

    private function hariBisaDipilih(): Closure
    {
        return function (string $nama, string $nilai, Closure $gagal): void {
            $kalender = app(KalenderKerja::class);
            $paling = $kalender->tambah(now(), $kalender->batas('pengajuan'))->startOfDay();
            $hari = KalenderKerja::waktu($nilai, '00:00');

            if ($hari < $paling) {
                $gagal('Paling cepat '.$paling->locale('id')->isoFormat('D MMMM Y').'.');
            } elseif (! $kalender->hariKerja($hari)) {
                $gagal('Tanggal ini hari libur. Pilih hari kerja.');
            }
        };
    }

    public function updatedIsianPermohonan(string $nama): void
    {
        if ($nama !== 'surat') {
            $this->periksaSatu($nama, [...$this->aturanIsi(suratWajib: false), ...$this->aturanJadwal()]);
        }
    }

    /** Memeriksa satu isian saat ditinggalkan. Galatnya tidak dilempar, supaya fokus tidak berpindah. */
    protected function periksaSatu(string $nama, array $aturan): void
    {
        if (! array_key_exists($nama, $aturan)) {
            return;
        }

        $this->resetErrorBag($nama);

        try {
            $this->validateOnly($nama, $aturan, $this->pesanIsi());
        } catch (ValidationException $e) {
            $this->addError($nama, $e->validator->errors()->first($nama));
        }
    }

    protected function pesanIsi(): array
    {
        return [
            'required' => 'Bagian ini wajib diisi.',
            'required_with' => 'Lengkapi jam untuk pilihan kedua.',
            'min' => ['string' => 'Isi minimal :min karakter.'],
            'max' => ['string' => 'Isi maksimal :max karakter.'],
            'jumlah.*' => 'Isi angka 1 sampai 1000.',
            'surat.required' => 'Unggah surat permohonan.',
            'surat.max' => 'Ukuran berkas maksimal 10 MB.',
            'surat.mimes' => 'Berkas harus PDF, JPG, atau PNG.',
            'email' => 'Format email tidak sah. Contoh: nama@instansi.go.id.',
            'telepon.regex' => 'Nomor harus diawali 08 atau 62 dan berisi 10 sampai 13 digit.',
            'nama.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, koma, dan tanda hubung.',
            'nomor.regex' => 'Format nomor kunjungan: KJ-2026-000123.',
            'regex' => 'Isian harus memuat huruf.',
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
