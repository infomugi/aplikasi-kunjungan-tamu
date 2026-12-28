<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Executive Media Intelligence Report - {{ $situs['nama'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 76px 34px 44px 34px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8.7pt;
            line-height: 1.58;
            color: #243244;
            background: #ffffff;
        }

        /* ================= RUNNING HEADER ================= */
        #kepala {
            position: fixed;
            top: -61px;
            left: 0;
            right: 0;
            height: 52px;
            border-bottom: 2px solid #0b1220;
            padding-bottom: 6px;
        }

        #kepala table {
            width: 100%;
            border-collapse: collapse;
        }

        #kepala td {
            padding: 0;
            vertical-align: middle;
        }

        .brand-mark {
            font-size: 11pt;
            font-weight: 900;
            letter-spacing: -0.35px;
            color: #0b1220;
            text-transform: uppercase;
        }

        .brand-kicker {
            margin-top: 1px;
            font-size: 6.8pt;
            font-weight: 800;
            letter-spacing: 1.25px;
            color: #0284c7;
            text-transform: uppercase;
        }

        .doc-mark {
            font-size: 9.6pt;
            font-weight: 900;
            letter-spacing: 0.9px;
            color: #0284c7;
            text-transform: uppercase;
            text-align: right;
        }

        .doc-small {
            margin-top: 1px;
            font-size: 6.8pt;
            font-weight: 700;
            color: #64748b;
            text-align: right;
        }

        /* ================= HERO DASHBOARD ================= */
        .report-hero {
            margin-bottom: 16px;
            border-radius: 10px;
            overflow: hidden;
            background: #0b1220;
            color: #ffffff;
            border: 1px solid #172033;
        }

        .hero-main {
            width: 100%;
            border-collapse: collapse;
        }

        .hero-main td {
            padding: 18px 20px;
            vertical-align: middle;
        }

        .eyebrow {
            display: block;
            margin-bottom: 7px;
            font-size: 6.9pt;
            font-weight: 900;
            letter-spacing: 2.3px;
            color: #38bdf8;
            text-transform: uppercase;
        }

        .hero-title {
            margin: 0;
            font-size: 18pt;
            font-weight: 900;
            line-height: 1.12;
            letter-spacing: -0.65px;
            color: #ffffff;
            text-transform: uppercase;
        }

        .hero-desc {
            margin-top: 7px;
            font-size: 8pt;
            font-weight: 600;
            color: #cbd5e1;
            line-height: 1.45;
        }

        .score-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 7px;
        }

        .score-table td {
            padding: 9px 11px;
            border: 1px solid #26344d;
            background: #162033;
            border-radius: 7px;
            text-align: right;
        }

        .score-number {
            display: block;
            font-size: 17pt;
            font-weight: 900;
            line-height: 1;
            color: #38bdf8;
        }

        .score-label {
            display: block;
            margin-top: 3px;
            font-size: 6pt;
            font-weight: 900;
            letter-spacing: 1px;
            color: #94a3b8;
            text-transform: uppercase;
        }

        .hero-meta {
            padding: 10px 20px 12px 20px;
            border-top: 1px solid #1e2b42;
            background: #101827;
            font-size: 7.3pt;
            color: #cbd5e1;
        }

        .hero-meta strong {
            color: #ffffff;
        }

        .hero-meta .label {
            color: #64748b;
            font-weight: 900;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        /* ================= ARTICLE CARD ================= */
        .article {
            margin-bottom: 17px;
            border: 1px solid #d8e0ea;
            border-radius: 10px;
            overflow: hidden;
            background: #ffffff;
        }

        .article-head {
            page-break-inside: avoid;
        }

        .article-top {
            width: 100%;
            border-collapse: collapse;
            background: #0b1220;
            color: #ffffff;
        }

        .article-top td {
            padding: 7px 13px;
            vertical-align: middle;
        }

        .ref-id {
            font-size: 7.7pt;
            font-weight: 900;
            letter-spacing: 1.2px;
            color: #38bdf8;
            text-transform: uppercase;
        }

        .status {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 999px;
            background: #172033;
            color: #ffffff;
            font-size: 6.6pt;
            font-weight: 900;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .meta {
            width: 100%;
            border-collapse: collapse;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }

        .meta td {
            padding: 6px 13px;
            border-right: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .meta td:last-child {
            border-right: 0;
        }

        .meta-label {
            display: block;
            margin-bottom: 1px;
            font-size: 5.9pt;
            font-weight: 900;
            color: #64748b;
            letter-spacing: 0.7px;
            text-transform: uppercase;
        }

        .meta-value {
            display: block;
            font-size: 7.6pt;
            font-weight: 800;
            color: #111827;
        }

        .meta-topic {
            color: #0284c7;
        }

        .article-body {
            padding: 13px 15px 15px 15px;
        }

        .headline {
            margin: 0 0 5px 0;
            font-size: 12.2pt;
            font-weight: 900;
            line-height: 1.32;
            color: #0f172a;
            letter-spacing: -0.25px;
        }

        .public-url {
            display: block;
            margin-bottom: 10px;
            font-size: 7.1pt;
            font-weight: 700;
            color: #0284c7;
            word-break: break-all;
            word-wrap: break-word;
            text-decoration: none;
        }

        .feature-layout {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .feature-layout td {
            padding: 0;
            vertical-align: stretch;
        }

        .image-cell {
            width: 42%;
            padding-right: 10px !important;
        }

        .summary-cell {
            width: 58%;
        }

        .image-frame {
            border: 1px solid #dbe3ee;
            border-radius: 7px;
            overflow: hidden;
            background: #f1f5f9;
        }

        .image-frame img {
            width: 100%;
            display: block;
        }

        .summary-panel {
            height: 100%;
            padding: 10px 12px;
            border-radius: 7px;
            background: #eef7ff;
            border-left: 4px solid #0284c7;
        }

        .summary-label {
            display: block;
            margin-bottom: 4px;
            font-size: 6.8pt;
            font-weight: 900;
            color: #0284c7;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .summary-text {
            font-size: 8.35pt;
            font-weight: 700;
            color: #1f2937;
            line-height: 1.48;
        }

        .summary-wide {
            margin-bottom: 10px;
            padding: 10px 12px;
            border-radius: 7px;
            background: #eef7ff;
            border-left: 4px solid #0284c7;
        }

        .content {
            padding-top: 9px;
            border-top: 1px dashed #cbd5e1;
            font-size: 8.55pt;
            color: #334155;
            line-height: 1.6;
        }

        .content p {
            margin: 0 0 7px 0;
            text-align: justify;
        }

        .content h2,
        .content h3,
        .content h4 {
            margin: 9px 0 4px 0;
            color: #0f172a;
            font-weight: 900;
        }

        .content blockquote {
            margin: 0 0 8px 0;
            padding: 6px 10px;
            border-left: 3px solid #0284c7;
            background: #f8fafc;
            color: #475569;
        }

        .closing-note {
            margin-top: 20px;
            padding: 11px 14px;
            border-top: 2px solid #0b1220;
            background: #f8fafc;
            color: #64748b;
            text-align: center;
            font-size: 7.2pt;
            font-weight: 700;
            border-radius: 8px;
        }
    </style>
</head>

<body>
    <div id="kepala">
        <table>
            <tr>
                <td style="width: 55%;">
                    <div class="brand-mark">{{ $situs['nama'] }}</div>
                    <div class="brand-kicker">Executive Media Intelligence</div>
                </td>
                <td style="width: 45%;">
                    <div class="doc-mark">Rekap Laporan Media</div>
                    <div class="doc-small">{{ $filter['periode'] }} &middot; {{ number_format($total, 0, ',', '.') }} Artikel</div>
                </td>
            </tr>
        </table>
    </div>

    <section class="report-hero">
        <table class="hero-main">
            <tr>
                <td style="width: 64%;">
                    <span class="eyebrow">Premium Monitoring Brief</span>
                    <h1 class="hero-title">Executive Media Intelligence Report</h1>
                    <div class="hero-desc">Kurasi berita terpublikasi dalam format laporan eksekutif yang ringkas, visual, dan siap dibagikan kepada pimpinan.</div>
                </td>
                <td style="width: 36%;">
                    <table class="score-table">
                        <tr>
                            <td>
                                <span class="score-number">{{ number_format($total, 0, ',', '.') }}</span>
                                <span class="score-label">Total Artikel</span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span class="score-number">{{ \Illuminate\Support\Str::upper($filter['status']) }}</span>
                                <span class="score-label">Status Filter</span>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
        <div class="hero-meta">
            <span class="label">Periode:</span> <strong>{{ $filter['periode'] }}</strong>
            &nbsp;&nbsp;&middot;&nbsp;&nbsp;
            <span class="label">Kata kunci:</span> <strong>{{ $filter['kata_kunci'] !== '' ? '“' . $filter['kata_kunci'] . '”' : 'Semua Berita' }}</strong>
            &nbsp;&nbsp;&middot;&nbsp;&nbsp;
            <span class="label">Dicetak:</span> <strong>{{ $dicetak }}</strong>
        </div>
    </section>

    @forelse($artikel as $item)
        <article class="article">
            <div class="article-head">
                <table class="article-top">
                    <tr>
                        <td><span class="ref-id">REF-ID: #{{ $item['ref_id'] }}</span></td>
                        <td style="text-align: right;"><span class="status" style="border-left: 4px solid {{ $item['status_warna'] }};">{{ \Illuminate\Support\Str::upper($item['status']) }}</span></td>
                    </tr>
                </table>

                <table class="meta">
                    <tr>
                        <td style="width: 24%;">
                            <span class="meta-label">Tanggal terbit</span>
                            <span class="meta-value">{{ $item['tanggal'] }}</span>
                        </td>
                        <td style="width: 24%;">
                            <span class="meta-label">Sumber media</span>
                            <span class="meta-value">{{ $situs['nama'] }}</span>
                        </td>
                        <td style="width: 24%;">
                            <span class="meta-label">Penulis / Redaksi</span>
                            <span class="meta-value">{{ $item['penulis'] }}</span>
                        </td>
                        <td style="width: 28%;">
                            <span class="meta-label">Kategori &amp; topik</span>
                            <span class="meta-value meta-topic">{{ $item['topik'] }}</span>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="article-body">
                <h2 class="headline">{{ $item['judul'] }}</h2>

                @if(!empty($item['tautan']))
                    <a href="{{ $item['tautan'] }}" class="public-url">{{ $item['tautan'] }}</a>
                @endif

                @if(!empty($item['ringkasan']))
                    <div class="summary-wide">
                        <span class="summary-label">Executive Summary</span>
                        <div class="summary-text">{{ \Illuminate\Support\Str::limit($item['ringkasan'], 260) }}</div>
                    </div>
                @endif

                @if(!empty($item['gambar']))
                    <div class="image-frame" style="margin-bottom: 10px;">
                        <img src="{{ $item['gambar'] }}" alt="Ilustrasi artikel">
                    </div>
                @endif

                <div class="content">
                    @if($item['isi'] !== '')
                        {!! $item['isi'] !!}
                    @else
                        <p><em>Konten teks artikel lengkap tidak tersedia.</em></p>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <p style="text-align: center; color: #64748b; padding: 30px;">Tidak ada artikel berita yang ditemukan untuk kriteria filter ini.</p>
    @endforelse

    <div class="closing-note">
        Dokumen ini dibuat otomatis oleh CMS {{ $situs['nama'] }} pada {{ $dicetak }} dan disusun sebagai laporan eksekutif media monitoring.
    </div>
</body>

</html>
