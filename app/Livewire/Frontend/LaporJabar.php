<?php

namespace App\Livewire\Frontend;

use App\Models\Content\LaporanKategori;
use App\Models\Content\LaporanWarga;
use App\Models\Content\WilayahAdministratif;
use App\Services\StorageService;
use App\Support\PortalData;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class LaporJabar extends Component
{
    use WithFileUploads;

    private const LANGKAH_FIELDS = [
        1 => ['nama', 'email', 'telepon', 'sembunyikanIdentitas'],
        2 => ['kategori', 'provinsi', 'kabupaten', 'kecamatan', 'desa', 'tanggalKejadian', 'lokasi', 'judul', 'kronologi'],
        3 => ['foto', 'setuju'],
    ];

    public const KATEGORI_BAWAAN = [
        'lalu-lintas' => 'Lalu Lintas & Kecelakaan',
        'bencana' => 'Bencana & Cuaca',
        'fasilitas' => 'Fasilitas Publik',
        'lingkungan' => 'Lingkungan & Sampah',
        'kriminal' => 'Kriminalitas',
        'kegiatan' => 'Kegiatan Warga',
        'lainnya' => 'Lainnya',
    ];

    public string $nama = '';
    public string $email = '';
    public string $telepon = '';
    public string $provinsi = '';
    public string $kabupaten = '';
    public string $kecamatan = '';
    public string $desa = '';
    public string $kategori = '';
    public string $judul = '';
    public string $lokasi = '';
    public string $tanggalKejadian = '';
    public string $kronologi = '';
    public bool $sembunyikanIdentitas = false;
    public bool $setuju = false;
    public $foto = null;

    public bool $terkirim = false;
    public string $nomorLaporan = '';
    public int $langkah = 1;

    protected function rules(): array
    {
        return [
            'nama' => 'required|min:3|max:100',
            'email' => 'nullable|email|max:150|required_without:telepon',
            'telepon' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+()\-\s]{8,25}$/'],
            'provinsi' => ['required', Rule::exists('portal_wilayah_administratif', 'kode')->where('tingkat', 'provinsi')],
            'kabupaten' => ['required', Rule::exists('portal_wilayah_administratif', 'kode')->where('tingkat', 'kabupaten')->where('parent_kode', $this->provinsi)],
            'kecamatan' => ['required', Rule::exists('portal_wilayah_administratif', 'kode')->where('tingkat', 'kecamatan')->where('parent_kode', $this->kabupaten)],
            'desa' => ['required', Rule::exists('portal_wilayah_administratif', 'kode')->where('tingkat', 'desa')->where('parent_kode', $this->kecamatan)],
            'kategori' => ['required', Rule::in(array_keys($this->kategoriAktif()))],
            'judul' => 'required|min:8|max:120',
            'lokasi' => 'required|min:5|max:200',
            'tanggalKejadian' => 'required|date|before_or_equal:today',
            'kronologi' => 'required|min:40|max:2000',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'setuju' => 'accepted',
        ];
    }

    protected function messages(): array
    {
        return [
            'nama.required' => 'Nama pelapor wajib diisi.',
            'nama.min' => 'Nama minimal 3 karakter.',
            'email.required_without' => 'Isi email atau nomor WhatsApp agar redaksi dapat menghubungi Anda.',
            'email.email' => 'Format email tidak valid.',
            'telepon.regex' => 'Nomor telepon tidak valid. Contoh: 0812 3456 7890.',
            'provinsi.required' => 'Pilih provinsi peristiwa.',
            'kabupaten.required' => 'Pilih kabupaten/kota peristiwa.',
            'kecamatan.required' => 'Pilih kecamatan peristiwa.',
            'desa.required' => 'Pilih desa/kelurahan peristiwa.',
            'kategori.required' => 'Pilih jenis laporan.',
            'judul.required' => 'Judul laporan wajib diisi.',
            'judul.min' => 'Judul minimal 8 karakter.',
            'lokasi.required' => 'Lokasi peristiwa wajib diisi.',
            'tanggalKejadian.required' => 'Tanggal kejadian wajib diisi.',
            'tanggalKejadian.before_or_equal' => 'Tanggal kejadian tidak boleh melewati hari ini.',
            'kronologi.required' => 'Kronologi peristiwa wajib diisi.',
            'kronologi.min' => 'Kronologi minimal 40 karakter agar redaksi memahami peristiwa.',
            'foto.image' => 'Lampiran harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
            'setuju.accepted' => 'Anda perlu menyetujui pernyataan sebelum mengirim laporan.',
        ];
    }

    private function kategoriAktif(): array
    {
        $items = LaporanKategori::aktif()->urut()->pluck('nama_kategori', 'slug')->all();

        return $items ?: self::KATEGORI_BAWAAN;
    }

    private function ikonKategori(): array
    {
        return LaporanKategori::aktif()->urut()->pluck('ikon', 'slug')->all();
    }

    public function updatedProvinsi(): void
    {
        $this->kabupaten = '';
        $this->kecamatan = '';
        $this->desa = '';
    }

    public function updatedKabupaten(): void
    {
        $this->kecamatan = '';
        $this->desa = '';
    }

    public function updatedKecamatan(): void
    {
        $this->desa = '';
    }

    public function lanjut(): void
    {
        if ($this->langkah >= 3) {
            return;
        }

        $this->validasiLangkah($this->langkah);
        $this->langkah++;
    }

    public function kembali(): void
    {
        $this->langkah = max(1, $this->langkah - 1);
    }

    public function kirim(): void
    {
        if ($this->langkah < 3) {
            $this->lanjut();

            return;
        }

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->langkah = $this->langkahDariError(array_keys($e->errors()));
            throw $e;
        }

        $pathFoto = null;

        if ($this->foto) {
            try {
                $pathFoto = app(StorageService::class)->uploadGambar($this->foto, 'lapor-warga');
            } catch (\Throwable $e) {
                $this->addError('foto', 'Foto gagal diunggah: ' . $e->getMessage());
                return;
            }
        }

        $this->nomorLaporan = $this->buatNomorLaporan();

        $wilayahDipilih = WilayahAdministratif::query()
            ->whereIn('kode', [$this->provinsi, $this->kabupaten, $this->kecamatan, $this->desa])
            ->pluck('nama', 'kode');

        LaporanWarga::create([
            'nomor_laporan' => $this->nomorLaporan,
            'nama_pelapor' => $this->nama,
            'email' => $this->email ?: null,
            'telepon' => $this->telepon ?: null,
            'provinsi' => $wilayahDipilih[$this->provinsi] ?? null,
            'kabupaten' => $wilayahDipilih[$this->kabupaten] ?? null,
            'kecamatan' => $wilayahDipilih[$this->kecamatan] ?? null,
            'desa' => $wilayahDipilih[$this->desa] ?? null,
            'wilayah' => mb_substr($wilayahDipilih[$this->desa] ?? '', 0, 50),
            'kategori' => $this->kategori,
            'judul' => $this->judul,
            'lokasi' => $this->lokasi,
            'tanggal_kejadian' => $this->tanggalKejadian,
            'kronologi' => $this->kronologi,
            'foto_path' => $pathFoto,
            'sembunyikan_identitas' => $this->sembunyikanIdentitas,
            'status' => 'baru',
        ]);

        $this->reset([
            'nama', 'email', 'telepon', 'provinsi', 'kabupaten', 'kecamatan', 'desa', 'kategori', 'judul',
            'lokasi', 'tanggalKejadian', 'kronologi', 'sembunyikanIdentitas',
            'setuju', 'foto',
        ]);
        $this->resetValidation();
        $this->langkah = 1;
        $this->terkirim = true;
    }

    public function kirimLagi(): void
    {
        $this->terkirim = false;
        $this->nomorLaporan = '';
        $this->langkah = 1;
    }

    private function validasiLangkah(int $langkah): void
    {
        $fields = self::LANGKAH_FIELDS[$langkah] ?? [];
        $rules = array_intersect_key($this->rules(), array_flip($fields));

        if ($rules !== []) {
            $this->validate($rules);
        }
    }

    private function langkahDariError(array $fields): int
    {
        foreach (self::LANGKAH_FIELDS as $langkah => $daftar) {
            if (array_intersect($fields, $daftar)) {
                return $langkah;
            }
        }

        return 1;
    }

    private function buatNomorLaporan(): string
    {
        do {
            $nomor = 'LJ-' . now('Asia/Jakarta')->format('ymd') . '-' . strtoupper(Str::random(4));
        } while (LaporanWarga::where('nomor_laporan', $nomor)->exists());

        return $nomor;
    }

    public function render()
    {
        $provinsiOptions = WilayahAdministratif::opsi('provinsi');
        $kabupatenOptions = $this->provinsi ? WilayahAdministratif::opsi('kabupaten', $this->provinsi) : collect();
        $kecamatanOptions = $this->kabupaten ? WilayahAdministratif::opsi('kecamatan', $this->kabupaten) : collect();
        $desaOptions = $this->kecamatan ? WilayahAdministratif::opsi('desa', $this->kecamatan) : collect();

        $settings = PortalData::settings();
        $canonical = route('lapor');
        $deskripsi = 'Laporkan peristiwa, lalu lintas, bencana, dan kegiatan di sekitar Anda langsung ke redaksi Jabar Istimewa. Sertakan foto dan kronologi kejadian.';

        $seo = [
            'title' => 'Lapor Aduan Warga — Kirim Berita Warga | Jabar Istimewa',
            'description' => $deskripsi,
            'canonical' => $canonical,
            'type' => 'website',
            'jsonLd' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebPage',
                    '@id' => $canonical . '#webpage',
                    'url' => $canonical,
                    'name' => 'Lapor Aduan Warga — Kirim Berita Warga',
                    'description' => $deskripsi,
                    'inLanguage' => 'id-ID',
                    'isPartOf' => ['@id' => route('beranda') . '#website'],
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('beranda')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Lapor Aduan Warga', 'item' => $canonical],
                    ],
                ],
            ],
        ];

        return view('livewire.frontend.lapor-jabar', [
            'provinsiOptions' => $provinsiOptions,
            'kabupatenOptions' => $kabupatenOptions,
            'kecamatanOptions' => $kecamatanOptions,
            'desaOptions' => $desaOptions,
            'kategoriOptions' => $this->kategoriAktif(),
            'kategoriIcons' => $this->ikonKategori(),
            'emailRedaksi' => $settings['email'],
        ])->layout('components.layouts.portal', [
            'title' => 'Lapor Aduan Warga — Kirim Berita Warga | Jabar Istimewa',
            'activeNav' => 'LAPOR',
            'portalPage' => 'lapor',
            // Mode fokus: tanpa topbar/header/nav/footer/overlays (halaman punya header
            // ringkas sendiri). Konsekuensinya slot global.header & global.footer (yang
            // hidup menempel pada chrome tersebut) memang tidak tayang di sini — by
            // design. Penayangan iklan halaman ini lewat placement `lapor.top` pada view.
            'bare' => true,
            'seo' => $seo,
        ]);
    }
}
