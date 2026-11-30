<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeDecision;
use App\Models\CommitteeMember;
use App\Models\CommitteePoll;
use App\Models\CommitteePollVote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Votes en ligne du comité, nominatifs.
 * Pendant le vote : on voit qui a voté (pas quoi) et on peut changer son vote. À la clôture : résultat et vote de chacun.
 */
class PollController extends Controller
{
    public const DEFAULT_OPTIONS = ['Pour', 'Contre', 'Abstention'];

    public function index(Request $request): View
    {
        return view('committee.work.polls.index', [
            'open' => CommitteePoll::open()->withCount('votes')->with(['votes' => fn ($q) => $q->where('user_id', $request->user()->id)])->orderBy('closes_at')->get(),
            'closed' => CommitteePoll::where('closes_at', '<=', now())->withCount('votes')->with('decision')->orderByDesc('closes_at')->paginate(20),
            'members' => CommitteeMember::activeUsers()->count(),
        ]);
    }

    public function create(): View
    {
        return view('committee.work.polls.create', ['defaults' => self::DEFAULT_OPTIONS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:5000'],
            'options' => ['required', 'array'],
            'options.*' => ['nullable', 'string', 'max:100'],
            'closes_at' => ['required', 'date', 'after:now'],
        ], ['closes_at.after' => 'La date de clôture doit être dans le futur.']);

        $options = collect($data['options'])->map(fn ($o) => trim((string) $o))->filter()->unique()->values()->all();
        if (count($options) < 2) {
            return back()->withInput()->withErrors(['options' => 'Indiquez au moins deux réponses possibles.']);
        }

        $poll = CommitteePoll::create(['question' => $data['question'], 'details' => $data['details'] ?? null, 'options' => $options,
            'closes_at' => $data['closes_at'], 'created_by' => $request->user()->id]);

        return redirect()->route('committee.polls.show', $poll)->with('success', 'Vote ouvert jusqu\'au ' . $poll->closes_at->format('d/m/Y à H:i') . '.');
    }

    public function show(Request $request, CommitteePoll $poll): View
    {
        $poll->load(['votes.user', 'decision', 'author']);
        $members = CommitteeMember::activeUsers();

        return view('committee.work.polls.show', [
            'poll' => $poll,
            'mine' => $poll->votes->firstWhere('user_id', $request->user()->id),
            'members' => $members,
            'voted' => $poll->votes->pluck('user_id'),
            'results' => $poll->isOpen() ? null : $poll->results(),
        ]);
    }

    public function vote(Request $request, CommitteePoll $poll): RedirectResponse
    {
        if (! $poll->isOpen()) {
            return back()->with('error', 'Ce vote est clos.');
        }
        $data = $request->validate(['option' => ['required', 'integer', 'min:0', 'max:' . (count($poll->options) - 1)]]);

        CommitteePollVote::updateOrCreate(['committee_poll_id' => $poll->id, 'user_id' => $request->user()->id], ['option' => $data['option']]);

        return back()->with('success', 'Votre vote « ' . $poll->options[$data['option']] . ' » est enregistré. Vous pouvez le changer jusqu\'à la clôture.');
    }

    public function close(CommitteePoll $poll): RedirectResponse
    {
        if ($poll->isOpen()) {
            $poll->update(['closes_at' => now()]);
        }

        return back()->with('success', 'Vote clos.');
    }

    /** Inscrit le résultat d'un vote clos au registre des décisions. */
    public function toDecision(Request $request, CommitteePoll $poll): RedirectResponse
    {
        if ($poll->isOpen() || $poll->committee_decision_id) {
            return back();
        }
        $results = collect($poll->results());
        $count = fn (string $label) => optional($results->first(fn ($r) => mb_strtolower($r['label']) === mb_strtolower($label)))['count'];
        $standard = collect($poll->options)->map(fn ($o) => mb_strtolower($o))->diff(['pour', 'contre', 'abstention'])->isEmpty();

        $details = "Vote en ligne clos le " . $poll->closes_at->format('d/m/Y à H:i') . ".\n"
            . $results->map(fn ($r) => "- {$r['label']} : {$r['count']}" . ($r['voters'] ? ' (' . implode(', ', $r['voters']) . ')' : ''))->implode("\n");

        $decision = CommitteeDecision::create([
            'decided_on' => $poll->closes_at->toDateString(),
            'title' => $poll->question,
            'details' => trim(($poll->details ? $poll->details . "\n\n" : '') . $details),
            'votes_for' => $standard ? (int) $count('Pour') : null,
            'votes_against' => $standard ? (int) $count('Contre') : null,
            'votes_abstain' => $standard ? (int) $count('Abstention') : null,
            'result' => $standard ? ((int) $count('Pour') > (int) $count('Contre') ? 'adopted' : 'rejected') : 'info',
            'created_by' => $request->user()->id,
        ]);
        $poll->update(['committee_decision_id' => $decision->id]);

        return back()->with('success', 'Résultat inscrit au registre des décisions.');
    }

    public function destroy(CommitteePoll $poll): RedirectResponse
    {
        $poll->delete();

        return redirect()->route('committee.polls.index')->with('success', 'Vote supprimé.');
    }
}
