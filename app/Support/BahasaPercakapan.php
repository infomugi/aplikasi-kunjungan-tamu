<?php

namespace App\Support;

/**
 * Satu kamus sinonim percakapan untuk SEMUA jalur deterministik bot WhatsApp.
 *
 * Sebelum kelas ini ada, setiap jalur punya daftar kata sendiri: pembatalan
 * laporan lima kata, STOP marketing tiga kata, konfirmasi siaran satu pola, dan
 * kata Sunda (leres, henteu, eureun) atau singkatan chat (y, sip, gas, bnr)
 * hanya dipahami sebagian bot. Normalisasi dan pencocokan kini berdiri di sini,
 * jalur pemanggil tinggal bertanya.
 *
 * Catatan penting: kamus ini hanya dipakai jalur tanpa AI. Perutean pemicu bot
 * (`kata_pemicu`, "OK SIARAN") sengaja TIDAK diperlebar dengan singkatan agar
 * pesan seperti "brt pak, ..." tidak otomatis melompat ke bot berita.
 */
final class BahasaPercakapan
{
    /** Konfirmasi "ya": Indonesia, Sunda, dan singkatan chat. */
    public const YA = [
        'ya', 'iyah', 'iya', 'iy', 'y', 'yaps', 'yup', 'yes',
        'ok', 'oke', 'okay', 'okey', 'ok2',
        'sip', 'sipp', 'gas', 'ges', 'mantap', 'mantul', 'siap', 'siap laksanakan',
        'setuju', 'benar', 'betul', 'bener', 'pas', 'cocok', 'sesuai',
        'leres', 'entol', 'sae', 'pangtos',
        'lanjut', 'terus', 'teras', 'lanjur',
    ];

    /** Kata aksi yang setara dengan persetujuan membuat/mengirim. */
    public const AKSI = ['buat', 'buatkan', 'kirim', 'kirimkan', 'simpan', 'proses'];

    /** Penyangkalan/koreksi — membatalkan reading "ya" dalam satu pesan. */
    public const PENYANGKAL = [
        'tidak', 'tak', 'ndak', 'nggak', 'ngga', 'gak', 'ga', 'bukan', 'belum', 'blm',
        'jangan', 'salah', 'ubah', 'revisi', 'koreksi', 'ganti',
        'henteu', 'teu', 'sanes', 'acan',
    ];

    /** Permintaan membatalkan proses/pendekatan. */
    public const BATAL = ['batal', 'batalkan', 'batalkeun', 'cancel', 'stop', 'berhenti', 'eureun', 'tunda'];

    /**
     * Kata pembatalan warisan jalur lama (laporan/siaran): boleh berdiri sendiri
     * atau mengawali pesan panjang asalkan tidak diikuti keterangan ("stop tina
     * rapat"). Mempertahankan perilaku lama, misalnya "stop proses laporan ini".
     */
    public const BATAL_LAMA = ['batal', 'batalkan', 'cancel', 'stop', 'berhenti'];

    /**
     * Sinonim baru (Sunda/formal). Hanya dipercaya pada pesan singkat supaya
     * "eureun tina rapat" atau "tunda sampai besok" tidak salah baca sebagai batal.
     */
    public const BATAL_BARU = ['batalkeun', 'tunda', 'eureun'];

    /** Penghentian pemasaran lintas kampanye (pesan utuh, huruf besar di daftar). */
    public const STOP_MARKETING = ['STOP', 'BERHENTI', 'UNSUBSCRIBE', 'EUREUN', 'HENTIKAN'];

    /** Frasa penghentian yang lebih dari satu kata. */
    public const STOP_FRASA = [
        'stop penawaran', 'hentikan penawaran', 'eureun penawaran', 'jangan kirim lagi',
        'teu hoyong deui', 'minta berhenti', 'berhenti langganan', 'jangan hubungi lagi',
        'stop kirim pesan', 'berhenti kirim pesan',
    ];

    /**
     * Kata benda yang membuat "stop/berhenti/eureun" jelas adres pemasaran.
     * Tanpa kata ini, penghentian hanya berlaku bila pesannya satu kata saja.
     */
    public const STOP_NAMA = ['penawaran', 'tawaran', 'promo', 'kampanye', 'iklan', 'langganan', 'kontak', 'hubungi', 'pinelepan'];

    /** Kata sambung yang membuat kata batal menjadi keterangan, bukan perintah. */
    public const PENYERTA = ['tina', 'dari', 'dengan', 'sama', 'di', 'ke', 'untuk', 'sampai', 'sebelum', 'kalau', 'jika', 'pada'];

