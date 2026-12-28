<?php

namespace Tests;

use App\Livewire\Backend\Marketing\MarketingPercakapan;
use App\Models\Content\WhatsappBot;
use App\Models\Content\WhatsappChat;
use App\Models\Content\WhatsappPesan;
use App\Models\Core\PengaturanSitus;
use App\Models\Marketing\Aktivitas;
use App\Models\Marketing\Kontak;
use App\Models\Marketing\Penerima;
use App\Models\Marketing\Pengiriman;
use App\Services\Marketing\MarketingInbound;
use App\Services\WhatsappBotService;
use App\Services\WhatsappMarketingAiService;
use App\Services\WhatsappMarketingService;
use App\Support\BahasaPercakapan;
use App\Support\GayaBahasaBot;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Feature\Marketing\MarketingTestCase;

/**
 * Amandemen #2 — task #7 (satu gerbang kirim untuk semua jalur keluar) dan
 * task #8 (bot ramah yang memahami singkatan chat, Bahasa Indonesia, Basa Sunda).
 *
 * Nol pengiriman nyata: setiap permintaan HTTP ditutup Http::fake() dan bot
 * marketing tidak pernah menyentuh gateway sungguhan dari tes ini.
 */
class BasaBahasaBotTest extends MarketingTestCase
{
    /** Isi jawaban AI untuk stub `openrouter.ai` (ubah sebelum memanggil service). */
    private array $jawabanAi = [
        'intent' => 'lainnya', 'reply' => 'Terima kasih atas jawabannya.',
        'needs_human' => false, 'reason' => null, 'collected_fields' => [],
    ];

    /** Panggil method protected WhatsappBotService lewat refleksi. */
    private function invoke(string $method, array $args = []): mixed
    {
        $m = new \ReflectionMethod(WhatsappBotService::class, $method);
        $m->setAccessible(true);

        return $m->invokeArgs(app(WhatsappBotService::class), $args);
    }

    /**
     * Satu stub Http::fake() untuk gateway + AI (panggil dua kali tidak selalu
     * menimpa pola yang sudah terdaftar, jadi semuanya didaftarkan sekaligus).
     */
    private function fake(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', 'kunci-uji-ai', 'ai');
        Http::fake([
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']], 200),
            'evolution.test/message/sendText/*' => fn () => Http::response(['key' => ['id' => 'WA-'.Str::random(12)], 'status' => 'OK'], 200),
            'openrouter.ai/*' => fn () => Http::response(['choices' => [['message' => ['content' => json_encode($this->jawabanAi, JSON_UNESCAPED_UNICODE)]]]], 200),
            '*' => Http::response(['choices' => [['message' => ['content' => '{}']]]], 200),
        ]);
    }

    /** Kampanye berjalan + penawaran terkirim (percakapan nyata terbentuk). */
    private function percakapan(): array
    {
        $this->travelTo('2026-12-02 03:00:00');
        $this->fake();
        $this->siapkan(['jam_mulai' => '00:00', 'jam_selesai' => '23:59', 'interval' => 0]);
        $this->actingAs($this->editor());

        $kontak = $this->kontak();
        $kampanye = $this->kampanye([$kontak->id], ['templates' => [
            'penawaran' => 'Halo {nama}, paket {nama_paket}. Balas STOP untuk berhenti.',
            'followup_1' => 'Lanjutan {nama_paket} untuk {nama}.',
            'followup_2' => 'Penawaran terakhir untuk {nama}: {manfaat_paket}.',
        ]]);
        app(WhatsappMarketingService::class)->activate($kampanye->id);
        $p = $this->penerimaAktif($kontak);
        Pengiriman::where('penerima_id', $p->id)->update(['dijadwalkan_pada' => now()->subMinute()]);
        app(WhatsappMarketingService::class)->send(Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->value('id'));

        $this->assertSame('diterima_gateway', Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->value('status'));
        $p = Penerima::with('chat', 'kontak')->find($p->id);
        $this->assertNotNull($p->chat_id, 'Percakapan belum terbentuk.');

        return [$kontak->fresh(), $kampanye->fresh(), $p];
    }

    // ============================ task #8: kamus ============================

