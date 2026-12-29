<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $hp = \App\Support\TemaPanel::hostinger();
        $cmsNamaSitus = \App\Models\Core\PengaturanSitus::ambil('nama_situs', 'Starterkit CMS');
        // FR-FV-2: `ambilUrl()` mengembalikan signed URL S3 yang memuat
        // `X-Amz-Credential` ke halaman publik /admin/masuk. Rute stream dipakai.
        $cmsFaviconUrl = \App\Support\SeoSitus::faviconUrl();
        $cmsTemaAdmin = \App\Models\Core\PengaturanSitus::ambil('warna_tema_admin', 'blue');

        $temaMap = [
            'hostinger' => [
                'primary' => '#673DE6',
                'hover' => '#552BD4',
                'accent' => '#8B72F0',
                'light' => '#F0ECFF',
                'border_light' => '#D8CCFF',
                'gradient_from' => '#673DE6',
                'gradient_via' => '#7C5CE8',
                'gradient_to' => '#8B72F0',
                'panel_bg' => 'from-[#12112E] via-[#1A1847] to-[#0A091E]',
                'panel_glow1' => '#8B72F0',
                'panel_glow2' => '#673DE6',
            ],
            'blue' => [
                'primary' => '#0049B8',
                'hover' => '#003580',
                'accent' => '#1F93FF',
                'light' => '#EDF8FF',
                'border_light' => '#B5E1FF',
                'gradient_from' => '#0049B8',
                'gradient_via' => '#005CE6',
                'gradient_to' => '#1F93FF',
                'panel_bg' => 'from-[#0F142E] via-[#151D44] to-[#0A0D20]',
                'panel_glow1' => '#1F93FF',
                'panel_glow2' => '#0049B8',
            ],
            'emerald' => [
                'primary' => '#059669',
                'hover' => '#047857',
                'accent' => '#10B981',
                'light' => '#ECFDF5',
                'border_light' => '#A7F3D0',
                'gradient_from' => '#047857',
                'gradient_via' => '#059669',
                'gradient_to' => '#10B981',
                'panel_bg' => 'from-[#062016] via-[#0B2E21] to-[#04160F]',
                'panel_glow1' => '#10B981',
                'panel_glow2' => '#059669',
            ],
            'red' => [
                'primary' => '#DC2626',
                'hover' => '#B91C1C',
                'accent' => '#EF4444',
                'light' => '#FEF2F2',
                'border_light' => '#FECACA',
                'gradient_from' => '#B91C1C',
                'gradient_via' => '#DC2626',
                'gradient_to' => '#EF4444',
                'panel_bg' => 'from-[#220B0B] via-[#311111] to-[#170606]',
                'panel_glow1' => '#EF4444',
                'panel_glow2' => '#DC2626',
            ],
            'indigo' => [
                'primary' => '#4F46E5',
                'hover' => '#4338CA',
                'accent' => '#6366F1',
                'light' => '#EEF2FF',
                'border_light' => '#C7D2FE',
                'gradient_from' => '#4338CA',
                'gradient_via' => '#4F46E5',
                'gradient_to' => '#6366F1',
                'panel_bg' => 'from-[#12112E] via-[#1A1847] to-[#0A091E]',
                'panel_glow1' => '#6366F1',
                'panel_glow2' => '#4F46E5',
            ],
            'amber' => [
                'primary' => '#D97706',
                'hover' => '#B45309',
                'accent' => '#F59E0B',
                'light' => '#FFFBEB',
                'border_light' => '#FDE68A',
                'gradient_from' => '#B45309',
                'gradient_via' => '#D97706',
                'gradient_to' => '#F59E0B',
                'panel_bg' => 'from-[#241705] via-[#352207] to-[#170E02]',
                'panel_glow1' => '#F59E0B',
                'panel_glow2' => '#D97706',
            ],
            'slate' => [
                'primary' => '#334155',
                'hover' => '#1E293B',
                'accent' => '#64748B',
                'light' => '#F8FAFC',
                'border_light' => '#CBD5E1',
                'gradient_from' => '#1E293B',
                'gradient_via' => '#334155',
                'gradient_to' => '#64748B',
                'panel_bg' => 'from-[#0F172A] via-[#1E293B] to-[#0A0F1D]',
                'panel_glow1' => '#64748B',
                'panel_glow2' => '#334155',
            ],
        ];

        $warnaAktif = $temaMap[$cmsTemaAdmin] ?? $temaMap['blue'];

        $rgb = function (string $hex): string {
            $hex = ltrim($hex, '#');
            if (strlen($hex) === 3) {
                $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
            }
            return hexdec(substr($hex, 0, 2)) . ' ' . hexdec(substr($hex, 2, 2)) . ' ' . hexdec(substr($hex, 4, 2));
        };
    @endphp
    <title>{{ $title ?? ($cmsNamaSitus . ' - Autentikasi') }}</title>
    {{-- Halaman autentikasi tidak boleh diindeks (FR-SEO-6). --}}
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/x-icon" href="{{ $cmsFaviconUrl }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\SeoSitus::appleTouchIconUrl() }}">
    
    <!-- Google Fonts Plus Jakarta Sans / Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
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
            font-family: 'Plus Jakarta Sans', sans-serif; 
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .animate-spin-custom {
            animation: spin 0.8s linear infinite;
        }

        /* Dynamic Theme Overrides for Auth Layout */
        ::selection,
        .selection\:bg-\[\#0049B8\]::selection {
            background-color: var(--cms-primary) !important;
            color: #ffffff !important;
        }

        /* Left Hero Panel Background Gradient */
        .auth-hero-panel {
            background: linear-gradient(135deg, {{ $warnaAktif['hover'] }} 0%, {{ $warnaAktif['primary'] }} 45%, #0B0E1B 100%) !important;
        }

        /* Right Panel & Body Background Pure Crisp White */
        body,
        .auth-right-panel,
        div.flex-1.min-h-screen {
            background-color: #FFFFFF !important;
        }

        /* Left Hero Ambient Glow Orbs */
        .auth-hero-panel div[class*="rounded-full"][class*="blur-3xl"] {
            background-color: {{ $warnaAktif['accent'] }}40 !important;
        }

        /* Left Hero Panel Badges & Dots */
        .lg\:w-1\/2 .bg-\[\#85CEFF\],
        .lg\:w-1\/2 span[class*="bg-[#85CEFF]"] {
            background-color: {{ $warnaAktif['accent'] }} !important;
        }
        .lg\:w-1\/2 .text-\[\#85CEFF\],
        .lg\:w-1\/2 .text-\[\#B5E1FF\],
        .lg\:w-1\/2 i[class*="text-[#85CEFF]"] {
            color: {{ $warnaAktif['accent'] }} !important;
        }
        .lg\:w-1\/2 .bg-\[\#0049B8\]\/40,
        .lg\:w-1\/2 .bg-\[\#0049B8\]\/30 {
            background-color: {{ $warnaAktif['primary'] }}55 !important;
            border-color: {{ $warnaAktif['accent'] }}55 !important;
        }

        /* Primary action buttons */
        button.bg-\[\#0049B8\],
        a.bg-\[\#0049B8\],
        .btn-theme-primary {
            background-color: var(--cms-primary) !important;
            border-color: var(--cms-primary) !important;
        }
        button.bg-\[\#0049B8\]:hover,
        a.bg-\[\#0049B8\]:hover,
        .btn-theme-primary:hover {
            background-color: var(--cms-primary-hover) !important;
            border-color: var(--cms-primary-hover) !important;
        }

        /* Primary text links & accents */
        .text-\[\#0049B8\],
        a[class*="text-[#0049B8]"] {
            color: var(--cms-primary) !important;
        }
        .text-\[\#0049B8\]:hover,
        a[class*="text-[#0049B8]"]:hover,
        .hover\:text-\[\#0049B8\]:hover {
            color: var(--cms-primary-hover) !important;
        }
        .text-\[\#85CEFF\],
        .text-\[\#B5E1FF\] {
            color: {{ $warnaAktif['accent'] }} !important;
        }

        /* Background light badges & borders */
        .bg-\[\#EDF8FF\],
        div[class*="bg-[#EDF8FF]"],
        span[class*="bg-[#EDF8FF]"] {
            background-color: {{ $warnaAktif['light'] }} !important;
        }
        .border-\[\#B5E1FF\],
        div[class*="border-[#B5E1FF]"],
        span[class*="border-[#B5E1FF]"] {
            border-color: {{ $warnaAktif['border_light'] }} !important;
        }

        /* Inputs focus ring & border (override arbitrary tailwind ring) */
        input:focus {
            border-color: var(--cms-primary) !important;
            --tw-ring-color: {{ $warnaAktif['primary'] }}33 !important;
        }
        .focus\:border-\[\#0049B8\]:focus {
            border-color: var(--cms-primary) !important;
        }
        .focus\:ring-\[\#0049B8\]\/10:focus,
        .focus\:ring-\[\#0049B8\]\/20:focus {
            --tw-ring-color: {{ $warnaAktif['primary'] }}33 !important;
        }

        /* Prevent unwanted background on input fields */
        input[type="email"],
        input[type="password"],
        input[type="text"],
        input[type="tel"] {
            color: #0F172A !important;
        }

        /* Logo icon avatar box in auth pages */
        .rounded-2xl.bg-\[\#0049B8\],
        .rounded-xl.bg-\[\#0049B8\],
        .rounded-full.bg-\[\#0049B8\],
        div[class*="bg-[#0049B8]"]:not(.lg\:w-1\/2) {
            background-color: var(--cms-primary) !important;
        }
        
        /* Mobile top gradient glow */
        .lg\:hidden.bg-gradient-to-b.from-\[\#151A38\],
        .lg\:hidden.bg-\[\#1F2855\] {
            background: linear-gradient(to bottom, {{ $warnaAktif['primary'] }}, transparent) !important;
        }

        /* Checkbox accent */
        input[type="checkbox"]:checked {
            background-color: var(--cms-primary) !important;
            border-color: var(--cms-primary) !important;
        }

        @if($hp)
        /* Hostinger (hPanel) overrides */
        ::selection,
        .selection\:bg-\[\#0049B8\]::selection {
            background-color: #673DE6 !important;
            color: #ffffff !important;
        }
        body {
            background-color: #F8F9FB !important;
        }
        .auth-hero-panel {
            background: #FFFFFF !important;
            border-right: 1px solid #E5E7EB;
        }
        .auth-hero-panel div[class*="blur-3xl"],
        .auth-hero-panel div[class*="blur-\[120px\]"],
        .auth-hero-panel div[class*="blur-\[140px\]"] {
            background-color: rgba(103, 61, 230, 0.06) !important;
        }
        .auth-right-panel,
        div.flex-1.min-h-screen {
            background-color: #F8F9FB !important;
        }
        input:focus {
            border-color: #673DE6 !important;
            --tw-ring-color: rgba(103, 61, 230, 0.15) !important;
        }
        input[type="checkbox"]:checked {
            background-color: #673DE6 !important;
            border-color: #673DE6 !important;
        }
        .lg\:hidden.bg-gradient-to-b.from-\[\#151A38\],
        .lg\:hidden.bg-\[\#1F2855\] {
            background: none !important;
        }
        @endif
    </style>
</head>
<body class="h-full bg-slate-50 text-slate-900 antialiased overflow-x-hidden" style="--tw-selection-bg: var(--cms-primary); --tw-selection-text: #fff;">
    
    {{ $slot }}

    @livewireScripts
</body>
</html>
