<?php

namespace App\Livewire\Backend\Kunjungan;

use App\Livewire\Concerns\MenanganiAlurKunjungan;
use App\Models\Kunjungan\DisposisiPenerima;
use App\Models\Kunjungan\Disposisi;
use App\Models\Kunjungan\Jadwal;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\Ruang;
use App\Models\Kunjungan\TindakLanjut;
use App\Models\Kunjungan\UnitKerja;
use App\Services\Kunjungan\BerkasKunjunganService;
use App\Services\Kunjungan\DisposisiService;
use App\Services\Kunjungan\JadwalService;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\LaporanService;
use App\Services\Kunjungan\NotifikasiKunjungan;
use App\Services\Kunjungan\PermohonanService;
use App\Support\Kunjungan\AksesKunjungan;
use App\Support\Kunjungan\AturanIsian;
use Closure;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Satu halaman kerja untuk semua peran; panel yang tampil mengikuti Policy dan status. */
#[Layout('components.layouts.admin')]
#[Title('Detail Kunjungan')]
class KunjunganDetail extends Component
{
    use MenanganiAlurKunjungan, WithFileUploads;

    #[Locked]
    public string $kunjunganId = '';

    /** Versi yang sedang dilihat petugas; berbeda dari basis data berarti sudah diubah orang lain. */
    #[Locked]
    public int $versi = 0;

    public string $alasan = '';
    public string $bidang = '';

    public string $koordinator = '';
    public array $pendukung = [];
    public string $instruksi = '';
    public string $sifat = 'biasa';
    public string $batas_waktu = '';

    public string $alasan_kembali = '';
    public array $unit_terusan = [];
    public string $instruksi_terusan = '';

    public array $pic = [];

    public string $ruang = '';
    public string $tanggal = '';
    public string $jam_mulai = '';
    public string $jam_selesai = '';

    public string $ringkasan = '';
    public string $peserta = '';
    public array $dokumentasi = [];

    /** @var array<int, array{uraian: string, unit_kerja_id: string, tenggat: string}> */
    public array $tindak_lanjut = [];

    public function mount(string $id): void
    {
        $this->kunjunganId = $id;
        $kunjungan = $this->muat();
        $this->versi = $kunjungan->versi;
        $this->bidang = (string) $kunjungan->unit_bidang_id;
        $this->pic = $kunjungan->pic()->pluck('pengguna_id')->all();
        $this->isiJadwal($kunjungan);

        if ($this->boleh('siapkanKonsep', $kunjungan) && $kunjungan->status === 'TERVERIFIKASI') {
            $konsep = $kunjungan->disposisi()->whereNull('dikirim_pada')->with('penerima')->first();

            if ($konsep) {
                $this->koordinator = (string) $konsep->penerima->firstWhere('sebagai', DisposisiPenerima::KOORDINATOR)?->unit_kerja_id;
                $this->pendukung = $konsep->penerima->where('sebagai', DisposisiPenerima::PENDUKUNG)->pluck('unit_kerja_id')->values()->all();
                $this->instruksi = $konsep->instruksi;
                $this->sifat = $konsep->sifat;
                $this->batas_waktu = (string) $konsep->batas_waktu?->toDateString();
            }
        }

        $unitSaya = AksesKunjungan::penugasan(auth()->user())->where('peran', Penugasan::ADMIN_OPD)->pluck('unit_kerja_id');
        DisposisiPenerima::whereNull('dibaca_pada')->whereIn('unit_kerja_id', $unitSaya)
            ->whereHas('disposisi', fn ($q) => $q->where('kunjungan_id', $id)->whereNotNull('dikirim_pada'))
            ->update(['dibaca_pada' => now()]);
    }

    public function verifikasi(string $keputusan, PermohonanService $layanan): void
    {
        abort_unless(in_array($keputusan, ['setuju', 'perbaiki', 'usul_tolak'], true), 422);
        $this->validate([
            'alasan' => $keputusan === 'setuju' ? 'nullable|string|max:1000' : ['required', 'string', 'min:5', 'max:1000', AturanIsian::TEKS],
            'bidang' => 'nullable|exists:ref_unit_kerja,id',
        ], $this->pesanValidasi());
        $this->kerjakan(fn (Kunjungan $k) => $layanan->verifikasi($k, $this->versi, auth()->user(), $keputusan, $this->alasan, $this->bidang), 'Hasil verifikasi disimpan.');
    }

