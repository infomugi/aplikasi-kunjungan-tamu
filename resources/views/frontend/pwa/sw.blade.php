@php
    // Service worker dibangun dari Blade agar nama cache bisa memuat
    // `pwa_sw_cache_version` tanpa build step (npm run build tidak dipakai di
    // fase ini). Semua nilai disuntik sebagai JSON supaya tidak ada escaping
    // HTML yang merusak sintaks JS.
    $suntik = fn ($nilai) => json_encode($nilai, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
/* Service worker portal {{ $nama }} — versi cache {{ $versi }}.
 * Vanilla, tanpa Workbox/build step. Aturan inti:
 *  - HANYA GET, HANYA same-origin, HANYA status 200 bertipe `basic` yang ditulis ke cache.
 *    (Cache 404 HTML = gambar hilang permanen di perangkat saat sumbernya pulih.)
 *  - Halaman HTML (navigasi) TIDAK PERNAH disimpan: portal = MPA tanpa
 *    wire:navigate, Livewire menempel Pragma/Expires no-cache + no-store pada
 *    setiap respons HTML, dan semua rute konten mengirim 2 Set-Cookie.
 *  - Panel /admin, /login*, /livewire*, /api dan respons X-Livewire tidak pernah disentuh.
 *  - Setiap nama cache memuat `pwa_sw_cache_version`. Bila admin menaikkan versi
 *    (atau menyimpan kelompok pwa/branding, yang menaikkannya otomatis),
 *    `activate` membuang seluruh cache lama. Mekanisme invalidasi ini bisa
 *    diuji dari CDP: `caches.keys()` berubah dari kormi-*-<lama> ke kormi-*-<baru>.
 *    Aset branding tidak butuh kenaikan versi: URL /icon/* sudah membawa
 *    ?v=<versiIkon()>, jadi ganti ikon otomatis menjadi kunci cache baru.
 */
const VERSI = {!! $suntik($versi) !!};
const OFFLINE = {!! $suntik($offline) !!};
const PRACACHE = {!! $suntik(array_values(array_unique($pracache))) !!};
// Feed/sitemap hanya boleh dilayani NetworkFirst setelah rutenya benar-benar
// bebas session (0 Set-Cookie). Controller mengumpankan hasil pemeriksaannya.
const UMPAN_BOLEH_CACHE = {{ $tanpaSesi ? 'true' : 'false' }};

const NAMA = {
    pracache: 'kormi-pracache-' + VERSI,
    aset: 'kormi-build-' + VERSI,
    vendor: 'kormi-vendor-' + VERSI,
    ikon: 'kormi-ikon-' + VERSI,
    gambar: 'kormi-gambar-' + VERSI,
    umpan: 'kormi-umpan-' + VERSI,
};

// `maks` = jumlah entri terbaru yang dipertahankan (keys() mengikuti urutan
// tulis, jadi entri paling lama dibuang lebih dulu). `umur` = 0 berarti tidak
// pernah kedaluwarsa: asal aset sudah immutable (URL ikon membawa ?v=<hash>
// branding, /build/assets/* membawa hash isi) sehingga entri lama hilang
// bersama naiknya VERSI.
const PERAN = {
    pracache: { maks: 0, umur: 0 },
    aset: { maks: 60, umur: 0 },
    vendor: { maks: 5, umur: 0 },
    ikon: { maks: 0, umur: 0 },
    gambar: { maks: 120, umur: 30 * 24 * 60 * 60 * 1000 },
    umpan: { maks: 5, umur: 10 * 60 * 1000 },
};

const SEMUA_NAMA = Object.keys(NAMA).map((peran) => NAMA[peran]);
const bolehDisimpan = (res) => Boolean(res) && res.status === 200 && res.type === 'basic';
const samaAsal = (url) => url.origin === self.location.origin;
const cap = (res) => Number(res.headers.get('kormi-disimpan') || 0);

function sudahUmur(res, peran) {
    const umur = PERAN[peran].umur;
    const ditulis = cap(res);
    return Boolean(umur) && ditulis > 0 && Date.now() - ditulis > umur;
}

function beriCap(res) {
    return res.blob().then((isi) => {
        const kepala = new Headers(res.headers);
        kepala.set('kormi-disimpan', String(Date.now()));
        return new Response(isi, { status: res.status, statusText: res.statusText, headers: kepala });
    });
}

async function pangkas(peran) {
    const { maks, umur } = PERAN[peran];

    if (!maks && !umur) {
        return;
    }

    const cache = await caches.open(NAMA[peran]);
    const semua = await cache.keys();
    const buang = [];

    if (maks) {
        semua.slice(0, Math.max(0, semua.length - maks)).forEach((p) => buang.push(p));
    }

    if (umur) {
        for (const permintaan of semua) {
            const tersimpan = await cache.match(permintaan);
            if (tersimpan && sudahUmur(tersimpan, peran)) {
                buang.push(permintaan);
            }
        }
    }

    await Promise.all(buang.map((permintaan) => cache.delete(permintaan)));
}

// Mengembalikan respons yang boleh dikembalikan pemanggil (body sudah
// dikonsumsi beriCap, jadi yang diteruskan adalah salinan ber-cap).
async function simpan(peran, permintaan, res) {
    if (!bolehDisimpan(res)) {
        return res;
    }

    const berseri = await beriCap(res);
    const cache = await caches.open(NAMA[peran]);
    await cache.put(permintaan, berseri.clone());
    await pangkas(peran);

    return berseri;
}

async function cacheFirst(permintaan, peran) {
    const cache = await caches.open(NAMA[peran]);
    const tersimpan = await cache.match(permintaan);

    if (tersimpan && !sudahUmur(tersimpan, peran)) {
        return tersimpan;
    }

    if (tersimpan) {
        await cache.delete(permintaan);
    }

    try {
        return await simpan(peran, permintaan, await fetch(permintaan));
    } catch (galat) {
        if (tersimpan) {
            return tersimpan; // entri kedaluwarsa lebih baik daripada gagal total
        }

        // Offline: aset yang di-precache (ikon halaman offline) disimpan di
        // cache pracache, bukan cache peran ini — cari di semua cache milik kita.
        const cadar = await caches.match(permintaan);

        if (cadar) {
            return cadar;
        }

        throw galat;
    }
}

// Stale-while-revalidate untuk livewire.js: identitasnya adalah
// ?id=<release_token> (config/livewire.php release_token = 'a', bukan hash
// isi), jadi search TIDAKBOLEH diabaikan dan entri lama harus melayani
// permintaan sambil diganti di latar.
async function swr(permintaan, peran) {
    const cache = await caches.open(NAMA[peran]);
    const tersimpan = await cache.match(permintaan);
    const jaringan = fetch(permintaan)
        .then((res) => simpan(peran, permintaan, res))
        .catch(() => null);

    return tersimpan || (await jaringan) || new Response('Sumber tidak tersedia', { status: 503 });
}

async function denganBatas(permintaan, ms) {
    const pembatal = new AbortController();
    const jam = setTimeout(() => pembatal.abort(), ms);

    try {
        return await fetch(permintaan, { signal: pembatal.signal });
    } finally {
        clearTimeout(jam);
    }
}

async function networkFirst(permintaan, peran) {
    try {
        return await simpan(peran, permintaan, await denganBatas(permintaan, 3000));
    } catch (galat) {
        const tersimpan = await (await caches.open(NAMA[peran])).match(permintaan);

        if (tersimpan) {
            return tersimpan;
        }

        throw galat;
    }
}

// Navigasi: selalu jaringan. Saat offline sajikan /offline hasil pracache —
// bukan HTML lama milik pengguna lain. Entri pracache dibangun dari
// `SeoSitus::offlinePagePath()`, jadi `OFFLINE` adalah kunci pencariannya;
// `PRACACHE[0]` hanya jaring pengaman bila suatu saat urutannya berubah.
async function navigasi(permintaan) {
    try {
        return await fetch(permintaan);
    } catch (galat) {
        const offline = await caches.match(OFFLINE || PRACACHE[0] || '/offline');

        if (offline) {
            return offline;
        }

        return new Response('<!doctype html><html lang="id"><meta charset="utf-8"><title>Offline</title><body style="font:16px/1.6 system-ui;padding:24px">Koneksi terputus.</body></html>', {
            status: 503,
            headers: { 'Content-Type': 'text/html; charset=utf-8' },
        });
    }
}

const ASE_BRANDING = ['/favicon.ico', '/apple-touch-icon.png', '/logo', '/og-image', '/publisher-logo'];
const ASE_UMPAN = ['/feed', '/sitemap.xml'];

self.addEventListener('install', (peristiwa) => {
    peristiwa.waitUntil(
        (async () => {
            const cache = await caches.open(NAMA.pracache);

            await Promise.all(PRACACHE.map(async (path) => {
                const permintaan = new Request(path, { credentials: 'same-origin' });
                const res = await fetch(permintaan).catch(() => null);

                if (bolehDisimpan(res)) {
                    await cache.put(permintaan, await beriCap(res));
                }
            }));

            return self.skipWaiting();
        })()
    );
});

self.addEventListener('activate', (peristiwa) => {
    peristiwa.waitUntil(
        (async () => {
            const kunci = await caches.keys();
            await Promise.all(kunci.filter((k) => SEMUA_NAMA.indexOf(k) === -1).map((k) => caches.delete(k)));
            return self.clients.claim();
        })()
    );
});

self.addEventListener('fetch', (peristiwa) => {
    const permintaan = peristiwa.request;

    if (permintaan.method !== 'GET') {
        return; // NetworkOnly: POST/PUT tidak pernah disentuh cache.
    }

    const url = new URL(permintaan.url);

    if (!samaAsal(url) || permintaan.headers.has('X-Livewire')) {
        return; // lintas origin & pembaruan Livewire: tidak pernah ditulis
    }

    const path = url.pathname;

    // Denylist. Tidak memanggil respondWith = request berjalan ke jaringan
    // apa adanya, tanpa penulisannya ke cache.
    if (
        path === '/sw.js'
        || path.indexOf('/livewire') === 0
        || /^(?:\/admin|\/api|\/login|\/logout|\/register|\/private-infomugi)(?:\/|$)/.test(path)
    ) {
        return;
    }

    if (permintaan.mode === 'navigate' || permintaan.destination === 'document') {
        peristiwa.respondWith(navigasi(permintaan));
        return;
    }

    if (path.indexOf('/build/assets/') === 0) {
        peristiwa.respondWith(cacheFirst(permintaan, 'aset'));
        return;
    }

    if (path === '/vendor/livewire/livewire.js') {
        peristiwa.respondWith(swr(permintaan, 'vendor'));
        return;
    }

    if (path.indexOf('/icon/') === 0 || ASE_BRANDING.indexOf(path) !== -1) {
        peristiwa.respondWith(cacheFirst(permintaan, 'ikon'));
        return;
    }

    if (path.indexOf('/gambar/') === 0) {
        peristiwa.respondWith(cacheFirst(permintaan, 'gambar'));
        return;
    }

    if (UMPAAN_BOLEH_CACHE && ASE_UMPAN.indexOf(path) !== -1) {
        peristiwa.respondWith(networkFirst(permintaan, 'umpan'));
    }
});
