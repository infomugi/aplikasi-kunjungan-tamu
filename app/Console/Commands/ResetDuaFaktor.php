<?php

namespace App\Console\Commands;

use App\Models\Core\Pengguna;
use App\Services\Keamanan\DuaFaktorService;
use Illuminate\Console\Command;

class ResetDuaFaktor extends Command
{
    protected $signature = 'pengguna:reset-2fa {email : Email akun yang kehilangan ponselnya}';

    protected $description = 'Hapus 2FA sebuah akun agar pemiliknya dapat memasang ulang';

    public function handle(DuaFaktorService $layanan): int
    {
        $pengguna = Pengguna::where('email', strtolower(trim($this->argument('email'))))->first();

        if ($pengguna === null) {
            $this->error('Akun tidak ditemukan.');

            return self::FAILURE;
        }

        $layanan->reset($pengguna);
        $this->info('2FA dihapus. Pemilik akun akan diminta memasang ulang bila 2FA diwajibkan.');

        return self::SUCCESS;
    }
}
