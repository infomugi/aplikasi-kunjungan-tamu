<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, follow" />
    <meta name="theme-color" content="{{ $warna }}" />
    <title>Tidak Terhubung &#8212; {{ $nama }}</title>
    {{-- Fase 2b: halaman offline berdiri sendiri (tanpa layout portal).
         Alasan: halaman ini di-precache service worker dan menjadi fallback
         SEMUA navigasi, jadi tidak boleh bergantung pada CSS/JS/ikon yang belum
         tentu ada di cache, dan tidak boleh menyentuh session, @csrf, auth(),
         maupun komponen Livewire. Semua gaya inline, dan ikon memakai path
         relatif yang sama dengan entri pracache service worker.

         Markup tetap ditulis well-formed (self-closing + entity) meskipun
         `PwaController::offline()` melayani `text/html`. --}}
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:{{ $latar }};color:#1f2937;font:16px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif}
        .kotak{width:100%;max-width:460px;text-align:center}
        .ikon{width:72px;height:72px;border-radius:18px;object-fit:contain;margin-bottom:20px;background:#fff}
        h1{margin:0 0 8px;font-size:22px;line-height:1.3;color:{{ $warna }}}
        p{margin:0 0 18px;color:#4b5563}
        .tombol{display:inline-block;padding:12px 22px;border-radius:10px;background:{{ $warna }};color:#fff;text-decoration:none;font-weight:600}
    </style>
</head>
<body>
    <main class="kotak">
        <img class="ikon" src="{{ $ikon }}" alt="{{ $nama }}" width="72" height="72" />
        <h1>Koneksi terputus</h1>
        <p>{{ $nama }} tidak dapat dimuat sekarang. Periksa koneksi internet Anda, lalu coba lagi.</p>
        <p>Berita yang sudah pernah Anda buka tetap bisa dibaca, dan halaman ini sengaja disimpan di perangkat Anda.</p>
        <a class="tombol" href="{{ $startUrl }}" rel="home">Coba lagi</a>
    </main>
</body>
</html>
