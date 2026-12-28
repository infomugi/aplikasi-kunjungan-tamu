<?php

namespace Tests\Feature\Marketing;

use App\Livewire\Backend\Laporan\LaporanBotWhatsapp;
use App\Livewire\Backend\Marketing\MarketingPanel;
use App\Models\Content\WhatsappBot;
use App\Models\Content\WhatsappChat;
use Livewire\Livewire;

/**
 * PRD §5.1 — tautan mendalam panel marketing. Parameter `sub`, `bagian`, dan
 * `kampanye` hanya menerima nilai yang terdaftar; tautan lama
 * `?tab=bot&chat={uuid}` harus tetap membuka percakapan seperti sebelumnya.
 *
 * Semua tes memakai HTTP sungguhan karena `Livewire::test()` menukar instance
 * request sehingga properti #[Url] tidak ikut terhidrasi.
 */
class TautanMendalamTest extends MarketingTestCase
{
    private const MARKETING = [
        'ringkasan' => 'Percakapan marketing yang menunggu keputusan redaksi',
        'kontak' => 'Impor kontak',
        'paket' => 'Paket publikasi',
        'kampanye' => 'Kampanye baru',
    ];

    /** @return array{0:string,1:string} [markup mentah, snapshot JSON] */
    private function halaman(string $query): array
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $mentah = $this->get('/admin/laporan?tab=bot'.$query)->assertOk()->getContent();

        // Livewire menyimpan snapshot di atribut HTML, jadi kutipnya ter-escape.
        return [$mentah, html_entity_decode($mentah, ENT_QUOTES | ENT_SUBSTITUTE)];
    }

    public function test_tautan_marketing_membuka_bagian_yang_diminta(): void
    {
        foreach (self::MARKETING as $bagian => $penanda) {
            [$isi, $json] = $this->halaman('&sub=marketing&bagian='.$bagian);
            $this->assertStringContainsString($penanda, $isi, 'Bagian '.$bagian.' tidak dirender dari URL.');
            $this->assertStringContainsString('"bagian":"'.$bagian.'"', $json, 'Snapshot harus memakai bagian dari URL.');
            $this->assertStringContainsString('"subTab":"marketing"', $json);
        }
    }

    public function test_nilai_di_luar_daftar_kembali_ke_bawaan(): void
    {
        [$isi, $json] = $this->halaman('&sub=marketing&bagian=rahasia');
        $this->assertStringContainsString(self::MARKETING['ringkasan'], $isi, 'Bagian asing harus jatuh ke Ringkasan.');
        foreach (self::MARKETING as $bagian => $penanda) {
            if ($bagian === 'ringkasan') continue;
            $this->assertStringNotContainsString($penanda, $isi, 'Bagian '.$bagian.' tidak boleh ikut terender.');
        }

        // Sub-tab asing: halaman tetap tab percakapan, panel marketing tidak muncul.
        [$asing, $jsonAsing] = $this->halaman('&sub=rahasia');
        $this->assertStringNotContainsString(self::MARKETING['ringkasan'], $asing, 'Panel marketing tidak boleh dirender untuk sub tak dikenal.');
        $this->assertStringContainsString('"subTab":"percakapan"', $jsonAsing);

        // `kampanye` bukan uuid diabaikan: kembali ke daftar, tanpa error.
        [$daftar, $jsonDaftar] = $this->halaman('&sub=marketing&bagian=kampanye&kampanye=bukan-uuid');
        $this->assertStringContainsString('"kampanyeId":null', $jsonDaftar, 'Id kampanye tak sah harus diabaikan.');
        $this->assertStringContainsString('Kampanye baru', $daftar);
    }

    public function test_tautan_kampanye_langsung_membuka_detail_yang_benar(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $kampanye = $this->kampanye();
        $lain = $this->kampanye([], ['nama' => 'Kampanye Lain Yang Tidak Dituju']);

        [$isi, $json] = $this->halaman('&sub=marketing&bagian=kampanye&kampanye='.$kampanye->id);
        $this->assertStringContainsString($kampanye->nama, $isi, 'Detail kampanye dari URL harus tampil.');
        $this->assertStringNotContainsString($lain->nama, $isi, 'Hanya kampanye yang dituju yang dirender detailnya.');
        $this->assertStringContainsString('"kampanyeId":"'.$kampanye->id.'"', $json);
    }

    public function test_tautan_lama_percakapan_tetap_berfungsi(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $chat = WhatsappChat::create([
            'nomor_whatsapp' => '6281234567890',
            'bot_id' => WhatsappBot::where('kunci', 'marketing')->value('id'),
            'status' => 'aktif',
        ]);

        $mentah = $this->get('/admin/laporan?tab=bot&chat='.$chat->id)->assertOk()->getContent();
        $isi = html_entity_decode($mentah, ENT_QUOTES | ENT_SUBSTITUTE);
        $this->assertStringContainsString('"subTab":"percakapan"', $isi, 'Tautan lama tidak boleh berpindah ke sub marketing.');
        $this->assertStringNotContainsString(self::MARKETING['ringkasan'], $mentah, 'Panel marketing tidak boleh dirender untuk tautan lama.');
        $this->assertStringContainsString('"chatTerpilih":"'.$chat->id.'"', $isi, 'Percakapan yang dituju harus terbuka.');

        // Id bukan uuid diabaikan, halaman tetap tampil.
        $this->get('/admin/laporan?tab=bot&chat=abc')->assertOk();
    }

    public function test_komponen_memakai_whitelist_nilai_yang_sama(): void
    {
        $this->assertSame(['percakapan', 'marketing', 'pengaturan'], array_keys(LaporanBotWhatsapp::SUB_TABS));
        $this->assertSame(['ringkasan', 'kontak', 'paket', 'kampanye', 'pengaturan'], array_keys(MarketingPanel::SECTIONS));

        // Pemanggilan method dengan nilai asing tidak mengubah bagian.
        $this->siapkan();
        $this->actingAs($this->editor());
        Livewire::test(MarketingPanel::class)->call('pilih', 'rahasia')->assertSet('bagian', 'ringkasan');
        Livewire::test(LaporanBotWhatsapp::class)->call('setSubTab', 'rahasia')->assertSet('subTab', 'percakapan');
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }
}
