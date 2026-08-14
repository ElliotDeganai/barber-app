<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/** §10 — vitrine seule, mention "disponible uniquement au salon". */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['name' => 'Huile à barbe',      'slug' => 'huile-a-barbe',      'price' => 18, 'description' => 'Nourrit la barbe et assouplit le poil. Flacon 50 ml.',      'position' => 1],
            ['name' => 'Cire coiffante',     'slug' => 'cire-coiffante',     'price' => 14, 'description' => 'Tenue forte, fini mat. Pot 100 ml.',                        'position' => 2],
            ['name' => 'Baume après-rasage', 'slug' => 'baume-apres-rasage', 'price' => 16, 'description' => 'Apaise la peau après le rasage au coupe-chou.',             'position' => 3],
            ['name' => 'Shampoing barbe',    'slug' => 'shampoing-barbe',    'price' => 12, 'description' => 'Nettoie sans dessécher. Flacon 200 ml.',                     'position' => 4],
            ['name' => 'Peigne bois',        'slug' => 'peigne-bois',        'price' => 9,  'description' => 'Peigne en bois de poirier, denture large.',                  'position' => 5],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['slug' => $product['slug']],
                $product + ['vat_rate' => 20, 'is_published' => true],
            );
        }
    }
}
