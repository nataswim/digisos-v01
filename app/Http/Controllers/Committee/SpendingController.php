<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeProject;
use App\Models\Competition;
use App\Models\Membership;
use App\Models\Spending;
use App\Models\SpendingBudget;
use App\Models\SpendingCategory;
use App\Models\SpendingFile;
use App\Models\SpendingLog;
use App\Models\SpendingType;
use App\Models\User;
use App\Services\CommitteeReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dépenses du club (tout le comité directeur) :
 *  - chaque membre ajoute des dépenses avec des justificatifs PDF privés ;
 *  - un autre membre du comité valide ou refuse ; puis « payée le » ;
 *  - tout le comité voit toutes les dépenses et leurs justificatifs ; chaque ouverture est enregistrée ;
 *  - budget par catégorie et par saison (président·e, trésorier·e, admin) ; types et catégories : admin.
 */
class SpendingController extends Controller
{
    private const DISK = 'local';            // storage/app/private

    public const BUDGET_FUNCTIONS = ['president', 'tresorier', 'tresorier_adjoint'];

    public function index(Request $request): View
    {
        $season = CommitteeReport::isValid($request->query('saison')) ? $request->query('saison') : Membership::currentSeason();
        [$from, $to] = $this->range($season);
        $f = [
            'mois' => preg_match('/^\d{4}-\d{2}$/', (string) $request->query('mois')) ? $request->query('mois') : null,
            'type' => $request->integer('type') ?: null,
            'categorie' => $request->integer('categorie') ?: null,
            'statut' => array_key_exists((string) $request->query('statut'), Spending::STATUSES) ? $request->query('statut') : null,
            'auteur' => $request->integer('auteur') ?: null,
            'q' => trim((string) $request->query('q', '')),
        ];

        $all = Spending::with(['type', 'category', 'author', 'files:id,spending_id'])->whereBetween('date', [$from, $to])->orderByDesc('date')->orderByDesc('id')->get();
        $list = $all
            ->when($f['mois'], fn ($c, $m) => $c->filter(fn ($s) => $s->date->format('Y-m') === $m))
            ->when($f['type'], fn ($c, $v) => $c->where('spending_type_id', $v))
            ->when($f['categorie'], fn ($c, $v) => $c->where('spending_category_id', $v))
            ->when($f['statut'], fn ($c, $v) => $c->where('status', $v))
            ->when($f['auteur'], fn ($c, $v) => $c->where('created_by', $v))
            ->when($f['q'] !== '', fn ($c) => $c->filter(fn ($s) => Str::contains(Str::lower(Str::ascii($s->label . ' ' . $s->supplier)), Str::lower(Str::ascii($f['q'])))))
            ->values();

        // Budget : dépenses non refusées de la saison, par catégorie
        $counted = $all->where('status', '!=', 'refusee');
        $budgets = SpendingBudget::where('season', $season)->pluck('amount_cents', 'spending_category_id');
        $categories = SpendingCategory::ordered()->get();
        $byCategory = $categories->map(fn ($c) => [
            'category' => $c,
            'budget' => (int) ($budgets[$c->id] ?? 0),
            'spent' => $counted->where('spending_category_id', $c->id)->sum('amount_cents'),
            'count' => $counted->where('spending_category_id', $c->id)->count(),
        ])->filter(fn ($r) => $r['category']->is_active || $r['spent'] || $r['budget'])->values();

        return view('committee.spendings.index', [
            'competitionFees' => app(CommitteeReport::class)->swimmers($season)['summary'],
            'season' => $season,
            'seasons' => $this->seasons($season),
            'months' => $this->months($season),
            'filters' => $f,
            'list' => $list,
            'byCategory' => $byCategory,
            'totals' => [
                'total' => $counted->sum('amount_cents'),
                'budget' => $budgets->sum(),
                'toReview' => $all->where('status', 'a_valider')->count(),
                'toPay' => $all->where('status', 'validee')->sum('amount_cents'),
                'paid' => $all->where('status', 'payee')->sum('amount_cents'),
                'listed' => $list->where('status', '!=', 'refusee')->sum('amount_cents'),
            ],
            'byMonth' => $counted->groupBy(fn ($s) => $s->date->format('Y-m'))->map->sum('amount_cents')->sortKeys(),
            'types' => SpendingType::ordered()->get(),
            'categories' => $categories,
            'authors' => User::whereIn('id', $all->pluck('created_by')->filter()->unique())->orderBy('last_name')->get(),
            'canBudget' => $this->canBudget($request->user()),
            'isAdmin' => $request->user()->hasRole('admin'),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new Spending(['date' => today()]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);
        $spending = DB::transaction(function () use ($request, $data) {
            $s = Spending::create($data + ['status' => 'a_valider', 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);
            SpendingLog::add($s, 'create', $s->label . ' · ' . Spending::money($s->amount_cents));

            return $s;
        });
        $this->storeFiles($request, $spending);

        return redirect()->route('committee.spending.show', $spending)->with('success', 'Dépense ajoutée. Un autre membre du comité pourra la valider.');
    }

    public function show(Spending $spending, Request $request): View
    {
        return view('committee.spendings.show', [
            's' => $spending->load(['type', 'category', 'files.uploader', 'logs.user', 'author', 'validator', 'competition', 'project']),
            'quote' => \App\Models\Quote::where('spending_id', $spending->id)->first(),
            'canEdit' => $spending->canEdit($request->user()),
            'canReview' => $spending->canReview($request->user()),
            'isAdmin' => $request->user()->hasRole('admin'),
        ]);
    }

    public function edit(Spending $spending, Request $request): View|RedirectResponse
    {
        if (! $spending->canEdit($request->user())) {
            return redirect()->route('committee.spending.show', $spending)->with('error', 'Cette dépense ne peut plus être modifiée (elle est validée ou payée, ou vous n\'en êtes pas l\'auteur).');
        }

        return $this->form($spending);
    }

    public function update(Request $request, Spending $spending): RedirectResponse
    {
        abort_unless($spending->canEdit($request->user()), 403);
        $data = $this->validated($request, false);
        $before = $spending->only(['date', 'label', 'amount_cents', 'spending_category_id']);
        // Une dépense refusée puis corrigée repasse à valider
        $reopen = $spending->status === 'refusee';
        $spending->update($data + ['updated_by' => $request->user()->id] + ($reopen ? ['status' => 'a_valider', 'refusal_reason' => null, 'validated_by' => null, 'validated_at' => null] : []));
        SpendingLog::add($spending, 'update', $before['amount_cents'] !== $spending->amount_cents
            ? 'Montant ' . Spending::money($before['amount_cents']) . ' → ' . Spending::money($spending->amount_cents) : null);
        if ($reopen) {
            SpendingLog::add($spending, 'reopen');
        }
        $this->storeFiles($request, $spending);

        return redirect()->route('committee.spending.show', $spending)->with('success', 'Dépense modifiée.' . ($reopen ? ' Elle repasse « à valider ».' : ''));
    }

    public function destroy(Request $request, Spending $spending): RedirectResponse
    {
        abort_unless($spending->canEdit($request->user()), 403);
        foreach ($spending->files as $file) {
            Storage::disk(self::DISK)->delete($file->path);
        }
        SpendingLog::add(null, 'delete', $spending->label . ' · ' . Spending::money($spending->amount_cents) . ' du ' . $spending->date->format('d/m/Y'), $spending->id);
        $spending->delete();

        return redirect()->route('committee.spending.index')->with('success', 'Dépense supprimée.');
    }

    /** Valider ou refuser (un autre membre du comité que l'auteur). */
    public function review(Request $request, Spending $spending): RedirectResponse
    {
        abort_unless($spending->canReview($request->user()), 403);
        $data = $request->validate([
            'decision' => ['required', 'in:validate,refuse'],
            'refusal_reason' => ['required_if:decision,refuse', 'nullable', 'string', 'max:300'],
        ], ['refusal_reason.required_if' => 'Indiquez le motif du refus.']);

        if ($data['decision'] === 'validate') {
            if ($spending->files()->doesntExist()) {
                return back()->with('error', 'Ajoutez au moins un justificatif PDF avant de valider cette dépense.');
            }
            $spending->update(['status' => 'validee', 'validated_by' => $request->user()->id, 'validated_at' => now(), 'refusal_reason' => null]);
            SpendingLog::add($spending, 'validate');

            return back()->with('success', 'Dépense validée.');
        }

        $spending->update(['status' => 'refusee', 'validated_by' => $request->user()->id, 'validated_at' => now(), 'refusal_reason' => $data['refusal_reason']]);
        SpendingLog::add($spending, 'refuse', $data['refusal_reason']);

        return back()->with('success', 'Dépense refusée.');
    }

    /** Payée le … (dépense validée), ou annulation du paiement. */
    public function pay(Request $request, Spending $spending): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:pay,unpay'],
            'paid_on' => ['required_if:action,pay', 'nullable', 'date'],
            'payment_method' => ['nullable', Rule::in(array_keys(Spending::PAYMENT_METHODS))],
        ], ['paid_on.required_if' => 'Indiquez la date du paiement.']);

        if ($data['action'] === 'pay') {
            abort_unless($spending->status === 'validee', 403);
            $spending->update(['status' => 'payee', 'paid_on' => $data['paid_on'], 'paid_by' => $request->user()->id,
                'payment_method' => $data['payment_method'] ?? $spending->payment_method]);
            SpendingLog::add($spending, 'pay', 'le ' . Carbon::parse($data['paid_on'])->format('d/m/Y'));

            return back()->with('success', 'Dépense marquée payée.');
        }

        abort_unless($spending->status === 'payee' && $request->user()->hasRole('admin'), 403);
        $spending->update(['status' => 'validee', 'paid_on' => null, 'paid_by' => null]);
        SpendingLog::add($spending, 'unpay');

        return back()->with('success', 'Paiement annulé : la dépense est de nouveau « validée ».');
    }

