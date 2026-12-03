<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// Login diganti dari email ke username. Email tetap ada tapi boleh kosong.
return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom username, sementara boleh kosong supaya data lama bisa diisi dulu
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->after('name');
        });

        // 2. Data lama: username diambil dari bagian email sebelum @ (master@momod.test -> master).
        //    Kalau sudah dipakai user lain, ditambah id supaya tetap unik.
        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            $username = Str::limit(Str::lower(Str::before($user->email, '@')), 25, '');

            if (DB::table('users')->where('username', $username)->exists()) {
                $username .= $user->id;
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        }

        // 3. Setelah semua terisi: username wajib dan unik, email boleh kosong
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable(false)->change();
            $table->unique('username');
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
            $table->string('email')->nullable(false)->change();
        });
    }
};
