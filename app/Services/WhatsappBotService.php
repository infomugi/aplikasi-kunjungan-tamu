<?php

namespace App\Services;

use App\Models\Content\Berita;
use App\Models\Content\BeritaGaleri;
use App\Models\Content\KategoriBerita;
use App\Models\Content\LaporanKategori;
use App\Models\Content\LaporanWarga;
use App\Models\Content\WhatsappBot;
use App\Models\Content\WhatsappChat;
use App\Models\Content\WhatsappPesan;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\Marketing\MarketingSibuk;
use App\Support\BahasaPercakapan;
use App\Support\GayaBahasaBot;
use App\Support\SkemaTersedia;
use App\Support\TautanPublik;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class WhatsappBotService
{
    public const GRUP_PENGATURAN = 'whatsapp';

    public const GRUP_OPENROUTER = 'openrouter';

    public const FIELD_DATA = [
        'nama', 'email', 'kategori', 'provinsi', 'kabupaten', 'kecamatan', 'desa',
        'judul', 'lokasi', 'tanggal_kejadian', 'kronologi',
    ];

    // Judul tidak wajib ditanyakan; bila kosong dibuat otomatis dari kronologi.
    public const FIELD_WAJIB = ['nama', 'kategori', 'lokasi', 'kronologi'];

    /**
     * Data yang dikumpulkan bot berita (5W+1H).
     */
    public const FIELD_DATA_BERITA = [
        'nama', 'judul', 'apa', 'siapa', 'kapan', 'di_mana', 'mengapa', 'bagaimana',
        'kronologi', 'lokasi', 'tanggal_kejadian', 'provinsi', 'kabupaten', 'kecamatan', 'desa',
    ];

    public const FIELD_WAJIB_BERITA = ['apa', 'siapa', 'kapan', 'di_mana', 'mengapa', 'bagaimana'];

    public const LABEL_FIELD_BERITA = [
        'apa' => 'Apa yang terjadi',
        'siapa' => 'Siapa yang terlibat',
        'kapan' => 'Kapan kejadiannya',
        'di_mana' => 'Di mana lokasinya',
        'mengapa' => 'Mengapa hal itu terjadi',
        'bagaimana' => 'Bagaimana proses kejadiannya',
    ];

    public const KATEGORI_BAWAAN = [
        'lalu-lintas' => 'Lalu Lintas & Kecelakaan',
        'bencana' => 'Bencana & Cuaca',
        'fasilitas' => 'Fasilitas Publik',
        'lingkungan' => 'Lingkungan & Sampah',
        'kriminal' => 'Kriminalitas',
        'kegiatan' => 'Kegiatan Warga',
        'lainnya' => 'Lainnya',
    ];

    public const PESAN_GAGAL_AI = 'Maaf, sistem kami sedang mengalami kendala teknis. Pesan Anda sudah kami terima. Silakan kirim ulang pesan Anda beberapa saat lagi.';

    // Acuan tanggal pelapor. Aplikasi berjalan di UTC, sedangkan warga
    // menuliskan tanggal menurut waktu Indonesia bagian barat.
    protected const ZONA_WAKTU = 'Asia/Jakarta';

    /**
     * Nilai yang dianggap belum diisi meskipun dikirim AI.
     */
    protected const NILAI_PLACEHOLDER = [
        '-', '--', 'n/a', 'na', 'null', 'none', 'belum', 'belum tahu', 'belum ada',
        'tidak tahu', 'tidak diketahui', 'tidak ada', 'tidak jelas', 'unknown',
    ];

    public const PESAN_GAGAL_LAPORAN = 'Maaf, laporan Anda belum dapat disimpan karena kendala teknis. Tim kami akan menindaklanjuti percakapan ini.';

    public const PESAN_GAGAL_SIARAN = 'Maaf, siaran pers belum dapat diterbitkan karena kendala teknis. Silakan coba lagi atau hubungi redaksi.';

    /**
     * Batas naskah siaran pers pada alur bot "siaran".
     */
    protected const SIARAN_MIN_NASKAH = 20;

    protected const SIARAN_MAX_NASKAH = 20000;

    public function __construct(
        protected EvolutionWhatsappService $evolution,
        protected OpenRouterService $openRouter,
        protected GeocodingService $geocoding,
        protected StorageService $storage,
        protected BeritaGeneratorService $beritaGenerator,
    ) {
    }

    /**
     * Nilai bawaan pengaturan bot, dipakai UI pengaturan dan pengujian.
     *
     * @return array<string, array{nilai: string, kelompok: string}>
     */
    public static function pengaturanBawaan(): array
    {
        return [
            'wa_bot_aktif' => ['nilai' => '0', 'kelompok' => self::GRUP_PENGATURAN],
            'wa_bot_pemicu' => ['nilai' => 'lapor', 'kelompok' => self::GRUP_PENGATURAN],
            'wa_bot_sapaan' => ['nilai' => self::sapaanBawaan(), 'kelompok' => self::GRUP_PENGATURAN],
            'wa_bot_system_prompt' => ['nilai' => self::systemPromptBawaan(), 'kelompok' => self::GRUP_PENGATURAN],
            'wa_bot_maks_riwayat' => ['nilai' => '16', 'kelompok' => self::GRUP_PENGATURAN],
            'wa_bot_timeout_jam' => ['nilai' => '24', 'kelompok' => self::GRUP_PENGATURAN],
            'openrouter_api_key' => ['nilai' => '', 'kelompok' => self::GRUP_OPENROUTER],
            'openrouter_model_chat' => ['nilai' => OpenRouterService::MODEL_CHAT_BAWAAN, 'kelompok' => self::GRUP_OPENROUTER],
            'openrouter_model_resume' => ['nilai' => OpenRouterService::MODEL_RESUME_BAWAAN, 'kelompok' => self::GRUP_OPENROUTER],
            'openrouter_temperature' => ['nilai' => '0.4', 'kelompok' => self::GRUP_OPENROUTER],
            'openrouter_max_tokens_chat' => ['nilai' => (string) OpenRouterService::MAX_TOKENS_CHAT_BAWAAN, 'kelompok' => self::GRUP_OPENROUTER],
            'openrouter_max_tokens_resume' => ['nilai' => (string) OpenRouterService::MAX_TOKENS_RESUME_BAWAAN, 'kelompok' => self::GRUP_OPENROUTER],
        ];
    }

    /**
     * Sapaan bawaan bot berita.
     */
    public static function sapaanBeritaBawaan(): string
    {
        $config = config('whatsapp_bot.bawaan.berita.sapaan');

        if (is_string($config) && trim($config) !== '') {
            return $config;
        }

        return <<<'TXT'
Selamat datang di kanal Berita Warga.

Silakan kirim informasi atau peristiwa yang layak diberitakan. Anda cukup menceritakan apa yang terjadi; tim redaksi akan melengkapi unsur 5W+1H (apa, siapa, kapan, di mana, mengapa, bagaimana).

Data yang Anda kirim akan diolah menjadi draf berita. Identitas Anda hanya digunakan untuk verifikasi dan tidak dipublikasikan tanpa izin.

Silakan tulis pesan Anda sekarang.
TXT;
    }

    /**
     * Prompt sistem bawaan bot berita.
     */
    public static function systemPromptBeritaBawaan(): string
    {
        $config = config('whatsapp_bot.bawaan.berita.system_prompt');

        if (is_string($config) && trim($config) !== '') {
            return $config;
        }

        return <<<'TXT'
Anda adalah asisten Bot Berita Warga yang membantu warga menyampaikan informasi peristiwa melalui WhatsApp.

Tugas Anda:
1. Jangan mengulang sapaan pembuka karena sistem sudah mengirim sapaan. Jika sumber sudah bercerita, beri konfirmasi singkat lalu lanjutkan ke unsur 5W+1H yang belum lengkap.
2. Kumpulkan unsur 5W+1H: apa yang terjadi, siapa yang terlibat, kapan kejadiannya, di mana lokasinya, mengapa hal itu terjadi, dan bagaimana prosesnya. Jangan menanyakan data lain.
3. Setelah cerita awal, tanyakan sekaligus semua unsur yang masih kosong dalam daftar singkat agar sumber dapat menjawab dalam satu pesan. Jangan menanyakan satu per satu.
4. Gunakan Bahasa Indonesia yang jelas, ringkas, dan ramah. Jangan menggunakan emoji.
5. Jangan mengarang atau mengisi data yang belum disampaikan sumber.
6. Periksa pesan terakhir sumber. Jangan menanyakan ulang unsur yang sudah jelas ada di pesan terakhir, walaupun belum tercantum pada "Data terkumpul".
7. Jika semua unsur 5W+1H sudah lengkap, buat satu ringkasan singkat dan minta satu konfirmasi akhir.
8. Jika sumber menyatakan setuju, benar, atau meminta berita dibuat, anggap konfirmasi selesai dan set "selesai" menjadi true.
9. Gambar yang dikirim sumber sudah diterima dan disimpan otomatis sebagai lampiran berita. Jangan mengarang isi gambar. Jika sumber membagikan shareloc, sistem sudah mengisi provinsi, kabupaten, kecamatan, desa, dan lokasi kejadian; jangan menanyakan ulang data wilayah tersebut.
TXT;
    }

    /**
     * Teks sapaan bawaan saat percakapan baru dimulai.
     */
    public static function sapaanBawaan(): string
    {
        return <<<'TXT'
Selamat datang di layanan Lapor Warga.

Silakan ceritakan peristiwa yang ingin Anda laporkan: apa yang terjadi, di mana lokasinya, kapan kejadiannya, dan siapa yang terlibat.

Data yang Anda kirim akan diolah menjadi laporan warga dan diteruskan ke redaksi. Identitas Anda hanya digunakan untuk verifikasi dan tidak akan dipublikasikan tanpa izin.

Silakan tulis pesan Anda sekarang.
TXT;
    }

    /**
     * Prompt sistem bawaan untuk asisten laporan.
     */
    public static function systemPromptBawaan(): string
    {
        return <<<'TXT'
Anda adalah asisten Lapor Warga yang membantu warga menyampaikan laporan peristiwa melalui WhatsApp.

Tugas Anda:
1. Jangan mengulang sapaan pembuka karena sistem sudah mengirim sapaan. Jika pelapor sudah bercerita, beri konfirmasi singkat lalu lanjutkan ke data yang belum lengkap.
2. Data wajib: nama pelapor, kategori, lokasi kejadian, dan kronologi. Jangan menanyakan data lain. Data lain boleh dicatat jika pelapor menyebutkannya, tetapi judul dibuat otomatis dari kronologi bila kosong.
3. Setelah cerita awal, tanyakan sekaligus semua data wajib yang masih kosong dalam daftar singkat agar pelapor dapat menjawab dalam satu pesan. Jangan menanyakan satu per satu dan jangan menanyakan data opsional yang tidak diperlukan.
4. Gunakan Bahasa Indonesia yang jelas, ringkas, dan ramah. Jangan menggunakan emoji.
5. Jangan mengarang atau mengisi data yang belum disampaikan pelapor.
6. Periksa pesan terakhir pelapor. Jangan menanyakan ulang data yang sudah jelas ada di pesan terakhir, walaupun belum tercantum pada "Data terkumpul".
7. Jika semua data wajib sudah lengkap, buat satu ringkasan singkat dan minta satu konfirmasi akhir. Jangan meminta konfirmasi berulang atau terpisah untuk lokasi, judul, dan kategori.
8. Jika pelapor menyatakan setuju, benar, atau meminta laporan dibuat, anggap konfirmasi selesai dan set "selesai" menjadi true.
9. Gambar yang dikirim pelapor sudah diterima dan disimpan otomatis sebagai lampiran laporan. Jangan mengarang isi gambar. Jika gambar tidak memiliki keterangan, minta penjelasan tertulis singkat. Jika pelapor membagikan shareloc, sistem sudah mengisi provinsi, kabupaten, kecamatan, desa, dan lokasi kejadian; jangan menanyakan ulang data wilayah tersebut.
TXT;
    }

    /**
     * Terima payload webhook Evolution API dan proses pesan yang relevan.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload): void
    {
        try {
            $event = strtolower(str_replace('_', '.', trim((string) ($payload['event'] ?? ''))));

            if ($event !== 'messages.upsert') {
                return;
            }

            $data = $payload['data'] ?? null;

            if (! is_array($data)) {
                return;
            }

            $daftar = array_is_list($data) ? $data : [$data];
            $sibuk = null;

            foreach ($daftar as $item) {
                if (! is_array($item)) {
                    continue;
                }

                try {
                    $this->prosesItemWebhook($item);
                } catch (MarketingSibuk $e) {
                    // Satu kontak marketing yang sedang dikunci tidak boleh
                    // menjatuhkan item lain pada payload yang sama: bot lapor,
                    // berita, dan siaran tetap diproses. Event marketing-nya
                    // dilempar ulang setelah loop agar antrean mencoba lagi.
                    $sibuk ??= $e;
                    Log::info('WhatsappBotService: item marketing ditunda karena percakapan sedang diproses.', [
                        'kontak' => $e->kontakId,
                    ]);
                }
            }

            if ($sibuk instanceof MarketingSibuk) {
                throw $sibuk;
            }
        } catch (\Throwable $e) {
            Log::error('WhatsappBotService handleWebhook gagal: ' . $e->getMessage(), [
                'event' => $payload['event'] ?? null,
            ]);
            throw $e;
        }
    }

    /**
     * Proses satu entri pesan dari payload webhook.
     *
     * @param  array<string, mixed>  $item
     */
    protected function prosesItemWebhook(array $item): void
    {
        $key = $item['key'] ?? null;

        if (! is_array($key) || ! empty($key['fromMe'])) {
            return;
        }

        $remoteJid = trim((string) ($key['remoteJid'] ?? ''));

        if ($remoteJid === '') {
            return;
        }

        $remoteJidKecil = strtolower($remoteJid);

        if (str_ends_with($remoteJidKecil, '@g.us')
            || str_contains($remoteJidKecil, 'broadcast')
            || str_contains($remoteJidKecil, '@newsletter')
        ) {
            return;
        }

        // WhatsApp baru memakai JID @lid untuk sebagian pengguna. Gunakan PN
        // alternatif bila tersedia; selain itu lewati agar tidak salah nomor.
        if (str_ends_with($remoteJidKecil, '@lid')) {
            $alternatif = trim((string) ($key['remoteJidAlt'] ?? $key['senderPn'] ?? ''));

            if ($alternatif === '') {
                return;
            }

            $remoteJid = $alternatif;
        }

        $pesan = $item['message'] ?? null;

        if (! is_array($pesan)) {
            return;
        }

        $pesan = $this->pesanEfektif($pesan);
        $teks = $this->ekstrakTeksPesan($pesan);

        if ($teks === '') {
            return;
        }

        $nomor = $this->nomorDariJid($remoteJid);

        if ($nomor === '') {
            return;
        }

        $nama = trim((string) ($item['pushName'] ?? ''));
        $waMessageId = isset($key['id']) && is_string($key['id']) ? trim($key['id']) : null;

        $this->handlePesanMasuk(
            $nomor,
            $nama,
            $teks,
            $waMessageId ?: null,
            $item,
            $this->ekstrakLokasiPesan($pesan)
        );
    }

    /**
     * Buka wrapper pesan WhatsApp (ephemeral/view once) agar isi media terbaca.
     *
     * @param  array<string, mixed>  $pesan
     * @return array<string, mixed>
     */
    protected function pesanEfektif(array $pesan): array
    {
        foreach (['ephemeralMessage', 'viewOnceMessage', 'viewOnceMessageV2', 'viewOnceMessageV2Extension', 'documentWithCaptionMessage'] as $wrapper) {
            $isi = $pesan[$wrapper]['message'] ?? null;

            if (is_array($isi)) {
                return $this->pesanEfektif($isi);
            }
        }

        return $pesan;
    }

    /**
     * Ambil koordinat shareloc dari pesan WhatsApp.
     *
     * @param  array<string, mixed>  $pesan
     * @return array{lat: float, lng: float, nama: string, alamat: string}|null
     */
    protected function ekstrakLokasiPesan(array $pesan): ?array
    {
        $lokasi = $pesan['locationMessage'] ?? $pesan['liveLocationMessage'] ?? null;

        if (! is_array($lokasi)) {
            return null;
        }

        $lat = $lokasi['degreesLatitude'] ?? $lokasi['latitude'] ?? null;
        $lng = $lokasi['degreesLongitude'] ?? $lokasi['longitude'] ?? null;

        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }

        $lat = (float) $lat;
        $lng = (float) $lng;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
            'nama' => mb_substr(trim((string) ($lokasi['name'] ?? '')), 0, 150),
            'alamat' => mb_substr(trim((string) ($lokasi['address'] ?? '')), 0, 250),
        ];
    }

    /**
     * Ambil teks dari berbagai bentuk pesan WhatsApp.
     *
     * @param  array<string, mixed>  $pesan
     */
    protected function ekstrakTeksPesan(array $pesan): string
    {
        $pesan = $this->pesanEfektif($pesan);

        $kandidat = [
            $pesan['conversation'] ?? null,
            $pesan['extendedTextMessage']['text'] ?? null,
            $pesan['imageMessage']['caption'] ?? null,
            $pesan['videoMessage']['caption'] ?? null,
            $pesan['documentMessage']['caption'] ?? null,
            // Klik tombol balasan template mengirim id tombol (mis. "siaran:konfirmasi");
            // id diprioritaskan agar perintah sistem tidak tertukar dengan label tampilan.
            $pesan['buttonsResponseMessage']['selectedButtonId'] ?? null,
            $pesan['templateButtonReplyMessage']['selectedId'] ?? null,
            $pesan['listResponseMessage']['singleSelectReply']['selectedRowId'] ?? null,
            $pesan['buttonsResponseMessage']['selectedDisplayText'] ?? null,
            $pesan['templateButtonReplyMessage']['selectedDisplayText'] ?? null,
            $pesan['listResponseMessage']['title'] ?? null,
        ];

        foreach ($kandidat as $teks) {
            if (is_string($teks) && trim($teks) !== '') {
                return trim($teks);
            }
        }

        // Media tanpa teks tetap diteruskan agar bot meminta penjelasan tertulis
        // dan percakapan tidak berhenti tanpa balasan.
        if (isset($pesan['imageMessage'])) {
            return '[Pelapor mengirim gambar tanpa teks.]';
        }

        if (isset($pesan['videoMessage'])) {
            return '[Pelapor mengirim video tanpa teks.]';
        }

        if (isset($pesan['documentMessage'])) {
            $namaBerkas = trim((string) ($pesan['documentMessage']['fileName'] ?? ''));

            return '[Pelapor mengirim dokumen'
                . ($namaBerkas !== '' ? ' ' . mb_substr($namaBerkas, 0, 80) : '')
                . ' tanpa teks.]';
        }

        if (isset($pesan['audioMessage'])) {
            return '[Pelapor mengirim pesan suara tanpa teks.]';
        }

        if (isset($pesan['stickerMessage'])) {
            return '[Pelapor mengirim stiker.]';
        }

        if (isset($pesan['locationMessage']) || isset($pesan['liveLocationMessage'])) {
            return '[Pelapor membagikan lokasi.]';
        }

        return '';
    }

    /**
     * Normalisasi remoteJid menjadi nomor WhatsApp.
     */
    protected function nomorDariJid(string $remoteJid): string
    {
        $bagian = explode('@', $remoteJid)[0];
        $bagian = explode(':', $bagian)[0];
        $nomor = $this->evolution->formatNomor($bagian);

        return strlen($nomor) >= 8 ? $nomor : '';
    }

    /**
     * Tangani satu pesan masuk, mulai percakapan baru bila perlu.
     *
     * @param  array<string, mixed>|null  $itemWebhook  Objek pesan Evolution lengkap (untuk unduh media)
     * @param  array{lat: float, lng: float, nama: string, alamat: string}|null  $lokasi
     */
    public function handlePesanMasuk(
        string $nomor,
        string $nama,
        string $teks,
        ?string $waMessageId = null,
        ?array $itemWebhook = null,
        ?array $lokasi = null
    ): ?WhatsappChat {
        $nomor = $this->evolution->formatNomor($nomor);
        $teks = trim($teks);

        if ($nomor === '' || $teks === '') {
            return null;
        }

        if ($waMessageId !== null && $waMessageId !== '') {
            $sudahAda = WhatsappPesan::query()->where('wa_message_id', $waMessageId)->exists();

            if ($sudahAda) {
                return null;
            }
        }

        // Modul marketing boleh belum terpasang di basis data ini (deployment
        // tanpa `artisan migrate`). Kegagalan membaca tabelnya tidak boleh
        // membisukan bot lapor/berita/siaran: lewati, jangan hentikan pesan.
        try {
            if (app(\App\Services\Marketing\MarketingInbound::class)->handle($nomor, $teks, $waMessageId, $itemWebhook, $this)) {
                return null;
            }
        } catch (QueryException $e) {
            if (! SkemaTersedia::tabelBelumAda($e)) {
                throw $e;
            }

            Log::warning('Router marketing dilewati: tabel modul belum ada di basis data ini.', [
                'penyebab' => Str::limit($e->getMessage(), 160),
            ]);
        }

        if (! $this->botAktifGlobal()) {
            return null;
        }

        // Batasi giliran per nomor agar biaya OpenRouter tidak dieksploitasi.
        $kunciBatas = 'wa-bot:pesan:' . hash('sha256', $nomor);

        if (RateLimiter::tooManyAttempts($kunciBatas, 60)) {
            Log::warning('Bot WhatsApp: batas pesan per nomor terlampaui.', [
                'nomor_hash' => substr($kunciBatas, -16),
            ]);

            return null;
        }

        RateLimiter::hit($kunciBatas, 3600);

        $pesanMentah = is_array($itemWebhook['message'] ?? null)
            ? $this->pesanEfektif($itemWebhook['message'])
            : [];
        $lokasi = $lokasi ?? $this->ekstrakLokasiPesan($pesanMentah);
        $tipePesan = $this->pesanBerisiGambar($pesanMentah)
            ? 'gambar'
            : ($lokasi !== null ? 'lokasi' : 'teks');

        $chat = null;
        $pemicu = $this->cocokkanPemicuBot($teks);

        // Perintah eksklusif bot siaran pers: bila bot siaran tidak aktif,
        // jangan biarkan bot lain menjawab dan salah menerbitkan konten.
        if ($pemicu === null && $this->polaKonfirmasiSiaran($teks)) {
            return null;
        }

        $teksSetelahPemicu = $pemicu['sisa'] ?? null;

        if ($pemicu !== null) {
            $bot = $pemicu['bot'];

            if (! $bot->aktif) {
                return null;
            }

            $chat = $this->chatAktif($nomor, $bot->id);
        } else {
            $chat = $this->chatAktif($nomor);
            $bot = $chat !== null ? $this->botUntukChat($chat) : null;
        }

        if ($bot === null || $bot->adalahMarketing()) {
            return null;
        }

        if (! $bot->aktif) {
            return null;
        }

        // Bot siaran pers memakai alur deterministik tanpa AI. Jangan pernah
        // memanggil OpenRouter untuk tipe ini agar tetap berjalan saat API
        // key kosong atau layanan AI sedang gangguan.
        if ($bot->adalahSiaran()) {
            return $this->handlePesanSiaran(
                $nomor,
                $nama,
                $teks,
                $waMessageId,
                $itemWebhook,
                $lokasi,
                $bot,
                $pemicu,
                $teksSetelahPemicu
            );
        }

        if ($chat === null) {
            if ($pemicu === null) {
                return null;
            }

            $chat = WhatsappChat::create([
                'nomor_whatsapp' => $nomor,
                'bot_id' => $bot->id,
                'nama_kontak' => $nama !== '' ? mb_substr($nama, 0, 100) : null,
                'push_name' => $nama !== '' ? mb_substr($nama, 0, 100) : null,
                'status' => WhatsappChat::STATUS_AKTIF,
                'bot_aktif' => true,
                'data_terkumpul' => [],
                'terakhir_pesan_pada' => now(),
            ]);

            $pesanMasuk = $this->simpanPesan(
                $chat,
                WhatsappPesan::ARAH_MASUK,
                $teks,
                $waMessageId,
                null,
                $tipePesan
            );

            if ($pesanMasuk === null) {
                return null;
            }

            $media = $this->prosesMediaMasuk($chat, $pesanMentah, $itemWebhook, $lokasi);
            $this->terapkanMediaMasuk($chat, $pesanMasuk, $media);

            $sapaan = $this->sapaanBot($bot);
            $this->kirimPesan($chat, $sapaan);

            // Pemicu tanpa detail cukup dibalas sapaan. AI baru dipanggil saat
            // pelapor mengirim cerita, sehingga tidak ada dua balasan sekaligus.
            if ($teksSetelahPemicu === '' || $teksSetelahPemicu === null) {
                return $chat->fresh();
            }

            $teksAi = $this->gabungTeksMedia($teksSetelahPemicu, $media);
        } else {
            if (! empty($chat->bot_id) && $chat->bot_id !== $bot->id) {
                return null;
            }

            if (empty($chat->bot_id)) {
                $chat->forceFill(['bot_id' => $bot->id])->save();
            }

            $pesanMasuk = $this->simpanPesan(
                $chat,
                WhatsappPesan::ARAH_MASUK,
                $teks,
                $waMessageId,
                null,
                $tipePesan
            );

            if ($pesanMasuk === null) {
                return null;
            }

            $perubahan = [
                'terakhir_pesan_pada' => now(),
                'push_name' => $nama !== '' ? mb_substr($nama, 0, 100) : $chat->push_name,
                'nama_kontak' => $chat->nama_kontak ?: ($nama !== '' ? mb_substr($nama, 0, 100) : null),
            ];
            $chat->forceFill($perubahan)->save();

            if ($this->adalahBatal($teks)) {
                $chat->forceFill([
                    'status' => WhatsappChat::STATUS_DITUTUP,
                    'bot_aktif' => false,
                    'terakhir_pesan_pada' => now(),
                ])->save();

                $this->kirimPesan(
                    $chat,
                    'Baik, percakapan dibatalkan dan tidak ada data yang dibuat. '
                    . 'Kirim "' . $this->kataPemicuUtama($bot) . '" kapan saja jika ingin memulai lagi.'
                );

                return $chat->fresh();
            }

            // Media tetap disimpan walaupun bot sedang dijeda admin.
            $media = $this->prosesMediaMasuk($chat, $pesanMentah, $itemWebhook, $lokasi);
            $this->terapkanMediaMasuk($chat, $pesanMasuk, $media);

            if (! $chat->bot_aktif) {
                return $chat->fresh();
            }

            // Mengirim ulang keyword pada percakapan yang sama hanya menampilkan
            // sapaan, bukan dikirim ke AI sebagai isi percakapan.
            if ($pemicu !== null && ($teksSetelahPemicu === '' || $teksSetelahPemicu === null)) {
                $this->kirimPesan($chat, $this->sapaanBot($bot));

                return $chat->fresh();
            }

            $teksDasar = ($teksSetelahPemicu !== null && $teksSetelahPemicu !== '') ? $teksSetelahPemicu : $teks;
            $teksAi = $this->gabungTeksMedia($teksDasar, $media);
        }

        $this->prosesAi($chat->fresh(), $teksAi, $pesanMasuk, $bot);

        return $chat->fresh();
    }

    /**
     * Apakah pesan berisi gambar (foto biasa atau dokumen bertipe gambar).
     *
     * WhatsApp sering mengirim foto "HD" sebagai documentMessage; keduanya
     * harus diperlakukan sebagai lampiran gambar agar bot tetap membalas.
     *
     * @param  array<string, mixed>  $pesan
     */
    protected function pesanBerisiGambar(array $pesan): bool
    {
        if (isset($pesan['imageMessage'])) {
            return true;
        }

        $dokumen = $pesan['documentMessage'] ?? null;

        if (! is_array($dokumen)) {
            return false;
        }

        $mime = strtolower((string) ($dokumen['mimetype'] ?? ''));
        $nama = strtolower((string) ($dokumen['fileName'] ?? ''));

        return str_starts_with($mime, 'image/')
            || preg_match('/\.(jpe?g|png|webp|heic|heif|gif)$/i', $nama) === 1;
    }

    /**
     * Proses shareloc dan gambar pada pesan masuk.
     *
     * @param  array<string, mixed>  $pesan
     * @param  array<string, mixed>|null  $itemWebhook
     * @param  array{lat: float, lng: float, nama: string, alamat: string}|null  $lokasi
     * @return array{tipe: string, data: array<string, mixed>, payload: array<string, mixed>, catatan: string}
     */
    protected function prosesMediaMasuk(
        WhatsappChat $chat,
        array $pesan,
        ?array $itemWebhook,
        ?array $lokasi
    ): array {
        $data = [];
        $payload = [];
        $catatan = [];
        $tipe = 'teks';
        $dataLama = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];

        if ($lokasi !== null) {
            $tipe = 'lokasi';

            try {
                $geo = $this->geocoding->reverse($lokasi['lat'], $lokasi['lng']);
            } catch (\Throwable $e) {
                Log::warning('Bot WhatsApp: reverse geocoding gagal: ' . $e->getMessage());
                $geo = [];
            }

            $alamat = trim((string) ($geo['alamat'] ?? ''));

            if ($alamat === '') {
                $alamat = trim(($lokasi['nama'] ?? '') . ' ' . ($lokasi['alamat'] ?? ''));
            }

            if ($alamat === '') {
                $alamat = 'Titik shareloc ' . $lokasi['lat'] . ', ' . $lokasi['lng'];
            }

            foreach (['provinsi', 'kabupaten', 'kecamatan', 'desa'] as $field) {
                $nilai = trim((string) ($geo[$field] ?? ''));

                if ($nilai !== '') {
                    $data[$field] = $nilai;
                }
            }

            $data['lokasi_peta'] = [
                'lat' => $lokasi['lat'],
                'lng' => $lokasi['lng'],
                'alamat' => mb_substr($alamat, 0, 250),
            ];

            // Jangan menimpa alamat/patokan yang sudah ditulis pelapor.
            if (trim((string) ($dataLama['lokasi'] ?? '')) === '') {
                $data['lokasi'] = mb_substr($alamat, 0, 200);
            }

            $payload['lokasi'] = $data['lokasi_peta'];
            $catatan[] = $this->catatanLokasi($geo, $alamat);
        }

        if ($this->pesanBerisiGambar($pesan)) {
            $tipe = 'gambar';

            // Seragamkan foto yang dikirim sebagai dokumen agar pemroses
            // unduhan/base64 yang sudah ada tetap dipakai.
            $pesanGambar = $pesan;

            if (! isset($pesanGambar['imageMessage']) && isset($pesan['documentMessage'])) {
                $pesanGambar['imageMessage'] = $pesan['documentMessage'];
            }

            $gambar = $this->simpanGambarPesan($pesanGambar, $itemWebhook);

            if ($gambar['success'] && $gambar['path'] !== null) {
                $paths = is_array($dataLama['foto_paths'] ?? null) ? $dataLama['foto_paths'] : [];
                $paths = array_values(array_unique(array_filter(array_map('strval', $paths))));

                if (! in_array($gambar['path'], $paths, true)) {
                    $paths[] = $gambar['path'];
                }

                $data['foto_paths'] = array_slice($paths, 0, 10);

                if (trim((string) ($dataLama['foto_path'] ?? '')) === '') {
                    $data['foto_path'] = $gambar['path'];
                }

                $payload['media_path'] = $gambar['path'];
                $catatan[] = 'Gambar sudah diterima dan disimpan sebagai lampiran laporan. Jangan mengarang isi gambar.';
            } else {
                $payload['media_error'] = $gambar['message'];
                $catatan[] = 'Gambar pelapor gagal disimpan. Minta maaf singkat dan minta pelapor mengirim ulang gambar atau menjelaskan secara tertulis.';
            }
        }

        return [
            'tipe' => $tipe,
            'data' => $data,
            'payload' => $payload,
            'catatan' => implode(' ', array_filter($catatan)),
        ];
    }

    /**
     * Unduh dan simpan satu gambar dari pesan WhatsApp.
     *
     * @param  array<string, mixed>  $pesan
     * @param  array<string, mixed>|null  $itemWebhook
     * @return array{success: bool, path: string|null, message: string}
     */
    protected function simpanGambarPesan(array $pesan, ?array $itemWebhook): array
    {
        $gambar = is_array($pesan['imageMessage'] ?? null) ? $pesan['imageMessage'] : [];
        $base64 = $gambar['base64'] ?? $pesan['base64'] ?? null;
        $mime = (string) ($gambar['mimetype'] ?? '');

        if (! is_string($base64) || trim($base64) === '') {
            $mediaUrl = $gambar['mediaUrl'] ?? $pesan['mediaUrl'] ?? null;

            if (is_string($mediaUrl) && preg_match('#^https?://#i', $mediaUrl)) {
                try {
                    $response = Http::timeout(20)->get($mediaUrl);

                    if ($response->successful()) {
                        $isi = $response->body();

                        if ($isi !== '' && strlen($isi) <= 8 * 1024 * 1024) {
                            $base64 = base64_encode($isi);
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('Bot WhatsApp: gagal mengunduh mediaUrl gambar: ' . $e->getMessage());
                }
            }
        }

        if ((! is_string($base64) || trim($base64) === '') && $itemWebhook !== null) {
            $hasil = $this->evolution->getBase64FromMediaMessage($itemWebhook);

            if ($hasil['success'] && is_string($hasil['base64']) && $hasil['base64'] !== '') {
                $base64 = $hasil['base64'];
                $mime = $hasil['mimetype'] !== '' ? $hasil['mimetype'] : $mime;
            } else {
                Log::warning('Bot WhatsApp: gagal mengambil gambar dari Evolution API.', [
                    'pesan' => $hasil['message'],
                ]);
            }
        }

        if (! is_string($base64) || trim($base64) === '') {
            return [
                'success' => false,
                'path' => null,
                'message' => 'Gambar tidak dapat diunduh dari WhatsApp.',
            ];
        }

        try {
            $path = $this->storage->simpanGambarBase64($base64, $mime, 'lapor-warga');

            return [
                'success' => true,
                'path' => $path,
                'message' => 'Gambar berhasil disimpan.',
            ];
        } catch (\Throwable $e) {
            Log::warning('Bot WhatsApp: gagal menyimpan gambar: ' . $e->getMessage());

            return [
                'success' => false,
                'path' => null,
                'message' => 'Gambar gagal disimpan.',
            ];
        }
    }

    /**
     * Simpan data hasil shareloc/gambar ke chat dan payload pesan.
     *
     * @param  array{tipe: string, data: array<string, mixed>, payload: array<string, mixed>, catatan: string}  $media
     */
    protected function terapkanMediaMasuk(WhatsappChat $chat, ?WhatsappPesan $pesanMasuk, array $media): void
    {
        if ($media['data'] !== []) {
            // Beberapa gambar bisa tiba hampir bersamaan. Kunci baris chat dan
            // gabungkan foto_paths agar unggahan paralel tidak saling menimpa
            // (kasus nyata: 4 gambar terkirim, hanya 1 yang tersimpan).
            DB::transaction(function () use ($chat, $media) {
                $terkunci = WhatsappChat::query()->whereKey($chat->id)->lockForUpdate()->first();
                $target = $terkunci ?? $chat;
                $dataLama = is_array($target->data_terkumpul) ? $target->data_terkumpul : [];
                $dataBaru = array_merge($dataLama, $media['data']);

                $paths = array_values(array_unique(array_filter(array_map('strval', array_merge(
                    is_array($dataLama['foto_paths'] ?? null) ? $dataLama['foto_paths'] : [],
                    is_array($media['data']['foto_paths'] ?? null) ? $media['data']['foto_paths'] : []
                )))));

                if ($paths !== []) {
                    $dataBaru['foto_paths'] = array_slice($paths, 0, 10);
                }

                if (trim((string) ($dataLama['foto_path'] ?? '')) === ''
                    && trim((string) ($media['data']['foto_path'] ?? '')) !== '') {
                    $dataBaru['foto_path'] = $media['data']['foto_path'];
                }

                $target->forceFill([
                    'data_terkumpul' => $dataBaru,
                    'terakhir_pesan_pada' => now(),
                ])->save();
            });

            $chat->refresh();
        }

        if ($pesanMasuk !== null && ($media['payload'] !== [] || $media['tipe'] !== 'teks')) {
            $payloadLama = is_array($pesanMasuk->payload) ? $pesanMasuk->payload : [];
            $pesanMasuk->forceFill([
                'tipe' => $media['tipe'],
                'payload' => array_merge($payloadLama, $media['payload']),
            ])->save();
        }
    }

    /**
     * Tambahkan catatan sistem tentang media ke teks yang dikirim ke AI.
     *
     * @param  array{catatan: string}  $media
     */
    protected function gabungTeksMedia(string $teks, array $media): string
    {
        $catatan = trim((string) ($media['catatan'] ?? ''));

        return $catatan === ''
            ? $teks
            : $teks . "\n\n[Catatan sistem: " . $catatan . ']';
    }

    /**
     * Catatan lokasi untuk AI agar tidak menanyakan ulang wilayah.
     *
     * @param  array<string, mixed>  $geo
     */
    protected function catatanLokasi(array $geo, string $alamat): string
    {
        $bagian = array_filter([
            $alamat !== '' ? 'Alamat: ' . $alamat : '',
            trim((string) ($geo['provinsi'] ?? '')) !== '' ? 'Provinsi: ' . $geo['provinsi'] : '',
            trim((string) ($geo['kabupaten'] ?? '')) !== '' ? 'Kabupaten/Kota: ' . $geo['kabupaten'] : '',
            trim((string) ($geo['kecamatan'] ?? '')) !== '' ? 'Kecamatan: ' . $geo['kecamatan'] : '',
            trim((string) ($geo['desa'] ?? '')) !== '' ? 'Desa/Kelurahan: ' . $geo['desa'] : '',
        ]);

        $awal = 'Pelapor membagikan lokasi. ' . implode('; ', $bagian) . '.';

        if ((bool) ($geo['lengkap'] ?? false)) {
            return $awal . ' Data wilayah sudah tersimpan; jangan menanyakan ulang.';
        }

        return $awal . ' Beberapa data wilayah belum terbaca. Jangan menanyakan ulang data yang sudah ada; bila perlu, minta pelapor menuliskan patokan alamat.';
    }

    /**
     * Jalankan satu giliran AI dan kirim balasannya.
     */
    protected function prosesAi(WhatsappChat $chat, string $teksPengguna, ?WhatsappPesan $pesanSaatIni = null, ?WhatsappBot $bot = null): void
    {
        $bot = $bot ?: $this->botUntukChat($chat);

        if ($bot === null) {
            return;
        }

        $teksPengguna = trim($teksPengguna) !== ''
            ? trim($teksPengguna)
            : ($bot->adalahBerita() ? 'Saya ingin mengirim informasi berita.' : 'Saya ingin membuat laporan.');

        $messages = array_merge(
            [['role' => 'system', 'content' => $this->susunSystemPrompt($chat, $bot)]],
            $this->riwayatPercakapan($chat, $pesanSaatIni, $bot),
            [['role' => 'user', 'content' => $teksPengguna]]
        );

        $hasil = $this->openRouter->chatJson($messages, [
            'model' => $this->modelChatBot($bot),
            'max_tokens' => $this->openRouter->getMaxTokensChat(),
        ]);

        if (! $hasil['success'] || ! is_array($hasil['data'])) {
            Log::warning('Bot WhatsApp gagal memproses AI', [
                'chat_id' => $chat->id,
                'bot' => $bot->kunci,
                'pesan' => $hasil['message'],
            ]);

            $this->kirimPesan($chat, self::PESAN_GAGAL_AI);

            return;
        }

        $balasanMentah = $hasil['data']['balasan'] ?? null;
        $balasan = is_string($balasanMentah) ? trim($balasanMentah) : '';
        $dataAi = is_array($hasil['data']['data'] ?? null) ? $hasil['data']['data'] : [];
        $selesai = filter_var($hasil['data']['selesai'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $resume = $hasil['data']['resume'] ?? null;
        $resume = is_string($resume) && trim($resume) !== '' ? trim($resume) : null;

        $dataSebelumnya = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];
        $dataGabungan = $this->gabungData($chat, $dataAi, $bot);
        $dataGabungan = $this->pertahankanDataSistem($chat, $dataGabungan);
        $kurang = $this->fieldBelumLengkap($dataGabungan, $bot);

        // Bila seluruh data wajib sudah lengkap sebelum pesan ini dan pelapor
        // menyatakan setuju, selesaikan tanpa menunggu AI meminta konfirmasi
        // tambahan. Ini mencegah percakapan berputar pada pertanyaan berulang.
        $dataSebelumnyaLengkap = $this->fieldBelumLengkap($dataSebelumnya, $bot) === [];
        $perintahBuat = $this->adalahPerintahBuat($teksPengguna);

        if (! $selesai
            && $kurang === []
            && $dataSebelumnya !== []
            && $this->adalahKonfirmasi($teksPengguna)
            && ($dataSebelumnyaLengkap || $perintahBuat)
        ) {
            $selesai = true;
            $resume = $resume ?? ($bot->adalahBerita()
                ? $this->susunRingkasanBerita($dataGabungan)
                : $this->susunResume($dataGabungan));
            $balasan = $balasan !== '' ? $balasan : ($bot->adalahBerita()
                ? 'Baik, saya susun draf beritanya sekarang.'
                : 'Baik, saya buatkan laporannya sekarang.');
        }

        $chat->forceFill([
            'data_terkumpul' => $dataGabungan,
            'terakhir_pesan_pada' => now(),
        ]);

        if ($resume !== null) {
            $chat->resume = $resume;
        }

        $chat->save();

        if ($balasan === '') {
            $balasan = 'Baik, sudah saya catat. Boleh dijelaskan sedikit lagi?';
        }

        if ($selesai) {
            if ($kurang !== []) {
                // Jangan meneruskan klaim AI bahwa data sudah dibuat ketika
                // unsur wajib ternyata masih kurang.
                $this->kirimPertanyaanDataKurang($chat, $kurang, $teksPengguna, $bot);

                return;
            }

            if ($bot->adalahBerita()) {
                $hasilBerita = $this->buatBeritaDariChat($chat->fresh(), $bot);

                if (! $hasilBerita['success']) {
                    $this->kirimPesan($chat, $hasilBerita['message']);

                    return;
                }

                $berita = $hasilBerita['berita'] ?? null;

                if ($berita instanceof Berita && ! $berita->wasRecentlyCreated) {
                    $this->kirimPesan($chat, $hasilBerita['message']);
                }

                return;
            }

            $hasilLaporan = $this->buatLaporanDariChat($chat->fresh(), $bot);

            if (! $hasilLaporan['success']) {
                $this->kirimPesan($chat, $hasilLaporan['message']);

                return;
            }

            // Laporan baru sudah dikonfirmasi di dalam buatLaporanDariChat().
            // Bila laporan ternyata sudah ada (mis. pesan ganda), tetap beri
            // tahu nomornya agar pelapor tidak menerima percakapan yang diam.
            $laporan = $hasilLaporan['laporan'] ?? null;

            if ($laporan instanceof LaporanWarga && ! $laporan->wasRecentlyCreated) {
                $this->kirimPesan($chat, $hasilLaporan['message']);
            }

            return;
        }

        // Saat masih ada data wajib yang kosong, gunakan daftar pertanyaan
        // deterministik agar AI tidak menanyakan field opsional berulang kali.
        if ($kurang !== []) {
            $this->kirimPertanyaanDataKurang($chat, $kurang, $teksPengguna, $bot);

            return;
        }

        // Semua data wajib lengkap: pastikan balasan AI benar-benar meminta
        // konfirmasi, bukan mengklaim data sudah dibuat.
        if (! $this->balasanKonfirmasiValid($balasan, $bot)) {
            $balasan = $this->pesanRingkasanKonfirmasi($dataGabungan, $bot);
        }

        $this->kirimPesan($chat, $balasan);
    }

    /**
     * Pesan daftar data wajib yang masih kosong.
     *
     * @param  array<int, string>  $kurang
     */
    protected function pesanDataKurang(WhatsappChat $chat, array $kurang, ?WhatsappBot $bot = null): string
    {
        $label = [
            'nama pelapor' => 'Nama pelapor',
            'kategori laporan' => 'Kategori laporan (lalu-lintas, bencana, fasilitas, lingkungan, kriminal, kegiatan, lainnya)',
            'lokasi kejadian' => 'Lokasi kejadian (alamat atau patokan)',
            'kronologi kejadian' => 'Kronologi kejadian (apa yang terjadi)',
        ];

        $baris = [];

        foreach (array_values($kurang) as $i => $item) {
            $teks = ($bot?->adalahBerita() ?? false)
                ? ucfirst((string) $item)
                : ($label[$item] ?? ucfirst($item));

            $baris[] = ($i + 1) . '. ' . $teks;
        }

        $nama = trim((string) (($chat->data_terkumpul['nama'] ?? '') ?: ''));
        $awal = $nama !== '' ? 'Terima kasih, ' . $nama . '.' : 'Terima kasih.';
        $tujuan = ($bot?->adalahBerita() ?? false) ? 'berita dapat disusun' : 'laporan dapat diproses';

        return $awal . ' Mohon lengkapi data berikut agar ' . $tujuan . ':'
            . "\n" . implode("\n", $baris)
            . "\n\nSilakan jawab dalam satu pesan.";
    }

    /**
     * Kirim daftar data kurang, dengan catatan khusus untuk pesan media.
     *
     * @param  array<int, string>  $kurang
     */
    protected function kirimPertanyaanDataKurang(WhatsappChat $chat, array $kurang, string $teksPengguna, ?WhatsappBot $bot = null): void
    {
        $pesan = $this->pesanDataKurang($chat, $kurang, $bot);
        $teksAwal = trim($teksPengguna);
        $catatan = '';
        $jenis = ($bot?->adalahBerita() ?? false) ? 'berita' : 'laporan';

        if (str_starts_with($teksAwal, '[Pelapor mengirim gambar')) {
            $catatan = 'Gambar sudah kami terima dan simpan sebagai lampiran ' . $jenis . '.';
        } elseif (str_starts_with($teksAwal, '[Pelapor membagikan lokasi')) {
            $catatan = 'Lokasi sudah kami terima.';
        } elseif (str_starts_with($teksAwal, '[Pelapor mengirim')) {
            $catatan = 'Isi media belum dapat dibaca.';
        }

        if ($catatan !== '') {
            $pesan = $catatan . "\n\n" . $pesan;
        }

        $this->kirimPesan($chat, $pesan);
    }

    /**
     * Balasan AI hanya dipakai jika meminta konfirmasi dan tidak mengklaim
     * data sudah dibuat.
     */
    protected function balasanKonfirmasiValid(string $balasan, ?WhatsappBot $bot = null): bool
    {
        $balasan = trim($balasan);

        if ($balasan === '' || ! str_contains($balasan, '?')) {
            return false;
        }

        $jenis = ($bot?->adalahBerita() ?? false) ? 'berita' : 'laporan';

        return preg_match('/' . $jenis . '.*(berhasil|telah|sudah).*(dibuat|disimpan|diterima)/iu', $balasan) !== 1;
    }

    /**
     * Ringkasan konfirmasi deterministik saat semua data wajib sudah lengkap.
     *
     * @param  array<string, mixed>  $data
     */
    protected function pesanRingkasanKonfirmasi(array $data, ?WhatsappBot $bot = null): string
    {
        if (trim((string) ($data['judul'] ?? '')) === '') {
            $dasarJudul = ($bot?->adalahBerita() ?? false)
                ? (string) ($data['apa'] ?? $data['kronologi'] ?? '')
                : (string) ($data['kronologi'] ?? '');
            $data['judul'] = $this->judulDariKronologi($dasarJudul);
        }

        if (! ($bot?->adalahBerita() ?? false)) {
            return $this->susunResume($data)
                . "\n\nApakah data di atas sudah benar? Balas \"ya\" untuk membuat laporan.";
        }

        $baris = ['Ringkasan berita:', 'Judul: ' . $data['judul']];

        foreach (self::LABEL_FIELD_BERITA as $field => $label) {
            $nilai = trim((string) ($data[$field] ?? ''));

            if ($nilai !== '') {
                $baris[] = $label . ': ' . mb_substr($nilai, 0, 300);
            }
        }

        $baris[] = '';
        $baris[] = 'Apakah data di atas sudah benar? Balas "ya" untuk membuat draf berita.';

        return implode("\n", $baris);
    }

    /**
     * Susun riwayat percakapan terakhir untuk konteks AI.
     *
     * @return array<int, array{role: string, content: string}>
     */
    protected function riwayatPercakapan(WhatsappChat $chat, ?WhatsappPesan $pesanSaatIni = null, ?WhatsappBot $bot = null): array
    {
        $maks = max(1, (int) ($bot?->maks_riwayat ?: $this->nilaiPengaturan('wa_bot_maks_riwayat', '16')));

        $query = WhatsappPesan::query()->where('chat_id', $chat->id);

        if ($pesanSaatIni !== null) {
            $query->where('id', '!=', $pesanSaatIni->id);
        }

        return $query->orderByDesc('dibuat_pada')
            ->limit($maks)
            ->get()
            ->reverse()
            ->map(function (WhatsappPesan $pesan) {
                return [
                    'role' => $pesan->arah === WhatsappPesan::ARAH_MASUK ? 'user' : 'assistant',
                    'content' => (string) ($pesan->isi ?? ''),
                ];
            })
            ->filter(fn (array $pesan) => $pesan['content'] !== '')
            ->values()
            ->all();
    }

    /**
     * System prompt + aturan format JSON + data terkumpul.
     */
    protected function susunSystemPrompt(WhatsappChat $chat, WhatsappBot $bot): string
    {
        $prompt = trim((string) $bot->system_prompt);

        if ($prompt === '') {
            $prompt = $bot->adalahBerita() ? self::systemPromptBeritaBawaan() : self::systemPromptBawaan();
        }

        $dataUntukAi = [];

        if (is_array($chat->data_terkumpul)) {
            foreach ($this->fieldDataBot($bot) as $field) {
                if (array_key_exists($field, $chat->data_terkumpul)) {
                    $dataUntukAi[$field] = $chat->data_terkumpul[$field];
                }
            }
        }

        $dataJson = json_encode(
            $dataUntukAi,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $dataJson = $dataJson !== false ? $dataJson : '{}';

        if ($bot->adalahBerita()) {
            return GayaBahasaBot::tempel($prompt . "\n\n" . $this->addendumBerita($dataJson));
        }

        // Blok gaya & bahasa selalu paling akhir: override system_prompt admin
        // tetap melengkapi (append, bukan replace) dan berlaku untuk semua bot,
        // termasuk bot kustom (mis. pemicu `sadardigital`).
        return GayaBahasaBot::tempel($prompt . "\n\n" . sprintf(
            $this->addendumLaporan(),
            $dataJson,
            $this->daftarKategoriUntukPrompt()
        ));
    }

    /**
     * Aturan teknis format balasan AI (JSON) untuk bot laporan.
     */
    protected function addendumLaporan(): string
    {
        return <<<'TXT'
ATURAN FORMAT (WAJIB DIPATUHI):
1. Balas HANYA dengan objek JSON valid. Jangan memakai markdown atau teks di luar JSON.
2. Skema wajib: {"balasan": string, "selesai": boolean, "resume": string|null, "data": {"nama": string|null, "email": string|null, "kategori": string|null, "provinsi": string|null, "kabupaten": string|null, "kecamatan": string|null, "desa": string|null, "judul": string|null, "lokasi": string|null, "tanggal_kejadian": string|null, "kronologi": string|null}}
3. "data" berisi SELURUH data yang sudah terkumpul sampai pesan ini, bukan hanya data baru. Gunakan null untuk data yang belum diketahui dan pertahankan data lama.
4. "kategori" wajib salah satu slug berikut: lalu-lintas, bencana, fasilitas, lingkungan, kriminal, kegiatan, lainnya.
5. "tanggal_kejadian" memakai format YYYY-MM-DD.
6. "selesai" bernilai true HANYA jika data nama, kategori, lokasi, serta kronologi sudah terisi DAN pelapor sudah menyatakan setuju/ya/benar atau meminta laporan dibuat. Judul tidak wajib; kosongkan dengan null jika pelapor tidak menyebutkannya.
7. "resume" harus selalu null. Ringkasan akhir laporan dibuat oleh sistem dengan model resume terpisah setelah laporan dikonfirmasi.
8. "balasan" adalah pesan singkat untuk pelapor dalam Bahasa Indonesia, tanpa emoji.
9. Jangan mengarang data dan jangan mengulang pertanyaan untuk data yang sudah ada di "Data terkumpul". Tanyakan SEKALIGUS semua field wajib yang masih kosong (maksimal 5 butir) dalam satu daftar bernomor singkat agar pelapor dapat menjawab dalam satu pesan.
10. Jika semua field wajib sudah terisi, cukup kirim SATU ringkasan akhir dan minta konfirmasi. Jangan menanyakan konfirmasi lokasi/judul secara terpisah.
11. Jangan mengulang sapaan pembuka. Sistem sudah mengirim sapaan pada pesan pertama.
12. "Data terkumpul" BELUM termasuk pesan terakhir pelapor. Sebelum menulis "balasan", baca pesan terakhir dan jangan menanyakan field yang sudah dijawab di sana. Contoh: jika pelapor sudah menyebut tanggal, kronologi, atau lokasi, jangan tanyakan lagi.
13. "balasan" HANYA boleh menanyakan field wajib yang masih kosong: nama, kategori, lokasi, kronologi. Jangan menanyakan email, provinsi, kabupaten, kecamatan, desa, tanggal kejadian, atau judul karena bersifat opsional.
14. Gambar pelapor sudah diterima dan disimpan otomatis; jangan mengarang isi gambar. Shareloc pelapor sudah diterjemahkan sistem menjadi provinsi, kabupaten, kecamatan, desa, dan lokasi; jangan menanyakan atau mengubah data wilayah yang sudah terisi.

Data terkumpul saat ini: %s
Daftar kategori aktif:
%s
TXT;
    }

    /**
     * Aturan teknis format balasan AI (JSON) untuk bot berita 5W+1H.
     */
    protected function addendumBerita(string $dataJson): string
    {
        return <<<TXT
ATURAN FORMAT (WAJIB DIPATUHI):
1. Balas HANYA dengan objek JSON valid. Jangan memakai markdown atau teks di luar JSON.
2. Skema wajib: {"balasan": string, "selesai": boolean, "resume": string|null, "data": {"nama": string|null, "judul": string|null, "apa": string|null, "siapa": string|null, "kapan": string|null, "di_mana": string|null, "mengapa": string|null, "bagaimana": string|null, "kronologi": string|null, "lokasi": string|null, "tanggal_kejadian": string|null, "provinsi": string|null, "kabupaten": string|null, "kecamatan": string|null, "desa": string|null}}
3. "data" berisi SELURUH data yang sudah terkumpul sampai pesan ini, bukan hanya data baru. Gunakan null untuk data yang belum diketahui dan pertahankan data lama.
4. Unsur wajib 5W+1H: apa, siapa, kapan, di_mana, mengapa, bagaimana. "kapan" boleh berupa teks tanggal/jam; "tanggal_kejadian" memakai format YYYY-MM-DD bila dapat dipastikan.
5. "selesai" bernilai true HANYA jika keenam unsur 5W+1H sudah terisi DAN sumber sudah menyatakan setuju/ya/benar atau meminta berita dibuat. Judul tidak wajib; sistem akan membuat judul bila kosong.
6. "resume" harus selalu null. Naskah berita akhir dibuat oleh sistem dengan model resume terpisah setelah data dikonfirmasi.
7. "balasan" adalah pesan singkat untuk sumber dalam Bahasa Indonesia, tanpa emoji.
8. Jangan mengarang fakta dan jangan mengulang pertanyaan untuk data yang sudah ada di "Data terkumpul". Tanyakan SEKALIGUS semua unsur 5W+1H yang masih kosong dalam satu daftar bernomor singkat.
9. "balasan" HANYA boleh menanyakan unsur yang masih kosong: apa, siapa, kapan, di mana, mengapa, bagaimana. Jangan menanyakan provinsi, kabupaten, kecamatan, desa, atau judul.
10. Jika semua unsur 5W+1H sudah terisi, cukup kirim SATU ringkasan akhir dan minta konfirmasi.
11. Jangan mengulang sapaan pembuka. Sistem sudah mengirim sapaan pada pesan pertama.
12. "Data terkumpul" BELUM termasuk pesan terakhir sumber. Sebelum menulis "balasan", baca pesan terakhir dan jangan menanyakan unsur yang sudah dijawab di sana.
13. Gambar sumber sudah diterima dan disimpan otomatis; jangan mengarang isi gambar. Shareloc sumber sudah diterjemahkan sistem menjadi provinsi, kabupaten, kecamatan, desa, dan lokasi; jangan menanyakan atau mengubah data wilayah yang sudah terisi.

Data terkumpul saat ini: {$dataJson}
TXT;
    }

    /**
     * Daftar kategori aktif untuk prompt.
     */
    protected function daftarKategoriUntukPrompt(): string
    {
        try {
            $kategori = LaporanKategori::aktif()->urut()->pluck('nama_kategori', 'slug');
        } catch (\Throwable $e) {
            $kategori = collect();
        }

        if ($kategori->isEmpty()) {
            $kategori = collect(self::KATEGORI_BAWAAN);
        }

        return $kategori
            ->map(fn (string $nama, string $slug) => '- ' . $slug . ': ' . $nama)
            ->implode("\n");
    }

    /**
     * Gabungkan data baru ke data terkumpul; nilai non-null menang.
     *
     * @param  array<string, mixed>  $dataBaru
     * @return array<string, mixed>
     */
    protected function gabungData(WhatsappChat $chat, array $dataBaru, ?WhatsappBot $bot = null): array
    {
        $lama = $chat->data_terkumpul;
        $hasil = is_array($lama) ? $lama : [];
        $fields = $this->fieldDataBot($bot);

        foreach ($fields as $field) {
            if (! array_key_exists($field, $dataBaru)) {
                continue;
            }

            $nilai = $dataBaru[$field];

            if ($nilai === null) {
                continue;
            }

            if (is_string($nilai)) {
                $nilai = trim($nilai);

                if ($nilai === '' || $this->nilaiPlaceholder($nilai)) {
                    continue;
                }
            }

            if (! is_scalar($nilai)) {
                continue;
            }

            $hasil[$field] = $nilai;
        }

        return $hasil;
    }

    /**
     * Jangan biarkan AI menimpa data wilayah hasil shareloc.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function pertahankanDataSistem(WhatsappChat $chat, array $data): array
    {
        $lama = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];

        if (empty($lama['lokasi_peta'])) {
            return $data;
        }

        foreach (['provinsi', 'kabupaten', 'kecamatan', 'desa'] as $field) {
            $nilai = trim((string) ($lama[$field] ?? ''));

            if ($nilai !== '') {
                $data[$field] = $nilai;
            }
        }

        if (trim((string) ($data['lokasi'] ?? '')) === '' && trim((string) ($lama['lokasi'] ?? '')) !== '') {
            $data['lokasi'] = $lama['lokasi'];
        }

        return $data;
    }

    /**
     * Daftar field wajib yang belum terisi.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    protected function fieldBelumLengkap(array $data, ?WhatsappBot $bot = null): array
    {
        if ($bot !== null && $bot->adalahBerita()) {
            $kurang = [];

            foreach (self::FIELD_WAJIB_BERITA as $field) {
                $nilai = $data[$field] ?? null;

                if (! is_scalar($nilai)) {
                    $kurang[] = self::LABEL_FIELD_BERITA[$field] ?? $field;
                    continue;
                }

                $teks = trim((string) $nilai);

                if ($teks === '' || $this->nilaiPlaceholder($teks)) {
                    $kurang[] = self::LABEL_FIELD_BERITA[$field] ?? $field;
                }
            }

            return $kurang;
        }

        $label = [
            'nama' => 'nama pelapor',
            'kategori' => 'kategori laporan',
            'judul' => 'judul laporan',
            'lokasi' => 'lokasi kejadian',
            'kronologi' => 'kronologi kejadian',
        ];

        $kurang = [];

        foreach (self::FIELD_WAJIB as $field) {
            $nilai = $data[$field] ?? null;

            if (! is_scalar($nilai)) {
                $kurang[] = $label[$field] ?? $field;
                continue;
            }

            $teks = trim((string) $nilai);

            if ($teks === '' || $this->nilaiPlaceholder($teks)) {
                $kurang[] = $label[$field] ?? $field;
            }
        }

        return $kurang;
    }

    /**
     * Apakah nilai hanya berupa placeholder sehingga dianggap belum diisi.
     */
    protected function nilaiPlaceholder(string $nilai): bool
    {
        return in_array(mb_strtolower(trim($nilai)), self::NILAI_PLACEHOLDER, true);
    }

    /**
     * Deteksi konfirmasi singkat dari pelapor.
     */
    protected function adalahKonfirmasi(string $teks): bool
    {
        // Satu sumber kebenaran: kamus sinonim (Indonesia + Sunda + singkatan
        // chat). Penyangkalan/koreksi di dalam pesan yang sama membatalkan.
        return BahasaPercakapan::konfirmasiYa($teks);
    }

    /**
     * Deteksi perintah eksplisit untuk membuat/mengirim laporan.
     */
    protected function adalahPerintahBuat(string $teks): bool
    {
        $teks = mb_strtolower(trim($teks));

        return preg_match('/(^|\s)(buat|buatkan|kirim|simpan|proses|jadikan)(\s|$|[.,!?])/u', $teks) === 1;
    }

    /**
     * Deteksi permintaan membatalkan percakapan.
     */
    protected function adalahBatal(string $teks): bool
    {
        // Ditambah varian Sunda dan chat: eureun, tunda, stop, berhenti.
        return BahasaPercakapan::batal($teks);
    }

    /**
     * Susun resume akhir memakai model OpenRouter khusus resume.
     *
     * @param  array<string, mixed>  $data
     */
    protected function buatResumeDenganModelResume(WhatsappChat $chat, array $data, ?WhatsappBot $bot = null): ?string
    {
        $dataResume = [];

        foreach ($this->fieldDataBot($bot) as $field) {
            if ($field === 'email') {
                continue;
            }

            $nilai = $data[$field] ?? null;

            if (is_scalar($nilai) && trim((string) $nilai) !== '') {
                $dataResume[$field] = trim((string) $nilai);
            }
        }

        $json = json_encode(
            $dataResume,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $model = $bot !== null ? $this->modelResumeBot($bot) : $this->openRouter->getModelResume();

        $messages = [
            [
                'role' => 'system',
                'content' => 'Anda editor ringkasan laporan warga. Tulis resume 3-5 kalimat dalam bahasa Indonesia formal, ringkas, dan jelas. Muat inti kejadian, lokasi/wilayah, waktu bila tersedia, serta dampak atau harapan bila ada. Jangan menambah fakta baru, jangan memakai markdown, bullet, salam, atau label "Resume:". Jangan menyebut nomor telepon atau email.',
            ],
            [
                'role' => 'user',
                'content' => "Data laporan:\n" . ($json !== false ? $json : '{}'),
            ],
        ];

        try {
            $hasil = $this->openRouter->chat($messages, [
                'model' => $model,
                'temperature' => 0.2,
                'max_tokens' => $this->openRouter->getMaxTokensResume(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Bot WhatsApp: gagal menyusun resume: ' . $e->getMessage(), [
                'chat_id' => $chat->id,
            ]);

            return null;
        }

        if (! ($hasil['success'] ?? false)) {
            Log::warning('Bot WhatsApp: model resume gagal memberi ringkasan.', [
                'chat_id' => $chat->id,
                'model' => $model,
                'pesan' => $hasil['message'] ?? null,
            ]);

            return null;
        }

        $resume = trim((string) ($hasil['content'] ?? ''));
        $resume = preg_replace('/^```(?:text|markdown)?\s*|\s*```$/iu', '', $resume) ?? $resume;
        $resume = preg_replace('/^(resume|ringkasan)\s*:\s*/iu', '', $resume) ?? $resume;
        $resume = trim($resume, " \t\n\r\0\x0B\"'");

        return $resume !== '' ? mb_substr($resume, 0, 1500) : null;
    }

    /**
     * Buat laporan warga dari data percakapan yang sudah lengkap.
     *
     * @return array{success: bool, message: string, laporan: LaporanWarga|null}
     */
    public function buatLaporanDariChat(WhatsappChat $chat, ?WhatsappBot $bot = null): array
    {
        if (! empty($chat->laporan_id)) {
            $laporanLama = LaporanWarga::find($chat->laporan_id);

            if ($laporanLama !== null) {
                return [
                    'success' => true,
                    'message' => 'Laporan untuk percakapan ini sudah dibuat dengan nomor ' . $laporanLama->nomor_laporan . '.',
                    'laporan' => $laporanLama,
                ];
            }
        }

        $data = $chat->data_terkumpul;
        $data = is_array($data) ? $data : [];
        $kurang = $this->fieldBelumLengkap($data, $bot);

        if ($kurang !== []) {
            return [
                'success' => false,
                'message' => 'Data laporan belum lengkap: ' . implode(', ', $kurang) . '.',
                'laporan' => null,
            ];
        }

        $kronologi = trim((string) ($data['kronologi'] ?? ''));
        $judul = trim((string) ($data['judul'] ?? ''));
        $lokasi = trim((string) ($data['lokasi'] ?? ''));
        $nama = trim((string) ($data['nama'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $fotoPath = is_string($data['foto_path'] ?? null) ? trim($data['foto_path']) : '';
        $fotoPaths = is_array($data['foto_paths'] ?? null) ? $data['foto_paths'] : [];

        if ($fotoPath === '' && $fotoPaths !== []) {
            $kandidat = reset($fotoPaths);
            $fotoPath = is_string($kandidat) ? trim($kandidat) : '';
        }

        if ($judul === '') {
            $judul = $this->judulDariKronologi($kronologi);
        }

        $wilayah = trim((string) ($data['desa'] ?? ''));

        if ($wilayah === '') {
            $wilayah = trim((string) ($data['kecamatan'] ?? ''));
        }

        if ($wilayah === '') {
            $wilayah = trim((string) ($data['kabupaten'] ?? ''));
        }

        if ($wilayah === '') {
            $wilayah = trim((string) ($data['provinsi'] ?? ''));
        }

        if ($wilayah === '') {
            $wilayah = 'Jawa Barat';
        }

        $kronologi = mb_substr($kronologi, 0, 5000);
        $nomor = $this->buatNomorLaporan();

        // Resume akhir dibuat oleh model khusus (mis. GPT-4o mini). Bila model
        // gagal, pakai resume lama dari model chat atau ringkasan lokal.
        $dataResume = $data;
        $dataResume['judul'] = $judul;
        $resume = $this->buatResumeDenganModelResume($chat, $dataResume, $bot);

        if ($resume === null) {
            $resume = trim((string) $chat->resume);

            if ($resume === '' || str_contains(mb_strtolower($resume), 'peristiwa warga')) {
                $resume = $this->susunResume($dataResume);
            }
        }

        try {
            $laporan = DB::transaction(function () use ($chat, $data, $nama, $email, $wilayah, $judul, $lokasi, $kronologi, $nomor, $resume, $fotoPath) {
                // Kunci baris chat agar dua pesan penutup yang datang bersamaan
                // tidak membuat dua laporan.
                $chatTerkunci = WhatsappChat::query()->whereKey($chat->id)->lockForUpdate()->first();

                if ($chatTerkunci !== null && ! empty($chatTerkunci->laporan_id)) {
                    $laporanLama = LaporanWarga::find($chatTerkunci->laporan_id);

                    if ($laporanLama !== null) {
                        return $laporanLama;
                    }
                }

                $laporan = LaporanWarga::create([
                    'nomor_laporan' => $nomor,
                    'nama_pelapor' => mb_substr($nama, 0, 100),
                    'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
                    'telepon' => mb_substr((string) $chat->nomor_whatsapp, 0, 30),
                    'provinsi' => $this->nilaiTeks($data, 'provinsi', 100),
                    'kabupaten' => $this->nilaiTeks($data, 'kabupaten', 100),
                    'kecamatan' => $this->nilaiTeks($data, 'kecamatan', 100),
                    'desa' => $this->nilaiTeks($data, 'desa', 100),
                    'wilayah' => mb_substr($wilayah, 0, 50),
                    'kategori' => $this->petakanKategori((string) ($data['kategori'] ?? '')),
                    'judul' => mb_substr($judul, 0, 150),
                    'lokasi' => mb_substr($lokasi, 0, 200),
                    'tanggal_kejadian' => $this->tanggalKejadian($data['tanggal_kejadian'] ?? null),
                    'kronologi' => $kronologi,
                    'foto_path' => $fotoPath !== '' ? mb_substr($fotoPath, 0, 500) : null,
                    'sembunyikan_identitas' => false,
                    'status' => 'baru',
                    'sumber' => 'whatsapp',
                    'wa_chat_id' => $chat->id,
                ]);

                ($chatTerkunci ?? $chat)->forceFill([
                    'status' => WhatsappChat::STATUS_SELESAI,
                    'laporan_id' => $laporan->id,
                    'resume' => $resume,
                    'data_terkumpul' => $data,
                    'terakhir_pesan_pada' => now(),
                ])->save();

                return $laporan;
            });
        } catch (QueryException $e) {
            Log::error('Gagal membuat laporan dari WhatsApp: ' . $e->getMessage(), ['chat_id' => $chat->id]);

            return [
                'success' => false,
                'message' => self::PESAN_GAGAL_LAPORAN,
                'laporan' => null,
            ];
        } catch (\Throwable $e) {
            Log::error('Gagal membuat laporan dari WhatsApp: ' . $e->getMessage(), ['chat_id' => $chat->id]);

            return [
                'success' => false,
                'message' => self::PESAN_GAGAL_LAPORAN,
                'laporan' => null,
            ];
        }

        if (! $laporan instanceof LaporanWarga) {
            return [
                'success' => false,
                'message' => self::PESAN_GAGAL_LAPORAN,
                'laporan' => null,
            ];
        }

        if (! $laporan->wasRecentlyCreated) {
            return [
                'success' => true,
                'message' => 'Laporan untuk percakapan ini sudah dibuat dengan nomor ' . $laporan->nomor_laporan . '.',
                'laporan' => $laporan,
            ];
        }

        $konfirmasi = 'Terima kasih, ' . $nama . '. ' . $resume . "\n\n"
            . 'Laporan Anda telah kami terima dengan nomor ' . $laporan->nomor_laporan . '. '
            . 'Simpan nomor tersebut untuk menanyakan perkembangan laporan. Redaksi akan meninjau laporan Anda.';

        $this->kirimPesan($chat, $konfirmasi);

        return [
            'success' => true,
            'message' => 'Laporan berhasil dibuat dengan nomor ' . $laporan->nomor_laporan . '.',
            'laporan' => $laporan,
        ];
    }

    /**
     * Buat draf berita dari percakapan bot berita (5W+1H).
     *
     * @return array{success: bool, message: string, berita: Berita|null}
     */
    public function buatBeritaDariChat(WhatsappChat $chat, ?WhatsappBot $bot = null): array
    {
        if (! empty($chat->berita_id)) {
            $beritaLama = Berita::find($chat->berita_id);

            if ($beritaLama !== null) {
                return [
                    'success' => true,
                    'message' => 'Draf berita untuk percakapan ini sudah dibuat: "' . $beritaLama->judul . '".',
                    'berita' => $beritaLama,
                ];
            }
        }

        $data = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];
        $kurang = $this->fieldBelumLengkap($data, $bot);

        if ($kurang !== []) {
            return [
                'success' => false,
                'message' => 'Unsur berita belum lengkap: ' . implode(', ', $kurang) . '.',
                'berita' => null,
            ];
        }

        $pratinjau = $this->beritaGenerator->pratinjauDariChat(
            $chat,
            $bot !== null ? $this->modelResumeBot($bot) : null
        );

        if (! ($pratinjau['success'] ?? false)) {
            return [
                'success' => false,
                'message' => (string) ($pratinjau['message'] ?? 'Gagal menyusun draf berita.'),
                'berita' => null,
            ];
        }

        $draf = $this->beritaGenerator->simpanDrafDariChat($chat, (array) ($pratinjau['pratinjau'] ?? []));

        if (! ($draf['success'] ?? false)) {
            return [
                'success' => false,
                'message' => (string) ($draf['message'] ?? 'Gagal menyimpan draf berita.'),
                'berita' => null,
            ];
        }

        /** @var Berita|null $berita */
        $berita = $draf['berita'] ?? null;

        if (! $berita instanceof Berita) {
            return [
                'success' => false,
                'message' => 'Draf berita tidak dapat disimpan.',
                'berita' => null,
            ];
        }

        $resume = trim((string) $chat->resume);

        if ($resume === '') {
            $resume = $this->susunRingkasanBerita($data);
        }

        $chat->forceFill([
            'status' => WhatsappChat::STATUS_SELESAI,
            'berita_id' => $berita->id,
            'resume' => $resume,
            'data_terkumpul' => $data,
            'terakhir_pesan_pada' => now(),
        ])->save();

        $konfirmasi = 'Terima kasih. Informasi Anda telah kami terima dan disusun sebagai draf berita berjudul "'
            . $berita->judul . '". '
            . 'Redaksi akan meninjau dan melengkapi naskah sebelum publikasi.';

        $this->kirimPesan($chat, $konfirmasi);

        return [
            'success' => true,
            'message' => 'Draf berita "' . $berita->judul . '" berhasil dibuat.',
            'berita' => $berita,
        ];
    }

    /**
     * Ringkasan lokal 5W+1H; dipakai bila resume dari model tidak tersedia.
     *
     * @param  array<string, mixed>  $data
     */
    protected function susunRingkasanBerita(array $data): string
    {
        $bagian = array_filter([
            trim((string) ($data['apa'] ?? '')) !== '' ? 'Peristiwa: ' . trim((string) $data['apa']) : '',
            trim((string) ($data['siapa'] ?? '')) !== '' ? 'Pihak terlibat: ' . trim((string) $data['siapa']) : '',
            trim((string) ($data['kapan'] ?? '')) !== '' ? 'Waktu: ' . trim((string) $data['kapan']) : '',
            trim((string) ($data['di_mana'] ?? $data['lokasi'] ?? '')) !== ''
                ? 'Lokasi: ' . trim((string) ($data['di_mana'] ?? $data['lokasi'] ?? ''))
                : '',
            trim((string) ($data['mengapa'] ?? '')) !== '' ? 'Sebab: ' . trim((string) $data['mengapa']) : '',
            trim((string) ($data['bagaimana'] ?? '')) !== '' ? 'Proses: ' . trim((string) $data['bagaimana']) : '',
        ]);

        return mb_substr(implode(' ', $bagian), 0, 1500);
    }

    /**
     * Tangani pesan untuk bot siaran pers (tanpa AI).
     *
     * Alur: pemicu "siaran" -> sapaan; naskah -> diterima; gambar -> disimpan;
     * "publish"/tombol -> konfirmasi; "OK SIARAN" -> terbit sebagai berita published.
     *
     * @param  array<string, mixed>|null  $itemWebhook
     * @param  array{lat: float, lng: float, nama: string, alamat: string}|null  $lokasi
     * @param  array{bot: WhatsappBot, sisa: string}|null  $pemicu
     */
    protected function handlePesanSiaran(
        string $nomor,
        string $nama,
        string $teks,
        ?string $waMessageId,
        ?array $itemWebhook,
        ?array $lokasi,
        WhatsappBot $bot,
        ?array $pemicu,
        ?string $teksSetelahPemicu
    ): ?WhatsappChat {
        $pesanMentah = is_array($itemWebhook['message'] ?? null)
            ? $this->pesanEfektif($itemWebhook['message'])
            : [];
        $lokasi = $lokasi ?? $this->ekstrakLokasiPesan($pesanMentah);
        $tipePesan = $this->pesanBerisiGambar($pesanMentah)
            ? 'gambar'
            : ($lokasi !== null ? 'lokasi' : 'teks');

        $chat = $this->chatAktif($nomor, $bot->id);

        if ($chat === null) {
            if ($pemicu === null) {
                return null;
            }

            $chat = WhatsappChat::create([
                'nomor_whatsapp' => $nomor,
                'bot_id' => $bot->id,
                'nama_kontak' => $nama !== '' ? mb_substr($nama, 0, 100) : null,
                'push_name' => $nama !== '' ? mb_substr($nama, 0, 100) : null,
                'status' => WhatsappChat::STATUS_AKTIF,
                'bot_aktif' => true,
                'data_terkumpul' => [],
                'terakhir_pesan_pada' => now(),
            ]);

            $pesanMasuk = $this->simpanPesan(
                $chat,
                WhatsappPesan::ARAH_MASUK,
                $teks,
                $waMessageId,
                null,
                $tipePesan
            );

            if ($pesanMasuk === null) {
                return null;
            }

            $media = $this->prosesMediaMasuk($chat, $pesanMentah, $itemWebhook, $lokasi);
            $this->terapkanMediaMasuk($chat, $pesanMasuk, $media);

            $this->kirimPesan($chat, $this->sapaanBot($bot));

            // Pemicu tanpa detail cukup dibalas sapaan berisi instruksi alur.
            if ($teksSetelahPemicu === '' || $teksSetelahPemicu === null) {
                return $chat->fresh();
            }

            $this->prosesPesanSiaranAman($chat->fresh(), $bot, $teksSetelahPemicu, $media, $pesanMentah);

            return $chat->fresh();
        }

        if (! empty($chat->bot_id) && $chat->bot_id !== $bot->id) {
            return null;
        }

        if (empty($chat->bot_id)) {
            $chat->forceFill(['bot_id' => $bot->id])->save();
        }

        $pesanMasuk = $this->simpanPesan(
            $chat,
            WhatsappPesan::ARAH_MASUK,
            $teks,
            $waMessageId,
            null,
            $tipePesan
        );

        if ($pesanMasuk === null) {
            return null;
        }

        $chat->forceFill([
            'terakhir_pesan_pada' => now(),
            'push_name' => $nama !== '' ? mb_substr($nama, 0, 100) : $chat->push_name,
            'nama_kontak' => $chat->nama_kontak ?: ($nama !== '' ? mb_substr($nama, 0, 100) : null),
        ])->save();

        $media = $this->prosesMediaMasuk($chat, $pesanMentah, $itemWebhook, $lokasi);
        $this->terapkanMediaMasuk($chat, $pesanMasuk, $media);

        if (! $chat->bot_aktif) {
            return $chat->fresh();
        }

        // Mengirim ulang keyword pada percakapan yang sama hanya menampilkan sapaan.
        if ($pemicu !== null && ($teksSetelahPemicu === '' || $teksSetelahPemicu === null)) {
            $this->kirimPesan($chat, $this->sapaanBot($bot));

            return $chat->fresh();
        }

        $teksDasar = ($teksSetelahPemicu !== null && $teksSetelahPemicu !== '') ? $teksSetelahPemicu : $teks;

        // Id tombol WhatsApp seperti "siaran:konfirmasi" ikut terpotong pemicu
        // menjadi ":konfirmasi"; deteksi perintah memakai teks asli.
        if ($this->perintahSiaran($teks) !== null) {
            $teksDasar = $teks;
        }

        $this->prosesPesanSiaranAman($chat->fresh(), $bot, $teksDasar, $media, $pesanMentah);

        return $chat->fresh();
    }

    /**
     * Jalankan pemrosesan siaran tanpa pernah meninggalkan kontak tanpa balasan.
     *
     * @param  array{tipe: string, data: array<string, mixed>, payload: array<string, mixed>, catatan: string}  $media
     * @param  array<string, mixed>  $pesanMentah
     */
    protected function prosesPesanSiaranAman(
        WhatsappChat $chat,
        WhatsappBot $bot,
        string $teks,
        array $media,
        array $pesanMentah
    ): void {
        try {
            $this->prosesPesanSiaran($chat, $bot, $teks, $media, $pesanMentah);
        } catch (\Throwable $e) {
            Log::error('Bot WhatsApp: gagal memproses pesan siaran: ' . $e->getMessage(), [
                'chat_id' => $chat->id,
            ]);

            try {
                $this->kirimPesan(
                    $chat,
                    'Maaf, pesan Anda gagal diproses karena kendala teknis. Silakan kirim ulang.'
                );
            } catch (\Throwable $kirimError) {
                Log::error('Bot WhatsApp: gagal mengirim pesan kendala siaran: ' . $kirimError->getMessage(), [
                    'chat_id' => $chat->id,
                ]);
            }
        }
    }

    /**
     * Proses satu pesan pada bot siaran pers (naskah, gambar, konfirmasi, terbit).
     *
     * @param  array{tipe: string, data: array<string, mixed>, payload: array<string, mixed>, catatan: string}  $media
     * @param  array<string, mixed>  $pesanMentah
     */
    protected function prosesPesanSiaran(
        WhatsappChat $chat,
        WhatsappBot $bot,
        string $teks,
        array $media,
        array $pesanMentah
    ): void {
        $chat = $chat->fresh() ?? $chat;
        $data = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];
        $naskah = trim((string) ($data['naskah'] ?? ''));
        $fotoPaths = $this->fotoSiaran($data);
        $teks = trim($teks);
        $perintah = $this->perintahSiaran($teks);

        // Idempoten: jangan pernah membuat berita kedua untuk chat yang sama.
        if (! empty($chat->berita_id)) {
            $berita = Berita::find($chat->berita_id);

            $this->kirimPesan($chat, $berita instanceof Berita
                ? 'Siaran pers untuk percakapan ini sudah terbit: "' . $berita->judul . '".' . "\n" . TautanPublik::artikel($berita)
                : 'Siaran pers untuk percakapan ini sudah diterbitkan.');

            return;
        }

        if ($perintah === 'batal') {
            $chat->forceFill([
                'status' => WhatsappChat::STATUS_DITUTUP,
                'bot_aktif' => false,
                'terakhir_pesan_pada' => now(),
            ])->save();

            $this->kirimPesan(
                $chat,
                'Baik, siaran pers dibatalkan dan tidak ada yang diterbitkan. Kirim "'
                . $this->kataPemicuUtama($bot) . '" kapan saja untuk memulai lagi.'
            );

            return;
        }

        // "ok" polos tidak lagi menerbitkan; arahkan ke perintah eksplisit
        // agar tidak tertukar dengan bot laporan pada nomor yang sama.
        // Memakai kamus persetujuan (id/su/singkatan) dan hanya untuk pesan
        // singkat, sehingga "OK"/"sip"/"leres" tetap dijawab panduan.
        $hanyaSetuju = $perintah === null && $this->siaranHanyaPersetujuan($teks);

        if ($hanyaSetuju
            && in_array((string) ($data['tahap'] ?? ''), ['konfirmasi', 'siap_publish'], true)
        ) {
            $this->kirimPesan(
                $chat,
                'Ketik *OK SIARAN* untuk menerbitkan siaran pers ini, atau *BATAL* untuk membatalkan.'
            );

            return;
        }

        if (in_array($perintah, ['minta_konfirmasi', 'tombol_konfirmasi', 'terbit'], true)
            && mb_strlen($naskah) < self::SIARAN_MIN_NASKAH
        ) {
            $this->kirimPesan(
                $chat,
                'Naskah siaran pers belum ada. Silakan kirim naskah atau caption minimal '
                . self::SIARAN_MIN_NASKAH . ' karakter terlebih dahulu.'
            );

            return;
        }

        if ($perintah === 'minta_konfirmasi') {
            $data['tahap'] = 'konfirmasi';
            $this->simpanDataSiaran($chat, $data);

            $this->kirimTombolKonfirmasiSiaran($chat, $naskah, $fotoPaths);

            return;
        }

        if ($perintah === 'tombol_konfirmasi') {
            $data['tahap'] = 'siap_publish';
            $this->simpanDataSiaran($chat, $data);

            $this->kirimPesan(
                $chat,
                'Konfirmasi diterima. Ketik *OK SIARAN* untuk menerbitkan siaran pers "'
                . $this->judulSiaranDari($naskah) . '".'
            );

            return;
        }

        if ($perintah === 'terbit') {
            $hasil = $this->terbitkanSiaranPers($chat);

            if (! ($hasil['success'] ?? false)) {
                $this->kirimPesan($chat, (string) ($hasil['message'] ?? self::PESAN_GAGAL_SIARAN));
            }

            return;
        }

        // Bukan perintah: simpan/akui naskah teks dan gambar.
        $balasan = [];
        $tipeMedia = (string) ($media['tipe'] ?? 'teks');
        $adaGambarBaru = isset($media['payload']['media_path']);
        $gagalGambar = $tipeMedia === 'gambar' && ! $adaGambarBaru;
        $teksPlaceholder = str_starts_with($teks, '[Pelapor ');
        $jumlahGambar = count($fotoPaths);

        if ($adaGambarBaru) {
            $balasan[] = 'Gambar ke-' . $jumlahGambar . ' diterima (total ' . $jumlahGambar . ' gambar).';

            if ($naskah === '' && ! $teksPlaceholder && mb_strlen($teks) >= self::SIARAN_MIN_NASKAH) {
                $naskah = mb_substr($teks, 0, self::SIARAN_MAX_NASKAH);
                $balasan[] = 'Caption gambar dipakai sebagai naskah siaran pers (' . mb_strlen($naskah) . ' karakter).';
            }
        } elseif ($gagalGambar) {
            $balasan[] = 'Gambar gagal disimpan. Silakan kirim ulang gambar pendukung.';
        } elseif ($teksPlaceholder) {
            // Media lain (video, dokumen non-gambar) tetap harus dibalas agar
            // percakapan tidak berhenti tanpa respons.
            $balasan[] = 'Media diterima, tetapi hanya foto yang dapat dilampirkan pada siaran pers.';
        }

        if (! $adaGambarBaru && ! $gagalGambar && $teks !== '' && ! $teksPlaceholder) {
            if ($hanyaSetuju) {
                // Persetujuan singkat bukan tambahan naskah: jangan sampai
                // badan artikel berakhir dengan "ok" dari balasan sopan.
                $balasan[] = 'Naskah tidak diubah.';
            } elseif ($naskah === '') {
                if (mb_strlen($teks) < self::SIARAN_MIN_NASKAH) {
                    $this->kirimPesan(
                        $chat,
                        'Naskah terlalu pendek (' . mb_strlen($teks) . ' karakter). Minimal '
                        . self::SIARAN_MIN_NASKAH . ' karakter. Silakan kirim ulang naskah siaran pers.'
                    );

                    return;
                }

                $naskah = mb_substr($teks, 0, self::SIARAN_MAX_NASKAH);
                $balasan[] = 'Naskah siaran pers diterima (' . mb_strlen($naskah) . ' karakter).';
            } elseif ($naskah !== $teks) {
                $naskah = mb_substr($naskah . "\n\n" . $teks, 0, self::SIARAN_MAX_NASKAH);
                $balasan[] = 'Naskah siaran pers diperbarui (' . mb_strlen($naskah) . ' karakter).';
            }
        }

        if ($naskah !== '') {
            $data['naskah'] = $naskah;
            $data['tahap'] = (string) ($data['tahap'] ?? 'naskah');
            $this->simpanDataSiaran($chat, $data);
        }

        // Setiap gambar yang tersimpan langsung diikuti tombol konfirmasi
        // publish agar kontak dapat mengklik tanpa mengetik perintah.
        if ($adaGambarBaru && $naskah !== '') {
            $data['tahap'] = 'konfirmasi';
            $this->simpanDataSiaran($chat, $data);

            $this->kirimTombolKonfirmasiSiaran(
                $chat,
                $naskah,
                $fotoPaths,
                'Gambar ke-' . $jumlahGambar . ' diterima (total ' . $jumlahGambar . ' gambar). Kirim gambar lain bila perlu, lalu klik tombol.'
            );

            return;
        }

        if ($balasan === []) {
            if ($tipeMedia !== 'teks' || $teksPlaceholder) {
                // Jaring pengaman: media apa pun wajib mendapat balasan.
                $balasan[] = 'Media diterima.';
            } else {
                return;
            }
        }

        $balasan[] = $naskah === ''
            ? 'Silakan kirim naskah atau caption siaran pers (minimal ' . self::SIARAN_MIN_NASKAH . ' karakter).'
            : 'Kirim 1 sampai 10 gambar pendukung, lalu balas publish untuk menampilkan tombol konfirmasi.';

        $this->kirimPesan($chat, implode(' ', $balasan));
    }

    /**
     * Deteksi perintah pada alur siaran pers.
     *
     * Mengembalikan 'batal', 'minta_konfirmasi', 'tombol_konfirmasi', 'terbit',
     * atau null bila pesan bukan perintah.
     */
    protected function perintahSiaran(string $teks): ?string
    {
        $teks = mb_strtolower(trim($teks));
        $teks = (string) preg_replace('/\s+/u', ' ', $teks);

        if ($teks === '') {
            return null;
        }

        if (str_contains($teks, 'siaran:batal')) {
            return 'batal';
        }

        // Kata batal hanya dipercaya pada pesan singkat: naskah yang kebetulan
        // dibuka dengan kata "Batal ..." (mis. "Batal demi hukum, ...") tidak
        // boleh membatalkan seluruh sesi siaran.
        if (preg_match('/^(batal|batalkan|cancel)[.!]?$/u', $teks) === 1
            || (count(BahasaPercakapan::kata($teks)) <= 3 && BahasaPercakapan::batal($teks))
        ) {
            return 'batal';
        }

        if (str_contains($teks, 'siaran:konfirmasi')) {
            return 'tombol_konfirmasi';
        }

        // Konfirmasi akhir wajib menyebut "siaran" agar balasan "ok" yang
        // umum tidak tertukar dengan bot/percakapan lain.
        if ($this->polaKonfirmasiSiaran($teks)) {
            return 'terbit';
        }

        if (in_array($teks, ['terbitkan', 'terbit', 'publish sekarang'], true)) {
            return 'terbit';
        }

        // Klik tombol yang hanya membawa teks tampilan tetap dianggap konfirmasi.
        if (preg_match('/^(konfirmasi(\s+publish|\s+penerbitan)?|lanjut)[.!]?$/u', $teks) === 1) {
            return 'tombol_konfirmasi';
        }

        if (preg_match('/^(publish|kirim)[.!]?$/u', $teks) === 1) {
            return 'minta_konfirmasi';
        }

        return null;
    }

    /**
     * Pesan persetujuan singkat ("ok", "siap", "sip", "leres") yang tidak
     * boleh dianggap tambahan naskah maupun perintah terbit.
     */
    protected function siaranHanyaPersetujuan(string $teks): bool
    {
        $bersih = BahasaPercakapan::bersih($teks);

        return $bersih !== ''
            && count(BahasaPercakapan::kata($bersih)) <= 3
            && BahasaPercakapan::konfirmasiYa($bersih)
            && ! BahasaPercakapan::mengandung($bersih, ['siaran', 'publish', 'terbit']);
    }

    /**
     * Apakah teks berupa perintah konfirmasi terbit siaran pers ("OK SIARAN").
     *
     * Dipakai bersama oleh deteksi perintah dan perutean bot agar satu pola
     * menjadi sumber kebenaran.
     */
    protected function polaKonfirmasiSiaran(string $teks): bool
    {
        // Kata "siaran" tetap WAJIB ada: balasan "ok" polos tidak menerbitkan
        // siaran pers. Yang dilebarkan hanya sisi konfirmasi (y/sip/gas/leres).
        return BahasaPercakapan::konfirmasiSiaran($teks);
    }

    /**
     * Kirim permintaan konfirmasi publish lewat tombol WhatsApp.
     *
     * Bila Evolution API tidak mendukung/menolak tombol, fallback ke teks
     * "Balas OK SIARAN" agar alur tetap dapat diselesaikan.
     *
     * @param  array<int, string>  $fotoPaths
     */
    protected function kirimTombolKonfirmasiSiaran(
        WhatsappChat $chat,
        string $naskah,
        array $fotoPaths,
        string $catatan = ''
    ): void {
        $judul = $this->judulSiaranDari($naskah);
        $jumlahGambar = count($fotoPaths);
        $pembuka = trim($catatan) !== '' ? trim($catatan) . ' ' : 'Ringkasan: ';

        $hasil = $this->evolution->sendButtons(
            $chat->nomor_whatsapp,
            'Konfirmasi Publish Siaran Pers',
            $pembuka . $judul . ' (' . $jumlahGambar . ' gambar). Pilih tombol Konfirmasi Publish, lalu ketik OK SIARAN untuk menerbitkan siaran pers ini.',
            [
                ['displayText' => 'Konfirmasi Publish', 'id' => 'siaran:konfirmasi'],
                ['displayText' => 'Batal', 'id' => 'siaran:batal'],
            ],
            'Kormi'
        );

        if (($hasil['success'] ?? false) === true) {
            $payload = is_array($hasil['data'] ?? null) ? $hasil['data'] : null;
            $waMessageId = $payload['key']['id'] ?? null;

            $this->simpanPesan(
                $chat,
                WhatsappPesan::ARAH_KELUAR,
                'Konfirmasi Publish Siaran Pers — "' . $judul . '" (' . $jumlahGambar . ' gambar). Pilih tombol "Konfirmasi Publish" lalu ketik OK SIARAN, atau balas OK SIARAN.',
                is_string($waMessageId) ? $waMessageId : null,
                $payload
            );

            $chat->forceFill(['terakhir_pesan_pada' => now()])->save();

            return;
        }

        Log::warning('Bot WhatsApp: tombol konfirmasi siaran gagal dikirim, memakai fallback teks.', [
            'chat_id' => $chat->id,
            'message' => $hasil['message'] ?? null,
        ]);

        $this->kirimPesan(
            $chat,
            ($catatan !== '' ? $catatan . ' ' : '')
            . 'Balas *OK SIARAN* untuk menerbitkan siaran pers "' . $judul . '" (' . $jumlahGambar . ' gambar). Ketik batal untuk membatalkan.'
        );
    }

    /**
     * Ringkasan siaran pers untuk pratinjau panel admin.
     *
     * @return array{naskah: string, judul: string, ringkasan: string, jumlah_karakter: int, foto: array<int, string>, jumlah_foto: int, tahap: string, siap: bool}
     */
    public function pratinjauSiaran(WhatsappChat $chat): array
    {
        $data = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];
        $naskah = trim((string) ($data['naskah'] ?? ''));
        $foto = $this->fotoSiaran($data);

        return [
            'naskah' => $naskah,
            'judul' => $naskah !== '' ? $this->judulSiaranDari($naskah) : '',
            'ringkasan' => $naskah !== '' ? $this->ringkasanSiaranDari($naskah) : '',
            'jumlah_karakter' => mb_strlen($naskah),
            'foto' => $foto,
            'jumlah_foto' => count($foto),
            'tahap' => (string) ($data['tahap'] ?? 'baru'),
            'siap' => mb_strlen($naskah) >= self::SIARAN_MIN_NASKAH
                && empty($chat->berita_id)
                && $chat->status === WhatsappChat::STATUS_AKTIF,
        ];
    }

    /**
     * Terbitkan siaran pers dari percakapan bot siaran sebagai berita published.
     *
     * @return array{success: bool, message: string, berita: Berita|null}
     */
    public function terbitkanSiaranPers(WhatsappChat $chat): array
    {
        if (! empty($chat->berita_id)) {
            $beritaLama = Berita::find($chat->berita_id);

            if ($beritaLama instanceof Berita) {
                return [
                    'success' => true,
                    'message' => 'Siaran pers untuk percakapan ini sudah terbit: "' . $beritaLama->judul . '".',
                    'berita' => $beritaLama,
                ];
            }
        }

        $data = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];
        $naskah = trim((string) ($data['naskah'] ?? ''));

        if (mb_strlen($naskah) < self::SIARAN_MIN_NASKAH) {
            return [
                'success' => false,
                'message' => 'Naskah siaran pers belum cukup. Minimal ' . self::SIARAN_MIN_NASKAH . ' karakter.',
                'berita' => null,
            ];
        }

        $naskah = mb_substr($naskah, 0, self::SIARAN_MAX_NASKAH);
        $fotoPaths = $this->fotoSiaran($data);
        $penulisId = auth()->id() ?? Pengguna::query()->value('id');

        if ($penulisId === null) {
            return [
                'success' => false,
                'message' => 'Belum ada pengguna yang dapat ditetapkan sebagai penulis berita.',
                'berita' => null,
            ];
        }

        $kategori = $this->kategoriSiaranPers();

        if ($kategori === null) {
            return [
                'success' => false,
                'message' => 'Kategori berita belum tersedia sehingga siaran pers belum dapat diterbitkan.',
                'berita' => null,
            ];
        }

        $judul = $this->judulSiaranDari($naskah);
        $ringkasan = $this->ringkasanSiaranAi($naskah);

        if ($ringkasan === '') {
            $ringkasan = $this->ringkasanSiaranDari($naskah);
        }
        $keterangan = 'Dokumentasi Siaran Pers';
        // Foto tidak lagi disisipkan ke isi_konten; foto pendukung disimpan
        // sebagai baris media_berita_galeri agar portal merender galeri.
        $isiKonten = $this->isiKontenSiaran($naskah);
        $resume = 'Siaran pers "' . mb_substr($judul, 0, 150) . '" diterbitkan pada '
            . now(self::ZONA_WAKTU)->translatedFormat('d F Y H:i') . ' WIB dengan ' . count($fotoPaths) . ' gambar.';

        try {
            $berita = DB::transaction(function () use (
                $chat,
                $data,
                $fotoPaths,
                $kategori,
                $penulisId,
                $judul,
                $ringkasan,
                $isiKonten,
                $keterangan,
                $resume
            ) {
                // Kunci baris chat agar dua pesan penutup yang datang bersamaan
                // tidak menerbitkan dua berita.
                $chatTerkunci = WhatsappChat::query()->whereKey($chat->id)->lockForUpdate()->first();

                if ($chatTerkunci !== null && ! empty($chatTerkunci->berita_id)) {
                    $beritaLama = Berita::find($chatTerkunci->berita_id);

                    if ($beritaLama instanceof Berita) {
                        return $beritaLama;
                    }
                }

                $dataTerkunci = is_array($chatTerkunci?->data_terkumpul) ? $chatTerkunci->data_terkumpul : $data;

                // Nama pengirim WhatsApp menjadi byline publik artikel siaran.
                $namaKontak = trim((string) ($chatTerkunci?->nama_kontak ?? ''));

                if ($namaKontak === '') {
                    $namaKontak = trim((string) ($chat->nama_kontak ?? ''));
                }

                $namaPenerbit = $namaKontak !== '' ? mb_substr($namaKontak, 0, 100) : null;

                // Baca ulang foto dari baris chat terkunci; gambar yang masuk
                // berbarengan dengan perintah terbit tidak boleh terlewat.
                $fotoPaths = $this->fotoSiaran($dataTerkunci) ?: $fotoPaths;
                $gambarUtama = $fotoPaths[0] ?? '';

                $berita = Berita::create([
                    'kategori_id' => $kategori->id,
                    'penulis_id' => $penulisId,
                    'nama_penerbit' => $namaPenerbit,
                    'judul' => mb_substr($judul, 0, 255),
                    'slug' => $this->slugUnikBerita($judul),
                    'ringkasan' => mb_substr($ringkasan, 0, 500),
                    'isi_konten' => $isiKonten,
                    'kutipan' => null,
                    'tag' => null,
                    'gambar_utama' => mb_substr($gambarUtama, 0, 255),
                    'keterangan_gambar' => $gambarUtama !== '' ? $keterangan : null,
                    'mode_galeri' => 'slide',
                    'wilayah' => 'Jawa Barat',
                    'sumber_media' => 'WhatsApp',
                    'url_sumber' => null,
                    'sentimen' => null,
                    'skor_sentimen' => null,
                    'sumber_id' => null,
                    'status_publikasi' => 'published',
                    'status_unggulan' => false,
                    'jumlah_dilihat' => 0,
                    'tanggal_publikasi' => now(),
                ]);

                // Foto pertama menjadi gambar utama; foto ke-2 dan seterusnya
                // menjadi baris galeri. Simpan path mentah (bukan signed URL)
                // dan sinkronkan dengan cara hapus-lalu-isi ulang.
                BeritaGaleri::where('berita_id', $berita->id)->delete();

                foreach (array_slice($fotoPaths, 1) as $indeks => $path) {
                    BeritaGaleri::create([
                        'berita_id' => $berita->id,
                        'path' => mb_substr((string) $path, 0, 255),
                        'keterangan' => mb_substr($keterangan . ' ' . ($indeks + 2), 0, 255),
                        'urutan' => $indeks,
                    ]);
                }

                $dataTerkunci['tahap'] = 'terbit';

                ($chatTerkunci ?? $chat)->forceFill([
                    'status' => WhatsappChat::STATUS_SELESAI,
                    'berita_id' => $berita->id,
                    'resume' => $resume,
                    'data_terkumpul' => $dataTerkunci,
                    'terakhir_pesan_pada' => now(),
                ])->save();

                return $berita;
            });
        } catch (QueryException $e) {
            // Simpan kelas, pesan, dan lokasi supaya akar masalah langsung
            // terbaca dari log tanpa membocorkan detail ke pengguna WhatsApp.
            Log::error('Gagal menerbitkan siaran pers dari WhatsApp: ' . $e->getMessage(), [
                'chat_id' => $chat->id,
                'jenis' => class_basename($e),
                'lokasi' => $e->getFile() . ':' . $e->getLine(),
            ]);

            return ['success' => false, 'message' => self::PESAN_GAGAL_SIARAN, 'berita' => null];
        } catch (\Throwable $e) {
            Log::error('Gagal menerbitkan siaran pers dari WhatsApp: ' . $e->getMessage(), [
                'chat_id' => $chat->id,
                'jenis' => class_basename($e),
                'lokasi' => $e->getFile() . ':' . $e->getLine(),
            ]);

            return ['success' => false, 'message' => self::PESAN_GAGAL_SIARAN, 'berita' => null];
        }

        if (! $berita instanceof Berita) {
            return ['success' => false, 'message' => self::PESAN_GAGAL_SIARAN, 'berita' => null];
        }

        if (! $berita->wasRecentlyCreated) {
            return [
                'success' => true,
                'message' => 'Siaran pers untuk percakapan ini sudah terbit: "' . $berita->judul . '".',
                'berita' => $berita,
            ];
        }

        $url = TautanPublik::artikel($berita);
        $namaSitus = $this->nilaiPengaturan('nama_situs') ?: 'Jabar Istimewa';

        $this->kirimPesan(
            $chat->fresh() ?? $chat,
            'Siaran pers terbit: "' . $berita->judul . '".' . "\n" . $url
            . "\n\nTerima kasih, siaran pers Anda sudah tayang di portal " . $namaSitus . "."
        );

        // Broadcast otomatis hanya untuk berita baru; kegagalan broadcast
        // tidak boleh menggagalkan penerbitan.
        try {
            app(WhatsappBroadcastService::class)->kirimOtomatis($berita);
        } catch (\Throwable $e) {
            Log::warning('Gagal menyiapkan broadcast siaran pers: ' . $e->getMessage(), [
                'berita_id' => $berita->id,
            ]);
        }

        return [
            'success' => true,
            'message' => 'Siaran pers "' . $berita->judul . '" berhasil diterbitkan.',
            'berita' => $berita,
        ];
    }

    /**
     * Simpan data terkumpul khusus bot siaran tanpa menyentuh status bot.
     *
     * @param  array<string, mixed>  $data
     */
    protected function simpanDataSiaran(WhatsappChat $chat, array $data): void
    {
        // Gabungkan daftar foto dari balasan paralel supaya tidak tertimpa.
        DB::transaction(function () use ($chat, $data) {
            $terkunci = WhatsappChat::query()->whereKey($chat->id)->lockForUpdate()->first();
            $target = $terkunci ?? $chat;
            $lama = is_array($target->data_terkumpul) ? $target->data_terkumpul : [];

            $paths = array_values(array_unique(array_filter(array_map('strval', array_merge(
                is_array($lama['foto_paths'] ?? null) ? $lama['foto_paths'] : [],
                is_array($data['foto_paths'] ?? null) ? $data['foto_paths'] : []
            )))));

            if ($paths !== []) {
                $data['foto_paths'] = array_slice($paths, 0, 10);
            }

            if (trim((string) ($lama['foto_path'] ?? '')) !== ''
                && trim((string) ($data['foto_path'] ?? '')) === '') {
                $data['foto_path'] = $lama['foto_path'];
            }

            $target->forceFill([
                'data_terkumpul' => $data,
                'terakhir_pesan_pada' => now(),
            ])->save();
        });

        $chat->refresh();
    }

    /**
     * Daftar path foto siaran (maksimal 10).
     *
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    protected function fotoSiaran(array $data): array
    {
        $paths = $data['foto_paths'] ?? null;

        if (! is_array($paths)) {
            return [];
        }

        return array_slice(array_values(array_filter(array_map(
            fn ($path) => is_string($path) ? trim($path) : '',
            $paths
        ))), 0, 10);
    }

    /**
     * Judul siaran pers: baris "Judul:" -> baris pertama sebelum dateline -> kalimat pertama.
     */
    protected function judulSiaranDari(string $naskah): string
    {
        $bagian = $this->pisahNaskahSiaran($naskah);

        if ($bagian['judul'] !== '') {
            return $bagian['judul'];
        }

        $kalimat = $this->kalimatPertamaSiaran($bagian['isi'] !== '' ? $bagian['isi'] : $naskah);

        if ($kalimat !== '') {
            return mb_substr($kalimat, 0, 120);
        }

        return 'Siaran Pers ' . now(self::ZONA_WAKTU)->translatedFormat('d F Y');
    }

    /**
     * Pisahkan naskah siaran menjadi judul dan isi.
     *
     * Aturan redaksi siaran pers: baris 1-5 berisi kandidat judul, sedangkan
     * isi rilis dimulai pada baris dateline ("BANDUNG — ...", "Kota Bandung - ...").
     *
     * @return array{judul: string, isi: string}
     */
    protected function pisahNaskahSiaran(string $naskah): array
    {
        // WhatsApp mengirim penekanan sebagai *teks*, ~coret~, `kode`, dan
        // kutipan "> ". Bersihkan lebih dulu agar judul/isi tidak pernah
        // mengandung simbol markdown.
        $naskah = $this->bersihkanTeksSiaran($naskah);
        $baris = $naskah === '' ? [] : (preg_split('/\n/u', $naskah) ?: []);
        $indeksDateline = null;

        foreach ($baris as $indeks => $item) {
            if ($indeks > 40) {
                break;
            }

            if ($this->adalahDatelineSiaran($item)) {
                $indeksDateline = $indeks;
                break;
            }
        }

        $batasJudul = $indeksDateline ?? count($baris);
        $judul = '';
        $indeksJudul = null;

        // Prioritas: baris "Judul:" / "Title:".
        for ($i = 0; $i < $batasJudul; $i++) {
            $item = trim((string) ($baris[$i] ?? ''));

            if (preg_match('/^(judul|title)\s*:\s*(.+)$/iu', $item, $cocok) === 1) {
                $kandidat = trim((string) $cocok[2]);

                if (mb_strlen($kandidat) >= 5) {
                    $judul = $this->ringkasJudulSiaran($kandidat);
                    $indeksJudul = $i;
                    break;
                }
            }
        }

        // Tanpa "Judul:", baris pertama yang layak sebelum dateline adalah judul.
        if ($judul === '') {
            for ($i = 0; $i < $batasJudul; $i++) {
                $item = trim((string) ($baris[$i] ?? ''));

                if ($item === '' || $this->barisHeaderSiaran($item) || $this->adalahDatelineSiaran($item)) {
                    continue;
                }

                if (mb_strlen($item) >= 15) {
                    $judul = $this->ringkasJudulSiaran($item);
                    $indeksJudul = $i;
                    break;
                }
            }
        }

        // Aturan redaksi: isi berita WAJIB dimulai dari dateline kota.
        if ($indeksDateline !== null) {
            return [
                'judul' => $judul,
                'isi' => trim(implode("\n", array_slice($baris, $indeksDateline))),
            ];
        }

        // Tanpa dateline: buang header/label rilis dan baris judul, lewati
        // baris headline pendek, lalu mulai dari paragraf isi pertama.
        $sisa = [];

        foreach ($baris as $i => $item) {
            if ($i === $indeksJudul) {
                continue;
            }

            $item = trim((string) $item);

            if ($item === '') {
                if ($sisa !== [] && end($sisa) !== '') {
                    $sisa[] = '';
                }

                continue;
            }

            if ($this->barisHeaderSiaran($item)) {
                continue;
            }

            $sisa[] = $item;
        }

        $awal = 0;

        foreach ($sisa as $i => $item) {
            $panjang = mb_strlen($item);
            $titik = preg_match_all('/[.!?]/u', $item);

            if ($panjang >= 140 || ($panjang >= 60 && $titik >= 2) || preg_match('/[.!?]$/u', $item) === 1) {
                $awal = $i;
                break;
            }
        }

        $isi = trim(implode("\n", array_slice($sisa, $awal)));

        if ($isi === '') {
            $isi = trim(implode("\n", $sisa));
        }

        if ($isi === '') {
            $isi = $naskah;
        }

        $barisPertama = trim((string) ((preg_split('/\n/u', $isi) ?: [])[0] ?? ''));

        if (! $this->adalahDatelineSiaran($barisPertama)) {
            $isi = 'BANDUNG — ' . ltrim($isi);
        }

        return ['judul' => $judul, 'isi' => $isi];
    }

    /**
     * Deteksi baris dateline siaran pers, mis. "BANDUNG — ...", "Kota Bandung - ...".
     */
    protected function adalahDatelineSiaran(string $baris): bool
    {
        $baris = trim($baris);
        $baris = trim((string) preg_replace('/^[*~`>\s]+/u', '', $baris));

        if ($baris === '') {
            return false;
        }

        // Dateline bisa berupa satu paragraf panjang ("BANDUNG – Kontingen
        // ..."). Uji hanya bagian awal baris, jangan tolak karena panjang.
        $uji = mb_substr($baris, 0, 300);

        // "BANDUNG — ...", "KAB. BANDUNG — ...", "BANDUNG, (PR) — ..."
        if (preg_match(
            '/^[A-Z][A-Z\.\'’\-]*(?:\s+[A-Z][A-Z\.\'’\-]*){0,3}\s*,?\s*(?:\((?:PR|HUMAS|Humas|Kominfo|Biro Pers)\))?\s*[—–-]\s+\S/u',
            $uji
        ) === 1) {
            return true;
        }

        // "Kota Bandung - ...", "Kabupaten Bandung — ..."
        if (preg_match(
            '/^(?:Kota|Kabupaten|Kab\.|Kecamatan|Desa|Kelurahan)\s+[A-ZÀ-Ý][A-Za-zÀ-ÿ\.\'’]+(?:\s+[A-ZÀ-Ý][A-Za-zÀ-ÿ\.\'’]+){0,2}\s*,?\s*(?:\((?:PR|Humas|Kominfo)\))?\s*[—–-]\s+\S/u',
            $uji
        ) === 1) {
            return true;
        }

        // "Bandung - Bupati ..." (kapitalisasi biasa).
        return preg_match(
            '/^[A-ZÀ-Ý][a-zà-ÿ\.\'’]{2,24}(?:\s+[A-ZÀ-Ý][A-Za-zÀ-ÿ\.\'’]{2,24})?\s*[—–-]\s+[A-ZÀ-Ý"“]/u',
            $uji
        ) === 1;
    }

    /**
     * Bersihkan markdown WhatsApp dan karakter tak terlihat dari naskah.
     */
    protected function bersihkanTeksSiaran(string $teks): string
    {
        $teks = str_replace(
            ["\r\n", "\r", "\u{00A0}", "\u{200B}", "\u{FEFF}"],
            ["\n", "\n", ' ', '', ''],
            $teks
        );

        // Penekanan WhatsApp: *tebal*, ~coret~, `kode`.
        $teks = str_replace(['*', '~', '`'], '', $teks);

        // Miring WhatsApp hanya bila garis bawah membungkus kata utuh,
        // supaya garis bawah di dalam URL/nama berkas tidak ikut dibuang.
        $teks = (string) preg_replace('/(?<![\p{L}\p{N}])_([^_\n]{1,200})_(?![\p{L}\p{N}])/u', '$1', $teks);

        // Penanda kutipan di awal baris.
        $teks = (string) preg_replace('/^[ \t]*>[ \t]?/mu', '', $teks);

        $baris = [];

        foreach (preg_split('/\n/u', $teks) ?: [] as $item) {
            $item = trim((string) preg_replace('/[ \t]+/u', ' ', (string) $item));

            if ($item === '' && ($baris === [] || end($baris) === '')) {
                continue;
            }

            $baris[] = $item;
        }

        while ($baris !== [] && end($baris) === '') {
            array_pop($baris);
        }

        return trim(implode("\n", $baris));
    }

    /**
     * Ambil kalimat pertama yang layak dari sebuah paragraf.
     */
    protected function kalimatPertamaSiaran(string $teks): string
    {
        $bagian = preg_split('/[.!?\n]+/u', trim($teks)) ?: [];
        $kalimat = trim((string) ($bagian[0] ?? ''));

        // Jangan pakai dateline sebagai judul cadangan.
        if ($this->adalahDatelineSiaran($kalimat)) {
            $kalimat = trim((string) preg_replace('/^[^—–\n]{2,80}?[—–-]\s+/u', '', $kalimat));
        }

        return $kalimat;
    }

    /**
     * Batasi judul siaran pers agar tetap satu baris kalimat yang wajar.
     */
    protected function ringkasJudulSiaran(string $baris): string
    {
        $baris = trim($this->bersihkanTeksSiaran($baris));

        if (mb_strlen($baris) > 120) {
            $bagian = preg_split('/(?<=[.!?])\s+/u', $baris, 2) ?: [];
            $kalimat = trim((string) ($bagian[0] ?? ''));

            if (mb_strlen($kalimat) >= 15) {
                $baris = $kalimat;
            }

            if (mb_strlen($baris) > 120) {
                $potong = mb_substr($baris, 0, 120);
                $spasi = mb_strrpos($potong, ' ');
                $baris = ($spasi !== false && $spasi >= 40 ? mb_substr($potong, 0, $spasi) : $potong) . '…';
            }
        }

        return mb_substr($baris, 0, 200);
    }

    /**
     * Baris header/dateline yang tidak layak menjadi judul siaran pers.
     */
    protected function barisHeaderSiaran(string $baris): bool
    {
        $atas = mb_strtoupper(trim((string) preg_replace('/^[*~`>\s]+/u', '', $baris)));

        if ($atas === '') {
            return true;
        }

        if (preg_match('/^(?:SIARAN PERS|PRESS RELEASE|UNTUK DITERBITKAN SEGERA|FOR IMMEDIATE RELEASE|PERS)\b/u', $atas) === 1) {
            return true;
        }

        if (preg_match('/^(NOMOR|NO\.?)\s*:/u', $atas) === 1) {
            return true;
        }

        // Dateline: "JAKARTA, 28 November 2026 — ..." atau "BANDUNG — ...".
        return $this->adalahDatelineSiaran($baris);
    }

    /**
     * Ringkasan siaran pers dari isi rilis (maksimal 300 karakter).
     */
    protected function ringkasanSiaranDari(string $naskah): string
    {
        $naskah = $this->bersihkanTeksSiaran($naskah);
        $isi = $this->pisahNaskahSiaran($naskah)['isi'];

        if ($isi === '') {
            $isi = $naskah;
        }

        // Buang penanda akhir rilis dan prefix dateline agar ringkasan
        // dimulai dari kalimat inti.
        $barisPertama = trim((string) ((preg_split('/\n/u', $isi) ?: [])[0] ?? ''));

        if ($this->adalahDatelineSiaran($barisPertama)) {
            $isi = (string) preg_replace('/^\s*[^—–\n]{2,80}?\s*[—–-]\s+/u', '', $isi, 1);
        }

        $teks = strip_tags($isi);
        $teks = (string) preg_replace('/\(\*\*\)\s*$/u', '', trim($teks));
        $teks = preg_replace('/\s+/u', ' ', $teks) ?? $teks;
        $teks = trim($teks);

        return mb_substr($teks, 0, 300);
    }

    /**
     * Ringkasan otomatis siaran pers memakai OpenRouter.
     *
     * Gagal/kosong -> string kosong agar pemanggil memakai fallback heuristik.
     */
    protected function ringkasanSiaranAi(string $naskah): string
    {
        $bagian = $this->pisahNaskahSiaran($naskah);
        $judul = $bagian['judul'] !== '' ? $bagian['judul'] : $this->judulSiaranDari($naskah);
        $isi = trim(strip_tags($bagian['isi'] !== '' ? $bagian['isi'] : $naskah));

        if ($isi === '') {
            return '';
        }

        // Jangan sertakan dateline pada bahan ringkasan.
        $barisPertama = trim((string) ((preg_split('/\n/u', $isi) ?: [])[0] ?? ''));

        if ($this->adalahDatelineSiaran($barisPertama)) {
            $isi = (string) preg_replace('/^\s*[^—–\n]{2,80}?\s*[—–-]\s+/u', '', $isi, 1);
        }

        $isi = trim((string) preg_replace('/\s+/u', ' ', $isi));
        $isi = mb_substr($isi, 0, 5000);

        if (mb_strlen($isi) < 60) {
            return '';
        }

        try {
            $hasil = $this->openRouter->chat([
                [
                    'role' => 'system',
                    'content' => 'Anda editor berita Indonesia. Tulis ringkasan siaran pers dalam 2-3 kalimat, maksimal 280 karakter, bahasa Indonesia baku dan lugas. '
                        . 'Jangan mengarang fakta baru di luar teks. Jangan memakai kata "siaran pers" atau "rilis". '
                        . 'Jangan memakai tanda bintang, markdown, tanda kutip, atau baris baru. Keluarkan hanya teks ringkasan.',
                ],
                [
                    'role' => 'user',
                    'content' => 'Judul: ' . $judul . "\n\nIsi:\n" . $isi,
                ],
            ], [
                'model' => $this->openRouter->getModelResume(),
                'max_tokens' => 220,
                'temperature' => 0.2,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Bot WhatsApp: ringkasan AI siaran gagal: ' . $e->getMessage());

            return '';
        }

        if (! ($hasil['success'] ?? false)) {
            Log::warning('Bot WhatsApp: ringkasan AI siaran tidak tersedia: ' . (string) ($hasil['message'] ?? 'unknown'));

            return '';
        }

        $teks = $this->bersihkanTeksSiaran((string) ($hasil['content'] ?? ''));
        $teks = (string) preg_replace('/^(?:ringkasan|resume|summary)\s*:\s*/iu', '', $teks);
        // Ringkasan berita tidak memakai tanda kutip; model kadang tetap
        // menyertakannya meski diminta tidak.
        $teks = str_replace(['"', '“', '”', '„', '‟'], '', $teks);
        $teks = trim($teks, " \t\n\r'‘’");
        $teks = trim((string) preg_replace('/\s+/u', ' ', $teks));

        if (mb_strlen($teks) < 30) {
            return '';
        }

        if (mb_strlen($teks) > 300) {
            $potong = rtrim(mb_substr($teks, 0, 300));
            $akhir = 0;

            foreach (['. ', '! ', '? '] as $tanda) {
                $pos = mb_strrpos($potong, $tanda);

                if ($pos !== false && $pos + 1 > $akhir) {
                    $akhir = $pos + 1;
                }
            }

            if ($akhir >= 120) {
                // Potong di akhir kalimat agar ringkasan tidak menggantung.
                $teks = rtrim(mb_substr($potong, 0, $akhir));
            } else {
                $spasi = mb_strrpos($potong, ' ');

                if ($spasi !== false && $spasi >= 120) {
                    $potong = mb_substr($potong, 0, $spasi);
                }

                $teks = rtrim($potong, " ,.;:") . '…';
            }
        }

        return $teks;
    }

    /**
     * Susun isi_konten siaran pers: hanya paragraf naskah.
     * Foto pendukung disimpan sebagai baris galeri, bukan di dalam isi.
     */
    protected function isiKontenSiaran(string $naskah): string
    {
        $bagian = $this->pisahNaskahSiaran($naskah);
        $isi = $bagian['isi'] !== '' ? $bagian['isi'] : $this->bersihkanTeksSiaran($naskah);
        $isi = (string) preg_replace('/\(\*\*\)\s*$/u', '', trim($isi));
        $isi = $this->bersihkanTeksSiaran($isi);

        // Konten berita wajib diawali dateline kota.
        $barisAwal = trim((string) ((preg_split('/\n/u', $isi) ?: [])[0] ?? ''));

        if ($barisAwal !== '' && ! $this->adalahDatelineSiaran($barisAwal)) {
            $isi = 'BANDUNG — ' . ltrim($isi);
        }

        // Naskah WhatsApp sering memakai baris berisi spasi sebagai pemisah
        // paragraf; perlakukan sebagai pemisah juga, bukan bagian paragraf.
        $paragraf = preg_split('/\n[ \t]*\n/u', trim($isi)) ?: [trim($isi)];
        $html = [];

        foreach ($paragraf as $blok) {
            $blok = trim((string) $blok);

            if ($blok === '') {
                continue;
            }

            // Label rilis ("PERS", "SIARAN PERS") bukan bagian isi berita.
            if ($this->barisHeaderSiaran($blok) && ! $this->adalahDatelineSiaran($blok)) {
                continue;
            }

            $html[] = '<p>' . nl2br(e($blok), false) . '</p>';
        }

        return implode("\n", $html);
    }

    /**
     * Kategori berita "Siaran Pers"; fallback berita utama/kategori pertama.
     */
    protected function kategoriSiaranPers(): ?KategoriBerita
    {
        try {
            return KategoriBerita::firstOrCreate(
                ['slug' => 'siaran-pers'],
                ['nama_kategori' => 'Siaran Pers', 'kode_warna_hex' => '#1bb55c']
            );
        } catch (\Throwable $e) {
            Log::warning('Bot WhatsApp: gagal menyiapkan kategori Siaran Pers: ' . $e->getMessage());
        }

        return KategoriBerita::query()->where('slug', 'berita-utama')->first()
            ?? KategoriBerita::query()->orderBy('nama_kategori')->first();
    }

    /**
     * Slug unik berita dengan suffix -2, -3, dst.
     */
    protected function slugUnikBerita(string $judul): string
    {
        $dasar = Str::slug($judul) ?: 'siaran-pers';
        $slug = $dasar;
        $urut = 2;

        while (Berita::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $dasar . '-' . $urut;
            $urut++;
        }

        return mb_substr($slug, 0, 255);
    }

    /**
     * Kirim balasan manual dari panel admin.
     *
     * @return array{success: bool, message: string}
     */
    public function balasManual(WhatsappChat $chat, string $teks): array
    {
        $teks = trim($teks);

        if ($teks === '') {
            return ['success' => false, 'message' => 'Pesan tidak boleh kosong.'];
        }

        $hasil = $this->evolution->sendTextMessage($chat->nomor_whatsapp, $teks);
        $sukses = (bool) ($hasil['success'] ?? false);
        $botSemulaAktif = (bool) $chat->bot_aktif;

        if ($sukses) {
            $payload = is_array($hasil['data'] ?? null) ? $hasil['data'] : null;
            $waMessageId = $payload['key']['id'] ?? null;

            $this->simpanPesan(
                $chat,
                WhatsappPesan::ARAH_KELUAR,
                $teks,
                is_string($waMessageId) ? $waMessageId : null,
                $payload
            );

            // Setelah admin turun tangan, bot dijeda agar tidak membalas
            // otomatis di tengah percakapan manual.
            $chat->forceFill([
                'terakhir_pesan_pada' => now(),
                'bot_aktif' => false,
            ])->save();
        } else {
            Log::warning('Balasan manual WhatsApp gagal dikirim.', [
                'chat_id' => $chat->id,
                'message' => $hasil['message'] ?? null,
            ]);
        }

        $pesanSukses = $botSemulaAktif
            ? 'Pesan terkirim. Bot dijeda untuk percakapan ini agar tidak membalas otomatis.'
            : 'Pesan terkirim.';

        return [
            'success' => $sukses,
            'message' => $sukses
                ? $pesanSukses
                : (string) ($hasil['message'] ?? 'Gagal mengirim pesan.'),
        ];
    }

    /**
     * Kirim pesan melalui Evolution dan simpan sebagai pesan keluar.
     *
     * @return array<string, mixed>
     */
    protected function kirimPesan(WhatsappChat $chat, string $teks): array
    {
        $teks = trim($teks);

        if ($teks === '') {
            return ['success' => false, 'message' => 'Pesan kosong.'];
        }

        $hasil = $this->evolution->sendTextMessage($chat->nomor_whatsapp, $teks);
        $payload = is_array($hasil['data'] ?? null) ? $hasil['data'] : null;
        $waMessageId = $payload['key']['id'] ?? null;

        $this->simpanPesan(
            $chat,
            WhatsappPesan::ARAH_KELUAR,
            $teks,
            is_string($waMessageId) ? $waMessageId : null,
            $payload
        );

        $chat->forceFill(['terakhir_pesan_pada' => now()])->save();

        return $hasil;
    }

    /**
     * Simpan pesan percakapan; null bila duplikat atau gagal.
     *
     * @param  array<string, mixed>|null  $payload
     */
    protected function simpanPesan(
        WhatsappChat $chat,
        string $arah,
        ?string $isi,
        ?string $waMessageId = null,
        ?array $payload = null,
        string $tipe = 'teks'
    ): ?WhatsappPesan {
        if ($waMessageId !== null && $waMessageId !== '') {
            $sudahAda = WhatsappPesan::query()->where('wa_message_id', $waMessageId)->exists();

            if ($sudahAda) {
                return null;
            }
        }

        try {
            return WhatsappPesan::create([
                'chat_id' => $chat->id,
                'arah' => $arah,
                'tipe' => $tipe,
                'isi' => $isi,
                'payload' => $payload,
                'wa_message_id' => $waMessageId ?: null,
            ]);
        } catch (QueryException $e) {
            Log::warning('Gagal menyimpan pesan WhatsApp: ' . $e->getMessage(), [
                'chat_id' => $chat->id,
                'arah' => $arah,
            ]);

            return null;
        }
    }

    /**
     * Ambil chat aktif terakhir untuk nomor tertentu, hormati batas waktu.
     * Bila $botId diberikan, hanya cari chat pada bot tersebut.
     */
    protected function chatAktif(string $nomor, ?string $botId = null): ?WhatsappChat
    {
        $query = WhatsappChat::query()
            ->where('nomor_whatsapp', $nomor)
            ->where('status', WhatsappChat::STATUS_AKTIF);

        if ($botId !== null && $botId !== '') {
            $query->where('bot_id', $botId);
        }

        $chat = $query
            ->orderByDesc('terakhir_pesan_pada')
            ->orderByDesc('dibuat_pada')
            ->first();

        if ($chat === null) {
            return null;
        }

        $acuan = $chat->terakhir_pesan_pada ?? $chat->dibuat_pada;
        $bot = $this->botUntukChat($chat);
        $timeoutJam = $bot !== null
            ? max(1, (int) $bot->timeout_jam)
            : max(1, (int) $this->nilaiPengaturan('wa_bot_timeout_jam', '24'));

        if ($acuan !== null && $acuan->lt(now()->subHours($timeoutJam))) {
            $chat->forceFill([
                'status' => WhatsappChat::STATUS_DITUTUP,
                'bot_aktif' => false,
            ])->save();

            return null;
        }

        return $chat;
    }

    /**
     * Apakah bot global diaktifkan pada pengaturan.
     */
    protected function botAktifGlobal(): bool
    {
        $nilai = strtolower(trim($this->nilaiPengaturan('wa_bot_aktif', '0')));

        return in_array($nilai, ['1', 'true', 'on', 'ya', 'yes'], true);
    }

    /**
     * Cari bot aktif berdasarkan kata pemicu di awal pesan.
     *
     * @return array{bot: WhatsappBot, sisa: string}|null
     */
    public function pemicuNonMarketing(string $text): bool
    {
        return $this->cocokkanPemicuBot($text) !== null || $this->polaKonfirmasiSiaran($text);
    }

    public function simpanMediaMarketing(WhatsappChat $chat, WhatsappPesan $message, array $item): void
    {
        $raw = $this->pesanEfektif($item['message'] ?? []);
        $media = $this->prosesMediaMasuk($chat, $raw, $item, $this->ekstrakLokasiPesan($raw));
        $this->terapkanMediaMasuk($chat, $message, $media);
    }

    protected function cocokkanPemicuBot(string $teks): ?array
    {
        $daftarBot = $this->daftarBotAktif()->reject(fn ($bot) => $bot->adalahMarketing());

        // "OK SIARAN" adalah perintah eksklusif bot siaran pers. Arahkan selalu
        // ke bot siaran walau ada chat bot lain (mis. laporan) yang lebih baru,
        // agar balasan konfirmasi tidak tertukar antarbot pada nomor yang sama.
        if ($this->polaKonfirmasiSiaran($teks)) {
            $botSiaran = $daftarBot->first(fn ($bot) => $bot->adalahSiaran());

            if ($botSiaran !== null) {
                return ['bot' => $botSiaran, 'sisa' => trim($teks)];
            }
        }

        foreach ($daftarBot as $bot) {
            $sisa = $this->cocokkanPemicuSatu($teks, (string) $bot->kata_pemicu);

            if ($sisa !== null) {
                return ['bot' => $bot, 'sisa' => $sisa];
            }
        }

        return null;
    }

    /**
     * Cocokkan satu kata pemicu pada awal teks; kembalikan sisa teks atau null.
     */
    protected function cocokkanPemicuSatu(string $teks, string $kunci): ?string
    {
        $kunci = trim($kunci);

        if ($kunci === '') {
            return null;
        }

        $alternatif = [preg_quote($kunci, '/')];

        if (strcasecmp($kunci, WhatsappBot::KUNCI_LAPOR) === 0) {
            $alternatif[] = 'laporkan';
        }

        $pola = '/^\s*\/?(?:' . implode('|', $alternatif) . ')\b/iu';

        if (preg_match($pola, $teks) !== 1) {
            return null;
        }

        return trim((string) preg_replace($pola, '', $teks, 1));
    }

    /**
     * Bot pemilik chat; fallback ke bot laporan untuk chat lama.
     */
    protected function botUntukChat(WhatsappChat $chat): ?WhatsappBot
    {
        if (! empty($chat->bot_id)) {
            $bot = $chat->relationLoaded('bot') ? $chat->bot : $chat->bot()->first();

            if ($bot !== null) {
                return $bot;
            }
        }

        return WhatsappBot::query()
            ->where('tipe', WhatsappBot::TIPE_LAPORAN)
            ->orderBy('urutan')
            ->first();
    }

    /**
     * Daftar bot aktif terurut; membangun bawaan bila tabel masih kosong.
     *
     * @return \Illuminate\Support\Collection<int, WhatsappBot>
     */
    protected function daftarBotAktif()
    {
        $daftar = WhatsappBot::query()->aktif()->orderBy('urutan')->orderBy('nama')->get();

        if ($daftar->isEmpty()) {
            WhatsappBot::pastikanBawaan();
            $daftar = WhatsappBot::query()->aktif()->orderBy('urutan')->orderBy('nama')->get();
        }

        return $daftar;
    }

    /**
     * Sapaan bot; fallback ke sapaan bawaan sesuai tipe.
     */
    protected function sapaanBot(WhatsappBot $bot): string
    {
        $sapaan = trim((string) $bot->sapaan);

        if ($sapaan === '') {
            $sapaan = $bot->adalahBerita() ? self::sapaanBeritaBawaan() : self::sapaanBawaan();
        }

        $namaSitus = $this->nilaiPengaturan('nama_situs') ?: 'Jabar Istimewa';

        // Dukung placeholder dan teks sapaan lama yang masih memakai nama merek hardcoded.
        return str_replace(['{nama_situs}', '{situs}', 'Kormi Jabar'], $namaSitus, $sapaan);
    }

    /**
     * Kata pemicu utama bot untuk petunjuk ke pengguna.
     */
    protected function kataPemicuUtama(WhatsappBot $bot): string
    {
        $kunci = trim((string) $bot->kata_pemicu);

        return $kunci !== '' ? $kunci : $bot->kunci;
    }

    /**
     * Daftar field data sesuai tipe bot.
     *
     * @return array<int, string>
     */
    protected function fieldDataBot(?WhatsappBot $bot = null): array
    {
        return ($bot !== null && $bot->adalahBerita()) ? self::FIELD_DATA_BERITA : self::FIELD_DATA;
    }

    /**
     * Model chat efektif bot (fallback ke model global).
     */
    protected function modelChatBot(WhatsappBot $bot): string
    {
        $model = trim((string) $bot->model_chat);

        return $model !== '' ? $model : $this->openRouter->getModelChat();
    }

    /**
     * Model resume efektif bot (fallback ke model global).
     */
    protected function modelResumeBot(WhatsappBot $bot): string
    {
        $model = trim((string) $bot->model_resume);

        return $model !== '' ? $model : $this->openRouter->getModelResume();
    }

    /**
     * Petakan kategori bebas dari AI ke slug kategori yang tersedia.
     */
    protected function petakanKategori(string $kategori): string
    {
        $input = strtolower(trim($kategori));

        try {
            $daftar = LaporanKategori::query()->get(['slug', 'nama_kategori']);
        } catch (\Throwable $e) {
            $daftar = collect();
        }

        if ($daftar->isEmpty()) {
            return array_key_exists($input, self::KATEGORI_BAWAAN) ? $input : 'lainnya';
        }

        foreach ($daftar as $item) {
            if (strtolower((string) $item->slug) === $input
                || strtolower((string) $item->nama_kategori) === $input
            ) {
                return (string) $item->slug;
            }
        }

        foreach ($daftar as $item) {
            $slug = strtolower((string) $item->slug);
            $nama = strtolower((string) $item->nama_kategori);

            if (($input !== '' && str_contains($nama, $input)) || str_contains($input, $slug)) {
                return (string) $item->slug;
            }
        }

        return $daftar->contains('slug', 'lainnya') ? 'lainnya' : (string) $daftar->first()->slug;
    }

    /**
     * Normalisasi tanggal kejadian; tanggal tidak valid atau masa depan menjadi hari ini.
     */
    protected function tanggalKejadian(mixed $nilai): string
    {
        $hariIni = now(self::ZONA_WAKTU)->startOfDay();

        try {
            $tanggal = Carbon::parse((string) $nilai, self::ZONA_WAKTU)->startOfDay();
        } catch (\Throwable $e) {
            return $hariIni->toDateString();
        }

        if ($tanggal->greaterThan($hariIni)) {
            return $hariIni->toDateString();
        }

        return $tanggal->toDateString();
    }

    /**
     * Judul cadangan dari kalimat pertama kronologi.
     */
    protected function judulDariKronologi(string $kronologi): string
    {
        $bagian = preg_split('/[.!?\n]+/u', trim($kronologi));
        $kalimat = trim((string) ($bagian[0] ?? ''));

        if ($kalimat === '') {
            return 'Laporan Warga';
        }

        return mb_substr($kalimat, 0, 150);
    }

    /**
     * Ambil nilai teks dari data terkumpul dengan batas panjang.
     */
    protected function nilaiTeks(array $data, string $kunci, int $maks): ?string
    {
        $nilai = trim((string) ($data[$kunci] ?? ''));

        return $nilai === '' ? null : mb_substr($nilai, 0, $maks);
    }

    /**
     * Bangun resume ringkas bila AI tidak menyediakannya.
     */
    protected function susunResume(array $data): string
    {
        $judul = trim((string) ($data['judul'] ?? ''));
        $lokasi = trim((string) ($data['lokasi'] ?? ''));
        $kronologi = trim((string) ($data['kronologi'] ?? ''));
        $nama = trim((string) ($data['nama'] ?? ''));
        $kategori = $this->petakanKategori((string) ($data['kategori'] ?? ''));
        $wilayah = implode(', ', array_filter([
            trim((string) ($data['desa'] ?? '')),
            trim((string) ($data['kecamatan'] ?? '')),
            trim((string) ($data['kabupaten'] ?? '')),
            trim((string) ($data['provinsi'] ?? '')),
        ]));

        $kalimat = [];

        $kalimat[] = 'Laporan mengenai ' . ($judul !== '' ? $judul : 'peristiwa warga')
            . ($lokasi !== '' ? ' di ' . $lokasi : '')
            . ($wilayah !== '' ? ' (' . $wilayah . ')' : '') . '.';

        $namaKategori = self::KATEGORI_BAWAAN[$kategori] ?? ucfirst(str_replace('-', ' ', $kategori));
        $kalimat[] = 'Laporan dikategorikan sebagai ' . $namaKategori . '.';

        if ($kronologi !== '') {
            $ringkas = mb_substr($kronologi, 0, 400);
            $kalimat[] = rtrim($ringkas, '.!? ') . '.';
        }

        if ($nama !== '') {
            $kalimat[] = 'Pelapor: ' . $nama . '.';
        }

        return implode(' ', $kalimat);
    }

    /**
     * Buat nomor laporan unik: LJ- + ymd + 4 huruf kapital.
     */
    protected function buatNomorLaporan(): string
    {
        do {
            $nomor = 'LJ-' . now(self::ZONA_WAKTU)->format('ymd') . '-' . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 4);
        } while (LaporanWarga::query()->where('nomor_laporan', $nomor)->exists());

        return $nomor;
    }

    /**
     * Baca pengaturan dengan bawaan aman.
     */
    protected function nilaiPengaturan(string $kunci, string $bawaan = ''): string
    {
        $nilai = PengaturanSitus::ambil($kunci, $bawaan);

        return $nilai === null ? '' : trim((string) $nilai);
    }
}
