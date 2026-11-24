<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Semen & Pasir', 'description' => 'Semen, pasir, mortar, dan bahan campuran'],
            ['name' => 'Besi & Baja', 'description' => 'Besi beton, wiremesh, baja ringan'],
            ['name' => 'Kayu & Triplek', 'description' => 'Kayu olahan, triplek, multipleks'],
            ['name' => 'Cat & Pelapis', 'description' => 'Cat tembok, cat kayu, plamir, pelapis anti bocor'],
            ['name' => 'Pipa & Sambungan', 'description' => 'Pipa PVC, knee, tee, sambungan air'],
            ['name' => 'Paku & Baut', 'description' => 'Paku, sekrup, baut, mur, dan ring'],
            ['name' => 'Alat', 'description' => 'Perkakas tukang dan alat bantu'],
            ['name' => 'Listrik', 'description' => 'Kabel, saklar, stop kontak, lampu'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
