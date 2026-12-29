<?php

namespace Tests\Feature\Kunjungan;

use App\Livewire\Backend\Dashboard;
use App\Models\Kunjungan\Penugasan;
use Livewire\Livewire;

class DashboardTest extends KunjunganTestCase
{
    public function test_isi_dashboard_mengikuti_hak_akses(): void
    {
        [$a, $b] = [$this->unit('Dinas A'), $this->unit('Dinas B')];
        $this->disposisikan($this->kunjungan(['topik' => 'Topik milik A']), $a);
        $this->disposisikan($this->kunjungan(['topik' => 'Topik milik B']), $b);
        $admin = $this->pengguna();
        $this->tugaskan($admin, $a, Penugasan::ADMIN_OPD);

        Livewire::actingAs($admin)->test(Dashboard::class)
            ->assertViewHas('menunggu', 1)->assertViewHas('berjalan', 1)
            ->assertSee('Topik milik A')->assertDontSee('Topik milik B');

        Livewire::actingAs($this->pengguna('super-admin'))->test(Dashboard::class)
            ->assertViewHas('mode', 'sistem')->assertSee('Dinas B')
            ->assertDontSee('Topik milik A');

        Livewire::actingAs($this->pengguna())->test(Dashboard::class)
            ->assertSee('Anda belum memiliki penugasan');
    }

    public function test_impersonasi_tidak_menampilkan_data_kunjungan(): void
    {
        $pimpinan = $this->pengguna();
        $this->tugaskan($pimpinan, $this->setda(), Penugasan::PIMPINAN);
        $this->kunjungan(['topik' => 'Topik rahasia']);

        session()->put('impersonator_id', $this->pengguna('super-admin')->id);
        Livewire::actingAs($pimpinan)->test(Dashboard::class)
            ->assertViewHas('mode', 'kosong')->assertDontSee('Topik rahasia');
    }
}
