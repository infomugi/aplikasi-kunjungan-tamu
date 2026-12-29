// Dropdown dengan pencarian untuk x-kunjungan.pilih. <select> asli tetap menjadi sumber nilai
// dan pilihan, jadi wire:model, optgroup, dan validasi bekerja seperti biasa.
const rapikan = (teks) => teks.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').trim();

window.pilihCari = (model) => ({
    buka: false,
    cari: '',
    aktif: 0,
    versi: 0,
    gaya: '',
    label: '',

    init() {
        const select = this.$refs.select;
        this.label = select.getAttribute('aria-label') || document.querySelector(`label[for="${CSS.escape(select.id)}"]`)?.textContent.trim() || '';
        // Livewire mengganti pilihan dan atribut disabled tanpa memicu event.
        this.pengamat = new MutationObserver(() => this.versi++);
        this.pengamat.observe(select, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['disabled', 'value'] });
        this.geser = () => this.buka && this.letakkan();
        window.addEventListener('scroll', this.geser, true);
        window.addEventListener('resize', this.geser);
        this.$watch('cari', () => { this.aktif = 0; });
    },

    destroy() {
        this.pengamat?.disconnect();
        window.removeEventListener('scroll', this.geser, true);
        window.removeEventListener('resize', this.geser);
    },

    get mati() {
        this.versi;
        return this.$refs.select.disabled;
    },

    get semua() {
        this.versi;
        return [...this.$refs.select.options].map((o) => ({
            nilai: o.value,
            teks: o.textContent.trim(),
            kelompok: o.parentElement.tagName === 'OPTGROUP' ? o.parentElement.label : '',
        }));
    },

    get nilai() {
        return String(this.$wire.$get(model) ?? '');
    },

    get terpilih() {
        return this.semua.find((o) => o.nilai === this.nilai) ?? this.semua[0] ?? { nilai: '', teks: '' };
    },

    get hasil() {
        const kata = rapikan(this.cari).split(/\s+/).filter(Boolean);
        if (!kata.length) return this.semua;
        return this.semua.filter((o) => o.nilai !== '' && kata.every((k) => rapikan(`${o.teks} ${o.kelompok}`).includes(k)));
    },

    letakkan() {
        const k = this.$refs.tombol.getBoundingClientRect();
        const bawah = window.innerHeight - k.bottom - 12;
        const atas = k.top - 12;
        const keAtas = bawah < 260 && atas > bawah;
        const tinggi = Math.min(320, Math.max(160, keAtas ? atas : bawah));
        const lebar = Math.min(Math.max(k.width, 240), window.innerWidth - 16);
        const kiri = Math.max(8, Math.min(k.left, window.innerWidth - lebar - 8));
        this.gaya = `left:${kiri}px;width:${lebar}px;max-height:${tinggi}px;` + (keAtas ? `bottom:${window.innerHeight - k.top + 4}px;top:auto` : `top:${k.bottom + 4}px;bottom:auto`);
    },

    tampilkan(awal = '') {
        if (this.mati || this.buka) return;
        this.cari = awal;
        this.letakkan();
        this.$refs.panel.showPopover();
        this.buka = true;
        this.$nextTick(() => {
            this.aktif = awal ? 0 : Math.max(0, this.hasil.findIndex((o) => o.nilai === this.nilai));
            this.$refs.cari.focus({ preventScroll: true });
            this.gulir();
        });
    },

    tutup(fokus = true) {
        if (!this.buka) return;
        this.buka = false;
        this.$refs.panel.hidePopover();
        if (fokus) this.$refs.tombol.focus({ preventScroll: true });
    },

    pindah(langkah) {
        if (!this.hasil.length) return;
        this.aktif = (this.aktif + langkah + this.hasil.length) % this.hasil.length;
        this.$nextTick(() => this.gulir());
    },

    gulir() {
        this.$refs.daftar.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' });
    },

    ambil(pilihan) {
        if (!pilihan) return;
        const select = this.$refs.select;
        const berubah = select.value !== pilihan.nilai || this.nilai !== pilihan.nilai;
        this.tutup();
        if (!berubah) return;
        select.value = pilihan.nilai;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
    },

    // Mengetik saat tombol terfokus langsung membuka pencarian.
    ketik(e) {
        if (e.key.length === 1 && e.key !== ' ' && !e.ctrlKey && !e.metaKey && !e.altKey) {
            e.preventDefault();
            this.tampilkan(e.key);
        }
    },
});
