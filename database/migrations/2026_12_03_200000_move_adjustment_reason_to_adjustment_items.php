<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Alasan penyesuaian pindah dari dokumen (stock_adjustments) ke setiap baris (stock_adjustment_items),
// supaya satu dokumen bisa berisi beberapa alasan, misalnya Rusak untuk barang A dan Hilang untuk barang B.
return new class extends Migration
{
    public function up(): void
    {
        // 1. Kolom baru di baris. Sementara boleh kosong, karena data lama belum terisi.
        Schema::table('stock_adjustment_items', function (Blueprint $table) {
            $table->foreignId('adjustment_reason_id')->nullable()->after('item_id')->constrained();
        });

        // 2. Data lama: setiap baris memakai alasan dokumennya.
        //    Subquery dipakai supaya jalan di MySQL dan SQLite (tes).
        DB::table('stock_adjustment_items')->update([
            'adjustment_reason_id' => DB::raw('(select stock_adjustments.adjustment_reason_id from stock_adjustments'
                . ' where stock_adjustments.id = stock_adjustment_items.stock_adjustment_id)'),
        ]);

        // 3. Semua baris sudah punya alasan, jadi kolomnya dijadikan wajib
        Schema::table('stock_adjustment_items', function (Blueprint $table) {
            $table->foreignId('adjustment_reason_id')->nullable(false)->change();
        });

        // 4. Alasan di dokumen tidak dipakai lagi
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('adjustment_reason_id');
        });
    }

    public function down(): void
    {
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->foreignId('adjustment_reason_id')->nullable()->after('code')->constrained();
        });

        // Dokumen mendapat alasan dari baris pertamanya
        DB::table('stock_adjustments')->update([
            'adjustment_reason_id' => DB::raw('(select stock_adjustment_items.adjustment_reason_id from stock_adjustment_items'
                . ' where stock_adjustment_items.stock_adjustment_id = stock_adjustments.id'
                . ' order by stock_adjustment_items.id limit 1)'),
        ]);

        Schema::table('stock_adjustment_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('adjustment_reason_id');
        });
    }
};
