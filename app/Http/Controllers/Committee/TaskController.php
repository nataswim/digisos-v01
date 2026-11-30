<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeMember;
use App\Models\CommitteeTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Suivi des actions du comité : qui fait quoi, pour quand, statut. */
class TaskController extends Controller
{
    public const FILTERS = ['ouvertes' => 'À faire et en cours', 'miennes' => 'Mes actions', 'retard' => 'En retard', 'faites' => 'Faites', 'toutes' => 'Toutes'];

    public static function rules(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'details' => ['nullable', 'string', 'max:5000'],
            'assignee_id' => ['nullable', Rule::in(CommitteeMember::activeUsers()->pluck('id')->all())],
            'due_on' => ['nullable', 'date'],
        ]);
    }

    public function index(Request $request): View
    {
        $filter = array_key_exists($request->query('filtre'), self::FILTERS) ? $request->query('filtre') : 'ouvertes';
        $me = $request->user()->id;

        $tasks = CommitteeTask::with(['assignee', 'meeting'])
            ->when($filter === 'ouvertes', fn ($q) => $q->open())
            ->when($filter === 'miennes', fn ($q) => $q->open()->where('assignee_id', $me))
            ->when($filter === 'retard', fn ($q) => $q->open()->whereNotNull('due_on')->where('due_on', '<', today()->toDateString()))
            ->when($filter === 'faites', fn ($q) => $q->where('status', 'done'))
            ->orderByRaw('case when due_on is null then 1 else 0 end')->orderBy('due_on')->orderBy('id')
            ->paginate(50)->withQueryString();

        return view('committee.work.tasks.index', [
            'tasks' => $tasks,
            'filter' => $filter,
            'members' => CommitteeMember::activeUsers(),
            'counts' => [
                'ouvertes' => CommitteeTask::open()->count(),
                'miennes' => CommitteeTask::open()->where('assignee_id', $me)->count(),
                'retard' => CommitteeTask::open()->whereNotNull('due_on')->where('due_on', '<', today()->toDateString())->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        CommitteeTask::create(self::rules($request) + ['status' => 'todo', 'created_by' => $request->user()->id]);

        return back()->with('success', 'Action ajoutée.');
    }

    public function edit(CommitteeTask $task): View
    {
        return view('committee.work.tasks.edit', ['task' => $task, 'members' => CommitteeMember::activeUsers()]);
    }

    public function update(Request $request, CommitteeTask $task): RedirectResponse
    {
        $task->update(self::rules($request));

        return redirect()->route('committee.tasks.index')->with('success', 'Action modifiée.');
    }

    /** Changement rapide de statut (À faire, En cours, Fait). */
    public function status(Request $request, CommitteeTask $task): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(CommitteeTask::STATUSES))]]);
        $task->update(['status' => $data['status'], 'done_at' => $data['status'] === 'done' ? now() : null]);

        return back()->with('success', '« ' . $task->title . ' » : ' . CommitteeTask::STATUSES[$data['status']] . '.');
    }

    public function destroy(CommitteeTask $task): RedirectResponse
    {
        $task->delete();

        return back()->with('success', 'Action supprimée.');
    }
}
