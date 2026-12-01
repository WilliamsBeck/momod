<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Nama peran diganti:
//   admin lama (pemilik toko, akses penuh) -> master
//   staff lama (karyawan)                   -> admin
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('admin')->change();
        });

        // Urutan penting: 'admin' diganti 'master' DULU.
        // Kalau 'staff' diganti 'admin' lebih dulu, karyawan ikut berubah jadi master di langkah berikutnya.
        DB::table('users')->where('role', 'admin')->update(['role' => 'master']);
        DB::table('users')->where('role', 'staff')->update(['role' => 'admin']);
    }

    public function down(): void
    {
        // Kebalikannya, juga dengan urutan terbalik: 'admin' -> 'staff' dulu, baru 'master' -> 'admin'
        DB::table('users')->where('role', 'admin')->update(['role' => 'staff']);
        DB::table('users')->where('role', 'master')->update(['role' => 'admin']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('staff')->change();
        });
    }
};
