<?php

namespace App\Livewire\Backend\Pengaturan;

use App\Models\Core\PengaturanSitus;
use App\Services\EvolutionWhatsappService;
use App\Services\OpenRouterService;
use App\Services\StorageService;
use App\Support\BlokBeranda;
use App\Support\BlokSisi;
use App\Support\BlokTampilan;
use App\Support\PenyimpananSitus;
use App\Support\RedaksiNilaiPengaturan;
use App\Support\SeoSitus;
use App\Support\TautanPublik;
use Composer\InstalledVersions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Pengaturan Situs - CMS Starterkit')]
class PengaturanKelola extends Component
{
    use WithFileUploads;

    /**
     * Daftar kunci kredensial yang nilainya tidak pernah meninggalkan server
     * (PARAH-1b) beserta kelompok penyimpanan dan label untuk flash/UX. Aksi
     * `hapusKredensial()` hanya menerima kunci yang ada pada daftar ini.
     *
     * @var array<string, array{kelompok: string, label: string}>
     */
    public const KREDENSIAL = [
        'evolution_api_key' => ['kelompok' => 'whatsapp', 'label' => 'Evolution API Key'],
        'openrouter_api_key' => ['kelompok' => 'openrouter', 'label' => 'OpenRouter API Key'],
        'storage_key' => ['kelompok' => PenyimpananSitus::KELOMPOK, 'label' => 'Access Key ID'],
        'storage_secret' => ['kelompok' => PenyimpananSitus::KELOMPOK, 'label' => 'Secret Access Key'],
        SeoSitus::KUNCI_ANALYTICS_GA4_ID => ['kelompok' => SeoSitus::KELOMPOK_ANALYTICS, 'label' => 'Measurement ID GA4'],
    ];

    /**
     * Tab yang sedang dibuka. Fase 6: navigasi jadi tiga tingkat (grup fungsi ->
     * tab -> sub-tab). Grup TIDAK disimpan sebagai state: selalu diturunkan dari
     * `tabAktif` lewat peta `$grupNav` di Blade, sehingga tidak ada prop baru yang
     * ikut membesar di `wire:snapshot`. Sub-tab murni Alpine di klien.
     *
     * `?tab=` dipakai untuk deep-link/berbagi tautan; nilainya divalidasi terhadap
     * self::TAB_SAH (lihat mount) supaya tab palsu tidak menghasilkan halaman kosong.
     */
    #[Url(as: 'tab', except: 'umum')]
    public string $tabAktif = 'umum';

    /**
     * Daftar tab sah = kunci pemetaan navigasi di
     * `resources/views/livewire/backend/pengaturan/pengaturan-kelola.blade.php`
     * (`$grupNav`). WAJIB tetap sinkron: tambah/buka tab baru di dua tempat ini.
     */
    public const TAB_SAH = [
        'umum', 'branding', 'kontak', 'sosmed',
        'landing', 'beranda', 'sisi', 'rilis',
        'seo', 'pwa', 'analytics',
        'penyimpanan', 'whatsapp', 'ai',
    ];

    public array $versiSistem = [];

    // WhatsApp Evolution API Integration
    public string $evolution_api_url = '';

    /** Secret: kolom tulis-saja, nilai tersimpan tidak pernah dimuat ke properti. */
    public string $evolution_api_key = '';

    public bool $evolution_key_tersimpan = false;

    public string $evolution_key_topeng = '';

    public string $evolution_instance_name = '';

    /**
     * URL webhook Evolution — NILAI BERTITIK-TITIK di properti publik ini.
     *
     * Kolom ini memang boleh memuat `?token=<wa_bot_webhook_token>` (token
     * inbound yang divalidasi `WhatsappWebhookController`), jadi properti ini
     * TIDAK boleh memuat nilai penuh: apa pun yang ada di sini ikut terkirim di
     * `wire:snapshot` dan body `livewire/update`.
     *
     * Fase 5c menutup residu D-19: yang dimuat adalah
     * `RedaksiNilaiPengaturan::samarkanNilai()` (`…?token=PHDlCNwP****`), dan
     * nilai penuh hanya disusun di server:
     *  - `simpan()`/`sinkronkanWebhook()` memulihkan token tersimpan lewat
     *    `pulihkanNilaiBertopeng()` (simpan tanpa edit = token tidak berubah);
     *  - `salinWebhook()` adalah aksi eksplisit super-admin untuk menampilkan &
     *    menyalin URL lengkap (baru setelah diklik).
     * Lihat `docs/PRD-favicon-seo-pwa-analytics.md` D-25.
     */
    public string $evolution_webhook_url = '';

    public string $wa_connection_state = 'unknown';

    public ?string $wa_qr_code = null;

    public ?string $wa_pairing_code = null;

    public string $wa_status_message = '';

    public string $wa_test_nomor = '';

    public string $wa_test_pesan = 'Halo! Ini adalah pesan uji coba dari Starterkit Portal menggunakan Evolution API WhatsApp.';

    public string $wa_selected_template = 'custom';

    public bool $wa_is_loading = false;

    public bool $wa_auto_refresh = true;

    // Integrasi AI - OpenRouter
    /** Secret: kolom tulis-saja (FR-AN-1 pola yang sama). */
    public string $openrouter_api_key = '';

    public bool $openrouter_key_tersimpan = false;

    public string $openrouter_key_topeng = '';

    public string $openrouter_model_berita = '';

    public array $daftarModelAi = [];

    public string $ai_uji_status = '';

    public string $ai_uji_message = '';

    // Penyimpanan S3 / MinIO dinamis
    public string $storage_disk_aktif = 'minio';

    public string $storage_endpoint = '';

    public string $storage_bucket = '';

    /** Secret: kolom tulis-saja, tidak dimuat dari DB maupun config. */
    public string $storage_key = '';

    /** Secret: kolom tulis-saja, tidak dimuat dari DB maupun config. */
    public string $storage_secret = '';

    public string $storage_region = '';

    public string $storage_url = '';

    public string $storage_path_style = '';

    public string $storage_visibility = '';

    public bool $storage_key_tersimpan = false;

    public string $storage_key_topeng = '';

    public bool $storage_secret_tersimpan = false;

    /** Ringkasan disk aktif untuk status panel; `key` sudah disamarkan (PARAH-1b). */
    public array $nilaiAktifDisk = [];

    public array $daftarDiskStorage = [];

    public string $storage_uji_status = '';

    public string $storage_uji_message = '';

    public array $opsiLabelDisk = [
        'minio' => ['label' => 'MinIO / S3-compatible', 'desc' => 'Bawaan starterkit (bedasdata, bucket privat + signed URL)'],
        's3' => ['label' => 'AWS S3', 'desc' => 'Amazon S3 atau endpoint yang kompatibel dengan AWS'],
        'supabase' => ['label' => 'Supabase Storage', 'desc' => 'Endpoint S3 /storage/v1/s3 milik project Supabase'],
        'local' => ['label' => 'Disk Lokal Privat', 'desc' => 'storage/app/private, tanpa storage eksternal'],
        'public' => ['label' => 'Disk Lokal Publik', 'desc' => 'storage/app/public, dilayani lewat /storage'],
    ];

    // Umum & Profil
    public string $nama_situs = '';

    public string $tagline_situs = '';

    public string $deskripsi_situs = '';

    public string $alamat_kantor = '';

    public string $gmaps_embed = '';

    public bool $tampilkan_frontend = true;

    public bool $izinkan_registrasi = false;

    // Blok Video Beranda
    public bool $beranda_blok_spotlight_aktif = true;

    public bool $beranda_blok_shorts_aktif = true;

    // Strip "TERKINI" di topbar portal (App\Support\BlokTampilan)
    public bool $tampilan_ticker_terkini_aktif = true;

    // Widget sidebar portal (App\Support\BlokSisi) — satu saklar per kartu,
    // menyangkut semua varian serumpun di /berita, beranda, dan halaman detail.
    public bool $sisi_widget_trending_aktif = true;

    public bool $sisi_widget_terpopuler_aktif = true;

    public bool $sisi_widget_wilayah_aktif = true;

    public bool $sisi_widget_lapor_aktif = true;

    // Kontak
    public string $email_kontak = '';

    public string $nomor_telepon = '';

    public string $nomor_whatsapp = '';

    public string $jam_operasional = '';

    // Media Sosial
    public string $instagram = '';

    public string $facebook = '';

    public string $youtube = '';

    public string $tiktok = '';

    public string $website_kormi_pusat = '';

    public string $website_kormi_jabar = '';

    // Logo & Branding
    public string $logo_path = '';

    public $uploadLogo = null;

    public string $favicon_path = '';

    public $uploadFavicon = null;

    public string $warna_tema_admin = 'blue';

    // Tema Layout Admin Panel
    public string $tema_layout_admin = 'basic';

    public array $opsiTemaLayout = [
        'basic' => [
            'label' => 'Tema Basic',
            'versi' => 'Default',
            'desc' => 'Layout bawaan starterkit: sidebar gelap kolapsibel, navigasi aksen gradient, topbar mobile, dan dock navigasi bawah.',
            'preview' => 'basic',
        ],
        'hostinger' => [
            'label' => 'Tema Hostinger',
            'versi' => 'hPanel',
            'desc' => 'Clone hPanel: topbar gelap 54px, frame rounded, sidebar terang 236px, floating quick search, toast, dan tipografi Inter.',
            'preview' => 'hostinger',
        ],
    ];

    // Pilihan Tema Warna Admin Panel
    public array $opsiWarnaTema = [
        'hostinger' => [
            'label' => 'Ungu Hostinger (Default hPanel)',
            'kode' => '#673DE6',
            'aksen' => '#8B72F0',
            'desc' => 'Palet bawaan tema Hostinger, dapat diganti warna lain',
        ],
        'blue' => [
            'label' => 'Biru (Default IDDS)',
            'kode' => '#0049B8',
            'aksen' => '#1F93FF',
            'desc' => 'Tema resmi identitas INA Digital & KORMI',
        ],
        'emerald' => [
            'label' => 'Hijau Emerald',
            'kode' => '#059669',
            'aksen' => '#10B981',
            'desc' => 'Nuansa segar, alam, dan olahraga kebugaran',
        ],
        'red' => [
            'label' => 'Merah Crimson',
            'kode' => '#DC2626',
            'aksen' => '#EF4444',
            'desc' => 'Semangat membara, tegas, dan berenergi tinggi',
        ],
        'indigo' => [
            'label' => 'Ungu Indigo',
            'kode' => '#4F46E5',
            'aksen' => '#6366F1',
            'desc' => 'Modern, elegan, dan teknologi berkelas',
        ],
        'amber' => [
            'label' => 'Kuning Amber / Gold',
            'kode' => '#D97706',
            'aksen' => '#F59E0B',
            'desc' => 'Hangat, dinamis, ceria, dan prestisius',
        ],
        'slate' => [
            'label' => 'Dark Slate / Monokrom',
            'kode' => '#334155',
            'aksen' => '#64748B',
            'desc' => 'Minimalis, tenang, netral, dan profesional',
        ],
    ];

