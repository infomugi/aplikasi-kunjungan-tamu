<?php

namespace App\Services\Berita;

use App\Models\Core\PengaturanSitus;
use App\Support\TautanPublik;
use DOMDocument;
use DOMXPath;
use Throwable;

/**
 * Menghapus jejak nama media/portal dan domain sumber dari hasil tulis ulang AI.
 *
 * Dua lapis: prompt melarang model menulis merek sumber (lihat
 * `BeritaGeneratorService::systemPromptTulisUlang()`), dan kelas ini membuang
 * sisa penyebutan yang tetap lolos. Penyaringan hanya menyentuh teks yang
 * terlihat; `href`/`src` tidak diubah supaya tautan dan gambar asli tetap utuh,
 * sementara elemen yang teksnya menjadi kosong dibuang bersama pembungkusnya.
 */
class PenyaringJejakMedia
{
    /** Sakelar penyaring; nilai '0' mematikan, selain itu aktif. */
    public const KUNCI_AKTIF = 'integrasi_berita_rewrite_hapus_media_aktif';

    /** Daftar istilah tambahan (satu baris per domain atau nama media). */
    public const KUNCI_DAFTAR = 'integrasi_berita_rewrite_hapus_media';

    /** URL/nama milik situs sendiri tidak pernah dibuang walau muncul di naskah. */
    private const TLD = [
        'com', 'net', 'org', 'id', 'co', 'io', 'my', 'sg', 'tv', 'info', 'biz', 'xyz',
        'online', 'site', 'store', 'live', 'app', 'news', 'blog', 'today', 'world',
        'press', 'me', 'cc', 'ws', 'asia', 'edu', 'de', 'nl', 'uk', 'au', 'in', 'jp',
        'kr', 'th', 'vn', 'ph', 'to', 'ly', 'gg', 'fb', 'gob', 'go',
    ];

    /** Label tingkat dua ccTLD Indonesia/Asia yang membuat basis 3 label. */
    private const TLD_MAJEMUK = ['co', 'com', 'net', 'org', 'go', 'or', 'web', 'sch', 'mil', 'ac', 'in'];

    /** Hostname utuh: boleh dengan protokol, path, dan port. */
    private const POLA_HOST = '~(?<![\w.\-])(?:https?://)?(?:[a-z0-9](?:[\-a-z0-9]*[a-z0-9])?\.)+[a-z]{2,24}(?::\d{2,5})?(?:/[^\s<>"\']*)?(?![\w\-])~i';

    /**
     * Label atribusi yang menggantung setelah nama/domainnya dibuang. Label
     * khas boilerplate (Bahasa Inggris, "dilansir dari") boleh dipotong di mana
     * saja; label pendek yang bisa berupa kata biasa ("sumber", "baca", "foto")
     * hanya dipotong bila memang berdiri di awal klausa atau memakai titik dua.
     */
    private const POLA_LABEL = '~(?:(?:^|(?<=[.!?:;,\)\]\]}"”]))\s*[*_]{0,2}\s*(?:sumber|baca|foto|dok|dokumentasi|handout|ilustrasi)|sumber\s*[:\-–]|sources?\s*[:\-–]|dilansir(?:\s+(?:dari|oleh))?|dikutip(?:\s+(?:dari|oleh))?|ditulis(?:\s+(?:oleh|ulang))?|artikel\s+ini\s+(?:pertama\s+kali\s+)?(?:terbit|dipublikasikan|dimuat|ditulis)(?:\s+(?:di|pada))?|pertama\s+kali\s+terbit(?:\s+(?:di|pada))?|original\s+post|view\s+the\s+post|read\s+(?:the\s+)?original(?:\s+article)?|appeared\s+first\s+(?:on|at|in)?|first\s+published\s+(?:on|at|in)?)(?:\s+(?:juga|dari|ke|oleh|selengkapnya|original|the|post|article|di|pada|at|on|in|for|via))*(?:[\s\-–—:;,\.]+(?:\s+(?:juga|dari|ke|oleh|selengkapnya|original|the|post|article|di|pada|at|on|in|for|via))*)*[\s\-–—:;,\.]*$~iu';

