<?php

namespace App\Livewire\Backend;

use App\Models\Content\Berita;
use App\Models\Content\GaleriAlbum;
use App\Models\Content\GaleriFoto;
use App\Models\Content\IklanStatistik;
use App\Models\Content\Unduhan;
use App\Models\Core\Pengguna;
use App\Models\Core\LogAktivitas;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Dashboard CMS.
 *
 * FR-AN-5 / AC-11: semua angka berasal dari SQL atas data yang benar-benar ada.
 * Tidak ada floor, rasio karangan (`* 0.62`, `* 1.35`), kurva `sin()` untuk hari
 * tanpa data, maupun cap persentase. Yang tidak tercatat sistem ditampilkan apa
 * adanya sebagai 0, bukan ditutupi angka hiasan.
 *
 * Sumber:
 * - `media_berita.jumlah_dilihat`  => kumulatif TANPA stempel waktu, jadi hanya
 *   bisa dilaporkan sebagai total (tidak ada tren harian darinya);
 * - `media_unduhan.jumlah_unduhan` => sama, kumulatif;
 * - `sys_log_aktivitas.dibuat_pada`=> satu-satunya deret waktu yang benar-benar
 *   ada, dipakai untuk kartu tren & diagram bertumpuk;
 * - `media_iklan_statistik`        => 0 baris di basis data ini, jadi keadaan
 *   kosongnya yang ditampilkan.
 *
 * Setiap agregat atas tabel yang punya kolom `dihapus_pada` (media_berita,
 * media_unduhan, sys_pengguna) menulis guard soft-delete secara eksplisit agar
 * terlihat di SQL: sampah tidak pernah dihitung. `sys_log_aktivitas`,
 * `media_galeri_*`, dan `media_iklan_statistik` tidak punya kolom itu (diperiksa
 * lewat information_schema), jadi tidak ada guard yang bisa dipasang di sana.
 */
#[Layout('components.layouts.admin')]
#[Title('Dashboard - CMS Starterkit')]
class Dashboard extends Component
{
    /** Jumlah hari dalam jendela tren (12 hari lalu s/d hari ini = 13 titik). */
    private const HARI_TREN = 13;

    /** Kelompok `jenis_aksi` log yang ditampilkan sebagai segmen diagram. */
    private const SEGMEN_AKSI = ['tambah', 'ubah', 'hapus', 'lainnya'];

