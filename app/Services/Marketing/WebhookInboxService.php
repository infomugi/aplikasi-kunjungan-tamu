<?php

namespace App\Services\Marketing;

use App\Jobs\ProsesWebhookWhatsappJob;
use App\Models\Marketing\WebhookInbox;
use App\Services\EvolutionWhatsappService;
use App\Services\WhatsappBotService;
use App\Support\SkemaTersedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Inbox webhook: simpan idempoten, klaim atomik, lalu proses.
 *
 * Worker-first dengan fallback inline (keputusan D1): selama ada pekerja
 * antrean yang heartbeat-nya segar, event hanya diantrekan. Bila heartbeat basi
 * — misalnya lingkungan lokal atau deployment tanpa worker — event diproses di
 * request yang sama supaya pesan masuk tidak hilang senyap. Heartbeat hanya
 * ditulis pekerja sungguhan (`process($id, true)`), tidak oleh jalur inline.
 * Baris yang tertahan (`menunggu`/`gagal` basi, lease `diproses` kedaluwarsa)
 * disapu ulang pada event webhook berikutnya, tetap idempoten lewat klaim
 * atomik dan dedup pesan. Klaim atomik pada `portal_wa_webhook_inbox` menjamin
 * event yang sama tidak diproses dua kali.
 */
class WebhookInboxService
{
    public const MAKS_PERCOBAAN = 5;

    /** Jeda minimum sebelum baris inbox yang tertahan dicoba ulang. */
    public const JEDA_PEMULIHAN = 30;

    /** Batas baris lama yang disapu pada setiap event webhook. */
    public const SAPUAN_MAKS = 10;

    /** @return int jumlah event baru yang diterima */
    public function store(array $payload): int
    {
        $event = strtolower(str_replace('_', '.', (string) ($payload['event'] ?? '')));
        if (! in_array($event, ['messages.upsert', 'messages.update', 'connection.update'], true)) {
            return 0;
        }
        $data = $payload['data'] ?? [];
        if (! is_array($data)) {
            return 0;
        }

        // Deployment yang tabel modulnya belum dimigrasi (image produksi tidak
        // menjalankan `artisan migrate`) akan melempar 42P01 pada langkah di
        // bawah. Karena controller hanya mencatat error dan membalas 200, akibat
        // bot laporkan/berita/siaran ikut mati diam-diam. Bila skema belum ada:
        // lewati lapisan inbox dan jawab pesan pada request ini.
        if (! MarketingState::tersedia() || ! SkemaTersedia::tabel((new WebhookInbox)->getTable())) {
            return $this->prosesLangsung($payload);
        }

        // Pekerja hidup = dispatch ke antrean. Tanpa pekerja, event diproses pada
        // request ini. Inline TIDAK boleh menulis heartbeat (lihat process()).
        $inline = ! MarketingState::pekerjaHidup();
        $baru = [];

        try {
            foreach (array_is_list($data) ? $data : [$data] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $id = $item['key']['id'] ?? $item['keyId'] ?? $item['id'] ?? null;
                $status = $item['update']['status'] ?? $item['status'] ?? null;
                $instance = (string) ($payload['instance'] ?? app(EvolutionWhatsappService::class)->getInstanceName());
                $key = hash('sha256', $event.'|'.($id ?: json_encode($item)).'|'.($event === 'messages.update' ? (string) $status : ''));
                $row = WebhookInbox::firstOrCreate(['instance' => $instance, 'dedup_key' => $key], [
                    'event' => $event, 'payload' => ['instance' => $instance, 'event' => $event, 'data' => $item],
                ]);
                if ($row->wasRecentlyCreated) {
                    $baru[] = $row->id;
                    $this->antrekan($row->id, $inline);
                } elseif ($this->perluDipulihkan($row)) {
                    // Retry Evolution untuk event yang tertahan menemukan baris lama
                    // (dedup), jadi baris itu harus diproses ulang di sini; kalau
                    // tidak, pesan hilang senyap tanpa job dan tanpa balasan.
                    $this->antrekan($row->id, $inline);
                }
            }

            // Sapuan: event lain yang tertahan karena worker mati atau lease basi
            // juga dicoba ulang pada kesempatan webhook berikutnya.
            foreach ($this->idTertahan() as $id) {
                $this->antrekan($id, $inline);
            }
        } catch (MarketingSibuk $e) {
            throw $e;
        } catch (\Throwable $e) {
            // Baru hilang di tengah jalan (mis. koneksi berpindah ke DB tanpa
            // migrasi). Bila belum ada baris yang tersimpan, aman diproses
            // langsung; kalau sudah, jangan diulang — biar antrean/inline yang
            // menangani agar pesan tidak dibalas dua kali.
            if ($baru !== [] || ! SkemaTersedia::tabelBelumAda($e)) {
                throw $e;
            }

            return $this->prosesLangsung($payload);
        }

        return count($baru);
    }