    // ===== SEO (FR-SEO-1, kelompok `seo`) =====
    public string $seo_title_default = '';

    public string $seo_title_suffix = '';

    public string $seo_description_default = '';

    public string $seo_og_image_path = '';

    public $uploadSeoOgImage = null;

    public string $seo_og_image_width = '';

    public string $seo_og_image_height = '';

    public string $seo_twitter_handle = '';

    public string $seo_robots_default = '';

    public bool $seo_indexing = true;

    public string $seo_webmaster_google = '';

    public string $seo_webmaster_bing = '';

    public string $seo_webmaster_yandex = '';

    public string $seo_jsonld_publisher_logo = '';

    public $uploadSeoPublisherLogo = null;

    public bool $seo_hreflang = true;

    public bool $seo_sitemap_aktif = true;

    public string $seo_sitemap_maks = '';

    public bool $seo_feed_aktif = true;

    public bool $seo_landing_meta_inject = false;

    // ===== Branding tambahan: Apple Touch Icon (FR-FV-5) =====
    public string $apple_touch_icon_path = '';

    public $uploadAppleIcon = null;

    // ===== PWA (FR-PWA-1, kelompok `pwa`) =====
    public bool $pwa_enabled = false;

    public string $pwa_name = '';

    public string $pwa_short_name = '';

    public string $pwa_description = '';

    public string $pwa_start_url = '';

    public string $pwa_display = 'standalone';

    public string $pwa_theme_color = '';

    public string $pwa_background_color = '';

    public string $pwa_icon_192_path = '';

    public $uploadPwaIcon192 = null;

    public string $pwa_icon_512_path = '';

    public $uploadPwaIcon512 = null;

    public string $pwa_icon_maskable_path = '';

    public $uploadPwaIconMaskable = null;

    public string $pwa_offline_page = '';

    public string $pwa_sw_cache_version = 'v1';

    public bool $pwa_ios_meta = true;

    public bool $pwa_install_prompt = true;

    public array $opsiPwaDisplay = [
        'standalone' => 'Standalone (aplikasi mandiri)',
        'fullscreen' => 'Fullscreen (layar penuh)',
        'minimal-ui' => 'Minimal UI',
        'browser' => 'Browser (tab biasa)',
    ];

    // ===== Analytics / GA4 (FR-AN-1, kelompok `analytics`) =====
    public bool $analytics_enabled = false;

    /** Nilai secret: tidak pernah dimuat balik ke properti form (FR-AN-1). */
    public string $analytics_ga4_id = '';

    public bool $analytics_ga4_tersimpan = false;

    public string $analytics_ga4_topeng = '';

    public bool $analytics_ga4_send_page_view = true;

    public bool $analytics_anonymize_ip = true;

    public bool $analytics_respect_dnt = true;

    public bool $analytics_consent_mode = false;

    // Halaman Depan: news = portal berita, landing = HTML kustom
    public string $mode_halaman_depan = 'news';

    public string $landing_html = '';

    protected function rules(): array
    {
        return [
            'nama_situs' => 'required|string|max:200',
            'tagline_situs' => 'nullable|string|max:255',
            'deskripsi_situs' => 'nullable|string|max:1000',
            'alamat_kantor' => 'nullable|string|max:500',
            'gmaps_embed' => 'nullable|string|max:2000',
            'tampilkan_frontend' => 'boolean',
            'izinkan_registrasi' => 'boolean',
            'beranda_blok_spotlight_aktif' => 'boolean',
            'beranda_blok_shorts_aktif' => 'boolean',
            BlokTampilan::TICKER => 'boolean',
            BlokSisi::TRENDING => 'boolean',
            BlokSisi::TERPOPULER => 'boolean',
            BlokSisi::WILAYAH => 'boolean',
            BlokSisi::LAPOR => 'boolean',
            'email_kontak' => 'nullable|email|max:100',
            'nomor_telepon' => 'nullable|string|max:25',
            'nomor_whatsapp' => 'nullable|string|max:25',
            'jam_operasional' => 'nullable|string|max:100',
            'instagram' => 'nullable|string|max:200',
            'facebook' => 'nullable|string|max:200',
            'youtube' => 'nullable|string|max:200',
            'tiktok' => 'nullable|string|max:200',
            'website_kormi_pusat' => 'nullable|string|max:200',
            'website_kormi_jabar' => 'nullable|string|max:200',
            'uploadLogo' => 'nullable|file|extensions:jpg,jpeg,png,webp,svg|max:5120',
            'uploadFavicon' => 'nullable|file|extensions:ico,png,jpg,jpeg,webp,svg|max:2048',
            'warna_tema_admin' => 'required|string|in:hostinger,blue,emerald,red,indigo,amber,slate',
            'tema_layout_admin' => 'required|string|in:basic,hostinger',

            'mode_halaman_depan' => 'required|string|in:news,landing',
            'landing_html' => 'nullable|string',

            'evolution_api_url' => 'nullable|string|max:255',
            'evolution_api_key' => 'nullable|string|max:255',
            'evolution_instance_name' => 'nullable|string|max:100',
            'evolution_webhook_url' => 'nullable|string|max:255',

            // SEO
            'seo_title_default' => 'nullable|string|max:200',
            'seo_title_suffix' => 'nullable|string|max:120',
            'seo_description_default' => 'nullable|string|max:320',
            'uploadSeoOgImage' => 'nullable|file|extensions:jpg,jpeg,png,webp|max:3072',
            'seo_og_image_width' => 'nullable|integer|min:16|max:4096',
            'seo_og_image_height' => 'nullable|integer|min:16|max:4096',
            'seo_twitter_handle' => ['nullable', 'string', 'regex:/^@?[A-Za-z0-9_.]{1,15}$/'],
            'seo_robots_default' => 'nullable|string|max:160',
            'seo_indexing' => 'boolean',
            'seo_webmaster_google' => ['nullable', 'string', 'regex:/^[A-Za-z0-9=_\-+.]{4,160}$/'],
            'seo_webmaster_bing' => ['nullable', 'string', 'regex:/^[A-Za-z0-9=_\-+.]{4,160}$/'],
            'seo_webmaster_yandex' => ['nullable', 'string', 'regex:/^[A-Za-z0-9=_\-+.]{4,160}$/'],
            'uploadSeoPublisherLogo' => 'nullable|file|extensions:jpg,jpeg,png,webp,svg|max:2048',
            'seo_hreflang' => 'boolean',
            'seo_sitemap_aktif' => 'boolean',
            'seo_sitemap_maks' => 'nullable|integer|min:1|max:100000',
            'seo_feed_aktif' => 'boolean',
            'seo_landing_meta_inject' => 'boolean',

            // Branding tambahan
            'uploadAppleIcon' => 'nullable|file|extensions:png,jpg,jpeg,webp,svg|max:2048',

            // PWA
            'pwa_enabled' => 'boolean',
            'pwa_name' => 'nullable|string|max:200',
            'pwa_short_name' => 'nullable|string|max:20',
            'pwa_description' => 'nullable|string|max:320',
            'pwa_start_url' => ['nullable', 'string', 'regex:/^\/[A-Za-z0-9\-_.\/]*$/'],
            'pwa_display' => 'required|string|in:standalone,fullscreen,minimal-ui,browser',
            'pwa_theme_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'pwa_background_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'uploadPwaIcon192' => 'nullable|file|extensions:png,jpg,jpeg,webp|max:1024',
            'uploadPwaIcon512' => 'nullable|file|extensions:png,jpg,jpeg,webp|max:1024',
            'uploadPwaIconMaskable' => 'nullable|file|extensions:png,jpg,jpeg,webp|max:1024',
            'pwa_offline_page' => ['nullable', 'string', 'regex:/^\/[A-Za-z0-9\-_.\/]*$/'],
            'pwa_ios_meta' => 'boolean',
            'pwa_install_prompt' => 'boolean',

            // Analytics
            'analytics_enabled' => 'boolean',
            'analytics_ga4_id' => ['nullable', 'string', 'regex:'.SeoSitus::POLA_GA4],
            'analytics_ga4_send_page_view' => 'boolean',
            'analytics_anonymize_ip' => 'boolean',
            'analytics_respect_dnt' => 'boolean',
            'analytics_consent_mode' => 'boolean',

            'openrouter_api_key' => 'nullable|string|max:255',
            'openrouter_model_berita' => 'required|string|max:150',

            'storage_disk_aktif' => ['required', 'string', Rule::in(PenyimpananSitus::daftarDisk())],
            'storage_endpoint' => 'nullable|url|max:255',
            'storage_bucket' => 'nullable|string|max:120',
            'storage_key' => 'nullable|string|max:255',
            'storage_secret' => 'nullable|string|max:512',
            'storage_region' => 'nullable|string|max:60',
            'storage_url' => 'nullable|url|max:255',
            'storage_path_style' => ['nullable', Rule::in(['', '0', '1'])],
            'storage_visibility' => ['nullable', Rule::in(['', 'private', 'public'])],
        ];
    }

