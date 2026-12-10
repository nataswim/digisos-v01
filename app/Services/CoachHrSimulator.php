<?php

namespace App\Services;

use App\Models\CoachHrSimulation;
use App\Support\CoachHr;
use Illuminate\Support\Carbon;

/**
 * Calcule une simulation de saison, jour par jour puis semaine par semaine (semaines ISO, du lundi au dimanche) :
 *  - période scolaire ou vacances d'après les vacances saisies dans la simulation ;
 *  - jours fériés : pas d'entraînement (créneaux du planning ignorés), les dates précises restent comptées ;
 *  - créneaux du planning de la période + dates précises (compétitions…) ;
 *  - semaine supprimée : 0 h ; semaine corrigée : les heures saisies remplacent le calcul.
 * Toutes les durées en minutes.
 */
class CoachHrSimulator
{
    public static function minutesBetween(?string $start, ?string $end): int
    {
        if (! $start || ! $end || ! preg_match('/^\d{2}:\d{2}$/', $start) || ! preg_match('/^\d{2}:\d{2}$/', $end)) {
            return 0;
        }
        [$h1, $m1] = array_map('intval', explode(':', $start));
        [$h2, $m2] = array_map('intval', explode(':', $end));

        return max(0, ($h2 * 60 + $m2) - ($h1 * 60 + $m1));
    }

    /** « 6 », « 6,5 », « 6.25 », « 6h30 », « 6:30 » → minutes (null si vide ou illisible) */
    public static function parseHours(?string $value): ?int
    {
        $v = str_replace(' ', '', mb_strtolower((string) $value));
        if ($v === '') {
            return null;
        }
        if (preg_match('/^(\d{1,3})[h:](\d{0,2})$/', $v, $m)) {
            return (int) $m[1] * 60 + (int) ($m[2] ?: 0);
        }
        if (preg_match('/^\d{1,3}([.,]\d{1,2})?$/', $v)) {
            return (int) round((float) str_replace(',', '.', $v) * 60);
        }

        return null;
    }

    public static function hoursInput(?int $minutes): string
    {
        if ($minutes === null) {
            return '';
        }

        return $minutes % 60 ? intdiv($minutes, 60) . 'h' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT) : (string) intdiv($minutes, 60);
    }

    public function compute(CoachHrSimulation $sim): array
    {
        $from = $sim->starts_on->copy()->startOfDay();
        $to = $sim->ends_on->copy()->startOfDay();

        $vacations = collect($sim->vacations ?? [])->filter(fn ($v) => ! empty($v['from']) && ! empty($v['to']));
        $periodOf = fn (Carbon $d) => $vacations->first(fn ($v) => $d->toDateString() >= $v['from'] && $d->toDateString() <= $v['to']) ? 'vacances' : 'scolaire';

        $slots = collect($sim->slots ?? [])->map(fn ($s) => $s + ['minutes' => self::minutesBetween($s['start'] ?? null, $s['end'] ?? null)])
            ->filter(fn ($s) => $s['minutes'] > 0)->groupBy(fn ($s) => $s['period'] . '|' . $s['day']);
        $events = collect($sim->events ?? [])->map(fn ($e) => $e + ['minutes' => (int) ($e['minutes'] ?? 0) ?: self::minutesBetween($e['start'] ?? null, $e['end'] ?? null)])
            ->filter(fn ($e) => ! empty($e['date']) && $e['minutes'] > 0)->groupBy('date');
        $overrides = $sim->weeks ?? [];

        $holidays = [];
        foreach (range($from->year, $to->year) as $y) {
            $holidays += CoachHr::holidays($y);
        }

        $weeks = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $date = $d->toDateString();
            $monday = $d->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
            $period = $periodOf($d);
            $holiday = $holidays[$date] ?? null;

            $w = &$weeks[$monday];
            $w ??= ['monday' => $monday, 'days' => 0, 'periods' => [], 'slots' => 0, 'scolaire' => 0, 'vacances' => 0, 'events' => 0,
                'eventList' => [], 'holidays' => [], 'months' => [], 'byActivity' => []];
            $w['days']++;
            $w['periods'][$period] = true;
            $month = substr($date, 0, 7);

            if ($holiday) {
                $w['holidays'][] = $d->locale('fr')->isoFormat('ddd D/MM') . ' ' . $holiday;
            } else {
                foreach ($slots[$period . '|' . $d->dayOfWeekIso] ?? [] as $s) {
                    $w['slots'] += $s['minutes'];
                    $w[$period] += $s['minutes'];
                    $w['months'][$month] = ($w['months'][$month] ?? 0) + $s['minutes'];
                    $act = $s['activity'] ?? 'entrainement';
                    $w['byActivity'][$act] = ($w['byActivity'][$act] ?? 0) + $s['minutes'];
                }
            }
            foreach ($events[$date] ?? [] as $e) {
                $w['events'] += $e['minutes'];
                $w['eventList'][] = $d->locale('fr')->isoFormat('ddd D/MM') . ' ' . ($e['label'] ?: 'Date précise') . ' (' . CoachHr::duration($e['minutes']) . ')';
                $w['months'][$month] = ($w['months'][$month] ?? 0) + $e['minutes'];
                $act = $e['activity'] ?? 'competition';
                $w['byActivity'][$act] = ($w['byActivity'][$act] ?? 0) + $e['minutes'];
            }
            unset($w);
        }

        $totals = ['total' => 0, 'scolaire' => 0, 'vacances' => 0, 'events' => 0, 'adjust' => 0, 'counted' => 0, 'excluded' => 0, 'overridden' => 0,
            'holidays' => 0, 'byMonth' => [], 'byActivity' => []];

        foreach ($weeks as $monday => &$w) {
            $o = $overrides[$monday] ?? [];
            $w['number'] = Carbon::parse($monday)->isoWeek();
            $w['sunday'] = Carbon::parse($monday)->addDays(6)->toDateString();
            $w['type'] = count($w['periods']) > 1 ? 'mixte' : array_key_first($w['periods']);
            $w['computed'] = $w['slots'] + $w['events'];
            $w['excluded'] = ! empty($o['excluded']);
            $w['override'] = isset($o['minutes']) && $o['minutes'] !== null ? (int) $o['minutes'] : null;
            $w['note'] = $o['note'] ?? null;
            $w['total'] = $w['excluded'] ? 0 : ($w['override'] ?? $w['computed']);
            $totals['holidays'] += count($w['holidays']);

            if ($w['excluded']) {
                $totals['excluded']++;
                continue;
            }
            $totals['counted']++;
            $totals['total'] += $w['total'];
            $totals['scolaire'] += $w['scolaire'];
            $totals['vacances'] += $w['vacances'];
            $totals['events'] += $w['events'];
            foreach ($w['byActivity'] as $act => $min) {
                $totals['byActivity'][$act] = ($totals['byActivity'][$act] ?? 0) + $min;
            }

            if ($w['override'] !== null) {
                $totals['overridden']++;
                $totals['adjust'] += $w['override'] - $w['computed'];
                // Heures corrigées : comptées dans le mois du premier jour simulé de la semaine
                $first = max($monday, $from->toDateString());
                $totals['byMonth'][substr($first, 0, 7)] = ($totals['byMonth'][substr($first, 0, 7)] ?? 0) + $w['override'];
            } else {
                foreach ($w['months'] as $month => $min) {
                    $totals['byMonth'][$month] = ($totals['byMonth'][$month] ?? 0) + $min;
                }
            }
        }
        unset($w);
        ksort($totals['byMonth']);
        arsort($totals['byActivity']);

        return ['weeks' => array_values($weeks), 'totals' => $totals];
    }
}
