# Planning — Frontend Portal Berita `jabaristimewa.id` (Clone 100%)

> Status: Draft untuk persetujuan
> Tanggal: 22 November 2026
> Referensi utama: `portal_jabaristimewa.id.html` (3.229 baris)
> Basis proyek: Laravel 11 + Livewire 3 + Tailwind CSS 3 (Vite) + SQLite/MySQL CMS starterkit

---

## 1. Keputusan Arsitektur

| Aspek | Keputusan |
|---|---|
| Basis implementasi | **Livewire + CMS existing** — artikel dibaca dari model `Berita`, kategori dari `KategoriBerita`, konten dikelola dari admin |
| Struktur halaman | **Hybrid** — beranda memakai modal reader persis referensi, plus route `/berita/{slug}` dengan tampilan reader yang sama untuk SEO/share link |
| Sumber data | **Seed DB** — 14 artikel, 9 kategori, 3 video spotlight, 6 shorts, 5 wilayah, 5 kota cuaca |
| Aset & build | Tailwind via **Vite** (bukan CDN), Lucide via npm (`lucide`), font Google Fonts (Plus Jakarta Sans + Playfair Display), CSS/JS portal terpisah agar tidak merusak admin |
| State interaktif | Livewire untuk data/filter, Alpine untuk buka-tutup overlay, vanilla JS untuk TTS, progress bar, carousel, ticker, localStorage |
| Saved / reaksi / komentar | **localStorage** (`ji_saved_v2`, `ji_reactions_v2`, `ji_comments_v2`) — identik dengan referensi, tanpa backend |
| Video | Mock playback state (thumbnail + progress bar + play/pause) seperti referensi, bukan file video asli |

---

## 2. Inventaris Referensi (Source of Truth)

### 2.1 Design tokens
```
forest:  DEFAULT #13522D | dark #0E3D22 | hover #1A6B3C | charcoal #09120D | card #111F17 | border #1D3326
gold:    DEFAULT #C5933A | light #D9A84E | tint #FBF6EC
alabaster #F6F7F5 | line #E4E8E3
font:    Plus Jakarta Sans (sans) + Playfair Display (serif)
darkMode: class (toggle persist localStorage `ji_theme_v2`)
```

### 2.2 Section & interaksi

| # | Section | Breakpoint / perilaku | Interaksi |
|---|---|---|---|
| 1 | Top utility bar `#0E3D22` | tinggi 28px mobile / 36px desktop | tanggal, badge TERKINI, ticker marquee (pause on hover), cuaca Bandung, toggle dark mode |
| 2 | Sticky header | 52px mobile / 64px desktop, `backdrop-blur` | logo SVG `Ji`, search trigger, bookmark badge, CTA Lapor Jabar, nav kategori scroll horizontal (38px mobile) |
| 3 | Trending bar | satu baris scroll-x | chips topik dari data trending |
| 4 | Hero carousel + Terpopuler | 8/4 kolom desktop, stack mobile | autoplay 6 detik, prev/next, dots, pause; 3 sub-headline; Terpopuler top 5 dengan numeral outline |
| 5 | ISTIMEWA+ spotlight | 7/5 kolom, min-h 340px desktop | ganti video via 3 thumbnail, modal video |
| 5b | Jabar Shorts | carousel horizontal 124px/158px | scroll tombol desktop, modal 9:16 (like, share, step naik/turun) |
| 6 | Feed berita | 8/4 kolom, sidebar sticky top-28 | tab Semua/Terbaru/Pilihan Editor, filter wilayah, view list/grid, skeleton shimmer, load more, empty state |
| 6b | Sidebar | Persib + klasemen, cuaca/AQI 5 kota, 27 kab/kota, Lapor Jabar inline | tab kota cuaca, chip wilayah, upload preview foto |
| 7 | Footer | 2 kolom mobile / 12 kolom desktop | jaringan wilayah, redaksi, kantor, sosial (toast), pb-20 mobile untuk bottom nav |
| 8 | Bottom nav mobile | 58px fixed, 5 item | Beranda, Populer, Shorts, Wilayah, Simpan |
| 9 | Overlay | 7 modal/sheet | search (shortcut `/`), saved drawer, region sheet, reader artikel, video, shorts, citizen report, toast |

