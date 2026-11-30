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
}
