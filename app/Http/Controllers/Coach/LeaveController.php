<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestFile;
use App\Models\User;
use App\Support\CoachHr;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Espace coach → Mes congés : le salarié (coach suivi par le module RH) remplit le formulaire « Demande de congé »
 * du club, joint ses justificatifs et suit la réponse du président. Il peut retirer une demande en attente.
 */
class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->employee($request);
        $leaves = LeaveRequest::with(['files', 'decider'])->withCount('files')->where('user_id', $user->id)
            ->orderByDesc('starts_on')->get();

        // Total simple des jours pris (demandes approuvées) sur la saison en cours, par type
        $season = LeaveRequest::seasonOf(today());
        [$from, $to] = LeaveRequest::seasonRange($season);
        $taken = $leaves->where('status', 'approuvee')->filter(fn ($l) => $l->starts_on->between($from, $to));

        return view('coach.leaves.index', [
            'leaves' => $leaves,
            'season' => $season,
            'totals' => $taken->groupBy('type')->map->sum('days'),
            'totalDays' => $taken->sum('days'),
            'presidents' => LeaveRequest::presidents(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->employee($request);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(LeaveRequest::TYPES))],
            'other_label' => ['nullable', 'required_if:type,autre', 'string', 'max:150'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:3000'],
        ] + LeaveRequest::fileRules(), LeaveRequest::fileMessages() + [
            'type.required' => 'Choisissez le type d\'absence.',
            'other_label.required_if' => 'Précisez le type d\'absence (« Autre »).',
            'starts_on.required' => 'Indiquez la date de début.',
            'ends_on.required' => 'Indiquez la date de fin.',
            'ends_on.after_or_equal' => 'La date de fin doit suivre la date de début.',
        ]);
        $from = Carbon::parse($data['starts_on']);
        $to = Carbon::parse($data['ends_on']);
        if ($from->diffInDays($to) > 366) {
            return back()->withInput()->withErrors(['ends_on' => 'Une demande couvre une année au plus.']);
        }

        $leave = LeaveRequest::create([
            'user_id' => $user->id,
            'type' => $data['type'],
            'other_label' => $data['type'] === 'autre' ? $data['other_label'] : null,
            'starts_on' => $from,
            'ends_on' => $to,
            'days' => LeaveRequest::workingDays($from, $to),
            'reason' => $data['reason'] ?? null,
            'status' => 'en_attente',
        ]);
        $leave->storeFiles($request);

        // Le président est prévenu (notification sur le téléphone et dans « Mes notifications »)
        $presidents = LeaveRequest::presidents();
        if ($presidents->isNotEmpty()) {
            rescue(fn () => app(\App\Services\WebPush\WebPush::class)->toUsers($presidents, 'club', [
                'title' => 'Nouvelle demande de congé',
                'body' => $user->display_name . ' · ' . $leave->type_label . ' · ' . $leave->period_label,
                'url' => route('committee.leaves.show', $leave),
                'tag' => 'conge-' . $leave->id,
            ]), null, false);
        }

        $msg = 'Demande envoyée au président (' . $leave->days . ' jour' . ($leave->days > 1 ? 's' : '') . ' ouvrable' . ($leave->days > 1 ? 's' : '') . ').';
        if ($leave->proofMissing()) {
            $msg .= ' Pensez à joindre le justificatif, au moins 2 jours avant la date d\'absence.';
        }

        return redirect()->route('coach.leaves.index')->with('success', $msg);
    }

    /** Ajouter un justificatif tant que la demande est en attente. */
    public function addFiles(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $this->own($request, $leave);
        abort_unless($leave->isPending(), 403);
        $request->validate(['files' => ['required', 'array', 'max:5']] + LeaveRequest::fileRules(),
            LeaveRequest::fileMessages() + ['files.required' => 'Choisissez un fichier.']);
        $leave->storeFiles($request);

        return back()->with('success', 'Justificatif ajouté.');
    }

    /** Retirer une demande encore en attente. */
    public function destroy(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $this->own($request, $leave);
        abort_unless($leave->isPending(), 403, 'Une demande déjà traitée ne peut plus être retirée : écrivez au président.');
        $leave->delete();

        return back()->with('success', 'Demande retirée.');
    }

    public function file(Request $request, LeaveRequest $leave, LeaveRequestFile $file)
    {
        $this->own($request, $leave);

        return $leave->fileResponse($file);
    }

    public function pdf(Request $request, LeaveRequest $leave): Response
    {
        $this->own($request, $leave);

        return self::pdfResponse($leave);
    }

    /** Formulaire du club rempli (cases cochées, réponse de l'association), à imprimer et signer. */
    public static function pdfResponse(LeaveRequest $leave): Response
    {
        $leave->loadMissing(['user', 'decider', 'files']);

        return Pdf::loadView('hr.leave-pdf', ['leave' => $leave])->setPaper('a4')
            ->download('demande-de-conge-' . Str::slug($leave->user?->display_name ?? 'salarie') . '-' . $leave->starts_on->format('Y-m-d') . '.pdf');
    }

    private function employee(Request $request): User
    {
        $user = $request->user();
        abort_unless(CoachHr::isTracked($user), 403, "Les demandes de congé sont réservées aux salariés suivis par le module RH. Demandez à l'administrateur.");

        return $user;
    }

    private function own(Request $request, LeaveRequest $leave): void
    {
        abort_unless($leave->user_id === $request->user()->id, 403);
    }
}
