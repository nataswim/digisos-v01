<?php

namespace App\Services;

use App\Models\ClubRanking;
use App\Models\SwimPerformance;
use App\Models\SwimRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Ranking du club alimenté par les performances du site (import extraNat des performances, saisie des coachs).
 *
 * Pour chaque nageur, saison FFN, bassin et épreuve : meilleur temps validé en compétition ou meeting
 * (pas les contre-la-montre à l'entraînement, ni les DSQ / abandons / forfaits, ni les relais).
 *  - pas de ligne extraNat pour ce nageur → ligne « performances » ajoutée ;
 *  - ligne extraNat plus lente → ligne « performances » ajoutée, la ligne extraNat est mise de côté (is_shadowed) ;
 *  - ligne extraNat plus rapide ou égale → rien.
 * Les rangs du club sont recalculés (ordre des temps). Recalcul complet à chaque fois : simple et sans doublon.
 * Lancé automatiquement après chaque ajout / modification / suppression de performance et après un import du ranking.
 */
class PerformanceRankingSync
{
    /** Recalcul en fin de requête (une seule fois, même après un import de 300 performances). */
    public static function schedule(): void
    {
        $app = app();
        if ($app->bound('cnbb.ranking-sync.pending')) {
            return;
        }
        $app->instance('cnbb.ranking-sync.pending', true);
        $app->terminating(function () use ($app) {
            $app->forgetInstance('cnbb.ranking-sync.pending');
            rescue(fn () => $app->make(self::class)->run(), null, true);
        });
    }

    /** Saison FFN (16 septembre → 15 septembre), codée comme le ranking : 2026 = « 2025-2026 ». */
    public static function seasonOf(Carbon $date): int
    {
        return ($date->month > 9 || ($date->month === 9 && $date->day >= 16)) ? $date->year + 1 : $date->year;
    }

    /** @return array{added: int, shadowed: int} */
    public function run(): array
    {
        $bests = $this->bests();

        return DB::transaction(function () use ($bests) {
            ClubRanking::where('source', 'performances')->delete();
            ClubRanking::where('is_shadowed', true)->update(['is_shadowed' => false]);

            $ffn = ClubRanking::where('source', 'ffn')->get();
            $byKey = $ffn->groupBy(fn ($r) => self::rowKey($r->swimmer_key, $r->season, $r->pool, $r->event));
            // Identité du nageur déjà connue dans le ranking (même écriture du nom), masquage RGPD
            $identity = $ffn->groupBy('swimmer_key')->map->first();
            $hiddenKeys = $ffn->where('is_hidden', true)->pluck('swimmer_key')->flip();

            $now = now();
            $insert = [];
            $shadow = [];
            foreach ($bests as $b) {
                $existing = $byKey->get(self::rowKey($b['key'], $b['season'], $b['pool'], $b['event']), collect());
                $fastest = $existing->min('time_cs');
                if ($fastest !== null && $fastest <= $b['time_cs']) {
                    continue;
                }
                array_push($shadow, ...$existing->pluck('id')->all());
                $known = $identity->get($b['key']);
                $insert[] = [
                    'season' => $b['season'], 'sex' => $b['sex'], 'pool' => $b['pool'], 'event' => $b['event'], 'rank' => 0,
                    'last_name' => $known?->last_name ?? mb_strtoupper($b['last_name']),
                    'first_name' => $known?->first_name ?? $b['first_name'],
                    'birth_year' => $b['birth_year'], 'time_cs' => $b['time_cs'], 'location' => $b['location'],
                    'swum_on' => $b['date'], 'planning_swimmer_id' => $b['swimmer_id'],
                    'is_hidden' => $hiddenKeys->has($b['key']), 'source' => 'performances', 'swim_performance_id' => $b['id'],
                    'is_shadowed' => false, 'created_at' => $now, 'updated_at' => $now,
                ];
            }
            foreach (array_chunk($shadow, 500) as $ids) {
                ClubRanking::whereIn('id', $ids)->update(['is_shadowed' => true]);
            }
            foreach (array_chunk($insert, 200) as $chunk) {
                ClubRanking::insert($chunk);
            }
            $this->rerank();

            return ['added' => count($insert), 'shadowed' => count($shadow)];
        });
    }

    /** Meilleurs temps des performances : un par nageur / saison / bassin / épreuve. */
    private function bests(): array
    {
        $rows = SwimPerformance::with('swimmer:id,first_name,last_name,birth_year,gender')
            ->whereIn('context', ['competition', 'meeting'])
            ->where('status', 'valid')->whereNotNull('time_cs')->where('time_cs', '>', 0)
            ->whereIn('pool', [25, 50])
            ->whereIn('event', SwimRecord::EVENTS)
            ->get(['id', 'planning_swimmer_id', 'event', 'pool', 'time_cs', 'performed_on', 'location', 'meet_name']);

        $best = [];
        foreach ($rows as $p) {
            $s = $p->swimmer;
            if (! $s || ! in_array($s->gender, ['F', 'M'], true) || ! $p->performed_on) {
                continue;
            }
            $key = ClubRankingImporter::key($s->last_name, $s->first_name, $s->birth_year);
            $season = self::seasonOf($p->performed_on);
            $k = self::rowKey($key, $season, $p->pool, $p->event);
            // Meilleur temps ; à égalité, la performance la plus ancienne
            if (isset($best[$k]) && ($best[$k]['time_cs'] < $p->time_cs
                || ($best[$k]['time_cs'] === $p->time_cs && $best[$k]['date'] <= $p->performed_on->toDateString()))) {
                continue;
            }
            $best[$k] = [
                'id' => $p->id, 'key' => $key, 'season' => $season, 'sex' => $s->gender, 'pool' => $p->pool, 'event' => $p->event,
                'time_cs' => $p->time_cs, 'date' => $p->performed_on->toDateString(),
                'location' => mb_substr((string) ($p->location ?: $p->meet_name), 0, 100) ?: null,
                'last_name' => (string) $s->last_name, 'first_name' => (string) $s->first_name,
                'birth_year' => $s->birth_year, 'swimmer_id' => $s->id,
            ];
        }

        return array_values($best);
    }

    /** Rang du club = ordre des temps dans chaque saison / sexe / bassin / épreuve (lignes non mises de côté). */
    private function rerank(): void
    {
        $rows = ClubRanking::where('is_shadowed', false)->get(['id', 'season', 'sex', 'pool', 'event', 'time_cs', 'rank']);
        foreach ($rows->groupBy(fn ($r) => "{$r->season}|{$r->sex}|{$r->pool}|{$r->event}") as $group) {
            $sorted = $group->sortBy('time_cs')->values();
            $prev = null;
            $rank = 0;
            foreach ($sorted as $i => $r) {
                if ($r->time_cs !== $prev) {
                    $rank = $i + 1;
                    $prev = $r->time_cs;
                }
                if ((int) $r->rank !== $rank) {
                    ClubRanking::whereKey($r->id)->update(['rank' => $rank]);
                }
            }
        }
    }

    private static function rowKey(string $swimmerKey, int $season, int $pool, string $event): string
    {
        return "{$swimmerKey}|{$season}|{$pool}|{$event}";
    }
}
