<?php

return [
    'nav_categories' => [
        ['label' => 'HOME', 'slug' => 'home', 'kategori' => null],
        ['label' => 'BANDUNG RAYA', 'slug' => 'bandung-raya', 'kategori' => 'BANDUNG RAYA'],
        ['label' => 'JABAR NEWS', 'slug' => 'jabar-news', 'kategori' => 'JABAR NEWS'],
        ['label' => 'PERSIB & BOLA', 'slug' => 'persib-bola', 'kategori' => 'PERSIB & BOLA'],
        ['label' => 'EKONOMI', 'slug' => 'ekonomi', 'kategori' => 'EKONOMI & UMKM'],
        ['label' => 'WISATA & KULINER', 'slug' => 'wisata-kuliner', 'kategori' => 'WISATA & KULINER'],
        ['label' => 'TEKNOLOGI', 'slug' => 'teknologi', 'kategori' => 'TEKNO'],
        ['label' => 'CEK FAKTA', 'slug' => 'cek-fakta', 'kategori' => 'CEK FAKTA'],
        ['label' => 'ISTIMEWA+', 'slug' => 'istimewa-plus', 'kategori' => null, 'special' => 'istimewa'],
    ],

    'feed_tabs' => ['Semua', 'Terbaru', 'Pilihan Editor'],

    'trending' => [
        'Persib Bandung',
        'Tol Getaci 2026',
        'KCIC Whoosh',
        'Wisata Pangandaran',
        'UMKM Jabar',
        'Kuliner Sunda',
        'Cuaca Bandung Raya',
    ],

    'regions' => [
        ['nama' => 'Bandung Raya', 'cakupan' => 'Bandung, Cimahi, KBB'],
        ['nama' => 'Priangan Timur', 'cakupan' => 'Garut, Tasik, Ciamis, Pangandaran'],
        ['nama' => 'Bodebek', 'cakupan' => 'Bogor, Depok, Bekasi'],
        ['nama' => 'Pantura', 'cakupan' => 'Subang, Karawang, Purwakarta'],
        ['nama' => 'Ciayumajakuning', 'cakupan' => 'Cirebon, Indramayu, Majalengka, Kuningan'],
    ],

    'weather' => [
        'Bandung' => ['temp' => '23°C', 'cond' => 'Berawan Sejuk', 'humidity' => '78%', 'wind' => '11 km/j', 'aqi' => 42, 'aqi_label' => 'Baik'],
        'Bogor' => ['temp' => '24°C', 'cond' => 'Hujan Ringan', 'humidity' => '86%', 'wind' => '14 km/j', 'aqi' => 38, 'aqi_label' => 'Baik'],
        'Bekasi' => ['temp' => '31°C', 'cond' => 'Cerah Berawan', 'humidity' => '68%', 'wind' => '16 km/j', 'aqi' => 74, 'aqi_label' => 'Sedang'],
        'Cirebon' => ['temp' => '32°C', 'cond' => 'Cerah Pesisir', 'humidity' => '65%', 'wind' => '19 km/j', 'aqi' => 55, 'aqi_label' => 'Sedang'],
        'Tasikmalaya' => ['temp' => '25°C', 'cond' => 'Cerah Sejuk', 'humidity' => '75%', 'wind' => '10 km/j', 'aqi' => 34, 'aqi_label' => 'Sangat Baik'],
    ],

    // Jadwal shalat: nilai di sini adalah fallback statis.
    // Widget akan mengambil jadwal live (Kemenag via Aladhan API) saat halaman dimuat.
    'prayer_times' => [
        'kota_default' => 'Bandung',
        'kota' => [
            'Bandung' => ['lat' => -6.9175, 'lng' => 107.6191, 'zona' => 'WIB', 'subuh' => '04:10', 'dzuhur' => '11:45', 'ashar' => '15:08', 'maghrib' => '17:52', 'isya' => '19:03'],
            'Bogor' => ['lat' => -6.5950, 'lng' => 106.8166, 'zona' => 'WIB', 'subuh' => '04:08', 'dzuhur' => '11:44', 'ashar' => '15:07', 'maghrib' => '17:51', 'isya' => '19:02'],
            'Bekasi' => ['lat' => -6.2383, 'lng' => 106.9756, 'zona' => 'WIB', 'subuh' => '04:06', 'dzuhur' => '11:41', 'ashar' => '15:04', 'maghrib' => '17:48', 'isya' => '18:59'],
            'Cirebon' => ['lat' => -6.7320, 'lng' => 108.5523, 'zona' => 'WIB', 'subuh' => '04:04', 'dzuhur' => '11:38', 'ashar' => '15:01', 'maghrib' => '17:45', 'isya' => '18:56'],
            'Tasikmalaya' => ['lat' => -7.3274, 'lng' => 108.2207, 'zona' => 'WIB', 'subuh' => '04:08', 'dzuhur' => '11:40', 'ashar' => '15:03', 'maghrib' => '17:47', 'isya' => '18:58'],
        ],
    ],

    'fallback_images' => [
        'PEMERINTAHAN' => 'https://images.unsplash.com/photo-1588668214407-6ea9a6d8c272?auto=format&fit=crop&w=1200&q=80',
        'PERSIB & BOLA' => 'https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=1200&q=80',
        'BANDUNG RAYA' => 'https://images.unsplash.com/photo-1555899434-94d1368aa7af?auto=format&fit=crop&w=1200&q=80',
        'EKONOMI & UMKM' => 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=1200&q=80',
        'JABAR NEWS' => 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=1200&q=80',
        'WISATA & KULINER' => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1200&q=80',
        'CEK FAKTA' => 'https://images.unsplash.com/photo-1526470608268-f674ce90ebd4?auto=format&fit=crop&w=1200&q=80',
        'TEKNO' => 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1200&q=80',
        'default' => 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=1200',
    ],

    // Fase 2b: saklar teknis lapisan PWA. Sumber kebenaran admin tetap tabel
    // sys_pengaturan_situs; nilai di sini adalah fallback / preferensi pemilik
    // server (env) untuk hal yang tidak perlu ada di UI.
    'pwa' => [
        // TTL (detik) cache manifest lintas-request. 0 = tidak di-cache, sehingga
        // /manifest.webmanifest selalu dihitung dari nilai pengaturan terkini.
        // Bisa ditimpa per situs dengan baris `pwa_manifest_cache_ttl`.
        'manifest_cache_ttl' => (int) env('PWA_MANIFEST_CACHE_TTL', 0),

        // Cache hasil resize ikon pada rute /icon/{varian}: tanpa ini, setiap
        // permintaan ikon membaca berkas sumber dari disk + menjalankan GD.
        'ikon_cache' => (bool) env('PWA_IKON_CACHE', true),
    ],
];
