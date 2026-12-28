# PRD — Favicon, SEO, PWA & Statistik Google Analytics yang Dapat Diatur dari Backend

**Proyek:** `kormi-starterkit-laravel` (Laravel 13.43 · Livewire 4.4 · PHP 8.4)
**Tanggal:** 2026-11-29 · **Status:** Approved for execution
**Permintaan user:** "pastikan settingan favicon, seo dll bisa di setting di backend dan bisa ada fitur PWA, dan statistik google analytics"
**Keputusan user (2026-11-29):** statistik = **injeksi gtag GA4 dari backend**; dashboard angka GA4 di admin **ditunda**. Eksekusi berlanjut sampai selesai tanpa konfirmasi tambahan.

---

## 1. Tujuan & Non-Tujuan

### 1.1 Tujuan
1. **G-1 Favicon** — Admin mengunggah favicon dari backend dan **seluruh surface publik + admin** memakainya, dengan URL yang cacheable dan tanpa kebocoran kredensial.
2. **G-2 SEO** — Pengaturan SEO global (title/description/OG image/Twitter/robots/webmaster/hreflang/sitemap/feed) dapat diubah dari backend; halaman konten yang kini tanpa meta (galeri, unduhan, kontak, landing HTML) ikut mendapat head yang benar; metadata SEO per-artikel dapat diisi editor.
3. **G-3 PWA** — Portal publik dapat dipasang sebagai aplikasi (installable): manifest, ikon, service worker, offline fallback, dapat di-*toggle* dari backend.
4. **G-4 Analytics** — GA4 measurement ID diisi dari backend dan `gtag.js` benar-benar terkirim di halaman publik; angka pada dashboard admin menjadi **data riil**, bukan rekaan.

### 1.2 Non-Tujuan (di luar run ini)
- Dashboard statistik GA4 (Google Analytics Data API, grafik sesi/pengunjung unik dari GA) → **Deferred Task D-1**, butuh kredensial service account.
- GTM, Meta Pixel, Plausible/Umami, A/B testing, consent banner hukum yang disewa konsultan.
- Perbaikan menyeluruh desain portal, migrasi ke SPA/`wire:navigate`, `ads.txt`, sitemap index multi-file.
- Perubahan struktur `sys_pengaturan_situs` (tidak diperlukan — tabel sudah key-value `longText` + `kelompok`).

### 1.3 Prinsip Desain
- **Backward compatible.** Semua kunci baru punya default yang menghasilkan perilaku visual identik dengan hari ini, kecuali pada titik yang memang cacat (favicon 0 byte, KPI fiktif).
- **Zero markup saat fitur mati.** `pwa_enabled='0'` / `analytics_enabled='0'` → tidak ada satu byte pun manifest/SW/gtag di HTML.
- **Tidak ada dependency baru.** Tidak `composer require`, tidak `npm install`. `intervention/image ^3.9` sudah ada → pakai untuk resize ikon.
- **Jangan menyentuh file yang sedang dikerjakan orang lain:** `bootstrap/app.php`, `docker/entrypoint.sh`, `docker/supervisord.conf`, `.env.example`, `app/Livewire/Backend/Kategori/KategoriKelola.php` + view-nya.

---

## 2. Baseline Faktual (hasil riset + verifikasi PM)

| # | Fakta | Bukti |
|---|---|---|
| B-1 | Settings = key-value `sys_pengaturan_situs`, accessor `PengaturanSitus::ambil/simpan/kelompok/ambilUrl` | `app/Models/Core/PengaturanSitus.php:14,23,34,49,68` |
| B-2 | Halaman settings admin = Livewire `PengaturanKelola` + view 1763 baris berbasis tab (`umum, landing, beranda, kontak, sosmed, branding, penyimpanan, whatsapp, ai, rilis`) | `app/Livewire/Backend/Pengaturan/PengaturanKelola.php`, `resources/views/livewire/backend/pengaturan/pengaturan-kelola.blade.php:49-61` |
| B-3 | Upload favicon **sudah ada** di tab `branding` (`x-form.image-upload`, rule `extensions:ico,png,jpg,jpeg,webp,svg|max:2048`) → `favicon_path` terisi | `pengaturan-kelola.blade.php:453-469`, `PengaturanKelola.php:203` |
| B-4 | **Portal publik mengabaikan setting favicon** — `<link rel="icon" href="/favicon.ico">` di-hardcode dan file fisik `public/favicon.ico` ukurannya **0 byte** (diverifikasi `ls -la`) | `resources/views/components/layouts/portal.blade.php:87` |
| B-5 | `theme-color` di-hardcode `#13522D` | `portal.blade.php:88` |
| B-6 | Head portal **sudah lengkap** & memakai kontrak `$seo[]` (title, description, canonical, robots, hreflang, OG, article:*, Twitter, RSS, JSON-LD `@graph`) | `portal.blade.php:7-25, 74-153` |
| B-7 | Nilai head banyak yang **hardcoded per komponen**: `'Jabar Istimewa — Portal Berita Jawa Barat'`, deskripsi portal; `deskripsi_situs` DB tidak pernah dibaca | `portal.blade.php:10-11`, `Beranda.php:139`, `BeritaIndex.php:220` |
| B-8 | Layout publik lain **nol meta**: `layouts/frontend.blade.php` (galeri, unduhan), `layouts/app.blade.php` (kontak). Favicon di kedua layout ini memakai `ambilUrl('favicon_path')` | `frontend.blade.php:7`, `app.blade.php:8` |
| B-9 | **Kebocoran kredensial + tidak cacheable:** `PengaturanSitus::ambilUrl()` menghasilkan S3 **signed URL 7 hari** yang menampilkan `X-Amz-Credential` (AWS Access Key ID) di `<head>`, URL berubah tiap request → tidak bisa di-cache browser/CDN, dan kadaluarsa → tidak layak untuk ikon manifest | `PengaturanSitus.php:62` → `StorageService::getUrl()` `:244-249,389-409`; diverifikasi live oleh riset |
| B-10 | `robots.txt` file statis ter-commit, **tidak ada baris `Sitemap:`**, tidak bisa diatur | `public/robots.txt` |
| B-11 | `/sitemap.xml` (cap **500** artikel) & `/feed` RSS sudah ada; canonical/sitemap memakai **host request** (`url()->current()`, `route()`), bukan `TautanPublik::basis()` → URL tunnel/staging bisa terindex | `routes/frontend.php:106-111`, `portal.blade.php:12`, `BeritaDetail.php:77` |
| B-12 | `media_berita` **tidak punya** kolom `seo_title/seo_description/seo_image/seo_robots/noindex` | grep pada `BeritaForm.php` = nihil |
| B-13 | **PWA 0%**: `/manifest.webmanifest` → HTTP 404, tidak ada SW, tidak ada ikon 192/512/maskable, `vercel.json` me-rewrite `/(.*)` ke container → rute Laravel lebih andal daripada file statis | riset; `public/build/manifest.json` = manifest Vite, bukan PWA |
| B-14 | **Analytics 0%**: tidak ada gtag/GA/GTM/Pixel sama sekali; `config/services.php` tidak punya entri google | grep `gtag\|analytics\|fbq\|pixel` = nihil |
| B-15 | Dashboard admin memakai **KPI fiktif**: `max($totalViews+…, 1250)`, `uniqueVisitors = round(raw*0.62)`, `totalSessions = round(raw*1.35)`, `engagementRate` fallback `'68.4%'`, tren `$vis = min(max($logCount*7,180),745)` | `app/Livewire/Backend/Dashboard.php:33-48,77-81` |
| B-16 | Konter riil yang tersedia: `media_berita.jumlah_dilihat` (increment tiap render, `BeritaDetail.php:21`), `media_unduhan.jumlah_unduhan`, agregat harian `media_iklan_statistik` (`IklanStatistik::catat()`, TZ `iklan_tz_pelaporan`), `sys_log_aktivitas` | riset §D |
| B-17 | `/api/v1/pengaturan` mengembalikan **semua** kunci kecuali blocklist eksplisit + prefix `storage_` + regex `_(api_key\|password\|token\|secret)$` → kunci sensitif baru **wajib** masuk daftar tersembunyi | `routes/api.php:16-38` |
| B-18 | `docker/entrypoint.sh:31` menjalankan **`php artisan migrate --force` (bare)** saat container start, dan `migrate:status` menunjukkan migration awal berstatus *Pending* (DB hasil import) → **setiap migration baru WAJIB idempoten**, dan penerapan lokal hanya boleh `migrate --path` | `docker/entrypoint.sh:31`, `php artisan migrate:status` |
| B-19 | Baseline test hijau terkendali: `php artisan test tests/Feature/PublicRoutesTest.php` → 2 passed. `phpunit.xml` memakai `sqlite :memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array` → rute manifest/SW/robots bisa diuji in-process tanpa DB nyata | output aktual riset |
| B-20 | `tailwind.config.js` sudah meng-scane `./app/Livewire/**/*.php`; kelas Tailwind baru tidak muncul sampai `npm run build`; `public/build` di-gitignore dan direbuild di image | `tailwind.config.js:5-15`, `.gitignore:3`, `Dockerfile.vercel:56-75` |
| B-21 | Konvensi proyek: kolom/method **Bahasa Indonesia**, pembungkus setting = `const` kunci + `const KELOMPOK` + accessor statis dengan semantik "baris tidak ada = ON, literal `'0'` = OFF", class PascalCase → view kebab-case, tab baru harus dirender **di dalam akar `<div>` Livewire** (Blade setelah akar tidak pernah di-morph) | `app/Support/BlokBeranda.php:12-35`, `pengaturan-kelola.blade.php` (file berakhir di `</form></div>`) |
| B-22 | `wire:navigate` dipakai luas di admin, **praktis tidak dipakai di portal** → portal = MPA penuh, pageview GA standar aman tanpa hook SPA | `tema/basic.blade.php:324,403`, `portal.blade.php` (tanpa wire:navigate) |
| B-23 | Gating: rute `/pengaturan` memakai `peran:super-admin`; `CekPeran` = 403 untuk peran tanpa akses | `routes/backend.php:230-238`, `app/Http/Middleware/CekPeran.php` |
| B-24 | Repo sedang dirty (6 file, pekerjaan pihak lain) → diff review dihitung terhadap HEAD `783bdd4` dengan mengecualikan 6 file itu | `git status` |