    public function simpanKonsep(DisposisiService $layanan): void
    {
        $data = $this->dataDisposisi();
        $this->kerjakan(fn (Kunjungan $k) => $layanan->simpanKonsep($k, $this->versi, auth()->user(), $data), 'Konsep disposisi disimpan.', kosongkan: false);
    }

    public function kirimDisposisi(DisposisiService $layanan): void
    {
        $data = $this->dataDisposisi();
        $this->kerjakan(fn (Kunjungan $k) => $layanan->kirim($k, $this->versi, auth()->user(), $data), 'Disposisi dikirim.');
    }

    public function tolak(DisposisiService $layanan): void
    {
        $this->wajibAlasan();
        $this->kerjakan(fn (Kunjungan $k) => $layanan->tolak($k, $this->versi, auth()->user(), $this->alasan), 'Permohonan ditolak.');
    }

    public function alihkan(DisposisiService $layanan): void
    {
        $this->wajibAlasan();
        $this->kerjakan(fn (Kunjungan $k) => $layanan->alihkan($k, $this->versi, auth()->user(), $this->alasan), 'Disposisi ditarik. Pilih unit pengganti lalu kirim lagi.');
    }

    public function tanggapi(string $penerimaId, bool $terima, DisposisiService $layanan): void
    {
        if (! $terima) {
            $this->validate(['alasan_kembali' => ['required', 'string', 'min:5', 'max:1000', AturanIsian::TEKS]], $this->pesanValidasi());
        }

        $this->kerjakan(fn () => $layanan->tanggapi($this->penerima($penerimaId), auth()->user(), $terima, $this->alasan_kembali), $terima ? 'Disposisi diterima.' : 'Disposisi dikembalikan.');
    }

    public function teruskan(string $penerimaId, DisposisiService $layanan): void
    {
        $this->validate(['unit_terusan' => 'required|array|min:1', 'unit_terusan.*' => 'uuid', 'instruksi_terusan' => ['required', 'string', 'min:5', 'max:2000', AturanIsian::TEKS]], $this->pesanValidasi());
        $this->kerjakan(fn () => $layanan->teruskan($this->penerima($penerimaId), auth()->user(), $this->unit_terusan, $this->instruksi_terusan), 'Disposisi diteruskan.');
    }

    public function simpanPic(DisposisiService $layanan): void
    {
        $this->validate(['pic' => 'required|array|min:1', 'pic.*' => 'uuid'], $this->pesanValidasi());
        $this->kerjakan(fn (Kunjungan $k) => $layanan->tetapkanPic($k, $this->versi, auth()->user(), $this->pic), 'PIC disimpan.');
    }

    public function usulkanJadwal(JadwalService $layanan): void
    {
        [$mulai, $selesai] = $this->waktuJadwal();
        $this->kerjakan(fn (Kunjungan $k) => $layanan->usulkan($k, auth()->user(), $mulai, $selesai), 'Usulan jadwal disimpan.');
    }

    public function pakaiUsulan(string $id): void
    {
        $usulan = $this->muat()->usulanJadwal()->findOrFail($id);
        $this->tanggal = $usulan->mulai->timezone(KalenderKerja::ZONA)->toDateString();
        $this->jam_mulai = $usulan->mulai->timezone(KalenderKerja::ZONA)->format('H:i');
        $this->jam_selesai = $usulan->selesai->timezone(KalenderKerja::ZONA)->format('H:i');
    }

    public function tetapkanJadwal(JadwalService $layanan): void
    {
        $this->validate(['ruang' => 'required|exists:ref_ruang,id'], $this->pesanValidasi());
        [$mulai, $selesai] = $this->waktuJadwal();
        $this->kerjakan(fn (Kunjungan $k) => $layanan->tetapkan($k, $this->versi, auth()->user(), $this->ruang, $mulai, $selesai), 'Jadwal ditetapkan dan undangan dikirim.');
    }