    public function test_kamus_sinonim_mengenali_indonesia_sunda_dan_singkatan(): void
    {
        foreach (['ya', 'Y', 'ok', 'oke', 'sip', 'gas', 'bener', 'mantap', 'siap', 'setuju',
            'leres', 'entol', 'sae', 'pangtos', 'lanjut', 'yup!', 'ok.'] as $kata) {
            $this->assertTrue(BahasaPercakapan::konfirmasiYa((string) $kata), 'Seharusnya terbaca ya: '.$kata);
        }

        foreach (['tidak', 'tak usah', 'belum', 'blm', 'jangan', 'bukan', 'salah', 'revisi',
            'henteu', 'teu', 'sanes', 'kuring teu hoyong'] as $kata) {
            $this->assertFalse(BahasaPercakapan::konfirmasiYa($kata), 'Bukan konfirmasi ya: '.$kata);
            $this->assertTrue(BahasaPercakapan::menolak($kata), 'Seharusnya terbaca menolak: '.$kata);
        }

        // Pembatalan: aturan lama utuh (stop/berhenti/batal/batalkan/cancel di
        // awal pesan panjang) + sinonim baru (batalkeun/tunda/eureun) versi singkat.
        foreach (['batal', 'Batalkan.', 'cancel', 'batalkeun', 'stop', 'berhenti', 'eureun', 'tunda',
            'tunda dulu', 'stop proses laporan ini', 'batal saja pak', 'batal, sudah dikirim tadi',
            'berhenti kerja'] as $kata) {
            $this->assertTrue(BahasaPercakapan::batal($kata), 'Seharusnya terbaca batal: '.$kata);
        }
        foreach (['tugasnya bagaimana', 'ya', 'eureun tina rapat', 'stop dari mana tadi', 'tunda sampai besok'] as $kata) {
            $this->assertFalse(BahasaPercakapan::batal($kata), 'Bukan perintah batal: '.$kata);
        }

        // Penghentian pemasaran: kata utuh, frasa, dan varian Sunda.
        foreach (['STOP', 'stop', 'Berhenti', 'unsubsCRIBE', 'EUREUN', 'eureun', 'hentikan',
            'stop penawaran', 'Hentikan penawaran sekarang', 'eureun tina penawaran',
            'jangan kirim lagi', 'teu hoyong deui'] as $kata) {
            $this->assertTrue(BahasaPercakapan::stopPemasaran($kata), 'Seharusnya terbaca STOP: '.$kata);
        }
        foreach (['berhenti kerja', 'eureun tina rapat', 'pesan saya mana', 'tugasnya bagaimana'] as $kata) {
            $this->assertFalse(BahasaPercakapan::stopPemasaran($kata), 'Bukan STOP pemasaran: '.$kata);
        }

        // Sumber kebenaran penghentian hanya satu daftar (tidak ganda di MarketingInbound).
        $this->assertSame(BahasaPercakapan::STOP_MARKETING, MarketingInbound::STOP);

        // Konfirmasi siaran: kata "siaran" wajib; varian kata ya diperbolehkan.
        foreach (['OK SIARAN', 'ok siaran', 'ya siaran', 'Sip, siaran.', 'leres siaran', 'OK siaran pers'] as $kata) {
            $this->assertTrue(BahasaPercakapan::konfirmasiSiaran($kata), 'Seharusnya sah untuk siaran: '.$kata);
        }
        foreach (['ok', 'OK', 'ya', 'siaran', 'oke lanjut', 'batal siaran', 'y'] as $kata) {
            $this->assertFalse(BahasaPercakapan::konfirmasiSiaran($kata), 'Tidak boleh menerbitkan: '.$kata);
        }
    }

    public function test_blok_gaya_ditempel_di_akhir_dan_idempoten(): void
    {
        $sekali = GayaBahasaBot::tempel('Aturan khusus admin yang sudah ada.');
        $duaKali = GayaBahasaBot::tempel($sekali);

        $this->assertStringStartsWith('Aturan khusus admin yang sudah ada.', $sekali, 'Override admin tidak boleh diganti.');
        $this->assertTrue(str_ends_with($sekali, GayaBahasaBot::MARKER));
        $this->assertSame(2, substr_count($sekali, GayaBahasaBot::MARKER), 'Marker membuka dan menutup blok.');
        $this->assertSame($sekali, $duaKali, 'Penempelan kedua tidak boleh menambah blok lagi.');
        $this->assertSame(0, substr_count('Aturan biasa', GayaBahasaBot::MARKER));

        foreach (['Basa Sunda', 'singkatan', 'emoji', 'leres', 'nuhun', 'eureun'] as $petunjuk) {
            $this->assertStringContainsStringIgnoringCase($petunjuk, GayaBahasaBot::directive(), 'Blok bahasa kehilangan '.$petunjuk);
        }
    }

