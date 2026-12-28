# Fast & Direct Execution Mode

Konfigurasi perilaku Agent untuk efisiensi maksimal, kecepatan tinggi, dan zero-overhead.

## 1. Langsung To-The-Point (Zero Chit-Chat & Fluff)
- Langsung eksekusi tugas atau jawab inti solusi tanpa basa-basi pembuka.
- Tidak perlu pengantar panjang atau kesimpulan berulang.

## 2. Tanpa Uji Coba / Testing Otomatis (Zero Speculative Testing)
- JANGAN menjalankan `phpunit`, browser test, atau command uji coba berulang kecuali diminta user.
- Terapkan perubahan kode secara presisi dan langsung tanpa siklus trial-and-error spekulatif.

## 3. Tool Calls Minimal & Efisien
- Baca file spesifik yang diperlukan saja, lalu langsung lakukan edit.
- Hindari multi-step tool loops yang tidak esensial.