    public function ubahJadwal(JadwalService $layanan): void
    {
        $this->wajibAlasan();
        $this->kerjakan(fn (Kunjungan $k) => $layanan->ubah($k, $this->versi, auth()->user(), $this->alasan), 'Jadwal lama dan kode QR-nya dicabut. Tetapkan jadwal baru.');
    }

    public function kirimUlang(NotifikasiKunjungan $notifikasi): void
    {
        $this->kerjakan(fn (Kunjungan $k) => $notifikasi->kirimUlang($k, auth()->user()), 'Pesan untuk tamu dikirim ulang.', kosongkan: false);
    }

    /** Pemakaian ruang pada tanggal yang dipilih, supaya bentrok terlihat sebelum disimpan. */
    private function pemakaianRuang(): \Illuminate\Support\Collection
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->tanggal) || strtotime($this->tanggal) === false) {
            return collect();
        }

        $awal = KalenderKerja::waktu($this->tanggal, '00:00');

        return Jadwal::where('aktif', true)->where('mulai', '<', $awal->addDay()->utc())->where('selesai', '>', $awal->utc())
            ->orderBy('mulai')->get(['ruang_id', 'mulai', 'selesai'])->groupBy('ruang_id')
            ->map(fn ($j) => $j->map(fn (Jadwal $x) => $x->mulai->timezone(KalenderKerja::ZONA)->format('H.i').'-'.$x->selesai->timezone(KalenderKerja::ZONA)->format('H.i'))->join(', '));
    }

    public function tambahTindakLanjut(): void
    {
        if (count($this->tindak_lanjut) < 20) {
            $this->tindak_lanjut[] = ['uraian' => '', 'unit_kerja_id' => '', 'tenggat' => ''];
        }
    }

    public function hapusTindakLanjut(int $i): void
    {
        unset($this->tindak_lanjut[$i]);
        $this->tindak_lanjut = array_values($this->tindak_lanjut);
    }

    public function simpanLaporan(LaporanService $layanan): void
    {
        $data = $this->validate([
            'ringkasan' => ['required', 'string', 'min:10', 'max:5000', AturanIsian::TEKS],
            'peserta' => 'nullable|string|max:3000',
            'dokumentasi' => 'array|max:10',
            'dokumentasi.*' => ['file', 'max:'.config('kunjungan.maks_berkas_kb'), 'mimes:pdf,jpg,jpeg,png'],
            'tindak_lanjut' => 'array|max:20',
            'tindak_lanjut.*.uraian' => ['required', 'string', 'min:5', 'max:1000', AturanIsian::TEKS],
            'tindak_lanjut.*.unit_kerja_id' => 'required|exists:ref_unit_kerja,id',
            'tindak_lanjut.*.tenggat' => 'required|date_format:Y-m-d|after_or_equal:'.now(KalenderKerja::ZONA)->toDateString(),
        ], $this->pesanValidasi());
        $tindakLanjut = array_map(fn (array $t) => ['uraian' => $t['uraian'], 'unit_kerja_id' => $t['unit_kerja_id'], 'tenggat' => $t['tenggat']], $data['tindak_lanjut'] ?? []);

        $this->kerjakan(fn (Kunjungan $k) => $layanan->simpan($k, $this->versi, auth()->user(), $this->ringkasan, $this->peserta, $tindakLanjut, $this->dokumentasi), 'Laporan disimpan. Kunjungan selesai.');
    }

    public function tuntaskan(string $id, LaporanService $layanan): void
    {
        $this->kerjakan(function (Kunjungan $k) use ($id, $layanan): void {
            $item = TindakLanjut::whereHas('laporan', fn ($q) => $q->where('kunjungan_id', $k->getKey()))->findOrFail($id);
            $layanan->tuntaskan($item, auth()->user());
        }, 'Tindak lanjut ditandai tuntas.');
    }

    public function unduh(string $berkasId, BerkasKunjunganService $layanan): void
    {
        $kunjungan = $this->muat();
        $this->authorize('lihatIsi', $kunjungan);
        $this->redirect($layanan->tautan($kunjungan->berkas()->findOrFail($berkasId)));
    }

    private function kerjakan(Closure $kerja, string $pesan, bool $kosongkan = true): void
    {
        $kunjungan = $this->muat();
        $berhasil = $this->jalankan(fn () => $kerja($kunjungan), $pesan);
        $segar = Kunjungan::terlihatOleh(auth()->user())->find($this->kunjunganId);

        if ($segar === null) {
            // Misalnya OPD yang baru mengembalikan disposisi: kunjungan bukan lagi urusannya.
            session()->flash($berhasil ? 'pesan' : 'error', $berhasil ? $pesan : 'Kunjungan ini tidak lagi dapat Anda buka.');
            $this->redirectRoute('admin.kunjungan', navigate: true);

            return;
        }

        $this->versi = $segar->versi;

        if ($berhasil && $kosongkan) {
            $this->reset('alasan', 'alasan_kembali', 'unit_terusan', 'instruksi_terusan', 'ringkasan', 'peserta', 'dokumentasi', 'tindak_lanjut');
            $this->pic = $segar->pic()->pluck('pengguna_id')->all();
        }
    }

    private function muat(): Kunjungan
    {
        return Kunjungan::terlihatOleh(auth()->user())->findOrFail($this->kunjunganId);
    }

    private function penerima(string $id): DisposisiPenerima
    {
        return DisposisiPenerima::with('disposisi.kunjungan')
            ->whereHas('disposisi', fn ($q) => $q->where('kunjungan_id', $this->kunjunganId))->findOrFail($id);
    }

    private function boleh(string $hak, Kunjungan $kunjungan): bool
    {
        return auth()->user()->can($hak, $kunjungan);
    }

    private function wajibAlasan(): void
    {
        $this->validate(['alasan' => ['required', 'string', 'min:5', 'max:1000', AturanIsian::TEKS]], $this->pesanValidasi());
    }

    private function dataDisposisi(): array
    {
        return $this->validate([
            'koordinator' => 'required|exists:ref_unit_kerja,id',
            'pendukung' => 'array',
            'pendukung.*' => 'exists:ref_unit_kerja,id',
            'instruksi' => ['required', 'string', 'min:5', 'max:2000', AturanIsian::TEKS],
            'sifat' => 'required|in:biasa,segera,rahasia',
            'batas_waktu' => 'nullable|date_format:Y-m-d|after_or_equal:'.now(KalenderKerja::ZONA)->toDateString(),
        ], $this->pesanValidasi());
    }

    private function waktuJadwal(): array
    {
        $this->validate([
            'tanggal' => 'required|date_format:Y-m-d|after_or_equal:'.now(KalenderKerja::ZONA)->toDateString(),
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
        ], $this->pesanValidasi());

        return [KalenderKerja::waktu($this->tanggal, $this->jam_mulai), KalenderKerja::waktu($this->tanggal, $this->jam_selesai)];
    }

    private function isiJadwal(Kunjungan $kunjungan): void
    {
        if ($usulan = $kunjungan->usulanJadwal()->first()) {
            $this->pakaiUsulan($usulan->id);
        }
    }

    private function pesanValidasi(): array
    {
        return [
            'required' => 'Bagian ini wajib diisi.',
            'min' => ['string' => 'Isi minimal :min karakter.', 'array' => 'Pilih minimal :min.'],
            'max' => ['string' => 'Isi maksimal :max karakter.', 'file' => 'Ukuran berkas maksimal 10 MB.', 'array' => 'Maksimal :max isian.'],
            'mimes' => 'Berkas harus PDF, JPG, atau PNG.',
            'exists' => 'Pilihan tidak ditemukan.',
            'after' => 'Jam selesai harus setelah jam mulai.',
            'after_or_equal' => 'Tanggal tidak boleh sudah lewat.',
            'date_format' => 'Format tidak sah.',
            'regex' => 'Isian harus memuat huruf.',
        ];
    }

    public function render(PermohonanService $permohonan, DisposisiService $disposisi, KalenderKerja $kalender)
    {
        $user = auth()->user();
        $k = $this->muat()->load('instansi', 'unitBidang', 'kontak', 'usulanJadwal', 'jadwalAktif.ruang', 'jadwalAktif.kehadiran', 'pic.pengguna', 'pic.unitKerja', 'riwayat.pelaku');
        $lihatIsi = $this->boleh('lihatIsi', $k);
        $status = $k->status;
        $hak = [
            'verifikasi' => $status === 'DIAJUKAN' && $this->boleh('verifikasi', $k),
            'konsep' => $status === 'TERVERIFIKASI' && $this->boleh('siapkanKonsep', $k),
            'putuskan' => in_array($status, ['TERVERIFIKASI', 'DIDISPOSISI'], true) && $this->boleh('putuskan', $k),
            'pic' => in_array($status, ['DIDISPOSISI', 'DIJADWALKAN'], true) && $this->boleh('kelolaPic', $k),
            'jadwal' => $status === 'DIDISPOSISI' && $k->pic->isNotEmpty() && $this->boleh('jadwalkan', $k),
            'ubahJadwal' => $status === 'DIJADWALKAN' && $this->boleh('jadwalkan', $k),
            'laporan' => $status === 'MENUNGGU_LAPORAN' && $this->boleh('laporkan', $k),
        ];
        $unitAdmin = AksesKunjungan::penugasan($user)->where('peran', Penugasan::ADMIN_OPD)->pluck('unit_kerja_id')->all();
        $rantai = $lihatIsi ? Disposisi::terlihatOleh($user)->where('kunjungan_id', $k->id)->whereNotNull('dikirim_pada')
            ->with('penerima.unitKerja', 'pengirim')->orderBy('dikirim_pada')->get() : collect();
        $penerimaSaya = $rantai->flatMap->penerima->whereIn('unit_kerja_id', $unitAdmin)
            ->whereIn('status', [DisposisiPenerima::TERKIRIM, DisposisiPenerima::DITERIMA])->values();

        return view('livewire.backend.kunjungan.kunjungan-detail', [
            'k' => $k,
            'hak' => $hak,
            'lihatIsi' => $lihatIsi,
            'berkas' => $lihatIsi ? $k->berkas()->orderBy('dibuat_pada')->get() : collect(),
            'rantai' => $rantai,
            'penerimaSaya' => $penerimaSaya,
            'terusan' => $penerimaSaya->mapWithKeys(fn ($p) => [$p->id => $p->status === DisposisiPenerima::DITERIMA
                ? UnitKerja::aktif()->whereKey(array_diff(UnitKerja::denganTurunan([$p->unit_kerja_id]), [$p->unit_kerja_id]))->orderBy('nama')->get()
                : collect()]),
            'ganda' => $hak['verifikasi'] ? $permohonan->ganda($k) : collect(),
            'unitBidang' => $hak['verifikasi'] ? UnitKerja::aktif()->whereIn('jenis', ['asisten', 'bagian'])->orderBy('nama')->get() : collect(),
            'unitTujuan' => $hak['konsep'] ? UnitKerja::aktif()->whereIn('jenis', ['bagian', 'opd', 'kecamatan'])->orderBy('nama')->get() : collect(),
            'calonPic' => $hak['pic'] ? $disposisi->calonPic($k)->unique('pengguna_id') : collect(),
            'daftarRuang' => $hak['jadwal'] ? Ruang::where('aktif', true)->orderBy('nama')->get() : collect(),
            'terpakai' => $hak['jadwal'] ? $this->pemakaianRuang() : collect(),
            'tenggat' => $kalender->tenggat($k),
            'bisaKirimUlang' => NotifikasiKunjungan::bisaKirimUlang($k) && $this->boleh('verifikasi', $k),
            'laporan' => $lihatIsi ? $k->laporan()->with('pembuat', 'tindakLanjut.unitKerja')->first() : null,
            'unitTerlibat' => $hak['laporan'] ? UnitKerja::whereKey(LaporanService::unitTerlibat($k))->orderBy('nama')->get() : collect(),
            'unitAdmin' => $unitAdmin,
            'bisaLapor' => $this->boleh('laporkan', $k),
            'notifikasiGagal' => $this->boleh('verifikasi', $k) ? $k->notifikasi()->with('pengguna')->where('status', 'gagal')->latest('dibuat_pada')->limit(10)->get() : collect(),
        ]);
    }
}