    public function test_prompt_akhir_setiap_tipe_bot_memuat_blok_bahasa(): void
    {
        foreach ([
            'laporan' => [WhatsappBot::TIPE_LAPORAN, 'lapor'],
            'berita' => [WhatsappBot::TIPE_BERITA, 'berita'],
            'kustom' => [WhatsappBot::TIPE_LAPORAN, 'sadardigital'],
        ] as $label => [$tipe, $pemicu]) {
            $bot = WhatsappBot::updateOrCreate(['kunci' => 'gaya-'.$label], [
                'nama' => 'Bot Uji '.$label, 'tipe' => $tipe, 'aktif' => true, 'kata_pemicu' => $pemicu,
                'sapaan' => 'Sampurasun.',
                // Isian admin: tetap dipakai; blok bahasa hanya ditempel di belakang.
                'system_prompt' => 'Aturan khusus admin untuk bot '.$label.'.',
                'maks_riwayat' => 16, 'timeout_jam' => 24, 'urutan' => 5,
            ]);

            $chat = WhatsappChat::create([
                'bot_id' => $bot->id, 'nomor_whatsapp' => '62812'.str_pad((string) (900000 + crc32($label)), 6, '0', STR_PAD_LEFT),
                'nama' => 'Rina', 'status' => WhatsappChat::STATUS_AKTIF, 'bot_aktif' => true,
                'data_terkumpul' => ['isi' => 'ujicoba'],
            ]);

            $prompt = (string) $this->invoke('susunSystemPrompt', [$chat, $bot]);

            $this->assertStringContainsString('Aturan khusus admin untuk bot '.$label.'.', $prompt);
            $this->assertStringContainsString(GayaBahasaBot::MARKER, $prompt, 'Prompt bot '.$label.' kehilangan blok bahasa.');
            $this->assertStringContainsStringIgnoringCase('Basa Sunda', $prompt, 'Blok bahasa bot '.$label.' tidak lengkap.');
        }
    }

    public function test_jalur_deterministik_memakai_kamus_yang_sama(): void
    {
        foreach (['ya', 'y', 'oke', 'sip', 'gas', 'bener', 'siap', 'leres', 'entol', 'sae', 'pangtos', 'setuju', 'kirim'] as $kata) {
            $this->assertTrue((bool) $this->invoke('adalahKonfirmasi', [$kata]), 'Konfirmasi gagal: '.$kata);
        }
        foreach (['tidak', 'bukan', 'belum', 'tak', 'henteu', 'teu', 'sanes', 'salah', 'revisi', 'jangan'] as $kata) {
            $this->assertFalse((bool) $this->invoke('adalahKonfirmasi', [$kata]), 'Salah baca konfirmasi: '.$kata);
        }

        foreach (['batal', 'batalkan', 'cancel', 'stop', 'berhenti', 'eureun', 'tunda', 'BATAL.'] as $kata) {
            $this->assertTrue((bool) $this->invoke('adalahBatal', [$kata]), 'Batal gagal: '.$kata);
            $this->assertSame('batal', $this->invoke('perintahSiaran', [$kata]), 'Siaran harus membatalkan untuk: '.$kata);
        }

        // Konfirmasi akhir siaran: kata "siaran" tetap wajib — "ok" polos tidak menerbitkan.
        $this->assertSame('terbit', $this->invoke('perintahSiaran', ['OK SIARAN']));
        $this->assertSame('terbit', $this->invoke('perintahSiaran', ['ya siaran']));
        foreach (['ok', 'oke', 'siap', 'ya', 'sip', 'gas', 'yup', 'bisa'] as $kata) {
            $this->assertFalse((bool) $this->invoke('polaKonfirmasiSiaran', [$kata]), '"'.$kata.'" tidak boleh menerbitkan siaran');
            $this->assertNotSame('terbit', $this->invoke('perintahSiaran', [$kata]));
        }
    }

