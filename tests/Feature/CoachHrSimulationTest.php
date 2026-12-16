<?php

namespace Tests\Feature;

use App\Models\CoachHrSimulation;
use App\Models\CoachWeekTemplate;
use App\Models\CommitteeMember;
use App\Models\Competition;
use App\Models\Role;
use App\Models\User;
use App\Services\CoachHrSimulator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Simulations de saison des heures d'un coach : planning scolaire / vacances, jours fériés sans entraînement,
 * dates précises, semaines retirées ou corrigées, duplication, consultation par le comité « Accès RH », PDF, CSV, droits.
 * Données fictives. Lancer : php artisan test --filter=CoachHrSimulationTest
 */
class CoachHrSimulationTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
    }

    private function account(string $role, string $first): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    public function test_calcul_planning_vacances_feries_dates_et_semaines(): void
    {
        // 3 semaines : du lundi 26/10/2026 au dimanche 15/11/2026 ; vacances jusqu'au 01/11 ; 11/11 férié (mercredi)
        $sim = new CoachHrSimulation([
            'starts_on' => '2026-10-26', 'ends_on' => '2026-11-15',
            'vacations' => [['name' => 'Toussaint', 'from' => '2026-10-17', 'to' => '2026-11-01']],
            'slots' => [
                ['period' => 'scolaire', 'day' => 1, 'start' => '18:00', 'end' => '20:00', 'activity' => 'entrainement'],
                ['period' => 'scolaire', 'day' => 3, 'start' => '14:00', 'end' => '17:00', 'activity' => 'entrainement'],
                ['period' => 'vacances', 'day' => 2, 'start' => '10:00', 'end' => '12:00', 'activity' => 'stage'],
            ],
            'events' => [['date' => '2026-11-14', 'label' => 'Meeting fictif', 'start' => '08:00', 'end' => '18:00', 'minutes' => 600, 'activity' => 'competition']],
            'weeks' => [],
        ]);
        $r = app(CoachHrSimulator::class)->compute($sim);
        $this->assertSame(['vacances', 'scolaire', 'scolaire'], array_column($r['weeks'], 'type'));
        $this->assertSame([120, 300, 120 + 600], array_column($r['weeks'], 'total'));   // S46 : mercredi 11/11 férié, pas d'entraînement
        $this->assertSame(['mer. 11/11 Armistice 1918'], $r['weeks'][2]['holidays']);
        $this->assertSame(1140, $r['totals']['total']);
        $this->assertSame([120, 420, 600], [$r['totals']['vacances'], $r['totals']['scolaire'], $r['totals']['events']]);
        $this->assertSame(['2026-10' => 120, '2026-11' => 1020], $r['totals']['byMonth']);

        // Semaine retirée et semaine corrigée
        $sim->weeks = ['2026-10-26' => ['excluded' => true, 'minutes' => null, 'note' => 'Piscine fermée'], '2026-11-02' => ['excluded' => false, 'minutes' => 240, 'note' => null]];
        $r = app(CoachHrSimulator::class)->compute($sim);
        $this->assertSame([0, 240, 720], array_column($r['weeks'], 'total'));
        $this->assertSame([960, 1, 1, -60], [$r['totals']['total'], $r['totals']['excluded'], $r['totals']['overridden'], $r['totals']['adjust']]);

        $this->assertSame(390, CoachHrSimulator::parseHours('6h30'));
        $this->assertSame(390, CoachHrSimulator::parseHours('6,5'));
        $this->assertNull(CoachHrSimulator::parseHours('six'));
    }

    public function test_admin_cree_corrige_duplique_et_le_comite_consulte(): void
    {
        $admin = $this->account('admin', 'Admin');
        $coach = $this->account('coach', 'Coach');
        DB::table('coach_hr_coaches')->insert(['user_id' => $coach->id, 'created_at' => now(), 'updated_at' => now()]);
        CoachWeekTemplate::create(['user_id' => $coach->id, 'period' => 'scolaire', 'day_of_week' => 2, 'starts_at' => '17:30', 'ends_at' => '19:00', 'activity' => 'entrainement']);
        Competition::create(['title' => 'Meeting du calendrier', 'level' => 'departemental', 'kind' => 'individuel',
            'starts_on' => '2026-11-14', 'ends_on' => '2026-11-15', 'venue' => 'Piscine', 'city' => 'Villefictive', 'is_published' => true]);

        // Formulaire : coachs suivis, semaine type et compétitions disponibles pour les boutons
        $this->actingAs($admin)->get(route('admin.coach-hr.index'))->assertSee(route('admin.coach-hr.simulations.index'), false);
        $this->get(route('admin.coach-hr.simulations.create'))->assertOk()
            ->assertSee('Coach Fictif')->assertSee('"start":"17:30"', false)->assertSee('Meeting du calendrier')->assertSee('Toussaint');

        $this->post(route('admin.coach-hr.simulations.store'), [
            'user_id' => $coach->id, 'title' => 'Saison test A', 'starts_on' => '2026-11-02', 'ends_on' => '2026-11-15', 'notes' => 'Hypothèse fictive',
            'vacations' => [['name' => 'Toussaint', 'from' => '2026-10-17', 'to' => '2026-11-01']],
            'slots' => [
                ['period' => 'scolaire', 'day' => 1, 'start' => '18:00', 'end' => '20:00', 'activity' => 'entrainement', 'comment' => 'Avenirs'],
                ['period' => 'scolaire', 'day' => 2, 'start' => '', 'end' => '', 'activity' => 'entrainement'],   // ignoré
            ],
            'events' => [
                ['date' => '2026-11-14', 'label' => 'Meeting du calendrier', 'start' => '08:00', 'end' => '18:00', 'activity' => 'competition'],
                ['date' => '2026-11-15', 'label' => 'Meeting jour 2', 'hours' => '4h30', 'activity' => 'competition'],
            ],
        ])->assertSessionHasNoErrors();
        $sim = CoachHrSimulation::firstOrFail();
        $this->assertCount(1, $sim->slots);
        $this->assertSame(270, $sim->events[1]['minutes']);

        // Résultat : 2 h + 2 h + 10 h + 4 h 30 = 18 h 30
        $this->get(route('admin.coach-hr.simulations.show', $sim))->assertOk()
            ->assertSee('18 h 30', false)->assertSee('S45')->assertSee('S46')->assertSee('Enregistrer les semaines');

        // Retirer S45, corriger S46 à 6h30
        $this->put(route('admin.coach-hr.simulations.weeks', $sim), ['weeks' => [
            '2026-11-02' => ['counted' => '0', 'hours' => '', 'note' => 'Piscine fermée'],
            '2026-11-09' => ['counted' => '1', 'hours' => '6h30', 'note' => 'Coach en formation'],
        ]])->assertSessionHas('success');
        $sim->refresh();
        $this->assertSame(['excluded' => true, 'minutes' => null, 'note' => 'Piscine fermée'], $sim->weeks['2026-11-02']);
        $this->assertSame(390, $sim->weeks['2026-11-09']['minutes']);
        $this->put(route('admin.coach-hr.simulations.weeks', $sim), ['weeks' => ['2026-11-09' => ['counted' => '1', 'hours' => 'beaucoup']]])->assertSessionHasErrors();

        // Dupliquer
        $this->post(route('admin.coach-hr.simulations.duplicate', $sim))->assertRedirect();
        $this->assertSame('Copie de Saison test A', CoachHrSimulation::latest('id')->value('title'));

        // Comité « Accès RH » : lecture seule, PDF, CSV
        $tresorier = $this->account('user', 'Tresorier');
        CommitteeMember::create(['user_id' => $tresorier->id, 'function' => 'tresorier', 'hr_access' => true]);
        $this->actingAs($tresorier)->get(route('committee.hr.index'))->assertSee(route('committee.hr.simulations.index'), false);
        $this->get(route('committee.hr.simulations.index'))->assertOk()->assertSee('Saison test A')->assertSee('6 h 30', false);
        $this->get(route('committee.hr.simulations.show', $sim))->assertOk()->assertSee('Hypothèse fictive')->assertSee('retirée')
            ->assertSee('Coach en formation')->assertDontSee('Enregistrer les semaines');
        $this->assertSame('application/pdf', $this->get(route('committee.hr.simulations.pdf', $sim))->assertOk()->headers->get('Content-Type'));
        $csv = $this->get(route('committee.hr.simulations.csv', $sim))->assertOk()->getContent();
        $this->assertStringContainsString('S45;02/11/2026;08/11/2026;scolaire;2,00;0,00;2,00;non;;0,00', $csv);
        $this->assertStringContainsString('Total;;;;;;;;;6,50', $csv);

        // Droits : le comité ne modifie pas ; un membre sans « Accès RH » ne voit pas ; un coach non plus
        $this->get(route('admin.coach-hr.simulations.edit', $sim))->assertForbidden();
        $autre = $this->account('user', 'Secretaire');
        CommitteeMember::create(['user_id' => $autre->id, 'function' => 'secretaire']);
        $this->actingAs($autre)->get(route('committee.hr.simulations.show', $sim))->assertForbidden();
        $this->actingAs($coach)->get(route('committee.hr.simulations.index'))->assertForbidden();

        // Contrôles du formulaire
        $this->actingAs($admin)->post(route('admin.coach-hr.simulations.store'), ['user_id' => $admin->id, 'title' => 'X', 'starts_on' => '2026-09-01', 'ends_on' => '2028-09-01'])
            ->assertSessionHasErrors(['user_id', 'ends_on']);
    }

    public function test_carte_ressources_humaines_du_tableau_de_bord_du_comite(): void
    {
        $sansRh = $this->account('user', 'Membre');
        CommitteeMember::create(['user_id' => $sansRh->id, 'function' => 'membre']);
        $html = $this->actingAs($sansRh)->get(route('committee.dashboard'))->assertOk()
            ->assertSeeInOrder(['Travail du comité', 'Ressources humaines', 'Créneaux', 'Calendrier', 'Liens utiles'])
            ->assertDontSee(route('committee.hr.simulations.index'), false)->getContent();
        // Créneaux et calendrier : pages du site public, dans un nouvel onglet
        $this->assertMatchesRegularExpression('#href="' . preg_quote(route('schedule'), '#') . '" class="cd-nav-btn\s*"\s+target="_blank"#', $html);
        $this->assertMatchesRegularExpression('#href="' . preg_quote(route('competitions.index'), '#') . '" class="cd-nav-btn\s*"\s+target="_blank"#', $html);

        $avecRh = $this->account('user', 'Tresorier');
        CommitteeMember::create(['user_id' => $avecRh->id, 'function' => 'tresorier', 'hr_access' => true]);
        $this->actingAs($avecRh)->get(route('committee.dashboard'))->assertOk()
            ->assertSeeInOrder(['Ressources humaines', 'Heures des coachs', 'Simulations de saison', 'Créneaux', 'Calendrier'])
            ->assertSee('href="' . route('committee.hr.simulations.index') . '"', false)->assertSee('href="' . route('committee.hr.index') . '"', false);
    }
}
