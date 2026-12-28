<?php

namespace App\Livewire\Backend\Video;

use App\Exceptions\VideoSumberException;
use App\Models\Content\PortalVideo;
use App\Models\Content\VideoSumber;
use App\Models\Core\PengaturanSitus;
use App\Services\Video\SinkronkanVideoSumber;
use App\Services\Video\TiktokVideoService;
use App\Services\Video\YoutubeVideoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.admin')]
#[Title('Sumber Video - CMS Admin')]
class SumberVideoKelola extends Component
{
    public bool $formTerbuka = false;

    public ?string $editId = null;

    public string $platform = 'youtube';

    public string $handle = '';

    public string $tipe_target = 'spotlight';

    public string $channel_id = '';

    public bool $aktif = true;

    public bool $sinkron_otomatis = true;

    public ?string $manualUntukId = null;

    public string $manualUrl = '';

    public string $manualDurasi = '';

    public string $youtubeKeyBaru = '';

    protected function rules(): array
    {
        $aturan = [
            'platform' => 'required|in:youtube,tiktok',
            'handle' => 'required|string|max:100',
            'tipe_target' => 'required|in:spotlight,short',
        ];

        $aturan['channel_id'] = ($this->platform === 'youtube' && $this->channel_id !== '')
            ? ['required', 'string', 'regex:/^UC[\w-]{22}$/']
            : 'nullable';

        return $aturan;
    }

    protected $messages = [
        'platform.required' => 'Platform wajib dipilih.',
        'platform.in' => 'Platform harus YouTube atau TikTok.',
        'handle.required' => 'Username atau handle wajib diisi.',
        'handle.max' => 'Username/URL maksimal 100 karakter.',
        'tipe_target.required' => 'Section tujuan wajib dipilih.',
        'tipe_target.in' => 'Section tujuan harus ISTIMEWA+ atau Jabar Shorts.',
        'channel_id.regex' => 'Channel ID YouTube harus diawali "UC" dan total 24 karakter.',
        'manualUrl.required' => 'URL video TikTok wajib diisi.',
        'manualUrl.url' => 'Format URL tidak valid.',
        'manualDurasi.regex' => 'Durasi harus berformat mm:ss atau h:mm:ss (contoh 04:32 atau 1:02:03).',
        'youtubeKeyBaru.required' => 'API key YouTube wajib diisi.',
        'youtubeKeyBaru.max' => 'API key YouTube maksimal 255 karakter.',
    ];

    public function bukaFormTambah(): void
    {
        $this->resetForm();
        $this->formTerbuka = true;
        $this->resetErrorBag();
    }

    public function bukaFormEdit(string $id): void
    {
        $sumber = VideoSumber::findOrFail($id);

        $this->editId = $sumber->id;
        $this->platform = $sumber->platform;
        $this->handle = $sumber->handle;
        $this->tipe_target = $sumber->tipe_target;
        $this->channel_id = (string) ($sumber->channel_id ?? '');
        $this->aktif = (bool) $sumber->aktif;
        $this->sinkron_otomatis = (bool) $sumber->sinkron_otomatis;
        $this->formTerbuka = true;
        $this->manualUntukId = null;
        $this->resetErrorBag();
    }

    public function tutupForm(): void
    {
        $this->formTerbuka = false;
        $this->resetForm();
    }

    public function updatedPlatform(): void
    {
        if ($this->platform === 'tiktok') {
            $this->channel_id = '';
        }
    }