    public function test_kamus_tidak_mengubah_penugasan_bot_pemicu(): void
    {
        WhatsappBot::updateOrCreate(['kunci' => 'sadar'], [
            'nama' => 'Bot Sadar Digital', 'tipe' => WhatsappBot::TIPE_LAPORAN, 'aktif' => true,
            'kata_pemicu' => 'sadardigital', 'sapaan' => 'Sampurasun.', 'system_prompt' => 'uji', 'urutan' => 4,
        ]);
        WhatsappBot::updateOrCreate(['kunci' => 'berita'], [
            'nama' => 'Bot Berita Uji', 'tipe' => WhatsappBot::TIPE_BERITA, 'aktif' => true,
            'kata_pemicu' => 'berita', 'sapaan' => 'Halo.', 'system_prompt' => 'uji', 'urutan' => 3,
        ]);
        WhatsappBot::updateOrCreate(['kunci' => 'siaran'], [
            'nama' => 'Bot Siaran Uji', 'tipe' => WhatsappBot::TIPE_SIARAN, 'aktif' => true,
            'kata_pemicu' => 'siaran', 'sapaan' => 'Halo.', 'system_prompt' => 'uji', 'urutan' => 2,
        ]);

        // Pemicu kustom tetap routenya ke bot laporan, bukan ke marketing.
        $cocok = $this->invoke('cocokkanPemicuBot', ['sadardigital jalan rusak di Cihampelas']);
        $this->assertSame('sadar', $cocok['bot']->kunci ?? null);
        $this->assertFalse($cocok['bot']->adalahMarketing());

        $cocok = $this->invoke('cocokkanPemicuBot', ['berita: lomba 17-an']);
        $this->assertSame('berita', $cocok['bot']->kunci ?? null);

        // Singkatan sengaja TIDAK dipakai untuk merutekan (kontrak lama dipertahankan).
        $this->assertNull($this->invoke('cocokkanPemicuBot', ['brt pak, tadi ada kecelakaan']));
        $this->assertNull($this->invoke('cocokkanPemicuSatu', ['beritanya jangan dulu ya', 'berita']));

        // Router lama masih mengenali pemicu laporan/berita/siaran, dan STOP bukan pemicu.
        foreach (['lapor jalan rusak', 'LAPOR banjir', 'lapor: ti isuk', 'siaran pers hari ini'] as $teks) {
            $this->assertTrue(app(WhatsappBotService::class)->pemicuNonMarketing($teks), 'Router lama kehilangan: '.$teks);
        }
        foreach (['stop', 'eureun', 'berhenti', 'hentikan penawaran'] as $teks) {
            $this->assertFalse(app(WhatsappBotService::class)->pemicuNonMarketing($teks), 'STOP bukan pemicu bot lain: '.$teks);
        }
    }

    // ============================ task #7: gerbang ============================

    public function test_gerbang_kirim_ditolak_untuk_nomor_di_luar_kontak_list(): void
    {
        $this->siapkan();
        $service = app(WhatsappMarketingService::class);
        $semuaJenis = ['penawaran', 'followup_1', 'followup_2', 'balasan_ai', 'balasan_admin'];

        $boleh = $this->kontak();
        foreach ($semuaJenis as $jenis) {
            $this->assertNull($service->alasanTolakKirim($boleh, $jenis), 'Seharusnya layak: '.$jenis);
        }

        foreach ($semuaJenis as $jenis) {
            $this->assertSame('Nomor tidak terdaftar di kontak marketing.', $service->alasanTolakKirim(null, $jenis), 'Jenis '.$jenis);
            $this->assertSame('Nomor tidak terdaftar di kontak marketing.', $service->alasanTolakKirim(new Kontak, $jenis), 'Baris kosong '.$jenis);
            $this->expectsValidation('Nomor tidak terdaftar di kontak marketing.', fn () => $service->assertLayakKirim(null, $jenis));
        }

        // Belum layak: kampanye ditolak, percakapan boleh.
        $belum = $this->kontak(['kelayakan' => 'belum_ditinjau']);
        $this->assertSame('Kontak belum dinyatakan layak untuk penawaran.', $service->alasanTolakKirim($belum, 'penawaran'));
        $this->assertSame('Kontak belum dinyatakan layak untuk penawaran.', $service->alasanTolakKirim($belum, 'followup_2'));
        $this->assertNull($service->alasanTolakKirim($belum, 'balasan_ai'));

        // Status kontak mengunci semua jenis pesan.
        foreach (['jangan_hubungi' => 'Kontak meminta berhenti menerima penawaran.', 'arsip' => 'Kontak sudah diarsipkan.'] as $status => $pesan) {
            $c = $this->kontak(['status' => $status]);
            foreach ($semuaJenis as $jenis) {
                $this->assertSame($pesan, $service->alasanTolakKirim($c, $jenis), 'Status '.$status.' jenis '.$jenis);
            }
        }

        // Pendekatan selesai mengunci kampanye + balasan admin, bukan balasan AI.
        $selesai = new Penerima;
        $selesai->exists = true;
        $selesai->status = 'selesai';
        $selesai->tahap = 'terbit';
        $this->assertSame('Pendekatan sudah selesai.', $service->alasanTolakKirim($boleh, 'penawaran', $selesai));
        $this->assertSame('Pendekatan sudah selesai.', $service->alasanTolakKirim($boleh, 'balasan_admin', $selesai));
        $this->assertNull($service->alasanTolakKirim($boleh, 'balasan_ai', $selesai));

        $tolak = new Penerima;
        $tolak->exists = true;
        $tolak->status = 'aktif';
        $tolak->tahap = 'tidak_berminat';
        $this->assertSame('Pendekatan berakhir dengan tidak_berminat.', $service->alasanTolakKirim($boleh, 'followup_1', $tolak));
        $this->assertSame('Pendekatan berakhir dengan tidak_berminat.', $service->alasanTolakKirim($boleh, 'balasan_admin', $tolak));
    }

