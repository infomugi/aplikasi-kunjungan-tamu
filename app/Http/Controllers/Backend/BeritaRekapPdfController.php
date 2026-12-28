<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\BeritaRekapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduh rekap berita sebagai PDF nyata (GET terpisah dari komponen Livewire
 * agar berkas biner tidak dibungkus payload Livewire).
 */
class BeritaRekapPdfController extends Controller
{
    public function __invoke(Request $request, BeritaRekapService $service): StreamedResponse|RedirectResponse
    {
        $pengguna = $request->user();

        abort_unless(
            $pengguna !== null && (
                $pengguna->isSuperAdmin()
                || $pengguna->isEditorBerita()
                || $pengguna->punyaHakAkses('editor-berita')
            ),
            403
        );

        $data = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:published,draft,archived,Semua'],
            'kategori' => ['nullable', 'string', 'max:36'],
            'urutkan' => ['nullable', 'in:terbaru,terlama,terpopuler,judul_asc'],
        ], [
            'dari.date_format' => 'Tanggal awal tidak valid.',
            'sampai.date_format' => 'Tanggal akhir tidak valid.',
            'q.max' => 'Kata kunci maksimal 120 karakter.',
            'status.in' => 'Status publikasi tidak valid.',
            'kategori.max' => 'Kategori tidak valid.',
            'urutkan.in' => 'Urutan artikel tidak valid.',
        ]);

        $kategori = trim((string) ($data['kategori'] ?? ''));

        if ($kategori !== '' && $kategori !== 'Semua') {
            $kategoriSah = \Illuminate\Support\Str::isUuid($kategori)
                && \App\Models\Content\KategoriBerita::whereKey($kategori)->exists();

            if (! $kategoriSah) {
                return redirect()
                    ->route('admin.berita.rekap', $this->parameterRedirect($data))
                    ->with('galat', 'Kategori yang dipilih tidak valid.');
            }
        }

        if (! empty($data['dari']) && ! empty($data['sampai']) && $data['sampai'] < $data['dari']) {
            return redirect()
                ->route('admin.berita.rekap', $this->parameterRedirect($data))
                ->with('galat', 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.');
        }

        $filter = [
            'dari' => $data['dari'] ?? null,
            'sampai' => $data['sampai'] ?? null,
            'q' => trim((string) ($data['q'] ?? '')),
            'status' => $data['status'] ?? 'published',
            'kategori' => $kategori,
            'urutkan' => $data['urutkan'] ?? 'terbaru',
        ];

        $hitung = $service->hitung($filter);

        if ($hitung['total'] === 0) {
            return redirect()
                ->route('admin.berita.rekap', $this->parameterRedirect($filter))
                ->with('galat', 'Tidak ada artikel berita pada rentang filter tersebut. Sesuaikan tanggal, status, atau kata kunci.');
        }

        if ($hitung['total'] > BeritaRekapService::BATAS_ARTIKEL) {
            return redirect()
                ->route('admin.berita.rekap', $this->parameterRedirect($filter))
                ->with(
                    'galat',
                    'Filter terlalu luas: ' . number_format($hitung['total'], 0, ',', '.') . ' artikel. '
                    . 'Maksimal ' . BeritaRekapService::BATAS_ARTIKEL . ' artikel per PDF. '
                    . 'Persempit rentang tanggal atau gunakan kata kunci.'
                );
        }

        // Jaring pengaman produksi (memory_limit 128 MB).
        @ini_set('memory_limit', '256M');
        @set_time_limit(120);

        try {
            $biner = $service->buatPdf($filter);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('admin.berita.rekap', $this->parameterRedirect($filter))
                ->with('galat', 'PDF gagal dibuat. Silakan coba lagi atau persempit filter. Bila masalah berlanjut, hubungi administrator.');
        }

        $namaBerkas = $service->namaBerkas($filter);

        return response()->streamDownload(function () use ($biner) {
            echo $biner;
        }, $namaBerkas, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, string>
     */
    protected function parameterRedirect(array $filter): array
    {
        return array_filter([
            'dari' => (string) ($filter['dari'] ?? ''),
            'sampai' => (string) ($filter['sampai'] ?? ''),
            'q' => (string) ($filter['q'] ?? ''),
            'status' => (string) ($filter['status'] ?? 'published'),
            'kategori' => (string) ($filter['kategori'] ?? ''),
            'urutkan' => (string) ($filter['urutkan'] ?? ''),
        ], fn (string $nilai) => $nilai !== '');
    }
}