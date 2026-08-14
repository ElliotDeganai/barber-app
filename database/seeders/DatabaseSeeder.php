<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Orchestrateur. `php artisan db:seed` joue tout dans l'ordre des dépendances.
 * Chaque seeder est idempotent (updateOrCreate / firstOrCreate) : on peut le
 * relancer sans dupliquer les données.
 *
 * Pour n'en rejouer qu'un :
 *   php artisan db:seed --class=ContentSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,      // sections, contenu, réglages, libellés et aides
            AdminUserSeeder::class,     // compte barbier
            ServiceSeeder::class,       // prestations + durées
            AvailabilitySeeder::class,  // horaires, pauses, exceptions
            ProductSeeder::class,       // vitrine produits
            TestimonialSeeder::class,  // avis affichés sur l'accueil
            LegalPageSeeder::class,     // mentions légales, RGPD, cookies, annulation
        ]);

        // Jeu de démonstration : à ne PAS jouer en production.
        if (app()->environment('local')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
