<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Livewire Backend
use App\Livewire\Backend\Auth\Masuk;
use App\Livewire\Backend\Auth\Daftar;
use App\Livewire\Backend\Auth\LupaPassword;
use App\Livewire\Backend\Auth\AturDuaFaktor;
use App\Livewire\Backend\Auth\VerifikasiDuaFaktor;
use App\Livewire\Backend\Dashboard;
use App\Livewire\Backend\Berita\BeritaKelola;
use App\Livewire\Backend\Berita\BeritaForm;
use App\Livewire\Backend\Berita\BeritaImport;
use App\Livewire\Backend\Berita\BeritaIntegrasi;
use App\Livewire\Backend\Berita\BeritaRekap;
use App\Http\Controllers\Backend\BeritaRekapPdfController;
use App\Http\Controllers\Backend\MarketingDownloadController;
use App\Livewire\Backend\Galeri\GaleriKelola;
use App\Livewire\Backend\Unduhan\UnduhanKelola;
use App\Livewire\Backend\Laporan\LaporanKelola;
use App\Livewire\Backend\Laporan\LaporanDetail;
use App\Livewire\Backend\Laporan\KategoriLaporanKelola;
use App\Livewire\Backend\Pengguna\PenggunaKelola;
use App\Livewire\Backend\Pengguna\PeranKelola;
use App\Livewire\Backend\Pengaturan\PengaturanKelola;
use App\Livewire\Backend\Pengaturan\MenuKelola;
use App\Livewire\Backend\Pengaturan\DokumentasiApi;
use App\Livewire\Backend\Pengaturan\ProfilSaya;
use App\Livewire\Backend\Kategori\KategoriKelola;
use App\Livewire\Backend\Iklan\IklanKelola;
use App\Livewire\Backend\Iklan\SlotIklanKelola;
use App\Livewire\Backend\Video\SumberVideoKelola;

/*
|--------------------------------------------------------------------------
| Backend CMS Routes & Authentication
|--------------------------------------------------------------------------
*/

