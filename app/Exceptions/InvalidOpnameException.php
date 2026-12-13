<?php

namespace App\Exceptions;

use Exception;

// Dilempar OpnameTransaction kalau draft tidak bisa difinalisasi,
// misalnya sudah final atau jumlah fisik belum diisi semua
class InvalidOpnameException extends Exception
{
}
