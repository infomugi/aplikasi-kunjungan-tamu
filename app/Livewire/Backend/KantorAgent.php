<?php

namespace App\Livewire\Backend;

use App\Support\Kantor\KantorAgentSimulasi;
use App\Support\Kantor\KantorDataSourceInterface;
use App\Support\Kantor\SimulasiKantorDataSource;
use Illuminate\Support\Facades\App;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Halaman "Kantor Agent 3D Isometrik": pantau agent yang bekerja di Qoder dalam
 * bentuk kantor 2.5D. Fase prototipe memakai sumber data simulasi deterministik;
 * seluruh bentuk data sudah dikunci di KantorDataSourceInterface sehingga
 * penggantian ke telemetri nyata tidak menyentuh view.
 *
 * Pilihan realtime: satu `wire:poll` 4 detik (satu tick = 4 detik jam simulasi)
 * untuk STATE, sementara gerakan (mengetik, berjalan, kedip lampu, jam dinding)
 * murni CSS/Alpine di klien. Alasannya: 22 meja + stream peristiwa tidak perlu
 * dikirim 60 kali per detik, dan biaya request tetap konstan pada 1x/2x/4x karena
 * kecepatan menambah tick per poll, bukan frekuensi poll.
 */
#[Layout('components.layouts.admin')]
#[Title('Kantor Agent 3D - CMS Starterkit')]
class KantorAgent extends Component
{
    /** Benih simulasi; override lewat query string `?seed=`. */
    public int $benih = 25;

    /** Langkah simulasi sejak halaman dibuka. */
    public int $tick = 0;

    /** Multiplier kecepatan: 1, 2, atau 4 tick per poll. */
    public int $kecepatan = 1;

    public bool $dijeda = false;

    /** Id agent yang dibuka panel detailnya ('' = tidak ada). */
    public string $agentTerpilih = '';

    public string $filterStatus = '';

    public string $filterRuangan = '';

    public string $cari = '';

    /** Titik nol jam simulasi (WIB); string supaya ikut snapshot Livewire. */
    public string $anchor = '';

    /** 'simulasi' | 'runtime' — diatur `?sumber=runtime`, ikut snapshot saat poll. */
    public string $sumberMode = 'simulasi';

    private ?KantorDataSourceInterface $sumberCache = null;

    private ?array $denahCache = null;

    public function mount(): void
    {
        $benih = request()->query('seed');
        if (is_numeric($benih)) {
            $this->benih = max(1, (int) $benih);
        }

        if (request()->query('sumber') === 'runtime') {
            $this->sumberMode = 'runtime';
        }

        $this->anchor = $this->anchor ?: now(KantorAgentSimulasi::ZONA_WIB)->toIso8601String();
    }

    public function maju(): void
    {
        if ($this->dijeda) {
            return;
        }

        $this->tick += max(1, $this->kecepatan);
    }

    public function toggleJeda(): void
    {
        $this->dijeda = ! $this->dijeda;
    }

    public function setKecepatan(int $kecepatan): void
    {
        $this->kecepatan = in_array($kecepatan, [1, 2, 4], true) ? $kecepatan : 1;
    }

    /** Klik/Enter pada meja: pilih, dan pilih ulang menutup panel. */
    public function pilih(string $id): void
    {
        $this->agentTerpilih = $this->agentTerpilih === $id ? '' : $id;
    }

    public function tutup(): void
    {
        $this->agentTerpilih = '';
    }

    public function setFilterStatus(string $status): void
    {
        $this->filterStatus = $this->filterStatus === $status ? '' : $status;
    }

    public function setFilterRuangan(string $ruangan): void
    {
        $this->filterRuangan = $this->filterRuangan === $ruangan ? '' : $ruangan;
    }

    public function resetFilter(): void
    {
        $this->filterStatus = '';
        $this->filterRuangan = '';
        $this->cari = '';
    }

    /**
     * Sumber data diambil lewat kontainer bila ada binding nyata, sehingga view
     * tidak pernah tahu kelas mana yang dipakai. Default: boundary simulasi
     * (SimulasiKantorDataSource) yang membungkus mesin KantorAgentSimulasi.
     */
    private function sumberData(): KantorDataSourceInterface
    {
        if ($this->sumberCache instanceof KantorDataSourceInterface) {
            return $this->sumberCache;
        }

        $this->sumberCache = $this->sumberMode === 'runtime' && App::bound(KantorDataSourceInterface::class)
            ? App::make(KantorDataSourceInterface::class, ['benih' => $this->benih])
            : new SimulasiKantorDataSource($this->benih);

        return $this->sumberCache;
    }

    public function render()
    {
        $sumber = $this->sumberData();
        $denah = $this->denahCache ??= $sumber->denah();
        $bingkai = $sumber->bingkai($this->tick, new \DateTimeImmutable($this->anchor));

        $isiMeja = [];
        foreach ($bingkai['agent'] as $agent) {
            $isiMeja[$agent['mejaId']] = $agent['id'];
        }

        $terfiltr = array_values(array_filter($bingkai['agent'], function (array $agent): bool {
            if ($this->filterStatus !== '' && $agent['status'] !== $this->filterStatus) {
                return false;
            }

            if ($this->filterRuangan !== '' && $agent['ruangan'] !== $this->filterRuangan) {
                return false;
            }

            if ($this->cari === '') {
                return true;
            }

            $pil = mb_strtolower($this->cari);
            $bahan = mb_strtolower($agent['nama'].' '.$agent['peran'].' '.$agent['tugas'].' '.$agent['id']);

            return mb_strpos($bahan, $pil) !== false;
        }));

        $detail = null;
        foreach ($bingkai['agent'] as $agent) {
            if ($agent['id'] === $this->agentTerpilih) {
                $detail = $agent;
                break;
            }
        }

        return view('livewire.backend.kantor-agent', [
            'denah' => $denah,
            'jam' => $bingkai['jam'],
            'agent' => $bingkai['agent'],
            'terfiltr' => $terfiltr,
            'detail' => $detail,
            'meja' => $bingkai['meja'],
            'isiMeja' => $isiMeja,
            'ruangan' => $bingkai['ruangan'],
            'peristiwa' => $bingkai['peristiwa'],
            'status' => $bingkai['status'],
            'kpi' => $bingkai['kpi'],
            'meta' => $bingkai['meta'],
        ]);
    }
}