    public function test_setiap_jenis_pesan_ditolak_sebelum_masuk_antrean(): void
    {
        [$kontak, $kampanye, $p] = $this->percakapan();
        $service = app(WhatsappMarketingService::class);

        $service->stop($kontak, 'STOP');
        $this->assertSame('jangan_hubungi', $kontak->fresh()->status);
        $this->assertSame(1, Aktivitas::where('kontak_id', $kontak->id)->where('jenis', 'jangan_hubungi')->count());

        foreach (['penawaran', 'followup_1', 'followup_2', 'balasan_ai', 'balasan_admin'] as $jenis) {
            $row = $service->outbox($p->fresh(), $jenis, 'Isi '.$jenis, $jenis.':tolak:'.Str::random(10));
            $this->assertSame('dibatalkan', $row->status, 'Antrean '.$jenis.' tidak boleh menunggu.');
            $this->assertStringContainsString('ditolak: Kontak meminta berhenti', (string) $row->kesalahan);
        }

        $ditolak = Aktivitas::where('penerima_id', $p->id)->where('jenis', 'kirim_ditolak')->get();
        $this->assertCount(5, $ditolak, 'Setiap penolakan wajib tercatat di portal_marketing_aktivitas.');
        $this->assertSame(['penawaran', 'followup_1', 'followup_2', 'balasan_ai', 'balasan_admin'], $ditolak->pluck('data.jenis')->all());
        $this->assertSame('Kontak meminta berhenti menerima penawaran.', $ditolak->first()->data['alasan']);
        $this->assertSame(0, Pengiriman::where('penerima_id', $p->id)->where('status', 'menunggu')->count());

        // Baris yang sudah terlanjur antre ditutup saat dikirim, bukan dikirim.
        $lama = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->first();
        Pengiriman::whereKey($lama->id)->update(['status' => 'menunggu', 'kesalahan' => null, 'dijadwalkan_pada' => now()->subMinute()]);
        $service->send($lama->id);
        $lama->refresh();
        $this->assertSame('dibatalkan', $lama->status);
        $this->assertStringContainsString('ditolak:', (string) $lama->kesalahan);
        // Penolakan terakhir (saat dikirim) juga tercatat: 5 antrean + 1 pengiriman.
        $this->assertSame(6, Aktivitas::where('penerima_id', $p->id)->where('jenis', 'kirim_ditolak')->count());
        $this->assertSame(0, Pengiriman::where('status', 'dikirim')->count(), 'Tidak boleh ada pesan terkirim dari tes ini.');
    }

    public function test_nomor_asing_tidak_memicikan_marketing_sama_sekali(): void
    {
        [$kontak] = $this->percakapan();
        $asing = '62899977711';
        $inbound = app(MarketingInbound::class);

        foreach (['halo', 'mau tanya paket', 'STOP', 'eureun', 'berita lomba', 'ya'] as $i => $teks) {
            $this->assertFalse($inbound->handle($asing, $teks, 'WA-ASING-'.(1000 + $i), null, app(WhatsappBotService::class)),
                'Nomor asing tidak boleh diambil alih marketing: '.$teks);
        }

        $this->assertFalse(Kontak::where('nomor_whatsapp', $asing)->exists(), 'Nomor asing tidak boleh dibuatkan kontak.');
        $this->assertSame(1, Penerima::count(), 'Nomor asing tidak boleh dibuatkan penerima.');
        $this->assertSame($kontak->id, Penerima::first()->kontak_id);
        $this->assertSame(0, WhatsappPesan::where('arah', 'masuk')->count(), 'Pesan asing tidak boleh masuk percakapan marketing.');
        $this->assertSame(0, Pengiriman::where('penerima_id', Penerima::first()->id)->where('status', 'dikirim')->count());
    }

    public function test_balasan_admin_dan_kirim_ulang_menghormati_gerbang(): void
    {
        [, , $p] = $this->percakapan();
        $service = app(WhatsappMarketingService::class);

        // Selama pendekatan aktif, balasan admin boleh dan masuk antrean.
        $service->manual($p->fresh(), 'Selamat siang, berikut tautan formulirnya.');
        $admin = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'balasan_admin')->first();
        $this->assertNotNull($admin, 'Balasan admin tidak masuk antrean.');
        $this->assertSame('menunggu', $admin->status);
        $this->assertSame(0, Aktivitas::where('penerima_id', $p->id)->where('jenis', 'kirim_ditolak')->count());

