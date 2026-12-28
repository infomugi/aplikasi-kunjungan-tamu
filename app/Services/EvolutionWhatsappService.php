<?php

namespace App\Services;

use App\Models\Core\PengaturanSitus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EvolutionWhatsappService
{
    /**
     * Dapatkan Base URL Evolution API
     */
    public function getBaseUrl(): string
    {
        $url = PengaturanSitus::ambil('evolution_api_url', config('services.evolution.url', env('EVOLUTION_API_URL', 'http://localhost:8080')));
        return rtrim($url, '/');
    }

    /**
     * Dapatkan API Key Evolution API
     */
    public function getApiKey(): string
    {
        return PengaturanSitus::ambil('evolution_api_key', config('services.evolution.api_key', env('EVOLUTION_API_KEY', '')));
    }

    /**
     * Dapatkan Nama Instance WhatsApp
     */
    public function getInstanceName(): string
    {
        return PengaturanSitus::ambil('evolution_instance_name', config('services.evolution.instance', env('EVOLUTION_INSTANCE_NAME', 'kormi-notif')));
    }

    /**
     * Client HTTP terkonfigurasi dengan Headers Evolution API
     */
    protected function client(int $timeout = 10)
    {
        return Http::timeout($timeout)
            ->withHeaders([
                'apikey' => $this->getApiKey(),
                'Content-Type' => 'application/json',
            ]);
    }

    /**
     * Normalisasi nomor telepon ke format internasional (62xxxx)
     */
    public function formatNomor(string $nomor): string
    {
        $nomorBersih = preg_replace('/[^0-9]/', '', $nomor);
        if (str_starts_with($nomorBersih, '0')) {
            $nomorBersih = '62' . substr($nomorBersih, 1);
        }
        return $nomorBersih;
    }

    /**
     * Cek status koneksi instance
     */
    public function getConnectionState(): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            if (empty($baseUrl) || empty($this->getApiKey())) {
                return ['success' => false, 'state' => 'disconnected', 'message' => 'Konfigurasi URL atau API Key belum diisi.'];
            }

            $response = $this->client()->get("{$baseUrl}/instance/connectionState/{$instance}");

            if ($response->successful()) {
                $data = $response->json();
                $state = $data['instance']['state'] ?? $data['state'] ?? 'unknown';
                return [
                    'success' => true,
                    'state' => strtolower($state),
                    'data' => $data,
                ];
            }

            return [
                'success' => false,
                'state' => 'disconnected',
                'message' => $response->json('message') ?? 'Instance belum terhubung atau tidak ditemukan.',
                'status_code' => $response->status(),
            ];
        } catch (\Throwable $e) {
            Log::warning('Evolution WA getConnectionState error: ' . $e->getMessage());
            return [
                'success' => false,
                'state' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Dapatkan QR Code untuk scan pairing WhatsApp
     */
    public function getQrCode(): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            if (empty($baseUrl) || empty($this->getApiKey())) {
                return ['success' => false, 'message' => 'URL dan API Key Evolution API belum dikonfigurasi.'];
            }

            $response = $this->client(15)->get("{$baseUrl}/instance/connect/{$instance}");

            if ($response->successful()) {
                $data = $response->json();
                $base64 = $data['base64'] ?? $data['qrcode']['base64'] ?? null;
                $pairingCode = $data['pairingCode'] ?? null;
                $code = $data['code'] ?? null;

                return [
                    'success' => true,
                    'base64' => $base64,
                    'pairingCode' => $pairingCode,
                    'code' => $code,
                    'raw' => $data,
                ];
            }

            return [
                'success' => false,
                'message' => $response->json('message') ?? $response->body() ?? 'Gagal mengambil QR Code.',
            ];
        } catch (\Throwable $e) {
            Log::warning('Evolution WA getQrCode error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Buat Instance baru di Evolution API jika belum ada
     */
    public function createInstance(): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            $response = $this->client(15)->post("{$baseUrl}/instance/create", [
                'instanceName' => $instance,
                'qrcode' => true,
                'integration' => 'WHATSAPP-BAILEYS',
            ]);

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
                'message' => $response->successful() ? 'Instance berhasil dibuat.' : ($response->json('message') ?? 'Gagal membuat instance.'),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Logout / disconnect WhatsApp instance
     */
    public function logoutInstance(): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            $response = $this->client()->delete("{$baseUrl}/instance/logout/{$instance}");

            return [
                'success' => $response->successful(),
                'message' => $response->successful() ? 'Berhasil logout dari WhatsApp.' : ($response->json('message') ?? 'Gagal logout.'),
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Restart instance
     */
    public function restartInstance(): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            $response = $this->client()->put("{$baseUrl}/instance/restart/{$instance}");

            return [
                'success' => $response->successful(),
                'message' => $response->successful() ? 'Instance berhasil di-restart.' : ($response->json('message') ?? 'Gagal restart.'),
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Ambil profil nomor akun WhatsApp yang sedang terhubung
     */
    public function getProfile(): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            // Coba ambil profile name / picture
            $response = $this->client()->get("{$baseUrl}/chat/fetchProfile/{$instance}");
            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json()];
            }

            return ['success' => false, 'message' => 'Gagal memuat profil'];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Ambil informasi instance: nomor, nama profil, dan status koneksi.
     *
     * @return array{success: bool, message: string, data: array<string, mixed>|null}
     */
    public function getInstanceInfo(): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            if (empty($baseUrl) || empty($this->getApiKey())) {
                return ['success' => false, 'message' => 'Konfigurasi URL atau API Key belum diisi.', 'data' => null];
            }

            $response = $this->client()->get("{$baseUrl}/instance/fetchInstances");

            if (! $response->successful()) {
                return [
                    'success' => false,
                    'message' => $response->json('message') ?? 'Gagal memuat informasi instance.',
                    'data' => null,
                ];
            }

            $data = $response->json();
            $daftar = $data['data'] ?? $data;

            if (! is_array($daftar)) {
                return ['success' => false, 'message' => 'Format respons instance tidak dikenali.', 'data' => null];
            }

            // Respons dapat berupa daftar langsung atau dibungkus "instance".
            if (isset($daftar['instance']) && is_array($daftar['instance'])) {
                $daftar = $daftar['instance'];
            }

            foreach ($daftar as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $nama = (string) ($item['name'] ?? $item['instanceName'] ?? $item['instance']['instanceName'] ?? '');

                if ($nama !== $instance) {
                    continue;
                }

                $ownerJid = (string) ($item['ownerJid'] ?? $item['owner'] ?? '');

                // ownerJid adalah akun WhatsApp yang benar-benar terhubung;
                // field "number" pada sebagian instance berisi nilai placeholder.
                $nomor = $ownerJid !== ''
                    ? explode('@', $ownerJid)[0]
                    : (string) ($item['number'] ?? '');

                if ($nomor === '') {
                    $nomor = (string) ($item['number'] ?? '');
                }

                return [
                    'success' => true,
                    'message' => 'Informasi instance berhasil dimuat.',
                    'data' => [
                        'nama_instance' => $nama,
                        'nama_profil' => (string) ($item['profileName'] ?? $item['profile_name'] ?? ''),
                        'nomor' => $this->formatNomor($nomor),
                        'owner_jid' => $ownerJid,
                        'status' => strtolower((string) ($item['connectionStatus'] ?? $item['connection_status'] ?? '')),
                        'foto_profil' => (string) ($item['profilePicUrl'] ?? $item['profile_picture_url'] ?? ''),
                    ],
                ];
            }

            return ['success' => false, 'message' => 'Instance ' . $instance . ' tidak ditemukan pada respons Evolution.', 'data' => null];
        } catch (\Throwable $e) {
            Log::warning('Evolution WA getInstanceInfo error: ' . $e->getMessage());

            return ['success' => false, 'message' => $e->getMessage(), 'data' => null];
        }
    }

    /**
     * Set Webhook URL pada Instance Evolution API
     */
    public function setWebhook(string $webhookUrl, array $events = ['MESSAGES_UPSERT', 'MESSAGES_UPDATE', 'CONNECTION_UPDATE']): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            $response = $this->client()->post("{$baseUrl}/webhook/set/{$instance}", [
                'webhook' => [
                    'enabled' => true,
                    'url' => $webhookUrl,
                    'byEvents' => false,
                    'base64' => false,
                    'events' => $events,
                ],
            ]);

            return [
                'success' => $response->successful(),
                'message' => $response->successful() ? 'Webhook berhasil dikonfigurasi.' : ($response->json('message') ?? 'Gagal set webhook.'),
                'data' => $response->json(),
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Ambil seluruh grup WhatsApp yang diikuti instance.
     *
     * @return array{success: bool, message: string, data: array<int, array{id: string, nama: string, jumlah_peserta: int}>}
     */
    public function fetchGroups(bool $denganPeserta = false): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            if (empty($baseUrl) || empty($this->getApiKey())) {
                return ['success' => false, 'message' => 'Konfigurasi URL atau API Key belum diisi.', 'data' => []];
            }

            $response = $this->client(25)->get("{$baseUrl}/group/fetchAllGroups/{$instance}", [
                'getParticipants' => $denganPeserta ? 'true' : 'false',
            ]);

            if (! $response->successful()) {
                return [
                    'success' => false,
                    'message' => $response->json('message') ?? 'Gagal memuat daftar grup WhatsApp.',
                    'data' => [],
                ];
            }

            $payload = $response->json();
            $daftar = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

            if (isset($daftar['groups']) && is_array($daftar['groups'])) {
                $daftar = $daftar['groups'];
            }

            $hasil = [];

            foreach ((array) $daftar as $grup) {
                if (! is_array($grup)) {
                    continue;
                }

                $jid = (string) ($grup['id'] ?? $grup['jid'] ?? $grup['remoteJid'] ?? '');

                if ($jid === '') {
                    continue;
                }

                $hasil[] = [
                    'id' => $jid,
                    'nama' => (string) ($grup['subject'] ?? $grup['name'] ?? $jid),
                    'jumlah_peserta' => (int) ($grup['size'] ?? (is_array($grup['participants'] ?? null) ? count($grup['participants']) : 0)),
                ];
            }

            return ['success' => true, 'message' => 'Daftar grup berhasil dimuat.', 'data' => $hasil];
        } catch (\Throwable $e) {
            Log::warning('Evolution WA fetchGroups error: ' . $e->getMessage());

            return ['success' => false, 'message' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Ambil daftar kontak personal (buku alamat) WhatsApp.
     *
     * @return array{success: bool, message: string, data: array<int, array{nama: string, nomor: string}>}
     */
    public function fetchKontak(): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            if (empty($baseUrl) || empty($this->getApiKey())) {
                return ['success' => false, 'message' => 'Konfigurasi URL atau API Key belum diisi.', 'data' => []];
            }

            $response = $this->client(30)->post("{$baseUrl}/chat/findContacts/{$instance}", [
                'where' => (object) [],
            ]);

            if (! $response->successful()) {
                return [
                    'success' => false,
                    'message' => $response->json('message') ?? 'Gagal memuat daftar kontak WhatsApp.',
                    'data' => [],
                ];
            }

            $payload = $response->json();
            $daftar = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

            if (isset($daftar['contacts']) && is_array($daftar['contacts'])) {
                $daftar = $daftar['contacts'];
            }

            $hasil = [];

            foreach ((array) $daftar as $kontak) {
                if (! is_array($kontak)) {
                    continue;
                }

                $jid = (string) ($kontak['remoteJid'] ?? $kontak['id'] ?? '');

                if (! str_ends_with($jid, '@s.whatsapp.net')) {
                    continue;
                }

                if (array_key_exists('isSaved', $kontak) && ! $kontak['isSaved']) {
                    continue;
                }

                if (array_key_exists('isGroup', $kontak) && $kontak['isGroup']) {
                    continue;
                }

                $nomor = explode('@', $jid)[0];
                $nomor = explode(':', $nomor)[0];

                if (! preg_match('/^[1-9]\d{7,14}$/', $nomor)) {
                    continue;
                }

                $nama = trim((string) ($kontak['pushName'] ?? $kontak['name'] ?? $kontak['contactName'] ?? ''));

                if (isset($hasil[$nomor])) {
                    if ($hasil[$nomor]['nama'] === $nomor && $nama !== '') {
                        $hasil[$nomor]['nama'] = $nama;
                    }

                    continue;
                }

                $hasil[$nomor] = [
                    'nama' => $nama !== '' ? $nama : $nomor,
                    'nomor' => $nomor,
                ];
            }

            usort($hasil, fn ($a, $b) => strcasecmp($a['nama'], $b['nama']));

            return ['success' => true, 'message' => 'Daftar kontak berhasil dimuat.', 'data' => array_values($hasil)];
        } catch (\Throwable $e) {
            Log::warning('Evolution WA fetchKontak error: ' . $e->getMessage());

            return ['success' => false, 'message' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Kirim Pesan Teks Notifikasi WhatsApp
     */
    public function sendTextMessage(string $nomorTujuan, string $pesan): array
    {
        try {
            $nomor = str_contains($nomorTujuan, '@') ? trim($nomorTujuan) : $this->formatNomor($nomorTujuan);
            $response = $this->client(15)->connectTimeout(5)->post($this->getBaseUrl().'/message/sendText/'.$this->getInstanceName(), [
                'number' => $nomor, 'text' => $pesan, 'delay' => 1200,
            ]);
            $code = $response->status();
            return [
                'success' => $response->successful(), 'data' => $response->json(),
                'message' => $response->successful() ? 'Pesan diterima gateway.' : 'Gateway menolak pesan (HTTP '.$code.').',
                'provider_message_id' => $response->json('key.id') ?? $response->json('data.key.id'),
                'http_status' => $code,
                'failure_kind' => $response->successful() ? null : ($code === 429 ? 'rate_limited' : (in_array($code,[400,401,403,404,422],true) ? 'permanent' : 'unknown')),
                'retry_after' => is_numeric($response->header('Retry-After')) ? (int)$response->header('Retry-After') : null,
            ];
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // DNS/refused connection is known not sent; timeout/reset is ambiguous.
            $notSent = preg_match('/cURL error (5|6|7):/', $e->getMessage()) === 1;
            return ['success'=>false,'message'=>'Koneksi gateway gagal.','http_status'=>null,'failure_kind'=>$notSent ? 'not_sent' : 'unknown'];
        } catch (\Throwable $e) {
            return ['success'=>false,'message'=>'Respons gateway tidak dapat dipastikan.','http_status'=>null,'failure_kind'=>'unknown'];
        }
    }

    /**
     * Kirim pesan dengan tombol balasan (reply buttons) melalui Evolution API v2.
     *
     * Payload mengikuti endpoint POST /message/sendButtons/{instance}:
     * { number, title, description, footer, buttons: [{ type: 'reply', displayText, id }] }.
     *
     * @param  array<int, array{displayText?: string, label?: string, id: string}>  $tombol
     * @return array{success: bool, data?: mixed, message: string}
     */
    public function sendButtons(
        string $nomorTujuan,
        string $judul,
        string $deskripsi,
        array $tombol,
        string $footer = ''
    ): array {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            if ($baseUrl === '' || $this->getApiKey() === '') {
                return [
                    'success' => false,
                    'message' => 'Konfigurasi URL atau API Key Evolution API belum diisi.',
                ];
            }

            $daftarTombol = [];

            foreach ($tombol as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $id = trim((string) ($item['id'] ?? ''));
                $label = trim((string) ($item['displayText'] ?? $item['label'] ?? ''));

                if ($id === '' || $label === '') {
                    continue;
                }

                $daftarTombol[] = [
                    'type' => 'reply',
                    'displayText' => mb_substr($label, 0, 60),
                    'id' => mb_substr($id, 0, 100),
                ];
            }

            if ($daftarTombol === []) {
                return [
                    'success' => false,
                    'message' => 'Tidak ada tombol valid untuk dikirim.',
                ];
            }

            $nomorBersih = str_contains($nomorTujuan, '@') ? trim($nomorTujuan) : $this->formatNomor($nomorTujuan);

            $response = $this->client(15)->post("{$baseUrl}/message/sendButtons/{$instance}", [
                'number' => $nomorBersih,
                'title' => mb_substr(trim($judul), 0, 60),
                'description' => mb_substr(trim($deskripsi), 0, 1024),
                'footer' => mb_substr(trim($footer), 0, 60),
                'buttons' => $daftarTombol,
                'delay' => 1200,
            ]);

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
                'message' => $response->successful() ? 'Pesan tombol berhasil terkirim.' : ($response->json('message') ?? 'Gagal mengirim pesan tombol.'),
            ];
        } catch (\Throwable $e) {
            Log::error('Evolution WA sendButtons failed: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Ambil media WhatsApp dalam bentuk base64 melalui Evolution API.
     *
     * @param  array<string, mixed>  $message  Objek message dari webhook (berisi key & message)
     * @return array{success: bool, base64: string|null, mimetype: string, filename: string, message: string}
     */
    public function getBase64FromMediaMessage(array $message, bool $convertToMp4 = false): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();

            if ($baseUrl === '' || $this->getApiKey() === '') {
                return [
                    'success' => false,
                    'base64' => null,
                    'mimetype' => '',
                    'filename' => '',
                    'message' => 'Konfigurasi Evolution API belum lengkap.',
                ];
            }

            $response = $this->client(30)->post(
                "{$baseUrl}/chat/getBase64FromMediaMessage/{$instance}",
                [
                    'message' => $message,
                    'convertToMp4' => $convertToMp4,
                ]
            );

            if (! $response->successful()) {
                return [
                    'success' => false,
                    'base64' => null,
                    'mimetype' => '',
                    'filename' => '',
                    'message' => $response->json('message')
                        ? (is_array($response->json('message')) ? json_encode($response->json('message')) : (string) $response->json('message'))
                        : 'Gagal mengambil media dari WhatsApp.',
                ];
            }

            $data = $response->json();
            $payload = is_array($data['data'] ?? null) ? $data['data'] : $data;
            $base64 = $payload['base64'] ?? null;

            if (! is_string($base64) || trim($base64) === '') {
                return [
                    'success' => false,
                    'base64' => null,
                    'mimetype' => '',
                    'filename' => '',
                    'message' => 'Media tidak tersedia pada respons Evolution API.',
                ];
            }

            return [
                'success' => true,
                'base64' => $base64,
                'mimetype' => (string) ($payload['mimetype'] ?? ''),
                'filename' => (string) ($payload['fileName'] ?? $payload['filename'] ?? ''),
                'message' => 'Media berhasil diambil.',
            ];
        } catch (\Throwable $e) {
            Log::error('Evolution WA getBase64FromMediaMessage failed: ' . $e->getMessage());

            return [
                'success' => false,
                'base64' => null,
                'mimetype' => '',
                'filename' => '',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Kirim Pesan Notifikasi Media (Gambar / Dokumen PDF)
     */
    public function sendMedia(string $nomorTujuan, string $mediaUrl, string $caption = '', string $mediaType = 'image'): array
    {
        try {
            $instance = $this->getInstanceName();
            $baseUrl = $this->getBaseUrl();
            $nomorBersih = $this->formatNomor($nomorTujuan);

            $response = $this->client(25)->post("{$baseUrl}/message/sendMedia/{$instance}", [
                'number' => $nomorBersih,
                'mediaMessage' => [
                    'mediatype' => $mediaType,
                    'caption' => $caption,
                    'media' => $mediaUrl,
                ],
            ]);

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
                'message' => $response->successful() ? 'Media berhasil dikirim.' : ($response->json('message') ?? 'Gagal mengirim media.'),
            ];
        } catch (\Throwable $e) {
            Log::error('Evolution WA sendMedia failed: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
