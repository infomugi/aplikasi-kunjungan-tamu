<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Undangan tidak berlaku</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <main class="max-w-md mx-auto p-4 sm:py-10">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
            <h1 class="text-xl font-bold">Undangan tidak berlaku</h1>
            <p class="text-[14px] text-slate-700">Jadwal mungkin sudah diubah, dibatalkan, atau selesai. Lacak kunjungan Anda untuk melihat status terakhir dan undangan yang baru.</p>
            <x-form.button :href="route('kunjungan.lacak')" class="w-full justify-center">Lacak kunjungan</x-form.button>
        </div>
    </main>
</body>
</html>