---

## 3. User Story

| ID | Sebagai | Saya ingin | Sehingga | Prioritas |
|---|---|---|---|---|
| US-1 | Admin situs | mengunggah favicon & apple-touch-icon dari panel | branding konsisten di semua perangkat/tab tanpa akses file server | P0 |
| US-2 | Admin situs | mengatur title default, suffix, deskripsi, dan OG image global dari panel | hasil pencarian & share WhatsApp menampilkan brand yang benar | P0 |
| US-3 | Editor berita | mengisi SEO title/description/image & menceklis noindex per artikel | kontrol granular tanpa menyentuh kode | P1 |
| US-4 | Admin situs | mengaktifkan/nonaktifkan PWA + mengatur nama, warna tema, dan ikon | portal bisa dipasang sebagai aplikasi di HP warga | P0 |
| US-5 | Pengunjung portal | membaca halaman terakhir saat sinyal hilang dan mendapat halaman "offline" | pengalaman tidak rusak di jaringan jelek | P1 |
| US-6 | Admin situs | mengisi GA4 measurement ID dari panel | trafik portal terukur di GA4 tanpa deploy ulang | P0 |
| US-7 | Pimpinan/redaksi | melihat angka statistik yang **benar** di dashboard | keputusan berbasis data, bukan angka simulasi | P1 |
| US-8 | Auditer keamanan | memastikan kredensial storage & kode verifikasi webmaster tidak bocor | tidak ada kebocoran rahasia lewat `<head>` maupun `/api/v1/pengaturan` | P0 |

---

## 4. Kontrak Interface (FINAL — wajib dipakai persis seperti ini)

### 4.1 Kunci pengaturan baru (tabel `sys_pengaturan_situs`, tanpa perubahan skema)

**Kelompok `branding`** (melanjutkan kunci yang sudah ada):

| Kunci | Tipe | Default bila kosong | Dipakai oleh |
|---|---|---|---|
| `favicon_path` | *(sudah ada)* path disk | placeholder SVG inline | rute `/favicon.ico`, `/icon/*`, manifest |
| `favicon_updated_at` | ISO-8601 | waktu simpan favicon | cache-buster `?v=` di semua `<link rel=icon>` |
| `apple_touch_icon_path` | path disk | fall-back ke `favicon_path` | `<link rel="apple-touch-icon">` |

**Kelompok `seo`:**

| Kunci | Default | Dibaca oleh |
|---|---|---|
| `seo_title_default` | `{nama_situs} — {tagline_situs}` | `SeoSitus::titleDefault()` |
| `seo_title_suffix` | `Jabar Istimewa` | pola title index/detail (menggantikan hardcode) |
| `seo_description_default` | **`deskripsi_situs`**, lalu konstanta lama | `portal.blade.php:11` |
| `seo_og_image_path` | null → gambar pertama/hero | `og:image` default |
| `seo_og_image_width` / `seo_og_image_height` | `1200` / `630` | `og:image:width/height` |
| `seo_twitter_handle` | null | `twitter:site` |
| `seo_robots_default` | `index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1` | `portal.blade.php:13` |
| `seo_indexing` | `'1'` | gerbang `robots.txt` + `noindex` sitewide |
| `seo_webmaster_google` / `seo_webmaster_bing` / `seo_webmaster_yandex` | null | `<meta name="*-site-verification">` |
| `seo_jsonld_publisher_logo` | null → `logo_path` | schema `NewsMediaOrganization.logo` |
| `seo_hreflang` | `'1'` | baris hreflang |
| `seo_sitemap_aktif` / `seo_sitemap_maks` | `'1'` / `2000` | `/sitemap.xml` |
| `seo_feed_aktif` | `'1'` | `/feed` |
| `seo_landing_meta_inject` | `'0'` | injeksi head pada output landing HTML |

**Kelompok `pwa`:**

| Kunci | Default | Catatan |
|---|---|---|
| `pwa_enabled` | `'0'` | **OFF = tidak ada manifest, SW, link rel=manifest, atau apple meta** |
| `pwa_name` / `pwa_short_name` | `nama_situs` / `nama_situs` (dipotong ≤12) | `name`, `short_name` |
| `pwa_description` | `seo_description_default` | `description` |
| `pwa_start_url` | `/` | harus path relatif yang lolos validasi |
| `pwa_display` | `standalone` | `fullscreen\|standalone\|minimal-ui\|browser` |
| `pwa_theme_color` | `#13522D` | **menggantikan hardcode `portal.blade.php:88`** |
| `pwa_background_color` | `#FFFFFF` | validasi `#RRGGBB` |
| `pwa_icon_192_path` / `pwa_icon_512_path` / `pwa_icon_maskable_path` | null → dirender otomatis dari `favicon_path` | **URL wajib non-expiring (rute `/icon/*`, bukan `ambilUrl`)** |
| `pwa_offline_page` | `/offline` | `fallback_url` SW |
| `pwa_sw_cache_version` | `'v1'` | **auto-bump tiap kali kelompok `seo`/`pwa`/`branding`/`analytics` disimpan** |
| `pwa_ios_meta` | `'1'` | `apple-mobile-web-app-capable/status-bar-style/title` |
| `pwa_install_prompt` | `'1'` | tombol "Pasang aplikasi" non-intrusif |

**Kelompok `analytics`:**

| Kunci | Default | Catatan |
|---|---|---|
| `analytics_enabled` | `'0'` | gerbang master seluruh script GA |
| `analytics_ga4_id` | `''` | divalidasi regex `^G-[A-Za-z0-9]{4,}$` |
| `analytics_ga4_send_page_view` | `'1'` | `send_page_view` |
| `analytics_anonymize_ip` | `'1'` | `anonymize_ip: true` |
| `analytics_respect_dnt` | `'1'` | skip load bila `navigator.doNotTrack === '1'` |
| `analytics_consent_mode` | `'0'` | `'1'` → `gtag('consent','default',{analytics_storage:'denied'})` + notice sederhana |

> `analytics_gtm_id`, `analytics_ga4_property_id`, `analytics_ga4_credentials_json_path`, `analytics_ga_api_secret` **tidak diimplementasikan di run ini** (kontrak cadangan untuk D-1; bila disimpan, nama `_secret` sudah aman terhadap B-17).

