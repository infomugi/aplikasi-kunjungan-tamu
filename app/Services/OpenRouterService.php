<?php

namespace App\Services;

use App\Models\Core\PengaturanSitus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterService
{
    public const MODEL_CHAT_BAWAAN = 'deepseek/deepseek-v4.1-flash';

    public const MODEL_RESUME_BAWAAN = 'openai/gpt-4o-mini';

    /**
     * Model bawaan untuk menulis ulang (rewrite) naskah berita.
     */
    public const MODEL_BERITA_BAWAAN = 'openai/gpt-4o-mini';

    /**
     * Daftar model cadangan bila daftar resmi dari OpenRouter gagal dimuat.
     *
     * @var array<string, string>
     */
    public const DAFTAR_MODEL_BAWAAN = [
        'openai/gpt-4o-mini' => 'OpenAI GPT-4o mini',
        'openai/gpt-4o' => 'OpenAI GPT-4o',
        'google/gemini-2.5-flash' => 'Google Gemini 2.5 Flash',
        'google/gemini-2.5-pro' => 'Google Gemini 2.5 Pro',
        'anthropic/claude-haiku-4.5' => 'Anthropic Claude Haiku 4.5',
        'anthropic/claude-sonnet-4.5' => 'Anthropic Claude Sonnet 4.5',
        'deepseek/deepseek-v3.2' => 'DeepSeek V3.2',
        'deepseek/deepseek-v4.1-flash' => 'DeepSeek V4.1 Flash',
        'meta-llama/llama-4-maverick' => 'Meta Llama 4 Maverick',
        'mistralai/mistral-large' => 'Mistral Large',
    ];

    /**
     * Batas token minimum untuk balasan chat berformat JSON.
     *
     * Skema laporan/berita cukup panjang; 800 token sering membuat JSON
     * terpotong sehingga bot mengirim pesan kendala teknis. Model reasoning
     * (DeepSeek thinking, Gemini thinking, dsb.) juga memakai jatah yang sama
     * untuk penalaran internal, sehingga minimum dinaikkan lagi.
     */
    public const MAX_TOKENS_CHAT_MINIMUM = 3200;

    public const MAX_TOKENS_CHAT_BAWAAN = 3200;

    public const MAX_TOKENS_RESUME_MINIMUM = 4000;

    public const MAX_TOKENS_RESUME_BAWAAN = 4000;

    /**
     * Batas token maksimum yang boleh diatur dari UI.
     */
    public const MAX_TOKENS_MAKSIMUM = 8000;

    /**
     * Base URL API OpenRouter (tanpa garis miring di akhir).
     */
    public function getBaseUrl(): string
    {
        return rtrim((string) config('services.openrouter.url', 'https://openrouter.ai/api/v1'), '/');
    }

    /**
     * API key OpenRouter dari pengaturan situs, fallback ke konfigurasi/env.
     */
    public function getApiKey(): string
    {
        $dariPengaturan = trim((string) PengaturanSitus::ambil('openrouter_api_key', ''));

        if ($dariPengaturan !== '') {
            return $dariPengaturan;
        }

        return trim((string) config('services.openrouter.key', ''));
    }

    /**
     * Model untuk membalas chat dan mengekstrak data laporan.
     */
    public function getModelChat(): string
    {
        $dariPengaturan = trim((string) PengaturanSitus::ambil('openrouter_model_chat', ''));

        if ($dariPengaturan !== '') {
            return $dariPengaturan;
        }

        return trim((string) config('services.openrouter.model_chat', self::MODEL_CHAT_BAWAAN))
            ?: self::MODEL_CHAT_BAWAAN;
    }

    /**
     * Model khusus untuk menyusun resume/ringkasan akhir laporan.
     */
    public function getModelResume(): string
    {
        $dariPengaturan = trim((string) PengaturanSitus::ambil('openrouter_model_resume', ''));

        if ($dariPengaturan !== '') {
            return $dariPengaturan;
        }

        return trim((string) config('services.openrouter.model_resume', self::MODEL_RESUME_BAWAAN))
            ?: self::MODEL_RESUME_BAWAAN;
    }

    /**
     * Model khusus untuk menulis ulang (rewrite) naskah berita.
     *
     * Bila belum diatur, gunakan model resume agar tetap konsisten dengan
     * kualitas penyusunan naskah yang sudah ada.
     */
    public function getModelBerita(): string
    {
        $dariPengaturan = trim((string) PengaturanSitus::ambil('openrouter_model_berita', ''));

        if ($dariPengaturan !== '') {
            return $dariPengaturan;
        }

        return trim($this->getModelResume()) ?: self::MODEL_BERITA_BAWAAN;
    }

    /**
     * Daftar model yang tersedia di OpenRouter (id => nama tampilan).
     *
     * Hasil sukses di-cache satu jam per API key. Kegagalan tidak di-cache
     * dan selalu mengembalikan array kosong tanpa melempar exception.
     *
     * @return array<string, string>
     */
    public function daftarModel(?string $apiKey = null): array
    {
        $daftar = [];

        foreach ($this->katalogModel($apiKey) as $id => $info) {
            $daftar[$id] = (string) ($info['nama'] ?? '') !== '' ? (string) $info['nama'] : $id;
        }

        return $daftar;
    }

    /**
     * Katalog model lengkap beserta harga per token.
     *
     * Dipakai pemilih model per aksi (FR-21 M2/M5): harga `prompt`/`completion`
     * dari endpoint `/models` dibutuhkan agar estimasi biaya sebelum dispatch
     * memakai harga model yang benar-benar dipilih. Bentuk hasil:
     * `id => ['nama' => string, 'prompt' => ?float, 'completion' => ?float]`
     * dengan harga dalam USD per token (null bila provider tidak mengirimnya).
     *
     * Cache kaya disimpan terpisah dari cache lama `daftar_model` agar
     * konsumen lama (halaman Pengaturan) tidak berubah bentuk. Bila hanya
     * cache lama yang tersedia, entri lamanya dipakai tanpa harga.
     *
     * @return array<string, array{nama: string, prompt: ?float, completion: ?float}>
     */
    public function katalogModel(?string $apiKey = null, bool $paksaPerbarui = false): array
    {
        $kunci = $this->keyKatalog($apiKey);
        $cacheLama = 'openrouter.daftar_model.'.md5($kunci);
        $cacheKaya = 'openrouter.katalog_model.'.md5($kunci);

        if (! $paksaPerbarui) {
            $tersimpan = $this->bacaKatalogTersimpan($cacheKaya, $cacheLama);

            if ($tersimpan !== null) {
                return $tersimpan;
            }
        }

        try {
            $permintaan = Http::connectTimeout(5)->timeout(12)->acceptJson();

            if ($kunci !== '') {
                $permintaan = $permintaan->withToken($kunci);
            }

            $response = $permintaan->get($this->getBaseUrl().'/models');
        } catch (\Throwable $e) {
            Log::warning('OpenRouter daftar model gagal: '.$e->getMessage());

            return [];
        }

        if ($response->failed()) {
            Log::warning('OpenRouter daftar model ditolak (HTTP '.$response->status().').');

            return [];
        }

        $katalog = [];

        foreach ((array) $response->json('data', []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $id = trim((string) ($item['id'] ?? ''));

            if ($id === '') {
                continue;
            }

            $nama = trim((string) ($item['name'] ?? ''));
            $harga = is_array($item['pricing'] ?? null) ? $item['pricing'] : [];

            $katalog[$id] = [
                'nama' => $nama !== '' ? $nama : $id,
                'prompt' => $this->angkaHarga($harga['prompt'] ?? null),
                'completion' => $this->angkaHarga($harga['completion'] ?? null),
            ];
        }

        if ($katalog === []) {
            return [];
        }

        uasort($katalog, fn (array $a, array $b): int => strcasecmp((string) $a['nama'], (string) $b['nama']));

        try {
            // Turunan `id => nama` dihitung langsung dari katalog; memanggil
            // `daftarModel()` di sini akan membaca ulang cache yang belum terisi
            // dan memicu permintaan HTTP kedua.
            $daftarLama = [];
            foreach ($katalog as $id => $info) {
                $daftarLama[$id] = (string) ($info['nama'] ?? '') !== '' ? (string) $info['nama'] : (string) $id;
            }

            Cache::put($cacheKaya, $katalog, 3600);
            Cache::put($cacheLama, $daftarLama, 3600);
        } catch (\Throwable $e) {
            Log::warning('OpenRouter daftar model gagal di-cache: '.$e->getMessage());
        }

        return $katalog;
    }

    /**
     * Katalog model dari cache SAJA — tidak pernah melakukan permintaan HTTP.
     *
     * Dipakai jalur render halaman (FR-21 D-1): render tidak boleh memicu
     * permintaan `/models` karena terjadi pada setiap round-trip Livewire.
     * Array kosong berarti cache dingin dan daftar lengkap belum dimuat.
     *
     * @return array<string, array{nama: string, prompt: ?float, completion: ?float}>
     */
    public function katalogModelTersimpan(?string $apiKey = null): array
    {
        $kunci = $this->keyKatalog($apiKey);

        return $this->bacaKatalogTersimpan(
            'openrouter.katalog_model.'.md5($kunci),
            'openrouter.daftar_model.'.md5($kunci)
        ) ?? [];
    }

    /**
     * Baca cache katalog (bentuk kaya lalu bentuk lama) tanpa HTTP.
     *
     * @return array<string, array{nama: string, prompt: ?float, completion: ?float}>|null
     */
    private function bacaKatalogTersimpan(string $cacheKaya, string $cacheLama): ?array
    {
        try {
            $tersimpan = Cache::get($cacheKaya);
        } catch (\Throwable) {
            // Cache tidak tersedia: lanjutkan tanpa cache agar UI tetap jalan.
            $tersimpan = null;
        }

        if (is_array($tersimpan) && $tersimpan !== []) {
            return $tersimpan;
        }

        // Kompatibilitas: cache lama (id => nama) dari rilis sebelumnya.
        try {
            $lama = Cache::get($cacheLama);
        } catch (\Throwable) {
            $lama = null;
        }

        if (! is_array($lama) || $lama === []) {
            return null;
        }

        $katalog = [];
        foreach ($lama as $id => $nama) {
            $katalog[(string) $id] = [
                'nama' => (string) $nama,
                'prompt' => null,
                'completion' => null,
            ];
        }

        return $katalog;
    }

    /**
     * Kunci API untuk pemisahan bucket cache katalog. Tanpa argumen dipakai key
     * dari pengaturan (FR-21 D-6) supaya harga model diambil dari akun yang
     * sama dengan panggilan AI, bukan dari katalog publik tanpa key.
     */
    private function keyKatalog(?string $apiKey): string
    {
        $kunci = trim((string) ($apiKey ?? ''));

        if ($kunci !== '') {
            return $kunci;
        }

        try {
            return trim($this->getApiKey());
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Harga model terpilih (USD per token) untuk estimasi biaya aksi.
     *
     * @return array{prompt: float, completion: float}|null
     */
    public function hargaModel(string $model, ?string $apiKey = null): ?array
    {
        $id = trim($model);

        if ($id === '') {
            return null;
        }

        $info = $this->katalogModel($apiKey)[$id] ?? null;

        if (! is_array($info) || $info['prompt'] === null || $info['completion'] === null) {
            return null;
        }

        return [
            'prompt' => (float) $info['prompt'],
            'completion' => (float) $info['completion'],
        ];
    }

    /** Ubah nilai harga provider menjadi angka non-negatif, selain itu null. */
    private function angkaHarga(mixed $nilai): ?float
    {
        if (! is_numeric($nilai)) {
            return null;
        }

        $angka = (float) $nilai;

        return is_finite($angka) && $angka >= 0 ? $angka : null;
    }

    /**
     * Batas token untuk balasan chat dan ekstraksi data JSON.
     */
    public function getMaxTokensChat(): int
    {
        $nilai = trim((string) PengaturanSitus::ambil('openrouter_max_tokens_chat', ''));

        // Kompatibilitas pengaturan lama yang masih memakai satu nilai token.
        if ($nilai === '') {
            $nilai = trim((string) PengaturanSitus::ambil('openrouter_max_tokens', ''));
        }

        return $this->batasiToken($nilai, self::MAX_TOKENS_CHAT_MINIMUM, self::MAX_TOKENS_CHAT_BAWAAN);
    }

    /**
     * Batas token untuk resume laporan dan naskah berita.
     */
    public function getMaxTokensResume(): int
    {
        $nilai = trim((string) PengaturanSitus::ambil('openrouter_max_tokens_resume', ''));

        return $this->batasiToken($nilai, self::MAX_TOKENS_RESUME_MINIMUM, self::MAX_TOKENS_RESUME_BAWAAN);
    }

    /**
     * Batasi nilai token agar tidak kosong, terlalu kecil, atau di luar UI.
     */
    protected function batasiToken(string $nilai, int $minimum, int $bawaan): int
    {
        $angka = (int) $nilai;

        if ($angka <= 0) {
            return $bawaan;
        }

        return min(max($angka, $minimum), self::MAX_TOKENS_MAKSIMUM);
    }

    /**
     * Model chat aktif (nama lama dipertahankan untuk kompatibilitas).
     */
    public function getModel(): string
    {
        return $this->getModelChat();
    }

    /**
     * Kirim percakapan chat ke OpenRouter.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     * @param  string|null  $apiKeyOverride  API key sementara (mis. saat uji koneksi sebelum disimpan).
     * @return array{success: bool, content: string|null, message: string|null, usage: array|null}
     */
    public function chat(array $messages, array $options = [], ?string $apiKeyOverride = null): array
    {
        $apiKey = trim((string) ($apiKeyOverride ?? ''));

        if ($apiKey === '') {
            $apiKey = $this->getApiKey();
        }

        if ($apiKey === '') {
            return [
                'success' => false,
                'content' => null,
                'message' => 'API key OpenRouter belum dikonfigurasi. Silakan isi pada pengaturan integrasi.',
                'usage' => null,
            ];
        }

        $muatan = array_merge([
            'model' => $this->getModel(),
            'messages' => $messages,
            'temperature' => (float) PengaturanSitus::ambil('openrouter_temperature', 0.4),
            'max_tokens' => $this->getMaxTokensChat(),
        ], $options);

        // Pesan selalu berasal dari pemanggil, tidak boleh ditimpa opsi.
        $muatan['messages'] = $messages;

        if (empty($muatan['model'])) {
            $muatan['model'] = $this->getModel();
        }

        try {
            $response = Http::connectTimeout(8)
                ->timeout(30)
                ->withToken($apiKey)
                ->withHeaders([
                    'HTTP-Referer' => (string) config('app.url', ''),
                    'X-Title' => (string) PengaturanSitus::ambil('nama_situs', config('app.name', 'Laravel')),
                ])
                ->acceptJson()
                ->post($this->getBaseUrl().'/chat/completions', $muatan);
        } catch (ConnectionException $e) {
            Log::warning('OpenRouter chat gagal terhubung: '.$e->getMessage());

            return [
                'success' => false,
                'content' => null,
                'message' => 'Tidak dapat terhubung ke layanan OpenRouter. Periksa koneksi internet server.',
                'usage' => null,
                'finish_reason' => null,
                'http_status' => null,
            ];
        } catch (\Throwable $e) {
            Log::error('OpenRouter chat error: '.$e->getMessage());

            return [
                'success' => false,
                'content' => null,
                'message' => 'Terjadi kesalahan saat menghubungi layanan OpenRouter.',
                'usage' => null,
                'finish_reason' => null,
                'http_status' => null,
            ];
        }

        if ($response->failed()) {
            $pesanMentah = $response->json('error.message')
                ?? $response->json('message')
                ?? 'Permintaan ke OpenRouter gagal (HTTP '.$response->status().').';

            // Detail mentah hanya untuk log internal, bukan untuk UI pengguna.
            Log::warning('OpenRouter chat ditolak', [
                'status' => $response->status(),
                'model' => $muatan['model'] ?? null,
                'pesan' => $pesanMentah,
            ]);

            return [
                'success' => false,
                'content' => null,
                'message' => $this->pesanKesalahanProvider((int) $response->status(), (string) $pesanMentah),
                'usage' => null,
                'finish_reason' => (string) ($response->json('choices.0.finish_reason') ?? ''),
                'http_status' => $response->status(),
            ];
        }

        $data = $response->json();
        $konten = $data['choices'][0]['message']['content'] ?? null;
        $penggunaan = is_array($data['usage'] ?? null) ? $data['usage'] : null;
        $alasanSelesai = (string) ($data['choices'][0]['finish_reason'] ?? '');
        $konten = is_string($konten) ? trim($konten) : null;

        if ($konten === null || $konten === '') {
            return [
                'success' => false,
                'content' => null,
                'message' => $alasanSelesai === 'length'
                    ? 'Batas Max Tokens habis sebelum balasan selesai. Naikkan Max Tokens pada pengaturan bot.'
                    : 'OpenRouter tidak mengembalikan konten balasan.',
                'usage' => $penggunaan,
                'finish_reason' => $alasanSelesai,
                'http_status' => $response->status(),
            ];
        }

        return [
            'success' => true,
            'content' => $konten,
            'message' => null,
            'usage' => $penggunaan,
            'finish_reason' => $alasanSelesai,
            'http_status' => $response->status(),
        ];
    }

    /**
     * Terjemahkan status HTTP provider menjadi pesan yang ramah pengguna.
     *
     * Detail mentah dari provider hanya boleh dicatat di log, bukan ditampilkan
     * di UI berbahasa Indonesia.
     */
    protected function pesanKesalahanProvider(int $status, string $pesanMentah): string
    {
        return match (true) {
            $status === 401 => 'API key OpenRouter tidak valid atau tidak memiliki akses.',
            $status === 402 => 'Kredit OpenRouter habis. Silakan isi ulang saldo OpenRouter.',
            $status === 404 => 'Model AI tidak ditemukan di OpenRouter. Periksa pilihan model pada Pengaturan.',
            $status === 429 => 'Terlalu banyak permintaan ke OpenRouter. Coba lagi beberapa saat.',
            $status >= 500 => 'Layanan OpenRouter sedang mengalami gangguan. Coba lagi nanti.',
            default => $pesanMentah,
        };
    }

    /**
     * Kirim percakapan dan minta balasan berformat JSON.
     *
     * Opsi `cadangan` (bawaan `true`) menentukan apakah model cadangan boleh
     * dipanggil saat balasan utama gagal. Jalur rewrite dari halaman Integrasi
     * memakai `false` secara bawaan (opt-in eksplisit, FR-21 M4); pemanggil
     * lama tidak berubah karena nilainya tetap `true`.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     * @return array{success: bool, data: array|null, content: string|null, message: string|null, model: string, fallback: bool, finish_reason: string|null}
     */
    public function chatJson(array $messages, array $options = []): array
    {
        $bolehCadanganOpsi = (bool) ($options['cadangan'] ?? true);
        unset($options['cadangan']);

        $opsiUtama = array_merge($options, [
            'response_format' => ['type' => 'json_object'],
        ]);

        $modelUtama = trim((string) ($opsiUtama['model'] ?? $this->getModel()));

        $jumlahPermintaan = 1;

        $hasil = $this->chat($messages, $opsiUtama);
        $data = $hasil['success'] ? $this->uraiJson((string) ($hasil['content'] ?? '')) : null;

        if (is_array($data)) {
            return [
                'success' => true,
                'data' => $data,
                'content' => $hasil['content'],
                'message' => null,
                'model' => $modelUtama,
                'fallback' => false,
                'jumlah_permintaan' => $jumlahPermintaan,
                'finish_reason' => (string) ($hasil['finish_reason'] ?? '') ?: null,
            ];
        }

        $pesanGagal = $hasil['success']
            ? 'Balasan AI tidak berformat JSON yang valid.'
            : (string) ($hasil['message'] ?? 'Permintaan ke OpenRouter gagal.');

        if ($hasil['success']) {
            Log::warning('OpenRouter mengembalikan JSON tidak valid.', [
                'model' => (string) ($opsiUtama['model'] ?? $this->getModel()),
                'finish_reason' => $hasil['finish_reason'] ?? null,
                'panjang' => strlen((string) ($hasil['content'] ?? '')),
            ]);
        }

        // Model chat utama bisa sesekali mengabaikan JSON mode. Ulangi sekali
        // dengan model resume yang lebih ketat agar pengguna tidak langsung
        // menerima pesan "kendala teknis". Jangan ulangi bila API key kosong
        // atau pemanggil mematikan cadangan (opt-in FR-21 M4).
        $modelCadangan = trim($this->getModelResume());
        $bolehCadangan = $bolehCadanganOpsi && ($hasil['success']
            || (int) ($hasil['http_status'] ?? 0) > 0
            || str_contains($pesanGagal, 'Max Tokens'));
        $fallbackDicoba = false;

        if ($bolehCadangan
            && $modelCadangan !== ''
            && $modelCadangan !== $modelUtama
            && $this->getApiKey() !== ''
        ) {
            $fallbackDicoba = true;
            $jumlahPermintaan = 2;

            Log::warning('OpenRouter JSON gagal; mencoba model cadangan.', [
                'model' => $modelUtama,
                'cadangan' => $modelCadangan,
                'finish_reason' => $hasil['finish_reason'] ?? null,
                'http_status' => $hasil['http_status'] ?? null,
            ]);

            $opsiCadangan = array_merge($opsiUtama, [
                'model' => $modelCadangan,
                'temperature' => min((float) ($opsiUtama['temperature'] ?? 0.4), 0.3),
                'max_tokens' => max((int) ($opsiUtama['max_tokens'] ?? 0), self::MAX_TOKENS_CHAT_MINIMUM),
            ]);

            $ulang = $this->chat($messages, $opsiCadangan);
            $dataCadangan = $ulang['success']
                ? $this->uraiJson((string) ($ulang['content'] ?? ''))
                : null;

            if (is_array($dataCadangan)) {
                return [
                    'success' => true,
                    'data' => $dataCadangan,
                    'content' => $ulang['content'],
                    'message' => null,
                    'model' => $modelCadangan,
                    'fallback' => true,
                    'jumlah_permintaan' => $jumlahPermintaan,
                    'finish_reason' => (string) ($ulang['finish_reason'] ?? '') ?: null,
                ];
            }

            $pesanGagal = $ulang['success']
                ? 'Balasan AI tidak berformat JSON yang valid.'
                : (string) ($ulang['message'] ?? $pesanGagal);

            if ($ulang['success']) {
                Log::warning('OpenRouter model cadangan juga mengembalikan JSON tidak valid.', [
                    'model' => $modelCadangan,
                    'finish_reason' => $ulang['finish_reason'] ?? null,
                    'panjang' => strlen((string) ($ulang['content'] ?? '')),
                ]);
            }

            $hasil = $ulang;
        }

        return [
            'success' => false,
            'data' => null,
            'content' => $hasil['content'] ?? null,
            'message' => $pesanGagal,
            'model' => $fallbackDicoba ? $modelCadangan : $modelUtama,
            'fallback' => $fallbackDicoba,
            'jumlah_permintaan' => $jumlahPermintaan,
            'finish_reason' => (string) ($hasil['finish_reason'] ?? '') ?: null,
        ];
    }

    /**
     * Ambil objek JSON pertama yang valid dari konten model.
     *
     * Model kadang membungkus JSON dengan markdown atau teks tambahan.
     *
     * @return array<string, mixed>|null
     */
    protected function uraiJson(string $konten): ?array
    {
        $konten = trim($konten);

        if ($konten === '') {
            return null;
        }

        $kandidat = [
            $konten,
            $this->bersihkanPagarJson($konten),
        ];

        if (preg_match_all('/```(?:json)?\s*(.*?)```/is', $konten, $cocok) > 0) {
            foreach ($cocok[1] ?? [] as $blok) {
                $kandidat[] = trim((string) $blok);
            }
        }

        foreach (array_unique($kandidat) as $teks) {
            $data = json_decode($teks, true);

            if (is_array($data)) {
                return $data;
            }

            $objek = $this->ekstrakObjekJson($teks);

            if ($objek !== null) {
                return $objek;
            }
        }

        return null;
    }

    /**
     * Cari objek JSON seimbang pertama, termasuk bila ada teks sebelum/sesudah.
     *
     * @return array<string, mixed>|null
     */
    protected function ekstrakObjekJson(string $teks): ?array
    {
        $panjang = strlen($teks);

        for ($awal = strpos($teks, '{'); $awal !== false; $awal = strpos($teks, '{', $awal + 1)) {
            $dalamString = false;
            $escape = false;
            $kedalaman = 0;

            for ($i = $awal; $i < $panjang; $i++) {
                $karakter = $teks[$i];

                if ($dalamString) {
                    if ($escape) {
                        $escape = false;
                    } elseif ($karakter === '\\') {
                        $escape = true;
                    } elseif ($karakter === '"') {
                        $dalamString = false;
                    }

                    continue;
                }

                if ($karakter === '"') {
                    $dalamString = true;

                    continue;
                }

                if ($karakter === '{') {
                    $kedalaman++;
                } elseif ($karakter === '}') {
                    $kedalaman--;

                    if ($kedalaman === 0) {
                        $data = json_decode(substr($teks, $awal, $i - $awal + 1), true);

                        if (is_array($data)) {
                            return $data;
                        }

                        break;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Hapus pagar markdown ```json ... ``` dari konten.
     */
    protected function bersihkanPagarJson(string $konten): string
    {
        $bersih = trim($konten);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $bersih, $cocok) === 1) {
            $bersih = trim($cocok[1]);
        }

        return $bersih;
    }
}
