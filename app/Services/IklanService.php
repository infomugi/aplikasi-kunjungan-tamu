<?php

namespace App\Services;

use App\Models\Content\Iklan;
use App\Models\Content\IklanSlot;
use App\Models\Content\IklanStatistik;
use App\Models\Core\PengaturanSitus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Illuminate\Support\Facades\Cache;

/**
 * Resolusi & pelacakan iklan portal (skema hybrid: banner internal + kode jaringan).
 *
 * Kontrak publik `tampil()` dipakai komponen iklan di sisi frontend, jadi
 * nama kunci payload dan signature method jangan diubah tanpa penyesuaian view.
 */
class IklanService
{
    /** Kelompok penyimpanan pada sys_pengaturan_situs. */
    public const KELOMPOK = 'iklan';

    /** Registri kunci cache agar bisa di-flush tanpa menghapus cache modul lain. */
    protected const REGISTRI = 'iklan:registri';

    /** Token versi untuk memaksa perhitungan ulang rotasi per sesi. */
    protected const VERSI_ROTASI = 'iklan:rotasi:versi';

    /** Penanda "belum ada di cache" (membedakan dari nilai false hasil negative cache). */
    protected const BELUM = "\0belum\0";

    protected int $durasiImpresiDetik = 1800;

    /**
     * Master switch seluruh penayangan iklan.
     */
    public function masterAktif(): bool
    {
        $nilai = $this->ambilCache('iklan:master', function () {
            return PengaturanSitus::ambil('iklan_master_aktif', '1') !== '0';
        }, null, fn ($v) => is_bool($v));

        return (bool) $nilai;
    }

    /**
     * Durasi cache resolusi slot/kandidat (detik).
     */
    public function cacheDetik(): int
    {
        $detik = (int) PengaturanSitus::ambil('iklan_cache_detik', '60');

        return $detik > 0 ? min($detik, 3600) : 60;
    }

    /**
     * Ad-client default (ca-pub-...) untuk slot yang tidak mengatur sendiri.
     */
    public function adClient(): ?string
    {
        $nilai = trim((string) PengaturanSitus::ambil('iklan_ad_client', ''));

        return $nilai !== '' ? $nilai : null;
    }

    /**
     * Label kecil di atas unit iklan (mis. "Iklan", "Mitra").
     */
    public function label(): string
    {
        $nilai = trim((string) PengaturanSitus::ambil('iklan_label', 'Iklan'));

        return $nilai !== '' ? $nilai : 'Iklan';
    }

    /**
     * Jumlah paragraf minimum sebelum slot in-article ditampilkan.
     */
    public function paragrafMinimal(): int
    {
        $nilai = (int) PengaturanSitus::ambil('iklan_paragraf_min', '3');

        return $nilai > 0 ? $nilai : 3;
    }

    /**
     * Slot aktif untuk satu placement key. Null bila kunci tidak ada, nonaktif, atau master off.
     *
     * CATATAN CACHE: config/cache.php memakai 'serializable_classes' => false, sehingga
     * objek Eloquent yang tersimpan di cache hanya bisa dibaca kembali sebagai
     * __PHP_Incomplete_Class. Karena itu yang disimpan SELALU array atribut mentah
     * (konvensi repo: jangan cache objek), lalu dihidrasi ulang saat dibaca.
     */
    public function slot(string $kunci): ?IklanSlot
    {
        $kunci = trim($kunci);
        if ($kunci === '' || !$this->masterAktif()) {
            return null;
        }

        $tersimpan = $this->ambilCache("iklan:slot:$kunci", function () use ($kunci) {
            $slot = IklanSlot::where('kunci', $kunci)->aktif()->first();

            return $slot ? $slot->getAttributes() : false;
        }, null, fn ($v) => $v === false || $this->atributSah($v));

        return $this->hidrasiSlot(is_array($tersimpan) ? $tersimpan : null);
    }

