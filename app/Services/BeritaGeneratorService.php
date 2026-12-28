<?php

namespace App\Services;

use App\Models\Content\Berita;
use App\Models\Content\KategoriBerita;
use App\Models\Content\LaporanWarga;
use App\Models\Content\WhatsappChat;
use App\Models\Core\Pengguna;
use App\Models\Core\PengaturanSitus;
use App\Services\Berita\PenyaringJejakMedia;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BeritaGeneratorService
{
    /**
     * Pilihan gaya bahasa untuk Tulis Ulang AI.
     *
     * Instruksi gaya hanya mengatur diksi, alur, dan struktur; seluruh fakta
     * naskah asli wajib dipertahankan.
     *
     * @var array<string, array{label: string, deskripsi: string, instruksi: string}>
     */
    public const GAYA_BAHASA = [
        'jurnalistik' => [
            'label' => 'Jurnalistik Formal',
            'deskripsi' => 'Lede kuat, piramida terbalik, bahasa baku redaksi.',
            'instruksi' => 'Gunakan gaya jurnalistik formal: lede yang kuat pada paragraf pertama, struktur piramida terbalik, kalimat efektif, bahasa baku, dan tanpa kata berlebihan.',
        ],
        'populer' => [
            'label' => 'Populer & Ramah',
            'deskripsi' => 'Kalimat pendek, bahasa sehari-hari, mudah dipahami.',
            'instruksi' => 'Gunakan gaya populer yang ramah pembaca awam: kalimat pendek, kata sehari-hari yang tetap sopan, jelaskan istilah rumit secara singkat, dan nada hangat.',
        ],
        'naratif' => [
            'label' => 'Naratif Bercerita',
            'deskripsi' => 'Alur mengalir dan deskriptif seperti bercerita.',
            'instruksi' => 'Gunakan gaya naratif bercerita: bangun alur yang mengalir, deskripsikan suasana dan peristiwa berdasarkan fakta yang ada, dan tempatkan pembaca di dalam cerita tanpa menambah detail fiktif.',
        ],
        'persuasif' => [
            'label' => 'Persuasif',
            'deskripsi' => 'Menonjolkan urgensi dan dampak bagi pembaca.',
            'instruksi' => 'Gunakan gaya persuasif yang meyakinkan: tonjolkan urgensi serta dampak peristiwa bagi warga, ajak pembaca peduli, tetapi jangan menambah opini palsu atau fakta karangan.',
        ],
        'padat' => [
            'label' => 'Ringkas & Padat',
            'deskripsi' => 'Straight news 3-4 paragraf langsung ke inti.',
            'instruksi' => 'Gunakan gaya straight news yang ringkas dan padat: 3-4 paragraf, langsung ke inti peristiwa, tanpa kalimat bertele-tele.',
        ],
        'mendalam' => [
            'label' => 'Mendalam & Analitis',
            'deskripsi' => 'Konteks dan sebab-akibat dari fakta yang ada.',
            'instruksi' => 'Gunakan gaya mendalam dan analitis: tambahkan konteks serta penjelasan sebab-akibat yang bersumber hanya dari fakta pada naskah, susun paragraf dengan alur logis.',
        ],
    ];

    public const GAYA_BAHASA_BAWAAN = 'jurnalistik';

    /** Kunci pengaturan: prompt sistem kustom untuk tulis ulang berita. */
    public const KUNCI_PROMPT_REWRITE = 'integrasi_berita_rewrite_prompt';

    /**
     * Prompt bawaan tulis ulang. Pemilik situs boleh menggantinya lewat halaman
     * Integrasi; bagian ini saja yang bisa diubah oleh editor prompt.
     */
    public const PROMPT_REWRITE_BAWAAN = <<<'TEKS'
    Anda senior editor portal berita Indonesia. Tulis ulang dan poles naskah berita yang diberikan agar lebih jelas, menarik, dan layak terbit secara jurnalistik.

    Aturan penulisan:
    - Pertahankan SELURUH fakta, nama, angka, tanggal, lokasi, dan kutipan. Jangan menambah informasi atau mengarang fakta baru.
    - Pertahankan makna asli dan gunakan bahasa Indonesia.
    - Perbaiki struktur paragraf, alur, diksi, ejaan, dan tanda baca tanpa mengubah substansi.
    - Judul harus tegas, informatif, dan relevan: 55-90 karakter (keras, jangan di bawah 50 atau di atas 120), memuat pelaku + peristiwa + satu detail pembeda (angka, lokasi, atau waktu). Jangan menyalin judul asli apa adanya dan jangan hanya menukar urutan katanya.
    TEKS;

    /**
     * Aturan yang selalu ditempel pada prompt (bawaan maupun kustom) karena
     * seluruh jalur tulis ulang bergantung padanya.
     */
    public const ATURAN_REWRITE_WAJIB = <<<'TEKS'
    - Jangan menyebut nama media/portal, nama penerbit, akun media sosial, watermark, maupun domain/URL sumber di dalam judul maupun isi. Buang kalimat atribusi seperti "Sumber: ...", "Dilansir dari ...", atau "Artikel ini pertama kali terbit di ..." tanpa menambah atau mengubah fakta lain.
    - Balas HANYA dengan JSON valid berskema: {"judul": string, "isi_konten": string}.
    - "isi_konten" berupa fragmen HTML aman yang hanya boleh memakai <p>, <h2>, <h3>, <ul>, <ol>, <li>, <blockquote>, <strong>, <em>, <s>, <strike>, <u>, <br>. Jangan memakai <html>, <body>, <script>, <style>, atau atribut style.
    - Teks berbentuk [[KORMIAI_XXXXXXXX_N]] adalah token penanda elemen asli (gambar, tautan, tabel, atau garis pembatas). JANGAN mengubah, menghapus, menggandakan, atau menerjemahkan token.
    - Setiap token wajib muncul tepat satu kali dan tetap pada urutan relatif yang sama seperti naskah asli.
    - Token gambar, tabel, atau garis pembatas wajib berdiri sendiri di paragraf/barisnya sendiri, tidak boleh berada di dalam kalimat atau digabung dengan teks lain. Token tautan boleh tetap berada di dalam kalimat sesuai posisi aslinya.
    - Jangan membuat gambar, tautan, tabel, atau garis pembatas baru. Tulis ulang hanya teks di sekitar token.
    TEKS;

    public function __construct(
        protected OpenRouterService $openRouter,
        protected StorageService $storage,
        protected PenyaringJejakMedia $jejakMedia,
    ) {}

    /**
     * Susun pratinjau berita dari laporan tanpa menyimpan ke basis data.
     *
     * @return array{success: bool, message: string, pratinjau: array<string, mixed>|null}
     */
    public function pratinjau(LaporanWarga $laporan): array
    {
        $data = [
            'judul_laporan' => $laporan->judul,
            'kategori_laporan' => $laporan->kategori,
            'wilayah' => $laporan->wilayah,
            'lokasi' => $laporan->lokasi,
            'tanggal_kejadian' => $laporan->tanggal_kejadian?->translatedFormat('d F Y'),
            'kronologi' => $laporan->kronologi,
            'ringkasan' => $laporan->waChat?->resume,
        ];

        return $this->susunPratinjau($data, [
            'foto_path' => (string) ($laporan->foto_path ?? ''),
            'wilayah' => (string) ($laporan->wilayah ?? ''),
            'sumber_label' => 'Dokumentasi laporan warga '.$laporan->nomor_laporan,
            'kategori_saran' => (string) ($laporan->kategori ?? ''),
        ]);
    }

    /**
     * Susun pratinjau berita dari percakapan bot berita (5W+1H).
     *
     * @return array{success: bool, message: string, pratinjau: array<string, mixed>|null}
     */
    public function pratinjauDariChat(WhatsappChat $chat, ?string $model = null): array
    {
        $data = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];

        $bahan = [
            'judul_usulan' => $data['judul'] ?? null,
            'apa' => $data['apa'] ?? null,
            'siapa' => $data['siapa'] ?? null,
            'kapan' => $data['kapan'] ?? null,
            'di_mana' => $data['di_mana'] ?? ($data['lokasi'] ?? null),
            'mengapa' => $data['mengapa'] ?? null,
            'bagaimana' => $data['bagaimana'] ?? null,
            'kronologi' => $data['kronologi'] ?? null,
            'tanggal_kejadian' => $data['tanggal_kejadian'] ?? null,
            'wilayah' => $this->wilayahDariData($data),
            'ringkasan' => $chat->resume,
        ];

        return $this->susunPratinjau($bahan, [
            'foto_path' => $this->fotoPertama($chat),
            'wilayah' => $this->wilayahDariData($data),
            'sumber_label' => 'Dokumentasi kanal berita WhatsApp',
            'kategori_saran' => '',
        ], $model);
    }

    /**
     * Kirim bahan berita ke OpenRouter dan normalisasi hasilnya.
     *
     * @param  array<string, mixed>  $bahan
     * @param  array{foto_path: string, wilayah: string, sumber_label: string, kategori_saran: string}  $konteks
     * @return array{success: bool, message: string, pratinjau: array<string, mixed>|null}
     */
    protected function susunPratinjau(array $bahan, array $konteks, ?string $model = null): array
    {
        $bahan = array_filter(
            $bahan,
            fn ($nilai) => is_scalar($nilai) && trim((string) $nilai) !== ''
        );

        $json = json_encode($bahan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $messages = [
            ['role' => 'system', 'content' => $this->systemPrompt()],
            ['role' => 'user', 'content' => "Bahan berita dari warga:\n".($json !== false ? $json : '{}')],
        ];

        $model = ($model !== null && trim($model) !== '')
            ? trim($model)
            : $this->openRouter->getModelResume();

        try {
            $hasil = $this->openRouter->chatJson($messages, [
                'model' => $model,
                'temperature' => 0.6,
                'max_tokens' => $this->openRouter->getMaxTokensResume(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Generator berita: gagal menghubungi OpenRouter: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Tidak dapat menghubungi layanan AI. Periksa koneksi dan API key OpenRouter.',
                'pratinjau' => null,
            ];
        }

        if (! ($hasil['success'] ?? false)) {
            return [
                'success' => false,
                'message' => (string) ($hasil['message'] ?? 'AI gagal menyusun pratinjau berita.'),
                'pratinjau' => null,
            ];
        }

        $artikel = $hasil['data'] ?? [];
        $artikel = is_array($artikel['artikel'] ?? null) ? $artikel['artikel'] : $artikel;

        $judul = trim(strip_tags((string) ($artikel['judul'] ?? '')));
        $ringkasan = trim(strip_tags((string) ($artikel['ringkasan'] ?? '')));
        $isi = $this->rapikanKonten((string) ($artikel['isi_konten'] ?? ''));

        if (mb_strlen($judul) < 5 || $ringkasan === '' || mb_strlen(strip_tags($isi)) < 80) {
            return [
                'success' => false,
                'message' => 'AI tidak mengembalikan naskah berita yang lengkap. Coba susun ulang.',
                'pratinjau' => null,
            ];
        }

        $kategori = $this->kategoriCocokDari([
            (string) ($artikel['kategori'] ?? ''),
            (string) ($konteks['kategori_saran'] ?? ''),
        ]);
        $gambarPath = trim((string) ($konteks['foto_path'] ?? ''));

        return [
            'success' => true,
            'message' => 'Pratinjau berita siap. Periksa foto dan naskah sebelum dikirim.',
            'pratinjau' => [
                'judul' => mb_substr($judul, 0, 255),
                'ringkasan' => mb_substr($ringkasan, 0, 500),
                'isi_konten' => $isi,
                'kutipan' => ($kutipan = trim(strip_tags((string) ($artikel['kutipan'] ?? '')))) !== ''
                    ? mb_substr($kutipan, 0, 500)
                    : null,
                'tag' => collect($artikel['tag'] ?? [])
                    ->filter(fn ($item) => is_string($item) && trim($item) !== '')
                    ->map(fn (string $item) => mb_substr(trim($item), 0, 40))
                    ->take(6)
                    ->values()
                    ->all(),
                'kategori_id' => $kategori?->id,
                'kategori_nama' => $kategori?->nama_kategori ?? 'Berita Warga',
                'gambar_path' => mb_substr($gambarPath, 0, 255),
                'gambar_url' => $this->gambarUrl($gambarPath),
                'keterangan_gambar' => $gambarPath !== ''
                    ? mb_substr((string) ($konteks['sumber_label'] ?? 'Dokumentasi berita warga'), 0, 255)
                    : null,
                'wilayah' => mb_substr((string) ($konteks['wilayah'] ?? ''), 0, 50),
            ],
        ];
    }

    /**
     * Tulis ulang (poles) naskah berita yang sudah ada tanpa menyimpan ke basis data.
     *
     * Gambar, tautan, dan tabel asli dilindungi sebagai token sebelum dikirim ke
     * AI, lalu dipulihkan apa adanya setelah validasi ketat sehingga tidak ada
     * konten yang hilang. Batas 8.000 karakter dihitung pada payload yang dapat
     * ditulis ulang (tanpa elemen terlindungi), bukan pada HTML mentah.
     *
     * @return array{success: bool, message: string, hasil: array<string, string>|null, model: string, fallback: bool, jumlah_terlindungi: int, jejak_media: int}
     */
    public function tulisUlang(
        string $judul,
        string $ringkasan,
        string $isiKonten,
        ?string $model = null,
        ?string $gayaBahasa = null,
        ?string $gayaJudul = null,
        ?string $gayaIsi = null,
        ?bool $bolehCadangan = null,
        array $jejakKonteks = []
    ): array {
        $modelAktif = ($model !== null && trim($model) !== '')
            ? trim($model)
            : $this->openRouter->getModelBerita();

        $gaya = $this->normalisasiGayaBahasa($gayaBahasa);
        // Pemanggil lama hanya mengirim satu gaya: pakai gaya itu untuk
        // judul maupun isi agar perilakunya tidak berubah.
        $gayaJudul = $this->normalisasiGayaBahasa($gayaJudul ?? $gayaBahasa ?? $gaya);
        $gayaIsi = $this->normalisasiGayaBahasa($gayaIsi ?? $gayaBahasa ?? $gaya);

        $teksNaskah = trim(strip_tags($isiKonten));

        if (mb_strlen($teksNaskah) < 100) {
            return $this->gagalTulisUlang('Naskah terlalu pendek (minimal 100 karakter) untuk ditulis ulang.', $modelAktif);
        }

        try {
            $lindungi = $this->lindungiKontenKaya($isiKonten);
        } catch (\Throwable $e) {
            Log::warning('Tulis ulang berita: gagal memproses konten: '.$e->getMessage());

            return $this->gagalTulisUlang('Naskah tidak dapat diproses dengan aman saat ini. Coba lagi atau sunting manual.', $modelAktif);
        }

        if (! ($lindungi['success'] ?? false)) {
            return $this->gagalTulisUlang((string) ($lindungi['message'] ?? 'Naskah tidak dapat diproses.'), $modelAktif);
        }

        $payload = (string) ($lindungi['payload'] ?? '');
        $metadata = is_array($lindungi['token'] ?? null) ? $lindungi['token'] : [];
        $prefix = (string) ($lindungi['prefix'] ?? '');
        $legenda = (string) ($lindungi['legenda'] ?? '');
        $jumlahTerlindungi = count($metadata);

        $bahan = [
            'judul' => mb_substr(trim(strip_tags($judul)), 0, 255),
            'ringkasan' => mb_substr(trim(strip_tags($ringkasan)), 0, 500),
            // Payload sudah bebas elemen terlindungi; token menggantikannya.
            'isi_konten' => $payload,
        ];

        $json = json_encode($bahan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $pesanPengguna = "Naskah berita yang perlu ditulis ulang:\n".($json !== false ? $json : '{}');

        if ($legenda !== '') {
            $pesanPengguna .= "\n\nLegenda token (wajib dipertahankan):\n".$legenda;
        }

        $messages = [
            ['role' => 'system', 'content' => $this->systemPromptTulisUlang($gaya, $gayaJudul, $gayaIsi)],
            ['role' => 'user', 'content' => $pesanPengguna],
        ];

        try {
            $hasil = $this->openRouter->chatJson($messages, [
                'model' => $modelAktif,
                'temperature' => 0.5,
                // Anggaran khusus rewrite agar naskah hingga 8.000 karakter
                // dapat dikembalikan utuh (bukan batas token resume).
                'max_tokens' => 4000,
                // FR-21 M4: halaman Integrasi dapat mematikan model cadangan
                // (opt-in). Pemanggil lain tidak mengirim argumen ini sehingga
                // perilakunya tetap seperti sebelumnya (cadangan aktif).
                'cadangan' => $bolehCadangan ?? true,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Tulis ulang berita: gagal menghubungi OpenRouter: '.$e->getMessage());

            return $this->gagalTulisUlang('Tidak dapat menghubungi layanan AI. Periksa koneksi dan API key OpenRouter.', $modelAktif, false, $jumlahTerlindungi);
        }

        // Laporkan model yang benar-benar dipakai (termasuk model cadangan).
        $modelDipakai = trim((string) ($hasil['model'] ?? $modelAktif)) ?: $modelAktif;
        $fallback = (bool) ($hasil['fallback'] ?? false);
        // Satu item = satu permintaan HTTP; kegagalan model utama memicu model
        // cadangan sehingga totalnya dua permintaan (beban tagihan, bukan bug).
        $jumlahPermintaan = max(1, (int) ($hasil['jumlah_permintaan'] ?? ($fallback ? 2 : 1)));

        // Balasan terpotong tidak boleh disimpan sebagian: satu-satunya jalur
        // aman adalah menggagalkan item ini agar artikel lama tetap utuh.
        if ((string) ($hasil['finish_reason'] ?? '') === 'length') {
            return $this->gagalTulisUlang(
                'Naskah dari AI terpotong karena batas token habis. Tidak ada perubahan yang diterapkan; coba lagi atau gunakan model lain.',
                $modelDipakai,
                $fallback,
                $jumlahTerlindungi,
                $jumlahPermintaan
            );
        }

        if (! ($hasil['success'] ?? false)) {
            return $this->gagalTulisUlang(
                (string) ($hasil['message'] ?? 'AI gagal menulis ulang naskah berita.')
                    .($jumlahPermintaan > 1 ? ' ('.$jumlahPermintaan.' permintaan HTTP: model utama + cadangan)' : ''),
                $modelDipakai,
                $fallback,
                $jumlahTerlindungi,
                $jumlahPermintaan
            );
        }

        $artikel = $hasil['data'] ?? [];
        // Sebagian model membungkus hasil dalam objek "artikel".
        $artikel = is_array($artikel['artikel'] ?? null) ? $artikel['artikel'] : $artikel;

        $judulBaru = trim(strip_tags((string) ($artikel['judul'] ?? '')));
        $isiBaru = $this->rapikanKonten((string) ($artikel['isi_konten'] ?? ''));

        if ($jumlahTerlindungi > 0) {
            try {
                $pulih = $this->pulihkanKontenTerlindungi($isiBaru, $metadata, $prefix);
            } catch (\Throwable $e) {
                Log::warning('Tulis ulang berita: gagal memulihkan elemen terlindungi: '.$e->getMessage());

                return $this->gagalTulisUlang('AI tidak mempertahankan seluruh gambar, tautan, atau tabel. Tidak ada perubahan yang diterapkan. Coba lagi atau gunakan model lain.', $modelDipakai, $fallback, $jumlahTerlindungi);
            }

            if (! ($pulih['success'] ?? false)) {
                return $this->gagalTulisUlang(
                    (string) ($pulih['message'] ?? 'AI tidak mempertahankan seluruh gambar, tautan, atau tabel. Tidak ada perubahan yang diterapkan.'),
                    $modelDipakai,
                    $fallback,
                    $jumlahTerlindungi,
                    $jumlahPermintaan
                );
            }

            $isiBaru = (string) ($pulih['html'] ?? '');
        }

        if (mb_strlen($judulBaru) < 5 || mb_strlen(strip_tags($isiBaru)) < 80) {
            return $this->gagalTulisUlang('AI tidak mengembalikan naskah yang lengkap. Coba lagi.', $modelDipakai, $fallback, $jumlahTerlindungi);
        }

        // Lapis kedua pengaman merek: prompt sudah melarangnya, tapi domain atau
        // nama media yang tetap ditulis model dibuang dari teks yang terlihat.
        $jejak = $this->jejakMedia->saring(
            $judulBaru,
            $isiBaru,
            $this->jejakMedia->daftar($jejakKonteks, $judul.' '.$isiKonten)
        );

        if ($jejak['jumlah'] > 0) {
            $judulBaru = trim($jejak['judul']) !== '' ? $jejak['judul'] : $judulBaru;
            $isiBaru = trim($jejak['isi']) !== '' ? $jejak['isi'] : $isiBaru;
        }

        // Kemiripan judul lama vs baru: menandai hasil yang pada dasarnya
        // hanya menyalin judul asli, sehingga editor tahu nilainya perlu dicek.
        $miripJudul = $this->miripTingkat($bahan['judul'], $judulBaru);
        $panjangJudul = mb_strlen($judulBaru);

        $pesan = 'Naskah berhasil ditulis ulang dengan model '.$modelDipakai
            .($fallback ? ' (model cadangan)' : '').'.';

        if ($jumlahTerlindungi > 0) {
            $pesan .= ' '.$jumlahTerlindungi.' elemen gambar/tautan/tabel dipertahankan.';
        }

        if ($miripJudul >= 85) {
            $pesan .= ' Judul mirip '.$miripJudul.'% dengan judul asli ('.$panjangJudul.' karakter) — cek apakah perlu dibuat lebih berbeda.';
        } elseif ($panjangJudul < 55 || $panjangJudul > 120) {
            $pesan .= ' Panjang judul '.$panjangJudul.' karakter, di luar sasaran 55–90.';
        }

        if ($jumlahPermintaan > 1) {
            $pesan .= ' '.$jumlahPermintaan.' permintaan HTTP dipakai (model utama gagal lalu model cadangan).';
        }

        if ($jejak['jumlah'] > 0) {
            $pesan .= ' '.$jejak['jumlah'].' penyebutan nama media/domain dibuang ('
                .implode(', ', array_slice($jejak['istilah'], 0, 5))
                .(count($jejak['istilah']) > 5 ? ', +'.(count($jejak['istilah']) - 5).' lagi' : '').').';
        }

        return [
            'success' => true,
            'message' => $pesan,
            'hasil' => [
                'judul' => mb_substr($judulBaru, 0, 255),
                'isi_konten' => $isiBaru,
            ],
            'model' => $modelDipakai,
            'fallback' => $fallback,
            'jumlah_terlindungi' => $jumlahTerlindungi,
            'jejak_media' => (int) $jejak['jumlah'],
            'jejak_media_istilah' => $jejak['istilah'],
            'mirip_judul' => $miripJudul,
            'judul_panjang' => $panjangJudul,
            'jumlah_permintaan' => $jumlahPermintaan,
        ];
    }

    /**
     * Ekstrak tag entitas (person, kota, instansi, organisasi, kegiatan)
     * dari judul, ringkasan, dan isi berita memakai AI.
     *
     * @return array{success: bool, message: string, hasil: array<string, array<int, string>>|null, model: string}
     */
    public function tagOtomatis(string $judul, string $ringkasan, string $isiKonten, ?string $model = null): array
    {
        $modelAktif = ($model !== null && trim($model) !== '')
            ? trim($model)
            : $this->openRouter->getModelBerita();

        $teksIsi = trim(strip_tags($isiKonten));

        if (mb_strlen(trim($judul)) < 5 && mb_strlen($teksIsi) < 80) {
            return [
                'success' => false,
                'message' => 'Judul dan isi berita terlalu pendek untuk dianalisis.',
                'hasil' => null,
                'model' => $modelAktif,
            ];
        }

        $bahan = [
            'judul' => mb_substr(trim(strip_tags($judul)), 0, 255),
            'ringkasan' => mb_substr(trim(strip_tags($ringkasan)), 0, 500),
            'isi' => mb_substr($teksIsi, 0, 6000),
        ];

        $messages = [
            [
                'role' => 'system',
                'content' => 'Anda editor data berita daerah. Tugas Anda mengekstrak entitas penting dari berita ke dalam lima kelompok tag: '
                    .'person (nama orang/tokoh/personal), kota (nama wilayah, lokasi, area, atau tempat: kota/kabupaten/kecamatan/desa), instansi (lembaga pemerintah, dinas, badan, kepolisian, TNI, kementerian), '
                    .'organisasi (organisasi, kelompok, ormas, partai, perkumpulan, klub, perusahaan, komunitas), dan kegiatan (acara, program, agenda, lomba, rapat, sosialisasi). '
                    .'Aturan: hanya ambil entitas yang benar-benar disebut pada teks; tulis singkat dan baku (tanpa kata sambung); jangan membuat kepanjangan yang tidak ada di teks; '
                    .'hilangkan duplikat; maksimum 8 item per kelompok; gunakan array kosong bila tidak ada. '
                    .'Balas HANYA JSON: {"person":[],"kota":[],"instansi":[],"organisasi":[],"kegiatan":[]}.',
            ],
            [
                'role' => 'user',
                'content' => 'Teks berita: '.json_encode($bahan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ],
        ];

        try {
            $hasil = $this->openRouter->chatJson($messages, [
                'model' => $modelAktif,
                'temperature' => 0.2,
                'max_tokens' => 1200,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Tag otomatis berita: gagal menghubungi OpenRouter: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Tidak dapat menghubungi layanan AI. Periksa koneksi dan API key OpenRouter.',
                'hasil' => null,
                'model' => $modelAktif,
            ];
        }

        $modelDipakai = trim((string) ($hasil['model'] ?? $modelAktif)) ?: $modelAktif;

        if (! ($hasil['success'] ?? false)) {
            return [
                'success' => false,
                'message' => (string) ($hasil['message'] ?? 'AI gagal mengekstrak tag.'),
                'hasil' => null,
                'model' => $modelDipakai,
            ];
        }

        $data = $hasil['data'] ?? [];
        // Sebagian model membungkus hasil dalam objek "tag" atau "entitas".
        $data = is_array($data['tag'] ?? null) ? $data['tag'] : (is_array($data['entitas'] ?? null) ? $data['entitas'] : $data);

        $grup = [];

        foreach (array_keys(Berita::JENIS_TAG) as $jenis) {
            $nilai = $data[$jenis] ?? [];

            if (! is_array($nilai)) {
                $grup[$jenis] = [];

                continue;
            }

            $bersih = [];

            foreach ($nilai as $item) {
                if (is_array($item)) {
                    $item = reset($item);
                }

                $item = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $item)) ?? '');

                if (mb_strlen($item) < 2) {
                    continue;
                }

                $item = mb_substr($item, 0, 80);
                $kunci = mb_strtolower($item);

                if (! isset($bersih[$kunci])) {
                    $bersih[$kunci] = $item;
                }

                if (count($bersih) >= 8) {
                    break;
                }
            }

            $grup[$jenis] = array_values($bersih);
        }

        if (array_sum(array_map('count', $grup)) === 0) {
            return [
                'success' => false,
                'message' => 'AI tidak menemukan entitas yang bisa dijadikan tag.',
                'hasil' => null,
                'model' => $modelDipakai,
            ];
        }

        return [
            'success' => true,
            'message' => 'Tag otomatis berhasil dibuat dengan model '.$modelDipakai.'.',
            'hasil' => $grup,
            'model' => $modelDipakai,
        ];
    }

    /**
     * Bentuk kegagalan standar tulis ulang.
     */
    protected function gagalTulisUlang(string $pesan, string $model, bool $fallback = false, int $jumlahTerlindungi = 0, int $jumlahPermintaan = 1): array
    {
        return [
            'success' => false,
            'message' => $pesan,
            'hasil' => null,
            'model' => $model,
            'fallback' => $fallback,
            'jumlah_terlindungi' => $jumlahTerlindungi,
            'jumlah_permintaan' => max(1, $jumlahPermintaan),
        ];
    }

    /**
     * Persentase kemiripan dua teks (0–100) untuk menandai hasil AI yang
     * nyaris sama dengan naskah aslinya. Perbandingan memakai token huruf
     * kecil sehingga perubahan kapitalisasi/ tanda baca tidak dianggap berbeda.
     */
    public function miripTingkat(string $lama, string $baru): int
    {
        $sih = static function (string $teks): string {
            $teks = mb_strtolower(trim(strip_tags($teks)));
            $teks = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $teks) ?? '';

            return trim(preg_replace('/\s+/u', ' ', $teks) ?? '');
        };

        $a = $sih($lama);
        $b = $sih($baru);

        if ($a === '' || $b === '') {
            return 0;
        }

        if ($a === $b) {
            return 100;
        }

        similar_text($a, $b, $persen);

        return (int) round((float) $persen);
    }

    /**
     * Pesan gagal saat teks yang dapat ditulis ulang melebihi batas.
     */
    protected function pesanPayloadTerlaluPanjang(int $jumlahKarakter): string
    {
        return 'Teks yang perlu ditulis ulang terlalu panjang ('.$jumlahKarakter.' karakter, maksimal 8.000 karakter). Gambar, tautan, dan tabel tidak dihitung. Ringkas teks atau pecah naskah terlebih dahulu.';
    }

    /**
     * Ganti elemen gambar/tautan/tabel dengan token agar aman dikirim ke AI.
     *
     * @return array{success: bool, message: string, payload: string, legenda: string, prefix: string, token: array<int, array{token: string, html: string, blok: bool, jenis: string, label: string}>}
     */
    protected function lindungiKontenKaya(string $isiKonten): array
    {
        $gagal = fn (string $pesan) => [
            'success' => false,
            'message' => $pesan,
            'payload' => '',
            'legenda' => '',
            'prefix' => '',
            'token' => [],
        ];

        // Elemen di luar cakupan (gambar, tautan, tabel) ditolak secara eksplisit
        // sebelum HTTP agar tidak ada konten yang hilang tanpa disadari.
        $tagTidakDidukung = ['iframe', 'video', 'audio', 'svg', 'canvas', 'object', 'embed', 'form', 'input', 'textarea', 'button', 'math'];

        if (preg_match('/<\s*('.implode('|', $tagTidakDidukung).')\b/i', $isiKonten, $cocok) === 1) {
            $tag = strtolower((string) $cocok[1]);

            return $gagal('Naskah memuat elemen <'.$tag.'> yang belum didukung oleh Tulis Ulang AI. Hapus elemen tersebut atau sunting manual.');
        }

        // Tanpa elemen yang perlu dilindungi, kirim teks asli seperti perilaku
        // sebelumnya agar serialisasi DOM tidak mengubah isi prompt.
        if (preg_match('/<\s*(figure|table|hr|a|img|picture|script|style)\b/i', $isiKonten) !== 1) {
            $payload = trim($isiKonten);

            if ($payload === '') {
                return $gagal('Naskah tidak memiliki teks yang dapat ditulis ulang.');
            }

            if (mb_strlen($payload) > 8000) {
                return $gagal($this->pesanPayloadTerlaluPanjang(mb_strlen($payload)));
            }

            return [
                'success' => true,
                'message' => '',
                'payload' => $payload,
                'legenda' => '',
                'prefix' => '',
                'token' => [],
            ];
        }

        $dokumen = new DOMDocument('1.0', 'UTF-8');
        $statusInternal = libxml_use_internal_errors(true);

        try {
            $dimuat = $dokumen->loadHTML(
                '<?xml encoding="UTF-8"><html><body><div id="kormiai-tulis-ulang-root">'.$isiKonten.'</div></body></html>',
                LIBXML_NONET
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($statusInternal);
        }

        $xpath = new DOMXPath($dokumen);
        $root = $xpath->query('//*[@id="kormiai-tulis-ulang-root"]')->item(0);

        if (! $dimuat || ! $root instanceof DOMElement) {
            return $gagal('Naskah tidak dapat dibaca sebagai HTML yang valid. Periksa susunan naskah atau sunting manual.');
        }

        // Script/style bukan konten artikel; buang agar tidak ikut dikirim ke AI.
        $sampah = [];
        foreach ($xpath->query('.//script | .//style', $root) as $node) {
            $sampah[] = $node;
        }
        foreach ($sampah as $node) {
            $node->parentNode?->removeChild($node);
        }

        $tagTerlindungi = ['figure', 'table', 'hr', 'a', 'img', 'picture'];
        $kandidat = [];

        foreach ($xpath->query('.//figure | .//table | .//hr | .//a | .//img | .//picture', $root) as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            // Hanya node terluar; img di dalam figure/a tidak ditokenkan ulang.
            if ($this->punyaLeluhurTerlindungi($node, $root, $tagTerlindungi)) {
                continue;
            }

            if (in_array(strtolower($node->nodeName), ['figure', 'table', 'hr'], true)) {
                for ($induk = $node->parentNode; $induk instanceof DOMElement && $induk !== $root; $induk = $induk->parentNode) {
                    if (strtolower($induk->nodeName) === 'p') {
                        return $gagal('Struktur naskah tidak dapat diproses otomatis karena gambar, tabel, atau garis pembatas berada di dalam paragraf. Rapikan susunan HTML atau sunting manual.');
                    }
                }
            }

            $kandidat[] = $node;
        }

        $prefix = '';

        do {
            $prefix = strtoupper(bin2hex(random_bytes(4)));
        } while (str_contains($isiKonten, $prefix));

        $token = [];
        $nomor = 0;

        foreach ($kandidat as $node) {
            $induk = $node->parentNode;

            if ($induk === null) {
                continue;
            }

            $nomor++;
            $namaTag = strtolower($node->nodeName);
            $blok = in_array($namaTag, ['figure', 'table', 'hr'], true);
            $kodeToken = '[[KORMIAI_'.$prefix.'_'.$nomor.']]';
            $html = trim((string) $dokumen->saveHTML($node));

            if ($html === '') {
                return $gagal('Sebagian elemen gambar, tautan, atau tabel tidak dapat dibaca. Periksa susunan naskah atau sunting manual.');
            }

            $token[] = [
                'token' => $kodeToken,
                'html' => $html,
                'blok' => $blok,
                'jenis' => $this->jenisElemenTerlindungi($namaTag),
                'label' => $this->labelElemenTerlindungi($node, $namaTag),
            ];

            $pengganti = $blok
                ? $this->paragrafToken($dokumen, $kodeToken)
                : $dokumen->createTextNode($kodeToken);

            $induk->insertBefore($pengganti, $node);
            $induk->removeChild($node);
        }

        $payload = '';

        foreach ($root->childNodes as $anak) {
            $payload .= (string) $dokumen->saveHTML($anak);
        }

        $payload = trim($payload);

        if ($payload === '') {
            return $gagal('Naskah tidak memiliki teks yang dapat ditulis ulang.');
        }

        $jumlahPayload = mb_strlen($payload);

        if ($jumlahPayload > 8000) {
            return $gagal($this->pesanPayloadTerlaluPanjang($jumlahPayload));
        }

        $legenda = [];

        foreach ($token as $item) {
            $legenda[] = '- '.$item['token'].': '.$item['label'];
        }

        return [
            'success' => true,
            'message' => '',
            'payload' => $payload,
            'legenda' => implode("\n", $legenda),
            'prefix' => $prefix,
            'token' => $token,
        ];
    }

    /**
     * @param  array<int, string>  $tagTerlindungi
     */
    protected function punyaLeluhurTerlindungi(DOMElement $node, DOMElement $root, array $tagTerlindungi): bool
    {
        for ($induk = $node->parentNode; $induk instanceof DOMElement && $induk !== $root; $induk = $induk->parentNode) {
            if (in_array(strtolower($induk->nodeName), $tagTerlindungi, true)) {
                return true;
            }
        }

        return false;
    }

    protected function paragrafToken(DOMDocument $dokumen, string $kodeToken): DOMElement
    {
        $paragraf = $dokumen->createElement('p');
        $paragraf->appendChild($dokumen->createTextNode($kodeToken));

        return $paragraf;
    }

    protected function jenisElemenTerlindungi(string $namaTag): string
    {
        return match ($namaTag) {
            'a' => 'tautan',
            'img', 'picture', 'figure' => 'gambar',
            'table' => 'tabel',
            'hr' => 'garis pembatas',
            default => 'elemen',
        };
    }

    protected function labelElemenTerlindungi(DOMElement $node, string $namaTag): string
    {
        $ringkas = fn (string $teks): string => mb_substr(
            trim((string) preg_replace('/\s+/u', ' ', $teks)),
            0,
            80
        );

        switch ($namaTag) {
            case 'a':
                $teks = $ringkas($node->textContent);

                if ($teks !== '') {
                    return 'tautan dengan teks "'.$teks.'"';
                }

                $href = $ringkas($node->getAttribute('href'));

                return $href !== '' ? 'tautan ke '.$href : 'tautan';

            case 'img':
                $alt = $ringkas($node->getAttribute('alt'));

                return $alt !== '' ? 'gambar dengan alt "'.$alt.'"' : 'gambar';

            case 'picture':
                $alt = '';

                foreach ($node->getElementsByTagName('img') as $gambar) {
                    $alt = $ringkas($gambar->getAttribute('alt'));

                    if ($alt !== '') {
                        break;
                    }
                }

                return $alt !== '' ? 'gambar dengan alt "'.$alt.'"' : 'gambar';

            case 'figure':
                $caption = '';

                foreach ($node->getElementsByTagName('figcaption') as $keterangan) {
                    $caption = $ringkas($keterangan->textContent);

                    if ($caption !== '') {
                        break;
                    }
                }

                if ($caption === '') {
                    foreach ($node->getElementsByTagName('img') as $gambar) {
                        $caption = $ringkas($gambar->getAttribute('alt'));

                        if ($caption !== '') {
                            break;
                        }
                    }
                }

                return $caption !== '' ? 'gambar dengan caption "'.$caption.'"' : 'gambar';

            case 'table':
                $baris = $node->getElementsByTagName('tr')->length;

                return $baris > 0 ? 'tabel dengan '.$baris.' baris' : 'tabel';

            case 'hr':
                return 'garis pembatas';
        }

        return 'elemen';
    }

    /**
     * Validasi dan pulihkan token menjadi HTML asli tanpa kehilangan konten.
     *
     * @param  array<int, array{token: string, html: string, blok: bool, jenis: string}>  $metadata
     * @return array{success: bool, message: string, html: string}
     */
    protected function pulihkanKontenTerlindungi(string $body, array $metadata, string $prefix): array
    {
        $gagal = fn (string $pesan) => ['success' => false, 'message' => $pesan, 'html' => ''];

        $pesanToken = 'AI tidak mempertahankan seluruh gambar, tautan, atau tabel. Tidak ada perubahan yang diterapkan. Coba lagi atau gunakan model lain.';
        $pesanUrutan = 'AI mengubah urutan gambar, tautan, atau tabel. Tidak ada perubahan yang diterapkan. Coba lagi atau gunakan model lain.';
        $pesanBlok = 'AI menempatkan gambar atau tabel di dalam paragraf bersama teks. Tidak ada perubahan yang diterapkan. Coba lagi atau gunakan model lain.';

        // Setiap token wajib muncul tepat sekali sebagai teks (bukan di dalam
        // atribut) dan tetap berurutan.
        $teksTerlihat = strip_tags($body);
        $posisiSebelumnya = -1;

        foreach ($metadata as $item) {
            $kode = (string) ($item['token'] ?? '');

            if ($kode === '' || substr_count($body, $kode) !== 1 || substr_count($teksTerlihat, $kode) !== 1) {
                return $gagal($pesanToken);
            }

            $posisi = strpos($body, $kode);

            if ($posisi === false || $posisi <= $posisiSebelumnya) {
                return $gagal($pesanUrutan);
            }

            $posisiSebelumnya = $posisi;
        }

        $tokenBlok = [];

        foreach ($metadata as $item) {
            if (($item['blok'] ?? false) === true) {
                $tokenBlok[] = (string) $item['token'];
            }
        }

        if ($tokenBlok !== []) {
            $dokumen = new DOMDocument('1.0', 'UTF-8');
            $statusInternal = libxml_use_internal_errors(true);

            try {
                $dimuat = $dokumen->loadHTML(
                    '<?xml encoding="UTF-8"><html><body><div id="kormiai-hasil-root">'.$body.'</div></body></html>',
                    LIBXML_NONET
                );
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($statusInternal);
            }

            $xpath = new DOMXPath($dokumen);
            $root = $xpath->query('//*[@id="kormiai-hasil-root"]')->item(0);

            if (! $dimuat || ! $root instanceof DOMElement) {
                return $gagal($pesanToken);
            }

            // Lepaskan paragraf yang isinya hanya token blok (boleh diselingi
            // spasi, &nbsp;, dan <br>) agar tidak muncul <p><figure>/<p><table>.
            $daftarParagraf = [];

            foreach ($xpath->query('.//p', $root) as $paragraf) {
                $daftarParagraf[] = $paragraf;
            }

            foreach ($daftarParagraf as $paragraf) {
                if (! $paragraf instanceof DOMElement) {
                    continue;
                }

                $teks = (string) $paragraf->textContent;
                $punyaTokenBlok = false;

                foreach ($tokenBlok as $kode) {
                    if (str_contains($teks, $kode)) {
                        $punyaTokenBlok = true;
                        break;
                    }
                }

                if (! $punyaTokenBlok) {
                    continue;
                }

                $sisa = $teks;

                foreach ($tokenBlok as $kode) {
                    $sisa = str_replace($kode, '', $sisa);
                }

                $sisa = preg_replace('/[\s\x{00A0}]+/u', '', $sisa) ?? $sisa;

                if ($sisa !== '') {
                    return $gagal($pesanBlok);
                }

                $induk = $paragraf->parentNode;

                if ($induk === null) {
                    return $gagal($pesanToken);
                }

                while ($paragraf->firstChild !== null) {
                    $anak = $paragraf->firstChild;
                    $paragraf->removeChild($anak);

                    if ($anak instanceof DOMElement && strtolower($anak->nodeName) === 'br') {
                        continue;
                    }

                    $induk->insertBefore($anak, $paragraf);
                }

                $induk->removeChild($paragraf);
            }

            // Token blok wajib berada di level akar, bukan di dalam heading,
            // list, tautan, atau paragraf yang tersisa.
            foreach ($xpath->query('.//*', $root) as $elemen) {
                if (! $elemen instanceof DOMElement) {
                    continue;
                }

                $teks = (string) $elemen->textContent;

                foreach ($tokenBlok as $kode) {
                    if (str_contains($teks, $kode)) {
                        return $gagal($pesanBlok);
                    }
                }
            }

            $body = '';

            foreach ($root->childNodes as $anak) {
                $body .= (string) $dokumen->saveHTML($anak);
            }

            $body = trim($body);
        }

        foreach ($metadata as $item) {
            $body = str_replace((string) $item['token'], (string) $item['html'], $body);
        }

        // Pastikan tidak ada penanda token yang tersisa di HTML akhir.
        if (str_contains($body, '[[KORMIAI_'.$prefix.'_')) {
            return $gagal($pesanToken);
        }

        return ['success' => true, 'message' => '', 'html' => $body];
    }

    /**
     * Simpan pratinjau sebagai draf berita di menu Berita.
     *
     * @param  array<string, mixed>  $pratinjau
     * @return array{success: bool, message: string, berita: Berita|null}
     */
    public function simpanDraf(LaporanWarga $laporan, array $pratinjau): array
    {
        return $this->simpanDrafData($pratinjau, [
            'foto_path' => (string) ($laporan->foto_path ?? ''),
            'wilayah' => (string) ($laporan->wilayah ?? ''),
            'sumber_label' => 'Dokumentasi laporan warga '.$laporan->nomor_laporan,
            'kategori_saran' => (string) ($laporan->kategori ?? ''),
        ]);
    }

    /**
     * Simpan pratinjau dari percakapan bot berita sebagai draf.
     *
     * @param  array<string, mixed>  $pratinjau
     * @return array{success: bool, message: string, berita: Berita|null}
     */
    public function simpanDrafDariChat(WhatsappChat $chat, array $pratinjau): array
    {
        $data = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];

        return $this->simpanDrafData($pratinjau, [
            'foto_path' => $this->fotoPertama($chat),
            'wilayah' => $this->wilayahDariData($data),
            'sumber_label' => 'Dokumentasi kanal berita WhatsApp',
            'kategori_saran' => '',
        ]);
    }

    /**
     * @param  array<string, mixed>  $pratinjau
     * @param  array{foto_path: string, wilayah: string, sumber_label: string, kategori_saran: string}  $konteks
     * @return array{success: bool, message: string, berita: Berita|null}
     */
    protected function simpanDrafData(array $pratinjau, array $konteks): array
    {
        $judul = trim(strip_tags((string) ($pratinjau['judul'] ?? '')));
        $ringkasan = trim(strip_tags((string) ($pratinjau['ringkasan'] ?? '')));
        $isi = $this->rapikanKonten((string) ($pratinjau['isi_konten'] ?? ''));

        if (mb_strlen($judul) < 5 || $ringkasan === '' || mb_strlen(strip_tags($isi)) < 80) {
            return [
                'success' => false,
                'message' => 'Pratinjau berita tidak lengkap. Susun ulang pratinjau terlebih dahulu.',
                'berita' => null,
            ];
        }

        $penulisId = auth()->id() ?? Pengguna::query()->value('id');

        if ($penulisId === null) {
            return [
                'success' => false,
                'message' => 'Belum ada pengguna yang dapat ditetapkan sebagai penulis berita.',
                'berita' => null,
            ];
        }

        $kategori = KategoriBerita::find($pratinjau['kategori_id'] ?? null)
            ?? $this->kategoriUntukDari([
                (string) ($pratinjau['kategori_nama'] ?? ''),
                (string) ($konteks['kategori_saran'] ?? ''),
            ]);

        $tag = collect($pratinjau['tag'] ?? [])
            ->filter(fn ($item) => is_string($item) && trim($item) !== '')
            ->map(fn (string $item) => mb_substr(trim($item), 0, 40))
            ->take(6)
            ->values()
            ->all();

        $gambar = mb_substr(trim((string) ($konteks['foto_path'] ?? '')), 0, 255);
        $kutipan = trim(strip_tags((string) ($pratinjau['kutipan'] ?? '')));

        $berita = Berita::create([
            'kategori_id' => $kategori->id,
            'penulis_id' => $penulisId,
            'judul' => mb_substr($judul, 0, 255),
            'slug' => $this->slugUnik($judul),
            'ringkasan' => mb_substr($ringkasan, 0, 500),
            'isi_konten' => $isi,
            'kutipan' => $kutipan !== '' ? mb_substr($kutipan, 0, 500) : null,
            'tag' => $tag !== [] ? $tag : null,
            'gambar_utama' => $gambar,
            'keterangan_gambar' => $gambar !== ''
                ? mb_substr((string) ($konteks['sumber_label'] ?? 'Dokumentasi berita warga'), 0, 255)
                : null,
            'wilayah' => mb_substr((string) ($konteks['wilayah'] ?? ''), 0, 50),
            'status_publikasi' => 'draft',
            'status_unggulan' => false,
            'jumlah_dilihat' => 0,
            'tanggal_publikasi' => null,
        ]);

        return [
            'success' => true,
            'message' => 'Berita "'.$berita->judul.'" berhasil dikirim ke menu Berita sebagai draf.',
            'berita' => $berita,
        ];
    }

    /**
     * Ambil foto pertama dari data chat atau lampiran pesan.
     */
    protected function fotoPertama(WhatsappChat $chat): string
    {
        $data = is_array($chat->data_terkumpul) ? $chat->data_terkumpul : [];
        $path = trim((string) ($data['foto_path'] ?? ''));

        if ($path !== '') {
            return $path;
        }

        foreach ((array) ($data['foto_paths'] ?? []) as $kandidat) {
            if (is_string($kandidat) && trim($kandidat) !== '') {
                return trim($kandidat);
            }
        }

        $pesan = $chat->pesan()
            ->whereNotNull('payload')
            ->orderByDesc('dibuat_pada')
            ->limit(20)
            ->get();

        foreach ($pesan as $item) {
            $kandidat = $item->payload['media_path'] ?? null;

            if (is_string($kandidat) && trim($kandidat) !== '') {
                return trim($kandidat);
            }
        }

        return '';
    }

    /**
     * Wilayah ringkas dari data administratif percakapan.
     *
     * @param  array<string, mixed>  $data
     */
    protected function wilayahDariData(array $data): string
    {
        foreach (['desa', 'kecamatan', 'kabupaten', 'provinsi'] as $kunci) {
            $nilai = trim((string) ($data[$kunci] ?? ''));

            if ($nilai !== '') {
                return $nilai;
            }
        }

        return 'Jawa Barat';
    }

    protected function gambarUrl(string $path): ?string
    {
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return $this->storage->getTemporaryUrl($path);
    }

    protected function systemPrompt(): string
    {
        $daftarKategori = KategoriBerita::query()
            ->orderBy('nama_kategori')
            ->pluck('nama_kategori')
            ->implode(', ');

        return <<<PROMPT
        Anda editor konten portal berita lokal Indonesia. Susun satu artikel berita berdasarkan bahan berita dari warga yang diberikan.

        Aturan:
        1. Gunakan bahasa Indonesia jurnalistik yang formal, jelas, dan mengalir.
        2. Bahan dapat berupa laporan peristiwa atau jawaban 5W+1H (apa, siapa, kapan, di mana, mengapa, bagaimana). Gunakan seluruh unsur yang tersedia secara proporsional.
        3. Jangan mengarang fakta, angka, nama, kutipan, sebab, atau pernyataan pejabat yang tidak ada pada bahan. Bila detail tidak tersedia, tulis secara umum dan hati-hati.
        4. Jangan mencantumkan identitas pelapor (nama, email, nomor telepon) maupun nomor laporan internal.
        5. Bila lokasi tersedia, awali isi dengan dateline sederhana, contoh: "BANDUNG — ...".
        6. Isi artikel 4-7 paragraf dengan panjang minimal 300 kata.
        7. Balas HANYA dengan JSON valid berskema: {"judul": string, "ringkasan": string, "isi_konten": string, "kutipan": string, "kategori": string|null, "tag": string[]}.
        8. "isi_konten" berupa fragmen HTML yang boleh memakai <p>, <h2>, <ul>, <li>, <blockquote>, <strong>. Jangan memakai <html>, <body>, <script>, <style>, atau atribut style.
        9. "ringkasan" maksimal 240 karakter, "kutipan" satu kalimat padat maksimal 180 karakter, "tag" berisi 3-5 kata kunci singkat.
        10. Pilih "kategori" dari daftar ini bila relevan: {$daftarKategori}. Jika tidak ada yang cocok, isi null.
        PROMPT;
    }

    /**
     * Pesan sistem untuk tulis ulang: prompt bawaan (atau prompt kustom dari
     * pengaturan) + aturan yang selalu berlaku + arahan gaya.
     *
     * Aturan jejak media dan kontrak token/JSON sengaja tidak ikut bisa
     * dihapus lewat prompt kustom: seluruh pipeline tulis ulang bergantung
     * kepadanya, dan hasilnya tetap disaring ulang oleh PenyaringJejakMedia.
     */
    protected function systemPromptTulisUlang(?string $gaya = null, ?string $gayaJudul = null, ?string $gayaIsi = null): string
    {
        $gaya = $this->normalisasiGayaBahasa($gaya);
        $judul = $this->normalisasiGayaBahasa($gayaJudul ?? $gaya);
        $isi = $this->normalisasiGayaBahasa($gayaIsi ?? $gaya);

        $arahanJudul = self::GAYA_BAHASA[$judul]['instruksi'];
        $arahanIsi = self::GAYA_BAHASA[$isi]['instruksi'];

        $dasar = $this->promptRewriteEfektif();

        return $dasar."\n\n"
            .self::ATURAN_REWRITE_WAJIB
            ."\n\nGaya JUDUL yang diminta: {$arahanJudul}\n"
            .'Gaya ISI yang diminta: '.$arahanIsi."\n"
            .'Gaya hanya mengubah diksi, alur, dan struktur kalimat. '
            .'Jangan mengubah struktur naskah, token [[KORMIAI_...]], maupun tag gambar, tautan, dan tabel.';
    }

    /**
     * Prompt tulis ulang yang berlaku: nilai pengaturan bila terisi, selain itu
     * bawaan. Kegagalan baca basis data tidak boleh menghentikan rewrite.
     */
    public function promptRewriteEfektif(): string
    {
        try {
            $kustom = trim((string) PengaturanSitus::ambil(self::KUNCI_PROMPT_REWRITE, ''));
        } catch (\Throwable) {
            return self::PROMPT_REWRITE_BAWAAN;
        }

        return $kustom !== '' ? $kustom : self::PROMPT_REWRITE_BAWAAN;
    }

    /** Prompt sistem lengkap hasil konfigurasi saat ini (untuk pratinjau UI). */
    public function pratinjauPromptRewrite(?string $gayaJudul = null, ?string $gayaIsi = null): string
    {
        return $this->systemPromptTulisUlang(null, $gayaJudul, $gayaIsi);
    }

    /**
     * Kunci gaya bahasa yang valid; nilai tak dikenal kembali ke gaya bawaan.
     */
    protected function normalisasiGayaBahasa(?string $gaya): string
    {
        $kunci = strtolower(trim((string) $gaya));

        return array_key_exists($kunci, self::GAYA_BAHASA) ? $kunci : self::GAYA_BAHASA_BAWAAN;
    }

    /**
     * Pastikan konten berupa HTML aman; konversi markdown bila AI tidak memakai tag.
     */
    protected function rapikanKonten(string $konten): string
    {
        $konten = trim($konten);
        $konten = preg_replace('/^```(?:html)?\s*|\s*```$/iu', '', $konten) ?? $konten;

        if (! preg_match('/<(p|h[2-4]|ul|ol|li|blockquote|strong|em|s|strike|u|br)\b/i', $konten)) {
            $konten = Str::markdown($konten, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]);
        }

        $konten = strip_tags($konten, '<p><br><h2><h3><h4><strong><b><em><i><s><strike><u><ul><ol><li><blockquote>');
        $konten = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/iu', '', $konten) ?? $konten;
        $konten = preg_replace('/\sstyle\s*=\s*("[^"]*"|\'[^\']*\')/iu', '', $konten) ?? $konten;

        return trim($konten);
    }

    /**
     * @param  array<int, string>  $kandidat
     */
    protected function kategoriCocokDari(array $kandidat): ?KategoriBerita
    {
        $kandidat = array_values(array_unique(array_filter(array_map(
            fn ($nilai) => trim((string) $nilai),
            $kandidat
        ))));

        foreach ($kandidat as $nama) {
            $slug = Str::slug($nama);

            $cocok = KategoriBerita::query()
                ->where('slug', $slug)
                ->orWhere('nama_kategori', $nama)
                ->orWhere('nama_kategori', 'like', '%'.$nama.'%')
                ->first();

            if ($cocok !== null) {
                return $cocok;
            }
        }

        return KategoriBerita::query()->where('slug', 'jabar-news')->first()
            ?? KategoriBerita::query()->orderBy('nama_kategori')->first();
    }

    /**
     * @param  array<int, string>  $kandidat
     */
    protected function kategoriUntukDari(array $kandidat): KategoriBerita
    {
        $cocok = $this->kategoriCocokDari($kandidat);

        if ($cocok !== null) {
            return $cocok;
        }

        return KategoriBerita::create([
            'nama_kategori' => 'Berita Warga',
            'slug' => 'berita-warga',
            'kode_warna_hex' => '#0049B8',
        ]);
    }

    protected function slugUnik(string $judul): string
    {
        $dasar = Str::slug($judul) ?: 'berita-warga';
        $slug = $dasar;
        $urut = 2;

        while (Berita::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $dasar.'-'.$urut;
            $urut++;
        }

        return mb_substr($slug, 0, 255);
    }
}
