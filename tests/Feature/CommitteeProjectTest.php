<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\CommitteeProject;
use App\Models\CommitteeProjectCategory;
use App\Models\CommitteeProjectSlot;
use App\Models\CommitteeProjectTask;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Comité → Projets : phases, tâches, planning des bénévoles, tableau de bord, duplication, exports. Données fictives.
 * Lancer : php artisan test --filter=CommitteeProjectTest
 */
class CommitteeProjectTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private User $alice;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00'));
        $this->alice = $this->member('Alice');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function member(string $first, bool $committee = true): User
    {
        $r = Role::firstOrCreate(['slug' => 'user'], ['name' => 'User', 'display_name' => 'user', 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();
        if ($committee) {
            CommitteeMember::create(['user_id' => $u->id, 'function' => 'membre']);
        }

        return $u;
    }

    /** Projet fictif : 2 phases, 3 tâches, 2 créneaux. */
    private function project(): CommitteeProject
    {
        $this->actingAs($this->alice)->post(route('committee.projects.store'), ['title' => 'Meeting fictif 2026', 'event_date' => '2026-12-13', 'status' => 'en_cours'])->assertRedirect();
        $p = CommitteeProject::firstOrFail();
        $this->post(route('committee.projects.phases.store', $p), ['title' => 'Entre novembre et juin', 'description' => 'Actions à engager tôt']);
        $this->post(route('committee.projects.phases.store', $p), ['title' => 'Après la compétition']);
        [$ph1, $ph2] = $p->phases()->get()->all();

        $this->post(route('committee.projects.tasks.store', $p), ['committee_project_phase_id' => $ph1->id, 'category' => 'Logistique & Installations',
            'description' => 'Réserver la piscine', 'priority' => 'haute', 'responsible_user_id' => $this->alice->id, 'due_on' => '2026-11-20'])->assertSessionHas('success');
        $this->post(route('committee.projects.tasks.store', $p), ['committee_project_phase_id' => $ph1->id, 'category' => 'Communication',
            'description' => 'Créer l\'affiche', 'priority' => 'moyenne', 'responsible_name' => 'Bénévole Fictif', 'due_on' => '2026-12-05', 'people_needed' => 2]);
        $this->post(route('committee.projects.tasks.store', $p), ['committee_project_phase_id' => $ph2->id, 'description' => 'Bilan', 'priority' => 'basse', 'notes' => 'Penser au questionnaire']);

        $this->post(route('committee.projects.slots.store', $p), ['day' => 'Dimanche', 'schedule' => 'Matin — 8h à 10h', 'task' => 'Tenir la buvette', 'min_count' => 2, 'volunteers' => "Paul\nJeanne"]);
        $this->post(route('committee.projects.slots.store', $p), ['day' => 'Dimanche', 'schedule' => 'Matin', 'task' => "Chambre d'appel", 'min_count' => 3, 'volunteers' => 'Luc']);

        return $p->fresh();
    }

    public function test_categories_reprises_du_fichier_et_acces_reserve_au_comite(): void
    {
        $this->assertSame(27, CommitteeProjectCategory::count());
        $this->actingAs($this->member('Parent', false))->get(route('committee.projects.index'))->assertForbidden();
        $this->actingAs($this->alice)->get(route('committee.projects.index'))->assertOk()->assertSee('Nouveau projet');
    }

    public function test_projet_phases_taches_et_tableau_de_bord(): void
    {
        $p = $this->project();
        $this->assertSame([1, 2, 3], $p->tasks()->pluck('number')->all());
        $piscine = CommitteeProjectTask::where('description', 'Réserver la piscine')->first();
        $this->assertTrue($piscine->isLate());

        // Tableau de bord : retard, échéance proche, par responsable
        $this->get(route('committee.projects.show', $p))->assertOk()->assertSee('Avancement global')
            ->assertSee('Réserver la piscine')->assertSee('Alice Fictif')->assertSee('Bénévole Fictif')->assertSee('1</strong> en retard', false);

        // Statut en un clic : « Terminé » remplit fait le / fait par
        $this->patch(route('committee.projects.tasks.status', [$p, $piscine]), ['status' => 'termine']);
        $piscine->refresh();
        $this->assertSame(['termine', '2026-11-30', 'Alice Fictif'], [$piscine->status, $piscine->done_on->toDateString(), $piscine->done_by]);
        $this->assertSame(33, CommitteeProject::progressOf($p->tasks()->get())['percent']);

        // Onglet tâches : groupées par phase, filtres
        $this->get(route('committee.projects.show', [$p, 'onglet' => 'taches']))->assertOk()
            ->assertSeeInOrder(['Entre novembre et juin', 'Réserver la piscine', "Créer l&#039;affiche", 'Après la compétition', 'Bilan'], false);
        $this->get(route('committee.projects.show', [$p, 'onglet' => 'taches', 'categorie' => 'Communication']))
            ->assertSee("Créer l&#039;affiche", false)->assertDontSee('Réserver la piscine');

        // Modification complète
        $this->put(route('committee.projects.tasks.update', [$p, $piscine]), ['description' => 'Réserver la piscine et le MNS', 'priority' => 'haute', 'status' => 'termine', 'number' => 1])->assertRedirect();
        $this->assertSame('Réserver la piscine et le MNS', $piscine->fresh()->description);

        // Dashboard du comité
        $this->get(route('committee.dashboard'))->assertSee('Projets en cours')->assertSee('Meeting fictif 2026');
    }

    public function test_planning_des_benevoles(): void
    {
        $p = $this->project();
        $this->get(route('committee.projects.show', [$p, 'onglet' => 'benevoles']))->assertOk()
            ->assertSee('Tenir la buvette')->assertSee('Paul, Jeanne')->assertSee('Il manque 2 bénévole(s)')
            ->assertSeeInOrder(['Total minimum de bénévoles nécessaires', '5'])->assertSee('1 créneau(x) incomplet(s)');
        $this->assertFalse(CommitteeProjectSlot::where('task', 'Tenir la buvette')->first()->isShort());
    }

    public function test_duplication_pour_l_annee_suivante(): void
    {
        $p = $this->project();
        $t = $p->tasks()->first();
        $this->patch(route('committee.projects.tasks.status', [$p, $t]), ['status' => 'termine']);

        $this->post(route('committee.projects.duplicate', $p))->assertRedirect();
        $copy = CommitteeProject::where('id', '!=', $p->id)->firstOrFail();
        $this->assertSame(['Meeting fictif 2027', null, 'preparation'], [$copy->title, $copy->event_date, $copy->status]);
        $this->assertSame(2, $copy->phases()->count());
        $this->assertSame(3, $copy->tasks()->count());
        $this->assertSame(['a_faire'], $copy->tasks()->pluck('status')->unique()->values()->all());
        $this->assertSame(0, $copy->tasks()->whereNotNull('due_on')->orWhereNotNull('done_on')->where('committee_project_id', $copy->id)->count());
        $this->assertSame('Penser au questionnaire', $copy->tasks()->where('description', 'Bilan')->first()->notes);
        $this->assertSame([null, null], $copy->slots()->pluck('volunteers')->all());
        $this->assertSame(2, $copy->tasks()->whereNotNull('committee_project_phase_id')->where('committee_project_phase_id', $copy->phases()->first()->id)->count());
    }

    public function test_exports_et_categories(): void
    {
        $p = $this->project();
        $this->get(route('committee.projects.pdf', [$p, 'contenu' => 'taches']))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('committee.projects.pdf', [$p, 'contenu' => 'benevoles']))->assertOk()->assertHeader('content-type', 'application/pdf');
        $csv = $this->get(route('committee.projects.csv', [$p, 'contenu' => 'taches']))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFPhase;N°;Catégorie", $csv);
        $this->assertStringContainsString('"Entre novembre et juin";1;"Logistique & Installations";"Réserver la piscine";Haute;"Alice Fictif"', $csv);
        $this->assertStringContainsString('TOTAL MINIMUM', $this->get(route('committee.projects.csv', [$p, 'contenu' => 'benevoles']))->streamedContent());

        // Renommer une catégorie met à jour les tâches
        $cat = CommitteeProjectCategory::where('label', 'Communication')->first();
        $this->put(route('committee.projects.categories.update', $cat), ['label' => 'Communication & Affichage']);
        $this->assertSame(1, CommitteeProjectTask::where('category', 'Communication & Affichage')->count());
    }
}