### 4.2 Helper baru: `app/Support/SeoSitus.php`
Pola wajib = `BlokBeranda` (B-21): `const KELOMPOK_SEO='seo'`, `const KELOMPOK_PWA='pwa'`, `const KELOMPOK_ANALYTICS='analytics'`, konstanta nama kunci, accessor statis. Tanggung jawab:
- `titleDefault()`, `titleSuffix()`, `descriptionDefault()`, `ogImagePath()`, `robotsDefault()`, `webmasterMeta(): array`, `hreflangAktif()`, `indexingAktif()`, `sitemapAktif()`, `sitemapMaks()`
- `pwa(): array` → manifest array lengkap (satu sumber kebenaran untuk JSON manifest **dan** tag `<link>`), `pwaAktif()`, `cacheVersion()`
- `analyticsAktif(): bool` (butuh `analytics_enabled='1'` **dan** `analytics_ga4_id` valid), `analyticsConfig(): array`
- `iconUrl(string $varian, ?int $size = null): string` → **selalu** `/icon/...?v={favicon_updated_at}`, tidak pernah `ambilUrl`
- `themeColor(): string`

### 4.3 Rute publik baru (registrasi di `routes/frontend.php`, **di luar** group `frontend.aktif` supaya manifest/SW/favicon tetap layan; nama rute tercantum)

| Method | URI | Nama | Head/Catatan |
|---|---|---|---|
| GET | `/favicon.ico` | `seo.favicon` | stream `favicon_path`; tanpa setting → SVG placeholder. `Content-Type` sesuai, `Cache-Control: public, max-age=31536000, immutable` |
| GET | `/apple-touch-icon.png` | `seo.apple-touch-icon` | sama, sumber `apple_touch_icon_path` → fallback `favicon_path` |
| GET | `/icon/{varian}` (`size16\|size32\|size180\|size192\|size512\|maskable192\|maskable512`) | `seo.icon` | resize Intervention Image dari sumber; varian maskable = padding aman ~15% pada kanvas纯色; `where()` regex ketat; varian tak dikenal → 404 |
| GET | `/robots.txt` | `seo.robots` | **hapus `public/robots.txt` dari disk**; `Disallow: /admin,/admin/,/livewire,/api/` + `Sitemap: {basis()}/sitemap.xml`; bila `seo_indexing='0'` → `Disallow: /`. `no-store`? pakai `max-age=300` |
| GET | `/manifest.webmanifest` | `pwa.manifest` | JSON dari `SeoSitus::pwa()`, `Content-Type: application/manifest+json`, **404 saat `pwa_enabled='0'`** |
| GET | `/sw.js` | `pwa.sw` | JS dinamis dengan `CACHE_VERSION` tertanam, `Content-Type: text/javascript`, `Cache-Control: no-cache, no-store, must-revalidate` (agar SW baru langsung tertangkap); **404 saat nonaktif** |
| GET | `/offline` | `pwa.offline` | halaman statis ringan, tanpa query DB wajib-tahan-gagal, `no-store` |

### 4.4 Kontrak head bersama: `resources/views/components/seo/meta.blade.php`
Ekstrak blok head SEO dari `portal.blade.php` agar **portal + frontend + app** memakainya (menutup B-8). Komponen ini menghasilkan: ikon (favicon/apple/multi-size + cache-buster), `theme-color` dari `pwa_theme_color`, meta webmaster, `apple-mobile-web-app-*`, `<link rel="manifest">` (hanya saat PWA aktif), dan include `components/analytics/gtag.blade.php`. Kontrak `$seo[]` yang sudah ada **tidak berubah** (B-6) — tidak ada halaman yang perlu ditulis ulang.

### 4.5 Kolom `media_berita` (migration idempoten, B-18)
`2026_11_29_000001_add_seo_columns_to_media_berita_table.php` — tiap kolom dibungkus `if (!Schema::hasColumn(...))`, `down()` drop bersyarat:
`seo_title` string(191) nullable · `seo_description` string(320) nullable · `seo_image` string(255) nullable · `seo_robots` string(60) nullable · `noindex` boolean default false.
Semantik: kolom null = fall-back ke nilai turunan lama (`ringkasan`/`isi_konten`, `gambar_utama`), `noindex=true` → `robots` halaman jadi `noindex, follow`.

---

## 5. Kebutuhan Fungsional

### FR-FV (Favicon)
- **FR-FV-1 (P0)** — `portal.blade.php` berhenti me-hardcode `/favicon.ico` (B-4) dan memakai `SeoSitus::iconUrl()`; `layouts/frontend` dan `layouts/app` **berhenti memakai `ambilUrl()`** (B-9) dan ikut rute `/icon/*`.
- **FR-FV-2 (P0)** — Layout admin (`tema/basic`, `tema/hostinger`) dan `guest` ikut memakai URL non-expiring → **menghilangkan `X-Amz-Credential` dari `<head>`** di semua surface.
- **FR-FV-3 (P0)** — `public/favicon.ico` 0-byte diganti rute dinamis; favicon yang diunggah format apa pun (ico/png/webp/svg) tersaji dengan `Content-Type` benar.
- **FR-FV-4 (P1)** — Cache-buster `?v={favicon_updated_at}` membuat penggantian favicon terlihat setelah 1× hard reload tanpa perlu buang SW.
- **FR-FV-5 (P1)** — Tab `branding` menambah unggah apple-touch-icon + pratinjau ukuran 16/32/180; validasi & pesan error Bahasa Indonesia mengikuti pola `rules()`/`$messages()` yang ada.

### FR-SEO
- **FR-SEO-1 (P0)** — Tab **`seo`** baru di panel Pengaturan: title default, suffix, description default, OG image (unggah), Twitter handle, robots default, toggle indexing sitewide, 3 field webmaster, publisher logo, toggle hreflang/sitemap/feed, angka `seo_sitemap_maks`. Role `peran:super-admin` tidak berubah (B-23); peran non-admin tetap tidak melihat markup sama sekali.
- **FR-SEO-2 (P0)** — Head portal berhenti memakai string hardcoded: `Beranda.php:139`, `BeritaIndex.php:220`, `BeritaDetail.php:126` membaca `SeoSitus::titleSuffix()/titleDefault()/descriptionDefault()`, dengan default saat ini sebagai nilai fall-back sehingga tampilan tidak berubah bila setting kosong.
- **FR-SEO-3 (P0)** — Halaman `galeri`, `unduhan`, `kontak`, dan output landing HTML mendapat `<title>`/description/OG/canonical yang benar (B-8, FR-SEO-7 untuk landing).
- **FR-SEO-4 (P1)** — Field SEO per-artikel di form berita (kolom §4.5) + `BeritaDetail` memakai override; `x-form.seo-auditor` ikut memperhitungkan field baru (bukan hanya judul/slug/ringkasan).
- **FR-SEO-5 (P0)** — Canonical, OG url, sitemap, dan manifest memakai **`TautanPublik::basis()`**, bukan host request (B-11) → URL staging/tunnel tidak ikut terindex.
- **FR-SEO-6 (P0)** — `robots.txt` jadi rute dinamis + baris `Sitemap:` (B-10); `seo_indexing='0'` ⇒ `Disallow: /` **dan** `noindex, nofollow` sitewide.
- **FR-SEO-7 (P1)** — `seo_landing_meta_inject='1'` menyisipkan ikon + description + gtag ke output HTML landing (B-8 kasus `TampilkanLandingHalaman.php:23`); default `'0'` = perilaku persis seperti hari ini.
- **FR-SEO-8 (P1)** — `/sitemap.xml` menghormati `seo_sitemap_aktif`/`seo_sitemap_maks` (cap lama 500 → 2000), dan `/feed` menghormati `seo_feed_aktif`.
- **FR-SEO-9 (P0)** — `seo_indexing='0'` atau `seo_robots_default` bernuansa noindex **tidak boleh** mengubah area admin (sudah noindex) dan tidak boleh memblokir `/api/v1/*` yang memang butuh crawler-off.

