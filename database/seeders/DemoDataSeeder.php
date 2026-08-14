<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\Service;
use App\Models\User;
use App\Services\LoyaltyService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Jeu de démonstration — environnement LOCAL uniquement.
 * Sert à voir tourner la fidélité, les dettes, le blocage et les statistiques
 * sans attendre des mois de données réelles.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $services = Service::active()->get();
        $products = Product::published()->get();

        if ($services->isEmpty()) {
            $this->command->warn('Aucune prestation : jouez ServiceSeeder d\'abord.');

            return;
        }

        $profiles = [
            ['name' => 'Karim B.',   'visits' => 28, 'debt' => 10,  'blocked' => false],
            ['name' => 'Sofiane M.', 'visits' => 73, 'debt' => 0,   'blocked' => false],
            ['name' => 'Thomas L.',  'visits' => 14, 'debt' => 0,   'blocked' => false],
            ['name' => 'Yanis D.',   'visits' => 4,  'debt' => 25,  'blocked' => false],
            ['name' => 'Marc P.',    'visits' => 2,  'debt' => 0,   'blocked' => true],
        ];

        $loyalty = app(LoyaltyService::class);

        foreach ($profiles as $i => $profile) {
            $user = User::updateOrCreate(
                ['email' => 'client' . ($i + 1) . '@exemple.test'],
                [
                    'name'         => $profile['name'],
                    'password'     => Str::random(40),
                    'role'         => 'client',
                    'is_offline'   => $i >= 3,
                    'debt_amount'  => $profile['debt'],
                    'debt_note'    => $profile['debt'] > 0 ? 'Reliquat non réglé au dernier passage' : null,
                    'is_blocked'   => $profile['blocked'],
                    'block_reason' => $profile['blocked'] ? 'Annulations répétées' : null,
                    'blocked_at'   => $profile['blocked'] ? now()->subWeeks(3) : null,
                ],
            );

            // Historique de RDV réalisés, étalé sur 18 mois pour alimenter le comparatif N vs N-1
            $user->appointments()->delete();

            for ($v = 0; $v < $profile['visits']; $v++) {
                $service = $services->random();
                $date    = CarbonImmutable::now()
                    ->subDays(rand(1, 540))
                    ->setTime(rand(10, 17), [0, 15, 30, 45][rand(0, 3)]);

                // Le tarif fidèle s'applique si le passage précédent est proche
                $price = $v > 0 && rand(0, 100) < 60 ? 25 : 35;

                Appointment::create([
                    'user_id'       => $user->id,
                    'service_id'    => $service->id,
                    'starts_at'     => $date,
                    'ends_at'       => $date->addMinutes($service->duration_min),
                    'duration_min'  => $service->duration_min,
                    'status'        => Appointment::COMPLETED,
                    'service_price' => $price,
                    'debt_snapshot' => 0,
                    'total_due'     => $price,
                    'completed_at'  => $date->addMinutes($service->duration_min),
                    'terms_accepted_at' => $date->subDays(2),
                ]);
            }

            $loyalty->recount($user);
        }

        $this->seedUpcoming($services);
        $this->seedSales($products);

        $this->command->info('Jeu de démonstration créé (5 clients, RDV, ventes).');
    }

    /** Quelques RDV à venir dans chaque statut, pour tester le back office. */
    private function seedUpcoming($services): void
    {
        $clients = User::clients()->where('is_blocked', false)->take(3)->get();
        $statuses = [Appointment::PENDING, Appointment::CONFIRMED, Appointment::COUNTER_PROPOSED];

        foreach ($clients as $i => $client) {
            $service = $services->random();
            $date    = CarbonImmutable::now()->addDays($i + 2)->setTime(10 + $i * 2, 30);

            $appointment = Appointment::create([
                'user_id'       => $client->id,
                'service_id'    => $service->id,
                'starts_at'     => $date,
                'ends_at'       => $date->addMinutes($service->duration_min),
                'duration_min'  => $service->duration_min,
                'status'        => $statuses[$i] ?? Appointment::PENDING,
                'service_price' => 25,
                'debt_snapshot' => (float) $client->debt_amount,
                'total_due'     => 25 + (float) $client->debt_amount,
                'client_comment'=> $i === 0 ? 'Un peu plus court sur les côtés svp' : null,
                'terms_accepted_at' => now(),
                'confirmed_at'  => ($statuses[$i] ?? null) === Appointment::CONFIRMED ? now() : null,
            ]);

            // Contre-proposition : 2 créneaux alternatifs
            if ($appointment->status === Appointment::COUNTER_PROPOSED) {
                foreach ([1, 2] as $offset) {
                    $alt = $date->addDays($offset)->setTime(15, 0);

                    $appointment->proposals()->create([
                        'starts_at' => $alt,
                        'ends_at'   => $alt->addMinutes($service->duration_min),
                    ]);
                }
            }
        }
    }

    private function seedSales($products): void
    {
        if ($products->isEmpty()) {
            return;
        }

        ProductSale::truncate();
        $clients = User::clients()->pluck('id');

        for ($i = 0; $i < 60; $i++) {
            $product  = $products->random();
            $quantity = rand(1, 2);
            $ttc      = (float) $product->price;
            $ht       = round($ttc / (1 + (float) $product->vat_rate / 100), 2);

            ProductSale::create([
                'product_id'     => $product->id,
                'user_id'        => rand(0, 1) ? $clients->random() : null,  // client optionnel
                'quantity'       => $quantity,
                'unit_price_ht'  => $ht,
                'unit_price_ttc' => $ttc,
                'total_ht'       => round($ht * $quantity, 2),
                'total_ttc'      => round($ttc * $quantity, 2),
                'sold_at'        => CarbonImmutable::now()->subDays(rand(1, 540))->toDateString(),
            ]);
        }
    }
}
