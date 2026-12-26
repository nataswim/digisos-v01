<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\PlanningGroup;
use App\Models\PlanningSwimmer;
use App\Models\TrainingCompletion;
use App\Models\TrainingSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Espace coachs → Séances → Ressentis : synthèse des « Séance faite » (ressenti et commentaire),
 * par séance ou par nageur, sur une période.
 */
class TrainingFeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $to = $this->date($request->query('au')) ?? today();
        $from = $this->date($request->query('du')) ?? $to->copy()->subDays(30);
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        $view = $request->query('vue') === 'nageur' ? 'nageur' : 'seance';
        $groupId = $request->integer('groupe') ?: null;
        $swimmerId = $request->integer('nageur') ?: null;

        // Nageurs concernés par les filtres (null = tous)
        $allowed = null;
        if ($groupId) {
            $allowed = PlanningGroup::find($groupId)?->swimmers()->pluck('planning_swimmers.id') ?? collect();
        }
        if ($swimmerId) {
            $allowed = ($allowed ?? collect([$swimmerId]))->intersect([$swimmerId])->values();
        }

        $sessions = TrainingSession::query()
            ->where('status', 'published')
            ->whereNotIn('type', TrainingSession::INTERNAL_TYPES)
            ->whereBetween('session_date', [$from->toDateString(), $to->toDateString() . ' 23:59:59'])
            ->when($allowed !== null, fn ($q) => $q->whereHas('swimmers', fn ($s) => $s->whereIn('planning_swimmers.id', $allowed)))
            ->with(['swimmers', 'completions.swimmer'])
            ->orderByDesc('session_date')->orderByDesc('starts_at')
            ->get()
            ->each(function (TrainingSession $s) use ($allowed) {
                if ($allowed !== null) {
                    $s->setRelation('swimmers', $s->swimmers->whereIn('id', $allowed)->values());
                    $s->setRelation('completions', $s->completions->whereIn('planning_swimmer_id', $allowed)->values());
                }
            });

        // Par nageur
        $bySwimmer = collect();
        foreach ($sessions as $s) {
            foreach ($s->swimmers as $sw) {
                $row = $bySwimmer->get($sw->id, ['swimmer' => $sw, 'assigned' => 0, 'done' => collect()]);
                $row['assigned']++;
                if ($c = $s->completions->firstWhere('planning_swimmer_id', $sw->id)) {
                    $c->setRelation('session', $s);
                    $row['done']->push($c);
                }
                $bySwimmer->put($sw->id, $row);
            }
        }
        $bySwimmer = $bySwimmer->sortBy(fn ($r) => [$r['swimmer']->last_name, $r['swimmer']->first_name])->values();

        $completions = $sessions->flatMap->completions;

        return view('coach.training.feedback', [
            'view' => $view,
            'from' => $from,
            'to' => $to,
            'groupId' => $groupId,
            'swimmerId' => $swimmerId,
            'groups' => PlanningGroup::active()->ordered()->get(),
            'swimmers' => PlanningSwimmer::active()->orderBy('last_name')->orderBy('first_name')->get(),
            'sessions' => $sessions,
            'bySwimmer' => $bySwimmer,
            'stats' => [
                'assigned' => $sessions->sum(fn ($s) => $s->swimmers->count()),
                'done' => $completions->count(),
                'average' => self::average($completions),
                'difficult' => $completions->where('feeling', 1)->count(),
                'comments' => $completions->filter(fn ($c) => filled($c->comment))->count(),
            ],
        ]);
    }

    /** Ressenti moyen (1 à 4), ou null. */
    public static function average($completions): ?float
    {
        $notes = collect($completions)->pluck('feeling')->filter();

        return $notes->isEmpty() ? null : round($notes->avg(), 1);
    }

    /** Émoji le plus proche d'une moyenne. */
    public static function emoji(?float $average): string
    {
        return $average === null ? '—' : TrainingCompletion::FEELINGS[(int) round($average)][0];
    }

    private function date(?string $value): ?Carbon
    {
        try {
            return $value ? Carbon::createFromFormat('Y-m-d', $value)->startOfDay() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