### FR-PWA
- **FR-PWA-1 (P0)** — Tab **`pwa`** di panel Pengaturan dengan seluruh kunci §4.1; master toggle `pwa_enabled` default **mati**.
- **FR-PWA-2 (P0)** — `/manifest.webmanifest` valid (uji JSON: `name`, `short_name`, `start_url`, `scope`, `display`, `theme_color`, `background_color`, `icons[]` dengan `purpose`), `Content-Type: application/manifest+json`, **404 saat nonaktif**.
- **FR-PWA-3 (P0)** — Ikon 192/512/`any maskable` otomatis dihasilkan dari favicon/logo terunggah (Intervention Image) sehingga admin tidak wajib menyiapkan 3 file; unggahan khusus tetap menang.
- **FR-PWA-4 (P0)** — `<link rel="manifest">`, apple-touch-icon, dan `apple-mobile-web-app-*` hanya muncul saat `pwa_enabled='1'`.
- **FR-PWA-5 (P0)** — Service worker `/sw.js` dengan strategi:
  - Navigasi/HTML: **network-first**, fall-back cache → `/offline` saat gagal.
  - Aset statis (`/build/*`, `/icon/*`, `/storage/*` gambar): **stale-while-revalidate**, cap jumlah entri agar kuota aman.
  - **Never cache:** `/admin/*`, `/api/*`, `/livewire/*`, `/login`, `/register`, respons non-2xx, respons redirect (termasuk redirect `frontend.aktif`), request POST/PUT/DELETE, URL dengan `preview`/`?_` token.
  - `install` → precache shell offline saja; `activate` → hapus cache dengan versi lama + `clients.claim()`; tidak `skipWaiting()` saat install pertama agar tab terbuka tidak dibajak mendadak.
  - Registrasi hanya terjadi saat `pwa_enabled='1'` (pasang di komponen head/JS portal, memanfaatkan preseden `resources/js/app.js:505-520` bila lewat JS).
- **FR-PWA-6 (P1)** — Tombol "Pasang aplikasi" kecil (gaya flat/hairline sesuai preferensi UI user, layout mobile khusus, tidak memotong konten) dari event `beforeinstallprompt`, dismissible dan ingat pilihan di `localStorage`.
- **FR-PWA-7 (P0)** — Mengganti/menyimpan setting terkait branding/seo/pwa **auto-bump** `pwa_sw_cache_version` dan `favicon_updated_at`, sehingga cache lama tidak menyajikan favicon/manifest basi.
- **FR-PWA-8 (P1)** — Halaman `/offline` informatif (brand, tombol Coba Lagi, daftar tautan utama), tanpa dependensi DB yang bisa gagal saat koneksi buruk.

### FR-AN (Analytics — gtag saja)
- **FR-AN-1 (P0)** — Tab **`analytics`** di panel Pengaturan: `analytics_enabled`, `analytics_ga4_id` (validasi regex + `nullable`), `send_page_view`, `anonymize_ip`, `respect_dnt`, `consent_mode`. ID **tidak pernah** dimuat kembali ke properti Livewire setelah simpan (pola secret B-2 `PengaturanKelola.php:439-442`) — tampilkan "tersimpan/terisi" tanpa menampilkan nilai penuh.
- **FR-AN-2 (P0)** — Komponen `components/analytics/gtag.blade.php`: render **hanya** bila `analytics_enabled='1'` dan ID valid; memuat `https://www.googletagmanager.com/gtag/js?id=ID` async + `gtag('config', ID, {anonymize_ip, send_page_view})`. Saat kondisi tidak terpenuhi: **nol markup** (bukan disembunyikan dengan JS).
- **FR-AN-3 (P0)** — gtag **tidak** dirender di layout admin/guest dan tidak di rute `robots/manifest/sw/icon/sitemap/feed` (hindari polusi statistik + request sia-sia).
- **FR-AN-4 (P1)** — `analytics_respect_dnt='1'` → jangan load script bila `navigator.doNotTrack==='1'`; `analytics_consent_mode='1'` → `gtag('consent','default',{analytics_storage:'denied', ad_storage:'denied'})` + notice sederhana dua tombol (Terima/Tolak) yang memanggil `gtag('consent','update',…)` dan menyimpan pilihan di `localStorage`.
- **FR-AN-5 (P0)** — **Hapus KPI fiktif** `Dashboard.php:33-48,77-81` (B-15). Ganti dengan metrik riil dari `jumlah_dilihat` (total + 7 hari), `jumlah_unduhan`, impresi/klik `media_iklan_statistik`, dan hitungan konten. Kartu yang tidak bisa diukur internal (unique visitors, sessions, engagement rate) **dihapus atau diganti label** menjadi eksplisit "Statistik internal — bukan Google Analytics", plus kartu petunjuk saat GA4 aktif yang menyuruh melihat GA4 (mengarah ke D-1). Grafik tren harian memakai data riil (boleh 0), bukan `min(max(...))`.
- **FR-AN-6 (P0)** — Perbaikan B-17: `/api/v1/pengaturan` menyembunyikan `seo_webmaster_*`, seluruh `pwa_icon_*_path`/`apple_touch_icon_path`/`seo_og_image_path`/`favicon_path`/`logo_path`, serta `analytics_*` yang bersifat konfigurasi internal — cukup perluasi daftar/prefix di `routes/api.php`, **tanpa mengubah kontrak kunci yang memang publik** dan tanpa menyentuh daftar yang sudah ada.

---

## 6. Kebutuhan Non-Fungsional

| ID | Aspek | Requirement |
|---|---|---|
| NFR-1 | Keamanan | Tidak ada kredensial storage (`X-Amz-*`, access key) di HTML mana pun; tidak ada rahasia di `/api/v1/pengaturan`; upload ikon tetap tervalidasi tipe+ukuran dan disimpan di disk yang sudah diatur `PenyimpananSitus`. |
| NFR-2 | Performa | Tidak ada request eksternal阻塞 di `<head>`; gtag `async`; SW tidak menambah TTFB navigasi (network-first); ukuran `/sw.js` < 15 kB; ikon di-cache 1 tahun (`immutable`). |
| NFR-3 | Privasi | DNT & consent mode dihormati; `anonymize_ip` default ON; tidak ada cookie analytics saat `analytics_enabled='0'`. |
| NFR-4 | Kompatibilitas | Tidak ada dependency baru; Chrome/Edge/Safari iOS 16.4+ aman (SW di-skip di `file://`/browser tanpa support); portal tetap tampil identik saat semua toggle OFF; `php artisan test` lama tetap hijau (baseline 165 passed + 3 kegagalan known: teks login + 2 `ImportBeritaQueueTest` Storage-fake). |
| NFR-5 | Deploy | Semua migration idempoten (B-18) dan **aman terhadap `migrate --force` bare** di entrypoint; tidak mengubah `docker/*`; perubahan Blade ikut ter-`view:cache`; `npm run build` dijalankan bila ada kelas Tailwind baru (hati-hati: rebuild konkuren me-rename `app-*.css`). |
| NFR-6 | UI/UX | Gaya flat & bersih, hairline, tanpa overflow/clipping; copy Bahasa Indonesia; tab settings mengikuti struktur `x-form.card` yang ada; konten detail tetap halaman nyata, bukan modal baru untuk setting yang sudah inline. |
| NFR-7 | Observabilitas | `Simpan Semua Pengaturan` menampilkan flash ringkas apa yang berubah; kegagalan resize ikon tidak boleh 500 → fall-back PNG asli + log. |

---

## 7. Rencana Data & Migrasi

1. **Tidak ada migration untuk setting** (B-1): `PengaturanSitus::simpan(kunci, nilai, kelompok)` cukup; baris baru dibuat on-demand saat admin menyimpan → default di helper menangani kosong.
2. **Migration M-1** — `database/migrations/2026_11_29_000001_add_seo_columns_to_media_berita_table.php` (§4.5), idempoten per kolom.
3. Penerapan lokal **hanya**: `php artisan migrate --path=database/migrations/2026_11_29_000001_add_seo_columns_to_media_berita_table.php --force`. **DILARANG** `migrate` bare / `migrate:fresh` / `db:wipe` (B-18, DB lokal hasil import tanpa tabel migrations lengkap).
4. Tidak ada perubahan `config/*` wajib. `config/services.php` tidak disentuh (gtag murni client-side dari DB).
5. File disk yang dihapus: `public/robots.txt` dan `public/favicon.ico` (0-byte) — digantikan rute. Verifikasi `.htaccess`/nginx tidak lagi menyajikan keduanya (B-4/B-10).
6. Rollback: matikan `pwa_enabled`/`analytics_enabled` dari panel (SW lama ter-invalidate karena `sw_cache_version` & `sw.js` di-serve `no-store`; `activate` menghapus cache versi lama), kembalikan file statis dari git.

