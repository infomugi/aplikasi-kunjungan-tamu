<?php

namespace App\Services\Berita;

use App\Models\Content\Berita;
use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * Operasi konten berita yang dipakai bersama oleh jalur impor XLSX/CSV dan
 * jalur sinkronisasi API/RSS.
 *
 * Instance bersifat stateful (cache slug) — buat instance baru untuk setiap
 * sesi impor/sinkron agar perilaku identik dengan implementasi lama.
 */
class KontenBeritaService
{
    /** Tag HTML yang diizinkan tampil di portal. */
    private const TAG_DIIZINKAN = [
        'p', 'br', 'a', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li',
        'blockquote', 'h2', 'h3', 'h4', 'span', 'div', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tr', 'td', 'th',
    ];

    /** @var array<string,bool> Cache slug yang sudah dipakai di database. */
    private array $slugDatabase = [];

    /** Apakah seluruh slug database sudah dimuat ke cache. */
    private bool $slugDatabaseDimuat = false;

    /** @var array<string,bool> */
    private array $slugTerpakai = [];

    /**
     * Normalisasi spasi dan entitas HTML menjadi teks satu baris.
     */
    public function normalisasiTeks(string $teks): string
    {
        $teks = html_entity_decode($teks, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $teks = str_replace(["\xC2\xA0", "\u{00A0}"], ' ', $teks);
        $teks = preg_replace('/\s+/u', ' ', $teks) ?? $teks;

        return trim($teks);
    }

    /**
     * Sanitasi HTML dari situs eksternal sebelum disimpan dan dirender mentah.
     *
     * @param  bool  $izinkanGambar  Pertahankan <img> pada badan berita (dipakai
     *                               jalur sinkron API; impor XLSX/CSV tetap tanpa gambar).
     */
    public function sanitasiKonten(string $isi, bool $izinkanGambar = false): string
    {
        $isi = trim(str_replace(["\xC2\xA0", "\u{00A0}"], ' ', $isi));
        if ($isi === '') {
            return '';
        }

        if (! preg_match('//u', $isi)) {
            $isi = mb_scrub($isi, 'UTF-8');
        }

        $punyaTag = (bool) preg_match('/<[a-zA-Z][^>]*>/', $isi);

        if (! $punyaTag) {
            return nl2br(e($isi), false);
        }

        // Konten monitoring memakai penanda Markdown **tebal** yang campur dengan HTML.
        $isi = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $isi) ?? $isi;

        // Buang elemen berbahaya beserta isinya.
        $isi = preg_replace(
            '~<(script|style|iframe|object|embed|form|textarea|button|noscript|svg|math)\b[^>]*>.*?</\1\s*>~is',
            ' ',
            $isi
        ) ?? $isi;

        // Buang sisa tag berbahaya yang tidak berpasangan / void.
        $isi = preg_replace(
            '~<(script|style|iframe|object|embed|form|input|textarea|button|noscript|svg|math)\b[^>]*/?>~i',
            ' ',
            $isi
        ) ?? $isi;

        $punyaBlok = (bool) preg_match('~<(p|div|ul|ol|li|blockquote|h[1-6]|table|figure|br)\b~i', $isi);
        if (! $punyaBlok) {
            // Teks berita memakai pemisah baris ganda, bukan tag <p>.
            $isi = nl2br($isi, false);
        }

        $dokumen = new DOMDocument('1.0', 'UTF-8');
        $statusInternal = libxml_use_internal_errors(true);

        $dimuat = $dokumen->loadHTML(
            '<?xml encoding="UTF-8"><html><body><div id="impor-berita-root">'.$isi.'</div></body></html>',
            LIBXML_NONET
        );

        $errorXml = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($statusInternal);

        if (! $dimuat || $errorXml !== []) {
            $teks = $this->normalisasiTeks(strip_tags($isi));

            return $teks === '' ? '' : nl2br(e($teks), false);
        }

        $xpath = new DOMXPath($dokumen);
        $root = $xpath->query('//*[@id="impor-berita-root"]')->item(0);

        if (! $root instanceof DOMElement) {
            $teks = $this->normalisasiTeks(strip_tags($isi));

            return $teks === '' ? '' : nl2br(e($teks), false);
        }

        $this->bersihkanNode($root, $izinkanGambar);

        $keluaran = '';
        foreach ($root->childNodes as $anak) {
            $keluaran .= $dokumen->saveHTML($anak);
        }

        $keluaran = trim($keluaran);

        if (trim(strip_tags($keluaran)) === '' && ! preg_match('~<(br|figure|table)\b~i', $keluaran)) {
            return '';
        }

        return $keluaran;
    }

