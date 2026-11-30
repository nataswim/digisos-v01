<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeMember;
use App\Models\CommitteeMissionType;
use App\Models\CommitteeSetting;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Fiches bénévoles des membres du comité, missions types et charte du bénévole.
 * Le comité définit le cadre (rôle, missions, actions et interventions, responsabilités) ;
 * le bénévole complète ses disponibilités et compétences, puis valide sa fiche.
 */
class VolunteerController extends Controller
{
    public function index(Request $request): View
    {
        $members = CommitteeMember::activeUsers();
        $profiles = VolunteerProfile::whereIn('user_id', $members->pluck('id'))->get()->keyBy('user_id');

        return view('committee.work.volunteers.index', [
            'members' => $members,
            'profiles' => $profiles,
            'charter' => CommitteeSetting::get('charte_benevole'),
            'me' => $request->user(),
        ]);
    }

    public function show(Request $request, User $user): View
    {
        $this->ensureMember($user);
        $profile = VolunteerProfile::firstOrNew(['user_id' => $user->id]);

        return view('committee.work.volunteers.show', [
            'user' => $user,
            'function' => CommitteeMember::where('user_id', $user->id)->first()?->function_label,
            'profile' => $profile,
            'missionTypes' => $profile->exists ? $profile->missionTypes() : collect(),
            'isMe' => $request->user()->id === $user->id,
            'charter' => CommitteeSetting::get('charte_benevole'),
        ]);
    }

    public function edit(User $user): View
    {
        $this->ensureMember($user);

        return view('committee.work.volunteers.edit', [
            'user' => $user,
            'profile' => VolunteerProfile::firstOrNew(['user_id' => $user->id]),
            'missionTypes' => CommitteeMissionType::ordered(),
        ]);
    }

    /** Le comité définit le cadre de la fiche (et peut aussi saisir disponibilités et compétences). */
    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureMember($user);
        $data = $request->validate([
            'role' => ['nullable', 'string', 'max:150'],
            'mission_type_ids' => ['nullable', 'array'],
            'mission_type_ids.*' => ['integer', 'exists:committee_mission_types,id'],
            'missions' => ['nullable', 'string', 'max:10000'],
            'actions' => ['nullable', 'string', 'max:10000'],
            'responsibilities' => ['nullable', 'string', 'max:10000'],
            'availability' => ['nullable', 'string', 'max:5000'],
            'skills' => ['nullable', 'string', 'max:5000'],
        ]);
        $data['mission_type_ids'] = array_values(array_map('intval', $data['mission_type_ids'] ?? []));

        $profile = VolunteerProfile::firstOrNew(['user_id' => $user->id]);
        $frameChanged = ! $profile->exists || collect(VolunteerProfile::FRAME)->contains(fn ($f) => $profile->{$f} != $data[$f]);
        $profile->fill($data + ['updated_by' => $request->user()->id]);
        if ($frameChanged) {
            $profile->content_updated_at = now();
        }
        $profile->save();

        return redirect()->route('committee.volunteers.show', $user)->with('success', $frameChanged && $request->user()->id !== $user->id
            ? 'Fiche enregistrée. ' . $user->display_name . ' doit la valider dans son espace.'
            : 'Fiche enregistrée.');
    }

    /** Le bénévole complète ses disponibilités et compétences. */
    public function updateMine(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureMember($user);
        $data = $request->validate([
            'availability' => ['nullable', 'string', 'max:5000'],
            'skills' => ['nullable', 'string', 'max:5000'],
        ]);
        VolunteerProfile::updateOrCreate(['user_id' => $user->id], $data + ['updated_by' => $user->id]);

        return back()->with('success', 'Disponibilités et compétences enregistrées.');
    }

    /** « J'ai pris connaissance de mes missions » */
    public function validateMine(Request $request): RedirectResponse
    {
        $profile = VolunteerProfile::where('user_id', $request->user()->id)->firstOrFail();
        $profile->update(['validated_at' => now()]);

        return back()->with('success', 'Merci ! Votre fiche est validée.');
    }

    // ---------------------------------------------------------------- missions types et charte

    public function missions(): View
    {
        return view('committee.work.volunteers.missions', ['types' => CommitteeMissionType::ordered()]);
    }

    public function storeMission(Request $request): RedirectResponse
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:255']]);
        CommitteeMissionType::create($data + ['sort_order' => (int) CommitteeMissionType::max('sort_order') + 1]);

        return back()->with('success', 'Mission ajoutée.');
    }

    public function updateMission(Request $request, CommitteeMissionType $mission): RedirectResponse
    {
        $mission->update($request->validate(['label' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:255']]));

        return back()->with('success', 'Mission modifiée.');
    }

    public function destroyMission(CommitteeMissionType $mission): RedirectResponse
    {
        $mission->delete();

        return back()->with('success', 'Mission supprimée de la liste (les fiches ne l\'affichent plus).');
    }

    public function charter(): View
    {
        return view('committee.work.volunteers.charter', ['setting' => CommitteeSetting::firstOrNew(['key' => 'charte_benevole'])]);
    }

    public function updateCharter(Request $request): RedirectResponse
    {
        $data = $request->validate(['value' => ['required', 'string', 'max:50000']]);
        CommitteeSetting::updateOrCreate(['key' => 'charte_benevole'], ['value' => $data['value'], 'updated_by' => $request->user()->id]);

        return redirect()->route('committee.volunteers.index')->with('success', 'Charte du bénévole enregistrée.');
    }

    private function ensureMember(User $user): void
    {
        abort_unless(CommitteeMember::activeUsers()->contains('id', $user->id), 404);
    }
}
