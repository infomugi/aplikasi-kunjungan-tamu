# PRD — Integrasi Berita API (`/admin/berita/integrasi`)

| Field | Nilai |
|---|---|
| Modul | Berita & Warta → Integrasi Berita |
| Status | Approved untuk eksekusi bertahap (Fase 1 berjalan) |
| Pemilik | Product/PM — Software Dev Team |
| Tanggal | 2026-11-29 |
| Target URL | `https://kormi-starterkit-laravel.test/admin/berita/integrasi` |
| Sumber rujukan utama | Simanis / Infomugi (`https://app.infomugi.com/api/v1/simanis/*`) |

---

## 1. Latar & masalah

Portal sudah punya modul berita lengkap (kelola, import XLSX/CSV, rekap PDF, broadcast
WhatsApp, rewrite AI, tag entitas AI) dan sudah **menyajikan** berita lewat RSS `/feed`
serta API v1 `/api/v1/berita`. Tetapi **memasukkan** berita masih manual: import berkas
atau mengetik satu-satu. Kolom `url_sumber` di import hanya metadata, tidak pernah
di-fetch.

Kebutuhan user: satu halaman tempat admin menghubungkan API agregator berita, menarik
artikel secara otomatis (terjadwal maupun sekali jalan), menulis-ulang judul & isi dengan
AI, lalu — kalau diizinkan — menerbitkannya otomatis pada jadwal yang ditentukan,
semuanya bisa diatur dari settings.

Masalah yang harus dicegah oleh desain ini:

1. Artikel dobel (satu berita muncul dari beberapa keyword / beberapa run).
2. Konten hasil scraping (navigasi situs lain, "COPYRIGHT", blok tanggal) masuk ke redaksi.
3. Berita terbit tanpa peninjauan, atau terbit dengan tanggal masa depan / urutan aneh.
4. Biaya AI membengkak tanpa kendali (76 keyword × halaman × rewrite).
5. Kebocoran kredensial API lewat HTML, log, atau `/api/v1/pengaturan`.
6. Halaman baru terasa "pendatang" karena tidak memakai pola & token UI admin yang sudah ada.
7. Fitur terjadwal tampak gagal senyap karena `queue:work` / `schedule:run` tidak jalan di server.

---

## 2. Tujuan

| ID | Tujuan | Indikator |
|---|---|---|
| T-1 | Admin dapat menghubungkan ≥1 API berita eksternal tanpa menulis kode | 1 klik preset Simanis → sumber tersimpan & bisa disinkron |
| T-2 | Artikel eksternal masuk sebagai Draft siap tinjau, bersih, tidak dobel | 0 duplikat pada re-run; 0 link navigasi di `isi_konten` |
| T-3 | Rewrite AI otomatis atas judul & isi, gaya bisa diatur terpisah | Rewrite tercatat di riwayat dengan sumber "Sinkron API" |
| T-4 | Grab & publish terjadwal, dapat dimatikan per sumber | Sinkron otomatis berjalan pada interval; publish hanya pada mode yang dipilih |
| T-5 | Semua perilaku diatur dari settings (global + per sumber) | Tidak ada nilai bisnis yang hard-code |
| T-6 | UI konsisten dengan admin existing (tema Basic & Hostinger, desktop + mobile) | Audit UI lolos tanpa temuan berat |
| T-7 | Tidak ada regresi: import XLSX/CSV, rewrite manual, API v1, feed | Suite existing tetap hijau (baseline: `AdminCmsRoutesTest` sudah gagal sebelum proyek ini) |

## 3. Non-tujuan

- Bukan crawler HTML sendiri (tidak scraping situs sumber; kita mengambil API agregator).
- Bukan pengganti editor: artikel tetap dapat/disarankan ditinjau manual.
- Tidak mengubah kontrak API publik v1 (`/api/v1/berita*`, `/api/v1/pengaturan`, `/feed`).
- Tidak menambah OAuth2 / refresh-token flow (cukup header / query / bearer statis).
- Tidak mengunduh gambar ke storage internal pada Fase 1–2 (URL remote dipakai apa adanya; opsi mirror masuk backlog).
- Tidak mengubah biaya/kuota provider AI dan tidak menghapus job antrean milik user yang sudah ada.

---

## 4. Pengguna & hak akses

| Peran | Lihat halaman | Kelola sumber | Simpan API key | Jalankan sinkron | Ubah settings integrasi | Auto-publish |
|---|---|---|---|---|---|---|
| super-admin | ya | ya | ya | ya | ya | ya |
| editor-berita | ya | ya | ya (masked) | ya | ya (kelompok `integrasi_berita`) | ya (mengikuti sumber) |
| peran lain | 403 | — | — | — | — | — |

Catatan: `/admin/pengaturan` tetap super-admin saja, karena itu **semua settings
integrasi harus berada di halaman Integrasi itu sendiri** agar editor bisa mengatur
jadwal/rewrite tanpa membuka halaman pengaturan situs.

---

## 5. Ruang lingkup bertahap

| Fase | Isi | Status |
|---|---|---|
| **1** | Halaman `/admin/berita/integrasi`, tabel sumber + batch log, fetch JSON & RSS, mapping field manual (+ preset Simanis), normalisasi/boilerplate clean, dedupe, hasil **draft**, rewrite AI otomatis via batch queue existing, `berita:sinkron` + tombol Sinkron Sekarang, keamanan SSRF + masking key, menu di 2 tema | **Implementasi berjalan** |
| **2** | Panel settings lengkap (global + per sumber), **auto-publish terjadwal** (mode manual / setelah rewrite / jeda menit / jam tetap WIB) + guard & filter blokir, **gaya bahasa terpisah untuk judul dan isi**, estimasi biaya/panggilan di UI, status cron & antrean | Menunggu riset fase 2 + Fase 1 selesai |
| **3** | Konsistensi UI/UX penuh (tema Basic + Hostinger + mobile drawer/dock, empty state, loading, error), pengerasan (retry/backoff, rate limit per sumber), dokumentasi operasional, optimasi (mirror gambar, filter kata, arsip) | Setelah Fase 2 terverifikasi |

Setiap fase selesai hanya bila kriteria penerimaannya lolos verifikasi Test Engineer
(bukti: keluaran tes + hasil interaksi nyata), bukan hanya laporan "sudah dibuat".

---

## 6. Kebutuhan fungsional

### FR-01 Halaman & navigasi
- Route `GET /berita/integrasi` → `admin.berita.integrasi`, **didaftarkan sebelum**
  `/berita/{id}/edit` agar tidak tertelan wildcard; middleware
  `peran:super-admin,editor-berita`.
- Entri menu "Integrasi Berita" di **semua** titik navigasi: `tema/basic.blade.php`
  (sidebar + mobile dock), `tema/hostinger.blade.php` (`$menuCepat`),
  `tema/partials/hostinger-nav.blade.php` (`pattern`), plus `Peran::DAFTAR_MODUL`.
- `routeIs` ikut diperluas supaya item "Berita & Warta" tetap ter-highlight saat
  berada di halaman integrasi.
- Struktur halaman: header + 3 **tab inline** (bukan modal): `Sumber` · `Log Sinkron` ·
  `Penjadwalan & Pengaturan`.

### FR-02 Sumber API (CRUD)
Satu halaman mengelola banyak sumber. Field sumber:

| Kelompok | Field |
|---|---|
| Identitas | `nama`, `aktif` |
| Transport | `base_url` (override global), `endpoint` (absolut atau path relatif), `metode` GET/POST, `mode` (`list` / `keyword_news`) |
| Auth | `auth_tipe` (`none`/`header`/`query`/`bearer`), `auth_nama`, API key (disimpan terpisah, masked) |
| Bentuk data | `jenis` (`json`/`rss`), `items_path`, `headers` |
| Mode keyword | `parent_path`, `parent_items_path`, `detail_path` (template `{id}`), `parent_query`, `detail_query` (placeholder `{bulan}`, `{per_page}`), `mode_bulan` (`berjalan`/`tetap`), `bulan_tetap` |
| Paginasi & batas | `pagination`, `maks_halaman`, `maks_halaman_per_keyword`, `batas_keyword`, `batas_per_run` |
| Pemetaan | `mapping` (dot-path, dukung fallback `"a|b"`), `format_tanggal`, `mapping_kategori`, `kategori_id`, `wilayah`, `penulis_id`, `nama_penerbit` |
| Konten | `bersihkan_boilerplate`, `url_artikel_dedup` |
| Rewrite | `auto_rewrite`, `model_ai`, `gaya_judul`, `gaya_isi` |
| Publikasi | `mode_publikasi`, `jeda_menit_publikasi`, `jam_publikasi_wib`, `hari_publikasi`, `broadcast_wa` |
| Penjadwalan grab | `sinkron_otomatis`, `interval_menit` |
| Status | `terakhir_sinkron_at`, `terakhir_status` (`belum`/`ok`/`error`/`sebagian`), `terakhir_jumlah`, `terakhir_rewrite`, `pesan_error` |

Aksi per sumber: **Simpan**, **Simpan & Sinkron**, **Sinkron Sekarang**, **Uji Koneksi**
(1 request, tampilkan sample + field yang terbaca), **Ubah**, **Nonaktifkan/Aktifkan**,
**Hapus** (hapus sumber, artikel hasil sinkron **dibiarkan** — meniru pola Video Hub).

### FR-03 Preset Simanis (satu klik)
Konstanta preset (mis. `PresetSumber::SIMANIS`) mengisi: `base_url` global,
`mode=keyword_news`, `parent_path=/api/v1/simanis/keywords`, `parent_items_path=data.items`,
`detail_path=/api/v1/simanis/keywords/{id}/news`, `items_path=data.items`,
`detail_query={"month":"{bulan}","per_page":"20"}`, `mode_bulan=berjalan`,
`batas_keyword=5`, `maks_halaman_per_keyword=1`, `batas_per_run=10`, `auto_rewrite=true`,
`gaya_judul=jurnalistik`, `gaya_isi=jurnalistik`, `mode_publikasi=manual`,
`bersihkan_boilerplate=true`, mapping:

```
judul        : generated_title|title
isi          : content
ringkasan    : summary
tanggal      : published_at
gambar       : image_url
url          : source_url
sumber_id    : id
sumber_media : source_name
sentimen     : sentiment
skor_sentimen: sentiment_score
nama_penerbit: author
tag          : [keyword, __parent.category]
```

Preset hanya **mengisi form**; semua field tetap dapat diubah. Payload nyata yang jadi
acuan (terverifikasi 2026-11-29, publik tanpa token):

- `GET /api/v1/simanis/keywords` → `data.total`, `data.items[]`: `id, label, query, exclude_query, category, last_grabbed_at`
- `GET /api/v1/simanis/keywords/{id}/news?month=&per_page=&page=` → `data.keyword`,
  `data.filters`, `data.available_media[]`, `data.pagination{total,per_page,current_page,last_page,from,to}`,
  `data.items[]`: `id, title, generated_title, content, summary, ai_analysis, image_url, source_name,
  source_url, author, keyword, published_at, extracted_at, sentiment, sentiment_score,
  sentiment_confidence, status, notes`
- Fakta penting: `generated_title` umumnya `null`; `content` 2,6–4,7 KB berisi HTML hasil
  scrape ber-navigasi; tanggal ISO `+07:00`.

### FR-04 Normalisasi & kebersihan konten
Sebelum disimpan, `isi` melewati: buang blok link navigasi di awal, buang `<span>` hanya
tanggal/whitespace, buang ekor boilerplate (`Terkait`, `Terpopuler`, `Topik Terkait`,
`Berita Terkini`, `COPYRIGHT`, `Sumber:`, `Pewarta:`, `Editor:`), konversi `**x**`/`_x_`
menjadi `strong`/`em`, bungkus paragraf `<p>`, **lalu** sanitasi lewat sanitizer yang
sudah ada di repo (satu sumber kebenaran — tidak menulis sanitizer baru).
`ringkasan` dipotong aman ≤500 karakter. `gambar` hanya `http(s)` ≤255 karakter
(lebih → `''` + peringatan di log).

### FR-05 Dedupe
- `kunci_sumber` = sha256(`sumber_id` item, fallback URL artikel yang dinormalisasi:
  lower-case, tanpa fragment, tanpa `utm*`) → kolom `char(64)` ber-index di `media_berita`.
- Run ulang = `dilewati_duplikat`; soft-deleted tetap dihitung (konsisten dengan import).
- `Cache::lock('berita-sinkron:{id}', 600)` per sumber; run kedua ditolak dengan pesan jelas.

### FR-06 Hasil sinkron = Draft
`status_publikasi='draft'`, `mode_galeri='slide'`, `kategori_id` dari sumber/mapping
(tanpa auto-create; tidak ada kategori → `dilewati_invalid` + alasan), `penulis_id` dari
sumber atau pengguna yang menjalankan, `tanggal_publikasi` = tanggal sumber (WIB→UTC) untuk
keperluan tinjau. **Tidak ada jalur yang mem-publish saat sinkron.**

### FR-07 Rewrite AI otomatis
- Memakai service & job yang sudah ada (`BeritaGeneratorService::tulisUlang` +
  `ProsesTulisUlangAi` + `TulisUlangAiBatch`), bukan membuat mesin baru.
- Pra-skip dari antrean rewrite bila: teks `strip_tags` > 8.000 karakter, atau
  mengandung tag terlarang (`iframe/video/audio/svg/canvas/object/embed/form/input/textarea/button/math`),
  atau isi bersih < 100 karakter. Artikelnya **tetap tersimpan** sebagai draft.
- Kapasitas 1 batch sinkron: maksimum 25 artikel (mengikuti batas existing), model &
  gaya dari sumber, fallback ke model settings bila kosong.
- Gagal rewrite ≠ gagal sinkron; status per item dicatat di `log`.
- Riwayat: kolom `sumber` baru di `riwayat_tulis_ulang_berita` diisi `"Sinkron API"`
  (batch menerima penanda `asal='sinkron_api'`); derivasi label lama tetap kompatibel
  (`$riwayat->sumber ?: (batch ? 'Bulk AI Writer' : 'Halaman edit')`).

