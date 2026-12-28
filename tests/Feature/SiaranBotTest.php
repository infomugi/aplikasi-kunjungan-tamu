<?php

namespace Tests\Feature;

use App\Models\Content\Berita;
use App\Models\Content\BeritaGaleri;
use App\Models\Content\WhatsappBot;
use App\Models\Content\WhatsappChat;
use App\Models\Content\WhatsappPesan;
use App\Services\Marketing\MarketingSibuk;
use App\Services\WhatsappBotService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Marketing\MarketingTestCase;

/**
 * Task #9 — bot siaran pers pernah gagal menerbitkan setiap "OK SIARAN"
 * (Undefined variable $fotoPaths) dan kehilangan kontrak redaksi
 * (mode galeri, badan artikel, tombol konfirmasi, kata batal).
 *
 * Nol pengiriman nyata: seluruh gateway Evolution dan OpenRouter ditutup
 * Http::fake(); gambar disimpan ke Storage palsu.
 */
class SiaranBotTest extends MarketingTestCase
{
    private const NOMOR = '628001110001';

    private const PNG_1PX = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private const JUDUL = 'Program Layanan Digital Jawa Barat Diuji di 27 Daerah';

    private const NASKAH = self::JUDUL."\n\n"
        .'BANDUNG — Pemerintah Provinsi Jawa Barat meluncurkan program layanan digital '
        .'terpadu yang diuji di 27 kabupaten dan kota sepanjang Desember 2026. '
        .'Program ini menyatukan perizinan, pengaduan, dan informasi publik dalam satu kanal.';

    protected function setUp(): void
    {
        parent::setUp();

        // Gambar siaran disimpan lewat StorageService; semua disk dipalsukan.
        foreach (array_keys((array) config('filesystems.disks')) as $disk) {
            Storage::fake($disk);
        }

        $this->siapkan();
        Http::fake([
            'evolution.test/message/sendText/*' => fn () => Http::response(['key' => ['id' => 'WA-'.Str::random(12)], 'status' => 'OK'], 200),
            'evolution.test/message/sendButtons/*' => fn () => Http::response(['key' => ['id' => 'BTN-'.Str::random(12)], 'status' => 'OK'], 200),
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']], 200),
            '*' => Http::response(['choices' => [['message' => ['content' => '{}']]]], 200),
        ]);

        WhatsappBot::updateOrCreate(['kunci' => 'siaran'], [
            'nama' => 'Bot Siaran Uji',
            'tipe' => WhatsappBot::TIPE_SIARAN,
            'aktif' => true,
            'kata_pemicu' => 'siaran',
            'sapaan' => 'Kanal Siaran Pers Uji.',
            'system_prompt' => 'uji',
            'maks_riwayat' => 16,
            'timeout_jam' => 24,
            'urutan' => 2,
        ]);
    }

    // ==================== bukti gagal-sebelum / lulus-sesudah ====================

    public function test_ok_siaran_menerbitkan_berita_tanpa_gambar(): void
    {
        $this->alurNaskah();

        $this->kirim('OK SIARAN', 'UJI-OK');

        $chat = $this->chat();
        $berita = Berita::find($chat->berita_id);

        $this->assertNotNull($berita, 'OK SIARAN wajib menerbitkan berita (dulu gagal: kendala teknis).');
        $this->assertSame('published', $berita->status_publikasi);
        $this->assertSame(self::JUDUL, $berita->judul);
        $this->assertSame('slide', $berita->mode_galeri);
        $this->assertStringStartsWith('<p>BANDUNG —', $berita->isi_konten);
        $this->assertStringNotContainsString(self::JUDUL, $berita->isi_konten, 'Baris judul tidak boleh masuk badan artikel.');
        $this->assertStringNotContainsString('<figure', $berita->isi_konten);
        $this->assertStringNotContainsString('<img', $berita->isi_konten);
        $this->assertGreaterThanOrEqual(30, mb_strlen((string) $berita->ringkasan));
        $this->assertLessThanOrEqual(300, mb_strlen((string) $berita->ringkasan));
        $this->assertSame(WhatsappChat::STATUS_SELESAI, $chat->status);
        $this->assertSame('terbit', $chat->data_terkumpul['tahap'] ?? null);
        $this->assertStringContainsString('Siaran pers terbit', $this->pesanTerakhir('keluar'));
        $this->assertSame(0, BeritaGaleri::where('berita_id', $berita->id)->count());
        $this->assertStringContainsString('dengan 0 gambar', (string) $chat->resume, 'Resume harus menghitung gambar yang benar (bukan null).');
    }

