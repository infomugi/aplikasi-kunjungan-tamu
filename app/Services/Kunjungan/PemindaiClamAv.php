<?php

namespace App\Services\Kunjungan;

use RuntimeException;

/**
 * Klien clamd memakai perintah INSTREAM, sehingga clamd tidak perlu mengakses disk aplikasi.
 */
class PemindaiClamAv
{
    /**
     * @param  resource  $aliran
     * @return bool true bila bersih, false bila terinfeksi
     */
    public function bersih($aliran): bool
    {
        $soket = @stream_socket_client(config('kunjungan.clamav_alamat'), $kode, $pesan, 5);

        if ($soket === false) {
            throw new RuntimeException("ClamAV tidak dapat dihubungi: {$pesan}");
        }

        try {
            stream_set_timeout($soket, 60);
            $this->tulis($soket, "zINSTREAM\0");

            while (! feof($aliran)) {
                $potongan = fread($aliran, 65536);

                if ($potongan === false) {
                    throw new RuntimeException('Berkas tidak dapat dibaca saat dipindai.');
                }

                if ($potongan !== '') {
                    $this->tulis($soket, pack('N', strlen($potongan)).$potongan);
                }
            }

            $this->tulis($soket, pack('N', 0));
            $jawaban = trim((string) stream_get_contents($soket), "\0 \r\n");
        } finally {
            fclose($soket);
        }

        return match (true) {
            str_ends_with($jawaban, ' OK') => true,
            str_ends_with($jawaban, ' FOUND') => false,
            // Jawaban lain (batas ukuran, waktu habis) tidak boleh dianggap bersih.
            default => throw new RuntimeException('Jawaban ClamAV tidak dikenali: '.mb_substr($jawaban, 0, 120)),
        };
    }

    /** @param resource $soket */
    private function tulis($soket, string $data): void
    {
        while ($data !== '') {
            $n = @fwrite($soket, $data);

            if ($n === false || $n === 0) {
                throw new RuntimeException('Koneksi ke ClamAV terputus.');
            }

            $data = substr($data, $n);
        }
    }
}