    /** Ouverture d'un justificatif : membres du comité seulement (middleware), enregistrée dans le journal. */
    public function file(Spending $spending, SpendingFile $file): StreamedResponse
    {
        abort_unless($file->spending_id === $spending->id && Storage::disk(self::DISK)->exists($file->path), 404);
        SpendingLog::add($spending, 'file_open', $file->original_name);

        return Storage::disk(self::DISK)->response($file->path, Str::slug(pathinfo($file->original_name, PATHINFO_FILENAME)) . '.pdf', [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroyFile(Request $request, Spending $spending, SpendingFile $file): RedirectResponse
    {
        abort_unless($file->spending_id === $spending->id && $spending->canEdit($request->user()), 403);
        Storage::disk(self::DISK)->delete($file->path);
        SpendingLog::add($spending, 'file_delete', $file->original_name);
        $file->delete();

        return back()->with('success', 'Justificatif retiré.');
    }

    public function budgets(Request $request): RedirectResponse
    {
        abort_unless($this->canBudget($request->user()), 403);
        $data = $request->validate([
            'season' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'budgets' => ['nullable', 'array'],
            'budgets.*' => ['nullable', 'regex:/^\d{1,7}([.,]\d{1,2})?$/'],
        ], ['budgets.*.regex' => 'Budget : un montant en euros, par ex. 1500 ou 1500,50.']);

        foreach ($data['budgets'] ?? [] as $categoryId => $amount) {
            if (! SpendingCategory::whereKey($categoryId)->exists()) {
                continue;
            }
            SpendingBudget::updateOrCreate(['season' => $data['season'], 'spending_category_id' => $categoryId],
                ['amount_cents' => (int) round((float) str_replace(',', '.', (string) $amount) * 100)]);
        }

        return back()->with('success', 'Budget de la saison ' . $data['season'] . ' enregistré.');
    }

    public function csv(Request $request)
    {
        $season = CommitteeReport::isValid($request->query('saison')) ? $request->query('saison') : Membership::currentSeason();
        $list = Spending::with(['type', 'category', 'author', 'validator', 'files:id,spending_id'])->whereBetween('date', $this->range($season))->orderBy('date')->get();
        $e = fn ($c) => number_format(((int) $c) / 100, 2, ',', '');
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Date', 'Libellé', 'Fournisseur', 'Montant', 'Type', 'Catégorie', 'Statut', 'Moyen de paiement', 'Payée le', 'Ajoutée par', 'Validée par', 'Justificatifs', 'Notes'], ';');
        foreach ($list as $s) {
            fputcsv($out, [$s->date->format('d/m/Y'), $s->label, $s->supplier, $e($s->amount_cents), $s->type?->name, $s->category?->name, $s->status_label,
                Spending::PAYMENT_METHODS[$s->payment_method] ?? '', $s->paid_on?->format('d/m/Y') ?? '', $s->author?->display_name, $s->validator?->display_name,
                $s->files->count(), $s->notes], ';');
        }
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="depenses-' . $season . '.csv"',
        ]);
    }

    public function pdf(Request $request)
    {
        $season = CommitteeReport::isValid($request->query('saison')) ? $request->query('saison') : Membership::currentSeason();
        $list = Spending::with(['type', 'category', 'author', 'files:id,spending_id'])->whereBetween('date', $this->range($season))->orderBy('date')->get();
        $counted = $list->where('status', '!=', 'refusee');
        $budgets = SpendingBudget::where('season', $season)->pluck('amount_cents', 'spending_category_id');

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('committee.spendings.pdf', [
            'season' => $season,
            'list' => $list,
            'byCategory' => SpendingCategory::ordered()->get()->map(fn ($c) => ['category' => $c, 'budget' => (int) ($budgets[$c->id] ?? 0),
                'spent' => $counted->where('spending_category_id', $c->id)->sum('amount_cents')])->filter(fn ($r) => $r['spent'] || $r['budget'])->values(),
            'total' => $counted->sum('amount_cents'),
        ])->setPaper('a4', 'landscape')->download('depenses-' . $season . '.pdf');
    }

    // ------------------------------------------------------------ types et catégories (admin)

    public function storeSetting(Request $request, string $kind): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $model = $this->settingModel($kind);
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']]);
        $model::create(['name' => $data['name'], 'sort_order' => (int) $model::max('sort_order') + 1, 'is_active' => true]
            + ($kind === 'categorie' ? ['color' => $data['color'] ?? '#2f80b8'] : []));

        return back()->with('success', ($kind === 'categorie' ? 'Catégorie' : 'Type') . ' ajouté(e).');
    }

