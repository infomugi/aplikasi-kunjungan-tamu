<?php

namespace App\Livewire\Backend\Laporan;

use App\Models\Content\Berita;
use App\Models\Content\LaporanKategori;
use App\Models\Content\LaporanWarga;
use App\Models\Content\WhatsappBot;
use App\Models\Content\WhatsappChat;
use App\Models\Content\WhatsappPesan;
use App\Models\Core\PengaturanSitus;
use App\Services\BeritaGeneratorService;
use App\Services\EvolutionWhatsappService;
use App\Services\OpenRouterService;
use App\Services\StorageService;
use App\Services\WhatsappBotService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Panel bot WhatsApp pada halaman Laporan Warga.
 *
 * Komponen bersarang (nested) — layout & title diwarisi dari LaporanKelola.
 */
class LaporanBotWhatsapp extends Component
{
    use WithPagination;

    /**
     * Pastikan setiap request Livewire (bukan hanya muat awal) tetap
     * melewati otorisasi modul Laporan.
     */
    public function boot(): void
    {
        $pengguna = auth()->user();

        $boleh = $pengguna !== null && (
            $pengguna->isSuperAdmin()
            || $pengguna->isEditorBerita()
            || $pengguna->punyaHakAkses('editor-berita')
        );

        abort_unless($boleh, 403);
    }

    public const SUB_TABS = [
        'percakapan' => ['label' => 'Percakapan', 'icon' => 'message-circle'],
        'marketing' => ['label' => 'Marketing', 'icon' => 'megaphone'],
        'pengaturan' => ['label' => 'Pengaturan Bot', 'icon' => 'settings-2'],
    ];

    public const STATUS = [
        'aktif'   => ['label' => 'Aktif', 'dot' => 'bg-emerald-500'],
        'selesai' => ['label' => 'Selesai', 'dot' => 'bg-sky-500'],
        'ditutup' => ['label' => 'Ditutup', 'dot' => 'bg-gray-400'],
    ];

    /** @var string Tab internal: percakapan|marketing|pengaturan */
    #[Url(as: 'sub')]
    public string $subTab = 'percakapan';

    // ===== Daftar percakapan =====
    public string $cari = '';
    public string $filterStatus = 'Semua';
    public string $filterBot = 'Semua';
    public int $perPage = 15;
    public ?string $chatTerpilih = null;

    // ===== Balasan manual =====
    public string $balasan = '';

    // ===== Pratinjau berita =====
    public ?array $pratinjauBerita = null;
    public ?string $pratinjauLaporanId = null;

    // ===== Status integrasi Evolution =====
    public string $wa_state = 'unknown';
    public string $wa_state_message = '';
    public string $wa_webhook_url = '';
    public string $wa_profil_nama = '';
    public string $wa_profil_nomor = '';
    public string $wa_profil_foto = '';

    // ===== Pengaturan bot =====
    public bool $wa_bot_aktif = false;

    /** Bot yang sedang disunting pada tab pengaturan. */
    public ?string $botTerpilih = null;
    public string $wa_bot_nama = '';
    public string $wa_bot_tipe = WhatsappBot::TIPE_LAPORAN;
    public string $wa_bot_kunci = '';
    public bool $wa_bot_aktif_bot = true;
    public string $wa_bot_pemicu = 'lapor';
    public string $wa_bot_sapaan = '';
    public string $wa_bot_system_prompt = '';
    public string $wa_bot_maks_riwayat = '16';
    public string $wa_bot_timeout_jam = '24';
    public string $wa_bot_model_chat = '';
    public string $wa_bot_model_resume = '';

    // ===== Pengaturan OpenRouter =====
    public string $openrouter_api_key = '';
    public bool $openrouter_key_tersimpan = false;
    public string $openrouter_model_chat = OpenRouterService::MODEL_CHAT_BAWAAN;
    public string $openrouter_model_resume = OpenRouterService::MODEL_RESUME_BAWAAN;
    public string $openrouter_temperature = '0.4';
    public string $openrouter_max_tokens_chat = '3200';
    public string $openrouter_max_tokens_resume = '4000';
    public string $uji_openrouter_status = '';
    public string $uji_openrouter_message = '';

    public function mount(): void
    {
        $this->muatPengaturan();

        // Parameter URL selalu dibatasi pada daftar nilai yang diizinkan (PRD §2.1).
        if (! array_key_exists($this->subTab, self::SUB_TABS)) {
            $this->subTab = 'percakapan';
        }

        // Deep link: /admin/laporan?tab=bot&chat={id}
        $chatDiminta = request()->query('chat');

        if (is_string($chatDiminta) && $chatDiminta !== '' && Str::isUuid($chatDiminta)) {
            $ada = WhatsappChat::query()->whereKey($chatDiminta)->exists();

            if ($ada) {
                $this->chatTerpilih = $chatDiminta;
                $this->subTab = 'percakapan';
            }
        }

        // Deep link marketing: /admin/laporan?tab=bot&sub=marketing&bagian=...&kampanye={uuid}.
        // Whitelist `bagian` ditegakkan MarketingPanel::mount() dan `kampanye`
        // oleh MarketingKampanye::mount(); keduanya menolak nilai di luar daftar.
    }

