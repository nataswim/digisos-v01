<?php

namespace Tests\Feature;

use App\Models\ClubRanking;
use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\SwimPerformance;
use App\Models\User;
use App\Services\ClubRankingImporter;
use App\Services\PerformanceRankingSync;
use App\Services\RankingRecordSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Le ranking du club (et donc les fiches et la synchronisation des records) suit les performances du site.
 * Données fictives. Lancer : php artisan test --filter=PerformanceRankingSyncTest
 */
class PerformanceRankingSyncTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function account(string $role): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => 'Compte Fictif', 'first_name' => 'Compte', 'last_name' => 'Fictif',
            'email' => "rk{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    private function perf(PlanningSwimmer $s, string $date, int $cs, string $context = 'competition', string $status = 'valid', string $event = '50 NL', int $pool = 25): SwimPerformance
    {
        return SwimPerformance::create(['planning_swimmer_id' => $s->id, 'context' => $context, 'meet_name' => 'Meeting fictif', 'location' => 'Villefictive',
            'performed_on' => $date, 'pool' => $pool, 'event' => $event, 'round' => 'serie', 'time_cs' => $status === 'valid' ? $cs : null, 'status' => $status]);
    }

    public function test_les_performances_alimentent_le_ranking_les_fiches_et_les_records(): void
    {
        $lea = PlanningSwimmer::create(['first_name' => 'Léa', 'last_name' => 'Fictive', 'birth_year' => 2009, 'gender' => 'F', 'is_active' => true]);
        $zoe = PlanningSwimmer::create(['first_name' => 'Zoé', 'last_name' => 'Exemple', 'birth_year' => 2010, 'gender' => 'F', 'is_active' => true]);
        // Ranking extraNat de la saison 2025-2026 : Léa 35.00 au 50 NL 25 m (écrite comme sur extraNat)
        ClubRanking::create(['season' => 2026, 'sex' => 'F', 'pool' => 25, 'event' => '50 NL', 'rank' => 1, 'last_name' => 'FICTIVE', 'first_name' => 'Lea',
            'birth_year' => 2009, 'time_cs' => 3500, 'location' => 'Ailleurs', 'swum_on' => '2025-10-05']);

        // Léa plus rapide en compétition ; Zoé absente du ranking extraNat ; entraînement, DSQ et temps plus lent ignorés
        $this->perf($lea, '2025-11-15', 3450);
        $this->perf($zoe, '2025-12-06', 4000, 'meeting');
        $this->perf($zoe, '2025-12-07', 3300, 'training');
        $this->perf($zoe, '2025-12-08', 3200, 'competition', 'dsq');
        $this->perf($lea, '2026-01-10', 3600);
        // Saison FFN : le 10 septembre 2026 est encore en 2025-2026, le 20 septembre en 2026-2027
        $this->perf($zoe, '2026-09-10', 3900, 'meeting', 'valid', '100 Dos');
        $this->perf($zoe, '2026-09-20', 3950, 'meeting', 'valid', '100 Dos');

        $r = app(PerformanceRankingSync::class)->run();
        $this->assertSame(['added' => 4, 'shadowed' => 1], $r);

        $visible = ClubRanking::visible()->where('season', 2026)->where('event', '50 NL')->orderBy('rank')->get();
        $this->assertSame([[3450, 1, 'FICTIVE', 'Lea'], [4000, 2, 'EXEMPLE', 'Zoé']],
            $visible->map(fn ($x) => [$x->time_cs, $x->rank, $x->last_name, $x->first_name])->all());
        $this->assertSame(1, ClubRanking::where('season', 2027)->where('event', '100 Dos')->count());

        // Pages publiques : ranking, fiche (même identité que la ligne extraNat), statistiques
        $this->get(route('club-rankings.index', ['saison' => 2026, 'sexe' => 'F', 'bassin' => 25]))->assertOk()->assertSee('34.50')->assertDontSee('35.00');
        $this->get(route('club-rankings.profile', 'lea-fictive-2009'))->assertOk()->assertSee('34.50');
        $this->get(route('club-rankings.profile', 'zoe-exemple-2010'))->assertOk()->assertSee('40.00');
        $this->get(route('club-rankings.stats'))->assertOk();

        // Records : la synchronisation manuelle (aperçu) propose les temps issus des performances
        $plan = app(RankingRecordSync::class)->plan();
        $row = $plan->firstWhere('key', 'F|25|50 NL|all');
        $this->assertSame([3450, 'create', 'performances'], [$row['ranking']->time_cs, $row['status'], $row['ranking']->source]);
        $this->assertSame(4000, $plan->firstWhere('key', 'F|25|50 NL|16')['ranking']->time_cs);

        // Un nouvel import du ranking extraNat ne supprime pas les temps issus des performances
        app(ClubRankingImporter::class)->import(['scopes' => [['season' => 2026, 'sex' => 'F', 'pool' => 25]], 'rows' => [
            ['season' => 2026, 'sex' => 'F', 'pool' => 25, 'event' => '50 NL', 'rank' => 1, 'last_name' => 'FICTIVE', 'first_name' => 'Lea', 'birth_year' => 2009, 'time_cs' => 3500, 'location' => 'Ailleurs', 'swum_on' => '2025-10-05'],
        ]]);
        $this->assertSame(2, ClubRanking::visible()->where('season', 2026)->where('event', '50 NL')->count());
        $this->assertSame(3450, ClubRanking::visible()->where('season', 2026)->where('first_name', 'Lea')->value('time_cs'));

        // Nageuse masquée (RGPD) : ses temps issus des performances restent masqués
        ClubRanking::where('last_name', 'FICTIVE')->update(['is_hidden' => true]);
        app(PerformanceRankingSync::class)->run();
        $this->assertSame(0, ClubRanking::visible()->where('last_name', 'FICTIVE')->count());
    }

    public function test_mise_a_jour_automatique_et_bouton_admin(): void
    {
        $coach = $this->account('admin');
        $lea = PlanningSwimmer::create(['first_name' => 'Léa', 'last_name' => 'Fictive', 'birth_year' => 2009, 'gender' => 'F', 'is_active' => true]);
        $p = $this->perf($lea, '2025-11-15', 3450);
        $this->perf($lea, '2025-11-16', 3480);

        // Suppression par le coach : recalcul automatique en fin de requête
        $this->actingAs($coach)->delete(route('coach.performances.destroy', $p))->assertRedirect();
        $this->assertSame(3480, ClubRanking::visible()->where('first_name', 'Léa')->value('time_cs'));

        // Bouton de l'admin
        ClubRanking::query()->delete();
        $this->get(route('admin.club-rankings.index'))->assertOk()->assertSee('Recalculer maintenant');
        $this->post(route('admin.club-rankings.sync-performances'))->assertSessionHas('success', fn ($m) => str_contains($m, '1 temps ajouté'));
        $this->get(route('admin.club-rankings.index'))->assertSee('dont 1 perf.');
        $this->artisan('cnbb:ranking-performances')->assertSuccessful();
    }
}
