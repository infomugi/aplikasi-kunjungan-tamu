<?php

namespace App\Livewire\Concerns;

use App\Exceptions\AlurKunjunganException;
use Closure;
use InvalidArgumentException;

trait MenanganiAlurKunjungan
{
    /** Menampilkan pelanggaran alur (409) dan berkas tidak sah sebagai pesan, bukan halaman galat. */
    protected function jalankan(Closure $kerja, ?string $pesan = null): bool
    {
        try {
            $kerja();
        } catch (AlurKunjunganException|InvalidArgumentException $e) {
            session()->now('error', $e->getMessage());

            return false;
        }

        if ($pesan !== null) {
            session()->now('pesan', $pesan);
        }

        return true;
    }
}