    /**
     * Kandidat iklan yang siap tayang pada satu slot, terurut prioritas desc.
     *
     * @return Collection<int, Iklan>
     */
    public function iklanSiapTayang(string $kunci): Collection
    {
        $kunci = trim($kunci);
        if ($kunci === '' || !$this->masterAktif()) {
            return collect();
        }

        $tersimpan = $this->ambilCache("iklan:kandidat:$kunci", function () use ($kunci) {
            return Iklan::query()
                ->siapTayang()
                ->untukSlot($kunci)
                ->with('slot')
                ->get()
                ->filter(fn (Iklan $iklan) => $iklan->punyaMateri())
                ->sortByDesc('prioritas')
                ->values()
                ->map(fn (Iklan $iklan) => [
                    'iklan' => $iklan->getAttributes(),
                    'slot' => $iklan->getRelation('slot')?->getAttributes(),
                ])
                ->all();
        }, null, fn ($v) => $this->daftarKandidatSah($v));

        return collect($this->hidrasiKandidat($tersimpan));
    }

    /**
     * Pilih satu kandidat: prioritas desc lalu weighted-random by bobot.
     * Hasil stabil per sesi (cache 300 detik, di-rotate ulang saat data iklan berubah).
     */
    public function rotasi(string $kunci): ?Iklan
    {
        $kandidat = $this->iklanSiapTayang($kunci);
        if ($kandidat->isEmpty()) {
            return null;
        }

        $versi = $this->versiRotasi();
        $key = "iklan:rotasi:" . trim($kunci) . ':' . $this->penandaSesi();
        $tersimpan = $this->ambilCache($key, fn () => null, 300, fn ($v) => $v === null || is_array($v));

        if (is_array($tersimpan) && (int) ($tersimpan['versi'] ?? 0) === $versi) {
            $terpilih = $kandidat->firstWhere('id', $tersimpan['id'] ?? null);
            if ($terpilih) {
                return $terpilih;
            }
        }

        $terpilih = $this->pilihBobot($kandidat);
        if (!$terpilih) {
            return null;
        }

        $this->simpanCache($key, ['versi' => $versi, 'id' => $terpilih->id], 300);

        return $terpilih;
    }

    /**
     * Payload siap render untuk komponen slot iklan.
     *
     * @param  array<string,mixed>  $konteks  Konten pendamping (halaman/kategori/slug); dipakai untuk
     *                                        penargetan kontekstual di kemudian hari.
     * @return array<string,mixed>|null
     */
    public function tampil(string $kunci, array $konteks = []): ?array
    {
        $slot = $this->slot($kunci);
        if (!$slot) {
            return null;
        }

        // Kunci penempatan yang sedang dirender ikut dikirim ke endpoint tracking
        // (param `s`) agar impresi/klik tidak menumpuk di slot_id = NULL milik iklan
        // lintas slot. Sumber: kolom `kunci` slot teresolusi (fallback: argumen $kunci).
        $kunciLacak = trim((string) ($slot->kunci ?: $kunci));

        $iklan = $this->rotasi($kunci);
        $mode = null;
        $html = '';
        $gambar = '';
        $url = null;
        $imprint = null;

        if ($iklan && $iklan->sumber === Iklan::SUMBER_KODE && trim((string) $iklan->kode_iklan) !== '') {
            $mode = 'kode';
            $html = (string) $iklan->kode_iklan;
            $imprint = $iklan->imprint;
        } elseif ($iklan && $iklan->sumber === Iklan::SUMBER_BANNER && !empty($iklan->gambar)) {
            $mode = 'banner';
            $gambar = (string) $iklan->urlGambar();
            $url = $this->urlTujuanAman($iklan->url_tujuan);
            $imprint = $iklan->imprint;

            if ($gambar === '') {
                return null; // berkas gambar sudah tidak ada di storage
            }
        } else {
            // Fallback jaringan: snippet mentah atau tag AdSense terstruktur milik slot.
            $snippet = $this->snippetJaringan($slot);
            if ($snippet === null) {
                return null;
            }

            $mode = 'kode';
            $html = $snippet;
            $iklan = null;
        }

        return [
            'mode' => $mode,
            'slot' => $slot,
            'iklan' => $iklan,
            'html' => $html,
            'gambar' => $gambar,
            'url' => $url,
            'target' => '_blank',
            'rel' => 'nofollow sponsored noopener',
            'imprint' => $imprint,
            'label' => $this->label(),
            'tinggi' => $slot->tinggi ?: null,
            'tinggi_mobile' => $slot->tinggi_mobile ?: null,
            'lebar_mobile' => $slot->lebar_mobile ?: null,
            'width' => $slot->lebar ?: null,
            'height' => $slot->tinggi ?: null,
            'impresi_url' => $iklan ? $this->tautanLacak('iklan.impresi', $iklan->id, $kunciLacak) : '',
            'klik_url' => $iklan ? $this->tautanLacak('iklan.klik', $iklan->id, $kunciLacak) : '',
            'lazy' => (bool) $slot->muat_lazy,
            'alt' => $iklan?->alt_teks ?: ($iklan?->judul ?: $slot->nama),
            'judul' => $iklan?->judul ?: $slot->nama,
            'kelompok' => $slot->kelompok,
            'format' => $slot->format,
            'paragraf_min' => $this->paragrafMinimal(),
        ];
    }

