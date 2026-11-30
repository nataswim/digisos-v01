<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Committee\CommitteeController;
use App\Http\Controllers\Controller;
use App\Models\CommitteeMember;
use App\Models\CommitteeView;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Comité directeur — gestion des accès (administrateurs uniquement) :
 * donner ou retirer l'accès aux bilans à un compte existant, avec sa fonction ; journal des consultations.
 */
class CommitteeMemberController extends Controller
{
    public function index(): View
    {
        $order = array_flip(array_keys(CommitteeMember::FUNCTIONS));

        return view('admin.committee.index', [
            'members' => CommitteeMember::with(['user.role', 'grantor'])->get()
                ->sortBy(fn ($m) => [$order[$m->function] ?? 99, $m->user?->name])->values(),
            'views' => CommitteeView::with('user')->latest('created_at')->limit(50)->get(),
            'pages' => CommitteeController::PAGES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'function' => ['required', Rule::in(array_keys(CommitteeMember::FUNCTIONS))],
            'hr_access' => ['nullable', 'boolean'],
        ], ['email.required' => "Indiquez l'adresse e-mail du compte."]);

        $user = User::where('email', mb_strtolower(trim($data['email'])))->first()
            ?? User::where('email', trim($data['email']))->first();
        if (! $user) {
            return back()->withInput()->with('error', "Aucun compte du site n'utilise cette adresse. La personne doit d'abord créer son compte.");
        }

        $member = CommitteeMember::updateOrCreate(['user_id' => $user->id], ['function' => $data['function'], 'hr_access' => (bool) ($data['hr_access'] ?? false), 'granted_by' => $request->user()->id]);
        $nom = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: $user->name;

        return back()->with('success', "{$nom} a accès à l'espace comité directeur ({$member->function_label}).");
    }

    public function update(Request $request, CommitteeMember $member): RedirectResponse
    {
        $data = $request->validate([
            'function' => ['sometimes', 'required', Rule::in(array_keys(CommitteeMember::FUNCTIONS))],
            'hr_access' => ['sometimes', 'boolean'],
        ]);
        $member->update($data);

        return back()->with('success', array_key_exists('hr_access', $data)
            ? ($data['hr_access'] ? 'Accès aux heures des coachs donné.' : 'Accès aux heures des coachs retiré.')
            : 'Fonction mise à jour.');
    }

    public function destroy(CommitteeMember $member): RedirectResponse
    {
        $member->delete();

        return back()->with('success', "Accès à l'espace comité directeur retiré.");
    }
}
