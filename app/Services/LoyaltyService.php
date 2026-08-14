<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;

/**
 * §8 — Paliers de fidélité. Une visite = un RDV completed.
 * Les couleurs alimentent le filet coloré de la carte fidélité côté client.
 */
class LoyaltyService
{
    public const TIERS = [
        ['key' => 'bronze',   'label' => 'Bronze',   'min' => 0,  'max' => 10,   'color' => '#B0703A'],
        ['key' => 'silver',   'label' => 'Argent',   'min' => 11, 'max' => 24,   'color' => '#8E9BA8'],
        ['key' => 'gold',     'label' => 'Or',       'min' => 25, 'max' => 40,   'color' => '#C9A227'],
        ['key' => 'platinum', 'label' => 'Platinum', 'min' => 41, 'max' => 60,   'color' => '#C2CFD6'],
        ['key' => 'diamond',  'label' => 'Diamant',  'min' => 61, 'max' => 100,  'color' => '#4FA3B8'],
    ];

    public function tierFor(int $visits): array
    {
        $tier = collect(self::TIERS)->last(fn ($t) => $visits >= $t['min']) ?? self::TIERS[0];
        $next = collect(self::TIERS)->first(fn ($t) => $t['min'] > $visits);

        return [
            'key'         => $tier['key'],
            'label'       => $tier['label'],
            'color'       => $tier['color'],
            'visits'      => $visits,
            'next_label'  => $next['label'] ?? null,
            'next_at'     => $next['min'] ?? null,
            'remaining'   => $next ? $next['min'] - $visits : null,
            'progress'    => $next ? round(($visits - $tier['min']) / max(1, $next['min'] - $tier['min']) * 100) : 100,
        ];
    }

    /** Recalcule le compteur dénormalisé après passage d'un RDV en completed. */
    public function recount(User $user): void
    {
        $count = Appointment::where('user_id', $user->id)->completed()->count();
        $last  = Appointment::where('user_id', $user->id)->completed()->latest('completed_at')->value('completed_at');

        $user->forceFill([
            'visits_count'      => $count,
            'last_completed_at' => $last,
        ])->save();
    }
}