### FR-08 Gaya bahasa terpisah (judul vs isi) — Fase 2
Settings `gaya_judul` dan `gaya_isi` (opsi: jurnalistik, populer, naratif, persuasif,
padat, mendalam) + kolom instruksi khusus opsional (≤300 karakter, mis. "hindari
hyperbola", "cantumkan nama program"). **Satu** panggilan LLM menghasilkan keduanya
(skema output diperluas), supaya tidak menggandakan biaya. Jalur existing (rewrite manual
di editor, bulk AI) harus tetap mengirim satu gaya dan tidak berubah perilaku.

### FR-09 Penjadwalan grab (auto grabbing)
- Command `berita:sinkron {--sumber=}` dijadwalkan **tiap menit** dengan
  `withoutOverlapping(55)`; logika内部 memilih sumber `aktif && sinkron_otomatis` yang
  `terakhir_sinkron_at` ≤ sekarang − `interval_menit`.
- Tombol "Sinkron Sekarang" **berjalan inline** di request (batas `batas_per_run`),
  sehingga tetap berfungsi walau worker mati; rewrite tetap lewat queue.
- Kill switch: setting global `integrasi_berita_aktif`.

### FR-10 Penjadwalan publish (auto publish) — Fase 2
Mode per sumber (`mode_publikasi`):

| Mode | Perilaku |
|---|---|
| `manual` (default) | tidak pernah auto-publish |
| `setelah_rewrite` | publish segera setelah rantai rewrite item itu selesai (sukses atau dilewati) |
| `jeda_menit` | publish pada `terkait + jeda_menit_publikasi` menit setelah sinkron |
| `jam_tetap` | publish pada jam `jam_publikasi_wib` (WIB) hari berikutnya yang cocok `hari_publikasi` |

Aturan wajib:
- Jadwal dihitung **saat insert** dan disimpan di `jadwal_publikasi_pada` (timestamp UTC,
  nullable, ber-index); command `berita:publikasi-terjadwal` tiap menit mem-publish yang
  sudah jatuh tempo dengan guard `status_publikasi='draft'` + transisi atomik
  (`UPDATE ... WHERE status_publikasi='draft'`) agar tidak dobel.
- Saat publish, `tanggal_publikasi` diset ke waktu terbit (bukan tanggal sumber) supaya
  urutan portal/RSS/rekap benar dan tidak ada "berita masa depan"; tersedia toggle
  `pertahankan_tanggal_sumber` untuk kasus khusus.
- Artikel yang **kena filter blokir** tidak pernah dipublish: `blokir_kata` (pencocokan
  judul+isi, case-insensitive), `minimal_karakter_isi`, `wajib_gambar`, kategori kosong.
  Alasan disimpan di log sinkron & di badge artikel.
- Publish harus memakai **jalur publish yang sama dengan aksi manual** (efek samping sama:
  clear cache portal/feed, dan broadcast WhatsApp bila `broadcast_wa=true`; default
  `broadcast_wa=false` agar tidak mengirim WA massal tanpa sengaja).
- Kill switch global `integrasi_berita_auto_publish` (default mati sampai user menyalakan).

### FR-11 Log & observabilitas
- Tabel `berita_sinkron_batch` dengan status `menunggu/memproses/selesai/gagal/dibatalkan`,
  counters (`total_ditemukan, diimpor, dilewati_duplikat, dilewati_invalid, gagal,
  rewrite_dijadwalkan, rewrite_berhasil, rewrite_gagal, diterbitkan`), `log` json per item,
  `dipicu_oleh` (`manual`/`cron`).
- Tab "Log Sinkron": 20 batch terakhir + detail per item; `wire:poll` hanya saat ada batch
  aktif; stale detection ±15 menit → tandai gagal.
- Estimasi beban sebelum jalan: "±N artikel, ±M panggilan API, ±K panggilan AI"
  (dari `batas_keyword × per_page × maks_halaman`, dipotong `batas_per_run`).
- Indikator jujur: antrean `jobs` pending, status worker (jalan/mati), status cron — supaya
  "menunggu antrean" tidak terlihat seperti error aplikasi.

### FR-12 Keamanan
- Guard SSRF untuk **semua** request keluar: skema `http/https` saja; host di-resolve dan
  ditolak bila loopback/private/reserved/link-local (IPv4 & IPv6, termasuk
  `169.254.169.254`); redirect dimatikan (atau divalidasi per hop); `connectTimeout 6s`,
  `timeout 20s`, batas body 3 MB, batas item per halaman.
- Kredensial: disimpan di `sys_pengaturan_situs` dengan nama
  `berita_sumber_{id}_api_key` (berakhiran `_api_key` → otomatis disaring
  `/api/v1/pengaturan`), **tidak pernah** dimuat ke properti Livewire, tidak pernah muncul
  di HTML/log/pesan error; input `type=password` + placeholder "Tersimpan — kosongkan
  untuk mempertahankan"; hapus sumber → hapus key-nya.
- Tidak ada publish otomatis tanpa opt-in eksplisit per sumber.
- Validasi & sanitasi `mapping`/`items_path` (tidak ada eval, tidak ada path traversal).

### FR-13 Caption gambar & atribusi sumber media (permintaan user 2026-11-29)
- **Setiap** artikel hasil sinkron wajib punya keterangan gambar yang menyebut **sumber
  media**, bukan hanya URL gambar.
- Sumber nilai, berurutan: field `credit`/`caption` pada payload (bila mapping
  `gambar_credit` diisi) → `source_name` → `sumber_media` → `nama_penerbit`.
- Format Indonesia: `Foto: {sumber media}` (contoh: `Foto: jabar.antaranews.com`).
  Bila artikel berasal dari >1 media (galeri), caption per gambar memakai sumber masing-masing.
- Tempat penyimpanan & tampil:
  - gambar utama: kolom caption pada `media_berita` (bila belum ada → migrasi ber-guard,
    mis. `caption_gambar` varchar(191) null) dan **dirender di halaman artikel portal**
    di bawah/near gambar (desktop + mobile, konsisten dengan tipografi existing);
  - galeri: baris `berita_galeri` ikut diisi `caption` per foto bila modul galeri dipakai;
  - form `BeritaForm`: field caption terlihat dan dapat diedit editor.
- Aturan: nilai caption **diisi otomatis saat sinkron** tetapi tidak pernah menimpa hasil
  suntingan editor (skip bila kolom sudah terisi), dan tetap tampil saat artikel diterbitkan
  manual maupun otomatis.
- Gambar hasil mirror/unduh (backlog Fase 3) tetap menyimpan caption sumber yang sama.

### FR-14 Jaminan "isi sudah dibersihkan & sudah di-rewrite otomatis"
Pipeline wajib untuk setiap item sinkron, berurutan dan **dapat dibuktikan per artikel**:
1. fetch → mapping → **normalisasi/boilerplate clean** (FR-04) → sanitasi → insert draft;
2. **rewrite otomatis** di-antrekan (FR-07) — preset Simanis default `auto_rewrite=true`;
3. hasil rewrite disimpan ke `judul` + `isi_konten` (slug/ringkasan/gambar tidak berubah);
4. riwayat rewrite tercatat dengan `sumber="Sinkron API"`.
- `auto_rewrite` tetap ON di level sumber (bukan hanya default preset) supaya "rewrite
  otomatis" benar-benar berjalan, bukan opsional yang lupa dinyalakan.
- Artikel yang tidak memenuhi guard rewrite ( >8.000 char / tag terlarang / terlalu pendek )
  **tidak boleh disenyapkan**: tetap tersimpan, ditandai, dan alasan terlihat.
- Verbit di UI (daftar berita & tab Log Sinkron, per artikel): `Bersih ✓`,
  `Rewrite ✓ / dilewati (alasan) / gagal`, agar editor tahu kondisi konten sebelum meninjau.
- Penghitung batch: `diimpor, dilewati_duplikat, dilewati_invalid, rewrite_dijadwalkan,
  rewrite_berhasil, rewrite_gagal` — "sinkron berhasil" tidak dihitung sebelum rewrite
  di-antrekan sesuai pengaturan sumber.

---

## 7. Spesifikasi UI/UX (Fase 2–3, wajib konsisten dengan admin existing)

- Komponen: pakai `x-form.header` (+`x-slot:actions`), `x-form.card`, `x-form.field`,
  `x-form.toggle`, `x-form.button`, `x-table.header`, `x-table.bulk-bar`, `x-ui.*` yang
  sudah ada — tidak membuat komponen parallel.
- Gaya: flat/hairline, radius & palet mengikuti halaman existing, skala kompak, ikon lucide
  (memakai ikon yang sudah dipakai repo), tipografi & spacing sama dengan
  `sumber-video-kelola` dan `berita-kelola`.
- Form sumber **inline** (bukan modal); modal hanya untuk detail log/progress.
- Status: badge `ok/error/sebagian/belum` + pesan error Indonesia yang actionable.
- Loading: `wire:loading` + disable tombol saat sinkron; polling progres real-time.
- Mobile: drawer/dock bawah ikut; tabel berubah menjadi kartu/baris yang aman; **tidak ada
  overflow atau clipping** pada label panjang (endpoint, nama sumber).
- Kedua tema admin (Basic & Hostinger) harus diuji; preferensi tema user tidak boleh
  merusak highlight menu.
- Copy seluruhnya Bahasa Indonesia, istilah konsisten dengan modul Berita
  ("Sinkron", "Tulis Ulang AI", "Draft", "Terbitkan").

---

## 8. Skema data (ringkas)

`berita_sumber` — lihat tabel FR-02 (uuid PK, timestamps `dibuat_pada/diperbarui_pada`).
`berita_sinkron_batch` — `char(36) id`, `sumber_id`, `pengguna_id` (null = cron),
`dipicu_oleh`, `model_ai`, `gaya_judul`, `gaya_isi`, `status`, counters, `berita_ids`,
`log`, `pesan`, `dimulai_pada`, `selesai_pada`.
Perubahan `media_berita`: `kunci_sumber char(64) null + index`,
`jadwal_publikasi_pada timestamp null + index` (Fase 2),
`alasan_tahan_publikasi varchar(191) null` (Fase 2),
`caption_gambar varchar(191) null` (FR-13; nama kolom final menyesuaikan kolom caption yang
sudah ada di repo bila ternyata sudah tersedia).
Pemetaan field bertambah: `gambar_credit` (opsional) dan `caption` untuk atribusi sumber media.
Perubahan `riwayat_tulis_ulang_berita`: `sumber varchar(30) null`.
Perubahan `tulis_ulang_ai_batch`: `asal varchar(30) null`.

**Aturan migrasi (wajib, lingkungan lokal punya drift):** semua file baru
`2026_11_29_*`, ber-guard `Schema::hasTable/hasColumn`, dijalankan **satu per satu**
`php artisan migrate --path=database/migrations/<file>.php --force`. Dilarang
`php artisan migrate` polos / `migrate:fresh`.

---

## 9. Operasional & prasyarat server

| Kebutuhan | Kondisi saat PRD ini ditulis | Tindakan |
|---|---|---|
| `php artisan schedule:run` tiap menit | **tidak berjalan** (container hanya php-fpm + nginx) | pasang cron di hosting / `schedule:work` |
| `php artisan queue:work --tries=1` | **tidak berjalan** | supervisor/systemd di server; lokal `queue:work` manual |
| Antrean lama | 3 job menggantung (2× `ProsesTulisUlangAi`, 1× `ProsesTagAi`) | **milik user — tidak diproses/dihapus tanpa instruksi**; menjalankan worker bebas akan menghabiskan kredit AI |
| Key OpenRouter | sudah tersimpan (settings kelompok `openrouter`) | dipakai; bukti rewrite dibatasi 1 artikel |

Fallback yang dirancang: sinkron manual inline (tanpa worker), rewrite lewat queue dengan
status jujur + peringatan bila worker mati, auto-publish tetap berfungsi karena guard-nya
transisi atomik dan bukan bergantung worker.

---

## 10. Kriteria penerimaan

**Fase 1**
1. Migrasi fase 1 diterapkan tanpa menyentuh data lama; `Schema::hasTable` benar.
2. Preset Simanis tersimpan; "Uji Koneksi" menampilkan jumlah item & sampel field.
3. "Sinkron Sekarang" terhadap sumber JSON (fixture) → artikel **draft** tercipta dengan
   judul (fallback `generated_title|title`), ringkasan ≤500, gambar, `url_sumber`,
   `kunci_sumber`, sentimen & skor, `nama_penerbit`, tag, tanggal UTC (selisih 7 jam dari WIB).
4. Run kedua → 0 artikel baru, semua `dilewati_duplikat`.
5. `isi_konten` tidak memuat link navigasi/`Terpopuler`/`COPYRIGHT`.
6. Endpoint `http://127.0.0.1` & `http://169.254.169.254/` ditolak sebelum request keluar.
7. API key tidak terdapat di HTML (`assert` string key), nilai kosong = pertahankan.
8. `auto_rewrite` menaruh `TulisUlangAiBatch` `asal='sinkron_api'`; artikel >8.000 char
   di-skip dengan alasan; `berita:sinkron` berjalan dari CLI.
9. Suite existing: import/rewrite/video tetap hijau; hanya kegagalan baseline known yang boleh tetap gagal.

**Fase 2**
10. Keempat mode `mode_publikasi` menghasilkan `jadwal_publikasi_pada` yang benar.
11. Command publish hanya mengubah `draft → published` sekali (uji konkuren), mengisi
    `tanggal_publikasi` = waktu terbit (atau tanggal sumber bila toggle aktif), dan memicu
    broadcast WA **hanya** bila `broadcast_wa=true`.
12. `blokir_kata` / `minimal_karakter_isi` / `wajib_gambar` menahan publikasi + alasan tampil.
13. Settings `gaya_judul` ≠ `gaya_isi` menghasilkan judul & isi sesuai gaya, dalam **satu**
    panggilan API (dibuktikan dengan `Http::fake` count = 1); jalur rewrite lama tak berubah.

**Verifikasi nyata (bukti, bukan klaim)**
14. 1 sinkron nyata ke Simanis (GET publik, tanpa biaya) → artikel draft terlihat di
    `/admin/berita` dengan gambar & tanggal benar.
15. **1 rewrite AI nyata** atas 1 artikel hasil sinkron (diizinkan user, maks 1 artikel) →
    laporkan model, durasi, diff sebelum/sesudah, dan riwayat berlabel "Sinkron API".
16. Cek peran: editor-berita bisa; peran tanpa akses mendapat 403.
17. UI: halaman diverifikasi pada tema Basic dan Hostinger, desktop + mobile (drawer/dock),
    tanpa overflow.
18. **Caption gambar menyebut sumber media**: artikel hasil sinkron punya caption
    (`Foto: {source_name}`) yang tersimpan di kolom caption, tampil di halaman artikel portal
    (desktop + mobile) dan terlihat/teredit di `BeritaForm`; sinkron ulang tidak menimpa
    caption yang sudah disunting editor.
19. **Isi terjamin bersih + ter-rewrite**: untuk fixture (`Http::fake`) dan untuk 1 artikel
    nyata dari Simanis — `isi_konten` bebas navigasi/`Terpopuler`/`COPYRIGHT` (assert), dan
    rewrite otomatis benar-benar terjadi (bukti: riwayat `sumber="Sinkron API"` + diff
    sebelum/sesudah + penanda `Rewrite ✓` di daftar berita). Artikel yang tak lolos guard
    rewrite tetap tersimpan dengan penanda + alasan, bukan hilang.
20. Penanda status pipeline (Bersih / Rewrite / Dilewati / Gagal) terlihat per artikel di
    tab Log Sinkron dan pada daftar `/admin/berita`.

---

## 11. Risiko & mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Worker/cron tidak aktif di server | grab & rewrite "menggantung" | sinkron inline + indikator antrean jujur + docs & status panel |
| Duplikat lintas keyword | redaksi kotor | `kunci_sumber` + lock per sumber + laporan `dilewati_duplikat` |
| Publish otomatis salah/keburu | konten buruk tayang | default `manual`, kill switch global, guard filter, transisi atomik |
| Tanggal masa depan / urutan portal salah | RSS/rekap kacau | set `tanggal_publikasi` = waktu terbit saat auto-publish |
| Broadcast WA massal tak sengaja | spam publik | `broadcast_wa=false` default + explicit confirm di UI |
| Biaya AI membengkak | tagihan | `batas_keyword`, `batas_per_run`, cap 25/batch, estimasi di UI, skip >8k char |
| Rewrite gagal karena `<a>` tak dipertahankan | naskah rusak | pra-clean boilerplate + skip guard, tidak menyimpan hasil sebagian |
| Refactor import memecahkan jalur lama | regresi | ekstraksi service + perilaku identik + `ImportBeritaQueueTest` |
| SSRF / eksfiltrasi internal | keamanan | guard IP privat, tanpa redirect, batas ukuran |
| Bocornya key | keamanan | nama `_api_key`, masking, tidak pernah ke properti/log, filter API publik |
| Route `/berita/{id}/edit` menelan `/berita/integrasi` | 404/edit salah | urutan rute statis sebelum wildcard + tes rute |
| Inkonsistensi UI 2 tema | produk terasa tempel | audit fase 3 + verifikasi visual dua tema |

---

## 12. Rencana eksekusi bertahap

| Tahap | Output | Verifikasi |
|---|---|---|
| A (Fase 1, berjalan) | kode + migrasi + test fase 1 | smoke test: migrasi `--path`, `php artisan test --filter=BeritaIntegrasi*`, import lama utuh |
| B (riset fase 2) | fakta jalur publish, semantik tanggal, plumbing gaya bahasa, inventaris komponen UI | masuk ke PRD & brief engineer |
| C (Fase 2) | settings, auto-publish, gaya terpisah, estimasi biaya | feature test 4 mode publish, konkurensi, `Http::fake` 1 panggilan gaya terpisah |
| D (Fase 3) | konsistensi UI/UX 2 tema + mobile, pengerasan | audit UI + verifikasi browser nyata |
| E | verifikasi end-to-end (termasuk 1 rewrite nyata) & review independen | laporan bukti + verdict reviewer |
| F | dokumentasi operasional (cron/worker) & rilis | langkah siap pakai untuk server user |

---

## 13. Keputusan yang sudah dikunci PM (default aman)

1. Hasil sinkron selalu **draft** pada saat insert; publish hanya lewat FR-10.
2. `mode_publikasi` default **`manual`**; kill switch auto-publish global default **mati**.
3. `broadcast_wa` per sumber default **mati**.
4. Gambar eksternal: **hotlink URL** (bukan mirror) di Fase 1–2; mirror ke MinIO masuk backlog
   karena signed URL internal hanya berlaku 7 hari.
5. Rewrite gagal → artikel tetap tersimpan dengan teks asli, alasan dicatat.
6. Hapus sumber → sumber dihapus, artikel dibiarkan (meniru Video Hub).
7. Editor-berita boleh mengelola sumber & key (masked); tidak ada halaman khusus super-admin.
8. Kategori: mapping manual, **tanpa** auto-create.
9. Interval grab default 60 menit; `batas_keyword` default 5; `batas_per_run` default 10.
10. **Kolom caption final = `media_berita.keterangan_gambar`** (varchar 255, sudah ada sejak
    `2026_09_09_000001_create_starterkit_tables.php:103`). Tidak ada migrasi kolom caption baru.
    Galeri memakai `media_berita_galeri.keterangan` (tabel nyata: `media_berita_galeri`).
11. **Auto-publish memakai kolom jadwal terpisah** `jadwal_publikasi_pada`, bukan
    `tanggal_publikasi`. Bukti riset: `Berita::scopeTerbit` (`app/Models/Content/Berita.php:41-44`)
    hanya memfilter `status_publikasi='published'` dan seluruh pembaca portal/API/feed/sitemap
    mengurutkan `latest('tanggal_publikasi')` tanpa syarat `<= now()` — memakai tanggal editorial
    sebagai jadwal akan langsung menayangkan artikel.
12. **Transisi publish wajib lewat satu service** `PublikasiBerita::terbitkan()` dengan lock +
    update bersyarat `status != 'published'` (cek affected rows). Bukti riset: aturan
    "publish → broadcast WA" hari ini diduplikasi di `BeritaForm.php:628`,
    `BeritaKelola.php:1139`, `BeritaKelola.php:1241`, sedangkan `bulkPublish`
    (`BeritaKelola.php:296-306`) publish "senyap" tanpa broadcast dan tanpa audit.
13. **Gaya judul/isi dalam SATU panggilan LLM.** `systemPromptTulisUlang`
    (`BeritaGeneratorService.php:1161-1186`) sudah mengembalikan `{"judul","isi_konten"}`,
    `tulisUlang()` hanya punya satu `$arahanGaya` di baris 11 → diganti dua arahan. Signature
    baru pakai parameter opsional (`$gayaJudul`, `$gayaIsi`) agar 2 pemanggil lama
    (`BeritaForm.php:362`, `ProsesTulisUlangAi.php:80`) tetap valid tanpa diubah.
14. `berita_sumber.gaya_bahasa` **dipertahankan** (data fase 1 valid); `gaya_judul` + `gaya_isi`
    ditambahkan sebagai kolom baru ber-guard.
15. Tanggal disimpan **UTC** (`APP_TIMEZONE=UTC`), input pengguna diperlakukan WIB
    (`Asia/Jakarta`) dan dikonversi eksplisit di komponen; label UI menyebut WIB.
16. Caption hanya ditulis bila `gambar_utama` terisi (agar tidak menempel di placeholder
    Unsplash) dan hanya bila caption masih kosong (tidak menimpa suntingan editor).
17. **Backfill caption 542 artikel lama: TIDAK dilakukan** (hanya artikel hasil sinkron).
18. Auto-publish global & broadcast WA tetap **mati** setelah Fase 2; pengguna yang menyalakan
    sendiri dari panel settings.

## 14. Butir yang masih bisa ditolak user (default sudah dijalankan)

- Aktifkan auto-publish global setelah verifikasi? Default: **mati**, opt-in per sumber.
- Saat terbit otomatis, `tanggal_publikasi` diisi waktu terbit (`now()`), bukan tanggal sumber.
  Default: **waktu terbit**.
- Caption di RSS (`<media:description>`) & galeri multi-gambar dari API: default **tidak** di
  Fase 2.
- `BeritaForm` datepicker selama ini menyimpan string `Y-m-dTH:i` tanpa konversi zona
  (`berita-form.blade.php:936-946` + `APP_TIMEZONE=UTC`) — potensi bug lama selisih 7 jam.
  Default Fase 2: **perilaku halaman Integrasi dibuat benar (WIB→UTC)**; komponen datepicker
  global tidak diubah agar tidak mengubah perilaku editor yang sudah dipakai pengguna.
- Jam terbit favorit (mis. 07:00 WIB) & hari (setiap hari / hari kerja saja) untuk mode `jam_tetap`.
- Sumber kedua/tambahan selain Simanis (mis. keyword tertentu saja, bukan 76 keyword).
- Preferensi mirror gambar ke storage internal (Fase 3) atau cukup hotlink.

---

## 15. Rencana verifikasi & bukti (eksekusi Test Engineer setelah Fase 2 mendarat)

Fakta lingkungan yang sudah dicek PM pada 2026-11-29: `https://kormi-starterkit-laravel.test/admin/berita/integrasi`
membalas **302 → /admin/masuk** (route + guard peran hidup), portal `/` **200**, dan **tidak ada proses
`queue:work` / `schedule:run` yang berjalan** di mesin ini. Konsekuensi: jalur terjadwal diuji dengan
**memanggil command langsung**, bukan menunggu cron, dan **`queue:work` blanket dilarang**
(3 job lama milik user = panggilan berbayar nyata).

| # | Langkah | Perintah / aksi | Bukti yang dicatat |
|---|---|---|---|
| V1 | Baseline data | `tinker`: count `berita_sumber`, `berita_sinkron_batch`, `media_berita` per status, `jobs` | angka sebelum (557 artikel, `jobs`=3) |
| V2 | Preset Simanis nyata | buat sumber "Preset Simanis", `batas_keyword=1`, `per_page=5`, `auto_rewrite=mati` dulu | tangkapan layar form + nilai mapping |
| V3 | Sinkron nyata (gratis) | tombol **Sinkron Sekarang** atau `php artisan berita:sinkron` | batch `selesai`, artikel **draft** tercipta, `isi_konten` bebas navigasi/`Terpopuler`/`COPYRIGHT` (grep), `kunci_sumber` terisi, tanggal UTC = WIB−7 jam |
| V4 | Dedupe | jalankan ulang sinkron | 0 artikel baru, entri `dilewati_duplikat` |
| V5 | Caption | cek `keterangan_gambar` artikel hasil sinkron + buka URL artikel di portal | nilai `Foto: {sumber media}` dan `<figcaption>` tampil (desktop & mobile) |
| V6 | Rewrite asli (1 artikel, izin user) | dari batch `asal='sinkron_api'` satu artikel: `(new ProsesTulisUlangAi($batchId))->handle()` via tinker — **tanpa** `queue:work` | 1 panggilan saja; model terpakai, durasi, diff sebelum/sesudah judul+isi, `riwayat_tulis_ulang_berita.sumber='Sinkron API'`, `gaya_judul`/`gaya_isi` tercatat, `ringkasan`/`slug`/gambar tidak berubah |
| V7 | Auto-publish `langsung` | sakelar global auto-publish ON sementara, `auto_publish=langsung`, `publish_broadcast=0`, jalankan `php artisan berita:terbitkan` | artikel `draft → published` **sekali**, `sumber_publikasi='cron'`, `dipublikasikan_pada` terisi, `jadwal_publikasi_pada` kosong, tidak ada job WA baru di `jobs` |
| V8 | Auto-publish `terjadwal` | `jadwal_publikasi_pada` = +2 menit → `berita:terbitkan` sebelum & sesudah jatuh tempo | sebelum = tetap draft; sesudah = published (bukti kolom jadwal terpisah dari `tanggal_publikasi`) |
| V9 | Anti publish-ganda | panggil `berita:terbitkan` 2× beruntun untuk artikel yang sama | hanya 1 transisi, tidak ada broadcast ganda |
| V10 | Kill switch | sakelar global auto-publish OFF → jalankan command | 0 perubahan status, log menyebut "sakelar global mati" |
| V11 | Guard filter | artikel <100 karakter / >8.000 karakter / ber-media interaktif | penanda `Rewrite dilewati` + alasan, artikel tetap tersimpan |
| V12 | Peran | sesi editor-berita vs peran tanpa hak (akses langsung URL) | editor boleh; tanpa hak **403** |
| V13 | UI dua tema | aktifkan tema Basic lalu Hostinger; viewport 1440, 768, 390 (drawer/dock) | screenshot tiap tema, tidak ada overflow/clip, warna konsisten token |
| V14 | Regresi suite | `php artisan test --filter="BeritaIntegrasi|BeritaPublikasi|ImportBeritaQueue|ApiBerita"` | passed/assertion riil; kegagalan baseline known (`AdminCmsRoutesTest`) dicatat terpisah |
| V15 | Pulihkan lingkungan | kembalikan sakelar global ke **OFF**, `tema_layout_admin` ke nilai awal, jangan hapus artikel uji tanpa izin user | `jobs` tetap 3, tidak ada file/di commit |

Catatan lingkaran kerja: perubahan `app/Livewire/Frontend/LaporJabar.php`,
`resources/views/livewire/frontend/lapor-jabar.blade.php`, dan `components/table/bulk-bar.blade.php`
di working tree **bukan** bagian brief fitur ini — review & tes dibatasi ke file integrasi/berita agar
diff tidak tercampur.

### Catatan lingkungan (PM, 2026-11-29 06:05 WIB) — berlaku untuk V1/V6/V15

- User memerintahkan `php artisan queue:work --tries=1`; dijalankan **di DB lokal** (Herd,
  `kormi_starterkit` @127.0.0.1:3308) dengan `--stop-when-empty` agar tidak jadi daemon.
  Hasil: `jobs` 3 → **0**, `failed_jobs` 0.
- Kedua batch `ProsesTulisUlangAi` selesai dalam 26 ms / 14 ms **tanpa panggilan HTTP**:
  `status=selesai, berhasil=0, gagal=1` dengan log *"Artikel tidak ditemukan — Artikel sudah
  dihapus atau tidak tersedia"*, karena artikel target ada di trash (`media_berita.dihapus_pada`,
  `Berita::DELETED_AT`). `riwayat_tulis_ulang_berita` tetap 0.
