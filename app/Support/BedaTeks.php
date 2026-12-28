<?php

namespace App\Support;

class BedaTeks
{
    private const KELAS_HAPUS = 'bg-rose-100 text-rose-700 line-through decoration-rose-300 px-0.5 rounded';

    private const KELAS_TAMBAH = 'bg-emerald-100 text-emerald-800 px-0.5 rounded';

    private const BATAS_KATA = 400;

    private const BATAS_PARAGRAF = 80;

    /**
     * Diff tingkat kata untuk judul/ringkasan.
     *
     * @return array{lama:string,baru:string}
     */
    public static function kata(?string $lama, ?string $baru): array
    {
        $kiri = self::potongKata(self::teksBersih($lama));
        $kanan = self::potongKata(self::teksBersih($baru));
        $ops = self::lcs($kiri, $kanan);

        $htmlLama = '';
        $htmlBaru = '';

        foreach ($ops as $op) {
            if ($op['op'] === 'sama') {
                $kata = self::esc($kiri[$op['a']]);
                $htmlLama .= ' '.$kata;
                $htmlBaru .= ' '.$kata;
            } elseif ($op['op'] === 'hapus') {
                $htmlLama .= ' <del class="'.self::KELAS_HAPUS.'">'.self::esc($kiri[$op['a']]).'</del>';
            } else {
                $htmlBaru .= ' <ins class="'.self::KELAS_TAMBAH.'">'.self::esc($kanan[$op['b']]).'</ins>';
            }
        }

        return ['lama' => trim($htmlLama), 'baru' => trim($htmlBaru)];
    }

    /**
     * Diff tingkat paragraf untuk isi konten.
     *
     * @return array{lama:string,baru:string}
     */
    public static function paragraf(?string $lama, ?string $baru): array
    {
        $kiri = self::potongParagraf(self::teksBersih($lama));
        $kanan = self::potongParagraf(self::teksBersih($baru));
        $ops = self::lcs($kiri, $kanan);

        $htmlLama = '';
        $htmlBaru = '';

        foreach ($ops as $op) {
            if ($op['op'] === 'sama') {
                $blok = '<span class="block mb-2">'.self::esc($kiri[$op['a']]).'</span>';
                $htmlLama .= $blok;
                $htmlBaru .= $blok;
            } elseif ($op['op'] === 'hapus') {
                $htmlLama .= '<span class="block mb-2 '.self::KELAS_HAPUS.'">'.self::esc($kiri[$op['a']]).'</span>';
            } else {
                $htmlBaru .= '<span class="block mb-2 '.self::KELAS_TAMBAH.'">'.self::esc($kanan[$op['b']]).'</span>';
            }
        }

        return ['lama' => $htmlLama, 'baru' => $htmlBaru];
    }

    /**
     * @param  list<string>  $kiri
     * @param  list<string>  $kanan
     * @return list<array{op:string,a?:int,b?:int}>
     */
    private static function lcs(array $kiri, array $kanan): array
    {
        $n = count($kiri);
        $m = count($kanan);

        $dp = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $dp[$i][$j] = $kiri[$i] === $kanan[$j]
                    ? $dp[$i + 1][$j + 1] + 1
                    : max($dp[$i + 1][$j], $dp[$i][$j + 1]);
            }
        }

        $ops = [];
        $i = 0;
        $j = 0;

        while ($i < $n && $j < $m) {
            if ($kiri[$i] === $kanan[$j]) {
                $ops[] = ['op' => 'sama', 'a' => $i, 'b' => $j];
                $i++;
                $j++;
            } elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) {
                $ops[] = ['op' => 'hapus', 'a' => $i];
                $i++;
            } else {
                $ops[] = ['op' => 'tambah', 'b' => $j];
                $j++;
            }
        }

        while ($i < $n) {
            $ops[] = ['op' => 'hapus', 'a' => $i];
            $i++;
        }

        while ($j < $m) {
            $ops[] = ['op' => 'tambah', 'b' => $j];
            $j++;
        }

        return $ops;
    }

    /** @return list<string> */
    private static function potongKata(string $teks): array
    {
        $kata = preg_split('/\s+/u', trim($teks), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($kata) > self::BATAS_KATA) {
            $kata = array_slice($kata, 0, self::BATAS_KATA);
            $kata[] = '…';
        }

        return $kata;
    }

    /** @return list<string> */
    private static function potongParagraf(string $teks): array
    {
        $paragraf = preg_split('/\n+/u', trim($teks), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $paragraf = array_values(array_filter(array_map('trim', $paragraf), fn (string $p): bool => $p !== ''));

        if (count($paragraf) > self::BATAS_PARAGRAF) {
            $paragraf = array_slice($paragraf, 0, self::BATAS_PARAGRAF);
            $paragraf[] = '…';
        }

        return $paragraf;
    }

    private static function teksBersih(?string $teks): string
    {
        return trim(html_entity_decode(strip_tags((string) $teks), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function esc(string $teks): string
    {
        return htmlspecialchars($teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}