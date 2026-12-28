<?php

namespace App\Http\Middleware;

use App\Models\Core\PengaturanSitus;
use App\Support\SeoSitus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the custom landing HTML when `mode_halaman_depan = landing`.
 *
 * Fase 2a-2 item 3: `seo_landing_meta_inject` (FR-SEO-7) kini benar-benar dibaca
 * di sini. Gerbangnya opt-in dan default OFF (`SeoSitus::gerbangOptIn`), jadi
 * keluaran halaman landing tetap BYTE-IDENTICAL dengan sebelumnya selama kunci
 * itu belum disetel '1'.
 */
class TampilkanLandingHalaman
{
    /** Penanda blok yang disuntik — dipakai supaya penyuntikan tidak terjadi dua kali. */
    private const PENANDA = '<!-- kormi-seo-landing-meta -->';

    public function handle(Request $request, Closure $next): Response
    {
        if (PengaturanSitus::ambil('mode_halaman_depan', 'news') !== 'landing') {
            return $next($request);
        }

        $html = (string) PengaturanSitus::ambil('landing_html', '');

        if (trim($html) === '') {
            return $next($request);
        }

        return response(SeoSitus::landingMetaInject() ? $this->suntikMeta($html) : $html);
    }

    /**
     * Suntik head minimal (title, description, robots, favicon, theme-color, gtag)
     * ke HTML kustom. Hanya tag yang BELUM ada di HTML yang ditambahkan, jadi
     * penulis landing yang sudah mengisi `<title>` atau `<meta name="robots">`
     * sendiri tidak pernah punya duplikat, dan memanggil middleware ini dua kali
     * tidak menduplikasi blok (penanda `self::PENANDA` menghentikan penyuntikan).
     */
    private function suntikMeta(string $html): string
    {
        if (str_contains($html, self::PENANDA)) {
            return $html;
        }

        $baris = [];

        if (! $this->sudahAda($html, '~<title[\s>]~i')) {
            $baris[] = '<title>'.e(SeoSitus::titleDefault()).'</title>';
        }

        if (! $this->sudahAda($html, '~<meta\s+name=["\']description["\']~i')) {
            $baris[] = '<meta name="description" content="'.e(SeoSitus::descriptionDefault()).'">';
        }

        // SEDANG-1: tanpa baris ini, `seo_indexing = 0` tidak berlaku pada landing
        // kustom (halaman tetap terindeks). Landing HTML tidak punya nilai robots
        // per-halaman, jadi robotsUntuk(null) resolve lewat gerbang sitewide —
        // persis yang dikeluarkan layout (`components/seo/meta.blade.php:24`).
        // authored robots meta tetap menang: tidak pernah ditimpa.
        if (! $this->sudahAda($html, '~<meta\b[^>]*\b(?:name|property)=["\']robots["\']~i')) {
            $baris[] = '<meta name="robots" content="'.e(SeoSitus::robotsUntuk(null)).'">';
        }

        if (! $this->sudahAda($html, '~<link\s+rel=["\'][^"\']*\bicon\b~i')) {
            $baris[] = '<link rel="icon" href="'.e(SeoSitus::faviconUrl()).'" sizes="any">';
        }

        if (! $this->sudahAda($html, '~<meta\s+name=["\']theme-color["\']~i')) {
            $baris[] = '<meta name="theme-color" content="'.e(SeoSitus::themeColor()).'">';
        }

        // Fragment gtag sudah menjaga dirinya sendiri: kosong saat analytics OFF.
        $analitik = trim((string) view('components.analytics.gtag')->render());

        if ($analitik !== '' && ! $this->sudahAda($html, '~googletagmanager\.com/gtag/js~i')) {
            $baris[] = $analitik;
        }

        if ($baris === []) {
            return $html;
        }

        $blok = self::PENANDA."\n".implode("\n", $baris)."\n";

        foreach (['~<head[^>]*>~i', '~</head>~i', '~<html[^>]*>~i'] as $pola) {
            if (preg_match($pola, $html, $kocok, PREG_OFFSET_CAPTURE) === 1) {
                $posisi = $kocok[0][1] + strlen($kocok[0][0]);

                // `</head>` : sisipkan TEPAT sebelum tag penutup, bukan sesudahnya.
                return $pola === '~</head>~i'
                    ? substr_replace($html, $blok, $kocok[0][1], 0)
                    : substr_replace($html, $blok, $posisi, 0);
            }
        }

        // HTML tanpa <head>/<html> sama sekali (potongan): taruh di paling depan.
        return $blok.$html;
    }

    private function sudahAda(string $html, string $pola): bool
    {
        return preg_match($pola, $html) === 1;
    }
}