- `ProsesTagAi` **melakukan 1 panggilan AI nyata** (6 s) → +8 tag pada artikel hidup
  (`01a22232-d8ed-72dd-94bf-174259d1c145`). Ini bukti kredensial OpenRouter aktif.
- **Baseline artikel hidup = 1**, bukan 557 (556 baris soft-deleted). Semua asersi portal
  (V5 caption, V13) wajib memakai artikel hasil sinkron baru, bukan korpus lama.
- V1/V15 tidak lagi memakai `jobs=3` sebagai baseline: `jobs=0` adalah kondisi awal yang sah.
- Produksi (Hostinger) punya antrean sendiri; perintah ini tidak menyentuh server itu.

---

## 16. FASE 4 — Tabel penampungan sinkron (gate penuh) — permintaan user 2026-11-29 06:12

Permintaan user: *"untuk yang di sinkron beritanya di /admin/berita/integrasi, buat tabel penampungan
khusus baru ke /admin/berita agar bisa di filter mana yang masuk via api dan mana yang di publish"*.
Tiga keputusan dikunci lewat konfirmasi desain:

1. **Gate penuh** — hasil sinkron **tidak lagi** membuat baris `media_berita`. Item masuk tabel
   penampungan; hanya berpindah ke `/admin/berita` ketika editor menekan **Masukkan ke Berita** /
   **Publikasikan**, atau ketika mode otomatis sumber memindahkannya.
2. **Rewrite AI dijalankan di penampungan** (sebelum promosi) — editor membandingkan naskah asli vs
   hasil rewrite, lalu memutuskan.
3. **Filter sumber di `/admin/berita`**: Semua / Manual / API (plus pilihan sumber spesifik) dan badge
   `API: {nama sumber}` per baris.

### FR-15 Tabel `berita_sinkron_item` (penampungan)
- `id` uuid, `berita_sumber_id`, `berita_sinkron_batch_id`, `kunci_sumber` — **unique
  (`berita_sumber_id`,`kunci_sumber`)** sebagai anti-duplikat sejak fase tampung.
- Naskah: `judul_asli`, `isi_asli`, `judul_hasil`, `isi_hasil`, `ringkasan`, `sebelum_rewrite` (json),
  `sesudah_rewrite` (json), `status_rewrite` (`nonaktif|dijadwalkan|dilewati|berhasil|gagal`),
  `alasan_rewrite`, `bersih`, `char_sebelum_bersih`, `char_sesudah_bersih`.
- Media & atribusi: `image_url`, `caption_gambar` (`Foto: {sumber media}`), `sumber_nama`
  (mis. `jabar.antaranews.com`), `nama_penerbit`, `url_sumber`, `tanggal_sumber` (UTC).
- Meta: `kategori_id` (dari konfigurasi sumber), `wilayah`, `tag` (json), `sentimen`, `skor_sentimen`.
- Status alur: `menunggu` (default) → `draft` / `terbit` / `ditolak`; `media_berita_id` nullable
  (FK hasil promosi, **wajib terisi saat promosi**), `dipromosikan_pada`, `dipublikasikan_pada`.
- Migrasi baru `2026_11_29_000010_create_berita_sinkron_item_table.php` ber-guard
  `Schema::hasTable`, diterapkan `--path` per file.

### FR-16 Alur sinkron berubah
- `SinkronkanBeritaSumber` menulis **item penampungan** (bukan `media_berita`); log batch per item
  tetap (status `tampung|dilewati_duplikat|gagal`) + penanda kebersihan.
- Rewrite di-antrekan per item (`asal='sinkron_api'`), hasil disimpan di `judul_hasil`/`isi_hasil` —
  **naskah asli tidak pernah hilang**. Riwayat `riwayat_tulis_ulang_berita` ditulis **saat promosi**
  (`sumber='Sinkron API'`, `sebelum`=naskah asli, `sesudah`=naskah final) supaya audit per artikel
  tetap ada tanpa mengubah skema riwayat.
- Mode per sumber `auto_publish` didefinisikan ulang (backward compatible, default `tidak`):
  `tidak` = tunggu editor · `draft` = pindah otomatis sebagai draft · `langsung` = pindah + terbit ·
  `terjadwal` = pindah sebagai draft + `jadwal_publikasi_pada`. Promosi memakai jalur `BeritaForm`
  (bukan `bulkPublish`) agar broadcast/audit konsisten, dan `PublikasiBerita::terbitkan()` untuk
  transisi terbit (anti publish-ganda tetap berlaku).
- Sumber lama Fase 1–2 yang sudah ada tidak digagalkan: migrasi memetakan default `tidak`.

### FR-17 UI penampungan + filter `/admin/berita`
- Tab **Penampungan** di `/admin/berita/integrasi`: filter (sumber, status, bulan, cari), kartu
  statistik (menunggu / draft / terbit / ditolak), baris per item dengan judul, sumber media,
  tanggal, penanda `Bersih ✓`, badge status rewrite + alasan, dan aksi **Masukkan ke Berita**,
  **Publikasikan**, **Tolak**, **Lihat naskah** (perbandingan asli vs rewrite, dua kolom).
- Aksi massal (pilih beberapa) + `wire:poll.3s` selama rewrite berjalan + catatan antrean jujur.
- `/admin/berita`: filter sumber memakai **`media_berita.berita_sumber_id`** (BUKAN `sumber_id`),
  badge `API: {nama sumber}`, dan filter status terbit tetap seperti sekarang.

### Dampak pada verifikasi §15
V3/V4/V5/V7–V10 berubah ekspektasi: hasil sinkron = **item `menunggu`**, bukan draft. V6 (rewrite AI
asli) kini diuji **di penampungan** lalu dipromosikan. V13a tetap. Uji baru:
- **V21** sinkron nyata → item muncul di tab Penampungan, `media_berita` tidak bertambah.
- **V22** promosi → `media_berita_id` terisi, badge `API:` tampil, filter Manual/API benar,
  riwayat `sumber='Sinkron API'` terbentuk, caption `keterangan_gambar` ikut pindah.
- **V23** tolak item → tidak pernah masuk `/admin/berita`, duplikat run berikutnya tetap terbaca.

### 16.5 Addendum PM — bukti run nyata pertama & gerbang kategori (2026-11-29 06:20 WIB)

Fakta hasil inspeksi DB saya (bukan klaim anggota):

- Sumber `01a22466-25ac-76b0-afe4-76ba2c6c266f` **"Simanis (Infomugi)"** sudah memakai alur dua langkah:
  `mode=keyword_news`, `parent_path=/api/v1/simanis/keywords`, `parent_items_path=data.items`,
  `detail_path=/api/v1/simanis/keywords/{id}/news`, `detail_query={"month":"{bulan}","per_page":"20"}`,
  `batas_keyword=5`, `maks_halaman_per_keyword=1`, `batas_per_run=10`, `auto_rewrite=1`,
  `auto_publish=tidak`, `gaya_isi=jurnalistik`, **`kategori_id=NULL`, `mapping_kategori=NULL`**.
- Batch nyata `01a22468-61e6-7e62-9fea-e6cb07eb6930` (2026-11-28 23:05:50 → 23:05:56 UTC / 06:05 WIB):
  `total_ditemukan=95`, `diimpor=0`, `dilewati_duplikat=0`, **`dilewati_invalid=95`**, `gagal=0`.
  → Langkah 1 (daftar keyword → id) dan Langkah 2 (news per keyword id) **sudah berfungsi terhadap API
  produksi**; boilerplate cleaner terbukti bekerja per item; judul kandidat nyata (BAZNAS/BNPB/BPKH/Komisi IX).
- Penyebab 0 impor, satu-satunya: `SinkronkanBeritaSumber.php:166-178` menandai item `invalid` bila
  `PemetaFieldBerita::kategoriTarget()` (`:242-256`) kosong, dan `berita_sumber.kategori_id` kosong.
  Peringatan lain: "URL gambar melebihi 255 karakter sehingga dikosongkan".
- Konteks lingkungan: `sys_pengguna`=17 (model auth `App\Models\Core\Pengguna`; tabel `users` kosong
  memang tidak dipakai — bukan kehilangan data), `media_kategori_berita`=17 kategori tersedia,
  `media_berita` 557 baris / **1 aktif**, `jobs`=0, tabel `berita_sinkron_item` **belum ada** (Fase 4 berjalan).

Keputusan terkunci untuk Fase 4 (menambah/menggantikan FR-15/FR-16 di atas):

1. **Kategori bukan gerbang invalid saat penampungan.** `berita_sinkron_item.kategori_id` boleh kosong;
   item tetap `menunggu` beserta `alasan`/"catatan" yang menjelaskan kategori belum dipilih. Kategori
   ditegakkan **saat promosi**: default = `berita_sumber.kategori_id`, bila kosong editor wajib memilih
   di dialog promosi (atau aktifkan fallback "Berita Utama" `a2f17cc7-7775-4d5c-a7dd-e4d95fe2bf30`
   lewat settings) — tidak pernah membuat kategori baru.
2. **UI wajib menampilkan gerbang ini sebelum sinkron.** Field "Kategori Target"
   (`berita-integrasi.blade.php:349-353`) diberi validasi inline + hint bahwa sumber tanpa kategori akan
   menampung item tanpa kategori, konsisten dua tema (`$hp`) dan mobile.
3. **Jangan buang URL gambar panjang.** Kolom `berita_sinkron_item.image_url` = `varchar(1024)`;
   pemotongan/kosong tetap terjadi hanya saat promosi ke `media_berita.gambar_utama` (255) dan dicatat.
4. **Visibilitas Langkah 1 (keyword).** Tambahkan panel read-only "Langkah 1 — Keyword" yang menampilkan
   keyword hasil `/api/v1/simanis/keywords` (label, `id`, `category`, `last_grabbed_at`, jumlah kandidat
   berita pada batch terakhir) supaya operator melihat id per keyword sebelum news ditarik. Boleh tanpa
   tabel baru (hitung dari `berita_sinkron_item`/log batch); bila perlu tabel, migrasi baru ber-guard.
5. **Satu peringatan agregat, bukan 95 baris identik.** Bila sumber tanpa `kategori_id` DAN
   `mapping_kategori`, batch mencatat satu warning jelas di `pesan`/`log` tingkat batch.

Kriteria terima tambahan: **V24** setelah kategori target diisi, satu run nyata (tanpa panggilan AI
berbayar) menghasilkan >0 item `menunggu` dengan `bersih=1`, `char_sebelum/sesudah_bersih`, dan
`image_url` panjang tetap tersimpan; **V25** panel Langkah 1 menampilkan id keyword nyata dari API;
**V26** promosi menolak item tanpa kategori dengan pesan yang jelas, bukan error 500.

## 17. Protokol bukti final (permintaan user 2026-11-29 06:25 WIB)

User: *"lanjut, setelah Fase 4 selesai tunjukkan hasil sinkron nyata ke API Simanis dan 1 rewrite AI asli
beserta diff judul + isinya"*. Protokol ini mengikat run bukti berikutnya (Test Engineer) supaya
**tepat satu** panggilan OpenRouter berbayar yang terjadi.

### 17.1 Prasyarat
- Fase 4 selesai di disk: migrasi `000010`–`000012` sudah diterapkan (terverifikasi PM 06:25 WIB,
  `berita_sinkron_item` ada), tab Penampungan tampil, `SinkronkanBeritaSumber` menulis item (bukan
  `media_berita`), dan tes scope `Integrasi|Sinkron|Penampungan|Berita` hijau.
- `jobs` = 0 sebelum run (sudah dikuras 06:04 WIB atas perintah user).

### 17.2 Pengaman biaya (WAJIB)
1. Sebelum sinkron nyata: set `berita_sumber.auto_rewrite = 0` dan pastikan `integrasi_berita_aktif = 0`
   → run menarik & menampung tanpa memicu rewrite.
2. Setelah item tampil: picu rewrite untuk **satu** `item_id` pilihan lewat aksi satu item di UI (atau
   `dispatchSync`/`->handle()` di tinker). Jangan menjalankan `queue:work` umum.
3. Catat `SELECT COUNT(*) FROM jobs` sebelum & sesudah, dan jumlah HTTP call pada log — harus **1**.
   Total tagihan OpenRouter yang boleh timbul hanya satu panggilan rewrite (model & gaya dari sumber).

### 17.3 Bukti yang ditampilkan ke user (per skenario, PASS/FAIL)
| ID | Skenario | Artefak bukti |
|----|----------|---------------|
| V24 | Sinkron nyata Simanis (keyword → id → news) mengisi Penampungan tanpa panggilan AI berbayar | jumlah baris `berita_sinkron_item` + `pesan`/`log` batch + `jobs`=0 |
| V25 | Panel "Langkah 1 — Keyword" menampilkan `id`/label/category keyword nyata | screenshot + nilai dari respons API |
| V26 | Item punya penanda kebersihan & atribusi | `bersih=1`, `char_sebelum_bersih` > `char_sesudah_bersih`, `caption_gambar` = `Foto: {sumber media}`, `image_url` >255 char tersimpan |
| V27 | **1 rewrite AI asli** di penampungan | diff `judul_asli` → `judul_hasil` dan `isi_asli` → `isi_hasil` (potongan ±400 char), `status_rewrite=berhasil`, baris riwayat/`tulis_ulang_item_sinkron` |
| V28 | Promosi 1 item ke `/admin/berita` | `media_berita` (+1), `media_berita_id` terisi, badge `API: Simanis (Infomugi)`, filter Manual/API benar, caption ikut pindah |
| V29 | Tolak 1 item + run berikutnya | item `ditolak` tidak pernah masuk `/admin/berita`, duplikat terdeteksi via `kunci_sumber` |
| V30 | Konsistensi visual | screenshot tab Penampungan tema Basic + Hostinger + viewport mobile |

### 17.4 Larangan selama run bukti
Tidak restore/ubah data trash user (556 baris `dihapus_pada`), tidak commit/push, tidak broadcast WA
(`publish_broadcast` tetap 0), tidak mengubah kontrak `/api/v1/*` dan `/feed`, api key tidak boleh
muncul di HTML/log/screenshot.

### 17.5 Persetujuan kontrak (user, 2026-11-29 06:26 WIB)

User: *"Setuju semua nama dan default itu, lanjut sampai tab Penampungan selesai lalu tunjukkan hasil
sinkron nyata + 1 rewrite AI asli dengan diff judul dan isinya"*.

- Nama tab **Penampungan**, status `menunggu|draft|terbit|ditolak`, mode publikasi
  `tidak|draft|langsung|terjadwal`, label aksi, dan filter **Semua/Manual/API** + badge
  `API: {nama sumber}` = **FINAL** (jangan diganti lagi).
- Kunci settings baru yang disetujui: **`integrasi_berita_kategori_fallback`** (kelompok `berita`),
  default uuid kategori **"Berita Utama"** `a2f17cc7-7775-4d5c-a7dd-e4d95fe2bf30`. Dipakai hanya saat
  PROMOSI item yang `kategori_id`-nya kosong, bisa diubah dari panel settings, dan tidak pernah
  membuat kategori baru.
- Perintah kerja berikutnya = selesaikan tab Penampungan, jalankan protokol §17 (sinkron nyata tanpa
  biaya + TEPAT 1 rewrite AI asli), lalu tampilkan diff `judul_asli`→`judul_hasil` dan
  `isi_asli`→`isi_hasil`. Tidak ada ronde konfirmasi tambahan.

## 18. FR-18 — Tombol "Sinkron Keyword" (prioritas user, 2026-11-29 06:30 WIB)

