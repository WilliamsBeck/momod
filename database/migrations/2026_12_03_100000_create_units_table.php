<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Daftar satuan barang (sak, kg, batang, ...), dikelola master di halaman Kelola Satuan.
// items.unit tetap menyimpan teks nama satuan, jadi tabel ini hanya sumber pilihan dropdown.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
