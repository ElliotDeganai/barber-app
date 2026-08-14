<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\User;
use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StatsController extends Controller
{
    public function __invoke(Request $request, StatsService $stats)
    {
        $granularity = $request->input('granularity', 'month');
        $backYears   = (int) $request->input('back_years', 1);

        [$from, $to] = $this->range($request, $granularity);

        $filters = array_filter([
            'service_id' => $request->integer('service_id') ?: null,
            'user_id'    => $request->integer('user_id') ?: null,
        ]);

        return Inertia::render('Admin/Stats', [
            'filters'     => $request->only('granularity', 'from', 'to', 'service_id', 'user_id', 'back_years'),
            'range'       => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'revenue'     => $stats->revenue($from, $to, $filters),
            'series'      => $stats->series($from, $to, $granularity, $filters),
            'comparison'  => $stats->comparison($from, $to, min(2, max(1, $backYears)), $filters),
            'services'    => Service::orderBy('name')->get(['id', 'name']),
            'debtors'     => User::clients()->inDebt()->get(['id', 'name', 'debt_amount']),
            'blocked'     => User::clients()->blocked()->count(),
        ]);
    }

    private function range(Request $request, string $granularity): array
    {
        if ($request->filled('from') && $request->filled('to')) {
            return [
                CarbonImmutable::parse($request->input('from'))->startOfDay(),
                CarbonImmutable::parse($request->input('to'))->endOfDay(),
            ];
        }

        $now = CarbonImmutable::now();

        return match ($granularity) {
            'day'   => [$now->startOfDay(), $now->endOfDay()],
            'week'  => [$now->startOfWeek(), $now->endOfWeek()],
            'year'  => [$now->startOfYear(), $now->endOfYear()],
            default => [$now->startOfMonth(), $now->endOfMonth()],
        };
    }
}
