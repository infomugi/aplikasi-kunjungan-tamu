<?php

namespace App\Support\Kantor;

use DateTimeInterface;

/**
 * Sumber data "Kantor Agent 3D" berbasis simulasi — implementasi kontrak yang
 * dipakai halaman (lihat App\Livewire\Backend\KantorAgent::sumberData()).
 *
 * Kelas ini sengaja tipis: dia hanya batas (boundary) antara halaman dan mesin
 * simulasi KantorAgentSimulasi. Tugasnya:
 *   1. memenuhi KantorDataSourceInterface (denah() + bingkai()) tanpa logika;
 *   2. menandai `meta.sumber` dengan kelas boundary, sehingga panel telemetri
 *      selalu menyebut kelas yang benar-benar melayani bingkai;
 *   3. memberi satu titik ganti untuk fase integrasi: cukup ganti kelas ini dengan
 *      mis. KantorAgentRuntime (pembaca sys_log_aktivitas / API Runtime Qoder)
 *      atau `$this->app->bind(KantorDataSourceInterface::class, KantorAgentRuntime::class)`
 *      lalu aktifkan `?sumber=runtime` — view, CSS, dan JS tidak berubah.
 *
 * @see KantorDataSourceInterface untuk bentuk data yang dijamin ke view
 * @see KantorAgentSimulasi untuk bangkitan geometrinya
 */
class SimulasiKantorDataSource implements KantorDataSourceInterface
{
    private KantorAgentSimulasi $simulasi;

    public function __construct(int $benih)
    {
        $this->simulasi = new KantorAgentSimulasi($benih);
    }

    /** Denah statis: grid lantai, ruangan, meja, partisi (koordinat layar). */
    public function denah(): array
    {
        return $this->simulasi->denah();
    }

    /** Bingkai keadaan pada `$tick`, dengan `meta.sumber` menunjuk kelas boundary. */
    public function bingkai(int $tick, DateTimeInterface $anchor): array
    {
        $bingkai = $this->simulasi->bingkai($tick, $anchor);
        $bingkai['meta']['sumber'] = static::class;

        return $bingkai;
    }
}
