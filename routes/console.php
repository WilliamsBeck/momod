<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Stok minimum otomatis dihitung ulang setiap hari pukul 00.30.
// Jadwal ini berjalan kalau php artisan schedule:work (atau cron schedule:run) sedang aktif.
Schedule::command('stock:reorder-points')->dailyAt('00:30');
