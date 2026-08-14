<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Availability;
use App\Models\AvailabilityBreak;
use App\Models\AvailabilityException;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AvailabilityController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Availability', [
            'weekly'     => Availability::orderBy('weekday')->orderBy('start_time')->get(),
            'breaks'     => AvailabilityBreak::orderBy('weekday')->orderBy('start_time')->get(),
            'exceptions' => AvailabilityException::orderBy('start_date')->get()
                ->map(fn ($e) => [
                    'id'         => $e->id,
                    'type'       => $e->type,
                    // Dates envoyées en « Y-m-d » brut : ce sont des jours, pas des instants.
                    // Les sérialiser en ISO UTC décalait l'affichage d'un jour selon l'heure.
                    'start_date' => $e->start_date->toDateString(),
                    'end_date'   => $e->end_date->toDateString(),
                    'start_time' => $e->start_time,
                    'end_time'   => $e->end_time,
                    'label'      => $e->label,
                ]),
        ]);
    }

    /** Enregistre l'horaire hebdomadaire complet en une fois */
    public function saveWeekly(Request $request)
    {
        $data = $request->validate([
            'weekly'               => ['required', 'array'],
            'weekly.*.weekday'     => ['required', 'integer', 'between:0,6'],
            'weekly.*.start_time'  => ['required', 'date_format:H:i'],
            'weekly.*.end_time'    => ['required', 'date_format:H:i', 'after:weekly.*.start_time'],
            'weekly.*.is_open'     => ['boolean'],
        ]);

        Availability::query()->delete();
        Availability::insert(array_map(fn ($row) => $row + ['created_at' => now(), 'updated_at' => now()], $data['weekly']));

        return back()->with('success', 'Horaires enregistrés.');
    }

    public function saveBreaks(Request $request)
    {
        $data = $request->validate([
            'breaks'              => ['present', 'array'],
            'breaks.*.weekday'    => ['required', 'integer', 'between:0,6'],
            'breaks.*.start_time' => ['required', 'date_format:H:i'],
            'breaks.*.end_time'   => ['required', 'date_format:H:i', 'after:breaks.*.start_time'],
            'breaks.*.label'      => ['nullable', 'string', 'max:60'],
        ]);

        AvailabilityBreak::query()->delete();

        if ($data['breaks']) {
            AvailabilityBreak::insert(array_map(fn ($r) => $r + ['created_at' => now(), 'updated_at' => now()], $data['breaks']));
        }

        return back()->with('success', 'Pauses enregistrées.');
    }

    /** Congés (closed) ou ouverture spéciale (open) */
    public function storeException(Request $request)
    {
        $data = $request->validate([
            'type'       => ['required', 'in:closed,open'],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'required_if:type,open', 'date_format:H:i'],
            'end_time'   => ['nullable', 'required_if:type,open', 'date_format:H:i', 'after:start_time'],
            'label'      => ['nullable', 'string', 'max:60'],
        ]);

        AvailabilityException::create($data);

        return back()->with('success', 'Exception ajoutée.');
    }

    public function destroyException(AvailabilityException $exception)
    {
        $exception->delete();

        return back()->with('success', 'Exception supprimée.');
    }
}
