<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Rekap Laporan Berita' }}</title>
    @livewireStyles
    <style>
        :root { color-scheme: light; --ink: #172b3a; --muted: #647582; --line: #dce3e7; --accent: #14776e; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9edef; color: var(--ink); font: 14px/1.65 Arial, Helvetica, sans-serif; }
        a { color: inherit; } button, a { -webkit-tap-highlight-color: transparent; }
        button { font: inherit; cursor: pointer; } a:focus-visible, button:focus-visible { outline: 3px solid #c99538; outline-offset: 4px; }
        .toolbar { position: sticky; top: 0; z-index: 10; background: #fff; border-bottom: 1px solid var(--line); }
        .toolbar-inner { max-width: 210mm; margin: auto; padding: 10px 0; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
        .toolbar-title { font-weight: 700; font-size: 15px; } .toolbar-subtitle { color: var(--muted); font-size: 12px; }
        .actions { display: flex; gap: 10px; align-items: center; }
        .button { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 17px; border-radius: 7px; border: 1px solid var(--line); background: white; text-decoration: none; font-size: 13px; font-weight: 700; white-space: nowrap; }
        .button-primary { background: var(--ink); border-color: var(--ink); color: white; } .button:hover { border-color: var(--accent); } .button-primary:hover { background: var(--accent); }
        .workspace { max-width: 210mm; margin: 12px auto 30px; }
        .preview-note { display: flex; justify-content: space-between; gap: 16px; padding: 0 0 14px; color: var(--muted); font-size: 11px; }
        .pages { display: flex; flex-direction: column; gap: 24px; }
        .paper { width: 210mm; height: 296mm; padding: 13mm 15mm; background: white; box-shadow: 0 8px 32px #172b3a12; display: flex; flex-direction: column; overflow: hidden; }
        .paper > * { flex-shrink: 0; }
        .brand-row { display: flex; justify-content: space-between; align-items: center; gap: 20px; padding-bottom: 12px; border-bottom: 2px solid var(--ink); }
        .brand { display: flex; align-items: center; gap: 9px; font-weight: 800; font-size: 14px; max-width: 50%; overflow-wrap: anywhere; } .brand img { width: 30px; height: 30px; object-fit: contain; }
        .eyebrow { font-size: 9px; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 700; color: var(--accent); }
        .edition { text-align: right; font-size: 10px; color: var(--muted); }
        .article-header { padding-top: 15px; }
        .article-top { display: flex; justify-content: space-between; gap: 12px; font-size: 9px; color: var(--muted); } .ref { letter-spacing: .8px; } .status { color: var(--accent); font-weight: 700; }
        .paper h1 { font: 700 23px/1.24 Georgia, serif; margin: 10px 0 13px; letter-spacing: -.3px; overflow-wrap: anywhere; }
        .metadata { display: grid; grid-template-columns: 1.1fr 1fr 1fr; gap: 14px; margin: 0; padding: 10px 0; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
        .metadata dt { font-size: 9px; color: var(--muted); } .metadata dd { margin: 2px 0 0; font-size: 11px; font-weight: 600; overflow-wrap: anywhere; }
        .feature { width: 100%; height: 94mm; margin: 14px 0 0; background: #f5f7f8; } .feature img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: center; }
        .paper .content-window { margin-top: 18px; }
        .content { text-align: justify; text-align-last: left; font-size: 13px; line-height: 1.8; overflow-wrap: anywhere; display: flow-root; }
        .content p { margin: 0 0 9px; } .content h2, .content h3, .content h4 { font: 700 14px/1.4 Arial, sans-serif; margin: 12px 0 6px; }
        .content ul, .content ol { margin: 8px 0; padding-left: 22px; } .content blockquote { border-left: 2px solid #ba9149; margin: 10px 0; padding-left: 12px; color: #4a5c68; }
        .source { margin-top: 10px; padding-top: 8px; border-top: 1px solid var(--line); font-size: 10px; color: var(--muted); }
        .source a { text-decoration: none; color: var(--accent); } .source-url { display: block; font-size: 9px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .report-footer { border-top: 2px solid var(--ink); padding-top: 9px; margin-top: auto; font-size: 9px; color: var(--muted); display: flex; justify-content: space-between; gap: 20px; }
        .source { margin-bottom: 18px; }
        .report-cover { background: #faf9f5; border-top: 5mm solid #173e39; }
        .report-cover .brand-row { border-bottom: 1px solid #cfcbbf; padding-bottom: 18px; }
        .cover-heading { padding: 25mm 0 15mm; }
        .cover-number { color: #92713b; font-size: 10px; font-weight: 700; letter-spacing: 2px; }
        .report-cover h1 { font: 700 57px/1.08 Georgia, serif; letter-spacing: -2px; margin: 22px 0; color: #173e39; }
        .cover-dot { color: #b69150; }
        .cover-heading p { color: var(--muted); font-size: 14px; line-height: 1.8; margin: 0; }
        .cover-period { padding: 25px 28px; background: #173e39; color: #fff; border-left: 4px solid #bd9a59; }
        .cover-period .eyebrow { color: #e0c68f; }
        .cover-period > strong { display: block; margin-top: 7px; font-size: 21px; font-weight: 500; }
        .cover-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; padding-top: 21px; margin-top: 22px; border-top: 1px solid #54716b; }
        .cover-stats b { display: block; font: 400 34px/1.2 Georgia, serif; }
        .cover-stats span { font-size: 10px; color: #d7e2df; }
        .cover-details { display: grid; grid-template-columns: 1fr 1fr; gap: 18px 28px; margin: 25px 0; }
        .cover-details dt { font-size: 9px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; }
        .cover-details dd { margin: 4px 0 0; font-size: 12px; overflow-wrap: anywhere; }
        .empty { padding: 70px 30px; text-align: center; background: white; } .empty h1 { font: 700 30px/1.2 Georgia, serif; } .empty p { color: var(--muted); }
        [hidden] { display: none !important; }
        @media screen and (max-width: 820px) { .toolbar-inner { padding: 12px 16px; flex-wrap: wrap; gap: 12px; } .actions { flex-wrap: wrap; } .workspace { margin: 16px 0 30px; max-width: 100%; } .pages { overflow-x: auto; padding: 0 12px 16px; } .paper { flex-shrink: 0; } .preview-note { display: block; padding: 0 16px 14px; } .preview-note span { display: block; } }
        /* Shared editorial identity for the preview and printed document. */
        .toolbar { box-shadow: 0 4px 18px #172b3a08; }
        .toolbar-kicker { color: var(--accent); font-size: 8px; font-weight: 700; letter-spacing: 1.7px; }
        .toolbar-title { font-size: 14px; line-height: 1.25; letter-spacing: -.2px; }
        .toolbar-subtitle { font-size: 10px; line-height: 1.4; margin-top: 2px; }
        .toolbar-identity { display: flex; align-items: center; gap: 9px; flex-shrink: 0; }
        .toolbar-icon { color: #173e39; padding: 5px; width: 32px; height: 32px; background: #eff5f2; border: 1px solid #dde7e1; border-radius: 6px; }
        .toolbar .button { height: 34px; min-height: 34px; padding: 0 11px; font-size: 11px; border-radius: 5px; }
        .button { min-height: 42px; transition: background .15s, border-color .15s; }
        .button-primary { background: #173e39; border-color: #173e39; box-shadow: 0 3px 8px #173e391a; }
        .button:disabled { opacity: .6; cursor: wait; }
        .page-picker { display: flex; align-items: center; gap: 8px; padding: 0 10px; border: 1px solid var(--line); border-radius: 5px; height: 34px; min-height: 34px; font-size: 10px; color: var(--muted); }
        .page-picker select { max-width: 135px; min-height: 30px; border: 0; background: white; color: var(--ink); font: inherit; cursor: pointer; }
        .page-picker select:focus-visible { outline: 2px solid #ba9149; outline-offset: 2px; }
        .preview-note { display: flex; align-items: center; flex-wrap: wrap; gap: 6px 14px; padding: 0 0 10px; }
        .preview-badges { display: flex; gap: 0; flex-wrap: wrap; }
        .preview-badges span { padding: 0 9px; border-right: 1px solid #cbd6d0; font-size: 10px; font-weight: 500; color: #425e56; }
        .preview-badges span:first-child { padding-left: 0; }
        .preview-badges span:last-child { border-right: 0; }
        .preview-note p { margin: 0; font-size: 10px; }
        .paper { scroll-margin-top: 80px; box-shadow: 0 10px 40px #172b3a14, 0 0 0 1px #172b3a06; }
        .brand-row { padding-bottom: 16px; border-bottom: 1px solid #c9d5cf; position: relative; }
        .brand-row::after { content: ''; position: absolute; bottom: -1px; left: 0; width: 35px; height: 3px; background: #b69150; }
        .brand { font-size: 15px; line-height: 1.3; letter-spacing: -.2px; }
        .brand img { width: 36px; height: 36px; }
        .brand-caption { display: block; font-size: 7px; font-weight: 500; letter-spacing: 1.3px; color: var(--muted); margin-top: 5px; }
        .edition-label { display: block; font-size: 8px; color: #173e39; font-weight: 700; letter-spacing: 1px; }
        .edition-caption { display: block; font-size: 9px; margin-top: 4px; }
        .article-header { padding-top: 18px; }
        .article-top { align-items: center; }
        .ref { display: flex; align-items: center; gap: 9px; font-size: 8px; }
        .ref b { font-size: 15px; font-weight: 500; color: #98743d; border-right: 1px solid var(--line); padding-right: 9px; }
        .status { padding: 3px 9px; border-radius: 4px; background: #eef5f1; border: 1px solid #dce9e0; font-size: 8px; letter-spacing: .6px; text-transform: uppercase; }
        .article-paper h1 { font-size: 26px; line-height: 1.2; margin: 13px 0 17px; color: #19342f; }
        .metadata { background: #f7f9f8; border: 1px solid #e1e8e3; padding: 11px 13px; gap: 12px; }
        .metadata > div + div { border-left: 1px solid #dce4de; padding-left: 12px; }
        .metadata dt { font-size: 8px; letter-spacing: .5px; text-transform: uppercase; }
        .metadata dd { font-size: 10px; margin-top: 4px; }
        .feature { margin-top: 17px; border-bottom: 3px solid #b69150; }
        .content { color: #36473f; line-height: 1.75; }
        .source { background: #f7f9f8; border: 1px solid #e1e8e3; border-left: 3px solid #b69150; padding: 10px 13px; }
        .source a strong { display: inline-block; color: #173e39; font-size: 11px; }
        .source a:hover strong { text-decoration: underline; }
        .source-url { margin-top: 3px; }
        .report-footer { align-items: center; border-top: 1px solid #c9d5cf; position: relative; padding-top: 13px; }
        .report-footer::before { content: ''; position: absolute; left: 0; top: -1px; width: 35px; height: 2px; background: #b69150; }
        .footer-label { display: block; font-size: 7px; font-weight: 700; letter-spacing: .8px; color: #385348; }
        .footer-date { display: block; font-size: 8px; margin-top: 5px; }
        .page-number { display: flex; gap: 10px; align-items: center; border-left: 1px solid #dce4de; padding-left: 16px; white-space: nowrap; }
        .page-number > span { font-size: 7px; letter-spacing: 1px; }
        .page-number strong { font-size: 21px; font-weight: 500; color: #173e39; line-height: 1; }
        .page-number small { font-size: 10px; color: var(--muted); }
        @media screen and (max-width: 820px) { .toolbar-inner { padding: 9px 12px; gap: 8px; } .preview-note { padding: 0 12px 10px; } .actions { gap: 6px; } .page-picker select { max-width: 125px; } }
        @media screen and (max-width: 540px) { .toolbar-inner { flex-wrap: wrap; } .actions { width: 100%; display: grid; grid-template-columns: auto minmax(0, 1fr) auto; } .page-picker { min-width: 0; gap: 4px; padding: 0 6px; } .page-picker select { min-width: 0; width: 100%; } .page-picker > span { display: none; } .paper { scroll-margin-top: 110px; } }
        .report-cover { position: relative; isolation: isolate; background: #faf9f5; border-top: 3mm solid #173e39; padding: 15mm 17mm; }
        .report-cover > * { position: relative; z-index: 1; }
        .report-cover .cover-watermark { position: absolute; z-index: 0; width: 145mm; height: 145mm; right: -28mm; top: 32mm; object-fit: contain; opacity: .055; filter: grayscale(1); pointer-events: none; user-select: none; }
        .report-cover .cover-frame { position: absolute; z-index: 0; inset: 8mm; border: 1px solid #b6915038; pointer-events: none; }
        .report-cover .brand-row { padding-bottom: 20px; }
        .report-cover .brand img { width: 44px; height: 44px; }
        .report-cover .brand { font-size: 16px; }
        .cover-heading { padding: 23mm 0 13mm; }
        .cover-number { font-size: 9px; letter-spacing: 2.7px; }
        .cover-rule { width: 42px; height: 3px; background: #b69150; margin-top: 22px; }
        .report-cover h1 { font-size: 61px; line-height: 1.06; letter-spacing: -2.4px; margin: 18px 0 22px; }
        .cover-heading p { font-size: 13px; max-width: 115mm; color: #5a6b62; }
        .cover-period { background: #173e39; border-left: 3px solid #bd9a59; padding: 24px 26px; }
        .cover-period > strong { font-family: Georgia, serif; font-size: 23px; }
        .cover-details { gap: 16px 24px; margin: 24px 0; padding: 0 0 18px; border-bottom: 1px solid #dddcd1; }
        .cover-details dt { font-size: 8px; letter-spacing: 1.3px; }
        .cover-details dd { font-size: 11px; }
        .article-tags { display: grid; grid-template-columns: 54px minmax(0, 1fr); align-items: baseline; gap: 6px; margin: 0 0 7px; padding-bottom: 7px; border-bottom: 1px solid #dce5df; }
        .tags-label { flex: 0 0 auto; font-size: 7px; letter-spacing: 1px; color: #6b7a71; font-weight: 700; }
        .tag-list { display: flex; flex-wrap: wrap; gap: 3px 4px; min-width: 0; }
        .tag-chip { font-size: 8px; line-height: 1.4; padding: 1px 5px; border: 1px solid #dbe5de; background: #f5f8f6; color: #385e4a; border-radius: 3px; overflow-wrap: anywhere; max-width: 100%; }
        .article-paper .feature { flex-shrink: 1; min-height: 55mm; }
        .source-with-qr { display: grid; grid-template-columns: minmax(0, 1fr) 29mm; gap: 10px; align-items: center; padding: 9px 11px; border-radius: 6px; break-inside: avoid; }
        .excerpt-note { display: block; font-size: 8px; margin-bottom: 4px; color: var(--muted); }
        .source-link-block { min-width: 0; }
        .source-link-block > a { display: flex; align-items: baseline; gap: 8px; }
        .source-link-block > a strong { flex-shrink: 0; font-size: 10px; }
        .source-link-block .source-url { min-width: 0; margin: 0; font-size: 8px; }
        .source-copy { flex: 1; min-width: 0; }
        .qr-hint { margin: 4px 0 0; font-size: 8px; color: var(--muted); }
        .article-qr { display: flex; align-items: center; justify-content: center; width: 29mm; min-height: 29mm; padding: 1mm; background: white; border: 1px solid #dce5df; border-radius: 4px; }
        .article-qr img { display: block; width: 27mm; height: 27mm; object-fit: contain; }
        .qr-fallback { padding: 8px; text-align: center; font-size: 9px; color: var(--muted); }
        [x-cloak] { display: none !important; }
        .report-filters { background: white; border: 1px solid #dce5df; border-radius: 7px; padding: 12px; margin-bottom: 14px; }
        .filter-heading { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 9px; font-size: 11px; }
        .filter-heading span { color: var(--muted); font-size: 10px; }
        .filter-fields { display: flex; align-items: end; flex-wrap: wrap; gap: 8px; }
        .filter-field { display: flex; flex-direction: column; gap: 4px; min-width: 0; font-size: 10px; color: var(--muted); }
        .filter-field input, .filter-field select { width: 100%; min-width: 0; height: 34px; border: 1px solid #d5dfd9; border-radius: 5px; background: white; padding: 0 8px; font: 11px Arial, sans-serif; color: var(--ink); }
        .filter-field input:focus-visible, .filter-field select:focus-visible { outline: 2px solid #14776e; outline-offset: 1px; }
        .filter-range { display: flex; gap: 8px; }
        .filter-keyword { flex: 1 1 145px; }
        .filter-fields .button { min-height: 34px; height: 34px; padding: 0 12px; font-size: 11px; }
        .filter-errors { color: #a83232; font-size: 11px; margin-top: 8px; }
        @media screen and (max-width: 820px) { .report-filters { margin: 0 12px 12px; } }
        @media screen and (max-width: 540px) { .filter-heading { flex-wrap: wrap; } .filter-range { width: 100%; } .filter-range .filter-field { flex: 1; } }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            html, body { margin: 0; padding: 0; background: white; }
            .toolbar, .preview-note, .report-filters { display: none !important; }
            .workspace { max-width: none; margin: 0; }
            .pages { display: block; padding: 0; overflow: visible; }
            .paper { margin: 0; box-shadow: none; break-inside: avoid; break-after: page; }
            .paper:last-child { break-after: auto; }
            .cover-watermark, .tag-chip, .report-cover, .cover-period, .metadata, .source, .status, .eyebrow { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    {{ $slot }}
    <script>
        window.prepareReportPages = async function () {
            await document.fonts.ready;
            await Promise.all(Array.from(document.querySelectorAll('.paper img')).map(img => img.decode().catch(() => {})));
        };
    </script>
    @livewireScripts
</body>
</html>