        // Setelah ditandai tidak berminat: balasan admin dan kirim ulang ditolak.
        $service->tidakBerminat($p->id, 'Menolak melalui telepon.');
        $p->refresh();
        $this->assertSame('selesai', $p->status);
        $this->assertSame('tidak_berminat', $p->tahap);

        $this->expectsValidation('Pendekatan sudah selesai.', fn () => $service->manual($p->fresh(), 'Coba sekali lagi.'));

        $penawaran = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->first();
        Pengiriman::whereKey($penawaran->id)->update(['status' => 'tidak_pasti']);
        $this->expectsValidation('Pendekatan sudah selesai.', fn () => $service->retryManual($penawaran->id));

        $this->assertSame(2, Aktivitas::where('penerima_id', $p->id)->where('jenis', 'kirim_ditolak')->whereNotNull('pelaku_id')->count());
        $this->assertSame(0, Pengiriman::where('penerima_id', $p->id)->where('status', 'menunggu')->count());
        $this->assertSame(0, Pengiriman::where('penerima_id', $p->id)->where('status', 'dikirim')->count());
    }

    public function test_panel_percakapan_kirim_balasan_hanya_ke_kontak_terdaftar(): void
    {
        [, , $p] = $this->percakapan();
        $nomor = $p->kontak->nomor_whatsapp;

        $t = Livewire::test(MarketingPercakapan::class, ['chat' => $p->chat_id])->assertOk();

        // Nol isian nomor bebas: nomor hanya ditampilkan, tidak pernah input.
        $html = $t->html();
        $this->assertStringNotContainsString('wire:model="nomor', $html);
        $this->assertStringNotContainsString('type="tel"', $html);
        $this->assertStringNotContainsString('wire:model="tujuan', $html);
        $this->assertStringContainsString($nomor, $html, 'Nomor tujuan harus terbaca dari kontak.');

        // Balasan kosong ditolak validasi, tanpa mengirim apa pun.
        $t->set('balasan', '')->call('kirimBalasan')->assertHasErrors(['balasan' => 'required']);
        $this->assertSame(0, Pengiriman::where('penerima_id', $p->id)->where('jenis', 'balasan_admin')->count());

        // Balasan masuk antrean dengan tujuan = nomor kontak terdaftar.
        $t->set('balasan', 'Berikut tautan formulirnya ya.')->call('kirimBalasan')->assertHasNoErrors();
        $baris = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'balasan_admin')->first();
        $this->assertNotNull($baris, 'Balasan admin tidak masuk antrean.');
        $this->assertSame('menunggu', $baris->status);
        $this->assertSame($nomor, $p->fresh()->kontak->nomor_whatsapp);

        // Kontak berhenti: pesan jelas, tidak ada antrean baru, dan tercatat di audit.
        app(WhatsappMarketingService::class)->stop($p->kontak, 'STOP');
        $t->set('balasan', 'Sekali lagi.')->call('kirimBalasan')->assertHasErrors(['marketing']);
        $this->assertSame(1, Pengiriman::where('penerima_id', $p->id)->where('jenis', 'balasan_admin')->count());
        $this->assertSame(1, Aktivitas::where('penerima_id', $p->id)->where('jenis', 'kirim_ditolak')->count());

        // chat dari browser selalu diverifikasi ulang: uuid asing = 404, nol baris.
        $asing = Livewire::test(MarketingPercakapan::class, ['chat' => (string) Str::uuid()]);
        $this->assertStringContainsString('belum tertaut ke kontak marketing', $asing->html());
        $asing->set('balasan', 'Pesan asing')->call('kirimBalasan')->assertStatus(404);
        $this->assertSame(1, Pengiriman::where('jenis', 'balasan_admin')->count(), 'Aksi percakapan asing tidak boleh membuat antrean.');
    }

    public function test_kontak_jangan_hubungi_tidak_terkirim_walau_kampanye_diaktifkan(): void
    {
        $this->travelTo('2026-12-02 03:00:00');
        $this->fake();
        $this->siapkan(['jam_mulai' => '00:00', 'jam_selesai' => '23:59', 'interval' => 0]);
        $this->actingAs($this->editor());

        $layak = $this->kontak();
        $blokir = $this->kontak(['status' => 'jangan_hubungi', 'alasan_penghentian' => 'STOP', 'dihentikan_pada' => now()]);
        $this->aktifkan($this->kampanye([$layak->id, $blokir->id]));

        // Hanya kontak layak yang boleh punya antrean hidup.
        $antrean = Pengiriman::where('status', 'menunggu')->get();
        $this->assertSame(1, $antrean->count(), 'Kontak jangan_hubungi tidak boleh masuk antrean.');
        $this->assertSame($layak->id, Penerima::find($antrean->first()->penerima_id)->kontak_id);

        foreach (Pengiriman::where('status', 'menunggu')->pluck('id') as $id) {
            app(WhatsappMarketingService::class)->send($id);
        }

        // Nomor yang keluar hanya dari kontak layak; gateway tidak pernah dipanggil
        // untuk kontak jangan_hubungi, bahkan dengan kampanye aktif.
        $kirim = Http::recorded(fn ($request) => str_contains($request->url(), 'message/sendText'));
        $this->assertCount(1, $kirim, 'Hanya satu pesan keluar (ke kontak layak).');
        $tujuan = $kirim->map(fn (array $pairs) => (string) ($pairs[0]->data()['number'] ?? ''));
        $this->assertContains($layak->nomor_whatsapp, $tujuan->all(), 'Nomor kontak layak tidak terkirim.');
        $this->assertNotContains($blokir->nomor_whatsapp, $tujuan->all(), 'Nomor jangan_hubungi pernah disentuh!');

        // Dilewati saat aktivasi wajib ter-audit, dan tidak boleh meninggalkan jejak data.
        $lewati = Aktivitas::where('jenis', 'penerima_dilewati')->where('kontak_id', $blokir->id)->get();
        $this->assertCount(1, $lewati, 'Kontak jangan_hubungi yang dilewati tidak ter-audit.');
        $this->assertStringContainsString('jangan_hubungi', (string) $lewati->first()->data['alasan']);
        $this->assertSame(0, Penerima::where('kontak_id', $blokir->id)->count());
        $this->assertSame(0, WhatsappChat::where('nomor_whatsapp', $blokir->nomor_whatsapp)->count());
    }

    public function test_setiap_penolakan_tercatat_di_audit(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $service = app(WhatsappMarketingService::class);

        $kontak = $this->kontak(['status' => 'arsip']);
        $this->expectsValidation('Kontak sudah diarsipkan.', fn () => $service->assertLayakKirim($kontak, 'penawaran'));
        $this->expectsValidation('Nomor tidak terdaftar di kontak marketing.', fn () => $service->assertLayakKirim(null, 'balasan_ai'));

        $baris = Aktivitas::where('jenis', 'kirim_ditolak')->orderBy('dibuat_pada')->get();
        $this->assertCount(2, $baris);
        $this->assertSame(['penawaran', 'balasan_ai'], $baris->pluck('data.jenis')->all());
        $this->assertSame(['Kontak sudah diarsipkan.', 'Nomor tidak terdaftar di kontak marketing.'], $baris->pluck('data.alasan')->all());
        $this->assertSame($kontak->id, $baris[0]->kontak_id);
        $this->assertNull($baris[1]->kontak_id, 'Penolakan tanpa kontak tetap tercatat dengan jenis dan alasannya.');
    }

    public function test_cabut_penghentian_diperbolehkan_dan_ter_audit(): void
    {
        $this->siapkan();
        $this->actingAs($this->editor());
        $kontak = $this->kontak();
        $service = app(WhatsappMarketingService::class);
        $service->stop($kontak, 'BALAS STOP');
        $this->assertSame('jangan_hubungi', $kontak->fresh()->status);
        $this->assertSame('Kontak meminta berhenti menerima penawaran.', $service->alasanTolakKirim($kontak->fresh(), 'penawaran'));

        // Tanpa alasan tidak boleh dicabut (jejak audit wajib, D6).
        $this->expectsValidation('wajib diisi untuk jejak audit', fn () => $service->cabutBlokir($kontak->id, '   '));
        $this->assertSame('jangan_hubungi', $kontak->fresh()->status);

        $service->cabutBlokir($kontak->id, 'Yang bersangkutan meminta dihubungi kembali.');
        $kontak->refresh();
        $this->assertSame('aktif', $kontak->status);
        $this->assertNull($kontak->alasan_penghentian);
        $this->assertNull($kontak->dihentikan_pada);

        $audit = Aktivitas::where('kontak_id', $kontak->id)->where('jenis', 'jangan_hubungi_dicabut')->first();
        $this->assertNotNull($audit, 'Pencabutan penghentian wajib ter-audit (keputusan D6).');
        $this->assertSame('Yang bersangkutan meminta dihubungi kembali.', $audit->data['alasan']);
        $this->assertSame($this->editor()->id, $audit->pelaku_id);

        // Gerbang kirim membuka kembali untuk jenis kampanye.
        $this->assertNull($service->alasanTolakKirim($kontak->fresh(), 'penawaran'));
        $this->expectsValidation('tidak sedang dihentikan', fn () => $service->cabutBlokir($kontak->id, 'Sekali lagi'));
    }

    // ============ task #8: AI berbahasa Sunda pada alur penuh ============

    public function test_balasan_sunda_diproses_dengan_blok_bahasa(): void
    {
        [, , $p] = $this->percakapan();

        // Stub AI dibuka sebelum pesan masuk diproses.
        $this->jawabanAi = ['intent' => 'lainnya', 'reply' => 'Sampurasun, wilujeng alit dokuménna badé dikirim.',
            'needs_human' => false, 'reason' => null, 'collected_fields' => []];

        $pesan = WhatsappPesan::create(['chat_id' => $p->chat_id, 'arah' => 'masuk', 'tipe' => 'teks',
            'isi' => 'Halo, leres ieu tawaran ti Jabar Istimewa?', 'ai_status' => 'menunggu']);
        app(WhatsappMarketingAiService::class)->reply($pesan->id, (int) $p->fresh()->versi_konteks);

        $ai = Http::recorded(fn ($request) => str_contains($request->url(), 'openrouter.ai'));
        $this->assertCount(1, $ai, 'Satu pesan masuk wajib satu inferensi (tanpa panggilan ganda).');
        $muatan = $ai->first()[0]->data();
        $this->assertStringContainsString(GayaBahasaBot::MARKER, (string) ($muatan['messages'][0]['content'] ?? ''),
            'Prompt AI marketing kehilangan blok bahasa.');
        $this->assertStringContainsStringIgnoringCase('Basa Sunda', (string) ($muatan['messages'][0]['content'] ?? ''));
        $this->assertSame(3200, $muatan['max_tokens'] ?? null, 'Kontrak token AI marketing tidak boleh berubah.');
        $this->assertStringContainsString('leres ieu tawaran', json_encode($muatan['messages'] ?? [], JSON_UNESCAPED_UNICODE));

        $balasan = Pengiriman::where('penerima_id', $p->id)->where('jenis', 'balasan_ai')->first();
        $this->assertNotNull($balasan, 'Balasan AI tidak masuk antrean.');
        $this->assertStringContainsString('wilujeng', $balasan->isi);
        $this->assertSame('selesai', $pesan->fresh()->ai_status);
        $this->assertFalse((bool) $p->fresh()->perlu_admin);
    }

    public function test_eureun_menghentikan_pendekatan_lintas_kampanye(): void
    {
        [$kontak, , $p] = $this->percakapan();

        $kedua = Penerima::create(['kampanye_id' => $this->kampanye([$kontak->id], ['nama' => 'Kampanye Sunda'])->id,
            'kontak_id' => $kontak->id, 'identitas' => $p->identitas, 'tahap' => 'dihubungi']);

        $diambil = app(MarketingInbound::class)->handle($kontak->nomor_whatsapp, 'Eureun', 'WA-EUREUN-1', null, app(WhatsappBotService::class));
        $this->assertTrue($diambil, 'Pesan "Eureun" harus diambil alih marketing.');

        $kontak->refresh();
        $this->assertSame('jangan_hubungi', $kontak->status);
        $this->assertSame('EUREUN', $kontak->alasan_penghentian);
        $this->assertSame('selesai', $p->fresh()->status);
        $this->assertSame('selesai', $kedua->fresh()->status, 'STOP Sunda berlaku lintas kampanye.');
        $this->assertSame(0, Pengiriman::whereIn('penerima_id', [$p->id, $kedua->id])->where('status', 'menunggu')->count());
        $this->assertSame(1, Aktivitas::where('kontak_id', $kontak->id)->where('jenis', 'jangan_hubungi')->count());
        $this->assertSame(0, WhatsappPesan::where('wa_message_id', 'WA-EUREUN-1')->count(), 'STOP tidak ditulis sebagai percakapan.');

        // Pencabutan oleh admin membuka kembali gerbang (keputusan D6).
        app(WhatsappMarketingService::class)->cabutBlokir($kontak->id, 'Kontak meminta dihubungi lagi.');
        $this->assertNull(app(WhatsappMarketingService::class)->alasanTolakKirim($kontak->fresh(), 'penawaran'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }
}
