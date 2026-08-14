<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke(StatsService $stats)
    {
        $now = CarbonImmutable::now();

        return Inertia::render('Admin/Dashboard', [
            'pendingCount' => Appointment::where('status', Appointment::PENDING)->count(),

            'today' => Appointment::with(['user:id,name', 'service:id,name'])
                ->whereBetween('starts_at', [$now->startOfDay(), $now->endOfDay()])
                ->whereIn('status', Appointment::BLOCKING)
                ->orderBy('starts_at')
                ->get(),

            'pending' => Appointment::with(['user:id,name,debt_amount', 'service:id,name'])
                ->where('status', Appointment::PENDING)
                ->orderBy('starts_at')
                ->take(10)
                ->get(),

            'revenueMonth' => $stats->revenue($now->startOfMonth(), $now->endOfMonth()),

            'counters' => [
                'clients' => User::clients()->count(),
                'debtors' => User::clients()->inDebt()->count(),
                'blocked' => User::clients()->blocked()->count(),
            ],
        ]);
    }
}
