<?php

namespace App\Livewire\Layout;

use App\Models\Core\Menu;
use App\Models\Core\PengaturanSitus;
use Livewire\Component;

class Navbar extends Component
{
    public bool $isMenuOpen = false;

    public function toggleMenu()
    {
        $this->isMenuOpen = !$this->isMenuOpen;
    }

    public function render()
    {
        $namaSitus = PengaturanSitus::ambil('nama_situs', 'Starterkit CMS');
        $logoUrl = \App\Support\SeoSitus::logoUrl();
        $faviconUrl = \App\Support\SeoSitus::faviconAsetUrl();

        $dynamicMenus = Menu::grup('frontend_header')
            ->utama()
            ->aktif()
            ->with(['anak' => fn($q) => $q->where('status_aktif', true)->orderBy('urutan', 'asc')])
            ->orderBy('urutan', 'asc')
            ->get();

        if ($dynamicMenus->isNotEmpty()) {
            $menuItems = $dynamicMenus->map(function ($menu) {
                $item = [
                    'name' => $menu->nama,
                    'link' => $this->formatTautan($menu->tautan),
                    'icon' => $menu->icon,
                    'badge' => $menu->badge,
                    'external' => $menu->target === '_blank' || str_starts_with($menu->tautan, 'http'),
                ];

                if ($menu->anak && $menu->anak->isNotEmpty()) {
                    $item['sub'] = $menu->anak->map(function ($sub) {
                        return [
                            'name' => $sub->nama,
                            'link' => $this->formatTautan($sub->tautan),
                            'icon' => $sub->icon,
                            'badge' => $sub->badge,
                            'external' => $sub->target === '_blank' || str_starts_with($sub->tautan, 'http'),
                        ];
                    })->toArray();
                }

                return $item;
            })->toArray();
        } else {
            // Fallback default
            $menuItems = [
                ['name' => 'Beranda', 'link' => route('beranda'), 'external' => false],
                ['name' => 'Warta & Berita', 'link' => route('berita'), 'external' => false],
                ['name' => 'Galeri Foto', 'link' => route('galeri'), 'external' => false],
                ['name' => 'Pusat Unduhan', 'link' => route('unduhan'), 'external' => false],
                ['name' => 'Kontak', 'link' => route('kontak'), 'external' => false]
            ];
        }

        $izinkanRegistrasi = filter_var(PengaturanSitus::ambil('izinkan_registrasi', '0'), FILTER_VALIDATE_BOOLEAN);

        return view('livewire.layout.navbar', [
            'menuItems' => $menuItems,
            'namaSitus' => $namaSitus,
            'logoUrl' => $logoUrl,
            'faviconUrl' => $faviconUrl,
            'izinkanRegistrasi' => $izinkanRegistrasi,
        ]);
    }

    private function formatTautan(string $tautan): string
    {
        if (empty($tautan) || $tautan === '#') {
            return '#';
        }

        if (str_starts_with($tautan, 'http://') || str_starts_with($tautan, 'https://') || str_starts_with($tautan, '//')) {
            return $tautan;
        }

        if (str_starts_with($tautan, '/')) {
            return url($tautan);
        }

        if (\Illuminate\Support\Facades\Route::has($tautan)) {
            return route($tautan);
        }

        return url($tautan);
    }
}
