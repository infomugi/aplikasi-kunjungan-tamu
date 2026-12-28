<?php

namespace App\Services\Berita;

use App\Models\Content\BeritaSumber;
use DateTime;
use DateTimeZone;
use Throwable;

/**
 * Memetakan satu item mentah dari API/RSS menjadi struktur field berita lokal.
 *
 * Konfigurasi `mapping` sumber berisi dot-path ke field remote. Satu field
 * boleh berisi beberapa kandidat dipisah `|`; kandidat pertama yang tidak
 * kosong dipakai (mis. "generated_title|title").
 */
class PemetaFieldBerita
{
    public const ZONA_WIB = 'Asia/Jakarta';

    public const MAKS_RINGKASAN = 500;

    public function __construct(private readonly KontenBeritaService $konten)
    {
    }

    /**
     * @param  array<string,mixed>  $item
     * @return array{
     *     errors:array<int,string>,peringatan:array<int,string>,
     *     normal:array<string,mixed>
     * }
     */
    public function petakan(array $item, BeritaSumber $sumber, ?array $mappingOverride = null): array
    {
        $mapping = $mappingOverride ?? (is_array($sumber->mapping) ? $sumber->mapping : []);
        $errors = [];
        $peringatan = [];

        $judul = $this->teks($this->nilai($item, $mapping['judul'] ?? null));
        $judul = mb_substr($judul, 0, 255);

        $isiMentah = $this->nilai($item, $mapping['isi'] ?? null);
        if ($this->kosong($isiMentah)) {
            $isiMentah = $this->nilai($item, $mapping['isi_alternatif'] ?? null);
            if (!$this->kosong($isiMentah)) {
                // Teks polos dibungkus paragraf agar konsisten dengan konten HTML.
                $isiMentah = '<p>' . nl2br(e($this->teks($isiMentah)), false) . '</p>';
            }
        }

        $mentah = $this->stringkan($isiMentah);
        $bersihkanBoilerplate = (bool) ($sumber->bersihkan_boilerplate ?? true);
        $charSebelumBersih = mb_strlen($this->konten->normalisasiTeks(strip_tags($mentah)));

        if ($bersihkanBoilerplate && $mentah !== '') {
            $hasilBersih = $this->konten->bersihkanBoilerplate($mentah);
            $mentah = $hasilBersih['html'];

            if ($hasilBersih['jumlah_dibuang'] > 0) {
                $peringatan[] = 'Boilerplate dibersihkan: ' . $hasilBersih['jumlah_dibuang'] . ' blok navigasi/tanggal/ekor dihapus.';
            }
        }

        $isi = $this->konten->sanitasiKonten($mentah, $bersihkanBoilerplate);
        $charSesudahBersih = mb_strlen($this->konten->normalisasiTeks(strip_tags($isi)));

        $teksIsi = trim(strip_tags($isi));
        if ($judul === '') {
            $errors[] = 'Judul kosong';
        }
        if ($teksIsi === '' && !preg_match('~<(br|figure|table|img)\b~i', $isi)) {
            $errors[] = 'Isi konten kosong atau tidak dapat dibaca';
        }

        if ($bersihkanBoilerplate && $teksIsi !== '' && mb_strlen($teksIsi) < 100) {
            $peringatan[] = 'Isi setelah pembersihan hanya ' . mb_strlen($teksIsi) . ' karakter; artikel tetap disimpan tetapi dilewati dari antrean rewrite AI.';
        }

        $ringkasan = $this->ringkasan(
            $this->stringkan($this->nilai($item, $mapping['ringkasan'] ?? null)),
            $this->stringkan($isiMentah)
        );

        $url = trim($this->stringkan($this->nilai($item, $mapping['url'] ?? null)));
        $url = $url !== '' && preg_match('~^https?://~i', $url) ? mb_substr($url, 0, 500) : null;

        $sumberId = trim($this->stringkan($this->nilai($item, $mapping['sumber_id'] ?? null)));
        if ($sumberId === '') {
            // Mapping "slug" pada sumber berita adalah ID remote; dipakai sebagai cadangan.
            $sumberId = trim($this->stringkan($this->nilai($item, $mapping['slug'] ?? null)));
        }
        $sumberId = $sumberId !== '' ? mb_substr($sumberId, 0, 64) : null;

        $gambar = trim($this->stringkan($this->nilai($item, $mapping['gambar'] ?? null)));
        if ($gambar !== '' && !preg_match('~^https?://~i', $gambar)) {
            $gambar = '';
        }
        if ($gambar !== '' && mb_strlen($gambar) > 1024) {
            $peringatan[] = 'URL gambar melebihi 1.024 karakter sehingga dikosongkan.';
            $gambar = '';
        } elseif ($gambar !== '' && mb_strlen($gambar) > 255) {
            // Fase 4 (addendum 16.5): URL panjang tetap disimpan di penampungan;
            // pemotongan/penghapusan baru dilakukan saat promosi ke media_berita.
            $peringatan[] = 'URL gambar melebihi 255 karakter; URL tetap disimpan di penampungan dan dipotong saat promosi.';
        }

        $tanggalMentah = $this->nilai($item, $mapping['tanggal'] ?? null);
        $tanggalUtc = $this->tanggal($tanggalMentah, $sumber->format_tanggal);
        if ($tanggalUtc === null && !$this->kosong($tanggalMentah)) {
            $peringatan[] = 'Tanggal tidak dapat dibaca: ' . mb_substr($this->stringkan($tanggalMentah), 0, 40);
        }

        $wilayah = trim((string) ($sumber->wilayah ?? ''));
        if ($wilayah === '') {
            $wilayah = mb_substr($this->teks($this->nilai($item, $mapping['wilayah'] ?? null)), 0, 50);
        }

        $kategoriSumber = mb_substr(
            $this->teks($this->nilai($item, $mapping['kategori'] ?? null)),
            0,
            100
        );

        $kategoriId = $this->kategoriTarget($sumber, $kategoriSumber);

        $sentimen = mb_strtolower(trim($this->teks($this->nilai($item, $mapping['sentimen'] ?? null))));
        $sentimen = in_array($sentimen, ['positive', 'negative', 'neutral'], true) ? $sentimen : null;

        $skorMentah = $this->nilai($item, $mapping['skor_sentimen'] ?? null);
        $skorSentimen = is_numeric($skorMentah)
            ? max(0.0, min(1.0, (float) $skorMentah))
            : null;

        $namaPenerbit = mb_substr($this->teks($this->nilai($item, $mapping['nama_penerbit'] ?? null)), 0, 100);
        $sumberMedia = mb_substr($this->teks($this->nilai($item, $mapping['sumber_media'] ?? null)), 0, 100);
        $gambarCredit = mb_substr($this->teks($this->nilai($item, $mapping['gambar_credit'] ?? null)), 0, 191);
        $captionGambar = $this->captionGambar($gambarCredit, $sumberMedia, $namaPenerbit, $sumber);

        $tag = $this->tag($item, $mapping['tag'] ?? null);

        $kunci = $this->kunciSumber($sumberId, $url, (bool) $sumber->url_artikel_dedup);
        if ($kunci === null) {
            $errors[] = $sumber->url_artikel_dedup
                ? 'URL/ID sumber tidak tersedia untuk anti-duplikasi'
                : 'Deduplikasi URL dimatikan, sehingga sumber wajib menyediakan ID unik';
        }

        return [
            'errors' => $errors,
            'peringatan' => $peringatan,
            'normal' => [
                'judul' => $judul,
                'slug' => ($errors === [] && $judul !== '') ? $this->konten->buatSlugUnik($judul) : '',
                'ringkasan' => $ringkasan,
                'isi_konten' => $isi,
                'tanggal_utc' => $tanggalUtc,
                'gambar_utama' => $gambar,
                'url_sumber' => $url,
                'sumber_id' => $sumberId,
                'kunci_sumber' => $kunci,
                'wilayah' => $wilayah !== '' ? $wilayah : null,
                'tag' => $tag,
                'kategori_sumber' => $kategoriSumber,
                'kategori_id' => $kategoriId,
                'sentimen' => $sentimen,
                'skor_sentimen' => $skorSentimen,
                'nama_penerbit' => $namaPenerbit !== '' ? $namaPenerbit : null,
                'sumber_media' => $sumberMedia !== '' ? $sumberMedia : null,
                // Atribusi gambar (FR-13). Disimpan sebagai nilai tersendiri;
                // pemanggil memutuskan apakah kolom caption tersedia.
                '_caption_gambar' => $captionGambar,
                '_bersih' => $bersihkanBoilerplate,
                '_char_sebelum_bersih' => $charSebelumBersih,
                '_char_sesudah_bersih' => $charSesudahBersih,
            ],
        ];
    }