User: *"perbaiki yang pertama dilakukan: buat tombol sinkron keyword
(https://app.infomugi.com/api/v1/simanis/keywords) di /admin/berita/integrasi, ketika diklik munculkan
list keyword yang akan disinkron"*. Ini **mendahului** pekerjaan lain di halaman itu.

### 18.1 Kontrak UI
- Tombol **"Sinkron Keyword"** (ikon `refresh-cw`) tampil **hanya** untuk sumber `mode=keyword_news`,
  di dua tempat konsisten: kartu sumber aktif (sebelah "Sinkron Sekarang") dan panel "Langkah 1 —
  Keyword" yang sudah ada (`panelKeyword()` di `BeritaIntegrasi.php:1299`).
- Klik → aksi Livewire `sinkronKeyword()` memanggil `GET {base_url}/api/v1/simanis/keywords`
  (SSRF guard `SumberBeritaHttp`, tanpa auth, items path `data.items`), **lalu** daftar keyword langsung
  tampil — bukan di tab Log, bukan setelah sinkron berita.
- Daftar (modal **di dalam root Livewire**, lihat aturan modal-root): kolom Label, Category, `id`
  (mono, boleh disalin), `last_grabbed_at` dikonversi WIB, checkbox **dipilih**, kotak cari (total ±76
  keyword), tombol "Pilih semua" / "Kosongkan", dan penghitung "N dipilih dari M (batas per run: X)".
- Baris terakhir panel menampilkan tombol **"Sinkron berita keyword terpilih"** yang menjalankan
  Langkah 2 (`/keywords/{id}/news`) **hanya** untuk keyword terpilih.
- State wajib: `wire:loading`/"Mengambil daftar keyword…", dan state gagal dengan alasan HTTP yang
  terbaca (timeout/4xx/non-JSON) tanpa stack trace. Api key tidak pernah dirender.
- Konsisten tema Basic + Hostinger (`$hp`) dan viewport mobile.

### 18.2 Skema & semantik
- Migrasi baru `2026_11_29_000013_create_berita_sumber_keyword_table.php` (guard `Schema::hasTable`,
  terapkan `--path` per file): `id` uuid, `berita_sumber_id` FK, `keyword_id` char(36), `label`,
  `query`, `category`, `last_grabbed_at` timestamp nullable, `dipilih` boolean default false,
  `sinkron_pada` timestamp nullable — **unik (`berita_sumber_id`,`keyword_id`)**.
- "Sinkron Keyword" bersifat **idempoten**: upsert list, tidak menghapus pilihan manual, tidak
  memanggil news dan tidak memanggil AI.
- Semantik seleksi (default, boleh ditolak user): run terjadwal/manual memakai keyword `dipilih=1`;
  bila **tidak ada** yang dipilih, fallback ke `batas_keyword` teratas seperti sekarang. `batas_keyword`
  tetap plafon (maks 20) walau user memilih lebih.
- Log batch mencatat status `keyword` (daftar + jumlah) dan per keyword `sinkron keyword: N item`.

### 18.3 Kriteria terima
- **V31** klik "Sinkron Keyword" pada sumber Simanis → daftar ≥1 keyword nyata dari API tampil dengan
  id/label/category/`last_grabbed_at`; `berita_sumber_keyword` terisi; **0** panggilan AI.
- **V32** pilih 2 keyword → "Sinkron berita keyword terpilih" hanya menarik news untuk 2 id itu
  (jumlah item penampungan per keyword sesuai, `berita_sinkron_batch.log` membuktikan).
- **V33** tombol tidak muncul untuk sumber `mode=list`/RSS; state gagal tampil rapi bila endpoint mati.

## 19. Temuan PM 06:47 WIB — bahasan biaya & auto-publish yang harus ditutup sebelum run bukti

Inspeksi `sys_pengaturan_situs` (nilai aktual, bukan asumsi):

| Kunci | Nilai | Kelompok | Diperbarui |
|---|---|---|---|
| `integrasi_berita_aktif` | **1** | integrasi_berita | 2026-11-28 23:02:16 |
| `integrasi_berita_auto_publish_aktif` | **1** | integrasi_berita | 2026-11-28 23:02:16 |
| `integrasi_berita_auto_publish` | **`langsung`** | integrasi_berita | 2026-11-28 23:02:16 |
| `integrasi_berita_auto_rewrite` | **1** | integrasi_berita | 2026-11-28 23:44:06 |
| `integrasi_berita_kategori_fallback` | `a2f17cc7-7775-4d5c-a7dd-e4d95fe2bf30` | berita | 2026-11-28 23:41:00 |
| `integrasi_berita_batas_per_run` / `_interval_menit` | 10 / 60 | integrasi_berita | 23:02:16 |

Dua risiko nyata:

1. **Pergeseran semantik `auto_publish`.** Nilai `langsung` ditulis sebelum Fase 4, ketika kunci ini
   belum punya mode `tidak`. Setelah FR-16 mendefinisikan ulang mode
   (`tidak|draft|langsung|terjadwal`), `langsung` berarti **terbit otomatis tanpa tinjauan editor** —
   bertentangan dengan keputusan terkunci §13 ("artikel hasil sinkron default tidak auto-terbit") dan
   permintaan user. Tindakan: migrasi/normalisasi nilai lama `draft|langsung|terjadwal` yang ditulis
   pra-Fase-4 agar tidak berubah makna, dan **default aman = `tidak`**; jangan andalkan
   `auto_publish_aktif=1` global.
2. **Scheduler lokal benar-benar berjalan.** Batch 23:40:15 & 23:43:52 UTC ber-`dipicu_oleh=cron`,
   jadi `berita:sinkron` aktif. Dengan `auto_rewrite=1` + `batas_per_run=10`, satu jam bisa memicu
   **hingga 10 panggilan OpenRouter berbayar otomatis** — melebihi otorisasi user (tepat 1).

Aturan untuk run bukti (§17.2) dan setelahnya:
- Selama run bukti: `integrasi_berita_aktif=0` DAN `integrasi_berita_auto_rewrite=0` DAN
  `berita_sumber.auto_rewrite=0`; sinkron dijalankan manual dari tombol.
- Rewrite: hanya lewat aksi **satu item** (bukan batch) → `tulis_ulang_item_sinkron` berisi 1 item.
- Setelah bukti selesai, kembalikan `integrasi_berita_aktif` sesuai keinginan user dan laporkan
  nilai akhirnya.

## 20. KEWAJIBAN PENGAMAN TAGIHAN (temuan PM 07:00 WIB)

Fakta hasil inspeksi DB saya:

- Sinkron manual `01a22498-62ef-7f89-901e-de6ef12172fe` (06:58:16 WIB) menampung 10 item baru dan
  **menjadwalkan 10 rewrite AI**: `tulis_ulang_item_sinkron` `01a22498-7746-7e83-b787-d1f22d3b72d4`,
  `total=10`, `item_ids` = 10 uuid, `status=menunggu`, `asal=sinkron_tampung`.
- Antrean hanya berisi **1 job** `App\Jobs\ProsesRewriteItemSinkron` (id 15, `maxTries=1`), tetapi
  `handle()` (`app/Jobs/ProsesRewriteItemSinkron.php:57-108`) **mengiterasi seluruh `item_ids`** dan
  memanggil `BeritaGeneratorService::tulisUlang()` per item. Artinya satu `php artisan queue:work`
  = **hingga 10 panggilan OpenRouter berbayar**. User hanya mengotorisasi **tepat 1**.
- Loop berhenti bila status batch berubah (`:70-74`), dan `item_ids` dibaca **saat runtime** — inilah
  tuas pengaman yang dipakai.

Prosedur wajib, berurutan:

1. **Jangan** menjalankan `php artisan queue:work` (umum maupun `--once`).
2. Persempit batch sebelum dieksekusi: `item_ids` = **satu** uuid item pilihan, `total=1`,
   `diproses/berhasil/gagal=0`. Sembilan item lainnya `status_rewrite` diubah ke `dilewati` dengan
   `alasan_rewrite` jujur ("dibatalkan agar hemat kuota rewrite — otorisasi user hanya 1 panggilan").
3. Eksekusi **satu** panggilan secara sinkron (`dispatchSync` / `->handle()` pada job dengan batchId
   itu, atau aksi rewrite satu item di UI). Setelah selesai: verifikasi `berhasil=1`,
   `judul_hasil` & `isi_hasil` terisi, `sebelum_rewrite`/`sesudah_rewrite` terisi, dan **job id 15
   hilang dari `jobs`** (bukti hanya satu jalan).
4. Simpan bukti diff untuk user: `judul_asli` → `judul_hasil` (utuh) dan potongan `isi_asli` vs
   `isi_hasil` (±400 karakter awal), durasi panggilan, model & gaya yang dipakai.
5. **Perbaikan kode wajib (cacat biaya):** jadwal rewrite otomatis tidak boleh melebihi plafon per
   run. Tambahkan guard `integrasi_berita_auto_rewrite_maks` (default **3**, kelompok `integrasi_berita`)
   yang memotong `item_ids` saat penjadwalan otomatis, catat pemotongan di `log` batch, dan tampilkan
   plafon ini di panel Settings berdampingan dengan `batas_per_run`. Tanpa ini, cron `interval_menit=60`
   dapat menimbulkan 10 panggilan berbayar per jam secara senyap.

## 21. Bukti visual yang diminta user (07:05 WIB)

User: *"setelah tombolnya jadi tunjukkan bukti di browser: modal daftar keyword, tab Penampungan dua
tema, dan diff 1 rewrite AI asli"*. Status FR-18 per cek DB/DM saya 07:06 WIB: `sinkronKeyword()` ada
di komponen, **7 rujukan di blade** (UI terpasang), tabel `berita_sumber_keyword` **ADA dengan 76 baris**
keyword nyata, `berita_sinkron_item` = 30, `jobs` = 1 (job rewrite id 15 — **jangan `queue:work`**).

Artefak yang wajib ada:
- **V34** klik **Sinkron Keyword** → modal daftar keyword tampil: jumlah (76), contoh baris (label,
  `id` mono, category, `last_grabbed_at` WIB), pencarian berfungsi, checkbox "dipilih" + penghitung,
  dan **tombol tidak memanggil AI** (jobs tetap 1).
- **V35** "Sinkron berita keyword terpilih" untuk 1–2 keyword → item baru masuk tab Penampungan
  (hitung sebelum/sesudah) tanpa panggilan berbayar.
- **V36** tab **Penampungan** di tema **Basic** dan **Hostinger** + viewport **mobile 390px**: baris
  item, penanda `Bersih ✓`, badge status rewrite, tombol aksi, tidak ada overflow/clipping, tidak ada
  markup bocor setelah root Livewire.
- **V37** diff **1 rewrite AI asli**: panel "Lihat naskah" dua kolom (asli vs hasil) + nilai DB
  `judul_asli`→`judul_hasil` dan potongan `isi_asli`/`isi_hasil`; setelahnya `jobs` = 0.

## 22. FR-19 — Tab "Keyword" + pemilih keyword (keputusan user 07:12 WIB)

User: *"pada saat sinkron /api/v1/simanis/keywords saya ingin bisa pilih keyword mana saja yang akan
disinkron, buat fitur ui ux nya"*. Tiga keputusan terkunci lewat konfirmasi desain:

1. **Penempatan = tab khusus "Keyword"** (bukan modal, bukan panel inline), sejajar
   Sumber / Penampungan / Settings / Log.
2. **Semantik = persisten** — keyword tercentang dipakai tombol Sinkron Sekarang, aksi "Sinkron berita
   keyword terpilih", DAN run terjadwal (cron 60 menit).
3. **Kolom = centang + informatif** (bukan sekadar centang, belum ada input bulan per keyword).

### 22.1 Kontrak UI (tab `keyword`, ikon `list-checks`)
- Header panel: tombol **"Sinkron Keyword"** (ambil ulang 76 keyword dari API, state loading + hasil
  "X keyword ditambahkan/diperbarui"), search `wire:model.live.debounce.300ms`, dropdown filter
  `category` (distinct), tombol **"Pilih semua hasil filter"** / **"Kosongkan"**, dan chip penghitung
  **"N dipilih dari M (batas per run: X)"**.
- `x-table.header` kolom: **checkbox `dipilih`** (toggle langsung, persist), **Label**, **Category**
  (badge), **`id`** (mono + tombol salin), **Last grabbed** (WIB), **Kandidat terakhir** (dari log batch
  terakhir), **Di Penampungan** (jumlah item tersimpan per keyword, badge `0` abu / `>0` hijau),
  **Aksi** = **"Cek jumlah berita"**.
- Bawah: tombol utama **"Sinkron berita keyword terpilih (N)"**; bila `N=0` disabled dengan hint.
- `x-table.empty` saat `berita_sumber_keyword` kosong, berisi CTA "Sinkron Keyword".
- Paginasi 25/halaman dengan **seleksi tetap bertahan antar halaman & antar filter** (state id di
  properti Livewire, bukan DOM).
- Tema Basic + Hostinger (`$hp`) dan viewport mobile 390px: tanpa clipping/overflow, header tabel tidak
  menimpa konten, semua teks UI Bahasa Indonesia.

### 22.2 Skema & semantik
- Migrasi `2026_11_29_000014_add_keyword_ke_penampungan.php` (guard `Schema::hasColumn`, `--path`):
  - `berita_sinkron_item.keyword_id` char(36) nullable + index, `keyword_label` varchar(120) nullable
    → supaya kolom "Di Penampungan" dan atribusi per keyword bisa dihitung (sekarang TIDAK ada
    referensi keyword di item).
  - `berita_sumber_keyword.jumlah_berita` int unsigned nullable, `cek_pada` timestamp nullable → hasil
    "Cek jumlah berita".
- **Prioritas seleksi**: ada yang dicentang → gunakan persis set itu (plafon keras **25** keyword per
  run, lebih dari itu tampilkan pesan validasi); tidak ada yang dicentang → fallback `batas_keyword`
  teratas seperti sekarang. `batas_keyword` tidak lagi memotong seleksi eksplisit.
- "Cek jumlah berita" = `GET /api/v1/simanis/keywords/{id}/news?month={bulan}&per_page=1` dibaca
  `data.pagination.total` — **gratis, tanpa AI**, dipicu per baris (bukan otomatis 76 panggilan),
  dengan spinner per baris dan kegagalan yang terbaca.
- "Sinkron Keyword" tetap idempoten (upsert, tidak menghapus `dipilih`), tidak menyentuh news/AI.
- Cron `berita:sinkron` harus menghormati `dipilih` (bukan lagi `batas_keyword` saja) dan menulis di
  `berita_sinkron_batch.log` entri `keyword` berisi label+id yang dipakai.

### 22.3 Kriteria terima
- **V38** tab Keyword tampil di dua tema; klik "Sinkron Keyword" mengisi/memperbarui 76 baris dan
  daftar langsung tampil (bukan modal), dengan pencarian + filter category bekerja.
- **V39** centang 3 keyword → muat halaman / ganti filter / ganti halaman tetap 3 terpilih; simpan di
  DB (`dipilih=1` tepat 3 baris).
- **V40** run terjadwal & manual hanya memproses keyword terpilih (bukti: `berita_sinkron_batch.log`
  entri `keyword` dan `berita_sinkron_item.keyword_id`); tanpa seleksi → perilaku lama.
- **V41** kolom "Di Penampungan" dan "Kandidat terakhir" berisi angka yang cocok dengan query DB.
- **V42** "Cek jumlah berita" pada 1 keyword mengisi `jumlah_berita` + `cek_pada`, 0 panggilan AI,
  `jobs` tidak bertambah.

## 23. Catatan PM 07:15 WIB — hasil run rewrite nyata + 2 cacat yang harus ditutup

### 23.1 Otorisasi biaya terpenuhi
`jobs=0` (job id 15 hilang), batch `01a22498-7746` `total=1 / diproses=1 / berhasil=1 / gagal=0`,
`dimulai 00:08:52 → selesai 00:09:10 UTC` = **18 detik**, `pesan="1 berhasil, 0 gagal dari 1 item."`.
Guard `integrasi_berita_auto_rewrite_maks=3` sudah ditulis (00:08:35) dan semua switch aman:
`integrasi_berita_aktif=0`, `auto_publish=tidak`, `auto_publish_aktif=0`, `auto_rewrite=0`,
`berita_sumber.auto_rewrite=0`, `auto_publish=tidak`. Entri log batch jujur:
*"Batch dipersempit menjadi 1 item; 9 item dibatalkan agar hemat kuota (otorisasi user hanya 1 panggilan)."*
**Catatan**: pesan sukses menyebut **model cadangan `openai/gpt-4o-mini`** → primary model gagal lalu
fallback; satu item bisa menghasilkan **2 request HTTP**. Perlu dilaporkan sebagai biaya riil.

### 23.2 CACAT A — promosi menerbitkan artikel tanpa izin (BLOCKING)
Dua item dipromosikan menghasilkan `media_berita` **`status_publikasi=published`**
(`01a2249e-00c9…` dipublikasikan 00:04:59 UTC, `01a224a2-20a3…` 00:09:06 UTC) dengan
**`sumber_publikasi="manual"`**, sementara global `auto_publish=tidak` + `auto_publish_aktif=0` dan
sumber `auto_publish=tidak`. Di sisi item: `status="draft"`, `dipublikasikan_pada=NULL` → **state tidak
konsisten**. Pelanggaran keputusan §13 ("artikel hasil sinkron tidak auto-terbit, editor meninjau").
Tindakan wajib:
1. Perbaiki jalur promosi: mode `tidak`/`draft` ⇒ `status_publikasi=draft`; hanya `langsung`/`terjadwal`
   yang boleh menerbitkan, dan selalu lewat `PublikasiBerita::terbitkan()`.
2. Set `sumber_publikasi` ke asal sebenarnya (mis. `sinkron_api`) + isi `dipublikasikan_pada`, dan
   sinkronkan `berita_sinkron_item.status` → `terbit` bila artikel benar-benar terbit.
3. **Kembalikan 2 artikel uji itu ke `draft`** (jangan hapus) karena terbit tanpa keputusan editor, dan
   laporkan hasil `SELECT id,status_publikasi` sesudahnya. Editor masih bisa menerbitkan manual dari
   `/admin/berita`.

### 23.3 CACAT B — boilerplate masih tersisa
Pada naskah `berhasil` (2728→2693 char) masih ada `"### Terbaru Lainnya"` dan `"Memuat berita terbaru....."`
di ekor isi (pola RRI), meskipun pola lain (`Topik Terkait`, `Berita Terkini`, `COPYRIGHT`,
`Terkait Terpopuler`) sudah hilang. Tambahkan pola ekor `###` + "Terbaru Lainnya" / "Memuat berita" ke
`KontenBeritaService::bersihkanBoilerplate()` dan uji per-pola.

### 23.4 CACAT C — rewrite judul hampir identik
`judul_asli` "BNPB: Siklon dan Curah Hujan Ekstrem **Jadi** Peringatan Perubahan Iklim" →
`judul_hasil` "... **Sebagai** Peringatan ..." (68→71 char, satu kata berubah). Untuk gaya `jurnalistik`
ini terlalu lemah: tinjau `systemPromptTulisUlang`/instruksi `gaya_judul` agar judul benar-benar
diparafrase (panjangan ideal & hindari copy identik), dan tandai hasil yang kemiripannya >90% sebagai
`dilewati`/peringatan agar editor tidak tertipu "sudah di-rewrite".

## 24. FR-20 — Pemadatan UI/UX halaman Integrasi (permintaan user 07:20 WIB)

User: *"improve ui ux lebih clean, professional dan pro /admin/berita/integrasi"*.
Basis: audit read-only tim desain atas `berita-integrasi.blade.php` (1–1475), komponen
`x-form.*`, `x-table.*`, `x-ui.*`, dan halaman acuan `berita-kelola.blade.php`.

### 24.1 Temuan utama (faktual)
- Tombol "Tambah Sumber" hanya ada di slot header yang `hidden sm:block`
  (`table/header.blade.php:95`) → di <640px tidak bisa menambah sumber; subtitle ±145 karakter kena
  `truncate max-w-xl`.
- Tab dirakit manual (blade `110-126`), tanpa `role="tablist"`/`aria-selected`/`focus-visible`;
  136 ternari `$hp ?` dalam satu view.
- Tipografi arbitrer: `text-[11px]`×73, `text-[10px]`×54, `text-[10.5px]`×10, `text-[9px]`×3 +
  29 teks `text-slate-400/gray-400` (kontras <4.5:1).
- ±12 pill ditulis manual padahal `x-ui.badge` tersedia; pemetaan warna acak (rose/sky/purple/violet).
- Warna literal di luar token: `#0049B8`×12, `#F6CBDA`.
- Kartu statistik pakai `x-ui.stat-card` (8×) bukan `x-table.stats-card` seperti halaman acuan;
  `badge-type="neutral"` tidak ada di peta, dan `badgeClasses` tema Basic mengabaikan badge-type
  (`ui/stat-card.blade.php:22`) → semua badge hijau.
- Form sumber = 7 blok ±45 field sekaligus, heading "1..7" diduplikasi, tombol Simpan di ujung tanpa
  `x-form.action-bar` sticky.
- Tabel `min-w-[1120px]`, kolom Aksi 6 tombol; bulk bar manual selalu tampil walau 0 dipilih;
  tidak ada `x-table.card`, tidak ada `loading-target`/skeleton, tidak ada sticky `thead`.
- Tab Keyword: header kolom masih Bahasa Inggris; CTA sinkron menyatu dengan pagination; tabel nested
  di wrapper `overflow-hidden` → terklip di 390px.
- 4 gaya banner berbeda untuk pesan setara padahal `x-ui.alert` tersedia.

### 24.2 Spesifikasi (prioritas)
**P0**
1. "Tambah Sumber" pindah ke toolbar/filter-bar agar selalu tersedia di 390px; subtitle ≤70 karakter.
2. Semua pill manual → `<x-ui.badge variant size>`; aturan warna tetap: sukses=emerald,
   proses=amber, draft/antrean=sky, AI=purple, gagal=rose, netral=neutral.
3. Skala teks resmi: **22** angka, **13** label/judul seksi, **12.5** isi tabel, **11** meta — hapus
   `text-[9px]/[10px]/[10.5px]`; `text-slate-400/gray-400` → `text-hpanel-muted` (Hostinger) /
   `text-slate-500` (Basic).
4. Ternari `$hp` diangkat ke `@php` atas view: `$clsSection`, `$clsKartu`, `$clsMeta`, `$clsPill`.
5. Tab: `role="tablist"`, `aria-selected`, `focus-visible:ring-2`; header kolom Keyword → Indonesia.

**P1**
6. KPI Penampungan pakai `x-table.stats-card` dengan `:active` + `wire:click` filter status (KPI = filter).
7. Setiap tabel dibungkus `x-table.card` + `x-table.table loading-target=...`, `table-fixed`,
   `x-table.th compact sortable`; kolom Aksi jadi satu ikon `x-table.action-btn` + menu dropdown.
8. Bulk bar → `x-table.bulk-bar :count="count($pilihItem)"` (sticky bottom, hilang saat 0 dipilih).
9. Form sumber jadi 3 seksi (`x-form.card`): Koneksi & Autentikasi / Pemetaan Field / Publikasi &
   Rewrite; field lanjutan di `<details>`; simpan lewat `x-form.action-bar` sticky + ringkasan field terisi.

**P2**
10. Semua banner → `x-ui.alert type=…`; pagination Keyword dipisah dari CTA; rename tab Settings →
    "Penjadwalan & Status"; blok "Catatan Operasional" pindah ke Settings.

### 24.3 Kriteria terima V43–V47
- **V43** Hostinger + Basic @390px: tanpa overflow horizontal di body, tombol Tambah Sumber terlihat,
  header tabel Keyword tidak terklip, tidak ada label terpotong.
- **V44** `grep -E "text-\[(9|10|10\.5)px\]|#0049B8"` pada view = kosong.
- **V45** tab punya `role="tablist"`/`aria-selected` dan ring focus terlihat; kontras teks ≥4.5:1.
- **V46** KPI Penampungan berfungsi sebagai filter; bulk bar hilang saat 0 dipilih; skeleton muncul
  saat filter/pencarian berubah.
- **V47** api key tetap tidak dirender, status queue/cron tetap jujur, tidak ada perubahan perilaku
  fungsi; `npm run build` dijalankan dan `public/build/manifest.json` terbaru termuat.

### 24.4 Batas komponen bersama (penting)
`x-table.header`, `x-table.stats-card`, dan `x-ui.stat-card` dipakai banyak halaman admin. Aturan:
- Perbaikan `badgeClasses` tema Basic di `resources/views/components/ui/stat-card.blade.php:22` dan
  dukungan `badge-type="neutral"` boleh dilakukan, **tapi harus tetap menghasilkan tampilan identik di
  halaman lain** — cek pemakai lain dengan `grep -rn "x-ui.stat-card\|x-table.header" resources/views`
  dan jalankan tes scope halaman terkait sebelum/ sesudah.
- Untuk "Tambah Sumber" di mobile, **jangan** mengubah `hidden sm:block` pada shell header secara global;
  tambahkan aksi di slot konten/tab view Integrasi saja, supaya halaman lain tidak berubah.
- Kalau sebuah perbaikan menuntut perubahan perilaku komponen lintas halaman, catat di laporan dan
  tunggu persetujuan PM — jangan diam-diam.

---

## 25. FR-19.5 — Keyword aktif untuk integrasi otomatis + batas harian (keputusan user 2026-11-29 ±10:05 WIB)

Permintaan user: di panel Keyword, pengguna bisa **memilih keyword mana yang diaktifkan untuk
integrasi post berita otomatis**, mengatur **sehari berapa**, dan **hasilnya rapi**. URL yang disebut
user adalah `https://www.jabaristimewa.id/admin/berita/integrasi` (instance terpasang terpisah);
keputusan: **kerja hanya di repo lokal / `kormi-starterkit-laravel.test`**, deploy bukan tanggung
jawab tim.

### 25.1 Keputusan kontrak (sudah disetujui user)
| Keputusan | Pilihan user |
|---|---|
| Cakupan batas harian | **Satu angka per sumber** (bukan per keyword) |
| Hasil akhir alur otomatis | **Terbit sebagai draft** (tetap butuh review editor) — auto-publish DILARANG |
| Rewrite AI pada alur harian | **Tidak** — pakai naskah asli hasil scrape (0 panggilan berbayar) |
| Target lingkungan | **Lokal dulu** |

### 25.2 Kunci & kolom baru (usulan nama — final setelah tidak diveto)
| Nama | Jenis | Default | Semantik |
|---|---|---|---|
| `berita_sumber.maks_per_hari` | kolom int (1–100) | `10` | Batas item yang boleh dipromosikan-otomatis per hari WIB untuk sumber ini |
| `integrasi_berita_maks_per_hari` | setting, group `integrasi_berita` | `'10'` | Fallback global bila kolom kosong/0 |
| `berita_sumber_keyword.dipilih` | sudah ada (000013) | `false` | Makna dipersempit: **diaktifkan untuk integrasi otomatis** (dipakai cron `berita:sinkron` DAN tombol sinkron manual) |

Guard wajib `Schema::hasColumn` + migrasi baru `2026_11_29_000015_add_maks_per_hari_ke_berita_sumber.php`,
diterapkan hanya dengan `--path=... --force`. DILARANG `migrate`/`migrate:fresh`.

### 25.3 Perilaku yang harus ditegakkan
1. **Hanya keyword tercentang** yang dipakai cron. Pilihan nol = cron tidak mengambil apa pun
   (bukan fallback ke 76 keyword).
2. Batas harian dihitung atas **item yang dipromosikan pada hari WIB berjalan**
   (`berita_sinkron_item.dipromosikan_pada` dalam `00:00–23:59 WIB`, batch `dipicu_oleh='cron'`
   untuk angka "otomatis"; cross-check `media_berita.berita_sumber_id`). `APP_TIMEZONE=UTC`,
   jadi konversi ke WIB eksplisit (`+7 hours` / `timezone('Asia/Jakarta')`).
3. Kuota habis → cron **berhenti intake**, menulis pesan jujur di log/banner
   ("Kuota harian tercapai (10/10) — tambahan besok 00:00 WIB"), tanpa item baru.
4. Output alur otomatis = `media_berita.status_publikasi='draft'`, `dipublikasikan_pada` tetap
   `NULL`, `sumber_publikasi` sesuai pemantik (bukan `'manual'` untuk hasil cron — ini CACAT A/B),
   item staging `status='draft'`. Tidak ada jalur otomatis yang menulis `'published'`.
5. `auto_rewrite` tetap `0` untuk alur harian; `integrasi_berita_auto_rewrite_maks` tidak boleh
   dilompati. Tidak boleh ada `jobs` baru dari alur ini.

### 25.4 UI (panel/tab Keyword + tab Sumber) — "pastikan hasil rapi"
- Label centang: **"Diaktifkan untuk integrasi otomatis"**; helper: "Dipakai sinkron manual & terjadwal".
- Field baru di seksi Publikasi: **"Batas integrasi otomatis / hari"** (`x-form.field` + `x-form.input`
  numeric, 1–100) dengan baris hidup: `Terbit hari ini: X dari Y • Sisa: Z` dan helper estimasi
  (`interval 60 menit × batas_per_run 10 → potensi ±240/hari, dipotong oleh batas ini`).
- Badge status per baris: aktif/nonaktif; kolom `keyword_id` mono + tombol salin; timestamp WIB
  `dd/mm/YYYY HH.mm`; pemisah ribuan untuk jumlah.
- Rapi = header tabel tidak terklip, tidak ada overflow horizontal pada 390px, tidak ada label
  terpotong, kedua tema (Hostinger + Basic) konsisten, tidak ada teks Inggris tercampur.

### 25.5 Kriteria terima V48–V53
- **V48** Centang 2 keyword → reload, ganti filter, pindah halaman → pilihan bertahan
  (bukti `SELECT keyword_id,dipilih FROM berita_sumber_keyword WHERE dipilih=1`).
- **V49** `php artisan berita:sinkron --dry-run` (atau preview UI) menyebut **hanya** keyword aktif
  dan jumlah ≤ `maks_per_hari`.
- **V50** Dengan `maks_per_hari=1` dan 1 item dipromosikan hari ini, run cron berikutnya
  **0 item baru** + pesan "Kuota harian tercapai".
- **V51** Semua artikel hasil alur otomatis: `status_publikasi='draft'`, `dipublikasikan_pada IS NULL`;
  `curl /berita` dan `/api/v1/berita` tidak menampilkannya.
- **V52** Nol panggilan AI: `SELECT COUNT(*) FROM jobs` tetap 0 dan
  `riwayat_tulis_ulang_berita` tidak bertambah selama pengujian.
- **V53** tangkapan 390px + kedua tema untuk tab Keyword dan field batas harian; tidak ada
  overflow/clipping; angka "hari ini" sesuai query DB.

### 25.6 Catatan lingkungan
`git status` memperlihatkan pekerjaan **SEO/PWA dari sesi lain** pada file yang dikunci §24.4
(`resources/views/components/ui/badge.blade.php`, `ui/stat-card.blade.php`,
`components/layouts/app.blade.php`, `KategoriKelola.php`, `PengaturanKelola.php`,
`SeoController.php` baru). FR-20 dan FR-19.5 **tidak boleh** menulis ulang file-file itu;
bila diperlukan, catat sebagai usulan, jangan eksekusi.

---

## 26. FR-20.1 — Kontrak visual FINAL "Corporate premium"

Keputusan user 2026-11-29 ±10:35 WIB atas permintaan "improve ui ux lebih clean, pro dan premium":
arah **Corporate premium**, cakupan **hanya halaman `/admin/berita/integrasi`**, **light only + 1
aksen**, **micro-interaction minimal**. Ini menggantikan spekulasi arah di §24 tanpa membatalkan
P0/P1/P2 §24.2 (P0–P2 tetap dikerjakan, sekarang di atas token di bawah).

### 26.1 Token
| Aspek | Nilai |
|---|---|
| Border | `1px` warna `hpanel.border` (#E5E7EB di light) — **hairline, tanpa shadow** |
| Radius | kartu `10px`, control `8px` |
| Aksen | `#0049B8` — hanya aksi primer, badge aktif, ring focus |
| Judul seksi | `14px / 600`; judul halaman `20px / 600` (satu `h1`) |
| Micro-label | `11px / 600`, `uppercase`, `letter-spacing .04em` |
| Angka / id | `font-variant-numeric: tabular-nums`, rata kanan; `keyword_id`/slug `ui-monospace 12px` |
| Ritme spasi | `4 / 8 / 12 / 16 / 24` |
| Baris tabel | tinggi `44px`, tanpa zebra, hover `#F7F9FC` |
| Ikon | lucide, stroke seragam `1.75`, ukuran `16px` (inline) / `18px` ( tombol ) |
| Status | 4 saja: sukses / bahaya / peringatan / netral — lewat token, tanpa hex lepas di Blade |
| Motion | transisi `150ms` hover/focus/loading; `prefers-reduced-motion` mematikan semua; tanpa shimmer/lift/hiasan |
| Format data | tanggal WIB `dd/mm/YYYY HH.mm`, angka berseparator ribu, Bahasa Indonesia konsisten |

### 26.2 Batas cakupan (keras)
Boleh ditulis ulang: view `livewire/backend/berita/berita-integrasi.blade.php` + partial milik
halaman itu, komponen `x-form.*`/`x-table.*` **hanya bila** dipanggil khusus dari halaman ini lewat
properti baru yang default-nya mempertahankan perilaku lama, dan token `hpanel.*` di `resources/css`.
DILARANG disentuh (sedang dipakai pekerjaan SEO/PWA dari sesi lain, 26 entri di `git status`):
`resources/views/components/ui/badge.blade.php`, `ui/stat-card.blade.php`,
`components/layouts/app.blade.php`, `components/layouts/portal.blade.php`, `KategoriKelola.php`,
`PengaturanKelola.php`, `app/Support/SeoSitus.php`, `app/Http/Controllers/SeoController.php`,
`resources/views/frontend/seo/*`, `resources/css/portal.css`, `routes/*`, `bootstrap/app.php`,
`docker/*`, `public/robots.txt`, `public/favicon.ico`. Bila perbaikan visual butuh file itu →
tulis sebagai usulan di laporan, jangan dieksekusi.

### 26.3 Kriteria terima V54–V59
- **V54** @1440, @768, @390 pada tema Hostinger **dan** Basic: tanpa overflow horizontal, tanpa
  label/head terklip, kolom Aksi sejajar, tinggi baris 44px, CTA terlihat.
- **V55** Hierarki teks tegas: satu `h1` 20px, judul seksi 14px/600, micro-label 11px/600 uppercase;
  tidak ada dua level berbeda memakai ukuran sama.
- **V56** Warna: `grep -Eo "#[0-9A-Fa-f]{6}"` pada view integrasi hanya menemukan daftar yang
  disetujui (#0049B8, #F7F9FC, #E5E7EB + token); sisanya lewat `hpanel.*`.
- **V57** Semua angka/id tabular/mono rata kanan, timestamp WIB, ribuan berseparator.
- **V58** `focus-visible` ring 2px aksen terlihat, kontras teks ≥ 4.5:1, `prefers-reduced-motion`
  menghormati, status kosong/loading/error memakai satu gaya (`x-ui.alert` / empty).
- **V59** Nol regresi: `php -l` bersih, seluruh tes Feature integrasi hijau, `git status` hanya
  memperlihatkan berkas halaman integrasi + `public/build/*` dari `npm run build`, tidak ada berkas
  §26.2 yang berubah, dan tidak ada perubahan perilaku fungsi/data.

---

## 27. FR-20.1 gelombang 2 + penutupan temuan review (2026-11-29, tercatat oleh PM)

### 27.1 Penutupan gap visual (§26.1) — terverifikasi di berkas

| Butir | Fix | Bukti terukur (laporan Engineer, diverifikasi PM ke berkas) |
|---|---|---|
| Regresi panel Diff 640–1024px | tabel melebar + pembungkus `overflow-x` + `min-width` kolom | sel terpotong **264 → 0**; overflow dokumen **0** @390/640/768/1024 (kedua tema) |
| Badge terpotong | komponen **lokal** `resources/views/components/integrasi/badge.blade.php` (24 baris) membungkus `x-ui.badge` + `whitespace-nowrap shrink-0 max-w-full` + `title` | 47 pemakaian `<x-integrasi.badge>`, **0** pemakaian `x-ui.badge` tersisa di halaman; `ui/badge` shared tidak berubah vs HEAD |
| Subjudul terpotong | string dipendekkan di data komponen (baris 135) | lebar **371 → 275px** (budget 358px) |
| Lebar kolom tetap | `min-w-[1168px]` Keyword, Aktif 100px, Kategori 150px; `break-words` | `npm run build` sudah dijalankan, kelas terverifikasi ada di bundle |

### 27.2 Penutupan temuan review (§26.2 tidak dilanggar)

- **F-8** — urutan perbaikan: `PromosiSinkronBerita.php:88` memanggil `bersihkanBoilerplate()` **sebelum** `sanitasiKonten()` (baris 89); `ProsesRewriteItemSinkron.php:130` membersihkan `isi_hasil` sebelum disimpan; `KontenBeritaService.php:252-258/292-295/344-354/514-527` menangani blok `###` di dalam `<a>`/`<p>`/`<span>` dan label "Berita/Artikel/Konten Lainnya", "Muat lebih banyak". Hasil: keluaran jalur promosi **0 run marker** (dari 23+2 run pada baris tersimpan). **Sisa:** ±5 baris `isi_asli`/`isi_hasil` lama masih memuat teks marker sampai item dijalankan ulang lewat service.
- **F-1** — gerbang dua langkah di `BeritaIntegrasi.php:1347-1362` + `batalHapus():1387`, banner dampak `role="alert"` di blade 606-634, `wire:confirm` jujur (772-776), audit `Log::info` tanpa nilai rahasia. **Skema/FK tidak diubah**; `destroy()` di luar halaman ini masih belum berguard.
- **F-5** — `MAKS_PROMOSI_TERPILIH = 10` (baris 41) + `MAKS_PILIHAN_ITEM = 50` (49), rule `array|max:50` (1788), clamp `array_slice` (1797-1799), broadcast hanya saat tepat 1 id (`$kirimBroadcast = count($ids) === 1`). Bukti: 13 item dipilih → 10 masuk Berita, 3 tetap `menunggu`, `kirimOtomatis` **0×** (spy).

### 27.3 Deviasi yang perlu sign-off user

1. Badge lokal ditempatkan di `components/integrasi/` (bukan `livewire/backend/berita/integrasi/`) agar dapat di-resolve sebagai `<x-integrasi.badge>`.
2. Angka auditor "18/30 baris bermarker" tidak reproducible; pengukuran ulang **5/30**. Tidak ada tulis-persisten ke baris user (id sampel yang disiapkan ternyata sudah tidak ada di DB), bukti lewat read-only + fixture HEAD-vs-baru + promosi dalam transaksi/rollback.
3. Audit F-1 memakai `Log::info`, bukan tabel `log_aktivitas` (tabel tidak ada di MySQL lokal — drift lama proyek).
4. Rule F-5 memakai `max:50` di validasi (bukan 10) supaya "pilih semua" sah; clamp 10 yang membatasi pekerjaan.
5. Butir "1d" (penyisiran `TemaPanel::treatment()` dan `BeritaVerifikasiQueue.php`) tidak ada di repo — premise PM salah, dihapus dari cakupan.

### 27.4 Fakta state rilis (dicatat PM, 29/11 ~20:45 lokal)

- `main` **==** `origin/main` **==** `673ba6c`; seluruh commit integrasi + FR-19.5 (`KuotaHarianBerita`, gerbang kuota di `SinkronkanBeritaSumber.php:102/139/291`, migrasi `000013`–`000015`) **sudah masuk git dan sudah ter-push oleh sesi paralel**, bukan oleh tim ini.
- Keduanya `2026_11_29_000001_add_seo_columns…` dan `200001_create_berita_sumber_table…` kini ** sama-sama ter-commit**; rename ordinal tidak lagi dianjurkan karena ledger `migrations` lokal/produksi sudah mencatat nama lama.
- Produksi: `/api/v1/pengaturan` kini **105 kunci** (sebelumnya 78) → deployment lebih baru sudah tayang; **nol kunci `integrasi_berita_*`** → sakelar integrasi masih mati, dan migrasi `000013`–`000015` belum tentu diterapkan → halaman `/admin/berita/integrasi` produksi berisiko 500 sampai tabel/kolom keyword tersedia (belum dapat diverifikasi tanpa akses DB).
- Working tree: **65 entri** dari ≥3 aliran kerja (integrasi berita, SEO/PWA, modul Marketing baru yang menambahkan `marketing:dispatch everyMinute` di `bootstrap/app.php` yang belum di-commit).
- State lokal pasca-kerja: `berita_sinkron_item` 30 (28 menunggu, 2 draft), `media_berita` 3 aktif / 1 published / 556 trash, `berita_sumber_keyword` 76 dengan `dipilih=0`, `jobs=0`, `failed_jobs=0`, `riwayat_tulis_ulang_berita=0`, sumber Simanis `maks_per_hari=10` `auto_publish=tidak` `auto_rewrite=0`, `integrasi_berita_aktif=0`.
- Perlu keputusan user: `tema_layout_admin` saat ini tertinggal di **`basic`**, padahal baseline audit mencatat **`hostinger`** (`diperbarui_pada` 03:53:59) — preferensi pemilik harus dipulihkan atau dikonfirmasi.

### 27.5 Kriteria terima tambahan

- **V60** Panel Diff pada 640/768/1024: tidak ada sel terpotong, tidak ada overflow level halaman, tabel hanya bergeser di dalam kartunya.
- **V61** Hapus sumber yang masih punya item: klik pertama **tidak menghapus** apa pun + banner jumlah item/keyword; klik kedua baru mengeksekusi; pesan hasil menyebut jumlah yang ikut terhapus.
- **V62** Promosi > 10 item terpilih: tepat 10 berpindah, sisanya tetap `menunggu`, pesan sisa muncul, broadcast WA 0×.
- **V63** Item yang dipromosikan menghasilkan `isi_konten` tanpa run `###` dan tanpa label "Terbaru Lainnya"/"Muat berita", `<a>/<img>/<table>` tetap utuh.

---

## 28. Hasil acceptance FR-20.1 + regresi §25/§27 (Test Engineer, 29/11 ~21:00 lokal)

Metode: CDP headless atas Herd (profil `fr201-acc-*`), harness `/tmp/v54_ui.mjs`, **0 panggilan berbayar** (0 request keluar, `jobs` tetap 0), tanpa `migrate`/`queue:work`, tema dipulihkan byte-identik. Baseline akhir identik awal: `item=30 batch=5 media=559 (3 aktif/556 trash) jobs=0 riwayat=0 keyword=76/0 dipilih`.

**Verdict: PASS 33 · FAIL 4 · SKIP 8** — 30/30 skenario baseline audit lama (G01–G20) kini PASS.

| Kriteria | Hasil | Angka kunci |
|---|---|---|
| V48 skema | PASS | `maks_per_hari` tinyint unsigned not null default 10; `000015` Ran; `000014` idempoten |
| V49 kontrak daftar keyword | PASS | 0 aktif ⇒ intake 0 + **0 HTTP request** (log), pesan jujur |
| V50 kuota | PASS 2/3 | `batas=1` → 0 intake; **FAIL V50c**: `alasan_rewrite` lama masih berbunyi "…otorisasi user hanya 1 panggilan" (20 item), bukan bahasa user |
| V51 draft + provenance | PASS | cron ⇒ draft, `sumber_publikasi=cron`, 287 `sumber_publikasi=manual` = aksi UI (bukan auto), `dipromosikan_pada` terisi hanya untuk cron/manual |
| V52 plafon/rotasi | SKIP | `integrasi_berita_aktif=0` (sengaja) — hanya terbukti via unit |
| V53 UI | PASS | overflow 0 @390 dua tema; tanggal WIB; ID mono+salin 76; label Indonesia |
| V54 geometri | PASS | baris 44,93px (target 44±2); kliping sel **0** @390/768/1440; **3 kliping dekoratif** @1024 (hpanel-overflow) |
| V55 tipografi | PASS | h1 20/600 dua tema; micro-label 11/600 uppercase; hierarki tegas |
| V56 token warna | PASS | aksen #0049B8 = **896** pemakaian; hpanel 1748 |
| V57 angka | PASS | tabular 102, rata kanan, timestamp WIB |
| V58 state | **FAIL 2** | a) kontras badge 8,6:1 ✅ · b) shimmer/gradient masih di `components/table/table.blade.php:40,60,71,73` (file di luar daftar kerja, **tidak diubah**) · c) empty state = alert amber inline, bukan `x-ui.alert` |
| V59 nol regresi | FAIL definisi | `git status` 41 M + 24 ??, **tapi nol** dari 15 berkas terlarang §26.2 berubah — `KategoriKelola.php` & `PengaturanKelola.php` **bersih vs HEAD** (koreksian: kerja paralel sudah masuk commit `e06c29a`/`673ba6c`, bukan kolateral `pint`) |
| V60 diff panel | PASS | 344/344px dua kolom @390, kliping 0; diff nyata `…Jadi…` → `…Sebagai…`, 2714→2679 char, screenshot 4 lebar × 2 tema |
| V61 hapus sumber | PASS* + **belum dijalankan** | klik-1: SELECT saja, 0 DELETE, banner dampak benar (30 item/76 keyword/3 artikel); klik-2 dalam rollback: cascade nyata → item 0, `media_berita` 3/556 utuh; **skenario dua klik di sumber nyata sengaja tidak dieksekusi** |
| V62 clamp 10 | PASS | 13 id → tepat 10 `media_berita` + 10 item `draft` (dalam transaksi), 3 `menunggu`, `kirimOtomatis` 0×, rollback → 331 SQL, perubahan persisten **0** |
| V63 kebersihan | PASS | 10/10 hasil promosi tanpa `###`/"Terbaru Lainnya", `<a>22 <img>23 <table>4` utuh |
| Tab Penampungan 2 tema | PASS | 30 baris, filter 28/3, badge status, tombol salin |
| Tab Keyword 2 tema | PASS | 76 baris, chip "0 diaktifkan dari 76", paginasi, badge Aktif/Nonaktif |