---

## 8. Acceptance Criteria (gerbang "verified")

| ID | Kriteria | Cara bukti |
|---|---|---|
| AC-1 | Setelah admin mengunggah favicon, `<link rel=icon>` di berita detail + beranda + galeri + kontak + admin mengarah ke `/icon/...?v=` dan **HTTP 200 dengan `Content-Type` gambar valid**, **tanpa** substring `X-Amz-Credential`/`X-Amz-Signature` di seluruh `<head>` | test fitur + `curl -I` + grep HTML |
| AC-2 | Ganti favicon → URL cache-buster berubah dan ikon baru terlihat di browser setelah hard reload | screenshot CDP sebelum/sesudah |
| AC-3 | `seo_title_suffix='XYZ'` ⇒ `<title>` beranda, `/berita`, dan detail artikel memakai suffix baru tanpa deploy | test + `curl` |
| AC-4 | `/berita/{slug}` dengan `seo_title`/`seo_description`/`noindex` terisi ⇒ meta ter-override; kosong ⇒ perilaku identik baseline | test fitur |
| AC-5 | `/galeri`, `/unduhan`, `/kontak` punya `title`, `description`, `canonical`, OG minimal | test fitur (assert string) |
| AC-6 | `/robots.txt` berisi `Sitemap: https://{basis}/sitemap.xml`; `seo_indexing='0'` ⇒ `Disallow: /` + `<meta name=robots content="noindex, nofollow">` sitewide | test + curl |
| AC-7 | `pwa_enabled='0'` ⇒ `GET /manifest.webmanifest` **404**, `GET /sw.js` **404**, tidak ada `rel="manifest"`/`serviceWorker` di HTML. `pwa_enabled='1'` ⇒ manifest 200 `application/manifest+json` dengan ≥3 ikon (192 any, 512 any, maskable) dan semua `/icon/*` 200 | test fitur + curl |
| AC-8 | Browser nyata: SW terdaftar (`navigator.serviceWorker.ready`), halaman bisa dibuka offline (simulasi jaringan putus via CDP) dan menampilkan `/offline`, lalu kembali online → konten fresh (bukan cache basi) | CDP + screenshot + log `evaluate_script` |
| AC-9 | `/sw.js` tidak meng-cache `/admin/*`, `/api/*`, `/livewire/*`; respons redirect & non-2xx tidak masuk cache | inspection `caches.open`/`keys()` via CDP |
| AC-10 | `analytics_enabled='0'` → nol `googletagmanager`/`gtag` di HTML publik. `='1'` + `G-TEST1234` → markup ada **dan** request keluar ke `www.googletagmanager.com/gtag/js?id=G-TEST1234` serta `ga/measurement` pageview. Admin/guest tetap nol | test + CDP network capture |
| AC-11 | `Dashboard` tidak lagi punya konstanta rekaan (`1250`, `0.62`, `1.35`, `68.4%` hilang dari source) dan angka yang tampil cocok dengan hasil query langsung | grep source + `tinker` vs screenshot |
| AC-12 | `GET /api/v1/pengaturan` **tidak** memuat `favicon_path`, `logo_path`, `seo_og_image_path`, `seo_webmaster_*`, `pwa_icon_*`, `analytics_*` | test fitur |
| AC-13 | `php artisan test` tidak menambah kegagalan baru vs baseline; suite lama (`PublicRoutesTest`, `FeedRssTest`, `BlokBerandaTest`, `AdminCmsRoutesTest`, `AdminCmsCrudTest`) hijau | output aktual |
| AC-14 | `docker/entrypoint.sh` tetap berjalan aman: migration baru idempoten — dibuktikan dengan menjalankan `migrate --force` ke-2× pada DB lokal tanpa error | output `migrate` (idempotensi) |
| AC-15 | Peran non-super-admin: `/pengaturan` 403 dan tab SEO/PWA/Analytics tidak dirender sama sekali | test fitur + login peran lain |

---

## 9. Fase, Owner, Dependensi

| Fase | Isi | Owner | Dependensi | Output |
|---|---|---|---|---|
| 0 | Riset baseline + code map + kontrak | Researcher | — | **Selesai** (laporan terverifikasi PM) |
| 1 | PRD ini + kontrak final | PM | Fase 0 | `docs/PRD-favicon-seo-pwa-analytics.md` **Selesai** |
| 2a | `SeoSitus` + 3 tab settings (`seo`,`pwa`,`analytics` di UI) + pipeline favicon/ikon + `components/seo/meta` + `robots.txt` + canonical/sitemap/feed + field SEO per-artikel (M-1) + gtag + hapus KPI fiktif + `routes/api.php` blocklist | Full-stack Engineer | PRD | Kode + migration M-1 |
| 2b | Runtime PWA: `/manifest.webmanifest`, `/sw.js` (strategi §FR-PWA-5), `/offline`, auto-bump `pwa_sw_cache_version`, registrasi SW, install prompt, apple meta, build ikon maskable | Full-stack Engineer | **2a selesai** (file bertumpuk → serial, tidak paralel) | Kode + view |
| 3 | Test fitur + QA interaksi nyata di browser (AC-1…AC-15) + screenshot | Test Engineer | 2a & 2b | Laporan bukti eksekusi |
| 4 | Review independen (completeness/correctness/impact) terhadap diff `783bdd4` | Code Reviewer | hasil test | Temuan + verdict |
| — | Revisi temuan blocking & re-verify terarah | Engineer → Test | review | Delta |
| D-1 | Dashboard statistik GA4 via Analytics Data API | (deferred) | kredensial user | follow-up |

> Catatan konkurensi: `bootstrap/app.php` & `docker/entrypoint.sh` **tidak boleh disentuh** (dirty oleh pekerjaan lain, B-24). Semua rute baru masuk `routes/frontend.php`. Diff review = `git diff 783bdd4 -- <file yang dimiliki tim>`.

---

## 10. Risiko & Mitigasi

| # | Risiko | Dampak | Mitigasi |
|---|---|---|---|
| R-1 | SW menyajikan HTML basi / menahan redirect `frontend.aktif` → portal "mati" tapi masih tampil, atau halaman admin ikut ter-cache | Tinggi | Network-first untuk navigasi, daftar never-cache eksplisit, `sw_cache_version` auto-bump, `sw.js` di-serve `no-store`, fitur default OFF, tombol matikan = hilangkan registrasi + `unregister()` |
| R-2 | `vercel.json` me-rewrite `/(.*)` ke container; `public/build` gitignored | Sedang | Semua aset PWA disajikan lewat **rute Laravel** (bukan file statis); verifikasi header `Content-Type`; jangan menaruh manifest/SW sebagai file build |
| R-3 | `entrypoint.sh` `migrate --force` bare di produksi + migration awal berstatus Pending | Tinggi | Migration idempoten bersyarat; tidak menambah file yang menyentuh tabel awal; AC-14 |
| R-4 | Favicon tersimpan di disk S3 privat; rute stream perlu akses disk | Sedang | `Storage::disk(...)->get/stream()` via service yang sudah ada; gagal baca → SVG placeholder (bukan 500); NFR-7 |
| R-5 | Konflik file dengan pekerjaan lain di repo (B-24) + rebuild Vite konkuren | Sedang | Larangan edit 6 file dirty; Engineer hanya menambah Blade/kelas yang perlu build lalu jalankan 1× `npm run build`; kabari bila `app-*.css` berganti hash |
| R-6 | Kebocoran kunci webmaster / kredensial lewat API publik | Sedang | FR-AN-6 + test AC-12 |
| R-7 | 5.0 GiB ruang disk tersisa (volume 92%) | Rendah–Sedang | Bersihkan cache view/build lama sebelum rebuild; bila build gagal, cek `df -h` dulu sebelum menuduh kode |
| R-8 | GA4 tidak terbukti "terkirim" hanya dengan grep markup | Sedang | AC-10 mewajibkan network capture nyata, bukan cek string |
| R-9 | `seo_indexing='0'` disalahartikan sebagai "portal mati" | Rendah | Copy help text tegas: hanya memengaruhi crawler, bukan akses pengunjung |
| R-10 | Perilaku `x-form.seo-auditor` berubah & mengagetkan editor | Rendah | Tambah skor field SEO secara aditif, tetap kompatibel dengan data lama |

