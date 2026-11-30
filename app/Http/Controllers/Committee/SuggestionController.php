<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeSuggestion;
use App\Models\CommitteeSuggestionComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Suggestions et situations critiques du comité : le constat, ce que je propose comme démarche ou amélioration,
 * puis le suivi (statut et commentaires). Dépôt réservé au comité, auteur visible.
 */
class SuggestionController extends Controller
{
    public function index(Request $request): View
    {
        $type = array_key_exists($request->query('type'), CommitteeSuggestion::TYPES) ? $request->query('type') : null;
        $status = $request->query('statut') === 'tous' ? 'tous' : (array_key_exists($request->query('statut'), CommitteeSuggestion::STATUSES) ? $request->query('statut') : 'ouverts');

        return view('committee.work.suggestions.index', [
            'items' => CommitteeSuggestion::with('author')->withCount('comments')
                ->when($type, fn ($q) => $q->where('type', $type))
                ->when($status === 'ouverts', fn ($q) => $q->whereIn('status', ['new', 'study', 'action']))
                ->when(! in_array($status, ['ouverts', 'tous'], true), fn ($q) => $q->where('status', $status))
                ->orderByRaw("case when type = 'critique' and status in ('new','study','action') then 0 else 1 end")
                ->latest()->paginate(30)->withQueryString(),
            'type' => $type,
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        return view('committee.work.suggestions.form', ['item' => new CommitteeSuggestion(['type' => $request->query('type') === 'critique' ? 'critique' : 'suggestion'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $item = CommitteeSuggestion::create($this->validated($request) + ['status' => 'new', 'author_id' => $request->user()->id]);

        return redirect()->route('committee.suggestions.show', $item)->with('success', 'Merci : votre ' . mb_strtolower(CommitteeSuggestion::TYPES[$item->type]) . ' est transmise au comité.');
    }

    public function show(CommitteeSuggestion $suggestion): View
    {
        return view('committee.work.suggestions.show', ['item' => $suggestion->load(['author', 'comments.user'])]);
    }

    public function edit(CommitteeSuggestion $suggestion): View
    {
        return view('committee.work.suggestions.form', ['item' => $suggestion]);
    }

    public function update(Request $request, CommitteeSuggestion $suggestion): RedirectResponse
    {
        $suggestion->update($this->validated($request));

        return redirect()->route('committee.suggestions.show', $suggestion)->with('success', 'Modifications enregistrées.');
    }

    /** Commentaire de suivi, avec changement de statut facultatif. */
    public function comment(Request $request, CommitteeSuggestion $suggestion): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:5000', 'required_without:status'],
            'status' => ['nullable', Rule::in(array_keys(CommitteeSuggestion::STATUSES))],
        ], ['body.required_without' => 'Écrivez un commentaire ou choisissez un nouveau statut.']);

        $change = ($data['status'] ?? null) && $data['status'] !== $suggestion->status ? $data['status'] : null;
        if ($change) {
            $suggestion->update(['status' => $change]);
        }
        if (($data['body'] ?? null) || $change) {
            CommitteeSuggestionComment::create([
                'committee_suggestion_id' => $suggestion->id, 'user_id' => $request->user()->id,
                'body' => $data['body'] ?? '', 'status_change' => $change,
            ]);
        }

        return back()->with('success', 'Suivi enregistré.');
    }

    public function destroy(CommitteeSuggestion $suggestion): RedirectResponse
    {
        $suggestion->delete();

        return redirect()->route('committee.suggestions.index')->with('success', 'Supprimé.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(array_keys(CommitteeSuggestion::TYPES))],
            'title' => ['required', 'string', 'max:200'],
            'finding' => ['required', 'string', 'max:10000'],
            'proposal' => ['nullable', 'string', 'max:10000'],
        ], [
            'finding.required' => 'Décrivez le constat.',
        ]);
    }
}
