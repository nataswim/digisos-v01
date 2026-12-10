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

    private function account(string $role, string $first): \App\Models\User
    {
        $r = \App\Models\Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);

        return \App\Models\User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => mb_strtolower($first) . '@example.test', 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
    }

    public function test_seules_les_familles_des_engages_et_l_encadrement_voient_les_engages_et_les_infos_pratiques(): void
    {
        $c = $this->competition('Meeting programme fictif', 10);
        $c->update(['meeting_point' => 'Parking fictif de la piscine']);
        $autre = $this->competition('Meeting sans nous', 12);
        $nl = \App\Models\SwimEvent::updateOrCreate(['code' => '50-nl'], ['stroke' => 'nl', 'distance' => 50, 'is_relay' => false, 'label' => '50 NL', 'sort_order' => 1, 'is_active' => true]);
        $dos = \App\Models\SwimEvent::updateOrCreate(['code' => '100-dos'], ['stroke' => 'dos', 'distance' => 100, 'is_relay' => false, 'label' => '100 Dos', 'sort_order' => 2, 'is_active' => true]);
        $session = \App\Models\CompetitionSession::create(['competition_id' => $c->id, 'day' => $c->starts_on, 'label' => 'Réunion 1', 'sort_order' => 1]);
        $ligne = fn ($e, $g, $r, $o) => \App\Models\CompetitionEvent::create(['competition_session_id' => $session->id, 'swim_event_id' => $e->id, 'gender' => $g, 'round' => $r, 'sort_order' => $o]);
        $ligne($nl, 'F', 'series', 1);
        $ligne($nl, 'M', 'series', 2);
        $ligne($dos, 'F', 'series', 3);
        $ligne($nl, 'F', 'finale-a', 4);

        $engage = function (Competition $comp, string $first, string $last, string $gender, string $status, array $events, ?\App\Models\User $famille = null) {
            $s = \App\Models\PlanningSwimmer::firstOrCreate(['first_name' => $first, 'last_name' => $last], ['birth_year' => 2014, 'gender' => $gender, 'is_active' => true]);
            if ($famille) {
                $s->linkAccount($famille, 'Mère');
            }
            $a = \App\Models\CompetitionAttendance::create(['competition_id' => $comp->id, 'planning_swimmer_id' => $s->id, 'status' => $status]);
            foreach ($events as $e) {
                \App\Models\CompetitionEntry::create(['competition_attendance_id' => $a->id, 'swim_event_id' => $e->id]);
            }
        };
        $parentZoe = $this->account('user', 'Parentzoe');
        $parentAbsente = $this->account('user', 'Parentabsente');
        $nonConcerne = $this->account('user', 'Autreparent');
        $coach = $this->account('coach', 'Coach');
        $engage($c, 'Zoé', 'Fictif', 'F', 'confirme', [$nl, $dos], $parentZoe);
        $engage($c, 'Léa', 'Exemple', 'F', 'convoque', [$nl]);
        $engage($c, 'Léa', 'Autre', 'F', 'confirme', [$nl]);
        $engage($c, 'Hugo', 'Fictif', 'M', 'confirme', [$nl]);
        $engage($c, 'Absente', 'Fictif', 'F', 'absent', [$nl], $parentAbsente);
        $engage($autre, 'Hugo', 'Fictif', 'M', 'confirme', [$nl]);

        // Public, membre sans nageur convoqué, famille dont le nageur est absent : informations publiques seulement
        $public = function () use ($c) {
            $this->get(route('competitions.show', $c))->assertOk()->assertSee('50 NL Dames')
                ->assertDontSee('Nageurs du club engagés')->assertDontSee('class="competition-event-swimmers"', false)
                ->assertDontSee('Zoé')->assertDontSee('Hugo')->assertDontSee('Parking fictif')
                ->assertSee('réservées aux familles des nageurs engagés');
            $this->get(route('competitions.index'))->assertOk()->assertDontSee('nageurs engagés')->assertDontSee('Zoé');
        };
        $public();
        $this->actingAs($nonConcerne);
        $public();
        $this->actingAs($parentAbsente);
        $public();

        // Famille d'un nageur engagé : liste complète, prénoms dans le programme, informations pratiques, carte du calendrier
        $html = $this->actingAs($parentZoe)->get(route('competitions.show', $c))->assertOk()
            ->assertSee('Nageurs du club engagés')->assertSee('Zoé FICTIF')->assertSee('Léa EXEMPLE')->assertSee('Parking fictif de la piscine')
            ->assertSeeInOrder(['50 NL Dames', 'Léa A., Léa E., Zoé', '50 NL Messieurs', 'Hugo', '100 Dos Dames', 'Zoé', 'Finale A'], false)
            ->assertDontSee('Absente')->getContent();
        $this->assertSame(3, substr_count($html, 'class="competition-event-swimmers"'));
        $this->get(route('competitions.index'))->assertOk()
            ->assertSeeInOrder(['Meeting programme fictif', '4 nageurs engagés', 'Hugo', 'Léa A.', 'Léa E.', 'Zoé', '50 NL · 100 Dos', 'Meeting sans nous'])
            ->assertDontSee('1 nageur engagé');

        // Encadrement : tout, sur toutes les compétitions
        $this->actingAs($coach)->get(route('competitions.show', $c))->assertSee('Nageurs du club engagés')->assertSee('Parking fictif');
        $this->get(route('competitions.index'))->assertSee('4 nageurs engagés')->assertSee('1 nageur engagé');
    }
}
