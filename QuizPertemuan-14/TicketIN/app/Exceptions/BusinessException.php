<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan bisnis; pesannya aman ditampilkan ke pengguna.
 */
class BusinessException extends RuntimeException
{
}
