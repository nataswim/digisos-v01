<?php

namespace Tests\Feature;

use App\Models\CoachExpense;
use App\Models\CommitteeMember;
use App\Models\Competition;
use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Frais des coachs : saisie simplifiée (km aller-retour, compétition du calendrier), page du comité
 * (tout le comité, totaux, PDF, CSV), « Remboursé le » par l'admin, frais remboursés verrouillés. Données fictives.
 * Lancer : php artisan test --filter=CoachExpensesCommitteeTest
 */
class CoachExpensesCommitteeTest extends TestCase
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

    public function test_saisie_aller_retour_page_du_comite_et_remboursement(): void
    {
        $admin = $this->account('admin', 'Admin');
        $this->actingAs($admin)->put(route('admin.coach-hr.rates'), ['km' => 0.60, 'meal' => 15, 'special' => 0])->assertSessionHas('success');

        $coach = $this->account('coach', 'Coach');
        DB::table('coach_hr_coaches')->insert(['user_id' => $coach->id, 'created_at' => now(), 'updated_at' => now()]);
        $comp = Competition::create(['title' => 'Challenge par équipe fictif', 'level' => 'departemental', 'kind' => 'individuel',
            'starts_on' => today()->subDays(3)->toDateString(), 'ends_on' => today()->subDays(3)->toDateString(), 'venue' => 'Piscine', 'city' => 'Villefictive', 'is_published' => true]);

        // Formulaire du coach : compétitions proposées, km aller + aller-retour
        $this->actingAs($coach)->get(route('coach.hours.expenses.index'))->assertOk()
            ->assertSee('Challenge par équipe fictif')->assertSee('name="km_one_way"', false)->assertSee('Aller-retour');
        $this->post(route('coach.hours.expenses.store'), ['date' => $comp->starts_on->toDateString(), 'reason' => 'Challenge par équipe fictif', 'route' => 'Villefictive',
            'competition_id' => $comp->id, 'km_one_way' => 39, 'round_trip' => 1, 'meals' => 1])->assertSessionHas('success');
        $x = CoachExpense::firstOrFail();
        $this->assertSame([78.0, 39.0, true, 4680, 1500, 6180], [$x->km, $x->km_one_way, $x->round_trip, $x->kmCents(), $x->mealCents(), $x->totalCents()]);
        $this->assertSame('39 km × 2', $x->kmLabel());
        // Aller simple
        $this->post(route('coach.hours.expenses.store'), ['date' => today()->toDateString(), 'reason' => 'Réunion fictive', 'km_one_way' => 10, 'round_trip' => 0]);
        $this->assertSame(10.0, CoachExpense::latest('id')->first()->km);

        // Comité (tout membre, sans accès RH) : lignes, totaux, PDF, CSV ; pas de bouton de remboursement
        $membre = $this->account('user', 'Membre');
        CommitteeMember::create(['user_id' => $membre->id, 'function' => 'membre']);
        $saison = Membership::currentSeason();
        $this->actingAs($membre)->get(route('committee.dashboard'))->assertSee(route('committee.expenses.index'), false);
        $this->get(route('committee.expenses.index', ['saison' => $saison]))->assertOk()
            ->assertSeeInOrder(['Challenge par équipe fictif', 'Villefictive', '39 km × 2', '78 km', '46,80 €', '0,60 €/km', '1 · 15,00 €', '61,80 €', 'À rembourser'])
            ->assertSee('67,80 €')->assertSee('Coach Fictif')->assertDontSee('Marquer remboursées');
        $this->assertSame('application/pdf', $this->get(route('committee.expenses.pdf', ['saison' => $saison]))->assertOk()->headers->get('Content-Type'));
        $csv = $this->get(route('committee.expenses.csv', ['saison' => $saison]))->assertOk()->getContent();
        $this->assertStringContainsString('"Challenge par équipe fictif";Villefictive;39;oui;78;0,60;46,80;1;15,00', $csv);
        $this->put(route('committee.expenses.reimburse'), ['ids' => [$x->id], 'action' => 'mark', 'reimbursed_on' => today()->toDateString()])->assertForbidden();

        // Admin : remboursé le …
        $this->actingAs($admin)->get(route('committee.expenses.index', ['saison' => $saison]))->assertSee('Marquer remboursées');
        $this->put(route('committee.expenses.reimburse'), ['ids' => [$x->id], 'action' => 'mark', 'reimbursed_on' => '2026-12-15'])->assertSessionHas('success');
        $this->assertSame('2026-12-15', $x->fresh()->reimbursed_on->toDateString());
        $this->get(route('committee.expenses.index', ['saison' => $saison, 'etat' => 'a-rembourser']))->assertDontSee('Challenge par équipe fictif')->assertSee('Réunion fictive');
        $this->get(route('committee.expenses.index', ['saison' => $saison, 'etat' => 'rembourse']))->assertSee('15/12/2026');

        // Coach : ligne remboursée affichée et verrouillée
        $this->actingAs($coach)->get(route('coach.hours.expenses.index', ['annee' => $x->date->year]))->assertSee('Remboursé le 15/12/2026');
        $this->put(route('coach.hours.expenses.update', $x), ['date' => $x->date->toDateString(), 'reason' => 'Modifié'])->assertSessionHas('error');
        $this->delete(route('coach.hours.expenses.destroy', $x))->assertSessionHas('error');
        $this->assertSame('Challenge par équipe fictif', $x->fresh()->reason);

        // Annuler le remboursement
        $this->actingAs($admin)->put(route('committee.expenses.reimburse'), ['ids' => [$x->id], 'action' => 'unmark']);
        $this->assertNull($x->fresh()->reimbursed_on);

        // Hors comité : refusé
        $this->actingAs($coach)->get(route('committee.expenses.index'))->assertForbidden();
    }
}
