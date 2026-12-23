<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\CoachExpense;
use App\Models\CoachHrPackage;
use App\Models\CoachTimeEntry;
use App\Models\CoachWeekTemplate;
use App\Models\User;
use App\Services\CoachHrReport;
use App\Support\CoachHr;
use App\Support\TrainingCalendar;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Espace coach → Mes heures et frais : le coach saisit lui-même ses heures (début, fin, activité) ou des forfaits,
 * et, sur la page « Déplacements et frais », ses déplacements (lieu, km), repas, hébergements et autres frais.
 * Pas de validation. Semaine type facultative.
 * Les mêmes vues servent, en lecture seule, à l'admin et aux membres du comité « Accès RH ».
 */
class CoachHoursController extends Controller
{
    public function __construct(private CoachHrReport $report) {}

    // ---------------------------------------------------------------- semaine

    public function week(Request $request): View
    {
        $user = $this->tracked($request);

        return $this->weekView($request, $user, false);
    }

    /** Lecture seule (admin, comité « Accès RH »). */
    public function showCoach(Request $request, User $coach): View
    {
        abort_unless(CoachHr::isTracked($coach), 404);

        return $this->weekView($request, $coach, true);
    }

    private function weekView(Request $request, User $user, bool $readOnly): View
    {
        $monday = CoachHr::monday($request->query('semaine'));
        $sunday = $monday->copy()->addDays(6);
        $data = $this->report->forPeriod($user->id, $monday, $sunday);

        // Congés approuvés de la semaine (module « Mes congés ») : affichés sur chaque jour, sans compter d'heures
        $leaves = \App\Models\LeaveRequest::where('user_id', $user->id)->where('status', 'approuvee')->overlapping($monday, $sunday)->get();

        $days = collect(range(0, 6))->map(function ($i) use ($monday, $data, $leaves) {
            $d = $monday->copy()->addDays($i);

            return [
                'date' => $d,
                'period' => TrainingCalendar::periodFor($d),
                'holiday' => CoachHr::holidayName($d),
                'leaves' => $leaves->filter(fn ($l) => $d->between($l->starts_on, $l->ends_on))->values(),
                'entries' => $data['entries']->filter(fn ($e) => $e->date->equalTo($d))->values(),
                'expenses' => $data['expenses']->filter(fn ($x) => $x->date->equalTo($d))->values(),
            ];
        });

        // Récapitulatif en haut : la semaine affichée, son mois, son année, depuis le début
        // (jour de référence : aujourd'hui s'il est dans la semaine affichée, sinon le lundi)
        $ref = today()->between($monday, $sunday) ? today() : $monday->copy();
        $recap = [
            'Semaine ' . $monday->isoWeek() => $this->report->recap($user->id, $monday, $sunday),
            ucfirst($ref->locale('fr')->translatedFormat('F Y')) => $this->report->recap($user->id, $ref->copy()->startOfMonth(), $ref->copy()->endOfMonth()),
            'Année ' . $ref->year => $this->report->recap($user->id, $ref->copy()->startOfYear(), $ref->copy()->endOfYear()),
            'Depuis le début' => $this->report->recap($user->id),
        ];

        // Récapitulatif semaine par semaine (en bas) : année choisie, par défaut celle de la semaine affichée
        $years = range((int) today()->year + 1, max(2024, (int) today()->year - 5));
        $year = in_array((int) $request->query('annee'), $years, true) ? (int) $request->query('annee') : $monday->isoWeekYear;

        return view('coach.hours.week', [
            'coach' => $user,
            'readOnly' => $readOnly,
            'monday' => $monday,
            'days' => $days,
            'totals' => $data['totals'],
            'recap' => $recap,
            'weeks' => $this->report->weekly($user->id, $year),
            'year' => $year,
            'years' => $years,
            'hasTemplate' => CoachWeekTemplate::where('user_id', $user->id)->exists(),
            'rates' => ['km' => CoachHr::rate('km'), 'meal' => CoachHr::rate('meal'), 'special' => CoachHr::rate('special')],
            'packages' => $readOnly ? collect() : CoachHrPackage::active()->ordered()->get(),
        ]);
    }

    // ---------------------------------------------------------------- heures

    public function storeEntry(Request $request): RedirectResponse
    {
        $user = $this->tracked($request);
        CoachTimeEntry::create(CoachTimeEntry::computed($this->entryData($request) + ['user_id' => $user->id]));

        return back()->with('success', 'Heures enregistrées.');
    }