### 2.3 Dataset referensi
- 14 artikel (`art-1..14`): judul, kategori editorial, wilayah, waktu, read time, views, `editorPick`, `heroFeatured`, penulis, excerpt, gambar, caption, `pullQuote`, tags, 4 paragraf body.
- Kategori editorial: `BANDUNG RAYA`, `JABAR NEWS`, `PERSIB & BOLA`, `EKONOMI & UMKM`, `WISATA & KULINER`, `TEKNO`, `CEK FAKTA`, `PEMERINTAHAN`.
- Nav kategori: `HOME`, `BANDUNG RAYA`, `JABAR NEWS`, `PERSIB & BOLA`, `EKONOMI`, `WISATA & KULINER`, `TEKNOLOGI`, `CEK FAKTA`, `ISTIMEWA+` (dengan alias filter `EKONOMI→EKONOMI & UMKM`, `TEKNOLOGI→TEKNO`).
- 5 wilayah: Bandung Raya, Priangan Timur, Bodebek, Pantura, Ciayumajakuning.
- 3 video spotlight, 6 shorts 9:16, 5 kota cuaca + AQI, 7 trending tag, klasemen mini Persib 4 tim.

---

## 3. Pemetaan Data & Skema Database

### 3.1 Kolom tambahan `media_berita`
Migration additive (tanpa mengubah kolom lama):

| Kolom | Tipe | Kegunaan |
|---|---|---|
| `wilayah` | string(50) nullable, index | filter wilayah (Bandung Raya, dst.) |
| `status_headline` | boolean default false | kandidat hero carousel |
| `status_pilihan_editor` | boolean default false | tab "Pilihan Editor" |
| `kutipan` | text nullable | pull quote di reader |
| `tag` | json nullable | tag artikel + pencarian |

Kolom lama yang dipakai: `judul`, `slug`, `ringkasan` (excerpt), `isi_konten` (body HTML), `gambar_utama`, `keterangan_gambar`, `jumlah_dilihat`, `status_unggulan`, `tanggal_publikasi`, `kategori_id`, `penulis_id`.

### 3.2 Tabel baru
```
portal_video
  id uuid, tipe enum('spotlight','short'), tag, judul, deskripsi,
  thumbnail, durasi, jumlah_tayangan, urutan, status_aktif, timestamps

portal_wilayah
  id uuid, nama unique, cakupan (daftar kab/kota), urutan, status_aktif, timestamps
```

### 3.3 Konfigurasi statis (`config/portal.php`)
- `weather` — 5 kota: suhu, kondisi, kelembapan, angin, AQI, label/color.
- `standings` — klasemen mini 4 tim + jadwal terakhir/berikutnya.
- `trending` — 7 tag.
- `nav_categories` — 9 item + alias filter.
- `regions` — 5 grup (fallback bila tabel kosong).

### 3.4 Seeder
`database/seeders/PortalSeeder.php` (idempotent `updateOrCreate`):
1. KategoriBerita 9 entri.
2. Penulis (Deden Kurniawan, Gilang Pratama, dst.).
3. 14 artikel lengkap + gambar Unsplash + flags + wilayah + tag.
4. 3 spotlight + 6 shorts.
5. 5 wilayah.
6. Pengaturan situs (nama "Jabar Istimewa", tagline portal).

> Catatan: DB `.env` saat ini `mysql kormi_starterkit`. Seeder wajib idempotent dan tidak menghapus data existing. Backup DB sebelum menjalankan.

---

## 4. Struktur File Target

### 4.1 Baru
```
resources/views/components/layouts/portal.blade.php          # head, font, Vite, topbar, header, footer, bottom nav
resources/views/livewire/frontend/portal/partials/
  topbar.blade.php            header.blade.php              category-nav.blade.php
  trending-bar.blade.php      hero.blade.php                terpopuler.blade.php
  spotlight.blade.php         shorts.blade.php              feed.blade.php
  feed-card.blade.php         sidebar-persib.blade.php      sidebar-cuaca.blade.php
  sidebar-wilayah.blade.php   sidebar-lapor.blade.php       footer.blade.php
  mobile-bottom-nav.blade.php
  overlays/search.blade.php   overlays/saved-drawer.blade.php
  overlays/region-sheet.blade.php
  overlays/article-reader.blade.php
  overlays/video-modal.blade.php  overlays/shorts-modal.blade.php
  overlays/citizen-modal.blade.php overlays/toast.blade.php
resources/css/portal.css                                     # keyframes, line-clamp, scrollbar, rank numeral, shimmer, sheet
resources/js/portal.js                                       # semua interaksi client-side
database/migrations/2026_11_22_000001_add_portal_fields_to_media_berita.php
database/migrations/2026_11_22_000002_create_portal_video_dan_wilayah_tables.php
database/seeders/PortalSeeder.php
app/Models/Content/PortalVideo.php
app/Models/Content/PortalWilayah.php
config/portal.php
```

