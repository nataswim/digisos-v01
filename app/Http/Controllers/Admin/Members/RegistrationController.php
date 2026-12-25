<?php

namespace App\Http\Controllers\Admin\Members;

use App\Models\Member;
use App\Models\Membership;
use App\Models\RegistrationFile;
use App\Models\RegistrationRequest;
use App\Support\Registration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Admin / éditeur → Adhérents → Dossiers en ligne : suivi des dossiers d'inscription remplis par les familles,
 * statut (papier reçu, pièces manquantes, complet), puis « Enregistrer dans les adhérents » (fiche + adhésion + règlements).
 */
class RegistrationController extends MembersArea
{
    public function index(Request $request): View
    {
        $season = (string) $request->query('saison', Registration::season());
        $status = array_key_exists((string) $request->query('statut'), RegistrationRequest::STATUSES) ? $request->query('statut') : null;
        $base = RegistrationRequest::where('season', $season);

        return $this->membersView('registrations.index', [
            'season' => $season,
            'status' => $status,
            'seasons' => RegistrationRequest::distinct()->orderByDesc('season')->pluck('season')->push(Registration::season())->unique()->sortDesc()->values(),
            'counts' => (clone $base)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'requests' => (clone $base)->with('swimmers')->withCount('files')
                ->when($status, fn ($q, $v) => $q->where('status', $v), fn ($q) => $q->where('status', '!=', 'brouillon'))
                ->orderByDesc('submitted_at')->orderByDesc('id')->get(),
        ]);
    }

    public function show(RegistrationRequest $registration): View
    {
        $registration->load('swimmers.category', 'files.swimmer', 'swimmers.member');

        return $this->membersView('registrations.show', [
            'r' => $registration,
            'total' => Registration::total($registration),
            'checklist' => Registration::checklist($registration),
            'matches' => $registration->swimmers->mapWithKeys(fn ($s) => [$s->id => $this->findMember($s->last_name, $s->first_name, $s->birth_date)]),
        ]);
    }

