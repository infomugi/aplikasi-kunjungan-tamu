<?php

return [
    // Disk khusus berkas tamu (lihat config/filesystems.php). Jangan arahkan ke disk publik.
    'disk' => env('KUNJUNGAN_DISK', 'kunjungan'),
    'maks_berkas_kb' => 10240,
    'tautan_menit' => 5,

    // clamav = wajib lolos ClamAV sebelum bisa diunduh.
    // lewati = tanpa pemindaian; hanya berlaku di environment local/testing/staging.
    'pemindai' => env('KUNJUNGAN_PEMINDAI', 'clamav'),
    'clamav_alamat' => env('CLAMAV_ALAMAT', 'tcp://127.0.0.1:3310'),

    // Kunci HMAC untuk mencari telepon/email yang terenkripsi. Terpisah dari
    // APP_KEY supaya hash lama tetap cocok saat APP_KEY dirotasi.
    'hash_key' => env('KUNJUNGAN_HASH_KEY', ''),

    // Kontak tamu dianonimkan sekian bulan setelah kunjungan berakhir (K-07).
    'simpan_kontak_bulan' => 12,

    // Jadwal modul bawaan CMS (berita, video, marketing). Tidak dipakai alur kunjungan.
    'jadwal_cms' => (bool) env('JADWAL_CMS', false),

    // Seluruh akun panel wajib memasang 2FA. Akun yang sudah memasangnya selalu
    // diminta kode, apa pun nilai di sini.
    'wajib_2fa' => (bool) env('WAJIB_2FA', env('APP_ENV', 'production') === 'production'),
];
