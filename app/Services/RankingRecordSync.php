<?php

namespace App\Services;

use App\Models\ClubRanking;
use App\Models\SwimRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Synchronise les records du club avec le ranking du club.
 *
 * Pour chaque sexe / bassin / épreuve / âge, le meilleur temps du ranking (toutes saisons) est comparé
 * au record du club :
 *   - pas de record        → « create » (à créer) ;
 *   - ranking plus rapide  → « beat » (record battu, l'ancien part dans l'historique) ;
 *   - record plus rapide ou égal → « keep » (conservé).
 * Âge FFN = année de fin de saison − année de naissance ; 21 ans et plus → « 21 ».
 * « Toutes catégories » : meilleur temps du ranking, tous âges confondus.
 * Exclus : nageurs masqués (RGPD), relais, 100 4N en 50 m, moins de 7 ans.
 */
class RankingRecordSync
{
    /** @return Collection<int, array> lignes triées, clé « F|25|50 NL|14 » */
    public function plan(): Collection
    {
        $rows = ClubRanking::visible()->get()
            ->filter(fn ($r) => in_array($r->event, SwimRecord::EVENTS, true) && ! SwimRecord::isRelay($r->event)
                && ! ($r->event === '100 4N' && (int) $r->pool === 50));

        $best = [];
        foreach ($rows as $r) {
            $categories = ['all'];
            if ($r->birth_year) {
                $age = $r->season - $r->birth_year;
                if ($age >= 7) {
                    $categories[] = (string) min($age, 21);
                }
            }
            foreach ($categories as $category) {
                $key = "{$r->sex}|{$r->pool}|{$r->event}|{$category}";
                $current = $best[$key] ?? null;
                if (! $current || $r->time_cs < $current->time_cs
                    || ($r->time_cs === $current->time_cs && $this->when($r) < $this->when($current))) {
                    $best[$key] = $r;
                }
            }
        }

        $records = SwimRecord::where('level', 'club')->get()->keyBy(fn ($r) => "{$r->sex}|{$r->pool}|{$r->event}|{$r->category}");

        return collect($best)->map(function (ClubRanking $r, string $key) use ($records) {
            [$sex, $pool, $event, $category] = explode('|', $key);
            $record = $records->get($key);

            return [
                'key' => $key,
                'sex' => $sex, 'pool' => (int) $pool, 'event' => $event, 'category' => $category,
                'ranking' => $r,
                'record' => $record,
                'gap' => $record ? $r->time_cs - $record->time_cs : null,
                'status' => match (true) {
                    ! $record => 'create',
                    $r->time_cs < $record->time_cs => 'beat',
                    default => 'keep',
                },
            ];
        })->sortBy(fn ($row) => [
            $row['sex'], $row['pool'], SwimRecord::eventOrder($row['event']),
            $row['category'] === 'all' ? 0 : (int) $row['category'],
        ])->values();
    }

    /**
     * Applique les lignes choisies (clés). Seules les lignes « create » et « beat » sont prises.
     *
     * @return array{created: int, beaten: int}
     */
    public function apply(array $keys, int $userId): array
    {
        $plan = $this->plan()->keyBy('key');
        $stats = ['created' => 0, 'beaten' => 0];

        DB::transaction(function () use ($plan, $keys, $userId, &$stats) {
            foreach (array_unique($keys) as $key) {
                $row = $plan->get($key);
                if (! $row || $row['status'] === 'keep') {
                    continue;
                }
                $r = $row['ranking'];
                $record = $row['record'] ?? new SwimRecord([
                    'level' => 'club', 'pool' => $row['pool'], 'category' => $row['category'], 'sex' => $row['sex'], 'event' => $row['event'],
                ]);
                $record->fill([
                    'time_cs' => $r->time_cs,
                    'swimmers' => $r->full_name,
                    'birth_year' => $r->birth_year,
                    'club' => 'CNBB',
                    'record_date' => $r->swum_on,
                    'season' => ClubRanking::seasonLabel($r->season),
                    'location' => $r->location,
                    'competition' => null,
                    'source_url' => null,
                    'updated_by' => $userId,
                ])->save();
                $stats[$row['status'] === 'create' ? 'created' : 'beaten']++;
            }
        });

        return $stats;
    }

    private function when(ClubRanking $r): string
    {
        return $r->swum_on?->toDateString() ?? ($r->season . '-00-00');
    }
}
