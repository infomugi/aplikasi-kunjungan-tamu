<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class StorageService
{
    /**
     * Disk Storage yang digunakan untuk upload.
     */
    protected string $disk;

    public function __construct(?string $disk = null)
    {
        $this->disk = $disk ?: config('filesystems.default', 'minio');
    }

    /**
     * Upload gambar ke Storage dan kembalikan path file.
     * Mendukung TemporaryUploadedFile dari Livewire maupun UploadedFile biasa.
     * Dilengkapi validasi MIME asli, anti-shell, anti-backdoor, dan ekstensi whitelist.
     *
     * @param  TemporaryUploadedFile|UploadedFile  $file
     * @param  string  $folder  Folder tujuan (contoh: 'berita', 'galeri/foto')
     * @return string  Path file yang tersimpan di Storage
     * @throws \InvalidArgumentException Jika file terdeteksi berbahaya atau bukan gambar valid.
     */
    public function uploadGambar($file, string $folder = 'gambar'): string
    {
        $realPath = $file->getRealPath();
        if (!$realPath || !file_exists($realPath)) {
            throw new \InvalidArgumentException('Berkas tidak ditemukan atau gagal diunggah.');
        }

        // 1. Validasi MIME Type & Ekstensi Asli
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($realPath) ?: 'application/octet-stream';

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
            'image/svg+xml' => 'svg',
            'image/svg'  => 'svg',
            'image/x-icon' => 'ico',
            'image/vnd.microsoft.icon' => 'ico',
            'image/ico'  => 'ico',
            'image/icon' => 'ico',
        ];

        $clientExt = strtolower($file instanceof UploadedFile || method_exists($file, 'getClientOriginalExtension') ? $file->getClientOriginalExtension() : '');

        if (isset($allowedMimes[$mime])) {
            $ekstensi = $allowedMimes[$mime];
        } elseif ($clientExt === 'ico' && in_array($mime, ['application/octet-stream', 'image/x-icon', 'image/vnd.microsoft.icon', 'text/plain'], true)) {
            $ekstensi = 'ico';
        } elseif ($clientExt === 'svg' && in_array($mime, ['text/plain', 'text/xml', 'text/html', 'image/svg+xml'], true)) {
            $ekstensi = 'svg';
        } else {
            throw new \InvalidArgumentException('Format berkas gambar tidak valid atau tidak diizinkan. Hanya diperbolehkan JPG, PNG, WEBP, GIF, SVG, dan ICO.');
        }

        // 2. Anti-Shell / Anti-Backdoor Scanner (Cek Payload PHP/Executable di dalam konten gambar)
        $content = file_get_contents($realPath);
        if ($this->containsExecutablePayload($realPath, $content, $ekstensi)) {
            throw new \InvalidArgumentException('Berkas ditolak karena mengandung pola kode berbahaya / skrip tidak sah.');
        }

        // 3. Sanitasi Ekstensi & Nama File (UUID acak murni, mencegah path traversal dan ekstensi ganda seperti shell.php.jpg)
        $namaFile = Str::uuid() . '.' . $ekstensi;
        $path = trim($folder, '/') . '/' . $namaFile;

        Storage::disk($this->disk)->put(
            $path,
            $content,
            'public'
        );

        return $path;
    }

    /**
     * Simpan gambar dari base64 (mis. media WhatsApp) ke Storage.
     *
     * @throws \InvalidArgumentException Jika data bukan gambar valid atau terlalu besar.
     */
    public function simpanGambarBase64(string $base64, string $mimeDariSumber = '', string $folder = 'lapor-warga'): string
    {
        $base64 = trim($base64);

        // Evolution API mengembalikan base64 murni, tetapi beberapa versi
        // menyertakan prefix data URI.
        if (str_starts_with($base64, 'data:')) {
            $base64 = (string) preg_replace('/^data:[^;]+;base64,/', '', $base64);
        }

        $base64 = preg_replace('/\s+/', '', $base64) ?? '';
        $base64 = strtr($base64, '-_', '+/');

        if (strlen($base64) % 4 !== 0) {
            $base64 .= str_repeat('=', 4 - (strlen($base64) % 4));
        }

        $binary = base64_decode($base64, true);

        if ($binary === false || $binary === '') {
            throw new \InvalidArgumentException('Isi gambar tidak valid.');
        }

        if (strlen($binary) > 8 * 1024 * 1024) {
            throw new \InvalidArgumentException('Ukuran gambar melebihi 8 MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($binary) ?: strtolower($mimeDariSumber);

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];

        if (! isset($allowedMimes[$mime])) {
            throw new \InvalidArgumentException('Format gambar tidak didukung. Hanya JPG, PNG, WEBP, dan GIF.');
        }

        if (@getimagesizefromstring($binary) === false) {
            throw new \InvalidArgumentException('Berkas bukan gambar yang dapat dibaca.');
        }

        $header = substr($binary, 0, 2048);

        foreach (['/<\?php\b/i', '/<\?=\s/i', '/<%\s*[@=]/i', '/<!--#exec\s+cmd=/i'] as $pattern) {
            if (preg_match($pattern, $header)) {
                throw new \InvalidArgumentException('Gambar ditolak karena mengandung pola kode berbahaya.');
            }
        }

        $namaFile = Str::uuid() . '.' . $allowedMimes[$mime];
        $path = trim($folder, '/') . '/' . $namaFile;

        $tersimpan = Storage::disk($this->disk)->put($path, $binary, 'public');

        if (! $tersimpan) {
            throw new \RuntimeException('Gambar gagal disimpan ke storage.');
        }

        return $path;
    }

    /**
     * Upload berkas dokumen ke MinIO dan kembalikan path file.
     *
     * @param  TemporaryUploadedFile|UploadedFile  $file
     * @param  string  $folder  Folder tujuan (contoh: 'unduhan', 'dokumen')
     * @return string  Path file yang tersimpan di MinIO
     */
    public function uploadBerkas($file, string $folder = 'dokumen'): string
    {
        $realPath = $file->getRealPath();
        if (!$realPath || !file_exists($realPath)) {
            throw new \InvalidArgumentException('Berkas tidak ditemukan.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($realPath);

        $allowedMimes = [
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/vnd.ms-powerpoint' => 'ppt',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'application/zip' => 'zip',
            'application/x-zip-compressed' => 'zip',
            'application/x-rar' => 'rar',
            'application/x-rar-compressed' => 'rar',
            'application/vnd.rar' => 'rar',
            'application/octet-stream' => 'bin', // fallback handled below with client extension
        ];

        // Ekstensi dari nama file asli sebagai verifikasi silang
        $clientExt = strtolower($file->getClientOriginalExtension() ?: '');
        $allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar'];

        if (!in_array($clientExt, $allowedExtensions, true)) {
            throw new \InvalidArgumentException('Format ekstensi berkas (' . ($clientExt ?: 'tidak dikenal') . ') tidak diizinkan. Hanya diperbolehkan PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, ZIP, dan RAR.');
        }

        // Jika mime adalah octet-stream atau generic binary, pastikan ekstensinya termasuk whitelist
        if ($mime === 'application/octet-stream') {
            if (!in_array($clientExt, ['zip', 'rar', 'docx', 'xlsx', 'pptx'], true)) {
                throw new \InvalidArgumentException('Format dokumen binary tidak didukung atau dilarang.');
            }
            $ekstensi = $clientExt;
        } elseif (!isset($allowedMimes[$mime])) {
            throw new \InvalidArgumentException("Format MIME ({$mime}) dokumen tidak didukung.");
        } else {
            $ekstensi = $allowedMimes[$mime] === 'bin' ? $clientExt : $allowedMimes[$mime];
        }

        $content = file_get_contents($realPath);
        if ($this->containsDocumentExecutablePayload($realPath, $content, $ekstensi)) {
            throw new \InvalidArgumentException('Berkas ditolak karena mengandung pola skrip atau kode berbahaya.');
        }

        $namaFile = Str::uuid() . '.' . $ekstensi;
        $path = trim($folder, '/') . '/' . $namaFile;

        Storage::disk($this->disk)->put(
            $path,
            $content,
            'public'
        );

        return $path;
    }

    /**
     * Dapatkan URL publik untuk mengakses file yang tersimpan.
     *
     * @param  string|null  $path
     * @return string|null
     */
    public function getUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        // Untuk disk MinIO (bucket private), gunakan temporary signed URL agar gambar langsung dapat diakses
        if ($this->disk === 'minio') {
            $tempUrl = $this->getTemporaryUrl($path, 60 * 24 * 7);
            if ($tempUrl) {
                return $tempUrl;
            }
        }

        try {
            return Storage::disk($this->disk)->url($path);
        } catch (\Throwable $e) {
            $bucket = config("filesystems.disks.{$this->disk}.bucket", 'aplikasi-website-kormi');
            $endpoint = config("filesystems.disks.{$this->disk}.endpoint", 'https://bedasdataapi.bandungkab.go.id');
            return rtrim($endpoint, '/') . '/' . $bucket . '/' . ltrim($path, '/');
        }
    }

    /**
     * Khusus pemindaian berkas dokumen.
     * Melindungi sistem dari webshell/backdoor berbahaya tanpa false-positive pada kompresi biner PDF/ZIP/DOCX/XLSX/PPTX.
     */
    protected function containsDocumentExecutablePayload(string $realPath, string $content, string $extension): bool
    {
        $ext = strtolower($extension);

        // 1. Untuk dokumen berbasis Zip Archive (DOCX, XLSX, PPTX, ZIP)
        if (in_array($ext, ['docx', 'xlsx', 'pptx', 'zip'], true) && class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($realPath) === true) {
                // Periksa file entries di dalam arsip
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = $zip->getNameIndex($i);
                    $entryExt = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));

                    // Ditolak jika berisi file eksekutif / webshell
                    if (in_array($entryExt, ['php', 'phtml', 'php3', 'php4', 'php5', 'phar', 'exe', 'bat', 'sh', 'cgi', 'pl', 'jsp', 'asp', 'aspx'], true)) {
                        $zip->close();
                        return true;
                    }
                }
                $zip->close();
                return false;
            }
        }

        // 2. Untuk file PDF
        if ($ext === 'pdf') {
            // PDF berbahaya yang mencoba menjalankan executable via Launch action
            if (preg_match('/\/Launch\s*<<.*\/F\s*\(/is', $content) || preg_match('/\/EmbeddedFiles\b/i', $content)) {
                return true;
            }
            // Tag PHP langsung di header/awal PDF
            if (preg_match('/^<\?(php|=)/i', ltrim($content))) {
                return true;
            }
            return false;
        }

        // 3. Untuk dokumen umum lainnya (DOC, XLS, PPT, RAR)
        // Cek jika file diawali dengan tag eksekusi script PHP/ASP langsung
        $leadingContent = substr($content, 0, 4096);
        if (preg_match('/<\?php\s/i', $leadingContent) || preg_match('/<\?=\s/i', $leadingContent) || preg_match('/<%\s*@/i', $leadingContent)) {
            return true;
        }

        return false;
    }

    /**
     * Periksa apakah konten berkas gambar mengandung payload shell/backdoor PHP/ASP/JSP/CGI atau tag eksekusi berbahaya.
     *
     * Untuk gambar raster, pemindaian hanya dilakukan pada bagian header. Memindai seluruh
     * byte biner memicu false-positive karena urutan byte acak dapat menyerupai tag skrip.
     */
    protected function containsExecutablePayload(string $realPath, string $content, string $extension): bool
    {
        $suspiciousPatterns = [
            '/<\?php\b/i',
            '/<\?=\s/i',
            '/<%\s*[@=]/i', // ASP directive/expression tag
            '/<!--#exec\s+cmd=/i', // SSI exec
        ];

        // SVG adalah dokumen teks sehingga aman dipindai secara keseluruhan.
        if (strtolower($extension) === 'svg') {
            foreach ($suspiciousPatterns as $pattern) {
                if (preg_match($pattern, $content)) {
                    return true;
                }
            }

            return false;
        }

        // Pastikan berkas benar-benar gambar yang dapat didekode.
        if (@getimagesize($realPath) === false) {
            return true;
        }

        // Payload polyglot berada di awal berkas; batasi pemindaian pada header agar
        // data piksel/kompresi tidak menghasilkan kecocokan palsu.
        $header = substr($content, 0, 2048);

        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $header)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Hapus file dari MinIO berdasarkan path.
     * Tidak error jika file tidak ditemukan.
     *
     * @param  string|null  $path
     * @return bool
     */
    public function hapusFile(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        // Jangan hapus jika path adalah URL eksternal (http/https)
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return false;
        }

        try {
            return Storage::disk($this->disk)->delete($path);
        } catch (\Throwable $e) {
            // Abaikan error penghapusan
            return false;
        }
    }

    /**
     * Generate temporary signed URL untuk mengakses file private di MinIO.
     * URL berlaku selama durasi yang ditentukan (default 60 menit).
     *
     * @param  string|null  $path
     * @param  int  $menitExpiry  Durasi signed URL dalam menit
     * @return string|null  Signed URL atau null jika path kosong
     */
    public function getTemporaryUrl(?string $path, int $menitExpiry = 60): ?string
    {
        if (empty($path)) {
            return null;
        }

        // Path berupa URL eksternal — kembalikan langsung
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        try {
            return Storage::disk($this->disk)->temporaryUrl(
                $path,
                now()->addMinutes($menitExpiry)
            );
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Cek apakah path adalah URL eksternal (bukan path MinIO).
     */
    public function isUrlEksternal(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }
        return Str::startsWith($path, ['http://', 'https://']);
    }

    /**
     * Ambil ukuran file yang diupload dalam format human-readable.
     */
    public function getUkuranBerkas($file): string
    {
        $bytes = $file->getSize();

        if ($bytes < 1024) {
            return $bytes . ' B';
        } elseif ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1) . ' KB';
        } else {
            return round($bytes / (1024 * 1024), 1) . ' MB';
        }
    }

    /**
     * Ambil ekstensi file dalam huruf kapital.
     */
    public function getEkstensi($file): string
    {
        return strtoupper($file->getClientOriginalExtension() ?: 'FILE');
    }
}