    protected $messages = [
        'openrouter_api_key.string' => 'API key OpenRouter harus berupa teks.',
        'openrouter_api_key.max' => 'API key OpenRouter maksimal 255 karakter.',
        'openrouter_model_berita.required' => 'Model AI untuk berita wajib dipilih.',
        'openrouter_model_berita.string' => 'Model AI untuk berita tidak valid.',
        'openrouter_model_berita.max' => 'Model AI untuk berita maksimal 150 karakter.',
        'storage_disk_aktif.required' => 'Disk penyimpanan aktif wajib dipilih.',
        'storage_disk_aktif.in' => 'Disk penyimpanan aktif tidak terdaftar pada config filesystems.',
        'storage_endpoint.max' => 'Endpoint penyimpanan maksimal 255 karakter.',
        'storage_endpoint.url' => 'Endpoint penyimpanan harus URL lengkap, contoh: https://bedasdataapi.bandungkab.go.id',
        'storage_bucket.max' => 'Nama bucket maksimal 120 karakter.',
        'storage_key.max' => 'Access key maksimal 255 karakter.',
        'storage_secret.max' => 'Secret key maksimal 512 karakter.',
        'storage_region.max' => 'Region maksimal 60 karakter.',
        'storage_url.max' => 'Public base URL maksimal 255 karakter.',
        'storage_url.url' => 'Public base URL harus URL lengkap, contoh: https://bedasdata.bandungkab.go.id',
        'storage_path_style.in' => 'Mode path-style hanya boleh "Ikuti bawaan", "Aktif", atau "Nonaktif".',
        'storage_visibility.in' => 'Privasi objek hanya boleh "private" atau "public".',

        // SEO
        'seo_title_default.max' => 'Judul bawaan maksimal 200 karakter.',
        'seo_title_suffix.max' => 'Sufiks judul maksimal 120 karakter.',
        'seo_description_default.max' => 'Deskripsi bawaan maksimal 320 karakter supaya tidak terpotong di hasil pencarian.',
        'uploadSeoOgImage.image' => 'Berkas gambar OG harus berupa gambar.',
        'uploadSeoOgImage.extensions' => 'Gambar OG hanya boleh JPG, PNG, atau WEBP.',
        'uploadSeoOgImage.max' => 'Gambar OG maksimal 3 MB.',
        'seo_og_image_width.integer' => 'Lebar gambar OG harus berupa angka piksel.',
        'seo_og_image_width.min' => 'Lebar gambar OG minimal 16 piksel.',
        'seo_og_image_width.max' => 'Lebar gambar OG maksimal 4096 piksel.',
        'seo_og_image_height.integer' => 'Tinggi gambar OG harus berupa angka piksel.',
        'seo_og_image_height.min' => 'Tinggi gambar OG minimal 16 piksel.',
        'seo_og_image_height.max' => 'Tinggi gambar OG maksimal 4096 piksel.',
        'seo_twitter_handle.regex' => 'Username Twitter hanya boleh huruf, angka, titik, garis bawah, tanpa spasi (maksimal 15 karakter).',
        'seo_robots_default.max' => 'Nilai robots bawaan maksimal 160 karakter.',
        'seo_webmaster_google.regex' => 'Kode verifikasi Google Search Console tidak dikenali — salin persis nilai atribut content-nya.',
        'seo_webmaster_bing.regex' => 'Kode verifikasi Bing Webmaster Tools tidak dikenali — salin persis nilai atribut content-nya.',
        'seo_webmaster_yandex.regex' => 'Kode verifikasi Yandex Webmaster tidak dikenali — salin persis nilai atribut content-nya.',
        'uploadSeoPublisherLogo.extensions' => 'Logo penerbit hanya boleh JPG, PNG, WEBP, atau SVG.',
        'uploadSeoPublisherLogo.max' => 'Logo penerbit maksimal 2 MB.',
        'seo_sitemap_maks.integer' => 'Batas entri sitemap harus berupa angka.',
        'seo_sitemap_maks.min' => 'Batas entri sitemap minimal 1 URL.',
        'seo_sitemap_maks.max' => 'Batas entri sitemap maksimal 100.000 URL.',

        // Branding
        'uploadAppleIcon.image' => 'Apple Touch Icon harus berupa gambar.',
        'uploadAppleIcon.max' => 'Apple Touch Icon maksimal 2 MB.',

        // PWA
        'pwa_name.max' => 'Nama aplikasi maksimal 200 karakter.',
        'pwa_short_name.max' => 'Nama singkat maksimal 20 karakter (disarankan 12 agar tidak terpotong di launcher).',
        'pwa_description.max' => 'Deskripsi aplikasi maksimal 320 karakter.',
        'pwa_start_url.regex' => 'URL awal harus path relatif yang dimulai dengan tanda "/" (contoh: /).',
        'pwa_display.in' => 'Mode tampilan hanya boleh Standalone, Fullscreen, Minimal UI, atau Browser.',
        'pwa_theme_color.regex' => 'Warna tema harus format heksadesimal 6 digit, contoh: #13522D.',
        'pwa_background_color.regex' => 'Warna latar harus format heksadesimal 6 digit, contoh: #FFFFFF.',
        'uploadPwaIcon192.image' => 'Ikon 192px harus berupa gambar.',
        'uploadPwaIcon192.max' => 'Ikon 192px maksimal 1 MB.',
        'uploadPwaIcon512.image' => 'Ikon 512px harus berupa gambar.',
        'uploadPwaIcon512.max' => 'Ikon 512px maksimal 1 MB.',
        'uploadPwaIconMaskable.image' => 'Ikon maskable harus berupa gambar.',
        'uploadPwaIconMaskable.max' => 'Ikon maskable maksimal 1 MB.',
        'pwa_offline_page.regex' => 'Halaman offline harus path relatif yang dimulai dengan tanda "/" (contoh: /offline).',

        // Analytics
        'analytics_ga4_id.regex' => 'Measurement ID GA4 tidak valid. Format yang benar diawali "G-" lalu 4 karakter atau lebih, contoh: G-ABCD1234.',
        'analytics_ga4_id.max' => 'Measurement ID GA4 maksimal 64 karakter.',
    ];

    /**
     * Titik pagarian tunggal komponen ini.
     *
     * Rute halaman sudah memakai `peran:super-admin` (routes/backend.php), tetapi
     * endpoint Livewire (`/livewire/{id}/update`) tidak melewati rute tersebut:
     * siapa pun yang memegang snapshot komponen — hasil replay dari halaman lain,
     * salinan dari log, atau sesi peran lain — bisa memanggil aksi di sini.
     * Livewire menjalankan hook `boot` pada mount maupun hydrate
     * (SupportLifecycleHooks), sehingga guard ini menutup render halaman,
     * sinkronisasi properti, unggah berkas, dan seluruh aksi tanpa terkecuali.
     */
    public function boot(): void
    {
        $this->pastikanSuperAdmin();
    }

    /**
     * Tolak pemanggil anonim dan peran selain Super Administrator.
     * Mengikuti preseden App\Http\Middleware\CekPeran (jangan bikin sistem izin baru).
     */
    protected function pastikanSuperAdmin(): void
    {
        $user = auth()->user();

        if (! $user) {
            abort(403, 'Akses ditolak. Silakan masuk sebagai Super Administrator untuk membuka modul Pengaturan Situs.');
        }

        if (! method_exists($user, 'isSuperAdmin') || ! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak. Peran akun Anda ('.($user->peran?->nama_peran ?? 'Pengguna').') tidak memiliki izin untuk mengakses modul ini.');
        }
    }

    public function mount(): void
    {
        // `?tab=` datang dari klien: tab yang tidak dikenal dikembalikan ke tab
        // awal, kalau tidak seluruh panel `@if($tabAktif === ...)` tidak ada yang
        // cocok dan halaman terlihat kosong.
        if (!in_array($this->tabAktif, self::TAB_SAH, true)) {
            $this->tabAktif = 'umum';
        }

        // WhatsApp Evolution API — API key adalah secret: jangan pernah memuat
        // nilainya ke properti, snapshot Livewire ikut mengirimkannya ke klien.
        $this->evolution_api_url = PengaturanSitus::ambil('evolution_api_url', config('services.evolution.url', 'http://localhost:8080'));
        $this->evolution_instance_name = PengaturanSitus::ambil('evolution_instance_name', config('services.evolution.instance', 'kormi-notif'));
        // Fase 5c: jangan pernah memuat nilai penuh (token inbound) ke properti
        // publik. Nilai penuh disusun kembali di server saat simpan/salin.
        $this->evolution_webhook_url = RedaksiNilaiPengaturan::samarkanNilai(
            (string) PengaturanSitus::ambil('evolution_webhook_url', url('/api/webhook/whatsapp'))
        );
        $this->isiStatusEvolution();

        $this->nama_situs = PengaturanSitus::ambil('nama_situs', 'Starterkit CMS');
        $this->tagline_situs = PengaturanSitus::ambil('tagline_situs', 'Modern, Fast, and Scalable Web Portal');
        $this->deskripsi_situs = PengaturanSitus::ambil('deskripsi_situs', 'Solusi platform CMS modern berbasis Laravel 11 dan Livewire 3 untuk pengelolaan portal organisasi, lembaga, dan publikasi digital terpadu.');
        $this->alamat_kantor = PengaturanSitus::ambil('alamat_kantor', '');
        $this->gmaps_embed = PengaturanSitus::ambil('gmaps_embed', '');
        $this->tampilkan_frontend = filter_var(PengaturanSitus::ambil('tampilkan_frontend', '1'), FILTER_VALIDATE_BOOLEAN);
        $this->izinkan_registrasi = filter_var(PengaturanSitus::ambil('izinkan_registrasi', '0'), FILTER_VALIDATE_BOOLEAN);

        // Blok Video Beranda (baris tidak ada = ON, hanya literal '0' yang mematikan).
        $this->beranda_blok_spotlight_aktif = BlokBeranda::spotlightAktif();
        $this->beranda_blok_shorts_aktif = BlokBeranda::shortsAktif();

        // Strip TERKINI + widget sidebar (semantik sama: baris absen = ON).
        $this->tampilan_ticker_terkini_aktif = BlokTampilan::tickerAktif();
        $this->sisi_widget_trending_aktif = BlokSisi::trendingAktif();
        $this->sisi_widget_terpopuler_aktif = BlokSisi::terpopulerAktif();
        $this->sisi_widget_wilayah_aktif = BlokSisi::wilayahAktif();
        $this->sisi_widget_lapor_aktif = BlokSisi::laporAktif();

        $this->email_kontak = PengaturanSitus::ambil('email_kontak', 'admin@starterkit-cms.test');
        $this->nomor_telepon = PengaturanSitus::ambil('nomor_telepon', '+62 812-3456-7890');
        $this->nomor_whatsapp = PengaturanSitus::ambil('nomor_whatsapp', '+62 812-3456-7890');
        $this->jam_operasional = PengaturanSitus::ambil('jam_operasional', 'Senin - Jumat: 08.00 - 17.00 WIB');

        $this->instagram = PengaturanSitus::ambil('instagram', 'https://instagram.com');
        $this->facebook = PengaturanSitus::ambil('facebook', 'https://facebook.com');
        $this->youtube = PengaturanSitus::ambil('youtube', 'https://youtube.com');
        $this->tiktok = PengaturanSitus::ambil('tiktok', '');
        $this->website_kormi_pusat = PengaturanSitus::ambil('website_kormi_pusat', '');
        $this->website_kormi_jabar = PengaturanSitus::ambil('website_kormi_jabar', '');

        $this->logo_path = PengaturanSitus::ambil('logo_path', '');
        $this->favicon_path = PengaturanSitus::ambil('favicon_path', '');
        $this->apple_touch_icon_path = PengaturanSitus::ambil(SeoSitus::KUNCI_APPLE_ICON, '');
        $this->warna_tema_admin = PengaturanSitus::ambil('warna_tema_admin', 'blue');
        $this->tema_layout_admin = PengaturanSitus::ambil('tema_layout_admin', 'basic');

        // Halaman Depan
        $this->mode_halaman_depan = PengaturanSitus::ambil('mode_halaman_depan', 'news') === 'landing' ? 'landing' : 'news';
        $this->landing_html = (string) PengaturanSitus::ambil('landing_html', '');

        // Integrasi AI (OpenRouter) - jangan pernah memuat nilai API key ke properti
        $this->isiStatusOpenRouter();
        $this->openrouter_model_berita = trim((string) PengaturanSitus::ambil('openrouter_model_berita', ''));

        if ($this->openrouter_model_berita === '') {
            $this->openrouter_model_berita = app(OpenRouterService::class)->getModelBerita();
        }

        $this->daftarModelAi = OpenRouterService::DAFTAR_MODEL_BAWAAN;

        if ($this->openrouter_model_berita !== ''
            && ! array_key_exists($this->openrouter_model_berita, $this->daftarModelAi)
        ) {
            $this->daftarModelAi[$this->openrouter_model_berita] = $this->openrouter_model_berita;
        }

        // SEO — nilai teks kosong berarti "ikut bawaan helper", gerbang mengikuti
        // semantik baris tidak ada = ON kecuali dinyatakan '0'.
        foreach ([
            SeoSitus::KUNCI_SEO_TITLE_DEFAULT,
            SeoSitus::KUNCI_SEO_TITLE_SUFFIX,
            SeoSitus::KUNCI_SEO_DESCRIPTION,
            SeoSitus::KUNCI_SEO_OG_IMAGE,
            SeoSitus::KUNCI_SEO_OG_WIDTH,
            SeoSitus::KUNCI_SEO_OG_HEIGHT,
            SeoSitus::KUNCI_SEO_TWITTER_HANDLE,
            SeoSitus::KUNCI_SEO_ROBOTS,
            SeoSitus::KUNCI_SEO_WEBMASTER_GOOGLE,
            SeoSitus::KUNCI_SEO_WEBMASTER_BING,
            SeoSitus::KUNCI_SEO_WEBMASTER_YANDEX,
            SeoSitus::KUNCI_SEO_PUBLISHER_LOGO,
            SeoSitus::KUNCI_SEO_SITEMAP_MAKS,
        ] as $kunci) {
            $this->{$kunci} = (string) PengaturanSitus::ambil($kunci, '');
        }

        $this->seo_indexing = SeoSitus::gerbang(SeoSitus::KUNCI_SEO_INDEXING, true);
        $this->seo_hreflang = SeoSitus::gerbang(SeoSitus::KUNCI_SEO_HREFLANG, true);
        $this->seo_sitemap_aktif = SeoSitus::gerbang(SeoSitus::KUNCI_SEO_SITEMAP, true);
        $this->seo_feed_aktif = SeoSitus::gerbang(SeoSitus::KUNCI_SEO_FEED, true);
        $this->seo_landing_meta_inject = SeoSitus::gerbangOptIn(SeoSitus::KUNCI_SEO_LANDING_INJECT);

        // PWA
        $this->pwa_enabled = SeoSitus::gerbangOptIn(SeoSitus::KUNCI_PWA_ENABLED);

        foreach ([
            SeoSitus::KUNCI_PWA_NAME,
            SeoSitus::KUNCI_PWA_SHORT_NAME,
            SeoSitus::KUNCI_PWA_DESCRIPTION,
            SeoSitus::KUNCI_PWA_START_URL,
            SeoSitus::KUNCI_PWA_THEME_COLOR,
            SeoSitus::KUNCI_PWA_BACKGROUND_COLOR,
            SeoSitus::KUNCI_PWA_ICON_192,
            SeoSitus::KUNCI_PWA_ICON_512,
            SeoSitus::KUNCI_PWA_ICON_MASKABLE,
            SeoSitus::KUNCI_PWA_OFFLINE_PAGE,
        ] as $kunci) {
            $this->{$kunci} = (string) PengaturanSitus::ambil($kunci, '');
        }

        $this->pwa_display = (string) PengaturanSitus::ambil(SeoSitus::KUNCI_PWA_DISPLAY, 'standalone');

        if (! array_key_exists($this->pwa_display, $this->opsiPwaDisplay)) {
            $this->pwa_display = 'standalone';
        }

        $this->pwa_ios_meta = SeoSitus::gerbang(SeoSitus::KUNCI_PWA_IOS_META, true);
        $this->pwa_install_prompt = SeoSitus::gerbang(SeoSitus::KUNCI_PWA_INSTALL_PROMPT, true);
        $this->pwa_sw_cache_version = SeoSitus::cacheVersion();

        // Analytics — measurement ID diperlakukan sebagai secret: tidak dimuat balik,
        // hanya status + versi tersembunyi yang ditampilkan (FR-AN-1).
        $this->analytics_enabled = SeoSitus::gerbangOptIn(SeoSitus::KUNCI_ANALYTICS_ENABLED);
        $this->analytics_ga4_send_page_view = SeoSitus::gerbang(SeoSitus::KUNCI_ANALYTICS_PAGE_VIEW, true);
        $this->analytics_anonymize_ip = SeoSitus::gerbang(SeoSitus::KUNCI_ANALYTICS_ANONYMIZE, true);
        $this->analytics_respect_dnt = SeoSitus::gerbang(SeoSitus::KUNCI_ANALYTICS_DNT, true);
        $this->analytics_consent_mode = SeoSitus::gerbang(SeoSitus::KUNCI_ANALYTICS_CONSENT, false);
        $this->isiStatusGa4();

        $this->muatPengaturanPenyimpanan();
    }

