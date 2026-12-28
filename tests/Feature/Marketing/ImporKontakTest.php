<?php

namespace Tests\Feature\Marketing;

use App\Livewire\Backend\Marketing\MarketingKontak;
use App\Models\Marketing\Kontak;
use App\Models\Marketing\StatusSistem;
use App\Services\Marketing\ContactImportService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Testing\File;
use Livewire\Livewire;

/**
 * PRD §5.2 — impor kontak tujuh langkah: baris galat tidak menggagalkan seluruh
 * berkas, token pratinjau tahan restart (DB, bukan disk lokal), submit ganda
 * tidak menghasilkan duplikat, dan penghentian tidak dapat dipulihkan lewat impor.
 */
class ImporKontakTest extends MarketingTestCase
{
    private function panel(): \Livewire\Features\SupportTesting\Testable
    {
        $this->siapkan();
        $this->actingAs($this->editor());

        return Livewire::test(MarketingKontak::class);
    }

    private function jalankan(string $csv, string $mode = 'tambah'): \Livewire\Features\SupportTesting\Testable
    {
        $t = $this->panel();
        $t->set('file', File::createWithContent('kontak.csv', $csv))->call('unggah');
        $t->set('sumberImpor', 'Impor Uji')->set('mode', $mode)->call('pratinjau');

        return $t;
    }

    public function test_baris_valid_tersimpan_dan_baris_galat_dilaporkan_terpisah(): void
    {
        $csv = implode("\n", [
            'nama,jabatan,instansi,nomor_whatsapp,sapaan,wilayah,tag,sumber,catatan',
            'Rina Kartika,Kabag,Dinas A,0812-3456-1001,Ibu,Kabupaten A,uji,,baik',
            ',Kabid,Dinas B,081234561002,,,,,',
            'Budi,Kasubag,Dinas C,0812,,,,,',
            'Rina Kartika,Kabag,Dinas A,0812-3456-1001,,,,,',
        ])."\n";

        $t = $this->jalankan($csv);
        $preview = app(ContactImportService::class)->get($t->get('previewToken'));
        $this->assertCount(1, $preview['valid'], 'Hanya satu baris yang layak disimpan.');
        $this->assertSame(1, $preview['duplicates']);
        $this->assertCount(3, $preview['errors']);

        $t->call('impor');

        $this->assertSame(1, Kontak::count());
        $this->assertDatabaseHas('portal_marketing_kontak', ['nomor_whatsapp' => '6281234561001', 'status' => 'aktif']);

        $hasil = app(ContactImportService::class)->get($t->get('resultToken'));
        $this->assertSame(1, $hasil['saved']);
        $alasan = implode(' | ', array_column($hasil['errors'], 'alasan'));
        $this->assertStringContainsString('Nama wajib diisi.', $alasan);
        $this->assertStringContainsString('Nomor WhatsApp harus 8–15 digit.', $alasan);
        $this->assertStringContainsString('Duplikat nomor dalam berkas.', $alasan);
    }

    public function test_sel_formula_ditolak_karena_eksekusi_rumus_tidak_pernah_dijalankan(): void
    {
        $csv = implode("\n", [
            'nama,jabatan,instansi,nomor_whatsapp',
            '=HYPERLINK("https://evil.test"),Kabag,Dinas A,081234561003',
        ])."\n";

        $t = $this->jalankan($csv);
        $preview = app(ContactImportService::class)->get($t->get('previewToken'));
        $this->assertSame([], $preview['valid']);
        $this->assertStringContainsString('formula', $preview['errors'][0]['alasan']);
        $t->call('impor');
        $this->assertSame(0, Kontak::count());
    }

    public function test_token_pratinjau_disimpan_di_database_bukan_berkas_disk_lokal(): void
    {
        $sebelum = count(Storage::disk('local')->allFiles());
        $csv = "nama,jabatan,instansi,nomor_whatsapp\nSari,Kabag,Dinas B,081234561004\n";

        $t = $this->jalankan($csv);
        $token = $t->get('previewToken');

        $this->assertIsString($token);
        $this->assertDatabaseHas('portal_marketing_status', ['kunci' => 'impor:'.$this->editor()->id.':'.$token]);
        $this->assertCount($sebelum, Storage::disk('local')->allFiles(), 'Impor tidak boleh menulis berkas lokal.');

        // Simulasi restart proses PHP-FPM (cache hilang): token dan baris pratinjau
        // tetap hidup karena keduanya berada di portal_marketing_status (D1/D4).
        Cache::flush();
        $this->assertCount(1, app(ContactImportService::class)->get($token)['valid'],
            'Pratinjau harus bertahan tanpa cache.');
        $t->call('impor');
        $this->assertSame(1, Kontak::count(), 'Konfirmasi impor tetap selesai sesudah cache dibersihkan.');
    }

    public function test_kirim_umum_kedua_kali_tidak_menambah_kontak(): void
    {
        $csv = "nama,jabatan,instansi,nomor_whatsapp\nAndi,Kabag,Dinas C,081234561005\n";
        $t = $this->jalankan($csv);
        $token = $t->get('previewToken');

        $t->call('impor');
        $this->assertSame(1, Kontak::count());
        $this->assertNull($t->get('previewToken'), 'Token pratinjau harus habis setelah disimpan.');
        $this->assertTrue(Cache::has('marketing:imported:'.$token), 'Penanda impor tersimpan harus dipasang.');

        // Percobaan kirim ulang (mis. tombol lama masih diklik) tidak menambah baris.
        $t->call('impor');
        $this->assertSame(1, Kontak::count());
    }

