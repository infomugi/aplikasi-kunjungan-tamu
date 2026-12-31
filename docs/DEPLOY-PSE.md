# Deploy ke staging Panel PSE

Image dibangun dari `Dockerfile` di akar repositori. Panel PSE menjalankan `docker build`, menyuntikkan `PORT` dan variabel database, lalu menunggu aplikasi menjawab paling lama 60 detik.

## 1. Isian di modal Staging

| Isian | Nilai |
|---|---|
| Sumber kode | `https://github.com/infomugi/aplikasi-kunjungan-tamu` |
| Cabang | `fitur/deploy-pse` (`main` belum memuat modul kunjungan) |
| Port dalam kontainer | `3000` |
| Database | **MySQL 8.4** |

`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` disuntikkan Panel PSE. Jangan diisi sendiri.

## 2. Variabel lingkungan

Salin, lalu isi nilai yang kosong. Jangan menulis `PORT`: Panel PSE menolaknya.

```ini
APP_NAME=Kunjungan Tamu
APP_ENV=staging
APP_DEBUG=false
APP_KEY=
APP_URL=
APP_LOCALE=id
LOG_CHANNEL=stderr
KUNJUNGAN_HASH_KEY=
ADMIN_EMAIL=
ADMIN_PASSWORD=
RUN_MIGRATIONS=true
CMS_WORKERS_ENABLED=false
WAJIB_2FA=true
KUNJUNGAN_PEMINDAI=lewati
FILESYSTEM_DISK=public
MAIL_MAILER=log
```

| Variabel | Cara mengisi |
|---|---|
| `APP_KEY` | Jalankan `php artisan key:generate --show` |
| `KUNJUNGAN_HASH_KEY` | Jalankan `openssl rand -hex 32` |
| `APP_URL` | Alamat staging, misalnya `http://IP-SERVER:30000` atau `https://domain` |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Akun admin pertama; kata sandi minimal 12 karakter |

- **Jangan mengganti `APP_KEY` dan `KUNJUNGAN_HASH_KEY` setelah ada data.** Kontak tamu dienkripsi dengan `APP_KEY` dan dicari dengan `KUNJUNGAN_HASH_KEY`.
- **Jangan memakai `APP_ENV=local`** di server: ada rute masuk khusus lokal.
- **`APP_ENV=production` memaksa semua tautan ke HTTPS.** Pakai hanya bila domainnya sudah HTTPS.
- Akun admin hanya dibuat saat database masih kosong. Setelah berhasil masuk, `ADMIN_PASSWORD` boleh dihapus.

## 3. Setelah berjalan

1. Masuk di `/admin` dan pasang 2FA.
2. Buat akun petugas, lalu isi Penugasan, Unit Kerja, Ruang, dan Hari Libur.
3. Isi nama situs di Pengaturan.

## 4. Batasan staging Panel PSE

- **Berkas unggahan hilang saat deploy ulang.** Panel PSE hanya menyediakan volume untuk database, tidak untuk aplikasi. Data kunjungan tetap ada, tetapi surat dan lampirannya tidak.
- **Lampiran tidak dipindai virus.** `KUNJUNGAN_PEMINDAI=lewati` berlaku di staging, jadi pakai dokumen contoh saja. Di `production` nilai ini diabaikan dan ClamAV wajib ada (`CLAMAV_ALAMAT=tcp://HOST:3310`).
- **Pemindai QR butuh HTTPS.** Browser menolak kamera di `http://IP:port`. Check-in lewat daftar tetap bisa.
- **Memori 512 MB.** Karena itu worker CMS dimatikan dengan `CMS_WORKERS_ENABLED=false`.
- Fitur deploy ini untuk percobaan. Jangan memakai data tamu yang sebenarnya.
