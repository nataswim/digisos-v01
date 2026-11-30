<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeMember;
use App\Models\CommitteeProject;
use App\Models\CommitteeProjectCategory;
use App\Models\CommitteeProjectPhase;
use App\Models\CommitteeProjectSlot;
use App\Models\CommitteeProjectTask;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Projets du comité : tableau de bord, phases et tâches, planning des bénévoles, catégories, duplication, exports.
 * Tous les membres du comité voient et modifient tout.
 */
class ProjectController extends Controller
{
    public const TABS = ['bord' => ['Tableau de bord', 'fa-gauge-high'], 'taches' => ['Tâches', 'fa-list-check'], 'benevoles' => ['Planning des bénévoles', 'fa-people-group']];

    // ---------------------------------------------------------------- projets

    public function index(Request $request): View
    {
        $projects = CommitteeProject::with('tasks:id,committee_project_id,status')->orderByRaw("case status when 'en_cours' then 0 when 'preparation' then 1 else 2 end")
            ->orderBy('event_date')->get();

        return view('committee.projects.index', [
            'projects' => $projects,
            'myTasks' => CommitteeProjectTask::with('project')->where('responsible_user_id', $request->user()->id)
                ->whereIn('status', ['a_faire', 'en_cours'])->orderByRaw('case when due_on is null then 1 else 0 end')->orderBy('due_on')->limit(20)->get(),
        ]);
    }

    public function create(): View
    {
        return view('committee.projects.form', ['project' => new CommitteeProject(['status' => 'preparation'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = CommitteeProject::create($this->projectData($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('committee.projects.show', [$project, 'onglet' => 'taches'])->with('success', 'Projet créé. Ajoutez les phases puis les tâches.');
    }

    public function edit(CommitteeProject $project): View
    {
        return view('committee.projects.form', ['project' => $project]);
    }

    public function update(Request $request, CommitteeProject $project): RedirectResponse
    {
        $project->update($this->projectData($request));

        return redirect()->route('committee.projects.show', $project)->with('success', 'Projet mis à jour.');
    }

    public function destroy(CommitteeProject $project): RedirectResponse
    {
        $project->delete();

        return redirect()->route('committee.projects.index')->with('success', 'Projet supprimé.');
    }

    public function duplicate(Request $request, CommitteeProject $project): RedirectResponse
    {
        $copy = $project->load(['phases', 'tasks', 'slots'])->duplicate($request->user()->id);

        return redirect()->route('committee.projects.edit', $copy)->with('success', '« ' . $copy->title . ' » créé à partir de « ' . $project->title . ' » : tâches remises à « À faire », dates vides. Indiquez la date de l\'événement.');
    }

    private function projectData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'event_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::in(array_keys(CommitteeProject::STATUSES))],
        ]);
    }

    // ---------------------------------------------------------------- page du projet

    public function show(Request $request, CommitteeProject $project): View
    {
        $tab = array_key_exists($request->query('onglet'), self::TABS) ? $request->query('onglet') : 'bord';
        $project->load(['phases', 'tasks.responsibleUser', 'slots']);
        $tasks = $project->tasks;

        $filters = [
            'statut' => array_key_exists($request->query('statut'), CommitteeProjectTask::STATUSES) || $request->query('statut') === 'ouvertes' ? $request->query('statut') : null,
            'priorite' => array_key_exists($request->query('priorite'), CommitteeProjectTask::PRIORITIES) ? $request->query('priorite') : null,
            'categorie' => $request->query('categorie') ?: null,
            'responsable' => $request->query('responsable') ?: null,
        ];
        $filtered = $tasks
            ->when($filters['statut'] === 'ouvertes', fn ($c) => $c->whereIn('status', ['a_faire', 'en_cours']))
            ->when($filters['statut'] && $filters['statut'] !== 'ouvertes', fn ($c) => $c->where('status', $filters['statut']))
            ->when($filters['priorite'], fn ($c) => $c->where('priority', $filters['priorite']))
            ->when($filters['categorie'], fn ($c) => $c->where('category', $filters['categorie']))
            ->when($filters['responsable'], fn ($c) => $c->filter(fn ($t) => $t->responsible_label === $filters['responsable']));

        return view('committee.projects.show', [
            'project' => $project,
            'tab' => $tab,
            'filters' => $filters,
            'byPhase' => $project->phases->map(fn ($ph) => ['phase' => $ph, 'tasks' => $filtered->where('committee_project_phase_id', $ph->id)->values()])
                ->push(['phase' => null, 'tasks' => $filtered->whereNull('committee_project_phase_id')->values()]),
            'stats' => $this->stats($project, $tasks),
            'members' => CommitteeMember::activeUsers(),
            'categories' => CommitteeProjectCategory::labels()->merge($tasks->pluck('category')->filter())->unique()->values(),
            'responsibles' => $tasks->map(fn ($t) => $t->responsible_label)->filter()->unique()->sort()->values(),
        ]);
    }

    private function stats(CommitteeProject $project, Collection $tasks): array
    {
        $open = $tasks->whereIn('status', ['a_faire', 'en_cours']);

        return [
            'global' => CommitteeProject::progressOf($tasks),
            'byPhase' => $project->phases->map(fn ($ph) => ['title' => $ph->title] + CommitteeProject::progressOf($tasks->where('committee_project_phase_id', $ph->id))),
            'byCategory' => $tasks->groupBy(fn ($t) => $t->category ?: 'Sans catégorie')->map(fn ($g) => CommitteeProject::progressOf($g))->sortKeys(),
            'byResponsible' => $open->groupBy(fn ($t) => $t->responsible_label ?: 'Sans responsable')->map->count()->sortDesc(),
            'late' => $open->filter->isLate()->sortBy('due_on')->values(),
            'soon' => $open->filter(fn ($t) => $t->due_on && $t->due_on->between(today(), today()->addDays(15)))->sortBy('due_on')->values(),
            'highOpen' => $open->where('priority', 'haute')->count(),
            'volunteersMin' => $project->slots->sum('min_count'),
            'slotsShort' => $project->slots->filter->isShort()->count(),
        ];
    }

    // ---------------------------------------------------------------- phases

    public function storePhase(Request $request, CommitteeProject $project): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'description' => ['nullable', 'string', 'max:500']]);
        $project->phases()->create($data + ['sort_order' => (int) $project->phases()->max('sort_order') + 1]);

        return back()->with('success', 'Phase ajoutée.');
    }