    /**
     * URL tracking untuk satu penempatan: `/iklan/{impresi|klik}/{id}?s={kunci slot}`.
     *
     * Satu-satunya pembentuk URL tracking yang dipakai payload `tampil()`;
     * komponen view mengikuti nilai ini supaya tidak muncul dua bentuk URL.
     */
    public function tautanLacak(string $namaRoute, $iklanId, string $kunciSlot): string
    {
        $param = ['id' => $iklanId];
        $kunciSlot = trim($kunciSlot);
        if ($kunciSlot !== '') {
            $param['s'] = $kunciSlot;
        }

        return (string) route($namaRoute, $param);
    }

    /**
     * Catat impresi, idempoten per iklan+slot+klien selama 30 menit.
     */
    public function catatImpresi(?Iklan $iklan, ?IklanSlot $slot = null): bool
    {
        if (!$iklan) {
            return false;
        }

        $key = 'iklan:gembok:impresi:' . $iklan->id . ':' . ($slot?->id ?? 'semua') . ':' . $this->penandaKlien();

        // Cache::add hanya berhasil sekali dalam jendela waktu → impresi duplikat diabaikan.
        if (!Cache::add($key, 1, $this->durasiImpresiDetik)) {
            return false;
        }

        return IklanStatistik::catat($iklan, $slot, 'impresi');
    }

    /**
     * Catat klik. Tidak digembok (satu klik = satu redirect), pembatasan diserahkan ke throttle route.
     */
    public function catatKlik(?Iklan $iklan, ?IklanSlot $slot = null): bool
    {
        if (!$iklan) {
            return false;
        }

        return IklanStatistik::catat($iklan, $slot, 'klik');
    }

    /**
     * Bersihkan cache resolusi iklan (dipanggil observer saat data berubah).
     */
    public function flushCache(?string $kunci = null): void
    {
        $kunci = $kunci ? trim($kunci) : null;

        if ($kunci !== null) {
            Cache::forget("iklan:slot:$kunci");
            Cache::forget("iklan:kandidat:$kunci");
        }

        $registri = Cache::get(self::REGISTRI, []);
        if (is_array($registri)) {
            foreach ($registri as $key) {
                if (is_string($key) && str_starts_with($key, 'iklan:')) {
                    Cache::forget($key);
                }
            }
        }

        Cache::forget('iklan:master');
        Cache::forget(self::REGISTRI);

        // Naikkan versi rotasi agar sesi lama memilih ulang kandidat.
        $this->naikkanVersiRotasi();
    }

    /**
     * Snippet jaringan milik slot: kode mentah lebih diprioritaskan, lalu tag AdSense terstruktur.
     */
    public function snippetJaringan(IklanSlot $slot, ?Iklan $iklan = null): ?string
    {
        $mentah = trim((string) ($iklan?->kode_iklan ?: $slot->kode_jaringan));
        if ($mentah !== '') {
            return $mentah;
        }

        $client = trim((string) $slot->ad_client) ?: $this->adClient();
        $adSlot = trim((string) $slot->ad_slot);
        if (!$client || !$adSlot) {
            return null;
        }

        $format = trim((string) $slot->ad_format) ?: 'auto';
        $lebar = $slot->lebar ? (int) $slot->lebar : null;
        $tinggi = $slot->tinggi ? (int) $slot->tinggi : null;
        $gaya = $format === 'auto' || !$lebar || !$tinggi
            ? 'display:block'
            : 'display:inline-block;width:' . $lebar . 'px;height:' . $tinggi . 'px';

        return '<ins class="adsbygoogle" style="' . $gaya . '"'
            . ' data-ad-client="' . e($client) . '"'
            . ' data-ad-slot="' . e($adSlot) . '"'
            . ' data-ad-format="' . e($format) . '"'
            . ' data-full-width-responsive="true"></ins>'
            . '<script>(adsbygoogle = window.adsbygoogle || []).push({});</script>';
    }