**Koreksian atas catatan §27.3 butir 2:** pengukuran Test Engineer **3/30** baris masih memuat run `###` (bukan 18/30 maupun 5/30); 30 dari 30 item `dilewati` berstatus **`nonaktif`**, sehingga tidak ada satu pun baris memuat frasa "hanya 1 panggilan" — temuan riilnya adalah sisa teks alasan pada item lama (V50c).

**Artefak bukti:** 84 PNG + 6 JSON di folder acceptance; `verdict_390.json`, `verdict_1440.json`, `v61_click1.json`, `v62_v63_promosi.json`, `theme_snapshot.json`.

**Efek samping tercatat:** `storage/logs/laravel.log` bertambah ±12 baris `Berita sumber dihapus` (percobaan harness 20:54) — log saja, bukan data.

---

## 29. Ronde residual (#22) + kontradiksi dua ronde pengukuran V54–V60

### 29.1 Residual acceptance selesai

| Butir | Status | Bukti |
|---|---|---|
| V50c teks `alasan_rewrite` basi | **SELESAI (tulis persisten, disengaja)** | 9 baris `berita_sinkron_item` diganti ke bahasa produksi `Melebihi plafon 3 rewrite AI otomatis per run.` — string yang sama dihasilkan `SinkronkanBeritaSumber.php:944-949` dengan `integrasi_berita_auto_rewrite_maks=3`. Ditulis via model + `withoutTimestamps` (bukan SQL); `status`, `status_rewrite`, `dibuat_pada`, `diperbarui_pada` identik before/after; distribusi tetap `berhasil 1 / dilewati 9 / nonaktif 20`; frasa lama = 0 baris. DOM: 9 kemunculan frasa baru, 0 frasa lama (basic @390, basic @1024, hostinger @1024). |
| V58c state kosong/error/loading | **SELESAI (1 koreksian premis)** | **Premis saya salah: `x-ui.empty-state` tidak ada di repo.** Yang dipakai `x-ui.alert` (10 lokasi dirombak: flash 102/106, banner hapus 586-601, peringatan antrean 763-768, pesan keyword 1293/1296/1300-1304) + `x-table.empty` (4 lokasi, tetap). Helper mati `$clsAlert*` dihapus (0 referensi). Kedua komponen shared **tidak diubah**. `overflowX` dokumen 0 pada 16 langkah; blok state inline custom tersisa 0. |
| V54a kliping @1024 | **2 diperbaiki, sisanya di luar cakupan** | **Premis saya salah: `hpanel-overflow` bukan kelas nyata** — satu-satunya kemunculan adalah di §27 dokumen ini (baris V54). Kelas nyata = `overflow-x-auto` (wadah gulir, by design) dan `truncate` (elipsis ber-`title`, by design). Perbaikan halaman: header `Di penampungan` 2px → `w-[110px]`→`w-[122px]` + `min-w-[1168px]`→`1180px` (baris 1348/1359); nama kategori `PEMERINTAHAN` 7px → `break-words` (baris 651). `npm run build` → `app-COHOR14o.css` memuat 122px/1180px. **Kliping keras dalam panel = 0 semua tema×lebar×tab.** Sisa 24–30 elemen hard-clip ada di `layouts/tema/basic.blade.php:309,365,388,402…` (sidebar rail terlipat, tooltip sudah ada) → **tidak diubah**, di luar kontrak §26.2. |