    /**
     * @param  array<string,mixed>  $item
     */
    private function nilai(array $item, mixed $path): mixed
    {
        $daftar = is_array($path) ? $path : [$path];

        foreach ($daftar as $satuPath) {
            if (!is_string($satuPath) || trim($satuPath) === '') {
                continue;
            }

            foreach (explode('|', $satuPath) as $kandidat) {
                $kandidat = trim($kandidat);

                if ($kandidat === '') {
                    continue;
                }

                $nilai = data_get($item, $kandidat);

                if (!$this->kosong($nilai)) {
                    return $nilai;
                }
            }
        }

        return null;
    }

    /**
     * Atribusi gambar (FR-13): gambar_credit → source_name/sumber_media →
     * nama_penerbit (item) → nama_penerbit bawaan sumber.
     * Format tampil: "Foto: {sumber media}".
     */
    private function captionGambar(string $credit, string $sumberMedia, string $namaPenerbit, BeritaSumber $sumber): ?string
    {
        $atribusi = trim($credit);

        if ($atribusi === '') {
            $atribusi = trim($sumberMedia);
        }

        if ($atribusi === '') {
            $atribusi = trim($namaPenerbit);
        }

        if ($atribusi === '') {
            $atribusi = trim((string) ($sumber->nama_penerbit ?? ''));
        }

        if ($atribusi === '') {
            return null;
        }

        $caption = preg_match('~^foto\s*:~iu', $atribusi) === 1
            ? $atribusi
            : 'Foto: ' . $atribusi;

        return mb_substr($caption, 0, 255);
    }