    /** Jalur lama: jawab pesan tanpa inbox (lingkungan tanpa migrasi modul). */
    private function prosesLangsung(array $payload): int
    {
        Log::warning('Inbox webhook dilewati: tabel modul marketing belum ada; pesan diproses langsung pada request ini.', [
            'event' => $payload['event'] ?? null,
            'instance' => $payload['instance'] ?? null,
        ]);

        app(WhatsappBotService::class)->handleWebhook($payload);

        return 0;
    }

    /**
     * Worker-first: kirim ke antrean hanya bila worker benar-benar hidup.
     * Tanpa worker, proses langsung di request agar pesan tidak menggantung.
     */
    private function antrekan(string $id, bool $inline): void
    {
        if ($inline) {
            $this->prosesInline($id);

            return;
        }

        ProsesWebhookWhatsappJob::dispatch($id)->afterCommit();
    }

    /** Baris yang tertahan terlalu lama atau lease-nya sudah kedaluwarsa. */
    private function perluDipulihkan(WebhookInbox $row): bool
    {
        if ($row->status === 'diproses') {
            return $row->lease_sampai === null || $row->lease_sampai->isPast();
        }

        if (! in_array($row->status, ['menunggu', 'gagal'], true)) {
            return false;
        }

        if ((int) $row->percobaan >= self::MAKS_PERCOBAAN) {
            return false;
        }

        return $row->dibuat_pada === null || $row->dibuat_pada->lt(now()->subSeconds(self::JEDA_PEMULIHAN));
    }

    /**
     * Baris tertahan di luar payload saat ini.
     *
     * @return array<int, string>
     */
    private function idTertahan(): array
    {
        return WebhookInbox::query()
            ->where('percobaan', '<', self::MAKS_PERCOBAAN)
            ->where(function ($q) {
                $q->where(function ($w) {
                    $w->whereIn('status', ['menunggu', 'gagal'])
                        ->where('dibuat_pada', '<', now()->subSeconds(self::JEDA_PEMULIHAN));
                })->orWhere(function ($w) {
                    $w->where('status', 'diproses')->where('lease_sampai', '<', now());
                });
            })
            ->oldest('dibuat_pada')
            ->limit(self::SAPUAN_MAKS)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    /** Jalur request: kesalahan apa pun dicatat di inbox, HTTP tetap sukses. */
    public function prosesInline(string $id): void
    {
        try {
            $this->process($id);
        } catch (\Throwable $e) {
            Log::warning('Webhook diproses inline dan akan dicoba ulang: '.$e->getMessage(), ['inbox' => $id]);
        }
    }

    public function process(string $id, bool $dariWorker = false): void
    {
        // Heartbeat adalah hak pekerja antrean. Menulisnya dari jalur inline
        // membuat semua pesan berikutnya (90 detik) hanya diantrekan padahal
        // tidak ada worker yang mengambilnya — bot tampak mati.
        if ($dariWorker) {
            MarketingState::tulis(MarketingState::DENYUT_PEKERJA);
            MarketingState::tulis('marketing.worker.webhook');
        }
        $row = WebhookInbox::find($id);
        if (! $row || ! $row->payload || $row->status === 'selesai') {
            return;
        }
        if (! WebhookInbox::whereKey($id)->where(function ($q) {
            $q->whereIn('status', ['menunggu', 'gagal'])->orWhere(fn ($q) => $q->where('status', 'diproses')->where('lease_sampai', '<', now()));
        })
            ->update(['status' => 'diproses', 'lease_sampai' => now()->addSeconds(150), 'percobaan' => DB::raw('percobaan + 1')])) {
            return;
        }
        // Muat ulang: klaim dilakukan lewat query builder, sehingga tanpa refresh
        // model masih membawa status lama dan update berikutnya (mis. kembali ke
        // `menunggu` saat percakapan sibuk) tidak dirty dan hilang diam-diam.
        $row->refresh();
        try {
            if ($row->event === 'messages.update') {
                app(MarketingInbound::class)->delivery($row->payload);
            } elseif ($row->event === 'connection.update') {
                MarketingState::tulis(MarketingState::STATUS_GATEWAY, ['state' => $row->payload['data']['state'] ?? 'unknown', 'waktu' => now()->toIso8601String()]);
            } else {
                app(WhatsappBotService::class)->handleWebhook($row->payload);
            }
            $row->update(['status' => 'selesai', 'diproses_pada' => now(), 'lease_sampai' => null, 'kesalahan' => null]);
            MarketingState::tulis('wa.webhook_terakhir', ['event' => $row->event, 'waktu' => now()->toIso8601String(), 'status' => 'diproses']);
        } catch (MarketingSibuk $e) {
            // Bukan kegagalan: kembalikan ke antrean dengan percobaan tetap terhitung.
            $row->update(['status' => 'menunggu', 'lease_sampai' => null, 'kesalahan' => 'Menunggu percakapan lain selesai']);
            throw $e;
        } catch (\Throwable $e) {
            $row->update(['status' => 'gagal', 'lease_sampai' => null, 'kesalahan' => 'Pemrosesan gagal: '.class_basename($e)]);
            throw $e;
        }
    }
}
