# Rencana Detail Implementasi Komponen Reusable Form & UI Kit (SaaS Edition)

Dokumen ini merupakan blueprint teknis terperinci untuk mengonversi seluruh modul dan variasi input form interaktif dari [saas_form_ui_kit_showcase.html](file:///Volumes/Data/Aplikasi%20-%20WEB/2026/kormi-starterkit-laravel/saas_form_ui_kit_showcase.html) menjadi pustaka komponen modular Blade & Livewire v3 di Laravel starterkit.

---

## 1. Arsitektur & Prinsip Desain Form Komponen

Komponen dirancang mengikuti pola **Compound & Atomic Blade Components** yang berkolaborasi mulus dengan **Livewire v3** (`wire:model`, `wire:model.live`, Alpine.js `x-model`).

### Prinsip Utama:
1. **Desain Token Konsisten**:
   - Kontainer Form/Card: `rounded-[22px]`, `border border-gray-100 dark:border-gray-800/80`, `shadow-card dark:shadow-card-dark`, padding responsif `p-6 sm:p-7`.
   - Element Kontrol Input: `h-10`, `rounded-xl`, `border-gray-200 dark:border-gray-700`, `focus:border-brand-500 focus:shadow-focus-coral transition`.
   - Warna Brand adaptif terhadap variable `--brand-500` (Coral default `#f2633a`, selaras dengan tema blue/emerald/red yang terpasang di sistem).
2. **Built-in Error & Validation State**:
   - Terintegrasi otomatis dengan Blade `@error($name)` dan icon status validasi langsung (`check-circle-2` saat valid, `alert-circle` saat error).
3. **Zero-Lag Form Experience**:
   - Interaksi murni antarmuka (format kartu kredit, OTP jump, chip tag input, show/hide password, tab segment) ditangani di sisi klien melalui Alpine.js tanpa overhead network request.

---

## 2. Rincian Katalog Komponen Form Reusable

### A. Kontainer & Layout Form

#### 1. `<x-ui.card-pro>`
- **File**: `resources/views/components/ui/card-pro.blade.php`
- **Fungsi**: Wrapper kartu bergaya SaaS modern dengan header terstruktur.
- **Props**:
  - `title` (string): Judul kartu form.
  - `description` (string, optional): Sub-teks panduan.
  - `stepBadge` (string, optional): Contoh `"Step 1 of 2"` atau badge `"Pro"`.
  - `stepIcon` (string, optional): Nama icon Lucide (misal: `"database"`).
  - `headerAction` (slot): Tombol atau link di pojok kanan header (misal: "Compare plans" atau "Pause All").
- **Slots**: `$slot` (form body), `$footer` (action button container).

---

### B. Input Teks, Select & Kontrol Khusus

#### 2. `<x-form.input-pro>`
- **File**: `resources/views/components/form/input-pro.blade.php`
- **Fitur dari Showcase**:
  - Prepend Prefix addon (misal: `/` atau `https://` atau text badge `Region`).
  - Append Postfix button atau badge (misal: tombol copy token, status check hijau).
  - Live availability validation indicator (`Available` badge + icon centang).
  - Helper text & dynamic validation message.
- **Props**:
  - `label` (string, optional)
  - `name` (string)
  - `type` (text, email, password, number, dll.)
  - `prefix` (string, optional): Contoh `"/"` atau `"https://"`.
  - `prefixBadge` (string, optional): Label prefix berlatar abu-abu.
  - `icon` (string, optional): Lucide icon di kiri/kanan.
  - `helper` (string, optional): Teks bantuan di bawah input.
  - `state` (string: `'default' | 'success' | 'error' | 'loading'`)
  - `clearable` (bool)

#### 3. `<x-form.segmented-tabs>`
- **File**: `resources/views/components/form/segmented-tabs.blade.php`
- **Fitur dari Showcase (Modul Database Engine & Logic Builder)**:
  - Tab pil segment di dalam wadah abu-abu `bg-gray-100/90 dark:bg-gray-800 p-1 rounded-xl`.
  - Active indicator titik warna (`w-2 h-2 rounded-full bg-brand-500`) dan shadow halus.
- **Props**:
  - `name` (string): Wire model / input name.
  - `options` (array): `['pgsql' => 'PostgreSQL 16', 'mysql' => 'MySQL 8.0', 'redis' => 'Redis KV']`.
  - `active` (string): Nilai default aktif.

#### 4. `<x-form.select-pro>`
- **File**: `resources/views/components/form/select-pro.blade.php`
- **Fitur dari Showcase**:
  - Menggantikan panah native browser dengan icon custom Lucide `chevrons-up-down` atau `chevron-down`.
  - Opsi prepend badge di samping kiri (misal prefix label `Region`).
- **Props**:
  - `label`, `name`, `options` (array/slot), `prefixBadge` (optional).

#### 5. `<x-form.password-meter>`
- **File**: `resources/views/components/form/password-meter.blade.php`
- **Fitur dari Showcase (Modul Security & 2FA)**:
  - Input password dengan toggle visibility (Eye / Eye-off icon).
  - 4-bar indicator indikator kekuatan password (Weak, Fair, Good, Strong).
  - Client-side Alpine.js meter checker (regex panjang karakter, simbol, kombinasi huruf & angka).
- **Props**:
  - `label`, `name`, `placeholder`, `showStrength` (bool: default true).

#### 6. `<x-form.otp-input>`
- **File**: `resources/views/components/form/otp-input.blade.php`
- **Fitur dari Showcase (Modul Authenticator 6-Digit Code)**:
  - Kotak 6 input terpisah (`grid grid-cols-6 gap-2`).
  - Auto-focus ke input berikutnya saat diketik.
  - Auto-backspace ke input sebelumnya.
  - Tombol aksi "Paste code" otomatis memecah clipboard ke 6 kotak.
  - Masking placeholder (`•`).
- **Props**:
  - `digits` (int: default 6), `name` (string), `label` (string).

---

### C. Pemilih Visual & Range Controls

#### 7. `<x-form.radio-card-group>`
- **File**: `resources/views/components/form/radio-card-group.blade.php`
- **Fitur dari Showcase (Modul Plan Type & Database Tier)**:
  - Opsi radio dalam bentuk kartu lebar dengan border aktif `border-brand-500 shadow-focus-coral`.
  - Radio dot indicator custom bundar dengan animasi transisi.
  - Badging pill dinamis (misal region badge `AWS ap-east-1` atau status `Unlimited reads`).
  - Harga kanan rata atas `from $28 / month`.
- **Props**:
  - `name` (string)
  - `items` (array): Daftar objek berisi `value`, `title`, `description`, `price`, `badge`, `features`.

#### 8. `<x-form.slider-range>`
- **File**: `resources/views/components/form/slider-range.blade.php`
- **Fitur dari Showcase (Modul Allocated NVMe Storage)**:
  - Custom Coral Thumb slider (`input[type="range"].coral-slider`).
  - Value badge dinamis di sudut kanan atas (`50 GB (+$5/mo)`).
  - Kalkulator estimasi biaya realtime di bawah slider.
- **Props**:
  - `name`, `label`, `min`, `max`, `step`, `unit` (e.g. `GB`), `costPerUnit` (optional).

#### 9. `<x-form.toggle-switch>`
- **File**: `resources/views/components/form/toggle-switch.blade.php`
- **Fitur dari Showcase (Modul Session Inactivity, Dark Mode, Webhook)**:
  - Toggle pill berukuran presisi `w-9 h-5` atau `w-10 h-6` dengan transisi cubic-bezier.
  - Menghidupkan/mematikan input di bawahnya (seperti input expandable dengan opacity).
- **Props**:
  - `name`, `label`, `description`, `checked` (bool), `targetExpandId` (optional).

#### 10. `<x-form.tag-input>`
- **File**: `resources/views/components/form/tag-input.blade.php`
- **Fitur dari Showcase (Modul Task Title / Chip Editor)**:
  - Input label/tag dinamis berbasis chip dengan tombol hapus `×`.
  - Dot warna kategori di depan teks tag (`w-1.5 h-1.5 rounded-full bg-brand-500`).
  - Menekan tombol `Enter` atau `,` langsung menambahkan chip ke array Livewire/Alpine.
- **Props**:
  - `name`, `placeholder`, `colors` (array aksen default).

---

### D. Form Pembayaran, API & Rich Content

#### 11. `<x-form.credit-card-input>`
- **File**: `resources/views/components/form/credit-card-input.blade.php`
- **Fitur dari Showcase (Modul Payment Method)**:
  - Auto-format 16 digit spasi otomatis (`0000 0000 0000 0000`).
  - Deteksi jenis kartu otomatis (VISA, MasterCard, AMEX icon di kanan).
  - Format expiry date auto slash (`MM/YY`).
  - CVC masking terproteksi dengan info tooltip.
- **Props**:
  - `wireName` (prefix field pembayaran).

#### 12. `<x-form.token-display>`
- **File**: `resources/views/components/form/token-display.blade.php`
- **Fitur dari Showcase (Modul Secret API Key)**:
  - Input readonly bertipe monospace font (`font-mono text-[12.5px]`).
  - Tombol aksi "Roll Key / Regenerate" dengan icon berputar.
  - Tombol "Copy" instan dengan status toast & tooltips.
- **Props**:
  - `label`, `tokenValue`, `onRegenerate` (action callback).

#### 13. `<x-form.key-value-repeater>`
- **File**: `resources/views/components/form/key-value-repeater.blade.php`
- **Fitur dari Showcase (Modul Environment Variables)**:
  - Input baris ganda: `KEY` dan `VALUE` (password masked).
  - Tombol tambah baris baru (`+ Add Item`) dan tombol hapus icon sampah.
- **Props**:
  - `name`, `keyPlaceholder`, `valuePlaceholder`.

#### 14. `<x-form.notification-matrix>`
- **File**: `resources/views/components/form/notification-matrix.blade.php`
- **Fitur dari Showcase (Modul Notification Matrix Preferences)**:
  - Tabel grid multi-channel: Kolom Event Type vs Push, Email, Slack checkbox.
  - Tombol "Pause All" di header tabel yang men-toggle seluruh checkbox sekaligus.
- **Props**:
  - `events` (array kategori event), `channels` (push, email, slack, dll).

#### 15. `<x-form.nps-rating>`
- **File**: `resources/views/components/form/nps-rating.blade.php`
- **Fitur dari Showcase (Modul Customer Feedback)**:
  - Pilihan skor 0 sampai 10 horizontal.
  - Emoji satisfaction selector (5 ekspresi wajah dengan filter grayscale to color & scaling hover).
  - Textarea deskripsi tambahan dengan resize dinamis.
- **Props**:
  - `name`, `type` (`'nps' | 'emoji' | 'both'`).

#### 16. `<x-form.booking-calendar>`
- **File**: `resources/views/components/form/booking-calendar.blade.php`
- **Fitur dari Showcase (Modul Schedule Meeting)**:
  - Kalender mini interaktif 7-kolom bulanan dengan navigasi bulan.
  - Pilihan slot waktu (`grid grid-cols-3 gap-2`) dengan status aktif / disabled terisi.
- **Props**:
  - `name`, `availableSlots` (array).

#### 17. `<x-form.rule-builder>`
- **File**: `resources/views/components/form/rule-builder.blade.php`
- **Fitur dari Showcase (Modul Workflow Automation)**:
  - Visual builder Trigger -> Condition (If) -> Action (Then).
  - Connector garis vertikal visual.
  - Segmented control AND / OR.
  - Kemampuan menambah kondisi bertingkat secara dinamis.

---

## 3. Matriks Implementasi Komponen Form

| No | Nama Komponen | Kategori | Kompleksitas | Dependensi Klien |
| :--- | :--- | :--- | :--- | :--- |
| 1 | `<x-ui.card-pro>` | Container | Rendah | Tidak ada (Blade murni) |
| 2 | `<x-form.input-pro>` | Basic Input | Rendah | Lucide Icon |
| 3 | `<x-form.select-pro>` | Basic Input | Rendah | Lucide Icon |
| 4 | `<x-form.segmented-tabs>` | Control | Rendah | Alpine.js |
| 5 | `<x-form.toggle-switch>` | Control | Rendah | Alpine.js |
| 6 | `<x-form.slider-range>` | Control | Sedang | CSS Custom Slider |
| 7 | `<x-form.radio-card-group>` | Selection | Sedang | Alpine.js |
| 8 | `<x-form.password-meter>` | Security | Sedang | Alpine.js (Regex Evaluator) |
| 9 | `<x-form.otp-input>` | Security | Tinggi | Alpine.js (Clipboard & Keydown Handler) |
| 10 | `<x-form.tag-input>` | Rich Input | Sedang | Alpine.js (Array tags) |
| 11 | `<x-form.credit-card-input>` | Finance | Tinggi | Alpine.js (Card Formatter regex) |
| 12 | `<x-form.token-display>` | Security | Rendah | Alpine.js (Clipboard API) |
| 13 | `<x-form.key-value-repeater>` | Advanced | Sedang | Livewire / Alpine |
| 14 | `<x-form.notification-matrix>` | Preferences | Sedang | Alpine.js (Toggle Master) |
| 15 | `<x-form.nps-rating>` | Feedback | Rendah | Alpine.js |
| 16 | `<x-form.booking-calendar>` | Scheduling | Tinggi | Livewire / Alpine |
| 17 | `<x-form.rule-builder>` | Logic Builder | Tinggi | Livewire / Alpine |

---

## 4. Rencana Kerja Eksekusi Bertahap

```mermaid
graph TD
    A[Tahap 1: Setup CSS Tokens & Utils] --> B[Tahap 2: Atomic Form Inputs & Containers]
    B --> C[Tahap 3: Advanced Form & Security Inputs OTP, Pwd, Cards]
    C --> D[Tahap 4: Complex Interactive Modules Matrix, Booking, Rule Builder]
    D --> E[Tahap 5: Halaman Showcase Komponen /admin/ui-kit/forms]
```

### Tahap 1: Persiapan Global CSS & Theme Hooks
- Menambahkan kelas utilitas di [resources/css/app.css](file:///Volumes/Data/Aplikasi%20-%20WEB/2026/kormi-starterkit-laravel/resources/css/app.css) atau style header:
  - `.shadow-card`, `.shadow-card-dark`, `.shadow-focus-coral`, `.shadow-btn-coral`.
  - `.coral-slider` styling thumb dan track.
  - Dynamic `accent-color: rgb(var(--brand-500))` untuk radio & checkbox.

### Tahap 2: Pembuatan Komponen Inti Form (Pondasi)
1. Buat `card-pro.blade.php`.
2. Buat `input-pro.blade.php` (mendukung prefix, suffix, helper text, error indicator).
3. Buat `select-pro.blade.php` & `segmented-tabs.blade.php`.
4. Buat `toggle-switch.blade.php` & `slider-range.blade.php`.

### Tahap 3: Pembuatan Komponen Form Spesifik (Security & Finance)
1. Buat `password-meter.blade.php` (indikator kekuatan kata sandi).
2. Buat `otp-input.blade.php` (6-digit jump handler).
3. Buat `radio-card-group.blade.php` (pilihan paket compute/database).
4. Buat `credit-card-input.blade.php` (format nomor kartu, expiry, CVC).
5. Buat `token-display.blade.php` (API token + roll + copy).

### Tahap 4: Pembuatan Komponen Form Kompleks
1. Buat `tag-input.blade.php` (chip label input).
2. Buat `key-value-repeater.blade.php` (Environment variables list).
3. Buat `notification-matrix.blade.php` (Tabel preferensi notifikasi + toggle pause all).
4. Buat `nps-rating.blade.php` (Skor 0-10 & emoji selector).
5. Buat `booking-calendar.blade.php` (Mini date picker + slot waktu).

### Tahap 5: Showcase Page di Admin (`/admin/ui-kit/forms`)
- Mendaftarkan rute khusus developer di admin untuk mendemonstrasikan seluruh komponen form dengan live preview dan contoh cuplikan kode copy-paste.

---

## 5. Contoh Kode Penggunaan di Form Livewire

### Contoh Form Provisioning Database:
```blade
<x-ui.card-pro title="Create a new database" stepBadge="Step 1 of 2" stepIcon="database">
    <form wire:submit.prevent="save" class="space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
            <div class="sm:col-span-4">
                <x-form.select-pro label="Organization" name="organization" wire:model="organization">
                    <option value="pixsellz">pixsellz</option>
                    <option value="kormi">kormi</option>
                </x-form.select-pro>
            </div>
            <div class="sm:col-span-8">
                <x-form.input-pro 
                    label="Database name" 
                    name="db_name" 
                    wire:model.live.debounce.300ms="db_name"
                    prefix="/" 
                    placeholder="database-name"
                    helper="Lowercase alphanumeric characters, dashes and underscores only"
                    :state="$dbAvailable ? 'success' : 'default'"
                />
            </div>
        </div>

        <x-form.segmented-tabs 
            label="Database Engine" 
            name="engine" 
            wire:model="engine"
            :options="['pgsql' => 'PostgreSQL 16', 'mysql' => 'MySQL 8.0', 'redis' => 'Redis KV']"
        />

        <x-form.radio-card-group 
            label="Plan type" 
            name="plan" 
            wire:model="plan"
            :items="$availablePlans"
        />

        <x-form.slider-range 
            label="Allocated NVMe Storage" 
            name="storage" 
            wire:model.live="storage"
            min="10" 
            max="500" 
            step="10" 
            unit="GB"
        />

        <x-slot:footer>
            <button type="button" class="btn-secondary">Cancel</button>
            <button type="submit" class="btn-primary">Next Step <i data-lucide="arrow-right"></i></button>
        </x-slot:footer>
    </form>
</x-ui.card-pro>
```
