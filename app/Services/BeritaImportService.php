<?php

namespace App\Services;

use App\Services\Berita\KontenBeritaService;
use App\Support\PortalData;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Throwable;

/**
 * Membaca file monitoring berita (xlsx/xls/csv) lalu memetakannya menjadi
 * baris media_berita. Semua operasi baca bersifat read-only; import hanya
 * menulis saat metode impor() dipanggil.
 */
class BeritaImportService
{
    public const ZONA_WIB = 'Asia/Jakarta';

    public const MAKS_RINGKASAN = 500;

    public const MAKS_ERROR_DITAMPILKAN = 20;

    public const JUMLAH_PRATINJAU = 10;

    public const BATAS_CHUNK = 100;

    /** Jumlah percobaan simpan saat transaksi database terputus (SQLSTATE 25P02). */
    private const MAKS_PERCOBAAN_SIMPAN = 3;

    /** Header wajib (kunci sudah dinormalisasi). */
    public const HEADER_WAJIB = [
        'judul berita' => 'Judul Berita',
        'summary' => 'Summary',
        'content' => 'Content',
        'url sumber' => 'URL Sumber',
        'tanggal terbit' => 'Tanggal Terbit',
    ];

    /** Header opsional (kunci sudah dinormalisasi). */
    public const HEADER_OPSIONAL = [
        'id' => 'ID',
        'media sumber' => 'Media Sumber',
        'sentimen' => 'Sentimen',
        'skor sentimen' => 'Skor Sentimen',
        'status' => 'Status',
        'keywords' => 'Keywords',
        'catatan' => 'Catatan',
    ];

    /** Helper konten bersama (stateful per sesi proses). */
    private KontenBeritaService $konten;

    /**
     * Analisis file tanpa menulis ke database.
     *
     * @return array{
     *     total:int, valid:int, importable:int, invalid:int,
     *     duplikat_di_file:int, duplikat_di_db:int,
     *     errors:array<int,array{baris:int,judul:string,alasan:string}>,
     *     preview:array<int,array<string,mixed>>,
     *     headers:array<int,string>
     * }
     */
    public function analisa(string $path): array
    {
        return $this->proses($path, null, false);
    }

    /**
     * Import file ke media_berita. Melewati duplikat dan baris tidak valid.
     *
     * @param array{kategori_id:string,status_publikasi?:string,penulis_id?:?string} $opsi
     * @return array{
     *     total:int, diimpor:int, dilewati_duplikat:int, dilewati_invalid:int,
     *     duplikat_di_file:int, duplikat_di_db:int,
     *     errors:array<int,array{baris:int,judul:string,alasan:string}>
     * }
     */
    public function impor(string $path, array $opsi): array
    {
        $kategoriId = trim((string) ($opsi['kategori_id'] ?? ''));
        if ($kategoriId === '' || !DB::table('media_kategori_berita')->where('id', $kategoriId)->exists()) {
            throw new InvalidArgumentException('Kategori berita tidak valid. Pilih kategori terlebih dahulu.');
        }

        $statusPublikasi = (string) ($opsi['status_publikasi'] ?? 'published');
        if (!in_array($statusPublikasi, ['draft', 'published'], true)) {
            $statusPublikasi = 'published';
        }

        $penulisId = $opsi['penulis_id'] ?? null;
        if (!$penulisId || !DB::table('sys_pengguna')->where('id', $penulisId)->exists()) {
            $penulisId = DB::table('sys_pengguna')->orderBy('dibuat_pada')->value('id');
        }
        if (!$penulisId) {
            throw new InvalidArgumentException('Penulis berita belum tersedia di database.');
        }

        $opsiFinal = [
            'kategori_id' => $kategoriId,
            'status_publikasi' => $statusPublikasi,
            'penulis_id' => (string) $penulisId,
        ];

        $hasil = $this->proses($path, $opsiFinal, true);

        $records = $hasil['records'] ?? [];
        if ($records === []) {
            return [
                'total' => $hasil['total'],
                'diimpor' => 0,
                'dilewati_duplikat' => $hasil['duplikat_di_file'] + $hasil['duplikat_di_db'],
                'dilewati_invalid' => $hasil['invalid'],
                'duplikat_di_file' => $hasil['duplikat_di_file'],
                'duplikat_di_db' => $hasil['duplikat_di_db'],
                'errors' => $hasil['errors'],
            ];
        }

        $this->simpanRecords($records);

        return [
            'total' => $hasil['total'],
            'diimpor' => count($records),
            'dilewati_duplikat' => $hasil['duplikat_di_file'] + $hasil['duplikat_di_db'],
            'dilewati_invalid' => $hasil['invalid'],
            'duplikat_di_file' => $hasil['duplikat_di_file'],
            'duplikat_di_db' => $hasil['duplikat_di_db'],
            'errors' => $hasil['errors'],
        ];
    }