    protected function muatPengaturan(): void
    {
        $this->wa_bot_aktif = PengaturanSitus::ambil('wa_bot_aktif', '0') === '1';
        $this->wa_webhook_url = (string) (PengaturanSitus::ambil('evolution_webhook_url', '') ?: '');

        $infoWa = Cache::get('wa_instance_info');

        if (is_array($infoWa)) {
            $this->wa_profil_nama = (string) ($infoWa['nama_profil'] ?? '');
            $this->wa_profil_nomor = (string) ($infoWa['nomor'] ?? '');
            $this->wa_profil_foto = (string) ($infoWa['foto_profil'] ?? '');
        }

        $this->openrouter_api_key = '';
        $this->openrouter_key_tersimpan = filled(PengaturanSitus::ambil('openrouter_api_key'));
        $this->openrouter_model_chat = (string) (PengaturanSitus::ambil('openrouter_model_chat', '')
            ?: OpenRouterService::MODEL_CHAT_BAWAAN);
        $this->openrouter_model_resume = (string) (PengaturanSitus::ambil('openrouter_model_resume', '')
            ?: OpenRouterService::MODEL_RESUME_BAWAAN);
        $this->openrouter_temperature = (string) (PengaturanSitus::ambil('openrouter_temperature', '0.4') ?: '0.4');
        // Tampilkan nilai efektif: nilai lama yang di bawah minimum baru ikut naik.
        $openRouter = app(OpenRouterService::class);
        $this->openrouter_max_tokens_chat = (string) $openRouter->getMaxTokensChat();
        $this->openrouter_max_tokens_resume = (string) $openRouter->getMaxTokensResume();

        $this->muatBotTerpilih();
    }

    /**
     * Pastikan ada bot bawaan lalu muat bot yang sedang dipilih.
     */
    protected function muatBotTerpilih(): void
    {
        WhatsappBot::pastikanBawaan();

        $bot = $this->botTerpilih !== null
            ? WhatsappBot::query()->find($this->botTerpilih)
            : null;

        if ($bot === null) {
            $bot = WhatsappBot::query()->orderBy('urutan')->orderBy('nama')->first();
        }

        if ($bot === null) {
            return;
        }

        $this->botTerpilih = $bot->id;
        $this->wa_bot_nama = (string) $bot->nama;
        $this->wa_bot_tipe = (string) $bot->tipe;
        $this->wa_bot_kunci = (string) $bot->kunci;
        $this->wa_bot_aktif_bot = (bool) $bot->aktif;
        $this->wa_bot_pemicu = (string) ($bot->kata_pemicu ?: $bot->kunci);
        $this->wa_bot_sapaan = (string) ($bot->sapaan ?: '');
        $this->wa_bot_system_prompt = (string) ($bot->system_prompt ?: '');
        $this->wa_bot_maks_riwayat = (string) (int) $bot->maks_riwayat;
        $this->wa_bot_timeout_jam = (string) (int) $bot->timeout_jam;
        $this->wa_bot_model_chat = (string) ($bot->model_chat ?? '');
        $this->wa_bot_model_resume = (string) ($bot->model_resume ?? '');
    }

    /**
     * Pilih bot lain untuk disunting.
     */
    public function pilihBot(string $id): void
    {
        $ada = WhatsappBot::query()->whereKey($id)->exists();

        if (! $ada) {
            $this->flash('bot_error', 'Bot tidak ditemukan.');
            return;
        }

        $this->botTerpilih = $id;
        $this->muatBotTerpilih();
        $this->resetErrorBag();
    }

    /**
     * Tambah bot baru dengan kata pemicu unik.
     */
    public function tambahBot(string $tipe = WhatsappBot::TIPE_LAPORAN): void
    {
        if (! in_array($tipe, WhatsappBot::daftarTipe(), true)) {
            $tipe = WhatsappBot::TIPE_LAPORAN;
        }

        $dasar = WhatsappBot::kunciBawaan($tipe);
        $urutan = (int) WhatsappBot::query()->max('urutan') + 1;
        $nomor = 2;
        $kunci = $dasar . '-' . $nomor;
        $pemicu = $dasar . $nomor;

        while (WhatsappBot::query()->where('kunci', $kunci)->exists()) {
            $nomor++;
            $kunci = $dasar . '-' . $nomor;
            $pemicu = $dasar . $nomor;
        }

        while (WhatsappBot::query()->where('kata_pemicu', $pemicu)->exists()) {
            $nomor++;
            $pemicu = $dasar . $nomor;
        }

        $bawaan = WhatsappBot::bawaan($tipe);
        $nama = match ($tipe) {
            WhatsappBot::TIPE_BERITA => 'Bot Berita Tambahan',
            WhatsappBot::TIPE_SIARAN => 'Bot Siaran Pers Tambahan',
            default => 'Bot Lapor Tambahan',
        };

        $bot = WhatsappBot::create([
            'kunci' => $kunci,
            'nama' => $nama,
            'tipe' => $tipe,
            'aktif' => true,
            'kata_pemicu' => $pemicu,
            'sapaan' => (string) ($bawaan['sapaan'] ?? ''),
            'system_prompt' => (string) ($bawaan['system_prompt'] ?? ''),
            'model_chat' => null,
            'model_resume' => null,
            'maks_riwayat' => 16,
            'timeout_jam' => 24,
            'urutan' => $urutan,
        ]);

        $this->botTerpilih = $bot->id;
        $this->muatBotTerpilih();
        $this->flash('bot_sukses', 'Bot baru "' . $bot->nama . '" ditambahkan dengan kata pemicu "' . $pemicu . '".');
    }

