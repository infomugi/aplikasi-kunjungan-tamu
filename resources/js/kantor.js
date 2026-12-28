/**
 * Kantor Agent 3D — lapisan interaksi denah (/admin/kantor-agent).
 *
 * Geometri dan animasi sepenuhnya CSS; file ini hanya menyediakan state Alpine
 * (jam simulasi, zoom, geser, tema, sheet) yang dibaca Blade.
 */

const KUNCI_MODE = 'kantor-mode';
const ZOOM_MIN = 0.6;
const ZOOM_MAX = 3;
const ZOOM_LANGKAH = 0.1;
const PAN_BATAS = 720;
const DETIK_POLL = 4;

/**
 * Batas bawah skala pas-kanvas. Di bawah nilai ini meja (132x118 px) jadi terlalu
 * kecil untuk diklik/dibaca, jadi pada layar sempit denah boleh terpotong dan
 * pengguna menggesernya — bukan mengecilkan gedung sampai label tak terbaca.
 */
const ZOOM_DASAR_MIN = 0.42;
const ZOOM_DASAR_MARJIN = 0.98;
const ZOOM_DASAR_BAKAR = { w: 1152, h: 852 };

/** Di bawah skala efektif ini jarak antar meja lebih sempit dari pelat nama. */
const SKALA_PADAT = 0.8;

const penjepit = (nilai, min, max) => Math.min(max, Math.max(min, nilai));

const pengalihWaktu = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    hourCycle: 'h23',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
});

/** Format "21:04:31" — sama dengan teks yang dirender Blade supaya tidak berubah saat JS mengambil alih. */
const jamWIB = (tanggal) => {
    const bagian = pengalihWaktu.formatToParts(tanggal).reduce((acc, b) => {
        acc[b.type] = b.value;

        return acc;
    }, {});

    return `${bagian.hour}:${bagian.minute}:${bagian.second}`;
};

/**
 * State simulasi dimiliki Livewire; Blade menuliskannya sebagai atribut `data-kantor-*`
 * pada root. Jam layar diambil dari sana, BUKAN dari argumen x-data: ekspresi x-data
 * yang berubah tiap bingkai membuat Alpine membangun ulang komponennya sehingga zoom,
 * geseran, dan sheet mobile ikut ter-reset tiap poll. Dengan atribut data, nilai hanya
 * berubah saat server mengirim bingkai baru dan jeda/ubah kecepatan langsung terlihat.
 * Argumen `cfg` tetap diterima sebagai cadangan (penyematan/ujian), bukan jalur utama.
 */
const KUNCI_DOM = ['data-kantor-tick', 'data-kantor-dijeda', 'data-kantor-kecepatan', 'data-kantor-detik', 'data-kantor-anchor'];

