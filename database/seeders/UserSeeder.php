<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    // Akun untuk login saat pengembangan. Password otomatis di-hash oleh cast 'hashed' di model User.
    public function run(): void
    {
        User::create([
            'name' => 'Admin Toko',
            'email' => 'admin@xyz.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Staff Toko',
            'email' => 'staff@xyz.test',
            'password' => 'password',
            'role' => 'staff',
        ]);
    }
}