    /**
     * Hapus bot yang belum memiliki percakapan.
     */
    public function hapusBot(): void
    {
        $bot = $this->botTerpilih !== null
            ? WhatsappBot::query()->find($this->botTerpilih)
            : null;

        if ($bot === null) {
            $this->flash('bot_error', 'Pilih bot terlebih dahulu.');
            return;
        }

        if (WhatsappBot::query()->count() <= 1) {
            $this->flash('bot_error', 'Minimal satu bot harus tetap ada.');
            return;
        }

        if ($bot->chats()->exists()) {
            $this->flash('bot_error', 'Bot "' . $bot->nama . '" sudah memiliki percakapan sehingga tidak dapat dihapus. Nonaktifkan saja bila tidak dipakai.');
            return;
        }

        $nama = $bot->nama;
        $bot->delete();

        $this->botTerpilih = null;
        $this->muatBotTerpilih();
        $this->flash('bot_sukses', 'Bot "' . $nama . '" dihapus.');
    }

    public function setSubTab(string $tab): void
    {
        if (!array_key_exists($tab, self::SUB_TABS)) {
            return;
        }

        $this->subTab = $tab;
        $this->resetErrorBag();
    }

    public function pilihChat(string $id): void
    {
        $this->chatTerpilih = $id;
        $this->balasan = '';
        $this->tutupPratinjau();
        $this->resetErrorBag();
        $this->dispatch('scroll-transkrip');
        $this->dispatch('pilih-chat');
    }

    public function tutupDetailChat(): void
    {
        $this->chatTerpilih = null;
        $this->balasan = '';
        $this->tutupPratinjau();
        $this->resetErrorBag();
        $this->dispatch('kembali-ke-daftar');
    }

    public function updatedCari(): void
    {
        $this->resetPage('halamanChat');
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage('halamanChat');
    }

    public function updatedFilterBot(): void
    {
        $this->resetPage('halamanChat');
    }

    public function updatedPerPage(): void
    {
        $this->resetPage('halamanChat');
    }

    public function resetFilterPercakapan(): void
    {
        $this->cari = '';
        $this->filterStatus = 'Semua';
        $this->filterBot = 'Semua';
        $this->resetPage('halamanChat');
    }

    public function muatUlangPercakapan(): void
    {
        $this->dispatch('scroll-transkrip');
    }

    /**
     * Kirim balasan manual dari admin ke kontak WhatsApp.
     */
    public function kirimBalasan(WhatsappBotService $bot): void
    {
        $this->validateOnly('balasan', [
            'balasan' => 'required|string|min:1|max:2000',
        ], [
            'balasan.required' => 'Tulis balasan terlebih dahulu.',
            'balasan.max'      => 'Balasan maksimal 2000 karakter.',
        ], [
            'balasan' => 'balasan',
        ]);

        $teks = trim($this->balasan);

        if ($teks === '') {
            $this->addError('balasan', 'Balasan tidak boleh kosong.');
            return;
        }

        $chat = $this->ambilChatTerpilih();

        if (!$chat) {
            $this->flash('bot_error', 'Pilih percakapan terlebih dahulu.');
            return;
        }

        if ($chat->status === 'ditutup') {
            $this->flash('bot_error', 'Percakapan sudah ditutup. Buka ulang atau mulai percakapan baru.');
            return;
        }

        try {
            $hasil = $bot->balasManual($chat, $teks);
        } catch (\Throwable $e) {
            $hasil = ['success' => false, 'message' => 'Gagal mengirim balasan. Periksa koneksi WhatsApp.'];
        }

        if ($hasil['success'] ?? false) {
            $this->balasan = '';
            $this->resetErrorBag('balasan');
            $this->dispatch('balasan-terkirim');
            $this->dispatch('scroll-transkrip');
            $this->flash('bot_sukses', $hasil['message'] ?? 'Balasan berhasil dikirim.');
        } else {
            $this->flash('bot_error', $hasil['message'] ?? 'Balasan gagal dikirim ke WhatsApp.');
        }
    }

    /**
     * Aktifkan / nonaktifkan bot AI untuk percakapan terpilih.
     */
    public function toggleBot(): void
    {
        $chat = $this->ambilChatTerpilih();

        if (!$chat) {
            $this->flash('bot_error', 'Pilih percakapan terlebih dahulu.');
            return;
        }

        $chat->update(['bot_aktif' => !$chat->bot_aktif]);

        $this->flash(
            'bot_sukses',
            $chat->bot_aktif
                ? 'Bot diaktifkan untuk ' . $this->namaKontak($chat) . '.'
                : 'Bot dinonaktifkan untuk ' . $this->namaKontak($chat) . '.'
        );
    }