    /**
     * Muat kredensial penyimpanan dari DB. Nilai kosong berarti masih ikut .env,
     * sehingga kolom diisi placeholder nilai aktif, bukan nilai tersimpan.
     */
    private function muatPengaturanPenyimpanan(): void
    {
        $db = PenyimpananSitus::dariDatabase();
        $daftar = PenyimpananSitus::daftarDisk();

        $this->daftarDiskStorage = [];
        foreach ($daftar as $disk) {
            $this->daftarDiskStorage[$disk] = $this->opsiLabelDisk[$disk]['label'] ?? ucfirst($disk);
        }

        $aktif = $db['storage_disk_aktif'] ?? '';
        if (! in_array($aktif, $daftar, true)) {
            $aktif = (string) config('filesystems.default', 'minio');
        }

        $this->storage_disk_aktif = $aktif;

        foreach (['storage_endpoint', 'storage_bucket', 'storage_region', 'storage_url', 'storage_path_style', 'storage_visibility'] as $kunci) {
            $this->{$kunci} = $db[$kunci] ?? '';
        }

        // Access key & secret tidak dimuat ke properti (PARAH-1b): status saja.
        $this->storage_key = '';
        $this->storage_secret = '';
        $this->isiStatusPenyimpanan($aktif);
    }

    /**
     * Status kredensial penyimpanan untuk klien: flag ada/tidak + nilai tersembunyi.
     * Nilai efektif mencakup overlay DB dan .env, sama seperti klien S3 memakainya.
     */
    private function isiStatusPenyimpanan(?string $disk = null): void
    {
        $this->nilaiAktifDisk = $this->ringkasTampil($disk);
        $this->storage_key_tersimpan = (bool) ($this->nilaiAktifDisk['punya_key'] ?? false);
        $this->storage_key_topeng = (string) ($this->nilaiAktifDisk['key'] ?? '');
        $this->storage_secret_tersimpan = (bool) ($this->nilaiAktifDisk['punya_secret'] ?? false);
    }

    /**
     * Ringkasan disk siap-tayang. `PenyimpananSitus::ringkas()` mengembalikan nilai
     * mentah config (access key ikut), jadi disamarkan di sini sebelum masuk properti
     * yang dikirim pada snapshot Livewire (PARAH-1b).
     *
     * @return array<string, mixed>
     */
    private function ringkasTampil(?string $disk = null): array
    {
        $ringkas = PenyimpananSitus::ringkas($disk);
        $kunci = trim((string) ($ringkas['key'] ?? ''));

        $ringkas['key'] = $this->samarkan($kunci);
        $ringkas['punya_key'] = $kunci !== '';

        return $ringkas;
    }

    public function updatedStorageDiskAktif(string $value): void
    {
        $this->isiStatusPenyimpanan($value);
        $this->storage_uji_status = '';
        $this->storage_uji_message = '';
    }

    public function updatedTemaLayoutAdmin(string $value): void
    {
        if ($value === 'hostinger' && $this->warna_tema_admin === 'blue') {
            $this->warna_tema_admin = 'hostinger';
        }
    }

    public function setTab(string $tab): void
    {
        // Same whitelist as mount(): `setTab` dipanggil dari tombol nav DAN dari
        // lompat-hasil pencarian Blade, jadi inputnya tidak boleh dipercaya.
        if (!in_array($tab, self::TAB_SAH, true)) {
            $tab = 'umum';
        }

        $this->tabAktif = $tab;

        if ($tab === 'whatsapp' && $this->wa_connection_state === 'unknown') {
            $this->cekStatusWa();
        }

        if ($tab === 'rilis' && empty($this->versiSistem)) {
            $this->versiSistem = $this->kumpulkanInformasiRilis();
        }
    }

