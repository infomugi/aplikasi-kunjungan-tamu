<?php

namespace Tests\Feature\Marketing;

use App\Models\Content\WhatsappBot;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Models\Marketing\Kampanye;
use App\Models\Marketing\Kontak;
use App\Models\Marketing\Paket;
use App\Models\Marketing\Penerima;
use App\Services\Marketing\MarketingSettings;
use App\Services\WhatsappMarketingService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Sarana bersama uji fitur marketing (PRD §5). Semua kredensial gateway
 * diarahkan ke host fiktif dan ditutup Http::fake(): tidak ada satu pun
 * permintaan keluar yang nyata, jadi tidak ada pesan WhatsApp sungguhan.
 */
abstract class MarketingTestCase extends TestCase
{
    private static int $nomorUrut = 0;

    /** Konfigurasi minimum: bot marketing aktif, gateway palsu, kuota besar. */
    protected function siapkan(array $pengaturan = []): void
    {
        PengaturanSitus::simpan('nama_situs', 'Portal Uji', 'umum');
        PengaturanSitus::simpan('site_url', 'https://portal.test', 'umum');
        PengaturanSitus::simpan('wa_bot_aktif', '1', 'whatsapp');
        PengaturanSitus::simpan('wa_bot_webhook_token', 'token-uji-marketing', 'whatsapp');
        PengaturanSitus::simpan('evolution_api_url', 'https://evolution.test', 'whatsapp');
        PengaturanSitus::simpan('evolution_api_key', 'kunci-uji', 'whatsapp');
        PengaturanSitus::simpan('evolution_instance_name', 'portal-uji', 'whatsapp');

        $this->pengaturanMarketing(array_replace(['dispatch_aktif' => true, 'interval' => 0], $pengaturan));

        WhatsappBot::updateOrCreate(['kunci' => 'marketing'], [
            'nama' => 'Bot Marketing Uji',
            'tipe' => WhatsappBot::TIPE_MARKETING,
            'aktif' => true,
            'kata_pemicu' => 'PENAWARAN',
            'system_prompt' => 'Anda asisten penawaran untuk uji otomatis.',
        ]);
    }

    protected function pengaturanMarketing(array $values): void
    {
        PengaturanSitus::simpan('marketing_config', json_encode(array_replace(MarketingSettings::DEFAULTS, $values)), 'marketing');
    }

    /** Ubah hanya kunci yang disebut tanpa mengembalikan kunci lain ke DEFAULTS.
     *  (`pengaturanMarketing()` menulis blok penuh, jadi tidak cocok untuk
     *  menaikkan satu sakelar di tengah alur.) */
    protected function pengaturanMarketingHanya(array $values): void
    {
        $this->pengaturanMarketing(array_replace(MarketingSettings::all(), $values));
    }

    /** Gateway Evolution: koneksi terbuka + pengiriman sukses kecuali ditentukan lain.
     *  Id pesan dibuat per permintaan (closure) seperti gateway sungguhan. */
    protected function gateway(string $state = 'open', mixed $kirim = null): void
    {
        Http::fake([
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => $state]], 200),
            'evolution.test/message/sendText/*' => $kirim ?? fn () => Http::response(['key' => ['id' => 'WA-'.Str::random(12)], 'status' => 'OK'], 200),
            '*' => Http::response(['choices' => [['message' => ['content' => '{}']]]], 200),
        ]);
    }

    protected function editor(): Pengguna
    {
        return $this->penggunaDenganPeran('editor-berita', ['berita', 'galeri']);
    }

    /** Peran tanpa hak akses modul berita/marketing (untuk uji penolakan 403). */
    protected function pembaca(): Pengguna
    {
        return $this->penggunaDenganPeran('pembaca-uji', []);
    }

    private function penggunaDenganPeran(string $slug, array $hak): Pengguna
    {
        $peran = \App\Models\Core\Peran::updateOrCreate(['slug' => $slug], [
            'nama_peran' => Str::headline($slug),
            'deskripsi' => 'Peran uji otomatis marketing',
            'hak_akses' => $hak,
        ]);

        return Pengguna::updateOrCreate(['email' => $slug.'-uji@starterkit.test'], [
            'nama_lengkap' => Str::headline($slug).' Uji',
            'peran_id' => $peran->id,
            'kata_sandi' => bcrypt('password'),
            'nomor_telepon' => '081234567890',
            'status_aktif' => true,
        ]);
    }

    protected function kontak(array $override = []): Kontak
    {
        self::$nomorUrut++;

        return Kontak::create(array_merge([
            'nama' => 'Rina Kartika',
            'jabatan' => 'Kabag Humas',
            'instansi' => 'Dinas Uji',
            'nomor_whatsapp' => '62812'.str_pad((string) (100000 + self::$nomorUrut), 6, '0', STR_PAD_LEFT),
            'sapaan' => 'Ibu',
            'wilayah' => 'Kabupaten Uji',
            'tag' => ['uji'],
            'sumber' => 'Uji otomatis',
            'status' => 'aktif',
            'kelayakan' => 'layak',
        ], $override));
    }

    protected function paket(array $override = []): Paket
    {
        return Paket::create(array_merge([
            'nama' => 'Paket Publikasi Utama',
            'jenis' => 'berbayar',
            'harga' => 1500000,
            'deskripsi' => 'Publikasi satu artikel terverifikasi.',
            'manfaat' => 'Terbit di halaman utama selama 7 hari.',
            'persyaratan' => 'Kirim bahan 5W+1H dan foto.',
            'ketentuan' => 'Konten diverifikasi redaksi.',
            'estimasi' => '3 hari kerja',
            'contoh_berita' => [],
            'status' => 'aktif',
        ], $override));
    }

    /** Kampanye draf siap pakai (template sudah terisi placeholder sah). */
    protected function kampanye(array $kontakIds = [], array $override = []): Kampanye
    {
        $kontakIds = array_values($kontakIds) ?: [$this->kontak()->id];

        return Kampanye::create(array_merge([
            'nama' => 'Kampanye Uji',
            'tujuan' => 'Menawarkan paket publikasi ke dinas terkait.',
            'paket_id' => $this->paket()->id,
            'templates' => ['penawaran' => 'Halo {sapaan} {nama}, {jabatan} di {instansi}. Paket {nama_paket} dari {nama_situs}: {manfaat_paket}. Balas STOP untuk berhenti.'],
            'kontak_ids' => $kontakIds,
            'status' => 'draft',
            'dibuat_oleh' => $this->editor()->id,
        ], $override));
    }

    /** Aktivasi lewat service (jalur nyata pembekuan snapshot + outbox). */
    protected function aktifkan(Kampanye $kampanye): void
    {
        app(WhatsappMarketingService::class)->activate($kampanye->id);
    }

    protected function expectsValidation(string $pesan, callable $fn): void
    {
        try {
            $fn();
        } catch (\Illuminate\Validation\ValidationException $e) {
            $semua = $e->errors() ? implode(' ', array_merge([], ...array_values($e->errors()))) : $e->getMessage();
            $this->assertStringContainsString($pesan, $semua, 'Pesan penolakan berbeda dari kontrak.');

            return;
        }

        $this->fail('Diharapkan ValidationException berisi: '.$pesan);
    }

    protected function penerimaAktif(Kontak $kontak): ?Penerima
    {
        return Penerima::where('kontak_id', $kontak->id)->where('status', 'aktif')->first();
    }
}