    public function test_kontak_jangan_hubungi_tetap_terkunci_meski_diimpor_ulang(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $kontak = $this->kontak(['nomor_whatsapp' => '6281234561006', 'status' => 'jangan_hubungi', 'alasan_penghentian' => 'BALAS STOP']);

        $csv = "nama,jabatan,instansi,nomor_whatsapp\n".$kontak->nama.",Kabag,Dinas D,0812-3456-1006\n";
        $t = $this->jalankan($csv, 'perbarui');
        $t->call('impor');

        $kontak->refresh();
        $this->assertSame('jangan_hubungi', $kontak->status, 'Impor tidak boleh memulihkan kontak yang berhenti.');
        $this->assertSame('BALAS STOP', $kontak->alasan_penghentian);
        $this->assertSame(1, Kontak::count());
    }

    public function test_penghentian_tetap_terkunci_saat_disunting_dan_dapat_dicabut_admin(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $kontak = $this->kontak();
        $kampanye = $this->kampanye([$kontak->id]);
        $this->aktifkan($kampanye);
        $penerima = $this->penerimaAktif($kontak);
        app(\App\Services\WhatsappMarketingService::class)->stop($kontak, 'STOP');
        $dihentikan = $kontak->fresh()->dihentikan_pada;
        $this->assertSame('selesai', $penerima->fresh()->status);

        // Upaya normalisasi lewat formulir/edit tidak boleh memulihkan kontak.
        app(\App\Services\Marketing\ContactService::class)->save([
            'nama' => $kontak->nama, 'jabatan' => $kontak->jabatan, 'instansi' => $kontak->instansi,
            'nomor_whatsapp' => $kontak->nomor_whatsapp, 'sapaan' => 'Ibu', 'wilayah' => $kontak->wilayah,
            'tag' => ['uji'], 'sumber' => 'Kartu Nama', 'catatan' => 'Ditimpa formulir',
            'status' => 'aktif', 'kelayakan' => 'layak',
        ], $kontak->id);

        $kontak->refresh();
        $this->assertSame('jangan_hubungi', $kontak->status, 'Status penghentian lebih tinggi dari isian formulir.');
        $this->assertSame('STOP', $kontak->alasan_penghentian, 'Alasan STOP asli tidak boleh timpa.');
        $this->assertEquals($dihentikan->toIso8601String(), $kontak->dihentikan_pada->toIso8601String(), 'Waktu STOP asli dipertahankan.');

        // Pencabutan hanya lewat aksi eksplisit beralasan (D6).
        $this->expectsValidation('wajib diisi untuk jejak audit', fn () => app(\App\Services\WhatsappMarketingService::class)->cabutBlokir($kontak->id, '  '));
        $this->assertSame('jangan_hubungi', $kontak->fresh()->status);

        app(\App\Services\WhatsappMarketingService::class)->cabutBlokir($kontak->id, 'Yang bersangkutan meminta dihubungi lagi.');
        $kontak->refresh();
        $penerima->refresh();
        $this->assertSame('aktif', $kontak->status);
        $this->assertNull($kontak->alasan_penghentian);
        $this->assertNull($kontak->dihentikan_pada);
        $this->assertSame('aktif', $penerima->status, 'Pendekatan lama dibuka lagi agar riwayat tetap satu baris.');
        $this->assertSame('merespons', $penerima->tahap);
        $this->assertFalse((bool) $penerima->ai_aktif, 'Pencabutan blokir tidak mengaktifkan balasan otomatis.');
        $this->assertFalse((bool) $penerima->followup_aktif);
        $this->assertTrue((bool) $penerima->perlu_admin, 'Kontak hasil cabut blokir masuk antrean admin.');
        $this->assertSame(1, \App\Models\Marketing\Aktivitas::where('kontak_id', $kontak->id)->where('jenis', 'jangan_hubungi_dicabut')->count());
        $this->assertSame('Yang bersangkutan meminta dihubungi lagi.',
            \App\Models\Marketing\Aktivitas::where('kontak_id', $kontak->id)->where('jenis', 'jangan_hubungi_dicabut')->value('data')['alasan']);

        // Kontak aktif biasa tidak punya sesuatu yang bisa dicabut.
        $this->expectsValidation('tidak sedang dihentikan', fn () => app(\App\Services\WhatsappMarketingService::class)->cabutBlokir($this->kontak()->id, 'Salah sasaran'));
    }

    public function test_pratinjau_menolak_pemetaan_kolom_wajib_yang_kosong(): void
    {
        $t = $this->panel();
        $t->set('file', File::createWithContent('kontak.csv', "kolom1\nx\n"))->call('unggah');
        $t->set('mapping', ['nama' => '', 'jabatan' => '0', 'instansi' => '0', 'nomor_whatsapp' => '0']);

        // Validasi Livewire tidak melempar exception: hasilnya ada di bag error.
        $t->call('pratinjau')->assertHasErrors('marketing');
        $this->assertStringContainsString('Petakan kolom', implode(' ', $t->errors()->get('marketing')));
        $this->assertNull($t->get('previewToken'));
    }
}