    /**
     * Paragraf yang memang hanya berisi baris kredit: setelah mereknya dibuang
     * masih ada sisa ("Sumber: News."), jadi seluruh baris dihapus. Aturan ini
     * hanya dipakai pada simpul teks yang sudah terbukti mengandung merek.
     */
    private const POLA_BARIS_ATRIBUSI = '~^\s*(?:sumber|sources?|dilansir(?:\s+dari)?|dikutip(?:\s+(?:dari|oleh))?|artikel\s+ini\s+(?:pertama\s+kali\s+)?(?:pertama\s+)?(?:terbit|dipublikasikan|dimuat|published)(?:\s+(?:di|pada|pertama\s+kali))*|baca\s+(?:juga|original|selengkapnya|lengkap(?:nya)?|di|pada)|view\s+the\s+post)\b[^\n]{0,80}$~iu';

    /**
     * @return array{judul: string, isi: string, jumlah: int, istilah: list<string>}
     */
    public function saring(string $judul, string $isi, array $daftar): array
    {
        $hasil = ['judul' => $judul, 'isi' => $isi, 'jumlah' => 0, 'istilah' => []];

        if (! $this->aktif()) {
            return $hasil;
        }

        $aturan = $this->aturan($daftar);

        if ($aturan === null) {
            return $hasil;
        }

        $terpakai = [];
        $teks = $this->hapus($judul, $aturan, $terpakai);
        $jumlahJudul = $this->jumlahDari($terpakai);
        $judulBersih = $jumlahJudul > 0 ? $this->rapikan($teks) : $judul;

        $isiBersih = $this->bersihkanHtml($isi, $aturan, $terpakai);
        $jumlah = $this->jumlahDari($terpakai);

        if ($jumlah === 0) {
            return $hasil;
        }

        return [
            'judul' => $judulBersih,
            'isi' => $isiBersih,
            'jumlah' => $jumlah,
            'istilah' => array_keys($terpakai),
        ];
    }

    public function aktif(): bool
    {
        try {
            return (string) PengaturanSitus::ambil(self::KUNCI_AKTIF, '1') !== '0';
        } catch (Throwable) {
            return true;
        }
    }

    /**
     * Istilah yang ditulis pemilik situs pada pengaturan.
     *
     * @return list<string>
     */
    public function daftarManual(): array
    {
        try {
            $nilai = (string) PengaturanSitus::ambil(self::KUNCI_DAFTAR, '');
        } catch (Throwable) {
            return [];
        }

        return $this->normalisasi(preg_split('/[\r\n,;]+/u', $nilai) ?: []);
    }

    /**
     * Daftar efektif: istilah manual + domain serta nama penerbit yang terdeteksi
     * dari naskah asli dan konteks sumber. Nama satu kata sengaja tidak diambil
     * otomatis agar kata umum ("antara", "surya") tidak ikut terpotong; pemilik
     * situs tetap bisa menambahkannya sendiri.
     *
     * @param  array<int|string, string>  $konteks  nama sumber, penerbit, atau URL
     * @return list<string>
     */
    public function daftar(array $konteks = [], string $naskahAsli = ''): array
    {
        $istilah = $this->daftarManual();

        foreach ($this->normalisasi($konteks) as $nilai) {
            if (preg_match('~^https?://~i', $nilai) === 1 || preg_match('~^[\w\-]+(\.[\w\-]+)+$~i', $nilai) === 1) {
                $basis = $this->basis($nilai);

                if ($basis !== '' && ! $this->diproteksi($basis)) {
                    $istilah[] = $basis;
                }

                continue;
            }

            if (str_contains($nilai, ' ')) {
                $istilah[] = $nilai;
            }
        }

        if (trim($naskahAsli) !== '') {
            $host = [];

            if (preg_match_all(self::POLA_HOST, $naskahAsli, $cocok) > 0) {
                foreach ($cocok[0] as $nilai) {
                    $basis = $this->basis($nilai);

                    // "foto.jpg" dan "Kabupaten.Bandung" ikut terbaca sebagai
                    // kandidat; hanya ekor ber-TLD nyata yang dijadikan istilah.
                    if ($basis !== '' && $this->isDomain($basis) && ! $this->diproteksi($basis)) {
                        $host[] = $basis;
                    }
                }
            }

            $istilah = array_merge($istilah, $this->normalisasi($host));
        }

        // Domain yang sudah tercakup domain induknya tidak perlu ditulis dua kali.
        $unik = [];

        foreach ($this->normalisasi($istilah) as $nilai) {
            foreach ($unik as $sudah) {
                if ($this->isDomain($nilai) && $this->isDomain($sudah)
                    && ($nilai === $sudah || str_ends_with($nilai, '.'.$sudah))) {
                    continue 2;
                }
            }

            $unik[] = $nilai;
        }

        sort($unik);

        return $unik;
    }