    /**
     * Tutup percakapan agar tidak lagi diproses bot.
     */
    public function tutupChat(): void
    {
        $chat = $this->ambilChatTerpilih();

        if (!$chat) {
            $this->flash('bot_error', 'Pilih percakapan terlebih dahulu.');
            return;
        }

        if ($chat->status === 'ditutup') {
            $this->flash('bot_error', 'Percakapan ini sudah berstatus ditutup.');
            return;
        }

        $chat->update(['status' => 'ditutup', 'bot_aktif' => false]);

        $this->flash('bot_sukses', 'Percakapan ' . $this->namaKontak($chat) . ' ditutup.');
    }

    /**
     * Buka kembali percakapan yang sudah ditutup agar bisa dibalas manual.
     * Bot tetap nonaktif sampai admin mengaktifkannya sendiri.
     */
    public function bukaChat(): void
    {
        $chat = $this->ambilChatTerpilih();

        if (!$chat) {
            $this->flash('bot_error', 'Pilih percakapan terlebih dahulu.');
            return;
        }

        if ($chat->status !== 'ditutup') {
            $this->flash('bot_error', 'Percakapan ini masih aktif.');
            return;
        }

        $chat->update([
            'status' => 'aktif',
            'bot_aktif' => false,
        ]);

        $this->flash('bot_sukses', 'Percakapan ' . $this->namaKontak($chat) . ' dibuka kembali. Aktifkan bot bila perlu.');
    }

    /**
     * Ubah percakapan menjadi laporan warga.
     */
    public function buatLaporan(WhatsappBotService $bot): void
    {
        $chat = $this->ambilChatTerpilih();

        if (!$chat) {
            $this->flash('bot_error', 'Pilih percakapan terlebih dahulu.');
            return;
        }

        if ($chat->laporan_id) {
            $this->flash('bot_error', 'Percakapan ini sudah tertaut ke laporan.');
            return;
        }

        try {
            $hasil = $bot->buatLaporanDariChat($chat, $chat->bot);
        } catch (\Throwable $e) {
            $hasil = ['success' => false, 'message' => 'Gagal membuat laporan dari percakapan ini.'];
        }

        if ($hasil['success'] ?? false) {
            $this->flash('bot_sukses', $hasil['message'] ?? 'Laporan berhasil dibuat dari percakapan WhatsApp.');
        } else {
            $this->flash('bot_error', $hasil['message'] ?? 'Gagal membuat laporan dari percakapan ini.');
        }
    }

    /**
     * Buat draf berita dari percakapan bot berita (5W+1H).
     */
    public function buatBerita(WhatsappBotService $bot): void
    {
        $chat = $this->ambilChatTerpilih();

        if (! $chat) {
            $this->flash('bot_error', 'Pilih percakapan terlebih dahulu.');
            return;
        }

        if ($chat->berita_id) {
            $this->flash('bot_error', 'Percakapan ini sudah tertaut ke draf berita.');
            return;
        }

        if ($chat->laporan_id) {
            $this->flash('bot_error', 'Percakapan ini adalah percakapan laporan. Gunakan tombol pratinjau berita dari laporan.');
            return;
        }

        try {
            $hasil = $bot->buatBeritaDariChat($chat, $chat->bot);
        } catch (\Throwable $e) {
            $hasil = ['success' => false, 'message' => 'Gagal membuat draf berita dari percakapan ini.'];
        }

        if ($hasil['success'] ?? false) {
            $this->flash('bot_sukses', $hasil['message'] ?? 'Draf berita berhasil dibuat.');
        } else {
            $this->flash('bot_error', $hasil['message'] ?? 'Gagal membuat draf berita dari percakapan ini.');
        }
    }

    /**
     * Terbitkan siaran pers dari panel admin (setara konfirmasi di WhatsApp).
     */
    public function publishSiaran(WhatsappBotService $bot): void
    {
        $chat = $this->ambilChatTerpilih();

        if (! $chat) {
            $this->flash('bot_error', 'Pilih percakapan terlebih dahulu.');
            return;
        }

        if (! ($chat->bot?->adalahSiaran())) {
            $this->flash('bot_error', 'Percakapan ini bukan percakapan bot siaran pers.');
            return;
        }

        try {
            $hasil = $bot->terbitkanSiaranPers($chat);
        } catch (\Throwable $e) {
            $hasil = ['success' => false, 'message' => 'Gagal menerbitkan siaran pers dari percakapan ini.', 'berita' => null];
        }

        $berita = $hasil['berita'] ?? null;

        if (! ($hasil['success'] ?? false) || ! $berita instanceof Berita) {
            $this->flash('bot_error', $hasil['message'] ?? 'Gagal menerbitkan siaran pers dari percakapan ini.');
            return;
        }

        $this->flash(
            'bot_sukses',
            ($hasil['message'] ?? 'Siaran pers berhasil diterbitkan.')
            . ' URL publik: ' . route('berita.detail', $berita->slug)
        );
    }