    public function simpan(): void
    {
        $youtube = app(YoutubeVideoService::class);
        $tiktok = app(TiktokVideoService::class);

        $handle = $this->platform === 'youtube'
            ? $youtube->normalisasiHandle($this->handle)
            : $tiktok->normalisasiHandle($this->handle);

        if ($handle === '') {
            $this->addError('handle', 'Username atau handle wajib diisi.');

            return;
        }

        $this->handle = $handle;
        $this->channel_id = $this->platform === 'youtube' ? trim($this->channel_id) : '';

        $this->validate();

        $duplikat = VideoSumber::query()
            ->where('platform', $this->platform)
            ->where('handle', $this->handle)
            ->when($this->editId, fn ($q) => $q->whereKeyNot($this->editId))
            ->exists();

        if ($duplikat) {
            $this->addError('handle', 'Sumber dengan platform dan handle ini sudah terdaftar.');

            return;
        }

        if ($this->platform === 'youtube') {
            if ($this->channel_id === '' && $youtube->adalahChannelId($this->handle)) {
                $this->channel_id = $this->handle;
            }

            if ($this->channel_id === '') {
                try {
                    $this->channel_id = $youtube->resolveChannelId($this->handle);
                } catch (VideoSumberException $e) {
                    $this->addError('handle', $e->getMessage() . ' Anda juga dapat mengisi Channel ID manual.');

                    return;
                }
            }

            $channelDipakai = VideoSumber::query()
                ->where('platform', 'youtube')
                ->where('channel_id', $this->channel_id)
                ->when($this->editId, fn ($q) => $q->whereKeyNot($this->editId))
                ->exists();

            if ($channelDipakai) {
                $this->addError('channel_id', 'Channel YouTube ini sudah terhubung ke sumber lain.');

                return;
            }
        }

        try {
            $data = [
                'platform' => $this->platform,
                'handle' => $this->handle,
                'tipe_target' => $this->tipe_target,
                'channel_id' => $this->channel_id !== '' ? $this->channel_id : null,
                'aktif' => $this->aktif,
                'sinkron_otomatis' => $this->sinkron_otomatis,
            ];

            $sumber = $this->editId
                ? tap(VideoSumber::findOrFail($this->editId))->update($data)
                : VideoSumber::create($data);
        } catch (Throwable $e) {
            $this->addError('handle', 'Gagal menyimpan sumber video. Silakan coba lagi.');

            return;
        }

        $this->tutupForm();
        session()->flash('pesan', 'Sumber video berhasil disimpan.');

        if (!$sumber->aktif) {
            return;
        }

        try {
            $jumlah = app(SinkronkanVideoSumber::class)->sinkron($sumber->refresh());
            session()->flash('pesan', "Sumber video disimpan & {$jumlah} video berhasil disinkronkan.");
        } catch (Throwable $e) {
            session()->flash(
                'error',
                'Sumber video disimpan, tetapi sinkronisasi belum berhasil: ' . $e->getMessage()
            );
        }
    }

    public function sinkronSekarang(string $id): void
    {
        $sumber = VideoSumber::findOrFail($id);

        try {
            $jumlah = app(SinkronkanVideoSumber::class)->sinkron($sumber);
            session()->flash('pesan', "Sinkron selesai: {$jumlah} video dari {$sumber->labelPlatform()} @{$sumber->handle}.");
        } catch (Throwable $e) {
            session()->flash('error', 'Sinkron gagal: ' . $e->getMessage());
        }
    }

    public function toggleAktif(string $id): void
    {
        $sumber = VideoSumber::findOrFail($id);
        $sumber->aktif = !$sumber->aktif;
        $sumber->save();

        if (!$sumber->aktif) {
            // Sumber dimatikan: sembunyikan video hasil sinkron agar tidak tampil basi.
            PortalVideo::query()
                ->where('sumber_id', $sumber->id)
                ->update(['status_aktif' => false]);

            app(SinkronkanVideoSumber::class)->rapikanUrutan($sumber->tipe_target);
            session()->flash('pesan', "Sumber {$sumber->labelPlatform()} @{$sumber->handle} dinonaktifkan. Video hasil sinkron disembunyikan.");

            return;
        }

        session()->flash('pesan', "Sumber {$sumber->labelPlatform()} @{$sumber->handle} diaktifkan.");
    }

