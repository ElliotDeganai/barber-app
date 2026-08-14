<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Mot de passe pris dans le .env — ne jamais committer un identifiant en dur.
        // Ajouter dans .env :  ADMIN_EMAIL=...  ADMIN_PASSWORD=...
        $email    = env('ADMIN_EMAIL', 'barbier@exemple.test');
        $password = env('ADMIN_PASSWORD');

        if (! $password) {
            $this->command->warn('ADMIN_PASSWORD absent du .env — compte admin non créé.');

            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name'              => env('ADMIN_NAME', 'Le barbier'),
                'password'          => Hash::make($password),
                'role'              => 'admin',
                'email_verified_at' => now(),
            ],
        );

        $this->command->info("Compte admin prêt : {$email}");
    }
}