    /**
     * Susun pratinjau berita dari laporan tertaut tanpa menyimpan ke menu Berita.
     */
    public function generateBerita(BeritaGeneratorService $generator): void
    {
        $chat = $this->ambilChatTerpilih();

        if (!$chat) {
            $this->flash('bot_error', 'Pilih percakapan terlebih dahulu.');
            return;
        }

        $laporan = $chat->laporan_id ? LaporanWarga::find($chat->laporan_id) : null;

        if (!$laporan) {
            $this->flash('bot_error', 'Percakapan ini belum tertaut ke laporan warga.');
            return;
        }

        try {
            $hasil = $generator->pratinjau($laporan);
        } catch (\Throwable $e) {
            $hasil = ['success' => false, 'message' => 'Gagal menyusun pratinjau berita dari laporan ini.', 'pratinjau' => null];
        }

        if (!($hasil['success'] ?? false) || !is_array($hasil['pratinjau'] ?? null)) {
            $this->flash('bot_error', $hasil['message'] ?? 'Gagal menyusun pratinjau berita dari laporan ini.');
            return;
        }

        $this->pratinjauBerita = $hasil['pratinjau'];
        $this->pratinjauLaporanId = $laporan->id;
        $this->flash('bot_sukses', $hasil['message'] ?? 'Pratinjau berita siap diperiksa.');
    }

    /**
     * Kirim pratinjau yang sudah diperiksa ke menu Berita sebagai draf.
     */
    public function kirimKeBerita(BeritaGeneratorService $generator): void
    {
        if ($this->pratinjauBerita === null || $this->pratinjauLaporanId === null) {
            $this->flash('bot_error', 'Belum ada pratinjau berita untuk dikirim.');
            return;
        }

        $laporan = LaporanWarga::find($this->pratinjauLaporanId);

        if (!$laporan) {
            $this->flash('bot_error', 'Laporan sumber pratinjau tidak ditemukan.');
            $this->tutupPratinjau();
            return;
        }

        try {
            $hasil = $generator->simpanDraf($laporan, $this->pratinjauBerita);
        } catch (\Throwable $e) {
            $hasil = ['success' => false, 'message' => 'Gagal mengirim berita ke menu Berita.', 'berita' => null];
        }

        $berita = $hasil['berita'] ?? null;

        if (!($hasil['success'] ?? false) || !$berita instanceof Berita) {
            $this->flash('bot_error', $hasil['message'] ?? 'Gagal mengirim berita ke menu Berita.');
            return;
        }

        $this->tutupPratinjau();
        session()->flash('pesan', $hasil['message'] ?? 'Berita berhasil dikirim ke menu Berita.');
        $this->redirect(route('admin.berita'), navigate: true);
    }

    public function tutupPratinjau(): void
    {
        $this->pratinjauBerita = null;
        $this->pratinjauLaporanId = null;
    }