### 4.2 Diubah
```
routes/frontend.php          # route beranda/berita/detail diarahkan ke komponen portal
tailwind.config.js           # token forest/gold/alabaster/line + font serif Playfair
vite.config.js               # entry resources/css/portal.css & resources/js/portal.js
app/Livewire/Frontend/Beranda.php              # ditulis ulang sebagai orchestrator portal
resources/views/livewire/frontend/beranda.blade.php
app/Livewire/Frontend/Media/BeritaIndex.php    # query + filter portal
resources/views/livewire/frontend/media/berita-index.blade.php
app/Livewire/Frontend/Media/BeritaDetail.php   # + increment views, related, SEO meta
resources/views/livewire/frontend/media/berita-detail.blade.php
app/Models/Content/Berita.php                  # scope published/headline/editorPick/byRegion
```

### 4.3 Pembagian state

| State | Pemilik | Penyimpanan |
|---|---|---|
| kategori, wilayah, search, tab, viewMode, visibleCount | Livewire prop (+ query string di `/berita`) | URL / komponen |
| heroIndex, autoplay, active spotlight/short, current city | Alpine / JS | memori |
| theme | JS | localStorage `ji_theme_v2` |
| savedIds, reactions, comments, reader font | JS | localStorage |
| artikel modal aktif | Livewire prop `activeArticleId` | komponen |
| toast | JS global | memori |

---

## 5. Rute & Halaman

```php
Route::get('/', Beranda::class)->name('beranda');            // portal homepage (clone)
Route::get('/berita', BeritaIndex::class)->name('berita');   // listing penuh + filter/pagination
Route::get('/berita/{slug}', BeritaDetail::class)->name('berita.detail'); // full page reader
```

- Beranda: seluruh section + modal reader.
- `/berita`: chrome portal + feed lengkap (filter kategori/wilayah/search, grid/list, pagination Livewire).
- `/berita/{slug}`: layout artikel full-page dengan visual reader modal (breadcrumb, meta, gambar, body, tag, reaksi, komentar, berita terkait) + `<meta>` OG + JSON-LD `NewsArticle`.
- Route lain (`/kontak`, `/galeri`, `/unduhan`) tetap memakai layout lama pada fase ini.

---

## 6. Fase Implementasi

### Fase 0 — Fondasi tema (fondasi wajib duluan)
1. Tambah token warna/font di `tailwind.config.js`.
2. Buat `portal.css` (ticker, rank numeral, shimmer, line-clamp, no-scrollbar, sheet transition, header scrolled) dan `portal.js` (init tema, Lucide, helper toast).
3. Buat `layouts/portal.blade.php` + entry Vite.
4. **Acceptance:** `npm run build` sukses, halaman kosong tampil dengan background/font/dark mode benar, admin tidak terpengaruh.

### Fase 1 — Data layer
1. Migration kolom `media_berita` + tabel `portal_video`, `portal_wilayah`.
2. Model + scope query + `config/portal.php`.
3. `PortalSeeder` (14 artikel, 3 spotlight, 6 shorts, 5 wilayah, 5 kota, kategori, penulis).
4. **Acceptance:** `artisan migrate` + seed sukses, data tampil via tinker, tidak ada duplikasi saat seed ulang.

### Fase 2 — Chrome & navigasi
1. Topbar: tanggal live, ticker 6 berita terbaru + pause hover, cuaca, toggle tema.
2. Header: logo SVG `Ji`, search trigger (`/`), badge saved, CTA Lapor Jabar, nav kategori sticky + state aktif.
3. Bottom nav mobile 5 item, back-to-top, footer 4 kolom.
4. **Acceptance:** sticky/scroll state, dark mode persist, nav memfilter feed, badge sinkron localStorage.

### Fase 3 — Section beranda
1. Trending bar.
2. Hero carousel (autoplay 6s, pause, prev/next, dots, 3 sub-headline).
3. Terpopuler top 5 (numeral outline).
4. Spotlight 7/5 + playlist switcher; Jabar Shorts carousel.
5. Feed: tab, wilayah, list/grid, skeleton shimmer, load more 6 per klik, empty state.
6. Sidebar: Persib/klasemen, cuaca 5 kota (tab desktop, strip mobile), chip wilayah, Lapor Jabar inline + preview foto.
7. **Acceptance:** parity visual desktop/mobile, semua data dari DB/config, filter bekerja, empty state muncul saat tidak ada hasil.

