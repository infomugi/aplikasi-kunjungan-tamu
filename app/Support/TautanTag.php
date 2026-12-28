<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Tautan otomatis tag ke halaman topik di badan artikel.
 *
 * Kalau kata/frasa di naskah sama dengan salah satu tag artikel, kemunculan
 * pertamanya dibungkus <a href="/berita/tag/{slug}"> — persis URL chip "Topik:"
 * di bawah artikel, jadi tautannya selalu kanonik dan selalu ada isinya
 * (artikel ini sendiri sudah terdaftar di tag tersebut).
 *
 * Kenapa tokenizer regex, bukan DOMDocument seperti IklanSisip:
 * transformasi ini jalan di SEMUA artikel bertag, termasuk yang tidak disisipi
 * iklan. Round-trip DOMDocument akan menormalisasi markup (void element,
 * kutip atribut, entity) dan mengubah byte naskah yang tidak kita tautkan.
 * Dengan tokenizer, hanya teks yang benar-benar jadi tautan yang berubah.
 *
 * Aturan:
 * - 1 tautan per tag (kemunculan pertama dalam urutan dokumen), maks MAKS_TAUTAN.
 * - Frasa lebih panjang menang di posisi yang sama ("Kabupaten Bandung" sebelum "Bandung").
 * - Hanya cocok sebagai kata utuh (lookaround Unicode, bukan \b yang ASCII-only).
 * - Kemunculan yang langsung disambung kata berhuruf kapital dilewati tanpa
 *   menghabiskan kuota: "Bandung" di dalam "Bandung Barat" bukan entitas itu.
 * - Dilewati di dalam elemen terlarang: <a>, heading, <code>/<pre>, <figure>/
 *   <figcaption>, <script>/<style>, form & media.
 * - Fail-open: markup tidak seimbang, regex gagal, atau ada error -> HTML asli
 *   dikembalikan utuh tanpa tautan.
 */
class TautanTag
{
    /** Batas atas tautan otomatis per artikel supaya naskah tidak jadi rambak. */
    public const MAKS_TAUTAN = 8;

    /** Tag terlalu pendek/terlalu panjang tidak ditautkan. */
    public const PANJANG_MIN = 3;

    public const PANJANG_MAKS = 60;

    /** Elemen yang teksnya tidak boleh diubah jadi tautan. */
    protected const LARANGAN = [
        'a', 'abbr', 'button', 'code', 'figcaption', 'figure', 'h1', 'h2', 'h3',
        'h4', 'h5', 'h6', 'iframe', 'input', 'kbd', 'link', 'noscript', 'pre',
        'script', 'select', 'style', 'svg', 'template', 'textarea', 'var',
        'video', 'audio', 'source', 'picture',
    ];

    /** Elemen void: tidak membuka hierarki, tidak boleh masuk stack. */
    protected const VOID = [
        'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input',
        'link', 'meta', 'param', 'source', 'track', 'wbr',
    ];

    /**
     * @param  array<int, string|null>  $tags  tag milik artikel (Berita::tag_list)
     */
    public static function tautkan(?string $html, array $tags, int $maks = self::MAKS_TAUTAN): string
    {
        $asal = (string) $html;

        if (trim($asal) === '' || $maks < 1) {
            return $asal;
        }

        $peta = self::peta($tags);
        if ($peta === []) {
            return $asal;
        }

        try {
            $pola = self::pola(array_keys($peta));
            if ($pola === null) {
                return $asal;
            }

            // Satu capture group => indeks ganjil = tag, indeks genap = teks.
            $token = preg_split('/(<[^>]*>)/u', $asal, -1, PREG_SPLIT_DELIM_CAPTURE);
            if (!is_array($token)) {
                return $asal;
            }

            $laras = [];
            $sudah = [];
            $jumlah = 0;
            $hasil = '';

            foreach ($token as $i => $potong) {
                if ($potong === '') {
                    continue;
                }

                if ($i % 2 === 0) {
                    // Di dalam elemen terlarang: lewati. Kuota habis: lewati juga.
                    if ($laras !== [] || $jumlah >= $maks) {
                        $hasil .= $potong;

                        continue;
                    }

                    $hasil .= self::tautkanTeks($potong, $pola, $peta, $sudah, $jumlah, $maks);

                    continue;
                }

                $nama = self::namaElemen($potong);
                if ($nama === null || !in_array($nama, self::LARANGAN, true)) {
                    $hasil .= $potong;

                    continue;
                }

                if (str_starts_with($potong, '</')) {
                    // Penutup tanpa pembuka = markup tidak seimbang, jangan tebak.
                    if ($laras === []) {
                        return $asal;
                    }
                    array_pop($laras);
                } elseif (!in_array($nama, self::VOID, true) && !str_ends_with(rtrim($potong), '/>')) {
                    $laras[] = $nama;
                }

                $hasil .= $potong;
            }

            return $jumlah > 0 ? $hasil : $asal;
        } catch (\Throwable) {
            return $asal;
        }
    }