// Bypass Login — HANYA aktif di environment local/development
if (app()->environment('local', 'development')) {
    Route::get('/private-infomugi', function () {
        $admin = \App\Models\Core\Pengguna::first();
        if ($admin) {
            Auth::login($admin);
            request()->session()->regenerate();
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('login')->with('error', 'Akun admin belum tersedia di database.');
    })->name('admin.bypass');
}

Route::prefix('admin')->group(function () {
    Route::get('/masuk', Masuk::class)->name('login');
    Route::get('/login', Masuk::class)->name('admin.masuk');
    Route::get('/daftar', Daftar::class)->name('admin.daftar');
    Route::get('/register', Daftar::class);
    Route::get('/lupa-password', LupaPassword::class)->name('admin.lupa-password');
    Route::get('/forgot-password', LupaPassword::class);
    Route::get('/reset-password', LupaPassword::class)->name('admin.reset-password');
    
    Route::post('/masuk', function () {
        request()->validate([
            'email' => 'required|email',
            'kata_sandi' => 'required|min:4',
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'kata_sandi.required' => 'Kata sandi wajib diisi.',
            'kata_sandi.min' => 'Kata sandi minimal berisi :min karakter.',
        ]);

        $email = strtolower(trim(request('email')));
        $password = request('kata_sandi') ?? request('password');
        $remember = request()->boolean('ingat_saya');
        $throttleKey = 'login-attempt:' . request()->ip() . '|' . $email;

        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey);
            return back()->withInput()->withErrors([
                'email' => "Terlalu banyak percobaan masuk yang gagal. Silakan coba lagi dalam {$seconds} detik."
            ]);
        }

        $user = \App\Models\Core\Pengguna::where('email', $email)->first();
        if (!$user) {
            \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60);
            return back()->withInput()->withErrors(['email' => 'Alamat email atau kata sandi yang Anda masukkan tidak sesuai.']);
        }

        if (isset($user->status_aktif) && !$user->status_aktif) {
            return back()->withInput()->withErrors(['email' => 'Akun Anda belum disetujui oleh Administrator atau sedang dinonaktifkan. Silakan hubungi pengelola CMS.']);
        }

        if (!\Illuminate\Support\Facades\Hash::check($password, $user->kata_sandi)) {
            \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60);
            return back()->withInput()->withErrors(['email' => 'Alamat email atau kata sandi yang Anda masukkan tidak sesuai.']);
        }

        \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);

        Auth::login($user, $remember);
        try {
            $user->forceFill(['terakhir_masuk' => now()])->saveQuietly();
        } catch (\Throwable $t) {}

        request()->session()->regenerate();
        return redirect()->intended(route('admin.dashboard'));
    })->name('admin.masuk.post');
    
    Route::post('/keluar', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect()->route('login');
    })->name('admin.keluar');
    
    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect()->route('login');
    });

    Route::get('/leave-impersonation', function () {
        if (session()->has('impersonator_id')) {
            $originalAdminId = session('impersonator_id');
            $originalAdmin = \App\Models\Core\Pengguna::find($originalAdminId);
            
            session()->forget(['impersonator_id', 'impersonator_name']);
            
            if ($originalAdmin) {
                Auth::login($originalAdmin);
                session()->regenerate();
                session()->flash('pesan', 'Berhasil kembali ke sesi Administrator (' . $originalAdmin->nama_lengkap . ').');
                return redirect()->route('admin.pengguna');
            }
        }
        return redirect()->route('login');
    })->name('admin.impersonate.leave');

    // Di luar 'dua-faktor' supaya kode dapat dimasukkan dan 2FA dapat dipasang.
    Route::middleware('auth')->group(function () {
        Route::get('/verifikasi-2fa', VerifikasiDuaFaktor::class)->name('admin.2fa.verifikasi');
        Route::get('/atur-2fa', AturDuaFaktor::class)->name('admin.2fa.atur');
    });

    Route::middleware(['auth', 'dua-faktor'])->group(function () {
        // Dashboard & Profil Saya
        Route::get('/', Dashboard::class)->name('admin.dashboard');
        Route::get('/dashboard', Dashboard::class);
        Route::get('/profil', ProfilSaya::class)->name('admin.profil');
        Route::get('/profile', ProfilSaya::class);
        Route::get('/dokumentasi-api', DokumentasiApi::class)->name('admin.dokumentasi-api');

        // 1. Modul Publikasi Media & Dokumentasi (Super Admin, Editor)
        Route::middleware('peran:super-admin,editor-berita')->group(function () {
            Route::get('/berita', BeritaKelola::class)->name('admin.berita');
            Route::get('/berita/import', BeritaImport::class)->name('admin.berita.import');
            Route::get('/berita/integrasi', BeritaIntegrasi::class)->name('admin.berita.integrasi');
            Route::get('/berita/tambah', BeritaForm::class)->name('admin.berita.tambah');
            Route::get('/berita/rekap', BeritaRekap::class)->name('admin.berita.rekap');
            Route::get('/berita/rekap/pdf', BeritaRekapPdfController::class)->name('admin.berita.rekap.pdf');
        Route::get('/berita/rekap/pratinjau-pdf', App\Livewire\Backend\Berita\BeritaRekapPdfPreview::class)->name('admin.berita.rekap.preview-pdf');
            Route::get('/berita/broadcast', \App\Livewire\Backend\Berita\BeritaBroadcast::class)->name('admin.berita.broadcast');
            Route::get('/berita/{id}/edit', BeritaForm::class)->name('admin.berita.edit');
            Route::post('/berita/upload-foto-konten', function (\Illuminate\Http\Request $request) {
                $request->validate([
                    'foto' => 'required|image|max:10240', // Maks 10MB
                ]);

                /** @var \App\Services\StorageService $storage */
                $storage = app(\App\Services\StorageService::class);
                $path = $storage->uploadGambar($request->file('foto'), 'berita/konten');
                $url = $storage->getTemporaryUrl($path, 525600) ?? $path;

                return response()->json([
                    'success' => true,
                    'path' => $path,
                    'url' => $url,
                ]);
            })->name('admin.berita.upload-foto-konten');
            Route::get('/galeri', GaleriKelola::class)->name('admin.galeri');
            Route::get('/unduhan', UnduhanKelola::class)->name('admin.unduhan');
            Route::get('/video', SumberVideoKelola::class)->name('admin.video');
            Route::get('/kategori', KategoriKelola::class)->name('admin.kategori');
            Route::get('/laporan', LaporanKelola::class)->name('admin.laporan');
            Route::get('/laporan/kategori', KategoriLaporanKelola::class)->name('admin.laporan.kategori');
            // Unduhan marketing (template impor, baris gagal, ekspor) — guard sama
            // dengan modul Laporan; controller memeriksa ulang otorisasinya.
            Route::get('/laporan/marketing/{jenis}', MarketingDownloadController::class)
                ->where('jenis', 'template|errors|kontak|kampanye')
                ->name('admin.laporan.marketing.unduh');
            Route::get('/laporan/{id}', LaporanDetail::class)->name('admin.laporan.detail');
            Route::get('/unduhan/{id}/stream', function (string $id) {
                $dokumen = \App\Models\Content\Unduhan::findOrFail($id);
                if (empty($dokumen->berkas_path)) {
                    abort(404, 'Berkas tidak ditemukan');
                }

                if (str_starts_with($dokumen->berkas_path, 'http://') || str_starts_with($dokumen->berkas_path, 'https://')) {
                    return redirect()->away($dokumen->berkas_path);
                }

                /** @var \App\Services\StorageService $storage */
                $storage = app(\App\Services\StorageService::class);
                $disk = config('filesystems.default', 'minio');

                if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($dokumen->berkas_path)) {
                    $stream = \Illuminate\Support\Facades\Storage::disk($disk)->readStream($dokumen->berkas_path);
                    $mime = strtoupper($dokumen->ekstensi_berkas) === 'PDF' ? 'application/pdf' : 'application/octet-stream';
                    
                    return response()->stream(function () use ($stream) {
                        fpassthru($stream);
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }, 200, [
                        'Content-Type' => $mime,
                        'Content-Disposition' => 'inline; filename="' . addslashes(basename($dokumen->berkas_path)) . '"',
                        'Cache-Control' => 'private, max-age=3600',
                    ]);
                }

                // Redirect ke URL storage publik
                $url = $storage->getUrl($dokumen->berkas_path);
                if ($url) {
                    return redirect()->away($url);
                }

                abort(404, 'Berkas tidak dapat diakses di penyimpanan.');
            })->name('admin.unduhan.stream');

            // Pratinjau gambar aset yang belum layak publik (0a): modal pratinjau
            // BeritaKelola, daftar BeritaRekap status bebas, dan GaleriKelola untuk
            // album tersembunyi. Rute publik /gambar/... sengaja TANPA session
            // (crawler share-preview + tanpa baris session baru), jadi tidak bisa
            // mengenali editor; jalur inilah yang membuat gambarnya benar-benar
            // tampil. Guard-nya middlewares grup ini juga: `auth` +
            // `peran:super-admin,editor-berita`, sama seperti halaman yang
            // menampilkan gambarnya. `jenis` white-list, id tidak pernah dipakai
            // sebagai path disk.
            Route::get('/gambar/{jenis}/{id}', [\App\Http\Controllers\SeoController::class, 'pratinjauGambar'])
                ->where(['jenis' => 'berita|berita-og|berita-galeri|foto', 'id' => '[A-Za-z0-9\-]+'])
                ->name('admin.gambar.pratinjau');
        });

        // 2. Modul Iklan Portal (Super Admin, Editor Berita)
        Route::middleware('peran:super-admin,editor-berita')->group(function () {
            Route::get('/iklan', IklanKelola::class)->name('admin.iklan');
            Route::get('/iklan/slot', SlotIklanKelola::class)->name('admin.iklan.slot');
        });

        // 3. Modul Akses & Sistem (Super Administrator)
        Route::middleware('peran:super-admin')->group(function () {
            Route::get('/pengguna', PenggunaKelola::class)->name('admin.pengguna');
            Route::get('/users', PenggunaKelola::class);
            Route::get('/peran', PeranKelola::class)->name('admin.peran');
            Route::get('/roles', PeranKelola::class);
            Route::get('/pengaturan', PengaturanKelola::class)->name('admin.pengaturan');
            Route::get('/menu', MenuKelola::class)->name('admin.menu');
        });

        // 4. SaaS Form & UI Kit Components Showcase
        Route::get('/ui-kit', \App\Livewire\Backend\SaasUiShowcase::class)->name('admin.ui-kit');

        // 5. Kantor Agent 3D Isometrik — pantau agent bekerja (prototipe, sumber simulasi)
        Route::get('/kantor-agent', \App\Livewire\Backend\KantorAgent::class)->name('admin.kantor-agent');
    });
});

