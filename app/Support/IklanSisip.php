<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Route;

/**
 * Jembatan tampilan iklan (layer frontend).
 *
 * Semua keputusan data tetap milik \App\Services\IklanService. Kelas ini hanya:
 * - memanggil service secara null-safe + memoize per request (hindari query berulang),
 * - me-render komponen x-ui.ad-slot menjadi string (untuk sisipan paragraf),
 * - menyisipkan blok iklan ke HTML artikel dengan DOMDocument,
 * - menyiapkan CSS/JS boot anti-CLS + anti double-count impresi.
 *
 * Kalau service/model/route backend belum ada: semua method mengembalikan null/''
 * sehingga halaman publik tetap render identik seperti sebelumnya.
 */
class IklanSisip
{
    /** Kelas service backend (dipanggil hanya kalau benar-benar ada). */
    public const LAYANAN = 'App\\Services\\IklanService';

    /** placement => ?array (hasil IklanService::tampil, dimemoize). */
    protected static array $slot = [];

    /** key render => string html komponen. */
    protected static array $blok = [];

    /** fingerprint impresi => true (sekali per pageview/request). */
    protected static array $impresi = [];

    protected static ?string $boot = null;

    protected static bool $bootTerkirim = false;

    protected static ?bool $master = null;

    protected static ?bool $tema = null;

    /** Penanda request aktif agar aman di Octane (statis di-flush antar request). */
    protected static ?int $nidRequest = null;

    /**
     * Ambil konfigurasi slot + iklan dari service (null = tidak ada iklan).
     */
    public static function tampil(?string $kunci, array $konteks = []): ?array
    {
        self::jagaKonteks();

        $kunci = trim((string) $kunci);
        if ($kunci === '') {
            return null;
        }

        $token = $kunci . '|' . md5(json_encode($konteks, JSON_UNESCAPED_UNICODE));
        if (array_key_exists($token, self::$slot)) {
            return self::$slot[$token];
        }

        self::$slot[$token] = self::minta($kunci, $konteks);

        return self::$slot[$token];
    }

    /**
     * Render komponen x-ui.ad-slot menjadi string HTML ('' bila tidak ada iklan).
     */
    public static function render(?string $kunci, array $props = []): string
    {
        self::jagaKonteks();

        $token = ($kunci ?? '') . '|' . md5(json_encode($props, JSON_UNESCAPED_UNICODE));
        if (array_key_exists($token, self::$blok)) {
            return self::$blok[$token];
        }

        $html = '';
        try {
            $html = (string) view('components.ui.ad-slot', array_merge([
                'placement' => $kunci,
            ], $props))->render();
        } catch (\Throwable) {
            $html = '';
        }

        return self::$blok[$token] = trim($html);
    }