---

## 11. Deferred / Known Gaps yang Disampaikan Jujur
- **D-1** Dashboard angka GA4 (sessions, users, engagement) — butuh service account + `google/analytics-data` (belum terpasang) → user menyediakan kredensial, baru dikerjakan.
- Statistik internal tetap **bukan** pengganti GA (tidak ada unique visitor/sesi akurat tanpa cookie/server-side ID).
- `ads.txt`, sitemap index multi-file, hreflang multi-bahasa, dan CSP ketat untuk `googletagmanager.com` tidak dicakup.
- `PWA di iOS` membutuhkan ikon PNG ≥180 & `apple-touch-icon`; `display-override` dsb. tidak dicoba.
- Angka pada halaman lain yang mungkin juga memakai data simulasi (di luar `Dashboard.php`) tidak diaudit kecuali ditemukan Test Engineer.
- **D-2 Kelas bug `getTemporaryUrl()` yang MASIH ADA di luar scope file tim ini** (nol kebocoran di HTML hari ini karena belum ada baris ber-path-disk, tapi akan membocorkan begitu kontennya ada). Berkasnya sedang dikerjakan jalur lain → perlu pemiliknya/otorisasi user, bukan disusupkan diam-diam:
  - `app/Models/Content/GaleriAlbum.php:39` (`sampul_url`) — 0 baris path disk.
  - `app/Models/Content/Iklan.php:99` (`getUrl()`, **`X-Amz-Expires` 525600 menit = 365 hari**) via `IklanService.php:207` — 0 baris path disk.
  - `app/Models/Content/LaporanWarga.php:48` (`foto_url`) — surface `/lapor` terukur 0.
  - `app/Services/Berita/BeritaGeneratorService.php:211,1198-1209` — **pratinjau AI** memanggil `getTemporaryUrl()` langsung, tidak lewat accessor → kredensial ikut terkirim ke OpenRouter.
  - `app/Services/…/LaporanBotWhatsapp.php:1023` — **media yang dikirim keluar** ke WhatsApp/Meta → kredensial sampai pihak ketiga. Kelas paling serius setelah yang ditutup di 2a-fix-2.
  - `resources/views/components/form/image-upload.blade.php:107` (preview admin di semua form) — butuh rute stream generik + allowlist path (keputusan arsitektur tersendiri).
  - Perbaikan kelas ini sudah tersedia polanya: `App\Support\AsetMedia::urlStream()` + gate visibilitas per surface.

---

