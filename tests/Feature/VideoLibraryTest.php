<?php

namespace Tests\Feature;

use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\TrainingExercise;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\VideoExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Bibliothèque vidéos : import des fiches (traduction), pages coachs, ajout aux exercices,
 * vidéo dans les séances des adhérents. Fichiers et textes fictifs.
 * Lancer : php artisan test --filter=VideoLibraryTest
 */
class VideoLibraryTest extends TestCase
{
    use RefreshDatabase;

    private string $dict;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $root = 'videos-exercices';
        Storage::disk('public')->put("$root/tous_les_textes.txt", "Ignoré\n=====\n");
        Storage::disk('public')->put("$root/bodyweight/Ab Rollups.txt", "Ab Rollups\n==========\n\nMUSCLES WORKED\n- Abs : 4/5\n- Obliques : 3/5\n\nINSTRUCTIONS\n\nTips\n- Do not shrug your shoulders.\n- A brand new tip.\n\nBreathing\n- Breathe in going down, breathe out going up.\n");
        Storage::disk('public')->put("$root/bodyweight/Ab Rollups.mp4", 'fake');
        Storage::disk('public')->put("$root/bodyweight/Ab Rollups.svg", '<svg/>');
        Storage::disk('public')->put("$root/chair/Bicep Curls.txt", "Bicep Curls\n===========\n\nINSTRUCTIONS\n\nTips\n- Do not shrug your shoulders.\n\nCommon Mistakes\n- Avoid rocking.\n");
        Storage::disk('public')->put("$root/chair/Bicep Curls.mp4", 'fake');
        Storage::disk('public')->put("$root/dumbbell/Farmer's Walk.txt", "Farmer's Walk\n=============\n\nMUSCLES WORKED\n- Forearms (Front) : 5/5\n\nINSTRUCTIONS\n\nTips\n- Keep your back straight.\n");

