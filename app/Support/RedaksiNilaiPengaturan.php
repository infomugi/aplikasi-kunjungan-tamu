<?php

namespace App\Support;

/**
 * Redaksi NILAI untuk pengeluaran pengaturan yang bisa dibaca publik.
 *
 * Fase 4c sudah menyaring berdasarkan NAMA kunci, tetapi nama tidak menjamin
 * isinya: `evolution_webhook_url` lolos semua filter nama (akhiran `_url`,
 * prefiks `evolution_`) sementara nilainya bisa berupa URL webhook yang memuat
 * `?token=<wa_bot_webhook_token>` — token inbound yang sama divalidasi
 * `WhatsappWebhookController` dengan `hash_equals()`. Kelas ini menutup celah
 * itu dengan memeriksa NILAI setiap baris, sehingga kredensial tidak pernah
 * keluar lewat kunci yang namanya tidak dikenal.
 *
 * Aturan (dieksekusi berurutan pada satu nilai):
 *  (a) URL bertanda tangan S3/MinIO → kunci DIBUANG. Signed URL memuat
 *      Access Key ID + Signature dan kadaluarsa, jadi tidak ada versi amannya.
 *  (b) parameter query kredensial (`token=`, `key=`, `secret=`, `api_key=`,
 *      `apikey=`) → query-string DISTRIP, kunci tetap dikembalikan. Kontrak
 *      daftar kunci publik tidak berubah dan URL-nya tetap berguna sebagai
 *      informasi konfigurasi.
 *  (c) nilai memuat literal kredensial lain yang tersimpan di baris terpisah
 *      → kunci DIBUANG (tidak ada cara sanitasi yang aman tanpa mengetahui
 *      bentuk aslinya).
 *
 * Nilai yang tidak kena aturan apa pun dikembalikan persis seperti aslinya.
 */
final class RedaksiNilaiPengaturan
{
    /** Penanda URL bertanda tangan (dicocokkan case-insensitive). */
    public const POLA_TANDA_TANGAN = ['x-amz-', 'awsaccesskeyid', 'signature=', 'x-amz-credential'];

    /** Access Key ID AWS/MinIO: AKIA + 16 huruf-kapital/angka. */
    public const POLA_ACCESS_KEY = '/\b[A-Z0-9]{20}\b/';

    /** Parameter query yang namanya sendiri sudah berarti kredensial. */
    public const PARAM_KREDENSIAL = ['token', 'key', 'secret', 'api_key', 'apikey', 'access_key', 'accesskeyid', 'signature', 'password'];

    /**
     * Kunci yang nilainya dipecah sendiri menjadi parameter query kredensial,
     * atau yang polanya memang URL webhook: strip query boleh dilakukan.
     * Untuk nilai non-URL yang kena aturan (b), kunci dibuang.
     */
    public static function redaksi(array $nilai, array $kredensialTersimpan = []): array
    {
        foreach ($nilai as $kunci => $mentah) {
            if (! is_string($mentah) || trim($mentah) === '') {
                continue;
            }

            $hasil = static::redaksiNilai((string) $mentah, $kredensialTersimpan);

            if ($hasil === null) {
                unset($nilai[$kunci]);

                continue;
            }

            $nilai[$kunci] = $hasil;
        }

        return $nilai;
    }

    /**
     * @return string|null nilai hasil sanitasi, atau null bila kunci harus dibuang
     */
    public static function redaksiNilai(string $mentah, array $kredensialTersimpan = []): string|null
    {
        $nilai = trim($mentah);
        $rendah = strtolower($nilai);

        // (a) URL bertanda tangan: tidak pernah boleh keluar sama sekali.
        foreach (static::POLA_TANDA_TANGAN as $penanda) {
            if (str_contains($rendah, $penanda)) {
                return null;
            }
        }

        if (static::punyaAccessKey($nilai)) {
            return null;
        }

        // (b) query-string kredensial pada URL -> strip seluruh query + fragment.
        if (static::queryMemuatKredensial($nilai, $rendah)) {
            $tanpaQuery = preg_replace('~[?#].*$~s', '', $nilai);

            // URL setelah strip tidak boleh masih membawa bentuk kredensial.
            if ($tanpaQuery === null || static::queryMemuatKredensial($tanpaQuery, strtolower($tanpaQuery))) {
                return null;
            }

            $nilai = (string) $tanpaQuery;
        }

        // (c) memuat literal kredensial lain yang tersimpan -> buang.
        foreach ($kredensialTersimpan as $kunciLain => $secret) {
            $secret = trim((string) $secret);

            if ($secret === '' || strlen($secret) < 6) {
                continue;
            }

            if (str_contains($nilai, $secret)) {
                return null;
            }
        }

        return $nilai;
    }

    /**
     * Deteksi Access Key ID 20 karakter. Hanya berlaku pada teks yang tampak
     * seperti URL/parameter penyimpanan supaya nilai biasa (mis. slug panjang
     * atau UUID 36 karakter) tidak ikut terbuang.
     */
    public static function punyaAccessKey(string $nilai): bool
    {
        if (! preg_match('~(X-Amz|AWSAccessKeyId|Signature|aws_s3|s3|minio|storage|presign)~i', $nilai)) {
            return false;
        }

        return preg_match(static::POLA_ACCESS_KEY, $nilai) === 1;
    }

