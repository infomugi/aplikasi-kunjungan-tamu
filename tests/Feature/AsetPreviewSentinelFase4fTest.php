<?php

namespace Tests\Feature;

use App\Livewire\Backend\Pengaturan\PengaturanKelola;
use App\Livewire\Backend\Pengaturan\ProfilSaya;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\StorageService;
use App\Support\SeoSitus;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fase 4f A1 — kontrak prop `:url-tersimpan` pada `components/form/image-upload`.
 *
 * Komponen itu dipakai 13 call site di 6 berkas blade: 6 slot panel pengaturan
 * (mengirim URL stream dari `SeoSitus::*Url()`) dan 7 call site asing di 5 berkas
 * (profil-saya, berita-form 2x, galeri-kelola 2x, pengguna-kelola, iklan-kelola)
 * yang TIDAK mengirim prop. Default sentinel `false` wajib membuat call site asing
 * berperilaku persis seperti sebelumnya — yaitu tetap meminta URL dari
 * `StorageService`. Kalau sentinel diubah menjadi `null` (default "alami"),
 * seluruh pratinjau call site asing hilang: regresi UX yang tidak diminta.
 *
 * `StorageService` diganti spy agar (a) tes tidak butuh MinIO sungguhan dan
 * (b) jalur mana yang dipakai terbukti dari penanda string, tanpa kredensial asli
 * masuk ke assertion.
 */
class AsetPreviewSentinelFase4fTest extends TestCase
{
    /** URL "bertanda tangan" palsu: penanda bahwa jalur StorageService dipakai. */
    public const PENANDA = 'https://minio.example.test/portal/profil/uji.jpg?X-Amz-Credential=UJI&X-Amz-Signature=deadbeef';

    private function pasangPenyedia(): StorageService
    {
        $penanda = self::PENANDA;

        $spy = new class($penanda) extends StorageService
        {
            public int $panggil = 0;

            public function __construct(private string $penanda)
            {
                parent::__construct('minio');
            }

            public function getUrl(?string $path): ?string
            {
                $this->panggil++;

                return $path ? $this->penanda : null;
            }

            public function getTemporaryUrl(?string $path, int $menitExpiry = 60): ?string
            {
                $this->panggil++;

                return $path ? $this->penanda : null;
            }
        };

        app()->instance(StorageService::class, $spy);

        return $spy;
    }

    private function superAdmin(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    /**
     * Call site asing (tanpa prop): jalur lama utuh — URL pratinjau dari
     * `StorageService`, bukan rute stream.
     */
    public function test_call_site_tanpa_prop_tetap_memakai_url_storage_service(): void
    {
        $spy = $this->pasangPenyedia();

        $respon = Livewire::actingAs($this->superAdmin())
            ->test(ProfilSaya::class)
            ->set('foto_profil', 'profil/uji.jpg');

        $html = $respon->effects['html'] ?? $respon->html();

        // `{{ $tmpUrl }}` meng-escape `&` menjadi `&amp;` — assertion memakai
        // bentuk ter-escape yang sama supaya tidak gagal karena encoding Blade.
        $this->assertStringContainsString(e(self::PENANDA), $html, 'Pratinjau call site asing tidak lagi memakai StorageService — sentinel merusak perilaku lama.');
        $this->assertGreaterThan(0, $spy->panggil, 'StorageService tidak dipanggil untuk call site tanpa prop.');
        $this->assertStringNotContainsString('/gambar/berita', $html);
    }

    /**
     * Call site asing dengan path kosong: tetap empty-state dan `StorageService`
     * tidak dipanggil — cabang `! $upload && $savedPath` tidak berubah.
     */
    public function test_call_site_tanpa_path_tetap_empty_state(): void
    {
        $spy = $this->pasangPenyedia();

        $html = Livewire::actingAs($this->superAdmin())->test(ProfilSaya::class)->html();

        $this->assertSame(0, $spy->panggil, 'StorageService dipanggil padahal tidak ada path tersimpan.');
        $this->assertStringNotContainsString('X-Amz', $html);
        $this->assertStringContainsString('Unggah Foto Profil', $html, 'Empty-state dropzone tidak dirender.');
        $this->assertStringNotContainsString('src="'.e(self::PENANDA), $html);
    }

    /**
     * Panel pengaturan: slot gambar memakai URL stream non-expiring, sehingga
     * kredensial storage tidak pernah masuk HTML (FR-FV-2, P0-2 item 3).
     */
    public function test_panel_memakai_url_stream_dan_tanpa_kredensial(): void
    {
        $spy = $this->pasangPenyedia();

        PengaturanSitus::simpan(SeoSitus::KUNCI_LOGO, 'pengaturan/logo.png', SeoSitus::KELOMPOK_BRANDING);
        SeoSitus::lupaCache();

        $this->assertStringEndsWith('/logo?v='.SeoSitus::versiIkon(), SeoSitus::logoUrl());

        $respon = Livewire::actingAs($this->superAdmin())->test(PengaturanKelola::class);
        $html = $respon->effects['html'] ?? $respon->html();

        $this->assertStringContainsString(SeoSitus::logoUrl(), $html, 'Pratinjau logo panel bukan URL stream.');
        // Spy sengaja mengembalikan URL bertanda tangan untuk SEMUA path: bila
        // salah satu slot panel masih bertanya ke StorageService, `X-Amz` ikut
        // muncul di HTML. Jadi satu assertion ini menutup keenam slot sekaligus.
        $this->assertStringNotContainsString('X-Amz', $html);
        $this->assertStringNotContainsString('Signature=', $html);
    }

    /**
     * `urlTersimpan` null karena aset belum diunggah => empty-state, bukan
     * `<img src="">`. Cabang ini dipakai slot ikon PWA dan og-image/publisher logo.
     */
    public function test_url_tersimpan_null_jatuh_ke_empty_state(): void
    {
        PengaturanSitus::simpan(SeoSitus::KUNCI_LOGO, '', SeoSitus::KELOMPOK_BRANDING);
        SeoSitus::lupaCache();

        $this->assertNull(SeoSitus::logoUrl());

        $html = Livewire::actingAs($this->superAdmin())->test(PengaturanKelola::class)->html();

        $this->assertStringNotContainsString('src=""', $html);
        $this->assertStringNotContainsString('X-Amz', $html);
    }
}
