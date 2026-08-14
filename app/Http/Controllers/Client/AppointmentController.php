<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentProposal;
use App\Services\BlockingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Client/Appointments', [
            'appointments' => Appointment::with(['service:id,name', 'proposals'])
                ->where('user_id', $request->user()->id)
                ->orderByDesc('starts_at')
                ->paginate(15)
                ->through(fn ($a) => [
                    'id'            => $a->id,
                    'service'       => $a->service->name,
                    'starts_at'     => $a->starts_at->toIso8601String(),
                    'duration_min'  => $a->duration_min,
                    'status'        => $a->status,
                    'total_due'     => (float) $a->total_due,
                    'is_cancellable'=> $a->isCancellable(),
                    'proposals'     => $a->proposals->map(fn ($p) => [
                        'id'        => $p->id,
                        'starts_at' => $p->starts_at->toIso8601String(),
                    ]),
                ]),
        ]);
    }

    public function cancel(Request $request, Appointment $appointment, BlockingService $blocking)
    {
        abort_unless($appointment->user_id === $request->user()->id, 403);

        if (! $appointment->isCancellable()) {
            return back()->with('error', "Le délai d'annulation est dépassé. Contactez le salon.");
        }

        $appointment->update([
            'status'       => Appointment::CANCELLED,
            'cancelled_at' => now(),
            'cancelled_by' => 'client',
        ]);

        // §9 — blocage automatique si le seuil d'annulations est atteint
        if ($blocking->shouldAutoBlock($request->user())) {
            $blocking->block($request->user(), 'Seuil d\'annulations atteint');
        }

        return back()->with('success', 'Rendez-vous annulé.');
    }

    /** §5 — le client accepte l'un des créneaux alternatifs proposés */
    public function acceptProposal(Request $request, AppointmentProposal $proposal)
    {
        $appointment = $proposal->appointment;
        abort_unless($appointment->user_id === $request->user()->id, 403);
        abort_unless($appointment->status === Appointment::COUNTER_PROPOSED, 409);

        $proposal->update(['is_accepted' => true]);

        $appointment->update([
            'starts_at'    => $proposal->starts_at,
            'ends_at'      => $proposal->ends_at,
            'status'       => Appointment::COUNTER_ACCEPTED,
            'confirmed_at' => now(),
        ]);

        return back()->with('success', 'Nouveau créneau confirmé.');
    }

    public function refuseProposal(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->user_id === $request->user()->id, 403);

        $appointment->update(['status' => Appointment::COUNTER_REFUSED]);

        return back()->with('success', 'Proposition refusée.');
    }
}
