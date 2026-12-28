<?php

namespace Tests\Feature;

use App\Livewire\Backend\Iklan\SlotIklanKelola;
use App\Livewire\Backend\Pengaturan\PengaturanKelola;
use App\Models\Content\IklanSlot;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Support\BlokBeranda;
use App\Support\PetaSlotIklan;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Kartu "Peta Posisi Slot" (/admin/iklan/slot) dan "Skema Zona Beranda"
 * (/admin/pengaturan → tab Blok Beranda), plus penghapusan teks bantu
 * di header halaman slot iklan.
 */
class PetaSlotIklanTest extends TestCase
{
    private function adminSuper(): Pengguna
    {
        $admin = Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->first();

        // Tanpa fallback buta: kalau fixture super-admin absen, uji gerbang admin
        // bisa lolos dengan pengguna berperan lain dan buktinya jadi kosong.
        $this->assertNotNull($admin, 'Fixture pengguna super-admin tidak ada; uji admin tidak valid.');

        return $admin;
    }

    public function test_teks_bantu_ilang_dari_header_tanpa_menghilangkan_tombol(): void
    {
        $this->actingAs($this->adminSuper())
            ->get('/admin/iklan/slot')
            ->assertStatus(200)
            ->assertDontSee('Isi default hanya mengisi kolom', false)
            ->assertDontSee('harus ditempel manual per slot', false)
            ->assertSee('Isi Default Semua Slot')
            ->assertSee('Tambah Slot')
            ->assertSee('Data Iklan');
    }

    public function test_perilaku_isi_default_tetap_sama(): void
    {
        // Penghapusan teks bantu tidak mengubah aksi maupun validasinya.
        IklanSlot::where('kunci', 'beranda.hero')->update(['lebar' => null, 'tinggi' => null]);

        Livewire::actingAs($this->adminSuper())
            ->test(SlotIklanKelola::class)
            ->call('isiDefaultSemua')
            ->assertHasNoErrors();

        $slot = IklanSlot::findByKunci('beranda.hero');
        $preset = IklanSlot::presetPenempatan()['beranda.hero'];

        $this->assertSame($preset['lebar'], $slot->lebar);
        $this->assertSame($preset['tinggi'], $slot->tinggi);
    }

    public function test_kartu_peta_tampil_dengan_kunci_dan_label_jujur(): void
    {
        Livewire::actingAs($this->adminSuper())
            ->test(SlotIklanKelola::class)
            ->assertSee('Peta Posisi Slot')
            ->assertSee('global.header')
            ->assertSee('beranda.hero')
            ->assertSee('berita.detail.in-article')
            ->assertSee('lapor.top')
            // Posisi nyata lapor.top = sesudah form, bukan di atas form.
            ->assertSee('Iklan setelah form')
            ->assertSee('Di bawah form')
            // global.sidebar hanya tampil di detail berita.
            ->assertSee('Khusus detail berita')
            ->assertSee('Kotak iklan')
            ->assertSee('Keterangan');
    }

    public function test_seluruh_kunci_preset_terpetakan_dan_peta_tidak_mengarang_kunci(): void
    {
        $preset = array_keys(IklanSlot::presetPenempatan());
        $terpetakan = array_values(array_unique(PetaSlotIklan::kunciTerpetakan()));

        $this->assertCount(19, $preset);
        $this->assertSame([], array_diff($preset, $terpetakan));
        $this->assertSame([], array_diff($terpetakan, $preset));
    }

    public function test_status_slot_aktual_dibaca_dari_database(): void
    {
        IklanSlot::where('kunci', 'beranda.hero')->update(['status_aktif' => false]);

        $status = PetaSlotIklan::statusSlot();

        $this->assertArrayHasKey('beranda.hero', $status);
        $this->assertFalse($status['beranda.hero']['status']);
        $this->assertSame('beranda', $status['beranda.hero']['kelompok']);
        $this->assertSame('Beranda — Hero Billboard', $status['beranda.hero']['nama']);
    }

    public function test_slot_kustom_masuk_bucket_tidak_terpetakan_tanpa_error(): void
    {
        IklanSlot::create([
            'kunci' => 'kustom.uji-tambahan',
            'nama' => 'Slot Uji Kustom',
            'kelompok' => 'beranda',
            'format' => 'responsive',
            'urutan' => 99,
            'status_aktif' => true,
        ]);

        $this->actingAs($this->adminSuper())
            ->get('/admin/iklan/slot')
            ->assertStatus(200)
            ->assertSee('Tidak terpetakan / Slot kustom (1)')
            ->assertSee('kustom.uji-tambahan')
            ->assertSee('Slot Uji Kustom');
    }

    public function test_master_iklan_off_ditandai_di_peta(): void
    {
        PengaturanSitus::simpan('iklan_master_aktif', '0', 'iklan');

        Livewire::actingAs($this->adminSuper())
            ->test(SlotIklanKelola::class)
            ->assertSee('Master off')
            ->assertSee('Master iklan off');
    }

    public function test_tab_beranda_memasang_skema_dengan_sorotan_blok_video(): void
    {
        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->call('setTab', 'beranda')
            ->assertSee('Skema Zona Beranda')
            ->assertSee('Sorotan tab ini')
            // Label zona milik kartu peta (App\Support\PetaSlotIklan::halaman('beranda')),
            // bukan label kartu toggle "Blok Sorotan Istimewa (ISTIMEWA+)" di tab yang sama.
            ->assertSee('Blok Sorotan ISTIMEWA+')
            ->assertSee('Blok Jabar Shorts')
            ->assertSee('Blok tampil')
            ->assertDontSee('Blok disembunyikan')
            ->assertSee('beranda.hero')
            ->assertSee('beranda.in-feed');
    }

    public function test_status_blok_di_skema_ikut_nilai_pengaturan(): void
    {
        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->call('setTab', 'beranda')
            ->set('beranda_blok_spotlight_aktif', false)
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('Blok disembunyikan');

        $this->assertSame('0', PengaturanSitus::ambil(BlokBeranda::SPOTLIGHT));

        // Render baru dari nilai tersimpan: spotlight off, shorts tetap on.
        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->call('setTab', 'beranda')
            ->assertSee('Blok disembunyikan')
            ->assertSee('Blok tampil');
    }

    public function test_skema_tidak_mengubah_tab_lain(): void
    {
        Livewire::actingAs($this->adminSuper())
            ->test(PengaturanKelola::class)
            ->call('setTab', 'umum')
            ->assertDontSee('Skema Zona Beranda')
            ->assertDontSee('Peta Posisi Slot');
    }
}