    public function updateEntry(Request $request, CoachTimeEntry $entry): RedirectResponse
    {
        $user = $this->tracked($request);
        abort_unless($entry->user_id === $user->id, 403);
        if ($entry->isPackage()) {
            return $this->updatePackage($request, $entry);
        }
        $data = CoachTimeEntry::computed($this->entryData($request));
        // Le forfait spécial déjà enregistré est conservé si la ligne reste « spéciale »
        if ($entry->special_rate_cents !== null && $data['special_rate_cents'] !== null) {
            $data['special_rate_cents'] = $entry->special_rate_cents;
        }
        $entry->update($data);

        return back()->with('success', 'Ligne modifiée.');
    }

    public function destroyEntry(Request $request, CoachTimeEntry $entry): RedirectResponse
    {
        $user = $this->tracked($request);
        abort_unless($entry->user_id === $user->id, 403);
        $entry->delete();

        return back()->with('success', 'Ligne supprimée.');
    }

    private function entryData(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'day_part' => ['nullable', Rule::in(array_keys(CoachHr::DAY_PARTS))],
            'activity' => ['required', Rule::in(array_keys(CoachHr::ACTIVITIES))],
            'comment' => ['nullable', 'string', 'max:500'],
        ], ['ends_at.after' => "L'heure de fin doit être après l'heure de début."]);
    }

    // ---------------------------------------------------------------- forfaits d'heures

    /** Forfait d'heures pour un jour : choisi dans la liste de l'admin, ou libre (« Autre »). */
    public function storePackage(Request $request): RedirectResponse
    {
        $user = $this->tracked($request);
        CoachTimeEntry::create($this->packageData($request) + ['user_id' => $user->id]);

        return back()->with('success', 'Forfait enregistré.');
    }

    private function updatePackage(Request $request, CoachTimeEntry $entry): RedirectResponse
    {
        $entry->update($this->packageData($request));

        return back()->with('success', 'Forfait modifié.');
    }

    private function packageData(Request $request): array
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'activity' => ['required', Rule::in(CoachHr::PACKAGE_ACTIVITIES)],
            'package' => ['required', 'regex:/^(\d+|autre)$/'],
            'label' => ['nullable', 'required_if:package,autre', 'string', 'max:80'],
            'hours' => ['nullable', 'required_if:package,autre', 'numeric', 'min:0.25', 'max:24'],
            'comment' => ['nullable', 'string', 'max:500'],
        ], [
            'package.required' => 'Choisissez un forfait.',
            'label.required_if' => 'Indiquez le libellé du forfait (ex. : Journée complète).',
            'hours.required_if' => "Indiquez le nombre d'heures du forfait.",
        ]);

        if ((string) $data['package'] === 'autre') {
            return CoachTimeEntry::packageData($data['date'], $data['activity'], trim($data['label']),
                (int) round(((float) $data['hours']) * 60), null, $data['comment'] ?? null);
        }

        $package = CoachHrPackage::active()->where('activity', $data['activity'])->find((int) $data['package']);
        if (! $package) {
            throw \Illuminate\Validation\ValidationException::withMessages(['package' => 'Ce forfait ne correspond pas au type choisi.']);
        }

        return CoachTimeEntry::packageData($data['date'], $data['activity'], $package->label, $package->minutes, $package->id, $data['comment'] ?? null);
    }

    // ---------------------------------------------------------------- frais

    /** Page « Déplacements et frais » : saisie et liste de l'année, mois par mois. */
    public function expenses(Request $request): View
    {
        $user = $this->tracked($request);
        $years = range((int) today()->year + 1, max(2024, (int) today()->year - 5));
        $year = in_array((int) $request->query('annee'), $years, true) ? (int) $request->query('annee') : (int) today()->year;
        $list = CoachExpense::where('user_id', $user->id)
            ->whereBetween('date', ["{$year}-01-01", "{$year}-12-31"])
            ->orderByDesc('date')->orderByDesc('id')->get();
        $date = $request->query('date');

        return view('coach.hours.expenses', [
            'year' => $year,
            'years' => $years,
            'months' => $list->groupBy(fn ($x) => $x->date->format('Y-m')),
            'totals' => $this->report->totals(collect(), $list),
            'newDate' => $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? Carbon::parse($date) : today(),
            'rates' => ['km' => CoachHr::rate('km'), 'meal' => CoachHr::rate('meal')],
            // Compétitions proposées dans le formulaire : des 6 derniers mois aux 3 prochains
            'competitions' => \App\Models\Competition::whereBetween('starts_on', [today()->subMonths(6), today()->addMonths(3)])
                ->orderByDesc('starts_on')->get(['id', 'title', 'starts_on', 'city']),
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $user = $this->tracked($request);
        CoachExpense::create($this->expenseData($request) + [
            'user_id' => $user->id, 'km_rate_cents' => CoachHr::rate('km'), 'meal_rate_cents' => CoachHr::rate('meal'),
        ]);

        return back()->with('success', 'Frais enregistrés.');
    }

    public function updateExpense(Request $request, CoachExpense $expense): RedirectResponse
    {
        $user = $this->tracked($request);
        abort_unless($expense->user_id === $user->id, 403);
        if ($expense->isReimbursed()) {
            return back()->with('error', 'Ces frais ont été remboursés le ' . $expense->reimbursed_on->format('d/m/Y') . ' : ils ne peuvent plus être modifiés.');
        }
        $expense->update($this->expenseData($request)); // taux d'origine conservés

        return back()->with('success', 'Frais modifiés.');
    }

    public function destroyExpense(Request $request, CoachExpense $expense): RedirectResponse
    {
        $user = $this->tracked($request);
        abort_unless($expense->user_id === $user->id, 403);
        if ($expense->isReimbursed()) {
            return back()->with('error', 'Ces frais ont été remboursés : ils ne peuvent plus être supprimés.');
        }
        $expense->delete();

        return back()->with('success', 'Frais supprimés.');
    }

    private function expenseData(Request $request): array
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'max:200'],
            'route' => ['nullable', 'string', 'max:200'],
            'km' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'km_one_way' => ['nullable', 'numeric', 'min:0', 'max:2500'],
            'round_trip' => ['nullable', 'boolean'],
            'competition_id' => ['nullable', 'integer', 'exists:competitions,id'],
            'meals' => ['nullable', 'integer', 'min:0', 'max:50'],
            'nights' => ['nullable', 'integer', 'min:0', 'max:30'],
            'lodging' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'other_label' => ['nullable', 'string', 'max:120'],
            'other' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'comment' => ['nullable', 'string', 'max:500'],
        ], ['reason.required' => 'Indiquez le motif (ex. : compétition à Niort).']);

        // Km aller (× 2 si aller-retour) ; l'ancien champ « km » total reste accepté
        $oneWay = isset($data['km_one_way']) ? (float) $data['km_one_way'] : null;
        $roundTrip = $oneWay !== null && $request->boolean('round_trip');
        $km = $oneWay !== null ? $oneWay * ($roundTrip ? 2 : 1) : (float) ($data['km'] ?? 0);

        return [
            'date' => $data['date'], 'reason' => $data['reason'], 'route' => $data['route'] ?? null,
            'km' => $km, 'km_one_way' => $oneWay ?: null, 'round_trip' => $roundTrip && $oneWay > 0,
            'competition_id' => $data['competition_id'] ?? null, 'meals' => (int) ($data['meals'] ?? 0), 'nights' => (int) ($data['nights'] ?? 0),
            'lodging_cents' => (int) round(((float) ($data['lodging'] ?? 0)) * 100),
            'other_label' => $data['other_label'] ?? null, 'other_cents' => (int) round(((float) ($data['other'] ?? 0)) * 100),
            'comment' => $data['comment'] ?? null,
        ];
    }

    // ---------------------------------------------------------------- semaine type

    public function template(Request $request): View
    {
        $user = $this->tracked($request);

        return view('coach.hours.template', [
            'lines' => CoachWeekTemplate::where('user_id', $user->id)->orderBy('period')->orderBy('day_of_week')->orderBy('starts_at')->get()->groupBy('period'),
        ]);
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $user = $this->tracked($request);
        $data = $request->validate([
            'period' => ['required', Rule::in(array_keys(CoachHr::PERIODS))],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'activity' => ['required', Rule::in(array_keys(CoachHr::ACTIVITIES))],
            'comment' => ['nullable', 'string', 'max:255'],
        ], ['ends_at.after' => "L'heure de fin doit être après l'heure de début."]);
        CoachWeekTemplate::create($data + ['user_id' => $user->id]);

        return back()->with('success', 'Ligne ajoutée à votre semaine type.');
    }

    public function destroyTemplate(Request $request, CoachWeekTemplate $line): RedirectResponse
    {
        $user = $this->tracked($request);
        abort_unless($line->user_id === $user->id, 403);
        $line->delete();

        return back()->with('success', 'Ligne retirée de la semaine type.');
    }

    /** Remplit la semaine avec la semaine type (période de chaque jour d'après le calendrier des vacances). Les lignes identiques déjà saisies sont ignorées. */
    public function fillWeek(Request $request): RedirectResponse
    {
        $user = $this->tracked($request);
        $monday = CoachHr::monday($request->input('semaine'));
        $lines = CoachWeekTemplate::where('user_id', $user->id)->get();
        $added = 0;

        for ($i = 0; $i < 7; $i++) {
            $d = $monday->copy()->addDays($i);
            $period = TrainingCalendar::periodFor($d);
            foreach ($lines->where('period', $period)->where('day_of_week', $d->dayOfWeekIso) as $l) {
                $exists = CoachTimeEntry::where('user_id', $user->id)->where('date', $d->toDateString())
                    ->where('starts_at', $l->starts_at)->where('ends_at', $l->ends_at)->exists();
                if (! $exists) {
                    CoachTimeEntry::create(CoachTimeEntry::computed([
                        'user_id' => $user->id, 'date' => $d->toDateString(), 'starts_at' => $l->starts_at, 'ends_at' => $l->ends_at,
                        'activity' => $l->activity, 'comment' => $l->comment,
                    ]));
                    $added++;
                }
            }
        }

        return redirect()->route('coach.hours.index', ['semaine' => $monday->toDateString()])
            ->with('success', $added ? "{$added} ligne(s) ajoutée(s) depuis votre semaine type : vérifiez et corrigez si besoin." : 'Rien à ajouter : la semaine type est vide pour ces jours, ou déjà saisie.');
    }

    /** Vide une semaine (heures et forfaits ; frais seulement si demandé) pour la refaire. */
    public function clearWeek(Request $request): RedirectResponse
    {
        $user = $this->tracked($request);
        $request->validate(['semaine' => ['required', 'date_format:Y-m-d'], 'frais' => ['nullable', 'boolean']]);
        $monday = CoachHr::monday($request->input('semaine'));
        $range = [$monday->toDateString(), $monday->copy()->addDays(6)->toDateString()];

        $hours = CoachTimeEntry::where('user_id', $user->id)->whereBetween('date', $range)->delete();
        $expenses = $request->boolean('frais') ? CoachExpense::where('user_id', $user->id)->whereBetween('date', $range)->delete() : 0;

        $message = $hours || $expenses
            ? "Semaine vidée : {$hours} ligne(s) d'heures et de forfaits supprimée(s)" . ($request->boolean('frais') ? ", {$expenses} ligne(s) de frais" : '') . '.'
            : 'La semaine était déjà vide.';

        return redirect()->route('coach.hours.index', ['semaine' => $monday->toDateString()])->with('success', $message);
    }

    // ---------------------------------------------------------------- PDF

    public function pdf(Request $request): Response
    {
        return $this->makePdf($request, $this->tracked($request));
    }

    public function pdfCoach(Request $request, User $coach): Response
    {
        abort_unless(CoachHr::isTracked($coach), 404);

        return $this->makePdf($request, $coach);
    }

    private function makePdf(Request $request, User $user): Response
    {
        $data = $request->validate([
            'du' => ['nullable', 'date_format:Y-m-d'],
            'au' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:du'],
            'semaine' => ['nullable', 'date_format:Y-m-d'],
        ]);
        if (! empty($data['du']) && ! empty($data['au'])) {
            $from = Carbon::parse($data['du']);
            $to = Carbon::parse($data['au']);
            abort_if($from->diffInDays($to) > 400, 422, 'Période trop longue (400 jours au maximum).');
        } else {
            $from = CoachHr::monday($data['semaine'] ?? null);
            $to = $from->copy()->addDays(6);
        }

        $report = $this->report->forPeriod($user->id, $from, $to);
        $pdf = Pdf::loadView('coach.hours.pdf', ['coach' => $user, 'from' => $from, 'to' => $to] + $report)->setPaper('a4');

        return $pdf->download('heures-' . \Illuminate\Support\Str::slug($user->display_name) . '-' . $from->format('Y-m-d') . '-' . $to->format('Y-m-d') . '.pdf');
    }

    /** Coach suivi par le module (sinon 403). */
    private function tracked(Request $request): User
    {
        $user = $request->user();
        abort_unless(CoachHr::isTracked($user), 403, "Le module « Mes heures et frais » n'est pas activé pour votre compte. Demandez à l'administrateur.");

        return $user;
    }
}