    private function bersihkanNode(DOMNode $node, bool $izinkanGambar = false): void
    {
        $anak = $node->firstChild;

        while ($anak !== null) {
            $berikut = $anak->nextSibling;

            if ($anak instanceof DOMComment) {
                $node->removeChild($anak);
                $anak = $berikut;

                continue;
            }

            if (! $anak instanceof DOMElement) {
                $anak = $berikut;

                continue;
            }

            $tag = strtolower($anak->tagName);
            $diizinkan = in_array($tag, self::TAG_DIIZINKAN, true) || ($izinkanGambar && $tag === 'img');

            if (! $diizinkan) {
                $this->bersihkanNode($anak, $izinkanGambar);
                while ($anak->firstChild !== null) {
                    $node->insertBefore($anak->firstChild, $anak);
                }
                $node->removeChild($anak);
                $anak = $berikut;

                continue;
            }

            if ($tag === 'img') {
                $src = trim($anak->getAttribute('src'));
                if ($src === '' || ! preg_match('~^https?://~i', $src)) {
                    $node->removeChild($anak);
                    $anak = $berikut;

                    continue;
                }

                $alt = trim($anak->getAttribute('alt'));
                foreach (iterator_to_array($anak->attributes) as $atribut) {
                    $anak->removeAttributeNode($atribut);
                }
                $anak->setAttribute('src', $src);
                if ($alt !== '') {
                    $anak->setAttribute('alt', mb_substr($alt, 0, 255));
                }

                $anak = $berikut;

                continue;
            }

            // Hapus seluruh atribut kecuali a[href,target,rel].
            foreach (iterator_to_array($anak->attributes) as $atribut) {
                $nama = strtolower($atribut->name);
                if ($tag === 'a' && in_array($nama, ['href', 'target', 'rel'], true)) {
                    continue;
                }
                $anak->removeAttributeNode($atribut);
            }

            if ($tag === 'a') {
                $href = trim($anak->getAttribute('href'));

                if ($href === '' || ! preg_match('~^(https?:|mailto:)~i', $href)) {
                    $anak->removeAttribute('href');
                    $anak->removeAttribute('target');
                    $anak->removeAttribute('rel');
                } else {
                    $anak->setAttribute('href', $href);
                    $anak->setAttribute('target', '_blank');
                    $anak->setAttribute('rel', 'noopener noreferrer nofollow');
                }
            }

            $this->bersihkanNode($anak, $izinkanGambar);
            $anak = $berikut;
        }
    }

    /**
     * Bersihkan HTML hasil scraping situs berita: navigasi di awal, span
     * tanggal, markdown sisa, dan ekor boilerplate. Teks yang tersisa dibagi
     * menjadi paragraf; tautan dan gambar pada badan berita dipertahankan.
     *
     * @return array{html:string,jumlah_dibuang:int}
     */
    public function bersihkanBoilerplate(string $html): array
    {
        $html = trim($html);

        if ($html === '') {
            return ['html' => '', 'jumlah_dibuang' => 0];
        }

        $dibuang = 0;

        // Markdown sisa dari proses scraping.
        $html = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html) ?? $html;
        $html = preg_replace('/(?<![\w>])_(?!_)([^<>\n_]{1,300}?)_(?![\w<])/u', '<em>$1</em>', $html) ?? $html;
        $html = preg_replace('/<!--.*?-->/s', ' ', $html) ?? $html;
        $html = preg_replace('/(?<=\s)[_\-](?=\s)/u', ' ', $html) ?? $html;

