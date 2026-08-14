<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\ScheduleOverviewService;
use App\Services\LoyaltyService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AppointmentController extends Controller
{
    public function index(Request $request, ScheduleOverviewService $schedule)
    {
        $month = $this->resolveMonth($request);
        $date  = $request->filled('date') ? CarbonImmutable::parse($request->input('date')) : null;

        return Inertia::render('Admin/Appointments', [
            'filters' => [
                'status' => $request->input('status'),
                'month'  => $month->format('Y-m'),
                'date'   => $date?->toDateString(),
            ],

            'calendar' => $schedule->month($month),

            'appointments' => Appointment::with(['user:id,name,email,debt_amount', 'service:id,name', 'proposals'])
                ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
                // Un jour sélectionné dans le calendrier restreint la liste à ce jour.
                // Sinon on affiche le mois affiché, pour que liste et calendrier concordent.
                ->when($date, fn ($q) => $q->whereBetween('starts_at', [$date->startOfDay(), $date->endOfDay()]))
                ->when(! $date, fn ($q) => $q->whereBetween('starts_at', [$month->startOfMonth(), $month->endOfMonth()]))
                ->orderBy('starts_at')
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    private function resolveMonth(Request $request): CarbonImmutable
    {
        // Une date sélectionnée impose son mois ; sinon le paramètre month ; sinon le mois courant
        $source = $request->input('date') ?: $request->input('month') ?: 'now';

        try {
            return CarbonImmutable::parse($source)->startOfMonth();
        } catch (\Throwable) {
            return CarbonImmutable::now()->startOfMonth();
        }
    }

    public function confirm(Appointment $appointment)
    {
        $appointment->update([
            'status'       => Appointment::CONFIRMED,
            'confirmed_at' => now(),
        ]);

        return back()->with('success', 'Rendez-vous confirmé.');
    }

    public function refuse(Request $request, Appointment $appointment)
    {
        $appointment->update([
            'status'     => Appointment::REFUSED,
            'admin_note' => $request->input('note'),
        ]);

        return back()->with('success', 'Rendez-vous refusé.');
    }

    /** §5 — 1 à 3 créneaux alternatifs */
    public function counterPropose(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'slots'   => ['required', 'array', 'min:1', 'max:3'],
            'slots.*' => ['required', 'date', 'after:now'],
            'note'    => ['nullable', 'string', 'max:500'],
        ]);

        $appointment->proposals()->delete();

        foreach ($data['slots'] as $slot) {
            $start = CarbonImmutable::parse($slot);

            $appointment->proposals()->create([
                'starts_at' => $start,
                'ends_at'   => $start->addMinutes($appointment->duration_min),
            ]);
        }

        $appointment->update([
            'status'     => Appointment::COUNTER_PROPOSED,
            'admin_note' => $data['note'] ?? null,
        ]);

        return back()->with('success', 'Contre-proposition envoyée.');
    }

    /** Passage en completed : c'est ce qui alimente le CA et la fidélité */
    public function complete(Appointment $appointment, LoyaltyService $loyalty)
    {
        $appointment->update([
            'status'       => Appointment::COMPLETED,
            'completed_at' => now(),
        ]);

        $loyalty->recount($appointment->user);

        return back()->with('success', 'Rendez-vous marqué comme réalisé.');
    }
}
