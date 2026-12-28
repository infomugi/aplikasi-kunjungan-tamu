<?php

namespace App\Services\Berita;

use App\Exceptions\SumberBeritaException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Klien HTTP untuk sumber berita eksternal.
 *
 * Pengamanan:
 * - Hanya skema http/https.
 * - Tolak host yang mengarah ke loopback/private/reserved/link-local.
 * - Redirect tidak diikuti (mencegah SSRF lewat 30x ke alamat internal).
 * - Batas ukuran body 3 MB.
 *
 * Semua kegagalan diterjemahkan menjadi pesan Indonesia yang aman ditampilkan.
 */
class SumberBeritaHttp
{
    public const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

    public const MAKS_BYTES = 3 * 1024 * 1024;

    /**
     * @param  array<string,string>  $headers
     * @param  array<string,mixed>  $query
     * @return array{status:int,body:string}
     */
    public function ambil(string $endpoint, string $metode = 'GET', array $headers = [], array $query = []): array
    {
        $url = $this->validasiUrl($endpoint);
        $metode = strtoupper(trim($metode)) ?: 'GET';

        if (!in_array($metode, ['GET', 'POST'], true)) {
            throw new SumberBeritaException('Metode HTTP sumber hanya mendukung GET atau POST.');
        }

        $this->pastikanHostAman($url);

        $permintaan = Http::withHeaders(array_merge([
            'User-Agent' => self::USER_AGENT,
            'Accept' => 'application/json, application/rss+xml, application/xml, text/xml;q=0.9, */*;q=0.8',
        ], $headers))
            ->withOptions([
                'allow_redirects' => false,
                'query' => $query,
            ])
            ->connectTimeout(6)
            ->timeout(20);

        if ($metode === 'GET') {
            $permintaan = $permintaan->retry(2, 200);
        }

        try {
            $respons = $this->kirim($permintaan, $metode, $url);
        } catch (SumberBeritaException $e) {
            throw $e;
        } catch (RequestException $e) {
            // Saat retry() aktif (GET), respons non-2xx dilempar sebagai
            // RequestException. Pertahankan pesan status agar operator tidak
            // salah membaca gangguan server sumber sebagai masalah koneksi.
            $status = (int) ($e->response?->status() ?? 0);

            if ($status > 0) {
                throw new SumberBeritaException("Sumber merespons HTTP {$status}.", 0, $e);
            }

            $host = parse_url($url, PHP_URL_HOST) ?: $url;

            throw new SumberBeritaException(
                "Tidak dapat menghubungi {$host}. Periksa koneksi server lalu coba lagi.",
                0,
                $e
            );
        } catch (Throwable $e) {
            $host = parse_url($url, PHP_URL_HOST) ?: $url;

            throw new SumberBeritaException(
                "Tidak dapat menghubungi {$host}. Periksa koneksi server lalu coba lagi.",
                0,
                $e
            );
        }

        $status = (int) $respons->status();

        if (in_array($status, [301, 302, 303, 307, 308], true)) {
            throw new SumberBeritaException('Redirect ditolak. Gunakan URL endpoint final tanpa pengalihan.');
        }

        if (!$respons->successful()) {
            throw new SumberBeritaException("Sumber merespons HTTP {$status}.");
        }

        $panjangHeader = (int) ($respons->header('Content-Length') ?: 0);
        if ($panjangHeader > self::MAKS_BYTES) {
            throw new SumberBeritaException('Ukuran respons melebihi batas 3 MB. Persempit cakupan data sumber.');
        }

        $body = (string) $respons->body();

        if (strlen($body) > self::MAKS_BYTES) {
            throw new SumberBeritaException('Ukuran respons melebihi batas 3 MB. Persempit cakupan data sumber.');
        }

        return ['status' => $status, 'body' => $body];
    }

    private function kirim(PendingRequest $permintaan, string $metode, string $url): Response
    {
        return $permintaan->send($metode, $url);
    }

    private function validasiUrl(string $endpoint): string
    {
        $url = trim($endpoint);

        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new SumberBeritaException('Endpoint sumber tidak valid. Gunakan URL lengkap http/https.');
        }

        $skema = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (!in_array($skema, ['http', 'https'], true)) {
            throw new SumberBeritaException('Endpoint sumber harus menggunakan http atau https.');
        }

        if ($host === '') {
            throw new SumberBeritaException('Endpoint sumber tidak memiliki host yang valid.');
        }

        return $url;
    }

    /**
     * Tolak URL yang menunjuk ke jaringan internal (SSRF).
     */
    private function pastikanHostAman(string $url): void
    {
        $host = strtolower(trim((string) parse_url($url, PHP_URL_HOST), '[]'));

        if ($host === '') {
            throw new SumberBeritaException('Endpoint sumber tidak memiliki host yang valid.');
        }

        if ($this->alamatIp($host)) {
            if (!$this->ipPublik($host)) {
                throw new SumberBeritaException('Endpoint sumber menunjuk ke alamat internal dan ditolak.');
            }

            return;
        }

        $daftarIp = $this->pecahkanHost($host);

        // Host yang tidak dapat di-resolve tidak mungkin membuka koneksi ke
        // jaringan internal; klien HTTP akan melaporkan kegagalan koneksi.
        foreach ($daftarIp as $ip) {
            if (!$this->ipPublik($ip)) {
                throw new SumberBeritaException('Endpoint sumber menunjuk ke alamat internal dan ditolak.');
            }
        }
    }

    private function alamatIp(string $host): bool
    {
        return filter_var($host, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * @return array<int,string>
     */
    private function pecahkanHost(string $host): array
    {
        $hasil = [];

        try {
            $catatan = dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($catatan)) {
                foreach ($catatan as $baris) {
                    $ip = (string) ($baris['ip'] ?? $baris['ipv6'] ?? '');
                    if ($ip !== '') {
                        $hasil[] = $ip;
                    }
                }
            }
        } catch (Throwable) {
            // Ekstensi DNS tidak tersedia: lanjut ke fallback IPv4.
        }

        if ($hasil === []) {
            $ipv4 = @gethostbynamel($host);
            if (is_array($ipv4)) {
                $hasil = $ipv4;
            }
        }

        return array_values(array_unique($hasil));
    }

    private function ipPublik(string $ip): bool
    {
        $ip = trim($ip, '[]');

        // IPv4-mapped IPv6 (::ffff:127.0.0.1) diperiksa sebagai IPv4.
        if (preg_match('/^::ffff:(\d{1,3}(?:\.\d{1,3}){3})$/i', $ip, $cocok)) {
            $ip = $cocok[1];
        }

        // Buang zona IPv6 (fe80::1%eth0).
        if (str_contains($ip, '%')) {
            $ip = strstr($ip, '%', true) ?: $ip;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        // CGNAT 100.64.0.0/10 tidak tercakup FILTER_FLAG_NO_PRIV_RANGE.
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $angka = ip2long($ip);
            if ($angka !== false && ($angka & 0xFFC00000) === ip2long('100.64.0.0')) {
                return false;
            }
        }

        return true;
    }
}