    /**
     * Tentukan kategori lokal: mapping_kategori (kunci kategori sumber) lalu
     * fallback kategori_id sumber. Tidak pernah membuat kategori baru.
     */
    private function kategoriTarget(BeritaSumber $sumber, string $kategoriSumber): ?string
    {
        $peta = is_array($sumber->mapping_kategori) ? $sumber->mapping_kategori : [];
        $kunci = mb_strtolower(trim($kategoriSumber));

        if ($kunci !== '') {
            foreach ($peta as $dari => $ke) {
                if (mb_strtolower(trim((string) $dari)) === $kunci && is_string($ke) && trim($ke) !== '') {
                    return trim($ke);
                }
            }
        }

        $fallback = trim((string) ($sumber->kategori_id ?? ''));

        return $fallback !== '' ? $fallback : null;
    }

    private function kosong(mixed $nilai): bool
    {
        if ($nilai === null) {
            return true;
        }

        if (is_array($nilai)) {
            return $nilai === [];
        }

        return trim((string) $nilai) === '';
    }

    private function stringkan(mixed $nilai): string
    {
        if (is_array($nilai)) {
            return '';
        }

        return (string) ($nilai ?? '');
    }

    private function teks(mixed $nilai): string
    {
        return $this->konten->normalisasiTeks(strip_tags($this->stringkan($nilai)));
    }