    public function updatePhase(Request $request, CommitteeProject $project, CommitteeProjectPhase $phase): RedirectResponse
    {
        abort_unless($phase->committee_project_id === $project->id, 404);
        $phase->update($request->validate(['title' => ['required', 'string', 'max:200'], 'description' => ['nullable', 'string', 'max:500']]));

        return back()->with('success', 'Phase modifiée.');
    }

    public function movePhase(Request $request, CommitteeProject $project, CommitteeProjectPhase $phase): RedirectResponse
    {
        abort_unless($phase->committee_project_id === $project->id, 404);
        $phases = $project->phases()->get()->values();
        $i = $phases->search(fn ($p) => $p->id === $phase->id);
        $j = $request->input('direction') === 'up' ? $i - 1 : $i + 1;
        if ($j >= 0 && $j < $phases->count()) {
            $list = $phases->all();
            [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
            foreach ($list as $pos => $p) {
                $p->update(['sort_order' => $pos + 1]);
            }
        }

        return back();
    }

    public function destroyPhase(CommitteeProject $project, CommitteeProjectPhase $phase): RedirectResponse
    {
        abort_unless($phase->committee_project_id === $project->id, 404);
        $phase->delete();

        return back()->with('success', 'Phase supprimée (ses tâches restent, « sans phase »).');
    }

    // ---------------------------------------------------------------- tâches

    public function storeTask(Request $request, CommitteeProject $project): RedirectResponse
    {
        $data = $this->taskData($request, $project);
        $data['number'] ??= (int) $project->tasks()->max('number') + 1;
        $project->tasks()->create($data + ['status' => 'a_faire']);

        return back()->with('success', 'Tâche ajoutée.');
    }

    public function editTask(CommitteeProject $project, CommitteeProjectTask $task): View
    {
        abort_unless($task->committee_project_id === $project->id, 404);

        return view('committee.projects.task-edit', [
            'project' => $project->load('phases'), 'task' => $task,
            'members' => CommitteeMember::activeUsers(), 'categories' => CommitteeProjectCategory::labels(),
        ]);
    }

    public function updateTask(Request $request, CommitteeProject $project, CommitteeProjectTask $task): RedirectResponse
    {
        abort_unless($task->committee_project_id === $project->id, 404);
        $data = $this->taskData($request, $project, true);
        if (($data['status'] ?? null) === 'termine' && $task->status !== 'termine') {
            $data['done_on'] ??= today()->toDateString();
            $data['done_by'] ??= $request->user()->display_name;
        }
        $task->update($data);

        return redirect()->route('committee.projects.show', [$project, 'onglet' => 'taches'])->with('success', 'Tâche n° ' . $task->number . ' modifiée.');
    }

    /** Statut en un clic ; « Terminé » remplit « fait le » et « fait par ». */
    public function taskStatus(Request $request, CommitteeProject $project, CommitteeProjectTask $task): RedirectResponse
    {
        abort_unless($task->committee_project_id === $project->id, 404);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(CommitteeProjectTask::STATUSES))]]);
        $task->update($data['status'] === 'termine'
            ? ['status' => 'termine', 'done_on' => $task->done_on ?? today(), 'done_by' => $task->done_by ?: $request->user()->display_name]
            : ['status' => $data['status']]);

        return back()->with('success', 'Tâche n° ' . $task->number . ' : ' . CommitteeProjectTask::STATUSES[$data['status']] . '.');
    }

    public function destroyTask(CommitteeProject $project, CommitteeProjectTask $task): RedirectResponse
    {
        abort_unless($task->committee_project_id === $project->id, 404);
        $task->delete();

        return redirect()->route('committee.projects.show', [$project, 'onglet' => 'taches'])->with('success', 'Tâche supprimée.');
    }

    private function taskData(Request $request, CommitteeProject $project, bool $full = false): array
    {
        $data = $request->validate([
            'committee_project_phase_id' => ['nullable', Rule::exists('committee_project_phases', 'id')->where('committee_project_id', $project->id)],
            'number' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'category' => ['nullable', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:5000'],
            'priority' => ['required', Rule::in(array_keys(CommitteeProjectTask::PRIORITIES))],
            'responsible_user_id' => ['nullable', Rule::in(CommitteeMember::activeUsers()->pluck('id')->all())],
            'responsible_name' => ['nullable', 'string', 'max:120'],
            'people_needed' => ['nullable', 'integer', 'min:0', 'max:999'],
            'helpers' => ['nullable', 'string', 'max:255'],
            'due_on' => ['nullable', 'date'],
            'status' => [$full ? 'required' : 'nullable', Rule::in(array_keys(CommitteeProjectTask::STATUSES))],
            'done_on' => ['nullable', 'date'],
            'done_by' => ['nullable', 'string', 'max:120'],
            'comment' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], ['description.required' => 'Décrivez la tâche.']);
        if (! empty($data['responsible_user_id'])) {
            $data['responsible_name'] = null;
        }
        if (! $full) {
            unset($data['status'], $data['done_on'], $data['done_by']);
        }

        if (($data['number'] ?? null) === null) {
            unset($data['number']);
        }

        return $data;
    }

    // ---------------------------------------------------------------- bénévoles

    public function storeSlot(Request $request, CommitteeProject $project): RedirectResponse
    {
        $data = $this->slotData($request);
        $data['number'] ??= (int) $project->slots()->max('number') + 1;
        $project->slots()->create($data);

        return back()->with('success', 'Créneau ajouté.');
    }

    public function editSlot(CommitteeProject $project, CommitteeProjectSlot $slot): View
    {
        abort_unless($slot->committee_project_id === $project->id, 404);

        return view('committee.projects.slot-edit', ['project' => $project, 'slot' => $slot]);
    }

    public function updateSlot(Request $request, CommitteeProject $project, CommitteeProjectSlot $slot): RedirectResponse
    {
        abort_unless($slot->committee_project_id === $project->id, 404);
        $slot->update($this->slotData($request));

        return redirect()->route('committee.projects.show', [$project, 'onglet' => 'benevoles'])->with('success', 'Créneau modifié.');
    }

    public function destroySlot(CommitteeProject $project, CommitteeProjectSlot $slot): RedirectResponse
    {
        abort_unless($slot->committee_project_id === $project->id, 404);
        $slot->delete();

        return redirect()->route('committee.projects.show', [$project, 'onglet' => 'benevoles'])->with('success', 'Créneau supprimé.');
    }

    private function slotData(Request $request): array
    {
        $data = $request->validate([
            'number' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'day' => ['nullable', 'string', 'max:60'],
            'schedule' => ['nullable', 'string', 'max:80'],
            'task' => ['required', 'string', 'max:255'],
            'required' => ['nullable', 'string', 'max:120'],
            'min_count' => ['nullable', 'integer', 'min:0', 'max:999'],
            'volunteers' => ['nullable', 'string', 'max:5000'],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ], ['task.required' => 'Indiquez la tâche du créneau.']);
        $data['min_count'] = (int) ($data['min_count'] ?? 0);

        return $data;
    }

    // ---------------------------------------------------------------- catégories

    public function categories(): View
    {
        return view('committee.projects.categories', ['categories' => CommitteeProjectCategory::orderBy('sort_order')->orderBy('label')->get()]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:80', 'unique:committee_project_categories,label']]);
        CommitteeProjectCategory::create($data + ['sort_order' => (int) CommitteeProjectCategory::max('sort_order') + 1]);

        return back()->with('success', 'Catégorie ajoutée.');
    }

    /** Renommer une catégorie met aussi à jour les tâches qui l'utilisent. */
    public function updateCategory(Request $request, CommitteeProjectCategory $category): RedirectResponse
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:80', Rule::unique('committee_project_categories', 'label')->ignore($category->id)]]);
        CommitteeProjectTask::where('category', $category->label)->update(['category' => $data['label']]);
        $category->update($data);

        return back()->with('success', 'Catégorie renommée (et mise à jour dans les tâches).');
    }

    public function destroyCategory(CommitteeProjectCategory $category): RedirectResponse
    {
        $category->delete();

        return back()->with('success', 'Catégorie retirée de la liste (les tâches gardent leur libellé).');
    }

    // ---------------------------------------------------------------- exports

    public function pdf(Request $request, CommitteeProject $project): Response
    {
        $what = $request->query('contenu') === 'benevoles' ? 'benevoles' : 'taches';
        $project->load(['phases', 'tasks.responsibleUser', 'slots']);
        $pdf = Pdf::loadView('committee.projects.pdf', ['project' => $project, 'what' => $what, 'progress' => CommitteeProject::progressOf($project->tasks)])
            ->setPaper('a4', 'landscape');

        return $pdf->download(Str::slug($project->title) . '-' . $what . '.pdf');
    }

    /** Export CSV (s'ouvre dans Excel : UTF-8 avec BOM, séparateur point-virgule). */
    public function csv(Request $request, CommitteeProject $project): StreamedResponse
    {
        $what = $request->query('contenu') === 'benevoles' ? 'benevoles' : 'taches';
        $project->load(['phases', 'tasks.responsibleUser', 'slots']);
        $phases = $project->phases->pluck('title', 'id');

        if ($what === 'taches') {
            $head = ['Phase', 'N°', 'Catégorie', 'Description', 'Priorité', 'Responsable', 'Nb pers. requises', 'Accompagnant(s) / Bénévoles', 'Date limite', 'Statut', 'Fait le', 'Fait par', 'Commentaire', 'Notes complémentaires'];
            $order = $project->phases->pluck('id')->flip();
            $rows = $project->tasks->sortBy(fn ($t) => sprintf('%04d-%05d', $order[$t->committee_project_phase_id] ?? 9999, $t->number))
                ->map(fn ($t) => [$phases[$t->committee_project_phase_id] ?? '', $t->number, $t->category, $t->description,
                    CommitteeProjectTask::PRIORITIES[$t->priority] ?? $t->priority, $t->responsible_label, $t->people_needed, $t->helpers,
                    $t->due_on?->format('d/m/Y'), CommitteeProjectTask::STATUSES[$t->status] ?? $t->status, $t->done_on?->format('d/m/Y'), $t->done_by, $t->comment, $t->notes]);
        } else {
            $head = ['N°', 'Jour / Moment', 'Horaire', 'Tâche', 'Bénévoles requis', 'Nb mini', 'Bénévole(s) affecté(s)', 'Remarques'];
            $rows = $project->slots->map(fn ($s) => [$s->number, $s->day, $s->schedule, $s->task, $s->required, $s->min_count, implode(', ', $s->volunteerNames()), $s->remarks])
                ->push(['', '', '', 'TOTAL MINIMUM DE BÉNÉVOLES NÉCESSAIRES', '', $project->slots->sum('min_count'), '', '']);
        }

        return response()->streamDownload(function () use ($head, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $head, ';');
            foreach ($rows as $r) {
                fputcsv($out, array_map(fn ($v) => (string) $v, $r), ';');
            }
            fclose($out);
        }, Str::slug($project->title) . '-' . $what . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