    /**
     * Validasi ulang URL tujuan banner: hanya http/https, tanpa redirect loop ke pelacak kita.
     */
    public function urlTujuanAman(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        // Tolak tautan yang berputar kembali ke endpoint klik milik kita sendiri.
        $hostKita = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if ($hostKita !== '' && $host === $hostKita && str_starts_with(strtolower($parts['path'] ?? ''), '/iklan/')) {
            return null;
        }

        return $url;
    }

    /**
     * Penanda sesi (untuk rotasi stabil). Fallback ke fingerprint klien saat sesi tidak tersedia.
     */
    public function penandaSesi(): string
    {
        $request = request();

        if ($request && $request->hasSession()) {
            $id = (string) $request->session()->getId();
            if ($id !== '') {
                return 's' . md5($id);
            }
        }

        return $this->penandaKlien();
    }

    /**
     * Fingerprint klien tanpa menyentuh session (aman untuk trafik bot/pixel).
     */
    public function penandaKlien(): string
    {
        $request = request();

        return 'i' . md5(($request?->ip() ?? '-') . '|' . ($request?->userAgent() ?? '-'));
    }

    /**
     * Terdeteksi bot/crawler atau pemantik skrip? Jangan menulis session untuk trafik ini.
     *
     * Dipakai IklanTrackingController::impresi()/klik() untuk MEMBATALKAN pencatatan
     * (respons tetap 200 piksel / 302 redirect). Jalur ini berjalan tanpa StartSession,
     * jadi metode ini sengaja tidak menyentuh session() sama sekali.
     *
     * PERILAKU BERUBAH (sengaja): sebelumnya permintaan dengan Accept yang tidak memuat
     * "image" langsung ditolak. Nilai Accept peramban nyata ternyata bervariasi (data MDN,
     * diperbarui Okt 2026): untuk <img> Chrome/Edge 121+ mengirim
     * "image/avif,image/webp,image/apng,image/*" + wildcard, Safari Big Sur ke atas
     * "image/webp,image/png,image/svg+xml,image/*;q=0.8,video/*;q=0.8" + wildcard — keduanya
     * lolos; tetapi navigasi/klik Safari 13.1-18.1 mengirim
     * "text/html,application/xhtml+xml,application/xml;q=0.9" + wildcard tanpa "image",
     * begitu pula Firefox 47-63 saat meminta gambar, dan proxy privasi merapatkan nilainya
     * ke wildcard penuh — sehingga klik Safari dan sebagian impresi nyata tidak terhitung.
     * Sekarang User-Agent menjadi sinyal utama dan Accept hanya dipakai sebagai bukti
     * penunjang (bukan penolak tunggal). Gembok idempoten Cache::add(...) di catatImpresi()
     * tetap menjadi pelindung utama penghitung kasar.
     */
    public function permintaBot(): bool
    {
        $request = request();
        if (!$request) {
            return true;
        }

        return !$this->layakDicatat(
            (string) $request->userAgent(),
            $request->header('accept'),
            $request->header('sec-fetch-dest'),
            $request->header('referer'),
            $request->header('sec-fetch-mode'),
        );
    }

