<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CoachExpense;
use App\Models\Membership;
use App\Models\User;
use App\Services\CommitteeReport;
use App\Support\CoachHr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Frais des coachs (tout le comité directeur, lecture) : déplacements saisis par les coachs (km aller-retour
 * × taux du club, repas, hébergement, autres frais), par saison, mois, coach et état du remboursement ;
 * totaux, PDF et CSV. L'administrateur marque les lignes « Remboursé le ».
 */
class CoachExpensesController extends Controller
{
    public function index(Request $request): View
    {
        [$season, $filters, $lines] = $this->lines($request);

        return view('committee.coach-expenses', [
            'season' => $season,
            'seasons' => $this->seasons($season),
            'filters' => $filters,
            'lines' => $lines,
            'totals' => $this->totals($lines),
            'byCoach' => $lines->groupBy('user_id')->map(fn ($rows) => ['coach' => $rows->first()->user] + $this->totals($rows))->sortByDesc('total')->values(),
            'byMonth' => $lines->groupBy(fn ($x) => $x->date->format('Y-m'))->map(fn ($rows) => $this->totals($rows))->sortKeys(),
            'coaches' => User::whereIn('id', CoachExpense::distinct()->pluck('user_id'))->orderBy('last_name')->orderBy('name')->get(),
            'canReimburse' => $request->user()->hasRole('admin'),
            'months' => $this->months($season),
        ]);
    }

    public function pdf(Request $request)
    {
        [$season, $filters, $lines] = $this->lines($request);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('committee.coach-expenses-pdf', [
            'season' => $season, 'filters' => $filters, 'lines' => $lines, 'totals' => $this->totals($lines),
            'byCoach' => $lines->groupBy('user_id')->map(fn ($rows) => ['coach' => $rows->first()->user] + $this->totals($rows))->values(),
        ])->setPaper('a4', 'landscape')->download('frais-coachs-' . $season . '.pdf');
    }

    public function csv(Request $request)
    {
        [$season, , $lines] = $this->lines($request);
        $e = fn ($c) => number_format(((int) $c) / 100, 2, ',', '');
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Date', 'Coach', 'Motif', 'Lieu / trajet', 'Km aller', 'Aller-retour', 'Km', 'Taux km', 'Indemnités km', 'Repas', 'Montant repas',
            'Nuits', 'Hébergement', 'Autres frais', 'Montant autres', 'Total', 'Remboursé le', 'Commentaire'], ';');
        foreach ($lines as $x) {
            fputcsv($out, [$x->date->format('d/m/Y'), $x->user?->display_name, $x->reason, $x->route, $x->km_one_way ? str_replace('.', ',', (string) $x->km_one_way) : '',
                $x->round_trip ? 'oui' : 'non', str_replace('.', ',', (string) $x->km), $e($x->km_rate_cents), $e($x->kmCents()), $x->meals, $e($x->mealCents()),
                $x->nights, $e($x->lodging_cents), $x->other_label, $e($x->other_cents), $e($x->totalCents()), $x->reimbursed_on?->format('d/m/Y') ?? '', $x->comment], ';');
        }
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="frais-coachs-' . $season . '.csv"',
        ]);
    }

    /** Admin : marquer des lignes « Remboursé le », ou annuler le remboursement. */
    public function reimburse(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
            'action' => ['required', 'in:mark,unmark'],
            'reimbursed_on' => ['required_if:action,mark', 'nullable', 'date'],
        ], ['ids.required' => 'Cochez au moins une ligne.', 'reimbursed_on.required_if' => 'Indiquez la date du remboursement.']);

        $query = CoachExpense::whereIn('id', $data['ids']);
        $n = $data['action'] === 'mark'
            ? $query->update(['reimbursed_on' => $data['reimbursed_on'], 'reimbursed_by' => $request->user()->id])
            : $query->update(['reimbursed_on' => null, 'reimbursed_by' => null]);

        return back()->with('success', $data['action'] === 'mark'
            ? "{$n} ligne(s) marquée(s) remboursée(s) le " . Carbon::parse($data['reimbursed_on'])->format('d/m/Y') . '.'
            : "Remboursement annulé pour {$n} ligne(s).");
    }

    /** @return array{0: string, 1: array, 2: Collection<int, CoachExpense>} */
    private function lines(Request $request): array
    {
        $season = CommitteeReport::isValid($request->query('saison')) ? $request->query('saison') : Membership::currentSeason();
        $from = substr($season, 0, 4) . '-09-01';
        $to = substr($season, 5, 4) . '-08-31';
        $f = [
            'mois' => preg_match('/^\d{4}-\d{2}$/', (string) $request->query('mois')) ? $request->query('mois') : null,
            'coach' => $request->integer('coach') ?: null,
            'etat' => in_array($request->query('etat'), ['a-rembourser', 'rembourse'], true) ? $request->query('etat') : null,
        ];

        $lines = CoachExpense::with(['user', 'competition:id,title'])
            ->whereBetween('date', [$from, $to])
            ->when($f['mois'], fn ($q, $m) => $q->whereBetween('date', [$m . '-01', Carbon::parse($m . '-01')->endOfMonth()->toDateString()]))
            ->when($f['coach'], fn ($q, $c) => $q->where('user_id', $c))
            ->when($f['etat'] === 'a-rembourser', fn ($q) => $q->whereNull('reimbursed_on'))
            ->when($f['etat'] === 'rembourse', fn ($q) => $q->whereNotNull('reimbursed_on'))
            ->orderBy('date')->orderBy('id')->get();

        return [$season, $f, $lines];
    }

    private function totals(Collection $rows): array
    {
        return [
            'lines' => $rows->count(),
            'km' => $rows->sum('km'),
            'kmCents' => $rows->sum(fn ($x) => $x->kmCents()),
            'meals' => $rows->sum('meals'),
            'mealCents' => $rows->sum(fn ($x) => $x->mealCents()),
            'lodgingCents' => $rows->sum('lodging_cents'),
            'otherCents' => $rows->sum(fn ($x) => (int) $x->other_cents),
            'total' => $rows->sum(fn ($x) => $x->totalCents()),
            'reimbursed' => $rows->filter->isReimbursed()->sum(fn ($x) => $x->totalCents()),
            'toReimburse' => $rows->reject->isReimbursed()->sum(fn ($x) => $x->totalCents()),
        ];
    }

    private function seasons(string $current): Collection
    {
        $years = CoachExpense::selectRaw('MIN(date) as a, MAX(date) as b')->first();
        $list = collect([$current]);
        if ($years?->a) {
            $start = Carbon::parse($years->a)->month >= 9 ? Carbon::parse($years->a)->year : Carbon::parse($years->a)->year - 1;
            $end = Carbon::parse($years->b)->month >= 9 ? Carbon::parse($years->b)->year : Carbon::parse($years->b)->year - 1;
            foreach (range($start, $end) as $y) {
                $list->push($y . '-' . ($y + 1));
            }
        }

        return $list->unique()->sortDesc()->values();
    }

    private function months(string $season): array
    {
        $out = [];
        for ($d = Carbon::parse(substr($season, 0, 4) . '-09-01'); $d->lte(Carbon::parse(substr($season, 5, 4) . '-08-01')); $d->addMonth()) {
            $out[$d->format('Y-m')] = ucfirst($d->locale('fr')->translatedFormat('F Y'));
        }

        return $out;
    }
}