        // Judul Markdown "### Terbaru Lainnya" dari agen berita/scraper: diubah
        // menjadi heading agar tanda '#' tidak pernah tampil mentah di editor.
        // Tautan, gambar, dan tabel di dalam baris tidak tersentuh (hanya baris
        // yang seluruhnya teks heading).
        $html = preg_replace('/^[ \t]*#{1,6}[ \t]*([^\n<>]{1,200})[ \t]*$/mu', '<h3>$1</h3>', $html) ?? $html;
        // F-8 (§26.2a): dekorasi Markdown "### Label ###" yang berada di dalam
        // elemen sebaris (biasanya <a>/<p> navigasi) tidak ikut aturan heading di
        // atas karena barisnya memuat tanda '<'. Kedua '#' dilepas lebih dulu —
        // sebelum aturan '#' berdiri sendiri — supaya labelnya telanjang dan blok
        // pembungkusnya bisa dibuang oleh loop elemen di bawah. Batas di kedua sisi
        // menjaga tagar biasa ("#AI #Teknologi") dan URL tidak ikut berubah.
        $html = preg_replace('/(?<=^|[\s>])#{1,6}[ \t]*([^\n<>#]{1,120}?)[ \t]*#{1,6}(?=[\s<]|$)/mu', '$1', $html) ?? $html;
        // Penanda '#' yang berdiri sendiri (di depan <br> atau akhir baris) tidak
        // ikut aturan di atas; URL ber-fragment tidak tersentuh karena ada teks.
        $html = preg_replace('/#{1,6}(?=[ \t]*(?:<br\s*\/?>|<\/p>|\r|\n|$))/u', ' ', $html) ?? $html;
        // Widget ringkasan AI dari penerbit ("Ringkas berita ini dalam ...").
        $html = preg_replace('/\bRingkas\s+berita\s+ini\b[^<\n]{0,160}/iu', ' ', $html) ?? $html;

        // Penanda "muat lebih banyak" tanpa elemen blok di sekitarnya.
        $html = preg_replace('/<p>\s*(?:&nbsp;|\s)*<em>\s*(?:Memuat|Muat)\b[^<]{0,60}<\/em>\s*<\/p>/iu', ' ', $html) ?? $html;

        // Potong ekor boilerplate. Marker hanya berlaku setelah 40% konten
        // agar "Sumber:" pada keterangan gambar di awal tidak ikut memotong.
        // Pada item pendek ambigan 40% nyaris tidak pernah tercapai (lantai 80
        // karakter), jadi 200 karakter terakhir selalu dianggap ekor.
        $panjang = mb_strlen($html);
        $ambang = (int) max(80, floor($panjang * 0.4));
        $ekor = max(0, $panjang - 200);
        $posisiPotong = null;

        foreach ($this->polaEkorBoilerplate() as $pola) {
            if (preg_match($pola, $html, $cocok, PREG_OFFSET_CAPTURE) !== 1) {
                continue;
            }

            $posisiKarakter = mb_strlen(substr($html, 0, $cocok[0][1]));

            if (($posisiKarakter >= $ambang || ($posisiKarakter >= $ekor && $posisiKarakter >= 40))
                && ($posisiPotong === null || $posisiKarakter < $posisiPotong)) {
                $posisiPotong = $posisiKarakter;
            }
        }

        if ($posisiPotong !== null) {
            $html = mb_substr($html, 0, $posisiPotong);
            // F-8 (§26.2a): titik potong dapat meninggalkan dekorasi "###" yang
            // menggantung di dalam <a> — labelnya sudah ikut terpotong. Run '#'
            // yang tidak lagi mengapit kata/URL dibuang supaya tidak tampil mentah.
            $html = preg_replace('/(?<![\w"\'=\/])#{1,6}(?![\w\/])/', ' ', $html) ?? $html;
            $dibuang++;
        }

