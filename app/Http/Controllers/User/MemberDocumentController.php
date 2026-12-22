<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Support\AccountMembers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espace adhérent → Mes documents : pour chaque fiche adhérent du compte et chaque saison,
 * l'attestation d'adhésion et l'attestation de paiement en PDF, et l'état du dossier (pièces, certificat médical).
 * Seulement les adhésions du compte ; pas pour un abandon ; paiement : s'il y a au moins un règlement.
 */
class MemberDocumentController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasRole('visitor')) {
            return redirect()->route('visitor.dashboard');
        }
        $members = AccountMembers::for($user)->load(['memberships' => fn ($q) => $q->orderByDesc('season')->with(['category', 'payments'])]);

        return view('user.documents.index', ['members' => $members, 'season' => Membership::currentSeason()]);
    }

    public function download(Request $request, Membership $membership, string $kind)
    {
        $member = AccountMembers::for($request->user())->firstWhere('id', $membership->member_id);
        abort_unless($member, 403);
        abort_unless(self::available($membership, $kind), 404);
        $membership->load(['category', 'payments']);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('user.documents.attestation', ['member' => $member, 'membership' => $membership, 'kind' => $kind])
            ->setPaper('a4')
            ->download('attestation-' . ($kind === 'paiement' ? 'paiement' : 'adhesion') . '-' . \Illuminate\Support\Str::slug($member->full_name) . '-' . $membership->season . '.pdf');
    }

    /** Une attestation est-elle disponible pour cette adhésion ? */
    public static function available(Membership $membership, string $kind): bool
    {
        if (in_array($membership->status, ['abandon', 'preinscrit'], true)) {
            return false;
        }

        return $kind === 'adhesion' || ($kind === 'paiement' && ($membership->paid_cents > 0 || ($membership->pass_sport && $membership->pass_sport_cents)));
    }
}