    public function simpan(): void
    {
        // boot() menutup setiap request Livewire; guard eksplisit ini menjaga agar
        // pemanggilan langsung di luar siklus request juga tidak bisa menulis (PARAH-1a).
        $this->pastikanSuperAdmin();

        $this->validate();

        // Overlay dipasang lebih dulu agar aset yang diunggah pada simpanan yang sama
        // masuk ke disk aktif terbaru; aset lama dihapus dari disk sebelumnya.
        $diskSebelum = (string) config('filesystems.default', '');
        $this->simpanPengaturanPenyimpanan();

        $storage = app(StorageService::class);

        if ($this->uploadLogo) {
            if (! empty($this->logo_path)) {
                $this->hapusAsetLama($this->logo_path, $diskSebelum);
            }
            $this->logo_path = $storage->uploadGambar($this->uploadLogo, 'pengaturan');
            $this->uploadLogo = null;
        }

        if ($this->uploadFavicon) {
            if (! empty($this->favicon_path)) {
                $this->hapusAsetLama($this->favicon_path, $diskSebelum);
            }
            $this->favicon_path = $storage->uploadGambar($this->uploadFavicon, 'pengaturan');
            $this->uploadFavicon = null;
        }

        // Aset SEO/PWA memakai pola yang sama: unggahan baru menggantikan berkas lama
        // di disk sebelumnya agar tidak menjadi yatim.
        foreach ([
            'uploadAppleIcon' => 'apple_touch_icon_path',
            'uploadSeoOgImage' => 'seo_og_image_path',
            'uploadSeoPublisherLogo' => 'seo_jsonld_publisher_logo',
            'uploadPwaIcon192' => 'pwa_icon_192_path',
            'uploadPwaIcon512' => 'pwa_icon_512_path',
            'uploadPwaIconMaskable' => 'pwa_icon_maskable_path',
        ] as $propertiUnggah => $propertiPath) {
            if (! $this->{$propertiUnggah}) {
                continue;
            }

            if (! empty($this->{$propertiPath})) {
                $this->hapusAsetLama($this->{$propertiPath}, $diskSebelum);
            }

            $this->{$propertiPath} = $storage->uploadGambar($this->{$propertiUnggah}, 'pengaturan');
            $this->{$propertiUnggah} = null;
        }

        // Fase 5c: normalisasi URL webhook SEBELUM menulis. Nilai dari form bisa
        // (a) versi bertopeng = token tidak diubah, (b) URL penuh baru, atau
        // (c) kosong. Hanya (b) yang boleh mengubah baris; (a)/(c) mempertahankan
        // nilai tersimpan supaya "simpan tanpa edit" tidak merusak webhook aktif.
        $webhookTersimpan = trim((string) PengaturanSitus::ambil('evolution_webhook_url', ''));
        $webhookPenuh = RedaksiNilaiPengaturan::pulihkanNilaiBertopeng(
            trim($this->evolution_webhook_url),
            $webhookTersimpan
        );

        if ($webhookPenuh === '' || RedaksiNilaiPengaturan::punyaNilaiBertopeng($webhookPenuh)) {
            $webhookPenuh = $webhookTersimpan;
        }

        // Form selalu kembali ke versi aman, juga setelah nilai baru disimpan.
        $this->evolution_webhook_url = RedaksiNilaiPengaturan::samarkanNilai($webhookPenuh);

        $pengaturan = [
            'nama_situs' => ['nilai' => $this->nama_situs, 'kelompok' => 'umum'],
            'tagline_situs' => ['nilai' => $this->tagline_situs, 'kelompok' => 'umum'],
            'deskripsi_situs' => ['nilai' => $this->deskripsi_situs, 'kelompok' => 'umum'],
            'alamat_kantor' => ['nilai' => $this->alamat_kantor, 'kelompok' => 'umum'],
            'gmaps_embed' => ['nilai' => $this->gmaps_embed, 'kelompok' => 'umum'],
            'tampilkan_frontend' => ['nilai' => $this->tampilkan_frontend ? '1' : '0', 'kelompok' => 'umum'],
            'izinkan_registrasi' => ['nilai' => $this->izinkan_registrasi ? '1' : '0', 'kelompok' => 'umum'],
            'beranda_blok_spotlight_aktif' => ['nilai' => $this->beranda_blok_spotlight_aktif ? '1' : '0', 'kelompok' => BlokBeranda::KELOMPOK],
            'beranda_blok_shorts_aktif' => ['nilai' => $this->beranda_blok_shorts_aktif ? '1' : '0', 'kelompok' => BlokBeranda::KELOMPOK],

            // Kunci ditulis sebagai konstanta kelas support (satu sumber kebenaran
            // antara nama kolom pengaturan, accessor, dan properti Livewire).
            BlokTampilan::TICKER => ['nilai' => $this->tampilan_ticker_terkini_aktif ? '1' : '0', 'kelompok' => BlokTampilan::KELOMPOK],
            BlokSisi::TRENDING => ['nilai' => $this->sisi_widget_trending_aktif ? '1' : '0', 'kelompok' => BlokSisi::KELOMPOK],
            BlokSisi::TERPOPULER => ['nilai' => $this->sisi_widget_terpopuler_aktif ? '1' : '0', 'kelompok' => BlokSisi::KELOMPOK],
            BlokSisi::WILAYAH => ['nilai' => $this->sisi_widget_wilayah_aktif ? '1' : '0', 'kelompok' => BlokSisi::KELOMPOK],
            BlokSisi::LAPOR => ['nilai' => $this->sisi_widget_lapor_aktif ? '1' : '0', 'kelompok' => BlokSisi::KELOMPOK],

            'email_kontak' => ['nilai' => $this->email_kontak, 'kelompok' => 'kontak'],
            'nomor_telepon' => ['nilai' => $this->nomor_telepon, 'kelompok' => 'kontak'],
            'nomor_whatsapp' => ['nilai' => $this->nomor_whatsapp, 'kelompok' => 'kontak'],
            'jam_operasional' => ['nilai' => $this->jam_operasional, 'kelompok' => 'kontak'],

            'instagram' => ['nilai' => $this->instagram, 'kelompok' => 'sosmed'],
            'facebook' => ['nilai' => $this->facebook, 'kelompok' => 'sosmed'],
            'youtube' => ['nilai' => $this->youtube, 'kelompok' => 'sosmed'],
            'tiktok' => ['nilai' => $this->tiktok, 'kelompok' => 'sosmed'],
            'website_kormi_pusat' => ['nilai' => $this->website_kormi_pusat, 'kelompok' => 'sosmed'],
            'website_kormi_jabar' => ['nilai' => $this->website_kormi_jabar, 'kelompok' => 'sosmed'],

            'logo_path' => ['nilai' => $this->logo_path, 'kelompok' => SeoSitus::KELOMPOK_BRANDING],
            SeoSitus::KUNCI_FAVICON => ['nilai' => trim($this->favicon_path), 'kelompok' => SeoSitus::KELOMPOK_BRANDING],
            'warna_tema_admin' => ['nilai' => $this->warna_tema_admin, 'kelompok' => SeoSitus::KELOMPOK_BRANDING],
            // Kelompok `tampilan` = kelompok baris ini saat seed/pasang (NIT-1):
            // menyimpan panel tidak boleh memindahkan baris ke kelompok lain.
            // Tema layout admin tidak memengaruhi aset publik, jadi ia memang tidak
            // seharusnya memicu auto-bump cache ikon/service worker.
            'tema_layout_admin' => ['nilai' => $this->tema_layout_admin, 'kelompok' => 'tampilan'],
            SeoSitus::KUNCI_APPLE_ICON => ['nilai' => trim($this->apple_touch_icon_path), 'kelompok' => SeoSitus::KELOMPOK_BRANDING],

            // Meta SEO (FR-SEO-1)
            SeoSitus::KUNCI_SEO_TITLE_DEFAULT => ['nilai' => trim($this->seo_title_default), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_TITLE_SUFFIX => ['nilai' => trim($this->seo_title_suffix), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_DESCRIPTION => ['nilai' => trim($this->seo_description_default), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_OG_IMAGE => ['nilai' => trim($this->seo_og_image_path), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_OG_WIDTH => ['nilai' => trim($this->seo_og_image_width), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_OG_HEIGHT => ['nilai' => trim($this->seo_og_image_height), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_TWITTER_HANDLE => ['nilai' => $this->normalisirTwitter($this->seo_twitter_handle), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_ROBOTS => ['nilai' => trim($this->seo_robots_default), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_INDEXING => ['nilai' => $this->seo_indexing ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_WEBMASTER_GOOGLE => ['nilai' => trim($this->seo_webmaster_google), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_WEBMASTER_BING => ['nilai' => trim($this->seo_webmaster_bing), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_WEBMASTER_YANDEX => ['nilai' => trim($this->seo_webmaster_yandex), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_PUBLISHER_LOGO => ['nilai' => trim($this->seo_jsonld_publisher_logo), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_HREFLANG => ['nilai' => $this->seo_hreflang ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_SITEMAP => ['nilai' => $this->seo_sitemap_aktif ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_SITEMAP_MAKS => ['nilai' => trim($this->seo_sitemap_maks), 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_FEED => ['nilai' => $this->seo_feed_aktif ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_SEO],
            SeoSitus::KUNCI_SEO_LANDING_INJECT => ['nilai' => $this->seo_landing_meta_inject ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_SEO],

            // PWA (FR-PWA-1). Runtime manifest/SW menyusul; kunci sudah tersimpan penuh.
            SeoSitus::KUNCI_PWA_ENABLED => ['nilai' => $this->pwa_enabled ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_NAME => ['nilai' => trim($this->pwa_name), 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_SHORT_NAME => ['nilai' => trim($this->pwa_short_name), 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_DESCRIPTION => ['nilai' => trim($this->pwa_description), 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_START_URL => ['nilai' => trim($this->pwa_start_url), 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_DISPLAY => ['nilai' => $this->pwa_display, 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_THEME_COLOR => ['nilai' => strtoupper(trim($this->pwa_theme_color)), 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_BACKGROUND_COLOR => ['nilai' => strtoupper(trim($this->pwa_background_color)), 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_ICON_192 => ['nilai' => trim($this->pwa_icon_192_path), 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_ICON_512 => ['nilai' => trim($this->pwa_icon_512_path), 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_ICON_MASKABLE => ['nilai' => trim($this->pwa_icon_maskable_path), 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_OFFLINE_PAGE => ['nilai' => trim($this->pwa_offline_page), 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_IOS_META => ['nilai' => $this->pwa_ios_meta ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_PWA],
            SeoSitus::KUNCI_PWA_INSTALL_PROMPT => ['nilai' => $this->pwa_install_prompt ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_PWA],

            // Analytics (FR-AN-1). ID GA4 ditangani terpisah di bawah agar tidak tertimpa
            // saat kolom dibiarkan kosong.
            SeoSitus::KUNCI_ANALYTICS_ENABLED => ['nilai' => $this->analytics_enabled ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_ANALYTICS],
            SeoSitus::KUNCI_ANALYTICS_PAGE_VIEW => ['nilai' => $this->analytics_ga4_send_page_view ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_ANALYTICS],
            SeoSitus::KUNCI_ANALYTICS_ANONYMIZE => ['nilai' => $this->analytics_anonymize_ip ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_ANALYTICS],
            SeoSitus::KUNCI_ANALYTICS_DNT => ['nilai' => $this->analytics_respect_dnt ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_ANALYTICS],
            SeoSitus::KUNCI_ANALYTICS_CONSENT => ['nilai' => $this->analytics_consent_mode ? '1' : '0', 'kelompok' => SeoSitus::KELOMPOK_ANALYTICS],

            // Halaman Depan
            'mode_halaman_depan' => ['nilai' => $this->mode_halaman_depan, 'kelompok' => 'landing'],
            'landing_html' => ['nilai' => $this->landing_html, 'kelompok' => 'landing'],

            'evolution_api_url' => ['nilai' => $this->evolution_api_url, 'kelompok' => 'whatsapp'],
            // evolution_api_key adalah secret: ditulis hanya bila ada nilai baru
            // (lihat blok kredensial di bawah), jangan lewat peta ini.
            'evolution_instance_name' => ['nilai' => $this->evolution_instance_name, 'kelompok' => 'whatsapp'],
            'evolution_webhook_url' => ['nilai' => $webhookPenuh, 'kelompok' => 'whatsapp'],

            'openrouter_model_berita' => ['nilai' => trim($this->openrouter_model_berita), 'kelompok' => 'openrouter'],
        ];

        // Fase 5c — idempoten: bila URL webhook tidak berubah, barisnya tidak
        // disentuh sama sekali (nilai & `diperbarui_pada` tetap).
        if ($webhookPenuh === $webhookTersimpan) {
            unset($pengaturan['evolution_webhook_url']);
        }

        // Diff diambil sebelum menulis supaya auto-bump hanya terjadi bila nilai
        // branding/seo/pwa/analytics benar-benar berubah (FR-PWA-7).
        $nilaiLama = $this->nilaiLamaCache($pengaturan);

        foreach ($pengaturan as $kunci => $data) {
            PengaturanSitus::simpan($kunci, $data['nilai'], $data['kelompok']);
        }

        // API key hanya ditimpa bila pengguna mengisi nilai baru (kosong = pertahankan).
        if (trim($this->openrouter_api_key) !== '') {
            PengaturanSitus::simpan('openrouter_api_key', trim($this->openrouter_api_key), 'openrouter');
        }

        // Evolution API key mengikuti pola secret yang sama (PARAH-1b).
        if (trim($this->evolution_api_key) !== '') {
            PengaturanSitus::simpan('evolution_api_key', trim($this->evolution_api_key), 'whatsapp');
        }

        // Measurement ID GA4 mengikuti pola secret yang sama: kosong = pertahankan,
        // dan nilainya tidak pernah dimuat kembali ke form.
        $ga4Baru = strtoupper(trim($this->analytics_ga4_id));
        $ga4Berubah = false;

        if ($ga4Baru !== '') {
            $ga4Berubah = $ga4Baru !== (string) ($nilaiLama[SeoSitus::KUNCI_ANALYTICS_GA4_ID] ?? '');
            PengaturanSitus::simpan(SeoSitus::KUNCI_ANALYTICS_GA4_ID, $ga4Baru, SeoSitus::KELOMPOK_ANALYTICS);
        }

        $terBump = false;

        if ($this->adaPerubahanCache($nilaiLama, $pengaturan) || $ga4Berubah) {
            $this->bumpCacheKonten();
            $terBump = true;
        }

        // Kolom kredensial selalu dikosongkan lagi setelah simpan supaya nilai
        // tersimpan tidak pernah tinggal di properti / snapshot klien (PARAH-1b).
        $this->resetKredensialForm();
        $this->ai_uji_status = '';
        $this->ai_uji_message = '';

        app()->forgetInstance('cms.tema_layout');

        session()->flash(
            'pesan',
            'Pengaturan portal situs dan integrasi berhasil disimpan! Penyimpanan aktif: disk '
                .$this->storage_disk_aktif.'. Model AI berita aktif: '
                .trim($this->openrouter_model_berita).'.'
                .($terBump ? ' Cache ikon & service worker diperbarui ke '.$this->pwa_sw_cache_version.'.' : '')
        );
    }

    /**
     * Nilai lama kunci berkelompok branding/seo/pwa/analytics, dipakai mendeteksi
     * perubahan nyata sebelum auto-bump (FR-PWA-7).
     *
     * @param  array<string, array{nilai: string, kelompok: string}>  $pengaturan
     * @return array<string, mixed>
     */
    private function nilaiLamaCache(array $pengaturan): array
    {
        $kunci = [];

        foreach ($pengaturan as $nama => $data) {
            if (in_array($data['kelompok'], SeoSitus::KELOMPOK_BERKEPENTINGAN_CACHE, true)) {
                $kunci[] = $nama;
            }
        }

        $kunci[] = SeoSitus::KUNCI_ANALYTICS_GA4_ID;

        return PengaturanSitus::query()
            ->whereIn('kunci_pengaturan', $kunci)
            ->pluck('nilai_pengaturan', 'kunci_pengaturan')
            ->all();
    }

    /**
     * @param  array<string, mixed>  $nilaiLama
     * @param  array<string, array{nilai: string, kelompok: string}>  $pengaturan
     */
    private function adaPerubahanCache(array $nilaiLama, array $pengaturan): bool
    {
        foreach ($pengaturan as $kunci => $data) {
            if (! in_array($data['kelompok'], SeoSitus::KELOMPOK_BERKEPENTINGAN_CACHE, true)) {
                continue;
            }

            if ((string) ($nilaiLama[$kunci] ?? '') !== (string) $data['nilai']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Naikkan cache-buster ikon dan versi service worker setelah konten branding/SEO
     * benar-benar berubah, lalu buang memo helper agar permintaan berikutnya memakai
     * nilai baru (FR-PWA-7).
     */
    private function bumpCacheKonten(): void
    {
        PengaturanSitus::simpan(
            SeoSitus::KUNCI_FAVICON_UPDATE,
            now()->utc()->format('Ymd\THis\Z'),
            SeoSitus::KELOMPOK_BRANDING
        );

        SeoSitus::lupaCache();

        $versiBaru = $this->naikkanVersiCache(SeoSitus::cacheVersion());

        PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_CACHE_VERSION, $versiBaru, SeoSitus::KELOMPOK_PWA);

        SeoSitus::lupaCache();

        $this->pwa_sw_cache_version = $versiBaru;
    }

    /** `v1` -> `v2`; tanpa angka di ujung diberi imbuhan `-2`. */
    private function naikkanVersiCache(string $versi): string
    {
        $versi = trim($versi);

        if (preg_match('/^(?<awal>.*?)(?<angka>\d+)$/', $versi, $cocok)) {
            return $cocok['awal'].((int) $cocok['angka'] + 1);
        }

        return $versi === '' ? 'v2' : $versi.'-2';
    }

    /**
     * Versi tersembunyi untuk pratinjau kredensial: awalan + bulatan + akhiran.
     * Nilai mentah tidak pernah dikirim ke klien; tampilan ini hanya membantu
     * admin mengenali kredensial mana yang aktif.
     */
    private function samarkan(string $nilai): string
    {
        $nilai = trim($nilai);

        if ($nilai === '') {
            return '';
        }

        $panjang = strlen($nilai);

        if ($panjang <= 7) {
            return substr($nilai, 0, 2).str_repeat('•', max($panjang - 2, 1));
        }

        return substr($nilai, 0, 4).str_repeat('•', min($panjang - 7, 8)).substr($nilai, -3);
    }

    /** Status kredensial Evolution API (DB dulu, lalu nilai konfigurasi/.env). */
    private function isiStatusEvolution(): void
    {
        $tersimpan = trim((string) PengaturanSitus::ambil('evolution_api_key', ''));

        if ($tersimpan === '') {
            $tersimpan = trim((string) config('services.evolution.api_key', ''));
        }

        $this->evolution_key_tersimpan = $tersimpan !== '';
        $this->evolution_key_topeng = $this->samarkan($tersimpan);
    }

    /** Status API key OpenRouter (DB dulu, lalu konfigurasi/.env). */
    private function isiStatusOpenRouter(): void
    {
        $tersimpan = trim((string) PengaturanSitus::ambil('openrouter_api_key', ''));

        if ($tersimpan === '') {
            $tersimpan = trim((string) config('services.openrouter.key', ''));
        }

        $this->openrouter_key_tersimpan = $tersimpan !== '';
        $this->openrouter_key_topeng = $this->samarkan($tersimpan);
    }

    /**
     * Kosongkan seluruh kolom tulis-saja lalu muat ulang status & versinya.
     * Dipakai setelah mount, setelah simpan, dan setelah aksi hapus kredensial.
     */
    private function resetKredensialForm(): void
    {
        $this->evolution_api_key = '';
        $this->openrouter_api_key = '';
        $this->storage_key = '';
        $this->storage_secret = '';
        $this->analytics_ga4_id = '';

        $this->isiStatusEvolution();
        $this->isiStatusOpenRouter();
        $this->isiStatusPenyimpanan();
        $this->isiStatusGa4();
    }

    /**
     * Hapus satu kredensial yang tersimpan di DB (PARAH-1b). Barisnya dihapus,
     * bukan diisi string kosong, supaya pembaca yang punya fallback mengikuti
     * .env/config lagi — semantik "kosong = ikut bawaan" pada panel ini.
     */
    public function hapusKredensial(string $kunci): void
    {
        $this->pastikanSuperAdmin();

        $kunci = trim($kunci);

        if (! array_key_exists($kunci, self::KREDENSIAL)) {
            abort(404, 'Kredensial tidak dikenal.');
        }

        PengaturanSitus::query()->where('kunci_pengaturan', $kunci)->delete();
        SeoSitus::lupaCache();

        $this->resetKredensialForm();

        if (str_starts_with($kunci, 'storage_')) {
            PenyimpananSitus::segarkan();
            $this->isiStatusPenyimpanan($this->storage_disk_aktif);
        }

        if ($kunci === SeoSitus::KUNCI_ANALYTICS_GA4_ID) {
            $this->ai_uji_status = '';
            $this->ai_uji_message = '';
        }

        session()->flash('pesan', self::KREDENSIAL[$kunci]['label'].' berhasil dihapus. Kosongkan kolom lalu simpan untuk mempertahankan, atau tempel nilai baru untuk menggantinya.');
    }

    /** Status kredensial GA4: hanya ada/tidaknya + versi tersembunyi yang ditampilkan. */
    private function isiStatusGa4(): void
    {
        $tersimpan = trim((string) PengaturanSitus::ambil(SeoSitus::KUNCI_ANALYTICS_GA4_ID, ''));
        $this->analytics_ga4_tersimpan = $tersimpan !== '';
        $this->analytics_ga4_topeng = $this->samarkan($tersimpan);
    }

    /** `@handle` dan `handle` disimpan seragam dengan satu awalan @. */
    private function normalisirTwitter(string $nilai): string
    {
        $nilai = trim($nilai);

        if ($nilai === '') {
            return '';
        }

        return '@'.ltrim($nilai, '@');
    }

    /**
     * Simpan kelompok "penyimpanan" lalu pasang overlay config + buang instance disk
     * lama agar upload berikutnya memakai kredensial terbaru.
     */
    private function simpanPengaturanPenyimpanan(): void
    {
        $kelompok = PenyimpananSitus::KELOMPOK;

        $nilai = [
            'storage_disk_aktif' => trim($this->storage_disk_aktif),
            'storage_endpoint' => trim($this->storage_endpoint),
            'storage_bucket' => trim($this->storage_bucket),
            'storage_region' => trim($this->storage_region),
            'storage_url' => trim($this->storage_url),
            'storage_path_style' => $this->storage_path_style,
            'storage_visibility' => $this->storage_visibility,
        ];

        foreach ($nilai as $kunci => $isi) {
            PengaturanSitus::simpan($kunci, $isi, $kelompok);
        }

        // Access key & secret hanya ditimpa bila pengguna mengetik nilai baru
        // (kosong = pertahankan) — keduanya tidak dimuat balik ke form (PARAH-1b).
        if (trim($this->storage_key) !== '') {
            PengaturanSitus::simpan('storage_key', trim($this->storage_key), $kelompok);
        }

        if (trim($this->storage_secret) !== '') {
            PengaturanSitus::simpan('storage_secret', trim($this->storage_secret), $kelompok);
        }

        $this->storage_key = '';
        $this->storage_secret = '';
        $this->storage_uji_status = '';
        $this->storage_uji_message = '';

        PenyimpananSitus::segarkan();

        $this->isiStatusPenyimpanan();
    }

    /**
     * Hapus aset lama dari disk aktif sebelumnya agar tidak menjadi yatim ketika
     * profil penyimpanan berpindah di simpanan yang sama.
     */
    private function hapusAsetLama(string $path, string $diskLama): void
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        foreach (array_unique([$diskLama, (string) config('filesystems.default', '')]) as $disk) {
            if ($disk === '') {
                continue;
            }

            try {
                Storage::disk($disk)->delete($path);
            } catch (\Throwable) {
                // Berkas memang sudah tidak ada pada disk tersebut.
            }
        }
    }

    /**
     * Uji tulis-baca-hapus pada disk aktif memakai nilai yang sedang diketik di form,
     * tanpa menyimpannya ke basis data.
     */
    public function ujiKoneksiStorage(): void
    {
        $this->storage_uji_status = '';
        $this->storage_uji_message = '';

        $disk = trim($this->storage_disk_aktif) ?: (string) config('filesystems.default', '');

        if ($disk === '' || ! in_array($disk, PenyimpananSitus::daftarDisk(), true)) {
            $this->storage_uji_status = 'error';
            $this->storage_uji_message = 'Disk penyimpanan aktif tidak terdaftar pada config filesystems.';

            return;
        }

        $path = '.koneksi-uji-'.now()->format('YmdHis').'-'.random_int(1000, 9999).'.txt';
        $snapshot = PenyimpananSitus::terapkanSementara([
            'storage_disk_aktif' => $disk,
            'storage_endpoint' => trim($this->storage_endpoint),
            'storage_bucket' => trim($this->storage_bucket),
            'storage_key' => trim($this->storage_key) !== ''
                ? trim($this->storage_key)
                : PenyimpananSitus::keyEfektif($disk),
            'storage_secret' => trim($this->storage_secret) !== ''
                ? trim($this->storage_secret)
                : PenyimpananSitus::secretEfektif($disk),
            'storage_region' => trim($this->storage_region),
            'storage_url' => trim($this->storage_url),
            'storage_path_style' => $this->storage_path_style,
            'storage_visibility' => $this->storage_visibility,
        ]);

        try {
            $tertulis = Storage::disk($disk)->put($path, 'koneksi-uji', 'public');

            if (! $tertulis) {
                throw new \RuntimeException('Objek uji gagal ditulis ke bucket.');
            }

            $isi = (string) Storage::disk($disk)->get($path);

            if ($isi !== 'koneksi-uji') {
                throw new \RuntimeException('Objek uji terbaca berbeda dari yang ditulis.');
            }

            $signedUrl = null;

            try {
                $signedUrl = Storage::disk($disk)->temporaryUrl($path, now()->addMinutes(5));
            } catch (\Throwable) {
                $signedUrl = null;
            }

            Storage::disk($disk)->delete($path);

            $ringkas = PenyimpananSitus::ringkas($disk);
            $pesan = sprintf(
                'Disk "%s" terhubung: objek uji ditulis, dibaca (%d byte), lalu dihapus pada bucket %s.',
                $disk,
                strlen($isi),
                $ringkas['bucket'] ?: '-'
            );

            if ($signedUrl) {
                $pesan .= ' Signed URL aktif pada host '.(parse_url($signedUrl, PHP_URL_HOST) ?: '-').'.';
            } else {
                $pesan .= ' Signed URL tidak tersedia untuk disk ini (wajar pada disk lokal).';
            }

            $this->storage_uji_status = 'success';
            $this->storage_uji_message = $pesan;
        } catch (\Throwable $e) {
            try {
                Storage::disk($disk)->delete($path);
            } catch (\Throwable) {
                // Tidak perlu menggandakan error.
            }

            $this->storage_uji_status = 'error';
            $this->storage_uji_message = 'Gagal terhubung ke disk "'.$disk.'": '
                .Str::limit($e->getMessage(), 220);
        } finally {
            PenyimpananSitus::pulihkan($snapshot);
            $this->isiStatusPenyimpanan($disk);
        }
    }

    /**
     * Muat daftar model OpenRouter memakai API key yang diisi / tersimpan.
     */
    public function muatDaftarModelAi(OpenRouterService $openRouter): void
    {
        $this->ai_uji_status = '';
        $this->ai_uji_message = '';

        $kunci = trim($this->openrouter_api_key);

        if ($kunci === '') {
            $kunci = trim((string) PengaturanSitus::ambil('openrouter_api_key', ''));
        }

        $hasil = $openRouter->daftarModel($kunci !== '' ? $kunci : null);

        $gabungan = array_merge(OpenRouterService::DAFTAR_MODEL_BAWAAN, $hasil);

        if (trim($this->openrouter_model_berita) !== ''
            && ! array_key_exists($this->openrouter_model_berita, $gabungan)
        ) {
            $gabungan[$this->openrouter_model_berita] = $this->openrouter_model_berita;
        }

        $this->daftarModelAi = $gabungan;

        if ($hasil === []) {
            $this->ai_uji_status = 'error';
            $this->ai_uji_message = 'Daftar model dari OpenRouter tidak dapat dimuat. Sementara menampilkan daftar model bawaan.';

            return;
        }

        $this->ai_uji_status = 'success';
        $this->ai_uji_message = count($hasil).' model tersedia dari OpenRouter.';
    }

    /**
     * Uji koneksi OpenRouter dengan model aktif sebelum pengaturan disimpan.
     */
    public function ujiKoneksiAi(OpenRouterService $openRouter): void
    {
        $this->ai_uji_status = '';
        $this->ai_uji_message = '';

        $model = trim($this->openrouter_model_berita);

        if ($model === '') {
            $this->ai_uji_status = 'error';
            $this->ai_uji_message = 'Pilih model AI terlebih dahulu.';

            return;
        }

        $kunci = trim($this->openrouter_api_key);

        if ($kunci === '') {
            $kunci = trim((string) PengaturanSitus::ambil('openrouter_api_key', ''));
        }

        if ($kunci === '') {
            $this->ai_uji_status = 'error';
            $this->ai_uji_message = 'Isi API key OpenRouter terlebih dahulu.';

            return;
        }

        $pesan = [
            ['role' => 'user', 'content' => 'Balas satu baris singkat: koneksi OpenRouter berhasil.'],
        ];

        $opsi = [
            'model' => $model,
            'temperature' => 0,
            'max_tokens' => OpenRouterService::MAX_TOKENS_CHAT_MINIMUM,
        ];

        try {
            $hasil = $openRouter->chat($pesan, $opsi, $kunci);

            // Model reasoning (mis. DeepSeek/Gemini thinking) bisa menghabiskan
            // seluruh jatah token untuk penalaran internal sehingga konten balasan
            // kosong dengan finish_reason "length". Ulangi sekali dengan jatah
            // maksimum sebelum menyatakan koneksi gagal.
            if (($hasil['success'] ?? false) !== true
                && ($hasil['finish_reason'] ?? null) === 'length'
                && str_contains((string) ($hasil['message'] ?? ''), 'Max Tokens')
            ) {
                $hasil = $openRouter->chat(
                    $pesan,
                    array_merge($opsi, ['max_tokens' => OpenRouterService::MAX_TOKENS_MAKSIMUM]),
                    $kunci
                );
            }
        } catch (\Throwable $e) {
            $this->ai_uji_status = 'error';
            $this->ai_uji_message = 'Gagal menguji koneksi OpenRouter. Periksa konfigurasi server.';

            return;
        }

        if (($hasil['success'] ?? false) === true) {
            $this->ai_uji_status = 'success';
            $this->ai_uji_message = 'Koneksi berhasil. Model '.$model.' merespons dengan baik.';

            return;
        }

        $this->ai_uji_status = 'error';
        $this->ai_uji_message = 'Koneksi gagal: '.(string) ($hasil['message'] ?? 'Tidak ada detail kesalahan.');
    }

    /**
     * Pilih Template Pesan Notifikasi Cepat
     */
    public function gantiTemplate(string $jenis): void
    {
        $this->wa_selected_template = $jenis;
        $namaSitus = $this->nama_situs ?: 'Starterkit Portal';

        switch ($jenis) {
            case 'otp':
                $this->wa_test_pesan = "🔒 *KODE OTP KEAMANAN*\n\nKode verifikasi rahasia Anda adalah: *739201*.\nKode ini berlaku 5 menit. Jangan bagikan kode ini kepada siapapun demi keamanan akun {$namaSitus} Anda.";
                break;
            case 'berita':
                $this->wa_test_pesan = "📢 *WARTA TERBARU - {$namaSitus}*\n\nJudul: *Peluncuran Layanan Digital Terpadu*\nKategori: Siaran Pers Resmi\n\nBaca artikel selengkapnya melalui tautan resmi:\n".TautanPublik::beritaIndex();
                break;
            case 'registrasi':
                $this->wa_test_pesan = "👋 *Selamat Datang di {$namaSitus}!*\n\nAkun Anda telah berhasil diverifikasi oleh sistem. Anda kini dapat mengakses portal dan menggunakan fasilitas layanan secara penuh.\n\nTerima kasih atas partisipasi Anda.";
                break;
            case 'custom':
            default:
                $this->wa_test_pesan = "Halo! Ini adalah pesan uji coba dari {$namaSitus} menggunakan integrasi Evolution WhatsApp API.";
                break;
        }
    }

    /**
     * Restart instance WhatsApp di Evolution API
     */
    public function restartInstanceWa(): void
    {
        $this->wa_is_loading = true;
        $service = app(EvolutionWhatsappService::class);
        $res = $service->restartInstance();

        if ($res['success']) {
            session()->flash('wa_test_success', $res['message']);
        } else {
            session()->flash('wa_test_error', $res['message']);
        }

        $this->wa_is_loading = false;
        $this->cekStatusWa();
    }

    /**
     * Pasang Webhook otomatis ke Evolution API.
     *
     * Kolom form berisi versi bertopeng (Fase 5c); token penuh disusun kembali
     * dari baris tersimpan sebelum dikirim ke server Evolution.
     */
    public function sinkronkanWebhook(): void
    {
        $tersimpan = trim((string) PengaturanSitus::ambil('evolution_webhook_url', ''));
        $url = RedaksiNilaiPengaturan::pulihkanNilaiBertopeng(trim($this->evolution_webhook_url), $tersimpan);

        if ($url === '' || RedaksiNilaiPengaturan::punyaNilaiBertopeng($url)) {
            session()->flash('wa_test_error', 'URL Webhook belum lengkap. Tampilkan URL penuh atau tempel URL baru.');

            return;
        }

        $this->wa_is_loading = true;
        $service = app(EvolutionWhatsappService::class);
        $res = $service->setWebhook($url);

        if ($res['success']) {
            PengaturanSitus::simpan('evolution_webhook_url', $url, 'whatsapp');
            $this->evolution_webhook_url = RedaksiNilaiPengaturan::samarkanNilai($url);
            session()->flash('wa_test_success', 'Webhook berhasil disinkronkan ke server Evolution API!');
        } else {
            session()->flash('wa_test_error', 'Gagal menyetel webhook: '.($res['message'] ?? 'Periksa URL dan Apikey'));
        }

        $this->wa_is_loading = false;
    }

    /**
     * Aksi EKSPLISIT super-admin: tampilkan & salin URL webhook LENGKAP (token
     * ikut) hanya ketika diminta. Sebelum diklik, properti publik ini selalu
     * berisi versi bertopeng, sehingga snapshot Livewire tidak pernah membawa
     * token (Fase 5c / D-25).
     */
    public function salinWebhook(): void
    {
        $asli = trim((string) PengaturanSitus::ambil('evolution_webhook_url', ''));

        if ($asli === '') {
            $asli = url('/api/webhook/whatsapp');
        }

        $this->evolution_webhook_url = $asli;

        $this->dispatch('webhook-url-tersalin', url: $asli);
        session()->flash('wa_test_success', 'URL webhook lengkap ditampilkan dan disalin ke papan klip.');
    }

    /**
     * Polling berkala saat QR sedang aktif menunggu scan
     */
    public function cekStatusOtomatis(): void
    {
        if ($this->tabAktif !== 'whatsapp') {
            return;
        }

        $service = app(EvolutionWhatsappService::class);
        $res = $service->getConnectionState();

        if (($res['state'] ?? '') === 'open') {
            $this->wa_connection_state = 'open';
            $this->wa_qr_code = null;
            $this->wa_pairing_code = null;
            $this->wa_status_message = 'WhatsApp berhasil terhubung secara otomatis.';
        }
    }

    /**
     * Cek status koneksi instance WhatsApp
     */
    public function cekStatusWa(): void
    {
        $this->wa_is_loading = true;
        $service = app(EvolutionWhatsappService::class);
        $result = $service->getConnectionState();

        $this->wa_connection_state = $result['state'] ?? 'disconnected';
        $this->wa_status_message = $result['message'] ?? ($result['success'] ? 'Instance terhubung dan aktif.' : 'Gagal menghubungi WhatsApp.');
        $this->wa_is_loading = false;
    }

    /**
     * Muat QR Code WhatsApp dari Evolution API
     */
    public function muatQrWa(): void
    {
        $this->wa_is_loading = true;
        $service = app(EvolutionWhatsappService::class);

        // Cek status terlebih dahulu
        $status = $service->getConnectionState();
        if (($status['state'] ?? '') === 'open') {
            $this->wa_connection_state = 'open';
            $this->wa_qr_code = null;
            $this->wa_pairing_code = null;
            $this->wa_status_message = 'WhatsApp sudah terhubung (Connected). Tidak perlu scan QR.';
            $this->wa_is_loading = false;

            return;
        }

        $res = $service->getQrCode();
        if ($res['success'] && ! empty($res['base64'])) {
            $this->wa_qr_code = $res['base64'];
            $this->wa_pairing_code = $res['pairingCode'] ?? null;
            $this->wa_connection_state = 'connecting';
            $this->wa_status_message = 'Silakan scan QR Code berikut menggunakan aplikasi WhatsApp Anda.';
        } else {
            $this->wa_qr_code = null;
            $this->wa_pairing_code = null;
            $this->wa_status_message = $res['message'] ?? 'Gagal memuat QR Code. Pastikan instance sudah dibuat di Evolution API.';
        }
        $this->wa_is_loading = false;
    }

    /**
     * Buat Instance baru di Evolution API
     */
    public function buatInstanceWa(): void
    {
        $this->wa_is_loading = true;
        $service = app(EvolutionWhatsappService::class);
        $res = $service->createInstance();

        $this->wa_status_message = $res['message'] ?? '';
        $this->wa_is_loading = false;

        $this->muatQrWa();
    }

    /**
     * Disconnect / Logout WhatsApp
     */
    public function disconnectWa(): void
    {
        $this->wa_is_loading = true;
        $service = app(EvolutionWhatsappService::class);
        $res = $service->logoutInstance();

        $this->wa_connection_state = 'disconnected';
        $this->wa_qr_code = null;
        $this->wa_pairing_code = null;
        $this->wa_status_message = $res['message'] ?? 'WhatsApp terputus.';
        $this->wa_is_loading = false;
    }

    /**
     * Kirim Pesan WhatsApp Uji Coba
     */
    public function kirimPesanTest(): void
    {
        $this->validate([
            'wa_test_nomor' => 'required|string|min:8|max:20',
            'wa_test_pesan' => 'required|string|max:1000',
        ]);

        $this->wa_is_loading = true;
        $service = app(EvolutionWhatsappService::class);
        $res = $service->sendTextMessage($this->wa_test_nomor, $this->wa_test_pesan);

        if ($res['success']) {
            session()->flash('wa_test_success', 'Pesan uji coba berhasil dikirim ke '.$this->wa_test_nomor);
        } else {
            session()->flash('wa_test_error', 'Gagal mengirim pesan: '.($res['message'] ?? 'Terjadi kesalahan'));
        }
        $this->wa_is_loading = false;
    }

    /**
     * Susun informasi versi stack aplikasi untuk tab Rilis.
     */
    protected function kumpulkanInformasiRilis(): array
    {
        $node = $this->versiDariKandidatPerintah(['node --version']);
        $npm = $this->versiNpmRuntime();
        $composer = $this->versiComposerRuntime();

        return [
            [
                'judul' => 'Backend & Framework',
                'items' => [
                    ['label' => 'Laravel Framework', 'versi' => 'v'.app()->version(), 'icon' => 'layers'],
                    ['label' => 'Livewire', 'versi' => $this->versiComposer('livewire/livewire'), 'icon' => 'zap'],
                    ['label' => 'PHP Runtime', 'versi' => PHP_VERSION, 'icon' => 'code'],
                    ['label' => 'Composer', 'versi' => $composer, 'icon' => 'package'],
                    ['label' => 'Database', 'versi' => $this->versiDatabase(), 'icon' => 'database'],
                    ['label' => 'Intervention Image', 'versi' => $this->versiComposer('intervention/image'), 'icon' => 'image'],
                ],
            ],
            [
                'judul' => 'Frontend & Build Tools',
                'items' => [
                    ['label' => 'Node.js', 'versi' => $node, 'icon' => 'hexagon'],
                    ['label' => 'NPM', 'versi' => $npm, 'icon' => 'box'],
                    ['label' => 'Vite', 'versi' => $this->versiNpm('vite'), 'icon' => 'zap'],
                    ['label' => 'Tailwind CSS', 'versi' => $this->versiNpm('tailwindcss'), 'icon' => 'wind'],
                    ['label' => 'Alpine.js', 'versi' => $this->versiNpm('alpinejs'), 'icon' => 'mountain'],
                    ['label' => 'Axios', 'versi' => $this->versiNpm('axios'), 'icon' => 'send'],
                    ['label' => 'Lucide Icons', 'versi' => $this->versiNpm('lucide'), 'icon' => 'feather'],
                    ['label' => 'Flatpickr', 'versi' => $this->versiNpm('flatpickr'), 'icon' => 'calendar'],
                ],
            ],
            [
                'judul' => 'Server & Lingkungan',
                'items' => [
                    ['label' => 'Sistem Operasi', 'versi' => php_uname('s').' '.php_uname('r'), 'icon' => 'server'],
                    ['label' => 'Web Server (SAPI)', 'versi' => PHP_SAPI, 'icon' => 'globe'],
                    ['label' => 'Lingkungan Aplikasi', 'versi' => app()->environment(), 'icon' => 'terminal'],
                    ['label' => 'Zona Waktu', 'versi' => config('app.timezone'), 'icon' => 'clock'],
                ],
            ],
        ];
    }

    protected function versiComposer(string $paket): ?string
    {
        if (! class_exists(InstalledVersions::class) || ! InstalledVersions::isInstalled($paket)) {
            return null;
        }

        $versi = InstalledVersions::getPrettyVersion($paket);

        if ($versi === null || $versi === '') {
            return null;
        }

        return str_starts_with($versi, 'v') ? $versi : 'v'.$versi;
    }

    protected function versiNpm(string $paket): ?string
    {
        $fileTerpasang = base_path("node_modules/{$paket}/package.json");

        if (is_file($fileTerpasang)) {
            $data = json_decode((string) file_get_contents($fileTerpasang), true);

            if (! empty($data['version'])) {
                return 'v'.$data['version'];
            }
        }

        $manifest = base_path('package.json');

        if (is_file($manifest)) {
            $data = json_decode((string) file_get_contents($manifest), true);
            $deklarasi = $data['devDependencies'][$paket] ?? $data['dependencies'][$paket] ?? null;

            if ($deklarasi !== null) {
                return ltrim($deklarasi, '^~');
            }
        }

        return null;
    }

    protected function versiNpmRuntime(): ?string
    {
        $nodePath = $this->versiDariPerintah('node -p "process.execPath"');

        if ($nodePath !== null) {
            $npmCli = dirname($nodePath).'/../lib/node_modules/npm/bin/npm-cli.js';

            if (is_file($npmCli)) {
                $versi = $this->versiDariPerintah(escapeshellarg($nodePath).' '.escapeshellarg($npmCli).' --version');

                if ($versi !== null) {
                    return $versi;
                }
            }
        }

        return $this->versiDariKandidatPerintah([
            'npm --version',
            '/usr/local/bin/npm --version',
            '/opt/homebrew/bin/npm --version',
        ]);
    }

    protected function versiComposerRuntime(): ?string
    {
        $pola = '/composer\s+version\s+(\d+\.\d+\.\d+)/i';

        $composerKandidat = array_unique(array_filter([
            dirname(PHP_BINARY).'/composer',
            '/usr/local/bin/composer',
            '/usr/bin/composer',
            '/opt/homebrew/bin/composer',
        ]));

        $phpKandidat = array_unique(array_filter([
            dirname(PHP_BINARY).'/php',
            '/usr/bin/php',
            '/usr/local/bin/php',
            '/opt/homebrew/bin/php',
        ]));

        foreach ($composerKandidat as $composer) {
            if (! is_file($composer)) {
                continue;
            }

            foreach ($phpKandidat as $php) {
                if (! is_executable($php)) {
                    continue;
                }

                $versi = $this->versiDariPerintah(escapeshellarg($php).' '.escapeshellarg($composer).' --version', $pola);

                if ($versi !== null) {
                    return $versi;
                }
            }
        }

        return $this->versiDariKandidatPerintah(['composer --version'], $pola);
    }

    protected function versiDariKandidatPerintah(array $daftarPerintah, ?string $pola = null): ?string
    {
        foreach ($daftarPerintah as $perintah) {
            $versi = $this->versiDariPerintah($perintah, $pola);

            if ($versi !== null) {
                return $versi;
            }
        }

        return null;
    }

    protected function versiDariPerintah(string $perintah, ?string $pola = null): ?string
    {
        try {
            $path = implode(PATH_SEPARATOR, array_unique(array_merge(
                ['/opt/homebrew/bin', '/usr/local/bin', '/usr/bin', '/bin'],
                explode(PATH_SEPARATOR, (string) getenv('PATH')),
            )));

            $hasil = Process::run($perintah, null, ['PATH' => $path]);

            if (! $hasil->successful()) {
                return null;
            }

            $keluaran = trim($hasil->output());

            if ($pola !== null) {
                return preg_match($pola, $keluaran, $cocok) ? $cocok[1] : null;
            }

            return $keluaran !== '' ? $keluaran : null;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function versiDatabase(): ?string
    {
        try {
            $koneksi = DB::connection();
            $driver = $koneksi->getDriverName();

            $versi = match ($driver) {
                'mysql', 'mariadb' => $koneksi->selectOne('select version() as versi')->versi ?? null,
                'pgsql' => $koneksi->selectOne('show server_version')->server_version ?? null,
                'sqlite' => $koneksi->selectOne('select sqlite_version() as versi')->versi ?? null,
                default => null,
            };

            return $versi !== null ? $driver.' '.$versi : $driver;
        } catch (\Throwable) {
            return null;
        }
    }

    public function render()
    {
        return view('livewire.backend.pengaturan.pengaturan-kelola');
    }
}