    /**
     * Simpan seluruh pengaturan bot WhatsApp & OpenRouter.
     */
    public function simpanPengaturan(): void
    {
        $bot = $this->botTerpilih !== null ? WhatsappBot::query()->find($this->botTerpilih) : null;

        if ($bot === null) {
            $this->flash('bot_error', 'Pilih bot yang ingin disimpan terlebih dahulu.');
            return;
        }

        $this->wa_bot_nama = trim($this->wa_bot_nama);
        $this->wa_bot_pemicu = trim($this->wa_bot_pemicu);
        $this->wa_bot_system_prompt = trim($this->wa_bot_system_prompt);
        $this->wa_bot_model_chat = trim($this->wa_bot_model_chat);
        $this->wa_bot_model_resume = trim($this->wa_bot_model_resume);

        $this->validate([
            'wa_bot_nama'           => 'required|string|max:100',
            'wa_bot_pemicu'         => [
                'required', 'string', 'max:30',
                Rule::unique('portal_wa_bot', 'kata_pemicu')->ignore($bot->id),
            ],
            'wa_bot_sapaan'         => 'nullable|string|max:2000',
            'wa_bot_system_prompt'  => 'required|string|min:80|max:20000',
            'wa_bot_maks_riwayat'   => 'required|integer|min:4|max:40',
            'wa_bot_timeout_jam'    => 'required|integer|min:1|max:168',
            'wa_bot_model_chat'     => 'nullable|string|max:150',
            'wa_bot_model_resume'   => 'nullable|string|max:150',
            'wa_webhook_url'        => 'nullable|url|max:255',
            'openrouter_model_chat'  => 'required|string|max:150',
            'openrouter_model_resume' => 'required|string|max:150',
            'openrouter_temperature' => 'required|numeric|min:0|max:1.5',
            'openrouter_max_tokens_chat' => 'required|integer|min:3200|max:8000',
            'openrouter_max_tokens_resume' => 'required|integer|min:4000|max:8000',
            'openrouter_api_key'    => 'nullable|string|max:255',
        ], [
            'wa_bot_nama.required'            => 'Nama bot wajib diisi.',
            'wa_bot_pemicu.required'          => 'Kata pemicu wajib diisi.',
            'wa_bot_pemicu.unique'            => 'Kata pemicu sudah dipakai bot lain. Gunakan kata lain.',
            'wa_bot_system_prompt.required'   => 'System prompt wajib diisi.',
            'wa_bot_system_prompt.min'        => 'System prompt minimal 80 karakter.',
            'wa_bot_maks_riwayat.min'         => 'Riwayat chat minimal 4 pesan.',
            'wa_bot_maks_riwayat.max'         => 'Riwayat chat maksimal 40 pesan.',
            'wa_bot_timeout_jam.min'          => 'Timeout minimal 1 jam.',
            'wa_bot_timeout_jam.max'          => 'Timeout maksimal 168 jam.',
            'wa_webhook_url.url'              => 'URL webhook harus berupa URL lengkap (https://...).',
            'openrouter_model_chat.required'  => 'Model chat wajib diisi.',
            'openrouter_model_resume.required' => 'Model resume wajib diisi.',
            'openrouter_temperature.numeric'  => 'Temperature harus berupa angka.',
            'openrouter_temperature.max'      => 'Temperature maksimal 1.5.',
            'openrouter_max_tokens_chat.min'  => 'Max token chat minimal 3200 agar JSON tidak terpotong oleh token penalaran model.',
            'openrouter_max_tokens_chat.max'  => 'Max token chat maksimal 8000.',
            'openrouter_max_tokens_resume.min' => 'Max token resume minimal 4000 agar naskah berita tidak terpotong oleh token penalaran model.',
            'openrouter_max_tokens_resume.max' => 'Max token resume maksimal 8000.',
        ]);

        $bot->forceFill([
            'nama'          => $this->wa_bot_nama,
            'kata_pemicu'   => $this->wa_bot_pemicu,
            'aktif'         => $this->wa_bot_aktif_bot,
            'sapaan'        => (string) $this->wa_bot_sapaan,
            'system_prompt' => $this->wa_bot_system_prompt,
            'model_chat'    => $this->wa_bot_model_chat !== '' ? $this->wa_bot_model_chat : null,
            'model_resume'  => $this->wa_bot_model_resume !== '' ? $this->wa_bot_model_resume : null,
            'maks_riwayat'  => (int) $this->wa_bot_maks_riwayat,
            'timeout_jam'   => (int) $this->wa_bot_timeout_jam,
        ])->save();

        $pasanganGlobal = [
            'wa_bot_aktif'          => $this->wa_bot_aktif ? '1' : '0',
            'evolution_webhook_url' => trim($this->wa_webhook_url),
        ];

        $pasanganOpenRouter = [
            'openrouter_model_chat'   => trim($this->openrouter_model_chat),
            'openrouter_model_resume' => trim($this->openrouter_model_resume),
            'openrouter_temperature'  => (string) (float) $this->openrouter_temperature,
            'openrouter_max_tokens_chat' => (string) ((int) $this->openrouter_max_tokens_chat),
            'openrouter_max_tokens_resume' => (string) ((int) $this->openrouter_max_tokens_resume),
        ];

        // API key hanya ditimpa jika admin mengisi nilai baru.
        if (trim($this->openrouter_api_key) !== '') {
            $pasanganOpenRouter['openrouter_api_key'] = trim($this->openrouter_api_key);
        }

        foreach ($pasanganGlobal as $kunci => $nilai) {
            PengaturanSitus::simpan($kunci, $nilai, WhatsappBotService::GRUP_PENGATURAN);
        }

        foreach ($pasanganOpenRouter as $kunci => $nilai) {
            PengaturanSitus::simpan($kunci, $nilai, WhatsappBotService::GRUP_OPENROUTER);
        }

        // Buat token webhook sekali agar endpoint tidak dapat dipicu pihak lain.
        if (empty(PengaturanSitus::ambil('wa_bot_webhook_token'))) {
            PengaturanSitus::simpan('wa_bot_webhook_token', Str::random(48), WhatsappBotService::GRUP_PENGATURAN);
        }

        $this->openrouter_api_key = '';
        $this->openrouter_key_tersimpan = filled(PengaturanSitus::ambil('openrouter_api_key'));

        $this->flash('bot_sukses', 'Pengaturan bot "' . $bot->nama . '" berhasil disimpan.');
    }

