<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Model;

interface StockTransactionInterface
{
    public function process(): Model;
}
