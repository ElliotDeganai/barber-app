<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/** §2 — chaque prestation porte une durée obligatoire, qui pilote le calcul des créneaux. */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'name'         => 'Coupe classique',
                'slug'         => 'coupe-classique',
                'description'  => 'Coupe aux ciseaux ou à la tondeuse, shampoing et finition incluse.',
                'base_price'   => 35,
                'duration_min' => 30,
                'position'     => 1,
            ],
            [
                'name'         => 'Coupe + barbe',
                'slug'         => 'coupe-barbe',
                'description'  => 'La coupe complète avec taille de barbe, serviette chaude et soin.',
                'base_price'   => 35,
                'duration_min' => 45,
                'position'     => 2,
            ],
            [
                'name'         => 'Taille de barbe',
                'slug'         => 'taille-barbe',
                'description'  => 'Mise en forme, contours au rasoir et huile de finition.',
                'base_price'   => 20,
                'duration_min' => 20,
                'position'     => 3,
            ],
            [
                'name'         => 'Rasage traditionnel',
                'slug'         => 'rasage-traditionnel',
                'description'  => 'Rasage au coupe-chou, serviette chaude et baume apaisant.',
                'base_price'   => 30,
                'duration_min' => 40,
                'position'     => 4,
            ],
            [
                'name'         => 'Coupe enfant',
                'slug'         => 'coupe-enfant',
                'description'  => 'Jusqu\'à 12 ans.',
                'base_price'   => 20,
                'duration_min' => 25,
                'position'     => 5,
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(['slug' => $service['slug']], $service + ['is_active' => true]);
        }
    }
}
