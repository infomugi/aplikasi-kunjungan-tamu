# PRD Teknis: Kunjungan Tamu dan Disposisi Setda

Dokumen ini menyatukan [PRD Kunjungan Tamu dan Disposisi Setda](https://claude.ai/artifact/DJKUwaaHhnbHzJVkWHwz6z) (25 Desember 2026) dengan struktur kode proyek ini per 29 Desember 2026.

- **Kebutuhan bisnis** (alur, peran, batas waktu, F-01 sampai F-22) mengikuti PRD.
- **Penamaan, struktur folder, dan cara implementasi** mengikuti dokumen ini, karena beberapa bagian PRD ditulis sebelum kode starterkit diperiksa.
- Kode Tahap 0 sampai 3 sudah ditulis. Tahap 4 (uji coba) dan 5 (peluncuran) belum dimulai; penyimpangan dari rancangan dicatat di bagian 9.
- Angka target, batas waktu, dan masa simpan masih usulan yang perlu disahkan Setda. Rujukan hukum perlu diperiksa Bagian Hukum.

## 1. Ringkasan

Aplikasi mencatat kunjungan tamu dari luar Pemkab Bandung ke Sekretariat Daerah, lalu meneruskannya ke OPD lewat disposisi digital. Satu nomor kunjungan dipakai sejak permohonan sampai tindak lanjut selesai.

Starterkit sudah menyediakan kerangka panel admin, login, komponen UI, unggah berkas, antrean, WhatsApp, serta ekspor PDF. Yang harus dibangun baru: unit kerja, peran per unit, status kunjungan, disposisi ke OPD, jadwal ruang, QR, dan 2FA.

Modul **Laporan Warga** paling mirip dan layak dijadikan contoh. Tabelnya tidak dipakai ulang, karena disposisinya ditujukan ke orang, sedangkan PRD mewajibkan disposisi ke unit kerja.

## 2. Penyesuaian PRD dengan kode

### 2.1 Konvensi yang dipakai

| Topik | Tertulis di PRD | Dipakai di proyek ini | Alasan |
| --- | --- | --- | --- |
| Kunci utama | ULID | UUID | `ModelDasar` memakai `HasUuids` |
| Kolom waktu | `created_at`, `updated_at` | `dibuat_pada`, `diperbarui_pada` | Konstanta di `ModelDasar` |
| Tabel pengguna | `users` | `sys_pengguna` (model `Pengguna`) | Tabel `users` ada, tetapi login panel memakai `Pengguna` |
| Nama tabel | Tanpa awalan | `kunjungan_*` dan `ref_*` | Mengikuti pola `sys_`, `ref_`, `media_`, `portal_` |
| PHP | 8.3 atau lebih baru | 8.4.1 atau lebih baru | Syarat `composer.lock`, sesuai README |
| Basis data | MySQL 8 | MySQL/MariaDB untuk server; SQLite hanya lokal | SQLite tidak punya penguncian baris untuk F-11 |
| Zona waktu | Asia/Jakarta | Simpan UTC, hitung dan tampilkan Asia/Jakarta | `APP_TIMEZONE=UTC`; modul laporan memakai `today('Asia/Jakarta')` |
| Log audit | `log_audit` | `sys_log_aktivitas` | Kolomnya sudah sesuai; cara menulisnya berbeda, lihat 2.2 |
| Aksi | Rute `POST` per aksi | Metode Livewire yang memanggil kelas aksi | Pola panel saat ini; kelas yang sama dipakai API Rilis 2 |

### 2.2 Benturan yang harus diselesaikan

Tingkat **Wajib** berarti harus selesai sebelum data tamu asli dimasukkan.

| No | Kondisi kode saat ini | Akibat bagi PRD | Penyelesaian | Tingkat |
| --- | --- | --- | --- | --- |
| B-01 | `CekPeran` dan `Pengguna::punyaHakAkses()` selalu meloloskan Super Admin | Admin sistem dapat membaca isi disposisi, padahal PRD melarang | Akses data kunjungan diperiksa lewat Policy dan penugasan, bukan `CekPeran` | Selesai (Tahap 0) |
| B-02 | Super Admin dapat masuk sebagai pengguna lain lewat `PenggunaKelola::impersonate()` | Larangan pada B-01 bisa dilewati | Tolak modul kunjungan selama sesi memuat `impersonator_id` | Selesai (Tahap 0) |
| B-03 | `sys_pengguna.peran_id` hanya satu dan tidak mengenal unit | PRD membolehkan banyak peran per pegawai | `peran_id` tetap untuk CMS; peran kunjungan dari `kunjungan_penugasan` | Selesai (Tahap 0) |
| B-04 | `StorageService` mengunggah dengan visibilitas `public`; disk `public` dan `supabase` juga terbuka | Surat tamu bisa dibuka tanpa login | `BerkasKunjunganService` dengan disk privat tersendiri dan tautan 5 menit | Selesai (Tahap 0) |
| B-05 | `uploadBerkas()` menolak JPG/PNG dan menerima ZIP/RAR; `uploadGambar()` menerima SVG | Tidak cocok dengan aturan PDF/JPG/PNG maks. 10 MB | Daftar izin sendiri di `BerkasKunjunganService`; tambah pemindaian antivirus | Selesai (Tahap 0) |
| B-06 | `AktivitasObserver` menyimpan nilai mentah dan mengabaikan kegagalan | Data pribadi masuk log; audit bisa hilang tanpa diketahui | Jangan pasang observer ini; tulis audit tersamar di dalam transaksi | Selesai (Tahap 0) |
| B-07 | Middleware `peran` tidak didaftarkan sebagai middleware persisten Livewire | Permintaan Livewire lanjutan tidak otomatis diperiksa ulang | Otorisasi di `boot()` tiap komponen dan di tiap aksi, seperti `LaporanKelola` | Selesai (Tahap 0) |
| B-08 | `izinkan_registrasi` aktif secara bawaan, dan pendaftar mendapat peran `editor-berita` | Orang luar dapat mendaftar akun panel, meski harus disetujui dulu | Matikan pendaftaran; akun pegawai dibuat admin | Selesai (Tahap 0) |
| B-09 | Belum ada 2FA; sesi bawaan 120 menit | Tidak memenuhi syarat akun pegawai | Tambah TOTP; `SESSION_LIFETIME=30`; `SESSION_SECURE_COOKIE=true` | Selesai (Tahap 0) |
| B-10 | `trustProxies(at: '*')` | Alamat IP dapat dipalsukan, sehingga batas percobaan per IP lemah | Batasi ke alamat proxy yang dipakai; batasi juga per nomor | Selesai (Tahap 0) |
| B-11 | `SecurityHeaders` mengirim `camera=()` | Pemindai QR tidak dapat membuka kamera | `camera=(self)` khusus halaman check-in, dibuka dengan muat penuh tanpa `wire:navigate` | Selesai (Tahap 3) |
| B-12 | WhatsApp memakai Evolution API, bukan WhatsApp Business API resmi | Akun dan ketersediaannya berbeda dari asumsi PRD | Antarmuka `KanalNotifikasi`; penyedia dipilih setelah keputusan K-05 | Antarmuka selesai; penyedia menunggu K-05 |
| B-13 | Belum ada pengiriman email di `app/`; `MAIL_MAILER=log` | Cadangan email belum tersedia | `KanalEmail` mengirim teks biasa; SMTP Pemkab diisi di server | Kode selesai; SMTP menunggu server |
| B-14 | Worker umum berjalan dengan `--tries=1` | Notifikasi gagal tidak dicoba ulang | Antrean `kunjungan-notifikasi` dengan worker sendiri; percobaan dicatat | Selesai (Tahap 2) |
| B-15 | `media:cleanup --cleanup` menghapus gambar yang tidak dikenal daftarnya | Surat JPG/PNG dan dokumentasi bisa ikut terhapus bila satu disk | Pisahkan disk; tambah pengecualian folder `kunjungan/` | Selesai (Tahap 0) |
| B-16 | Menu sidebar ditulis langsung di berkas tema | Menambah data `sys_menu` saja tidak menampilkan menu | Ubah `tema/basic.blade.php` (desktop dan mobile) dan `tema/partials/hostinger-nav.blade.php` | Selesai (Tahap 1) |
| B-17 | `kormi:backup-db` hanya menyalin SQLite | Target cadangan harian terenkripsi belum terpenuhi | Cadangan di tingkat server basis data, dengan uji pemulihan | Sebelum uji coba |
| B-18 | `AGENTS.md` melarang menjalankan tes kecuali diminta | PRD memiliki enam skenario uji wajib | Tes tetap ditulis; penjalanannya diminta secara eksplisit atau lewat CI | Tiap tahap |
| B-19 | `LupaPassword::resetPassword()` mengganti kata sandi akun mana pun hanya dengan mengetahui emailnya, tanpa token | Pengambilalihan akun, termasuk Super Admin | Reset memakai tautan bertoken 60 menit yang dikirim ke email; jawaban sama untuk email yang tidak terdaftar | Selesai (Tahap 0) |
| B-20 | `Masuk::directBypassLogin()` dapat dipanggil siapa pun lewat Livewire, tanpa pemeriksaan environment | Masuk sebagai pengguna pertama tanpa kata sandi | Metode dihapus | Selesai (Tahap 0) |

### 2.3 Celah di PRD

Hal berikut belum diatur PRD. Kolom terakhir adalah usulan agar pengembangan dapat berjalan.

| No | Celah | Usulan |
| --- | --- | --- |
| C-01 | OTP belum memiliki tabel | Tidak berlaku: OTP tamu ditiadakan, lihat bagian 9 |
| C-02 | Staf pimpinan menyiapkan konsep, tetapi disposisi tidak punya status konsep | Kolom `dikirim_pada`; nilai kosong berarti konsep dan belum terlihat OPD |
| C-03 | Pelaku perubahan ke TIDAK_HADIR belum ditentukan | Perintah terjadwal pada akhir hari jadwal; resepsionis juga dapat menandainya |
| C-04 | Tamu yang lupa check-out tertahan di BERLANGSUNG | Daftar "belum check-out" pada akhir hari; petugas menutup dengan alasan |
| C-05 | Persetujuan pemrosesan data belum memiliki kolom | `disetujui_pada` dan `versi_persetujuan` di `kunjungan` |
| C-06 | Verifikator hanya mengusulkan penolakan, tanpa tempat menyimpannya | `usulan_keputusan` dan `usulan_alasan`; pimpinan tetap yang memutuskan |

## 3. Peran dan hak akses

| Peran | Kode | Dapat melakukan | Data yang terlihat |
| --- | --- | --- | --- |
| Tamu | tanpa akun | Mengajukan, memperbaiki, membatalkan, melacak | Permohonannya sendiri, dengan nomor kunjungan dan nomor WhatsApp |
| Resepsionis | `resepsionis` | Mendaftarkan tamu tanpa janji, check-in, check-out | Kunjungan hari berjalan |
| Verifikator Setda | `verifikator` | Memeriksa berkas, mengusulkan OPD, mengatur ruang | Semua kunjungan |
| Pimpinan | `pimpinan` | Mendisposisi, mengalihkan, menolak, memantau | Semua; Asisten sesuai bidangnya |
| Staf pimpinan | `staf_pimpinan` | Menyiapkan konsep tanpa hak mengirim | Kunjungan milik pimpinan yang dibantu |
| Admin OPD | `admin_opd` | Menerima atau mengembalikan, menunjuk PIC, mengusulkan jadwal | Kunjungan yang didisposisikan ke unitnya |
| PIC OPD | `pic_opd` | Mendampingi tamu, mengisi hasil dan tindak lanjut | Kunjungan yang ditugaskan kepadanya |
| Admin sistem | `sys_peran` | Mengelola pengguna, unit, ruang, hari libur | Konfigurasi dan log audit; tanpa isi disposisi |

Aturan penerapan:

1. Pegawai tanpa tugas CMS memakai peran `pegawai` di `sys_peran` dengan `hak_akses` kosong, karena `peran_id` wajib diisi.
2. Hak kunjungan berasal dari `kunjungan_penugasan` yang aktif pada tanggal tersebut.
3. Pembatasan data ditulis sebagai scope query `Kunjungan::terlihatOleh($pengguna)` dan diperiksa ulang di `KunjunganPolicy`.
4. Data milik unit lain dijawab 404, bukan 403.
5. Pelaksana harian memakai `mewakili_id`. Riwayat mencatat pengirim sebenarnya dan jabatan yang diwakili.

## 4. Alur dan status

```mermaid
stateDiagram-v2
    [*] --> DIAJUKAN: formulir terkirim
    [*] --> TERVERIFIKASI: tamu tanpa janji
    DIAJUKAN --> PERLU_PERBAIKAN
    PERLU_PERBAIKAN --> DIAJUKAN
    DIAJUKAN --> TERVERIFIKASI
    TERVERIFIKASI --> DIDISPOSISI
    TERVERIFIKASI --> DITOLAK
    DIDISPOSISI --> TERVERIFIKASI: koordinator mengembalikan
    DIDISPOSISI --> DIJADWALKAN: PIC dan ruang siap
    DIJADWALKAN --> DIDISPOSISI: jadwal berubah
    DIJADWALKAN --> BERLANGSUNG: check-in
    DIJADWALKAN --> TIDAK_HADIR
    BERLANGSUNG --> MENUNGGU_LAPORAN: check-out
    MENUNGGU_LAPORAN --> SELESAI: laporan disimpan
    DITOLAK --> [*]
    TIDAK_HADIR --> [*]
    SELESAI --> [*]
```

DIBATALKAN dapat dicapai dari DIAJUKAN, PERLU_PERBAIKAN, TERVERIFIKASI, DIDISPOSISI, dan DIJADWALKAN. DITOLAK, DIBATALKAN, TIDAK_HADIR, dan SELESAI adalah status akhir.

- **Jadwal** baru ditetapkan setelah OPD koordinator menerima disposisi dan menunjuk minimal satu PIC.
- **Status penerima disposisi:** TERKIRIM, DITERIMA, DIKEMBALIKAN, DITARIK, atau SELESAI. Waktu baca pertama dicatat terpisah.
- **Pengembalian oleh OPD pendukung** tidak menahan kunjungan.
- **Kunjungan** SELESAI saat laporan disimpan. **Disposisi** SELESAI setelah semua tindak lanjutnya tuntas.
- **Status hanya berubah** lewat `KunjunganStateMachine`. Kelas ini menulis status, riwayat, audit, dan tugas notifikasi dalam satu transaksi.
- **Transisi tidak sah** atau `versi` usang dijawab 409. Di Livewire, tampilkan pesan dan muat ulang data.

| Tahap | Pelaksana | Batas usulan |
| --- | --- | --- |
| Pengajuan sebelum tanggal kunjungan | Tamu | Minimal 5 hari kerja |
| Verifikasi | Verifikator Setda | 1 hari kerja |
| Disposisi | Pimpinan | 1 hari kerja |
| Tanggapan dan penunjukan PIC | OPD koordinator | 1 hari kerja |
| Laporan hasil | PIC OPD | 3 hari kerja setelah kunjungan |

Hitungan memakai `ref_hari_libur` dan berhenti selama status PERLU_PERBAIKAN. Batas waktu disimpan di `sys_pengaturan_situs` kelompok `kunjungan`, supaya dapat diubah tanpa rilis kode.

## 5. Model data

Semua tabel memakai UUID, `dibuat_pada`, dan `diperbarui_pada`. Model mewarisi `App\Models\Core\ModelDasar`.

| Tabel | Kolom utama | Aturan |
| --- | --- | --- |
| `ref_unit_kerja` | `induk_id`, `nama`, `singkatan`, `jenis`, `aktif` | Berjenjang; OPD dan bagian di Setda |
| `ref_instansi_asal` | `nama`, `jenis`, `kabupaten_kota`, `provinsi` | Satu instansi, banyak kunjungan. Kabupaten/kota dipilih menurut provinsi (`WilayahIndonesia`). Nama sama di wilayah berbeda dicatat sebagai instansi berbeda |
| `ref_ruang` | `nama`, `lokasi`, `kapasitas`, `aktif` | Kapasitas memicu peringatan, bukan penolakan |
| `ref_hari_libur` | `tanggal`, `keterangan` | `tanggal` unik |
| `kunjungan` | `nomor`, `jenis`, `instansi_id`, `topik`, `tujuan`, `jumlah_rencana`, `jumlah_hadir`, `status`, `status_sejak`, `versi`, `usulan_keputusan`, `usulan_alasan`, `disetujui_pada`, `versi_persetujuan` | `nomor` unik, format `KJ-2026-000123` |
| `kunjungan_kontak` | `kunjungan_id`, `nama`, `jabatan`, `telepon`, `email`, `telepon_hash`, `email_hash` | Telepon dan email memakai cast `encrypted`; hash memakai HMAC |
| `kunjungan_usulan_jadwal` | `kunjungan_id`, `mulai`, `selesai`, `urutan`, `pengusul` | Maksimal dua dari tamu dan satu dari OPD |
| `kunjungan_berkas` | `kunjungan_id`, `jenis`, `path`, `mime`, `ukuran`, `sha256`, `status_pindai` | Diunduh hanya bila lolos pemindaian |
| `kunjungan_penugasan` | `pengguna_id`, `unit_kerja_id`, `jabatan`, `peran`, `mulai`, `selesai`, `mewakili_id` | Riwayat jabatan dan pelaksana harian |
| `kunjungan_disposisi` | `kunjungan_id`, `induk_id`, `pengirim_id`, `jabatan_pengirim`, `instruksi`, `sifat`, `batas_waktu`, `dikirim_pada` | `induk_id` membentuk rantai |
| `kunjungan_disposisi_penerima` | `disposisi_id`, `unit_kerja_id`, `sebagai`, `status`, `dibaca_pada`, `ditanggapi_pada`, `alasan` | Tepat satu koordinator pada disposisi awal |
| `kunjungan_pic` | `kunjungan_id`, `pengguna_id`, `unit_kerja_id` | Minimal satu dari OPD koordinator |
| `kunjungan_jadwal` | `kunjungan_id`, `ruang_id`, `mulai`, `selesai`, `token_qr_hash`, `aktif` | Satu jadwal aktif per kunjungan |
| `kunjungan_kehadiran` | `jadwal_id`, `masuk`, `keluar`, `petugas_id` | `jadwal_id` unik |
| `kunjungan_laporan` | `kunjungan_id`, `ringkasan`, `peserta`, `dibuat_oleh` | `kunjungan_id` unik |
| `kunjungan_tindak_lanjut` | `laporan_id`, `unit_kerja_id`, `uraian`, `tenggat`, `status` | Dipantau sampai tuntas |
| `kunjungan_riwayat_status` | `kunjungan_id`, `dari`, `ke`, `pelaku_id`, `jabatan`, `alasan` | Hanya ditambah |
| `kunjungan_notifikasi` | `kunjungan_id`, `pengguna_id`, `kanal`, `templat`, `status`, `percobaan`, `galat`, `kunci_unik` | `pengguna_id` kosong berarti tamu; `kunci_unik` mencegah kirim ganda |
| `kunjungan_penomoran` | `tahun`, `terakhir` | Barisnya dikunci saat nomor diambil |

`sys_pengguna` mendapat kolom rahasia 2FA terenkripsi. Kolom `nip` belum ditambahkan karena belum ada fitur yang memakainya. Kolom `nik` yang sudah ada tidak dipakai modul ini, dan formulir tamu tidak meminta NIK, foto KTP, atau foto wajah.

`APP_KEY` tidak boleh diganti tanpa mengisi `APP_PREVIOUS_KEYS`, karena kontak tamu terenkripsi dengan kunci itu. Hash pencarian perlu kunci tersendiri agar tidak berubah saat `APP_KEY` dirotasi.

## 6. Struktur kode

```text
app/
├── Livewire/
│   ├── Backend/Kunjungan/      KunjunganKelola, KunjunganDetail, KunjunganLangsung,
│   │                           DisposisiMasuk, JadwalRuang, CheckIn, KunjunganRekap
│   │   └── Master/             UnitKerjaKelola, RuangKelola, HariLiburKelola, PenugasanKelola
│   └── Frontend/Kunjungan/     AjukanKunjungan, LacakKunjungan
├── Models/Kunjungan/           satu model per tabel di bagian 5
├── Policies/                   KunjunganPolicy
├── Support/Kunjungan/          AksesKunjungan, MenuKunjungan
├── Services/Kunjungan/
│   ├── KunjunganStateMachine.php
│   ├── PermohonanService.php, DisposisiService.php, JadwalService.php, LaporanService.php
│   ├── AuditKunjungan.php, BerkasKunjunganService.php
│   ├── KalenderKerja.php, PelaksanaKunjungan.php, TokenQrService.php, RekapService.php
│   ├── NotifikasiKunjungan.php
│   └── Notifikasi/             KanalNotifikasi, KanalWhatsapp, KanalEmail
├── Jobs/                       KirimNotifikasiKunjunganJob, PindaiBerkasKunjunganJob
└── Console/Commands/           KunjunganPengingat, KunjunganTidakHadir, KunjunganAnonimkan
config/kunjungan.php
database/seeders/KunjunganSeeder.php
resources/views/livewire/{backend,frontend}/kunjungan/
resources/views/pdf/kunjungan-rekap.blade.php
routes/kunjungan.php            dimuat dari routes/web.php
tests/Feature/Kunjungan/
```

Aksi dikelompokkan per tahap dalam empat layanan, bukan satu kelas per aksi. Setiap layanan memeriksa hak akses sendiri lewat `KunjunganPolicy`, sehingga aman dipanggil dari API Rilis 2.

| Rute | Komponen | Pelaku |
| --- | --- | --- |
| `/kunjungan` | `AjukanKunjungan` | Tamu |
| `/lacak` | `LacakKunjungan` | Tamu |
| `/undangan/{token}` | `UndanganController` | Tamu pemegang tautan |
| `/admin/kunjungan` | `KunjunganKelola` | Semua petugas, sesuai penugasan |
| `/admin/kunjungan/langsung` | `KunjunganLangsung` | Resepsionis |
| `/admin/kunjungan/{id}` | `KunjunganDetail` | Sesuai Policy |
| `/admin/disposisi` | `DisposisiMasuk` | Admin OPD, PIC |
| `/admin/tindak-lanjut` | `TindakLanjutKelola` | Verifikator, pimpinan, admin OPD, PIC |
| `/admin/jadwal-ruang` | `JadwalRuang` | Verifikator, pimpinan |
| `/admin/checkin` | `CheckIn` | Resepsionis |
| `/admin/kunjungan/rekap` | `KunjunganRekap` | Verifikator, pimpinan |
| `/admin/ruang`, `/admin/hari-libur` | `RuangKelola`, `HariLiburKelola` | Admin sistem |

Rute tetap seperti `/langsung` dan `/rekap` ditulis sebelum `/{id}`. Rute admin memakai middleware `auth`, tetapi tidak masuk grup `peran:super-admin,editor-berita`.

### Contoh yang dapat diikuti

| Kebutuhan | Rujukan di proyek | Catatan |
| --- | --- | --- |
| Formulir publik bertahap | `Frontend/LaporJabar` | Ambil pola langkah dan validasinya; nomor acaknya diganti nomor berurutan |
| Daftar dan filter | `Backend/Laporan/LaporanKelola` | Termasuk otorisasi di `boot()` |
| Detail dengan tab dan disposisi | `Backend/Laporan/LaporanDetail` | Tidak memiliki otorisasi di `boot()`; bagian itu jangan ditiru |
| Rekap dan PDF | `BeritaRekapService`, `BeritaRekapPdfController` | DomPDF sudah terpasang |
| XLSX | Belum ada penulis XLSX di `app/` | PhpSpreadsheet sudah terpasang; ekspornya dibuat baru |
| Antrean setelah commit | Koneksi `marketing` di `config/queue.php` | Memakai `after_commit` |
| Klasifikasi gagal kirim | `EvolutionWhatsappService::sendTextMessage()` | Mengembalikan `failure_kind` dan `retry_after` |
| Komponen UI | `components/form`, `components/table`, `components/ui` | `otp-input` dan `booking-calendar` masih contoh tampilan dan perlu dihubungkan ke data |

Paket yang belum ada: pembuat QR, pemindai QR di browser, TOTP, dan penghubung antivirus. Kecocokannya dengan Laravel 13 dan PHP 8.4 diperiksa sebelum dipasang.

## 7. Kebutuhan fungsional

Kolom **Kesiapan**: *Ada pola* berarti contoh serupa tersedia. *Sebagian* berarti ada bagian yang dapat dipakai. *Baru* berarti dibangun dari awal.

| ID | Kebutuhan | Kriteria penerimaan | Kesiapan | Terkait |
| --- | --- | --- | --- | --- |
| F-01 | Formulir permohonan publik | Data instansi, tujuan, topik, rombongan, dua pilihan jadwal, surat PDF/JPG/PNG maks. 10 MB. Nomor langsung terbit setelah formulir terkirim | Sebagian | B-04, B-05, C-01, C-05 |
| F-02 | Pelacakan | Status tampil setelah nomor kunjungan dan nomor WhatsApp cocok. Catatan internal dan isi disposisi tidak pernah tampil | Baru | C-01 |
| F-03 | Perbaikan dan pembatalan | Berkas diubah hanya saat PERLU_PERBAIKAN; pembatalan sebelum check-in | Baru | |
| F-04 | Pendaftaran tanpa janji | Nama, instansi, kontak, tujuan; surat opsional | Ada pola | |
| F-05 | Verifikasi berkas | Setujui, minta perbaikan, atau usulkan penolakan; dua terakhir wajib beralasan | Ada pola | B-16, C-06 |
| F-06 | Deteksi ganda | Peringatan bila instansi dan tanggal sama dengan permohonan aktif | Baru | |
| F-07 | Disposisi | Tepat satu koordinator, nol atau lebih pendukung, instruksi, sifat, batas waktu | Sebagian | B-01, B-03, C-02 |
| F-08 | Disposisi berjenjang | Diteruskan ke unit di bawahnya; rantai tampil dengan nama, jabatan, waktu | Baru | |
| F-09 | Tanggapan OPD | Terima atau kembalikan dengan alasan; pengembalian masuk antrean pimpinan | Sebagian | B-07 |
| F-10 | Penunjukan PIC | Jadwal terkunci sebelum koordinator menunjuk PIC | Baru | |
| F-11 | Jadwal dan ruang | Ruang dan waktu tidak bertumpukan, termasuk saat disimpan bersamaan | Baru | MySQL/MariaDB |
| F-12 | Undangan QR | Memuat waktu, lokasi, PIC, QR; QR lama gugur bila jadwal berubah | Baru | B-12, B-13 |
| F-13 | Check-in dan check-out | Pindai ulang tidak membuat data ganda; jumlah hadir dicatat | Baru | B-11, C-03, C-04 |
| F-14 | Laporan hasil | Ringkasan, peserta, dokumentasi, tindak lanjut dengan penanggung jawab dan tenggat | Ada pola | B-04 |
| F-15 | Notifikasi | Tiap perubahan status mengirim pesan; kegagalan dicoba ulang dan terlihat admin | Sebagian | B-12 sampai B-14 |
| F-16 | Pengingat dan eskalasi | Pengingat saat batas terlewati; satu hari kerja kemudian pemberi disposisi diberi tahu | Baru | |
| F-17 | Dasbor dan rekap | Saring menurut periode, asal, OPD, status; ekspor XLSX dan PDF | Sebagian | |
| F-18 | Log audit | Perubahan, keputusan, dan unduhan mencatat pelaku, waktu, nilai lama dan baru | Sebagian | B-06 |

Rilis 2: survei kepuasan (F-19), SSO Pemkab (F-20), API integrasi (F-21), dan check-in luring (F-22).

## 8. Keamanan dan operasional

- **Akun pegawai:** 2FA wajib, sesi 30 menit. Batas lima kali gagal masuk sudah ada, dengan jeda 60 detik.
- **Akses tamu:** tanpa OTP. Pengajuan dibatasi 5 kali per jam per nomor WhatsApp dan 20 kali per IP. Pelacakan yang salah dibatasi 10 kali per nomor kunjungan dan 15 kali per IP dalam 10 menit.
- **QR:** token dibentuk dengan HMAC dari id jadwal dan `KUNJUNGAN_HASH_KEY`; basis data hanya menyimpan hash, dan token dicabut setelah check-out. Dengan cara ini undangan dapat dikirim ulang. Akibatnya, mengganti `KUNJUNGAN_HASH_KEY` membatalkan semua undangan aktif dan pencarian kontak.
- **Pesan keluar:** hanya nomor kunjungan, waktu, lokasi, dan tautan. Instruksi disposisi tidak dikirim lewat WhatsApp atau email.
- **Audit:** telepon, email, dan isi instruksi disamarkan sebelum ditulis, karena admin sistem dapat membaca log.
- **Masa simpan usulan:** kontak dianonimkan 1 tahun setelah kunjungan lewat perintah terjadwal.
- **Akun contoh:** `admin@starterkit.test` dan rute `/private-infomugi` (hanya aktif di `local` dan `development`) tidak boleh dapat dipakai di server.
- **Kamera check-in** memerlukan HTTPS yang dipercaya perangkat. Di lokal, sertifikat EnvKit harus dipercaya dulu, atau gunakan `localhost`.
- **Penjadwalan** ditambahkan di `withSchedule()` pada `bootstrap/app.php`.

Target nonfungsional PRD tetap berlaku: ketersediaan 99,5%, persentil ke-95 ≤ 2 detik, 100 pengguna bersamaan, 100.000 data kunjungan, dan WCAG 2.1 AA pada portal tamu.

### Modul bawaan

Berita, iklan, video, marketing, dan bot WhatsApp tidak dibutuhkan alur kunjungan. Pada Rilis 1 menunya disembunyikan dan jadwal terkaitnya dimatikan. Penghapusan kodenya menjadi pekerjaan terpisah, karena layanan WhatsApp dan penyimpanan dipakai bersama.

`tampilkan_frontend=0` tidak dipakai untuk menutup portal berita bila rute tamu ikut grup `frontend.aktif`, karena formulir kunjungan akan ikut tertutup.

## 9. Tahapan kerja

| Tahap | Isi | Selesai bila |
| --- | --- | --- |
| 0. Fondasi | B-01 sampai B-10 dan B-15; migrasi master, penugasan, Policy, audit | Admin OPD hanya melihat data unitnya, dan Super Admin tidak dapat membuka isi disposisi |
| 1. Permohonan | F-01 sampai F-06 | Permohonan contoh mencapai TERVERIFIKASI |
| 2. Disposisi | F-07 sampai F-10, F-15, F-18 | Permohonan contoh diterima OPD dan memiliki PIC |
| 3. Hari kunjungan | F-11 sampai F-14, F-16, F-17 | Alur lengkap lulus uji penerimaan pengguna |
| 4. Uji coba | Setda dan tiga OPD | Tidak ada temuan keamanan kritis atau tinggi yang terbuka |
| 5. Peluncuran | Semua OPD, pelatihan, panduan | Tanggapan OPD tepat waktu ≥ 90% selama uji coba |

### Catatan Tahap 0

- Tabel yang sudah dibuat: empat tabel `ref_*`, `kunjungan`, `kunjungan_kontak`, `kunjungan_berkas`, `kunjungan_disposisi`, `kunjungan_disposisi_penerima`, `kunjungan_pic`, dan `kunjungan_penugasan`. Tabel lain mengikuti tahapnya.
- Hak akses data berada di `App\Support\Kunjungan\AksesKunjungan`. Setiap query kunjungan di panel wajib memakai `Kunjungan::terlihatOleh()` atau `Disposisi::terlihatOleh()`.
- `kunjungan.unit_bidang_id` ditambahkan untuk menentukan kunjungan yang terlihat oleh Asisten.
- Resepsionis melihat tamu langsung hari ini, kunjungan terjadwal hari ini, dan tamu yang belum check-out.
- Risiko yang tersisa: Super Admin tidak dapat membaca disposisi dengan akunnya sendiri, tetapi masih dapat memberi penugasan dan mengganti kata sandi pegawai. Penugasan tercatat di audit, jadi log perlu ditinjau pihak selain admin sistem.

### Catatan Tahap 1 sampai 3

- Tahap 3 belum dinyatakan selesai: uji penerimaan pengguna belum dilakukan.
- OPD yang mengembalikan disposisi tidak dapat lagi membuka kunjungan tersebut.
- Halaman lacak memberi pesan yang sama untuk nomor kunjungan yang tidak ada dan nomor WhatsApp yang tidak cocok.
- Kegagalan WhatsApp yang belum tentu terkirim tidak dicoba ulang supaya pesan tidak ganda; pesannya dilanjutkan lewat email.
- Pengingat dikirim sekali per tahap. Eskalasi ke pemberi disposisi berlaku untuk tahap tanggapan OPD dan laporan.
- Jadwal modul bawaan (berita, video, marketing) mati kecuali `JADWAL_CMS=true`.
- Ekspor dibatasi 1.000 baris untuk PDF dan 20.000 baris untuk XLSX, dan tidak memuat data kontak.

### Penyempurnaan setelah Tahap 3

- **Antrean tugas:** daftar kunjungan dan dashboard menampilkan yang perlu ditindak petugas (`Kunjungan::perluTindakan()`), lengkap dengan batas waktunya. Scope ini selalu dipakai bersama `terlihatOleh()`.
- **Tindak lanjut:** dipantau di satu halaman; yang melewati tenggat diingatkan sekali ke admin OPD dan PIC.
- **Kirim ulang:** verifikator dapat mengirim ulang pesan status terakhir atau undangan ke tamu, maksimal tiga kali per jam.
- **Ruang:** jam yang sudah terpakai tampil saat memilih ruang.
- **Ketepatan tanggapan OPD:** tampil di rekap untuk mengukur target 90% pada Tahap 5. Disposisi yang masih dalam batas waktu atau ditarik sebelum ditanggapi tidak dinilai.
- **Data contoh:** `php artisan kunjungan:contoh` membuat akun dan kunjungan contoh, hanya di lingkungan lokal.

### Pemeriksaan sebelum uji coba (29 Desember 2026)

- **Pemesanan bersamaan:** diuji di MariaDB 11.8 dengan empat proses serentak. Dari 12 rebutan ruang, selalu tepat satu yang berhasil dan sisanya ditolak dengan pesan yang jelas. Nomor kunjungan tidak ganda, dan check-in ganda hanya tercatat sekali. MySQL 8 belum diuji.
- **Isolasi transaksi:** koneksi `mysql` dan `mariadb` memakai `READ COMMITTED`. Dengan nilai bawaan MariaDB 11.8, petugas yang kalah cepat menerima galat 500. Jangan dikembalikan.
- **Penomoran:** memakai satu perintah `upsert`. Cara sebelumnya membuat sebagian besar permohonan serentak gagal karena deadlock.
- **Formulir bertahap:** tiap langkah wajib memakai `wire:key`. Tanpa itu, ketikan di langkah baru tertulis ke isian langkah sebelumnya. Hanya terlihat di browser, tidak di tes komponen.
- **Paket PHP:** diperbarui karena `composer audit` melaporkan 70 celah, termasuk satu kritis di Livewire. Setelah pembaruan tidak ada yang tersisa. Jalankan `composer audit` lagi sebelum rilis.

### OTP tamu ditiadakan (29 Desember 2026)

Atas permintaan pemilik aplikasi, tamu tidak lagi memasukkan kode OTP; tabel `kunjungan_otp` dihapus. Risiko yang diterima:

- Nomor WhatsApp tidak terverifikasi, jadi permohonan dan notifikasi dapat memakai nomor orang lain.
- Siapa pun yang mengetahui nomor kunjungan dan nomor WhatsApp tamu dapat melihat, memperbaiki, atau membatalkan kunjungannya, serta membuka undangannya.

2FA pegawai tidak berubah.

Persiapan server sebelum rilis:

1. Isi `KUNJUNGAN_HASH_KEY`, `TRUSTED_PROXIES`, dan SMTP. Tanpa SMTP, reset kata sandi tidak terkirim.
2. Jalankan ClamAV dan isi `CLAMAV_ALAMAT`. Tanpa ClamAV, berkas tidak dapat diunduh.
3. Pasang 2FA. Di production 2FA wajib; akun yang kehilangan ponsel direset dengan `php artisan pengguna:reset-2fa <email>`.
4. Ubah `SESSION_LIFETIME` menjadi 30 dan `SESSION_SECURE_COOKIE` menjadi `true` bila `.env` server masih memakai nilai lama.
5. Periksa `izinkan_registrasi` di Pengaturan bila nilainya pernah disimpan.
6. Jalankan worker `php artisan queue:work --queue=kunjungan-notifikasi --tries=4`. Tanpa worker, notifikasi tidak terkirim dan berkas tetap berstatus sedang dipindai. Di Docker, worker ini sudah ada di `supervisord.conf`.
7. Jalankan `php artisan schedule:work` atau cron `schedule:run` untuk pengingat, penandaan tidak hadir, dan anonimisasi.
8. Isi ruang dan hari libur sebelum menerima permohonan.

### Skenario uji wajib

| No | Skenario | Berkas uji |
| --- | --- | --- |
| 1 | OPD pertama mengembalikan, OPD kedua menerima sampai laporan selesai | `AlurKunjunganTest` |
| 2 | Dua petugas memesan ruang dan waktu yang sama; hanya satu berhasil | `BentrokRuangTest` |
| 3 | Admin OPD membuka kunjungan OPD lain dan menerima 404 | `AksesUnitTest` |
| 4 | Jadwal berubah; QR lama ditolak dan undangan baru diterima | `UndanganQrTest` |
| 5 | WhatsApp mati; undangan lewat email dan status tetap benar | `NotifikasiCadanganTest` |
| 6 | Batas waktu melewati hari libur; pengingat pada hari kerja yang tepat | `KalenderKerjaTest` |
| 7 | Super Admin, termasuk saat impersonasi, tidak dapat membaca isi disposisi | `AksesUnitTest` |

`phpunit.xml` memakai SQLite di memori. Skenario 2 harus dijalankan di MySQL/MariaDB dengan dua koneksi, karena SQLite tidak membuktikan penguncian baris. Per 29 Desember 2026 berkas uji sudah ditulis tetapi PHPUnit belum dijalankan. Skenario 2 sudah lulus di MariaDB 11.8 dengan skrip terpisah.

## 10. Keputusan yang masih terbuka

| No | Pertanyaan | Asumsi saat ini | Yang memutuskan |
| --- | --- | --- | --- |
| K-01 | Siapa yang berwenang mendisposisi? | Sekretaris Daerah, dan Asisten sesuai bidangnya | Sekretaris Daerah |
| K-02 | Bagian mana yang menjadi verifikator? | Satu bagian di Setda | Sekretaris Daerah |
| K-03 | Apakah kunjungan ke Bupati dan Wakil Bupati dikelola? | Tidak | Pimpinan daerah |
| K-04 | Apakah target dan batas waktu disetujui? | Mengikuti dokumen ini | Setda bersama OPD |
| K-05 | Apakah tersedia SSO dan akun WhatsApp Business resmi? | SSO di Rilis 2; WhatsApp tersedia | Pengelola TI Pemkab |
| K-06 | Di mana aplikasi dan datanya ditempatkan? | Server yang disetujui Pemkab | Pengelola TI Pemkab |
| K-07 | Berapa lama kontak dan arsip disimpan? | Kontak 1 tahun; arsip sesuai jadwal retensi | Bagian Hukum dan pengelola arsip |

K-01 memengaruhi `kunjungan_penugasan` dan `KunjunganPolicy`. K-05 memengaruhi F-15. Tahap 0 dapat dimulai lebih dulu bila Setda setuju, karena sebagian besar isinya tidak bergantung pada jawaban tersebut.

### Konsistensi tampilan

Komponen bersama ada di `resources/views/components/kunjungan/`. Pakai komponen ini untuk layar baru, jangan menulis ulang gayanya:

- `lencana`, `status`, `tanggapan`: semua lencana status.
- `isian`, `centang`, `berkas`: isian formulir. Isian yang salah diberi garis merah dan fokus berpindah ke isian pertama yang salah (lihat `MenanganiAlurKunjungan::exception`).
- `pilih`: dropdown dengan pencarian, pengganti `x-form.select` untuk daftar panjang. `<select>` aslinya tetap ada, jadi `wire:model` dan `optgroup` berlaku.
- `pesan` dan `x-ui.alert`: pesan hasil tindakan dan peringatan.
- `identitas`, `saringan`, `langkah`: kolom kunjungan di tabel, saringan cepat, dan tahap kunjungan untuk tamu maupun petugas.

Judul halaman memakai huruf besar tiap kata. Judul kartu, kolom, tombol, dan dialog memakai huruf besar di awal saja.

Halaman tamu (Ajukan, Lacak, undangan) mengikuti gaya `/lapor`: kerangka `publik`, tombol `tombol`, penunjuk langkah `tahapan`, dan gaya isian `.kunjungan-publik` di `app.css`. Formulir Ajukan terdiri atas tiga tahap (identitas, rencana, berkas); tiap tahap divalidasi sebelum lanjut dan semuanya divalidasi ulang saat dikirim. Panel petugas tetap memakai tema panel.

Validasi isian: pola bersama ada di `App\Support\Kunjungan\AturanIsian`; ketikan disaring dengan atribut `data-saring` (`angka`, `telepon`, `nama`, `nomor-kunjungan`) dari `resources/js/saring-isian.js`. Isian angka memakai `inputmode="numeric"`, bukan `type="number"`. Formulir tamu memeriksa tiap isian saat ditinggalkan. Server selalu memeriksa ulang.
