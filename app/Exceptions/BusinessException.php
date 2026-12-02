<?php

namespace App\Exceptions;

use RuntimeException;

/** Kesalahan aturan bisnis (mis. stok tidak cukup). Pesannya aman ditampilkan ke pengguna. */
class BusinessException extends RuntimeException {}