### Fase 4 — Overlay & interaksi
1. Search overlay: live search, chip populer, Enter → terapkan ke feed, Esc/klik luar menutup.
2. Saved drawer (sheet mobile / slide-over desktop) + hapus item.
3. Region sheet mobile.
4. Reader modal: progress bar baca, A-/A+, TTS `id-ID` (play/pause/stop), bookmark, copy link, share WhatsApp, reaksi 4 jenis, komentar (localStorage), berita terkait.
5. Video modal + shorts modal 9:16 (like, share, step).
6. Citizen modal + form inline desktop (validasi + preview + toast).
7. Toast system.
8. **Acceptance:** semua overlay bisa dibuka/tutup tanpa scroll body bocor, shortcut `/`, tidak ada error console, data saved/reaksi/komentar bertahan setelah reload.

### Fase 5 — Hybrid routes & SEO
1. `/berita` listing penuh dengan query string filter + pagination.
2. `/berita/{slug}` full-page reader, increment `jumlah_dilihat`, related by kategori/wilayah, meta OG/Twitter + JSON-LD.
3. Pastikan modal beranda membuka artikel yang sama dan tombol share mengarah ke URL slug asli.
4. **Acceptance:** direct link artikel 200, metadata benar, modal dan halaman konsisten.

### Fase 6 — QA parity
Checklist manual (375 / 768 / 1440 px, light & dark):
- [ ] Topbar, header, nav tidak overflow horizontal.
- [ ] Ticker mulus, pause saat hover.
- [ ] Hero autoplay berhenti saat tab tidak aktif.
- [ ] Feed filter kombinasi kategori + wilayah + search + tab akurat (termasuk alias EKONOMI/TEKNOLOGI).
- [ ] Saved badge desktop & mobile sinkron.
- [ ] Reader: progress, font size, TTS, share, komentar.
- [ ] Footer & bottom nav tidak menutupi konten terakhir.
- [ ] `npm run build` bersih; route `/`, `/berita`, `/berita/{slug}` 200.
- [ ] Admin panel tetap normal (regresi tema).

---

## 7. Risiko & Mitigasi

| Risiko | Mitigasi |
|---|---|
| Konflik token dengan tema admin (`idds`, Basic/Hostinger) | Portal hanya menambah token baru (`forest`, `gold`, dst.) + CSS/JS terpisah; tidak mengubah style admin |
| Tailwind CDN config tidak port 1:1 | Semua warna/font didefinisikan eksplisit di `tailwind.config.js`; arbitrary value dipertahankan |
| Lucide icon hilang setelah Livewire morph | `lucide.createIcons()` dipanggil ulang pada `livewire:navigated` & hook `morph.updated` |
| Seeder menimpa data CMS existing | `updateOrCreate` berbasis slug/id, tanpa truncate; backup DB dulu |
| Gambar Unsplash eksternal | `loading="lazy"`, rasio aspek tetap, fallback gambar lokal |
| TTS tidak tersedia di semua browser | Deteksi `speechSynthesis`, sembunyikan/tampilkan toast bila tidak didukung |
| Performa banyak section | Eager-load relasi, `wire:key`, batasi query per widget, cache config statis |
| Modal vs full-page reader duplikasi markup | Satu partial `article-reader` dipakai modal dan halaman detail (mode `modal`/`page`) |
| Komentar/hilang saat pindah device | Diterima pada fase 1 (localStorage, sesuai referensi); DB komentar masuk backlog |

---

## 8. Di Luar Scope Fase 1

- CRUD admin untuk `portal_video`, `portal_wilayah`, laporan warga.
- Komentar & reaksi tersimpan di database + moderasi.
- API cuaca BMKG real-time dan data klasemen live.
- Pemutaran file video asli / integrasi YouTube.
- Redesain halaman `/kontak`, `/galeri`, `/unduhan` ke tema portal.
- Autentikasi pembaca, push notification, newsletter.

---

## 9. Definition of Done

1. Beranda, `/berita`, dan `/berita/{slug}` tampil identik dengan referensi di mobile & desktop, light & dark.
2. Seluruh interaksi pada tabel section 2.2 berfungsi.
3. Konten berasal dari DB (bukan hardcoded), dapat dikelola dari admin existing.
4. Build Vite bersih, tidak ada regresi pada admin dan halaman frontend lama.
5. Semua route utama merespons 200 dan share link artikel valid.

---

## 10. Langkah Eksekusi Berikutnya

Setelah planning disetujui:
1. Fase 0 + 1 (fondasi tema & data) — menghasilkan halaman beranda kosong bertema + data siap.
2. Fase 2 + 3 (chrome & section beranda) — hasil visual utama.
3. Fase 4 + 5 (overlay & route hybrid) — hasil fungsional penuh.
4. Fase 6 (QA parity) — penyelesaian.
