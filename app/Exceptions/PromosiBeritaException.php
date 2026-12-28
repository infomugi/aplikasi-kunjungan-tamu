<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Kegagalan promosi item penampungan ke Berita yang pesannya aman
 * ditampilkan ke editor (mis. kategori belum dipilih).
 */
class PromosiBeritaException extends RuntimeException
{
}