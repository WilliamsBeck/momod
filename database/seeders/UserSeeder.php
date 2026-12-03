<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    // Akun untuk login saat pengembangan: username master / admin, password "password".
    // Password otomatis di-hash oleh cast 'hashed' di model User. Email opsional.
    // master = pemilik toko (akses penuh), admin = karyawan.
    public function run(): void
    {
        User::create([
            'name' => 'Master',
            'username' => 'master',
            'email' => 'master@momod.test',
            'password' => 'password',
            'role' => 'master',
        ]);

        User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@momod.test',
            'password' => 'password',
            'role' => 'admin',
        ]);
    }
}
