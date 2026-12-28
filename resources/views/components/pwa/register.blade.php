@props([
    'aktif' => null,
    'pasang' => null,
])

@php
    // Fase 2b (FR-PWA-1..4): registrasi service worker + tombol "Pasang aplikasi".
    //
    // Komponen ini menghasilkan SATU elemen <script> (atau tidak ada) tanpa markup
    // sesudahnya: aturan repo — Blade di luar root komponen tidak pernah ikut
    // ter-morph, jadi semua logika harus muat di dalam satu node.
    //
    // Props boleh diisi (mis. dari `components/seo/meta.blade.php` yang sudah
    // menghitung gerbangnya) atau dibaca sendiri dari pengaturan bila null.
    $aktif = is_null($aktif) ? \App\Support\SeoSitus::pwaAktif() : (bool) $aktif;
    $pasang = is_null($pasang) ? ($aktif && \App\Support\SeoSitus::installPromptAktif()) : (bool) $pasang;

    // Panel & halaman autentikasi tidak memasang SW: tombol pasang tidak boleh
    // muncul di admin, dan cache pengunjung tidak boleh menyimpan halaman panel.
    // Saat PWA dimatikan, pencabutan tetap dijalankan di SEMUA halaman (termasuk
    // panel) supaya SW lama tidak tertinggal selamanya.
    $panel = request()->is('admin*')
        || request()->is('login*')
        || request()->is('register*')
        || request()->is('lupa-sandi*')
        || request()->is('sandi-lupa*');

    // Tiga keadaan yang saling lepas, dan hanya satu yang boleh tercetak:
    //  - 'cabut' : PWA OFF  -> HANYA pembatalan registrasi + buang cache kormi-*.
    //  - 'daftar': PWA ON di halaman publik -> pasang tombol + register SW.
    //  - 'none'  : PWA ON di panel/halaman auth -> tidak ada skrip sama sekali.
    // Percabangan dilakukan oleh Blade, BUKAN oleh `return` di dalam JS: saat PWA
    // dimatikan, tidak boleh ada satu pun teks `serviceWorker.register` yang
    // tersisa di HTML (kriteria terima Fase 2b), dan skripnya lebih kecil.
    $keadaan = ! $aktif ? 'cabut' : ($panel ? 'none' : 'daftar');

    // Path relatif (bukan URL kanonik absolut): service worker HARUS sama origin
    // dengan dokumen. `SeoSitus::routeUrl()` memakai basis publik kanonik, yang
    // saat development/tunnel bisa berbeda dari host halaman → registrasi gagal.
    $sw = \Illuminate\Support\Facades\Route::has('pwa.service-worker')
        ? route('pwa.service-worker', [], false)
        : '/sw.js';

    $warna = \App\Support\SeoSitus::themeColor();
@endphp
@if ($keadaan !== 'none')
<script>
(function () {
    'use strict';

    var adaSw = 'serviceWorker' in navigator;

    var siap = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    };

    @if ($keadaan === 'cabut')
    // WAJIB (FR-PWA-1): admin yang mematikan PWA harus meninggalkan perangkat
    // pengunjung dalam keadaan bersih. Tanpa blok ini, SW yang terpasang saat
    // PWA aktif tetap mengendalikan seluruh fetch (termasuk fallback /offline)
    // selamanya, meski manifest & sw.js sudah 404.
    //
    // Fase 5c: pembersihan cache DIPISAH dari pencabutan registrasi dan dijalankan
    // lebih dulu, tanpa menunggu promise `getRegistrations()`. Sebelumnya delete
    // cache berada di dalam `.then()` registrasi; bila promise itu lambat/tertolak
    // (SW sudah hilang, browser membatasi, dsb.) cache `kormi-ikon-*` bertahan
    // sampai load berikutnya. Kini cache lama hilang pada load pertama setelah
    // switch dimatikan, dan tetap jalan walau `serviceWorker` tidak tersedia.
    var bersihkanCache = function () {
        if (! (window.caches && caches.keys)) {
            return;
        }

        // Cache milik aplikasi (prefix `kormi-`) ikut dibuang; cache dari
        // skrip lain di origin yang sama tidak disentuh.
        caches.keys().then(function (kunci) {
            (kunci || []).forEach(function (k) {
                if (k && k.indexOf('kormi-') === 0) {
                    caches.delete(k);
                }
            });
        }).catch(function () {});
    };

    var cabutRegistrasi = function () {
        if (! navigator.serviceWorker.getRegistrations) {
            return;
        }

        // getRegistrations() hanya mengembalikan registrasi untuk origin dokumen
        // ini, jadi tidak ada risiko mencabut service worker pihak ketiga.
        navigator.serviceWorker.getRegistrations().then(function (semua) {
            (semua || []).forEach(function (reg) {
                if (reg && typeof reg.unregister === 'function') {
                    reg.unregister();
                }
            });
        }).catch(function () {});
    };

    siap(function () {
        bersihkanCache();
        cabutRegistrasi();
    });
    @else
    if (! adaSw) {
        return;
    }

    var alamat = @json($sw);

    // Tombol pasang mengikuti kunci lama `pwa_install_prompt` dan bloknya tidak
    // dicetak sama sekali saat saklarnya OFF: tanpa percabangan Blade di sini,
    // halaman publik selalu membawa kode DOM yang tidak pernah dipakai. Label
    // tombol sengaja hanya ditulis SATU kali (di dalam blok bersyaratnya) supaya
    // ketiadaan kode itu bisa dibuktikan langsung dari HTML hasil render.
    // Catatan: komentar ini tidak boleh memuat token direktif Blade.
    @if ($pasang)
    var warna = @json($warna);

    // Gaya inline (bukan kelas Tailwind): `npm run build` tidak dijalankan pada
    // fase ini, jadi kelas baru belum tentu ada di CSS ter-prebuild.
    var tombol = function () {
        var t = document.createElement('button');
        t.type = 'button';
        t.textContent = 'Pasang aplikasi';
        t.setAttribute('data-pwa-pasang', '');
        t.style.cssText = 'position:fixed;z-index:60;right:16px;bottom:16px;padding:10px 18px;border:0;'
            + 'border-radius:9999px;background:' + warna + ';color:#fff;'
            + 'font:600 14px/1.2 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;'
            + 'box-shadow:0 6px 20px rgba(0,0,0,.18);cursor:pointer;display:none';
        document.body.appendChild(t);
        return t;
    };
    @endif

    siap(function () {
        @if ($pasang)
        var t = tombol();
        var evento = null;

        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            evento = e;
            t.style.display = 'block';
        });

        t.addEventListener('click', function () {
            if (!evento) {
                return;
            }

            evento.prompt();
            evento.userChoice.then(function () {
                evento = null;
                t.style.display = 'none';
            }).catch(function () {});
        });

        window.addEventListener('appinstalled', function () {
            evento = null;
            t.style.display = 'none';
        });
        @endif

        // Scope '/' supaya /offline bisa menjadi fallback navigasi halaman mana pun.
        navigator.serviceWorker.register(alamat, { scope: '/' }).catch(function () {
            // Registrasi gagal (SW lama masih memegang scope yang sama, atau
            // dokumen bukan https): halaman tetap berfungsi seperti biasa.
        });
    });
    @endif
})();
</script>
@endif