        $dokumen = new DOMDocument('1.0', 'UTF-8');
        $statusInternal = libxml_use_internal_errors(true);
        $dimuat = $dokumen->loadHTML(
            '<?xml encoding="UTF-8"><html><body><div id="pembersih-berita-root">'.$html.'</div></body></html>',
            LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($statusInternal);

        if (! $dimuat) {
            return ['html' => $html, 'jumlah_dibuang' => $dibuang];
        }

        $xpath = new DOMXPath($dokumen);
        $root = $xpath->query('//*[@id="pembersih-berita-root"]')->item(0);

        if (! $root instanceof DOMElement) {
            return ['html' => $html, 'jumlah_dibuang' => $dibuang];
        }

        // Buang span/paragraf yang hanya berisi tanggal atau kosong.
        foreach (['span', 'p', 'div'] as $tag) {
            foreach (iterator_to_array($xpath->query('.//'.$tag, $root)) as $simpul) {
                if (! $simpul instanceof DOMElement) {
                    continue;
                }

                $teks = $this->normalisasiTeks($simpul->textContent);

                $hanyaTanggal = $teks === '' || $this->hanyaTanggal($teks) || $this->hanyaSimbol($teks);

                // Untuk span, teks pendek non-tanggal hasil navigasi juga dibuang.
                $navigasiPendek = $tag === 'span'
                    && ! $hanyaTanggal
                    && mb_strlen($teks) < 32
                    && ! preg_match('~[.!?]~u', $teks)
                    && $simpul->getElementsByTagName('a')->length === 0;

                if ($hanyaTanggal || $navigasiPendek) {
                    $simpul->parentNode?->removeChild($simpul);
                    $dibuang++;
                }
            }
        }

        // Buang elemen yang isinya murni label boilerplate. Urutan dokumen
        // (induk sebelum anak) membuat blok terluar dibuang lebih dulu, jadi
        // "<p><a><br>### Berita Terbaru Lainnya ###</a></p>" hilang seluruhnya
        // dan tidak meninggalkan paragraf kosong (F-8, §26.2a).
        $xpathLabel = $xpath->query('.//a|.//p|.//span|.//div|.//li|.//ul|.//nav|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6', $root);
        foreach (iterator_to_array($xpathLabel) as $simpul) {
            if (! $simpul instanceof DOMElement || ! $root->contains($simpul)) {
                continue;
            }

            if ($this->hanyaBoilerplate($this->normalisasiTeks($simpul->textContent))) {
                $simpul->parentNode?->removeChild($simpul);
                $dibuang++;
            }
        }

        // Buang blok navigasi di awal sampai paragraf pertama yang bermakna.
        $anak = $root->firstChild;
        while ($anak !== null) {
            $berikut = $anak->nextSibling;
            $teks = $this->normalisasiTeks((string) $anak->textContent);
            $bermakna = false;

            if ($anak instanceof DOMElement) {
                $tag = strtolower($anak->tagName);
                $bermakna = in_array($tag, ['p', 'div', 'ul', 'ol', 'li', 'blockquote', 'table', 'figure', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)
                    || $tag === 'img'
                    || ($tag !== 'a' && mb_strlen($teks) >= 40);
            } elseif ($anak->nodeType === XML_TEXT_NODE) {
                $bermakna = mb_strlen($teks) >= 40 && str_contains($teks, ' ');
            }

            if (! $bermakna) {
                $root->removeChild($anak);
                $dibuang++;
                $anak = $berikut;

                continue;
            }

            if ($anak->nodeType === XML_TEXT_NODE) {
                $bersih = $this->bersihkanAwalTeks((string) $anak->nodeValue);

                if ($this->normalisasiTeks($bersih) === '') {
                    $root->removeChild($anak);
                    $dibuang++;
                    $anak = $berikut;

                    continue;
                }

                $anak->nodeValue = $bersih;
            }

            break;
        }

        $keluaran = '';
        $buffer = '';

        $flush = function () use (&$keluaran, &$buffer): void {
            $isi = trim($buffer);
            $buffer = '';

            if ($isi === '') {
                return;
            }

            $teks = trim(strip_tags($isi));
            if (($teks === '' || $this->hanyaSimbol($teks)) && preg_match('~<img~i', $isi) !== 1) {
                return;
            }

            $keluaran .= '<p>'.$isi.'</p>';
        };

        foreach (iterator_to_array($root->childNodes) as $anak) {
            if ($anak instanceof DOMElement) {
                $tag = strtolower($anak->tagName);

                if ($tag === 'img') {
                    $buffer .= $dokumen->saveHTML($anak);

                    continue;
                }

                if (in_array($tag, ['p', 'div', 'ul', 'ol', 'li', 'blockquote', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'table', 'thead', 'tbody', 'tr', 'td', 'th', 'figure', 'figcaption'], true)) {
                    $flush();
                    $keluaran .= $dokumen->saveHTML($anak);

                    continue;
                }

                if ($tag === 'span') {
                    $isi = '';
                    foreach (iterator_to_array($anak->childNodes) as $cucu) {
                        $isi .= $dokumen->saveHTML($cucu);
                    }

                    $isi = trim($isi);
                    if ($isi !== '' && (trim(strip_tags($isi)) !== '' || preg_match('~<img~i', $isi) === 1)) {
                        $flush();
                        $keluaran .= '<p>'.$isi.'</p>';
                    }

                    continue;
                }

                $buffer .= $dokumen->saveHTML($anak);

                continue;
            }

            $buffer .= $dokumen->saveHTML($anak);
        }

        $flush();

        return ['html' => trim($keluaran), 'jumlah_dibuang' => $dibuang];
    }

    /**
     * @return array<int,string>
     */
    private function polaEkorBoilerplate(): array
    {
        return [
            '/\bTerkait\s+Terpopuler\b/iu',
            '/\bTerkini\s+Terpopuler\b/iu',
            '/\bTopik\s+Terkait\b/iu',
            '/\bBerita\s+Terkini\b/iu',
            '/\bTerbaru\s+Lainnya\b/iu',
            '/\bBerita\s+Terbaru\s+Lainnya\b/iu',
            // "Memuat berita....."/"Muat lebih banyak ..." hanya dianggap ekor bila
            // diikuti titik-titik, agar frasa "memuat berita acara" tidak terpotong.
            '/\b(?:Memuat|Muat)\s+(?:berita\s+|artikel\s+)?(?:terbaru|lebih\s+banyak)?\s*[.…]{3,}/iu',
            '/\bRingkas\s+berita\s+ini\b/iu',
            '/COPYRIGHT\s*©/iu',
            '/\bPewarta\s*:/iu',
            '/\bSumber\s*:/iu',
            '/\bEditor\s*:/iu',
        ];
    }

    private function polaTanggal(): string
    {
        $bulan = 'Jan(?:uari)?|Feb(?:ruari)?|Mar(?:et)?|Apr(?:il)?|Mei|Jun(?:i)?|Jul(?:i)?|Agu(?:stus)?|Ags|Sep(?:tember)?|Okt(?:ober)?|Nov(?:ember)?|Des(?:ember)?';

        return '~(?:(?:Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu),?\s+)?\d{1,2}\s+(?:'.$bulan.')\s+\d{4}(?:[,\s]+\d{1,2}:\d{2}(?::\d{2})?\s*(?:WIB|WITA|WIT)?)?~iu';
    }

    private function hanyaTanggal(string $teks): bool
    {
        $sisa = preg_replace($this->polaTanggal(), ' ', $teks) ?? $teks;
        $sisa = preg_replace('~[\s\-_/|,.;:]+~u', '', $sisa) ?? $sisa;

        return $sisa === '';
    }

    private function hanyaSimbol(string $teks): bool
    {
        return $teks !== '' && preg_replace('~[\s\-_–—|•·]+~u', '', $teks) === '';
    }

    private function hanyaBoilerplate(string $teks): bool
    {
        if ($teks === '') {
            return false;
        }

        // F-8 (§26.2a): label navigasi sering dibungkus dekorasi — "### Terbaru
        // Lainnya ###", "» Terpopuler", "- Berita Terkini", "| Topik Terkait".
        // Dekorasi di tepi dilepas lebih dulu supaya blok yang berada di dalam
        // <a> (dan tidak ikut aturan heading Markdown) tetap dikenali.
        $polos = preg_replace('~^[\s#*\-–—•·»‹›<>|:;/\\\\.,:_]+|[\s#*\-–—•·»‹›<>|:;/\\\\.,:_]+$~u', '', $teks) ?? $teks;
        $polos = trim($polos);

        if ($polos === '') {
            return false;
        }

        return preg_match(
            '/^(?:Terkait(?:\s+Terpopuler)?|Terpopuler|Terkini\s+Terpopuler|Topik\s+Terkait|Berita\s+Terkini|(?:Berita\s+)?Terbaru\s+Lainnya|(?:Berita|Artikel|Konten)\s+Lainnya|Lainnya|(?:Memuat|Muat)\s+(?:berita|artikel)[^<]{0,40}|Muat\s+lebih\s+banyak|COPYRIGHT(?:\s*©.*)?|Sumber\s*:.*|Pewarta\s*:.*|Editor\s*:.*)$/iu',
            $polos
        ) === 1;
    }

    private function bersihkanAwalTeks(string $teks): string
    {
        $teks = preg_replace($this->polaTanggal(), ' ', $teks) ?? $teks;
        $teks = preg_replace('~^[\s\-_/|]+~u', '', $teks) ?? $teks;

        return trim($teks);
    }

    /**
     * Indeks URL/sumber_id yang sudah ada (termasuk soft-deleted).
     *
     * @return array{0:array<string,bool>,1:array<string,bool>}
     */
    public function indeksDuplikatDatabase(): array
    {
        $url = [];
        $sumberId = [];

        Berita::withTrashed()
            ->select(['url_sumber', 'sumber_id'])
            ->orderBy('id')
            ->chunk(1000, function ($rows) use (&$url, &$sumberId) {
                foreach ($rows as $row) {
                    $kunciUrl = $this->kunciDuplikat($row->url_sumber);
                    if ($kunciUrl !== null) {
                        $url[$kunciUrl] = true;
                    }
                    $kunciSumber = $this->kunciDuplikat($row->sumber_id);
                    if ($kunciSumber !== null) {
                        $sumberId[$kunciSumber] = true;
                    }
                }
            });

        return [$url, $sumberId];
    }

    private function kunciDuplikat(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $teks = $this->normalisasiTeks((string) $nilai);

        return $teks === '' ? null : $teks;
    }

    /**
     * Buat slug unik dari judul, mempertimbangkan slug yang sudah dipakai
     * sesi ini maupun yang ada di database (termasuk soft-deleted).
     */
    public function buatSlugUnik(string $judul): string
    {
        $dasar = Str::slug($judul);
        $dasar = rtrim(mb_substr($dasar, 0, 200), '-');

        if ($dasar === '') {
            $dasar = 'berita-import-'.Str::lower(Str::random(8));
        }

        $kandidat = $dasar;
        $urut = 2;

        while (isset($this->slugTerpakai[$kandidat]) || $this->slugSudahAdaDiDatabase($kandidat)) {
            $kandidat = $dasar.'-'.$urut;
            $urut++;
        }

        $this->slugTerpakai[$kandidat] = true;

        return $kandidat;
    }

    private function slugSudahAdaDiDatabase(string $slug): bool
    {
        if (! $this->slugDatabaseDimuat) {
            $this->muatSlugDatabase();
        }

        return isset($this->slugDatabase[$slug]);
    }

    /**
     * Muat semua slug sekali jalan agar pembuatan slug unik tidak
     * menembak satu query per baris (lambat pada database remote).
     */
    private function muatSlugDatabase(): void
    {
        Berita::withTrashed()
            ->select('slug')
            ->orderBy('id')
            ->chunk(1000, function ($rows) {
                foreach ($rows as $row) {
                    $this->slugDatabase[(string) $row->slug] = true;
                }
            });

        $this->slugDatabaseDimuat = true;
    }

    /**
     * @param  array{kategori_id:string,status_publikasi:string,penulis_id:string}  $opsi
     * @return array<string,mixed>
     */
    public function susunRecord(array $normal, array $opsi, string $slug): array
    {
        $sekarang = now()->format('Y-m-d H:i:s');

        return [
            'id' => (string) Str::uuid(),
            'kategori_id' => $opsi['kategori_id'],
            'penulis_id' => $opsi['penulis_id'],
            'judul' => $normal['judul'],
            'slug' => $slug,
            'ringkasan' => $normal['ringkasan'],
            'isi_konten' => $normal['isi_konten'],
            'gambar_utama' => '',
            'keterangan_gambar' => null,
            'jumlah_dilihat' => 0,
            'status_unggulan' => false,
            'status_publikasi' => $opsi['status_publikasi'],
            'tanggal_publikasi' => $normal['tanggal_utc'],
            'wilayah' => null,
            'status_headline' => false,
            'status_pilihan_editor' => false,
            'kutipan' => null,
            'tag' => $normal['tag'] === [] ? null : json_encode($normal['tag'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'sumber_media' => $normal['sumber_media'],
            'url_sumber' => $normal['url_sumber'],
            'sentimen' => $normal['sentimen'],
            'skor_sentimen' => $normal['skor_sentimen'],
            'sumber_id' => $normal['sumber_id'],
            'dibuat_pada' => $sekarang,
            'diperbarui_pada' => $sekarang,
        ];
    }
}
