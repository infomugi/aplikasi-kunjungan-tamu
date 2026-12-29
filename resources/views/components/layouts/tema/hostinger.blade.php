{{-- Tema Hostinger — clone shell hPanel (dark topbar 54px, rounded app frame, light sidebar 236px). --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $cmsNamaSitus = \App\Models\Core\PengaturanSitus::ambil('nama_situs', 'STARTERKIT');
        $cmsLogoUrl = \App\Support\SeoSitus::logoUrl();
        $cmsFaviconUrl = \App\Support\SeoSitus::faviconUrl();
        // Palet mengikuti pengaturan warna admin; default Ungu Hostinger
        $cmsTemaAdmin = \App\Models\Core\PengaturanSitus::ambil('warna_tema_admin', 'blue');
        $temaMap = config('tema_admin');
        $warnaAktif = $temaMap[$cmsTemaAdmin] ?? $temaMap['hostinger'];

        $rgb = function (string $hex): string {
            $hex = ltrim($hex, '#');
            if (strlen($hex) === 3) {
                $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
            }
            return hexdec(substr($hex, 0, 2)) . ' ' . hexdec(substr($hex, 2, 2)) . ' ' . hexdec(substr($hex, 4, 2));
        };

        $navUser = auth()->user();
        $isSuper = $navUser?->isSuperAdmin() ?? true;
        $isEditor = $isSuper || ($navUser?->isEditorBerita() ?? false);

        $menuCepat = [
            ['label' => 'Dashboard', 'url' => route('admin.dashboard'), 'keywords' => 'dashboard beranda utama'],
            ['label' => 'Profil Saya', 'url' => route('admin.profil'), 'keywords' => 'profil akun saya'],
            ['label' => 'Kantor Agent 3D', 'url' => route('admin.kantor-agent'), 'keywords' => 'kantor agent 3d isometrik monitor qoder denah meja telemetri simulasi'],
            ['label' => 'Dokumentasi API', 'url' => route('admin.dokumentasi-api'), 'keywords' => 'dokumentasi api postman endpoint rss curl integrasi'],
        ];
        foreach (\App\Support\Kunjungan\MenuKunjungan::untuk($navUser) as $m) {
            $menuCepat[] = ['label' => $m['label'], 'url' => $m['url'], 'keywords' => 'kunjungan tamu '.mb_strtolower($m['label'])];
        }
        if ($isEditor) {
            $menuCepat = array_merge($menuCepat, [
                ['label' => 'Laporan Warga', 'url' => route('admin.laporan'), 'keywords' => 'laporan warga aduan citizen report'],
                ['label' => 'Kategori Laporan', 'url' => route('admin.laporan.kategori'), 'keywords' => 'kategori laporan jenis aduan'],
                ['label' => 'Berita & Warta', 'url' => route('admin.berita'), 'keywords' => 'berita artikel warta publikasi'],
                ['label' => 'Integrasi Berita', 'url' => route('admin.berita.integrasi'), 'keywords' => 'integrasi berita api rss sinkron sumber eksternal'],
                ['label' => 'Rekap Laporan Berita', 'url' => route('admin.berita.rekap'), 'keywords' => 'rekap laporan berita pdf unduh arsip'],
                ['label' => 'Broadcast WhatsApp', 'url' => route('admin.berita.broadcast'), 'keywords' => 'broadcast whatsapp wa siaran pesan'],
                ['label' => 'Galeri Foto', 'url' => route('admin.galeri'), 'keywords' => 'galeri foto album gambar'],
                ['label' => 'Dokumen Unduhan', 'url' => route('admin.unduhan'), 'keywords' => 'unduhan dokumen berkas download'],
                ['label' => 'Sumber Video', 'url' => route('admin.video'), 'keywords' => 'video youtube tiktok sumber sinkron shorts'],
                ['label' => 'Data Iklan', 'url' => route('admin.iklan'), 'keywords' => 'iklan banner adsense monetisasi impresi klik statistik'],
                ['label' => 'Slot & Pengaturan Iklan', 'url' => route('admin.iklan.slot'), 'keywords' => 'slot iklan penempatan layout grid cache'],
                ['label' => 'Master Kategori', 'url' => route('admin.kategori'), 'keywords' => 'master kategori tags topik'],
            ]);
        }
        if ($isSuper) {
            $menuCepat = array_merge($menuCepat, [
                ['label' => 'Daftar Pengguna', 'url' => route('admin.pengguna'), 'keywords' => 'pengguna user akun'],
                ['label' => 'Peran & Hak Akses', 'url' => route('admin.peran'), 'keywords' => 'peran role hak akses'],
                ['label' => 'Struktur Navigasi', 'url' => route('admin.menu'), 'keywords' => 'menu navigasi struktur'],
                ['label' => 'Konfigurasi Situs', 'url' => route('admin.pengaturan'), 'keywords' => 'pengaturan setting konfigurasi'],
            ]);
        }
    @endphp
    <title>{{ $title ?? ($cmsNamaSitus . ' - CMS Admin Panel') }}</title>
    {{-- Panel admin & autentikasi tidak boleh diindeks (FR-SEO-6); robots.txt saja tidak cukup
         karena mesin pencari dapat menemukan URL lewat tautan lain. --}}
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/x-icon" href="{{ $cmsFaviconUrl }}">
    <link rel="shortcut icon" href="{{ $cmsFaviconUrl }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\SeoSitus::appleTouchIconUrl() }}">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        :root {
            --cms-primary: {{ $warnaAktif['primary'] }};
            --cms-primary-hover: {{ $warnaAktif['hover'] }};
            --cms-accent: {{ $warnaAktif['accent'] }};
            --cms-light: {{ $warnaAktif['light'] }};
            --cms-border-light: {{ $warnaAktif['border_light'] }};
            --cms-primary-rgb: {{ $rgb($warnaAktif['primary']) }};
            --cms-primary-hover-rgb: {{ $rgb($warnaAktif['hover']) }};
            --cms-accent-rgb: {{ $rgb($warnaAktif['accent']) }};
            --cms-light-rgb: {{ $rgb($warnaAktif['light']) }};
            --cms-border-light-rgb: {{ $rgb($warnaAktif['border_light']) }};
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }

        /* Satu jenis font (Inter) untuk seluruh area admin, termasuk heading/serif */
        body[data-admin-layout="hostinger"],
        body[data-admin-layout="hostinger"] * {
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        }

        /* Flatpickr membawa font-family !important sendiri */
        body[data-admin-layout="hostinger"] .flatpickr-calendar,
        body[data-admin-layout="hostinger"] .flatpickr-calendar * {
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        }

        [x-cloak] {
            display: none !important;
        }

        /* Custom scrollbar for clean hPanel look */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: #D5D7E0;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #B4B8C7;
        }

        /* Custom checkbox hPanel */
        .h-checkbox {
            appearance: none;
            -webkit-appearance: none;
            width: 17px;
            height: 17px;
            border: 1.5px solid #B8BCC8;
            border-radius: 4px;
            background-color: #ffffff;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
        }
        .h-checkbox:checked {
            background-color: var(--cms-primary);
            border-color: var(--cms-primary);
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 14 14' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M3 7.5L5.5 10L11 4.5' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
            background-size: 12px 12px;
            background-position: center;
            background-repeat: no-repeat;
        }
        .h-checkbox:disabled {
            background-color: #EBEDF2;
            border-color: #D7DAE3;
            cursor: not-allowed;
        }
        .h-checkbox:focus-visible {
            outline: 2px solid rgba(var(--cms-primary-rgb), 0.35);
            outline-offset: 1px;
        }

        /* Retema kontrol form mentah (inline) agar ikut tema hPanel */
        body[data-admin-layout="hostinger"] main :is(input, select, textarea):not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]):not([type="hidden"]):focus {
            border-color: var(--cms-primary) !important;
            box-shadow: 0 0 0 2px rgba(var(--cms-primary-rgb), 0.10) !important;
            outline: none !important;
        }
        body[data-admin-layout="hostinger"] main input[type="checkbox"],
        body[data-admin-layout="hostinger"] main input[type="radio"] {
            accent-color: var(--cms-primary);
        }

        /* Flatpickr mengikuti aksen ungu hPanel */
        .flatpickr-calendar .flatpickr-day.selected,
        .flatpickr-calendar .flatpickr-day.startRange,
        .flatpickr-calendar .flatpickr-day.endRange {
            background: var(--cms-primary) !important;
            border-color: var(--cms-primary) !important;
        }
        .flatpickr-calendar .flatpickr-day.today {
            border-color: var(--cms-primary) !important;
        }
        .flatpickr-calendar .flatpickr-time input:focus,
        .flatpickr-calendar .flatpickr-time input:hover {
            background: var(--cms-light) !important;
        }

        /* Sidebar icons: hPanel memakai stroke 1.7 */
        aside .lucide {
            stroke-width: 1.7;
        }

        /* Agent glowing pill icon */
        .agent-orb {
            background: radial-gradient(circle at 30% 30%, var(--cms-accent) 0%, var(--cms-primary) 45%, var(--cms-primary-hover) 100%);
            box-shadow: 0 0 10px rgba(var(--cms-primary-rgb), 0.75);
        }

        /* Referral banner gradient */
        .referral-pill {
            background: linear-gradient(90deg, #271E54 0%, #3E2D84 100%);
            border: 1px solid rgba(var(--cms-accent-rgb), 0.35);
        }

        /* Smooth modal & toast animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: none; }
        }
        .animate-fade-in {
            animation: fadeIn 0.2s ease-out;
        }

        /* Penyesuaian warna tema pada komponen konten CMS */
        .admin-theme-btn-primary,
        button.bg-\[\#0049B8\],
        a.bg-\[\#0049B8\] {
            background-color: var(--cms-primary) !important;
            border-color: var(--cms-primary) !important;
        }
        button.bg-\[\#0049B8\]:hover,
        a.bg-\[\#0049B8\]:hover {
            background-color: var(--cms-primary-hover) !important;
            border-color: var(--cms-primary-hover) !important;
        }
        button[class*="bg-[#0049B8]"] {
            background-color: var(--cms-primary) !important;
            border-color: var(--cms-primary) !important;
            box-shadow: 0 4px 6px -1px {{ $warnaAktif['primary'] }}35 !important;
        }

        .admin-form-header {
            background-color: #FFFFFF !important;
        }

        div[class*="bg-[#EDF8FF]"][class*="border-[#B5E1FF]"] {
            background-color: {{ $warnaAktif['light'] }} !important;
            border-color: {{ $warnaAktif['border_light'] }} !important;
        }
        div[class*="bg-[#EDF8FF]"][class*="border-[#B5E1FF]"] .text-\[\#0049B8\],
        div[class*="bg-[#EDF8FF]"][class*="border-[#B5E1FF]"] h4,
        div[class*="bg-[#EDF8FF]"][class*="border-[#B5E1FF]"] i {
            color: var(--cms-primary) !important;
        }

        div[class*="from-[#00163B]"][class*="to-[#002559]"] {
            background-image: linear-gradient(to bottom right, #0F172A, {{ $warnaAktif['hover'] }}95, var(--cms-primary)) !important;
        }
        div[class*="from-[#00163B]"][class*="to-[#002559]"] .text-\[\#85CEFF\] {
            color: {{ $warnaAktif['accent'] }} !important;
        }

        ::selection {
            background-color: var(--cms-primary) !important;
            color: #ffffff !important;
        }

        .admin-theme-header-emblem {
            background-image: linear-gradient(to top right, {{ $warnaAktif['gradient_from'] }}, {{ $warnaAktif['gradient_via'] }}, {{ $warnaAktif['gradient_to'] }}) !important;
        }
        .admin-theme-header-badge {
            background-color: {{ $warnaAktif['light'] }} !important;
            border-color: {{ $warnaAktif['border_light'] }} !important;
            color: var(--cms-primary) !important;
        }
        .admin-theme-header-dot {
            background-color: var(--cms-primary) !important;
        }
        .admin-theme-header-ambient {
            background-color: {{ $warnaAktif['primary'] }}15 !important;
        }

        .from-\[\#1F93FF\].via-\[\#0049B8\],
        .from-\[\#1F93FF\].to-\[\#0049B8\],
        div[class*="from-[#1F93FF]"][class*="to-[#0049B8]"] {
            background-image: linear-gradient(to top right, {{ $warnaAktif['gradient_from'] }}, {{ $warnaAktif['gradient_via'] }}, {{ $warnaAktif['gradient_to'] }}) !important;
        }
        .to-\[\#EDF8FF\]\/50,
        .to-\[\#EDF8FF\]\/40 {
            --tw-gradient-to: {{ $warnaAktif['light'] }} !important;
        }
        .bg-\[\#EDF8FF\],
        div[class*="bg-[#EDF8FF]"] {
            background-color: {{ $warnaAktif['light'] }} !important;
        }
        .border-\[\#B5E1FF\],
        div[class*="border-[#B5E1FF]"] {
            border-color: {{ $warnaAktif['border_light'] }} !important;
        }
        .text-\[\#0049B8\],
        span[class*="text-[#0049B8]"] {
            color: var(--cms-primary) !important;
        }
        .bg-\[\#0049B8\] {
            background-color: var(--cms-primary) !important;
        }
        .border-\[\#0049B8\] {
            border-color: var(--cms-primary) !important;
        }
        .border-\[\#0049B8\]\/30 {
            border-color: {{ $warnaAktif['primary'] }}4d !important;
        }
        .border-\[\#0049B8\]\/50 {
            border-color: {{ $warnaAktif['primary'] }}80 !important;
        }
        .ring-\[\#0049B8\] {
            --tw-ring-color: var(--cms-primary) !important;
        }
        .focus\:border-\[\#0049B8\]:focus {
            border-color: var(--cms-primary) !important;
        }
        .focus\:ring-\[\#0049B8\]\/10:focus,
        .focus\:ring-\[\#0049B8\]\/20:focus {
            --tw-ring-color: {{ $warnaAktif['primary'] }}33 !important;
        }
        .hover\:border-\[\#0049B8\]\/50:hover {
            border-color: {{ $warnaAktif['primary'] }}80 !important;
        }
        .hover\:text-\[\#0049B8\]:hover {
            color: var(--cms-primary) !important;
        }
        .hover\:bg-\[\#EDF8FF\]:hover {
            background-color: {{ $warnaAktif['light'] }} !important;
        }
        .hover\:border-\[\#B5E1FF\]:hover {
            border-color: {{ $warnaAktif['border_light'] }} !important;
        }

        /* Sisa utilitas biru lama → palet ungu hPanel (tombol & aksi di semua menu) */
        body[data-admin-layout="hostinger"] .hover\:bg-\[\#003580\]:hover,
        body[data-admin-layout="hostinger"] .hover\:bg-\[\#0049B8\]:hover {
            background-color: var(--cms-primary-hover) !important;
        }
        body[data-admin-layout="hostinger"] .bg-\[\#0049B8\]\/10 {
            background-color: rgba(var(--cms-primary-rgb), 0.10) !important;
        }
        body[data-admin-layout="hostinger"] .bg-\[\#0049B8\]\/30 {
            background-color: rgba(var(--cms-primary-rgb), 0.30) !important;
        }
        body[data-admin-layout="hostinger"] .text-\[\#0049B8\]\/70 {
            color: rgba(var(--cms-primary-rgb), 0.70) !important;
        }
        body[data-admin-layout="hostinger"] .border-\[\#0049B8\]\/20 {
            border-color: rgba(var(--cms-primary-rgb), 0.20) !important;
        }
        body[data-admin-layout="hostinger"] .border-\[\#0049B8\]\/40,
        body[data-admin-layout="hostinger"] .hover\:border-\[\#0049B8\]\/40:hover,
        body[data-admin-layout="hostinger"] .hover\:border-\[\#0049B8\]\/50:hover {
            border-color: rgba(var(--cms-primary-rgb), 0.40) !important;
        }
        body[data-admin-layout="hostinger"] .hover\:border-\[\#0049B8\]:hover {
            border-color: var(--cms-primary) !important;
        }
        body[data-admin-layout="hostinger"] .bg-\[\#EDF8FF\]\/30 {
            background-color: rgba(var(--cms-light-rgb), 0.30) !important;
        }
        body[data-admin-layout="hostinger"] .bg-\[\#EDF8FF\]\/40 {
            background-color: rgba(var(--cms-light-rgb), 0.40) !important;
        }
        body[data-admin-layout="hostinger"] .bg-\[\#EDF8FF\]\/60 {
            background-color: rgba(var(--cms-light-rgb), 0.60) !important;
        }
        body[data-admin-layout="hostinger"] .bg-\[\#EDF8FF\]\/80,
        body[data-admin-layout="hostinger"] .hover\:bg-\[\#EDF8FF\]\/80:hover {
            background-color: rgba(var(--cms-light-rgb), 0.80) !important;
        }
        body[data-admin-layout="hostinger"] .border-\[\#B5E1FF\]\/60,
        body[data-admin-layout="hostinger"] .border-\[\#B5E1FF\]\/80 {
            border-color: rgba(216, 204, 255, 0.60) !important;
        }
        body[data-admin-layout="hostinger"] .text-\[\#B5E1FF\] {
            color: var(--cms-border-light) !important;
        }
        body[data-admin-layout="hostinger"] .from-\[\#0049B8\] {
            --tw-gradient-from: var(--cms-primary) var(--tw-gradient-from-position) !important;
            --tw-gradient-to: rgba(var(--cms-primary-rgb), 0) var(--tw-gradient-to-position) !important;
            --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
        }
        body[data-admin-layout="hostinger"] .via-\[\#0049B8\] {
            --tw-gradient-to: rgba(var(--cms-primary-rgb), 0) var(--tw-gradient-to-position) !important;
            --tw-gradient-stops: var(--tw-gradient-from), var(--cms-primary) var(--tw-gradient-via-position), var(--tw-gradient-to) !important;
        }
        body[data-admin-layout="hostinger"] .to-\[\#0049B8\] {
            --tw-gradient-to: var(--cms-primary) var(--tw-gradient-to-position) !important;
        }

        /* Utilitas brand coral (tema Basic) → ungu hPanel */
        body[data-admin-layout="hostinger"] .bg-brand-500 {
            background-color: var(--cms-primary) !important;
        }
        body[data-admin-layout="hostinger"] .bg-brand-50 {
            background-color: var(--cms-light) !important;
        }
        body[data-admin-layout="hostinger"] .hover\:bg-brand-500:hover,
        body[data-admin-layout="hostinger"] .hover\:bg-brand-600:hover {
            background-color: var(--cms-primary-hover) !important;
        }
        body[data-admin-layout="hostinger"] .text-brand-500 {
            color: var(--cms-primary) !important;
        }
        body[data-admin-layout="hostinger"] .hover\:text-brand-500:hover,
        body[data-admin-layout="hostinger"] .hover\:text-brand-600:hover {
            color: var(--cms-primary-hover) !important;
        }
        body[data-admin-layout="hostinger"] .border-brand-500 {
            border-color: var(--cms-primary) !important;
        }
        body[data-admin-layout="hostinger"] .hover\:border-brand-400:hover,
        body[data-admin-layout="hostinger"] .hover\:border-brand-500:hover {
            border-color: var(--cms-accent) !important;
        }
        body[data-admin-layout="hostinger"] .shadow-btn-coral {
            box-shadow: 0 4px 14px rgba(var(--cms-primary-rgb), 0.22) !important;
        }
        body[data-admin-layout="hostinger"] [data-admin-content] {
            max-width: 1040px;
            transition: max-width 300ms ease;
        }
        html[data-content-width="full"] body[data-admin-layout="hostinger"] [data-admin-content] {
            max-width: none;
        }
    </style>

    <script>
        document.documentElement.dataset.contentWidth =
            localStorage.getItem('cms_content_width') === 'full' ? 'full' : 'center';
    </script>
</head>

<body
    x-data="{
        mobileOpen: false,
        drawerOpen: false,
        toast: false,
        toastMsg: '',
        q: '',
        menus: @js($menuCepat),
        searchVisible: localStorage.getItem('cms_quick_search') !== 'false',
        contentWidth: localStorage.getItem('cms_content_width') === 'full' ? 'full' : 'center',
        setContentWidth(mode) {
            this.contentWidth = mode;
            localStorage.setItem('cms_content_width', mode);
            document.documentElement.dataset.contentWidth = mode;
        },
        init() {
            const mode = localStorage.getItem('cms_content_width') === 'full' ? 'full' : 'center';
            this.contentWidth = mode;
            document.documentElement.dataset.contentWidth = mode;
        },
        toggleSearch() {
            this.searchVisible = !this.searchVisible;
            localStorage.setItem('cms_quick_search', this.searchVisible ? 'true' : 'false');
        },
        focusSearch() {
            this.searchVisible = true;
            localStorage.setItem('cms_quick_search', 'true');
            this.$nextTick(() => this.$refs.quickInput?.focus());
        },
        closeSearch() {
            this.q = '';
            this.searchVisible = false;
            localStorage.setItem('cms_quick_search', 'false');
        },
        notify(msg) {
            this.toastMsg = msg;
            this.toast = true;
            clearTimeout(this._toastTimer);
            this._toastTimer = setTimeout(() => { this.toast = false; }, 2800);
        },
        get hasil() {
            const t = this.q.trim().toLowerCase();
            if (!t) return [];
            return this.menus.filter(m => m.label.toLowerCase().includes(t) || m.keywords.includes(t)).slice(0, 6);
        }
    }"
    @keydown.window="if (($event.ctrlKey || $event.metaKey) && !$event.shiftKey && !$event.altKey && $event.key.toLowerCase() === 'k') { $event.preventDefault(); focusSearch(); }"
    @keydown.escape.window="if (searchVisible && (q.trim().length > 0 || $event.target === $refs.quickInput)) closeSearch()"
    class="bg-hpanel-dark text-hpanel-text antialiased overflow-hidden h-screen flex flex-col"
    style="font-family: 'Inter', system-ui, -apple-system, sans-serif;"
    data-admin-layout="hostinger">

    <!-- ==================== TOP NAVIGATION BAR ==================== -->
    <header class="h-[54px] bg-hpanel-dark px-3 sm:px-4 flex items-center justify-between shrink-0 z-30 select-none">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
            <button type="button" @click="mobileOpen = true" class="lg:hidden text-white/80 hover:text-white p-1.5 rounded-lg hover:bg-white/10 transition" aria-label="Buka menu">
                <i data-lucide="menu" class="w-5 h-5"></i>
            </button>

            <a href="{{ route('admin.dashboard') }}" wire:navigate class="flex items-center group shrink-0" aria-label="{{ $cmsNamaSitus }}">
                @if(!empty($cmsLogoUrl))
                    <img src="{{ $cmsLogoUrl }}" class="w-6 h-6 object-contain group-hover:opacity-90 transition" alt="{{ $cmsNamaSitus }}">
                @else
                    <svg class="w-6 h-6 text-white group-hover:opacity-90 transition" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M4 2.5L9.2 5.4V10.1L14.8 13.2V5.4L20 2.5V21.5L14.8 18.6V14.8L9.2 11.7V18.6L4 21.5V2.5Z"/>
                    </svg>
                @endif
            </a>

            <a href="{{ route('beranda') }}" target="_blank"
                class="referral-pill hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full text-white text-[12px] font-medium hover:brightness-110 transition">
                <span class="w-4 h-4 rounded-full bg-white text-[#2C215C] flex items-center justify-center">
                    <i data-lucide="globe" class="w-2.5 h-2.5"></i>
                </span>
                <span>Lihat Portal Publik</span>
            </a>
        </div>

        <div class="flex items-center gap-2 sm:gap-3">
            <a href="{{ route('admin.profil') }}" wire:navigate
                class="flex items-center gap-2 pl-1.5 pr-3 py-1 rounded-full bg-[#241B4B] border border-[#4D3B9E]/60 hover:bg-[#2F2361] transition text-white text-xs font-medium min-w-0"
                title="Profil Saya">
                <span class="w-6 h-6 rounded-full agent-orb flex items-center justify-center overflow-hidden shrink-0">
                    @if($navUser?->foto_profil_url)
                        <img src="{{ $navUser->foto_profil_url }}" class="w-full h-full object-cover" alt="{{ $navUser->nama_lengkap }}">
                    @else
                        <span class="text-white text-[9px] font-bold">{{ strtoupper(substr($navUser?->nama_lengkap ?? 'AD', 0, 2)) }}</span>
                    @endif
                </span>
                <span class="hidden sm:block truncate max-w-[120px]">{{ $navUser?->nama_lengkap ?? 'Administrator' }}</span>
            </a>

            <button type="button" @click="drawerOpen = true"
                class="w-8 h-8 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/10 transition"
                aria-label="Asisten CMS" title="Asisten CMS">
                <i data-lucide="sparkles" class="w-[18px] h-[18px]"></i>
            </button>

            <button type="button" @click="notify('Belum ada notifikasi baru saat ini.')"
                class="w-8 h-8 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/10 transition relative"
                aria-label="Notifikasi">
                <i data-lucide="bell" class="w-[18px] h-[18px]"></i>
            </button>

            <form action="{{ route('admin.keluar') }}" method="POST">
                @csrf
                <button type="submit" title="Keluar dari CMS"
                    class="w-8 h-8 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/10 transition cursor-pointer"
                    aria-label="Keluar">
                    <i data-lucide="log-out" class="w-[18px] h-[18px]"></i>
                </button>
            </form>
        </div>
    </header>

    <!-- ==================== MAIN APP FRAME (ROUNDED INSIDE DARK SHELL) ==================== -->
    <div class="flex-1 flex overflow-hidden mx-0 sm:mx-1.5 mb-0 sm:mb-1.5 rounded-t-2xl sm:rounded-2xl bg-hpanel-bg relative shadow-2xl">

        <!-- Mobile Backdrop -->
        <div x-show="mobileOpen" x-cloak @click="mobileOpen = false" class="fixed inset-0 bg-black/40 z-30 lg:hidden"></div>

        <!-- ==================== LEFT SIDEBAR ==================== -->
        <aside
            :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed lg:static inset-y-0 left-0 z-40 w-[280px] lg:w-[236px] bg-hpanel-sidebar border-r border-gray-200/80 shadow-2xl lg:shadow-none flex flex-col transition-transform duration-200 lg:translate-x-0 shrink-0 select-none">
            <div class="flex flex-col flex-1 min-h-0">
                @include('components.layouts.tema.partials.hostinger-nav')
            </div>
        </aside>

        <!-- ==================== MAIN CONTENT AREA ==================== -->
        <main class="flex-1 overflow-y-auto bg-hpanel-bg relative">
            <div data-admin-content class="mx-auto px-4 sm:px-8 pt-6 sm:pt-7 pb-28 animate-fade-in select-text">
                {{ $slot }}
            </div>

            <!-- ==================== FLOATING QUICK SEARCH BAR (BOTTOM CENTER) ==================== -->
            <div class="fixed bottom-5 left-1/2 lg:left-[calc(50%+118px)] -translate-x-1/2 w-[92%] max-w-[460px] z-20 transition-all duration-200"
                x-show="searchVisible" x-cloak>
                <form @submit.prevent="hasil.length ? window.location.href = hasil[0].url : notify('Menu tidak ditemukan.')"
                    class="bg-white border border-gray-200/90 rounded-full shadow-[0_8px_30px_rgba(20,16,40,0.12)] px-3.5 py-2 flex items-center gap-2.5">
                    <span class="text-hpanel-purple shrink-0 pl-1">
                        <i data-lucide="sparkles" class="w-[18px] h-[18px]"></i>
                    </span>

                    <input x-ref="quickInput" x-model="q" type="text" placeholder="Cari menu atau halaman"
                        class="flex-1 bg-transparent text-[13.5px] text-hpanel-text placeholder-gray-400 focus:outline-none min-w-0" />

                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" @click="notify('Input suara belum tersedia di panel admin.')"
                            class="w-8 h-8 rounded-full flex items-center justify-center text-gray-500 hover:text-hpanel-text hover:bg-gray-100 transition"
                            aria-label="Input suara">
                            <i data-lucide="mic" class="w-4 h-4"></i>
                        </button>

                        <button type="submit"
                            :class="q.trim().length > 0 ? 'bg-hpanel-purple text-white shadow-sm' : 'bg-gray-100 text-gray-400'"
                            class="w-8 h-8 rounded-full flex items-center justify-center transition"
                            aria-label="Cari menu">
                            <i data-lucide="arrow-up" class="w-4 h-4"></i>
                        </button>

                        <div class="w-px h-4 bg-gray-200 mx-0.5"></div>

                        <button type="button" @click="drawerOpen = true"
                            class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-600 hover:text-hpanel-text hover:bg-gray-100 transition"
                            aria-label="Buka panel bantuan">
                            <i data-lucide="panel-left" class="w-4 h-4"></i>
                        </button>
                    </div>
                </form>

                <!-- Hasil pencarian cepat -->
                <div x-show="q.trim().length > 0" x-cloak
                    class="absolute bottom-full left-0 right-0 mb-2 bg-white border border-gray-200/90 rounded-2xl shadow-xl overflow-hidden animate-fade-in">
                    <template x-if="hasil.length">
                        <div class="py-1.5">
                            <template x-for="m in hasil" :key="m.url">
                                <a :href="m.url" class="block px-4 py-2 text-[13px] text-hpanel-text hover:bg-gray-50" x-text="m.label"></a>
                            </template>
                        </div>
                    </template>
                    <template x-if="!hasil.length">
                        <div class="px-4 py-3 text-[13px] text-hpanel-muted">Tidak ada menu yang cocok.</div>
                    </template>
                </div>
            </div>
        </main>
    </div>

    <!-- ==================== SLIDE-OVER BANTUAN (PADANAN AGENT DRAWER) ==================== -->
    <div x-show="drawerOpen" x-cloak @click="drawerOpen = false" class="fixed inset-0 bg-black/40 z-40"></div>
    <div :class="drawerOpen ? 'translate-x-0' : 'translate-x-full'"
        class="fixed inset-y-0 right-0 z-50 w-full max-w-[380px] bg-white shadow-2xl border-l border-gray-200 flex flex-col transition-transform duration-200">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between bg-[#141028] text-white shrink-0">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-full agent-orb flex items-center justify-center shrink-0">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5 text-white"></i>
                </span>
                <div>
                    <h3 class="text-[13px] font-bold leading-tight">Asisten CMS</h3>
                    <p class="text-[10.5px] text-white/70">Navigasi cepat panel admin</p>
                </div>
            </div>
            <button type="button" @click="drawerOpen = false"
                class="p-1 rounded-md text-white/70 hover:text-white hover:bg-white/10 transition-colors" aria-label="Tutup panel">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-2 space-y-2 bg-hpanel-bg text-[12.5px]">
            <div class="bg-white border border-gray-200/80 rounded-xl rounded-tl-sm p-2.5 text-[12px] leading-relaxed text-gray-600 shadow-xs">
                Pilih menu di bawah untuk berpindah halaman dengan cepat.
            </div>
            <div class="bg-white border border-gray-200/80 rounded-xl rounded-tl-sm p-1 shadow-xs divide-y divide-gray-100">
                <template x-for="m in menus" :key="m.url">
                    <a :href="m.url"
                        class="flex items-center justify-between gap-2.5 px-2.5 py-1.5 rounded-md text-[12.5px] font-medium text-hpanel-text hover:bg-gray-50 transition-colors">
                        <span x-text="m.label"></span>
                        <svg class="w-3 h-3 text-gray-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </template>
            </div>
            <div class="bg-white border border-gray-200/80 rounded-xl px-2.5 py-2 shadow-xs flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[12px] font-semibold text-hpanel-text">Pencarian Cepat</p>
                    <p class="text-[11px] text-gray-500">Tampilkan kolom cari menu di bawah halaman.
                        <kbd class="ml-1 px-1.5 py-0.5 rounded border border-gray-200 bg-gray-50 text-[10.5px] font-semibold text-gray-600">Ctrl K</kbd>
                    </p>
                </div>
                <button type="button" @click="toggleSearch()" role="switch" :aria-checked="searchVisible.toString()"
                    :class="searchVisible ? 'bg-hpanel-purple' : 'bg-gray-200 hover:bg-gray-300'"
                    class="relative w-8 h-[18px] rounded-full transition-colors shrink-0 cursor-pointer"
                    aria-label="Tampilkan bilah pencarian cepat">
                    <span :class="searchVisible ? 'translate-x-[16px]' : 'translate-x-[2px]'"
                        class="absolute top-[2px] left-0 w-3.5 h-3.5 rounded-full bg-white shadow-[0_1px_2px_rgba(0,0,0,0.15)] transition-transform"></span>
                </button>
            </div>
        </div>
        <form @submit.prevent="hasil.length ? window.location.href = hasil[0].url : notify('Menu tidak ditemukan.')"
            class="p-2 border-t border-gray-100 bg-white flex items-center gap-1.5 shrink-0">
            <input x-model="q" type="text" placeholder="Cari menu..."
                class="flex-1 bg-gray-100 rounded-md px-2.5 py-1.5 text-[12.5px] focus:outline-none focus:ring-2 focus:ring-hpanel-purple/20" />
            <button type="submit"
                class="px-3 py-1.5 rounded-md bg-hpanel-purple hover:bg-hpanel-purpleHover text-white text-[12px] font-semibold transition-colors">Kirim</button>
        </form>
    </div>

    <!-- ==================== TOAST NOTIFICATION ==================== -->
    <div x-show="toast" x-cloak
        class="fixed top-16 right-5 z-50 bg-[#141028] text-white text-[13px] font-medium px-4 py-3 rounded-xl shadow-xl border border-white/10 flex items-center gap-2.5 animate-fade-in">
        <span class="w-2 h-2 rounded-full bg-hpanel-green shrink-0"></span>
        <span x-text="toastMsg"></span>
    </div>

    @livewireScripts
</body>
</html>