    /**
     * Sisipkan blok iklan setelah paragraf <p> ke-N yang layak.
     * Gagal parse / tidak ada iklan -> HTML asli dikembalikan utuh.
     */
    public static function keParagraf(
        ?string $html,
        string $placement,
        int $minimalParagraf = 3,
        int $maksimalSisip = 2
    ): string {
        $asal = (string) $html;
        $potong = self::render($placement, ['varian' => 'in-feed']);

        if (trim($asal) === '' || $potong === '' || $maksimalSisip < 1) {
            return $asal;
        }

        $minimalParagraf = max(1, $minimalParagraf);
        $unsurTerlarang = ['table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'pre', 'code', 'figure', 'figcaption', 'ul', 'ol', 'li', 'blockquote', 'iframe', 'svg'];

        try {
            $doc = new DOMDocument('1.0', 'UTF-8');
            $lama = libxml_use_internal_errors(true);
            $beban = $doc->loadHTML(
                '<?xml encoding="UTF-8"' . '<!DOCTYPE html><div data-ad-wadah="1">' . $asal . '</div>',
                defined('LIBXML_COMPACT') ? LIBXML_COMPACT : 0
            );
            libxml_clear_errors();
            libxml_use_internal_errors($lama);

            if ($beban === false) {
                return $asal;
            }

            $xpath = new DOMXPath($doc);
            $wadah = $xpath->query('//div[@data-ad-wadah]')->item(0);
            if (!$wadah instanceof \DOMElement || $wadah->parentNode === null) {
                return $asal;
            }

            $layak = [];
            foreach ($xpath->query('.//p', $wadah) as $p) {
                if (self::dilarang($p, $unsurTerlarang)) {
                    continue;
                }
                if (mb_strlen(trim(preg_replace('/\s+/u', ' ', $p->textContent) ?? '')) < 120) {
                    continue;
                }
                if ($p->getAttribute('data-ad-anchor') !== '') {
                    continue;
                }
                $layak[] = $p;
            }

            if ($layak === []) {
                return $asal;
            }

            $sisip = 0;
            for ($i = $minimalParagraf - 1; $i < count($layak) && $sisip < $maksimalSisip; $i += $minimalParagraf) {
                $jangkar = $layak[$i];
                $induk = $jangkar->parentNode;
                $rujukan = $jangkar->nextSibling;
                if (!$induk) {
                    continue;
                }

                foreach (self::fragmen($doc, $sisip === 0 ? $potong : self::potongBoot($potong), $sisip) as $node) {
                    $induk->insertBefore($node, $rujukan);
                }

                $sisip++;
            }

            if ($sisip === 0) {
                return $asal;
            }

            return self::isiDalam($wadah, $doc);
        } catch (\Throwable) {
            return $asal;
        }
    }

    /**
     * Ritme sisipan paragraf: payload slot (paragraf_min) -> settings -> bawaan.
     */
    public static function paragrafMinimal(?string $placement = null, int $bawaan = 3): int
    {
        $nilai = self::tampil($placement)['paragraf_min'] ?? null;

        return is_numeric($nilai) && (int) $nilai > 0 ? (int) $nilai : self::minimalParagraf($bawaan);
    }

    /**
     * Ritme sisipan iklan in-feed pada daftar (satu sumber kebenaran).
     *
     * Pengganti modulo keras pada indeks loop (`$iteration % N === 0 && $iteration < X`)
     * yang tidak pernah benar pada daftar pendek:
     * - Daftar panjang ($total >= $interval): persis seperti modulo lama, maksimum
     *   1 iklan per $interval item dan paling banyak $maksBlok blok per daftar.
     * - Daftar pendek ($total < $interval): tepat satu celah di sekitar separuh
     *   daftar (bukan pada item pertama), hanya bila ada >= 2 item.
     * - $total 0/1 tidak pernah menghasilkan celah; $interval/$maksBlok dinormalkan
     *   sehingga tidak ada pembagian nol maupun exception.
     *
     * @param int $posisi    posisi item 1-based ($loop->iteration, atau $idx + 1)
     * @param int $total     jumlah item yang sedang di-loop pada halaman ini
     * @param int $interval  jarak antar iklan (bawaan 6 = ritme berita)
     * @param int $maksBlok  maksimum blok iklan per daftar (bawaan 2 = cap lama)
     */
    public static function celahInFeed(int $posisi, int $total, int $interval = 6, int $maksBlok = 2): bool
    {
        $interval = max(1, $interval);
        $maksBlok = max(0, $maksBlok);
        $posisi = max(0, $posisi);
        $total = max(0, $total);

        if ($maksBlok === 0 || $posisi < 1 || $total < 2) {
            return false;
        }

        if ($total < $interval) {
            $tengah = min(max(1, intdiv($total + 1, 2)), max(1, $total - 1));

            return $posisi === $tengah;
        }

        if ($posisi % $interval !== 0) {
            return false;
        }

        return intdiv($posisi, $interval) <= $maksBlok;
    }

    /**
     * Minimal paragraf sebelum sisipan pertama (settings, default 3).
     */
    public static function minimalParagraf(int $bawaan = 3): int
    {
        self::jagaKonteks();

        $nilai = null;
        try {
            $kelas = '\\App\\Models\\Core\\PengaturanSitus';
            if (class_exists($kelas) && method_exists($kelas, 'ambil')) {
                // Satu sumber kebenaran: kunci yang ditulis SlotIklanKelola dan
                // dibaca IklanService::paragrafMinimal().
                $nilai = $kelas::ambil('iklan_paragraf_min', null);
            }
        } catch (\Throwable) {
            $nilai = null;
        }

        $nilai = (int) (is_numeric($nilai) ? $nilai : $bawaan);

        return $nilai > 0 ? $nilai : $bawaan;
    }

    /**
     * Impresinya cukup sekali per slot per pageview, dan tidak boleh ikut
     * dirender pada request partial Livewire (re-render/polling).
     */
    public static function bolehImpresi(string $fingerprint): bool
    {
        self::jagaKonteks();

        if ($fingerprint === '' || isset(self::$impresi[$fingerprint]) || self::iniLivewire()) {
            return false;
        }

        self::$impresi[$fingerprint] = true;

        return true;
    }

    /**
     * CSS+JS boot. Hanya sekali per request (dipanggil komponen saat ada iklan
     * pertama); duplikasi pada re-render Livewire dinetralkan guard JS.
     */
    public static function boot(): string
    {
        self::jagaKonteks();

        if (self::$bootTerkirim) {
            return '';
        }

        self::$bootTerkirim = true;

        return self::$boot ??= <<<'HTML'
<style data-ad-boot>
[data-ad-slot]{min-height:var(--ad-h,0px)}
@media (min-width:1024px){[data-ad-slot]{min-height:var(--ad-h-lg,var(--ad-h,0px))}}
@media (max-width:1023px){[data-ad-slot] [data-ad-media]{max-width:var(--ad-w,100%);margin-inline:auto}}
[data-ad-slot] img,[data-ad-slot] iframe,[data-ad-slot] video{max-width:100%}
[data-ad-slot] .ad-embed>ins{display:flex;justify-content:center}
</style>
<script data-ad-boot>
(function(){
if(window.__kormiAdBoot)return;window.__kormiAdBoot=1;
var terlihat={};
function adaIO(){return 'IntersectionObserver' in window;}
function isi(el){
if(el.__adEmbed)return;el.__adEmbed=1;
var tpl=el.querySelector('template[data-ad-code]');if(!tpl)return;
function lempar(){if(!tpl||!tpl.parentNode)return;tpl.parentNode.insertBefore(tpl.content.cloneNode(true),tpl);tpl.parentNode.removeChild(tpl);}
if(!adaIO()){lempar();return;}
var io=new IntersectionObserver(function(en){en.forEach(function(e){if(e.isIntersecting){io.disconnect();lempar();}});},{rootMargin:'250px 0px'});
io.observe(el);
}
function piksel(img){
if(img.__adPixel)return;img.__adPixel=1;
var src=img.getAttribute('data-ad-src');if(!src)return;
var kunci=img.getAttribute('data-ad-key')||src;
function tembak(){if(terlihat[kunci])return;terlihat[kunci]=1;img.setAttribute('src',src);}
if(!adaIO()){tembak();return;}
var io=new IntersectionObserver(function(en){en.forEach(function(e){if(e.isIntersecting){io.disconnect();tembak();}});},{rootMargin:'150px 0px'});
io.observe(img);
}
function pindai(root){
if(!root||!root.querySelectorAll)return;
root.querySelectorAll('[data-ad-embed][data-ad-lazy="1"]').forEach(isi);
root.querySelectorAll('img[data-ad-impresi][data-ad-src]').forEach(piksel);
}
function mulai(){pindai(document);
if(window.MutationObserver){new MutationObserver(function(m){m.forEach(function(x){x.addedNodes.forEach(function(n){if(n.nodeType===1)pindai(n);});});}).observe(document.body,{childList:true,subtree:true});}
}
if(document.body){mulai();}else{document.addEventListener('DOMContentLoaded',mulai);}
})();
</script>
HTML;
    }

    /**
     * URL tracking aman: pakai route bernama hanya bila route terdaftar.
     */
    public static function tautanLacak(string $nama, array $param = []): ?string
    {
        try {
            if (!Route::has($nama)) {
                return null;
            }

            return (string) route($nama, $param);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Ambil teks dari payload iklan (array/model) untuk key kandidat.
     */
    public static function teks(?array $ads, array $kandidat, string $bawaan = ''): string
    {
        $nilai = self::ambilKandidat($ads, $kandidat);

        return is_scalar($nilai) ? trim((string) $nilai) : $bawaan;
    }

    /**
     * Identitas iklan (untuk parameter route tracking) — toleran model/array.
     */
    public static function id(?array $ads): mixed
    {
        $nilai = self::ambilKandidat($ads, ['id', 'iklan_id', 'id_iklan']);

        return is_scalar($nilai) ? $nilai : null;
    }

    /**
     * data_get() Laravel memperlakukan array sebagai path, jadi kandidat
     * diiterasi manual: payload atas dulu, lalu objek/array 'iklan'.
     */
    protected static function ambilKandidat(?array $ads, array $kandidat): mixed
    {
        if ($ads === null) {
            return null;
        }

        foreach ([$ads, $ads['iklan'] ?? null] as $sumber) {
            if ($sumber === null) {
                continue;
            }

            foreach ($kandidat as $kunci) {
                $nilai = data_get($sumber, $kunci);
                if ($nilai !== null && (!is_string($nilai) || trim($nilai) !== '')) {
                    return $nilai;
                }
            }
        }

        return null;
    }

    /** Nilai px aman untuk inline style (int atau string ber-satuan). */
    public static function px(mixed $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }
        if (is_numeric($nilai)) {
            $angka = (int) $nilai;

            return $angka > 0 ? $angka . 'px' : null;
        }

        $nilai = trim((string) $nilai);

        return preg_match('/^\d+(\.\d+)?(px|%)$/', $nilai) ? $nilai : null;
    }

    /** Tema panel aktif (memoize: TemaPanel memanggil settings). */
    public static function tema(): bool
    {
        self::jagaKonteks();

        if (self::$tema !== null) {
            return self::$tema;
        }

        try {
            return self::$tema = class_exists(TemaPanel::class) && TemaPanel::hostinger();
        } catch (\Throwable) {
            return self::$tema = false;
        }
    }

    public static function reset(): void
    {
        self::$slot = [];
        self::$blok = [];
        self::$impresi = [];
        self::$boot = null;
        self::$bootTerkirim = false;
        self::$master = null;
        self::$tema = null;
    }

    // ---------------------------------------------------------------- internal

    protected static function minta(string $kunci, array $konteks): ?array
    {
        if (!class_exists(self::LAYANAN)) {
            return null;
        }

        try {
            // Nama kelas dinormalisasi (tanpa backslash awal) agar binding container
            // untuk App\Services\IklanService tetap dihormati.
            $layanan = app(self::LAYANAN);

            if (self::$master === null) {
                self::$master = self::panggil($layanan, 'masterAktif') !== false;
            }
            if (!self::$master) {
                return null;
            }

            $ads = self::panggil($layanan, 'tampil', [$kunci, $konteks]);

            return is_array($ads) ? $ads : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Panggil method service (instance maupun static) tanpa memicu fatal error.
     */
    protected static function panggil(object $layanan, string $method, array $arg = []): mixed
    {
        try {
            return method_exists($layanan, $method) ? $layanan->{$method}(...$arg) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Kunci slot yang aman untuk atribut data-* (payload 'slot' bisa berupa model). */
    public static function kunci(?array $ads, string $bawaan): string
    {
        $slot = $ads['slot'] ?? null;
        $bawaan = trim($bawaan);

        if (is_string($slot)) {
            $slot = trim($slot);

            return $slot !== '' ? $slot : $bawaan;
        }

        if (is_object($slot) || is_array($slot)) {
            foreach (['kunci', 'placement'] as $field) {
                try {
                    $calon = data_get($slot, $field);
                } catch (\Throwable) {
                    $calon = null;
                }

                if (is_scalar($calon)) {
                    $calon = trim((string) $calon);

                    if ($calon !== '') {
                        return $calon;
                    }
                }
            }
        }

        // Objek sederhana (bukan model) yang bisa dicetak jadi string pendek.
        if (is_object($slot) && ! $slot instanceof \Illuminate\Database\Eloquent\Model
            && method_exists($slot, '__toString')) {
            try {
                $calon = trim((string) $slot);
            } catch (\Throwable) {
                $calon = '';
            }

            if ($calon !== '' && strlen($calon) <= 64 && ! preg_match('/[{}"<>]/', $calon)) {
                return $calon;
            }
        }

        return $bawaan;
    }

    protected static function iniLivewire(): bool
    {
        try {
            $manager = '\\Livewire\\Livewire';
            if (class_exists($manager) && method_exists($manager, 'isLivewireRequest')) {
                return (bool) $manager::isLivewireRequest();
            }

            return request()->headers->has('x-livewire');
        } catch (\Throwable) {
            return false;
        }
    }

    protected static function jagaKonteks(): void
    {
        try {
            $id = spl_object_id(request());
        } catch (\Throwable) {
            $id = 0;
        }

        if (self::$nidRequest !== $id) {
            self::$nidRequest = $id;
            self::reset();
        }
    }

    protected static function dilarang(\DOMNode $node, array $larangan): bool
    {
        for ($induk = $node->parentNode; $induk instanceof \DOMElement; $induk = $induk->parentNode) {
            if (in_array(strtolower($induk->nodeName), $larangan, true)) {
                return true;
            }
        }

        return false;
    }

    /** Buang blok <style data-ad-boot>/<script data-ad-boot> dari salinan ke-2+. */
    protected static function potongBoot(string $blok): string
    {
        foreach (['style', 'script'] as $tag) {
            $awal = strpos($blok, '<'.$tag.' data-ad-boot>');
            if ($awal === false) {
                continue;
            }
            $akhir = strpos($blok, '</'.$tag.'>', $awal);
            if ($akhir === false) {
                continue;
            }
            $blok = substr($blok, 0, $awal).substr($blok, $akhir + strlen('</'.$tag.'>'));
        }

        return $blok;
    }

    /**
     * Konversi string HTML blok iklan menjadi node yang siap di-import.
     */
    protected static function fragmen(DOMDocument $doc, string $blok, int $nomor): array
    {
        try {
            $pisah = new DOMDocument('1.0', 'UTF-8');
            $lama = libxml_use_internal_errors(true);
            $ok = $pisah->loadHTML('<?xml encoding="UTF-8"' . '<!DOCTYPE html><div data-ad-potong="' . $nomor . '">' . $blok . '</div>');
            libxml_clear_errors();
            libxml_use_internal_errors($lama);

            if (!$ok) {
                return [];
            }

            $wadah = (new DOMXPath($pisah))->query('//div[@data-ad-potong]')->item(0);
            if (!$wadah) {
                return [];
            }

            $hasil = [];
            foreach (iterator_to_array($wadah->childNodes) as $anak) {
                $hasil[] = $doc->importNode($anak, true);
            }

            return $hasil;
        } catch (\Throwable) {
            return [];
        }
    }

    /** innerHTML sebuah node (tanpa tag pembungkus wadah). */
    protected static function isiDalam(\DOMNode $wadah, DOMDocument $doc): string
    {
        $utuh = (string) $doc->saveHTML($wadah);
        $awal = strpos($utuh, '>');
        $akhir = strrpos($utuh, '<');

        if ($awal === false || $akhir === false || $akhir <= $awal) {
            return $utuh;
        }

        return substr($utuh, $awal + 1, $akhir - $awal - 1);
    }
}
