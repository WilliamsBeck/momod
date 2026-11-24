<?php

namespace App\Support;

use App\Models\Item;

class CodeGenerator
{
    // next('PB', Purchase::class) menghasilkan PB-20261125-001
    public static function next(string $prefix, string $modelClass): string
    {
        return ''; // TODO: diisi besok sesuai docs/oop.md bagian 4.3
    }

    // itemCode() menghasilkan BRG-0001
    public static function itemCode(): string
    {
        $urutan = (Item::max('id') ?? 0) + 1;
        return sprintf('BRG-%04d', $urutan);
    }
}
