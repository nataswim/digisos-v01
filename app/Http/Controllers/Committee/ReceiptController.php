<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeProject;
use App\Models\Competition;
use App\Models\Receipt;
use App\Models\ReceiptCategory;
use App\Models\ReceiptTarget;
use App\Models\TreasuryFile;
use App\Models\TreasuryLog;
use App\Models\User;
use App\Support\Treasury;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Recettes du club (tout le comité directeur) :
 *  - chaque membre ajoute une recette attendue ou déjà reçue, avec des justificatifs PDF privés ;
 *  - circuit simple : attendue → encaissée (date et mode) ; ou annulée ; en retard si la date est passée ;
 *  - objectifs par catégorie et par saison (président·e, trésorier·e, adjoint·e, admin) ; catégories : admin ;
 *  - les cotisations des adhérents encaissées sont ajoutées en un seul total (aucun nom).
 */
class ReceiptController extends Controller
{
    private const K = Receipt::KIND;

    public function index(Request $request): View
    {
        $season = Treasury::season($request);
        $f = [
            'mois' => preg_match('/^\d{4}-\d{2}$/', (string) $request->query('mois')) ? $request->query('mois') : null,
            'categorie' => $request->integer('categorie') ?: null,
            'statut' => in_array($request->query('statut'), ['attendue', 'en_retard', 'encaissee', 'annulee'], true) ? $request->query('statut') : null,
            'auteur' => $request->integer('auteur') ?: null,
            'q' => trim((string) $request->query('q', '')),
        ];

        $all = Receipt::with(['category', 'author'])->withCount('files')->whereBetween('date', Treasury::range($season))
            ->orderByDesc('date')->orderByDesc('id')->get();
        $list = $all
            ->when($f['mois'], fn ($c, $m) => $c->filter(fn ($r) => $r->date->format('Y-m') === $m))
            ->when($f['categorie'], fn ($c, $v) => $c->where('receipt_category_id', $v))
            ->when($f['statut'] === 'en_retard', fn ($c) => $c->filter->is_late)
            ->when($f['statut'] && $f['statut'] !== 'en_retard', fn ($c) => $c->where('status', $f['statut']))
            ->when($f['auteur'], fn ($c, $v) => $c->where('created_by', $v))
            ->when($f['q'] !== '', fn ($c) => $c->filter(fn ($r) => Str::contains(Str::lower(Str::ascii($r->label . ' ' . $r->payer)), Str::lower(Str::ascii($f['q'])))))
            ->values();

        $counted = $all->where('status', '!=', 'annulee');
        $targets = ReceiptTarget::where('season', $season)->pluck('amount_cents', 'receipt_category_id');
        $categories = ReceiptCategory::ordered()->get();
        $membership = Treasury::membershipCashed($season);

        return view('committee.receipts.index', [
            'season' => $season,
            'seasons' => Treasury::seasons($season, Receipt::min('date')),
            'months' => Treasury::months($season),
            'filters' => $f,
            'list' => $list,
            'byCategory' => $categories->map(fn ($c) => [
                'category' => $c,
                'target' => (int) ($targets[$c->id] ?? 0),
                'cashed' => $counted->where('receipt_category_id', $c->id)->where('status', 'encaissee')->sum('amount_cents'),
                'expected' => $counted->where('receipt_category_id', $c->id)->where('status', 'attendue')->sum('amount_cents'),
                'count' => $counted->where('receipt_category_id', $c->id)->count(),
            ])->filter(fn ($r) => $r['category']->is_active || $r['cashed'] || $r['expected'] || $r['target'])->values(),
            'totals' => [
                'cashed' => $counted->where('status', 'encaissee')->sum('amount_cents'),
                'expected' => $counted->where('status', 'attendue')->sum('amount_cents'),
                'late' => $all->filter->is_late->count(),
                'lateAmount' => $all->filter->is_late->sum('amount_cents'),
                'target' => $targets->sum(),
                'membership' => $membership,
                'listed' => $list->where('status', '!=', 'annulee')->sum('amount_cents'),
            ],
            'byMonth' => $counted->where('status', 'encaissee')->groupBy(fn ($r) => ($r->cashed_on ?? $r->date)->format('Y-m'))->map->sum('amount_cents')->sortKeys(),
            'categories' => $categories,
            'authors' => User::whereIn('id', $all->pluck('created_by')->filter()->unique())->orderBy('last_name')->get(),
            'canTarget' => \App\Models\Quote::canDecide($request->user()),
            'isAdmin' => $request->user()->hasRole('admin'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Receipt(['date' => today(), 'status' => 'attendue']));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $cashed = $request->boolean('already_cashed');
        if ($cashed && Carbon::parse($data['date'])->isFuture()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['date' => 'Une recette déjà encaissée ne peut pas avoir une date dans le futur.']);
        }
        $receipt = DB::transaction(function () use ($request, $data, $cashed) {
            $r = Receipt::create($data + [
                'status' => $cashed ? 'encaissee' : 'attendue',
                'cashed_on' => $cashed ? $data['date'] : null,
                'cashed_by' => $cashed ? $request->user()->id : null,
                'created_by' => $request->user()->id, 'updated_by' => $request->user()->id,
            ]);
            TreasuryLog::add(self::K, $r->id, 'create', $r->label . ' · ' . Treasury::money($r->amount_cents));
            if ($cashed) {
                TreasuryLog::add(self::K, $r->id, 'cash', 'le ' . $r->date->format('d/m/Y'));
            }

            return $r;
        });
        Treasury::storeFiles($request, self::K, $receipt->id);

        return redirect()->route('committee.treasury.receipts.show', $receipt)->with('success', $cashed ? 'Recette ajoutée et encaissée.' : 'Recette ajoutée : elle est « attendue » jusqu\'à son encaissement.');
    }

    public function show(Receipt $receipt, Request $request): View
    {
        return view('committee.receipts.show', [
            'r' => $receipt->load(['category', 'files.uploader', 'logs.user', 'author', 'casher', 'competition', 'project']),
            'canEdit' => $receipt->canEdit($request->user()),
            'isAdmin' => $request->user()->hasRole('admin'),
        ]);
    }

    public function edit(Receipt $receipt, Request $request): View|RedirectResponse
    {
        if (! $receipt->canEdit($request->user())) {
            return redirect()->route('committee.treasury.receipts.show', $receipt)->with('error', 'Cette recette ne peut plus être modifiée (elle est encaissée, ou vous n\'en êtes pas l\'auteur).');
        }

        return $this->form($receipt);
    }

    public function update(Request $request, Receipt $receipt): RedirectResponse
    {
        abort_unless($receipt->canEdit($request->user()), 403);
        $before = $receipt->amount_cents;
        $receipt->update($this->validated($request) + ['updated_by' => $request->user()->id]);
        TreasuryLog::add(self::K, $receipt->id, 'update', $before !== $receipt->amount_cents
            ? 'Montant ' . Treasury::money($before) . ' → ' . Treasury::money($receipt->amount_cents) : null);
        Treasury::storeFiles($request, self::K, $receipt->id);

        return redirect()->route('committee.treasury.receipts.show', $receipt)->with('success', 'Recette modifiée.');
    }

    public function destroy(Request $request, Receipt $receipt): RedirectResponse
    {
        abort_unless($receipt->canEdit($request->user()), 403);
        Treasury::deleteFiles($receipt->files);
        TreasuryLog::add(self::K, $receipt->id, 'delete', $receipt->label . ' · ' . Treasury::money($receipt->amount_cents) . ' du ' . $receipt->date->format('d/m/Y'));
        $receipt->delete();

        return redirect()->route('committee.treasury.receipts.index')->with('success', 'Recette supprimée.');
    }

    /** Encaissée le … ; annulation de l'encaissement (admin) ; annuler / rétablir une recette attendue. */
    public function status(Request $request, Receipt $receipt): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:cash,uncash,cancel,restore'],
            'cashed_on' => ['required_if:action,cash', 'nullable', 'date', 'before_or_equal:' . today()->toDateString()],
            'payment_method' => ['nullable', Rule::in(array_keys(Receipt::PAYMENT_METHODS))],
        ], ['cashed_on.required_if' => 'Indiquez la date de l\'encaissement.', 'cashed_on.before_or_equal' => 'La date d\'encaissement ne peut pas être dans le futur.']);
        $user = $request->user();

        switch ($data['action']) {
            case 'cash':
                abort_unless($receipt->status === 'attendue', 403);
                $receipt->update(['status' => 'encaissee', 'cashed_on' => $data['cashed_on'], 'cashed_by' => $user->id,
                    'payment_method' => $data['payment_method'] ?? $receipt->payment_method]);
                TreasuryLog::add(self::K, $receipt->id, 'cash', 'le ' . Carbon::parse($data['cashed_on'])->format('d/m/Y'));

                return back()->with('success', 'Recette encaissée.');
            case 'uncash':
                abort_unless($receipt->status === 'encaissee' && $user->hasRole('admin'), 403);
                $receipt->update(['status' => 'attendue', 'cashed_on' => null, 'cashed_by' => null]);
                TreasuryLog::add(self::K, $receipt->id, 'uncash');

                return back()->with('success', 'Encaissement annulé : la recette est de nouveau « attendue ».');
            case 'cancel':
                abort_unless($receipt->status === 'attendue' && $receipt->canEdit($user), 403);
                $receipt->update(['status' => 'annulee']);
                TreasuryLog::add(self::K, $receipt->id, 'cancel');

                return back()->with('success', 'Recette annulée (elle ne compte plus dans les totaux).');
            default:
                abort_unless($receipt->status === 'annulee' && $receipt->canEdit($user), 403);
                $receipt->update(['status' => 'attendue']);
                TreasuryLog::add(self::K, $receipt->id, 'restore');

                return back()->with('success', 'Recette rétablie.');
        }
    }

    public function file(Receipt $receipt, TreasuryFile $file): StreamedResponse
    {
        return Treasury::fileResponse($file, self::K, $receipt->id);
    }

    public function destroyFile(Request $request, Receipt $receipt, TreasuryFile $file): RedirectResponse
    {
        abort_unless($file->subject_type === self::K && $file->subject_id === $receipt->id && $receipt->canEdit($request->user()), 403);
        TreasuryLog::add(self::K, $receipt->id, 'file_delete', $file->original_name);
        Treasury::deleteFiles(collect([$file]));

        return back()->with('success', 'Justificatif retiré.');
    }

    public function targets(Request $request): RedirectResponse
    {
        abort_unless(\App\Models\Quote::canDecide($request->user()), 403);
        $data = $request->validate([
            'season' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'targets' => ['nullable', 'array'],
            'targets.*' => ['nullable', 'regex:/^\d{1,7}([.,]\d{1,2})?$/'],
        ], ['targets.*.regex' => 'Objectif : un montant en euros, par ex. 1500 ou 1500,50.']);

        foreach ($data['targets'] ?? [] as $categoryId => $amount) {
            if (! ReceiptCategory::whereKey($categoryId)->exists()) {
                continue;
            }
            ReceiptTarget::updateOrCreate(['season' => $data['season'], 'receipt_category_id' => $categoryId],
                ['amount_cents' => (int) round((float) str_replace(',', '.', (string) $amount) * 100)]);
        }

        return back()->with('success', 'Objectifs de recettes de la saison ' . $data['season'] . ' enregistrés.');
    }

    public function csv(Request $request)
    {
        $season = Treasury::season($request);
        $list = Receipt::with(['category', 'author', 'casher'])->withCount('files')->whereBetween('date', Treasury::range($season))->orderBy('date')->get();
        $e = fn ($c) => number_format(((int) $c) / 100, 2, ',', '');

        return Treasury::csv(
            ['Date', 'Libellé', 'Payeur', 'Montant', 'Catégorie', 'Statut', 'Mode', 'Encaissée le', 'Ajoutée par', 'Justificatifs', 'Notes'],
            $list->map(fn ($r) => [$r->date->format('d/m/Y'), $r->label, $r->payer, $e($r->amount_cents), $r->category?->name, $r->status_label,
                Receipt::PAYMENT_METHODS[$r->payment_method] ?? '', $r->cashed_on?->format('d/m/Y') ?? '', $r->author?->display_name, $r->files_count, $r->notes])
                ->push(['', 'Cotisations des adhérents encaissées (total, saison ' . $season . ')', '', $e(Treasury::membershipCashed($season)), 'Cotisations', 'Encaissée', '', '', 'automatique', '', '']),
            'recettes-' . $season . '.csv'
        );
    }

    public function pdf(Request $request)
    {
        $season = Treasury::season($request);
        $list = Receipt::with('category')->whereBetween('date', Treasury::range($season))->orderBy('date')->get();
        $counted = $list->where('status', '!=', 'annulee');
        $targets = ReceiptTarget::where('season', $season)->pluck('amount_cents', 'receipt_category_id');

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('committee.receipts.pdf', [
            'season' => $season,
            'list' => $list,
            'byCategory' => ReceiptCategory::ordered()->get()->map(fn ($c) => ['category' => $c, 'target' => (int) ($targets[$c->id] ?? 0),
                'cashed' => $counted->where('receipt_category_id', $c->id)->where('status', 'encaissee')->sum('amount_cents'),
                'expected' => $counted->where('receipt_category_id', $c->id)->where('status', 'attendue')->sum('amount_cents')])
                ->filter(fn ($r) => $r['cashed'] || $r['expected'] || $r['target'])->values(),
            'membership' => Treasury::membershipCashed($season),
            'cashed' => $counted->where('status', 'encaissee')->sum('amount_cents'),
            'expected' => $counted->where('status', 'attendue')->sum('amount_cents'),
        ])->setPaper('a4', 'landscape')->download('recettes-' . $season . '.pdf');
    }

    // ------------------------------------------------------------ catégories (admin)

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']]);
        ReceiptCategory::create(['name' => $data['name'], 'color' => $data['color'] ?? '#157a5a', 'sort_order' => (int) ReceiptCategory::max('sort_order') + 1, 'is_active' => true]);

        return back()->with('success', 'Catégorie ajoutée.');
    }

    public function updateCategory(Request $request, ReceiptCategory $category): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']]);
        $category->update(['name' => $data['name'], 'is_active' => $request->boolean('is_active')] + (! empty($data['color']) ? ['color' => $data['color']] : []));

        return back()->with('success', 'Modification enregistrée.');
    }

    public function destroyCategory(Request $request, ReceiptCategory $category): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        if (Receipt::where('receipt_category_id', $category->id)->exists()) {
            $category->update(['is_active' => false]);

            return back()->with('success', 'Déjà utilisée par des recettes : désactivée au lieu d\'être supprimée.');
        }
        $category->delete();

        return back()->with('success', 'Catégorie supprimée.');
    }

    // ------------------------------------------------------------ outils

    private function form(Receipt $receipt): View
    {
        return view('committee.receipts.form', [
            'r' => $receipt,
            'categories' => ReceiptCategory::ordered()->get()->filter(fn ($c) => $c->is_active || $c->id === $receipt->receipt_category_id),
            'competitions' => Competition::whereBetween('starts_on', [today()->subYear(), today()->addMonths(6)])->orderByDesc('starts_on')->get(['id', 'title', 'starts_on']),
            'projects' => CommitteeProject::orderByDesc('created_at')->limit(50)->get(['id', 'title']),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:' . today()->addYear()->toDateString()],
            'label' => ['required', 'string', 'max:200'],
            'payer' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'regex:/^\d{1,7}([.,]\d{1,2})?$/'],
            'receipt_category_id' => ['required', 'integer', 'exists:receipt_categories,id'],
            'payment_method' => ['nullable', Rule::in(array_keys(Receipt::PAYMENT_METHODS))],
            'competition_id' => ['nullable', 'integer', 'exists:competitions,id'],
            'committee_project_id' => ['nullable', 'integer', 'exists:committee_projects,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] + Treasury::fileRules(), Treasury::fileMessages());
        $cents = Treasury::cents($data['amount']);
        unset($data['files'], $data['amount']);

        return $data + ['amount_cents' => $cents];
    }
}
