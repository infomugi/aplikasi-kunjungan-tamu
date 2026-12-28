<?php

namespace Tests\Feature;

use App\Livewire\Backend\Berita\BeritaKelola;
use App\Livewire\Backend\Galeri\GaleriKelola;
use App\Livewire\Backend\Unduhan\UnduhanKelola;
use App\Livewire\Backend\Pengaturan\PengaturanKelola;
use App\Models\Content\Berita;
use App\Models\Content\GaleriAlbum;
use App\Models\Content\GaleriFoto;
use App\Models\Content\Unduhan;
use App\Models\Content\KategoriBerita;
use App\Models\Content\KategoriUnduhan;
use App\Models\Core\Pengguna;
use App\Models\Core\PengaturanSitus;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCmsCrudTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        $admin = Pengguna::where('email', 'admin@starterkit.test')->first() ?? Pengguna::first();
        if ($admin) {
            $this->actingAs($admin);
        }
    }

    public function test_berita_crud(): void
    {
        $kategori = KategoriBerita::first();

        Livewire::test(BeritaKelola::class)
            ->call('bukaModalTambah')
            ->set('judul', 'Berita Uji Coba Starterkit 2026')
            ->set('kategori_id', $kategori->id)
            ->set('ringkasan', 'Ringkasan berita uji coba')
            ->set('isi_konten', 'Konten detail uji coba berita starterkit')
            ->set('gambar_utama', 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800')
            ->set('status_publikasi', 'published')
            ->call('simpan')
            ->assertHasNoErrors();

        $berita = Berita::where('judul', 'Berita Uji Coba Starterkit 2026')->first();
        $this->assertNotNull($berita);

        Livewire::test(BeritaKelola::class)
            ->set('beritaId', $berita->id)
            ->set('judul', 'Berita Uji Coba Starterkit 2026 Updated')
            ->set('slug', 'berita-uji-coba-starterkit-2026-updated')
            ->set('kategori_id', $kategori->id)
            ->set('ringkasan', 'Ringkasan berita uji coba')
            ->set('isi_konten', 'Konten detail uji coba berita starterkit')
            ->set('gambar_utama', 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800')
            ->set('status_publikasi', 'published')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertEquals('Berita Uji Coba Starterkit 2026 Updated', $berita->fresh()->judul);

        Livewire::test(BeritaKelola::class)
            ->call('hapus', $berita->id);

        $this->assertNull(Berita::find($berita->id));
    }

    public function test_berita_advanced_features(): void
    {
        $kategori = KategoriBerita::first();

        $b1 = Berita::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'kategori_id' => $kategori->id,
            'penulis_id' => Pengguna::first()->id,
            'judul' => 'Berita Fitur Lanjutan 1',
            'slug' => 'berita-fitur-lanjutan-1',
            'ringkasan' => 'Ringkasan pengujian fitur lanjutan',
            'isi_konten' => 'Konten lengkap pengujian fitur lanjutan',
            'gambar_utama' => 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800',
            'status_publikasi' => 'draft',
            'status_unggulan' => false,
            'jumlah_dilihat' => 0,
        ]);

        $b2 = Berita::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'kategori_id' => $kategori->id,
            'penulis_id' => Pengguna::first()->id,
            'judul' => 'Berita Fitur Lanjutan 2',
            'slug' => 'berita-fitur-lanjutan-2',
            'ringkasan' => 'Ringkasan pengujian fitur lanjutan 2',
            'isi_konten' => 'Konten lengkap pengujian fitur lanjutan 2',
            'gambar_utama' => 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800',
            'status_publikasi' => 'draft',
            'status_unggulan' => false,
            'jumlah_dilihat' => 0,
        ]);

        Livewire::test(BeritaKelola::class)
            ->call('toggleUnggulan', $b1->id);
        $this->assertTrue((bool) $b1->fresh()->status_unggulan);

        Livewire::test(BeritaKelola::class)
            ->call('duplikatBerita', $b1->id);

        $duplikat = Berita::where('judul', 'like', '%Salinan%')->first();
        $this->assertNotNull($duplikat);
        $this->assertEquals('draft', $duplikat->status_publikasi);

        Livewire::test(BeritaKelola::class)
            ->set('selectedBerita', [$b1->id, $b2->id])
            ->call('bulkPublish');

        $this->assertEquals('published', $b1->fresh()->status_publikasi);
        $this->assertEquals('published', $b2->fresh()->status_publikasi);

        Livewire::test(BeritaKelola::class)
            ->set('selectedBerita', [$b1->id, $b2->id, $duplikat->id])
            ->call('bulkDelete');

        $this->assertNull(Berita::find($b1->id));
        $this->assertNull(Berita::find($b2->id));
        $this->assertNull(Berita::find($duplikat->id));
    }

    public function test_galeri_crud(): void
    {
        $album = GaleriAlbum::first();

        Livewire::test(GaleriKelola::class)
            ->call('bukaModalTambahFoto')
            ->set('album_id', $album->id)
            ->set('judul_foto', 'Foto Uji Coba Galeri')
            ->set('gambar_url', 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800')
            ->set('tipe_grid', 'normal')
            ->set('urutan_foto', 1)
            ->call('simpanFoto')
            ->assertHasNoErrors();

        $foto = GaleriFoto::where('judul_foto', 'Foto Uji Coba Galeri')->first();
        $this->assertNotNull($foto);

        Livewire::test(GaleriKelola::class)
            ->call('bukaModalEditFoto', $foto->id)
            ->set('judul_foto', 'Foto Uji Coba Galeri Updated')
            ->call('simpanFoto')
            ->assertHasNoErrors();

        $this->assertEquals('Foto Uji Coba Galeri Updated', $foto->fresh()->judul_foto);

        Livewire::test(GaleriKelola::class)
            ->call('hapusFoto', $foto->id);

        $this->assertNull(GaleriFoto::find($foto->id));
    }

    public function test_unduhan_crud(): void
    {
        $kategori = KategoriUnduhan::first();

        Livewire::test(UnduhanKelola::class)
            ->call('bukaModalTambah')
            ->set('judul_dokumen', 'Dokumen Uji Coba Unduhan 2026')
            ->set('kategori_id', $kategori->id)
            ->set('ekstensi_berkas', 'PDF')
            ->set('ukuran_berkas', '1.2 MB')
            ->set('status_publik', true)
            ->call('simpan')
            ->assertHasNoErrors();

        $unduhan = Unduhan::where('judul_dokumen', 'Dokumen Uji Coba Unduhan 2026')->first();
        $this->assertNotNull($unduhan);

        Livewire::test(UnduhanKelola::class)
            ->call('bukaModalEdit', $unduhan->id)
            ->set('judul_dokumen', 'Dokumen Uji Coba Unduhan 2026 Updated')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertEquals('Dokumen Uji Coba Unduhan 2026 Updated', $unduhan->fresh()->judul_dokumen);

        Livewire::test(UnduhanKelola::class)
            ->call('hapus', $unduhan->id);

        $this->assertNull(Unduhan::find($unduhan->id));
    }

    public function test_pengaturan_situs_save(): void
    {
        Livewire::test(PengaturanKelola::class)
            ->set('nama_situs', 'Standard Starterkit Website')
            ->set('tagline_situs', 'Modern and Scalable')
            ->set('email_kontak', 'admin@starterkit.test')
            ->set('nomor_telepon', '021-12345678')
            ->set('nomor_whatsapp', '081234567890')
            ->set('instagram', 'https://instagram.com/starterkit')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertEquals('Standard Starterkit Website', PengaturanSitus::ambil('nama_situs'));
        $this->assertEquals('admin@starterkit.test', PengaturanSitus::ambil('email_kontak'));
        $this->assertEquals('https://instagram.com/starterkit', PengaturanSitus::ambil('instagram'));
    }

    public function test_profil_saya_update_profile_and_password(): void
    {
        $admin = Pengguna::first();
        $this->actingAs($admin);

        // 1. Update Profile Info
        \Livewire\Livewire::test(\App\Livewire\Backend\Pengaturan\ProfilSaya::class)
            ->set('nama_lengkap', 'Super Admin Updated')
            ->set('nomor_telepon', '08987654321')
            ->call('simpanProfil')
            ->assertHasNoErrors()
            ->assertSee('Informasi profil dan foto berhasil diperbarui');

        $this->assertEquals('Super Admin Updated', $admin->fresh()->nama_lengkap);
        $this->assertEquals('08987654321', $admin->fresh()->nomor_telepon);

        // 2. Update Password with wrong current password should fail
        \Livewire\Livewire::test(\App\Livewire\Backend\Pengaturan\ProfilSaya::class)
            ->set('tabAktif', 'password')
            ->set('kata_sandi_lama', 'wrongpassword')
            ->set('kata_sandi_baru', 'newpassword123')
            ->set('konfirmasi_kata_sandi', 'newpassword123')
            ->call('perbaruiPassword')
            ->assertHasErrors(['kata_sandi_lama']);

        // 3. Update Password with correct current password should succeed
        \Livewire\Livewire::test(\App\Livewire\Backend\Pengaturan\ProfilSaya::class)
            ->set('tabAktif', 'password')
            ->set('kata_sandi_lama', 'password')
            ->set('kata_sandi_baru', 'newpassword123')
            ->set('konfirmasi_kata_sandi', 'newpassword123')
            ->call('perbaruiPassword')
            ->assertHasNoErrors()
            ->assertSee('Kata sandi akun Anda berhasil diperbarui');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newpassword123', $admin->fresh()->kata_sandi));
    }
}