    public function update(Request $request, RegistrationRequest $registration): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(RegistrationRequest::STATUSES))],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
        $registration->update($data + [
            'handled_by' => $request->user()->id,
            'paper_received_at' => in_array($data['status'], ['papier_recu', 'complet', 'importe'], true) ? ($registration->paper_received_at ?? now()) : $registration->paper_received_at,
        ]);

        return back()->with('success', 'Pré-inscription mise à jour.');
    }

    /** Crée (ou met à jour) la fiche adhérent, l'adhésion de la saison et l'échéancier des règlements. */
    public function import(Request $request, RegistrationRequest $registration): RedirectResponse
    {
        $registration->load('swimmers.category', 'swimmers.member', 'files');
        $r = $registration;
        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($r, $request, &$created, &$updated) {
            $h = $r->household ?? [];
            $guardians = array_values(array_filter([
                ! empty($h['guardian_name']) ? ['name' => $h['guardian_name'], 'relation' => $h['guardian_relation'] ?? 'Responsable légal',
                    'phone' => $h['mobile1'] ?? null, 'email' => $r->contact_email] : null,
                ! empty($h['email2']) || ! empty($h['mobile2']) ? ['name' => null, 'relation' => 'Second contact', 'phone' => $h['mobile2'] ?? null, 'email' => $h['email2'] ?? null] : null,
            ]));
            foreach ($r->swimmers as $s) {
                $member = $s->member ?? $this->findMember($s->last_name, $s->first_name, $s->birth_date);
                $values = [
                    'last_name' => $s->last_name, 'first_name' => $s->first_name, 'gender' => $s->sex, 'birth_date' => $s->birth_date,
                    'birth_place' => $s->birth_place, 'address' => $h['address'] ?? null, 'postal_code' => $h['postal_code'] ?? null,
                    'city' => $h['city'] ?? null, 'phone1' => $h['mobile1'] ?? ($h['phone_fixe1'] ?? null), 'phone2' => $h['mobile2'] ?? ($h['phone_fixe1'] ?? null),
                    'email' => $r->contact_email, 'image_rights' => $s->image_rights,
                    'guardians' => $s->isMinor() ? $guardians : ($member?->guardians ?? []),
                ];
                if ($member) {
                    $member->update(array_filter($values, fn ($v) => $v !== null && $v !== []));
                    $updated++;
                } else {
                    $member = Member::create($values);
                    $created++;
                }
                $membership = Membership::firstOrNew(['member_id' => $member->id, 'season' => $r->season]);
                $items = ['fiche' => $r->paper_received_at !== null,
                    'photo' => $s->situation !== 'nouveau' || $r->files->where('kind', 'photo')->where('registration_swimmer_id', $s->id)->isNotEmpty(),
                    'reglement' => false, 'caution' => false];
                $membership->fill([
                    'situation' => $s->situation, 'member_category_id' => $s->member_category_id, 'price_cents' => $s->price_cents,
                    'discount_cents' => $s->discount_cents, 'status' => $r->status === 'complet' ? 'complet' : 'en_cours',
                    'file_items' => $items, 'file_complete' => $r->status === 'complet',
                    'pass_sport' => (bool) data_get($r->payment, 'pass_sport'), 'pass_sport_code' => data_get($r->payment, 'pass_sport_code'),
                    'payment_certificate' => false,
                    'observations' => trim(($membership->observations ? $membership->observations . "\n" : '') . "Pré-inscription en ligne {$r->reference}"
                        . ($s->group_wish ? " — groupe souhaité : {$s->group_wish}" : '') . ' — ' . (\App\Models\RegistrationSwimmer::PRACTICES[$s->practice] ?? '')),
                ])->save();
                // Échéancier des chèques ou virement (non encaissés), seulement si l'adhésion n'a encore aucun règlement
                if ($membership->payments()->doesntExist() && $s->amount_cents > 0) {
                    $mode = data_get($r->payment, 'mode');
                    if ($mode === 'cheques') {
                        $n = max(1, min(4, (int) data_get($r->payment, 'cheques', 1)));
                        $base = intdiv($s->amount_cents, $n);
                        foreach (array_slice(Registration::CHEQUE_DATES, 0, $n) as $i => $md) {
                            $membership->payments()->create(['method' => 'cheque', 'amount_cents' => $i === 0 ? $s->amount_cents - $base * ($n - 1) : $base,
                                'cashed_on' => Carbon::parse(substr($r->season, 0, 4) . '-' . $md), 'is_cashed' => false, 'reference' => $r->reference]);
                        }
                    } elseif ($mode === 'virement') {
                        $membership->payments()->create(['method' => 'virement', 'amount_cents' => $s->amount_cents, 'is_cashed' => false, 'reference' => $r->reference]);
                    }
                }
                $s->update(['member_id' => $member->id, 'membership_id' => $membership->id]);
            }
            $r->update(['status' => 'importe', 'imported_at' => now(), 'handled_by' => $request->user()->id]);
        });

        return redirect()->route($this->membersRoute('registrations.show'), $r)
            ->with('success', "Enregistré dans les adhérents : {$created} fiche(s) créée(s), {$updated} mise(s) à jour, adhésions {$r->season} prêtes.");
    }

    public function pdf(RegistrationRequest $registration)
    {
        $registration->load('swimmers.category', 'files');

        return Pdf::loadView('public.registration.pdf', ['r' => $registration, 'total' => Registration::total($registration)])
            ->setPaper('a4')->download('dossier-inscription-' . Str::slug($registration->reference) . '.pdf');
    }

    public function file(RegistrationRequest $registration, RegistrationFile $file)
    {
        abort_unless($file->registration_request_id === $registration->id && Storage::disk(RegistrationRequest::DISK)->exists($file->path), 404);
        $ext = pathinfo($file->path, PATHINFO_EXTENSION);

        return Storage::disk(RegistrationRequest::DISK)->response($file->path, Str::slug(pathinfo($file->original_name, PATHINFO_FILENAME)) . '.' . $ext, [
            'Content-Type' => ['pdf' => 'application/pdf', 'png' => 'image/png'][$ext] ?? 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(RegistrationRequest $registration): RedirectResponse
    {
        $season = $registration->season;
        $registration->delete();

        return redirect()->route($this->membersRoute('registrations.index'), ['saison' => $season])->with('success', 'Pré-inscription supprimée.');
    }

    private function findMember(string $last, string $first, $birth): ?Member
    {
        if (! $birth) {
            return null;
        }

        return Member::whereDate('birth_date', Carbon::parse($birth)->toDateString())->get()
            ->first(fn ($m) => Str::lower(Str::ascii($m->last_name)) === Str::lower(Str::ascii($last))
                && Str::lower(Str::ascii($m->first_name)) === Str::lower(Str::ascii($first)));
    }
}
