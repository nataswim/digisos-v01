<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\CompetitionEvent;
use Illuminate\Support\Collection;

/**
 * Frais et bilan d'une compétition (comité directeur et admin) :
 *  - frais des nageurs : nageurs PRÉSENTS (confirmés) seulement, nombre d'épreuves individuelles × tarif par épreuve ;
 *  - frais des relais, à part : nombre d'équipes × tarif par équipe (sans compter les nageurs) ;
 *  - nombre de réunions, officiels et parents accompagnateurs (onglet Encadrement), notes, facturé / payé.
 * Montants en centimes.
 */
class CompetitionFees
{

    public static function load($competitions): void
    {
        $competitions->load([
            'attendances' => fn ($q) => $q->with(['swimmer:id,first_name,last_name', 'entries.event']),
            'relayTeams.event', 'staff', 'sessions.programEvents.event',
        ]);
    }

    public static function money(?int $cents): string
    {
        return number_format(($cents ?? 0) / 100, 2, ',', ' ') . ' €';
    }

    /** « 5 » ou « 5,50 » → 550 */
    public static function toCents(?string $euros): int
    {
        $euros = str_replace([' ', '€'], '', (string) $euros);

        return $euros === '' ? 0 : (int) round((float) str_replace(',', '.', $euros) * 100);
    }

    public static function toEuros(?int $cents): string
    {
        return ! $cents ? '0' : ($cents % 100 === 0 ? (string) intdiv($cents, 100) : number_format($cents / 100, 2, ',', ''));
    }

    /** Relais du programme (une ligne par relais et par sexe), avec le nombre d'équipes enregistré. */
    public static function relayLines(Competition $competition): Collection
    {
        $saved = $competition->relayTeams->keyBy(fn ($t) => $t->swim_event_id . '|' . $t->gender);

        $lines = $competition->sessions->flatMap->programEvents
            ->filter(fn (CompetitionEvent $e) => $e->event?->is_relay)
            ->unique(fn ($e) => $e->swim_event_id . '|' . $e->gender)
            ->map(fn ($e) => [
                'key' => $e->swim_event_id . '|' . $e->gender,
                'swim_event_id' => $e->swim_event_id,
                'gender' => $e->gender,
                'title' => $e->title,
                'teams' => (int) ($saved[$e->swim_event_id . '|' . $e->gender]->teams ?? 0),
                'in_program' => true,
            ])->keyBy('key');

        // Relais enregistrés mais retirés du programme depuis : conservés pour ne pas perdre de frais
        foreach ($saved as $key => $t) {
            if (! $lines->has($key) && $t->teams > 0) {
                $lines[$key] = ['key' => $key, 'swim_event_id' => $t->swim_event_id, 'gender' => $t->gender,
                    'title' => $t->title, 'teams' => $t->teams, 'in_program' => false];
            }
        }

        return $lines->values();
    }

    public function report(Competition $competition): array
    {
        $fee = (int) $competition->fee_event_cents;
        $relayFee = (int) $competition->fee_relay_cents;

        $swimmers = $competition->attendances
            ->filter(fn ($a) => $a->status === 'confirme' && $a->swimmer)
            ->map(function ($a) use ($fee) {
                $events = $a->entries->filter(fn ($e) => $e->event && ! $e->event->is_relay)
                    ->sortBy(fn ($e) => $e->event->sort_order)->map(fn ($e) => $e->event->label)->values();

                return [
                    'id' => $a->swimmer->id,
                    'name' => trim(mb_strtoupper((string) $a->swimmer->last_name) . ' ' . $a->swimmer->first_name),
                    'events' => $events->all(),
                    'count' => $events->count(),
                    'amount' => $events->count() * $fee,
                ];
            })
            ->sortBy(fn ($r) => mb_strtolower($r['name']))->values();

        $relays = self::relayLines($competition)->filter(fn ($r) => $r['teams'] > 0)
            ->map(fn ($r) => $r + ['amount' => $r['teams'] * $relayFee])->values();

        $staffNames = fn (string $role) => $competition->staff->where('role', $role)->pluck('name')->values();
        $swimmersTotal = $swimmers->sum('amount');
        $relaysTotal = $relays->sum('amount');

        return [
            'competition' => $competition,
            'sessions' => $competition->sessions->count(),
            'fee' => $fee,
            'relayFee' => $relayFee,
            'swimmers' => $swimmers,
            'entries' => $swimmers->sum('count'),
            'swimmersTotal' => $swimmersTotal,
            'relays' => $relays,
            'teams' => $relays->sum('teams'),
            'relaysTotal' => $relaysTotal,
            'total' => $swimmersTotal + $relaysTotal,
            'officials' => $staffNames('officiel'),
            'parents' => $staffNames('parent'),
            'notes' => $competition->report_notes,
            'invoiced' => $competition->invoiced_cents,
            'paidOn' => $competition->fees_paid_on,
            'absent' => $competition->attendances->whereIn('status', ['absent', 'forfait'])->count(),
            'pending' => $competition->attendances->where('status', 'convoque')->count(),
        ];
    }

    /** Récapitulatif de plusieurs compétitions (saison). */
    public function summary(Collection $reports): array
    {
        $swimmersPaid = $reports->flatMap(fn ($r) => $r['swimmers']->pluck('name'))->unique()->count();
        $swimmersTotal = $reports->sum('swimmersTotal');

        return [
            'total' => $reports->sum('total'),
            'swimmersTotal' => $swimmersTotal,
            'relaysTotal' => $reports->sum('relaysTotal'),
            'entries' => $reports->sum('entries'),
            'teams' => $reports->sum('teams'),
            'swimmers' => $swimmersPaid,
            'average' => $swimmersPaid ? intdiv($swimmersTotal, $swimmersPaid) : 0,
            'invoiced' => $reports->sum(fn ($r) => (int) $r['invoiced']),
            'toPay' => $reports->filter(fn ($r) => ! $r['paidOn'])->sum(fn ($r) => $r['invoiced'] ?? $r['total']),
            'byCategory' => $reports->groupBy(fn ($r) => $r['competition']->category ?: 'club')
                ->map(fn ($rs, $cat) => ['label' => Competition::CATEGORIES[$cat][0] ?? $cat, 'color' => Competition::CATEGORIES[$cat][1] ?? '#6c757d',
                    'count' => $rs->count(), 'total' => $rs->sum('total')])
                ->sortByDesc('total')->values(),
        ];
    }
}