        $this->dict = tempnam(sys_get_temp_dir(), 'fr') . '.json';
        file_put_contents($this->dict, json_encode([
            'titles' => ['Ab Rollups' => 'Enroulements abdominaux', 'Bicep Curls' => 'Curls biceps', "Farmer's Walk" => 'Marche du fermier'],
            'muscles' => ['Abs' => 'Abdominaux', 'Obliques' => 'Obliques', 'Forearms (Front)' => 'Avant-bras (dessous)'],
            'headings' => ['Tips' => 'Conseils', 'Breathing' => 'Respiration', 'Common Mistakes' => 'Erreurs fréquentes'],
            'lines' => ['Do not shrug your shoulders.' => 'Ne haussez pas les épaules.', 'Breathe in going down, breathe out going up.' => 'Inspirez en descendant, expirez en remontant.', 'Avoid rocking.' => 'Évitez de vous balancer.', 'Keep your back straight.' => 'Gardez le dos droit.'],
        ], JSON_UNESCAPED_UNICODE));
    }

    private function user(string $slug, ?string $email = null): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'display_name' => $slug, 'level' => 0]);
        $u = User::create(['name' => "Test {$slug}", 'email' => $email ?? "{$slug}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    private function import(): void
    {
        Artisan::call('cnbb:import-videos', ['--traduction' => $this->dict]);
    }

    public function test_import_et_traduction(): void
    {
        $this->import();
        $this->assertStringContainsString('3 vidéo(s) ajoutée(s), 0 mise(s) à jour, 1 fiche(s) sans fichier .mp4, 1 texte(s) non traduit(s)', Artisan::output());

        $v = VideoExercise::where('title_en', 'Ab Rollups')->firstOrFail();
        $this->assertSame(['bodyweight', 'Poids du corps', 'Enroulements abdominaux', 'worked'], [$v->folder, $v->folder_label, $v->title, $v->muscle_type]);
        $this->assertSame([['name_en' => 'Abs', 'name' => 'Abdominaux', 'score' => 4], ['name_en' => 'Obliques', 'name' => 'Obliques', 'score' => 3]], $v->muscles);
        $this->assertSame(['Ne haussez pas les épaules.', 'A brand new tip.'], $v->section('Conseils'));
        $this->assertSame(['Inspirez en descendant, expirez en remontant.'], $v->section('Respiration'));
        $this->assertSame('/storage/videos-exercices/bodyweight/Ab%20Rollups.mp4', $v->video_url);
        $this->assertSame('/storage/videos-exercices/bodyweight/Ab%20Rollups.svg', $v->image_url);
        $this->assertSame('/storage/videos-exercices/dumbbell/Farmer%27s%20Walk.txt', VideoExercise::publicUrl("videos-exercices/dumbbell/Farmer's Walk.txt"));
        $chair = VideoExercise::where('folder', 'chair')->firstOrFail();
        $this->assertNull($chair->image_path);
        $this->assertSame(['Évitez de vous balancer.'], $chair->section('Erreurs fréquentes'));

        // Relance : mise à jour sans doublon, sélection « nageurs » conservée
        $v->update(['for_swimmers' => true]);
        $this->import();
        $this->assertStringContainsString('0 vidéo(s) ajoutée(s), 3 mise(s) à jour', Artisan::output());
        $this->assertSame(3, VideoExercise::count());
        $this->assertTrue($v->fresh()->for_swimmers);

        // Un seul dossier
        Artisan::call('cnbb:import-videos', ['--traduction' => $this->dict, '--dossier' => ['chair']]);
        $this->assertStringContainsString('1 mise(s) à jour', Artisan::output());
    }

    public function test_pages_coach_et_ajout_aux_exercices(): void
    {
        $this->import();
        $coach = $this->user('coach');
        $v = VideoExercise::where('title_en', 'Ab Rollups')->firstOrFail();

        $this->actingAs($coach)->get(route('coach.videos.index'))->assertOk()
            ->assertSee('Enroulements abdominaux')->assertSee('Curls biceps')->assertSee('data-loop', false)->assertSee('Poids du corps (1)');
        $this->get(route('coach.videos.index', ['materiel' => 'chair']))->assertSee('Curls biceps')->assertDontSee('Enroulements abdominaux');
        $this->get(route('coach.videos.index', ['muscle' => 'Abdominaux', 'fort' => 1]))->assertSee('Enroulements abdominaux')->assertDontSee('Marche du fermier');
        $this->get(route('coach.videos.index', ['muscle' => 'Obliques', 'fort' => 1]))->assertDontSee('Enroulements abdominaux</a>', false);
        $this->get(route('coach.videos.index', ['q' => 'farmer']))->assertSee('Marche du fermier')->assertDontSee('Curls biceps');

        $this->get(route('coach.videos.show', $v))->assertOk()->assertSee('Muscles travaillés')->assertSee('Ne haussez pas les épaules.')
            ->assertSee('Respiration')->assertSee('Ajouter à mes exercices');

        $this->patch(route('coach.videos.swimmers', $v))->assertSessionHas('success');
        $this->assertTrue($v->fresh()->for_swimmers);
        $this->get(route('coach.videos.index', ['nageurs' => 1]))->assertSee('Enroulements abdominaux')->assertDontSee('Curls biceps');

        $this->post(route('coach.videos.adopt', $v), ['category' => 'Gainage', 'level' => 2])->assertRedirect();
        $ex = TrainingExercise::where('video_exercise_id', $v->id)->firstOrFail();
        $this->assertSame(['Enroulements abdominaux', 'Gainage', 2, ['Sans matériel']], [$ex->name, $ex->category, $ex->level, $ex->equipment]);
        $this->assertSame("Ne haussez pas les épaules.\nA brand new tip.", $ex->description);
        $this->assertSame('Respiration : Inspirez en descendant, expirez en remontant.', $ex->tips);
        $this->assertSame($v->video_url, $ex->loop_video);
        $this->get(route('coach.exercises.show', $ex))->assertOk()->assertSee($v->video_url, false)->assertSee(route('coach.videos.show', $v), false);
        $this->get(route('coach.videos.show', $v))->assertSee('Déjà dans votre bibliothèque');

        // Adhérent : pas d'accès à la bibliothèque
        $this->actingAs($this->user('user'))->get(route('coach.videos.index'))->assertForbidden();
    }

    public function test_video_choisie_directement_dans_une_seance(): void
    {
        $this->import();
        $coach = $this->user('coach');
        $v = VideoExercise::where('title_en', 'Ab Rollups')->firstOrFail();
        $v->update(['for_swimmers' => true]);

        // Formulaire : la bibliothèque vidéos apparaît dans « 1. Catégorie »
        $this->actingAs($coach)->get('/coach/seances/create?type=ppg')->assertOk()
            ->assertSee('<optgroup label="Bibliothèque vidéos">', false)->assertSee('value="video:bodyweight"', false)
            ->assertSee('Vidéos · Poids du corps (1)')->assertSee('★ Spécial nageurs (1)');

        // Liste chargée à la demande
        $this->getJson(route('coach.videos.options', ['materiel' => 'bodyweight']))->assertOk()
            ->assertExactJson([['id' => 'v' . $v->id, 'name' => 'Enroulements abdominaux', 'image' => $v->image_url, 'url' => route('coach.videos.show', $v)]]);
        $this->getJson(route('coach.videos.options', ['nageurs' => 1]))->assertJsonPath('0.name', 'Enroulements abdominaux · Poids du corps');
        $this->getJson(route('coach.videos.options', ['materiel' => 'inconnu']))->assertNotFound();

        // Enregistrement : « v123 » devient l'exercice lié (créé une seule fois)
        $post = fn ($title) => $this->post('/coach/seances', ['type' => 'ppg', 'title' => $title, 'session_date' => today()->toDateString(), 'action' => 'draft',
            'content' => ['items' => [['exercise_id' => 'v' . $v->id, 'sets' => 3, 'duration' => 30]]]]);
        $post('PPG vidéo')->assertSessionHasNoErrors()->assertRedirect();
        $ex = TrainingExercise::where('video_exercise_id', $v->id)->firstOrFail();
        $this->assertSame([$ex->id], collect(TrainingSession::where('title', 'PPG vidéo')->first()->items())->pluck('exercise_id')->all());
        $post('PPG vidéo 2')->assertSessionHasNoErrors();
        $this->assertSame(1, TrainingExercise::where('video_exercise_id', $v->id)->count());

        // Dans le formulaire de modification, l'exercice est rangé dans « Vidéos (sans catégorie) »
        $this->get(route('coach.training.edit', TrainingSession::where('title', 'PPG vidéo')->first()))->assertOk()
            ->assertSee('<option value="Vidéos (sans catégorie)" selected>', false);

        // Depuis la fiche vidéo : « Ajouter à une séance »
        $maison = TrainingSession::create(['type' => 'maison', 'title' => 'Maison fictive', 'session_date' => today()->addDay(), 'status' => 'draft', 'content' => ['items' => []]]);
        $chair = VideoExercise::where('folder', 'chair')->firstOrFail();
        $this->get(route('coach.videos.show', $chair))->assertSee('Ajouter à une séance PPG ou maison')->assertSee('Maison fictive (brouillon)');
        $this->post(route('coach.videos.add-to-session', $chair), ['session_id' => $maison->id, 'sets' => 2, 'reps' => 12])->assertSessionHas('success');
        $item = $maison->fresh()->items()[0];
        $this->assertSame([2, 12], [$item['sets'], $item['reps']]);
        $this->assertSame($chair->id, TrainingExercise::find($item['exercise_id'])->video_exercise_id);
        $this->assertNotNull($maison->fresh()->total_duration);
        $natation = TrainingSession::create(['type' => 'natation', 'title' => 'Bassin', 'session_date' => today(), 'status' => 'draft']);
        $this->post(route('coach.videos.add-to-session', $chair), ['session_id' => $natation->id])->assertNotFound();
    }

    public function test_video_dans_la_seance_de_l_adherent(): void
    {
        $this->import();
        $v = VideoExercise::where('title_en', 'Ab Rollups')->firstOrFail();
        $ex = TrainingExercise::create(['name' => 'Enroulements abdominaux', 'video_exercise_id' => $v->id, 'is_active' => true]);
        $nageur = PlanningSwimmer::create(['first_name' => 'Léo', 'last_name' => 'Fictif', 'is_active' => true]);
        $parent = $this->user('user', 'famille@example.test');
        $nageur->users()->attach($parent->id);
        $s = TrainingSession::create(['type' => 'maison', 'title' => 'Abdos fictifs', 'session_date' => today(), 'status' => 'published', 'published_at' => now(),
            'content' => ['items' => [['exercise_id' => $ex->id, 'sets' => 2, 'duration' => 20]]]]);
        $s->swimmers()->attach($nageur->id);

        $this->actingAs($parent)->get(route('user.training.show', $s))->assertOk()
            ->assertSee('src="' . $v->video_url . '"', false)->assertSee('data-loop', false);
        $run = $this->get(route('user.training.run', $s))->assertOk();
        preg_match('~id="run-plan">(.*?)</script>~s', $run->getContent(), $m);
        $this->assertSame($v->video_url, json_decode($m[1], true)[0]['video']);
    }
}