    /**
     * Keputusan tunggal (murni, tanpa efek samping): apakah permintaan layak dicatat?
     *
     * Aturan final:
     *  1. UA adalah sinyal utama. UA cocok pola bot/crawler -> selalu tolak.
     *  2. UA kosong -> tolak, KECUALI ada satu bukti sekunder kuat: Accept menyebut
     *     jenis gambar (image/...), Sec-Fetch-Dest: image / Sec-Fetch-Mode: no-cors
     *     (bukti permintaan piksel <img> sah), atau Referer dari host portal sendiri.
     *  3. UA peramban normal -> dicatat. Accept wildcard penuh (proxy/privasi) tidak
     *     menolak dan tidak memaksa, karena gembok idempoten per klien sudah membatasi
     *     penghitung kasar (30 menit untuk kombinasi iklan + slot + klien).
     *
     * @param  string|null  $agen    Nilai User-Agent (string kosong = tanpa UA).
     * @param  string|null  $accept  Nilai Accept.
     * @param  string|null  $dest    Nilai Sec-Fetch-Dest (image/document/empty/...).
     * @param  string|null  $referer Nilai Referer.
     * @param  string|null  $mode    Nilai Sec-Fetch-Mode (no-cors/cors/navigate/...).
     */
    protected function layakDicatat(
        ?string $agen,
        ?string $accept,
        ?string $dest,
        ?string $referer,
        ?string $mode = null,
    ): bool {
        $agen = trim((string) $agen);

        if ($agen === '') {
            // Tanpa UA: butuh bukti sekunder agar skrip penghitung kasar tidak leluasa.
            $buktiGambar = str_contains(strtolower((string) $accept), 'image/');
            $buktiPiksel = in_array(strtolower(trim((string) $dest)), ['image', 'img'], true)
                || strtolower(trim((string) $mode)) === 'no-cors';

            return $buktiGambar || $buktiPiksel || $this->refererHostSendiri($referer);
        }

        if (preg_match('/bot|crawl|spider|slurp|curl|wget|python|java\/|headless|lighthouse|preview/', strtolower($agen))) {
            return false;
        }

        return true;
    }

    /**
     * Referer berasal dari host portal sendiri? Sinyal penunjang untuk UA kosong.
     */
    protected function refererHostSendiri(?string $referer): bool
    {
        $host = strtolower((string) parse_url($this->normalkanUrl((string) $referer), PHP_URL_HOST));
        if ($host === '') {
            return false;
        }

        return in_array($host, $this->hostPortal(), true);
    }

    /**
     * Daftar host milik portal (config app.url + host permintaan berjalan).
     *
     * @return array<int, string>
     */
    protected function hostPortal(): array
    {
        $host = [];
        foreach ([config('app.url'), request()?->getHost()] as $nilai) {
            $nilai = strtolower((string) parse_url($this->normalkanUrl((string) $nilai), PHP_URL_HOST));
            if ($nilai !== '' && !in_array($nilai, $host, true)) {
                $host[] = $nilai;
            }
        }

        return $host;
    }

    /**
     * parse_url() butuh skema; tambahkan http:// untuk nilai yang hanya berisi host.
     */
    protected function normalkanUrl(string $url): string
    {
        $url = trim($url);

        return $url !== '' && !preg_match('#^[a-z0-9.+-]+://#i', $url) ? 'http://' . $url : $url;
    }

    // ==========================================================
    // HELPER INTERNAL
    // ==========================================================

    /**
     * Atribut model hasil cache masih berbentuk array kolom mentah (bukan
     * __PHP_Incomplete_Class / string) dan punya kunci primer.
     */
    protected function atributSah(mixed $atribut): bool
    {
        return is_array($atribut)
            && isset($atribut['id'])
            && is_scalar($atribut['id'])
            && !in_array(true, array_map('is_object', $atribut), true);
    }