    /**
     * Tag layak -> peta lookup, diurutkan terpanjang dulu (dipakai untuk pola regex).
     *
     * @return array<string, array{nama: string, slug: string}>
     */
    public static function peta(array $tags): array
    {
        $rapi = [];

        foreach ($tags as $tag) {
            $nama = trim((string) preg_replace('/\s+/u', ' ', (string) $tag));

            if ($nama === '' || !mb_check_encoding($nama, 'UTF-8')) {
                continue;
            }

            $panjang = mb_strlen($nama);
            if ($panjang < self::PANJANG_MIN || $panjang > self::PANJANG_MAKS) {
                continue;
            }

            // Tanpa huruf (angka/simbol saja) bukan kata yang bisa ditautkan.
            if (!preg_match('/\p{L}/u', $nama)) {
                continue;
            }

            $kunci = mb_strtolower($nama, 'UTF-8');
            $rapi[$kunci] ??= [
                'nama' => $nama,
                'slug' => Str::slug($nama),
            ];
        }

        uasort($rapi, fn ($a, $b) => mb_strlen($b['nama']) <=> mb_strlen($a['nama']));

        return $rapi;
    }

    /**
     * Alternasi regex: kata utuh, case-insensitive, UTF-8.
     *
     * @param  array<int, string>  $kunci
     */
    protected static function pola(array $kunci): ?string
    {
        $dipetik = [];
        foreach ($kunci as $k) {
            $dipetik[] = preg_quote($k, '/');
        }

        $pola = '/(?<![\p{L}\p{N}_])(' . implode('|', $dipetik) . ')(?![\p{L}\p{N}_])/iu';

        // Validasi kompilasi sekali; tag dengan karakter aneh tidak boleh
        // membuat seluruh halaman artikel gagal render.
        if (@preg_match($pola, '') === false) {
            return null;
        }

        return $pola;
    }

    /**
     * Tautan pada satu token teks.
     *
     * Sengaja pakai offset (bukan preg_replace_callback) supaya kata berikutnya
     * bisa diperiksa: "Bandung" di dalam "Bandung Barat" jangan ditautkan,
     * entitasnya beda dan halaman tag-nya menyesatkan pembaca.
     *
     * @param  array<string, array{nama: string, slug: string}>  $peta
     * @param  array<string, bool>  $sudah
     */
    protected static function tautkanTeks(
        string $potong,
        string $pola,
        array $peta,
        array &$sudah,
        int &$jumlah,
        int $maks
    ): string {
        $cocok = preg_match_all($pola, $potong, $set, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        if (!$cocok) {
            return $potong;
        }

        $hasil = '';
        $sisa = 0;

        foreach ($set as $satu) {
            $kata = $satu[0][0];
            $awal = $satu[0][1];
            $hasil .= substr($potong, $sisa, $awal - $sisa);
            $sisa = $awal + strlen($kata);

            $kunci = mb_strtolower($kata, 'UTF-8');

            if (isset($sudah[$kunci]) || $jumlah >= $maks || !isset($peta[$kunci])
                || self::melanjutkanFrasa($kata, substr($potong, $sisa))) {
                $hasil .= $kata;

                continue;
            }

            $sudah[$kunci] = true;
            $jumlah++;
            $hasil .= self::jangkar($kata, $peta[$kunci]);
        }

        return $hasil . substr($potong, $sisa);
    }

    /**
     * Kata setelah kemunculan masih melanjutkan frasa nama yang lebih panjang.
     */
    protected static function melanjutkanFrasa(string $kata, string $seterusnya): bool
    {
        return preg_match('/^\s+[\p{Lu}]/u', $seterusnya) === 1
            && preg_match('/[\p{L}]$/u', $kata) === 1;
    }

    /** Markup tautan topik; teks aslinya (termasuk entity) dipakai apa adanya. */
    protected static function jangkar(string $teks, array $entri): string
    {
        return '<a href="' . e(self::url($entri['slug'])) . '" data-tag-autolink="1"'
            . ' title="' . e('Semua berita tentang ' . $entri['nama']) . '">'
            . $teks
            . '</a>';
    }

    /** URL halaman tag; route() dipanggil hati-hati supaya tidak pernah fatal. */
    protected static function url(string $slug): string
    {
        try {
            return route('berita.tag', $slug);
        } catch (\Throwable) {
            return '/berita/tag/' . rawurlencode($slug);
        }
    }

    /** Nama elemen dari sebuah token tag (null untuk comment/doctype/entitas). */
    protected static function namaElemen(string $token): ?string
    {
        if (preg_match('#^\</?\s*([a-zA-Z][a-zA-Z0-9:_-]*)#u', $token, $m) === 1) {
            return strtolower($m[1]);
        }

        return null;
    }
}