    /**
     * Normalisasi: huruf kecil, tanda baca tepi dibuang, spasi/enter dirapatkan.
     * Tidak memakai strip_tags agar isi kutipan tetap utuh.
     */
    public static function bersih(string $teks): string
    {
        $teks = mb_strtolower(trim($teks));
        $teks = (string) preg_replace('/\s+/u', ' ', $teks);

        return trim($teks, " \t\n\r\0\x0B.,;:!?-_—*~\"'()[]{}<>");
    }

    /** Kata-kata pesan setelah normalisasi (pemisah spasi dan tanda baca). */
    public static function kata(string $teks): array
    {
        return array_values(array_filter(
            (array) preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($teks), -1, PREG_SPLIT_NO_EMPTY) ?: [],
            fn (string $k) => $k !== ''
        ));
    }

    /** Alternatif regex ter-escape dari sebuah daftar kata. */
    public static function pola(array $kata): string
    {
        return implode('|', array_map(fn (string $k) => preg_quote($k, '/'), $kata));
    }

    /** Salah satu kata daftar muncul sebagai kata utuh (tanpa peka kapital). */
    public static function mengandung(string $teks, array $kata): bool
    {
        if ($kata === []) {
            return false;
        }

        return preg_match('/(?:^|[^\p{L}\p{N}])(?:'.self::pola($kata).')(?:$|[^\p{L}\p{N}])/ui', mb_strtolower($teks)) === 1;
    }

    /** Pesan utuh sama dengan salah satu kata daftar. */
    public static function samaDengan(string $teks, array $kata): bool
    {
        return in_array(self::bersih($teks), array_map(fn (string $k) => mb_strtolower($k), $kata), true);
    }

    /**
     * Pernyataan setuju: kata "ya" (id/su/singkatan) atau kata aksi membuat,
     * selama tidak ada penyangkalan/koreksi di dalam pesan yang sama.
     */
    public static function konfirmasiYa(string $teks): bool
    {
        $bersih = self::bersih($teks);

        return $bersih !== '' && ! self::menolak($bersih)
            && (self::mengandung($bersih, self::YA) || self::mengandung($bersih, self::AKSI));
    }

    /** Pernyataan tidak / menolak / mengoreksi. */
    public static function menolak(string $teks): bool
    {
        $bersih = self::bersih($teks);

        return $bersih !== '' && self::mengandung($bersih, self::PENYANGKAL);
    }

    /**
     * Permintaan membatalkan: pesan utuh, diawali kata batal warisan, atau
     * diawali sinonim baru pada pesan singkat. Kata penyerta ("tina", "dari",
     * "untuk", ...) menandai keterangan, bukan perintah, jadi tidak membatalkan.
     */
    public static function batal(string $teks): bool
    {
        $bersih = self::bersih($teks);

        if ($bersih === '') {
            return false;
        }

        if (self::samaDengan($bersih, self::BATAL)) {
            return true;
        }

        $kata = self::kata($bersih);

        if ($kata === []) {
            return false;
        }

        if (in_array($kata[0], self::BATAL_LAMA, true)) {
            return array_intersect(array_slice($kata, 1, 2), self::PENYERTA) === [];
        }

        return count($kata) <= 3
            && in_array($kata[0], self::BATAL_BARU, true)
            && array_intersect(array_slice($kata, 1), self::PENYERTA) === [];
    }

    /**
     * Penghentian pemasaran: satu kata STOP, salah satu frasa, atau kata
     * penghenti yang disertai benda pemasaran ("stop penawaran").
     */
    public static function stopPemasaran(string $teks): bool
    {
        $bersih = self::bersih($teks);

        if ($bersih === '') {
            return false;
        }

        if (self::samaDengan($bersih, self::STOP_MARKETING) || self::samaDengan($bersih, self::STOP_FRASA)) {
            return true;
        }

        return self::mengandung($bersih, self::STOP_MARKETING) && self::mengandung($bersih, self::STOP_NAMA);
    }

    /**
     * "OK SIARAN" dan variannya. Kata `siaran` WAJIB tetap ada supaya balasan
     * "ok" polos tidak pernah menerbitkan siaran pers.
     */
    public static function konfirmasiSiaran(string $teks): bool
    {
        $bersih = self::bersih($teks);

        return $bersih !== '' && preg_match(
            '/^(?:'.self::pola(self::YA).')[\s,.!?;]+siaran(?:[\s,.!?;]+pers)?[\s,.!?;]*$/u',
            $bersih
        ) === 1;
    }
}