    /**
     * Uji koneksi OpenRouter dengan prompt singkat.
     */
    public function ujiOpenRouter(OpenRouterService $openRouter): void
    {
        $this->uji_openrouter_status = '';
        $this->uji_openrouter_message = '';

        $bot = $this->botTerpilih !== null ? WhatsappBot::query()->find($this->botTerpilih) : null;

        $modelChat = trim($this->wa_bot_model_chat)
            ?: (trim($this->openrouter_model_chat) ?: $openRouter->getModelChat());
        $modelResume = trim($this->wa_bot_model_resume)
            ?: (trim($this->openrouter_model_resume) ?: $openRouter->getModelResume());

        $awalan = $bot !== null ? 'Bot ' . $bot->nama . ' — ' : '';

        $pengujian = [
            $awalan . 'Chat (' . $modelChat . ')' => [
                'model' => $modelChat,
                'prompt' => 'Balas dengan satu baris singkat dalam bahasa Indonesia: koneksi chat berhasil.',
            ],
            $awalan . 'Resume (' . $modelResume . ')' => [
                'model' => $modelResume,
                'prompt' => 'Balas dengan satu baris singkat dalam bahasa Indonesia: koneksi resume berhasil.',
            ],
        ];

        $baris = [];
        $gagal = false;

        foreach ($pengujian as $label => $uji) {
            $opsi = [
                'model' => $uji['model'],
                'max_tokens' => OpenRouterService::MAX_TOKENS_CHAT_MINIMUM,
                'temperature' => 0,
            ];

            try {
                $hasil = $openRouter->chat(
                    [
                        ['role' => 'user', 'content' => $uji['prompt']],
                    ],
                    $opsi
                );

                // Model reasoning bisa menghabiskan jatah token untuk penalaran
                // internal; ulangi sekali dengan jatah maksimum sebelum gagal.
                if (($hasil['success'] ?? false) !== true
                    && ($hasil['finish_reason'] ?? null) === 'length'
                    && str_contains((string) ($hasil['message'] ?? ''), 'Max Tokens')
                ) {
                    $hasil = $openRouter->chat(
                        [
                            ['role' => 'user', 'content' => $uji['prompt']],
                        ],
                        array_merge($opsi, ['max_tokens' => OpenRouterService::MAX_TOKENS_MAKSIMUM])
                    );
                }
            } catch (\Throwable $e) {
                $hasil = ['success' => false, 'message' => 'Tidak dapat menghubungi layanan OpenRouter.'];
            }

            if ($hasil['success'] ?? false) {
                $baris[] = $label . ': berhasil — '
                    . Str::limit(trim((string) ($hasil['content'] ?? '-')), 120);
            } else {
                $gagal = true;
                $baris[] = $label . ': gagal — '
                    . Str::limit((string) ($hasil['message'] ?? 'Periksa API key, model, dan koneksi server.'), 160);
            }
        }

        $this->uji_openrouter_status = $gagal ? 'error' : 'success';
        $this->uji_openrouter_message = implode("\n", $baris);
    }

    /**
     * Cek status koneksi instance Evolution API.
     */
    public function cekKoneksiWa(): void
    {
        $evolution = app(EvolutionWhatsappService::class);
        $hasil = $evolution->getConnectionState();

        $this->wa_state = strtolower((string) ($hasil['state'] ?? 'error'));
        $this->wa_state_message = (string) ($hasil['message'] ?? '');

        $info = $evolution->getInstanceInfo();

        if ($info['success'] ?? false) {
            $data = is_array($info['data'] ?? null) ? $info['data'] : [];

            $this->wa_profil_nama = (string) ($data['nama_profil'] ?? '');
            $this->wa_profil_nomor = (string) ($data['nomor'] ?? '');
            $this->wa_profil_foto = (string) ($data['foto_profil'] ?? '');

            Cache::put('wa_instance_info', $data, now()->addHour());
        }

        $akun = $this->wa_profil_nomor !== ''
            ? ' Akun: ' . ($this->wa_profil_nama !== '' ? $this->wa_profil_nama . ' (' : '')
                . '+' . $this->wa_profil_nomor
                . ($this->wa_profil_nama !== '' ? ')' : '') . '.'
            : '';

        if ($this->wa_state === 'open') {
            $this->flash('bot_sukses', 'Instance WhatsApp terhubung dan siap memproses pesan.' . $akun);
        } else {
            $this->flash('bot_error', 'Instance WhatsApp belum terhubung (status: ' . $this->wa_state . ').'
                . ($this->wa_state_message !== '' ? ' ' . $this->wa_state_message : '') . $akun);
        }
    }

    /**
     * Sinkronkan URL webhook portal ke Evolution API.
     */
    public function sinkronkanWebhook(): void
    {
        $this->validateOnly('wa_webhook_url', [
            'wa_webhook_url' => 'nullable|url|max:255',
        ], [
            'wa_webhook_url.url' => 'URL webhook harus berupa URL lengkap (https://...).',
        ]);

        $url = $this->webhookUrlDenganToken();

        if ($this->hostLokal($url) && ! $this->hostLokal(app(EvolutionWhatsappService::class)->getBaseUrl())) {
            $this->flash('bot_error', 'URL webhook masih mengarah ke localhost/.test sehingga tidak dapat dipanggil server Evolution. Isi URL publik/tunnel terlebih dahulu.');
            return;
        }

        if (trim($this->wa_webhook_url) !== '') {
            PengaturanSitus::simpan('evolution_webhook_url', trim($this->wa_webhook_url), WhatsappBotService::GRUP_PENGATURAN);
        }

        $hasil = app(EvolutionWhatsappService::class)->setWebhook($url);

        if ($hasil['success'] ?? false) {
            $urlTampil = $this->maskToken($url);
            $this->wa_state_message = 'Webhook aktif: ' . $urlTampil;
            $this->flash('bot_sukses', 'Webhook berhasil disinkronkan ke ' . $urlTampil . '.');
        } else {
            $this->flash('bot_error', 'Gagal menyinkronkan webhook: ' . ($hasil['message'] ?? 'Periksa URL dan API key Evolution.'));
        }
    }

    /**
     * Sembunyikan token webhook saat URL ditampilkan di panel admin.
     */
    protected function maskToken(string $url): string
    {
        return (string) preg_replace('/([?&]token=)[^&]*/', '$1••••••', $url);
    }

