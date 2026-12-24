<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\PlanningGroup;
use App\Models\PlanningSwimmer;
use App\Models\QualificationCategory;
use App\Models\QualificationGrid;
use App\Models\QualificationTime;
use App\Models\Role;
use App\Models\SwimPerformance;
use App\Models\SwimRecord;
use App\Models\User;
use App\Services\PerformanceSeasonAnalysis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Analyse des performances de la saison. Données fictives. Lancer : php artisan test --filter=PerformanceAnalysisTest */
class PerformanceAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function account(string $role, ?string $function = null): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "Compte{$this->n} Fictif", 'first_name' => "Compte{$this->n}", 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();
        if ($function) {
            CommitteeMember::create(['user_id' => $u->id, 'function' => $function]);
        }

        return $u;
    }

    private function perf(PlanningSwimmer $s, string $date, string $event, int $cs, string $context = 'meeting', string $meet = 'Meeting fictif', string $status = 'valid'): void
    {
        SwimPerformance::create(['planning_swimmer_id' => $s->id, 'context' => $context, 'meet_name' => $meet, 'performed_on' => $date, 'pool' => 25,
            'event' => $event, 'round' => 'serie', 'time_cs' => $status === 'valid' ? $cs : null, 'status' => $status]);
    }

    private function fixture(): array
    {
        $group = PlanningGroup::create(['name' => 'Groupe fictif', 'slug' => 'groupe-fictif', 'section' => 'competition', 'is_active' => true]);
        $mk = fn ($f, $l, $g) => tap(PlanningSwimmer::create(['first_name' => $f, 'last_name' => $l, 'birth_year' => 2010, 'gender' => $g, 'is_active' => true]), fn ($s) => $s->groups()->attach($group));
        $leo = $mk('Léo', 'Progres', 'M');
        $ines = $mk('Inès', 'Stable', 'F');
        $tom = $mk('Tom', 'Absent', 'M');

        // Saison précédente 2025-2026
        $this->perf($leo, '2025-11-10', '50 NL', 3200);
        $this->perf($leo, '2026-03-10', '100 Dos', 8000);
        $this->perf($ines, '2026-01-10', '50 Brasse', 4000);
        $this->perf($tom, '2026-02-10', '50 NL', 3500);
        // Saison 2026-2027 : Léo progresse (50 NL et 100 Dos), Inès non ; un contre-la-montre ne compte pas
        $this->perf($leo, '2026-10-05', '50 NL', 3100, 'meeting', 'Meeting A');
        $this->perf($leo, '2026-11-05', '100 Dos', 7800, 'meeting', 'Meeting B');
        $this->perf($leo, '2026-11-05', '50 Pap', 3600, 'meeting', 'Meeting B');
        $this->perf($leo, '2026-11-20', '50 NL', 2900, 'training', 'Entraînement');
        $this->perf($ines, '2026-10-05', '50 Brasse', 4100, 'meeting', 'Meeting A');
        $this->perf($ines, '2026-10-05', '50 Dos', 0, 'meeting', 'Meeting A', 'dsq');

        return [$leo, $ines, $tom, $group];
    }

    public function test_calculs_de_l_analyse(): void
    {
        [$leo, $ines, $tom] = $this->fixture();
        $a = app(PerformanceSeasonAnalysis::class)->analyse('2026-2027');

        $this->assertSame(['swimmers' => 2, 'meets' => 2, 'starts' => 5, 'pbs' => 2, 'dsq' => 1], array_intersect_key($a['kpis'], array_flip(['swimmers', 'meets', 'starts', 'pbs', 'dsq'])));
        $this->assertSame([$leo->id], $a['progressed']->map(fn ($r) => $r['swimmer']->id)->all());
        $this->assertSame([2, 2], [$a['progressed'][0]['improved'], $a['progressed'][0]['compared']]);
        $this->assertSame([$ines->id], $a['notProgressed']->map(fn ($r) => $r['swimmer']->id)->all());
        $this->assertSame(-100, $a['notProgressed'][0]['rows'][0]['gain']);
        $this->assertSame([$tom->id], $a['inactive']->map(fn ($r) => $r['swimmer']->id)->all());
        $this->assertSame([$leo->id, 2, 3], [$a['mostMeets'][0]['swimmer']->id, $a['mostMeets'][0]['meets'], $a['mostMeets'][0]['starts']]);
        // Top des progressions : 50 NL −1,00 s (3,13 %) avant 100 Dos −2,00 s (2,5 %) ; le contre-la-montre (29"00) est ignoré
        $this->assertSame([['50 NL', 100, 3.13], ['100 Dos', 200, 2.5]], $a['topGains']->map(fn ($g) => [$g['event'], $g['gain'], $g['pct']])->all());
        $leoStrokes = $a['versatility']->firstWhere('swimmer.id', $leo->id);
        $this->assertSame(['NL' => 1, 'Dos' => 1, 'Brasse' => 0, 'Pap' => 1, '4N' => 0], $leoStrokes['counts']);
        $this->assertSame(1, $a['groups']->count());
        $this->assertSame(2, $a['groups'][0]['swimmers']);
    }

    public function test_page_des_coachs_et_bilan_du_comite(): void
    {
        [$leo] = $this->fixture();
        $grid = QualificationGrid::create(['name' => 'Grille fictive', 'slug' => 'grille-fictive', 'is_published' => true]);
        $cat = QualificationCategory::create(['qualification_grid_id' => $grid->id, 'label' => '16 ans', 'birth_year_from' => 2010, 'birth_year_to' => 2010]);
        QualificationTime::create(['qualification_grid_id' => $grid->id, 'qualification_category_id' => $cat->id, 'event' => '100 Dos', 'gender' => 'M', 'pool' => 25, 'time_cs' => 7600]);
        SwimRecord::create(['level' => 'club', 'pool' => 25, 'category' => 'all', 'sex' => 'M', 'event' => '50 NL', 'time_cs' => 3100, 'swimmers' => 'Léo PROGRES', 'record_date' => '2026-10-05']);

        $this->actingAs($this->account('coach'))->get(route('coach.performances.analysis', ['saison' => '2026-2027']))->assertOk()
            ->assertSee('Analyse de la saison 2026-2027')->assertSee('Léo PROGRES')->assertSee('Inès STABLE')->assertSee('Tom ABSENT')
            ->assertSee('Polyvalence')->assertSee('Grille fictive')->assertSee('+2,6 %', false) // 78"00 vs 76"00
            ->assertSee('Records du club battus')->assertSee('Groupe fictif');
        $this->get(route('coach.performances.analysis', ['saison' => '2026-2027', 'epreuve' => '100 Dos']))->assertOk();
        $this->get(route('coach.performances.analysis', ['saison' => '2026-2027', 'sexe' => 'F']))->assertDontSee('Léo PROGRES</a>', false);

        // Comité : résumé dans « Sportif / compétition », noms abrégés
        $this->actingAs($this->account('user', 'membre'))->get(route('committee.sport', ['saison' => '2026-2027']))->assertOk()
            ->assertSee('Performances de la saison')->assertSee('Léo P.')->assertDontSee('Léo PROGRES</td>', false)->assertSee('Groupe fictif');

        // Comité : page complète, noms complets, lien vers la fiche publique du ranking (si elle existe)
        \App\Models\ClubRanking::create(['season' => 2027, 'sex' => 'M', 'pool' => 25, 'event' => '50 NL', 'rank' => 1, 'last_name' => 'PROGRES', 'first_name' => 'Léo',
            'birth_year' => 2010, 'time_cs' => 3100, 'swum_on' => '2026-10-05', 'is_hidden' => false]);
        $html = $this->get(route('committee.performances', ['saison' => '2026-2027']))->assertOk()
            ->assertSee('Analyse des performances')->assertSee('Léo PROGRES')->assertSee('Inès STABLE')->assertSee('Polyvalence')->assertSee('Grille fictive')
            ->assertSee(route('club-rankings.profile', 'leo-progres-2010'))->assertDontSee(route('coach.performances.swimmer', $leo))
            ->assertDontSee('page Qualifiés')->getContent();
        // Depuis le 24/12/2026, les performances alimentent le ranking : Inès a aussi sa fiche publique
        $this->assertStringContainsString('ranking-club/nageur/ines', $html);
        $this->get(route('committee.performances', ['saison' => '2026-2027', 'sexe' => 'F']))->assertOk()->assertSee('Inès STABLE')->assertDontSee('Léo PROGRES</a>', false);
        $this->get(route('committee.sport', ['saison' => '2026-2027']))->assertSee(route('committee.performances', ['saison' => '2026-2027']), false);

        // Adhérent : refusé (coach et comité)
        $this->actingAs($this->account('user'))->get(route('coach.performances.analysis'))->assertForbidden();
        $this->get(route('committee.performances'))->assertForbidden();
    }
}