    /**
     * Simpan seluruh record secara atomik dalam satu transaksi.
     *
     * @param array<int,array<string,mixed>> $records
     */
    private function simpanRecords(array $records): void
    {
        $this->ulangiSaatTransaksiAbort(function () use ($records) {
            DB::transaction(function () use ($records) {
                foreach (array_chunk($records, self::BATAS_CHUNK) as $chunk) {
                    DB::table('media_berita')->insert($chunk);
                }
            });
        });

        // Insert lewat query builder tidak memicu observer BeritaTagObserver.
        PortalData::lupaTag();
    }

    /**
     * Jalankan operasi tulis, ulangi sekali dengan koneksi baru bila database
     * melaporkan transaksi sudah dibatalkan.
     *
     * Database pooler (mis. Neon/PgBouncer) kadang mewariskan sesi yang masih
     * berada pada transaksi aborted dari koneksi sebelumnya, sehingga statement
     * pertama langsung gagal dengan SQLSTATE 25P02. Laravel sudah melakukan
     * rollback, jadi memutus koneksi lalu mengulang aman dan tidak menduplikasi
     * data karena transaksi sebelumnya batal seluruhnya.
     */
    private function ulangiSaatTransaksiAbort(callable $kerja): void
    {
        for ($percobaan = 1; ; $percobaan++) {
            try {
                $kerja();

                return;
            } catch (QueryException $e) {
                if ($percobaan >= self::MAKS_PERCOBAAN_SIMPAN || !$this->transaksiAbort($e)) {
                    throw $e;
                }

                DB::purge();
                usleep(150000 * $percobaan);
            }
        }
    }

    /** Transaksi Postgres yang sudah dibatalkan oleh statement sebelumnya. */
    private function transaksiAbort(QueryException $e): bool
    {
        return (string) ($e->errorInfo[0] ?? '') === '25P02';
    }

    /**
     * Mesin utama baca-petakan. $opsi null berarti mode analisa (read-only).
     *
     * @param array{kategori_id:string,status_publikasi:string,penulis_id:string}|null $opsi
     * @return array<string,mixed>
     */
    private function proses(string $path, ?array $opsi, bool $buatRecord): array
    {
        $this->konten = new KontenBeritaService();

        [$spreadsheet, $baris] = $this->bacaBaris($path);
        $spreadsheet->disconnectWorksheets();

        [$urlDatabase, $sumberIdDatabase] = $this->indeksDuplikatDatabase();

        $urlTerlihat = [];
        $sumberIdTerlihat = [];
        $errors = [];
        $jumlahError = 0;
        $total = 0;
        $valid = 0;
        $invalid = 0;
        $duplikatFile = 0;
        $duplikatDb = 0;
        $importable = 0;
        $pratinjau = [];
        $records = [];

        foreach ($baris as $row) {
            $total++;
            $hasilBaris = $this->petakanBaris($row['nomor'], $row['nilai']);

            if ($hasilBaris['errors'] !== []) {
                $invalid++;
                $jumlahError++;
                if (count($errors) < self::MAKS_ERROR_DITAMPILKAN) {
                    $errors[] = [
                        'baris' => $row['nomor'],
                        'judul' => mb_substr($hasilBaris['judul'] ?: '(tanpa judul)', 0, 90),
                        'alasan' => implode('; ', $hasilBaris['errors']),
                    ];
                }
                continue;
            }

            $valid++;
            $normal = $hasilBaris['normal'];

            $kunciUrl = $normal['kunci_url'];
            $kunciSumber = $normal['sumber_id'];

            $duplikatDiDatabase = ($kunciUrl !== null && isset($urlDatabase[$kunciUrl]))
                || ($kunciSumber !== null && isset($sumberIdDatabase[$kunciSumber]));
            $duplikatDiFile = ($kunciUrl !== null && isset($urlTerlihat[$kunciUrl]))
                || ($kunciSumber !== null && isset($sumberIdTerlihat[$kunciSumber]));

            if ($kunciUrl !== null) {
                $urlTerlihat[$kunciUrl] = true;
            }
            if ($kunciSumber !== null) {
                $sumberIdTerlihat[$kunciSumber] = true;
            }

            if ($duplikatDiDatabase) {
                $duplikatDb++;
                continue;
            }
            if ($duplikatDiFile) {
                $duplikatFile++;
                continue;
            }

            $importable++;
            $slug = $this->buatSlugUnik($normal['judul']);

            if (count($pratinjau) < self::JUMLAH_PRATINJAU) {
                $pratinjau[] = $this->susunPratinjau($normal, $slug);
            }

            if ($buatRecord && $opsi !== null) {
                $records[] = $this->susunRecord($normal, $opsi, $slug);
            }
        }

        if ($total === 0) {
            throw new InvalidArgumentException('File tidak memiliki baris data. Pastikan baris pertama berisi header dan baris berikutnya berisi berita.');
        }

        return [
            'total' => $total,
            'valid' => $valid,
            'importable' => $importable,
            'invalid' => $invalid,
            'duplikat_di_file' => $duplikatFile,
            'duplikat_di_db' => $duplikatDb,
            'errors' => $errors,
            'preview' => $pratinjau,
            'headers' => $this->headerTerdeteksi,
            'records' => $records,
        ];
    }

