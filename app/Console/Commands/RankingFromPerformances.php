<?php

namespace App\Console\Commands;

use App\Services\PerformanceRankingSync;
use Illuminate\Console\Command;

/** Recalcule les lignes du ranking du club issues des performances du site (à lancer une fois après la mise en ligne). */
class RankingFromPerformances extends Command
{
    protected $signature = 'cnbb:ranking-performances';

    protected $description = 'Met à jour le ranking du club avec les meilleurs temps des performances (compétitions et meetings)';

    public function handle(PerformanceRankingSync $sync): int
    {
        $r = $sync->run();
        $this->info("Ranking mis à jour : {$r['added']} temps ajouté(s), dont {$r['shadowed']} plus rapide(s) que le ranking extraNat.");

        return self::SUCCESS;
    }
}
