<?php

namespace App\Livewire\Backend;

use App\Models\Core\Pengguna;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Notifikasi;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\Ruang;
use App\Models\Kunjungan\UnitKerja;
use App\Support\Kunjungan\AksesKunjungan;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Dashboard kunjungan tamu.
 *
 * Pegawai melihat ringkasan kunjungan sesuai penugasannya. Super Admin tidak berhak
 * atas data kunjungan, jadi yang ditampilkan untuknya adalah kesiapan konfigurasi.
 */
#[Layout('components.layouts.admin')]
#[Title('Dashboard - Kunjungan Tamu')]
class Dashboard extends Component
{
    /** Status yang menunggu tindakan masing-masing peran. */
    private const TAHAP_PERAN = [
        Penugasan::VERIFIKATOR => ['DIAJUKAN'],
        Penugasan::PIMPINAN => ['TERVERIFIKASI'],
        Penugasan::STAF_PIMPINAN => ['TERVERIFIKASI'],
        Penugasan::ADMIN_OPD => ['DIDISPOSISI'],
        Penugasan::PIC_OPD => ['MENUNGGU_LAPORAN'],
        Penugasan::RESEPSIONIS => ['DIJADWALKAN', 'BERLANGSUNG'],
    ];

    public function render()
    {
        /** @var Pengguna $pengguna */
        $pengguna = auth()->user();

        return view('livewire.backend.dashboard', [
            'pengguna' => $pengguna,
            'impersonasi' => session()->has('impersonator_id'),
            ...($pengguna->isSuperAdmin() ? $this->dataSistem() : $this->dataKunjungan($pengguna)),
        ]);
    }

    private function dataKunjungan(Pengguna $pengguna): array
    {
        $penugasan = AksesKunjungan::penugasan($pengguna);

        if ($penugasan->isEmpty()) {
            return ['mode' => 'kosong'];
        }

        $perStatus = Kunjungan::terlihatOleh($pengguna)
            ->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $tahap = $penugasan->pluck('peran')->unique()->flatMap(fn (string $p) => self::TAHAP_PERAN[$p] ?? [])->unique();

        return [
            'mode' => 'kunjungan',
            'penugasan' => $penugasan,
            'perStatus' => $perStatus,
            'menunggu' => (int) $perStatus->only($tahap->all())->sum(),
            'berjalan' => (int) $perStatus->except(Kunjungan::STATUS_AKHIR)->sum(),
            'berlangsung' => (int) $perStatus->get('BERLANGSUNG', 0),
            'selesai' => (int) $perStatus->get('SELESAI', 0),
            'terbaru' => Kunjungan::terlihatOleh($pengguna)->with('instansi')->latest('dibuat_pada')->limit(8)->get(),
        ];
    }

    private function dataSistem(): array
    {
        $berlaku = Penugasan::berlaku()->with(['pengguna', 'unitKerja'])
            ->whereHas('pengguna', fn ($q) => $q->where('status_aktif', true))->get();
        $aktif = Pengguna::where('status_aktif', true);
        $unitTanpaAdmin = UnitKerja::aktif()->whereIn('jenis', ['bagian', 'opd', 'kecamatan'])
            ->whereNotIn('id', $berlaku->where('peran', Penugasan::ADMIN_OPD)->pluck('unit_kerja_id'))
            ->orderBy('nama')->pluck('nama');

        return [
            'mode' => 'sistem',
            'jumlahPengguna' => (clone $aktif)->count(),
            'jumlahUnit' => UnitKerja::aktif()->count(),
            'notifikasiGagal' => Notifikasi::where('status', 'gagal')->where('dibuat_pada', '>=', now()->subDays(7))->count(),
            'adaRuang' => Ruang::where('aktif', true)->exists(),
            'jumlahPenugasan' => $berlaku->count(),
            'tanpa2fa' => (clone $aktif)->whereNull('dua_faktor_aktif_pada')->count(),
            'peranKosong' => array_diff_key(
                array_intersect_key(Penugasan::PERAN, array_flip([Penugasan::VERIFIKATOR, Penugasan::PIMPINAN, Penugasan::RESEPSIONIS])),
                $berlaku->groupBy('peran')->all()
            ),
            'adaUnitOpd' => UnitKerja::aktif()->whereIn('jenis', ['bagian', 'opd', 'kecamatan'])->exists(),
            'unitTanpaAdmin' => $unitTanpaAdmin,
            'segeraBerakhir' => $berlaku->filter(fn (Penugasan $p) => $p->selesai !== null
                && $p->selesai->toDateString() <= today('Asia/Jakarta')->addDays(14)->toDateString())->sortBy('selesai'),
        ];
    }
}
