<?php

namespace App\Services;

use App\Models\ClubRanking;
use App\Models\PlanningSwimmer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Enregistre un ranking lu par FfnClubRankingParser.
 * - Remplace les lignes existantes de chaque saison / sexe / bassin importé (ré-import sans doublon).
 * - Rattache la fiche nageur du club quand nom, prénom et année correspondent à une seule fiche.
 * - Un nageur masqué le reste après un nouvel import.
 */
class ClubRankingImporter
{
    /** Clé d'identité d'un nageur : nom|prénom|année, sans accents ni casse. */
    public static function key(?string $last, ?string $first, ?int $year): string
    {
        return ClubRanking::normalize($last) . '|' . ClubRanking::normalize($first) . '|' . (int) $year;
    }

    /** Fiches nageurs indexées par clé (seulement les clés qui désignent une seule fiche). */
    public function swimmerIndex(): Collection
    {
        return PlanningSwimmer::query()->get(['id', 'first_name', 'last_name', 'birth_year'])
            ->groupBy(fn ($s) => self::key($s->last_name, $s->first_name, $s->birth_year))
            ->filter(fn ($group) => $group->count() === 1)
            ->map(fn ($group) => $group->first()->id);
    }

    /** Résumé de l'aperçu : par saison / sexe / bassin, lignes lues, lignes remplacées, nageurs reconnus. */
    public function preview(array $parsed): array
    {
        $index = $this->swimmerIndex();
        $rows = collect($parsed['rows']);

        return [
            'scopes' => collect($parsed['scopes'])->map(function ($scope) use ($rows) {
                $mine = $rows->where('season', $scope['season'])->where('sex', $scope['sex'])->where('pool', $scope['pool']);

                return $scope + [
                    'rows' => $mine->count(),
                    'events' => $mine->pluck('event')->unique()->count(),
                    'swimmers' => $mine->map(fn ($r) => self::key($r['last_name'], $r['first_name'], $r['birth_year']))->unique()->count(),
                    'existing' => ClubRanking::where('source', 'ffn')->where('season', $scope['season'])->where('sex', $scope['sex'])->where('pool', $scope['pool'])->count(),
                ];
            })->all(),
            'linked' => $rows->map(fn ($r) => self::key($r['last_name'], $r['first_name'], $r['birth_year']))
                ->unique()->filter(fn ($k) => $index->has($k))->count(),
            'events' => $rows->groupBy('event')->sortBy(fn ($g, $event) => ClubRanking::eventOrder($event))
                ->map(fn ($g) => ['count' => $g->count(), 'best' => ClubRanking::formatTime($g->min('time_cs'))])->all(),
        ];
    }

    /** Enregistre et renvoie le nombre de lignes. */
    public function import(array $parsed): int
    {
        $index = $this->swimmerIndex();
        $hidden = ClubRanking::where('is_hidden', true)->get(['last_name', 'first_name', 'birth_year'])
            ->map(fn ($r) => self::key($r->last_name, $r->first_name, $r->birth_year))->flip();
        $now = now();

        $count = DB::transaction(function () use ($parsed, $index, $hidden, $now) {
            // Seules les lignes extraNat sont remplacées ; celles issues des performances sont recalculées ensuite
            foreach ($parsed['scopes'] as $scope) {
                ClubRanking::where('source', 'ffn')->where('season', $scope['season'])->where('sex', $scope['sex'])->where('pool', $scope['pool'])->delete();
            }

            $insert = collect($parsed['rows'])->map(function ($r) use ($index, $hidden, $now) {
                $key = self::key($r['last_name'], $r['first_name'], $r['birth_year']);

                return $r + [
                    'planning_swimmer_id' => $index->get($key),
                    'is_hidden' => $hidden->has($key),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            });

            foreach ($insert->chunk(200) as $chunk) {
                ClubRanking::insert($chunk->values()->all());
            }

            return $insert->count();
        });

        // Les performances du site plus rapides (ou absentes du ranking) sont ajoutées
        app(PerformanceRankingSync::class)->run();

        return $count;
    }
}
