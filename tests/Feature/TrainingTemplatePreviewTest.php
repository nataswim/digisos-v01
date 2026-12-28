<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\TrainingExercise;
use App\Models\TrainingTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aperçu d'un modèle de séance. Données fictives. Lancer : php artisan test --filter=TrainingTemplatePreviewTest */
class TrainingTemplatePreviewTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'display_name' => $slug, 'level' => 0]);
        $u = User::create(['name' => "Test {$slug}", 'email' => "{$slug}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    public function test_apercu_des_modeles(): void
    {
        $coach = $this->user('coach');
        $ex = TrainingExercise::create(['name' => 'Gainage fictif', 'category' => 'Tronc', 'level' => 2, 'description' => "Allongé sur le ventre\nCorps aligné", 'is_active' => true]);
        $ppg = TrainingTemplate::create(['type' => 'ppg', 'title' => 'B – Circuit fictif', 'objective' => 'Gainage du nageur', 'rounds' => 2,
            'content' => ['items' => [['exercise_id' => $ex->id, 'sets' => 3, 'duration' => 30, 'rest_sets' => 20, 'note' => 'Dos plat']]], 'total_duration' => 12, 'created_by' => $coach->id]);
        $other = TrainingTemplate::create(['type' => 'ppg', 'title' => 'A – Autre modèle', 'content' => ['items' => []]]);
        $swim = TrainingTemplate::create(['type' => 'natation', 'title' => 'Seuil fictif', 'total_distance' => 1000,
            'content' => ['blocks' => [['kind' => 'Série principale', 'repeat' => 2, 'lines' => [['reps' => 5, 'distance' => 100, 'stroke' => 'Crawl', 'zone' => 'Z4', 'departure' => "1'45"]]]]]]);
        $school = TrainingTemplate::create(['type' => 'ecole', 'title' => 'Aisance fictive', 'content' => ['steps' => [['title' => 'Immersion', 'description' => 'Souffler dans l\'eau']]]]);

        // La liste propose « Voir »
        $this->actingAs($coach)->get(route('coach.templates.index'))->assertOk()
            ->assertSee(route('coach.templates.show', $ppg), false)->assertSee('Voir B – Circuit fictif');

        // Aperçu PPG : rendu de la fiche, sans date, avec Utiliser et navigation
        $this->get(route('coach.templates.show', $ppg))->assertOk()
            ->assertSee('B – Circuit fictif')->assertSee('Gainage du nageur')->assertSee('Gainage fictif')->assertSee('Dos plat')
            ->assertSee('Corps aligné')->assertSee('Utiliser ce modèle')
            ->assertSee(route('coach.training.create', ['type' => 'ppg', 'modele' => $ppg->id]))
            ->assertSee(route('coach.templates.show', $other), false)->assertSee('2 / 2')
            ->assertDontSee('À faire avant le');

        $this->get(route('coach.templates.show', $swim))->assertOk()->assertSee('Série principale')->assertSee('Crawl')->assertSee('1 000 m');
        $this->get(route('coach.templates.show', $school))->assertOk()->assertSee('Immersion')->assertSee('Souffler dans l&#039;eau', false);
        $this->assertSame(4, TrainingTemplate::count());
        $this->assertDatabaseCount('training_sessions', 0);

        // Réservé à l'espace coachs
        $this->actingAs($this->user('user'))->get(route('coach.templates.show', $ppg))->assertForbidden();
    }
}
