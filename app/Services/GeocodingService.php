<?php

namespace App\Services;

use App\Models\Content\WilayahAdministratif;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GeocodingService
{
    /**
     * Reverse geocode koordinat menjadi wilayah administratif Indonesia.
     *
     * Nominatim dipakai sebagai sumber utama. Bila kecamatan belum terbaca,
     * BigDataCloud dicoba sebagai pelengkap. Hasil dicocokkan dengan tabel
     * portal_wilayah_administratif agar nama desa/kecamatan konsisten.
     *
     * @return array{
     *     success: bool,
     *     lengkap: bool,
     *     message: string,
     *     provinsi: string,
     *     kabupaten: string,
     *     kecamatan: string,
     *     desa: string,
     *     alamat: string,
     *     lat: float,
     *     lng: float,
     *     sumber: string
     * }
     */
    public function reverse(float $lat, float $lng): array
    {
        $lat = round($lat, 6);
        $lng = round($lng, 6);
        $kunci = 'geocoding:reverse:' . $lat . ':' . $lng;

        $tersimpan = Cache::get($kunci);

        if (is_array($tersimpan)) {
            return $tersimpan;
        }

        $hasil = $this->reverseNominatim($lat, $lng);

        if (! $hasil['success'] || ! $hasil['lengkap']) {
            $pelengkap = $this->reverseBigDataCloud($lat, $lng);
            $hasil = $this->gabungkanHasil($hasil, $pelengkap);
        }

        Cache::put(
            $kunci,
            $hasil,
            $hasil['success'] ? now()->addDays(30) : now()->addMinutes(10)
        );

        return $hasil;
    }

    /**
     * Ambil data alamat dari Nominatim.
     */
    protected function reverseNominatim(float $lat, float $lng): array
    {
        $url = rtrim((string) config('services.geocoding.nominatim_url', 'https://nominatim.openstreetmap.org'), '/');
        $userAgent = (string) config(
            'services.geocoding.user_agent',
            'KormiLaporWarga/1.0 (+https://kormi-starterkit-laravel.test)'
        );

        try {
            $response = Http::withHeaders([
                'User-Agent' => $userAgent,
                'Accept-Language' => 'id',
            ])
                ->acceptJson()
                ->timeout((int) config('services.geocoding.timeout', 10))
                ->get($url . '/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $lat,
                    'lon' => $lng,
                    'zoom' => 18,
                    'addressdetails' => 1,
                    'accept-language' => 'id',
                ]);

            if (! $response->successful()) {
                return $this->hasilKosong($lat, $lng, 'nominatim', 'Layanan alamat tidak merespons dengan baik.');
            }

            $json = $response->json();

            if (! is_array($json) || isset($json['error'])) {
                return $this->hasilKosong($lat, $lng, 'nominatim', (string) ($json['error'] ?? 'Alamat tidak ditemukan.'));
            }

            $alamat = is_array($json['address'] ?? null) ? $json['address'] : [];
            $mentah = $this->mentahDariNominatim($alamat);

            return $this->bentukHasil(
                $mentah,
                $lat,
                $lng,
                'nominatim',
                (string) ($json['display_name'] ?? '')
            );
        } catch (\Throwable $e) {
            Log::warning('Geocoding Nominatim gagal: ' . $e->getMessage(), [
                'lat' => $lat,
                'lng' => $lng,
            ]);

            return $this->hasilKosong($lat, $lng, 'nominatim', 'Layanan alamat sedang tidak tersedia.');
        }
    }

    /**
     * Pelengkap kecamatan dari BigDataCloud (tanpa API key).
     */
    protected function reverseBigDataCloud(float $lat, float $lng): array
    {
        if (! (bool) config('services.geocoding.bigdatacloud', true)) {
            return $this->hasilKosong($lat, $lng, 'bigdatacloud', '');
        }

        try {
            $response = Http::acceptJson()
                ->timeout((int) config('services.geocoding.timeout', 10))
                ->get('https://api.bigdatacloud.net/data/reverse-geocode-client', [
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'localityLanguage' => 'id',
                ]);

            if (! $response->successful()) {
                return $this->hasilKosong($lat, $lng, 'bigdatacloud', '');
            }

            $json = $response->json();

            if (! is_array($json)) {
                return $this->hasilKosong($lat, $lng, 'bigdatacloud', '');
            }

            $items = array_merge(
                is_array($json['localityInfo']['administrative'] ?? null) ? $json['localityInfo']['administrative'] : [],
                is_array($json['localityInfo']['informative'] ?? null) ? $json['localityInfo']['informative'] : []
            );

            $mentah = [
                'provinsi' => '',
                'kabupaten' => '',
                'kecamatan' => '',
                'desa' => '',
            ];

            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $nama = trim((string) ($item['name'] ?? ''));
                $deskripsi = mb_strtolower(trim((string) ($item['description'] ?? '')));

                if ($nama === '' || $deskripsi === '') {
                    continue;
                }

                $deskripsiKota = preg_match('/\b(kabupaten|kota)\b/u', $deskripsi) === 1;

                if ($mentah['provinsi'] === '' && str_contains($deskripsi, 'provinsi')) {
                    $mentah['provinsi'] = $nama;
                }

                if ($mentah['kabupaten'] === '' && $deskripsiKota) {
                    if (preg_match('/^(kabupaten|kota)\b/iu', $nama) === 1) {
                        $mentah['kabupaten'] = $nama;
                    } else {
                        $mentah['kabupaten'] = (str_contains($deskripsi, 'kabupaten') ? 'Kabupaten ' : 'Kota ') . $nama;
                    }
                }

                if ($mentah['kecamatan'] === '' && str_contains($deskripsi, 'kecamatan')) {
                    $mentah['kecamatan'] = $nama;
                }

                if ($mentah['desa'] === ''
                    && (str_contains($deskripsi, 'desa') || str_contains($deskripsi, 'kelurahan'))
                ) {
                    $mentah['desa'] = $nama;
                }
            }

            return $this->bentukHasil($mentah, $lat, $lng, 'bigdatacloud', '');
        } catch (\Throwable $e) {
            Log::warning('Geocoding BigDataCloud gagal: ' . $e->getMessage(), [
                'lat' => $lat,
                'lng' => $lng,
            ]);

            return $this->hasilKosong($lat, $lng, 'bigdatacloud', '');
        }
    }

    /**
     * Ambil kandidat nama wilayah dari struktur address Nominatim.
     *
     * @param  array<string, mixed>  $alamat
     * @return array{provinsi: string, kabupaten: string, kecamatan: string, desa: string}
     */
    protected function mentahDariNominatim(array $alamat): array
    {
        $provinsi = $this->teksPertama($alamat, ['state', 'region']);
        $kabupaten = $this->teksPertama($alamat, ['county', 'municipality', 'city']);
        $kecamatan = $this->teksPertama($alamat, ['district', 'city_district', 'suburb', 'town']);
        $desa = $this->teksPertama($alamat, ['village', 'suburb', 'hamlet', 'neighbourhood', 'quarter', 'city_block']);
        $kota = $this->teksPertama($alamat, ['city']);

        // DKI Jakarta: "city" adalah provinsi, sedangkan kota administrasi
        // berada pada city_district dan kecamatan pada district.
        if ($provinsi === '' && Str::contains(Str::lower($kota), 'jakarta')) {
            $provinsi = $kota;
            $kabupaten = $this->teksPertama($alamat, ['city_district']) ?: $kabupaten;
            $kecamatan = $this->teksPertama($alamat, ['district']) ?: '';
            $desa = $this->teksPertama($alamat, ['suburb', 'village']) ?: $desa;
        }

        return [
            'provinsi' => $provinsi,
            'kabupaten' => $kabupaten,
            'kecamatan' => $kecamatan,
            'desa' => $desa,
        ];
    }

    /**
     * Cocokkan kandidat wilayah dengan data administrasi lokal.
     *
     * @param  array{provinsi: string, kabupaten: string, kecamatan: string, desa: string}  $mentah
     */
    protected function bentukHasil(array $mentah, float $lat, float $lng, string $sumber, string $alamat): array
    {
        $cocok = $this->cocokkanWilayahLokal($mentah);

        $provinsi = $cocok['provinsi']?->nama ?: $this->rapikanNama($mentah['provinsi']);
        $kabupaten = $cocok['kabupaten']?->nama ?: $this->rapikanNama($mentah['kabupaten']);
        $kecamatan = $cocok['kecamatan']?->nama ?: $this->rapikanNama($mentah['kecamatan']);
        $desa = $cocok['desa']?->nama ?: $this->rapikanNama($mentah['desa']);

        $lengkap = $provinsi !== '' && $kabupaten !== '' && $kecamatan !== '' && $desa !== '';
        $alamat = trim($alamat);

        if ($alamat === '') {
            $alamat = implode(', ', array_filter([$desa, $kecamatan, $kabupaten, $provinsi]));
        }

        return [
            'success' => $alamat !== '' || $lengkap,
            'lengkap' => $lengkap,
            'message' => $lengkap
                ? 'Wilayah berhasil dibaca.'
                : 'Sebagian wilayah berhasil dibaca.',
            'provinsi' => $provinsi,
            'kabupaten' => $kabupaten,
            'kecamatan' => $kecamatan,
            'desa' => $desa,
            'alamat' => mb_substr($alamat, 0, 300),
            'lat' => $lat,
            'lng' => $lng,
            'sumber' => $sumber,
        ];
    }

    /**
     * Cari hierarki wilayah di tabel lokal berdasarkan nama kandidat.
     *
     * @param  array{provinsi: string, kabupaten: string, kecamatan: string, desa: string}  $mentah
     * @return array{provinsi: WilayahAdministratif|null, kabupaten: WilayahAdministratif|null, kecamatan: WilayahAdministratif|null, desa: WilayahAdministratif|null}
     */
    protected function cocokkanWilayahLokal(array $mentah): array
    {
        $hasil = [
            'provinsi' => null,
            'kabupaten' => null,
            'kecamatan' => null,
            'desa' => null,
        ];

        $semua = WilayahAdministratif::query()
            ->get(['kode', 'nama', 'tingkat', 'parent_kode'])
            ->groupBy('tingkat');

        $provinsi = $this->cariTingkat($semua, 'provinsi', [$mentah['provinsi']]);
        $hasil['provinsi'] = $provinsi;

        $kabupaten = $this->cariTingkat(
            $semua,
            'kabupaten',
            [$mentah['kabupaten']],
            $provinsi?->kode
        );
        $hasil['kabupaten'] = $kabupaten;

        $kecamatan = $this->cariTingkat(
            $semua,
            'kecamatan',
            [$mentah['kecamatan']],
            $kabupaten?->kode
        );
        $hasil['kecamatan'] = $kecamatan;

        $desa = $this->cariTingkat(
            $semua,
            'desa',
            [$mentah['desa'], $mentah['kecamatan']],
            $kecamatan?->kode ?: $this->kodeKecamatanDiKabupaten($semua, $kabupaten)
        );

        // Nominatim kadang hanya memberi nama desa tanpa kecamatan.
        // Turunkan kecamatan dari parent desa agar hierarki tetap lengkap.
        if ($desa !== null && $kecamatan !== null && $desa->parent_kode !== $kecamatan->kode) {
            $desaBaru = $this->cariTingkat($semua, 'desa', [$mentah['desa']], $kecamatan->kode);

            if ($desaBaru !== null) {
                $desa = $desaBaru;
            } else {
                // Nama desa lebih kuat daripada tebakan kecamatan.
                $kecamatan = $semua->get('kecamatan')?->firstWhere('kode', $desa->parent_kode);
                $hasil['kecamatan'] = $kecamatan;
            }
        }

        if ($desa !== null && $kecamatan === null && $desa->parent_kode) {
            $kecamatan = $semua->get('kecamatan')?->firstWhere('kode', $desa->parent_kode);
            $hasil['kecamatan'] = $kecamatan;
        }

        $hasil['desa'] = $desa;

        if ($hasil['kecamatan'] !== null && $hasil['kabupaten'] === null && $hasil['kecamatan']->parent_kode) {
            $hasil['kabupaten'] = $semua->get('kabupaten')?->firstWhere('kode', $hasil['kecamatan']->parent_kode);
        }

        if ($hasil['kabupaten'] !== null && $hasil['provinsi'] === null && $hasil['kabupaten']->parent_kode) {
            $hasil['provinsi'] = $semua->get('provinsi')?->firstWhere('kode', $hasil['kabupaten']->parent_kode);
        }

        return $hasil;
    }

    /**
     * Daftar kode kecamatan dalam satu kabupaten (untuk mencari desa).
     *
     * @param  Collection<string, Collection<int, WilayahAdministratif>>  $semua
     * @return array<int, string>|null
     */
    protected function kodeKecamatanDiKabupaten(Collection $semua, ?WilayahAdministratif $kabupaten): ?array
    {
        if ($kabupaten === null) {
            return null;
        }

        $kode = $semua->get('kecamatan', collect())
            ->where('parent_kode', $kabupaten->kode)
            ->pluck('kode')
            ->all();

        return $kode !== [] ? array_values($kode) : null;
    }

    /**
     * @param  Collection<string, Collection<int, WilayahAdministratif>>  $semua
     * @param  array<int, string>  $kandidat
     * @param  string|array<int, string>|null  $parentKode
     */
    protected function cariTingkat(
        Collection $semua,
        string $tingkat,
        array $kandidat,
        string|array|null $parentKode = null
    ): ?WilayahAdministratif {
        $daftar = $semua->get($tingkat, collect());

        if (is_array($parentKode)) {
            $daftar = $daftar->whereIn('parent_kode', $parentKode);
        } elseif ($parentKode !== null) {
            $daftar = $daftar->where('parent_kode', $parentKode);
        }

        $kandidat = array_values(array_unique(array_filter(array_map(
            fn ($nilai) => trim((string) $nilai),
            $kandidat
        ))));

        // Prioritaskan kecocokan lengkap ("Kota Bandung" vs "Kabupaten Bandung"),
        // baru kemudian kecocokan tanpa prefix administratif.
        foreach ($kandidat as $nama) {
            $target = $this->normalisasiNamaLengkap($nama);
            $cocok = $daftar->first(fn (WilayahAdministratif $wilayah) => $this->normalisasiNamaLengkap($wilayah->nama) === $target);

            if ($cocok !== null) {
                return $cocok;
            }
        }

        foreach ($kandidat as $nama) {
            $target = $this->normalisasiNama($nama);

            if ($target === '') {
                continue;
            }

            $cocok = $daftar->first(fn (WilayahAdministratif $wilayah) => $this->normalisasiNama($wilayah->nama) === $target);

            if ($cocok !== null) {
                return $cocok;
            }
        }

        return null;
    }

    /**
     * Normalisasi nama tanpa membuang tipe wilayah (kabupaten/kota).
     */
    protected function normalisasiNamaLengkap(string $nama): string
    {
        $nama = Str::lower(trim($nama));
        $nama = preg_replace('/[^a-z0-9]+/u', ' ', $nama) ?? $nama;

        return trim(preg_replace('/\s+/u', ' ', $nama) ?? $nama);
    }

    /**
     * Samakan nama wilayah: buang prefix administratif dan tanda baca.
     */
    protected function normalisasiNama(string $nama): string
    {
        $nama = Str::lower(trim($nama));
        $nama = preg_replace('/\b(kabupaten|kab\.?|kota|kecamatan|kec\.?|kelurahan|kel\.?|desa)\b/u', ' ', $nama) ?? $nama;
        $nama = preg_replace('/[^a-z0-9]+/u', ' ', $nama) ?? $nama;

        return trim(preg_replace('/\s+/u', ' ', $nama) ?? $nama);
    }

    /**
     * Rapikan nama dari layanan eksternal agar tidak berisi spasi ganda.
     */
    protected function rapikanNama(string $nama): string
    {
        return trim(preg_replace('/\s+/u', ' ', $nama) ?? $nama);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $kunci
     */
    protected function teksPertama(array $data, array $kunci): string
    {
        foreach ($kunci as $kunciItem) {
            $nilai = trim((string) ($data[$kunciItem] ?? ''));

            if ($nilai !== '') {
                return $nilai;
            }
        }

        return '';
    }

    /**
     * @return array{success: bool, lengkap: bool, message: string, provinsi: string, kabupaten: string, kecamatan: string, desa: string, alamat: string, lat: float, lng: float, sumber: string}
     */
    protected function hasilKosong(float $lat, float $lng, string $sumber, string $message): array
    {
        return [
            'success' => false,
            'lengkap' => false,
            'message' => $message,
            'provinsi' => '',
            'kabupaten' => '',
            'kecamatan' => '',
            'desa' => '',
            'alamat' => '',
            'lat' => $lat,
            'lng' => $lng,
            'sumber' => $sumber,
        ];
    }

    /**
     * Gabungkan hasil utama dan pelengkap; nilai utama dipertahankan.
     */
    protected function gabungkanHasil(array $utama, array $pelengkap): array
    {
        $hasil = $utama;

        foreach (['provinsi', 'kabupaten', 'kecamatan', 'desa'] as $field) {
            if (($hasil[$field] ?? '') === '' && ($pelengkap[$field] ?? '') !== '') {
                $hasil[$field] = $pelengkap[$field];
            }
        }

        if (($hasil['alamat'] ?? '') === '') {
            $hasil['alamat'] = (string) ($pelengkap['alamat'] ?? '');
        }

        if (($hasil['alamat'] ?? '') === '') {
            $hasil['alamat'] = implode(', ', array_filter([
                $hasil['desa'] ?? '',
                $hasil['kecamatan'] ?? '',
                $hasil['kabupaten'] ?? '',
                $hasil['provinsi'] ?? '',
            ]));
        }

        $hasil['lengkap'] = ($hasil['provinsi'] ?? '') !== ''
            && ($hasil['kabupaten'] ?? '') !== ''
            && ($hasil['kecamatan'] ?? '') !== ''
            && ($hasil['desa'] ?? '') !== '';

        $hasil['success'] = $hasil['success'] || $hasil['alamat'] !== '';
        $hasil['message'] = $hasil['lengkap']
            ? 'Wilayah berhasil dibaca.'
            : 'Sebagian wilayah berhasil dibaca.';
        $hasil['sumber'] = ($utama['sumber'] ?? '') . ($pelengkap['success'] ? '+bigdatacloud' : '');

        return $hasil;
    }
}
