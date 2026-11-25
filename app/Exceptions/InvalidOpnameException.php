<?php

namespace App\Exceptions;

use Exception;

// Dilempar OpnameTransaction kalau draft opname tidak bisa difinalisasi
// (misalnya sudah final atau jumlah fisik belum diisi). Pesannya ditulis saat melempar.
class InvalidOpnameException extends Exception
{
}
