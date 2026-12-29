<?php

namespace App\Services\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Jobs\KirimNotifikasiKunjunganJob;
use App\Models\Core\Pengguna;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Notifikasi;
use App\Services\Kunjungan\Notifikasi\KanalEmail;
use App\Services\Kunjungan\Notifikasi\KanalNotifikasi;
use App\Services\Kunjungan\Notifikasi\KanalWhatsapp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Pesan keluar hanya memuat nomor kunjungan, waktu, lokasi, dan tautan.
 * Topik, alasan, dan isi disposisi sengaja tidak pernah disertakan.
 */
class NotifikasiKunjungan
{
    /** Pesan status untuk tamu. */
    private const TAMU = [
        'DIAJUKAN' => 'Permohonan kunjungan Anda sudah kami terima dan akan diperiksa.',
        'PERLU_PERBAIKAN' => 'Permohonan Anda perlu diperbaiki. Buka halaman lacak untuk melihat catatannya.',
        'TERVERIFIKASI' => 'Permohonan Anda sudah diperiksa dan menunggu keputusan pimpinan.',
        'DIDISPOSISI' => 'Permohonan Anda sedang diproses oleh unit terkait. Jadwal akan dikirim setelah ditetapkan.',
        'DIJADWALKAN' => 'Kunjungan Anda sudah dijadwalkan. Tunjukkan kode QR pada undangan saat datang.',
        'MENUNGGU_LAPORAN' => 'Terima kasih atas kunjungan Anda.',
        'DITOLAK' => 'Permohonan kunjungan Anda belum dapat kami terima. Buka halaman lacak untuk melihat alasannya.',
        'DIBATALKAN' => 'Kunjungan ini telah dibatalkan.',
        'TIDAK_HADIR' => 'Kunjungan Anda ditutup karena tidak ada check-in pada jadwalnya. Silakan ajukan kembali bila masih diperlukan.',
    ];

    private const PEGAWAI = [
        'tugas' => ['Kunjungan menunggu tindakan Anda', 'Ada kunjungan yang menunggu tindakan Anda.'],
        'pic' => ['Anda ditunjuk sebagai PIC', 'Anda ditunjuk mendampingi kunjungan ini.'],
        'pengingat' => ['Pengingat batas waktu', 'Kunjungan ini sudah melewati batas waktu dan masih menunggu tindakan Anda.'],
        'tindak_lanjut' => ['Tindak lanjut melewati tenggat', 'Tindak lanjut kunjungan ini melewati tenggat dan belum ditandai tuntas.'],
        'eskalasi' => ['Disposisi terlambat ditanggapi', 'Disposisi yang Anda kirim sudah lewat batas waktu lebih dari satu hari kerja.'],
    ];

    public function __construct(private TokenQrService $token, private AuditKunjungan $audit) {}

    public static function kanal(string $nama): KanalNotifikasi
    {
        return app($nama === 'whatsapp' ? KanalWhatsapp::class : KanalEmail::class);
    }

    public function statusBerubah(Kunjungan $kunjungan): void
    {
        if (isset(self::TAMU[$kunjungan->status])) {
            $this->antrekan($kunjungan, null, $kunjungan->status, "v{$kunjungan->versi}");
        }
    }

    public static function bisaKirimUlang(Kunjungan $kunjungan): bool
    {
        return isset(self::TAMU[$kunjungan->status]);
    }

    /** Mengirim lagi pesan status terakhir ke tamu, misalnya undangan yang tidak sampai. */
    public function kirimUlang(Kunjungan $kunjungan, Pengguna $pelaku): void
    {
        Gate::forUser($pelaku)->authorize('verifikasi', $kunjungan);
        $kunjungan->refresh();

        if (! self::bisaKirimUlang($kunjungan)) {
            throw new AlurKunjunganException('Tidak ada pesan untuk tamu pada status ini.');
        }

        if (! RateLimiter::attempt('kirim-ulang:'.$kunjungan->getKey(), 3, fn () => true, 3600)) {
            throw new AlurKunjunganException('Pesan sudah dikirim ulang tiga kali dalam satu jam. Hubungi tamu langsung.');
        }

        DB::transaction(function () use ($kunjungan): void {
            $this->audit->catat('kirim_ulang_pesan', $kunjungan, null, ['templat' => $kunjungan->status]);
            $this->antrekan($kunjungan, null, $kunjungan->status, 'ulang-'.Str::random(8));
        });
    }