    /**
     * @param  array<int|string, string|null>  $nilai
     * @return list<string>
     */
    private function normalisasi(array $nilai): array
    {
        $bersih = [];

        foreach ($nilai as $item) {
            $item = trim(str_replace("\u{00A0}", ' ', strip_tags((string) $item)));
            $item = preg_replace('/\s+/u', ' ', $item) ?? $item;

            if (mb_strlen($item) < 3) {
                continue;
            }

            $bersih[] = $item;
        }

        return array_values(array_unique($bersih));
    }

    /**
     * Bentukkan aturan sekali pakai: domain dibandingkan sebagai hostname,
     * sisanya sebagai frasa berminggu kata.
     *
     * @return array{domain: list<string>, nama: array<string, string>}|null
     */
    private function aturan(array $daftar): ?array
    {
        $domain = [];
        $nama = [];

        foreach ($daftar as $istilah) {
            if ($this->isDomain($istilah)) {
                $domain[] = strtolower($istilah);

                continue;
            }

            $pola = $this->polaFrasa($istilah);

            if ($pola !== null) {
                $nama[$istilah] = $pola;
            }
        }

        if ($domain === [] && $nama === []) {
            return null;
        }

        // Istilah terpanjang dulu: "Antara News" harus habis sebelum "ANTARA"
        // supaya tidak menyisakan label kosong ("Sumber: News.").
        uksort($nama, fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        return ['domain' => array_values(array_unique($domain)), 'nama' => $nama];
    }

    /**
     * Frasa nama media: pemisah spasi/tanda hubung longgar dan harus berdiri
     * sendiri, jadi "Detik Jabar" juga menangkap "detik-jabar" tanpa memotong
     * kata biasa di tengah kalimat.
     */
    private function polaFrasa(string $istilah): ?string
    {
        $bagian = [];

        foreach (preg_split('/\s+/u', trim($istilah)) ?: [] as $k) {
            $k = trim($k);

            if ($k !== '') {
                $bagian[] = preg_quote($k, '~');
            }
        }

        if ($bagian === []) {
            return null;
        }

        return '~(?<![\p{L}\p{N}@])'.implode('[\s\-_.]+', $bagian).'(?![\p{L}\p{N}])~ui';
    }

    private function isDomain(string $nilai): bool
    {
        $host = $this->hostMurni($nilai);

        if ($host === '' || substr_count($host, '.') < 1 || str_contains($host, ' ')) {
            return false;
        }

        $akhir = strtolower(substr($host, strrpos($host, '.') + 1));

        return in_array($akhir, self::TLD, true) && preg_match('/^[\w\-\.]+$/u', $host) === 1;
    }

    /** Host dari URL atau string host tanpa protokol/path/port. */
    private function hostMurni(string $nilai): string
    {
        $nilai = trim($nilai);
        $nilai = preg_replace('~^[a-z][a-z0-9+.\-]*://~i', '', $nilai) ?? $nilai;
        $nilai = preg_replace('~[/?#].*$~', '', $nilai) ?? $nilai;
        $nilai = preg_replace('~:\d{2,5}$~', '', $nilai) ?? $nilai;

        return strtolower(trim($nilai, " \t\n\r\0\x0B.@"));
    }

    /** Basis domain: `news.detik.com` -> `detik.com`, `cdn.detik.net.id` -> `detik.net.id`. */
    private function basis(string $nilai): string
    {
        $host = $this->hostMurni($nilai);
        $label = explode('.', $host);

        if (count($label) < 2) {
            return $host;
        }

        if (count($label) >= 3 && in_array($label[count($label) - 2], self::TLD_MAJEMUK, true)) {
            return implode('.', array_slice($label, -3));
        }

        return implode('.', array_slice($label, -2));
    }

    /** Domain situs sendiri tidak pernah disaring. */
    private function diproteksi(string $host): bool
    {
        foreach ($this->hostMilikSitus() as $milik) {
            if ($milik !== '' && ($host === $milik || str_ends_with($host, '.'.$milik) || str_ends_with($milik, '.'.$host))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function hostMilikSitus(): array
    {
        $hosts = [];

        foreach ([TautanPublik::basis(), (string) config('app.url'), (string) config('app.public_url')] as $basis) {
            $host = $this->hostMurni($basis);

            if ($host !== '' && $host !== 'localhost') {
                $hosts[] = $host;
            }
        }

        return array_values(array_unique($hosts));
    }

    /**
     * Buang istilah dari sepotong teks.
     *
     * @param  array{domain: list<string>, nama: array<string, string>}  $aturan
     * @param  array<string, int>  $terpakai
     */
    private function hapus(string $teks, array $aturan, array &$terpakai): string
    {
        $teks = $this->buangDomain($teks, $aturan['domain'], $terpakai);

        foreach ($aturan['nama'] as $istilah => $pola) {
            $teks = preg_replace_callback($pola, function () use ($istilah, &$terpakai): string {
                $terpakai[$istilah] = (int) ($terpakai[$istilah] ?? 0) + 1;

                return ' ';
            }, $teks) ?? $teks;
        }

        return $teks;
    }

    /**
     * @param  list<string>  $domain
     * @param  array<string, int>  $terpakai
     */
    private function buangDomain(string $teks, array $domain, array &$terpakai): string
    {
        if ($domain === []) {
            return $teks;
        }

        return preg_replace_callback(self::POLA_HOST, function (array $cocok) use ($domain, &$terpakai): string {
            $host = $this->hostMurni($cocok[0]);
            $label = explode('.', $host);
            // Bandingkan setiap ekor hostname: `detik.com` menangkap
            // `news.detik.com` dan `https://detik.com/berita/x`.
            for ($i = 0; $i < count($label) - 1; $i++) {
                $ekor = implode('.', array_slice($label, $i));

                if (in_array($ekor, $domain, true)) {
                    $terpakai[$ekor] = (int) ($terpakai[$ekor] ?? 0) + 1;

                    return ' ';
                }
            }

            return $cocok[0];
        }, $teks) ?? $teks;
    }

    /**
     * Terapkan pada teks yang terlihat saja (simpul teks DOM), lalu buang elemen
     * yang menjadi kosong.
     *
     * @param  array{domain: list<string>, nama: array<string, string>}  $aturan
     * @param  array<string, int>  $terpakai
     */
    private function bersihkanHtml(string $html, array $aturan, array &$terpakai): string
    {
        $html = trim($html);

        if ($html === '') {
            return $html;
        }

        $dokumen = new DOMDocument('1.0', 'UTF-8');
        $statusInternal = libxml_use_internal_errors(true);
        $dimuat = $dokumen->loadHTML(
            '<?xml encoding="UTF-8"><html><body><div id="saring-jejak-root">'.$html.'</div></body></html>',
            LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($statusInternal);

        if (! $dimuat) {
            return $html;
        }

        $xpath = new DOMXPath($dokumen);
        $simpul = $xpath->query('//*[@id="saring-jejak-root"]//text()');

        if ($simpul === false) {
            return $html;
        }

        foreach ($simpul as $node) {
            $asal = (string) $node->nodeValue;
            $ubah = $this->hapus($asal, $aturan, $terpakai);

            if ($ubah !== $asal) {
                $node->nodeValue = $this->rapikan($ubah, true);
            }
        }

        $this->buangKosong($xpath, '//*[@id="saring-jejak-root"]');

        $root = $xpath->query('//*[@id="saring-jejak-root"]')->item(0);

        if ($root === null) {
            return '';
        }

        $keluaran = '';

        foreach ($root->childNodes as $anak) {
            $keluaran .= $dokumen->saveHTML($anak);
        }

        return trim($keluaran);
    }

    /**
     * Elemen yang isi terbacanya menjadi kosong (label "Sumber:" yang tinggal
     * sendiri, tautan tanpa teks) ikut dibuang. Elemen yang masih memegang
     * gambar/tautan/token tidak tersentuh.
     */
    private function buangKosong(DOMXPath $xpath, string $awal): void
    {
        $bersyarat = ['a', 'figcaption', 'span', 'em', 'strong', 'li', 'p', 'h2', 'h3', 'h4', 'div'];

        foreach ($bersyarat as $tag) {
            $daftar = $xpath->query($awal.'//'.$tag);

            if ($daftar === false) {
                continue;
            }

            foreach (iterator_to_array($daftar) as $node) {
                if (! $node instanceof \DOMElement || $node->parentNode === null) {
                    continue;
                }

                if (trim($node->textContent) !== '' || $node->getElementsByTagName('img')->length > 0) {
                    continue;
                }

                // Token elemen asli ([[KORMIAI_...]]) selalu berupa teks, jadi
                // node yang masih memegang anak non-teks tetap dipertahankan.
                if ($node->getElementsByTagName('table')->length > 0 || $node->getElementsByTagName('iframe')->length > 0) {
                    continue;
                }

                $node->parentNode->removeChild($node);
            }
        }

        foreach (['ul', 'ol'] as $tag) {
            $daftar = $xpath->query($awal.'//'.$tag);

            if ($daftar === false) {
                continue;
            }

            foreach (iterator_to_array($daftar) as $node) {
                if ($node instanceof \DOMElement && trim($node->textContent) === '' && $node->getElementsByTagName('li')->length === 0) {
                    $node->parentNode?->removeChild($node);
                }
            }
        }
    }

    /** Rapikan spasi dan sisa tanda baca setelah istilah dibuang. */
    private function rapikan(string $teks, bool $barisAtribusi = false): string
    {
        if ($barisAtribusi && preg_match(self::POLA_BARIS_ATRIBUSI, $teks)) {
            return '';
        }

        $teks = preg_replace('/[ \t\p{Zs}]{2,}/u', ' ', $teks) ?? $teks;
        $teks = preg_replace('/\s+([,.;:!?\)\]])/u', '$1', $teks) ?? $teks;
        $teks = preg_replace('/\([\s]*\)|\[\s*\]|\{\s*\}/u', '', $teks) ?? $teks;
        // Dua lintasan: "View the post at … appeared first on …" kehilangan
        // ekornya lebih dulu, baru label depannya ikut menggantung.
        for ($lintasan = 0; $lintasan < 2; $lintasan++) {
            $sebelumLabel = $teks;
            $teks = preg_replace(self::POLA_LABEL, '', $teks) ?? $teks;

            if ($teks === $sebelumLabel) {
                break;
            }
        }
        // Kredit "Foto: <media>/Rizya" kehilangan nama medianya: sisakan
        // kredit fotografernya, jangan tanda hubung miring menggantung.
        $teks = preg_replace('~(?<=[:\(\[])\s*/+\s*~u', ' ', $teks) ?? $teks;
        $teks = preg_replace('/\s+([,.;:!?\)\]])/u', '$1', $teks) ?? $teks;
        $teks = preg_replace('/^[\s\-–—:;,]+|[\s\-–—:;,]{2,}$/u', '', $teks) ?? $teks;
        $teks = preg_replace('/[ \t]{2,}/u', ' ', $teks) ?? $teks;

        return trim($teks);
    }

    /**
     * @param  array<string, int>  $terpakai
     */
    private function jumlahDari(array $terpakai): int
    {
        return array_sum($terpakai);
    }
}
