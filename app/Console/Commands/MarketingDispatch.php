<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Marketing\{Pengiriman, Penerima, Kampanye, WebhookInbox, Aktivitas};
use App\Models\Content\WhatsappPesan;
use App\Jobs\{KirimPesanMarketingJob, ProsesWebhookWhatsappJob, BalasMarketingAiJob};
use App\Services\Marketing\{MarketingState, WebhookInboxService};
use App\Services\WhatsappMarketingAiService;
use App\Services\WhatsappMarketingService;

/**
 * Scheduler marketing (PRD §3.3): antrekan outbox jatuh tempo, pulihkan
 * pekerjaan yang kehilangan worker, tutup pendekatan tanpa respons, dan
 * pangkas data sementara.
 *
 * Heartbeat pekerja antrean TIDAK ditulis di sini — hanya job worker yang
 * boleh menandai antrean terserap, supaya lingkungan berscheduler tanpa worker
 * tetap memakai fallback inline webhook (keputusan D1).
 */
class MarketingDispatch extends Command
{
    protected $signature = 'marketing:dispatch {--inline : Jalankan pekerjaan pada request ini tanpa worker antrean}';
    protected $description = 'Antrekan outbox marketing, pulihkan inbox, dan bersihkan data sementara.';

    public function handle(WhatsappMarketingService $service): int
    {
        MarketingState::tulis(MarketingState::DENYUT_SCHEDULER);

        // Deployment tanpa worker/scheduler (Vercel) tidak punya apa pun yang
        // menguras antrean. Mode inline menjalankan pekerjaan pada request ini
        // agar kampanye, balasan AI, dan inbox tidak menggantung. Batas per
        // jalan dibuat kecil supaya request tetap selesai cepat.
        $inline = (bool) $this->option('inline') || ! MarketingState::pekerjaHidup();
        $batas = $inline ? 10 : 100;

        // A crashed HTTP operation is ambiguous, never retried blindly.
        foreach (Pengiriman::where('status', 'diproses')->where('lease_sampai', '<', now())->get() as $row) {
            if ($row->accepted_at) continue;
            $row->update(['status' => 'tidak_pasti', 'kesalahan' => 'Worker terhenti; periksa gateway sebelum kirim ulang.', 'lease_sampai' => null]);
            $service->handover($row->penerima_id, false, 'Pengiriman tidak pasti setelah worker terhenti.');
        }

        foreach (Pengiriman::where('status', 'menunggu')->where('dijadwalkan_pada', '<=', now())
            ->where(fn ($q) => $q->whereNull('diantrekan_pada')->orWhere('diantrekan_pada', '<', now()->subMinutes(5)))
            ->orderBy('dijadwalkan_pada')->limit($batas)->get() as $row) {
            $row->update(['diantrekan_pada' => now()]);

            if ($inline) {
                $this->jalankanAman(fn () => $service->send($row->id), 'kirim', $row->id);
            } else {
                KirimPesanMarketingJob::dispatch($row->id);
            }
        }

        foreach (WebhookInbox::where('percobaan', '<', WebhookInboxService::MAKS_PERCOBAAN)->where(function ($q) {
            $q->whereIn('status', ['menunggu', 'gagal'])->orWhere(fn ($q) => $q->where('status', 'diproses')->where('lease_sampai', '<', now()));
        })->oldest('dibuat_pada')->limit($batas)->get() as $row) {
            if ($inline) {
                app(WebhookInboxService::class)->prosesInline($row->id);
            } else {
                ProsesWebhookWhatsappJob::dispatch($row->id);
            }
        }

        // Kolom nyata `ai_status`, bukan `payload->...` (D2). Hanya inferensi yang
        // belum pernah diklaim yang diantrekan ulang.
        foreach (WhatsappPesan::where('arah', 'masuk')->where('ai_status', 'menunggu')->where('dibuat_pada', '>', now()->subDay())->limit($inline ? 3 : 100)->get() as $m) {
            $p = Penerima::where('chat_id', $m->chat_id)->first();
            if ($p?->ai_aktif && $p->status === 'aktif') {
                if ($inline) {
                    $this->jalankanAman(fn () => app(WhatsappMarketingAiService::class)->reply($m->id, $p->versi_konteks), 'balas_ai', $m->id);
                } else {
                    BalasMarketingAiJob::dispatch($m->id, $p->versi_konteks);
                }
            }
        }

        foreach (Penerima::where('status', 'aktif')->whereNull('balasan_pertama_pada')->where('konteks_sampai', '<', now())->get() as $p) {
            DB::transaction(fn () => $service->end($p, 'tanpa_respons'));
        }

        foreach (Penerima::whereNotNull('berita_id')->with('berita')->get() as $p) {
            if ($p->berita?->status_publikasi === 'published' && $p->tahap !== 'terbit') {
                DB::transaction(fn () => $service->end($p, 'terbit'));
            } elseif ($p->tahap === 'terbit' && $p->berita?->status_publikasi !== 'published') {
                $p->update(['tahap' => 'draf']);
            }
        }

        foreach (Kampanye::whereIn('status', ['terjadwal', 'berjalan'])->get() as $c) {
            if (! $c->penerima()->where('status', 'aktif')->exists()) $c->update(['status' => 'selesai']);
        }

        WebhookInbox::where('status', 'selesai')->where('dibuat_pada', '<', now()->subDays(30))->whereNotNull('payload')->update(['payload' => null]);
        WebhookInbox::where('status', 'selesai')->where('dibuat_pada', '<', now()->subDays(180))->delete();
        Aktivitas::where('dibuat_pada', '<', now()->subYear())->delete();
        MarketingState::pangkas();

        return self::SUCCESS;
    }

    /** Satu pekerjaan inline yang gagal tidak boleh menggagalkan seluruh siklus. */
    private function jalankanAman(callable $kerja, string $jenis, string $id): void
    {
        try {
            $kerja();
        } catch (\Throwable $e) {
            Log::warning('Pekerjaan marketing inline gagal dan dilewati: ' . $e->getMessage(), [
                'jenis' => $jenis,
                'id' => $id,
                'lokasi' => $e->getFile() . ':' . $e->getLine(),
            ]);
        }
    }
}
