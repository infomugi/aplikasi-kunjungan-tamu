<?php

namespace App\Support\Kantor;

/**
 * Kontrak sumber data untuk halaman "Kantor Agent 3D Isometrik".
 *
 * Halaman pantau ini sengaja TIDAK membaca basis data: fase prototipe berjalan
 * di atas data simulasi. Supaya penggantian sumber data nanti tidak menyentuh view,
 * seluruh bentuk data yang dibutuhkan view sudah ditetapkan di sini.
 *
 * Implementasi saat ini: `App\Support\Kantor\SimulasiKantorDataSource` (boundary)
 * yang membungkus mesin bangkitan `App\Support\Kantor\KantorAgentSimulasi`.
 *
 * Untuk menyambungkan ke sumber nyata (mis. tabel `sys_log_aktivitas`, API Runtime
 * Qoder, atau webhook Evolution) cukup:
 *   1. buat kelas baru, contoh `App\Support\Kantor\KantorAgentRuntime`, yang
 *      mengimplementasikan antarmuka ini dengan signatur `denah()` dan `bingkai()`
 *      yang sama persis;
 *   2. daftarkan bindingnya: `$this->app->bind(KantorDataSourceInterface::class, KantorAgentRuntime::class)`
 *      di register() seorang provider;
 *   3. aktifkan mode sumber nyata lewat query string `?sumber=runtime`.
 *
 * Komponen Livewire `App\Livewire\Backend\KantorAgent` sudah memilih implementasi
 * melalui kontainer, sehingga view tidak perlu diubah sama sekali.
 *
 * Kontrak data yang dikembalikan `bingkai()` (semua kunci wajib ada):
 *
 *   jam             => ['anchor' => string ISO-8601, 'sekarang' => string ISO-8601,
 *                       'tick' => int, 'detikPerTick' => int, 'zonaAktif' => int]
 *   agent           => list<array{id, nama, peran, model, status, ruangan, tugas,
 *                       toolCallTerkini[], tokenIn, tokenOut, mulaiPada, durasiDetik,
 *                       sesi, riwayat[], mejaId, x, y, z, berjalan, gelembung,
 *                       ringkas, inisial, warna>
 *   ruangan         => array<string, array{key, nama, fungsi, x0, y0, w, h, warna,
 *                       x, y, lebar, tinggi, penghuni, meja[], perabot[],
 *                       dinding[], partisi[], label{x,y}}>
 *   meja            => list<array{id, ruangan, x, y, z, arah, okupansi}>
 *   peristiwa       => list<array{tick, waktu, agentId, agent, jenis, pesan, status}>
 *                       (urutan terbaru lebih dulu, maksimum JENDELA_PERISTIWA)
 *   kpi             => ['bekerja','berpikir','antre','selesai','error','totalToolCall',
 *                       'totalToken','rataDurasi','handoff','batasToken']
 *   status          => array<string, array{label, ikon, warna, teks, bentuk}>
 *   meta            => ['sumber' => class-string, 'benih' => int, 'simulasi' => bool]
 */
interface KantorDataSourceInterface
{
    /** Satu tick maju = 4 detik jam simulasi; sama dengan jeda poll Livewire 1x. */
    public const DETIK_PER_TICK = 4;

    /** Jumlah peristiwa terbaru yang dibawa ke activity stream. */
    public const JENDELA_PERISTIWA = 40;

    public function __construct(int $benih);

    /**
     * Denah statis: grid lantai, ubin, ruangan, meja, dan partisi dalam koordinat
     * layar piksel (proyeksi dimetri 2:1). Tidak bergantung tick.
     */
    public function denah(): array;

    /**
     * Bingkai keadaan penuh pada tick tertentu terhadap waktu anchor (dinding).
     *
     * @param  int  $tick  langkah simulasi sejak halaman dibuka
     * @param  \DateTimeInterface  $anchor  waktu nyata saat simulasi dimulai
     * @return array<string, mixed> bentuknya terurai pada dokumentasi kelas
     */
    public function bingkai(int $tick, \DateTimeInterface $anchor): array;
}
