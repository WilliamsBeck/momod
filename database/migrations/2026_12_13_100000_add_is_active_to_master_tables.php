<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Data master bisa dinonaktifkan sebagai pengganti hapus kalau sudah dipakai transaksi.
// Data nonaktif tidak muncul di pilihan form transaksi, tapi tetap tampil di laporan dan riwayat.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'suppliers', 'items', 'units'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('name');
            });
        }
    }

    public function down(): void
    {
        foreach (['categories', 'suppliers', 'items', 'units'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
