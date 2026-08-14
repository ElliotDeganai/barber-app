<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\GalleryItem;
use App\Models\Product;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Services\AvailabilityService;
use App\Services\LoyaltyService;
use Carbon\CarbonImmutable;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function __invoke(AvailabilityService $availability, LoyaltyService $loyalty)
    {
        $user = auth()->user();

        return Inertia::render('Client/Home', [
            // Tous les textes de la page, éditables depuis /admin/contenu
            'content' => SiteSetting::tree('home'),

            'services' => Service::active()
                ->with('photos:id,service_id,path,alt')
                ->get(['id', 'name', 'slug', 'description', 'base_price', 'duration_min'])
                ->map(fn ($service) => [
                    'id'           => $service->id,
                    'name'         => $service->name,
                    'slug'         => $service->slug,
                    'description'  => $service->description,
                    'base_price'   => (float) $service->base_price,
                    'duration_min' => $service->duration_min,
                    // Une seule photo sur l'accueil : la première. L'aperçu
                    // complet reste dans le tunnel de réservation.
                    'photo'        => $service->photos->first()
                        ? [
                            'url' => asset('storage/' . $service->photos->first()->path),
                            'alt' => $service->photos->first()->alt,
                        ]
                        : null,
                ]),

            'gallery' => GalleryItem::published()->take(6)->get(['id', 'path', 'alt'])
                ->map(fn ($g) => ['id' => $g->id, 'url' => asset('storage/' . $g->path), 'alt' => $g->alt]),

            // §10 — vitrine seule : aucune vente en ligne, mention explicite dans la section
            'products' => Product::published()->take(4)
                ->get(['id', 'name', 'description', 'photo_path', 'price'])
                ->map(fn ($product) => [
                    'id'          => $product->id,
                    'name'        => $product->name,
                    'description' => $product->description,
                    'price'       => (float) $product->price,
                    'photo'       => $product->photo_path ? asset('storage/' . $product->photo_path) : null,
                ]),

            'testimonials' => Testimonial::published()->get(['id', 'author', 'role', 'quote', 'rating', 'avatar_seed']),

            // Échelle des paliers, affichée dans la section fidélité
            'tiers' => collect(LoyaltyService::TIERS)->map(fn ($t) => [
                'key'   => $t['key'],
                'label' => $t['label'],
                'min'   => $t['min'],
                'max'   => $t['max'],
                'color' => $t['color'],
            ]),

            'loyalty' => $user && ! $user->is_admin ? $user->tier : null,

            'nextAppointment' => $user
                ? Appointment::with('service:id,name')
                    ->where('user_id', $user->id)
                    ->whereIn('status', [Appointment::CONFIRMED, Appointment::PENDING, Appointment::COUNTER_ACCEPTED])
                    ->where('starts_at', '>=', now())
                    ->orderBy('starts_at')
                    ->first()
                : null,

            'debt' => $user ? ['amount' => (float) $user->debt_amount, 'note' => $user->debt_note] : null,

            'nextSlot' => $this->nextOpenSlot($availability),
        ]);
    }

    /** Premier créneau réellement réservable, tous services confondus. */
    private function nextOpenSlot(AvailabilityService $availability): ?array
    {
        $service = Service::active()->orderBy('duration_min')->first();

        if (! $service) {
            return null;
        }

        $from  = CarbonImmutable::today();
        $slots = $availability->slotsFor($service, $from, $from->addDays(14));

        foreach ($slots as $day => $times) {
            if ($times) {
                return [
                    'starts_at'    => CarbonImmutable::parse($day . ' ' . $times[0])->toIso8601String(),
                    'service_name' => $service->name,
                    'duration_min' => $service->duration_min,
                    'price'        => (float) $service->base_price,
                ];
            }
        }

        return null;
    }
}
