<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Coach\LeaveController as CoachLeaveController;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestFile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Comité → Ressources humaines → Congés des salariés (gate view-coach-hr : admin et comptes « Accès RH »).
 * Seul le président approuve ou rejette (avec un commentaire), et peut corriger le nombre de jours.
 */
class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        $season = $this->season($request);
        [$from, $to] = LeaveRequest::seasonRange($season);
        $filters = [
            'salarie' => (int) $request->query('salarie') ?: null,
            'type' => array_key_exists($request->query('type'), LeaveRequest::TYPES) ? $request->query('type') : null,
            'statut' => array_key_exists($request->query('statut'), LeaveRequest::STATUSES) ? $request->query('statut') : null,
        ];

        $base = LeaveRequest::with(['user', 'decider'])->withCount('files');
        $pending = (clone $base)->where('status', 'en_attente')->orderBy('starts_on')->get();
        $leaves = (clone $base)->overlapping($from, $to)
            ->when($filters['salarie'], fn ($q, $v) => $q->where('user_id', $v))
            ->when($filters['type'], fn ($q, $v) => $q->where('type', $v))
            ->when($filters['statut'], fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('starts_on')->get();

        // Total simple des jours pris : demandes approuvées de la saison, par salarié et par type
        $approved = LeaveRequest::with('user')->where('status', 'approuvee')->overlapping($from, $to)->get();
        $totals = $approved->groupBy('user_id')->map(fn ($rows) => [
            'user' => $rows->first()->user,
            'types' => $rows->groupBy('type')->map->sum('days'),
            'total' => $rows->sum('days'),
        ])->sortBy(fn ($t) => $t['user']?->display_name)->values();

        // Calendrier du mois : qui est absent chaque jour (approuvées et en attente)
        $month = $this->month($request->query('mois'));
        $monthEnd = $month->copy()->endOfMonth();
        $monthLeaves = LeaveRequest::with('user')->whereIn('status', ['approuvee', 'en_attente'])->overlapping($month, $monthEnd)->get();
        $people = $monthLeaves->pluck('user')->filter()->unique('id')->sortBy('display_name')->values();

        return view('committee.leaves.index', [
            'season' => $season,
            'seasons' => $this->seasons(),
            'filters' => $filters,
            'pending' => $pending,
            'leaves' => $leaves,
            'totals' => $totals,
            'employees' => User::whereIn('id', LeaveRequest::distinct()->pluck('user_id'))->get()->sortBy('display_name'),
            'month' => $month,
            'monthEnd' => $monthEnd,
            'monthLeaves' => $monthLeaves,
            'people' => $people,
            'isPresident' => LeaveRequest::isPresident($request->user()),
        ]);
    }

    public function show(Request $request, LeaveRequest $leave): View
    {
        $leave->load(['user', 'decider', 'files']);
        [$from, $to] = LeaveRequest::seasonRange(LeaveRequest::seasonOf($leave->starts_on));

        return view('committee.leaves.show', [
            'leave' => $leave,
            'isPresident' => LeaveRequest::isPresident($request->user()),
            'computedDays' => LeaveRequest::workingDays($leave->starts_on, $leave->ends_on),
            'seasonTaken' => LeaveRequest::where('user_id', $leave->user_id)->where('status', 'approuvee')
                ->where('id', '!=', $leave->id)->overlapping($from, $to)->sum('days'),
            'others' => LeaveRequest::with('user')->where('id', '!=', $leave->id)->whereIn('status', ['approuvee', 'en_attente'])
                ->overlapping($leave->starts_on, $leave->ends_on)->get(),
        ]);
    }

    /** Réponse de l'association : le président seul. */
    public function decide(Request $request, LeaveRequest $leave): RedirectResponse
    {
        abort_unless(LeaveRequest::isPresident($request->user()), 403, 'Seul le président répond aux demandes de congé.');
        $data = $request->validate([
            'status' => ['required', Rule::in(['approuvee', 'rejetee'])],
            'decision_comment' => ['nullable', 'required_if:status,rejetee', 'string', 'max:3000'],
            'days' => ['required', 'integer', 'min:0', 'max:400'],
        ], [
            'status.required' => 'Cochez « Demande approuvée » ou « Demande rejetée ».',
            'decision_comment.required_if' => 'Expliquez le refus dans le commentaire.',
        ]);
        $leave->update($data + ['decided_by' => $request->user()->id, 'decided_at' => now()]);

        if ($leave->user) {
            rescue(fn () => app(\App\Services\WebPush\WebPush::class)->toUsers($leave->user, 'club', [
                'title' => $data['status'] === 'approuvee' ? 'Congé approuvé' : 'Demande de congé rejetée',
                'body' => $leave->type_label . ' · ' . $leave->period_label . ($leave->decision_comment ? ' · ' . \Illuminate\Support\Str::limit($leave->decision_comment, 100) : ''),
                'url' => route('coach.leaves.index') . '#conge-' . $leave->id,
                'tag' => 'conge-' . $leave->id,
            ]), null, false);
        }

        return redirect()->route('committee.leaves.show', $leave)
            ->with('success', $data['status'] === 'approuvee' ? 'Demande approuvée : le salarié est prévenu.' : 'Demande rejetée : le salarié est prévenu.');
    }

    public function file(LeaveRequest $leave, LeaveRequestFile $file)
    {
        return $leave->fileResponse($file);
    }

    public function pdf(LeaveRequest $leave): Response
    {
        return CoachLeaveController::pdfResponse($leave);
    }

    private function season(Request $request): string
    {
        $s = (string) $request->query('saison');

        return preg_match('/^(\d{4})-(\d{4})$/', $s, $m) && (int) $m[2] === (int) $m[1] + 1 ? $s : LeaveRequest::seasonOf(today());
    }

    private function seasons(): array
    {
        $first = LeaveRequest::min('starts_on');
        $start = (int) substr(LeaveRequest::seasonOf($first ? Carbon::parse($first) : today()), 0, 4);
        $end = (int) substr(LeaveRequest::seasonOf(today()->addYear()), 0, 4);

        return collect(range($end, min($start, $end - 1)))->map(fn ($y) => $y . '-' . ($y + 1))->all();
    }

    private function month(?string $value): Carbon
    {
        return preg_match('/^\d{4}-\d{2}$/', (string) $value) ? Carbon::createFromFormat('Y-m-d', $value . '-01')->startOfDay() : today()->startOfMonth();
    }
}
