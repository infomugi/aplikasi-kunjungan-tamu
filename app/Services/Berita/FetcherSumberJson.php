<?php

namespace App\Services\Berita;

use App\Exceptions\SumberBeritaException;
use App\Models\Content\BeritaSumber;

/**
 * Mengambil daftar item dari endpoint REST JSON dengan pemetaan path manual.
 *
 * Dua mode:
 * - list: satu endpoint datar (paginasi opsional).
 * - keyword_news: endpoint parent (mis. daftar keyword) lalu endpoint detail
 *   per parent (mis. berita per keyword), dengan placeholder {id}/{bulan}/{per_page}.
 */
class FetcherSumberJson
{
    /**
     * Parent (keyword) yang diekstrak pada pemanggilan terakhir, termasuk yang
     * tidak menghasilkan artikel. Dipakai panel "Langkah 1 — Keyword".
     *
     * @var array<int,array{id:string,label:string,category:string,last_grabbed_at:mixed}>
     */
    public array $daftarParent = [];

    /**
     * Parent yang benar-benar dipakai untuk menarik berita pada pemanggilan
     * terakhir (hasil seleksi FR-18 atau fallback `batas_keyword` teratas).
     *
     * @var array<int,array<string,mixed>>
     */
    public array $daftarParentTerpilih = [];

    public function __construct(private readonly SumberBeritaHttp $http)
    {
    }

    /**
     * @param  array<int,string>|null  $keywordIds  null = fallback batas_keyword teratas
     * @return array<int,array<string,mixed>>
     */
    public function ambil(BeritaSumber $sumber, string $apiKey, ?array $keywordIds = null): array
    {
        $this->daftarParent = [];
        $this->daftarParentTerpilih = [];

        if ($sumber->memakaiKeywordNews()) {
            return $this->ambilKeywordNews($sumber, $apiKey, $keywordIds);
        }

        return $this->ambilDaftar($sumber, $apiKey);
    }

    /**
     * Langkah 1 (FR-18): ambil seluruh daftar keyword dari endpoint parent
     * tanpa menarik berita dan tanpa memanggil AI.
     *
     * @return array<int,array{id:string,label:string,category:string,last_grabbed_at:mixed}>
     */
    public function ambilDaftarKeyword(BeritaSumber $sumber): array
    {
        $parentPath = trim((string) ($sumber->parent_path ?? ''));

        if ($parentPath === '') {
            throw new SumberBeritaException('Path daftar parent belum diisi untuk mode keyword_news.');
        }

        [$headers, $authQuery] = $this->headersDanQuery($sumber, $sumber->ambilApiKey());

        $parentQuery = array_merge(
            $this->queryDari($sumber->parent_query),
            $authQuery
        );
        $parentQuery = $this->gantiPlaceholderQuery($parentQuery, $sumber);

        $jsonParent = $this->mintaJson(
            $sumber->resolusiUrl($parentPath),
            $sumber->metode ?: 'GET',
            $headers,
            $parentQuery
        );

        $parents = $this->ekstrakItem($jsonParent, $sumber->parent_items_path ?: 'items');
        $parents = array_values(array_filter(
            $parents,
            fn ($baris) => is_array($baris) && trim((string) ($baris['id'] ?? '')) !== ''
        ));

        if ($parents === []) {
            throw new SumberBeritaException('Daftar parent kosong atau tidak memiliki kolom id. Periksa Parent Items Path.');
        }

        $this->daftarParent = array_map(fn (array $parent): array => [
            'id' => (string) ($parent['id'] ?? ''),
            'label' => (string) ($parent['label'] ?? ''),
            'query' => (string) ($parent['query'] ?? ''),
            'category' => (string) ($parent['category'] ?? ''),
            'last_grabbed_at' => $parent['last_grabbed_at'] ?? null,
        ], $parents);

        return $this->daftarParent;
    }

