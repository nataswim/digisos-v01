<?php

namespace Tests\Feature;

use App\Models\SwimRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Page « Records battus cette saison » et nouveau style des pages ranking / records / compétitions / grilles.
 * Données fictives. Lancer : php artisan test --filter=RecordsBeatenTest
 */
class RecordsBeatenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00')); // saison FFN 2026-2027
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function record(string $sex, int $pool, string $event, string $cat, int $cs, string $who, string $date): SwimRecord
    {
        return SwimRecord::create(['level' => 'club', 'pool' => $pool, 'category' => $cat, 'sex' => $sex, 'event' => $event, 'time_cs' => $cs,
            'swimmers' => $who, 'record_date' => $date, 'location' => 'Villefictive', 'club' => 'CNBB']);
    }

    public function test_records_battus_cette_saison(): void
    {
        // Battu cette saison (ancien record de 2020)
        $this->record('F', 25, '50 NL', 'all', 3000, 'ANCIENNE Fictive (2004)', '2020-05-01')
            ->update(['time_cs' => 2950, 'swimmers' => 'FICTIVE Léa (2009)', 'record_date' => '2026-11-15', 'location' => 'Niort fictif']);
        // Nouveau record (aucun avant)
        $this->record('M', 25, '100 Dos', '15', 7000, 'EXEMPLE Zoé (2011)', '2026-10-10');
        // Battu deux fois dans la saison
        $this->record('F', 50, '200 NL', 'all', 14000, 'FICTIVE Léa (2009)', '2026-10-01')
            ->update(['time_cs' => 13800, 'record_date' => '2026-12-01']);
        // Record ancien : pas dans la saison
        $this->record('M', 50, '50 Pap', 'all', 2800, 'VIEUX Record (1990)', '2015-03-01');

        $this->get(route('records.beaten'))->assertOk()
            ->assertSee('Records battus cette saison')->assertSee('Records du club · saison 2026-2027')
            ->assertSeeInOrder(['4', 'records établis', '2', 'records battus', '2', 'nouveaux records'], false)
            ->assertSeeText('FICTIVE Léa (2009)')->assertSee('29.50')->assertSee('30.00')->assertSee('−0.50')
            ->assertSee('Nouveau')->assertSee('Battu')->assertSee('amélioré depuis')->assertDontSee('VIEUX')
            ->assertSee('cd-hero', false)->assertDontSee('<video', false);

        $this->get(route('records.beaten', ['sexe' => 'M']))->assertOk()->assertSee('1:10.00')->assertDontSee('29.50');
        $this->get(route('records.beaten', ['bassin' => 50]))->assertOk()->assertSee('2:18.00')->assertDontSee('1:10.00');
        $this->get(route('records.beaten', ['saison' => '2019-2020']))->assertOk()->assertSee('Records battus en 2019-2020')->assertSee('30.00');

        // Page des records : bouton avec le nombre, onglets, tableau au nouveau style
        $this->get(route('records.index'))->assertOk()->assertSee(route('records.beaten'), false)
            ->assertSee('Records battus cette saison')->assertSee('data-ea-tabs', false)->assertSee('club-data.css', false)
            ->assertSee('ea-subsection-title', false);
        $this->get('/sitemap.xml');
    }

    public function test_titres_courts_sans_video(): void
    {
        foreach ([route('records.index'), route('club-rankings.index'), route('competitions.index'), route('qualifications.index')] as $url) {
            $this->get($url)->assertOk()->assertDontSee('<video', false)->assertSee('club-data.css', false);
        }
    }
}
