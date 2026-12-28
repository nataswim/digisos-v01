<?php

namespace Tests\Feature;

use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\TrainingExercise;
use App\Models\TrainingList;
use App\Models\TrainingSession;
use App\Models\TrainingTemplate;
use App\Models\User;
use App\Models\VideoExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Export (coachs) / import (administrateurs) : CSV des bibliothèques, JSON des séances et modèles.
 * Données fictives. Lancer : php artisan test --filter=TrainingTransferTest
 */
class TrainingTransferTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        config(['app.url' => 'https://club.example.test']);
    }

    private function user(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'display_name' => $slug, 'level' => 0]);
        $u = User::create(['name' => "Test {$slug}", 'email' => "{$slug}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    private function video(array $extra = []): VideoExercise
    {
        return VideoExercise::create($extra + ['folder' => 'bodyweight', 'slug' => 'plank-bodyweight', 'title_en' => 'Plank', 'title' => 'Planche', 'muscle_type' => 'worked',
            'muscles' => [['name_en' => 'Abs', 'name' => 'Abdominaux', 'score' => 4]], 'sections' => [['heading' => 'Conseils', 'items' => ['Dos plat', 'Regard au sol']], ['heading' => 'Respiration', 'items' => ['Respirez calmement']]],
            'video_path' => 'videos-exercices/bodyweight/Plank.mp4', 'image_path' => 'videos-exercices/bodyweight/Plank.svg', 'text_path' => 'videos-exercices/bodyweight/Plank.txt']);
    }

    private function csv(string $content, string $name = 'import.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    public function test_bibliotheque_exercices_export_et_import(): void
    {
        $coach = $this->user('coach');
        $admin = $this->user('admin');
        $v = $this->video();
        $gainage = TrainingExercise::create(['name' => 'Gainage fictif', 'category' => 'Gainage', 'level' => 2, 'equipment' => ['Tapis', 'Élastique'],
            'description' => "Ligne 1\nLigne 2", 'image' => '/storage/media/g.png', 'video_exercise_id' => $v->id, 'is_active' => true]);
        $this->assertNotEmpty($gainage->uuid);

        // Export (coach)
        $res = $this->actingAs($coach)->get(route('coach.transfer.exercises'));
        $res->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFRéférence;Nom;Catégorie;", $csv);
        $this->assertStringContainsString($gainage->uuid . ';"Gainage fictif";Gainage;2;"Tapis | Élastique";"Ligne 1', $csv);
        $this->assertStringContainsString('https://club.example.test/storage/media/g.png', $csv);
        $this->assertStringContainsString(';plank-bodyweight;https://club.example.test/storage/videos-exercices/bodyweight/Plank.mp4;oui', $csv);

        // L'import est réservé aux administrateurs
        $this->post(route('coach.transfer.upload', 'exercices'), ['fichier' => $this->csv($csv)])->assertForbidden();
        $this->get(route('coach.transfer.index'))->assertOk()->assertDontSee('Voir l\'aperçu', false);

        // Fichier modifié : 1 modification, 1 création (nouvelle catégorie), 2 erreurs
        $edited = str_replace('"Gainage fictif"', '"Gainage modifié"', $csv)
            . ";Corde fictive;Catégorie fictive;1;Corde à sauter;Sauter;;;;;;oui\r\n"
            . ";Erreur niveau;;7;;;;;;;;\r\n"
            . ";Erreur vidéo;;;;;;;;inconnue;;\r\n";
        $this->actingAs($admin)->post(route('coach.transfer.upload', 'exercices'), ['fichier' => $this->csv($edited)])->assertRedirect();
        $url = $this->app['session.store']->previousUrl() ?? '';
        $token = basename(Storage::disk('local')->files('imports/seances')[0], '.csv');
        $token = substr($token, strlen('exercices-'));
        $this->get(route('coach.transfer.preview', ['exercices', $token]))->assertOk()
            ->assertSee('Gainage modifié</strong> : nom', false)->assertSee('Corde fictive')
            ->assertSee('niveau « 7 » impossible', false)->assertSee('vidéo de la bibliothèque « inconnue » introuvable', false)
            ->assertSee('Confirmer : 1 création(s), 1 modification(s)');
        $this->assertSame('Gainage fictif', $gainage->fresh()->name); // rien n'est enregistré avant confirmation

        $this->post(route('coach.transfer.confirm', ['exercices', $token]))->assertRedirect(route('coach.exercises.index'))
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 créé(s), 1 modifié(s), nouvelles catégories : Catégorie fictive') && str_contains($m, '2 ligne(s) en erreur'));
        $g = $gainage->fresh();
        $this->assertSame(['Gainage modifié', ['Tapis', 'Élastique'], $v->id], [$g->name, $g->equipment, $g->video_exercise_id]);
        $this->assertSame(2, TrainingExercise::count());
        $this->assertContains('Catégorie fictive', TrainingList::labels('categories'));
        $this->assertContains('Corde à sauter', TrainingList::labels('exercise_equipment'));
        $this->assertSame([], Storage::disk('local')->files('imports/seances'));

        // Fichier Excel en Windows-1252, séparateur virgule
        $latin = mb_convert_encoding("Nom,Catégorie\nÉlan fictif,Gainage\n", 'Windows-1252', 'UTF-8');
        $this->post(route('coach.transfer.upload', 'exercices'), ['fichier' => $this->csv($latin)]);
        $token = substr(basename(Storage::disk('local')->files('imports/seances')[0], '.csv'), strlen('exercices-'));
        $this->post(route('coach.transfer.confirm', ['exercices', $token]));
        $this->assertTrue(TrainingExercise::where('name', 'Élan fictif')->where('category', 'Gainage')->exists());
    }

    public function test_bibliotheque_videos_export_et_import(): void
    {
        $admin = $this->user('admin');
        $v = $this->video();

        $csv = $this->actingAs($admin)->get(route('coach.transfer.videos'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Référence;Matériel;Titre;"Titre anglais";"Type (travaillés / étirés)";"Muscles (Nom:note | …)";Conseils;Respiration', $csv);
        $this->assertStringContainsString('plank-bodyweight;"Poids du corps";Planche;Plank;travaillés;Abdominaux:4;"Dos plat' . "\n" . 'Regard au sol";"Respirez calmement"', $csv);

        // Modifier titre, muscles, Spécial nageurs ; créer une vidéo externe
        $edited = str_replace(['Planche;Plank;travaillés;Abdominaux:4;', ';non;oui'], ['"Planche ventrale";Plank;travaillés;"Abdominaux:5 | Fessiers:3";', ';oui;oui'], $csv)
            . ";Élastique;\"Rotation externe fictive\";;travaillés;\"Épaules:4\";\"Coude au corps\";;;;;;;https://youtu.be/abcdefghijk;;;oui;oui\r\n"
            . ";;\"Sans lien\";;;;;;;;;;;;;;;\r\n"
            . ";\"Poids du corps\";\"Planche bis\";Plank;;;;;;;;;;https://youtu.be/zzzzzzzzzzz;;;non;oui\r\n";
        $this->post(route('coach.transfer.upload', 'videos'), ['fichier' => $this->csv($edited)]);
        $token = substr(basename(Storage::disk('local')->files('imports/seances')[0], '.csv'), strlen('videos-'));
        $this->get(route('coach.transfer.preview', ['videos', $token]))->assertOk()
            ->assertSee('Planche ventrale</strong> : titre, muscles, Spécial nageurs', false)->assertSee('nouvelle vidéo : le lien vidéo est obligatoire')
            ->assertSeeText('titre anglais « Plank » déjà utilisé à la ligne 2 pour ce matériel');
        $this->post(route('coach.transfer.confirm', ['videos', $token]))->assertSessionHas('success');

        $v->refresh();
        $this->assertSame(['Planche ventrale', true, true], [$v->title, $v->for_swimmers, $v->customized]);
        $this->assertSame([['name_en' => 'Abs', 'name' => 'Abdominaux', 'score' => 5], ['name_en' => null, 'name' => 'Fessiers', 'score' => 3]], $v->muscles);
        $this->assertSame('videos-exercices/bodyweight/Plank.mp4', $v->video_path);
        $new = VideoExercise::where('title', 'Rotation externe fictive')->firstOrFail();
        $this->assertSame(['resistanceband', 'https://youtu.be/abcdefghijk', null], [$new->folder, $new->external_video, $new->playable_url]);
        $this->assertSame(['Coude au corps'], $new->section('Conseils'));
        $this->get(route('coach.videos.show', $new))->assertOk()->assertSee('youtube-nocookie.com/embed/abcdefghijk', false);

        // Relancer l'import des fichiers ne remplace pas un titre corrigé
        Storage::disk('public')->put('videos-exercices/bodyweight/Plank.txt', "Plank\n=====\n\nMUSCLES WORKED\n- Abs : 4/5\n\nINSTRUCTIONS\n\nTips\n- Keep it flat.\n");
        Artisan::call('cnbb:import-videos');
        $this->assertSame('Planche ventrale', $v->fresh()->title);
    }

    public function test_seances_export_et_import(): void
    {
        $admin = $this->user('admin');
        $v = $this->video();
        $existing = TrainingExercise::create(['name' => 'Pompes fictives', 'category' => 'Haut du corps', 'is_active' => true]);
        $linked = TrainingExercise::create(['name' => 'Planche', 'video_exercise_id' => $v->id, 'is_active' => true]);
        $s = TrainingSession::create(['type' => 'maison', 'title' => 'Circuit fictif', 'objective' => 'Gainage', 'session_date' => '2027-01-10', 'starts_at' => '18:00',
            'location' => 'Maison', 'status' => 'published', 'published_at' => now(), 'rounds' => 2,
            'content' => ['items' => [['exercise_id' => $existing->id, 'sets' => 3, 'reps' => 12], ['exercise_id' => $linked->id, 'sets' => 2, 'duration' => 30, 'note' => 'Lentement']]]]);
        $nageur = PlanningSwimmer::create(['first_name' => 'Léo', 'last_name' => 'Fictifnom', 'is_active' => true]);
        $s->swimmers()->attach($nageur->id);

        $json = $this->actingAs($admin)->get(route('coach.transfer.session', $s))->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="cnbb-seance-circuit-fictif.json"')->getContent();
        $data = json_decode($json, true);
        $this->assertSame(['cnbb-seances', 1, 'Circuit fictif', 2], [$data['format'], $data['version'], $data['seances'][0]['titre'], $data['seances'][0]['tours']]);
        $this->assertSame($existing->uuid, $data['seances'][0]['programme']['items'][0]['exercice']);
        $this->assertSame('plank-bodyweight', $data['exercices'][$linked->uuid]['video_bibliotheque']['reference']);
        foreach (['2027-01-10', '18:00', 'Fictifnom', 'Léo', '"location"', 'session_date'] as $private) {
            $this->assertStringNotContainsString($private, $json);
        }
        // Export par période et modèles
        $this->get(route('coach.transfer.sessions', ['du' => '2027-01-01', 'au' => '2027-01-31', 'type' => 'maison']))->assertJsonCount(1, 'seances');
        $this->get(route('coach.transfer.sessions', ['type' => 'ppg']))->assertJsonCount(0, 'seances');

        // Sur « un autre site » : exercices inconnus (référence et nom changés), sauf la vidéo de la bibliothèque
        $other = $data;
        $other['exercices'] = [];
        foreach ($data['exercices'] as $ref => $def) {
            $new = $ref === $existing->uuid ? 'ffffffff-ffff-4fff-8fff-ffffffffffff' : $ref;
            $other['exercices'][$new] = ['reference' => $new] + $def;
        }
        $other['exercices']['ffffffff-ffff-4fff-8fff-ffffffffffff']['nom'] = 'Pompes importées';
        $other['seances'][0]['programme']['items'][0]['exercice'] = 'ffffffff-ffff-4fff-8fff-ffffffffffff';
        $linked->delete();
        $other['seances'][] = ['type' => 'inconnu', 'titre' => 'Mauvaise'];

        $this->post(route('coach.transfer.upload', 'seances'), ['fichier' => UploadedFile::fake()->createWithContent('s.json', json_encode($other))]);
        $token = substr(basename(Storage::disk('local')->files('imports/seances')[0], '.json'), strlen('seances-'));
        $this->get(route('coach.transfer.preview', ['seances', $token]))->assertOk()
            ->assertSee('1 séance(s)')->assertSee('Séance n° 2 : type ou titre manquant')
            ->assertSee('Pompes importées')->assertSee('sera créé')->assertSee('vidéo de la bibliothèque');

        // En brouillon à une date choisie
        $this->post(route('coach.transfer.confirm', ['seances', $token]), ['mode' => 'brouillon'])->assertSessionHasErrors('date');
        $this->post(route('coach.transfer.confirm', ['seances', $token]), ['mode' => 'brouillon', 'date' => '2027-02-01'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 séance(s) créée(s) en brouillon le 01/02/2027') && str_contains($m, '1 exercice(s) ajouté(s)'));
        $copy = TrainingSession::where('title', 'Circuit fictif')->where('id', '!=', $s->id)->firstOrFail();
        $this->assertSame(['draft', '2027-02-01', 2, 0], [$copy->status, $copy->session_date->toDateString(), $copy->rounds, $copy->swimmers()->count()]);
        $items = $copy->items();
        $this->assertSame('Pompes importées', TrainingExercise::find($items[0]['exercise_id'])->name);
        $this->assertSame('ffffffff-ffff-4fff-8fff-ffffffffffff', TrainingExercise::find($items[0]['exercise_id'])->uuid);
        $this->assertSame($v->id, TrainingExercise::find($items[1]['exercise_id'])->video_exercise_id);
        $this->assertSame([2, 30, 'Lentement'], [$items[1]['sets'], $items[1]['duration'], $items[1]['note']]);

        // Même fichier en modèles
        $this->post(route('coach.transfer.upload', 'seances'), ['fichier' => UploadedFile::fake()->createWithContent('s.json', $json)]);
        $token = substr(basename(Storage::disk('local')->files('imports/seances')[0], '.json'), strlen('seances-'));
        $this->post(route('coach.transfer.confirm', ['seances', $token]), ['mode' => 'modele'])->assertRedirect(route('coach.templates.index'));
        $t = TrainingTemplate::firstOrFail();
        $this->assertSame(['maison', 'Circuit fictif', 2], [$t->type, $t->title, count($t->content['items'])]);
        $this->get(route('coach.transfer.templates', ['modele' => $t->id]))->assertJsonPath('seances.0.titre', 'Circuit fictif');

        // Fichier qui n'est pas un export
        $this->post(route('coach.transfer.upload', 'seances'), ['fichier' => UploadedFile::fake()->createWithContent('x.json', '{"a":1}')]);
        $token = substr(basename(Storage::disk('local')->files('imports/seances')[0], '.json'), strlen('seances-'));
        $this->get(route('coach.transfer.preview', ['seances', $token]))->assertSeeText("n'est pas un export de séances");
    }
}
