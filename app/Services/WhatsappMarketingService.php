<?php

namespace App\Services;

use App\Models\Content\Berita;
use App\Models\Content\WhatsappBot;
use App\Models\Content\WhatsappChat;
use App\Models\Content\WhatsappPesan;
use App\Models\Core\PengaturanSitus;
use App\Models\Marketing\Aktivitas;
use App\Models\Marketing\Kampanye;
use App\Models\Marketing\Kontak;
use App\Models\Marketing\Paket;
use App\Models\Marketing\Penerima;
use App\Models\Marketing\Pengiriman;
use App\Services\Marketing\MarketingSettings;
use App\Services\Marketing\MarketingState;
use App\Support\TautanPublik;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WhatsappMarketingService
{
    public const TEMPLATE = "Selamat pagi {sapaan} {nama}, {jabatan} di {instansi}.\nKami dari {nama_situs} menawarkan {nama_paket}.\n{manfaat_paket}\nApakah berkenan kami kirimkan informasi lebih lanjut?\nJika tidak ingin menerima penawaran berikutnya, balas STOP.";

    public const CAMPAIGN_TYPES = ['penawaran', 'followup_1', 'followup_2'];

    public static function fail(string $message): never
    {
        throw ValidationException::withMessages(['marketing' => $message]);
    }

    public static function nomor(string $raw): string
    {
        $raw = trim($raw);
        if (! preg_match('/^\+?[0-9\s().-]+$/', $raw)) {
            self::fail('Format nomor WhatsApp tidak valid.');
        }
        $digits = preg_replace('/\D/', '', $raw);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($raw, '+') && ! str_starts_with($digits, '62')) {
            self::fail('Nomor internasional harus diawali +kode negara.');
        }
        if (! preg_match('/^[1-9][0-9]{7,14}$/', $digits)) {
            self::fail('Nomor WhatsApp harus 8–15 digit.');
        }

        return $digits;
    }

    public function audit(string $jenis, array $data = [], ?Kontak $kontak = null, ?Kampanye $kampanye = null, ?Penerima $penerima = null): void
    {
        Aktivitas::create(['jenis' => $jenis, 'data' => $data, 'pelaku_id' => auth()->id(),
            'kontak_id' => $kontak?->id ?? $penerima?->kontak_id,
            'kampanye_id' => $kampanye?->id ?? $penerima?->kampanye_id, 'penerima_id' => $penerima?->id]);
    }

    public function alasan(Kontak $c): ?string
    {
        if ($c->status !== 'aktif') {
            return 'Kontak '.$c->status;
        }
        if ($c->kelayakan !== 'layak') {
            return 'Belum ditinjau';
        }
        if ($c->penerima_aktif_id) {
            return 'Masih dalam pendekatan aktif';
        }
        if ($c->terakhir_penawaran_pada?->gt(now()->subDays(MarketingSettings::all()['cooldown']))) {
            return 'Masih dalam jeda antar kampanye';
        }

        return null;
    }

    /**
     * SATU gerbang untuk SEMUA jalur keluar (task #7): nomor yang dikirimi pesan
     * marketing wajib berasal dari kontak list dan masih layak untuk jenis pesan
     * tersebut. Tidak ada jalur yang menerima nomor bebas dari UI.
     *
     * @return string|null alasan penolakan, null bila boleh dikirim
     */
    public function alasanTolakKirim(?Kontak $kontak, string $jenis, ?Penerima $p = null): ?string
    {
        if (! $kontak || ! $kontak->exists) {
            return 'Nomor tidak terdaftar di kontak marketing.';
        }

        $status = $this->nilaiKolom($kontak, 'status', 'aktif');
        if ($status === 'jangan_hubungi') {
            return 'Kontak meminta berhenti menerima penawaran.';
        }
        if ($status === 'arsip') {
            return 'Kontak sudah diarsipkan.';
        }
        if ($status !== 'aktif') {
            return 'Status kontak '.$status.' tidak dapat dihubungi.';
        }

        $kampanye = in_array($jenis, self::CAMPAIGN_TYPES, true);

        if ($p && $p->exists) {
            $statusP = $this->nilaiKolom($p, 'status', 'aktif');
            if ($statusP !== 'aktif' && ($kampanye || $jenis === 'balasan_admin')) {
                return 'Pendekatan sudah '.$statusP.'.';
            }
        }
        if ($kampanye && $this->nilaiKolom($kontak, 'kelayakan', 'belum_ditinjau') !== 'layak') {
            return 'Kontak belum dinyatakan layak untuk penawaran.';
        }
        if ($p && $p->exists && ($kampanye || $jenis === 'balasan_admin')
            && in_array($this->nilaiKolom($p, 'tahap', 'baru'), ['tidak_berminat', 'dibatalkan', 'tanpa_respons'], true)) {
            return 'Pendekatan berakhir dengan '.$this->nilaiKolom($p, 'tahap', 'baru').'.';
        }

        return null;
    }

    /**
     * Nilai kolom yang aman untuk baris baru: `create()` tidak selalu mengisi
     * kolom yang punya nilai default di skema, jadi status/Tahap dibaca dari
     * baris aslinya bila atributnya masih kosong. Tanpa itu, penawaran pertama
     * sebuah kampanye tertolak karena statusnya terbaca null.
     */
    private function nilaiKolom($model, string $kolom, ?string $bawaan = null): string
    {
        $nilai = $model->getAttribute($kolom);
        if ($nilai !== null && $nilai !== '') {
            return (string) $nilai;
        }
        if ($model->getKey() === null) {
            return (string) $bawaan;
        }

        return (string) ($model->newQuery()->whereKey($model->getKey())->value($kolom) ?? $bawaan);
    }

    /** Versi keras (tindakan admin): audit penolakan lalu hentikan dengan pesan jelas. */
    public function assertLayakKirim(?Kontak $kontak, string $jenis, ?Penerima $p = null): void
    {
        $alasan = $this->alasanTolakKirim($kontak, $jenis, $p);

        if ($alasan === null) {
            return;
        }

        $this->audit('kirim_ditolak', ['jenis' => $jenis, 'alasan' => $alasan], kontak: $kontak, penerima: $p);
        self::fail($alasan);
    }

    /**
     * Versi antrean: baris pengiriman ditutup sebagai dibatalkan (bukan exception)
     * supaya pekerja tidak mengulang pesan yang memang tidak boleh terkirim.
     */
    protected function tolakKalauTidakLayak(Pengiriman $row, Penerima $p): bool
    {
        $alasan = $this->alasanTolakKirim($p->kontak, $row->jenis, $p);

        if ($alasan === null) {
            return false;
        }

        $row->update(['status' => 'dibatalkan', 'lease_sampai' => null, 'kesalahan' => 'ditolak: '.$alasan]);
        $this->audit('kirim_ditolak', ['jenis' => $row->jenis, 'alasan' => $alasan, 'pengiriman_id' => $row->id],
            kontak: $p->kontak, penerima: $p);

        return true;
    }

    public function snapshot(Paket $paket): array
    {
        $data = $paket->only(['nama', 'jenis', 'harga', 'deskripsi', 'manfaat', 'persyaratan', 'ketentuan', 'estimasi']);
        $data['contoh_artikel'] = Berita::whereIn('id', $paket->contoh_berita ?: [])->where('status_publikasi', 'published')->get()
            ->map(fn ($b) => TautanPublik::artikel($b))->implode("\n");
        $data['nama_situs'] = PengaturanSitus::ambil('nama_situs', config('app.name'));
        $data['url_situs'] = PengaturanSitus::ambil('site_url', config('app.url'));
        $data['pengaturan'] = MarketingSettings::all();

        return $data;
    }

    public function renderPesan(string $template, array $kontak, array $paket): string
    {
        $vars = [
            'sapaan' => $kontak['sapaan'] ?: 'Bapak/Ibu', 'nama' => $kontak['nama'],
            'jabatan' => $kontak['jabatan'], 'instansi' => $kontak['instansi'],
            'nama_situs' => $paket['nama_situs'], 'url_situs' => $paket['url_situs'],
            'nama_paket' => $paket['nama'], 'harga_paket' => $paket['jenis'] === 'gratis' ? 'Gratis' : 'Rp '.number_format($paket['harga'], 0, ',', '.'),
            'manfaat_paket' => $paket['manfaat'], 'contoh_artikel' => $paket['contoh_artikel'],
        ];
        preg_match_all('/\{([^{}]+)\}/', $template, $matches);
        foreach ($matches[1] as $key) {
            if (! array_key_exists($key, $vars) || trim((string) $vars[$key]) === '') {
                self::fail('Placeholder tidak dikenal atau kosong: {'.$key.'}.');
            }
        }
        $text = strtr($template, array_combine(array_map(fn ($k) => '{'.$k.'}', array_keys($vars)), array_values($vars)));
        if (trim($text) === '' || mb_strlen($text) > 4000) {
            self::fail('Pesan harus berisi 1–4.000 karakter setelah personalisasi.');
        }

        return $text;
    }

    /**
     * Aktifkan kampanye: bekukan penerima, identitas, paket, DAN template (D5).
     * Snapshot inilah yang dibaca generator follow-up, bukan kolom hidup.
     */
    public function activate(string $id): void
    {
        $bot = WhatsappBot::where('kunci', 'marketing')->first();
        DB::transaction(function () use ($id, $bot) {
            $campaign = Kampanye::lockForUpdate()->findOrFail($id);
            // Urutan pesan: keadaan kampanye dulu, baru prasyarat sakelar, supaya
            // penolakan selalu menjelaskan langkah yang benar-benar perlu dikerjakan admin.
            if ($campaign->status !== 'draft') {
                self::fail('Hanya kampanye draf yang dapat diaktifkan.');
            }
            if (! PengaturanSitus::ambil('wa_bot_webhook_token')) {
                self::fail('Simpan pengaturan bot terlebih dahulu untuk membuat token webhook.');
            }
            if (! $bot?->aktif || PengaturanSitus::ambil('wa_bot_aktif', '0') !== '1' || ! MarketingSettings::all()['dispatch_aktif']) {
                self::fail('Aktifkan bot global, Bot Marketing, dan pengiriman pada Pengaturan Marketing terlebih dahulu.');
            }
            $paket = $campaign->paket;
            if ($paket->status !== 'aktif') {
                self::fail('Paket sudah diarsipkan.');
            }
            $snapshot = $this->snapshot($paket);
            $snapshot['bot_id'] = $bot->id;
            $snapshot['templates'] = $campaign->templates ?: [];
            $templates = $campaign->templates ?: [];
            $contacts = Kontak::whereIn('id', $campaign->kontak_ids ?: [])->orderBy('id')->lockForUpdate()->get();
            $count = 0;
            foreach ($contacts as $contact) {
                if ($alasanLewat = $this->alasan($contact)) {
                    // Tidak layak penerima bukan kejadian diam-diam: setiap kontak
                    // yang dilewati (jangan_hubungi, arsip, belum layak, masih dalam
                    // pendekatan, masih jeda) dicatat di audit kampanye.
                    $this->audit('penerima_dilewati', ['alasan' => $alasanLewat], kontak: $contact, kampanye: $campaign);

                    continue;
                }
                $identity = $contact->only(['nama', 'jabatan', 'instansi', 'sapaan', 'nomor_whatsapp']);
                $rendered = [];
                foreach ($templates as $type => $template) {
                    if (! in_array($type, self::CAMPAIGN_TYPES, true)) {
                        self::fail('Jenis template tidak dikenali.');
                    }
                    if (trim((string) $template) !== '') {
                        $rendered[$type] = $this->renderPesan((string) $template, $identity, $snapshot);
                    }
                }
                if (empty($rendered['penawaran'])) {
                    self::fail('Penawaran awal wajib diisi.');
                }
                $p = Penerima::create(['kampanye_id' => $id, 'kontak_id' => $contact->id, 'identitas' => $identity]);
                $contact->update(['penerima_aktif_id' => $p->id]);
                $this->outbox($p, 'penawaran', $rendered['penawaran'], $p->id.':penawaran', MarketingSettings::slot($campaign->jadwal ?? now()));
                $count++;
            }
            if (! $count) {
                self::fail('Tidak ada penerima layak. Periksa status, jeda, dan pendekatan aktif.');
            }
            $campaign->update(['snapshot' => $snapshot, 'status' => 'terjadwal', 'diaktifkan_pada' => now(), 'diaktifkan_oleh' => auth()->id()]);
            $this->audit('kampanye_diaktifkan', ['penerima' => $count], kampanye: $campaign);
        });
    }

    /** Salin kampanye menjadi draf baru (PRD §2.5: perubahan pasca-aktivasi lewat duplikasi). */
    public function duplikasi(string $id): Kampanye
    {
        return DB::transaction(function () use ($id) {
            $asal = Kampanye::lockForUpdate()->findOrFail($id);
            if ($asal->status === 'draft') {
                self::fail('Kampanye ini masih berstatus draf.');
            }
            $baru = Kampanye::create([
                'nama' => mb_substr($asal->nama.' (salinan)', 0, 150),
                'tujuan' => $asal->tujuan, 'paket_id' => $asal->paket_id,
                'templates' => $asal->templates, 'kontak_ids' => $asal->kontak_ids,
                'jadwal' => $asal->jadwal, 'status' => 'draft', 'dibuat_oleh' => auth()->id(),
            ]);
            $this->audit('kampanye_digandakan', ['kampanye_asal' => $asal->id], kampanye: $baru);

            return $baru;
        });
    }

    public function outbox(Penerima $p, string $type, string $text, string $key, $date = null, ?int $version = null): Pengiriman
    {
        // Gerbang tunggal jalur keluar: tidak ada jenis pesan yang boleh masuk
        // antrean untuk nomor di luar kontak list atau kontak yang tidak layak.
        // Baris tetap disimpan (status `dibatalkan`) agar jejak auditan lengkap.
        if (($alasan = $this->alasanTolakKirim($p->kontak, $type, $p)) !== null) {
            $row = Pengiriman::firstOrCreate(['idempotency_key' => $key], ['penerima_id' => $p->id, 'jenis' => $type, 'isi' => $text,
                'status' => 'dibatalkan', 'dijadwalkan_pada' => $date ?? now(), 'versi_konteks' => $version, 'kesalahan' => 'ditolak: '.$alasan]);
            if ($row->wasRecentlyCreated) {
                $this->audit('kirim_ditolak', ['jenis' => $type, 'alasan' => $alasan, 'pengiriman_id' => $row->id], kontak: $p->kontak, penerima: $p);
            }

            return $row;
        }

        return Pengiriman::firstOrCreate(['idempotency_key' => $key], ['penerima_id' => $p->id, 'jenis' => $type, 'isi' => $text,
            'status' => 'menunggu', 'dijadwalkan_pada' => $date ?? now(), 'versi_konteks' => $version]);
    }

    public function campaignStatus(string $id, string $action): void
    {
        DB::transaction(function () use ($id, $action) {
            $c = Kampanye::lockForUpdate()->findOrFail($id);
            $valid = ['dijeda' => ['terjadwal', 'berjalan'], 'berjalan' => ['dijeda'], 'dibatalkan' => ['draft', 'terjadwal', 'berjalan', 'dijeda']];
            if (! isset($valid[$action]) || ! in_array($c->status, $valid[$action], true)) {
                self::fail('Perubahan status kampanye tidak diizinkan.');
            }
            $c->update(['status' => $action]);
            if ($action === 'dibatalkan') {
                foreach ($c->penerima()->get() as $p) {
                    $this->end($p, 'dibatalkan');
                }
            }
            $this->audit('kampanye_'.$action, kampanye: $c);
        });
    }

    public function end(Penerima $p, string $stage): void
    {
        $p->update(['status' => 'selesai', 'tahap' => $stage, 'ai_aktif' => false, 'followup_aktif' => false, 'versi_konteks' => $p->versi_konteks + 1]);
        $p->pengiriman()->where('status', 'menunggu')->update(['status' => 'dibatalkan']);
        Kontak::whereKey($p->kontak_id)->where('penerima_aktif_id', $p->id)->update(['penerima_aktif_id' => null]);
        $p->chat?->update(['status' => 'selesai', 'bot_aktif' => false]);
    }

    public function stop(Kontak $c, string $reason = 'STOP'): void
    {
        DB::transaction(function () use ($c, $reason) {
            $c = Kontak::lockForUpdate()->findOrFail($c->id);
            $c->update(['status' => 'jangan_hubungi', 'alasan_penghentian' => $reason, 'dihentikan_pada' => now()]);
            foreach ($c->penerima()->where('status', 'aktif')->get() as $p) {
                $this->end($p, 'tidak_berminat');
            }
            Pengiriman::whereIn('penerima_id', $c->penerima()->select('id'))->where('status', 'menunggu')->update(['status' => 'dibatalkan']);
            $this->audit('jangan_hubungi', ['alasan' => $reason], kontak: $c);
        });
    }

    /** Cabut penghentian lewat aksi eksplisit admin (D6); impor/penyuntingan biasa tetap tidak bisa. */
    public function cabutBlokir(string $id, string $alasan): void
    {
        if (! trim($alasan)) {
            self::fail('Alasan pencabutan penghentian wajib diisi untuk jejak audit.');
        }
        DB::transaction(function () use ($id, $alasan) {
            $c = Kontak::lockForUpdate()->findOrFail($id);
            if ($c->status !== 'jangan_hubungi') {
                self::fail('Kontak ini tidak sedang dihentikan.');
            }
            $c->update(['status' => 'aktif', 'alasan_penghentian' => null, 'dihentikan_pada' => null]);
            foreach ($c->penerima()->where('status', 'selesai')->where('tahap', 'tidak_berminat')->get() as $p) {
                $p->update(['status' => 'aktif', 'tahap' => 'merespons', 'ai_aktif' => false, 'followup_aktif' => false, 'perlu_admin' => true, 'alasan_admin' => 'Penghentian dicabut admin.']);
            }
            $this->audit('jangan_hubungi_dicabut', ['alasan' => trim($alasan)], kontak: $c);
        });
    }

    public function handover(string $id, bool $ai = false, string $reason = 'Diambil alih admin'): void
    {
        DB::transaction(function () use ($id, $ai, $reason) {
            $p = Penerima::lockForUpdate()->findOrFail($id);
            if ($ai && ($p->status !== 'aktif' || $p->kontak->status !== 'aktif')) {
                self::fail('Pendekatan tidak aktif.');
            }
            $p->update(['ai_aktif' => $ai, 'followup_aktif' => false, 'perlu_admin' => ! $ai, 'alasan_admin' => $ai ? null : $reason, 'versi_konteks' => $p->versi_konteks + 1]);
            $p->chat?->update(['bot_aktif' => $ai]);
            $p->pengiriman()->where('status', 'menunggu')->whereIn('jenis', ['followup_1', 'followup_2', 'balasan_ai'])->update(['status' => 'dibatalkan']);
            $this->audit($ai ? 'ai_diaktifkan' : 'ambil_alih', ['alasan' => $reason], penerima: $p);
        });
    }

    /** Tandai tertarik secara manual (PRD §2.8) — dasar metrik interest rate. */
    public function tandaiTertarik(string $id): void
    {
        DB::transaction(function () use ($id) {
            $p = Penerima::lockForUpdate()->findOrFail($id);
            if ($p->status !== 'aktif') {
                self::fail('Pendekatan sudah selesai.');
            }
            if (! in_array($p->tahap, ['baru', 'dihubungi', 'merespons'], true)) {
                self::fail('Tahap penerima tidak dapat ditandai tertarik.');
            }
            $p->update(['tahap' => 'tertarik', 'tertarik_pada' => $p->tertarik_pada ?? now()]);
            $this->audit('tertarik_ditandai', ['melalui' => 'admin'], penerima: $p);
        });
    }

    public function tidakBerminat(string $id, string $reason = 'Ditandai admin'): void
    {
        DB::transaction(function () use ($id, $reason) {
            $p = Penerima::lockForUpdate()->findOrFail($id);
            if ($p->status !== 'aktif') {
                self::fail('Pendekatan sudah selesai.');
            }
            $this->end($p, 'tidak_berminat');
            $this->audit('tidak_berminat', ['alasan' => $reason], penerima: $p);
        });
    }

    /**
     * Konfirmasi kesepakatan oleh admin (D8). Satu-satunya penulis kolom
     * `penerima.kesepakatan`; harga wajib diisi dan penyimpangan wajib beralasan.
     */
    public function konfirmasiKesepakatan(string $id, ?string $paketId, int $harga, bool $menyimpang = false, ?string $alasan = null): void
    {
        $harga = (int) $harga;
        if ($harga < 0 || $harga > 999999999999) {
            self::fail('Harga kesepakatan harus berada di antara 0 dan 1 triliun rupiah.');
        }
        if ($menyimpang && ! trim((string) $alasan)) {
            self::fail('Penyimpangan dari paket wajib disertai alasan.');
        }

        DB::transaction(function () use ($id, $paketId, $harga, $menyimpang, $alasan) {
            $p = Penerima::lockForUpdate()->findOrFail($id);
            if ($p->status !== 'aktif') {
                self::fail('Pendekatan sudah selesai.');
            }
            $paket = $paketId ? Paket::findOrFail($paketId) : $p->kampanye->paket;
            $p->update([
                'tahap' => in_array($p->tahap, ['tertarik', 'merespons', 'dihubungi', 'baru', 'sepakat', 'mengumpulkan_bahan'], true) ? 'sepakat' : $p->tahap,
                'kesepakatan' => [
                    'paket_id' => $paket->id,
                    'nama_paket' => (string) $paket->nama,
                    'harga_rupiah' => $harga,
                    'menyimpang' => $menyimpang,
                    'alasan' => $menyimpang ? trim((string) $alasan) : (trim((string) $alasan) ?: null),
                    'pelaku_id' => auth()->id(),
                    'dikonfirmasi_pada' => now()->toIso8601String(),
                ],
            ]);
            $p->chat?->update(['bot_aktif' => $p->ai_aktif && $p->status === 'aktif']);
            $this->audit('kesepakatan_dikonfirmasi', ['harga' => $harga, 'paket_id' => $paket->id, 'menyimpang' => $menyimpang], penerima: $p);
        });
    }

    /** Kirim ulang eksplisit untuk pengiriman berstatus `tidak_pasti` (PRD §3.3). */
    public function retryManual(string $pengirimanId): void
    {
        // Gerbang dibaca DI LUAR transaksi supaya baris audit `kirim_ditolak`
        // tidak ikut ter-rollback ketika penolakan mengakhiri transaksi.
        $awal = Pengiriman::find($pengirimanId);
        if ($awal) {
            $this->assertLayakKirim($awal->penerima?->kontak, $awal->jenis, $awal->penerima);
        }

        DB::transaction(function () use ($pengirimanId) {
            $row = Pengiriman::lockForUpdate()->findOrFail($pengirimanId);
            if ($row->status !== 'tidak_pasti') {
                self::fail('Hanya pengiriman berstatus tidak pasti yang dapat dikirim ulang.');
            }
            $p = Penerima::lockForUpdate()->findOrFail($row->penerima_id);
            if ($this->alasanTolakKirim($p->kontak, $row->jenis, $p) !== null) {
                // Kelayakan berubah di antara dua pembacaan: batalkan saja barisnya.
                $this->tolakKalauTidakLayak($row, $p);
                self::fail('Kontak tidak lagi layak menerima pesan ini.');
            }
            if (! $row->update(['status' => 'menunggu', 'lease_sampai' => null, 'diantrekan_pada' => null, 'dijadwalkan_pada' => now(), 'kesalahan' => null])) {
                self::fail('Status pengiriman berubah; muat ulang halaman.');
            }
            $this->audit('retry_manual', ['pengiriman_id' => $row->id, 'jenis' => $row->jenis], penerima: $p);
        });
    }

    public function manual(Penerima $p, string $text): void
    {
        // Balasan admin tetap lewat gerbang yang sama: kontak yang menolak,
        // meminta berhenti, atau sudah diarsipkan tidak dapat dikirimi pesan.
        $this->assertLayakKirim($p->kontak, 'balasan_admin', $p);
        if (! $p->chat_id || $p->chat?->status === 'ditutup') {
            self::fail('Percakapan belum tersedia atau ditutup.');
        }
        if (! trim($text) || mb_strlen($text) > 4000) {
            self::fail('Balasan maksimal 4.000 karakter.');
        }
        $this->handover($p->id);
        $this->outbox($p->fresh(), 'balasan_admin', $text, 'admin:'.Str::uuid());
    }

    /** Penerima marketing untuk satu percakapan (panel Percakapan, D3). */
    public function penerimaUntukChat(string $chatId): ?Penerima
    {
        return Penerima::where('chat_id', $chatId)->with(['kontak', 'kampanye.paket', 'chat', 'berita'])->first();
    }

    public function send(string $id): void
    {
        $row = Pengiriman::find($id);
        if (! $row || $row->status !== 'menunggu') {
            return;
        }
        $contactLock = Cache::lock('marketing:contact:'.$row->penerima->kontak_id, 45);
        if (! $contactLock->get()) {
            return;
        }
        $gatewayLock = Cache::lock('marketing:send-instance', 45);
        try {
            if (! $gatewayLock->get()) {
                return;
            }
            $row->refresh();
            $p = $row->penerima()->with('kontak', 'kampanye', 'chat')->first();
            $campaignMessage = in_array($row->jenis, self::CAMPAIGN_TYPES, true);
            $s = MarketingSettings::all();
            if ($row->status !== 'menunggu' || $row->dijadwalkan_pada->isFuture()) {
                return;
            }
            // Gerbang terakhir sebelum HTTP: kelayakan bisa berubah sejak antrean
            // dibuat (STOP, diarsipkan, kampanye dibatalkan) — audit + batalkan.
            if ($this->tolakKalauTidakLayak($row, $p)) {
                return;
            }
            if ($p->kontak->status !== 'aktif' || ($campaignMessage && ($p->status !== 'aktif' || $p->kampanye->status === 'dibatalkan'))
                || ($row->jenis === 'balasan_ai' && (! $p->ai_aktif || ! $p->chat?->bot_aktif || $row->versi_konteks !== $p->versi_konteks))
                || (str_starts_with($row->jenis, 'followup') && (! $p->followup_aktif || $p->balasan_pertama_pada))) {
                $row->update(['status' => 'dibatalkan']);

                return;
            }
            $bot = WhatsappBot::find($p->kampanye->snapshot['bot_id'] ?? null);
            if ($row->jenis !== 'balasan_admin' && (! $bot?->aktif || PengaturanSitus::ambil('wa_bot_aktif', '0') !== '1')) {
                return;
            }
            if ($row->jenis === 'balasan_ai' && ! $s['ai_aktif']) {
                return;
            }
            if ($campaignMessage) {
                if (! $s['dispatch_aktif'] || ! in_array($p->kampanye->status, ['terjadwal', 'berjalan'], true)) {
                    return;
                }
                $slot = MarketingSettings::slot(now());
                if ($slot->gt(now())) {
                    $row->update(['dijadwalkan_pada' => $slot]);

                    return;
                }
                if ($row->jenis === 'penawaran' && WhatsappChat::where('nomor_whatsapp', $p->kontak->nomor_whatsapp)->where('status', 'aktif')->where(function ($q) use ($bot) {
                    $q->whereNull('bot_id')->orWhere('bot_id', '!=', $bot->id);
                })->exists()) {
                    $row->update(['dijadwalkan_pada' => now()->addHour()]);

                    return;
                }
                // Jarak antar pesan diklaim atomik di DB (D4) — bukan cache.
                if (($tunggu = MarketingState::klaimJarak((int) $s['interval'])) !== null) {
                    $row->update(['dijadwalkan_pada' => now()->addSeconds($tunggu)]);

                    return;
                }
            }
            $evolution = app(EvolutionWhatsappService::class);
            $connection = $evolution->getConnectionState();
            MarketingState::tulis(MarketingState::STATUS_GATEWAY, ['state' => $connection['state'] ?? 'unknown', 'waktu' => now()->toIso8601String()]);
            if (! in_array($connection['state'] ?? '', ['open', 'connected'], true)) {
                return;
            }
            if (! $p->chat_id) {
                $chat = WhatsappChat::create(['nomor_whatsapp' => $p->kontak->nomor_whatsapp, 'nama_kontak' => mb_substr($p->identitas['nama'], 0, 100),
                    'bot_id' => $bot->id, 'status' => 'aktif', 'bot_aktif' => true, 'data_terkumpul' => [], 'terakhir_pesan_pada' => now()]);
                $p->update(['chat_id' => $chat->id]);
                $p->unsetRelation('chat');
            }
            if (! $campaignMessage) {
                // Batas balasan AI harian per kontak, juga dari DB (D4).
                if ($row->jenis === 'balasan_ai' && ! MarketingState::klaimKuota((int) $s['batas_ai'], 'ai:'.$p->kontak_id)) {
                    $this->handover($p->id, false, 'Batas balasan AI harian tercapai.');

                    return;
                }
                if (! Pengiriman::whereKey($id)->where('status', 'menunggu')->update(['status' => 'diproses', 'lease_sampai' => now()->addSeconds(60), 'instance' => $evolution->getInstanceName(), 'percobaan' => DB::raw('percobaan + 1')])) {
                    return;
                }
            } else {
                if (! MarketingState::klaimKuota((int) $s['kuota'])) {
                    $row->update(['dijadwalkan_pada' => MarketingSettings::slot(now('Asia/Jakarta')->addDay()->startOfDay()), 'diantrekan_pada' => null]);

                    return;
                }
                if (! Pengiriman::whereKey($id)->where('status', 'menunggu')->update(['status' => 'diproses', 'lease_sampai' => now()->addSeconds(60), 'instance' => $evolution->getInstanceName(), 'percobaan' => DB::raw('percobaan + 1')])) {
                    return;
                }
                $p->kampanye->update(['status' => 'berjalan']);
            }
            $result = $evolution->sendTextMessage($p->kontak->nomor_whatsapp, $row->isi);
            $row->refresh();
            if ($result['success'] ?? false) {
                $row->update(['status' => 'diterima_gateway', 'accepted_at' => now(), 'provider_message_id' => $result['provider_message_id'] ?? null, 'lease_sampai' => null, 'kesalahan' => null]);
                $this->recordAccepted($row, $p);
            } else {
                $kind = $result['failure_kind'] ?? 'unknown';
                $retry = $kind === 'rate_limited' || ($kind === 'not_sent' && $row->percobaan < 3);
                $row->update(['status' => $retry ? 'menunggu' : ($kind === 'unknown' ? 'tidak_pasti' : 'gagal'),
                    'kesalahan' => $kind.': HTTP '.($result['http_status'] ?? '—'), 'lease_sampai' => null, 'diantrekan_pada' => null,
                    'dijadwalkan_pada' => now()->addSeconds($kind === 'rate_limited' ? max(60, (int) ($result['retry_after'] ?? 300)) : ([60, 300, 900][min(2, $row->percobaan - 1)]))]);
                if (! $retry) {
                    $this->handover($p->id, false, 'Pengiriman '.$row->status);
                }
            }
        } finally {
            $gatewayLock->release();
            $contactLock->release();
        }
    }

    public function recordAccepted(Pengiriman $row, Penerima $p): void
    {
        DB::transaction(function () use ($row, $p) {
            $p = Penerima::lockForUpdate()->findOrFail($p->id);
            // Kolom nyata, bukan `payload->...` (D2) — idempoten lintas MySQL/Postgres/SQLite.
            if (! WhatsappPesan::where('marketing_pengiriman_id', $row->id)->exists()) {
                // `wa_message_id` unik: gateway yang mengembalikan id sama untuk
                // pengiriman lain (mis. percobaan ulang) tidak boleh menggagalkan
                // pencatatan transkrip setelah pesan benar-benar diterima.
                $idProvider = $row->provider_message_id;
                if ($idProvider && WhatsappPesan::where('wa_message_id', $idProvider)->exists()) {
                    $idProvider = null;
                }
                WhatsappPesan::create(['chat_id' => $p->chat_id, 'arah' => 'keluar', 'tipe' => 'teks', 'isi' => $row->isi,
                    'wa_message_id' => $idProvider, 'marketing_pengiriman_id' => $row->id,
                    'payload' => ['marketing' => true, 'status' => 'diterima_gateway']]);
            }
            $p->chat?->update(['terakhir_pesan_pada' => now()]);
            if (in_array($row->jenis, self::CAMPAIGN_TYPES, true)) {
                $settings = $p->kampanye->snapshot['pengaturan'] ?? MarketingSettings::all();
                $p->kontak->update(['terakhir_penawaran_pada' => $row->accepted_at]);
                $p->update(['konteks_sampai' => $row->accepted_at->copy()->addDays($settings['konteks_hari']), 'tahap' => $p->tahap === 'baru' ? 'dihubungi' : $p->tahap]);
                if ($row->jenis === 'penawaran' && $p->followup_aktif && ! $p->balasan_pertama_pada && $p->status === 'aktif') {
                    // Generator follow-up HANYA membaca snapshot kampanye (D5).
                    $templates = $p->kampanye->snapshot['templates'] ?? [];
                    foreach (['followup_1', 'followup_2'] as $type) {
                        $template = (string) ($templates[$type] ?? '');
                        if (trim($template) !== '') {
                            $this->outbox($p, $type, $this->renderPesan($template, $p->identitas, $p->kampanye->snapshot), $p->id.':'.$type, MarketingSettings::slot($row->accepted_at->copy()->addDays($settings[$type])));
                        }
                    }
                }
            }
        });
    }
}