    /**
     * Array of array kandidat: [['iklan' => atribut, 'slot' => atribut|null], ...]
     */
    protected function daftarKandidatSah(mixed $baris): bool
    {
        if (!is_array($baris)) {
            return false;
        }

        foreach ($baris as $item) {
            if (!is_array($item) || !$this->atributSah($item['iklan'] ?? null)) {
                return false;
            }
            if (($item['slot'] ?? null) !== null && !$this->atributSah($item['slot'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Array atribut -> instance IklanSlot yang "sudah ada di DB" (relasi aman).
     */
    protected function hidrasiSlot(?array $atribut): ?IklanSlot
    {
        return $this->atributSah($atribut) ? (new IklanSlot)->newFromBuilder($atribut) : null;
    }

    /**
     * Array atribut -> instance Iklan lengkap dengan relasi `slot`
     * (dipakai IklanTrackingController dan payload tampil()).
     */
    protected function hidrasiIklan(array $atribut, ?array $atributSlot = null): ?Iklan
    {
        if (!$this->atributSah($atribut)) {
            return null;
        }

        $iklan = (new Iklan)->newFromBuilder($atribut);
        $slot = $this->hidrasiSlot($atributSlot);
        if ($slot) {
            $iklan->setRelation('slot', $slot);
        }

        return $iklan;
    }

    /**
     * @return array<int, Iklan>
     */
    protected function hidrasiKandidat(mixed $baris): array
    {
        if (!$this->daftarKandidatSah($baris)) {
            return [];
        }

        $hasil = [];
        foreach ($baris as $item) {
            $iklan = $this->hidrasiIklan($item['iklan'], $item['slot'] ?? null);
            if ($iklan && $iklan->punyaMateri()) {
                $hasil[] = $iklan;
            }
        }

        return $hasil;
    }

    /**
     * Nilai apa pun yang akan masuk cache dinormalkan ke struktur yang bisa
     * di-unserialize tanpa `serializable_classes`: model -> atribut, Collection -> array.
     */
    protected function normalisasiCache(mixed $nilai): mixed
    {
        if ($nilai instanceof Model) {
            return $nilai->getAttributes();
        }

        if ($nilai instanceof Enumerable || $nilai instanceof \Traversable) {
            $nilai = $nilai instanceof Collection ? $nilai->all() : iterator_to_array($nilai);
        }

        if (is_array($nilai)) {
            foreach ($nilai as $k => $v) {
                $nilai[$k] = $this->normalisasiCache($v);
            }
        }

        return $nilai;
    }

    /**
     * Ambil nilai cache dengan negative-cache yang eksplisit (false ikut tersimpan).
     *
     * @param  null|callable(mixed):bool  $penerima  Predikat nilai valid. Nilai tak dikenal
     *         (mis. sisa objek/__PHP_Incomplete_Class dari cache pra-perbaikan) dianggap MISS,
     *         dihitung ulang, lalu cache-nya ditimpa supaya iklan tidak hilang diam-diam.
     */
    protected function ambilCache(string $key, callable $pengisi, ?int $detik = null, ?callable $penerima = null)
    {
        $nilai = Cache::get($key, self::BELUM);

        if ($nilai !== self::BELUM) {
            if ($penerima === null || $penerima($nilai)) {
                return $nilai === false ? false : $nilai;
            }

            Cache::forget($key);
        }

        $nilai = $pengisi();
        $this->simpanCache($key, $nilai, $detik);

        return $nilai;
    }

    /**
     * Simpan nilai ke cache dan daftarkan kuncinya agar bisa di-flush.
     */
    protected function simpanCache(string $key, $nilai, ?int $detik = null): void
    {
        $detik = $detik ?? $this->cacheDetik();
        $detik = $detik > 0 ? $detik : 60;

        Cache::put($key, $this->normalisasiCache($nilai), $detik);

        $registri = Cache::get(self::REGISTRI, []);
        if (!is_array($registri)) {
            $registri = [];
        }
        if (!in_array($key, $registri, true)) {
            $registri[] = $key;
            if (count($registri) > 300) {
                $registri = array_slice($registri, -300);
            }
            Cache::put(self::REGISTRI, $registri, 86400);
        }
    }

    protected function versiRotasi(): int
    {
        $versi = Cache::get(self::VERSI_ROTASI);
        if (!is_numeric($versi)) {
            Cache::put(self::VERSI_ROTASI, 1, 86400 * 7);

            return 1;
        }

        return (int) $versi;
    }

    protected function naikkanVersiRotasi(): void
    {
        Cache::put(self::VERSI_ROTASI, $this->versiRotasi() + 1, 86400 * 7);
    }

    /**
     * Undian berbobot pada lapisan prioritas tertinggi.
     */
    protected function pilihBobot(Collection $kandidat): ?Iklan
    {
        $prioritasTertinggi = (int) $kandidat->max('prioritas');
        $satuLapisan = $kandidat->filter(fn (Iklan $i) => (int) $i->prioritas === $prioritasTertinggi)->values();

        if ($satuLapisan->isEmpty()) {
            return null;
        }

        $totalBobot = 0;
        foreach ($satuLapisan as $item) {
            $totalBobot += max(1, (int) $item->bobot);
        }

        $undian = random_int(1, $totalBobot);
        $berjalan = 0;
        foreach ($satuLapisan as $item) {
            $berjalan += max(1, (int) $item->bobot);
            if ($undian <= $berjalan) {
                return $item;
            }
        }

        return $satuLapisan->first();
    }
}
