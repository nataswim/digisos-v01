<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\CompetitionResult;
use App\Models\PlanningSwimmer;
use App\Models\SwimPerformance;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Résultats du club à une compétition : rapprochement avec les nageurs du club, enregistrement
 * (avec ajout des temps au module Performances), et préparation de l'affichage public.
 */
class CompetitionResults
{
    /** Note des performances créées par l'import : elles sont remplacées à chaque nouvel import. */
    public const PERFORMANCE_NOTE = 'Résultats liveFFN';

    /** Nageur du club : nom + prénom + année, en cherchant d'abord parmi les convoqués de la compétition. */
    public function match(Competition $competition, array $swimmer): ?PlanningSwimmer
    {
        $key = fn ($v) => Str::slug((string) $v);
        $same = fn (PlanningSwimmer $n) => $key($n->last_name) === $key($swimmer['last_name'])
            && $key($n->first_name) === $key($swimmer['first_name'])
            && (! $n->birth_year || ! $swimmer['birth_year'] || (int) $n->birth_year === (int) $swimmer['birth_year']);

        $convoques = PlanningSwimmer::whereIn('id', $competition->attendances()->pluck('planning_swimmer_id'))->get();

        return $convoques->first($same)
            ?? PlanningSwimmer::where('birth_year', $swimmer['birth_year'])->get()->first($same)
            ?? PlanningSwimmer::whereNull('birth_year')->get()->first($same);
    }

    /** Remplace les résultats de la compétition par ceux analysés ; ajoute les temps individuels aux performances. */
    public function save(Competition $competition, array $parsed, array $assigned, User $user, ?string $url): int
    {
        return DB::transaction(function () use ($competition, $parsed, $assigned, $user, $url) {
            $this->clear($competition);
            $date = $competition->starts_on?->toDateString() ?? today()->toDateString();
            $pool = in_array((int) $competition->pool_length, [25, 50], true) ? (int) $competition->pool_length : 25;
            $order = 0;

            foreach ($parsed['relays'] as $r) {
                $competition->results()->create($this->only($r) + ['is_relay' => true, 'sort_order' => ++$order]);
            }

            foreach ($parsed['swimmers'] as $i => $s) {
                $swimmer = $assigned[$i] ?? null;
                foreach ($s['results'] as $r) {
                    $performanceId = null;
                    if ($swimmer && ! $r['is_relay'] && $r['event']) {
                        $performanceId = $this->performance($competition, $swimmer, $r, $date, $pool, $user)->id;
                    }
                    $competition->results()->create($this->only($r) + [
                        'planning_swimmer_id' => $swimmer?->id,
                        'swimmer_name' => $s['name'],
                        'last_name' => $s['last_name'],
                        'first_name' => $s['first_name'],
                        'birth_year' => $s['birth_year'],
                        'swim_performance_id' => $performanceId,
                        'sort_order' => ++$order,
                    ]);
                }
            }

            $competition->forceFill(['results_url' => $url ?: $competition->results_url, 'results_imported_at' => now()])->save();

            return $order;
        });
    }

    /** Supprime les résultats et les performances créées par l'import (les temps saisis à la main restent). */
    public function clear(Competition $competition): void
    {
        $ids = $competition->results()->whereNotNull('swim_performance_id')->pluck('swim_performance_id');
        SwimPerformance::whereIn('id', $ids)->where('note', self::PERFORMANCE_NOTE)->delete();
        $competition->results()->delete();
    }

    /** Temps déjà saisi à l'identique (à la main) : réutilisé ; sinon créé avec la note de l'import. */
    private function performance(Competition $competition, PlanningSwimmer $swimmer, array $r, string $date, int $pool, User $user): SwimPerformance
    {
        $existing = SwimPerformance::where('planning_swimmer_id', $swimmer->id)->where('competition_id', $competition->id)
            ->where('event', $r['event'])->where('pool', $pool)->where('round', $r['round'])
            ->where('status', $r['status'])->where('time_cs', $r['time_cs'])->first();

        return $existing ?? SwimPerformance::create([
            'planning_swimmer_id' => $swimmer->id,
            'competition_id' => $competition->id,
            'context' => 'competition',
            'location' => $competition->city,
            'performed_on' => $date,
            'pool' => $pool,
            'event' => $r['event'],
            'round' => $r['round'],
            'time_cs' => $r['status'] === 'valid' ? $r['time_cs'] : null,
            'status' => $r['status'],
            'note' => self::PERFORMANCE_NOTE,
            'created_by' => $user->id,
        ]);
    }

