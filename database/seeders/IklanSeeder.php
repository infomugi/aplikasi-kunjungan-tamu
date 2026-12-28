<?php

namespace Database\Seeders;

use App\Models\Content\Iklan;
use App\Models\Content\IklanSlot;
use App\Models\Core\PengaturanSitus;
use App\Services\IklanService;
use Illuminate\Database\Seeder;

/**
 * Placement key default modul iklan + pengaturan awal kelompok 'iklan'.
 * Idempoten: aman dijalankan berulang (updateOrCreate) dan tidak menimpa
 * nilai pengaturan yang sudah diubah admin.
 */
class IklanSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSlot();
        $this->seedPengaturan();
        $this->seedIklanContoh();
    }

    protected function seedSlot(): void
    {
        // Sumber kebenaran tunggal: IklanSlot::presetPenempatan().
        // Jangan menaruh salinan data slot di sini — tombol "Isi Default Semua Slot"
        // di admin memakai peta yang sama.
        foreach (IklanSlot::presetPenempatan() as $kunci => $baris) {
            IklanSlot::updateOrCreate(
                ['kunci' => $kunci],
                $baris + [
                    'status_aktif' => true,
                    'muat_lazy' => IklanSlot::muatLazyDefault($kunci),
                ]
            );
        }
    }

    protected function seedPengaturan(): void
    {
        $pengaturan = [
            'iklan_master_aktif' => '1',
            'iklan_ad_client' => '',
            'iklan_label' => 'Iklan',
            'iklan_cache_detik' => '60',
            'iklan_paragraf_min' => '3',
        ];

        foreach ($pengaturan as $kunci => $nilai) {
            // Jangan menimpa nilai yang sudah diatur admin.
            if (PengaturanSitus::where('kunci_pengaturan', $kunci)->exists()) {
                continue;
            }

            PengaturanSitus::simpan($kunci, $nilai, IklanService::KELOMPOK);
        }
    }

    /**
     * Materi contoh untuk iklan `sumber=kode`.
     *
     * Bukan `<ins class="adsbygoogle">` telanjang: tanpa `data-ad-client` dan tanpa
     * script AdSense tag itu tidak menampilkan apa pun, sehingga contoh gagal
     * memperagakan mode 'kode'. Gantinya: kotak HTML mandiri bergaris putus-putus
     * yang langsung terlihat saat admin mengaktifkan iklan ini untuk uji tata letak.
     *
     * Kontrak dengan pemrender (ad-slot mode 'kode' => payload 'html' dicetak mentah
     * {!! $kode !!} di dalam .ad-embed, opsi dibungkus template lalu dilempar boot JS):
     * - tanpa <script>/<style> dan tanpa network call (tetap placeholder jujur);
     * - tanpa position:fixed, semua tag ditutup (aman dari DOMDocument sisip paragraf);
     * - tinggi ikut --ad-h/--ad-h-lg yang dipasang komponen slot => tidak memicu CLS;
     * - warna netral inline (abu translusen + color:inherit) agar tidak menabrak
     *   tema terang/Hostinger maupun tema gelap, karena materinya dirender tanpa escape.
     */
    protected function kodeContoh(): string
    {
        $gaya = "box-sizing:border-box;display:flex;align-items:center;justify-content:center;"
            .'width:100%;max-width:100%;min-height:var(--ad-h,120px);padding:16px 20px;text-align:center;'
            .'border:2px dashed rgba(148,163,184,.85);border-radius:12px;background:rgba(148,163,184,.14);'
            .'color:inherit;font:600 13px/1.5 system-ui,-apple-system,\'Segoe UI\',sans-serif;letter-spacing:.02em';

        return '<!-- Contoh materi iklan untuk mode "kode" (placeholder, bukan iklan sungguhan). '
            .'Ganti seluruh isi kotak ini dengan snippet dari jaringan iklan Anda, misalnya tag ins.adsbygoogle '
            .'beserta script AdSense, lalu aktifkan iklan ini. -->'
            .'<div style="'.$gaya.'">'
            .'<span>Contoh materi iklan &mdash; ganti dengan snippet jaringan Anda</span>'
            .'</div>';
    }

    /**
     * Iklan contoh NONAKTIF: hanya kerangka kerja/uji tata letak,
     * sengaja tidak tayang agar produksi tidak menampilkan konten palsu.
     */
    protected function seedIklanContoh(): void
    {
        $headerId = IklanSlot::where('kunci', 'global.header')->value('id');
        $sidebarId = IklanSlot::where('kunci', 'berita.detail.sidebar')->value('id');
        $inArticleId = IklanSlot::where('kunci', 'berita.detail.in-article')->value('id');

        $contoh = [
            [
                'judul' => 'Contoh: Promosi Agenda Olahraga Daerah',
                'pengiklan' => 'Diskominfo',
                'sumber' => Iklan::SUMBER_BANNER,
                'gambar' => 'https://placehold.co/728x90/0049B8/FFFFFF?text=Banner+728x90',
                'url_tujuan' => 'https://example.com/agenda-olahraga',
                'alt_teks' => 'Banner promosi agenda olahraga daerah',
                // imprint = identitas pengiklan, bukan ulang label 'Iklan'.
                'imprint' => 'Diskominfo Jabar',
                'slot_id' => $headerId,
                'prioritas' => 5,
                'bobot' => 2,
                'catatan' => 'Contoh banner (tidak aktif). Ganti gambar & URL tujuan, lalu aktifkan.',
            ],
            [
                'judul' => 'Contoh: Skyscraper Sidebar Berita',
                'pengiklan' => 'UMKM Jabar',
                'sumber' => Iklan::SUMBER_BANNER,
                'gambar' => 'https://placehold.co/300x600/151A38/FFFFFF?text=Skyscraper+300x600',
                'url_tujuan' => 'https://example.com/umkm-jabar',
                'alt_teks' => 'Banner skyscraper produk UMKM Jawa Barat',
                'imprint' => 'UMKM Jabar',
                'slot_id' => $sidebarId,
                'prioritas' => 3,
                'bobot' => 1,
                'catatan' => 'Contoh banner (tidak aktif) untuk slot sidebar detail berita.',
            ],
            [
                'judul' => 'Contoh: Kode Jaringan In-Artikel',
                'pengiklan' => 'Jaringan Iklan',
                'sumber' => Iklan::SUMBER_KODE,
                'kode_iklan' => $this->kodeContoh(),
                'url_tujuan' => 'https://example.com/contoh-snippet-jaringan',
                'alt_teks' => 'Kotak contoh materi iklan berbasis kode, belum diganti snippet jaringan',
                'imprint' => 'Mitra Publisher',
                'slot_id' => $inArticleId,
                'prioritas' => 1,
                'bobot' => 1,
                'catatan' => 'Contoh iklan berbasis kode (tidak aktif). Materinya placeholder HTML mandiri '
                    .'agar terlihat saat diuji; ganti dengan snippet asli dari admin CMS sebelum ditayangkan.',
            ],
        ];

        foreach ($contoh as $data) {
            $iklan = Iklan::withTrashed()->firstOrNew(['judul' => $data['judul']]);
            $iklan->fill($data + [
                'status_aktif' => false,
                'impresi_total' => 0,
                'klik_total' => 0,
                'dihapus_pada' => null,
            ]);
            $iklan->save();
        }
    }
}
