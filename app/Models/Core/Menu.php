<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Menu extends Model
{
    use HasFactory;

    protected $table = 'sys_menu';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'grup',
        'induk_id',
        'nama',
        'tautan',
        'icon',
        'target',
        'urutan',
        'status_aktif',
        'badge',
        'hak_akses',
        'deskripsi',
    ];

    protected $casts = [
        'status_aktif' => 'boolean',
        'urutan' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    /**
     * Relasi ke menu induk
     */
    public function induk(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'induk_id');
    }

    /**
     * Relasi ke submenu anak
     */
    public function anak(): HasMany
    {
        return $this->hasMany(Menu::class, 'induk_id')->orderBy('urutan', 'asc');
    }

    /**
     * Scope menu utama (tanpa induk)
     */
    public function scopeUtama(Builder $query): Builder
    {
        return $query->whereNull('induk_id');
    }

    /**
     * Scope menu aktif
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    /**
     * Scope grup tertentu
     */
    public function scopeGrup(Builder $query, string $grup): Builder
    {
        return $query->where('grup', $grup);
    }

    /**
     * Sinkronisasi data menu default Website Starterkit
     */
    public static function sinkronkanDefault(?string $grup = null): void
    {
        if (!$grup || $grup === 'frontend_header') {
            self::sinkronkanFrontendHeader();
        }

        if (!$grup || $grup === 'frontend_footer') {
            self::sinkronkanFrontendFooter();
        }

        if (!$grup || $grup === 'backend_sidebar') {
            self::sinkronkanBackendSidebar();
        }
    }

    private static function sinkronkanFrontendHeader(): void
    {
        $items = [
            ['nama' => 'Beranda', 'tautan' => '/', 'icon' => 'home', 'urutan' => 1],
            [
                'nama' => 'Publikasi', 'tautan' => '#', 'icon' => 'newspaper', 'urutan' => 2,
                'sub' => [
                    ['nama' => 'Berita & Artikel', 'tautan' => '/berita', 'icon' => 'file-text', 'urutan' => 1],
                    ['nama' => 'Galeri Foto', 'tautan' => '/galeri', 'icon' => 'image', 'urutan' => 2],
                    ['nama' => 'Pusat Unduhan', 'tautan' => '/unduhan', 'icon' => 'download', 'urutan' => 3],
                ]
            ],
            ['nama' => 'Hubungi Kami', 'tautan' => '/kontak', 'icon' => 'phone', 'urutan' => 3],
        ];

        self::where('grup', 'frontend_header')->delete();

        foreach ($items as $item) {
            $parent = self::create([
                'id' => (string) Str::uuid(),
                'grup' => 'frontend_header',
                'nama' => $item['nama'],
                'tautan' => $item['tautan'],
                'icon' => $item['icon'] ?? null,
                'target' => $item['target'] ?? '_self',
                'urutan' => $item['urutan'],
                'status_aktif' => true,
            ]);

            if (isset($item['sub'])) {
                foreach ($item['sub'] as $sub) {
                    self::create([
                        'id' => (string) Str::uuid(),
                        'grup' => 'frontend_header',
                        'induk_id' => $parent->id,
                        'nama' => $sub['nama'],
                        'tautan' => $sub['tautan'],
                        'icon' => $sub['icon'] ?? null,
                        'target' => $sub['target'] ?? '_self',
                        'urutan' => $sub['urutan'],
                        'status_aktif' => true,
                    ]);
                }
            }
        }
    }

    private static function sinkronkanFrontendFooter(): void
    {
        $items = [
            ['nama' => 'Beranda Utama', 'tautan' => '/', 'icon' => 'home', 'urutan' => 1],
            ['nama' => 'Berita & Artikel', 'tautan' => '/berita', 'icon' => 'newspaper', 'urutan' => 2],
            ['nama' => 'Galeri Dokumentasi', 'tautan' => '/galeri', 'icon' => 'image', 'urutan' => 3],
            ['nama' => 'Pusat Unduhan', 'tautan' => '/unduhan', 'icon' => 'download', 'urutan' => 4],
            ['nama' => 'Hubungi Kami', 'tautan' => '/kontak', 'icon' => 'phone', 'urutan' => 5],
            ['nama' => 'Portal CMS Admin', 'tautan' => '/admin/masuk', 'icon' => 'lock', 'urutan' => 6],
        ];

        self::where('grup', 'frontend_footer')->delete();

        foreach ($items as $item) {
            self::create([
                'id' => (string) Str::uuid(),
                'grup' => 'frontend_footer',
                'nama' => $item['nama'],
                'tautan' => $item['tautan'],
                'icon' => $item['icon'] ?? null,
                'target' => $item['target'] ?? '_self',
                'urutan' => $item['urutan'],
                'status_aktif' => true,
            ]);
        }
    }

    private static function sinkronkanBackendSidebar(): void
    {
        $items = [
            ['nama' => 'Dashboard Utama', 'tautan' => 'admin.dashboard', 'icon' => 'layout-dashboard', 'urutan' => 1],
            [
                'nama' => 'Publikasi & Media', 'tautan' => '#', 'icon' => 'newspaper', 'urutan' => 2,
                'sub' => [
                    ['nama' => 'Berita & Artikel', 'tautan' => 'admin.berita', 'icon' => 'file-text', 'urutan' => 1],
                    ['nama' => 'Galeri Foto', 'tautan' => 'admin.galeri', 'icon' => 'image', 'urutan' => 2],
                    ['nama' => 'Pusat Unduhan', 'tautan' => 'admin.unduhan', 'icon' => 'download', 'urutan' => 3],
                    ['nama' => 'Laporan Warga', 'tautan' => 'admin.laporan', 'icon' => 'megaphone', 'urutan' => 4],
                ]
            ],
            [
                'nama' => 'Manajemen Iklan', 'tautan' => '#', 'icon' => 'megaphone', 'urutan' => 3,
                'sub' => [
                    ['nama' => 'Data Iklan', 'tautan' => 'admin.iklan', 'icon' => 'image', 'urutan' => 1],
                    ['nama' => 'Slot & Pengaturan Iklan', 'tautan' => 'admin.iklan.slot', 'icon' => 'layout-grid', 'urutan' => 2],
                ]
            ],
            [
                'nama' => 'Pengaturan & Akses', 'tautan' => '#', 'icon' => 'settings', 'urutan' => 4,
                'sub' => [
                    ['nama' => 'Kelola Pengguna CMS', 'tautan' => 'admin.pengguna', 'icon' => 'user-cog', 'urutan' => 1],
                    ['nama' => 'Peran & Hak Akses (RBAC)', 'tautan' => 'admin.peran', 'icon' => 'shield', 'urutan' => 2],
                    ['nama' => 'Menu Navigasi Web & CMS', 'tautan' => 'admin.menu', 'icon' => 'menu', 'urutan' => 3],
                    ['nama' => 'Pengaturan Situs', 'tautan' => 'admin.pengaturan', 'icon' => 'sliders', 'urutan' => 4],
                ]
            ]
        ];

        self::where('grup', 'backend_sidebar')->delete();

        foreach ($items as $item) {
            $parent = self::create([
                'id' => (string) Str::uuid(),
                'grup' => 'backend_sidebar',
                'nama' => $item['nama'],
                'tautan' => $item['tautan'],
                'icon' => $item['icon'] ?? null,
                'target' => '_self',
                'urutan' => $item['urutan'],
                'status_aktif' => true,
            ]);

            if (isset($item['sub'])) {
                foreach ($item['sub'] as $sub) {
                    self::create([
                        'id' => (string) Str::uuid(),
                        'grup' => 'backend_sidebar',
                        'induk_id' => $parent->id,
                        'nama' => $sub['nama'],
                        'tautan' => $sub['tautan'],
                        'icon' => $sub['icon'] ?? null,
                        'target' => '_self',
                        'urutan' => $sub['urutan'],
                        'status_aktif' => true,
                    ]);
                }
            }
        }
    }
}