    private function only(array $r): array
    {
        return array_intersect_key($r, array_flip(['event_label', 'event', 'round', 'place', 'time_cs', 'status', 'points', 'is_relay', 'relay_leg', 'event_url']));
    }

    /**
     * Affichage : nageurs (avec records personnels), relais du club (avec leurs relayeurs) et chiffres clés.
     * $full : nom complet (personne connectée) ou « Prénom N. ».
     */
    public function display(Competition $competition, bool $full): array
    {
        $results = $competition->results()->get();
        if ($results->isEmpty()) {
            return ['swimmers' => collect(), 'relays' => collect(), 'stats' => null];
        }
        $pool = (int) ($competition->pool_length ?: 25);
        $before = $competition->starts_on?->toDateString() ?? today()->toDateString();

        // Meilleur temps connu AVANT la compétition, par nageur et par épreuve
        $individual = $results->where('is_relay', false);
        $best = SwimPerformance::whereIn('planning_swimmer_id', $individual->pluck('planning_swimmer_id')->filter()->unique())
            ->whereIn('event', $individual->pluck('event')->filter()->unique())
            ->where('pool', $pool)->where('status', 'valid')->whereNotNull('time_cs')
            ->whereDate('performed_on', '<', $before)
            ->get()->groupBy(fn ($p) => $p->planning_swimmer_id . '|' . $p->event)->map->min('time_cs');

        $name = fn (CompetitionResult $r) => CompetitionResult::displayName($r->first_name, $r->last_name, $full);

        $swimmers = $results->whereNotNull('swimmer_name')->groupBy(fn ($r) => $r->swimmer_name . '|' . $r->birth_year)
            ->map(function (Collection $rows) use ($best, $name) {
                $rows = $rows->map(function (CompetitionResult $r) use ($best) {
                    $prev = $r->planning_swimmer_id && $r->event ? ($best[$r->planning_swimmer_id . '|' . $r->event] ?? null) : null;
                    $r->personal_best = ! $r->is_relay && $r->isValid() && $prev && $r->time_cs < $prev;
                    $r->gain_cs = $r->personal_best ? $prev - $r->time_cs : null;

                    return $r;
                });

                return ['name' => $name($rows->first()), 'rows' => $rows->values(), 'podiums' => $rows->filter(fn ($r) => ! $r->is_relay && $r->isValid() && $r->place && $r->place <= 3)->count()];
            })->values();

        // Relais du club, avec les relayeurs trouvés dans les fiches des nageurs (même épreuve)
        $legs = $results->whereNotNull('swimmer_name')->whereNotNull('relay_leg');
        $relays = $results->whereNull('swimmer_name')->map(function (CompetitionResult $r) use ($legs, $name) {
            $r->members = $legs->where('event_label', $r->event_label)
                ->sortBy(fn ($l) => (int) $l->relay_leg)->map(fn ($l) => ['name' => $name($l), 'leg' => $l->relay_leg])->values();

            return $r;
        })->values();

        $starts = $swimmers->flatMap(fn ($s) => $s['rows'])->where('is_relay', false);

        return [
            'swimmers' => $swimmers,
            'relays' => $relays,
            'stats' => [
                'swimmers' => $swimmers->count(),
                'starts' => $starts->count(),
                'podiums' => $starts->filter(fn ($r) => $r->isValid() && $r->place && $r->place <= 3)->count(),
                'gold' => $starts->filter(fn ($r) => $r->isValid() && $r->place === 1)->count(),
                'records' => $starts->where('personal_best', true)->count(),
                'points' => $starts->sum('points'),
            ],
        ];
    }
}