    /** @param iterable<Pengguna> $penerima */
    public function pegawai(Kunjungan $kunjungan, iterable $penerima, string $templat, string $pembeda): void
    {
        foreach (collect($penerima)->unique('id') as $pengguna) {
            $this->antrekan($kunjungan, $pengguna, $templat, $pembeda);
        }
    }

    /** Baris dan pekerjaannya dibuat sekali saja untuk kunci yang sama. */
    public function antrekan(Kunjungan $kunjungan, ?Pengguna $pengguna, string $templat, string $pembeda, ?string $paksaKanal = null): void
    {
        $tujuan = $this->tujuan($kunjungan, $pengguna);
        $kanal = $paksaKanal ?? ($tujuan['whatsapp'] && self::kanal('whatsapp')->siap() ? 'whatsapp' : 'email');

        if (empty($tujuan[$kanal])) {
            // Tidak ada alamat cadangan: catat supaya terlihat admin.
            $kanal = $tujuan['whatsapp'] ? 'whatsapp' : 'email';
        }

        DB::transaction(function () use ($kunjungan, $pengguna, $templat, $pembeda, $kanal): void {
            $baris = Notifikasi::firstOrCreate(
                ['kunci_unik' => implode(':', [$kunjungan->getKey(), $pengguna?->getKey() ?? 'tamu', $templat, $pembeda, $kanal])],
                ['kunjungan_id' => $kunjungan->getKey(), 'pengguna_id' => $pengguna?->getKey(), 'kanal' => $kanal, 'templat' => $templat, 'status' => 'antre'],
            );

            if ($baris->wasRecentlyCreated) {
                KirimNotifikasiKunjunganJob::dispatch($baris->getKey())->onQueue('kunjungan-notifikasi')->afterCommit();
            }
        });
    }

    /** @return array{whatsapp: ?string, email: ?string} */
    public function tujuan(Kunjungan $kunjungan, ?Pengguna $pengguna): array
    {
        $kontak = $pengguna ? null : $kunjungan->kontak()->first();

        return [
            'whatsapp' => ($pengguna ? $pengguna->nomor_telepon : $kontak?->telepon) ?: null,
            'email' => ($pengguna ? $pengguna->email : $kontak?->email) ?: null,
        ];
    }

    /** @return array{0: string, 1: string} judul dan isi */
    public function pesan(Notifikasi $baris): array
    {
        $kunjungan = $baris->kunjungan;
        $jadwal = $kunjungan->jadwalAktif()->with('ruang')->first();
        [$judul, $kalimat] = $baris->pengguna_id
            ? self::PEGAWAI[$baris->templat]
            : ['Kunjungan '.$kunjungan->nomor, self::TAMU[$baris->templat]];
        $isi = [$kalimat, '', 'Nomor: '.$kunjungan->nomor];

        if ($jadwal) {
            $mulai = $jadwal->mulai->timezone(KalenderKerja::ZONA)->locale('id');
            $isi[] = 'Waktu: '.$mulai->isoFormat('dddd, D MMMM Y, HH.mm').' WIB';
            $isi[] = 'Lokasi: '.trim($jadwal->ruang->nama.', '.$jadwal->ruang->lokasi, ', ');
        }

        $isi[] = 'Tautan: '.match (true) {
            $baris->pengguna_id !== null => route('admin.kunjungan.detail', $kunjungan->getKey()),
            $baris->templat === 'DIJADWALKAN' && $jadwal !== null => route('kunjungan.undangan', $this->token->token($jadwal->getKey())),
            default => route('kunjungan.lacak'),
        };

        return [$judul, implode("\n", $isi)];
    }
}