## 12. Decision Log
| ID | Keputusan | Alasan |
|---|---|---|
| D-01 | Statistik = gtag-only, dashboard GA4 ditunda | Instruksi user 2026-11-29 |
| D-02 | Favicon/ikon **wajib** lewat rute `/icon/*`, bukan `ambilUrl` | Signed URL bocorkan AWS key + tak cacheable + kadaluarsa 7 hari (B-9) |
| D-03 | Manifest & SW disajikan sebagai rute, bukan file statis | `vercel.json` rewrite + `public/build` gitignored (B-13, R-2) |
| D-04 | Head SEO diekstrak ke 1 komponen dipakai 3 layout publik | Tutup B-8 tanpa menduplikasi aturan; kontrak `$seo` lama tetap |
| D-05 | `pwa_enabled` & `analytics_enabled` default `'0'` | Zero-risk untuk situs produksi yang sedang berjalan; aktivasi = keputusan admin |
| D-06 | KPI fiktif dashboard dihapus & diganti metrik riil berlabel internal | Integritas data (B-15); user sensitif terhadap angka yang bukan hasil pengukuran |
| D-07 | Tidak menambah dependency composer/npm | Menghindari risiko install/build di disk 92% & image deploy |
| D-08 | Fase 2a/2b serial, satu owner file | 2a & 2b menyentuh `portal.blade.php` + `routes/frontend.php` → konflik jika paralel |
| D-09 | Test dijalankan eksplisit pada run ini | `AGENTS.md` melarang testing spekulatif, tapi user meminta "test" → diizinkan; tetap tanpa trial-and-error berulang |
| D-10 | **Rute stream gambar konten** `/gambar/berita/{slug}`, `/gambar/berita-galeri/{id}`, `/gambar/foto/{id}` + accessor model | Bukan redirect (302 tetap menaruh `X-Amz-*` di header `Location`, tidak stabil untuk share-preview/CDN). Bukti sebelum: `/` 49 · `/berita` 35 · `/berita/{slug}` 70 · `/galeri` 21 · `/feed` 14 okurens `X-Amz` → sesudah **0** di head dan body |
| D-11 | **D1–D3 dari Fase 2a-fix-2 DIRATIFIKASI** (2 rute ekstra + 1 hunk preview `pengaturan-kelola`) | Diperlukan agar target "0 kebocoran di semua head+body" tercapai: 37/70 kebocoran di `/berita/{slug}` berasal foto galeri, 21 di `/galeri` dari `GaleriFoto`. View `article-reader.blade.php` tetap tidak disentuh (perbaikan di model yang dibacanya) |
| D-12 | `<enclosure length>` = byte sungguhan dari `Storage::size()` (cache 1 hari); **atribut dilepas** untuk gambar CDN | `length="0"` adalah angka bohong yang sudah ada; angka salah membuat sebagian RSS reader menolak item. Lebih baik atribut absen (sah dalam RSS 2.0) daripada palsu |
| D-13 | Berkas aset hilang → **404**, bukan placeholder; artikel tanpa slug → fallback bawaan | Tidak ada `exists()` per render (mahal). Konsekuensi: 1 baris `media_berita_galeri`/`galeri_foto` hidup yang berkasnya sudah tidak ada di MinIO kini tampil broken-image — **masalah data, bukan kode** (dikonfirmasi `Storage::disk()->exists()` = false) |
| D-14 | **Gate `terbit()` pada rute stream gambar ARTIKEL dilonggarkan**: terbit **ATAU** pemanggil = pengguna backend yang berhak | Temuan riset: 3 surface CMS tidak punya `onerror` (`berita-kelola.blade.php:1086` modal pratinjau draft, `berita-rekap.blade.php:424,619`) → scope `terbit()` murni = kotak gambar kosong tepat di alur utama editor. Postur publik tetap tertutup (draft/album tersembunyi = 404 untuk anonim) |
| D-15 | `App\Support\AsetMedia` = satu guard path + satu urutan disk untuk branding **dan** gambar konten; `PengaturanSitus::ambilUrl()` dihapus setelah caller nol | Mencegah kelas bug ini muncul kembali lewat API lama yang nyaman. Iterasi multi-disk dipertahankan untuk branding (perpindahan profil storage, R-4) tetapi **disk tanpa kredensial di-skip** dan kegagalan dibaca diturunkan ke `Log::info` (bukti noise: `AsetMedia: disk s3/supabase gagal…` per request) |
| D-16 | Produksi adalah **satu-satunya sumber angka acceptance** untuk blast radius | DB lokal tidak representatif: `media_berita` 559 baris tetapi hanya **3 aktif (1 published)**, 556 soft-deleted; `Berita::sum('jumlah_dilihat')` = 480.354 vs **125** riil (baris trash ikut terhitung). Probe read-only: **15/15 artikel terbit produksi** memakai `og:image` signed → semua share-preview mati dalam 7 hari + AKID muncul **40×/muat beranda** |
| D-17 | **Fase 4f-A1:** `x-form.image-upload` dapat prop OPSIONAL `urlTersimpan` (default sentinel `false`); caller non-PWA tidak diubah sama sekali | Preview aset tersimpan sebelumnya memakai `getUrl()/getTemporaryUrl()` → signed URL (`X-Amz-Credential=<AKID>…&X-Amz-Signature=…`) masuk HTML **dan** snapshot Livewire. sentinel `false` (bukan `null`): prop tidak dikirim → cabang lama `getUrl()/getTemporaryUrl()` tetap jalan; dikirim string → dipakai apa adanya; dikirim `null`/string kosong → empty-state. Karena tidak satu pun dari 4 caller luar (`berita-form.blade.php:669`, `galeri-kelola.blade.php:1161/:1358`, `profil-saya.blade.php:298`) mengirim prop itu, perilaku mereka identik byte-per-byte. Panel `pengaturan-kelola` mengirim accessor stream yang SUDAH ada: `SeoSitus::logoUrl()`, `faviconAsetUrl()`, `iconUrl('size180'|'size192'|'size512')`, `ogImageUrl()`, `publisherLogoUrl()` — bukan `urlTersimpan` mentah, agar `?v=` (invalidasi) dan gerbang visibilitas ikut |
| D-18 | **Fase 4f-A2:** pengeluaran publik `GET /api/v1/pengaturan` menyaring **NILAI**, bukan hanya nama kunci — `evolution_webhook_url` di-**strip query** (kunci tetap ada), URL bertanda tangan & nilai yang memuat literal kredensial **dibuang** | Bukti pemeriksaan kontrak (diminta sebelum memilih): `grep -rn "evolution_webhook_url" app/Livewire/Backend/Pengaturan/DokumentasiApi.php tests resources/views docs` → **nol** hasil di dokumen API, view, maupun tes lama; satu-satunya kontrak tertulis adalah PRD **FR-AN-6 (:210)** "tanpa mengubah kontrak kunci yang memang publik" + **AC-12 (:254)** daftar kunci yang harus **absen**. Maka strip-query = pilihan yang mempertahankan kontrak daftar kunci; buang-kunci hanya untuk nilai yang tidak bisa disanitasi. Implementasi: `App\Support\RedaksiNilaiPengaturan` (dipakai `routes/api.php:63-69`) |
| D-19 | **Fase 4f-A3 (keputusan pengelola, bukan engineer):** `evolution_webhook_url` TETAP properti publik `wire:model` di tab WhatsApp, tidak masuk `KREDENSIAL`, UX tidak diubah | Verbatim pengelola 2026-11-29: "SAYA PUTUSKAN: DITERIMA & DIDOKUMENTASI. JANGAN ubah UX/prop-nya; cukup komentar kode dan/atau entri PRD decision log." Kolomnya memang tempat admin membaca/mengoreksi URL callback, dan gerbangnya super-admin (`PengaturanKelola::boot()` → `pastikanSuperAdmin()`). Celah yang benar-benar dieksploitasi (pengambilan token tanpa autentikasi) sudah ditutup dari sisi D-18. Didokumentasikan juga sebagai komentar pada `PengaturanKelola::$evolution_webhook_url` |
| D-20 | **Fase 2b-item 2:** nilai `Cache-Control` ditulis dalam bentuk yang **dijamin keluar** oleh Symfony: manifest `no-cache, must-revalidate, public` → `must-revalidate, no-cache, public`; `/sw.js` `no-cache, no-store, must-revalidate, private` → `must-revalidate, no-cache, no-store, private`; `/offline` `public, max-age=300` → `max-age=300, public` | Temuan acceptance lama ("nilai yang di-set controller tertimpa") **bukan** ulah middleware/config: `ResponseHeaderBag::set()` (vendor/symfony/http-foundation:120) menyusun ulang direktif dari map — `HeaderBag::getCacheControlHeader()` melakukan `ksort` (:259) sehingga urutan alfabetis, dan `computeCacheControlValue()` (:239) menempelkan `, private` bila tidak ada `public`/`private`/`s-maxage`. Literal `no-cache, must-revalidate` karena itu **tidak pernah bisa** keluar persis; dengan menuliskan bentuk kanonisnya tes bisa menegaskan nilai persis (`PwaRuntimeFase2bTest::HEADER_*`). Catatan: gejala lama `max-age=604800, public` tidak reproducible dari kode ini — `grep -rn "604800\|CacheMiddleware\|SetCacheHeaders" app config routes Caddyfile` = nol, dan 604800 adalah nilai `X-Amz-Expires` signed URL (D-17), bukan header manifest |
| D-21 | **Fase 2b-item 3:** `/offline` dilayani `text/html; charset=utf-8` (bukan `application/xhtml+xml`) | Halaman itu memang dokumen HTML untuk manusia, jadi aturan fase "konten HTML harus `text/html`" berlaku penuh dan nit "HTML served for non-HTML page" tidak pernah muncul (tidak ada halaman non-HTML yang diubah jadi HTML). `application/xhtml+xml` ditolak karena memaksa parser XML ketat: satu tag lupa ditutup = halaman fallback mati total, padahal justru halaman itu yang harus paling tahan banting. Feed & sitemap tetap XML (`application/rss+xml`/`application/xml`), `/sw.js` `text/javascript`, manifest `application/manifest+json` — ditegakkan `PwaRuntimeFase2bTest` |
| D-22 | **Fase 2b-item 7:** **tidak ada** blok header baru di `Caddyfile`, `vercel.json` tidak disentuh | Keputusan pengelola: satu-satunya konsumen `build-*.js` (tak ter-hash) adalah Blade bawaan yang tidak dipakai portal — semua halaman aktif memuat aset Vite ter-hash, jadi menambah jalur file publik baru demi artefak mati = permukaan risiko tanpa manfaat. Kenyataan terverifikasi: `vercel.json` hanya berisi `crons`, `services`, `rewrites` (**tidak ada key `headers`**), dan `Caddyfile` memakai `php_server { try_files {path} index.php }` dengan `root * /app/public` sehingga `/build/assets/*` yang **ada** dilayani Caddy langsung (tanpa header eksplisit) sementara rute non-file jatuh ke PHP. Catatan lain untuk owner: **tidak ada `CacheMiddleware`** di repo ini (grep nol) — header cache aplikasi datang dari `app/Http/Middleware/*` + `SecurityHeaders`; bila owner suatu saat memakai build non-Vite di Apache lokal, tambahkan `mod_headers` ke daftar `IFMODULE` |
| D-23 | **Portabilitas SQL kolom `tag` (cacat produksi P0):** satu sumber ekspresi `Berita::ekspresiTag(bool $abaikanKapitalisasi, ?string $driver)` — MySQL/SQLite pencarian tetap `tag LIKE ?`, Postgres `CAST(tag AS TEXT) LIKE ?`, resolusi slug tag `LOWER(CAST(tag AS CHAR|TEXT)) LIKE ?` | Akar masalah: di Postgres `CAST(x AS CHAR)` = `character(1)` sehingga penyaring longgar resolusi tag di `BeritaIndex` tidak pernah cocok → kandidat kosong → `abort(404)` untuk **semua** halaman tag produksi. `CHAR` juga salah untuk kolom JSON. Pilihan `CAST AS TEXT` (bukan `::text`) supaya tetap sah saat grammar/kolom berbeda (json, jsonb, text) dan tidak menambah perilaku baru di pencarian: pada MySQL/SQLite SQL-nya tetap `tag LIKE ?`, jadi paritas terukur — `bandung` 545/545, `bnpb` 2/2, `longsor` 6/6, `persib` 10/10 (semua baris) dan 1 published identik; halaman lokal `?cari=bandung` 1, `persib` 0, `cuaca` 0, `pemda` 0 sebelum = sesudah. Tetap **satu query** ber-`LIKE` (tidak jadi full scan) + pencocokan persis `Str::slug()` di PHP. Pemakaian: `BeritaIndex.php` (pencarian + resolusi tag) dan `Beranda.php` (pencarian) |
| D-24 | **`/og-image` berantai:** `seo_og_image_path` → `logo_path` → `favicon_path` → placeholder SVG; `SeoSitus::ogImageUrl()` **tetap null** saat kunci OG kosong (kontrak `SeoPwaAnalyticsPengaturanTest:352` tidak diubah) | Rute sisi server dipilih (bukan mengubah `ogImageUrl()`) karena dua alasan: (1) `ogImageUrl()` null adalah gerbang yang mencegah `og:image` menunjuk aset tak ada — mengisinya dengan logo akan mengubah kontrak yang sudah diassert dan membuat `<meta og:image>` menempel placeholder ke **semua** halaman; (2) `/og-image` ada di daftar `ASE_BRANDING` precache service worker (`sw.blade.php:205`) dan satu-satunya konsumennya (`bolehDisimpan`, status 200 + `type === 'basic'`) akan **melewati** respons 404 secara senyap — PWA tetap terpasang, tetapi aset branding itu tidak pernah masuk cache dan tautan langsung ke URL ini (debugger OG/crawler) menerima 404. Hasil: `GET /og-image` 200 `image/png` (logo 81.205 byte, identik `/logo`) saat `seo_og_image_path` NULL; tanpa aset apa pun tetap 200 `image/svg+xml` placeholder; sapuan HTML `/berita` = **0** kemunculan `/og-image`. Tidak menyentuh `versiIkon()/manifestStempel()/semua()/lupaCache()/cacheVersion()` |
| D-25 | **Fase 5c — residu panel webhook DITUTUP (menggantikan penerimaan D-19):** properti `evolution_webhook_url` hanya memuat versi bertopeng `…?token=<8 karakter awal>****`; token penuh disusun kembali di server saat `simpan()`/`sinkronkanWebhook()`, dan `salinWebhook()` adalah aksi eksplisit super-admin untuk melihat/menyalin URL lengkap | Acceptance menolak residu D-19: nilai penuh muncul di HTML panel, `wire:snapshot`, dan body `livewire/update`. Masking memakai helper yang sama (`RedaksiNilaiPengaturan::samarkanNilai/pulihkanNilaiBertopeng`, parameter dari `PARAM_KREDENSIAL`) — bukan mekanisme kedua. Idempoten: bila nilai datang = versi bertopeng dengan prefiks token yang cocok, token tersimpan dipulihkan, dan bila hasilnya sama dengan DB baris **tidak ditulis sama sekali** (nilai & `diperbarui_pada` tetap); kolom dikosongkan juga mempertahankan nilai tersimpan. URL baru yang ditempel utuh tetap disimpan penuh, lalu form kembali bertopeng. Token hanya keluar dari server pada klik `salinWebhook()` (efek Livewire `webhook-url-tersalin` untuk clipboard) |
| D-26 | **Fase 5c — cache PWA lama dibuang tanpa menunggu registrasi:** `caches.keys()`/`caches.delete('kormi-*')` dijalankan lebih dulu dan terpisah dari `getRegistrations()` di komponen `pwa/register` keadaan `cabut` | Keluhan: `kormi-ikon-v7` masih ada sampai load berikutnya setelah switch OFF. Penyebab: pembersihan cache sebelumnya berada di dalam `.then()` `getRegistrations()`, jadi ikut tertunda/tergantung promise itu. Kini `bersihkanCache()` lalu `cabutRegistrasi()` dipanggil berurutan dalam satu handler `DOMContentLoaded`; cleanup juga tidak lagi berada di balik guard `'serviceWorker' in navigator` (hanya registrasi yang butuh guard). Keterbatasan bukti: diverifikasi di level tes terhadap skrip hasil render + stub Node, bukan browser sungguhan; halaman yang masih dilayani HTML lama dari SW bisa menjalankan skrip versi lama satu kali — perbaikan berlaku pada load dokumen segar |
| D-27 | **Fase 5c — API v1 `?cari=` memakai ekspresi tag portabel** (`Berita::ekspresiTag()`), sama dengan D-23; kontrak response tidak berubah | `app/Http/Controllers/Api/BeritaController.php:51` masih `orWhere('tag','like',…)` (MySQL-only). Diganti `orWhereRaw(Berita::ekspresiTag(), [$like])`: MySQL merender `tag LIKE ?` (SQL identik → paritas terukur `bandung` total 1, `persib`/`bnpb`/`pemda`/`cuaca` 0 sebelum = sesudah), Postgres `CAST(tag AS TEXT) LIKE ?`. Envelope `sukses/pesan/data` + `per_page`/`total` tidak disentuh |