    private function ringkasan(string $ringkasanMentah, string $isiMentah): string
    {
        $ringkasan = $this->konten->normalisasiTeks(strip_tags($ringkasanMentah));

        if ($ringkasan === '') {
            $ringkasan = $this->konten->normalisasiTeks(strip_tags($isiMentah));
        }

        if (mb_strlen($ringkasan) <= self::MAKS_RINGKASAN) {
            return $ringkasan;
        }

        $potong = mb_substr($ringkasan, 0, self::MAKS_RINGKASAN - 1);
        $spasi = mb_strrpos($potong, ' ');
        if ($spasi !== false && $spasi > self::MAKS_RINGKASAN - 120) {
            $potong = mb_substr($potong, 0, $spasi);
        }

        return rtrim($potong, " \t\n\r\0\x0B.,;:") . '…';
    }

    private function tanggal(mixed $nilai, ?string $format): ?string
    {
        if ($this->kosong($nilai)) {
            return null;
        }

        $teks = trim($this->stringkan($nilai));
        $wib = new DateTimeZone(self::ZONA_WIB);

        if ($format !== null && trim($format) !== '') {
            try {
                $tanggal = DateTime::createFromFormat($format, $teks, $wib);
                $galat = DateTime::getLastErrors();

                $valid = $tanggal instanceof DateTime
                    && ($galat === false || ((int) $galat['warning_count'] === 0 && (int) $galat['error_count'] === 0));

                if ($valid) {
                    return $tanggal->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                }
            } catch (Throwable) {
                // Lanjut ke fallback di bawah.
            }
        }

        try {
            $tanggal = new DateTime($teks, $wib);

            return $tanggal->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string,mixed>  $item
     * @return array<int,string>
     */
    private function tag(array $item, mixed $konfigurasi): array
    {
        $jalur = is_array($konfigurasi) ? $konfigurasi : ($konfigurasi ? [$konfigurasi] : []);
        $hasil = [];

        foreach ($jalur as $path) {
            $nilai = $this->nilai($item, $path);

            if (is_array($nilai)) {
                foreach ($nilai as $butir) {
                    if (is_scalar($butir)) {
                        $hasil[] = (string) $butir;
                    }
                }
            } elseif (is_string($nilai) && trim($nilai) !== '') {
                foreach (explode(',', $nilai) as $butir) {
                    $hasil[] = $butir;
                }
            }
        }

        $bersih = [];
        foreach ($hasil as $butir) {
            $butir = mb_substr(trim($this->konten->normalisasiTeks($butir)), 0, 60);
            if ($butir !== '') {
                $bersih[mb_strtolower($butir)] = $butir;
            }
        }

        return array_slice(array_values($bersih), 0, 10);
    }

    private function kunciSumber(?string $sumberId, ?string $url, bool $dedupUrl = true): ?string
    {
        $dasar = trim((string) $sumberId);

        if ($dasar === '') {
            if (!$dedupUrl) {
                return null;
            }

            $dasar = trim((string) $url);
        }

        if ($dasar === '') {
            return null;
        }

        if ($sumberId === null || trim($sumberId) === '') {
            $dasar = $this->normalisasiUrl($dasar);
        }

        return hash('sha256', $dasar);
    }

    private function normalisasiUrl(string $url): string
    {
        $bagian = parse_url(strtolower($url));

        if (!is_array($bagian)) {
            return strtolower($url);
        }

        $skema = $bagian['scheme'] ?? 'https';
        $host = $bagian['host'] ?? '';
        $path = $bagian['path'] ?? '/';
        $query = [];

        if (!empty($bagian['query'])) {
            parse_str($bagian['query'], $query);
            $query = array_filter(
                $query,
                fn ($kunci) => !str_starts_with(strtolower((string) $kunci), 'utm'),
                ARRAY_FILTER_USE_KEY
            );
        }

        $tail = $query === [] ? '' : '?' . http_build_query($query);

        return $skema . '://' . $host . $path . $tail;
    }
}