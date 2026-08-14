<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * §6 — Tarification.
 *   Nouveau client                                     -> prix plein  (35 €)
 *   Client dont le dernier RDV completed <= 30 jours   -> prix fidèle (25 €)
 *   Au-delà de 30 jours                                -> prix plein
 *
 * Recalculé À L'AFFICHAGE et À LA VALIDATION FINALE : ne jamais faire confiance
 * au prix envoyé par le client.
 */
class PricingService
{
    public function quote(User $user, Service $service): array
    {
        $loyalHours = (int) SiteSetting::get('loyalty_window_days', 30);
        $fullPrice  = (float) SiteSetting::get('price_full', $service->base_price);
        $loyalPrice = (float) SiteSetting::get('price_loyal', 25);

        $last = Appointment::where('user_id', $user->id)
            ->completed()
            ->latest('completed_at')
            ->first();

        $isLoyal = $last
            && $last->completed_at
            && $last->completed_at->greaterThanOrEqualTo(CarbonImmutable::now()->subDays($loyalHours));

        $servicePrice = $isLoyal ? $loyalPrice : $fullPrice;
        $debt         = (float) $user->debt_amount;

        return [
            'service_price' => round($servicePrice, 2),
            'debt'          => round($debt, 2),
            'total_due'     => round($servicePrice + $debt, 2),
            'is_loyal'      => (bool) $isLoyal,
            'last_visit_at' => $last?->completed_at?->toDateString(),
        ];
    }
}
