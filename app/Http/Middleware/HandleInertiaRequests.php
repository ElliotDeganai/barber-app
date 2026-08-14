<?php

namespace App\Http\Middleware;

use App\Models\Availability;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Reprise du pattern FreshFeed : auth + permissions + réglages du site
 * partagés à toutes les pages via $page.props.
 */
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** Horaires hebdomadaires mis en forme, du lundi au dimanche. */
    private function openingHours(): array
    {
        $labels = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 0 => 'Dimanche'];
        $slots  = Availability::where('is_open', true)->get()->groupBy('weekday');

        $out = [];

        foreach ([1, 2, 3, 4, 5, 6, 0] as $weekday) {
            $day = $slots->get($weekday);

            $out[] = [
                'label' => $labels[$weekday],
                'range' => $day
                    ? $day->map(fn ($s) => substr($s->start_time, 0, 5) . '–' . substr($s->end_time, 0, 5))->implode(', ')
                    : null,
            ];
        }

        return $out;
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user ? [
                    'id'          => $user->id,
                    'name'        => $user->name,
                    'email'       => $user->email,
                    'is_admin'    => $user->is_admin,
                    'is_blocked'  => $user->is_blocked,
                    'debt_amount' => (float) $user->debt_amount,
                    'tier'        => $user->tier,
                ] : null,
                'permissions' => [
                    'manage_content'      => (bool) $user?->is_admin,
                    'manage_availability' => (bool) $user?->is_admin,
                    'manage_clients'      => (bool) $user?->is_admin,
                    'view_stats'          => (bool) $user?->is_admin,
                    'book'                => $user && ! $user->is_admin && ! $user->is_blocked,
                ],
            ],

            // Contenu éditable global (nom du salon, adresse, réseaux, textes légaux courts)
            'settings' => fn () => SiteSetting::all_cached(),

            // Horaires d'ouverture : affichés dans le pied de page de chaque page
            'openingHours' => fn () => $this->openingHours(),

            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
            ],
        ]);
    }
}
