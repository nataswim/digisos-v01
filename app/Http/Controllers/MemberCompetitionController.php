<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionAttendance;
use App\Models\CompetitionRide;
use App\Models\PlanningSwimmer;
use App\Services\CompetitionTravel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Espace adhérent « Mes compétitions » (module Compétitions, V2).
 *
 * Les familles voient les convocations des nageurs rattachés à leur compte
 * (Planning › Nageurs › « Compte du site ») et y répondent avant la date limite :
 * présence ou absence, déplacement (cherche une place, covoiturage avec places aller / retour,
 * départ par ses moyens avec d'autres nageurs, arrivée directe sur place), accompagnateurs, commentaire.
 * Récapitulatif du déplacement par compétition et formation des voitures (« Je l'emmène »).
 */
class MemberCompetitionController extends Controller
{
    public function __construct(private CompetitionTravel $travel) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $swimmerIds = PlanningSwimmer::linkedTo($user->id)->pluck('planning_swimmers.id');

        $attendances = CompetitionAttendance::with(['competition', 'swimmer', 'entries.event', 'responder'])
            ->whereIn('planning_swimmer_id', $swimmerIds)
            ->whereHas('competition', fn ($q) => $q->where('is_published', true))
            ->get();

        $aVenir = $attendances
            ->filter(fn ($a) => ! $a->competition->ends_on->lt(today()))
            ->sortBy(fn ($a) => $a->competition->starts_on->format('Y-m-d') . '-' . $a->swimmer->first_name);

        $passees = $attendances
            ->filter(fn ($a) => $a->competition->ends_on->lt(today()))
            ->sortByDesc(fn ($a) => $a->competition->starts_on->format('Y-m-d'))
            ->take(20);

        // Récapitulatif du déplacement de chaque compétition à venir (familles d'un nageur attendu)
        $travel = $aVenir->groupBy('competition_id')->map(function ($group) use ($user) {
            $competition = $group->first()->competition;

            return CompetitionTravel::canSee($user, $competition) ? $this->travel->summary($competition) : null;
        })->filter();

        return view('user.competitions.index', [
            'upcoming' => $aVenir->groupBy('competition_id'),
            'travel' => $travel,
            'myAttendanceIds' => $attendances->pluck('id')->all(),
            'past' => $passees,
            'hasSwimmers' => $swimmerIds->isNotEmpty(),
        ]);
    }

    public function respond(Request $request, CompetitionAttendance $attendance): RedirectResponse
    {
        $attendance->load(['competition', 'swimmer']);
        // Tous les comptes rattachés au nageur peuvent répondre : la dernière réponse compte
        abort_unless($attendance->swimmer->isFollowedBy($request->user()), 403);

        if (! $attendance->canBeAnsweredByFamily()) {
            return redirect()->route('user.competitions.index')
                ->with('error', 'Les réponses en ligne sont closes pour cette compétition : contactez l\'entraîneur.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(CompetitionAttendance::FAMILY_ANSWERS)],
            'travel_mode' => ['nullable', Rule::in(array_keys(CompetitionAttendance::TRAVEL_MODES))],
            'seats_offered' => ['nullable', 'integer', 'between:0,8'],
            'seats_return' => ['nullable', 'integer', 'between:0,8'],
            'travel_with' => ['nullable', 'array'],
            'travel_with.*' => ['integer'],
            'adults_count' => ['nullable', 'integer', 'between:0,6'],
            'driver_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 +.()-]{6,20}$/'],
            'family_comment' => ['nullable', 'string', 'max:500'],
        ], [
            'status.required' => 'Indiquez si ' . $attendance->swimmer->first_name . ' sera présent(e) ou absent(e).',
            'driver_phone.regex' => 'Le numéro de téléphone n\'est pas valide.',
        ]);

        $present = $data['status'] === 'confirme';
        $mode = $present ? ($data['travel_mode'] ?? null) : null;
        // Déplacement mutualisé organisé par l'encadrement : la famille ne le remplace pas sans choisir un autre mode
        if ($present && $mode === null && CompetitionAttendance::isShared($attendance->travel_mode)) {
            $mode = $attendance->travel_mode;
        }
        $travel = $this->travelData($request, $attendance, $mode, $data);

        $attendance->update($travel + [
            'status' => $data['status'],
            'family_comment' => $data['family_comment'] ?? null,
            'responded_at' => now(),
            'responded_by' => $request->user()->id,
        ]);
        $this->travel->cleanup($attendance->fresh());

        return redirect()->to(route('user.competitions.index') . '#convocation-' . $attendance->id)
            ->with('answered', $attendance->id)
            ->with('success', $present
                ? "Merci ! La présence de {$attendance->swimmer->first_name} est confirmée."
                : "C'est noté : {$attendance->swimmer->first_name} sera absent(e).");
    }

    /** Champs du déplacement selon le mode choisi (tout est remis à zéro pour un absent ou sans réponse). */
    private function travelData(Request $request, CompetitionAttendance $attendance, ?string $mode, array $data): array
    {
        $out = ['travel_mode' => $mode, 'needs_seat' => false, 'needs_seat_return' => false, 'seats_offered' => 0, 'seats_return' => 0,
            'travel_with' => null, 'adults_count' => $mode ? (int) ($data['adults_count'] ?? 0) : 0, 'driver_phone' => null, 'share_phone' => false];

        if ($mode === 'cherche_place') {
            $aller = $request->boolean('needs_seat');
            $retour = $request->boolean('needs_seat_return');
            // Rien de coché : place pour l'aller et le retour
            [$out['needs_seat'], $out['needs_seat_return']] = $aller || $retour ? [$aller, $retour] : [true, true];
        } elseif ($mode === 'covoiturage') {
            $out['seats_offered'] = (int) ($data['seats_offered'] ?? 0);
            $out['seats_return'] = (int) ($data['seats_return'] ?? 0);
            if ($out['seats_offered'] + $out['seats_return'] === 0) {
                throw ValidationException::withMessages(['seats_offered' => 'Indiquez le nombre de places que vous proposez (aller et / ou retour).']);
            }
            $out['driver_phone'] = $data['driver_phone'] ?? null;
            $out['share_phone'] = $request->boolean('share_phone') && $out['driver_phone'];
        } elseif ($mode === 'seul') {
            // Seulement des nageurs attendus à la même compétition
            $out['travel_with'] = CompetitionAttendance::where('competition_id', $attendance->competition_id)->expected()
                ->whereKeyNot($attendance->id)->whereIn('id', (array) ($data['travel_with'] ?? []))->pluck('id')->all() ?: null;
        }

        return $out;
    }

    /** « Je l'emmène » : la famille d'un conducteur prend un nageur qui cherche une place. */
    public function storeRide(Request $request, CompetitionAttendance $attendance): RedirectResponse
    {
        $attendance->load(['competition', 'swimmer']);
        abort_unless($attendance->swimmer->isFollowedBy($request->user()), 403);
        $data = $request->validate([
            'passenger' => ['required', 'integer'],
            'leg' => ['required', Rule::in(array_keys(CompetitionRide::LEGS))],
        ]);
        $passenger = CompetitionAttendance::with('swimmer')->where('competition_id', $attendance->competition_id)->findOrFail($data['passenger']);

        $this->travel->assign($attendance, $passenger, $data['leg'], $request->user());

        return redirect()->to(route('user.competitions.index') . '#deplacement-' . $attendance->competition_id)
            ->with('success', "C'est noté : {$passenger->swimmer->first_name} part dans votre voiture (" . mb_strtolower(CompetitionRide::LEGS[$data['leg']]) . '). Sa famille est prévenue.');
    }

    /** Retirer un nageur d'une voiture : par la famille du conducteur ou celle du passager. */
    public function destroyRide(Request $request, CompetitionRide $ride): RedirectResponse
    {
        $ride->load(['driver.swimmer', 'passenger.swimmer']);
        $user = $request->user();
        abort_unless($ride->driver->swimmer->isFollowedBy($user) || $ride->passenger->swimmer->isFollowedBy($user), 403);
        $ride->delete();

        return redirect()->to(route('user.competitions.index') . '#deplacement-' . $ride->competition_id)
            ->with('success', $ride->passenger->swimmer->first_name . ' a été retiré(e) de la voiture.');
    }
}
