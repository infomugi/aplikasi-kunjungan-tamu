<?php

namespace Tests\Feature;

use App\Models\Core\PengaturanSitus;
use App\Support\RedaksiNilaiPengaturan;
use App\Support\SeoSitus;
use Tests\TestCase;

/**
 * Fase 4f (PART A / A2) — REDAKSI NILAI pada `GET /api/v1/pengaturan`.
 *
 * Fase 4c sudah membuang kunci berdasarkan NAMA; tes ini membuktikan lapis
 * keduanya: NILAI diperiksa, sehingga kredensial tidak bisa keluar lewat kunci
 * yang namanya tidak dikenal. `evolution_webhook_url` adalah kasus nyatanya —
 * ia lolos semua filter nama (`_url`, prefiks `evolution_` tidak didaftarkan)
 * padahal panel menyimpannya dalam bentuk
 * `url('/api/webhook/whatsapp')?token=<wa_bot_webhook_token>`, dan token itulah
 * yang dipakai `WhatsappWebhookController` untuk menerima event (lihat
 * `app/Http/Controllers/Api/WhatsappWebhookController.php`).
 *
 * Kontrak yang dijaga: amplop `{sukses, pesan, data}` dan DAFTAR kunci publik
 * tidak berubah untuk nilai yang hanya kena strip query. Yang boleh hilang
 * hanyalah kunci yang nilainya memang tidak bisa disanitasi (URL bertanda
 * tangan / memuat literal kredensial).
 */
class PengaturanApiRedaksiFase4fTest extends TestCase
{
    /** Token sentinel: tidak ada padanannya di seed, jadi tabrakan mustahil. */
    private const SENTINEL = 'SENTINELWEBHOOKTOKEN4f7c1d9e2b';

    private const SENTINEL_API = 'SENTIN-EVOAPIKEY-4f9a8b7c6d5e';

    private const AKID = 'AKIAIOSFODNN7EXAMPLE';

    /** URL webhook persis seperti yang disimpan panel saat "Sinkronkan URL". */
    private function urlWebhook(): string
    {
        return 'https://portal.example.test/api/webhook/whatsapp?token='.self::SENTINEL;
    }

    private function urlBertandaTangan(): string
    {
        return 'https://minio.example.test/kormi/pengaturan/logo.png'
            .'?X-Amz-Algorithm=AWS4-HMAC-SHA256'
            .'&X-Amz-Credential='.self::AKID.'%2F20261129%2Fus-east-1%2Fs3%2Faws4_request'
            .'&X-Amz-Date=20261129T000000Z&X-Amz-Expires=3600'
            .'&X-Amz-Signature=0f1e2d3c4b5a69788796a5b4c3d2e1f0&X-Amz-SignedHeaders=host';
    }

    private function simpanBanyak(array $pairs, string $kelompok = 'umum'): void
    {
        foreach ($pairs as $kunci => $nilai) {
            PengaturanSitus::simpan($kunci, $nilai, $kelompok);
        }

        SeoSitus::lupaCache();
    }

    /**
     * Bukti utama: token inbound tidak pernah keluar — baik sebagai nilai utuh
     * maupun sebagai parameter query — sementara kuncinya tetap ada.
     */
    public function test_token_webhook_distrip_dari_url_webhook_publik(): void
    {
        $this->simpanBanyak([
            'wa_bot_webhook_token' => self::SENTINEL,
            'evolution_webhook_url' => $this->urlWebhook(),
        ], 'whatsapp');

        $respon = $this->getJson('/api/v1/pengaturan')->assertOk();
        $data = $respon->json('data');

        // Kontrak daftar kunci: `evolution_webhook_url` TETAP ada (strip query,
        // bukan buang), supaya klien yang membaca konfigurasi tidak berubah.
        $this->assertArrayHasKey('evolution_webhook_url', $data, 'Kontrak kunci publik berubah: kunci dibuang, bukan distrip.');
        $this->assertSame('https://portal.example.test/api/webhook/whatsapp', $data['evolution_webhook_url']);

        // Nama kredensial tetap tersaring seperti sebelumnya.
        $this->assertArrayNotHasKey('wa_bot_webhook_token', $data);

        // Tidak ada satu pun jejak token di seluruh payload.
        $konten = $respon->getContent();
        $this->assertStringNotContainsString(self::SENTINEL, $konten);
        $this->assertStringNotContainsString('token=', $konten);
        $this->assertStringNotContainsString('?', (string) json_encode($data['evolution_webhook_url'] ?? ''));
    }

    /**
     * Bentuk penampungan kredensial kedua: token ditulis sebagai teks biasa,
     * bukan parameter query. Aturan (b) tidak bisa menolong (token tidak
     * berada di belakang `?`), jadi kunci harus DIBUANG oleh aturan (c).
     */
    public function test_nilai_salin_tempel_token_dibuang(): void
    {
        $this->simpanBanyak([
            'wa_bot_webhook_token' => self::SENTINEL,
            'portal_webhook_info' => 'Token verifikasi webhook: '.self::SENTINEL,
        ], 'whatsapp');

        $data = $this->getJson('/api/v1/pengaturan')->assertOk()->json('data');

        $this->assertArrayNotHasKey('portal_webhook_info', $data, 'Nilai yang memuat literal kredensial masih keluar.');
        $this->assertStringNotContainsString(self::SENTINEL, (string) json_encode($data));
    }

