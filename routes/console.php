<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hitung ulang stok minimum otomatis tiap hari jam 00.30.
// Jalan kalau schedule:work atau cron schedule:run aktif
Schedule::command('stock:reorder-points')->dailyAt('00:30');
