<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    // Akun untuk login saat pengembangan. Password otomatis di-hash oleh cast 'hashed' di model User.
    // master = pemilik toko (akses penuh), admin = karyawan.
    public function run(): void
    {
        User::create([
            'name' => 'Master Toko',
            'email' => 'master@momod.test',
            'password' => 'password',
            'role' => 'master',
        ]);

        User::create([
            'name' => 'Admin Toko',
            'email' => 'admin@momod.test',
            'password' => 'password',
            'role' => 'admin',
        ]);
    }
}
