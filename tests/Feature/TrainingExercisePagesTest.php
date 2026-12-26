<?php

namespace Tests\Feature;

use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\TrainingExercise;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bibliothèque d'exercices : fiche d'un exercice, choix catégorie puis exercice, affichage des exercices
 * dans la fiche de séance (bande, image agrandissable, parties repliables, ressenti). Données fictives.
 * Lancer : php artisan test --filter=TrainingExercisePagesTest
 */
class TrainingExercisePagesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $slug, ?string $email = null): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'display_name' => $slug, 'level' => 0]);
        $u = User::create(['name' => "Test {$slug}", 'email' => $email ?? "{$slug}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    public function test_fiche_exercice_et_choix_par_categorie(): void
    {
        $coach = $this->user('coach');
        $gainage = TrainingExercise::create(['name' => 'Planche ventrale', 'category' => 'Gainage', 'image' => '/storage/media/planche.jpg',
            'description' => 'Sur les avant-bras.', 'tips' => 'Dos plat.', 'video_url' => 'https://youtu.be/abcdefghijk', 'is_active' => true]);
        $lat = TrainingExercise::create(['name' => 'Planche latérale', 'category' => 'Gainage', 'is_active' => true]);
        TrainingExercise::create(['name' => 'Squat', 'category' => 'Jambes', 'is_active' => true]);
        $session = TrainingSession::create(['type' => 'ppg', 'title' => 'PPG fictive', 'session_date' => today(), 'status' => 'draft',
            'content' => ['items' => [['exercise_id' => $gainage->id, 'sets' => 3, 'duration' => 30]]]]);

        // Bibliothèque : lien vers la fiche, image entière dans un cadre
        $this->actingAs($coach)->get(route('coach.exercises.index'))->assertOk()
            ->assertSee(route('coach.exercises.show', $gainage), false)->assertSee('object-fit: contain', false);

        // Fiche : image agrandissable, description, posture, vidéo intégrée, séances, exercice suivant
        $this->get(route('coach.exercises.show', $gainage))->assertOk()
            ->assertSee('Planche ventrale')->assertSee('data-zoom', false)->assertSee('Dos plat.')
            ->assertSee('https://www.youtube-nocookie.com/embed/abcdefghijk', false)
            ->assertSee('Utilisé dans 1 séance(s)')->assertSee('PPG fictive')
            ->assertSee(route('coach.exercises.show', $lat), false)->assertSee('2 / 2');
        $this->assertNull($lat->embedUrl());

        // Après modification, retour sur la fiche
        $this->put(route('coach.exercises.update', $lat), ['name' => 'Planche latérale', 'category' => 'Gainage', 'is_active' => 1])
            ->assertRedirect(route('coach.exercises.show', $lat));

        // Formulaire de séance : catégorie puis exercice
        $this->get('/coach/seances/create?type=ppg')->assertOk()
            ->assertSee('1. Catégorie')->assertSee('2. Exercice')->assertSee('Gainage (2)')->assertSee('Jambes (1)')
            ->assertSee('id="exercise-data"', false);
        $edit = $this->get(route('coach.training.edit', $session))->assertOk();
        $edit->assertSee('<option value="Gainage" selected>', false)->assertSee('Voir la fiche de l');

        $this->actingAs($this->user('user'))->get(route('coach.exercises.show', $gainage))->assertForbidden();
    }

    public function test_fiche_seance_adherent(): void
    {
        $ex = TrainingExercise::create(['name' => 'Pompes', 'category' => 'Haut du corps', 'image' => '/storage/media/pompes.png',
            'description' => 'Mains sous les épaules.', 'tips' => 'Gainé.', 'is_active' => true]);
        $nageur = PlanningSwimmer::create(['first_name' => 'Léo', 'last_name' => 'Fictif', 'is_active' => true]);
        $parent = $this->user('user', 'famille@example.test');
        $nageur->users()->attach($parent->id);
        $session = TrainingSession::create(['type' => 'maison', 'title' => 'Maison fictive', 'session_date' => today(), 'status' => 'published', 'published_at' => now(),
            'content' => ['items' => [['exercise_id' => $ex->id, 'sets' => 3, 'duration' => 30, 'rest_sets' => 40, 'rest_after' => 15, 'note' => 'Lentement']]]]);
        $session->swimmers()->attach($nageur->id);

        $this->actingAs($parent)->get("/user/entrainements/{$session->id}")->assertOk()
            ->assertSee('training-band', false)->assertSee('3 séries × 30 s')->assertSee('Repos entre les séries')->assertSee('40 s')
            ->assertSee('href="/storage/media/pompes.png" data-zoom', false)
            ->assertSee('<summary>Description de l\'exercice</summary>', false)->assertSee('<summary>Posture et conseils</summary>', false)
            ->assertSee('Consigne du coach')->assertSee('Ressenti, difficulté, suggestion')->assertDontSee('Un mot pour le coach');
    }
}
