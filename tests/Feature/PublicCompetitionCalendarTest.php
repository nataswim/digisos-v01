<?php

namespace Tests\Feature;

use App\Models\Competition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Page publique « Calendrier et événements » : à venir en haut, 12 passées en bas, boutons de liens,
 * et page détail (programme et infos pratiques dans la colonne de droite). Données fictives.
 * Lancer : php artisan test --filter=PublicCompetitionCalendarTest
 */
class PublicCompetitionCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function competition(string $title, int $days, bool $published = true): Competition
    {
        $date = now()->addDays($days)->toDateString();

        return Competition::create(['title' => $title, 'level' => 'departemental', 'kind' => 'individuel',
            'starts_on' => $date, 'ends_on' => $date, 'venue' => 'Piscine fictive', 'city' => 'Villefictive',
            'pool_length' => 25, 'is_published' => $published]);
    }

    public function test_a_venir_en_haut_et_12_passees_en_bas(): void
    {
        $this->competition('Meeting à venir B', 20);
        $this->competition('Meeting à venir A', 10);
        $this->competition('Brouillon fictif', 5, false);
        foreach (range(1, 14) as $i) {
            $this->competition("Passée n°{$i}", -$i * 7);
        }

        $this->get(route('competitions.index'))->assertOk()
            ->assertSee('Calendrier et événements')->assertDontSee('hero-video', false)
            ->assertSeeInOrder(['À venir', 'Meeting à venir A', 'Meeting à venir B', 'Passées', 'Passée n°1', 'Passée n°12'])
            ->assertSee('Piscine fictive, Villefictive')
            ->assertDontSee('Passée n°13')->assertDontSee('Brouillon fictif')
            ->assertSeeInOrder([route('competitions.calendar'), route('qualifications.index'), route('records.index'),
                route('club-rankings.index'), route('links.index'), route('tools.index')], false);

        // Ancien lien vers les passées
        $this->get(route('competitions.index', ['vue' => 'passees']))->assertRedirect(route('competitions.index') . '#passees');
    }

    public function test_page_detail_programme_et_infos_pratiques_a_droite(): void
    {
        $c = $this->competition('Meeting fictif', 10);

        $this->get(route('competitions.show', $c))->assertOk()
            ->assertSeeInOrder(['class="col-lg-4"', 'id="titre-programme"', 'id="titre-logistique"', 'Encadrement du club'], false);
    }

    public function test_filtres_niveau_groupe_et_saison(): void
    {
        $dep = $this->competition('Départemental fictif', 10);
        $reg = $this->competition('Régional fictif', 12);
        $reg->update(['level' => 'regional']);
        $groupe = \App\Models\PlanningGroup::create(['name' => 'Avenirs', 'slug' => 'avenirs', 'section' => 'competition', 'is_active' => true]);
        $reg->groups()->attach($groupe->id);
        $ancienne = $this->competition('Ancienne saison fictive', -400);

        $this->get(route('competitions.index', ['niveau' => 'regional']))->assertOk()
            ->assertSee('Régional fictif')->assertDontSee('Départemental fictif')->assertSee('Tout afficher');
        $this->get(route('competitions.index', ['groupe' => 'avenirs']))
            ->assertSee('Régional fictif')->assertDontSee('Départemental fictif')->assertSee('Avenirs');

        $saison = $ancienne->fresh()->season;
        $this->get(route('competitions.index', ['saison' => $saison]))
            ->assertSee('Passées · saison ' . $saison)->assertSee('Ancienne saison fictive')
            ->assertSee('Départemental fictif'); // la saison ne filtre que les passées
        $this->get(route('competitions.index', ['vue' => 'passees', 'niveau' => 'regional']))
            ->assertRedirect(route('competitions.index', ['niveau' => 'regional']) . '#passees');
    }

    public function test_prenoms_et_courses_des_engages_sur_les_cartes(): void
    {
        $visible = $this->competition('Meeting visible fictif', 10);
        $visible->update(['entries_visible' => true]);
        $cache = $this->competition('Meeting caché fictif', 12);
        $nl = \App\Models\SwimEvent::updateOrCreate(['code' => '50-nl'], ['stroke' => 'nl', 'distance' => 50, 'is_relay' => false, 'label' => '50 NL', 'sort_order' => 1, 'is_active' => true]);
        $dos = \App\Models\SwimEvent::updateOrCreate(['code' => '100-dos'], ['stroke' => 'dos', 'distance' => 100, 'is_relay' => false, 'label' => '100 Dos', 'sort_order' => 2, 'is_active' => true]);

        $engage = function (Competition $c, string $first, string $last, string $status, array $events) {
            $s = \App\Models\PlanningSwimmer::firstOrCreate(['first_name' => $first, 'last_name' => $last], ['birth_year' => 2014, 'gender' => 'F', 'is_active' => true]);
            $a = \App\Models\CompetitionAttendance::create(['competition_id' => $c->id, 'planning_swimmer_id' => $s->id, 'status' => $status]);
            foreach ($events as $e) {
                \App\Models\CompetitionEntry::create(['competition_attendance_id' => $a->id, 'swim_event_id' => $e->id]);
            }
        };
        $engage($visible, 'Zoé', 'Fictif', 'confirme', [$dos, $nl]);
        $engage($visible, 'Léa', 'Exemple', 'convoque', [$nl]);
        $engage($visible, 'Léa', 'Autre', 'confirme', []);
        $engage($visible, 'Absent', 'Fictif', 'absent', [$nl]);
        $engage($cache, 'Caché', 'Fictif', 'confirme', [$nl]);

        $this->get(route('competitions.index'))->assertOk()
            ->assertSeeInOrder(['Meeting visible fictif', '3 nageurs engagés', 'Léa A.', 'Léa E.', '50 NL', 'Zoé', '50 NL · 100 Dos', 'Meeting caché fictif'])
            ->assertDontSee('Fictif</strong>', false)->assertDontSee('Absent')->assertDontSee('Caché');
    }

    public function test_prenoms_des_engages_devant_chaque_epreuve_du_programme_pour_les_membres(): void
    {
        $c = $this->competition('Meeting programme fictif', 10);
        $c->update(['entries_visible' => true]);
        $nl = \App\Models\SwimEvent::updateOrCreate(['code' => '50-nl'], ['stroke' => 'nl', 'distance' => 50, 'is_relay' => false, 'label' => '50 NL', 'sort_order' => 1, 'is_active' => true]);
        $dos = \App\Models\SwimEvent::updateOrCreate(['code' => '100-dos'], ['stroke' => 'dos', 'distance' => 100, 'is_relay' => false, 'label' => '100 Dos', 'sort_order' => 2, 'is_active' => true]);
        $session = \App\Models\CompetitionSession::create(['competition_id' => $c->id, 'day' => $c->starts_on, 'label' => 'Réunion 1', 'sort_order' => 1]);
        $ligne = fn ($e, $g, $r, $o) => \App\Models\CompetitionEvent::create(['competition_session_id' => $session->id, 'swim_event_id' => $e->id, 'gender' => $g, 'round' => $r, 'sort_order' => $o]);
        $nlDames = $ligne($nl, 'F', 'series', 1);
        $nlMessieurs = $ligne($nl, 'M', 'series', 2);
        $dosDames = $ligne($dos, 'F', 'series', 3);
        $finale = $ligne($nl, 'F', 'finale-a', 4);

        $engage = function (string $first, string $last, string $gender, string $status, array $events) use ($c) {
            $s = \App\Models\PlanningSwimmer::create(['first_name' => $first, 'last_name' => $last, 'birth_year' => 2014, 'gender' => $gender, 'is_active' => true]);
            $a = \App\Models\CompetitionAttendance::create(['competition_id' => $c->id, 'planning_swimmer_id' => $s->id, 'status' => $status]);
            foreach ($events as $e) {
                \App\Models\CompetitionEntry::create(['competition_attendance_id' => $a->id, 'swim_event_id' => $e->id]);
            }
        };
        $engage('Zoé', 'Fictif', 'F', 'confirme', [$nl, $dos]);
        $engage('Léa', 'Exemple', 'F', 'convoque', [$nl]);
        $engage('Léa', 'Autre', 'F', 'confirme', [$nl]);
        $engage('Hugo', 'Fictif', 'M', 'confirme', [$nl]);
        $engage('Absente', 'Fictif', 'F', 'absent', [$nl]);

        $role = \App\Models\Role::firstOrCreate(['slug' => 'user'], ['name' => 'Adhérent', 'display_name' => 'user', 'level' => 0]);
        $membre = \App\Models\User::create(['name' => 'Parent Fictif', 'first_name' => 'Parent', 'last_name' => 'Fictif', 'email' => 'parent@example.test',
            'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);

        // Membre connecté : prénoms devant chaque épreuve (séries), Dames / Messieurs séparés, homonymes avec l'initiale
        $html = $this->actingAs($membre)->get(route('competitions.show', $c))->assertOk()
            ->assertSeeInOrder(['50 NL Dames', 'Léa A., Léa E., Zoé', '50 NL Messieurs', 'Hugo', '100 Dos Dames', 'Zoé', 'Finale A'], false)
            ->assertDontSee('Absente')->getContent();
        $this->assertSame(3, substr_count($html, 'class="competition-event-swimmers"'));

        // Visiteur non connecté, ou compte visiteur : rien dans le programme
        auth()->logout();
        $this->get(route('competitions.show', $c))->assertOk()->assertSee('50 NL Dames')->assertDontSee('class="competition-event-swimmers"', false);
        $visiteur = \App\Models\User::create(['name' => 'Visiteur Fictif', 'email' => 'visiteur@example.test', 'password' => bcrypt('secret-password'), 'status' => 'active',
            'role_id' => \App\Models\Role::firstOrCreate(['slug' => 'visitor'], ['name' => 'Visiteur', 'display_name' => 'visitor', 'level' => 0])->id]);
        $this->actingAs($visiteur)->get(route('competitions.show', $c))->assertDontSee('class="competition-event-swimmers"', false);

        // Engagements non publiés par l'admin : rien non plus
        $c->update(['entries_visible' => false]);
        $this->actingAs($membre)->get(route('competitions.show', $c))->assertOk()->assertDontSee('class="competition-event-swimmers"', false);
        $this->assertNotNull($finale);
    }
}