    /** @var array<int,string> */
    private array $headerTerdeteksi = [];

    /**
     * Baca sheet pertama menjadi daftar baris bernomor.
     *
     * @return array{0:Spreadsheet,1:array<int,array{nomor:int,nilai:array<int|string,mixed>}>}
     */
    private function bacaBaris(string $path): array
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException('Berkas import tidak ditemukan. Silakan unggah ulang.');
        }

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);

            if ($reader instanceof Csv) {
                $reader->setInputEncoding('UTF-8');
                $reader->setDelimiter(',');
                $reader->setEnclosure('"');
            }

            $spreadsheet = $reader->load($path);
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Berkas Excel/CSV tidak dapat dibaca. Pastikan format file valid (xlsx, xls, atau csv).', 0, $e);
        }

        $sheet = $spreadsheet->getActiveSheet();
        $kolomTerakhir = $sheet->getHighestDataColumn();
        $barisTerakhir = (int) $sheet->getHighestDataRow();

        $headerMentah = $sheet->rangeToArray('A1:' . $kolomTerakhir . '1', null, true, false, false)[0] ?? [];
        $petaHeader = $this->petakanHeader($headerMentah);

        $hilang = [];
        foreach (self::HEADER_WAJIB as $kunci => $label) {
            if (!array_key_exists($kunci, $petaHeader)) {
                $hilang[] = $label;
            }
        }

        if ($hilang !== []) {
            throw new InvalidArgumentException('Header kolom wajib tidak ditemukan: ' . implode(', ', $hilang) . '. Gunakan format monitoring berita yang sesuai.');
        }

        $this->petaHeaderAktif = $petaHeader;
        $this->headerTerdeteksi = array_values(array_filter(array_map(
            fn ($nilai) => is_scalar($nilai) ? trim((string) $nilai) : null,
            $headerMentah
        )));

        $data = [];
        for ($nomor = 2; $nomor <= $barisTerakhir; $nomor++) {
            $nilai = $sheet->rangeToArray('A' . $nomor . ':' . $kolomTerakhir . $nomor, null, true, false, false)[0] ?? [];

            if ($this->barisKosong($nilai)) {
                continue;
            }

            $data[] = ['nomor' => $nomor, 'nilai' => $nilai];
        }

        return [$spreadsheet, $data];
    }

    /**
     * @param array<int,mixed> $headerMentah
     * @return array<string,int>
     */
    private function petakanHeader(array $headerMentah): array
    {
        $peta = [];
        foreach ($headerMentah as $indeks => $nilai) {
            $kunci = $this->normalisasiLabel($nilai);
            if ($kunci !== '' && !array_key_exists($kunci, $peta)) {
                $peta[$kunci] = (int) $indeks;
            }
        }

        return $peta;
    }

    private function normalisasiLabel(mixed $nilai): string
    {
        if (!is_scalar($nilai)) {
            return '';
        }

        $teks = (string) $nilai;
        $teks = preg_replace('/^\xEF\xBB\xBF/', '', $teks) ?? $teks;
        $teks = str_replace(["\xC2\xA0", "\u{00A0}"], ' ', $teks);
        $teks = preg_replace('/\s+/u', ' ', $teks) ?? $teks;

        return mb_strtolower(trim($teks), 'UTF-8');
    }

    /** @param array<int,mixed> $nilai */
    private function barisKosong(array $nilai): bool
    {
        foreach ($nilai as $sel) {
            if (is_scalar($sel) && trim((string) $sel) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Petakan satu baris spreadsheet menjadi struktur normal + kumpulan error.
     *
     * @param array<int,mixed> $nilai
     * @return array{judul:string,errors:array<int,string>,normal:array<string,mixed>}
     */
    private function petakanBaris(int $nomor, array $nilai): array
    {
        // Peta header disimpan saat pembacaan supaya pengambilan nilai konsisten.
        $ambilNilai = fn (string $kunci) => $this->nilaiKolom($nilai, $kunci);

        $judulMentah = (string) ($ambilNilai('judul berita') ?? '');
        $judul = $this->normalisasiTeks($judulMentah);
        $judul = mb_substr($judul, 0, 255);

        $summaryMentah = (string) ($ambilNilai('summary') ?? '');
        $contentMentah = (string) ($ambilNilai('content') ?? '');

        $errors = [];

        if ($judul === '') {
            $errors[] = 'Judul Berita kosong';
        }

        $isi = $this->sanitasiKonten($contentMentah);
        if (trim(strip_tags($isi)) === '' && !preg_match('~<(br|figure|table)\b~i', $isi)) {
            $errors[] = 'Content kosong atau tidak dapat dibaca';
        }

        $tanggalMentah = $ambilNilai('tanggal terbit');
        $tanggal = $this->parseTanggal($tanggalMentah);
        if ($tanggal === null) {
            $errors[] = 'Tanggal Terbit tidak valid' . ($tanggalMentah !== null && trim((string) $tanggalMentah) !== '' ? ': ' . mb_substr(trim((string) $tanggalMentah), 0, 40) : '');
        }

        $ringkasan = $this->normalisasiRingkasan($summaryMentah, $contentMentah);

        $url = $ambilNilai('url sumber');
        $url = $url !== null ? $this->normalisasiTeks((string) $url) : '';
        $url = $url !== '' ? mb_substr($url, 0, 500) : null;

        $media = $ambilNilai('media sumber');
        $media = $media !== null ? $this->normalisasiTeks((string) $media) : '';
        $media = $media !== '' ? mb_substr($media, 0, 100) : null;

        $sentimen = $ambilNilai('sentimen');
        $sentimen = $sentimen !== null ? $this->normalisasiTeks((string) $sentimen) : '';
        $sentimen = $sentimen !== '' ? mb_substr($sentimen, 0, 20) : null;

        $skor = $this->parseSkor($ambilNilai('skor sentimen'));

        $sumberId = $ambilNilai('id');
        $sumberId = $sumberId !== null ? $this->normalisasiTeks((string) $sumberId) : '';
        $sumberId = $sumberId !== '' ? mb_substr($sumberId, 0, 64) : null;

        $statusSumber = $ambilNilai('status');
        $statusSumber = $statusSumber !== null ? $this->normalisasiTeks((string) $statusSumber) : '';

        $keywords = $ambilNilai('keywords');

        $normal = [
            'judul' => $judul,
            'ringkasan' => $ringkasan,
            'isi_konten' => $isi,
            'sumber_media' => $media,
            'url_sumber' => $url,
            'kunci_url' => $url,
            'tanggal_utc' => $tanggal?->format('Y-m-d H:i:s'),
            'tanggal_wib' => $tanggal?->copy()->timezone(self::ZONA_WIB)->format('d/m/Y H:i'),
            'sentimen' => $sentimen,
            'skor_sentimen' => $skor,
            'sumber_id' => $sumberId,
            'status_sumber' => $statusSumber !== '' ? mb_substr($statusSumber, 0, 40) : null,
            'tag' => $this->parseKeywords($keywords),
        ];

        return ['judul' => $judul, 'errors' => $errors, 'normal' => $normal];
    }

    /**
     * Ambil nilai kolom berdasarkan label header terpetakan (nilai mentah sel).
     *
     * @param array<int,mixed> $nilai
     */
    private function nilaiKolom(array $nilai, string $kunci): mixed
    {
        $indeks = $this->petaHeaderAktif[$kunci] ?? null;

        return $indeks === null ? null : ($nilai[$indeks] ?? null);
    }

    /** @var array<string,int> */
    private array $petaHeaderAktif = [];

    private function normalisasiTeks(string $teks): string
    {
        $teks = html_entity_decode($teks, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $teks = str_replace(["\xC2\xA0", "\u{00A0}"], ' ', $teks);
        $teks = preg_replace('/\s+/u', ' ', $teks) ?? $teks;

        return trim($teks);
    }

    private function normalisasiRingkasan(string $summaryMentah, string $contentMentah): string
    {
        $ringkasan = $this->normalisasiTeks(strip_tags($summaryMentah));

        if ($ringkasan === '') {
            $ringkasan = $this->normalisasiTeks(strip_tags(str_replace('**', '', $contentMentah)));
            $ringkasan = mb_substr($ringkasan, 0, 300);
        }

        return mb_substr($ringkasan, 0, self::MAKS_RINGKASAN);
    }

    /**
     * @return array<int,string>
     */
    private function parseKeywords(mixed $nilai): array
    {
        if ($nilai === null || !is_scalar($nilai)) {
            return [];
        }

        $teks = $this->normalisasiTeks((string) $nilai);
        if ($teks === '') {
            return [];
        }

        $tag = [];
        foreach (explode(',', $teks) as $bagian) {
            $tag[] = mb_substr(trim($bagian), 0, 60);
        }

        $tag = array_values(array_unique(array_filter($tag, fn ($t) => $t !== '')));

        return array_slice($tag, 0, 20);
    }

    private function parseSkor(mixed $nilai): ?float
    {
        if ($nilai === null || !is_scalar($nilai)) {
            return null;
        }

        $teks = str_replace(',', '.', trim((string) $nilai));
        if ($teks === '' || !is_numeric($teks)) {
            return null;
        }

        $skor = (float) $teks;

        // decimal(4,3) hanya muat -9.999 s/d 9.999.
        return max(-9.999, min(9.999, round($skor, 3)));
    }

    private function parseTanggal(mixed $nilai): ?Carbon
    {
        if ($nilai === null) {
            return null;
        }

        $naif = null; // string waktu lokal tanpa zona, diperlakukan sebagai WIB.

        if ($nilai instanceof DateTimeInterface) {
            $naif = $nilai->format('Y-m-d H:i:s');
        } elseif (is_numeric($nilai) && (float) $nilai > 0) {
            try {
                $naif = ExcelDate::excelToDateTimeObject((float) $nilai)->format('Y-m-d H:i:s');
            } catch (Throwable) {
                return null;
            }
        } else {
            $teks = trim((string) $nilai);
            if ($teks === '') {
                return null;
            }

            $formatDikenal = [
                'd/m/Y H:i:s', 'd/m/Y H:i', 'd-m-Y H:i:s', 'd-m-Y H:i',
                'Y-m-d H:i:s', 'Y-m-d H:i', 'Y/m/d H:i:s', 'Y/m/d H:i',
                'd/m/Y', 'd-m-Y', 'Y-m-d',
            ];

            foreach ($formatDikenal as $format) {
                if (!Carbon::hasFormat($teks, $format)) {
                    continue;
                }

                $percobaan = Carbon::createFromFormat($format, $teks, self::ZONA_WIB);

                // Tolak tanggal overflow (mis. 31/02/2026) dengan cek bolak-balik.
                if ($percobaan && $percobaan->format($format) === $teks) {
                    $naif = $percobaan->format('Y-m-d H:i:s');
                    break;
                }
            }

            if ($naif === null && preg_match('~^\d{4}-\d{2}-\d{2}[T ]~', $teks)) {
                try {
                    $naif = Carbon::parse($teks, self::ZONA_WIB)->format('Y-m-d H:i:s');
                } catch (Throwable) {
                    return null;
                }
            }

            if ($naif === null) {
                return null;
            }
        }

        if ($naif === null) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d H:i:s', $naif, self::ZONA_WIB)
                ->setTimezone(config('app.timezone', 'UTC'));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Sanitasi HTML dari situs eksternal sebelum disimpan dan dirender mentah.
     * Delegasi ke KontenBeritaService agar perilaku import tetap identik.
     */
    private function sanitasiKonten(string $isi): string
    {
        return $this->konten->sanitasiKonten($isi);
    }

    /**
     * Indeks URL/sumber_id yang sudah ada (termasuk soft-deleted).
     *
     * @return array{0:array<string,bool>,1:array<string,bool>}
     */
    private function indeksDuplikatDatabase(): array
    {
        return $this->konten->indeksDuplikatDatabase();
    }

    private function buatSlugUnik(string $judul): string
    {
        return $this->konten->buatSlugUnik($judul);
    }

    /** @return array<string,mixed> */
    private function susunPratinjau(array $normal, string $slug): array
    {
        return [
            'slug' => $slug,
            'judul' => $normal['judul'],
            'media' => $normal['sumber_media'] ?? '-',
            'tanggal' => $normal['tanggal_wib'],
            'sentimen' => $normal['sentimen'] ?? '-',
            'status' => $normal['status_sumber'] ?? '-',
            'ringkasan' => $normal['ringkasan'],
        ];
    }

    /**
     * @param array{kategori_id:string,status_publikasi:string,penulis_id:string} $opsi
     * @return array<string,mixed>
     */
    private function susunRecord(array $normal, array $opsi, string $slug): array
    {
        return $this->konten->susunRecord($normal, $opsi, $slug);
    }
}