    public function toggleSinkronOtomatis(string $id): void
    {
        $sumber = VideoSumber::findOrFail($id);
        $sumber->sinkron_otomatis = !$sumber->sinkron_otomatis;
        $sumber->save();

        session()->flash('pesan', $sumber->sinkron_otomatis
            ? 'Sinkronisasi otomatis diaktifkan.'
            : 'Sinkronisasi otomatis dimatikan. Anda tetap dapat menekan Sinkron sekarang.');
    }

    public function simpanKunciYoutube(): void
    {
        $kunci = trim($this->youtubeKeyBaru);

        if ($kunci === '') {
            $this->addError('youtubeKeyBaru', 'API key YouTube wajib diisi.');

            return;
        }

        if (strlen($kunci) > 255) {
            $this->youtubeKeyBaru = '';
            $this->addError('youtubeKeyBaru', 'API key YouTube maksimal 255 karakter.');

            return;
        }

        $uji = $this->ujiKunciYoutube($kunci);

        if ($uji['status'] === 'invalid') {
            // Jangan simpan/overwrite key lama dan jangan biarkan key tampil lagi di HTML.
            $this->youtubeKeyBaru = '';
            $this->addError('youtubeKeyBaru', $uji['pesan']);

            return;
        }

        PengaturanSitus::simpan('youtube_api_key', $kunci, 'video');
        $this->youtubeKeyBaru = '';
        $this->resetErrorBag('youtubeKeyBaru');

        session()->flash(
            'pesan',
            $uji['status'] === 'valid'
                ? 'API key YouTube tersimpan dan berhasil diverifikasi. Durasi akan ikut tersinkron pada sinkron berikutnya.'
                : $uji['pesan']
        );
    }

    public function hapusKunciYoutube(): void
    {
        PengaturanSitus::simpan('youtube_api_key', null, 'video');
        $this->youtubeKeyBaru = '';
        $this->resetErrorBag('youtubeKeyBaru');

        $dariEnv = trim((string) config('services.youtube.key', '')) !== '';

        session()->flash(
            'pesan',
            $dariEnv
                ? 'API key YouTube dari pengaturan dihapus. Key dari environment tetap dipakai.'
                : 'API key YouTube dihapus. Durasi video tidak akan tersinkron sampai key diisi kembali.'
        );
    }

    /**
     * @return array{status: string, pesan: string}
     */
    private function ujiKunciYoutube(string $kunci): array
    {
        try {
            $respons = Http::withHeaders(['Accept' => 'application/json'])
                ->connectTimeout(6)
                ->timeout(15)
                ->get('https://www.googleapis.com/youtube/v3/videos', [
                    'part' => 'id',
                    'id' => 'dQw4w9WgXcQ',
                    'key' => $kunci,
                ]);
        } catch (Throwable $e) {
            return [
                'status' => 'belum_terverifikasi',
                'pesan' => 'Key disimpan, tetapi belum dapat diverifikasi (kuota/jaringan).',
            ];
        }

        if ($respons->successful()) {
            return ['status' => 'valid', 'pesan' => ''];
        }

        $data = $respons->json();
        $alasan = '';
        $pesanApi = '';
        $statusApi = '';

        if (is_array($data)) {
            $alasan = (string) ($data['error']['errors'][0]['reason'] ?? $data['error']['details'][0]['reason'] ?? '');
            $pesanApi = (string) ($data['error']['message'] ?? '');
            $statusApi = (string) ($data['error']['status'] ?? '');
        }

        $gabungan = strtolower($alasan . ' ' . $pesanApi . ' ' . $statusApi);

        if (str_contains($gabungan, 'keyinvalid')
            || str_contains($gabungan, 'api_key_invalid')
            || str_contains($gabungan, 'invalid api key')
            || str_contains($gabungan, 'api key not valid')
        ) {
            return [
                'status' => 'invalid',
                'pesan' => 'API key YouTube ditolak (keyInvalid). Key lama tidak diubah.',
            ];
        }

        if (str_contains($gabungan, 'quota')
            || str_contains($gabungan, 'dailylimit')
            || str_contains($gabungan, 'ratelimit')
            || str_contains($gabungan, 'resource_exhausted')
        ) {
            return [
                'status' => 'belum_terverifikasi',
                'pesan' => 'Key disimpan, tetapi belum dapat diverifikasi (kuota/jaringan).',
            ];
        }

        return [
            'status' => 'belum_terverifikasi',
            'pesan' => 'Key disimpan, tetapi belum dapat diverifikasi (HTTP ' . $respons->status() . ').',
        ];
    }

