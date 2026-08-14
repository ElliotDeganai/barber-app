<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Availability;
use App\Models\AvailabilityBreak;
use App\Models\AvailabilityException;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Vue calendaire du mois pour le back office.
 *
 * Choix de performance : on NE recalcule PAS la liste des créneaux jour par jour
 * (AvailabilityService::slotsFor boucle au pas de 15 min, c'est trop coûteux sur
 * 31 jours à chaque affichage). On raisonne en minutes :
 *
 *      taux d'occupation = minutes réservées / minutes ouvertes
 *
 * Les minutes réservées viennent d'une seule requête agrégée, les minutes
 * ouvertes de trois collections préchargées. Coût total : 4 requêtes pour le mois.
 */
class ScheduleOverviewService
{
    public function month(CarbonImmutable $anchor): array
    {
        $start = $anchor->startOfMonth();
        $end   = $anchor->endOfMonth();

        // Préchargement : 3 requêtes, réutilisées pour les 31 jours
        $weekly     = Availability::where('is_open', true)->get()->groupBy('weekday');
        $breaks     = AvailabilityBreak::all()->groupBy('weekday');
        $exceptions = AvailabilityException::where('start_date', '<=', $end->toDateString())
            ->where('end_date', '>=', $start->toDateString())
            ->get();

        // 4e requête : minutes déjà réservées par jour
        $booked = Appointment::blocking()
            ->whereBetween('starts_at', [$start->startOfDay(), $end->endOfDay()])
            ->select(
                DB::raw('DATE(starts_at) as day'),
                DB::raw('SUM(duration_min) as minutes'),
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending"),
            )
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        // Durée de la prestation la plus courte : sert à dire s'il reste
        // assez de temps pour caser encore quelque chose.
        $shortest = (int) Service::where('is_active', true)->min('duration_min') ?: 30;

        $days = [];

        foreach (CarbonPeriod::create($start, '1 day', $end) as $date) {
            $day  = CarbonImmutable::instance($date);
            $iso  = $day->toDateString();
            $stat = $booked->get($iso);

            [$openMinutes, $kind] = $this->openMinutesFor($day, $weekly, $breaks, $exceptions);

            $bookedMinutes = (int) ($stat->minutes ?? 0);
            $remaining     = max(0, $openMinutes - $bookedMinutes);
            $rate          = $openMinutes > 0 ? min(100, (int) round($bookedMinutes / $openMinutes * 100)) : 0;

            $days[] = [
                'date'       => $iso,
                'day'        => $day->day,
                'weekday'    => $day->dayOfWeekIso,          // 1 = lundi
                'kind'       => $kind,                        // open | closed | vacation | special
                'is_today'   => $day->isToday(),
                'is_past'    => $day->isPast() && ! $day->isToday(),
                'open_min'   => $openMinutes,
                'booked_min' => $bookedMinutes,
                'remaining'  => $remaining,
                'rate'       => $rate,
                'count'      => (int) ($stat->total ?? 0),
                'pending'    => (int) ($stat->pending ?? 0),
                // « complet » = plus assez de place pour la prestation la plus courte
                'is_full'    => $kind !== 'closed' && $kind !== 'vacation' && $remaining < $shortest,
            ];
        }

        return [
            'month'    => $start->format('Y-m'),
            'label'    => ucfirst($start->locale('fr')->isoFormat('MMMM YYYY')),
            'prev'     => $start->subMonth()->format('Y-m'),
            'next'     => $start->addMonth()->format('Y-m'),
            'offset'   => $start->dayOfWeekIso - 1,   // cases vides avant le 1er
            'days'     => $days,
            'shortest' => $shortest,
            'totals'   => [
                'appointments' => array_sum(array_column($days, 'count')),
                'pending'      => array_sum(array_column($days, 'pending')),
                'full_days'    => count(array_filter($days, fn ($d) => $d['is_full'])),
            ],
        ];
    }

    /**
     * Minutes réellement ouvertes un jour donné, pauses déduites.
     * Même ordre de priorité que AvailabilityService : exception fermée,
     * puis exception ouverte, puis horaire hebdomadaire.
     *
     * @return array{0:int, 1:string}
     */
    private function openMinutesFor(CarbonImmutable $day, $weekly, $breaks, $exceptions): array
    {
        $covering = $exceptions->filter(
            fn ($e) => $e->start_date->lessThanOrEqualTo($day) && $e->end_date->greaterThanOrEqualTo($day)
        );

        if ($covering->firstWhere('type', 'closed')) {
            return [0, 'vacation'];
        }

        if ($special = $covering->firstWhere('type', 'open')) {
            $minutes = $this->diff($special->start_time, $special->end_time);

            return [max(0, $minutes - $this->breakMinutes($day, $breaks)), 'special'];
        }

        $slots = $weekly->get($day->dayOfWeek, collect());

        if ($slots->isEmpty()) {
            return [0, 'closed'];
        }

        $minutes = $slots->sum(fn ($s) => $this->diff($s->start_time, $s->end_time));

        return [max(0, $minutes - $this->breakMinutes($day, $breaks)), 'open'];
    }

    private function breakMinutes(CarbonImmutable $day, $breaks): int
    {
        return (int) $breaks->get($day->dayOfWeek, collect())
            ->sum(fn ($b) => $this->diff($b->start_time, $b->end_time));
    }

    private function diff(string $start, string $end): int
    {
        return (int) round(
            (strtotime("1970-01-01 {$end}") - strtotime("1970-01-01 {$start}")) / 60
        );
    }
}
