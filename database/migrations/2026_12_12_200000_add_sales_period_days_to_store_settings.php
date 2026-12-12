<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Stok minimum otomatis: rata-rata penjualan diambil dari 7, 15, atau 30 hari terakhir (dipilih master).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('sales_period_days')->default(30)->after('safety_days');
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn('sales_period_days');
        });
    }
};
