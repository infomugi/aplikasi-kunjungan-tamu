<?php

namespace Tests\Feature\Kunjungan;

use App\Livewire\Backend\Auth\LupaPassword;
use App\Livewire\Backend\Auth\Masuk;
use App\Livewire\Backend\Auth\VerifikasiDuaFaktor;
use App\Services\Keamanan\DuaFaktorService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

class KeamananLoginTest extends KunjunganTestCase
{
    public function test_bypass_login_sudah_tidak_ada(): void
    {
        $this->assertFalse(method_exists(Masuk::class, 'directBypassLogin'));
    }

    public function test_reset_sandi_wajib_token_yang_sah(): void
    {
        Notification::fake();
        $pengguna = $this->pengguna();

        Livewire::test(LupaPassword::class)->set('email', $pengguna->email)->call('kirimTautan')->assertHasNoErrors();
        Notification::assertSentTo($pengguna, ResetPassword::class);
        Livewire::test(LupaPassword::class)->set('email', 'tidak-ada@uji.test')->call('kirimTautan')->assertHasNoErrors();

        Livewire::test(LupaPassword::class)->set('email', $pengguna->email)
            ->set('kata_sandi_baru', 'sandi-baru-9')->set('konfirmasi_kata_sandi', 'sandi-baru-9')
            ->call('resetPassword')->assertHasErrors('email');
        $this->assertTrue(Hash::check('rahasia-uji-1', $pengguna->refresh()->kata_sandi));

        $this->get(route('admin.reset-password', ['token' => Password::createToken($pengguna), 'email' => $pengguna->email]))
            ->assertOk()->assertSee('Konfirmasi');
    }

    public function test_akun_ber_2fa_diminta_kode_dan_kode_hanya_sekali_pakai(): void
    {
        $totp = app(Google2FA::class);
        $layanan = app(DuaFaktorService::class);
        $pengguna = $this->pengguna('super-admin');
        $rahasia = $layanan->buatRahasia();
        $this->assertTrue($layanan->aktifkan($pengguna, $rahasia, $totp->getCurrentOtp($rahasia)));

        $this->actingAs($pengguna->refresh())->get('/admin')->assertRedirect(route('admin.2fa.verifikasi'));
        Livewire::test(VerifikasiDuaFaktor::class)->set('kode', $totp->getCurrentOtp($rahasia))->call('periksa')->assertHasErrors('kode');

        $berikut = $totp->oathTotp($rahasia, $totp->getTimestamp() + 1);
        Livewire::test(VerifikasiDuaFaktor::class)->set('kode', $berikut)->call('periksa')->assertHasNoErrors();
        $this->get('/admin')->assertOk();
    }

    public function test_2fa_dapat_diwajibkan(): void
    {
        config(['kunjungan.wajib_2fa' => true]);
        $this->actingAs($this->pengguna())->get('/admin')->assertRedirect(route('admin.2fa.atur'));
        $this->get(route('admin.2fa.atur'))->assertOk()->assertSee('<svg', false);
    }
}
