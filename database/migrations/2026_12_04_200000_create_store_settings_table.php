<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Identitas toko (nama, alamat, telepon, penutup struk) yang diubah master lewat Pengaturan > Identitas Toko.
// Tabel ini hanya berisi satu baris. Selama belum ada baris, nilai dari config/store.php (.env) yang dipakai.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('address', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('receipt_footer', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
