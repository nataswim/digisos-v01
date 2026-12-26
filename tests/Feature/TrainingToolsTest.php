<?php

namespace Tests\Feature;

use App\Models\PlanningGroup;
use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\TrainingCompletion;
use App\Models\TrainingExercise;
use App\Models\TrainingSession;
use App\Models\TrainingTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Séances : bibliothèque (ordre, niveau, matériel), fiche adhérent, mode « Lancer la séance »,
 * modèles de séances, synthèse des ressentis. Données fictives.
 * Lancer : php artisan test --filter=TrainingToolsTest
 */
class TrainingToolsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $slug, ?string $email = null): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'display_name' => $slug, 'level' => 0]);
        $u = User::create(['name' => "Test {$slug}", 'email' => $email ?? "{$slug}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    private function seance(array $extra = []): TrainingSession
    {
        $ex = TrainingExercise::create(['name' => 'Gainage fictif', 'category' => 'Gainage', 'level' => 2, 'equipment' => ['Tapis'],
            'image' => '/storage/media/fictif.png', 'description' => "- Sur les avant-bras\n- Corps aligné", 'tips' => 'Dos plat', 'is_active' => true]);

        return TrainingSession::create($extra + ['type' => 'maison', 'title' => 'Circuit fictif', 'session_date' => today(), 'status' => 'published', 'published_at' => now(), 'rounds' => 2,
            'content' => ['items' => [['exercise_id' => $ex->id, 'sets' => 3, 'duration' => 30, 'rest_sets' => 40, 'rest_after' => 15, 'note' => 'Lentement']]]]);
    }

    public function test_bibliotheque_ordre_niveau_et_materiel(): void
    {
        $coach = $this->user('coach');
        $this->actingAs($coach)->post(route('coach.exercises.store'), ['name' => 'Ancien', 'category' => 'Gainage', 'level' => 1, 'equipment' => ['Tapis'], 'is_active' => 1]);
        $this->post(route('coach.exercises.store'), ['name' => 'Récent', 'category' => 'Jambes', 'level' => 4, 'equipment' => ['Élastique', 'Tapis'], 'is_active' => 1]);
        $recent = TrainingExercise::where('name', 'Récent')->firstOrFail();
        $this->assertSame([4, ['Élastique', 'Tapis']], [$recent->level, $recent->equipment]);

        // Derniers ajoutés en premier
        $this->get(route('coach.exercises.index'))->assertOk()->assertSeeInOrder(['Récent', 'Ancien'])->assertSee('Niv. 4');
        // Filtres niveau et matériel
        $this->get(route('coach.exercises.index', ['niveau' => 1]))->assertSee('Ancien')->assertDontSee('Récent');
        $this->get(route('coach.exercises.index', ['materiel' => 'Élastique']))->assertSee('Récent')->assertDontSee('>Ancien<', false);
        $this->get(route('coach.exercises.create'))->assertOk()->assertSee('Matériel nécessaire')->assertSee('Médecine-ball');
        $this->get(route('coach.training-lists.edit'))->assertOk()->assertSee('Matériel des exercices (PPG / maison)');
    }

    public function test_categorie_choisie_dans_la_liste_ou_ajoutee(): void
    {
        $coach = $this->user('coach');
        \App\Models\TrainingList::replace('categories', ['Gainage', 'Jambes']);
        TrainingExercise::create(['name' => 'Ancien', 'category' => 'Souplesse', 'is_active' => true]); // catégorie hors liste, déjà utilisée

        $this->actingAs($coach)->get(route('coach.exercises.create'))->assertOk()
            ->assertSee('<option value="Gainage"', false)->assertSee('<option value="Souplesse"', false)->assertSee('+ Ajouter une catégorie');

        // Catégorie de la liste
        $this->post(route('coach.exercises.store'), ['name' => 'Squat', 'category' => 'Jambes', 'is_active' => 1])->assertSessionHasNoErrors();
        // Nouvelle catégorie : obligatoire si « Ajouter », puis ajoutée à la liste
        $this->post(route('coach.exercises.store'), ['name' => 'Corde', 'category' => '__new__', 'new_category' => ''])->assertSessionHasErrors('new_category');
        $this->post(route('coach.exercises.store'), ['name' => 'Corde', 'category' => '__new__', 'new_category' => ' Cardio ', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame('Cardio', TrainingExercise::where('name', 'Corde')->value('category'));
        $this->assertSame(['Gainage', 'Jambes', 'Cardio'], \App\Models\TrainingList::labels('categories'));
        // Même nom, autre casse : pas de doublon
        $this->post(route('coach.exercises.store'), ['name' => 'Burpees', 'category' => '__new__', 'new_category' => 'cardio', 'is_active' => 1]);
        $this->assertSame('Cardio', TrainingExercise::where('name', 'Burpees')->value('category'));
        $this->assertCount(3, \App\Models\TrainingList::labels('categories'));
        $this->get(route('coach.exercises.edit', TrainingExercise::where('name', 'Corde')->first()))->assertSee('<option value="Cardio" selected>', false);
    }

    public function test_fiche_adherent_et_lancer_la_seance(): void
    {
        $nageur = PlanningSwimmer::create(['first_name' => 'Léo', 'last_name' => 'Fictif', 'is_active' => true]);
        $parent = $this->user('user', 'famille@example.test');
        $nageur->users()->attach($parent->id);
        $session = $this->seance();
        $session->swimmers()->attach($nageur->id);

        $this->actingAs($parent)->get(route('user.training.show', $session))->assertOk()
            ->assertSee('Séries / répétitions')->assertSee('<small>Récup</small>', false)->assertSee('Récup fin série')
            ->assertDontSee('Touchez l')->assertSee('training-zoom-icon', false)
            ->assertSee('<li>Sur les avant-bras</li>', false)->assertSee('training-more--tips', false)
            ->assertSee('linear-gradient(129deg, #f9be38 85%, #2f80b8 0)', false)
            ->assertSee('btn btn-danger btn-sm', false)->assertSee(route('user.training.run', $session), false)->assertSee('Niv. 2');

        // Mode « Lancer la séance » : programme pour 2 tours
        $run = $this->get(route('user.training.run', $session))->assertOk()->assertSee("C'est parti", false)->assertSee('id="run-plan"', false);
        preg_match('~<script type="application/json" id="run-plan">(.*?)</script>~s', $run->getContent(), $m);
        $plan = json_decode($m[1], true);
        $this->assertCount(2, $plan);
        $this->assertSame(['Gainage fictif', 3, 30, 40, 15, 2], [$plan[1]['name'], $plan[1]['sets'], $plan[1]['duration'], $plan[1]['rest_sets'], $plan[1]['rest_after'], $plan[1]['round']]);

        // « Séance faite » depuis l'écran de fin : retour à la fiche
        $this->post(route('user.training.complete', $session), ['planning_swimmer_id' => $nageur->id, 'feeling' => 3, 'retour' => 'fiche'])
            ->assertRedirect(route('user.training.show', $session) . '#seance-faite');
        $this->assertSame(1, TrainingCompletion::count());

        // Séance natation : pas de mode « Lancer »
        $natation = TrainingSession::create(['type' => 'natation', 'title' => 'Bassin fictif', 'session_date' => today(), 'status' => 'published', 'published_at' => now(), 'content' => ['blocks' => []]]);
        $natation->swimmers()->attach($nageur->id);
        $this->get(route('user.training.run', $natation))->assertRedirect(route('user.training.show', $natation));
        // Autre compte : introuvable
        $this->actingAs($this->user('user', 'autre@example.test'))->get(route('user.training.run', $session))->assertNotFound();
    }

    public function test_modeles_de_seances(): void
    {
        $coach = $this->user('coach');
        $session = $this->seance(['status' => 'draft']);

        $this->actingAs($coach)->get(route('coach.training.show', $session))->assertOk()->assertSee('Enregistrer comme modèle');
        $this->post(route('coach.templates.store', $session), ['title' => 'Circuit type'])->assertRedirect(route('coach.templates.index', ['type' => 'maison']));
        $t = TrainingTemplate::firstOrFail();
        $this->assertSame(['maison', 'Circuit type', 2], [$t->type, $t->title, $t->rounds]);
        $this->assertSame($session->content, $t->content);

        $this->get(route('coach.templates.index'))->assertOk()->assertSee('Circuit type')->assertSee('1 exercice · 2 tours');
        // Proposé à la création, et pré-remplit la séance
        $this->get(route('coach.training.create', ['type' => 'maison']))->assertOk()->assertSee("Partir d'un modèle", false)->assertSee('Circuit type');
        $this->get(route('coach.training.create', ['type' => 'maison', 'modele' => $t->id]))->assertOk()
            ->assertSee('value="Circuit type"', false)->assertSee('Lentement');
        // Modèle d'un autre type : ignoré
        $this->get(route('coach.training.create', ['type' => 'ppg', 'modele' => $t->id]))->assertOk()->assertDontSee('Lentement');

        $this->put(route('coach.templates.update', $t), ['title' => 'Circuit renommé'])->assertSessionHas('success');
        $this->assertSame('Circuit renommé', $t->fresh()->title);
        $this->delete(route('coach.templates.destroy', $t))->assertSessionHas('success');
        $this->assertSame(0, TrainingTemplate::count());

        $this->actingAs($this->user('user'))->get(route('coach.templates.index'))->assertForbidden();
    }

    public function test_synthese_des_ressentis(): void
    {
        $coach = $this->user('coach');
        $groupe = PlanningGroup::create(['name' => 'Avenirs', 'section' => 'École de natation', 'is_active' => true]);
        $lea = PlanningSwimmer::create(['first_name' => 'Léa', 'last_name' => 'Fictif', 'is_active' => true]);
        $tom = PlanningSwimmer::create(['first_name' => 'Tom', 'last_name' => 'Exemple', 'is_active' => true]);
        $groupe->swimmers()->attach($lea->id);
        $s = $this->seance(['session_date' => today()->subDays(2)]);
        $s->swimmers()->attach([$lea->id, $tom->id]);
        TrainingCompletion::create(['training_session_id' => $s->id, 'planning_swimmer_id' => $lea->id, 'feeling' => 1, 'comment' => 'Gêne fictive au dos', 'done_at' => now()]);
        TrainingCompletion::create(['training_session_id' => $s->id, 'planning_swimmer_id' => $tom->id, 'feeling' => 4, 'done_at' => now()]);
        $vieille = $this->seance(['title' => 'Trop ancienne', 'session_date' => today()->subDays(60)]);
        $vieille->swimmers()->attach($lea->id);

        $this->actingAs($coach)->get(route('coach.training.feedback'))->assertOk()
            ->assertSee('Circuit fictif')->assertDontSee('Trop ancienne')
            ->assertSee('2 / 2')->assertSee('Gêne fictive au dos')->assertSee('fb-hard', false)->assertSee('2,5 / 4');
        $this->get(route('coach.training.feedback', ['vue' => 'nageur']))->assertOk()
            ->assertSeeInOrder(['Exemple Tom', 'Fictif Léa'])->assertSee('Gêne fictive au dos');
        // Filtre groupe : Léa seulement
        $this->get(route('coach.training.feedback', ['vue' => 'nageur', 'groupe' => $groupe->id]))->assertSee('<td class="fw-semibold text-nowrap">Fictif Léa</td>', false)->assertDontSee('<td class="fw-semibold text-nowrap">Exemple Tom</td>', false);

        $this->actingAs($this->user('user'))->get(route('coach.training.feedback'))->assertForbidden();
    }
}
