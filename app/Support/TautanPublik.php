<?php

namespace App\Support;

use App\Models\Content\Berita;
use App\Models\Core\PengaturanSitus;
use Illuminate\Support\Facades\Log;

/**
 * Penyusun URL artikel untuk pesan keluar (WhatsApp/broadcast).
 *
 * Host request webhook tidak pernah dipakai sebagai base URL. Urutan
 * resolusi: pengaturan site_url -> APP_PUBLIC_URL -> APP_URL non-lokal ->
 * env Vercel -> root request publik -> APP_URL (fallback lokal).
 */
final class TautanPublik
{
    private const PESAN_FALLBACK = 'TautanPublik: base URL publik belum kanonik; memakai APP_URL lokal sebagai fallback.';

    private static bool $peringatanFallbackDitulis = false;

    /**
     * Memo basis per request. Tanpa ini setiap URL (head, manifest, sitemap
     * 2000 baris, pesan WhatsApp) membayar satu SELECT `site_url` (M1).
     */
    private static ?string $memoBasis = null;

    private static ?string $memoKunci = null;

    public static function basis(): string
    {
        $kunci = self::kunciMemo();

        if (self::$memoBasis !== null && self::$memoKunci === $kunci) {
            return self::$memoBasis;
        }

        // Kunci memo ikut disimpan: tanpa baris ini kondisi di atas selalu false
        // dan memo tidak pernah terpakai (M1).
        self::$memoBasis = self::hitungBasis();
        self::$memoKunci = $kunci;

        return self::$memoBasis;
    }

    /**
     * Buang memo; dipanggil `PengaturanSitus::simpan('site_url', ...)` dan boleh
     * dipakai test/pemanggil yang mengganti basis di tengah proses yang sama.
     */
    public static function lupaBasis(): void
    {
        self::$memoBasis = null;
        self::$memoKunci = null;
    }

    /** Input non-query yang menentukan hasil basis — murah, tanpa SELECT. */
    private static function kunciMemo(): string
    {
        $request = request();

        return implode('|', [
            (string) config('app.public_url'),
            (string) config('app.url'),
            (string) env('VERCEL_PROJECT_PRODUCTION_URL'),
            (string) env('VERCEL_URL'),
            $request === null ? '' : (string) $request->root(),
        ]);
    }

    private static function hitungBasis(): string
    {
        $dariPengaturan = self::dariPengaturanSitus();

        if ($dariPengaturan !== null) {
            return $dariPengaturan;
        }

        $publik = self::normalisasi(config('app.public_url'));

        if ($publik !== null) {
            return $publik;
        }

        $appUrl = self::normalisasi(config('app.url'));

        if ($appUrl !== null && ! self::lokal($appUrl)) {
            return $appUrl;
        }

        foreach (['VERCEL_PROJECT_PRODUCTION_URL', 'VERCEL_URL'] as $kunci) {
            $nilai = trim((string) env($kunci, ''));

            if ($nilai === '') {
                continue;
            }

            // Nilai Vercel berupa host tanpa skema; paksa https.
            $host = (string) preg_replace('~^[a-z][a-z0-9+.-]*://~i', '', $nilai);
            $url = self::normalisasi('https://' . ltrim($host, '/'));

            if ($url !== null && ! self::lokal($url)) {
                return $url;
            }
        }

        $request = request();

        if ($request !== null) {
            $root = self::normalisasi($request->root());

            if ($root !== null && ! self::lokal($root)) {
                return $root;
            }
        }

        $fallback = $appUrl ?? 'http://localhost';
        self::peringatkanFallback();

        return $fallback;
    }

    public static function artikel(Berita $berita): string
    {
        $slug = trim((string) $berita->slug);

        if ($slug === '') {
            return self::basis() . route('berita', [], false);
        }

        return self::basis() . route('berita.detail', ['slug' => $slug], false);
    }

    public static function beritaIndex(): string
    {
        return self::basis() . route('berita', [], false);
    }

    private static function dariPengaturanSitus(): ?string
    {
        try {
            return self::normalisasi(PengaturanSitus::ambil('site_url'));
        } catch (\Throwable $e) {
            // Tabel pengaturan belum tersedia / database belum siap.
            return null;
        }
    }

    /**
     * Normalisasi base URL: skema http/https, host valid, tanpa kredensial
     * user/password, query, atau fragment; subpath dipertahankan.
     */
    private static function normalisasi(mixed $nilai): ?string
    {
        if (! is_string($nilai)) {
            return null;
        }

        $url = trim($nilai);

        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        } elseif (! preg_match('~^[a-z][a-z0-9+.-]*://~i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }

        try {
            $bagian = parse_url($url);
        } catch (\Throwable $e) {
            return null;
        }

        if ($bagian === false) {
            return null;
        }

        $skema = strtolower((string) ($bagian['scheme'] ?? ''));

        if (! in_array($skema, ['http', 'https'], true)) {
            return null;
        }

        if (isset($bagian['user']) || isset($bagian['pass'])) {
            return null;
        }

        if (isset($bagian['query']) || isset($bagian['fragment'])) {
            return null;
        }

        $host = strtolower((string) ($bagian['host'] ?? ''));

        if ($host === '') {
            return null;
        }

        $hostCek = trim($host, '[]');
        $hostValid = filter_var($hostCek, FILTER_VALIDATE_IP) !== false
            || filter_var($hostCek, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;

        if (! $hostValid) {
            return null;
        }

        $port = isset($bagian['port']) ? ':' . (int) $bagian['port'] : '';
        $path = (string) ($bagian['path'] ?? '');
        $path = rtrim('/' . ltrim($path, '/'), '/');

        if ($path === '/') {
            $path = '';
        }

        // Host non-lokal selalu memakai https agar tautan tidak turun ke http.
        $skemaFinal = self::lokal($skema . '://' . $host) ? $skema : 'https';

        return $skemaFinal . '://' . $host . $port . $path;
    }

    private static function lokal(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return true;
        }

        $host = strtolower(trim($host, '[]'));

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return true;
        }

        foreach (['.test', '.local', '.localhost'] as $akhiran) {
            if (str_ends_with($host, $akhiran)) {
                return true;
            }
        }

        return false;
    }

    private static function peringatkanFallback(): void
    {
        if (self::$peringatanFallbackDitulis) {
            return;
        }

        self::$peringatanFallbackDitulis = true;
        Log::warning(self::PESAN_FALLBACK);
    }
}