    /**
     * Nilai teks panjang yang di dalamnya menempel URL webhook ber-`?token=`:
     * strip query dari `?` pertama membuat token hilang, kuncinya boleh tetap
     * ada. Ini bentuk yang benar-benar terjadi bila admin menyalin blok
     * dokumentasi ke kolom pengaturan.
     */
    public function test_teks_yang_memuat_url_token_hilang_tokennya(): void
    {
        $this->simpanBanyak([
            'wa_bot_webhook_token' => self::SENTINEL,
            'catatan_integrasi' => 'Titik masuk: '.$this->urlWebhook(),
        ], 'whatsapp');

        $data = $this->getJson('/api/v1/pengaturan')->assertOk()->json('data');

        $this->assertArrayHasKey('catatan_integrasi', $data);
        $this->assertSame('Titik masuk: https://portal.example.test/api/webhook/whatsapp', $data['catatan_integrasi']);
        $this->assertStringNotContainsString(self::SENTINEL, $this->getJson('/api/v1/pengaturan')->assertOk()->getContent());
    }

    /**
     * Signed URL MinIO (kasus A1 di panel): tidak ada versi amannya karena
     * Access Key ID + Signature menempel di path query.
     */
    public function test_url_bertanda_tangan_dibuang_dari_payload_publik(): void
    {
        $this->simpanBanyak([
            'beranda_hero_url' => $this->urlBertandaTangan(),
            'beranda_video_url' => 'https://minio.example.test/b/kormi/x.jpg?X-Amz-Credential=DC46Q6M0QZCVS5XJQ7QK/20261129/us-east-1/s3/aws4_request',
        ]);

        $data = $this->getJson('/api/v1/pengaturan')->assertOk()->json('data');

        $this->assertArrayNotHasKey('beranda_hero_url', $data, 'URL bertanda tangan masih dilayani sebagai konfigurasi publik.');
        $this->assertArrayNotHasKey('beranda_video_url', $data, 'Access Key ID pada X-Amz-Credential tidak dibuang.');

        $konten = $this->getJson('/api/v1/pengaturan')->assertOk()->getContent();
        $this->assertStringNotContainsString('X-Amz', $konten);
        $this->assertStringNotContainsString(self::AKID, $konten);
    }

    /**
     * Regresi kontrak: amplop dan isi non-kredensial tidak berubah.
     */
    public function test_amplop_dan_nilai_biasa_tetap_utuh(): void
    {
        $this->simpanBanyak([
            'nama_situs' => 'Portal Uji 4f',
            'beranda_sambutan' => 'Halo, selamat datang',
            'seo_twitter_handle' => '@portal',
            'pwa_offline_page' => '/offline',
        ]);

        $respon = $this->getJson('/api/v1/pengaturan')->assertOk();

        $this->assertTrue($respon->json('sukses'));
        $this->assertSame('Data profil & konfigurasi situs', $respon->json('pesan'));
        $this->assertIsArray($respon->json('data'));

        $data = $respon->json('data');
        $this->assertSame('Portal Uji 4f', $data['nama_situs']);
        $this->assertSame('Halo, selamat datang', $data['beranda_sambutan']);
        $this->assertSame('@portal', $data['seo_twitter_handle']);
        $this->assertSame('/offline', $data['pwa_offline_page']);

        // Kunci yang selama ini dianggap publik oleh filter nama tetap keluar.
        foreach (['seo_title_situs', 'seo_description_situs', 'nama_situs'] as $kunci) {
            if (array_key_exists($kunci, PengaturanSitus::pluck('nilai_pengaturan', 'kunci_pengaturan')->all())) {
                $this->assertArrayHasKey($kunci, $data, $kunci.' hilang dari kontrak publik.');
            }
        }
    }

    /**
     * Tanpa satu pun baris kredensial terisi, endpoint harus tetap 200 dan
     * tidak mengarang kunci.
     */
    public function test_endpoint_tetap_melayani_saat_tidak_ada_kredensial(): void
    {
        foreach (['wa_bot_webhook_token', 'evolution_api_key', 'openrouter_api_key', 'smtp_password', 'storage_secret'] as $kunci) {
            PengaturanSitus::where('kunci_pengaturan', $kunci)->delete();
        }

        $this->simpanBanyak(['evolution_webhook_url' => 'https://portal.example.test/api/webhook/whatsapp']);

        $data = $this->getJson('/api/v1/pengaturan')->assertOk()->json('data');

        $this->assertSame('https://portal.example.test/api/webhook/whatsapp', $data['evolution_webhook_url']);
    }

    // -------------------------------------------------- unit: aturan per nilai