    /**
     * Apakah host URL mengarah ke alamat lokal.
     */
    protected function hostLokal(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host === 'localhost'
            || $host === '127.0.0.1'
            || $host === '::1'
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local');
    }

    /**
     * URL webhook portal beserta token keamanan (bila sudah dibuat).
     */
    protected function webhookUrlDenganToken(): string
    {
        $url = trim($this->wa_webhook_url);

        if ($url === '') {
            $url = (string) (PengaturanSitus::ambil('evolution_webhook_url') ?: url('/api/webhook/whatsapp'));
        }

        $token = (string) PengaturanSitus::ambil('wa_bot_webhook_token', '');

        if ($token !== '' && !str_contains($url, 'token=')) {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'token=' . urlencode($token);
        }

        return $url;
    }

    protected function ambilChatTerpilih(): ?WhatsappChat
    {
        if (!$this->chatTerpilih) {
            return null;
        }

        return WhatsappChat::query()->find($this->chatTerpilih);
    }

    protected function namaKontak(WhatsappChat $chat): string
    {
        return (string) ($chat->nama_kontak ?: $chat->push_name ?: $chat->nomor_whatsapp);
    }

    protected function flash(string $kunci, string $pesan): void
    {
        session()->flash($kunci, $pesan);
    }

    public function render()
    {
        $daftarBot = WhatsappBot::query()->orderBy('urutan')->orderBy('nama')->get();

        $chatList = WhatsappChat::query()
            ->with([
                'laporan',
                'berita',
                'bot',
                'pesanTerakhir',
            ])
            ->when(array_key_exists($this->filterStatus, self::STATUS), fn ($query) => $query->where('status', $this->filterStatus))
            ->when($this->filterBot !== 'Semua' && $this->filterBot !== '', fn ($query) => $query->where('bot_id', $this->filterBot))
            ->when($this->cari !== '', function ($query) {
                $cari = '%' . $this->cari . '%';

                $query->where(fn ($sub) => $sub
                    ->where('nomor_whatsapp', 'like', $cari)
                    ->orWhere('nama_kontak', 'like', $cari)
                    ->orWhere('push_name', 'like', $cari)
                    ->orWhereHas('laporan', fn ($laporan) => $laporan
                        ->where('judul', 'like', $cari)
                        ->orWhere('nomor_laporan', 'like', $cari))
                    ->orWhereHas('berita', fn ($berita) => $berita->where('judul', 'like', $cari)));
            })
            ->orderByDesc('terakhir_pesan_pada')
            ->paginate($this->perPage, pageName: 'halamanChat');

        $statusCounts = WhatsappChat::query()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $chatAktif = $this->chatTerpilih
            ? WhatsappChat::query()->with(['laporan', 'berita', 'bot'])->find($this->chatTerpilih)
            : null;

        $daftarPesan = $chatAktif
            ? WhatsappPesan::query()
                ->where('chat_id', $chatAktif->id)
                ->orderBy('dibuat_pada')
                ->orderBy('id')
                ->get()
            : collect();

        $siaranInfo = null;

        if ($chatAktif !== null && $chatAktif->bot?->adalahSiaran()) {
            $pratinjau = app(WhatsappBotService::class)->pratinjauSiaran($chatAktif);
            $storage = app(StorageService::class);

            $pratinjau['galeri'] = array_map(static function (string $path) use ($storage): array {
                return [
                    'path' => $path,
                    'url' => $storage->getTemporaryUrl($path, 10080) ?? $path,
                ];
            }, $pratinjau['foto']);

            $pratinjau['status_label'] = match ($pratinjau['tahap']) {
                'naskah' => 'Naskah diterima, menunggu gambar/konfirmasi',
                'konfirmasi' => 'Menunggu konfirmasi dari kontak',
                'siap_publish' => 'Siap diterbitkan',
                'terbit' => 'Sudah diterbitkan',
                default => $pratinjau['jumlah_karakter'] > 0 ? 'Naskah diterima' : 'Menunggu naskah',
            };

            $siaranInfo = $pratinjau;
        }

        return view('livewire.backend.laporan.laporan-bot-whatsapp', [
            'chatList'      => $chatList,
            'chatAktif'     => $chatAktif,
            'daftarPesan'   => $daftarPesan,
            'siaranInfo'    => $siaranInfo,
            'statusCounts'  => $statusCounts,
            'totalChat'     => (int) $statusCounts->sum(),
            'daftarBot'     => $daftarBot,
            'kategoriList'  => LaporanKategori::query()->orderBy('urutan')->orderBy('nama_kategori')->pluck('nama_kategori')->all(),
            'waInstance'    => PengaturanSitus::ambil('evolution_instance_name', config('services.evolution.instance', 'kormi-notif')),
            'waBaseUrl'     => PengaturanSitus::ambil('evolution_api_url', config('services.evolution.url', 'http://localhost:8080')),
            'waWebhookUrl'  => $this->maskToken($this->webhookUrlDenganToken()),
            'waWebhookTerakhir' => Cache::get('wa_webhook_terakhir'),
        ]);
    }
}
