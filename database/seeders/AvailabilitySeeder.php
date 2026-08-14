<?php

namespace Database\Seeders;

use App\Models\Availability;
use App\Models\AvailabilityBreak;
use App\Models\AvailabilityException;
use Illuminate\Database\Seeder;

/**
 * §3 — semaine type du barbier.
 * Convention Carbon : 0 = dimanche, 1 = lundi ... 6 = samedi.
 * Fermé dimanche et lundi, journée courte le samedi.
 */
class AvailabilitySeeder extends Seeder
{
    public function run(): void
    {
        $week = [
            2 => ['10:00', '19:00'],  // mardi
            3 => ['10:00', '19:00'],  // mercredi
            4 => ['10:00', '19:00'],  // jeudi
            5 => ['10:00', '20:00'],  // vendredi
            6 => ['09:00', '17:00'],  // samedi
        ];

        foreach ($week as $weekday => [$start, $end]) {
            Availability::updateOrCreate(
                ['weekday' => $weekday, 'start_time' => $start],
                ['end_time' => $end, 'is_open' => true],
            );
        }

        // Pause déjeuner du mardi au vendredi (pas le samedi : journée continue)
        foreach ([2, 3, 4, 5] as $weekday) {
            AvailabilityBreak::updateOrCreate(
                ['weekday' => $weekday, 'start_time' => '13:00'],
                ['end_time' => '14:00', 'label' => 'Pause déjeuner'],
            );
        }

        // Exemples d'exceptions — à supprimer depuis le back office une fois passées
        AvailabilityException::updateOrCreate(
            ['type' => 'closed', 'start_date' => now()->addMonths(2)->startOfMonth()->toDateString()],
            [
                'end_date' => now()->addMonths(2)->startOfMonth()->addDays(13)->toDateString(),
                'label'    => 'Congés',
            ],
        );

        AvailabilityException::updateOrCreate(
            ['type' => 'open', 'start_date' => now()->next('sunday')->toDateString()],
            [
                'end_date'   => now()->next('sunday')->toDateString(),
                'start_time' => '10:00',
                'end_time'   => '15:00',
                'label'      => 'Ouverture exceptionnelle',
            ],
        );
    }
}
