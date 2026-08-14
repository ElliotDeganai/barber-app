<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BookingController extends Controller
{
    public function __construct(
        private AvailabilityService $availability,
        private PricingService $pricing,
    ) {}

    /** Étape 1 — choix de la prestation (avec aperçus photos) */
    public function services()
    {
        return Inertia::render('Booking/Services', [
            'services' => Service::active()->with('photos:id,service_id,path,alt')->get()
                ->map(fn ($service) => [
                    'id'           => $service->id,
                    'name'         => $service->name,
                    'slug'         => $service->slug,
                    'description'  => $service->description,
                    'base_price'   => (float) $service->base_price,
                    'duration_min' => $service->duration_min,
                    'photos'       => $service->photos->map(fn ($photo) => [
                        'id'  => $photo->id,
                        'url' => asset('storage/' . $photo->path),
                        'alt' => $photo->alt,
                    ]),
                ]),
        ]);
    }

    /** Étape 2 — créneaux ouverts pour la prestation choisie */
    public function slots(Request $request, Service $service)
    {
        abort_unless($service->is_active, 404);

        $from = CarbonImmutable::parse($request->input('from', 'today'));
        $days = min(60, max(7, (int) SiteSetting::get('booking_horizon_days', 30)));

        return Inertia::render('Booking/Slots', [
            'service' => $service->only(['id', 'name', 'slug', 'duration_min']),
            'from'    => $from->toDateString(),
            'slots'   => $this->availability->slotsFor($service, $from, $from->addDays($days)),
            'quote'   => $this->pricing->quote($request->user(), $service),
        ]);
    }

    /** Étape 3 — récapitulatif + pop-up conditions */
    public function confirm(Request $request, Service $service)
    {
        $data = $request->validate([
            'starts_at' => ['required', 'date'],
        ]);

        return Inertia::render('Booking/Confirm', [
            'service'   => $service->only(['id', 'name', 'slug', 'duration_min']),
            'startsAt'  => CarbonImmutable::parse($data['starts_at'])->toIso8601String(),
            'quote'     => $this->pricing->quote($request->user(), $service),
            'terms'     => [
                'cancellation_hours' => (int) SiteSetting::get('cancellation_hours', 12),
                'response_hours'     => (int) SiteSetting::get('response_hours', 24),
            ],
        ]);
    }

    /** Envoi de la demande -> statut pending */
    public function store(Request $request, Service $service)
    {
        $data = $request->validate([
            'starts_at'      => ['required', 'date', 'after:now'],
            'comment'        => ['nullable', 'string', 'max:1000'],
            'terms_accepted' => ['accepted'],
        ]);

        $user     = $request->user();
        $startsAt = CarbonImmutable::parse($data['starts_at']);

        // Revérification serveur : le créneau est-il encore ouvert et libre ?
        if (! $this->availability->isBookable($service, $startsAt)) {
            return back()->with('error', "Ce créneau vient d'être pris. Choisissez-en un autre.");
        }

        // Prix recalculé ici, jamais repris du formulaire
        $quote = $this->pricing->quote($user, $service);

        $appointment = DB::transaction(function () use ($user, $service, $startsAt, $data, $quote, $request) {
            return Appointment::create([
                'user_id'           => $user->id,
                'service_id'        => $service->id,
                'starts_at'         => $startsAt,
                'ends_at'           => $startsAt->addMinutes($service->duration_min),
                'duration_min'      => $service->duration_min,
                'status'            => Appointment::PENDING,
                'service_price'     => $quote['service_price'],
                'debt_snapshot'     => $quote['debt'],
                'total_due'         => $quote['total_due'],
                'client_comment'    => $data['comment'] ?? null,
                'terms_accepted_at' => now(),
                'terms_accepted_ip' => $request->ip(),
            ]);
        });

        // TODO notifications §12 : Mail::to($admin)->send(new NewBookingMail($appointment));

        return redirect()
            ->route('account.appointments')
            ->with('success', "Demande envoyée. Réponse sous {$this->responseHours()} h.");
    }

    private function responseHours(): int
    {
        return (int) SiteSetting::get('response_hours', 24);
    }
}
