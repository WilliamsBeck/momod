<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Stok minimum otomatis.
// items.min_stock_mode: 'manual' (angka diisi master) atau 'auto' (dihitung dari riwayat penjualan).
// store_settings: lama tunggu barang dari supplier dan stok pengaman, keduanya dalam hari.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('min_stock_mode', 10)->default('manual')->after('min_stock');
        });

        Schema::table('store_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('lead_time_days')->default(3)->after('receipt_footer');
            $table->unsignedSmallInteger('safety_days')->default(2)->after('lead_time_days');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('min_stock_mode');
        });

        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn(['lead_time_days', 'safety_days']);
        });
    }
};
