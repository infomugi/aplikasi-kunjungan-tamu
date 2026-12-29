<?php

namespace App\Console\Commands;

use App\Models\Content\BeritaGaleri;
use App\Models\Content\GaleriFoto;
use App\Models\Content\Iklan;
use App\Models\Content\LaporanWarga;
use App\Models\Content\WhatsappChat;
use App\Models\Content\WhatsappPesan;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\StorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pindai storage dan hapus berkas gambar yang tidak lagi dirujuk kolom mana pun di DB.
 *
 * Sumber orphan:
 *  - Artikel dihapus tapi `seo_image` tidak ikut dibersihkan
 *  - Gambar utama/SEO diganti, file lama tidak terhapus (race condition, rollback)
 *  - Profil penyimpanan berpindah, file lama tertinggal di disk sebelumnya
 *  - Upload gagal di tengah jalan, file sempat tersimpan
 *  - Chat WhatsApp/media laporan yang sudah tidak terhubung
 */
class MediaCleanup extends Command
{
    protected $signature = 'media:cleanup
        {--disk= : Disk storage yang dipindai (default: disk aktif)}
        {--cleanup : Hapus berkas yatim (tanpa flag ini hanya laporan)}
        {--folder= : Batasi ke folder tertentu, mis. berita/seo}
        {--limit=0 : Batas jumlah berkas yang dihapus (0 = tanpa batas)}';

    protected $description = 'Pindai berkas gambar yatim di storage dan hapus yang tidak dirujuk DB';

    /**
     * Kolom tabel → path gambar di disk (bukan URL eksternal).
     *
     * @var array<int, array{tabel: string, kolom: string, soft_delete: bool}>
     */
    private const KOLOM_GAMBAR = [
        ['tabel' => 'media_berita', 'kolom' => 'gambar_utama', 'soft_delete' => true],
        ['tabel' => 'media_berita', 'kolom' => 'seo_image', 'soft_delete' => true],
        ['tabel' => 'media_berita_galeri', 'kolom' => 'path', 'soft_delete' => false],
        ['tabel' => 'media_galeri_foto', 'kolom' => 'gambar_url', 'soft_delete' => false],
        ['tabel' => 'media_galeri_album', 'kolom' => 'gambar_sampul', 'soft_delete' => false],
        ['tabel' => 'media_iklan', 'kolom' => 'gambar', 'soft_delete' => true],
        ['tabel' => 'sys_pengguna', 'kolom' => 'foto_profil', 'soft_delete' => true],
        ['tabel' => 'portal_laporan_warga', 'kolom' => 'foto_path', 'soft_delete' => false],
    ];

    /**
     * Kunci di sys_pengaturan_situs yang menyimpan path gambar di disk.
     */
    private const KUNCI_PENGATURAN_GAMBAR = [
        'favicon_path',
        'logo_path',
        'apple_touch_icon_path',
        'seo_og_image_path',
        'seo_jsonld_publisher_logo',
        'pwa_icon_192_path',
        'pwa_icon_512_path',
        'pwa_icon_maskable_path',
    ];

