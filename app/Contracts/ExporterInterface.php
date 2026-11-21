<?php

namespace App\Contracts;

interface ExporterInterface
{
    public function download(string $title, array $headings, array $rows);
}
