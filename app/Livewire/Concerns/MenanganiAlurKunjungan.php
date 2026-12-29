<?php

namespace App\Livewire\Concerns;

use App\Exceptions\AlurKunjunganException;
use Closure;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

trait MenanganiAlurKunjungan
{
    /** Isian yang salah bisa berada di luar layar, jadi fokus dipindahkan ke isian pertama yang perlu diperbaiki. */
    public function exception($e, $stopPropagation): void
    {
        if ($e instanceof ValidationException) {
            $this->js("setTimeout(() => { const el = document.querySelector('[data-galat] input, [data-galat] select, [data-galat] textarea'); el?.scrollIntoView({ block: 'center' }); el?.focus({ preventScroll: true }); }, 50)");
        }
    }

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
