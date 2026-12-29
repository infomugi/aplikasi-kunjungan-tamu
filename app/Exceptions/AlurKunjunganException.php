<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Aturan alur dilanggar atau data sudah diubah orang lain (409). Pesannya aman ditampilkan. */
class AlurKunjunganException extends ConflictHttpException {}
