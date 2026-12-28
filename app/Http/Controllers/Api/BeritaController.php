<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\BeritaIndexRequest;
use App\Http\Resources\BeritaDetailResource;
use App\Http\Resources\BeritaRingkasResource;
use App\Models\Content\Berita;
use Illuminate\Http\JsonResponse;

class BeritaController extends Controller
{
    /**
     * Daftar berita terbit dengan filter dan pagination.
     */
    public function index(BeritaIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $perPage = (int) ($data['per_page'] ?? 0) ?: 10;
        $page = (int) ($data['page'] ?? 0) ?: 1;
        $cari = (string) ($data['cari'] ?? '');
        $wilayah = (string) ($data['wilayah'] ?? '');
        $tag = (string) ($data['tag'] ?? '');
        $kategori = (string) ($data['kategori'] ?? '');

        $query = Berita::query()
            ->terbit()
            ->with(['kategori', 'penulis']);

        if ($kategori !== '') {
            $query->whereHas('kategori', fn ($q) => $q->where('slug', $kategori));
        }

        if ($wilayah !== '' && $wilayah !== 'Semua Wilayah') {
            $query->where('wilayah', $wilayah);
        }

        if ($tag !== '') {
            $query->whereJsonContains('tag', $tag);
        }

        if ($cari !== '') {
            $like = '%' . $cari . '%';

            $query->where(function ($q) use ($like) {
                $q->where('judul', 'like', $like)
                    ->orWhere('ringkasan', 'like', $like)
                    ->orWhere('wilayah', 'like', $like)
                    // Ekspresi portabel (D-23): klausa `tag` hanya valid di MySQL
                    // bila lewat CAST teks; Postgres memetakan CHAR ke character(1).
                    ->orWhereRaw(Berita::ekspresiTag(), [$like])
                    ->orWhereHas('kategori', fn ($k) => $k->where('nama_kategori', 'like', $like));
            });
        }

        if (($data['urut'] ?? 'terbaru') === 'populer') {
            $query->orderByDesc('jumlah_dilihat')
                ->orderByDesc('tanggal_publikasi')
                ->orderByDesc('dibuat_pada');
        } else {
            $query->orderByDesc('tanggal_publikasi')
                ->orderByDesc('dibuat_pada');
        }

        $berita = $query
            ->paginate($perPage, ['*'], 'page', $page)
            ->withQueryString()
            ->through(fn (Berita $item) => (new BeritaRingkasResource($item))->resolve());

        return response()->json([
            'sukses' => true,
            'pesan' => 'Daftar berita',
            'data' => $berita,
        ]);
    }

    /**
     * Detail satu berita terbit berdasarkan slug.
     */
    public function show(string $slug): JsonResponse
    {
        $berita = Berita::query()
            ->terbit()
            ->with(['kategori', 'penulis'])
            ->where('slug', $slug)
            ->first();

        if (! $berita) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Berita tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'sukses' => true,
            'pesan' => 'Detail berita',
            'data' => (new BeritaDetailResource($berita))->resolve(),
        ]);
    }
}