    public function hapus(string $id): void
    {
        $sumber = VideoSumber::findOrFail($id);
        $tipe = $sumber->tipe_target;
        $label = $sumber->labelPlatform() . ' @' . $sumber->handle;

        DB::transaction(function () use ($sumber, $tipe) {
            // Tandai nonaktif lalu lepaskan relasi (meniru FK nullOnDelete;
            // SQLite tidak mendukung ADD CONSTRAINT saat ALTER).
            PortalVideo::query()
                ->where('sumber_id', $sumber->id)
                ->update(['status_aktif' => false, 'sumber_id' => null]);

            $sumber->delete();

            app(SinkronkanVideoSumber::class)->rapikanUrutan($tipe);
        });

        session()->flash('pesan', "Sumber {$label} dihapus. Video hasil sinkronnya dinonaktifkan, bukan dihapus.");
    }

    public function bukaManual(string $id): void
    {
        $this->manualUntukId = $id;
        $this->manualUrl = '';
        $this->manualDurasi = '';
        $this->resetErrorBag();
    }

    public function tutupManual(): void
    {
        $this->manualUntukId = null;
        $this->manualUrl = '';
        $this->manualDurasi = '';
    }

    public function simpanManual(): void
    {
        $sumber = $this->manualUntukId ? VideoSumber::find($this->manualUntukId) : null;

        if (!$sumber) {
            $this->addError('manualUrl', 'Sumber video tidak ditemukan.');

            return;
        }

        if ($sumber->platform !== 'tiktok') {
            $this->addError('manualUrl', 'Input URL manual hanya tersedia untuk sumber TikTok.');

            return;
        }

        $validasi = validator(
            ['manualUrl' => $this->manualUrl, 'manualDurasi' => $this->manualDurasi],
            [
                'manualUrl' => 'required|url|max:500',
                'manualDurasi' => ['nullable', 'string', 'regex:/^(?:\d{1,2}:\d{2}|\d{1,3}:\d{2}:\d{2})$/'],
            ],
            [
                'manualUrl.required' => 'URL video TikTok wajib diisi.',
                'manualUrl.url' => 'Format URL tidak valid.',
                'manualUrl.max' => 'URL maksimal 500 karakter.',
                'manualDurasi.regex' => 'Durasi harus berformat mm:ss atau h:mm:ss (contoh 04:32 atau 1:02:03).',
            ]
        );

        if ($validasi->fails()) {
            foreach ($validasi->errors()->get('manualUrl') as $pesan) {
                $this->addError('manualUrl', $pesan);
            }

            foreach ($validasi->errors()->get('manualDurasi') as $pesan) {
                $this->addError('manualDurasi', $pesan);
            }

            return;
        }

        $durasi = $this->normalisasiDurasiManual($this->manualDurasi);

        if (trim($this->manualDurasi) !== '' && $durasi === null) {
            $this->addError('manualDurasi', 'Durasi tidak valid: menit dan detik harus 00-59.');

            return;
        }

        $tiktok = app(TiktokVideoService::class);

        if (!$tiktok->urlVideoValid($this->manualUrl)) {
            $this->addError('manualUrl', 'URL harus berupa tautan video TikTok (https://www.tiktok.com/@akun/video/...).');

            return;
        }

        try {
            $metadata = $tiktok->ambilOembed($this->manualUrl);

            if ($metadata['video_id'] === '') {
                $this->addError('manualUrl', 'ID video tidak ditemukan pada URL tersebut.');

                return;
            }

            app(SinkronkanVideoSumber::class)->simpanManual($sumber, [
                'video_id' => $metadata['video_id'],
                'judul' => $metadata['judul'],
                'deskripsi' => $metadata['deskripsi'],
                'thumbnail' => $metadata['thumbnail'],
                'url' => $metadata['url'],
                'author' => $metadata['author'] !== '' ? $metadata['author'] : $sumber->handle,
                'durasi' => $durasi,
                'dipublikasikan_pada' => now(),
            ], $metadata['url']);
        } catch (VideoSumberException $e) {
            $this->addError('manualUrl', $e->getMessage());

            return;
        } catch (Throwable $e) {
            $this->addError('manualUrl', 'Video gagal disimpan. Silakan coba lagi.');

            return;
        }

        $this->tutupManual();
        session()->flash('pesan', 'Video TikTok berhasil ditambahkan ke ' . $sumber->labelTarget() . '.');
    }

