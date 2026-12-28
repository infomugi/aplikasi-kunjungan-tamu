<?php

namespace App\Livewire\Layout;

use App\Models\Core\Menu;
use App\Models\Core\PengaturanSitus;
use Livewire\Component;

class Footer extends Component
{
    public function render()
    {
        $settings = PengaturanSitus::pluck('nilai_pengaturan', 'kunci_pengaturan')->toArray();

        $dynamicFooterMenus = Menu::grup('frontend_footer')
            ->aktif()
            ->orderBy('urutan', 'asc')
            ->get();

        if ($dynamicFooterMenus->isNotEmpty()) {
            $footerLinks = $dynamicFooterMenus->map(function ($menu) {
                return [
                    'nama' => $menu->nama,
                    'tautan' => $this->formatTautan($menu->tautan),
                    'target' => $menu->target ?? '_self',
                    'external' => $menu->target === '_blank' || str_starts_with($menu->tautan, 'http'),
                ];
            })->toArray();
        } else {
            $footerLinks = [
                ['nama' => 'Beranda Utama', 'tautan' => route('beranda'), 'target' => '_self', 'external' => false],
                ['nama' => 'Berita & Artikel', 'tautan' => route('berita'), 'target' => '_self', 'external' => false],
                ['nama' => 'Galeri Foto', 'tautan' => route('galeri'), 'target' => '_self', 'external' => false],
                ['nama' => 'Pusat Unduhan', 'tautan' => route('unduhan'), 'target' => '_self', 'external' => false],
                ['nama' => 'Hubungi Kami', 'tautan' => route('kontak'), 'target' => '_self', 'external' => false],
            ];
        }

        return view('livewire.layout.footer', [
            'footerLinks' => $footerLinks,
            'namaSitus' => $settings['nama_situs'] ?? 'Starterkit CMS',
            'logoUrl' => \App\Support\SeoSitus::logoUrl(),
            'faviconUrl' => \App\Support\SeoSitus::faviconAsetUrl(),
            'alamatKantor' => $settings['alamat_kantor'] ?? 'Jl. Contoh Alamat Kantor Resmi No. 123',
            'teleponKantor' => $settings['nomor_telepon'] ?? '(021) 1234 5678',
            'emailKantor' => $settings['email_kontak'] ?? 'info@starterkit.test',
            'deskripsiSitus' => $settings['deskripsi_situs'] ?? 'Standard Enterprise Website & CMS Starterkit berbasis Laravel 11 dan Livewire 4.',
            'instagram' => $settings['instagram'] ?? 'https://instagram.com',
            'facebook' => $settings['facebook'] ?? 'https://facebook.com',
            'youtube' => $settings['youtube'] ?? 'https://youtube.com',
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
