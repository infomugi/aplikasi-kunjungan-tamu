<?php

namespace App\Services\Marketing;

use App\Jobs\BalasMarketingAiJob;
use App\Models\Content\WhatsappChat;
use App\Models\Content\WhatsappPesan;
use App\Models\Marketing\Kontak;
use App\Models\Marketing\Penerima;
use App\Models\Marketing\Pengiriman;
use App\Services\WhatsappBotService;
use App\Services\WhatsappMarketingService;
use App\Support\BahasaPercakapan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MarketingInbound
{
    /**
     * Perintah penghentian. Sumber kebenaran ada di kamus bersama (task #8)
     * supaya jalur deterministik tidak menyimpan daftar kata ganda.
     */
    public const STOP = BahasaPercakapan::STOP_MARKETING;

    /** True means this message belongs to marketing, including STOP when AI is disabled. */
    public function handle(string $number, string $text, ?string $messageId, ?array $item, WhatsappBotService $legacy): bool
    {
        $contact = Kontak::where('nomor_whatsapp', $number)->first();
        if (! $contact) {
            return false;
        }

        $service = app(WhatsappMarketingService::class);

        // 1. STOP selalu lebih dulu dan lintas kampanye, walau AI sedang nonaktif.
        if (BahasaPercakapan::stopPemasaran($text)) {
            if ($contact->status !== 'jangan_hubungi' || $contact->penerima()->where('status', 'aktif')->exists()) {
                // Kata persis kontak disimpan (upper-case) supaya jejak audit
                // menunjukkan varian yang dipakai: STOP, EUREUN, BERHENTI, ...
                $service->stop($contact, mb_strtoupper(BahasaPercakapan::bersih($text)));
            }

            return true;
        }

        // 2. Perintah bot lain tidak boleh menunggu lock marketing: tutup
        //    kepemilikan konteks lalu serahkan ke router yang sudah ada.
        if ($legacy->pemicuNonMarketing($text)) {
            if ($contact->penerima_aktif_id && ($aktif = Penerima::find($contact->penerima_aktif_id))) {
                DB::transaction(fn () => $service->end($aktif, 'dibatalkan'));
            }

            return false;
        }

        // 3. Kepemilikan pesan tanpa pemicu: satu pemrosesan per kontak.
        $lock = Cache::lock('marketing:contact:'.$contact->id, 45);
        if (! $lock->get()) {
            throw MarketingSibuk::buat($contact->id);
        }

        try {
            $quoted = $item['message']['extendedTextMessage']['contextInfo']['stanzaId']
                ?? $item['message']['imageMessage']['contextInfo']['stanzaId'] ?? null;
            $p = null;
            if (is_string($quoted)) {
                $sent = Pengiriman::where('provider_message_id', $quoted)->whereHas('penerima', fn ($q) => $q->where('kontak_id', $contact->id))->first();
                $p = $sent?->penerima;
            }
            $p ??= $contact->penerima_aktif_id ? Penerima::find($contact->penerima_aktif_id) : null;
            if (! $p) {
                // Late unquoted replies only return to marketing when no other bot owns the conversation.
                $other = WhatsappChat::where('nomor_whatsapp', $number)->where('status', 'aktif')->whereHas('bot', fn ($q) => $q->where('tipe', '!=', 'marketing'))->exists();
                if ($other) {
                    return false;
                }
                $p = $contact->penerima()->whereNotNull('chat_id')->latest('dibuat_pada')->first();
            }
            if (! $p?->chat) {
                return false;
            }
            if ($messageId && WhatsappPesan::where('wa_message_id', $messageId)->exists()) {
                return true;
            }
            $message = DB::transaction(function () use ($p, $text, $messageId) {
                $locked = Penerima::lockForUpdate()->findOrFail($p->id);
                $message = WhatsappPesan::create(['chat_id' => $p->chat_id, 'arah' => 'masuk', 'tipe' => 'teks', 'isi' => $text, 'wa_message_id' => $messageId,
                    'ai_status' => 'menunggu', 'payload' => ['marketing' => true]]);
                $locked->update(['balasan_pertama_pada' => $locked->balasan_pertama_pada ?? now(), 'followup_aktif' => false,
                    'tahap' => in_array($locked->tahap, ['baru', 'dihubungi']) ? 'merespons' : $locked->tahap,
                    'versi_konteks' => $locked->versi_konteks + 1]);
                $locked->pengiriman()->where('status', 'menunggu')->whereIn('jenis', ['followup_1', 'followup_2', 'balasan_ai'])->update(['status' => 'dibatalkan']);
                $locked->chat->update(['terakhir_pesan_pada' => now()]);

                return $message;
            });
            $legacy->simpanMediaMarketing($p->chat, $message, $item ?? []);
            $p->refresh();
            $raw = $item['message'] ?? [];
            if ($p->status !== 'aktif' || $contact->status !== 'aktif' || isset($raw['documentMessage']) || isset($raw['audioMessage']) || isset($raw['videoMessage'])) {
                $service->handover($p->id, false, 'Pesan atau lampiran membutuhkan pemeriksaan admin.');

                return true;
            }
            if ($p->ai_aktif && $p->chat->bot_aktif) {
                BalasMarketingAiJob::dispatch($message->id, $p->versi_konteks)->afterCommit();
            }

            return true;
        } finally {
            $lock->release();
        }
    }

    public function delivery(array $payload): void
    {
        $data = $payload['data'] ?? [];
        if (! is_array($data)) {
            return;
        }
        foreach (array_is_list($data) ? $data : [$data] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $id = $item['key']['id'] ?? $item['keyId'] ?? $item['id'] ?? null;
            $status = $item['update']['status'] ?? $item['status'] ?? null;
            $mapped = match (strtoupper((string) $status)) {
                '3','DELIVERY_ACK','DELIVERED' => 'terkirim',
                '4','5','READ','PLAYED' => 'dibaca', default => null,
            };
            if (! $id || ! $mapped) {
                continue;
            }
            DB::transaction(function () use ($id, $mapped, $payload) {
                $row = Pengiriman::where('provider_message_id', $id)->where('instance', $payload['instance'] ?? '')->lockForUpdate()->first();
                if (! $row || $row->status === 'dibaca') {
                    return;
                }
                $row->update(['status' => $mapped, 'delivered_at' => $row->delivered_at ?? now(), 'read_at' => $mapped === 'dibaca' ? now() : null]);
            });
        }
    }
}
