<?php

namespace App\Services;

use App\Jobs\KirimBroadcastWhatsappJob;
use App\Models\Content\Berita;
use App\Models\Content\WaBroadcast;
use App\Models\Content\WaBroadcastPenerima;
use App\Models\Content\WaBroadcastTarget;
use App\Models\Core\PengaturanSitus;
use App\Support\TautanPublik;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WhatsappBroadcastService
{
    public const GRUP_PENGATURAN = 'whatsapp';

    public const KUNCI_OTOMATIS = 'wa_broadcast_otomatis';

    public const KUNCI_TEMPLATE = 'wa_broadcast_template';

    public const TEMPLATE_BAWAAN = "*{judul}*\n\n{ringkasan}\n\nSelengkapnya: {url}";

    public function __construct(protected EvolutionWhatsappService $evolution)
    {
    }

    public function otomatisAktif(): bool
    {
        return PengaturanSitus::ambil(self::KUNCI_OTOMATIS, '0') === '1';
    }

    public function template(): string
    {
        $template = trim((string) PengaturanSitus::ambil(self::KUNCI_TEMPLATE, self::TEMPLATE_BAWAAN));

        return $template !== '' ? $template : self::TEMPLATE_BAWAAN;
    }

    public function simpanPengaturan(bool $otomatis, ?string $template): void
    {
        PengaturanSitus::simpan(self::KUNCI_OTOMATIS, $otomatis ? '1' : '0', self::GRUP_PENGATURAN);
        PengaturanSitus::simpan(self::KUNCI_TEMPLATE, trim((string) $template) !== '' ? $template : self::TEMPLATE_BAWAAN, self::GRUP_PENGATURAN);
    }

    /**
     * Susun pesan broadcast dari template. Placeholder:
     * {judul} {ringkasan} {kategori} {penulis} {tanggal} {url} {situs}
     */
    public function susunPesan(Berita $berita, ?string $template = null): string
    {
        $template ??= $this->template();

        $berita->loadMissing('kategori', 'penulis');

        $ganti = [
            '{judul}' => (string) $berita->judul,
            '{ringkasan}' => trim((string) $berita->ringkasan),
            '{kategori}' => (string) ($berita->kategori?->nama_kategori ?? '-'),
            '{penulis}' => (string) ($berita->penulis?->nama_lengkap ?? 'Redaksi'),
            '{tanggal}' => ($berita->tanggal_publikasi ?? now())->locale('id')->translatedFormat('d F Y'),
            '{url}' => TautanPublik::artikel($berita),
            '{situs}' => (string) PengaturanSitus::ambil('nama_situs', config('app.name')),
        ];

        return strtr($template, $ganti);
    }

    /**
     * Daftar target aktif (opsional dibatasi ID terpilih).
     *
     * @param  array<int, string>|null  $ids
     */
    public function targets(?array $ids = null): Collection
    {
        return WaBroadcastTarget::query()
            ->aktif()
            ->when(is_array($ids), fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('tipe')
            ->orderBy('nama')
            ->get();
    }

    /**
     * Daftar kontak personal dari WhatsApp (cache agar tidak memanggil gateway berulang).
     *
     * @return array{success: bool, message: string, data: array<int, array{nama: string, nomor: string}>}
     */
    public function daftarKontak(bool $paksa = false): array
    {
        if (! $paksa) {
            $tersimpan = Cache::get($this->kunciKontak());

            if (is_array($tersimpan)) {
                return ['success' => true, 'message' => 'Daftar kontak berhasil dimuat.', 'data' => $tersimpan];
            }
        }

        $hasil = $this->evolution->fetchKontak();

        if ($hasil['success'] ?? false) {
            Cache::put($this->kunciKontak(), $hasil['data'], now()->addMinutes(15));
        }

        return $hasil;
    }

    /**
     * @return array<int, array{nama: string, nomor: string}>
     */
    public function kontakTersimpan(): array
    {
        $tersimpan = Cache::get($this->kunciKontak());

        return is_array($tersimpan) ? $tersimpan : [];
    }

    protected function kunciKontak(): string
    {
        return 'wa_broadcast_kontak_' . md5($this->evolution->getBaseUrl() . '|' . $this->evolution->getInstanceName());
    }

    /**
     * Buat catatan broadcast beserta daftar penerima.
     *
     * @param  array<int, string>|null  $targetIds
     * @param  array<int, array{nama?: string, nomor: string}>|null  $kontakPersonal
     */
    public function siapkan(Berita $berita, string $sumber, ?array $targetIds = null, ?string $pesan = null, ?array $kontakPersonal = null): ?WaBroadcast
    {
        $targets = $this->targets($targetIds);

        $kontak = collect($kontakPersonal ?? [])
            ->map(fn ($k) => [
                'nama' => trim((string) ($k['nama'] ?? '')),
                'nomor' => trim((string) ($k['nomor'] ?? '')),
            ])
            ->filter(fn ($k) => $k['nomor'] !== '')
            ->unique('nomor')
            ->values();

        if ($targets->isEmpty() && $kontak->isEmpty()) {
            return null;
        }

        $pesan = $pesan !== null && trim($pesan) !== '' ? $pesan : $this->susunPesan($berita);

        $broadcast = WaBroadcast::create([
            'berita_id' => $berita->id,
            'judul' => Str::limit($berita->judul, 250),
            'sumber' => $sumber,
            'pesan' => $pesan,
            'total_target' => $targets->count() + $kontak->count(),
            'status' => WaBroadcast::STATUS_MENUNGGU,
            'dibuat_oleh' => auth()->id(),
        ]);

        foreach ($targets as $target) {
            WaBroadcastPenerima::create([
                'broadcast_id' => $broadcast->id,
                'target_id' => $target->id,
                'nama' => $target->nama,
                'tujuan' => $target->tujuan,
                'tipe' => $target->tipe,
                'status' => 'menunggu',
            ]);
        }

        foreach ($kontak as $k) {
            WaBroadcastPenerima::create([
                'broadcast_id' => $broadcast->id,
                'target_id' => null,
                'nama' => Str::limit($k['nama'] !== '' ? $k['nama'] : $k['nomor'], 95),
                'tujuan' => $k['nomor'],
                'tipe' => WaBroadcastTarget::TIPE_NOMOR,
                'status' => 'menunggu',
            ]);
        }

        return $broadcast;
    }

    /**
     * Broadcast otomatis saat artikel terbit. Diproses setelah respons agar
     * penyimpanan artikel tidak tertahan proses pengiriman.
     */
    public function kirimOtomatis(Berita $berita): ?WaBroadcast
    {
        if (! $this->otomatisAktif()) {
            return null;
        }

        $broadcast = $this->siapkan($berita, WaBroadcast::SUMBER_OTOMATIS);

        if ($broadcast) {
            KirimBroadcastWhatsappJob::dispatchAfterResponse($broadcast->id);
        }

        return $broadcast;
    }

    /**
     * Broadcast manual dari halaman admin, langsung diproses.
     *
     * @param  array<int, string>|null  $targetIds
     * @param  array<int, array{nama?: string, nomor: string}>|null  $kontakPersonal
     */
    public function kirimManual(Berita $berita, ?array $targetIds = null, ?string $pesan = null, ?array $kontakPersonal = null): ?WaBroadcast
    {
        $broadcast = $this->siapkan($berita, WaBroadcast::SUMBER_MANUAL, $targetIds, $pesan, $kontakPersonal);

        if (! $broadcast) {
            return null;
        }

        return $this->proses($broadcast);
    }

    /**
     * Kirim pesan ke seluruh penerima yang masih menunggu.
     */
    public function proses(WaBroadcast $broadcast): WaBroadcast
    {
        if ($broadcast->status === WaBroadcast::STATUS_SELESAI) {
            return $broadcast;
        }

        @set_time_limit(0);

        $broadcast->update(['status' => WaBroadcast::STATUS_DIPROSES]);

        $berhasil = 0;
        $gagal = 0;

        $penerimaList = $broadcast->penerima()->where('status', 'menunggu')->get();

        foreach ($penerimaList as $penerima) {
            $tujuan = $penerima->tipe === WaBroadcastTarget::TIPE_GRUP
                ? trim((string) $penerima->tujuan)
                : $this->evolution->formatNomor((string) $penerima->tujuan);

            try {
                $hasil = $this->evolution->sendTextMessage($tujuan, (string) $broadcast->pesan);
            } catch (\Throwable $e) {
                Log::warning('Broadcast WA penerima gagal: ' . $e->getMessage());
                $hasil = ['success' => false, 'message' => $e->getMessage()];
            }

            if ($hasil['success'] ?? false) {
                $berhasil++;
                $penerima->update([
                    'status' => 'terkirim',
                    'pesan_error' => null,
                    'terkirim_pada' => now(),
                ]);
            } else {
                $gagal++;
                $pesanError = $hasil['message'] ?? 'Gagal mengirim pesan.';
                $penerima->update([
                    'status' => 'gagal',
                    'pesan_error' => Str::limit(is_array($pesanError) ? json_encode($pesanError) : (string) $pesanError, 900),
                ]);
            }
        }

        $broadcast->update([
            'total_berhasil' => $berhasil,
            'total_gagal' => $gagal,
            'status' => ($berhasil === 0 && $gagal > 0) ? WaBroadcast::STATUS_GAGAL : WaBroadcast::STATUS_SELESAI,
        ]);

        return $broadcast->refresh();
    }

    /**
     * Kirim ulang penerima yang gagal / belum terkirim.
     */
    public function ulangi(WaBroadcast $broadcast): WaBroadcast
    {
        $broadcast->penerima()
            ->whereIn('status', ['gagal', 'menunggu'])
            ->update(['status' => 'menunggu', 'pesan_error' => null]);

        $broadcast->update(['status' => WaBroadcast::STATUS_MENUNGGU]);

        return $this->proses($broadcast->refresh());
    }

    /**
     * Simpan kontak personal terpilih sebagai target siaran (tipe nomor).
     *
     * @param  array<int, array{nama?: string, nomor: string}>  $kontak
     * @return array{baru: int, ada: int, total: int}
     */
    public function simpanKontakSebagaiTarget(array $kontak): array
    {
        $baru = 0;
        $ada = 0;

        $unik = collect($kontak)
            ->map(fn ($k) => [
                'nama' => trim((string) ($k['nama'] ?? '')),
                'nomor' => preg_replace('/\D+/', '', (string) ($k['nomor'] ?? '')),
            ])
            ->filter(fn ($k) => $k['nomor'] !== '')
            ->unique('nomor');

        foreach ($unik as $k) {
            $target = WaBroadcastTarget::firstOrCreate(
                [
                    'tipe' => WaBroadcastTarget::TIPE_NOMOR,
                    'tujuan' => $k['nomor'],
                ],
                [
                    'nama' => Str::limit($k['nama'] !== '' ? $k['nama'] : $k['nomor'], 95),
                    'keterangan' => 'Kontak personal',
                    'aktif' => true,
                ]
            );

            $target->wasRecentlyCreated ? $baru++ : $ada++;
        }

        return ['baru' => $baru, 'ada' => $ada, 'total' => $unik->count()];
    }

    /**
     * Tarik daftar grup dari Evolution API dan simpan sebagai target grup.
     *
     * @return array{success: bool, message: string, baru: int, total: int}
     */
    public function sinkronGrup(): array
    {
        $hasil = $this->evolution->fetchGroups();

        if (! ($hasil['success'] ?? false)) {
            return ['success' => false, 'message' => $hasil['message'] ?? 'Gagal memuat grup.', 'baru' => 0, 'total' => 0];
        }

        $baru = 0;

        foreach ($hasil['data'] as $grup) {
            $target = WaBroadcastTarget::firstOrNew([
                'tipe' => WaBroadcastTarget::TIPE_GRUP,
                'tujuan' => $grup['id'],
            ]);

            if (! $target->exists) {
                $target->nama = Str::limit($grup['nama'], 95);
                $target->aktif = true;
                $target->save();
                $baru++;
            }
        }

        return [
            'success' => true,
            'message' => $baru > 0 ? "{$baru} grup baru berhasil ditambahkan." : 'Semua grup sudah ada di daftar target.',
            'baru' => $baru,
            'total' => count($hasil['data']),
        ];
    }
}