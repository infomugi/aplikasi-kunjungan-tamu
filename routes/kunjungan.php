<?php

use App\Http\Controllers\Kunjungan\RekapUnduhController;
use App\Http\Controllers\Kunjungan\UndanganController;
use App\Http\Controllers\Backend\UnduhBerkasKunjunganController;
use App\Livewire\Backend\Kunjungan\CheckIn;
use App\Livewire\Backend\Kunjungan\DisposisiMasuk;
use App\Livewire\Backend\Kunjungan\JadwalRuang;
use App\Livewire\Backend\Kunjungan\KunjunganDetail;
use App\Livewire\Backend\Kunjungan\KunjunganKelola;
use App\Livewire\Backend\Kunjungan\KunjunganLangsung;
use App\Livewire\Backend\Kunjungan\KunjunganRekap;
use App\Livewire\Backend\Kunjungan\Master\HariLiburKelola;
use App\Livewire\Backend\Kunjungan\Master\PenugasanKelola;
use App\Livewire\Backend\Kunjungan\Master\RuangKelola;
use App\Livewire\Backend\Kunjungan\Master\UnitKerjaKelola;
use App\Livewire\Backend\Kunjungan\TindakLanjutKelola;
use App\Livewire\Frontend\Kunjungan\AjukanKunjungan;
use App\Livewire\Frontend\Kunjungan\LacakKunjungan;
use Illuminate\Support\Facades\Route;

// Halaman tamu. Di luar 'frontend.aktif' supaya tetap terbuka saat portal berita ditutup.
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/kunjungan', AjukanKunjungan::class)->name('kunjungan.ajukan');
    Route::get('/lacak', LacakKunjungan::class)->name('kunjungan.lacak');
    Route::get('/undangan/{token}', UndanganController::class)->where('token', '[A-Za-z0-9_-]{43}')->name('kunjungan.undangan');
});

// Panel. Hak akses diperiksa Policy dan penugasan, bukan middleware 'peran'
// (middleware itu selalu meloloskan Super Admin).
Route::prefix('admin')->middleware(['auth', 'dua-faktor'])->group(function () {
    Route::get('/kunjungan', KunjunganKelola::class)->name('admin.kunjungan');
    Route::get('/kunjungan/langsung', KunjunganLangsung::class)->name('admin.kunjungan.langsung');
    Route::get('/kunjungan/rekap', KunjunganRekap::class)->name('admin.kunjungan.rekap');
    Route::get('/kunjungan/rekap/unduh/{format}', RekapUnduhController::class)->whereIn('format', ['xlsx', 'pdf'])->name('admin.kunjungan.rekap.unduh');
    Route::get('/kunjungan/berkas/{berkas}', UnduhBerkasKunjunganController::class)->middleware('signed')->name('admin.kunjungan.berkas');
    Route::get('/disposisi', DisposisiMasuk::class)->name('admin.disposisi');
    Route::get('/tindak-lanjut', TindakLanjutKelola::class)->name('admin.tindak-lanjut');
    Route::get('/jadwal-ruang', JadwalRuang::class)->name('admin.jadwal-ruang');
    Route::get('/checkin', CheckIn::class)->name('admin.checkin');
    Route::get('/kunjungan/{id}', KunjunganDetail::class)->whereUuid('id')->name('admin.kunjungan.detail');

    Route::middleware('peran:super-admin')->group(function () {
        Route::get('/unit-kerja', UnitKerjaKelola::class)->name('admin.unit-kerja');
        Route::get('/penugasan', PenugasanKelola::class)->name('admin.penugasan');
        Route::get('/ruang', RuangKelola::class)->name('admin.ruang');
        Route::get('/hari-libur', HariLiburKelola::class)->name('admin.hari-libur');
    });
});
