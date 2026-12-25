<?php

namespace App\Support;

use App\Models\MemberCategory;
use App\Models\Membership;
use App\Models\RegistrationRequest;
use App\Models\RegistrationSwimmer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Pré-inscription en ligne : étapes, tarifs et remises. Aucune donnée de santé (questionnaire et fiche sanitaire restent sur papier, gérés par le club).
 * Les réponses de santé et la fiche sanitaire ne sont jamais enregistrées : elles vont seulement dans le PDF à imprimer.
 */
class Registration
{
    /** clé => [titre court, titre long] */
    public const STEPS = [
        'adherents' => ['Adhérents', 'Le ou les adhérents'],
        'coordonnees' => ['Coordonnées', 'Coordonnées et responsable légal'],
        'pratique' => ['Pratique et tarif', 'Pratique, formule et tarif'],
        'autorisations' => ['Autorisations', 'Autorisations et règlement intérieur'],
        'reglement' => ['Règlement', 'Règlement de la cotisation'],
        'pieces' => ['Pièces', 'Pièces jointes (facultatif)'],
        'envoi' => ['Envoi et PDF', 'Vérifier et envoyer ma pré-inscription'],
    ];

    public const AUTHORIZATIONS = [
        'adhesion' => "J'autorise mon enfant (ou moi-même) à adhérer au CNBB, dans la pratique choisie.",
        'urgence' => "J'autorise les responsables du CNBB à faire pratiquer toute intervention médicale et chirurgicale en cas d'urgence.",
        'reglement' => "Je certifie avoir pris connaissance du règlement intérieur et sportif.",
        'antidopage' => "J'autorise un contrôle antidopage pour les compétiteurs.",
    ];

    public const CHEQUE_DATES = ['09-15', '10-15', '11-15', '12-15'];

    public const PAYMENT_MODES = [
        'cheques' => 'Chèque(s) : 1 à 4 chèques encaissés le 15/09, 15/10, 15/11 et 15/12',
        'virement' => 'Virement bancaire (joindre le justificatif)',
        'mixte' => 'Plusieurs moyens (chèques, virement, coupons sport, ANCV…) : à préciser',
    ];

    /** Saison d'inscription : à partir du 1er juin, la saison suivante. */
    public static function season(): string
    {
        $current = Membership::currentSeason();

        return today()->month >= 6 && today()->month < 9 ? Membership::nextSeason($current) : $current;
    }

    /** Formules proposées aux familles (catégories actives avec un tarif). */
    public static function categories(): Collection
    {
        return MemberCategory::where('is_active', true)->where('price_cents', '>', 0)->ordered()->get();
    }

    /** Remise famille : 2 adhésions = 10 € sur la moins chère, 3 et plus = 10 % sur chacune. */
    public static function applyDiscounts(Collection $swimmers): void
    {
        $paying = $swimmers->filter(fn ($s) => $s->price_cents > 0)->sortByDesc('price_cents')->values();
        foreach ($swimmers as $s) {
            $s->discount_cents = 0;
        }
        if ($paying->count() === 2) {
            $paying->last()->discount_cents = min(Membership::FAMILY_TWO_CENTS, $paying->last()->price_cents);
        } elseif ($paying->count() >= 3) {
            foreach ($paying as $s) {
                $s->discount_cents = (int) round($s->price_cents * Membership::FAMILY_THREE_PERCENT / 100);
            }
        }
        foreach ($swimmers as $s) {
            $s->save();
        }
    }

    public static function total(RegistrationRequest $r): int
    {
        return $r->swimmers->sum(fn ($s) => $s->amount_cents);
    }

    /** Échéancier des chèques : [date => montant en centimes]. */
    public static function chequePlan(RegistrationRequest $r): array
    {
        $n = max(1, min(4, (int) data_get($r->payment, 'cheques', 1)));
        $total = self::total($r);
        $year = (int) substr($r->season, 0, 4);
        $base = intdiv($total, $n);
        $plan = [];
        foreach (array_slice(self::CHEQUE_DATES, 0, $n) as $i => $md) {
            $plan[Carbon::parse($year . '-' . $md)->format('d/m/Y')] = $i === 0 ? $total - $base * ($n - 1) : $base;
        }

        return $plan;
    }

    /** Étapes déjà remplies (pour la barre de progression). */
    public static function done(RegistrationRequest $r): array
    {
        $h = $r->household ?? [];

        return [
            'adherents' => $r->swimmers->isNotEmpty(),
            'coordonnees' => ! empty($h['address']) && ! empty($r->contact_email),
            'pratique' => $r->swimmers->isNotEmpty() && $r->swimmers->every(fn ($s) => $s->practice && $s->member_category_id),
            'autorisations' => count(array_filter($r->authorizations ?? [])) >= 3 && $r->swimmers->every(fn ($s) => $s->image_rights !== null),
            'reglement' => ! empty(data_get($r->payment, 'mode')),
            'pieces' => true,
            'envoi' => $r->submitted_at !== null,
        ];
    }

    /** Pièces à joindre au dossier papier, par adhérent. */
    public static function checklist(RegistrationRequest $r): array
    {
        $items = ["La fiche d'inscription signée (une par adhérent)"];
        foreach ($r->swimmers as $s) {
            $who = $s->first_name;
            if ($s->situation === 'nouveau') {
                $items[] = "{$who} : une photo d'identité";
            }
        }
        $items[] = 'Le règlement de la cotisation (' . Membership::money(self::total($r)) . ')';
        $items[] = 'Un chèque de caution de 5,00 € pour la carte d\'entrée, à part';

        return $items;
    }

    public static function fileRules(): array
    {
        return ['file' => ['required', 'file', 'max:8192', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png']];
    }
}