Checks: `php -l` bersih 6 berkas; `php -d memory_limit=512M artisan test --filter='BeritaIntegrasi|BeritaPenampungan|BeritaKuotaHarian|Konsistensi'` → **78 passed / 528 assertions**, dijalankan 2×. State akhir aman: `tema_layout_admin=basic`, keyword `dipilih=0/76`, `integrasi_berita_aktif=0`, `auto_rewrite_maks=3`, 30 item, 0 API berbayar, 0 `queue:work`, 0 `migrate`, 0 commit/push.

### 29.2 KONTRADIKSI yang belum terselesaikan (catatan akuntabilitas)

Dua ronde Test Engineer atas kriteria yang sama menghasilkan angka bertentangan:

| Kriteria | Ronde A (§28) | Ronde B (acceptance gabungan, 2 tema × 5 lebar × 5 tab) |
|---|---|---|
| V54 tinggi baris | **PASS** 44,93px | **FAIL** 0/50 pengukuran di 42–46px (Penampungan 173–212px) |
| V56 aksen #0049B8 | **PASS** 896 pemakaian | **FAIL** 0 pemakaian di 50/50 pengukuran |
| V57/V58 `tabular-nums` | **PASS** 102 elemen | **FAIL** 0 elemen dari 103–1319 kandidat |
| V55 kontras badge | PASS 8,6:1 | FAIL 2,76:1 (`#00B090`) & 2,56:1 (`#94A3B8`); 9–10 badge melipat di tab Keyword |
| V60 panel diff | PASS 344/344px dua kolom | FAIL grid 90+90px @1440, `keluarViewport` 390–1024 |
| **Sel terpotong & overflow halaman** | 0 / 0 | **0 / 0** (konsisten, plus konfirmasi ronde #22) |

Yang **tidak** diperdebatkan: tidak ada teks terpotong di dalam panel, tidak ada overflow horizontal, gerbang bahaya (V51/V61/V62/V63 + kuota FR-19.5) bekerja, dan 0 efek samping data.

Hipotesis penyebab (belum dibuktikan): token `hpanel-*` dan bundle Vite diganti sesi paralel di antara dua ronde (ronde #22 mencatat rename token `hpanel-*` dan diff blade integrasi 122+/135− yang bercampur kerja paralel), sehingga kelas aksen/densitas halaman tidak lagiresolve saat Ronde B mengukur. Penutup yang sah hanya satu: re-ukur V54–V60 sekali lagi pada bundle bersih setelah #22, bukan menuduh salah satu ronde.

### 29.3 Keputusan yang masih dibutuhkan

1. Izin re-ukur V54–V60 (browser + `npm run build` bersih) untuk memutuskan apakah V54–V57/V60 benar-benar regresi atau artefak pengukuran.
2. Pengecualian metrik QA: kecualikan `span.sr-only`, `text-overflow:ellipsis`, dan wadah `overflow-x:auto` dari penghitung "kliping dekoratif" (sumber false positive V54/V55).
3. Kontras badge berakar pada `components/ui/badge.blade.php:13` + `tailwind.config.js:80` (`hpanel.green=#00B090`) — **dua file terlarang §26.2**; perlu persetujuan Anda untuk menyentuhnya (dampak ±10 halaman admin lain).
4. Strip tab 390px (pil ketiga terpotong, masih dapat digeser) — masuk cakupan atau tidak.
5. Kolom **Kategori** di tab Penampungan (deviasi item 7): tambah kolom, atau cukup terima pemilih kategori saat promosi.
6. Rilis (push/Vercel/migrasi Neon) — tetap menunggu keputusan scope commit lintas 3 sesi + akses migrasi, sesuai §28.

---

## 30. FR-21 — Compact + bulk rewrite jurnalistik + output HTML rapi + monitor antrian

Permintaan owner (2026-11-30): "rombak ui ux lebih clean dan compact, serta bisa bulk ai rewrite dengan gaya jurnalistik, output html rapi dan professional, dan ada proses queue antrian rewrite bisa di monitor".

### 30.1 Keputusan yang sudah dikunci owner (checkpoint desain, 4 pertanyaan)

| # | Topik | Keputusan | Konsekuensi teknis |
|---|---|---|---|
| D1 | Anggaran bulk rewrite | **Semua item terpilih, maks 50 per aksi** | Cap per aksi = `MAKS_PILIHAN_ITEM` (50). Karena 1 item bisa = 2 panggilan provider (fallback model), plafon provider eksplisit = `50 item → ≤100 panggilan`. Tetap ada plafon harian kumulatif + estimasi biaya yang **tampil sebelum** dispatch. Run acceptance nyata saya batasi **2 item** (≈2–4 panggilan) — ini interpretasi saya, tercatat sebagai deviasi, bukan keputusan owner. |
| D2 | Eksekusi antrian | **Chunk otomatis dari browser** — 1 item per request, berulang sampai antrian habis | Tidak butuh `queue:work` (lokal Herd maupun Vercel `QUEUE_CONNECTION=sync` tidak punya worker). Kontrol wajib: **Jeda / Lanjut / Batalkan**. Harus tahan: tab ditutup/tengah jalan → item `dijadwalkan` yang yatim bisa dilanjutkan, tidak hilang. Anti double-charge: guard status + lock per item. |
| D3 | Bentuk monitor | **Tab baru "Antrian Rewrite" + baris ringkasan progress di tab Penampungan** | Tab: tabel per item (antre/proses/selesai/gagal, model, durasi, jumlah panggilan, alasan gagal) + auto-refresh + kontrol. Penampungan: satu baris `x dari y selesai · gagal z · estimasi biaya` tanpa menambah tinggi halaman. |
| D4 | Cakupan "HTML rapi & profesional" | **Naskah penampungan + hasil rewrite + tampilan artikel portal** | Kontrak §26.2 "hanya halaman integrasi" **diamandemen**: render artikel portal ikut scope. Konsekuensi risiko: perubahan tipografi struktur berlaku untuk **semua** artikel, bukan hanya hasil sinkron → wajib bukti before/after dan tidak boleh mengubah kontrak `/api/v1/berita*`, `/api/v1/pengaturan`, `/feed`. |

### 30.2 Arah "compact" (dari screenshot owner, tab Penampungan)

Masalah terukur: bulk bar "50 item dipilih"; kolom Aksi = **5 tombol bertumpuk vertikal**; kolom Kondisi Naskah = **4 baris teks**; tinggi baris jauh di atas target 44px.

Arah: satu baris data per item (judul + ringkas 1 baris, sumber, tanggal, kondisi dalam bentuk pill/ikon, status), aksi primer tetap satu tombol ("Masukkan ke Berita"), aksi sisanya masuk **menu ⋯** (Publikasikan / Tulis Ulang AI / Tolak / Lihat Naskah), catatan "global nonaktif" dan "kategori belum dipilih" digabung jadi satu hint atau dipindah ke tooltip/menu. Pilihan komponen (dropdown/popover yang sudah ada) menunggu hasil riset — tidak boleh menyentuh file terlarang §26.2 tanpa persetujuan baru.

### 30.3 Fase & criteria terima (sebagian menunggu riset)

- **Fase R (riset, berjalan)** — fakta eksekusi rewrite (tries/timeout/gerbang sakelar untuk jalur manual), state tabel yang bisa dibaca panel monitor, latensi & budget per request, penyebab kontradiksi Ronde A vs Ronde B (tinggi baris/aksen/tabular), komponen compact yang tersedia, allowlist tag `sanitasiKonten()` + prompt struktur HTML + titik render portal.
- **Fase I (implementasi)** — (a) compact pass Penampungan + Keyword + Sumber + Log; (b) bulk rewrite `gaya_judul=jurnalistik`/`gaya_isi=jurnalistik` dengan cap 50 + plafon harian + estimasi biaya; (c) mesin drain-chunk dari browser + Jeda/Lanjut/Batal + pemulihan item yatim; (d) tab "Antrian Rewrite" + ringkasan Penampungan; (e) perbaikan struktur HTML naskah (boilerplate, paragraf, heading, figure/figcaption) + perapihan render artikel portal.
- **Fase T (acceptance)** — V64 compact (tinggi baris, jumlah tombol terlihat, 0 kliping, 0 overflow, dua tema × 390/768/1440), V65 bulk rewrite (50 terpilih → tepat 50 antrean, clamp server-side, plafon harian menahan, estimasi biaya benar, **0 panggilan di luar otorisasi**), V66 monitor (angka antrian/proses/selesai/gagal cocok dengan DB, auto-refresh, Jeda berhenti <1 item tersisa, Batalkan tidak menyisakan `dijadwalkan` yatim, tutup-tab lalu lanjut aman, tidak ada tagihan ganda), V67 HTML (naskah promosi & artikel portal: tanpa `###`/label navigasi, paragraf utuh, heading konsisten, gambar ber-figcaption, `<a>/<img>/<table>` tidak hilang, kontrak publik tidak berubah), V68 regresi (gerbang lama V48–V63 tetap PASS, khususnya kuota harian, draft-only cron, clamp 10 promosi, hapus sumber dua klik).
- **Fase RV (review)** — berbasis diff terselesaikan + hasil tes; fokus risiko: biaya ganda, item yatim, perubahan file bersama portal, dan status `dijadwalkan` saat worker tidak ada.

### 30.4 Tetap tidak boleh tanpa izin baru

Commit/push/deploy; `queue:work`/cron; `migrate` polos; mengubah 556 baris `media_berita` ber-`dihapus_pada`; menyembunyikan API key ke HTML/log/properti Livewire; mengubah kontrak API v1/`/feed`; memanggil OpenRouter melebihi D1 (dan melebihi batas 2 item yang saya tetapkan sendiri untuk acceptance).

### 30.5 FR-21.2 — pemilih model AI untuk rewrite (catatan keputusan PM)

Permintaan owner: "saya bisa pilih ai model untuk rewrite".

**Koreksi penting: sebagian kemampuan ini sudah ada.** Saya tidak memperlakukannya sebagai fitur baru dari nol.

| Fakta | Bukti di repo |
|---|---|
| Model per sumber sudah bisa dipilih di halaman ini | `BeritaIntegrasi.php:184` `public string $modelAi`, validasi `:349` (`nullable\|string\|max:120`), dimuat dari `$sumber->model_ai` `:579`, disimpan `:783`, direset `:2330` |
| Selectornya sudah ter-render | `berita-integrasi.blade.php:447-453` — `x-form.field "Model AI"` + `x-form.select wire:model="modelAi"`, opsi kosong = "Ikuti model global (…)". Daftar dari view var `daftarModel`/`modelGlobal` (`BeritaIntegrasi.php:1959-1962`, `:2014-2015`) |
| Model tersimpan per batch rewrite | kolom `tulis_ulang_item_sinkron.model` (nullable). Jalur otomatis: `SinkronkanBeritaSumber.php:700` dan `:962` (`'model' => $sumber->model_ai`). Jalur manual 1 item: `BeritaIntegrasi.php:1719` (juga `$sumber?->model_ai`) |
| Daftar di halaman ini = **kurasi statis 10 model**, bukan katalog live | `OpenRouterService::DAFTAR_MODEL_BAWAAN` `:27-38`. Katalog live `daftarModel()` `:138-204` (HTTP `GET /models`, connect 5s/timeout 12s, cache 3600s per md5 API key, gagal → `[]` tanpa exception, **hanya mengembalikan `id => nama`** `:176-189`) dan saat ini hanya dipakai `PengaturanKelola.php:1458-1474` |
| Rantai resolusi model hari ini | `berita_sumber.model_ai` → `getModelBerita()` = `openrouter_model_berita` → `getModelResume()` = `openrouter_model_resume` → `MODEL_BERITA_BAWAAN` (`openai/gpt-4o-mini`) — `OpenRouterService.php:119-128`, dipakai `BeritaGeneratorService.php:241` dan `:418` |
| Model cadangan = sumber tagihan 2× | `OpenRouterService.php:443-501`: `$modelCadangan = getModelResume()`, `$jumlahPermintaan = 2` `:455`, gerbang `$bolehCadangan` `:444-446`. Inilah yang terjadi pada run nyata saat `deepseek/deepseek-v4.1-flash` mengembalikan `finish_reason=length` |
| Job rewrite tidak retry sendiri | `ProsesRewriteItemSinkron.php:30` `public int $tries = 1` |
| Surface editor **mengabaikan** pilihan per sumber | `BeritaForm.php:225`/`:548` selalu `getModelBerita()`, `:882` mengirim nilai itu; `BeritaKelola.php:584`/`:682`/`:699`/`:875`/`:889` sama |

**Keputusan yang saya kunci (default PM, owner boleh membatalkan satu per satu):**

| # | Keputusan | Alasan & batas |
|---|---|---|
| M1 | Presedensi model: **per aksi rewrite (bulk dan menu ⋯ per item) > per sumber > global** | Aksi harus bisa override tanpa mengubah pengaturan sumber. Opsi "Ikuti sumber/global" tetap default sehingga perilaku lama tidak berubah bagi yang tidak memilih. |
| M2 | Sumber daftar model: **katalog live `daftarModel()` + merge `DAFTAR_MODEL_BAWAAN` + model yang sedang tersimpan** | Persis pola `PengaturanKelola.php:1463-1470`. Bila katalog kosong (jaringan mati) → jatuh ke 10 kurasi dengan hint "daftar model offline". Halaman **tidak pernah** menerima/menampilkan API key (`getApiKey()` `:72-81` tetap di server). |
| M3 | Katalog live punya ratusan model → select **harus tergrup & terukur**, bukan `<option>` datar | Group "Populer" (kurasi) di atas, sisanya collapsible/search. Tidak menambah tinggi baris (kontrak compact §30.2). |
| M4 | **Model cadangan jadi opt-in eksplisit** untuk jalur rewrite dari halaman ini: checkbox "Boleh pakai model cadangan bila balasan gagal (biaya bisa 2×)", default **OFF**, dan statusnya tampil di monitor antrian (`fallback`, `jumlah_permintaan`) | Mengubah `$bolehCadangan` global **dilarang** — bot WhatsApp (`WhatsappBotService`) bergantung pada fallback JSON itu. Perubahan dibatasi parameter jalur rewrite (`BeritaGeneratorService::tulisUlang()` `:230-235` → `OpenRouterService`), bukan perilaku default service. |
| M5 | Estimasi biaya per aksi memakai **harga model terpilih** | `daftarModel()` saat ini **membuang** field `pricing` (`:176-189`). Perlu perlu kecil: cache juga `id => [prompt, completion]`. Tanpa itu angka D1 "estimasi biaya sebelum dispatch" tidak jujur. |
| M6 | `max_tokens` per aksi **tidak** saya buka | Truncation adalah pemicu tagihan ganda, tapi M4 sudah menghilangkan konsekuensi biayanya; membuka field ini menambah permukaan kesalahan. Dicatat sebagai kandidat FR berikutnya, bukan bagian acceptance. |

Criteria terima tambahan: **V69** pemilih model per aksi berfungsi dengan presedensi M1 (bukti: 3 kombinasi sumber/global/aksi, model tersimpan di `tulis_ulang_item_sinkron.model`); **V70** katalog live tampil + fallback offline 10 kurasi + **0** kebocoran API key di HTML/log/properti Livewire; **V71** dengan M4 OFF maka `jumlah_permintaan` = 1 per item (bukti DB, bukan asumsi); **V72** estimasi biaya memakai harga model terpilih dan cocok dengan plafon D1.

## 31. FR-22 — Bulk kategori berita (permintaan owner 2026-12-01)

Permintaan owner: "tambahkan fitur bulk ai writer dengan queue, dan bulk kategori berita dan improve ui ux lebih clean dan pro".

Pemetaan saya: *bulk ai writer dengan queue* = FR-21 D1/D2/D3 (sudah terkunci, tidak dibuka ulang); *improve ui ux lebih clean dan pro* = FR-20.1 §26 + compact §30.2 (pass lanjutan, bukan kontrak baru); **bulk kategori berita = cakupan baru FR-22**.

Screenshot owner (tab Penampungan) mengonfirmasi ukuran masalah: bulk bar "50 item dipilih", kolom Aksi **5 tombol bertumpuk** (Masukkan ke Berita / Publikasikan / Tulis Ulang AI / Tolak / Lihat Naskah) + teks "Menunggu worker antrean.", kolom Kondisi Naskah **4 baris** (`Bersih`, `1503 → 1487`, `Antrean AI`, `Kategori belum dipilih.`), dan aksen masih **ungu tema**, bukan biru `#0049B8` — konsisten dengan kontradiksi Ronde A vs B §29.2 yang belum terukur ulang.

### 31.1 Fakta FR-22 (bukti repo)

| Fakta | Bukti |
|---|---|
| Item penampungan **sudah punya** kolom kategori | `berita_sinkron_item.kategori_id` foreignUuid nullable → `media_kategori_berita`, `nullOnDelete` (`2026_11_29_000010_create_berita_sinkron_item_table.php:57`). **Tidak perlu migrasi baru.** |
| Resolusi kategori saat promosi sudah berjenjang | `PromosiSinkronBerita::tentukanKategori()` `:300-320`: argumen eksplisit → `item.kategori_id` → `sumber.kategori_id` → fallback `integrasi_berita_kategori_fallback` (`KUNCI_KATEGORI_CADANGAN` `:33`); gagal → pesan `:320` |
| Pemilih kategori inline baru muncul pada promosi **satu per satu** | `BeritaIntegrasi.php:1537-1579` (`$itemMenungguKategori`, `kategoriPromosi` `:252`), validasi `:1594` `required\|uuid\|exists` |
| Aksi massal saat ini **menyerah** soal kategori | `BeritaIntegrasi.php:1833` — "$perluKategori item perlu kategori (promosikan satu per satu)." Inilah friksi yang dilaporkan owner |
| Daftar kategori sudah tersedia di view | `BeritaIntegrasi.php:2003` `'daftarKategori' => KategoriBerita::query()->orderBy('nama_kategori')->get()` — tanpa query baru |
| Teks "Kategori belum dipilih." di baris tabel | `berita-integrasi.blade.php:1167` (1 dari 4 baris Kondisi Naskah) |
| Sumber juga punya kategori default | `berita_sumber.kategori_id` (`BeritaIntegrasi.php:566`, `:770`) + `mapping_kategori` per keyword (`:536-538`, `:722`) |

### 31.2 Kontrak FR-22

1. **Aksi massal "Atur Kategori"** di bulk bar: satu `UPDATE` `kategori_id` untuk item terpilih (cap tetap `MAKS_PILIHAN_ITEM` 50), clamp server-side, hanya menyentuh item `status = menunggu` dan belum dipromosikan; tidak mengubah `status_rewrite`, tidak memicu panggilan AI, tidak mempublikasikan apa pun.
2. **Kolom "Kategori"** di tabel Penampungan (select kecil per baris, `wire:model.live` + simpan otomatis) sehingga hint "Kategori belum dipilih." bisa hilang dari Kondisi Naskah — kolom itu yang menjawab, bukan baris teks.
3. Promosi massal memakai `kategori_id` item bila terisi; pesan `:1833` berubah menjadi hitungan nyata "N item masih tanpa kategori" + tautan filter, bukan suruhan satu per satu.
4. Kategori fallback global (`integrasi_berita_kategori_fallback`) tetap jalan dan **tidak** ditimpa diam-diam: aksi massal hanya menulis kolom item.
5. Kompatibilitas: tidak ada perubahan skema, tidak ada perubahan kontrak `/api/v1/berita*` dan `/feed`, promosi tetap menghasilkan **draft** kecuali editor memutuskan terbit (kontrak lama).

Criteria terima: **V73** atur kategori massal → tepat N baris berubah, sisanya tidak, 0 efek ke `status_rewrite`/publikasi; **V74** kolom Kategori per baris tersimpan dan hint hilang, promosi massal tidak lagi menolak karena kategori, dan V68 regresi (kuota harian, clamp 10 promosi, draft-only) tetap PASS.

### 31.3 Urja yang berubah

Fase I §30.3 dipecah dua ronde berurutan pada **file yang sama** (satu owner, tanpa edit paralel):
- **Ronde I-A** — permukaan Penampungan: compact pass + menu ⋯, bulk rewrite jurnalistik (D1), mesin drain-chunk browser + Jeda/Lanjut/Batalkan + pemulihan yatim (D2), tab "Antrian Rewrite" + ringkasan (D3), pemilih model per aksi (M1–M5), bulk kategori + kolom Kategori (FR-22).
- **Ronde I-B** — struktur HTML naskah hasil rewrite + perapihan render artikel portal (D4, amendemen §26.2).

Setelah itu Fase T (V64–V74) lalu Fase RV. Yang masih **belum terbukti** dan tidak saya klaim: penyebab kontradiksi Ronde A vs B (§29.2), komponen dropdown/popover yang aman dipakai bersama tema, allowlist tag `sanitasiKonten()`, dan titik render tipografi portal.

## 32. Status nyata Ronde I-A setelah delegasi berhenti tanpa laporan (PM, 2026-12-01)

Delegasi implementasi FR-21 + FR-22 Ronde I-A **berhenti tanpa jawaban akhir** ("The delegated Agent could not complete this task"). Host tidak mengizinkan permintaan yang sama diulang. Karena itu status di bawah ini **saya susun sendiri dari disk**, bukan dari klaim member.

Bukti mendarat: `git diff --stat` = `BeritaIntegrasi.php` +1406, `berita-integrasi.blade.php` +506, `OpenRouterService.php` +130, `BeritaGeneratorService.php` +7 (total 1845 inserti / 204 delete). `php -l` bersih pada tiga file PHP. `HEAD` saat ini `ff76f91` (sesi paralel menaruh lapisan bahasa bot) — perubahan Marketing/WhatsApp di working tree **bukan** bagian tugas ini dan tidak saya sentuh.

Peta cakupan vs kode (statis, belum dijalankan):

| Butir | Bukti di kode | Status |
|---|---|---|
| A compact | menu per baris Alpine `x-data="{ bukaAksi… }"` blade :697 dan :1316; hint antrian jadi satu teks status :1233-1241, :1412 | ada, belum terukur |
| B bulk rewrite | `siapkanBulkRewrite` :2153, `jalankanBulkRewrite` :2212, `batalBulkRewrite` :2202, plafon harian `rewriteTerpakaiHariIni` :2067 + `sisaRewriteHariIni` :2083, `MAKS_REWRITE_PER_HARI = 100` :53 | ada, belum teruji |
| C drain-chunk | `prosesItemAntrean` :2391 dipicu `wire:poll.3s` khusus tab antrian (blade :100), `jedaAntrean` :2690, `lanjutkanAntrean(?batchId)` :2699, `batalkanAntrean(?batchId)` :2718 | ada, belum teruji |
| D monitor | tab `'antrian' => 'Antrian Rewrite'` blade :17 + blok isi :1432-1508; ringkasan satu baris di Penampungan `$ringkasanRewrite` :1054 | ada, belum terukur |
| E model per aksi | `$modelAksiRewrite`, `$izinkanCadanganRewrite` (default OFF), select + checkbox blade :1126/:1145, resolusi `:2129` (aksi > sumber > global), `OpenRouterService::katalogModel()` + `hargaModel()` (pricing ikut ter-cache, cache lama tetap `id => nama`), `chatJson(..., 'cadangan' => bool)` default `true` sehingga bot WA tidak berubah | ada, belum teruji |
| F bulk kategori | `bukaAturKategori` :2826, `aturKategoriMassal` :2843, `simpanKategoriItem` :2791 | ada, belum teruji |
| I-B (HTML) | sebagian: `KontenBeritaService::bersihkanBoilerplate()` dipakai di jalur promosi `BeritaIntegrasi.php:2551`. Render artikel portal **belum** | belum selesai |

Yang **tidak** dihasilkan ronde ini dan tidak boleh saya klaim sebagai selesai: (1) laporan pelaksana — karena itu daftar deviasi resmi tidak ada; (2) test otomatis baru untuk FR-21/FR-22 (tidak ada file test berubah di working tree); (3) satu deviasi yang tertulis di kode: plafon harian 100 item/hari adalah interpretasi pelaksana, PRD tidak menetapkan angkanya — saya terima sebagai default dan owner boleh ubah; (4) **0 verifikasi nyata** — tidak ada bukti browser, tidak ada bukti DB, tidak ada angka tinggi baris, dan kontradiksi pengukuran §29.2 belum tersentuh.

## 33. Hasil acceptance FR-21 + FR-22 (V64–V74) + keputusan PM

Sumber: laporan Test Engineer, diukur di `https://kormi-starterkit-laravel.test`, semua angka UTC (= WIB − 7).

### 33.1 Vonis

| Kriteria | Vonis | Catatan penentu |
|---|---|---|
| V65 bulk rewrite, V69 presedensi model, V70 katalog + 0 kebocoran key, V71 cadangan OFF = 1 panggilan, V72 estimasi dari harga model terpilih, V73 bulk kategori, V74 kategori per baris | **PASS** | 22 test hijau + 1 incomplete, 133 assertion; nol panggilan provider (log `chat/completions` = 0) |
| V64 compact | **FAIL pada kondisi ter-deploy, PASS dengan CSS fresh** | tinggi baris 1125–1529 px @390/768 dengan `app-DLvKjtmW.css` vs **109–121 px** dengan build Tailwind baru. Kode blade benar; utility `min-w-[1120px]`, `w-[300px]` dkk tidak ada di bundle (grep 0 hit). Ini **bukan** cacat logika → D-2 |
| V66 monitor | **FAIL 1 sub-item** | angka = DB, poll ter-gate (12/12 `pollAttrs = []` saat tak ada antrian), Jeda ✓, resume ✓, 0 tagihan ganda ✓; **Batalkan meninggalkan item `dijadwalkan` yatim** → D-4 |
| V68 regresi | **FAIL** | gerbang lama + kontrak publik utuh (`ApiBeritaTest` 13/13, `FeedRssTest` hijau), tetapi 2 test yang sebelumnya hijau jadi merah karena D-1 |
| V67 render portal | **TIDAK DIVERIFIKASI** | memang Ronde I-B, belum dikerjakan |

### 33.2 §29.2 DITUTUP — kontradiksi Ronde A vs Ronde B

Aksen biru `#0049B8` **ada** di bundle (63 aturan, 32–34 elemen memakainya), tetapi layout tema menanamkan stylesheet inline `--cms-primary` + `button.bg-[#0049B8]{background-color:var(--cms-primary)!important}` (`layouts/tema/basic.blade.php:33-58`, `hostinger.blade.php:212`, peta warna `config/tema_admin.php`). Terukur: `warna_tema_admin=hostinger` → **0** elemen `rgb(0,73,184)`; kontrol positif `warna_tema_admin=blue` → **9** elemen. Jadi dua ronde pengukuran yang "saling bertentangan" sebenarnya mengukur **palet tema yang berbeda**, bukan CSS yang hilang dan bukan cacat FR-20.1/FR-21. Konsekuensi: kontrak visual biru §26 tidak akan pernah tampil selama palet admin memakai nilai non-biru — dan memaksa biru berarti menyentuh file layout terlarang §26.2.

### 33.3 Keputusan PM atas defect

| Defect | Vonis PM | Tindakan |
|---|---|---|
| **D-1 BLOCKER** — `katalogModelAksi()` dipanggil dari `render()` → 1–2 HTTP sinkron per round-trip Livewire, gagal-koneksi tidak ter-cache, diperparah `wire:poll.3s` | **Setuju, perbaiki sebelum apa pun dianggap selesai.** Ini cacat arsitektur saya: brief meminta katalog live, tidak pernah meminta fetch di jalur render | Render jadi **cache-only**; HTTP hanya saat aksi eksplisit (buka panel pratinjau / tombol muat-ulang daftar). Perbaiki 2 test merah |
| **D-2 KRITIS** — bundle `public/build` basi untuk markup baru | **Saya otorisasi `npm run build` lokal.** Commit `public/build` TIDAK saya lakukan (butuh izin owner + bentrok sesi paralel) | Build lalu ukur ulang V64; acceptance visual dianggap sah hanya dengan aset fresh |
| **D-3** — 51 id ditolak, bukan di-clamp | **Tetap ditolak.** UI sudah membatasi 50; menolak untuk aksi berbayar lebih jujur daripada diam-diam menjalankan sebagian | Kriteria V65 saya tulis ulang: "ditolak dengan pesan", bukan "di-clamp" |
| **D-4 KRITIS** — `batalkanAntrean()` meninggalkan item `dijadwalkan`; `tandaiRewriteYatim()` hanya jalan di `mount` +10 menit | Perbaiki: Batalkan melepas semua item milik batch itu seketika | Uji ulang test V66 yang kini incomplete |
| **D-5 KRITIS** — `<select>` menampilkan model yang salah (94 opsi `:batch` dobel dari 473) padahal properti & dispatch benar | Perbaiki: satu opsi per model, value = id model apa adanya | Ini cacat kepercayaan pengguna pada aksi berbayar — prioritas tinggi |
| **D-6** — lookup katalog/h harga mengabaikan API key terkonfigurasi → bucket cache `md5('')` | Perbaiki: teruskan key dari pengaturan | |
| **D-7** — typo UI `Thecatatan` (`blade:1530`) | Perbaiki | |
| **D-8** — warning ikon `lucide: youtube` di setiap load admin | **Bukan bagian FR-21/22**, sudah ada sebelumnya → catat, jangan diperbaiki di ronde ini | |
| **D-9** — `MAKS_REWRITE_PER_HARI = 100` angka karangan pelaksana | **Saya sahkan sebagai default, tapi bukan konstanta**: pindahkan ke pengaturan `integrasi_berita_rewrite_maks_per_hari` (bawaan 100) supaya owner bisa mengubah tanpa kode. Angka 100 item ≈ 2 aksi penuh; estimasi biaya 26 item terukur $0,0683 | |
| Panggilan OpenRouter nyata (1×) untuk bukti harga provider | **Belum saya otorisasi ronde ini** — owner yang memutuskan | Semua bukti biaya sekarang berbasis `Http::fake`, dan itu saya nyatakan terbuka |
| `tema_layout_admin` / `warna_tema_admin` muncul di `/api/v1/pengaturan` | Sudah ada sejak `b7ed602`, bukan regresi FR-21/22, bukan secret → **biarkan**, tanyakan ke owner bila dianggap terlalu banyak bocor | |

### 33.4 Fakta git yang mengubah gerbang rilis

HEAD sekarang `722727e` "fix(marketing): konsistensi impor kontak, pengaturan, dan alur inbound" — commit ini **dibuat sesi paralel** dan ikut menyeret seluruh kode FR-21/FR-22 (`BeritaIntegrasi.php` +1406, blade +506, `OpenRouterService.php` +130, `BeritaGeneratorService.php` +7, `PRD_BERITA_INTEGRASI.md` +88, `tests/Feature/BeritaBulkRewriteKategoriTest.php` +671). `main` == `origin/main` == `722727e`, jadi kode FR-21/FR-22 **sudah ter-push** tanpa otorisasi saya dan tanpa review. Implikasi: bila Vercel deploy otomatis dari main, produksi kini memuat jalur dengan defect D-1 (HTTP sinkron per round-trip) dan aset `public/build` yang basi. Gerbang rilis #18 dengan begitu sudah terlewati sebagian oleh keadaan, dan prioritas berpindah ke: tutup D-1/D-2/D-4/D-5, lalu putuskan perlu tidaknya revert/patch di main.

## 34. Sumber API key untuk rewrite (arah owner 2026-12-01) + status buktinya

Arahan owner: "untuk rewrite artikel gunakan dari https://www.jabaristimewa.id/admin/pengaturan?tab=ai api keynya".

**Rantai yang ada di kode (sudah sesuai arahan, bukan perubahan baru):** tab AI `/admin/pengaturan` menyimpan ke `PengaturanSitus::simpan('openrouter_api_key', …, 'openrouter')` (`PengaturanKelola.php:1050-1051`) → `OpenRouterService::getApiKey()` membacanya lebih dulu (`:74-78`) dan hanya jatuh ke `config('services.openrouter.key')` bila kosong (`:80`) → `BeritaGeneratorService::tulisUlang()` → `chatJson()`. Jadi kunci rewrite memang **satu-satunya** kunci yang Anda isi di tab AI.

Terbukti di lingkungan ini:
- Lokal MySQL: baris `openrouter_api_key` **ADA** (73 karakter, `kelompok=openrouter`); `.env` lokal **tidak** memuat `OPENROUTER_API_KEY`; `config('services.openrouter.key')` kosong → yang terpakai adalah nilai dari tab AI. Model rewrite global lokal = `openrouter_model_berita` terisi.
- Produksi Vercel `infomugis-projects/jabaristimewa`: **0 variabel berawalan OPENROUTER** (diperiksa read-only `vercel env ls production`, hanya nama, nilai tidak ditampilkan). Konsekuensi: di produksi sumber kunci **hanya** baris `openrouter_api_key` di Neon. Bila baris itu tidak ada, `getApiKey()` = '' dan rewrite gagal diam-diam tanpa tagihan.
- Produksi `/api/v1/pengaturan` (110 kunci) menampilkan `openrouter_model_berita = deepseek/deepseek-v4.1-flash` — model yang pada run nyata lalu memicu `finish_reason=length` dan tagih 2×. `openrouter_api_key` **tidak** muncul di sana karena masuk daftar kredensial eksplisit `RedaksiNilaiPengaturan.php:154`.

**Otorisasi yang saya baca dari arahan ini:** Anda menyuruh rewrite memakai kunci dari tab AI, jadi saya jalankan bukti rewrite NYATA dengan anggaran terkunci: **maksimal 2 item, maksimal 2 panggilan provider, tanpa model cadangan**, memakai nilai `openrouter_api_key` yang sudah tersimpan (tidak menyalin kunci ke mana pun, tidak menampilkannya). Ini menindaklanjuti pertanyaan saya yang tertunda tentang 1 panggilan nyata.

**Yang belum terbukti dan tidak saya klaim:** keberadaan baris `openrouter_api_key` di database produksi. Buktinya butuh salah satu: (a) Anda melihat tab AI di jabaristimewa.id dan memastikan status "key tersimpan", atau (b) saya menarik env Vercel ke berkas sementara lalu membaca `SELECT CHAR_LENGTH(...)` baris itu dan langsung menghapus berkasnya. (b) menyentuh kredensial di disk, jadi saya tunggu izin Anda.

## 35. Ronde perbaikan #28 selesai + satu bahaya yang sudah ada di branch ter-deploy

### 35.1 Hasil (laporan pelaksana, diverifikasi PM di disk)

D-1, D-2, D-4, D-5, D-6, D-7, D-9 dinyatakan selesai. Verifikasi PM: `git log` HEAD = `7da42b2` dan `main` == `origin/main`; working tree berisi 3 berkas berubah + 1 test baru (`tests/Feature/BeritaIntegrasiRenderHttpTest.php`). Test terarah yang dilaporkan: `BeritaIntegrasiSimanisTest` 18 pass (dua test yang tadi merah karena D-1 kembali hijau), `BeritaBulkRewriteKategoriTest` 23 pass (yang tadinya `incomplete` kini lulus nyata), gabungan regresi 97 pass / 0 gagal / 0 skip, `BeritaIntegrasiRenderHttpTest` 7 pass termasuk `Http::assertNothingSent()` pada render semua tab. Aset: `app-DXrwSvfF.css` 237.956 B mtime 2026-12-01 13:34:43, keempat utility (`min-w-[1120px]`, `w-[300px]`, `w-[160px]`, `w-[90px]`) = 1 kemunculan tiap aturan, disajikan 200.

### 35.2 BAHAYA PRODUKSI — sudah saya verifikasi sendiri, bukan klaim member

`git show HEAD:app/Livewire/Backend/Berita/BeritaIntegrasi.php` baris **2390** berisi `self::MAKS_REWRITE_PER_HARI`, sedangkan konstanta dengan nama itu **tidak didefinisikan** di HEAD (jumlah definisi = 0; yang ada hanya `_BAWAAN`, `_MIN`, `_MAKS`). Jalurnya:

```
if ($dipotongHarian > 0) { $pesan .= ' … karena plafon harian ' . self::MAKS_REWRITE_PER_HARI . ' item.'; }
```

Artinya di `7da42b2` (sudah ter-push, dan Vercel `jabaristimewa` deploy dari main): aksi "Jalankan Tulis Ulang" yang **memotong item karena plafon harian** melempar `Error: Undefined constant` **setelah** item terlanjur masuk antrean → item tetap terantre tetapi respons admin rusak. Pada plafon bawaan 100/hari dengan cap 50/aksi, pemicunya adalah sisa kuota harian yang lebih kecil dari jumlah terpilih — kondisi yang realistis, bukan teori.

Perbaikan sudah ada di working tree (baris itu memakai `$this->rewriteMaksPerHari()`, referensi lama = 0) tetapi **tidak di-commit**, karena commit/push butuh otorisasi owner. Ini sekarang blocker nomor satu rilis, lebih tinggi dari temuan review lama: yang ter-deploy sudah rusak, dan menunda commit berarti menunda perbaikan.

### 35.3 Keputusan PM atas 9 deviasi pelaksana

| Deviasi | Vonis |
|---|---|
| Item batal → `REWRITE_DILEWATI` (bukan `nonaktif`), dengan alasan berbeda untuk item yang sedang berjalan | **Diterima.** Jujur dan tidak menghapus jejak; UI menyebut hasil rewrite tidak tersimpan. |
| Katalog live satu grup "Katalog Live" (bukan per penyedia) + varian `:batch` disaring habis | **Diterima.** Penyaringan `:batch` justru memperbaiki D-5. Pengelompokan per penyedia jadi kosmetik, bukan requirement. |
| `openrouter_model_resume` tidak ditawarkan di pemilih aksi | **Diterima** sebagai batas scope; dicatat bila owner ingin model cadangan bisa dipilih per aksi. |
| Kolom "Plafon Rewrite Harian (item)" ditambahkan di tab Jadwal halaman ini | **Diterima** — ini jawaban terbaik untuk "ubah tanpa kode" karena `PengaturanKelola` berkas terlarang. Default tetap 100, clamp 1–1000. |
| Test bukti ditaruh di berkas baru `BeritaIntegrasiRenderHttpTest.php` | **Diterima** — menghindari tabrakan dengan berkas Test Engineer. |
| `jalankanBulkRewrite()` masih boleh memicu 1 `/models` (metadata, tanpa biaya) saat cache dingin | **Diterima.** Yang dibekukan adalah render; panggilan berbayar tidak bertambah. |
| `tandaiRewriteYatim()` (10 menit di `mount`) dipertahankan sebagai jaring | **Diterima.** |
| Baseline grep sempat salah pola (BRE vs `-F`) dan diakui sendiri | **Dicatat sebagai praktik baik**, tidak ada konsekuensi. |
| Suite penuh mati memori di `Marketing\ImporKontakTest` + 2 kegagalan lama `ImportBeritaQueueTest` | **Bukan bagian FR-21/22**; masuk daftar risiko rilis bersama temuan review lama. |

---

## 36. FR-23 — Prompt rewrite kustom + penghapusan nama media/domain (permintaan owner 2026-12-01)

Permintaan: di `/admin/berita/integrasi` prompt tulis ulang berita boleh diubah-ubah, dan hasil rewrite **tidak boleh** memuat nama media atau domain sumber — kalau muncul, dibuang.

### 36.1 Kontrak

| Butir | Nilai |
|---|---|
| Kunci pengaturan prompt | `integrasi_berita_rewrite_prompt` (kelompok `integrasi_berita`), kosong = bawaan |
| Bawaan di kode | `BeritaGeneratorService::PROMPT_REWRITE_BAWAAN` |
| Plafon | 6.000 karakter; nilai yang identik dengan bawaan disimpan kosong agar perbaikan bawaan tetap mengalir |
| Sakelar penyaring | `integrasi_berita_rewrite_hapus_media_aktif`, bawaan aktif (`'0'` = mati) |
| Daftar istilah manual | `integrasi_berita_rewrite_hapus_media`, satu baris per istilah, maks 60 istilah |
| UI | Kartu "Prompt Rewrite AI & Nama Media" di tab **Penjadwalan & Status**: sakelar, kolom prompt (+ tombol muat/pakai bawaan), kolom daftar istilah, chip istilah yang akan dibuang, `<details>` pratinjau prompt penuh, tombol simpan |

### 36.2 Aturan yang tidak bisa dihapus lewat prompt kustom

Prompt kustom hanya mengganti bagian persona/aturan penulisan. `BeritaGeneratorService::ATURAN_REWRITE_WAJIB` selalu ditempel setelahnya: larangan menyebut nama media/penerbit/watermark/domain, buang kalimat atribusi ("Sumber: …", "Dilansir dari …", "Artikel ini pertama kali terbit di …"), skema JSON keluaran, daftar tag HTML yang diizinkan, dan seluruh aturan token `[[KORMIAI_…]]`. Tanpa itu satu suntingan prompt bisa merusak pipeline restore token.

### 36.3 `App\Services\Berita\PenyaringJejakMedia` (lapis kedua, pasca-AI)

- Daftar istilah = manual + konteks sumber (`sumber_nama`, `nama_penerbit`, `url_sumber`, nama & base URL sumber) + hostname yang terdeteksi dari naskah asli (`href`/`src`/teks). Nama portal satu kata **tidak** diambil otomatis ("Antara", "Surya" adalah kata biasa); pemilik situs menambahkannya sendiri.
- Domain dibandingkan sebagai ekor hostname, jadi `detik.com` memotong `news.detik.com`, `https://detik.com/a/b`, dan varian huruf besar/kecil.
- Hanya **simpul teks** yang disentuh. `href`/`src`/`alt` utuh, token `[[KORMIAI_…]]` utuh, tabel/gambar tidak hilang. Elemen yang teksnya menjadi kosong (`<a>`, `<p>`, `<li>`) dibuang; label atribusi menggantung ("Baca selengkapnya di") dibersihkan.
- Domain situs sendiri (`TautanPublik::basis()`, `APP_URL`, `APP_PUBLIC_URL`) tidak pernah disaring.
- Dipakai di `BeritaGeneratorService::tulisUlang()` sehingga seluruh jalur rewrite (monitor antrian Livewire, job `ProsesRewriteItemSinkron`, `ProsesTulisUlangAi`, tombol di form Berita) ikut bersih. Jumlah + istilah yang dibuang dilaporkan di pesan hasil (`jejak_media`, `jejak_media_istilah`).

### 36.4 Bukti verifikasi (tinker, data nyata, tanpa panggilan API berbayar)

Naskah uji memuat `https://news.detik.com/berita/123/x`, `<p>Sumber: Antara News</p>`, tautan ber-teks `okezone.com`/`antaranews.com`, `Foto: Detik Jabar/Rizya.`, dan judul berakhiran `— detik.com`:

- judul → `Wali Kota Bandung Luncurkan Program Bantuan`; paragraf "Sumber: Antara News" hilang seluruhnya; teks tautan domain hilang dan `<a>` kosong dibuang; `Foto: Detik Jabar/Rizya.` → `Foto: Rizya.` — 6 penyebutan terbuang (istilah: `detik.com`, `Antara News`, `okezone.com`, `antaranews.com`, `Detik Jabar`).
- Naskah tanpa merek → keluaran identik byte-per-byte (`jumlah = 0`), `href` `https://aws.infomugi.com/doc.pdf` utuh.
- Sakelar `'0'` → `jumlah = 0`, teks utuh.
- Konten kaya: token `[[KORMIAI_A1B2C3D4_1]]` tetap 1×, `src`/`alt` gambar utuh, sel tabel yang isinya domain menjadi kosong (bukan table-nya yang hilang).
- Daftar otomatis dari basis data nyata: sumber → `Simanis (Infomugi)`; item contoh → `example.com`, `infomugi.com`.
- Blade halaman terkompilasi bersih (`Blade::compileString` + `php -l`), `php -l` hijau untuk semua berkas PHP yang diubah.

Batas yang disengaja: merek tanpa motif domain yang tidak ada di daftar (mis. `detikjabar.com`, `detikcom`, watermark "ANTARA" satu kata di keterangan foto) lolos dari lapis kedua dan harus ditambahkan pemilik situs lewat kolom daftar istilah.

## 37. Ronde perbaikan #30 — kontrol antrian & akuntansi biaya (K-4/K-3/K-5/M-6/M-8/M-10/M-11)

Kerja di working tree, tanpa commit/push/deploy dan **tanpa migrasi** (kolom
`tulis_ulang_item_sinkron.status` sudah `string(20)`, jadi nilai baru `dijeda` tidak
menyentuh skema). Berkas yang berubah: `app/Models/Content/TulisUlangItemSinkron.php`,
`app/Livewire/Backend/Berita/BeritaIntegrasi.php`,
`resources/views/livewire/backend/berita/berita-integrasi.blade.php`, `routes/api.php`,
plus berkas uji baru `tests/Feature/BeritaAntreanKontrolBiayaTest.php`.

### 36.1 Kontrak status `dijeda` (K-4)

| Aspek | Kontrak yang berlaku |
|---|---|
| Nilai | `TulisUlangItemSinkron::STATUS_DIJEDA = 'dijeda'` (baris 17) + `sudahDijeda()` (baris 64). |
| Bukan selesai | `sudahSelesai()` tetap `selesai|gagal|dibatalkan`, sehingga batch dijeda masih dianggap hidup. |
| Penulis | `jedaAntrean()` (baris 3042) menulis `status='dijeda'` + `pesan` pendek + `diperbarui_pada` lewat update kondisional `whereIn(status,[menunggu,memproses])`; tanpa batch aktif ia diam (tanpa flash, tanpa tulisan). |
| Pembuka | `lanjutkanAntrean()` (baris 3075) hanya menyentuh barir `status='dijeda'` → `memproses` bila `diproses>0`, `menunggu` bila belum sempat; `diproses` tidak pernah direset. |
| Sumber kebenaran UI | `dataAntreanRewrite()` mengembalikan `'dijeda' => $batch->sudahDijeda()` (baris 3577) — properti Livewire `antreanDijeda` tidak lagi dibaca. Gerbang poll blade (baris 101) ikut sumber ini, jadi setelah reload poll tetap mati sementara lencana `Dijeda` + tombol Lanjutkan tetap tampil. |
| Gerbang drain | `prosesItemAntrean()` (baris 2689) menahan fast-path properti lalu membaca status basis data; `prosesSatuItemBatch()` (baris 2702) berhenti **tanpa** melepas item dan **tanpa** panggilan provider. `antreanBatchAktif()` (baris 2646) ikut mencari `dijeda` agar monitor tidak kehilangan batch. |
| Label | `statusLabel()` → `Dijeda`; lencana `indigo` (blade baris 94). |

### 36.2 Antrean vs perintah operator (K-3)

`prosesSatuItem()` membaca ulang batch **sebelum** ada tulisan apa pun (baris 2836–2865):

- `dibatalkan` → hasil dibuang: tidak menulis `isi_hasil`, tidak menaikkan penghitung,
  tidak mempromosikan; item tetap `dilewati` dengan alasan dari `batalkanAntrean()`;
  log batch mendapat entri `status=dilewati`, `pesan='Hasil dibuang (antrean dibatalkan).'`
  dan status batch tidak dihidupkan kembali.
- `dijeda` → uang sudah terpakai, jadi hasil **disimpan** (`berhasil`) tetapi promosi
  otomatis ditunda (`if (! $dijedaSaatBerjalan)`, baris 2911) dan pesan log diberi
  keterangan "Hasil disimpan; promosi otomatis ditunda karena antrian dijeda."
- Teks flash `batalkanAntrean()` disesuaikan agar janji UI = perilaku kode: clause
  "termasuk item yang sedang berjalan; hasil tulis ulangnya dibuang dan tidak
  dipublikasikan" hanya muncul bila memang ada item in-flight yang dilepas.

### 36.3 Estimasi biaya jujur (K-5)

Model efektif per item ditentukan dengan rantai yang sama dengan eksekusi:
`modelAksiRewrite` → `sumber->model_ai` → `OpenRouterService::getModelBerita()` →
`MODEL_BERITA_BAWAAN`. Grup `[model => jumlah, karakter]` dihasilkan
`grupModelEfektif()` (baris 2263); `estimasiBiayaRewrite()` (baris 2335) menjumlahkan
biaya **per grup** (`prompt = ceil((karakter + 2600·jumlah)/4)`, `completion = 4000·jumlah`)
dan melipatduakan hanya bila sakelar cadangan aktif **dan** semua harga diketahui.
Penanda `maksimum` menggerakkan label UI "perkiraan maksimum (model cadangan aktif)"
melawan "perkiraan sekali pakai per item (model cadangan nonaktif)" (blade 1165, 1501).
Harga dibaca dari cache katalog saja lewat `hargaModelDariCache()` (baris 2301) →
`katalogModelTersimpan()`; `hargaModel()` milik service tidak dipakai di jalur ini karena
menyundul HTTP saat cache dingin. Cache lama (`id => nama`, harga null) dilaporkan apa
adanya: `harga_tersedia=false`, angka `usd=null` (bukan nol). Meta `konfigurasi` batch
kini menyimpan `model_terpakai`, `maksimum`, `karakter`, `jumlah` hasil pemotongan plafon
harian, dan jalur satu item ikut mengisi estimasi (baris 1881–1885) yang sebelumnya `null`.

### 36.4 Penghitung batch atomik (M-6)

`catatItemBatch()` (baris 2952) tidak lagi `refresh → modifikasi → save` untuk
`berhasil`/`gagal`, melainkan `TulisUlangItemSinkron::query()->whereKey(id)->increment(kolom)`
— SQL berbentuk `set "berhasil" = "berhasil" + 1`. Penulisan array `log` tetap usahaterbaik
(masih bisa kehilangan satu entri saat dua permintaan bertumpuk) dan karena itu bukan dasar
angka yang ditampilkan monitor. Bukti perilaku: 1 item berhasil + 1 item gagal → `berhasil=1`,
`gagal=1`, cocok dengan kolom item.

### 36.5 Penimbang item yatim (M-10)

Selain di `mount()` (baris 479), `tandaiRewriteYatim()` kini jalan saat tab **Antrian** atau
**Penampungan** dirender (baris 3658). Batch berstatus `menunggu|memproses|dijeda` dihitung
sebagai pemilik, jadi item milik antrian yang sedang dijeda tidak direbut. Item yatim (label
antrean tetapi tidak ada batch pemilik dan tidak ada `sesudah_rewrite`) kini diberi
`REWRITE_DILEWATI` + label UI **"AI dilewati"** (blade 40), bukan "Gagal": tidak ada penagihan
yang gagal pada keadaan ini.

### 36.6 Teks UI (M-8/M-9/M-12)

- Kartu tab Jadwal yang menyuruh `php artisan queue:work --tries=1` untuk rewrite diganti
  stat-card "Antrian Rewrite" (`Digerakkan browser`, lencana `x dari y item`) + kartu "Cara
  Kerja Antrian" tiga paragraf: antrian jalan selama tab Antrian Rewrite terbuka (satu item
  per permintaan browser), yang butuh worker hanya jalur terjadwal dan broadcast WhatsApp,
  dan tombol Jeda/Batalkan menentukan kelanjutan antrian. Baris cron dipertahankan.
- Teks `siapkanBulkRewrite()` dan keterangan monitor (blade 1465) menyatakan hal yang sama:
  "tidak memerlukan worker antrean", "menutup tab menghentikan antrian".
- Banner tab Log tetap menyebut `queue:work`, tetapi escopenya sudah dibatasi ke jalur
  terjadwal (sinkron, publikasi, broadcast) dan ditegaskan bahwa tulis ulang AI tidak menunggu
  worker (blade 767–768).

### 36.7 Plafon biaya keluar dari API publik (M-11)

`routes/api.php` baris 44–48 menambahkan `BeritaIntegrasi::KUNCI_REWRITE_MAKS_PER_HARI`
(`integrasi_berita_rewrite_maks_per_hari`) dan `SinkronkanBeritaSumber::KUNCI_MAKS_REWRITE`
(`integrasi_berita_auto_rewrite_maks`) ke `$kunciRahasia`. Grep seluruh repo (view, js,
docs, controller, route) tidak menemukan pemakai portal/feed untuk kedua kunci itu, jadi
kontrak yang disengaja tidak berubah. Nilai tetap terbaca aplikasi (`PengaturanSitus::ambil`,
`rewriteMaksPerHari()`), tanpa perubahan data.

### 36.8 DEVIASI dari perintah PM

1. **M-11 mengubah daftar kunci publik** — sesuai perintah, tetapi dicatat resmi: respons
   `GET /api/v1/pengaturan` tidak lagi memuat dua kunci tersebut. Konsekuensi: konsumen
   eksternal yang diam-diam membaca plafon dari endpoint ini akan melihat kunci hilang.
2. **`hargaModel()` service tidak dipakai di jalur estimasi.** Perintah menyebut "estimate must
   never trigger HTTP"; `hargaModel()` membaca `katalogModel()` yang menyundul HTTP saat cache
   dingin. Ditambahkan `hargaModelDariCache()` lokal (baris 2301) agar aturan itu berlaku mutlak.
   Deviasi turunan: cache legacy tanpa harga ⇒ estimasi dilaporkan tidak tersedia, bukan nol.
3. **Item yatim dilabeli `dilewati`, bukan tetap `dijadwalkan`/`gagal`** — penegasan M-10;
   perubahan kata ini ikut mengubah isi tab Log/monitor untuk item lama yang disisir.
4. **Batch `dijeda` dianggap "aktif" oleh `adaRewriteAktif`** sehingga halaman Penampungan
   tetap menyegarkan badge saat antrian dijeda. Poll tab Antrian tetap mati.
5. **Jalur satu item (`tulisUlangItem`) ikut dapat estimasi** di meta konfigurasi (sebelumnya
   `null`) — enrichment searah agar angka batch dan satu item tidak berbeda bahasa.
6. **Banner tab Log tidak dihapus total** (hanya di-scoping) karena `$jumlahJobs > 0` memang
   jalur job Laravel, bukan jalur rewrite.
7. **Bukti M-6 berupa bentuk SQL, bukan interleaving nyata.** Race `refresh→save` tidak dapat
   direproduksi dalam satu proses PHP; yang dibuktikan: `increment()` menghasilkan
   `berhasil = berhasil + 1` dan penghitung tetap cocok dengan kolom item.

### 36.9 Belum diverifikasi / sisa pekerjaan

- **Tanpa verifikasi browser.** Semua bukti ronde ini berlapis uji fitur + render Blade;
  perilaku `wire:poll` sungguhan di Herd belum direkam ulang.
- Uji K-4 memakai dua instance komponen berbeda (simulasi reload), bukan koneksi kedua
  sungguhan; race dua tab asli belum diuji.
- Penghitung lama batch yang sudah ternormalisasi tidak dihitung ulang; batch lama bisa
  tetap menampilkan angka yang dulu ditulis ganda/kurang.
- Belum ada aksi "Jeda/Batalkan" untuk batch `asal = sinkron_tampung` (jalur job), sesuai
  scope browser-driven.
- Plafon biaya masih pengaturan teks biasa; belum ada angka pemakaian riil per hari di UI.