    public function updateSetting(Request $request, string $kind, int $id): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $item = $this->settingModel($kind)::findOrFail($id);
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'], 'is_active' => ['nullable', 'boolean']]);
        $item->update(['name' => $data['name'], 'is_active' => $request->boolean('is_active')] + ($kind === 'categorie' && ! empty($data['color']) ? ['color' => $data['color']] : []));

        return back()->with('success', 'Modification enregistrée.');
    }

    public function destroySetting(Request $request, string $kind, int $id): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $item = $this->settingModel($kind)::findOrFail($id);
        $column = $kind === 'categorie' ? 'spending_category_id' : 'spending_type_id';
        if (Spending::where($column, $id)->exists()) {
            $item->update(['is_active' => false]);

            return back()->with('success', 'Déjà utilisé(e) par des dépenses : désactivé(e) au lieu d\'être supprimé(e).');
        }
        $item->delete();

        return back()->with('success', 'Supprimé(e).');
    }

    // ------------------------------------------------------------ outils

    private function form(Spending $spending): View
    {
        return view('committee.spendings.form', [
            's' => $spending,
            'types' => SpendingType::ordered()->get()->filter(fn ($t) => $t->is_active || $t->id === $spending->spending_type_id),
            'categories' => SpendingCategory::ordered()->get()->filter(fn ($c) => $c->is_active || $c->id === $spending->spending_category_id),
            'competitions' => Competition::whereBetween('starts_on', [today()->subYear(), today()->addMonths(6)])->orderByDesc('starts_on')->get(['id', 'title', 'starts_on']),
            'projects' => CommitteeProject::orderByDesc('created_at')->limit(50)->get(['id', 'title']),
        ]);
    }

    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:' . today()->addYear()->toDateString()],
            'label' => ['required', 'string', 'max:200'],
            'supplier' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'regex:/^\d{1,7}([.,]\d{1,2})?$/'],
            'spending_type_id' => ['required', 'integer', 'exists:spending_types,id'],
            'spending_category_id' => ['required', 'integer', 'exists:spending_categories,id'],
            'payment_method' => ['nullable', Rule::in(array_keys(Spending::PAYMENT_METHODS))],
            'competition_id' => ['nullable', 'integer', 'exists:competitions,id'],
            'committee_project_id' => ['nullable', 'integer', 'exists:committee_projects,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'files' => ['nullable', 'array', 'max:5'],
            // PDF uniquement : extension ET contenu vérifiés
            'files.*' => ['file', 'max:10240', 'mimes:pdf', 'mimetypes:application/pdf'],
        ], [
            'amount.regex' => 'Montant : en euros, par ex. 45 ou 45,90.',
            'files.*.mimes' => 'Justificatifs : PDF uniquement.',
            'files.*.mimetypes' => 'Justificatifs : PDF uniquement.',
            'files.*.max' => 'Un justificatif ne doit pas dépasser 10 Mo.',
            'files.max' => '5 justificatifs au plus à la fois.',
        ]);
        $cents = (int) round((float) str_replace(',', '.', $data['amount']) * 100);
        if ($cents <= 0) {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Le montant doit être supérieur à 0.']);
        }
        unset($data['files'], $data['amount']);

        return $data + ['amount_cents' => $cents];
    }

    private function storeFiles(Request $request, Spending $spending): void
    {
        foreach ((array) $request->file('files', []) as $upload) {
            // Nom aléatoire, dossier privé : jamais d'adresse publique
            $path = $upload->storeAs('spendings/' . $spending->id, Str::random(40) . '.pdf', self::DISK);
            $spending->files()->create(['path' => $path, 'original_name' => mb_substr($upload->getClientOriginalName(), 0, 200),
                'size' => $upload->getSize(), 'uploaded_by' => $request->user()->id]);
            SpendingLog::add($spending, 'file_add', $upload->getClientOriginalName());
        }
    }

    private function canBudget(User $user): bool
    {
        return $user->hasRole('admin') || in_array($user->committeeMembership?->function, self::BUDGET_FUNCTIONS, true);
    }

    private function settingModel(string $kind): string
    {
        return match ($kind) {
            'type' => SpendingType::class,
            'categorie' => SpendingCategory::class,
            default => abort(404),
        };
    }

    private function range(string $season): array
    {
        return [substr($season, 0, 4) . '-09-01', substr($season, 5, 4) . '-08-31'];
    }

    private function seasons(string $current): Collection
    {
        $list = collect([$current, Membership::currentSeason()]);
        $min = Spending::min('date');
        if ($min) {
            $start = (int) substr(Spending::seasonOf(Carbon::parse($min)), 0, 4);
            foreach (range($start, (int) substr(Membership::currentSeason(), 0, 4)) as $y) {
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
