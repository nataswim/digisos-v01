<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeDecision;
use App\Models\CommitteeMeeting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Registre des décisions du comité : recherche, ajout, modification. */
class DecisionController extends Controller
{
    public static function rules(Request $request, bool $withDate = false): array
    {
        return $request->validate(array_filter([
            'title' => ['required', 'string', 'max:200'],
            'details' => ['nullable', 'string', 'max:10000'],
            'result' => ['required', Rule::in(array_keys(CommitteeDecision::RESULTS))],
            'votes_for' => ['nullable', 'integer', 'min:0', 'max:999'],
            'votes_against' => ['nullable', 'integer', 'min:0', 'max:999'],
            'votes_abstain' => ['nullable', 'integer', 'min:0', 'max:999'],
            'decided_on' => $withDate ? ['required', 'date'] : null,
            'committee_meeting_id' => $withDate ? ['nullable', 'exists:committee_meetings,id'] : null,
        ]));
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $year = $request->integer('annee') ?: null;

        return view('committee.work.decisions.index', [
            'decisions' => CommitteeDecision::with('meeting')
                ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', "%{$q}%")->orWhere('details', 'like', "%{$q}%")))
                ->when($year, fn ($w) => $w->whereYear('decided_on', $year))
                ->orderByDesc('decided_on')->orderByDesc('id')->paginate(30)->withQueryString(),
            'years' => CommitteeDecision::query()->pluck('decided_on')->map(fn ($d) => $d->year)->unique()->sortDesc()->values(),
            'meetings' => CommitteeMeeting::orderByDesc('starts_at')->limit(30)->get(['id', 'title', 'starts_at']),
            'q' => $q,
            'year' => $year,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        CommitteeDecision::create(self::rules($request, true) + ['created_by' => $request->user()->id]);

        return back()->with('success', 'Décision ajoutée au registre.');
    }

    public function edit(CommitteeDecision $decision): View
    {
        return view('committee.work.decisions.edit', [
            'decision' => $decision,
            'meetings' => CommitteeMeeting::orderByDesc('starts_at')->limit(30)->get(['id', 'title', 'starts_at']),
        ]);
    }

    public function update(Request $request, CommitteeDecision $decision): RedirectResponse
    {
        $decision->update(self::rules($request, true));

        return redirect()->route('committee.decisions.index')->with('success', 'Décision modifiée.');
    }

    public function destroy(CommitteeDecision $decision): RedirectResponse
    {
        $decision->delete();

        return back()->with('success', 'Décision supprimée du registre.');
    }
}