    /**
     * FR-19 "Cek jumlah berita": satu GET gratis ke endpoint detail keyword
     * (`per_page=1`) lalu baca `data.pagination.total`. Tidak memanggil AI
     * dan tidak mengubah penampungan.
     */
    public function cekJumlahBerita(BeritaSumber $sumber, string $keywordId): int
    {
        $keywordId = trim($keywordId);
        $detailTemplate = trim((string) ($sumber->detail_path ?? ''));

        if ($keywordId === '') {
            throw new SumberBeritaException('ID keyword kosong. Jalankan Sinkron Keyword lalu coba lagi.');
        }

        if ($detailTemplate === '' || ! str_contains($detailTemplate, '{id}')) {
            throw new SumberBeritaException('Path detail harus memuat placeholder {id}.');
        }

        [$headers, $authQuery] = $this->headersDanQuery($sumber, $sumber->ambilApiKey());
        $detailPath = str_replace('{id}', rawurlencode($keywordId), $detailTemplate);
        $query = array_merge(
            $this->gantiPlaceholderQuery($this->queryDari($sumber->detail_query), $sumber),
            ['per_page' => '1'],
            $authQuery
        );

        $json = $this->mintaJson(
            $sumber->resolusiUrl($detailPath),
            $sumber->metode ?: 'GET',
            $headers,
            $query
        );

        $total = data_get($json, 'data.pagination.total') ?? data_get($json, 'pagination.total');

        if ($total === null || ! is_numeric($total)) {
            throw new SumberBeritaException('Respons sumber tidak memuat data.pagination.total.');
        }

        return max(0, (int) $total);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function ambilDaftar(BeritaSumber $sumber, string $apiKey): array
    {
        $pagination = is_array($sumber->pagination) ? $sumber->pagination : [];
        $halamanAwal = max(1, (int) ($pagination['start_page'] ?? 1));
        $maksHalaman = max(1, (int) $sumber->maks_halaman);

        if (isset($pagination['max_page']) && (int) $pagination['max_page'] > 0) {
            $maksHalaman = min($maksHalaman, (int) $pagination['max_page']);
        }

        $perPage = $this->nilaiPerHalaman($pagination);
        $kumpulan = [];
        $url = $sumber->resolusiUrl($sumber->endpoint);

        for ($putaran = 0; $putaran < $maksHalaman; $putaran++) {
            $halaman = $halamanAwal + $putaran;
            $query = [];

            if (trim((string) ($pagination['page_param'] ?? '')) !== '') {
                $query[trim((string) $pagination['page_param'])] = $halaman;
            }

            if ($perPage !== null && trim((string) ($pagination['per_page_param'] ?? '')) !== '') {
                $query[trim((string) $pagination['per_page_param'])] = $perPage;
            }

            [$headers, $authQuery] = $this->headersDanQuery($sumber, $apiKey);
            $query = array_merge($query, $authQuery);

            $json = $this->mintaJson($url, $sumber->metode ?: 'GET', $headers, $query);
            $item = $this->ekstrakItem($json, $sumber->items_path);

            if ($item === []) {
                break;
            }

            $kumpulan = array_merge($kumpulan, $item);

            if ($perPage !== null && count($item) < (int) $perPage) {
                break;
            }

            if ($perPage === null) {
                // Tanpa konfigurasi per-halaman, satu request dianggap cukup.
                break;
            }
        }

        return $kumpulan;
    }

    /**
     * Alur parent → detail (Simanis: keywords → news per keyword).
     *
     * @return array<int,array<string,mixed>>
     */
    private function ambilKeywordNews(BeritaSumber $sumber, string $apiKey, ?array $keywordIds = null): array
    {
        $detailTemplate = trim((string) ($sumber->detail_path ?? ''));

        if ($detailTemplate === '' || !str_contains($detailTemplate, '{id}')) {
            throw new SumberBeritaException('Path detail harus memuat placeholder {id}.');
        }

        $semuaParent = $this->ambilDaftarKeyword($sumber);
        [$headers, $authQuery] = $this->headersDanQuery($sumber, $apiKey);

        // FR-18 §18.2: `batas_keyword` hanya berlaku untuk fallback (tanpa seleksi).
        // FR-19 §22.2: seleksi eksplisit dipakai persis, dengan plafon keras 25.
        $batasKeyword = max(1, min(20, (int) $sumber->batas_keyword));

        if ($keywordIds !== null) {
            $peta = [];
            foreach ($semuaParent as $parent) {
                $peta[(string) $parent['id']] = $parent;
            }

            $idUnik = [];
            foreach (array_values(array_unique(array_map('strval', $keywordIds))) as $id) {
                $id = trim($id);

                if ($id !== '') {
                    $idUnik[] = $id;
                }
            }

            if (count($idUnik) > SinkronkanBeritaSumber::MAKS_KEYWORD_TERPILIH) {
                throw new SumberBeritaException(SinkronkanBeritaSumber::PESAN_MAKS_KEYWORD_TERPILIH);
            }

            $parents = [];
            foreach ($idUnik as $id) {
                if (isset($peta[$id])) {
                    $parents[] = $peta[$id];
                }
            }

            if ($parents === []) {
                throw new SumberBeritaException(
                    'Keyword terpilih tidak ditemukan pada daftar terbaru. Jalankan Sinkron Keyword lalu pilih ulang.'
                );
            }
        } else {
            // Perilaku lama: ambil keyword teratas sebanyak batas_keyword.
            $parents = array_slice($semuaParent, 0, $batasKeyword);
        }

        $this->daftarParentTerpilih = $parents;

        $batasTotal = max(1, (int) $sumber->batas_per_run);
        $maksHalaman = max(1, (int) $sumber->maks_halaman_per_keyword);
        $kumpulan = [];

        // Pengaman memori/bandwidth: batas per run membatasi artikel BARU yang
        // disimpan (lihat SinkronkanBeritaSumber), bukan jumlah kandidat yang
        // perlu dipindai untuk menemukan item baru. Kandidat tetap dibatasi
        // oleh batas_keyword × maks_halaman_per_keyword.
        $batasKandidat = max(500, $batasTotal);

        foreach ($parents as $parent) {
            $idParent = rawurlencode(trim((string) $parent['id']));
            $detailPath = str_replace('{id}', $idParent, $detailTemplate);

            $queryDasar = $this->gantiPlaceholderQuery(
                $this->queryDari($sumber->detail_query),
                $sumber
            );

            for ($halaman = 1; $halaman <= $maksHalaman; $halaman++) {
                $query = array_merge($queryDasar, ['page' => $halaman], $authQuery);

                $jsonDetail = $this->mintaJson(
                    $sumber->resolusiUrl($detailPath),
                    $sumber->metode ?: 'GET',
                    $headers,
                    $query
                );

                $items = $this->ekstrakItem($jsonDetail, $sumber->items_path);

                if ($items === []) {
                    break;
                }

                foreach ($items as $item) {
                    $item['__parent'] = [
                        'id' => $parent['id'] ?? null,
                        'label' => $parent['label'] ?? null,
                        'query' => $parent['query'] ?? null,
                        'category' => $parent['category'] ?? null,
                        // Ditampilkan pada panel "Langkah 1 — Keyword" (Fase 4).
                        'last_grabbed_at' => $parent['last_grabbed_at'] ?? null,
                    ];

                    $kumpulan[] = $item;

                    if (count($kumpulan) >= $batasKandidat) {
                        return $kumpulan;
                    }
                }

                if ($this->berhentiKarenaHalamanTerakhir($sumber, $jsonDetail)) {
                    break;
                }
            }
        }

        return $kumpulan;
    }

    /**
     * @param  array<string,string>  $headers
     * @param  array<string,mixed>  $query
     * @return array<mixed>
     */
    private function mintaJson(string $url, string $metode, array $headers, array $query): array
    {
        $respons = $this->http->ambil($url, $metode, $headers, $query);
        $json = json_decode($respons['body'], true);

        if (!is_array($json)) {
            throw new SumberBeritaException('Respons bukan JSON valid. Periksa endpoint dan header sumber.');
        }

        return $json;
    }

    /**
     * @param  array<mixed>  $json
     * @return array<int,array<string,mixed>>
     */
    private function ekstrakItem(array $json, ?string $itemsPath): array
    {
        $path = trim((string) $itemsPath);

        if ($path !== '') {
            $item = data_get($json, $path);
        } elseif (array_is_list($json)) {
            $item = $json;
        } else {
            $item = data_get($json, 'data.items') ?? data_get($json, 'items');

            if ($item === null) {
                $data = data_get($json, 'data');
                $item = is_array($data) && array_is_list($data) ? $data : null;
            }
        }

        if ($item === null) {
            throw new SumberBeritaException(
                'Daftar item tidak ditemukan pada path "' . ($path !== '' ? $path : '(otomatis)') . '". Periksa Items Path.'
            );
        }

        if (is_object($item)) {
            $item = (array) $item;
        }

        if (!is_array($item)) {
            throw new SumberBeritaException('Nilai pada Items Path bukan daftar/array.');
        }

        $hasil = [];
        foreach ($item as $baris) {
            if (is_object($baris)) {
                $baris = json_decode(json_encode($baris) ?: '{}', true) ?: [];
            }

            if (is_array($baris)) {
                $hasil[] = $baris;
            }
        }

        return $hasil;
    }

    /**
     * @param  array<string,mixed>  $pagination
     */
    private function nilaiPerHalaman(array $pagination): ?string
    {
        $nilai = $pagination['nilai_per_page'] ?? null;

        if ($nilai === null && isset($pagination['per_page']) && !is_bool($pagination['per_page'])) {
            $nilai = $pagination['per_page'];
        }

        if ($nilai === null || !is_scalar($nilai) || trim((string) $nilai) === '') {
            return null;
        }

        return (string) $nilai;
    }

    /**
     * @param  mixed  $konfigurasi
     * @return array<string,string>
     */
    private function queryDari(mixed $konfigurasi): array
    {
        if (!is_array($konfigurasi)) {
            return [];
        }

        $hasil = [];
        foreach ($konfigurasi as $nama => $nilai) {
            if (is_string($nama) && is_scalar($nilai)) {
                $hasil[$nama] = (string) $nilai;
            }
        }

        return $hasil;
    }

    /**
     * @param  array<string,string>  $query
     * @return array<string,string>
     */
    private function gantiPlaceholderQuery(array $query, BeritaSumber $sumber): array
    {
        $pagination = is_array($sumber->pagination) ? $sumber->pagination : [];
        $perPage = trim((string) ($pagination['nilai_per_page'] ?? ''));
        $perPage = $perPage !== '' ? $perPage : '20';

        $bulan = $sumber->bulanEfektif();

        foreach ($query as $nama => $nilai) {
            $query[$nama] = str_replace(['{bulan}', '{per_page}'], [$bulan, $perPage], $nilai);
        }

        return $query;
    }

    private function berhentiKarenaHalamanTerakhir(BeritaSumber $sumber, array $json): bool
    {
        if (!$sumber->bulan_sumber_halaman) {
            return false;
        }

        $pagination = data_get($json, 'data.pagination') ?? data_get($json, 'pagination');

        if (!is_array($pagination)) {
            return false;
        }

        $sekarang = (int) ($pagination['current_page'] ?? 0);
        $terakhir = (int) ($pagination['last_page'] ?? 0);

        return $sekarang > 0 && $terakhir > 0 && $sekarang >= $terakhir;
    }

    /**
     * @return array{0:array<string,string>,1:array<string,mixed>}
     */
    private function headersDanQuery(BeritaSumber $sumber, string $apiKey): array
    {
        $headers = [];
        foreach ((array) ($sumber->headers ?? []) as $nama => $nilai) {
            if (is_string($nama) && is_scalar($nilai)) {
                $headers[$nama] = (string) $nilai;
            }
        }

        $query = [];
        $authTipe = (string) $sumber->auth_tipe;
        $authNama = trim((string) $sumber->auth_nama);

        if ($authTipe !== BeritaSumber::AUTH_NONE && $apiKey === '') {
            throw new SumberBeritaException('API key sumber belum disimpan. Isi API key pada form sumber.');
        }

        if ($authTipe !== BeritaSumber::AUTH_NONE
            && in_array($authTipe, [BeritaSumber::AUTH_HEADER, BeritaSumber::AUTH_QUERY], true)
            && $authNama === ''
        ) {
            throw new SumberBeritaException('Nama parameter/header autentikasi belum diisi.');
        }

        switch ($authTipe) {
            case BeritaSumber::AUTH_HEADER:
                $headers[$authNama] = $apiKey;
                break;
            case BeritaSumber::AUTH_BEARER:
                $headers['Authorization'] = 'Bearer ' . $apiKey;
                break;
            case BeritaSumber::AUTH_QUERY:
                $query[$authNama] = $apiKey;
                break;
        }

        return [$headers, $query];
    }
}