window.kantorPantau = function (cfg = {}) {
    return {
        mode: (() => {
            const simpan = localStorage.getItem(KUNCI_MODE);

            if (simpan === 'light' || simpan === 'dark') {
                return simpan;
            }

            return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        })(),
        zoom: 1,
        panX: 0,
        panY: 0,
        menyeret: false,
        sheet: false,

        tickLayar: Number(cfg.tick ?? 0),
        detikPerTick: Number(cfg.detikPerTick ?? DETIK_POLL),
        dijeda: Boolean(cfg.dijeda),
        kecepatan: Number(cfg.kecepatan ?? 1),
        anchorMs: Number.isNaN(Date.parse(cfg.anchor ?? '')) ? Date.now() : Date.parse(cfg.anchor),

        waktuSinkron: performance.now(),
        tickServer: Number(cfg.tick ?? 0),
        pengatur: null,
        pengamat: null,
        pengamatUkuran: null,
        zoomDasar: 1,

        /**
         * Alpine 3 build ini tidak menyediakan magic `$cleanup`, jadi pembongkaran
         * dipasang pada titik yang benar-benar ada: `pagehide` (tutup tab / reload)
         * dan `livewire:navigating` (layout admin memakai wire:navigate, jadi komponen
         * ini bisa dibuang tanpa reload). Tanpa itu interval jam berjalan dua kali.
         */
        mulai() {
            this.tempel(this.bacaDom());
            this.sinkronDariDom();
            this.pantauUkuran();

            const bongkar = () => this.bongkar();
            window.addEventListener('pagehide', bongkar, { once: true });
            window.addEventListener('livewire:navigating', bongkar, { once: true });
        },

        bongkar() {
            this.pengamat?.disconnect();
            this.pengamat = null;
            this.pengamatUkuran?.disconnect();
            this.pengamatUkuran = null;
            this.hentikanDetik();

            // Tinggalkan <html> bersih bila komponen dibuang lewat wire:navigate.
            document.documentElement.style.removeProperty('--k-zoom-dasar');
            document.documentElement.removeAttribute('data-kantor-padat');
        },

        /**
         * Denah punya ukuran tetap (1152x852 px pada zoom dasar 1) sedangkan kanvas
         * adalah kolom ~65% dari konten admin — di 1440px hanya ±625px lebarnya.
         * Tanpa penyesuaian, kuku kiri-kanan lantai terpotong `overflow:hidden` dan
         * meja di tepinya tidak bisa disentuh pointer. Jadi skala dasar dihitung dari
         * kotak kanvas sungguhan, bukan dari lebar jendela: media query CSS hanya
         * cadangan sebelum JS jalan. Sekaligus menandai root `data-kantor-padat`
         * bila skala efektif kecil, supaya pelat meja cukup menampilkan inisialnya.
         */
        pantauUkuran() {
            const kanvas = this.$el?.querySelector('.kantor-viewport');

            if (!kanvas || typeof ResizeObserver === 'undefined') {
                return;
            }

            this.pengamatUkuran = new ResizeObserver(() => this.sesuaikanSkala());
            this.pengamatUkuran.observe(kanvas);
            this.sesuaikanSkala();
        },

        sesuaikanSkala() {
            const akar = this.$el;
            const kanvas = akar?.querySelector('.kantor-viewport');
            const panggung = kanvas?.querySelector('.kantor-stage');

            if (!akar || !kanvas || !panggung) {
                return;
            }

            const lebar = panggung.offsetWidth || ZOOM_DASAR_BAKAR.w;
            const tinggi = panggung.offsetHeight || ZOOM_DASAR_BAKAR.h;
            const muat = Math.min(kanvas.clientWidth / lebar, kanvas.clientHeight / tinggi);

            if (!Number.isFinite(muat) || muat <= 0) {
                return;
            }

            this.zoomDasar = Number(penjepit(muat * ZOOM_DASAR_MARJIN, ZOOM_DASAR_MIN, 1).toFixed(3));

            /* Ditulis pada <html>, bukan pada .kantor-root: morph Livewire tiap poll
               menyusun ulang atribut style root (milik binding Alpine) dan membuang
               atribut yang ditambah client. Bukti: setelah 1 poll `--k-zoom-dasar`
               kembali 1 dan data-kantor-padat hilang. Di <html> nilai ini aman dan
               tetap terbaca lewat inheritance. */
            const target = document.documentElement;
            target.style.setProperty('--k-zoom-dasar', String(this.zoomDasar));

            if (this.zoomDasar * this.zoom < SKALA_PADAT) {
                target.setAttribute('data-kantor-padat', '1');
            } else {
                target.removeAttribute('data-kantor-padat');
            }
        },

        sinkronDariDom() {
            this.pengamat = new MutationObserver(() => this.tempel(this.bacaDom()));
            this.pengamat.observe(this.$el, { attributes: true, attributeFilter: KUNCI_DOM });
        },

        /** Atribut `data-kantor-*` dari root adalah sumber kebenaran; `cfg` hanya cadangan bingkai pertama. */
        bacaDom() {
            const b = this.$el?.dataset ?? {};

            return {
                tick: Number(b.kantorTick ?? cfg.tick ?? 0),
                dijeda: b.kantorDijeda === '1' || (b.kantorDijeda === undefined && Boolean(cfg.dijeda)),
                kecepatan: Number(b.kantorKecepatan ?? cfg.kecepatan ?? 1),
                detikPerTick: Number(b.kantorDetik ?? cfg.detikPerTick ?? DETIK_POLL),
                anchor: b.kantorAnchor ?? cfg.anchor ?? '',
            };
        },

        tempel(baru) {
            if (!baru) {
                return;
            }

            cfg = baru;
            this.detikPerTick = Number(baru.detikPerTick ?? this.detikPerTick);
            this.dijeda = Boolean(baru.dijeda);
            this.kecepatan = Number(baru.kecepatan ?? this.kecepatan);

            const anchor = Date.parse(baru.anchor ?? '');

            if (!Number.isNaN(anchor)) {
                this.anchorMs = anchor;
            }

            const tick = Number(baru.tick ?? this.tickServer);

            if (tick >= this.tickServer) {
                this.tickServer = tick;
                this.waktuSinkron = performance.now();
            }

            this.hentikanDetik();
            this.jalankanDetik();
        },

        /**
         * Jam dianimasikan di antara dua poll supaya detik bergerak mulus walau
         * state Livewire hanya maju tiap 4 detik. Batas drift satu jendela poll
         * membuat tab yang di-throttle tidak mengejar selamanya.
         */
        jalankanDetik() {
            if (this.dijeda || this.pengatur) {
                return;
            }

            const maju = () => {
                const detik = Math.min((performance.now() - this.waktuSinkron) / 1000, DETIK_POLL);
                this.tickLayar = this.tickServer + (detik * this.kecepatan) / DETIK_POLL;
            };

            this.pengatur = window.setInterval(maju, 250);
        },

        hentikanDetik() {
            if (!this.pengatur) {
                return;
            }

            window.clearInterval(this.pengatur);
            this.pengatur = null;
        },

        jamTeks() {
            const total = this.anchorMs + this.tickLayar * this.detikPerTick * 1000;

            return jamWIB(new Date(total));
        },

        gantiMode() {
            this.mode = this.mode === 'dark' ? 'light' : 'dark';
            localStorage.setItem(KUNCI_MODE, this.mode);
        },

        zoomLebih() {
            this.zoom = Number(penjepit(this.zoom + ZOOM_LANGKAH, ZOOM_MIN, ZOOM_MAX).toFixed(2));
            this.sesuaikanSkala();
        },

        zoomKurang() {
            this.zoom = Number(penjepit(this.zoom - ZOOM_LANGKAH, ZOOM_MIN, ZOOM_MAX).toFixed(2));
            this.sesuaikanSkala();
        },

        zoomReset() {
            this.zoom = 1;
            this.panX = 0;
            this.panY = 0;
            this.sesuaikanSkala();
        },

        zoomRoda(kejadian) {
            this.zoom = Number(
                penjepit(this.zoom - Math.sign(kejadian.deltaY) * ZOOM_LANGKAH, ZOOM_MIN, ZOOM_MAX).toFixed(2),
            );
            this.sesuaikanSkala();
        },

        mulaiSeret(kejadian) {
            if (kejadian.button !== 0 || kejadian.target.closest('input')) {
                return;
            }

            this.menyeret = true;
            this.sumber = { x: kejadian.clientX, y: kejadian.clientY, panX: this.panX, panY: this.panY };
            try {
                kejadian.currentTarget.setPointerCapture?.(kejadian.pointerId);
            } catch {
                // Pointer sintetis (ujian/peranti asistif) tidak punya id aktif: abaikan, geser tetap jalan.
            }
        },

        geser(kejadian) {
            if (!this.menyeret || !this.sumber) {
                return;
            }

            this.panX = penjepit(this.sumber.panX + kejadian.clientX - this.sumber.x, -PAN_BATAS, PAN_BATAS);
            this.panY = penjepit(this.sumber.panY + kejadian.clientY - this.sumber.y, -PAN_BATAS, PAN_BATAS);
        },

        lepasSeret() {
            this.menyeret = false;
            this.sumber = null;
        },

        bukaSheet() {
            this.sheet = true;
        },

        /**
         * Esc menutup dua hal: sheet mobile (milik Alpine) dan panel detail
         * (milik Livewire). Panel ditutup lewat tombolnya sendiri, yang hanya
         * ada di DOM saat ada agent terpilih, jadi tidak ada request sia-sia.
         */
        tutup() {
            this.sheet = false;
            this.$el?.querySelector('[aria-label^="Tutup detail"]')?.click();
        },
    };
};
