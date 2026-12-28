<?php

namespace Tests\Feature;

use App\Livewire\Frontend\Media\BeritaDetail;
use App\Models\Content\Berita;
use App\Models\Content\BeritaGaleri;
use App\Models\Content\KategoriBerita;
use App\Models\Core\Pengguna;
use App\Models\Core\Peran;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class EditorModeGaleriTest extends TestCase
{
    private Pengguna $superAdmin;

    private Pengguna $editor;

    private Berita $artikel;

    protected function setUp(): void
    {
        parent::setUp();

        // Hindari panggilan jaringan ke MinIO saat accessor gambar galeri dipakai.
        config(['filesystems.default' => 'local']);

        $peranSuperAdmin = Peran::query()->where('slug', 'super-admin')->firstOrFail();
        $peranEditor = Peran::query()->where('slug', 'editor-berita')->firstOrFail();

        $this->superAdmin = Pengguna::create([
            'peran_id' => $peranSuperAdmin->id,
            'nama_lengkap' => 'Super Admin Editor Mode',
            'email' => 'editor-mode-super-'.Str::random(8).'@example.test',
            'kata_sandi' => bcrypt('password'),
            'status_aktif' => true,
        ]);

        $this->editor = Pengguna::create([
            'peran_id' => $peranEditor->id,
            'nama_lengkap' => 'Editor Konten Mode',
            'email' => 'editor-mode-konten-'.Str::random(8).'@example.test',
            'kata_sandi' => bcrypt('password'),
            'status_aktif' => true,
        ]);

        $kategori = KategoriBerita::create([
            'nama_kategori' => 'Kategori Editor Mode',
            'slug' => 'kategori-editor-mode-'.Str::random(8),
        ]);

        $this->artikel = Berita::create([
            'kategori_id' => $kategori->id,
            'penulis_id' => $this->editor->id,
            'judul' => 'Artikel Uji Mode Editor Galeri',
            'slug' => 'artikel-uji-mode-editor-'.Str::random(8),
            'ringkasan' => 'Ringkasan artikel uji mode editor galeri.',
            'isi_konten' => '<p>Paragraf pertama artikel uji.</p><p>Paragraf kedua artikel uji.</p>',
            'gambar_utama' => 'https://cdn.example.test/uji-mode-utama.jpg',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now(),
            'jumlah_dilihat' => 0,
            'mode_galeri' => 'slide',
        ]);

        foreach (range(1, 3) as $urutan) {
            BeritaGaleri::create([
                'berita_id' => $this->artikel->id,
                'path' => 'https://cdn.example.test/uji-mode-galeri-' . $urutan . '.jpg',
                'keterangan' => 'Foto uji ' . $urutan,
                'urutan' => $urutan - 1,
            ]);
        }
    }

    public function test_super_admin_melihat_switch_dan_panel_mode_editor(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('berita.detail', $this->artikel->slug));

        $response->assertOk();
        $response->assertSee('data-editor-switch', false);
        $response->assertSee('data-editor-mode-panel', false);
        $response->assertSee('data-editor-mode-option="slide"', false);
        $response->assertSee('data-editor-mode-option="pagination"', false);
        $response->assertSee('data-editor-mode-option="satu_halaman"', false);
        $response->assertSee('Mode Tampilan Galeri');
        $response->assertSee('ubahModeGaleri', false);

        // Switch hanya dirender di halaman detail artikel, bukan halaman daftar berita.
        $daftar = $this->actingAs($this->superAdmin)->get(route('berita'));
        $daftar->assertOk();
        $daftar->assertDontSee('data-editor-switch', false);
    }

    public function test_editor_dan_tamu_tidak_melihat_switch_maupun_panel(): void
    {
        // Editor Konten: tidak boleh melihat switch/toolbar.
        $responseEditor = $this->actingAs($this->editor)
            ->get(route('berita.detail', $this->artikel->slug));

        $responseEditor->assertOk();
        $responseEditor->assertDontSee('data-editor-switch', false);
        $responseEditor->assertDontSee('data-editor-mode-panel', false);
        $responseEditor->assertDontSee('data-editor-mode-option', false);
        $responseEditor->assertDontSee('ubahModeGaleri', false);

        // Tamu (belum login): sama sekali tidak melihat switch/panel.
        auth()->logout();

        $responseTamu = $this->get(route('berita.detail', $this->artikel->slug));

        $responseTamu->assertOk();
        $responseTamu->assertDontSee('data-editor-switch', false);
        $responseTamu->assertDontSee('data-editor-mode-panel', false);
        $responseTamu->assertDontSee('data-editor-mode-option', false);
        $responseTamu->assertDontSee('ubahModeGaleri', false);
    }

    public function test_editor_tidak_bisa_mengubah_mode_galeri(): void
    {
        $this->actingAs($this->editor);

        Livewire::test(BeritaDetail::class, ['slug' => $this->artikel->slug])
            ->call('ubahModeGaleri', 'pagination')
            ->assertForbidden();

        $this->assertSame('slide', $this->artikel->fresh()->mode_galeri);
    }

    public function test_super_admin_bisa_mengubah_mode_galeri(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(BeritaDetail::class, ['slug' => $this->artikel->slug])
            ->call('ubahModeGaleri', 'pagination')
            ->assertOk()
            ->assertSee('Mode galeri diperbarui ke Pagination.');

        $this->assertSame('pagination', $this->artikel->fresh()->mode_galeri);
        $this->assertSame(3, $this->artikel->galeri()->count(), 'Jumlah foto galeri tidak boleh berubah.');
    }

    public function test_mode_galeri_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(BeritaDetail::class, ['slug' => $this->artikel->slug])
            ->call('ubahModeGaleri', 'bebas')
            ->assertStatus(422);

        $this->assertSame('slide', $this->artikel->fresh()->mode_galeri);
    }
}