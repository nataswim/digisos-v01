<?php

namespace App\Http\Controllers;

use App\Models\MemberCategory;
use App\Models\PlanningGroup;
use App\Models\RegistrationFile;
use App\Models\RegistrationRequest;
use App\Models\RegistrationSwimmer;
use App\Support\AccountMembers;
use App\Support\Registration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pré-inscription en ligne (public, sans compte obligatoire) : nouveaux adhérents et renouvellements.
 * Le dossier se reprend par un lien secret. À la fin, la famille télécharge le PDF rempli, le signe et le dépose au club.
 * Santé : seul le résultat du questionnaire est enregistré ; réponses et fiche sanitaire vont seulement dans le PDF.
 */
class PublicRegistrationController extends Controller
{
    public const MAX_SWIMMERS = 6;

    public function start(Request $request): View
    {
        return view('public.registration.start', [
            'season' => Registration::season(),
            'members' => $request->user() ? AccountMembers::for($request->user()) : collect(),
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        $user = $request->user();
        $r = RegistrationRequest::open(Registration::season(), $user);

        // Renouvellement depuis un compte : adhérents et coordonnées pré-remplis
        if ($user && $request->boolean('prefill')) {
            $members = AccountMembers::for($user);
            foreach ($members->values() as $i => $m) {
                $r->swimmers()->create([
                    'last_name' => $m->last_name, 'first_name' => $m->first_name, 'birth_date' => $m->birth_date,
                    'birth_place' => $m->birth_place, 'sex' => $m->gender, 'situation' => 'renouvellement', 'position' => $i,
                ]);
            }
            if ($first = $members->first()) {
                $g = array_values((array) $first->guardians)[0] ?? [];
                $r->update(['household' => [
                    'address' => $first->address, 'postal_code' => $first->postal_code, 'city' => $first->city,
                    'mobile1' => $first->phone1, 'mobile2' => $first->phone2, 'email2' => null,
                    'guardian_name' => $g['name'] ?? null, 'guardian_relation' => $g['relation'] ?? null,
                ], 'contact_email' => $first->email ?: $user->email]);
            }
        }

        return redirect()->route('registration.step', [$r->token, 'adherents']);
    }

    /** Récapitulatif du dossier (et point de reprise). */
    public function show(string $token): View
    {
        $r = $this->find($token);

        return view('public.registration.recap', ['r' => $r, 'done' => Registration::done($r), 'total' => Registration::total($r)]);
    }

    public function step(string $token, string $step): View|RedirectResponse
    {
        $r = $this->find($token);
        abort_unless(array_key_exists($step, Registration::STEPS), 404);
        if (! $r->isEditable()) {
            return redirect()->route('registration.show', $token)->with('warning', 'Ce dossier est déjà pris en charge par le club : il ne peut plus être modifié en ligne.');
        }
        if ($step !== 'adherents' && $r->swimmers->isEmpty()) {
            return redirect()->route('registration.step', [$token, 'adherents'])->with('warning', 'Commencez par indiquer le ou les adhérents.');
        }

        return view('public.registration.step', [
            'r' => $r, 'step' => $step, 'done' => Registration::done($r),
            'categories' => Registration::categories(),
            'groups' => PlanningGroup::active()->ordered()->pluck('name'),
            'total' => Registration::total($r),
        ]);
    }

    public function save(Request $request, string $token, string $step): RedirectResponse
    {
        $r = $this->find($token);
        abort_unless(array_key_exists($step, Registration::STEPS) && $step !== 'envoi', 404);
        abort_unless($r->isEditable(), 403);

        match ($step) {
            'adherents' => $this->saveSwimmers($request, $r),
            'coordonnees' => $this->saveHousehold($request, $r),
            'pratique' => $this->savePractice($request, $r),
            'autorisations' => $this->saveAuthorizations($request, $r),
            'reglement' => $this->savePayment($request, $r),
            'pieces' => null,
        };

        $keys = array_keys(Registration::STEPS);
        $next = $keys[array_search($step, $keys, true) + 1] ?? 'envoi';

        return redirect()->route('registration.step', [$token, $next])->with('success', 'Étape enregistrée.');
    }

    // ------------------------------------------------------------------ étapes

    private function saveSwimmers(Request $request, RegistrationRequest $r): void
    {
        $data = $request->validate([
            's' => ['required', 'array', 'min:1', 'max:' . self::MAX_SWIMMERS],
            's.*.id' => ['nullable', 'integer'],
            's.*.remove' => ['nullable', 'boolean'],
            's.*.last_name' => ['required_unless:s.*.remove,1', 'nullable', 'string', 'max:100'],
            's.*.first_name' => ['required_unless:s.*.remove,1', 'nullable', 'string', 'max:100'],
            's.*.birth_name' => ['nullable', 'string', 'max:100'],
            's.*.birth_date' => ['required_unless:s.*.remove,1', 'nullable', 'date', 'before:today', 'after:1920-01-01'],
            's.*.birth_place' => ['nullable', 'string', 'max:120'],
            's.*.sex' => ['required_unless:s.*.remove,1', 'nullable', Rule::in(['F', 'M'])],
            's.*.nationality' => ['nullable', 'string', 'max:60'],
            's.*.situation' => ['required_unless:s.*.remove,1', 'nullable', Rule::in(['nouveau', 'renouvellement', 'retour'])],
        ], [
            's.*.last_name.required_unless' => 'Indiquez le nom de chaque adhérent.',
            's.*.first_name.required_unless' => 'Indiquez le prénom de chaque adhérent.',
            's.*.birth_date.required_unless' => 'Indiquez la date de naissance de chaque adhérent.',
            's.*.sex.required_unless' => 'Indiquez le sexe de chaque adhérent.',
            's.*.situation.required_unless' => 'Indiquez s\'il s\'agit d\'un nouvel adhérent ou d\'un renouvellement.',
        ]);
        $keep = [];
        foreach (array_values($data['s']) as $i => $row) {
            $existing = ! empty($row['id']) ? $r->swimmers()->find($row['id']) : null;
            if (! empty($row['remove'])) {
                $existing?->delete();
                continue;
            }
            $values = [
                'last_name' => mb_strtoupper(trim($row['last_name'])), 'first_name' => Str::title(trim($row['first_name'])),
                'birth_name' => $row['birth_name'] ?? null, 'birth_date' => $row['birth_date'], 'birth_place' => $row['birth_place'] ?? null,
                'sex' => $row['sex'], 'nationality' => $row['nationality'] ?? null, 'situation' => $row['situation'], 'position' => $i,
            ];
            $keep[] = ($existing ? tap($existing)->update($values) : $r->swimmers()->create($values))->id;
        }
        abort_if(empty($keep), 422, 'Il faut au moins un adhérent.');
        $r->load('swimmers');
        Registration::applyDiscounts($r->swimmers);
    }

    private function saveHousehold(Request $request, RegistrationRequest $r): void
    {
        $needsGuardian = $r->swimmers->contains(fn ($s) => $s->isMinor());
        $data = $request->validate([
            'address' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'regex:/^\d{5}$/'],
            'city' => ['required', 'string', 'max:120'],
            'email1' => ['required', 'email', 'max:255'],
            'email2' => ['nullable', 'email', 'max:255'],
            'phone_fixe1' => ['nullable', 'string', 'max:20'],
            'phone_fixe2' => ['nullable', 'string', 'max:20'],
            'mobile1' => ['required', 'string', 'max:20'],
            'mobile2' => ['nullable', 'string', 'max:20'],
            'guardian_name' => [$needsGuardian ? 'required' : 'nullable', 'string', 'max:150'],
            'guardian_relation' => ['nullable', 'string', 'max:50'],
            'father_job' => ['nullable', 'string', 'max:120'],
            'father_company' => ['nullable', 'string', 'max:120'],
            'mother_job' => ['nullable', 'string', 'max:120'],
            'mother_company' => ['nullable', 'string', 'max:120'],
            'payment_certificate' => ['required', Rule::in(['1', '0'])],
        ], [
            'postal_code.regex' => 'Le code postal doit compter 5 chiffres.',
            'email1.required' => 'Une adresse e-mail est nécessaire : c\'est notre moyen de communication privilégié.',
            'mobile1.required' => 'Indiquez au moins un téléphone portable.',
            'guardian_name.required' => 'Pour un mineur, indiquez le responsable légal.',
            'payment_certificate.required' => 'Indiquez si vous souhaitez une attestation de paiement.',
        ]);
        $first = empty($r->contact_email);
        $r->update(['household' => collect($data)->except('email1')->all() + ['address' => $data['address']], 'contact_email' => mb_strtolower($data['email1'])]);

        // Premier e-mail connu : lien pour reprendre le dossier plus tard
        if ($first) {
            rescue(fn () => Mail::raw(
                "Bonjour,\n\nVotre pré-inscription au CNBB ({$r->reference}) est enregistré en brouillon.\n"
                . "Pour le reprendre à tout moment : " . route('registration.show', $r->token) . "\n\n"
                . "Gardez ce lien pour vous : il donne accès à votre pré-inscription.\n\nCercle des Nageurs du Bocage Bressuirais",
                fn ($m) => $m->to($r->contact_email)->subject("Votre pré-inscription CNBB {$r->reference}")
            ), null, false);
        }
    }

    private function savePractice(Request $request, RegistrationRequest $r): void
    {
        $ids = Registration::categories()->pluck('id')->all();
        $data = $request->validate([
            'p' => ['required', 'array'],
            'p.*.practice' => ['required', Rule::in(array_keys(RegistrationSwimmer::PRACTICES))],
            'p.*.member_category_id' => ['required', Rule::in($ids)],
            'p.*.group_wish' => ['nullable', 'string', 'max:120'],
        ], [
            'p.*.practice.required' => 'Choisissez loisirs ou compétition pour chaque adhérent.',
            'p.*.member_category_id.required' => 'Choisissez la formule de chaque adhérent.',
        ]);
        foreach ($r->swimmers as $s) {
            $row = $data['p'][$s->id] ?? null;
            if (! $row) {
                continue;
            }
            $s->update(['practice' => $row['practice'], 'member_category_id' => $row['member_category_id'],
                'price_cents' => (int) MemberCategory::find($row['member_category_id'])?->price_cents, 'group_wish' => $row['group_wish'] ?? null]);
        }
        $r->load('swimmers');
        Registration::applyDiscounts($r->swimmers);
    }

    private function saveAuthorizations(Request $request, RegistrationRequest $r): void
    {
        $competitor = $r->swimmers->contains('practice', 'competition');
        $data = $request->validate([
            'auth' => ['required', 'array'],
            'auth.adhesion' => ['accepted'],
            'auth.urgence' => ['accepted'],
            'auth.reglement' => ['accepted'],
            'auth.antidopage' => [$competitor ? 'accepted' : 'nullable'],
            'signer' => ['required', 'string', 'max:150'],
            'img' => ['required', 'array'],
            'img.*' => ['required', Rule::in(['1', '0'])],
        ], [
            'auth.*.accepted' => 'Cette autorisation est nécessaire pour l\'inscription.',
            'signer.required' => 'Indiquez le nom de la personne qui signe (« Je soussigné(e) »).',
            'img.*.required' => 'Indiquez votre choix pour le droit à l\'image de chaque adhérent.',
        ]);
        $r->update(['authorizations' => array_map(fn ($v) => (bool) $v, $data['auth']) + ['signer' => $data['signer']]]);
        foreach ($r->swimmers as $s) {
            if (isset($data['img'][$s->id])) {
                $s->update(['image_rights' => $data['img'][$s->id] === '1']);
            }
        }
    }

    private function savePayment(Request $request, RegistrationRequest $r): void
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(array_keys(Registration::PAYMENT_MODES))],
            'cheques' => ['nullable', 'integer', 'min:1', 'max:4'],
            'payer' => ['nullable', 'string', 'max:150'],
            'bank' => ['nullable', 'string', 'max:100'],
            'coupons' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'ancv' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'pass_sport' => ['nullable', 'boolean'],
            'pass_sport_code' => ['nullable', 'string', 'max:40'],
            'details' => ['nullable', 'string', 'max:500'],
        ], ['mode.required' => 'Choisissez un moyen de règlement.']);
        $r->update(['payment' => $data + ['cheques' => (int) ($data['cheques'] ?? 1)]]);
    }

    // ------------------------------------------------------------------ pièces

    public function upload(Request $request, string $token): RedirectResponse
    {
        $r = $this->find($token);
        abort_unless($r->isEditable(), 403);
        $request->validate(Registration::fileRules() + [
            'kind' => ['required', Rule::in(array_keys(RegistrationFile::KINDS))],
            'swimmer' => ['nullable', 'integer'],
        ], ['file.mimes' => 'Fichier PDF, JPG ou PNG uniquement.', 'file.mimetypes' => 'Fichier PDF, JPG ou PNG uniquement.', 'file.max' => '8 Mo au maximum.']);
        abort_if($r->files()->count() >= 20, 422, 'Trop de pièces jointes.');
        $swimmer = $request->filled('swimmer') ? $r->swimmers()->findOrFail($request->integer('swimmer')) : null;
        $upload = $request->file('file');
        $ext = strtolower($upload->getClientOriginalExtension()) === 'pdf' ? 'pdf' : ($upload->extension() ?: 'jpg');
        $path = $upload->storeAs('registrations/' . $r->id, Str::random(40) . '.' . $ext, RegistrationRequest::DISK);
        $r->files()->create(['registration_swimmer_id' => $swimmer?->id, 'kind' => $request->input('kind'), 'path' => $path,
            'original_name' => mb_substr($upload->getClientOriginalName(), 0, 200), 'size' => $upload->getSize()]);

        return back()->with('success', 'Pièce jointe ajoutée.');
    }

    public function removeFile(string $token, RegistrationFile $file): RedirectResponse
    {
        $r = $this->find($token);
        abort_unless($r->isEditable() && $file->registration_request_id === $r->id, 403);
        Storage::disk(RegistrationRequest::DISK)->delete($file->path);
        $file->delete();

        return back()->with('success', 'Pièce jointe retirée.');
    }

    // ------------------------------------------------------------------ envoi + PDF

    /** Envoi de la pré-inscription, puis téléchargement du PDF à signer. */
    public function finish(string $token): Response
    {
        $r = $this->find($token);
        abort_unless($r->isEditable(), 403);
        $missing = collect(Registration::done($r))->except(['pieces', 'envoi'])->filter(fn ($ok) => ! $ok)->keys();
        if ($missing->isNotEmpty()) {
            return redirect()->route('registration.step', [$token, $missing->first()])->with('warning', 'Cette étape est à compléter avant de terminer le dossier.');
        }
        $first = $r->submitted_at === null;
        $r->update(['status' => $r->status === 'brouillon' ? 'envoye' : $r->status, 'submitted_at' => $r->submitted_at ?? now()]);
        $r->load('swimmers.category', 'files');

        if ($first) {
            $this->notifyClub($r);
        }

        return $this->pdf($r);
    }

    /** PDF de la pré-inscription, à imprimer et signer. */
    public function download(string $token): Response
    {
        $r = $this->find($token);
        $r->load('swimmers.category', 'files');

        return $this->pdf($r);
    }

    private function pdf(RegistrationRequest $r): Response
    {
        return Pdf::loadView('public.registration.pdf', ['r' => $r, 'total' => Registration::total($r)])
            ->setPaper('a4')->download('pre-inscription-cnbb-' . Str::slug($r->reference) . '.pdf');
    }

    private function notifyClub(RegistrationRequest $r): void
    {
        $names = $r->swimmers->map(fn ($s) => $s->first_name . ' ' . $s->last_name . ' (' . ($s->situation === 'nouveau' ? 'nouveau' : 'renouvellement') . ')')->implode(', ');
        rescue(fn () => Mail::raw(
            "Nouvelle pré-inscription en ligne : {$r->reference} — saison {$r->season}\n{$names}\n\n"
            . "Le papier signé doit être déposé au club. Suivi : " . route('admin.members.registrations.show', $r) . "\n",
            fn ($m) => $m->to(config('club.registration.email'))->subject("Dossier d'inscription {$r->reference}")
        ), null, false);
        if ($r->contact_email) {
            rescue(fn () => Mail::raw(
                "Bonjour,\n\nMerci ! Votre pré-inscription {$r->reference} est bien enregistrée.\n\n"
                . "Il reste à imprimer la fiche PDF, à la signer et à le déposer au club avec les pièces demandées :\n"
                . collect(Registration::checklist($r))->map(fn ($i) => '- ' . $i)->implode("\n") . "\n\n"
                . "Récapitulatif et PDF : " . route('registration.show', $r->token) . "\n\n"
                . "Où déposer : " . config('club.registration.deposit') . ".\n\nCercle des Nageurs du Bocage Bressuirais",
                fn ($m) => $m->to($r->contact_email)->subject("Pré-inscription CNBB {$r->reference} enregistrée")
            ), null, false);
        }
    }

    private function find(string $token): RegistrationRequest
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{48}$/', $token), 404);

        return RegistrationRequest::with(['swimmers.category', 'files'])->where('token', $token)->firstOrFail();
    }
}
