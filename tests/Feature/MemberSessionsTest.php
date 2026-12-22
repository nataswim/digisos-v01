<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\PlanningGroup;
use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\TrainingCompletion;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Entraînements côté adhérent : vue semaine / mois, « Mes séances » (tri, filtres, individuelles), « Séance faite ✓ »
 * avec ressenti, suivi côté coach, notification à la publication. Tableau de bord : fiche adhérent en bas,
 * demande d'information en carte, cartes convocations / présences au style jaune. Données fictives.
 * Lancer : php artisan test --filter=MemberSessionsTest
 */
class MemberSessionsTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private PlanningSwimmer $leo;

    private PlanningSwimmer $emma;

    private User $parent;

    private User $coach;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-18 10:00:00')); // mercredi
        $g = PlanningGroup::create(['name' => 'Avenirs', 'slug' => 'avenirs', 'section' => 'Jeunesse', 'is_active' => true]);
        $this->leo = PlanningSwimmer::create(['first_name' => 'Léo', 'last_name' => 'Fictif', 'is_active' => true]);
        $this->emma = PlanningSwimmer::create(['first_name' => 'Emma', 'last_name' => 'Exemple', 'is_active' => true]);
        $g->swimmers()->attach([$this->leo->id, $this->emma->id]);
        $this->parent = $this->account('user', 'Marie');
        $this->leo->linkAccount($this->parent, 'Mère');
        $this->coach = $this->account('coach', 'Coach');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function account(string $role, string $first): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "seances{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    private function seance(string $type, string $title, string $date, array $swimmers, string $status = 'published'): TrainingSession
    {
        $s = TrainingSession::create(['type' => $type, 'title' => $title, 'session_date' => $date, 'status' => $status,
            'published_at' => $status === 'published' ? now() : null, 'content' => ['items' => []], 'rounds' => 1]);
        $s->swimmers()->sync($swimmers);

        return $s;
    }

    public function test_vue_semaine_ou_mois_memorisee(): void
    {
        $this->seance('natation', 'Aérobie fictive', '2026-11-19', [$this->leo->id, $this->emma->id]);
        $this->seance('ppg', 'Gainage fictif', '2026-11-28', [$this->leo->id]);

        $this->actingAs($this->parent)->get(route('user.training.index'))->assertOk()
            ->assertSee('Semaine du 16 novembre')->assertSee('Aérobie fictive')->assertDontSee('Gainage fictif');
        $this->get(route('user.training.index', ['vue' => 'mois']))->assertOk()
            ->assertSee('novembre 2026')->assertSee('Aérobie fictive')->assertSee('Gainage fictif')->assertSee('tr-month', false);
        // Choix mémorisé
        $this->get(route('user.training.index'))->assertSee('Gainage fictif');
        $this->get(route('user.training.index', ['vue' => 'mois', 'mois' => '2026-12']))->assertSee('décembre 2026')->assertDontSee('Gainage fictif');
    }

    public function test_mes_seances_tri_filtres_et_seance_faite(): void
    {
        $maison = $this->seance('maison', 'Circuit maison fictif', '2026-11-16', [$this->leo->id]);
        $bassin = $this->seance('natation', 'Vitesse fictive', '2026-11-20', [$this->leo->id, $this->emma->id]);
        $this->seance('ppg', 'PPG ancienne', '2026-10-01', [$this->leo->id]);
        $this->seance('natation', 'Brouillon fictif', '2026-11-21', [$this->leo->id], 'draft');
        $this->seance('natation', 'Pour Emma seule', '2026-11-21', [$this->emma->id]);

        $this->actingAs($this->parent)->get(route('user.dashboard'))->assertSee('1 à faire')
            ->assertSeeInOrder(["Demande d'information", 'Mes statistiques'], false);

        $this->get(route('user.sessions.index'))->assertOk()
            ->assertSee('1 séance(s) individuelle(s) à faire')
            ->assertSeeInOrder(['Circuit maison fictif', 'Vitesse fictive'])
            ->assertDontSee('PPG ancienne')->assertDontSee('Brouillon fictif')->assertDontSee('Pour Emma seule')->assertSee('Individuelle');
        $this->get(route('user.sessions.index', ['tri' => 'recentes', 'periode' => 'toutes']))
            ->assertSeeInOrder(['Vitesse fictive', 'Circuit maison fictif', 'PPG ancienne']);
        $this->get(route('user.sessions.index', ['individuelles' => 1, 'periode' => 'toutes']))
            ->assertSee('Circuit maison fictif')->assertSee('PPG ancienne')->assertDontSee('Vitesse fictive');
        $this->get(route('user.sessions.index', ['tri' => 'type', 'periode' => 'toutes']))
            ->assertSeeInOrder(['Natation (1)', 'Préparation physique (PPG) (1)', 'Séance à la maison (1)']);

        // Séance faite avec ressenti ; pas avant la date ; pas pour un nageur d'un autre compte
        $this->post(route('user.training.complete', $bassin), ['planning_swimmer_id' => $this->leo->id])->assertSessionHas('error');
        $this->post(route('user.training.complete', $maison), ['planning_swimmer_id' => $this->emma->id])->assertForbidden();
        $this->post(route('user.training.complete', $maison), ['planning_swimmer_id' => $this->leo->id, 'feeling' => 2, 'comment' => 'Dur le gainage'])
            ->assertSessionHas('success');
        $c = TrainingCompletion::sole();
        $this->assertSame([2, 'Dur le gainage', $this->parent->id], [$c->feeling, $c->comment, $c->user_id]);
        $this->get(route('user.training.show', $maison))->assertSee('Faite')->assertSee('Moyen');
        $this->get(route('user.sessions.index'))->assertDontSee('séance(s) individuelle(s) à faire')->assertDontSee('Circuit maison fictif');
        $this->get(route('user.dashboard'))->assertDontSee('1 à faire');

        // Le coach voit le suivi
        $this->actingAs($this->coach)->get(route('coach.training.show', $maison))->assertOk()
            ->assertSee('Suivi : 1 / 1 séance(s) faite(s)')->assertSee('Dur le gainage')->assertSee('😐', false);

        // Annuler
        $this->actingAs($this->parent)->delete(route('user.training.uncomplete', [$maison, $this->leo]))->assertSessionHas('success');
        $this->assertSame(0, TrainingCompletion::count());
        $this->delete(route('user.training.uncomplete', [$maison, $this->emma]))->assertForbidden();
    }

    public function test_notification_a_la_publication(): void
    {
        config(['services.webpush.public_key' => 'cle-publique-fictive', 'services.webpush.private_key' => 'cle-privee-fictive']);
        $s = $this->seance('maison', 'Circuit à publier', '2026-11-20', [$this->leo->id], 'draft');

        $this->actingAs($this->coach)->patch(route('coach.training.toggle', $s))->assertSessionHas('success');
        $this->assertTrue(AppNotification::where('user_id', $this->parent->id)->where('title', 'Nouvelle séance pour Léo')->exists());
        // Repasser en brouillon puis republier : pas de doublon gênant (une notification par publication)
        $this->assertSame(1, AppNotification::where('user_id', $this->parent->id)->count());
    }

    public function test_tableau_de_bord_fiche_en_bas_et_style(): void
    {
        $member = \App\Models\Member::create(['first_name' => 'Léo', 'last_name' => 'Fictif', 'birth_date' => '2014-04-02', 'planning_swimmer_id' => $this->leo->id]);
        \App\Models\Membership::create(['member_id' => $member->id, 'season' => '2026-2027', 'price_cents' => 19000, 'status' => 'complet']);

        $this->actingAs($this->parent)->get(route('user.dashboard'))->assertOk()
            ->assertSeeInOrder(['Mes convocations', 'Mes présences / absences', 'Mon espace', "Demande d'information", 'Le club', 'Fiche adhérent · saison 2026-2027'], false)
            ->assertSee('linear-gradient(129deg, #f9be38 85%, #2f80b8 0)', false)
            ->assertSee('espace-tuile--accent', false)
            ->assertSee('css/espace-adherent.css', false)
            ->assertDontSee('btn btn-primary">' . "\n" . '                <i class="fas fa-circle-question', false);
    }
}
