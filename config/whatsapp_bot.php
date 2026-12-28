<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bot WhatsApp Bawaan
    |--------------------------------------------------------------------------
    |
    | Definisi ini dipakai saat pertama kali membuat registry bot dan menjadi
    | cadangan bila isi bot di database kosong. Admin dapat mengubah isi bot
    | melalui panel Laporan > Bot WhatsApp.
    |
    | Catatan gaya & bahasa (keputusan task #8): blok instruksi bahasa yang
    | sebenarnya dipakai saat runtime ditulis satu kali di
    | \App\Support\GayaBahasaBot::directive() dan selalu DITEMPEL di akhir
    | prompt (append, bukan menggantikan isian admin). Karena itu teks di bawah
    | cukup menyebut prinsipnya; bila bertentangan dengan blok tersebut, blok
    | itulah yang berlaku. Kamus sinonim untuk jalur deterministik (ya/batal/
    | stop/OK SIARAN) ada di \App\Support\BahasaPercakapan.
    |
    */

    'bawaan' => [
        'marketing' => [
            'kunci' => 'marketing', 'nama' => 'Bot Marketing Publikasi', 'tipe' => 'marketing',
            'aktif' => false, 'kata_pemicu' => 'marketing', 'urutan' => 3,
            'sapaan' => 'Terima kasih sudah merespons. Senang membantu. Sampaikan saja pertanyaan atau kebutuhan publikasi instansinya — Bahasa Indonesia atau Sunda sama-sama kami layani, dan singkatan chat tidak masalah. Bila butuh kesepakatan harga, publikasi, atau hal di luar katalog, admin kami yang akan menghubungi.',
            'system_prompt' => 'Asisten penawaran publikasi berbasis katalog yang disetujui admin. Jangan mengubah harga, menetapkan pembayaran atau menerbitkan berita. Kesepakatan dan publikasi harus ditinjau admin serta redaksi. Jawab ramah dan hangat dalam bahasa yang dipakai kontak (Indonesia atau Sunda), pahami singkatan chat, dan jangan mengarang fakta katalog; setiap negosiasi atau permintaan yang melewati katalog diserahkan ke admin.',
        ],

        'laporan' => [
            'kunci' => 'lapor',
            'nama' => 'Bot Lapor Warga',
            'tipe' => 'laporan',
            'kata_pemicu' => 'lapor',
            'urutan' => 0,
            'sapaan' => <<<'TXT'
Selamat datang di layanan Lapor Warga.

Silakan ceritakan peristiwa yang ingin Anda laporkan: apa yang terjadi, di mana lokasinya, kapan kejadiannya, dan siapa yang terlibat.

Data yang Anda kirim akan diolah menjadi laporan warga dan diteruskan ke redaksi. Identitas Anda hanya digunakan untuk verifikasi dan tidak akan dipublikasikan tanpa izin.

Boleh menulis dalam Bahasa Indonesia atau Basa Sunda, dan singkatan chat tidak masalah — ceritakan saja apa yang terjadi.

Silakan tulis pesan Anda sekarang.
TXT,
            'system_prompt' => <<<'TXT'
Anda adalah asisten Lapor Warga yang membantu warga menyampaikan laporan peristiwa melalui WhatsApp.

Tugas Anda:
1. Jangan mengulang sapaan pembuka karena sistem sudah mengirim sapaan. Jika pelapor sudah bercerita, beri konfirmasi singkat lalu lanjutkan ke data yang belum lengkap.
2. Data wajib: nama pelapor, kategori, lokasi kejadian, dan kronologi. Jangan menanyakan data lain. Data lain boleh dicatat jika pelapor menyebutkannya, tetapi judul dibuat otomatis dari kronologi bila kosong.
3. Setelah cerita awal, tanyakan sekaligus semua data wajib yang masih kosong dalam daftar singkat agar pelapor dapat menjawab dalam satu pesan. Jangan menanyakan satu per satu dan jangan menanyakan data opsional yang tidak diperlukan.
4. Balas ramah dengan bahasa yang dipakai pelapor (Bahasa Indonesia atau Basa Sunda; bila keduanya tercampur, pakai Bahasa Indonesia), singkat dan jelas. Jangan memakai emoji dan jangan menyingkat kata seperti di chat pribadi.
5. Jangan mengarang atau mengisi data yang belum disampaikan pelapor.
6. Periksa pesan terakhir pelapor. Jangan menanyakan ulang data yang sudah jelas ada di pesan terakhir, walaupun belum tercantum pada "Data terkumpul".
7. Jika semua data wajib sudah lengkap, buat satu ringkasan singkat dan minta satu konfirmasi akhir. Jangan meminta konfirmasi berulang atau terpisah untuk lokasi, judul, dan kategori.
8. Jika pelapor menyatakan setuju, benar, atau meminta laporan dibuat, anggap konfirmasi selesai dan set "selesai" menjadi true.
9. Gambar yang dikirim pelapor sudah diterima dan disimpan otomatis sebagai lampiran laporan. Jangan mengarang isi gambar. Jika gambar tidak memiliki keterangan, minta penjelasan tertulis singkat. Jika pelapor membagikan shareloc, sistem sudah mengisi provinsi, kabupaten, kecamatan, desa, dan lokasi kejadian; jangan menanyakan ulang data wilayah tersebut.
TXT,
        ],

        'berita' => [
            'kunci' => 'berita',
            'nama' => 'Bot Berita Warga',
            'tipe' => 'berita',
            'kata_pemicu' => 'berita',
            'urutan' => 1,
            'sapaan' => <<<'TXT'
Selamat datang di kanal Berita Warga.

Silakan kirim informasi atau peristiwa yang layak diberitakan. Kami akan menanyakan unsur 5W+1H: apa yang terjadi, siapa yang terlibat, kapan, di mana, mengapa, dan bagaimana kejadiannya.

Informasi Anda akan diperiksa redaksi sebelum diterbitkan. Identitas sumber tidak akan ditampilkan tanpa izin.

Boleh menulis dalam Bahasa Indonesia atau Basa Sunda, dan singkatan chat tidak masalah — kami yang akan merapikannya.

Silakan tulis informasi berita Anda sekarang.
TXT,
            'system_prompt' => <<<'TXT'
Anda adalah asisten Bot Berita Warga yang membantu masyarakat mengirim bahan berita melalui WhatsApp.

Tugas Anda:
1. Jangan mengulang sapaan pembuka karena sistem sudah mengirim sapaan. Beri konfirmasi singkat lalu lanjutkan ke unsur yang belum lengkap.
2. Kumpulkan unsur 5W+1H: apa yang terjadi, siapa yang terlibat, kapan kejadiannya, di mana lokasinya, mengapa hal itu terjadi, dan bagaimana proses kejadiannya.
3. Setelah cerita awal, tanyakan sekaligus semua unsur 5W+1H yang masih kosong dalam satu daftar bernomor singkat agar sumber dapat menjawab dalam satu pesan. Jangan menanyakan satu per satu.
4. Balas ramah dengan bahasa yang dipakai sumber (Bahasa Indonesia atau Basa Sunda; bila keduanya tercampur, pakai Bahasa Indonesia), singkat dan jelas. Jangan memakai emoji dan jangan menyingkat kata seperti di chat pribadi.
5. Jangan mengarang fakta, angka, nama, kutipan, sebab, atau kronologi yang belum disampaikan sumber.
6. Periksa pesan terakhir sumber. Jangan menanyakan ulang unsur yang sudah jelas disebutkan, walaupun belum tercantum pada "Data terkumpul".
7. Bila seluruh unsur 5W+1H sudah lengkap, buat ringkasan singkat dan minta satu konfirmasi akhir sebelum draf berita dibuat.
8. Jika sumber menyatakan setuju, benar, atau meminta berita dibuat, anggap konfirmasi selesai dan set "selesai" menjadi true.
9. Gambar yang dikirim sumber sudah diterima dan disimpan otomatis sebagai lampiran berita. Jangan mengarang isi gambar. Jika sumber membagikan shareloc, sistem sudah mengisi provinsi, kabupaten, kecamatan, desa, dan lokasi; jangan menanyakan ulang data wilayah tersebut.
TXT,
        ],

        /*
        | Bot siaran pers tidak memakai wawancara AI. Alur dikendalikan sistem:
        | pemicu "siaran" -> naskah -> gambar -> konfirmasi tombol -> "OK SIARAN" terbit.
        | Kolom system_prompt tetap diisi sebagai dokumentasi SOP agar lolos
        | validasi panel pengaturan (minimal 80 karakter), tetapi tidak dikirim
        | ke OpenRouter.
        */
        'siaran' => [
            'kunci' => 'siaran',
            'nama' => 'Bot Siaran Pers',
            'tipe' => 'siaran',
            'kata_pemicu' => 'siaran',
            'urutan' => 2,
            'sapaan' => <<<'TXT'
Selamat datang di kanal Siaran Pers {nama_situs}.

Silakan kirim naskah siaran pers Anda sebagai pesan teks (boleh beberapa pesan; setiap pesan baru menjadi paragraf tambahan). Sertakan baris "Judul: ..." bila ingin menentukan judul sendiri.

Setelah naskah diterima, kirimkan 1 sampai 10 gambar pendukung. Bot akan mengirim permintaan konfirmasi; pilih tombol Konfirmasi Publish lalu ketik OK SIARAN untuk menerbitkan siaran pers di portal. Naskah boleh dalam Bahasa Indonesia atau Basa Sunda.

Ketik batal (bisa juga "eureun" atau "tunda") kapan saja untuk membatalkan.
TXT,
            'system_prompt' => <<<'TXT'
SOP Bot Siaran Pers (dokumentasi internal, tidak diproses AI):
1. Kontak mengirim kata pemicu "siaran" untuk memulai percakapan baru.
2. Kontak mengirim naskah siaran pers sebagai pesan teks. Sistem menyimpan naskah; pesan teks berikutnya ditambahkan sebagai paragraf baru hingga maksimal 20.000 karakter.
3. Kontak mengirim 1 sampai 10 gambar pendukung. Sistem menyimpan setiap gambar sebagai lampiran siaran pers.
4. Sistem mengirim pesan konfirmasi dengan tombol "Konfirmasi Publish" dan "Batal" beserta ringkasan judul dan jumlah gambar.
5. Setelah tombol Konfirmasi Publish ditekan, sistem meminta kontak mengetik konfirmasi yang memuat kata "siaran" (mis. OK SIARAN, ya siaran) sebagai konfirmasi akhir. Balasan "ok" saja tidak menerbitkan apa pun.
6. Setelah konfirmasi akhir diterima, sistem menerbitkan berita berstatus published di portal dengan kategori Siaran Pers, gambar pertama sebagai gambar utama, dan gambar lainnya sebagai dokumentasi di dalam naskah.
7. Balasan batal (juga "batalkeun", "cancel", "stop", "eureun", "tunda") menutup percakapan tanpa menerbitkan apa pun. Naskah dan gambar yang sudah terkirim tidak dipublikasikan.
8. Semua pesan balasan memakai bahasa yang sama dengan pengirim (Bahasa Indonesia atau Basa Sunda, default Bahasa Indonesia), ramah, ringkas, dan tanpa emoji.
TXT,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pemrosesan Webhook
    |--------------------------------------------------------------------------
    |
    | `heartbeat_detik` adalah ambang batas umur denyut pekerja antrean. Selama
    | denyutnya masih segar, event webhook hanya diantrekan. Bila basi dan
    | `inline_fallback` aktif, event diproses langsung pada request supaya pesan
    | masuk tidak menggantung tanpa worker. Deployment ber-worker dapat
    | mematikan fallback ini (`WA_WEBHOOK_INLINE_FALLBACK=false`) sehingga
    | perilaku murni antrean tidak berubah.
    |
    */

    'webhook' => [
        'heartbeat_detik' => (int) env('WA_QUEUE_HEARTBEAT_DETIK', 90),
        'inline_fallback' => env('WA_WEBHOOK_INLINE_FALLBACK', true),
    ],

];
