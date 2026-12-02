<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CoachHrPackage;
use App\Models\CommitteeSetting;
use App\Models\User;
use App\Support\CoachHr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Admin → RH coachs : liste des coachs suivis et taux du club (km, repas, forfait horaire spécial). */
class CoachHrAdminController extends Controller
{
    public function index(): View
    {
        $tracked = User::whereIn('id', DB::table('coach_hr_coaches')->pluck('user_id'))->with('role')->orderBy('last_name')->orderBy('name')->get();

        return view('admin.coach-hr.index', [
            'tracked' => $tracked,
            'candidates' => User::where('status', 'active')->whereHas('role', fn ($q) => $q->whereIn('slug', ['coach', 'admin']))
                ->whereNotIn('id', $tracked->pluck('id'))->orderBy('last_name')->orderBy('name')->get(),
            'rates' => ['km' => CoachHr::rate('km'), 'meal' => CoachHr::rate('meal'), 'special' => CoachHr::rate('special')],
            'packages' => CoachHrPackage::ordered()->get()->groupBy('activity'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['user_id' => ['required', 'exists:users,id']]);
        DB::table('coach_hr_coaches')->insertOrIgnore(['user_id' => $data['user_id'], 'added_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', User::find($data['user_id'])->display_name . ' peut maintenant saisir ses heures et frais (espace coach → Mes heures et frais).');
    }

    /** Retire le coach de la liste ; ses heures et frais déjà saisis sont conservés. */
    public function destroy(User $user): RedirectResponse
    {
        DB::table('coach_hr_coaches')->where('user_id', $user->id)->delete();

        return back()->with('success', $user->display_name . ' ne fait plus partie des coachs suivis (ses saisies sont conservées).');
    }

    public function rates(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'km' => ['required', 'numeric', 'min:0', 'max:5'],
            'meal' => ['required', 'numeric', 'min:0', 'max:200'],
            'special' => ['required', 'numeric', 'min:0', 'max:500'],
        ]);
        foreach ($data as $k => $euros) {
            CommitteeSetting::updateOrCreate(['key' => 'hr_' . $k . '_rate'], ['value' => (string) (int) round($euros * 100), 'updated_by' => $request->user()->id]);
        }

        return back()->with('success', 'Taux enregistrés. Ils s\'appliquent aux nouvelles saisies ; les lignes déjà saisies gardent leur taux.');
    }

    // ---------------------------------------------------------------- forfaits d'heures

    public function storePackage(Request $request): RedirectResponse
    {
        $data = $this->packageData($request);
        CoachHrPackage::create($data + ['position' => (int) CoachHrPackage::where('activity', $data['activity'])->max('position') + 1]);

        return redirect()->to(route('admin.coach-hr.index') . '#forfaits')->with('success', 'Forfait ajouté.');
    }

    public function updatePackage(Request $request, CoachHrPackage $package): RedirectResponse
    {
        $package->update($this->packageData($request) + ['is_active' => $request->boolean('is_active')]);

        return redirect()->to(route('admin.coach-hr.index') . '#forfaits')->with('success', 'Forfait modifié. Les forfaits déjà saisis par les coachs ne changent pas.');
    }

    public function destroyPackage(CoachHrPackage $package): RedirectResponse
    {
        $package->delete(); // les saisies gardent leur libellé et leurs heures

        return redirect()->to(route('admin.coach-hr.index') . '#forfaits')->with('success', 'Forfait supprimé. Les forfaits déjà saisis par les coachs sont conservés.');
    }

    private function packageData(Request $request): array
    {
        $data = $request->validate([
            'activity' => ['required', \Illuminate\Validation\Rule::in(CoachHr::PACKAGE_ACTIVITIES)],
            'label' => ['required', 'string', 'max:80'],
            'hours' => ['required', 'numeric', 'min:0.25', 'max:24'],
        ]);

        return ['activity' => $data['activity'], 'label' => trim($data['label']), 'minutes' => (int) round(((float) $data['hours']) * 60)];
    }
}