    public function handle(): int
    {
        $disk = $this->option('disk') ?: config('filesystems.default', 'minio');
        $modeCleanup = (bool) $this->option('cleanup');
        $filterFolder = $this->option('folder');
        $batasHapus = (int) $this->option('limit');

        $this->info("Disk: {$disk}");
        $this->info('Mode: '.($modeCleanup ? 'HAPUS orphan' : 'Dry-run (laporan saja)'));

        if (! Storage::disk($disk)->getAdapter()) {
            $this->error("Disk '{$disk}' tidak tersedia.");

            return self::FAILURE;
        }

        // 1. Kumpulkan semua path yang dirujuk DB
        $this->newLine();
        $this->info('Mengumpulkan path yang dirujuk database...');
        $pathDirujuk = $this->kumpulkanPathDirujuk();
        $this->info("  → ".number_format($pathDirujuk->count()).' path unik dirujuk.');

        // 2. Daftar semua file di disk
        $this->newLine();
        $this->info("Memindai berkas di disk '{$disk}'...");
        $semuaFile = $this->daftarSemuaFile($disk, $filterFolder);
        $this->info('  → '.number_format(count($semuaFile)).' berkas ditemukan.');

        // 3. Identifikasi orphan
        $orphan = [];

        foreach ($semuaFile as $file) {
            $path = $file['path'];

            // Berkas tamu dikelola BerkasKunjunganService; tidak pernah dianggap yatim.
            if (Str::startsWith(ltrim($path, '/'), ['kunjungan/', 'berkas-kunjungan/', 'private/berkas-kunjungan/'])) {
                continue;
            }

            // Lewati path yang dirujuk DB
            if ($pathDirujuk->has($path)) {
                continue;
            }

            // Lewati file non-gambar (dokumen, dll) — hanya bersihkan raster + SVG
            if (! $this->ekstensiGambar($path)) {
                continue;
            }

            $orphan[] = $file;
        }

        // 4. Laporan
        $totalUkuran = collect($orphan)->sum('size');

        $this->newLine();

        if (empty($orphan)) {
            $this->info('✓ Tidak ada berkas gambar yatim. Storage bersih!');

            return self::SUCCESS;
        }

        $this->warn(number_format(count($orphan)).' berkas gambar yatim ('.$this->formatUkuran($totalUkuran).'):');
        $this->newLine();

        // Ringkasan per folder
        $perFolder = collect($orphan)->groupBy(fn (array $f) => Str::before($f['path'], '/'))->map(fn ($items) => [
            'count' => $items->count(),
            'size' => $items->sum('size'),
        ]);

        $this->table(
            ['Folder', 'Jumlah Berkas', 'Total Ukuran'],
            $perFolder->map(fn (array $stat, string $folder) => [
                $folder,
                number_format($stat['count']),
                $this->formatUkuran($stat['size']),
            ])->all()
        );

        // Detail 20 terbesar
        $terbesar = collect($orphan)->sortByDesc('size')->take(20);

        $this->newLine();
        $this->line('20 berkas terbesar:');
        $this->table(
            ['Path', 'Ukuran'],
            $terbesar->map(fn (array $f) => [Str::limit($f['path'], 70), $this->formatUkuran($f['size'])])->all()
        );

        // 5. Hapus jika mode cleanup
        if (! $modeCleanup) {
            $this->newLine();
            $this->info('Jalankan dengan --cleanup untuk menghapus berkas yatim.');

            return self::SUCCESS;
        }

        $this->newLine();
        $dihapus = 0;
        $gagal = 0;
        $ukuranTerselamatkan = 0;

        foreach ($orphan as $file) {
            if ($batasHapus > 0 && $dihapus >= $batasHapus) {
                $this->warn("Batas hapus tercapai ({$batasHapus} berkas).");
                break;
            }

            try {
                Storage::disk($disk)->delete($file['path']);
                $dihapus++;
                $ukuranTerselamatkan += $file['size'];
            } catch (Throwable $e) {
                $gagal++;
                $this->error("  Gagal hapus {$file['path']}: {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info("✓ {$dihapus} berkas yatim dihapus ({$this->formatUkuran($ukuranTerselamatkan)} diselamatkan).");

        if ($gagal > 0) {
            $this->warn("  {$gagal} berkas gagal dihapus.");
        }

        return self::SUCCESS;
    }

    /**
     * Kumpulkan semua path gambar yang masih dirujuk di database.
     *
     * @return \Illuminate\Support\Collection<string, true>
     */
    private function kumpulkanPathDirujuk(): \Illuminate\Support\Collection
    {
        $paths = collect();

        // 1. Dari kolom tabel reguler
        foreach (self::KOLOM_GAMBAR as $kolom) {
            if (! Schema::hasTable($kolom['tabel']) || ! Schema::hasColumn($kolom['tabel'], $kolom['kolom'])) {
                continue;
            }

            $query = DB::table($kolom['tabel'])
                ->whereNotNull($kolom['kolom'])
                ->where($kolom['kolom'], '!=', '');

            // Untuk tabel soft-delete, hanya ambil yang belum dihapus
            if ($kolom['soft_delete'] && Schema::hasColumn($kolom['tabel'], 'dihapus_pada')) {
                $query->whereNull('dihapus_pada');
            }

            $hasil = $query->pluck($kolom['kolom'])
                ->filter()
                ->map(fn ($p) => trim((string) $p))
                ->filter(fn ($p) => $p !== '' && ! Str::startsWith($p, ['http://', 'https://', '//', 'data:']));

            foreach ($hasil as $path) {
                $paths->put($path, true);
            }
        }

        // 2. Dari sys_pengaturan_situs (kunci gambar)
        if (Schema::hasTable('sys_pengaturan_situs')) {
            $nilai = DB::table('sys_pengaturan_situs')
                ->whereIn('kunci_pengaturan', self::KUNCI_PENGATURAN_GAMBAR)
                ->pluck('nilai_pengaturan', 'kunci_pengaturan');

            foreach ($nilai as $path) {
                $path = trim((string) $path);

                if ($path !== '' && ! Str::startsWith($path, ['http://', 'https://'])) {
                    $paths->put($path, true);
                }
            }
        }

        // 3. Dari whatsapp_chats.data_terkumpul → foto_paths (JSON)
        if (Schema::hasTable('whatsapp_chats') && Schema::hasColumn('whatsapp_chats', 'data_terkumpul')) {
            try {
                $chats = DB::table('whatsapp_chats')
                    ->whereNotNull('data_terkumpul')
                    ->pluck('data_terkumpul');

                foreach ($chats as $data) {
                    $decoded = is_string($data) ? json_decode($data, true) : $data;

                    if (! is_array($decoded)) {
                        continue;
                    }

                    foreach ((array) ($decoded['foto_paths'] ?? []) as $path) {
                        $path = trim((string) $path);

                        if ($path !== '' && ! Str::startsWith($path, ['http://', 'https://'])) {
                            $paths->put($path, true);
                        }
                    }

                    if (is_string($decoded['foto_path'] ?? null)) {
                        $path = trim($decoded['foto_path']);

                        if ($path !== '' && ! Str::startsWith($path, ['http://', 'https://'])) {
                            $paths->put($path, true);
                        }
                    }
                }
            } catch (Throwable $e) {
                $this->warn('  Peringatan: tidak dapat membaca whatsapp_chats.data_terkumpul: '.$e->getMessage());
            }
        }

        // 4. Dari whatsapp_pesan → payload.media_path (JSON)
        if (Schema::hasTable('whatsapp_pesan') && Schema::hasColumn('whatsapp_pesan', 'payload')) {
            try {
                $pesan = DB::table('whatsapp_pesan')
                    ->whereNotNull('payload')
                    ->pluck('payload');

                foreach ($pesan as $data) {
                    $decoded = is_string($data) ? json_decode($data, true) : $data;

                    if (! is_array($decoded)) {
                        continue;
                    }

                    $path = trim((string) ($decoded['media_path'] ?? ''));

                    if ($path !== '' && ! Str::startsWith($path, ['http://', 'https://'])) {
                        $paths->put($path, true);
                    }
                }
            } catch (Throwable $e) {
                $this->warn('  Peringatan: tidak dapat membaca whatsapp_pesan.payload: '.$e->getMessage());
            }
        }

        return $paths;
    }

    /**
     * Daftar semua file di disk beserta ukurannya.
     *
     * @return array<int, array{path: string, size: int}>
     */
    private function daftarSemuaFile(string $disk, ?string $filterFolder): array
    {
        $files = [];

        try {
            $allFiles = Storage::disk($disk)->allFiles($filterFolder ?: '');

            foreach ($allFiles as $path) {
                try {
                    $size = Storage::disk($disk)->size($path);
                } catch (Throwable $e) {
                    $size = 0;
                }

                $files[] = ['path' => $path, 'size' => $size];
            }
        } catch (Throwable $e) {
            $this->error("Gagal memindai disk: {$e->getMessage()}");
        }

        return $files;
    }

    private function ekstensiGambar(string $path): bool
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'svg', 'ico'], true);
    }

    private function formatUkuran(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        if ($bytes < 1024 * 1024 * 1024) {
            return round($bytes / (1024 * 1024), 1).' MB';
        }

        return round($bytes / (1024 * 1024 * 1024), 2).' GB';
    }
}