    public function render()
    {
        $hariTren = self::HARI_TREN;
        $awalJendela = now()->startOfDay()->subDays($hariTren - 1);
        $awalSebelumnya = (clone $awalJendela)->subDays($hariTren);

        // 1. Hitungan basis (guard soft-delete eksplisit di SQL).
        $totalBerita = Berita::whereNull('dihapus_pada')->count();
        $totalBeritaTerbit = Berita::whereNull('dihapus_pada')
            ->where('status_publikasi', 'published')
            ->count();
        $totalUnduhan = Unduhan::whereNull('dihapus_pada')->count();
        $totalGaleriFoto = GaleriFoto::count();
        $totalGaleriAlbum = GaleriAlbum::count();
        $totalPengguna = Pengguna::whereNull('dihapus_pada')->count();
        $totalPenggunaAktif = Pengguna::whereNull('dihapus_pada')->where('status_aktif', true)->count();

        // 2. Metrik kumulatif riil: hanya artikel terbit yang boleh disebut tayangan.
        $totalViews = (int) Berita::whereNull('dihapus_pada')
            ->where('status_publikasi', 'published')
            ->sum('jumlah_dilihat');
        $totalUnduhanDownloads = (int) Unduhan::whereNull('dihapus_pada')->sum('jumlah_unduhan');
        $totalLogAktivitas = LogAktivitas::count();

        // 3. Deret waktu 13 hari — hanya dari kolom tanggal yang benar-benar ada.
        $barisHarian = LogAktivitas::query()
            ->where('dibuat_pada', '>=', $awalJendela)
            ->selectRaw('DATE(dibuat_pada) as tanggal, jenis_aksi, COUNT(*) as jumlah')
            ->groupBy('tanggal', 'jenis_aksi')
            ->get();

        $perHari = [];
        $perSegmen = [];

        foreach ($barisHarian as $baris) {
            $tanggal = (string) $baris->tanggal;
            $aksi = mb_strtolower((string) $baris->jenis_aksi);
            $jumlah = (int) $baris->jumlah;

            $perHari[$tanggal] = ($perHari[$tanggal] ?? 0) + $jumlah;
            $segmen = in_array($aksi, ['tambah', 'ubah', 'hapus'], true) ? $aksi : 'lainnya';
            $perSegmen[$tanggal][$segmen] = ($perSegmen[$tanggal][$segmen] ?? 0) + $jumlah;
        }

        $aktivitasJendela = array_sum($perHari);
        $aktivitasSebelumnya = (int) LogAktivitas::where('dibuat_pada', '<', $awalJendela)
            ->where('dibuat_pada', '>=', $awalSebelumnya)
            ->count();

        $ipUnikJendela = (int) LogAktivitas::where('dibuat_pada', '>=', $awalJendela)
            ->distinct()
            ->count('alamat_ip');

        // 4. Titik tren + skala Y yang dihitung dari data, bukan konstanta 800.
        $puncak = $perHari === [] ? 0 : max($perHari);
        $skala = $this->skalaBundar($puncak);

        $trendPoints = [];
        $userActivityData = [];

        for ($i = $hariTren - 1; $i >= 0; $i--) {
            $dt = now()->subDays($i);
            $tanggal = $dt->format('Y-m-d');
            $jumlah = (int) ($perHari[$tanggal] ?? 0);

            // Hari tanpa aktivitas memang 0: titik mendarat di garis dasar,
            // bukan diisi kurva sinusoidal.
            $yPercent = $skala > 0 ? round(90 - min(($jumlah / $skala) * 75, 75), 1) : 90.0;

            $trendPoints[] = [
                'day' => $dt->format('d'),
                'fullDate' => $dt->translatedFormat('d M Y'),
                'aktivitas' => number_format($jumlah).' Aktivitas',
                'val' => $jumlah,
                'x' => round(8 + (($hariTren - 1 - $i) / ($hariTren - 1)) * 87, 1),
                'y' => $yPercent,
            ];

            $segmenHari = $perSegmen[$tanggal] ?? [];
            $urutan = array_fill_keys(self::SEGMEN_AKSI, 0);

            foreach (self::SEGMEN_AKSI as $nama) {
                $urutan[$nama] = (int) ($segmenHari[$nama] ?? 0);
            }

            $userActivityData[] = [
                'day' => $dt->format('d'),
                'date' => $dt->translatedFormat('d M Y'),
                'segments' => array_values($urutan),
                'total' => $jumlah,
            ];
        }

        // 5. Keadaan kosong yang jujur: statistik iklan belum pernah tercatat.
        //    Tabel modul iklan lahir dari migrasi 2026_11_28_* dan image produksi
        //    tidak pernah menjalankan `migrate` (lihat Dockerfile.vercel), jadi di
        //    Neon tabelnya bisa belum ada sama sekali. Halaman rumah admin tidak boleh
        //    ikut gagal (SQLSTATE 42P01) karena satu modul yang belum dimigrasi:
        //    yang tidak ada dihitung 0, sama seperti yang tidak pernah dicatat.
        $totalIklanStatistik = Schema::hasTable((new IklanStatistik)->getTable())
            ? IklanStatistik::count()
            : 0;

        return view('livewire.backend.dashboard', [
            'totalBerita' => $totalBerita,
            'totalBeritaTerbit' => $totalBeritaTerbit,
            'totalUnduhan' => $totalUnduhan,
            'totalGaleriFoto' => $totalGaleriFoto,
            'totalGaleriAlbum' => $totalGaleriAlbum,
            'totalPengguna' => $totalPengguna,
            'totalPenggunaAktif' => $totalPenggunaAktif,
            'totalViews' => $totalViews,
            'totalUnduhanDownloads' => $totalUnduhanDownloads,
            'totalLogAktivitas' => $totalLogAktivitas,
            'totalIklanStatistik' => $totalIklanStatistik,

            'aktivitasJendela' => $aktivitasJendela,
            'aktivitasSebelumnya' => $aktivitasSebelumnya,
            'ipUnikJendela' => $ipUnikJendela,
            'hariTren' => $hariTren,
            'puncakHarian' => $puncak,
            'skalaTrend' => $skala,
            'tanggalLabel' => $awalJendela->translatedFormat('d M Y'),

            'trendPoints' => $trendPoints,
            'userActivityData' => $userActivityData,
            'beritaTerbaru' => Berita::with('kategori', 'penulis')
                ->whereNull('dihapus_pada')
                ->orderByDesc('dibuat_pada')
                ->limit(5)
                ->get(),
            'galeriTerbaru' => GaleriFoto::with('album')
                ->orderByDesc('dibuat_pada')
                ->limit(4)
                ->get(),
            'unduhanTerbaru' => Unduhan::with('kategori')
                ->whereNull('dihapus_pada')
                ->orderByDesc('jumlah_unduhan')
                ->limit(4)
                ->get(),
        ]);
    }

    /**
     * Batas atas sumbu Y dibulatkan ke kelipatan 5/10/50/100 terdekat dari puncak
     * nyata — sumbu ikut data, bukan dipatok 800.
     */
    private function skalaBundar(int $puncak): int
    {
        if ($puncak <= 0) {
            return 0;
        }

        $langkah = match (true) {
            $puncak <= 20 => 5,
            $puncak <= 100 => 10,
            $puncak <= 500 => 50,
            default => 100,
        };

        return (int) (ceil($puncak / $langkah) * $langkah);
    }
}
