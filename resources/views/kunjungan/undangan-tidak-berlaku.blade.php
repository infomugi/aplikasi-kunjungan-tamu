<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Undangan tidak berlaku</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@800&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-alabaster font-sans text-slate-900 antialiased">
    <main class="max-w-md mx-auto p-4 sm:py-10">
        <div class="kartu-tamu p-6 space-y-4">
            <h1 class="font-serif text-2xl font-extrabold">Undangan tidak berlaku</h1>
            <p class="text-[14px] text-slate-700">Jadwal mungkin sudah diubah, dibatalkan, atau selesai. Lacak kunjungan Anda untuk melihat status terakhir dan undangan yang baru.</p>
            <x-kunjungan.tombol :href="route('kunjungan.lacak')" class="w-full">Lacak kunjungan</x-kunjungan.tombol>
        </div>
    </main>
</body>
</html>
