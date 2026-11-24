<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    // Data fiktif untuk studi kasus Toko Bangunan XYZ
    public function run(): void
    {
        $suppliers = [
            [
                'name' => 'CV Sumber Bangunan Jaya',
                'phone' => '081234500101',
                'email' => 'order@sumberbangunan.test',
                'address' => 'Jl. Raya Industri No. 12, Kawasan Pergudangan Blok A',
            ],
            [
                'name' => 'PT Baja Kokoh Sentosa',
                'phone' => '081234500202',
                'email' => 'sales@bajakokoh.test',
                'address' => 'Jl. Pelabuhan Lama No. 45',
            ],
            [
                'name' => 'UD Kayu Makmur',
                'phone' => '081234500303',
                'email' => null,
                'address' => 'Jl. Hutan Jati No. 8',
            ],
            [
                'name' => 'Toko Warna Cemerlang',
                'phone' => '081234500404',
                'email' => 'warnacemerlang@mail.test',
                'address' => 'Ruko Pasar Baru Blok C No. 3',
            ],
            [
                'name' => 'CV Terang Listrik Abadi',
                'phone' => '081234500505',
                'email' => 'cs@teranglistrik.test',
                'address' => 'Jl. Gatot Subroto No. 210',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }
}