    public function render()
    {
        $daftar = VideoSumber::query()
            ->withCount(['videos as jumlah_aktif' => fn ($q) => $q->where('status_aktif', true)])
            ->orderBy('platform')
            ->orderBy('dibuat_pada')
            ->get();

        $kunciPengaturan = trim((string) PengaturanSitus::ambil('youtube_api_key', ''));
        $kunciEnvironment = trim((string) config('services.youtube.key', ''));
        $kunciAktif = $kunciPengaturan !== '' ? $kunciPengaturan : $kunciEnvironment;

        // Hanya tampilkan mask; nilai penuh tidak pernah dikirim ke view/Livewire.
        $kunciMask = $kunciAktif === ''
            ? ''
            : (strlen($kunciAktif) >= 8
                ? str_repeat('•', 8) . substr($kunciAktif, -4)
                : str_repeat('•', 8));

        return view('livewire.backend.video.sumber-video-kelola', [
            'daftar' => $daftar,
            'totalSumber' => $daftar->count(),
            'totalVideoAktif' => PortalVideo::query()->aktif()->whereNotNull('sumber_id')->count(),
            'totalVideoManual' => PortalVideo::query()->aktif()->whereNull('sumber_id')->count(),
            'kunciMask' => $kunciMask,
            'kunciSumber' => $kunciPengaturan !== '' ? 'pengaturan' : ($kunciEnvironment !== '' ? 'environment' : 'belum'),
            'kunciDbTersimpan' => $kunciPengaturan !== '',
            'kunciDariEnv' => $kunciEnvironment !== '',
        ]);
    }

    private function normalisasiDurasiManual(string $nilai): ?string
    {
        $nilai = trim($nilai);

        if ($nilai === '') {
            return null;
        }

        $bagian = explode(':', $nilai);

        if (count($bagian) === 2) {
            [$menit, $detik] = array_map('intval', $bagian);

            if ($menit > 59 || $detik > 59) {
                return null;
            }

            return sprintf('%02d:%02d', $menit, $detik);
        }

        if (count($bagian) === 3) {
            [$jam, $menit, $detik] = array_map('intval', $bagian);

            if ($menit > 59 || $detik > 59) {
                return null;
            }

            $hasil = sprintf('%d:%02d:%02d', $jam, $menit, $detik);

            return strlen($hasil) <= 10 ? $hasil : null;
        }

        return null;
    }

    private function resetForm(): void
    {
        $this->editId = null;
        $this->platform = 'youtube';
        $this->handle = '';
        $this->tipe_target = 'spotlight';
        $this->channel_id = '';
        $this->aktif = true;
        $this->sinkron_otomatis = true;
    }
}