    /**
     * Bentuk kredensial query yang bervariasi — termasuk huruf kapital dan
     * param non-kredensial yang tidak boleh kena.
     */
    public function test_aturan_unit_per_nilai(): void
    {
        $kredensial = ['wa_bot_webhook_token' => self::SENTINEL];

        // (b) strip query untuk semua penanda parameter kredensial. `signature`
        // sengaja TIDAK ikut daftar ini: `signature=` sudah kena aturan (a)
        // sehingga nilainya dibuang, bukan distrip (lihat tes penanda
        // URL-bertanda-tangan di bawah).
        foreach (['token', 'key', 'api_key', 'apikey', 'secret', 'password', 'access_key'] as $param) {
            $nilai = 'https://api.example.test/v1/webhook?'.$param.'=abcdefgh&utm_source=api';
            $hasil = RedaksiNilaiPengaturan::redaksiNilai($nilai, $kredensial);

            $this->assertNotNull($hasil, $param.' seharusnya cukup distrip, bukan dibuang.');
            $this->assertStringNotContainsString('=', (string) $hasil, $param.' masih membawa query-string.');
            $this->assertSame('https://api.example.test/v1/webhook', $hasil);
        }

        // Query non-kredensial tidak boleh rusak (kontrak nilai biasa).
        $ini = 'https://portal.example.test/berita?kategori=siaran&page=2';
        $this->assertSame($ini, RedaksiNilaiPengaturan::redaksiNilai($ini, $kredensial));

        // (c) kredensial tersimpan yang muncul sebagai literal di nilai lain.
        $this->assertNull(RedaksiNilaiPengaturan::redaksiNilai('hook '.self::SENTINEL, $kredensial));

        // kredensial < 6 karakter bukan pembanding (hindari false positive)
        $ini2 = 'abc';
        $this->assertSame($ini2, RedaksiNilaiPengaturan::redaksiNilai($ini2, ['wa_bot_webhook_token' => 'abc']));

        // UUID/nilai panjang biasa tidak boleh dianggap Access Key.
        $uuid = 'f6c1f2b4-8a3e-4a11-b0d7-9c2a5e7f1b33';
        $this->assertSame($uuid, RedaksiNilaiPengaturan::redaksiNilai($uuid, $kredensial));
        $slugPanjang = '20261129portalberitaterbarusiARAN';
        $this->assertSame($slugPanjang, RedaksiNilaiPengaturan::redaksiNilai($slugPanjang, $kredensial));

        // path aset pendek bukan kredensial: `daftarKredensial()` hanya ambil
        // kunci yang namanya jelas rahasia.
        $semua = ['favicon_path' => 'pengaturan/favicon.png', 'wa_bot_webhook_token' => self::SENTINEL];
        $daftar = RedaksiNilaiPengaturan::daftarKredensial($semua);
        $this->assertArrayHasKey('wa_bot_webhook_token', $daftar);
        $this->assertArrayNotHasKey('favicon_path', $daftar);
        $this->assertSame('pengaturan/favicon.png', RedaksiNilaiPengaturan::redaksiNilai('pengaturan/favicon.png', $daftar));
    }

    /**
     * (a) semua penanda URL bertanda tangan dikenali, termasuk bentuk lama
     * `AWSAccessKeyId` (SigV2) dan varian huruf kecil.
     */
    public function test_penanda_url_bertanda_tangan_dikenali(): void
    {
        foreach ([
            $this->urlBertandaTangan(),
            'https://minio.example.test/b/k.png?AWSAccessKeyId='.self::AKID.'&Signature=abc&Expires=1',
            'https://minio.example.test/b/k.png?X-Amz-Signature=abc',
            'https://minio.example.test/b/k.png?x-amz-credential='.self::AKID,
        ] as $nilai) {
            $this->assertNull(RedaksiNilaiPengaturan::redaksiNilai($nilai), 'URL bertanda tangan lolos: '.substr($nilai, 0, 60));
        }
    }

    /**
     * `redaksi()` harus mempertahankan urutan & kunci lain, hanya mengubah atau
     * membuang kunci yang kena aturan.
     */
    public function test_redaksi_mempertahankan_kunci_lain_dan_urutannya(): void
    {
        $hasil = RedaksiNilaiPengaturan::redaksi([
            'a_publik' => 'nilai biasa',
            'b_webhook' => $this->urlWebhook(),
            'c_signed' => $this->urlBertandaTangan(),
            'd_embed' => 'x '.self::SENTINEL.' y',
            'e_kosong' => '',
            'f_null' => null,
        ], ['wa_bot_webhook_token' => self::SENTINEL]);

        $this->assertSame(['a_publik', 'b_webhook', 'e_kosong', 'f_null'], array_keys($hasil), 'Urutan/kumpulan kunci yang bertahan berubah.');
        $this->assertSame('nilai biasa', $hasil['a_publik']);
        $this->assertSame('https://portal.example.test/api/webhook/whatsapp', $hasil['b_webhook']);
        $this->assertSame('', $hasil['e_kosong']);
        $this->assertNull($hasil['f_null']);
    }
}