### 12.1 Catatan implementasi Fase 2a-fix-2 (rute stream gambar)
- Header: `Cache-Control: public, max-age=86400` (**tanpa** `immutable` — path bisa ditimpa re-upload; `?v=` dari `diperbarui_pada`/`tanggal_publikasi`), `X-Content-Type-Options: nosniff`, **0 `Set-Cookie`** (di luar `frontend.aktif`, tanpa session/CSRF, `throttle:600,1`).
- MIME dari **magic byte** (JPEG/PNG/WebP/GIF/AVIF); isi berawalan `<` → 404 → **SVG tidak bisa menjadi vektor same-origin** dari rute konten. Tidak ada `redirect()->away()` → bukan open-redirect.
- Gambar **URL eksternal dikembalikan utuh** (mayoritas artikel hasil import memakai CDN penerbit); kosong → konstanta `GAMBAR_BAWAAN` (tampilan tidak berubah).
- Guard deploy bertahap: `AsetMedia::urlStream()` mengembalikan `null` bila `Route::has()` false → model jatuh ke fallback, **tidak pernah** `RouteNotDefined`/500/kembali ke signed URL.
- Konsumen yang **tidak** terdampak (sudah diverifikasi, jangan diuji ulang sebagai regresi): `BeritaRekapService`/`BeritaRekapPdfPreview` memakai `gambar_utama` mentah → **data URI inline** (dompdf tidak fetch remote); `WhatsappBroadcastService` teks-saja; `Pengguna::foto_profil_url` memakai `getUrl()`.
- Kontrak publik yang **berubah bentuk** dan wajib diberitahu: `gambar_url` di **API v1** (`BeritaRingkasResource.php:26`, dokumen `DokumentasiApi.php:121,161`) dan `<enclosure>`/`<media:content>` RSS.

### 12.2 Kendala struktural yang HARUS diselesaikan di Fase 2b (hasil ukur read-only)
- `grep -rn "wire:navigate" resources/views app` = **123 pemanggilan**. Fase 0 menyatakan portal publik "praktis tidak memakai" `wire:navigate`, hasil ukur 2a-ukur menyebutnya navigasi SPA → **kedua klaim bertentangan**. Engineer **wajib mengukur per-surface** (portal publik vs admin) sebelum memilih strategi cache; jangan berasumsi dari laporan.
- Konsekuensi bila navigasi portal memang SPA: (1) `NetworkFirst` untuk `mode === 'navigate'` tidak menangkap perpindahan halaman; (2) request `/livewire/*` (POST) **wajib** `NetworkOnly`; (3) HTML yang di-cache SW bisa disajikan ke `wire:navigate` yang mengharapkan header `Livewire:` → kecualikan request ber-header `X-Livewire`; (4) `/vendor/livewire/livewire.js?id=<release_token>` (config `:185`) berubah saat upgrade → `NetworkFirst` atau kunci cache mencakup search string; (5) hash aset Vite (`portal-CLJetkG-.js`) berganti tiap build → presache SW lama yatim, maka `pwa_sw_cache_version` disimpan di DB (bukan `Cache::remember`) karena `CACHE_STORE=file` per-instance.
- `app/Http/Middleware/SecurityHeaders.php` (5 header) **tidak mengatur CSP** → gtag/SW/manifest tidak diblok; `Service-Worker-Allowed` tidak ada → **aman** untuk SW root-scope. Jebakan nyata: `X-Content-Type-Options: nosniff` global → `/sw.js` & `/manifest.webmanifest` **wajib** mengirim `Content-Type` yang benar (`text/javascript; charset=utf-8`, `application/manifest+json`), kalau tidak registrasi gagal senyap. Assertion Test = cek `content_type`, bukan hanya 200.
- `public/favicon.ico` & `public/robots.txt` **sudah hilang dari disk** → tidak ada `public/sw.js`/`manifest.webmanifest` statis, sehingga rute Laravel 2b akan menang di Caddy `try_files`.
- Data uji: `media_iklan_statistik` = **0 baris** → panel tidak bisa didemokan tanpa menyemai; `/iklan/impresi/{id}` di luar `frontend.aktif` + tanpa session → aman di-curl. `jumlah_dilihat` **kumulatif saja** → kurva 13 hari **tidak bisa** dari `media_berita`; sumber deret waktu riil hanya `sys_log_aktivitas.dibuat_pada` dan `media_iklan_statistik.tanggal`.
- Teknik ukur wajib di mesin ini: `export LC_ALL=C` sebelum `grep` pada HTML UTF-8 (zsh: `character not in range`), `grep -o … | wc -l` untuk **okurens** (JSON satu-baris `/api/v1/berita` = 10 okurens tapi `grep -c` = 1), `php artisan tinker --execute='…'` single-quoted, dan `information_schema.table_rows` = **estimasi** (78 vs count-exact 111) → jangan dipakai untuk assertion.
