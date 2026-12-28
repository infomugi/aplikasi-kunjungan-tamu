# 🚀 KORMI Starterkit CMS - Laravel 11 & Livewire 4

Portal CMS & Starterkit Website modern, modular, dan siap produksi berbasis **Laravel 11**, **Livewire 4**, **Tailwind CSS**, dan penyimpanan awan berbasis **MinIO / S3**. Dilengkapi sistem RBAC, autentikasi aman, manajemen konten (Warta, Galeri, Unduhan, Menu Navigasi Berjenjang), serta pengoptimalan Coolify / Docker.

---

## 📋 Daftar Isi
1. [Fitur Unggulan](#-fitur-unggulan)
2. [Persyaratan Sistem](#-persyaratan-sistem)
3. [Instalasi Langsung (Native / Manual)](#-instalasi-langsung-native--manual)
4. [Instalasi Menggunakan Docker](#-instalasi-menggunakan-docker)
5. [Konfigurasi Penyimpanan MinIO / S3](#-konfigurasi-penyimpanan-minio--s3)
6. [Akun Default Administrator](#-akun-default-administrator)
7. [Perintah Artisan Berguna](#-perintah-artisan-berguna)

---

## ✨ Fitur Unggulan
- **Full SPA Experience**: Single Page Application mulus bertenaga **Livewire 4** dan **Alpine.js**.
- **Role-Based Access Control (RBAC)**: Pengelolaan peran & hak akses fleksibel (Super Admin, Editor, Kontributor).
- **Manajemen Konten Lengkap**:
  - Publikasi Berita / Warta dengan kategori dan status draf/publikasi.
  - Galeri Album & Foto dokumentasi kegiatan.
  - Pusat Berkas & Arsip Unduhan publik.
  - Menu Builder interaktif untuk tata kelola hierarki navigasi.
- **Penyimpanan Awan MinIO / S3**: Mendukung penyimpanan berkas privat/publik dengan signed URL otomatis.
- **Client-Side Image Optimization**: Kompresi otomatis gambar besar di sisi browser sebelum diunggah.
- **Docker & Coolify Ready**: Dilengkapi multi-stage `Dockerfile` produksi dengan Nginx, PHP 8.4 FPM, dan Supervisor.

---

## ⚙️ Persyaratan Sistem

### Instalasi Langsung (Native):
- **PHP**: `>= 8.4` (Symfony 8 terkunci di `composer.lock` butuh 8.4.1; dengan ekstensi: `pdo_mysql`, `mbstring`, `exif`, `pcntl`, `bcmath`, `gd`, `zip`, `intl`, `fileinfo`)
- **Composer**: `>= 2.7`
- **Node.js**: `>= 20.x` & **NPM** `>= 10.x`
- **Database**: MySQL `>= 8.0` atau MariaDB `>= 10.5`
- **Storage**: MinIO Server atau AWS S3-compatible storage

### Instalasi Docker:
- **Docker Engine**: `>= 24.x`
- **Docker Compose**: `>= 2.x`

---

## 💻 Instalasi Langsung (Native / Manual)

### 1. Clone Repositori
```bash
git clone <URL_REPOSITORY> kormi-starterkit-laravel
cd kormi-starterkit-laravel
```

### 2. Pasang Dependensi Backend (Composer)
```bash
composer install
```

### 3. Pasang Dependensi Frontend (Node.js)
```bash
npm install
```

### 4. Konfigurasi Lingkungan (`.env`)
Salin file `.env.example` menjadi `.env`:
```bash
cp .env.example .env
```

Buka file `.env` dan sesuaikan koneksi database serta kunci aplikasi:
```env
APP_NAME="Portal KORMI"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kormi_starterkit
DB_USERNAME=root
DB_PASSWORD=

# MinIO / S3 Cloud Storage
FILESYSTEM_DISK=minio
MINIO_ENDPOINT=https://bedasdataapi.bandungkab.go.id
MINIO_KEY=your_minio_key
MINIO_SECRET=your_minio_secret
MINIO_BUCKET=aplikasi-website-kormi
MINIO_REGION=us-east-1
MINIO_URL=https://bedasdata.bandungkab.go.id
```

### 5. Generate Application Key
```bash
php artisan key:generate
```

### 6. Jalankan Migrasi & Seeder Database
Pastikan database MySQL/MariaDB telah dibuat, lalu jalankan:
```bash
php artisan migrate --seed
```

### 7. Buat Symbolic Link Storage (Jika Menggunakan Disk Lokal)
```bash
php artisan storage:link
```

### 8. Kompilasi Aset Frontend
Untuk tahap pengembangan (Live reload Vite):
```bash
npm run dev
```

Atau untuk build produksi:
```bash
npm run build
```

### 9. Menjalankan Server Lokal
Jalankan server pengembangan Laravel:
```bash
php artisan serve
```
Akses aplikasi melalui browser di: `http://127.0.0.1:8000`

---

## 🐳 Instalasi Menggunakan Docker

Proyek ini telah dilengkapi `Dockerfile` multi-stage (Node.js 22 Builder + Composer Builder + PHP 8.4 Alpine dengan Nginx & Supervisor) yang dioptimalkan untuk performa produksi dan deployment Coolify: nginx mendengarkan `0.0.0.0` pada port dari env `PORT`, `EXPOSE 80` sebagai nilai awal *Ports Exposes*, `HEALTHCHECK` bawaan yang toleran terhadap boot lambat (migrasi), dan `docker/healthcheck.sh` untuk mode CMD di dashboard Coolify.

### 1. Persiapkan File Lingkungan (`.env`)
Pastikan file `.env` telah disiapkan:
```bash
cp .env.example .env
```
Isi kredensial eksternal (mail, MinIO, Evolution) di `.env`. Berkas `docker-compose.yml` menyetel seluruh kunci `DB_*` lewat blok `environment:`, sehingga `DB_*` hasil instalasi lokal di `.env` tidak dipakai kontainer: `DB_HOST=127.0.0.1` menunjuk ke kontainer itu sendiri dan `DB_DATABASE` adalah path berkas di mesin host.

### 2. Basis Data: MySQL yang sudah ada (bawaan `docker-compose.yml`)
`docker compose up` hanya menaikkan `kormi-app` (nginx + php-fpm 8.4 + supervisor); server MySQL **tidak** dibuatkan. Host, port, database, dan kredensial dibaca dari `.env.docker` (ter-ignore oleh pola `.env*`):

```bash
cp docker/env.compose.example .env.docker   # lalu isi nilainya
docker compose --env-file .env.docker up -d --build
```

| Variabel | Default | Catatan |
| --- | --- | --- |
| `KORMI_DB_HOST` | wajib diisi | Hostname service MySQL. Di Coolify ini nama kontainernya, mis. `b48kmclrrynd26kmismdqmdw` |
| `KORMI_DB_PORT` | `3306` | Port di jaringan internal Docker |
| `KORMI_DB_DATABASE` | `default` | Nama database milik service MySQL |
| `KORMI_DB_USERNAME` | `mysql` | |
| `KORMI_DB_PASSWORD` | wajib diisi | Diisi lewat `--env-file`, jangan ditulis di `docker-compose.yml` |
| `KORMI_APP_PORT` | `8080` | Port host untuk aplikasi |
| `KORMI_CONTAINER_PORT` | `80` | Port nginx di dalam container; ikut dipakai `PORT`, sisi kiri mapping `ports:` tetap `KORMI_APP_PORT` |
| `KORMI_APP_URL` | `http://localhost:8080` | Isi URL publik agar `asset()`/`route()` tidak menghasilkan `http://localhost` |
| `KORMI_APP_KEY` | kosong | Kosong = entrypoint membangkitkan kunci sementara; isi nilai tetap sebelum produksi |
| `KORMI_RUN_MIGRATIONS` | `true` | Jalankan `php artisan migrate --force` saat container naik |
| `KORMI_RUN_SEEDERS` | `false` | `true` = isi data dummy (`DummyDeploySeeder`) setelah migrasi. Dilewati otomatis bila database sudah berisi pengguna/berita |
| `KORMI_SEED_DUMMY_PAKSA` | `false` | `true` = abaikan penjaga itu; menimpa kata sandi admin contoh & identitas situs |

Alternatif satu variabel: `config/database.php` juga membaca `DB_URL`, jadi blok `DB_*` di atas boleh diganti `DB_URL: mysql://user:pass@host:3306/default` (tetap butuh `DB_CONNECTION: mysql` karena koneksi default diambil dari `DB_CONNECTION`, bukan dari URL).

Supaya hostname service MySQL bisa di-resolve, container aplikasi harus berada di jaringan yang sama. Kalau MySQL-nya service Coolify dan container ini dijalankan manual dengan `docker compose`, uncomment blok `networks:` di `docker-compose.yml` (`docker network ls` / `docker inspect <kontainer-mysql> --format '{{json .NetworkSettings.Networks}}'` untuk memastikan nama jaringannya, umumnya `coolify`). Di dalam Coolify sendiri jaringannya sudah otomatis, sehingga bagian ini tidak perlu disentuh.

Tidak ada `depends_on` karena servernya di luar project ini: `docker/entrypoint.sh` menunggu koneksi diterima (30 percobaan, maksimum ±2,5 menit) sebelum `migrate`, lalu mencetak `SQLSTATE` aslinya bila gagal — bedakan `[2002] Connection refused` (host/port/jaringan salah) dari `[1045] Access denied` (pengguna/sandi salah). Butuh MySQL sementara milik compose sendiri (mis. uji lokal)? `docker-compose.bundled.yml` menaikkan `mysql:8.0` dengan healthcheck:

```bash
docker compose --env-file .env.docker -f docker-compose.yml -f docker-compose.bundled.yml up -d --build
```

> **Basis data container = MySQL.** Image memasang `pdo_mysql` (bawaan) dan `pdo_pgsql` (service PostgreSQL bawaan Coolify, tinggal `DB_CONNECTION=pgsql`); untuk Supabase/Neon pakai `DB_CONNECTION=pgsql` + `DB_HOST`/`DB_PORT`-nya, atau `Dockerfile.vercel` (FrankenPHP). SQLite hanya untuk instalasi lokal: berkasnya di-gitignore dan dikecualikan `.dockerignore`, jadi tidak dipakai sebagai basis data deployment — kalau tetap ingin (mis. uji cepat), set `DB_CONNECTION=sqlite` + `DB_DATABASE=/var/www/html/storage/database/database.sqlite` dan beri volume `kormi_sqlite_data:/var/www/html/storage/database`, karena tanpa volume itu seluruh isi database hilang saat container dibangun ulang.

### 2b. Coolify

Buat **Application** dari repository, lalu pilih **Build pack: Dockerfile**. Setelan yang perlu dipastikan:

| Setelan | Nilai | Kenapa |
| --- | --- | --- |
| **Base Directory** | `.` | Root repository = build context |
| **Dockerfile Location** | `Dockerfile` | Image produksi multi-stage (Vite + Composer + php-fpm/nginx/supervisor) |
| **Ports Exposes** | `80` | Sama dengan `EXPOSE 80`; Coolify memakai `EXPOSE` pertama sebagai nilai awal. Berubah? Container ikut: `docker/entrypoint.sh` merender nginx dari env `PORT` yang disuntik Coolify |
| **Healthcheck** | *mati* (pakai `HEALTHCHECK` image) **atau** HTTP `GET /up` pada port 80, `start period ≥ 180s` | Boot pertama menunggu database (±60 dtk) lalu `migrate` + cache. Healthcheck yang start-period-nya kependetan membuat container ditandai tidak sehat → Traefik melepasnya (`404` / *No available server*) dan deployment dianggap gagal |
| **Persistent Storage** (opsional) | `/var/www/html/storage`, `/var/www/html/bootstrap/cache` | Upload media & cache bertahan antar rebuild. **Jangan** bind mount host — Coolify hanya menjamin volume miliknya; image sudah men-set ownership `www-data` sehingga volume kosong ikut menyalinnya |
| **Post-deployment Command** (opsional) | `php artisan optimize:clear && php artisan optimize` | Cache config/route/view sudah dibangun `docker/entrypoint.sh` saat boot, jadi ini perlu hanya bila Anda mengganti variabel tanpa rebuild |
| **Build arguments** (opsional) | `KORMI_PHP_IMAGE=php:8.4-fpm-alpine`, `KORMI_NODE_IMAGE=node:22-alpine`, `KORMI_COMPOSER_IMAGE=composer:2`, `INSTALL_REDIS=true` | Set **Advanced > Build > Build arguments** ke *Managed manually in Dockerfile*. `INSTALL_REDIS=true` memasang ekstensi `redis` untuk `SESSION_DRIVER`/`CACHE_STORE`/`QUEUE_CONNECTION=redis` (service Redis bawaan Coolify). **Jangan** menamai arg base image `PHP_VERSION`/`NODE_VERSION`: Coolify mengirim nama itu sebagai magic variable dan nilainya bisa kosong, sehingga `FROM php:${PHP_VERSION}-fpm-alpine` runtuh jadi `php:-fpm-alpine` (`failed to parse stage name`) |

Image mendengarkan pada `0.0.0.0` (bukan `127.0.0.1`), sesuai syarat proxy Coolify. `bootstrap/app.php` sudah men-set `trustProxies(at: '*')`, sehingga `X-Forwarded-Proto` dari Traefik dipakai Laravel — `APP_URL` `https://` tidak menimbulkan *mixed content*.

Pastikan yang di-build benar-benar `Dockerfile` dari repository. Cara cek: baris `#1 transferring dockerfile: <ukuran>` di log build Coolify harus sama dengan `wc -c Dockerfile`. Kalau beda (mis. ada `ARG` tambahan yang tidak ada di git), app tersebut menyimpan Dockerfile hasil editan sendiri — perbaiki di sana atau pindah kembali ke **Build pack: Dockerfile** dengan **Dockerfile Location** `Dockerfile`. Kredensial database **tidak** boleh dijadikan `ARG`/build arg: build arg tradisional tertinggal di metadata image, dan Coolify merekomendasikan variable runtime atau BuildKit secrets untuk nilai rahasia.

Bila **Healthcheck** di dashboard diaktifkan dengan tipe **CMD**, isinya satu kata saja:

```
/usr/local/bin/healthcheck.sh
```

UI Coolify menolak operator shell (`;`, `|`, `&`, `$()`, `>`, `<`), karena itu logika cek port + fallback path ada di berkas `docker/healthcheck.sh`, bukan di baris `HEALTHCHECK`. Endpoint yang dicek adalah rute `health: '/up'` (`bootstrap/app.php`) dan hanya menyentuh nginx + PHP-FPM: kalau database sempat mati, container tetap dianggap sehat sehingga Traefik tidak melepasnya. `curl` tersedia di image (stage final memasang paketnya), syarat wajib baik untuk cek HTTP dari dashboard maupun `HEALTHCHECK` bawaan.

Berkas `.env` tidak ikut ke dalam image (`.dockerignore` mengecualikan `.env*`), jadi seluruh konfigurasi harus lewat environment deployment. **Nama kuncinya sama persis dengan `.env.example`** — salin nama variabel apa pun dari berkas itu ke UI *Variables* Coolify (atau `-e` pada `docker run`); `config/*.php` membaca `env()` lalu hasilnya di-cache saat container naik, sehingga nilai dari Coolify yang dipakai.

`APP_URL` boleh dibiarkan kosong: `docker/entrypoint.sh` mengambilnya dari `COOLIFY_URL` / `COOLIFY_FQDN` yang disuntik Coolify. Kalau Anda mengisi `APP_URL` dengan `http://localhost:...`, nilai itu tetap dipakai — entrypoint hanya memperingatkan, tidak menimpa.

Wajib diisi:

```bash
APP_KEY=base64:...            # kosong pun tidak fatal: entrypoint membangkitkan satu
APP_ENV=production            # default config/app.php, tetapi nilai ini menyalakan config/route/view cache
APP_URL=https://domainmu.id  # boleh dikosongkan: diambil dari COOLIFY_URL/COOLIFY_FQDN
RUN_MIGRATIONS=true           # tanpa ini tabel tidak dibuat saat DB belum berisi
DB_CONNECTION=mysql           # boleh dikosongkan: container default mysql (entrypoint mencetak peringatan)
DB_HOST=nama-service-mysql    # 127.0.0.1 menunjuk ke container aplikasi itu sendiri
DB_PORT=3306
DB_DATABASE=kormi_starterkit
DB_USERNAME=kormi_user
DB_PASSWORD=rahasia
SESSION_SECURE_COOKIE=true    # site di belakang HTTPS; tanpa ini cookie sesi ikut http
```

Diset sesuai kebutuhan (nilainya punya fallback di `config/`, jadi boleh dibiarkan tidak ada):

| Kelompok | Variabel |
| --- | --- |
| Tautan keluar & cron | `APP_PUBLIC_URL`, `CRON_SECRET` (tanpa nilai, `/api/cron/*` membalas 503 — token tidak otomatis dibuat di container, generate sendiri: `php -r "echo bin2hex(random_bytes(24)).PHP_EOL;"`) |
| Rotasi kunci | `APP_PREVIOUS_KEYS` (isi sebelum mengganti `APP_KEY` agar sesi & data terenkripsi lama tetap terbaca) |
| Penyimpanan | `FILESYSTEM_DISK` (`minio`/`supabase`/`s3`), `MINIO_ENDPOINT/KEY/SECRET/BUCKET/URL/REGION`, `SUPABASE_URL`, `SUPABASE_STORAGE_*`, `AWS_*` |
| Bot WhatsApp | `EVOLUTION_API_URL`, `EVOLUTION_API_KEY`, `EVOLUTION_INSTANCE_NAME`, `WA_QUEUE_HEARTBEAT_DETIK`, `WA_WEBHOOK_INLINE_FALLBACK` |
| AI & data eksternal | `OPENROUTER_URL/API_KEY/MODEL/MODEL_CHAT/MODEL_RESUME`, `YOUTUBE_API_KEY`, `NOMINATIM_URL`, `NOMINATIM_USER_AGENT`, `GEOCODING_TIMEOUT`, `GEOCODING_BIGDATACLOUD` |
| Proses di container | `PORT` (port dengar nginx; Coolify mengisinya dari *Ports Exposes*, default `80`), `RUN_SEEDERS` + `SEED_DUMMY_PAKSA` (data dummy saat boot, lihat bagian "Eksekusi Perintah di Dalam Kontainer"), `SCHEDULER_ENABLED`, `QUEUE_WORKER_ENABLED`, `QUEUE_WORKERS` (`docker/supervisord.conf`; `QUEUE_WORKER_ENABLED` dipaksa false bila `QUEUE_CONNECTION=sync`) |
| Cache/queue/session | `CACHE_STORE`, `CACHE_PREFIX`, `QUEUE_CONNECTION`, `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_DOMAIN`, `SESSION_SAME_SITE` |

Yang **tidak** bisa diset lewat environment runtime: `VITE_*`/`NEXT_PUBLIC_*` (dibakar ke bundle saat `npm run build`) dan `PHP_CLI_SERVER_WORKERS`/`BCRYPT_ROUNDS` (hanya berlaku di mesin developer). Kunci-kunci itu memang sudah tidak ada di `.env.example` atau ditandai di sana.

Kalau `APP_KEY` kosong, `docker/entrypoint.sh` membangkitkan kunci `base64:` baru lalu `export` — kunci itu hilang saat container dibuat ulang sehingga sesi dan nilai terenkripsi di database ikut hangus, karena itu sebaiknya isi nilainya secara permanen. `php artisan key:generate` tidak dipakai lagi di container: perintah itu membaca dan menulis berkas `.env` yang memang tidak ada di image, kegagalannya dulu membuat semua request dibalas 500 `No application encryption key has been specified.`

### 3. Build & Jalankan Kontainer
`--env-file` diperlukan untuk membaca `.env.docker`; taruh di depan subcommand (`up`, `exec`, `logs`):
```bash
docker compose --env-file .env.docker up -d --build
```

### 4. Eksekusi Perintah di Dalam Kontainer
Migrasi berjalan otomatis (`RUN_MIGRATIONS: "true"`), seeder tidak. Untuk memperoleh akun admin + data dummy sekaligus saat container naik, set `KORMI_RUN_SEEDERS=true` (Coolify: variable `RUN_SEEDERS=true`) — `docker/entrypoint.sh` memanggil `DummyDeploySeeder` setelah `migrate`. Atau jalankan sekali manual:
```bash
docker compose --env-file .env.docker exec app php artisan db:seed --force --class='Database\Seeders\DummyDeploySeeder'
```
`DummyDeploySeeder` = `DatabaseSeeder` (peran, admin, pengaturan situs, contoh berita/unduhan/galeri, iklan, menu) + `PortalSeeder` (berita & video dummy dari `database/seeders/data/`, penulis, wilayah administratif). Seeder ini **melewati database yang sudah berisi** pengguna/berita; `SEED_DUMMY_PAKSA=true` menaruhnya di atas penjaga itu. `PenggunaInstansiDummySeeder` (akun Super Admin bersandi seragam) tidak pernah ikut dipanggil.

> **Jangan** jalankan seeder pada basis data produksi. `DatabaseSeeder` memakai `updateOrCreate` yang dicocokkan dari email, sehingga setiap kali dijalankan ia **menimpa ulang kata sandi** `admin@starterkit.test` menjadi `password` dan mengembalikan `nama_situs`/tagline/kontak ke nilai contoh. `PortalSeeder` juga menulis identitas portal contoh ("Jabar Istimewa") dan akun penulis berkata sandi `password` — ganti sebelum situs dibuka untuk umum.
```bash
# Bangun ulang cache config/route/view setelah mengubah kode atau .env
docker compose --env-file .env.docker exec app php artisan optimize
```
`php artisan key:generate` **jangan** dijalankan di dalam kontainer: tidak ada `.env` di image (`.dockerignore`), perintahnya gagal `file_get_contents(/var/www/html/.env)`. Kunci dibuat oleh entrypoint, atau isi `APP_KEY` lewat environment.

Aplikasi dapat diakses di: `http://localhost:${KORMI_APP_PORT:-8080}`

---

## ☁️ Konfigurasi Penyimpanan MinIO / S3

Aplikasi menggunakan disk `minio` sebagai sistem berkas default untuk media upload (Gambar, Dokumen Unduhan, Logo, dan Favicon).

Pastikan variabel berikut terisi di `.env`:
```env
FILESYSTEM_DISK=minio
MINIO_ENDPOINT=https://bedasdataapi.bandungkab.go.id
MINIO_KEY=your_minio_key
MINIO_SECRET=your_minio_secret
MINIO_BUCKET=aplikasi-website-kormi
MINIO_REGION=us-east-1
MINIO_URL=https://bedasdata.bandungkab.go.id
```

> **Catatan:** Sistem secara otomatis menghasilkan **Signed Temporary URL** (masa berlaku 7 hari) untuk menjamin keamanan berkas privat sekaligus memastikan berkas tetap dapat dimuat oleh browser secara lancar.

---

## 👤 Akun Default Administrator

Setelah menjalankan `php artisan migrate --seed`, akun administrator bawaan siap digunakan:

- **URL Login Admin**: `/admin/masuk`
- **Email**: `admin@starterkit.test`
- **Password**: `password`
- **Hak Akses**: Super Administrator (Akses penuh ke seluruh menu & modul)

---

## 🛠️ Perintah Artisan Berguna

Membersihkan seluruh berkas cache (konfigurasi, view, rute, cache data):
```bash
php artisan optimize:clear
```

Membuat cache produksi untuk performa maksimal:
```bash
php artisan optimize
```

Publikasi aset vendor (misal Livewire):
```bash
php artisan livewire:publish --assets
```

Menjalankan queue worker di latar belakang:
```bash
php artisan queue:work --tries=3
```
