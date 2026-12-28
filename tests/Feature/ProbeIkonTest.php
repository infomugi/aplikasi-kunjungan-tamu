<?php
namespace Tests\Feature;
use App\Support\SeoSitus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Tests\TestCase;
class ProbeIkonTest extends TestCase {
    private function src(): string {
        return (string) (new ImageManager(new Driver))->create(300, 300)->fill('#13522D')->toPng();
    }
    public function test_probe(): void {
        foreach (array_keys((array) config('filesystems.disks', [])) as $d) { Storage::fake($d); }
        config(['filesystems.default' => 'minio']);
        Storage::disk('minio')->put('p/ikon.png', $this->src());
        \App\Models\Core\PengaturanSitus::simpan(SeoSitus::KUNCI_PWA_ICON_192, 'p/ikon.png', SeoSitus::KELOMPOK_PWA);
        SeoSitus::lupaCache();

        // A: switch OFF sejak awal
        config(['portal.pwa.ikon_cache' => false]);
        $a = $this->get('/icon/size192')->assertOk();
        fwrite(STDERR, "\nAContentType=".$a->headers->get('Content-Type')."\nAcache=".var_export(Cache::get(SeoSitus::kunciCacheIkon('size192')), true)."\n");

        // B: switch ON lalu OFF di request kedua
        config(['portal.pwa.ikon_cache' => true]);
        SeoSitus::lupaCache();
        $this->get('/icon/size192')->assertOk();
        fwrite(STDERR, "Bon=".var_export(is_string(Cache::get(SeoSitus::kunciCacheIkon('size192'))), true)."\n");
        config(['portal.pwa.ikon_cache' => false]);
        SeoSitus::lupaCache();
        $this->get('/icon/size192')->assertOk();
        fwrite(STDERR, "BafterOff=".var_export(is_string(Cache::get(SeoSitus::kunciCacheIkon('size192'))), true)."\n");
        $this->assertTrue(true);
    }
}
