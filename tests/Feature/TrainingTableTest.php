<?php

namespace Tests\Feature;

use App\Models\PlanningGroup;
use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Séances en tableau : période, filtres, tri, totaux, actions groupées, export CSV.
 * Données fictives. Lancer : php artisan test --filter=TrainingTableTest
 */
class TrainingTableTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'display_name' => $slug, 'level' => 0]);
        $u = User::create(['name' => "Test {$slug}", 'email' => "{$slug}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    private function seance(string $date, string $type, string $title, array $extra = []): TrainingSession
    {
        return TrainingSession::create($extra + ['type' => $type, 'title' => $title, 'session_date' => $date, 'status' => 'draft', 'rounds' => 1, 'content' => []]);
    }

    public function test_tableau_filtres_tri_totaux_et_csv(): void
    {
        Carbon::setTestNow('2027-01-20 10:00:00');
        $coach = $this->user('coach');
        $group = PlanningGroup::create(['name' => 'Avenirs Fictifs', 'slug' => 'avenirs-fictifs', 'section' => 'Jeunesse', 'is_active' => true]);
        $a = $this->seance('2027-01-05', 'natation', 'Aérobie fictive', ['total_distance' => 3200, 'objective' => 'Endurance', 'status' => 'published']);
        $a->groups()->attach($group->id);
        $this->seance('2027-01-12', 'natation', 'Vitesse fictive', ['total_distance' => 1800]);
        $this->seance('2027-01-15', 'ppg', 'Gainage fictif', ['total_duration' => 45]);
        $this->seance('2026-12-20', 'ppg', 'Hors période', ['total_duration' => 30]);

        // Par défaut : le mois en cours, trié par date
        $res = $this->actingAs($coach)->get(route('coach.training.table'))->assertOk()
            ->assertSee('Du 1 janvier 2027 au 31 janvier 2027')
            ->assertSeeInOrder(['Aérobie fictive', 'Vitesse fictive', 'Gainage fictif'])
            ->assertDontSee('Hors période')
            ->assertSee('<strong>3</strong> séance(s)', false)->assertSee('5,0 km nagés')->assertSee('0,8 h hors bassin')
            ->assertSee('Avenirs Fictifs')->assertSee('3 200 m')->assertSee('Publiée');
        $res->assertDontSee('>Heure<', false);

        // Tri par volume décroissant, filtres type / groupe / recherche / saison
        $this->get(route('coach.training.table', ['tri' => 'volume', 'sens' => 'desc', 'type' => 'natation']))
            ->assertSeeInOrder(['Aérobie fictive', 'Vitesse fictive'])->assertDontSee('Gainage fictif');
        $this->get(route('coach.training.table', ['groupe' => $group->id]))->assertSee('Aérobie fictive')->assertDontSee('Vitesse fictive');
        $this->get(route('coach.training.table', ['q' => 'endurance']))->assertSee('Aérobie fictive')->assertDontSee('Vitesse fictive');
        $this->get(route('coach.training.table', ['periode' => 'saison']))->assertSee('Hors période')->assertSee('Du 1 septembre 2026 au 31 août 2027');
        $this->get(route('coach.training.table', ['du' => '2026-12-01', 'au' => '2026-12-31']))->assertSee('Hors période')->assertDontSee('Vitesse fictive');

        // Export CSV de la liste (filtres appliqués)
        $csv = $this->get(route('coach.training.table.csv', ['du' => '2027-01-01', 'au' => '2027-01-31', 'type' => 'natation']))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFDate;Type;Titre;Objectif;Groupes;Nageurs;\"Distance (m)\";\"Durée (min)\";Statut\r\n", $csv);
        $this->assertStringContainsString("05/01/2027;Natation;\"Aérobie fictive\";Endurance;\"Avenirs Fictifs\";0;3200;;Publiée", $csv);
        $this->assertStringNotContainsString('Gainage', $csv);

        // Lien depuis la vue semaine
        $this->get(route('coach.training.index'))->assertSee(route('coach.training.table'), false);
    }

    public function test_actions_groupees(): void
    {
        $coach = $this->user('coach');
        $swimmer = PlanningSwimmer::create(['first_name' => 'Ondine', 'last_name' => 'Fictif', 'birth_year' => 2015, 'gender' => 'F', 'is_active' => true]);
        $ok = $this->seance('2027-01-05', 'ppg', 'Avec nageur');
        $ok->swimmers()->attach($swimmer->id);
        $empty = $this->seance('2027-01-06', 'ppg', 'Sans nageur');
        $internal = $this->seance('2027-01-07', 'ecole', 'Fiche école');
        $ids = [$ok->id, $empty->id, $internal->id];

        $this->actingAs($coach)->from(route('coach.training.table'))
            ->post(route('coach.training.table.bulk'), ['ids' => $ids, 'action' => 'publier'])
            ->assertRedirect(route('coach.training.table'))
            ->assertSessionHas('success', '1 séance(s) publiée(s).')
            ->assertSessionHas('error', fn ($m) => str_contains($m, '« Sans nageur » (aucun nageur)') && str_contains($m, '« Fiche école » (réservée aux coachs)'));
        $this->assertSame(['published', 'draft', 'draft'], [$ok->fresh()->status, $empty->fresh()->status, $internal->fresh()->status]);

        $this->post(route('coach.training.table.bulk'), ['ids' => $ids, 'action' => 'brouillon'])->assertSessionHas('success', '1 séance(s) repassée(s) en brouillon.');
        $this->assertSame('draft', $ok->fresh()->status);

        $this->post(route('coach.training.table.bulk'), ['ids' => [$ok->id], 'action' => 'exporter'])
            ->assertRedirect(route('coach.transfer.sessions', ['ids' => [$ok->id]]));
        $this->post(route('coach.training.table.bulk'), ['action' => 'publier'])->assertSessionHasErrors('ids');
        $this->post(route('coach.training.table.bulk'), ['ids' => [$ok->id], 'action' => 'supprimer'])->assertSessionHasErrors('action');
        $this->assertSame(3, TrainingSession::count());
    }

    public function test_reserve_a_l_espace_coachs(): void
    {
        $this->get(route('coach.training.table'))->assertRedirect(route('login'));
        $this->actingAs($this->user('user'))->get(route('coach.training.table'))->assertForbidden();
    }
}
