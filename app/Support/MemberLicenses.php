<?php

namespace App\Support;

use App\Models\FfnLicense;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Licences FFN d'une saison pour des adhésions (liste admin des adhérents, liste du comité directeur).
 * Saison FFN = année de fin (2026-2027 → 2027). Licence trouvée par l'IUF de la fiche adhérent,
 * sinon par nom + prénom + date de naissance. Un seul chargement pour toute la liste.
 */
class MemberLicenses
{
    /** @return array<int, FfnLicense> [membership_id => licence] */
    public static function forMemberships(string $season, Collection $memberships): array
    {
        $ffnSeason = (int) substr($season, 5, 4);
        try {
            $all = FfnLicense::where('season', $ffnSeason)->get(['id', 'iuf', 'last_name', 'first_name', 'birth_date', 'city', 'postal_code', 'license_type']);
        } catch (\Throwable $e) {
            return [];
        }
        $cle = fn ($v) => Str::lower(Str::ascii(preg_replace('/[^\p{L}]/u', '', (string) $v)));
        $byIuf = $all->keyBy(fn ($l) => (string) $l->iuf);
        $byName = $all->keyBy(fn ($l) => $cle($l->last_name) . '|' . $cle($l->first_name) . '|' . $l->birth_date?->toDateString());

        $out = [];
        foreach ($memberships as $m) {
            $p = $m->member;
            $l = ($p->ffn_iuf ? $byIuf[(string) $p->ffn_iuf] ?? null : null)
                ?? ($p->birth_date ? $byName[$cle($p->last_name) . '|' . $cle($p->first_name) . '|' . $p->birth_date->toDateString()] ?? null : null);
            if ($l) {
                $out[$m->id] = $l;
            }
        }

        return $out;
    }
}