    public function test_ok_siaran_diulang_tidak_menerbitkan_berita_ganda(): void
    {
        $this->alurNaskah();
        $this->kirim('OK SIARAN', 'UJI-OK-1');

        $chat = $this->chat();
        $beritaId = $chat->berita_id;
        $keluar = WhatsappPesan::where('chat_id', $chat->id)->where('arah', 'keluar')->count();

        // Jalur service dipanggil ulang (mis. pesan penutup ganda): jawaban
        // "sudah terbit", tanpa berita dan tanpa balasan baru.
        $ulang = app(WhatsappBotService::class)->terbitkanSiaranPers($chat->fresh());
        $this->assertTrue($ulang['success']);
        $this->assertStringContainsString('sudah terbit', $ulang['message']);
        $this->assertSame(1, Berita::where('judul', self::JUDUL)->count());
        $this->assertSame($beritaId, Berita::where('judul', self::JUDUL)->value('id'));
        $this->assertSame($keluar, WhatsappPesan::where('chat_id', $chat->id)->where('arah', 'keluar')->count());

        // Pengguna mengetik "OK SIARAN" lagi lewat WhatsApp: sesi sudah ditutup,
        // jadi tidak ada naskah baru dan tidak ada berita kedua.
        $this->kirim('OK SIARAN', 'UJI-OK-2');
        $this->assertSame(1, Berita::where('judul', self::JUDUL)->count(), 'OK SIARAN berulang tidak boleh menduplikasi berita.');
    }

    public function test_gambar_pertama_hero_sisanya_galeri_slide(): void
    {
        $this->alurNaskah('UJI-N');
        $this->kirimGambar('UJI-G1');
        $this->kirimGambar('UJI-G2');
        $this->kirim('publish', 'UJI-P');
        $this->kirim('siaran:konfirmasi', 'UJI-T');
        $this->kirim('OK SIARAN', 'UJI-OK');

        $berita = Berita::find($this->chat()->berita_id);

        $this->assertNotNull($berita);
        $this->assertNotSame('', (string) $berita->gambar_utama, 'Gambar pertama wajib menjadi hero.');
        $this->assertSame(1, BeritaGaleri::where('berita_id', $berita->id)->count(), 'Gambar ke-2 menjadi satu baris galeri.');
        $this->assertSame('slide', $berita->mode_galeri);
        $this->assertStringContainsString('dengan 2 gambar', (string) $this->chat()->resume);
        $this->assertStringNotContainsString($berita->gambar_utama, (string) $berita->isi_konten);
        $this->assertStringNotContainsString('<figure', (string) $berita->isi_konten);
        $this->assertStringNotContainsString('<img', (string) $berita->isi_konten);
    }

    // ==================== kontrak konfirmasi dua langkah ====================

    public function test_ok_polos_tidak_menerbitkan_dan_dijawab_panduan(): void
    {
        $this->alurNaskah();
        $this->kirim('publish', 'UJI-P');

        // "ok" pada tahap naskah pun tidak boleh menambah badan artikel.
        $this->assertSame('konfirmasi', $this->chat()->data_terkumpul['tahap'] ?? null);
        $naskahAwal = (string) ($this->chat()->data_terkumpul['naskah'] ?? '');

        foreach (['OK', 'ok'] as $i => $kata) {
            $this->kirim($kata, 'UJI-OK-'.$i);
            $this->assertSame($naskahAwal, (string) ($this->chat()->data_terkumpul['naskah'] ?? ''), 'Persetujuan singkat tidak boleh menjadi naskah.');
            $this->assertStringContainsString('OK SIARAN', $this->pesanTerakhir('keluar'));
        }

        $this->assertNull($this->chat()->berita_id, 'Kata "ok" polos tidak boleh menerbitkan.');
        $this->assertSame(0, Berita::where('judul', self::JUDUL)->count());
    }

    public function test_ok_polos_pada_tahap_naskah_tidak_menempel_ke_naskah(): void
    {
        $this->kirim('siaran', 'UJI-1');
        $this->kirim('', 'UJI-2', ['conversation' => self::NASKAH]);
        $naskahAwal = (string) ($this->chat()->data_terkumpul['naskah'] ?? '');

        $this->kirim('ok', 'UJI-3');

        $this->assertSame($naskahAwal, (string) ($this->chat()->data_terkumpul['naskah'] ?? ''), 'Balasan sopan "ok" tidak boleh masuk naskah.');
        $this->assertStringContainsString('Naskah tidak diubah', $this->pesanTerakhir('keluar'));
        $this->assertNull($this->chat()->berita_id);
    }

