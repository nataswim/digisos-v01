<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Models\Receipt;
use App\Models\ReceiptTarget;
use App\Models\Spending;
use App\Models\SpendingBudget;
use App\Services\CommitteeReport;
use App\Support\Treasury;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Trésorerie : synthèse de la saison (recettes, dépenses, solde, budget, devis) et PDF pour l'assemblée générale. */
class TreasuryController extends Controller
{
    public function index(Request $request): View
    {
        $season = Treasury::season($request);

        return view('committee.treasury.index', ['season' => $season,
            'seasons' => Treasury::seasons($season, collect([Spending::min('date'), Receipt::min('date'), Quote::min('date')])->filter()->min())]
            + self::data($season));
    }

    public function pdf(Request $request)
    {
        $season = Treasury::season($request);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('committee.treasury.pdf', ['season' => $season] + self::data($season))
            ->setPaper('a4')->download('tresorerie-' . $season . '.pdf');
    }

    public static function data(string $season): array
    {
        $range = Treasury::range($season);
        $receipts = Receipt::with('category')->whereBetween('date', $range)->where('status', '!=', 'annulee')->get();
        $spendings = Spending::with('category')->whereBetween('date', $range)->where('status', '!=', 'refusee')->get();
        $quotes = Quote::with('category')->whereBetween('date', $range)->get();
        $membership = Treasury::membershipCashed($season);

        $in = [
            'cashed' => $receipts->where('status', 'encaissee')->sum('amount_cents') + $membership,
            'expected' => $receipts->where('status', 'attendue')->sum('amount_cents'),
            'membership' => $membership,
            'target' => (int) ReceiptTarget::where('season', $season)->sum('amount_cents'),
        ];
        $out = [
            'paid' => $spendings->where('status', 'payee')->sum('amount_cents'),
            'toPay' => $spendings->where('status', 'validee')->sum('amount_cents'),
            'toReview' => $spendings->where('status', 'a_valider')->sum('amount_cents'),
            'total' => $spendings->sum('amount_cents'),
            'budget' => (int) SpendingBudget::where('season', $season)->sum('amount_cents'),
        ];

        $months = collect(Treasury::months($season))->map(fn ($label, $key) => [
            'label' => $label,
            'in' => $receipts->filter(fn ($r) => $r->date->format('Y-m') === $key)->sum('amount_cents'),
            'out' => $spendings->filter(fn ($s) => $s->date->format('Y-m') === $key)->sum('amount_cents'),
        ]);

        $pending = $quotes->where('status', 'a_decider')->reject->is_expired;

        return [
            'in' => $in,
            'out' => $out,
            'balance' => $in['cashed'] - $out['paid'],
            'forecast' => $in['cashed'] + $in['expected'] - $out['total'],
            'months' => $months,
            'monthMax' => max(1, $months->max('in'), $months->max('out')),
            'receiptsByCategory' => $receipts->groupBy('receipt_category_id')->map(fn ($rs) => ['name' => $rs->first()->category?->name, 'color' => $rs->first()->category?->color, 'total' => $rs->sum('amount_cents')])
                ->push(['name' => 'Cotisations des adhérents (encaissées)', 'color' => '#24679a', 'total' => $membership])
                ->filter(fn ($r) => $r['total'] > 0)->sortByDesc('total')->values(),
            'spendingsByCategory' => $spendings->groupBy('spending_category_id')->map(fn ($ss) => ['name' => $ss->first()->category?->name, 'color' => $ss->first()->category?->color, 'total' => $ss->sum('amount_cents')])
                ->sortByDesc('total')->values(),
            'late' => $receipts->filter->is_late->sortBy('date')->values(),
            'quotes' => [
                'pending' => $pending->sortBy(fn ($q) => $q->valid_until ?? now()->addYears(5))->values(),
                'pendingAmount' => $pending->sum('amount_cents'),
                'expiring' => $pending->filter(fn ($q) => $q->valid_until && $q->valid_until->lte(today()->addDays(15)))->count(),
                'toConvert' => $quotes->where('status', 'accepte')->whereNull('spending_id')->values(),
            ],
            'competitionFees' => app(CommitteeReport::class)->swimmers($season)['summary']['total'],
        ];
    }
}
