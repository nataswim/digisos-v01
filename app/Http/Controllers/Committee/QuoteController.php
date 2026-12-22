<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeProject;
use App\Models\Competition;
use App\Models\Quote;
use App\Models\Spending;
use App\Models\SpendingCategory;
use App\Models\SpendingLog;
use App\Models\SpendingType;
use App\Models\TreasuryFile;
use App\Models\TreasuryLog;
use App\Support\Treasury;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Devis (tout le comité directeur) :
 *  - chaque membre ajoute un devis reçu (fournisseur, montant, validité, PDF), éventuellement rattaché à un « besoin »
 *    pour comparer plusieurs devis ;
 *  - accepter / refuser : président·e, trésorier·e, trésorier·e adjoint·e ou admin ; accepter un devis refuse les autres
 *    devis du même besoin ;
 *  - un devis accepté peut être « transformé en dépense » (pré-remplie, PDF copiés), qui suit ensuite le circuit des dépenses.
 */
class QuoteController extends Controller
{
    private const K = Quote::KIND;

    public function index(Request $request): View
    {
        $season = Treasury::season($request);
        $f = [
            'statut' => in_array($request->query('statut'), ['a_decider', 'expire', 'accepte', 'refuse'], true) ? $request->query('statut') : null,
            'categorie' => $request->integer('categorie') ?: null,
            'q' => trim((string) $request->query('q', '')),
        ];

        $all = Quote::with(['category', 'author', 'spending:id,status'])->withCount('files')->whereBetween('date', Treasury::range($season))
            ->orderByDesc('date')->orderByDesc('id')->get();
        $list = $all
            ->when($f['statut'] === 'expire', fn ($c) => $c->filter->is_expired)
            ->when($f['statut'] === 'a_decider', fn ($c) => $c->where('status', 'a_decider')->reject->is_expired)
            ->when(in_array($f['statut'], ['accepte', 'refuse'], true), fn ($c) => $c->where('status', $f['statut']))
            ->when($f['categorie'], fn ($c, $v) => $c->where('spending_category_id', $v))
            ->when($f['q'] !== '', fn ($c) => $c->filter(fn ($q) => Str::contains(Str::lower(Str::ascii($q->label . ' ' . $q->supplier . ' ' . $q->need)), Str::lower(Str::ascii($f['q'])))))
            ->values();

        $pending = $all->where('status', 'a_decider')->reject->is_expired;

        return view('committee.quotes.index', [
            'season' => $season,
            'seasons' => Treasury::seasons($season, Quote::min('date')),
            'filters' => $f,
            // Devis d'un même besoin regroupés (comparaison), puis devis seuls
            'groups' => $list->groupBy(fn ($q) => $q->need ? Str::lower(trim($q->need)) : '#' . $q->id),
            'count' => $list->count(),
            'totals' => [
                'pending' => $pending->count(),
                'pendingAmount' => $pending->sum('amount_cents'),
                'expiring' => $pending->filter(fn ($q) => $q->valid_until && $q->valid_until->lte(today()->addDays(15)))->count(),
                'accepted' => $all->where('status', 'accepte')->sum('amount_cents'),
                'toConvert' => $all->where('status', 'accepte')->whereNull('spending_id')->count(),
                'expired' => $all->filter->is_expired->count(),
            ],
            'categories' => SpendingCategory::ordered()->get(),
            'canDecide' => Quote::canDecide($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new Quote(['date' => today(), 'valid_until' => today()->addMonth(), 'need' => $request->query('besoin')]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $quote = DB::transaction(function () use ($request, $data) {
            $q = Quote::create($data + ['status' => 'a_decider', 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);
            TreasuryLog::add(self::K, $q->id, 'create', $q->supplier . ' · ' . Treasury::money($q->amount_cents));

            return $q;
        });
        Treasury::storeFiles($request, self::K, $quote->id);

        return redirect()->route('committee.treasury.quotes.show', $quote)->with('success', 'Devis ajouté. Le bureau (président·e, trésorier·e) pourra l\'accepter ou le refuser.');
    }

    public function show(Quote $quote, Request $request): View
    {
        $quote->load(['category', 'files.uploader', 'logs.user', 'author', 'decider', 'spending', 'competition', 'project']);

        return view('committee.quotes.show', [
            'q' => $quote,
            'others' => $quote->need
                ? Quote::where('id', '!=', $quote->id)->whereRaw('LOWER(need) = ?', [Str::lower(trim($quote->need))])->orderBy('amount_cents')->get()
                : collect(),
            'canEdit' => $quote->canEdit($request->user()),
            'canDecide' => Quote::canDecide($request->user()),
            'isAdmin' => $request->user()->hasRole('admin'),
        ]);
    }

    public function edit(Quote $quote, Request $request): View|RedirectResponse
    {
        if (! $quote->canEdit($request->user())) {
            return redirect()->route('committee.treasury.quotes.show', $quote)->with('error', 'Ce devis ne peut plus être modifié (une décision a été prise, ou vous n\'en êtes pas l\'auteur).');
        }

        return $this->form($quote);
    }

    public function update(Request $request, Quote $quote): RedirectResponse
    {
        abort_unless($quote->canEdit($request->user()), 403);
        $before = $quote->amount_cents;
        $quote->update($this->validated($request) + ['updated_by' => $request->user()->id]);
        TreasuryLog::add(self::K, $quote->id, 'update', $before !== $quote->amount_cents
            ? 'Montant ' . Treasury::money($before) . ' → ' . Treasury::money($quote->amount_cents) : null);
        Treasury::storeFiles($request, self::K, $quote->id);

        return redirect()->route('committee.treasury.quotes.show', $quote)->with('success', 'Devis modifié.');
    }

    public function destroy(Request $request, Quote $quote): RedirectResponse
    {
        abort_unless($quote->canEdit($request->user()) && ! $quote->spending_id, 403);
        Treasury::deleteFiles($quote->files);
        TreasuryLog::add(self::K, $quote->id, 'delete', $quote->supplier . ' · ' . Treasury::money($quote->amount_cents));
        $quote->delete();

        return redirect()->route('committee.treasury.quotes.index')->with('success', 'Devis supprimé.');
    }

    /** Accepter / refuser (bureau ou admin) ; remettre « à décider » (admin, si pas encore transformé en dépense). */
    public function decide(Request $request, Quote $quote): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:accept,refuse,reopen'],
            'refusal_reason' => ['required_if:decision,refuse', 'nullable', 'string', 'max:300'],
        ], ['refusal_reason.required_if' => 'Indiquez le motif du refus.']);
        $user = $request->user();

        if ($data['decision'] === 'reopen') {
            abort_unless($user->hasRole('admin') && $quote->status !== 'a_decider' && ! $quote->spending_id, 403);
            $quote->update(['status' => 'a_decider', 'decided_by' => null, 'decided_at' => null, 'refusal_reason' => null]);
            TreasuryLog::add(self::K, $quote->id, 'reopen');

            return back()->with('success', 'Devis remis « à décider ».');
        }

        abort_unless(Quote::canDecide($user) && $quote->status === 'a_decider', 403);

        if ($data['decision'] === 'refuse') {
            $quote->update(['status' => 'refuse', 'decided_by' => $user->id, 'decided_at' => now(), 'refusal_reason' => $data['refusal_reason']]);
            TreasuryLog::add(self::K, $quote->id, 'refuse', $data['refusal_reason']);

            return back()->with('success', 'Devis refusé.');
        }

        if ($quote->is_expired) {
            return back()->with('error', 'Ce devis a expiré le ' . $quote->valid_until->format('d/m/Y') . ' : demandez un devis à jour au fournisseur (ou modifiez la date de validité).');
        }

        $others = 0;
        DB::transaction(function () use ($quote, $user, &$others) {
            $quote->update(['status' => 'accepte', 'decided_by' => $user->id, 'decided_at' => now(), 'refusal_reason' => null]);
            TreasuryLog::add(self::K, $quote->id, 'accept');
            if ($quote->need) {
                $reason = 'Autre devis retenu : ' . $quote->supplier . ' (' . Treasury::money($quote->amount_cents) . ')';
                Quote::where('id', '!=', $quote->id)->where('status', 'a_decider')->whereRaw('LOWER(need) = ?', [Str::lower(trim($quote->need))])
                    ->get()->each(function (Quote $o) use ($user, $reason, &$others) {
                        $o->update(['status' => 'refuse', 'decided_by' => $user->id, 'decided_at' => now(), 'refusal_reason' => $reason]);
                        TreasuryLog::add(self::K, $o->id, 'refuse', $reason);
                        $others++;
                    });
            }
        });

        return back()->with('success', 'Devis accepté.' . ($others ? " {$others} autre(s) devis du même besoin refusé(s)." : '') . ' Vous pouvez maintenant le transformer en dépense.');
    }

    /** Devis accepté → dépense « à valider », pré-remplie, avec les PDF du devis. */
    public function convert(Request $request, Quote $quote): RedirectResponse
    {
        abort_unless($quote->status === 'accepte', 403);
        if ($quote->spending_id) {
            return redirect()->route('committee.spending.show', $quote->spending_id);
        }
        $user = $request->user();

        $spending = DB::transaction(function () use ($quote, $user) {
            $type = SpendingType::where('is_active', true)->where('name', 'like', 'Facture%')->first() ?? SpendingType::ordered()->firstOrFail();
            $s = Spending::create([
                'date' => today(), 'label' => $quote->label, 'supplier' => $quote->supplier, 'amount_cents' => $quote->amount_cents,
                'spending_type_id' => $type->id, 'spending_category_id' => $quote->spending_category_id,
                'competition_id' => $quote->competition_id, 'committee_project_id' => $quote->committee_project_id,
                'notes' => trim('Devis accepté le ' . $quote->decided_at?->format('d/m/Y') . ' (devis du ' . $quote->date->format('d/m/Y') . ').' . ($quote->notes ? "\n" . $quote->notes : '')),
                'status' => 'a_valider', 'created_by' => $user->id, 'updated_by' => $user->id,
            ]);
            SpendingLog::add($s, 'create', 'Depuis le devis ' . $quote->supplier . ' · ' . Spending::money($s->amount_cents));
            foreach ($quote->files as $file) {
                if (! Storage::disk(Treasury::DISK)->exists($file->path)) {
                    continue;
                }
                $path = 'spendings/' . $s->id . '/' . Str::random(40) . '.pdf';
                Storage::disk(Treasury::DISK)->copy($file->path, $path);
                $s->files()->create(['path' => $path, 'original_name' => $file->original_name, 'size' => $file->size, 'uploaded_by' => $user->id]);
            }
            $quote->update(['spending_id' => $s->id]);
            TreasuryLog::add(self::K, $quote->id, 'convert', 'Dépense n° ' . $s->id);

            return $s;
        });

        return redirect()->route('committee.spending.show', $spending)->with('success', 'Dépense créée à partir du devis : complétez-la (facture) puis faites-la valider.');
    }

    public function file(Quote $quote, TreasuryFile $file): StreamedResponse
    {
        return Treasury::fileResponse($file, self::K, $quote->id);
    }

    public function destroyFile(Request $request, Quote $quote, TreasuryFile $file): RedirectResponse
    {
        abort_unless($file->subject_type === self::K && $file->subject_id === $quote->id && $quote->canEdit($request->user()), 403);
        TreasuryLog::add(self::K, $quote->id, 'file_delete', $file->original_name);
        Treasury::deleteFiles(collect([$file]));

        return back()->with('success', 'Fichier retiré.');
    }

    public function csv(Request $request)
    {
        $season = Treasury::season($request);
        $list = Quote::with(['category', 'author', 'decider'])->whereBetween('date', Treasury::range($season))->orderBy('date')->get();
        $e = fn ($c) => number_format(((int) $c) / 100, 2, ',', '');

        return Treasury::csv(
            ['Reçu le', 'Objet', 'Fournisseur', 'Besoin', 'Montant', 'Catégorie', 'Valable jusqu\'au', 'Statut', 'Décision par', 'Motif du refus', 'Dépense', 'Ajouté par'],
            $list->map(fn ($q) => [$q->date->format('d/m/Y'), $q->label, $q->supplier, $q->need, $e($q->amount_cents), $q->category?->name,
                $q->valid_until?->format('d/m/Y') ?? '', $q->status_label, $q->decider?->display_name, $q->refusal_reason, $q->spending_id ? 'n° ' . $q->spending_id : '', $q->author?->display_name]),
            'devis-' . $season . '.csv'
        );
    }

    // ------------------------------------------------------------ outils

    private function form(Quote $quote): View
    {
        return view('committee.quotes.form', [
            'q' => $quote,
            'categories' => SpendingCategory::ordered()->get()->filter(fn ($c) => $c->is_active || $c->id === $quote->spending_category_id),
            'needs' => Quote::whereNotNull('need')->where('date', '>=', today()->subYear())->distinct()->orderBy('need')->pluck('need'),
            'competitions' => Competition::whereBetween('starts_on', [today()->subYear(), today()->addMonths(6)])->orderByDesc('starts_on')->get(['id', 'title', 'starts_on']),
            'projects' => CommitteeProject::orderByDesc('created_at')->limit(50)->get(['id', 'title']),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:' . today()->toDateString()],
            'label' => ['required', 'string', 'max:200'],
            'supplier' => ['required', 'string', 'max:120'],
            'need' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'regex:/^\d{1,7}([.,]\d{1,2})?$/'],
            'spending_category_id' => ['required', 'integer', 'exists:spending_categories,id'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:date'],
            'competition_id' => ['nullable', 'integer', 'exists:competitions,id'],
            'committee_project_id' => ['nullable', 'integer', 'exists:committee_projects,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] + Treasury::fileRules(), Treasury::fileMessages() + ['valid_until.after_or_equal' => 'La date de validité doit suivre la date du devis.']);
        $cents = Treasury::cents($data['amount']);
        unset($data['files'], $data['amount']);
        $data['need'] = isset($data['need']) ? (trim($data['need']) ?: null) : null;

        return $data + ['amount_cents' => $cents];
    }
}
