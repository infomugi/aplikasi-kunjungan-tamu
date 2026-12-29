<?php

namespace App\Support\Kunjungan;

use App\Livewire\Backend\Kunjungan\TindakLanjutKelola;
use App\Models\Core\Pengguna;
use App\Models\Kunjungan\Penugasan;

/** Menu grup "Kunjungan Tamu" untuk kedua tema panel. */
final class MenuKunjungan
{
    /** @return array<int, array{label: string, url: string, pattern: array<int, string>, icon: string, penuh?: bool}> */
    public static function untuk(?Pengguna $pengguna): array
    {
        if ($pengguna === null) {
            return [];
        }

        $buat = fn (string $label, string $rute, string $ikon, bool $penuh = false): array => [
            'label' => $label, 'url' => route($rute), 'pattern' => $rute === 'admin.kunjungan' ? [$rute, 'admin.kunjungan.detail'] : [$rute], 'icon' => $ikon, 'penuh' => $penuh,
        ];

        if ($pengguna->isSuperAdmin()) {
            return [
                $buat('Penugasan', 'admin.penugasan', 'user-check'),
                $buat('Unit Kerja', 'admin.unit-kerja', 'network'),
                $buat('Ruang', 'admin.ruang', 'door-open'),
                $buat('Hari Libur & Batas Waktu', 'admin.hari-libur', 'calendar-off'),
            ];
        }

        $peran = AksesKunjungan::penugasan($pengguna)->pluck('peran')->all();
        $punya = fn (string ...$dicari): bool => array_intersect($dicari, $peran) !== [];

        return array_values(array_filter([
            $peran !== [] ? $buat('Daftar Kunjungan', 'admin.kunjungan', 'clipboard-list') : null,
            $punya(Penugasan::ADMIN_OPD, Penugasan::PIC_OPD) ? $buat('Disposisi Masuk', 'admin.disposisi', 'inbox') : null,
            $punya(...TindakLanjutKelola::peran()) ? $buat('Tindak Lanjut', 'admin.tindak-lanjut', 'list-checks') : null,
            // Muat penuh: izin kamera ditentukan oleh header halaman ini.
            $punya(Penugasan::RESEPSIONIS) ? $buat('Check-in', 'admin.checkin', 'scan-line', true) : null,
            $punya(Penugasan::RESEPSIONIS) ? $buat('Tamu Tanpa Janji', 'admin.kunjungan.langsung', 'user-plus') : null,
            $punya(Penugasan::VERIFIKATOR, Penugasan::PIMPINAN) ? $buat('Jadwal Ruang', 'admin.jadwal-ruang', 'calendar-days') : null,
            $punya(Penugasan::VERIFIKATOR, Penugasan::PIMPINAN) ? $buat('Rekap', 'admin.kunjungan.rekap', 'file-text') : null,
        ]));
    }
}