    private static function queryMemuatKredensial(string $nilai, string $rendah): bool
    {
        if (! str_contains($nilai, '?')) {
            return false;
        }

        foreach (static::PARAM_KREDENSIAL as $param) {
            if (preg_match('~[?&]'.preg_quote($param, '~').'=~i', $rendah) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Kredensial yang tersimpan di baris lain, untuk aturan (c). Hanya kunci yang
     * namanya jelas kredensial yang dipakai sebagai pembanding: path aset pendek
     * (mis. `pengaturan/logo.png`) sengaja tidak ikut, karena kemunculan path di
     * nilai lain (HTML landing) bukan kebocoran.
     *
     * @param  array<string,string>  $semuaNilai
     * @return array<string,string>
     */
    public static function daftarKredensial(array $semuaNilai, ?array $kunciKredensial = null): array
    {
        $pola = '/_(api_key|password|passwd|token|secret|webhook_token|access_key)$/i';
        $eksplisit = ['storage_key', 'storage_secret', 'wa_bot_webhook_token', 'openrouter_api_key', 'evolution_api_key'];

        $daftar = [];

        foreach (array_keys($semuaNilai) as $kunci) {
            if ($kunciKredensial !== null && ! in_array($kunci, $kunciKredensial, true)) {
                continue;
            }

            if (! preg_match($pola, (string) $kunci) && ! in_array($kunci, $eksplisit, true)) {
                continue;
            }

            $nilai = trim((string) ($semuaNilai[$kunci] ?? ''));

            if ($nilai !== '' && strlen($nilai) >= 6) {
                $daftar[(string) $kunci] = $nilai;
            }
        }

        return $daftar;
    }

    // ------------------------------------------------------------ topeng panel
    //
    // Dipakai panel Pengaturan (Fase 5c) agar nilai ber-token tidak pernah masuk
    // snapshot Livewire: yang dimuat ke properti adalah versi BERTITIK-TITIK,
    // dan versi penuh hanya disusun kembali di server saat simpan/salin.

    /** Penanda bagian rahasia yang disamarkan. */
    public const PENANDA_SAMAR = '****';

    /** Jumlah karakter awal yang dibiarkan terbaca (pola tester: `PHDlCNwP****`). */
    public const PANJANG_PREFIKS_SAMAR = 8;

    public static function punyaNilaiBertopeng(string $nilai): bool
    {
        return str_contains($nilai, self::PENANDA_SAMAR);
    }

    /**
     * Versi aman untuk dirender/diedit: setiap parameter query kredensial diganti
     * `<8 karakter awal>****`, sementara host, path, dan parameter lain tetap
     * terbaca supaya admin masih tahu URL mana yang dipakai.
     */
    public static function samarkanNilai(string $mentah): string
    {
        $nilai = trim($mentah);

        if ($nilai === '') {
            return '';
        }

        $hasil = preg_replace_callback(
            static::polaParameterKredensial(),
            fn (array $m) => $m[1].static::topeng($m[3]),
            $nilai
        );

        return $hasil ?? $nilai;
    }

    /**
     * Menyusun kembali nilai penuh dari nilai bertopeng memakai nilai tersimpan.
     *
     * Hanya bagian yang masih bertopeng yang dipulihkan, dan hanya bila prefiksnya
     * cocok dengan nilai tersimpan (admin dianggap tidak mengganti token). Bila
     * tidak ada padanan, nilai dikembalikan apa adanya DAN tetap bertopeng —
     * pemanggil wajib memeriksa `punyaNilaiBertopeng()` sebelum menulis ke DB.
     */
    public static function pulihkanNilaiBertopeng(string $masuk, string $asli): string
    {
        $masuk = trim($masuk);
        $asli = trim($asli);

        if ($masuk === '' || ! static::punyaNilaiBertopeng($masuk) || $asli === '') {
            return $masuk;
        }

        $nilaiAsli = static::parameterKredensial($asli);

        $hasil = preg_replace_callback(
            static::polaParameterKredensial(),
            function (array $m) use ($nilaiAsli) {
                $tertopeng = $m[3];

                if (! static::punyaNilaiBertopeng($tertopeng)) {
                    return $m[0];
                }

                $kunci = mb_strtolower($m[2]);
                $penuh = $nilaiAsli[$kunci] ?? '';

                if ($penuh === '') {
                    return $m[0];
                }

                $prefiks = substr($tertopeng, 0, (int) stripos($tertopeng, self::PENANDA_SAMAR));

                if ($prefiks === '' || ! str_starts_with($penuh, $prefiks)) {
                    return $m[0];
                }

                return $m[1].$penuh;
            },
            $masuk
        );

        return $hasil ?? $masuk;
    }

    /** @return array<string,string> nama parameter (lowercase) => nilai penuh */
    public static function parameterKredensial(string $url): array
    {
        $query = (string) parse_url($url, PHP_URL_QUERY);

        if ($query === '') {
            return [];
        }

        parse_str($query, $mentah);
        $hasil = [];

        foreach (static::PARAM_KREDENSIAL as $nama) {
            foreach ($mentah as $kunci => $nilai) {
                if (mb_strtolower((string) $kunci) === $nama && is_string($nilai) && $nilai !== '') {
                    $hasil[$nama] = $nilai;
                }
            }
        }

        return $hasil;
    }

    private static function polaParameterKredensial(): string
    {
        $nama = implode('|', array_map(fn (string $p) => preg_quote($p, '~'), self::PARAM_KREDENSIAL));

        return '~([?&]('.$nama.')=)([^&#\s]*)~i';
    }

    private static function topeng(string $rahasia): string
    {
        $rahasia = trim($rahasia);

        if ($rahasia === '') {
            return '';
        }

        $awal = strlen($rahasia) > self::PANJANG_PREFIKS_SAMAR ? self::PANJANG_PREFIKS_SAMAR : 2;

        return substr($rahasia, 0, $awal).self::PENANDA_SAMAR;
    }
}