    public function test_tombol_konfirmasi_dikirim_sebelum_ok_siaran(): void
    {
        $this->alurNaskah();

        $this->kirim('publish', 'UJI-P');

        $this->assertStringContainsString('Konfirmasi Publish Siaran Pers', $this->pesanTerakhir('keluar'));
        $tombol = Http::recorded(fn ($request) => str_contains($request->url(), 'message/sendButtons'));
        $this->assertCount(1, $tombol, 'Tombol WhatsApp wajib dikirim sekali.');
        $this->assertStringContainsString('siaran:konfirmasi', json_encode($tombol->first()[0]->data()));
        $this->assertSame('konfirmasi', $this->chat()->data_terkumpul['tahap'] ?? null);
    }

    // ==================== ketahanan kata batal ====================

    public function test_naskah_dibuka_kata_batal_tidak_membatalkan_sesi(): void
    {
        $this->kirim('siaran', 'UJI-1');
        $naskah = 'Batal demi hukum, putusan pengadilan itu menuai kritik dari sejumlah organisasi masyarakat sipil di Jawa Barat. '
            .'Mereka menilai prosesnya tidak transparan dan meminta pemerintah daerah meninjau ulang kebijakan tersebut.';
        $this->kirim('', 'UJI-2', ['conversation' => $naskah]);

        $chat = $this->chat();
        $this->assertSame(WhatsappChat::STATUS_AKTIF, $chat->status, 'Naskah berawalan "Batal" tidak boleh menutup sesi.');
        $this->assertSame($naskah, (string) ($chat->data_terkumpul['naskah'] ?? ''));

        // Perintah batal singkat tetap bekerja.
        $this->kirim('batal', 'UJI-3');
        $this->assertSame(WhatsappChat::STATUS_DITUTUP, $this->chat()->status);
    }

    // ==================== isolasi kegagalan webhook ====================

    public function test_satu_item_marketing_sibuk_tidak_menjatuhkan_item_siaran(): void
    {
        $kontak = $this->kontak(['status' => 'aktif']);
        $kunci = Cache::lock('marketing:contact:'.$kontak->id, 45);
        $this->assertTrue($kunci->get());

        try {
            app(WhatsappBotService::class)->handleWebhook([
                'event' => 'messages.upsert',
                'instance' => 'portal-uji',
                'data' => [
                    $this->item($kontak->nomor_whatsapp, 'halo, ada paket publikasi?', 'UJI-M1'),
                    $this->item(self::NOMOR, 'siaran', 'UJI-S1'),
                ],
            ]);
            $this->fail('MarketingSibuk harus dilempar ulang agar antrean mencoba lagi.');
        } catch (MarketingSibuk $e) {
            $this->assertSame($kontak->id, $e->kontakId);
        } finally {
            $kunci->release();
        }

        // Item siaran pada payload yang sama tetap diproses dan dijawab.
        $chat = $this->chat();
        $this->assertNotNull($chat, 'Item siaran tidak boleh ikut gugur bersama item marketing.');
        $this->assertSame(1, WhatsappPesan::where('chat_id', $chat->id)->where('arah', 'keluar')->count());
    }

    // ==================== bantuan ====================

    /** Alur naskah standar: pemicu, naskah judul+dateline, [publish]. */
    private function alurNaskah(string $awalan = 'UJI'): void
    {
        $this->kirim('siaran', $awalan.'-1');
        $this->kirim('', $awalan.'-2', ['conversation' => self::NASKAH]);
        $this->assertSame(WhatsappChat::STATUS_AKTIF, $this->chat()->status);
        $this->assertSame(self::NASKAH, (string) ($this->chat()->data_terkumpul['naskah'] ?? ''));
    }

    private function kirim(string $teks, string $id, ?array $pesan = null): void
    {
        app(WhatsappBotService::class)->handleWebhook([
            'event' => 'messages.upsert',
            'instance' => 'portal-uji',
            'data' => $this->item(self::NOMOR, $teks, $id, $pesan),
        ]);
    }

    private function kirimGambar(string $id): void
    {
        $this->kirim('', $id, ['imageMessage' => ['mimetype' => 'image/png', 'base64' => self::PNG_1PX]]);
    }

    private function item(string $nomor, string $teks, string $id, ?array $pesan = null): array
    {
        return [
            'key' => ['remoteJid' => $nomor.'@s.whatsapp.net', 'fromMe' => false, 'id' => $id],
            'pushName' => 'Jurnalis Uji',
            'message' => $pesan ?? ['conversation' => $teks],
        ];
    }

    private function chat(): ?WhatsappChat
    {
        return WhatsappChat::where('nomor_whatsapp', self::NOMOR)->orderByDesc('dibuat_pada')->first();
    }

    private function pesanTerakhir(string $arah): string
    {
        $chat = $this->chat();

        return (string) (WhatsappPesan::where('chat_id', $chat?->id)
            ->where('arah', $arah)
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id')
            ->value('isi') ?? '');
    }
}
