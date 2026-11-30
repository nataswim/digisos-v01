<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeAgendaItem;
use App\Models\CommitteeDecision;
use App\Models\CommitteeMeeting;
use App\Models\CommitteeMeetingAttendance;
use App\Models\CommitteeMember;
use App\Models\CommitteeTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Réunions du comité : calendrier, ordre du jour, présences et pouvoirs (quorum), compte rendu,
 * décisions et actions de la réunion. Tous les membres du comité peuvent tout faire.
 */
class MeetingController extends Controller
{
    public function index(): View
    {
        return view('committee.work.meetings.index', [
            'upcoming' => CommitteeMeeting::upcoming()->withCount('agendaItems')->with('attendances')->get(),
            'past' => CommitteeMeeting::where(fn ($q) => $q->where('status', '!=', 'planned')->orWhere('starts_at', '<', now()->subHours(3)))
                ->orderByDesc('starts_at')->withCount(['decisions', 'tasks'])->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('committee.work.meetings.form', ['meeting' => new CommitteeMeeting(['starts_at' => now()->addWeek()->setTime(20, 0)])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $meeting = CommitteeMeeting::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('committee.meetings.show', $meeting)->with('success', 'Réunion créée. Ajoutez les points de l\'ordre du jour.');
    }

    public function show(Request $request, CommitteeMeeting $meeting): View
    {
        $meeting->load(['agendaItems.proposer', 'attendances.user', 'attendances.proxy', 'decisions', 'tasks.assignee', 'author']);
        $members = CommitteeMember::activeUsers();

        return view('committee.work.meetings.show', [
            'meeting' => $meeting,
            'members' => $members,
            'attendances' => $meeting->attendances->keyBy('user_id'),
            'quorum' => $meeting->quorum(),
            'mine' => $meeting->attendances->firstWhere('user_id', $request->user()->id),
        ]);
    }

    public function edit(CommitteeMeeting $meeting): View
    {
        return view('committee.work.meetings.form', ['meeting' => $meeting]);
    }

    public function update(Request $request, CommitteeMeeting $meeting): RedirectResponse
    {
        $meeting->update($this->validated($request));

        return redirect()->route('committee.meetings.show', $meeting)->with('success', 'Réunion mise à jour.');
    }

    public function destroy(CommitteeMeeting $meeting): RedirectResponse
    {
        $meeting->delete();

        return redirect()->route('committee.meetings.index')->with('success', 'Réunion supprimée (les décisions et actions liées sont conservées).');
    }

    /** Présence d'un membre (le sien ou celui d'un autre membre, tous peuvent saisir). */
    public function attendance(Request $request, CommitteeMeeting $meeting): RedirectResponse
    {
        $members = CommitteeMember::activeUsers()->pluck('id')->all();
        $data = $request->validate([
            'user_id' => ['required', Rule::in($members)],
            'status' => ['required', Rule::in(array_keys(CommitteeMeeting::ATTENDANCE))],
            'proxy_user_id' => ['nullable', Rule::in($members), 'different:user_id'],
        ], ['proxy_user_id.different' => 'On ne peut pas se donner pouvoir à soi-même.']);

        if ($data['status'] === '') {
            return back();
        }

        CommitteeMeetingAttendance::updateOrCreate(
            ['committee_meeting_id' => $meeting->id, 'user_id' => $data['user_id']],
            ['status' => $data['status'], 'proxy_user_id' => $data['status'] === 'present' ? null : ($data['proxy_user_id'] ?? null)]
        );

        return back()->with('success', 'Présence enregistrée.');
    }

    public function addAgendaItem(Request $request, CommitteeMeeting $meeting): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'details' => ['nullable', 'string', 'max:5000']]);
        $meeting->agendaItems()->create($data + [
            'sort_order' => (int) $meeting->agendaItems()->max('sort_order') + 1,
            'proposed_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Point ajouté à l\'ordre du jour.');
    }

    public function moveAgendaItem(Request $request, CommitteeMeeting $meeting, CommitteeAgendaItem $item): RedirectResponse
    {
        abort_unless($item->committee_meeting_id === $meeting->id, 404);
        $items = $meeting->agendaItems()->get()->values();
        $i = $items->search(fn ($x) => $x->id === $item->id);
        $j = $request->input('direction') === 'up' ? $i - 1 : $i + 1;
        if ($j >= 0 && $j < $items->count()) {
            $ordered = $items->all();
            [$ordered[$i], $ordered[$j]] = [$ordered[$j], $ordered[$i]];
            foreach ($ordered as $pos => $x) {
                $x->update(['sort_order' => $pos + 1]);
            }
        }

        return back();
    }

    public function deleteAgendaItem(CommitteeMeeting $meeting, CommitteeAgendaItem $item): RedirectResponse
    {
        abort_unless($item->committee_meeting_id === $meeting->id, 404);
        $item->delete();

        return back()->with('success', 'Point retiré de l\'ordre du jour.');
    }

    /** Compte rendu : enregistrement du texte, puis validation (ou retour en brouillon). */
    public function minutes(Request $request, CommitteeMeeting $meeting): RedirectResponse
    {
        $data = $request->validate([
            'minutes' => ['nullable', 'string', 'max:100000'],
            'minutes_status' => ['required', Rule::in(['draft', 'validated'])],
        ]);

        $meeting->update([
            'minutes' => $data['minutes'],
            'minutes_status' => $data['minutes_status'],
            'minutes_validated_at' => $data['minutes_status'] === 'validated' ? ($meeting->minutes_validated_at ?? now()) : null,
            // Une réunion dont le compte rendu est rédigé a eu lieu
            'status' => $meeting->status === 'planned' && $meeting->starts_at->isPast() ? 'held' : $meeting->status,
        ]);

        return back()->with('success', $data['minutes_status'] === 'validated' ? 'Compte rendu validé.' : 'Compte rendu enregistré (brouillon).');
    }

    /** Décision prise pendant la réunion (registre des décisions). */
    public function addDecision(Request $request, CommitteeMeeting $meeting): RedirectResponse
    {
        $data = DecisionController::rules($request);
        CommitteeDecision::create($data + ['committee_meeting_id' => $meeting->id, 'decided_on' => $meeting->starts_at->toDateString(), 'created_by' => $request->user()->id]);

        return back()->with('success', 'Décision ajoutée au registre.');
    }

    /** Action décidée pendant la réunion. */
    public function addTask(Request $request, CommitteeMeeting $meeting): RedirectResponse
    {
        $data = TaskController::rules($request);
        CommitteeTask::create($data + ['committee_meeting_id' => $meeting->id, 'status' => 'todo', 'created_by' => $request->user()->id]);

        return back()->with('success', 'Action ajoutée.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'starts_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:150'],
            'visio_url' => ['nullable', 'url:http,https', 'max:255'],
            'status' => ['nullable', Rule::in(array_keys(CommitteeMeeting::STATUSES))],
        ], ['visio_url.url' => 'Le lien de visio doit commencer par https://']);
        $data['status'] ??= 'planned';

        return $data;
    }
}
