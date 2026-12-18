<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionAttendance;
use App\Models\CompetitionResult;
use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\SwimPerformance;
use App\Models\User;
use App\Services\LiveFfnResultParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Résultats du club à une compétition (import liveFFN). Données fictives uniquement.
 * Lancer : php artisan test --filter=CompetitionResultsTest
 */
class CompetitionResultsTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private const PAGE = "CLUB FICTIF\nCode de la structure : 00000000000 - Région : FICTIVE\nRésultats des relais\n"
        . "---\t[4x50 4 Nages Mixtes Séries](https://www.liveffn.com/cgi-bin/resultats.php?competition=1&langue=fra&go=epreuve&epreuve=37)\t\t[DSQ](https://www.liveffn.com/cgi-bin/resultats.php#)\t\t---\t\n"
        . "FICTIF Léo (2010) FRA\n"
        . "1er\t[50 Papillon Messieurs Séries](https://www.liveffn.com/cgi-bin/resultats.php?competition=1&langue=fra&go=epreuve&epreuve=81)\t\t00:30.63\t\t902 pts\t\n"
        . "4e\t[100 4 Nages Messieurs Séries](https://www.liveffn.com/cgi-bin/resultats.php?competition=1&langue=fra&go=epreuve&epreuve=90)\t\t[01:15.05](https://www.liveffn.com/cgi-bin/resultats.php#)\t\t790 pts\t\n"
        . "---\t[4x50 4 Nages Mixtes Séries](https://www.liveffn.com/cgi-bin/resultats.php?competition=1&langue=fra&go=epreuve&epreuve=37)\t[1er relayeur]\t[DSQ](https://www.liveffn.com/cgi-bin/resultats.php#)\t\t---\t\n"
        . "INCONNU Paul (1990) FRA\n"
        . "---\t[50 Dos Messieurs Séries](https://www.liveffn.com/cgi-bin/resultats.php?competition=1&langue=fra&go=epreuve&epreuve=61)\t\tDSQ\t\t---\t\n";

    private function account(string $role): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "Compte{$this->n} Fictif", 'first_name' => "Compte{$this->n}", 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    private function setUpCompetition(): array
    {
        $c = Competition::create(['title' => 'Meeting fictif', 'level' => 'departemental', 'kind' => 'individuel', 'starts_on' => '2026-12-05',
            'ends_on' => '2026-12-06', 'venue' => 'Piscine fictive', 'city' => 'Villefictive', 'pool_length' => 25, 'is_published' => true]);
        $leo = PlanningSwimmer::create(['first_name' => 'Léo', 'last_name' => 'Fictif', 'birth_year' => 2010, 'gender' => 'M', 'is_active' => true]);
        CompetitionAttendance::create(['competition_id' => $c->id, 'planning_swimmer_id' => $leo->id, 'status' => 'confirme']);
        // Meilleur temps connu avant la compétition : 31.00 au 50 Pap, 1:14.00 au 100 4N
        SwimPerformance::create(['planning_swimmer_id' => $leo->id, 'context' => 'meeting', 'performed_on' => '2026-10-10', 'pool' => 25, 'event' => '50 Pap', 'round' => 'serie', 'time_cs' => 3100, 'status' => 'valid']);
        SwimPerformance::create(['planning_swimmer_id' => $leo->id, 'context' => 'meeting', 'performed_on' => '2026-10-10', 'pool' => 25, 'event' => '100 4N', 'round' => 'serie', 'time_cs' => 7400, 'status' => 'valid']);

        return [$c, $leo];
    }

    public function test_lecture_de_la_page_liveffn(): void
    {
        $p = (new LiveFfnResultParser())->parse(self::PAGE);
        $this->assertCount(1, $p['relays']);
        $this->assertSame('dsq', $p['relays'][0]['status']);
        $this->assertCount(2, $p['swimmers']);
        $this->assertSame(['FICTIF', 'Léo', 2010], [$p['swimmers'][0]['last_name'], $p['swimmers'][0]['first_name'], $p['swimmers'][0]['birth_year']]);
        $r = $p['swimmers'][0]['results'];
        $this->assertSame(['50 Pap', 1, 3063, 902, 'valid'], [$r[0]['event'], $r[0]['place'], $r[0]['time_cs'], $r[0]['points'], $r[0]['status']]);
        $this->assertStringContainsString('epreuve=81', $r[0]['event_url']);
        $this->assertSame(['100 4N', 7505], [$r[1]['event'], $r[1]['time_cs']]);
        $this->assertSame([true, '1er relayeur', null], [$r[2]['is_relay'], $r[2]['relay_leg'], $r[2]['event']]);
        $this->assertSame(['finale_a', '1500 NL'], [LiveFfnResultParser::eventInfo('1500 Nage Libre Dames Finale A')['round'], LiveFfnResultParser::eventInfo('1500 Nage Libre Dames Finale A')['event']]);
    }

    public function test_import_par_collage_performances_et_page_publique(): void
    {
        [$c, $leo] = $this->setUpCompetition();
        $coach = $this->account('coach');

        // Aperçu : rien n'est enregistré, Léo est reconnu, Paul ne l'est pas
        $this->actingAs($coach)->get(route('coach.competitions.results.show', $c))->assertOk()->assertSee('Récupérer depuis liveFFN');
        $this->post(route('coach.competitions.results.preview', $c), ['source' => 'text', 'text' => self::PAGE])->assertOk()
            ->assertSee('Aperçu')->assertSee('FICTIF Léo (2010)')->assertSee('INCONNU Paul (1990)')
            ->assertSee('<option value="' . $leo->id . '" selected', false);
        $this->assertSame(0, CompetitionResult::count());

        // Enregistrement
        $this->post(route('coach.competitions.results.preview', $c), ['text' => self::PAGE, 'url' => 'https://www.liveffn.com/cgi-bin/resultats.php?competition=1&go=detail&action=structure&structure=1', 'confirm' => 1, 'assign' => [0 => $leo->id, 1 => '']])
            ->assertRedirect(route('coach.competitions.results.show', $c));
        $this->assertSame(5, CompetitionResult::count());
        $perfs = SwimPerformance::where('note', 'Résultats liveFFN')->get();
        $this->assertSame(['100 4N', '50 Pap'], $perfs->pluck('event')->sort()->values()->all()); // relais et nageur non rattaché : pas de performance
        $this->assertSame([$c->id, '2026-12-05', 25], [$perfs->first()->competition_id, $perfs->first()->performed_on->toDateString(), $perfs->first()->pool]);

        \Illuminate\Support\Facades\Auth::logout();
        // Page publique : « Prénom N. » sans connexion, nom complet connecté ; record perso au 50 Pap seulement
        $html = $this->get(route('competitions.show', $c))->assertOk()
            ->assertSee('Résultats du club')->assertSee('Léo F.')->assertDontSee('Léo FICTIF')->assertSee('connectez-vous')
            ->assertSee('Tous les résultats sur liveFFN')->assertSee('epreuve=81', false)
            ->getContent();
        $this->assertSame(1, substr_count($html, 'class="cr-rp"'));
        $this->assertStringContainsString('−0,37 s', $html);
        $this->actingAs($this->account('user'))->get(route('competitions.show', $c))->assertSee('Léo FICTIF')->assertSee('Paul INCONNU')
            ->assertSee('Léo FICTIF (1er relayeur)');

        // Badge « Résultats » sur le calendrier (compétition passée)
        $this->get(route('competitions.index'))->assertSee('cal-card-results', false);

        // Nouvel import : remplace, sans doublon
        $this->actingAs($coach)->post(route('coach.competitions.results.preview', $c), ['text' => self::PAGE, 'confirm' => 1, 'assign' => [0 => $leo->id, 1 => '']]);
        $this->assertSame(5, CompetitionResult::count());
        $this->assertSame(2, SwimPerformance::where('note', 'Résultats liveFFN')->count());

        // Suppression : les temps de l'import partent, les temps saisis à la main restent
        $this->delete(route('coach.competitions.results.destroy', $c))->assertRedirect();
        $this->assertSame([0, 0, 2], [CompetitionResult::count(), SwimPerformance::where('note', 'Résultats liveFFN')->count(), SwimPerformance::count()]);
        $this->get(route('competitions.show', $c))->assertDontSee('Résultats du club');
    }

    public function test_recuperation_depuis_le_lien_liveffn_et_droits(): void
    {
        [$c] = $this->setUpCompetition();
        $url = 'https://www.liveffn.com/cgi-bin/resultats.php?competition=1&langue=fra&go=detail&action=structure&structure=1';
        Http::fake(['www.liveffn.com/*' => Http::response('<html><body><h3>Résultats des relais</h3><table>'
            . '<tr><td colspan="5">FICTIF Léo (2010) FRA</td></tr>'
            . '<tr><td>1er</td><td><a href="resultats.php?competition=1&langue=fra&go=epreuve&epreuve=81">50 Papillon Messieurs Séries</a></td><td></td><td>00:30.63</td><td>902 pts</td></tr>'
            . '</table></body></html>', 200, ['Content-Type' => 'text/html; charset=utf-8'])]);

        $admin = $this->account('admin');
        $this->actingAs($admin)->post(route('admin.competitions.results.preview', $c), ['source' => 'url', 'url' => $url])->assertOk()
            ->assertSee('FICTIF Léo (2010)')->assertSee('50 Papillon Messieurs Séries');
        $this->post(route('admin.competitions.results.preview', $c), ['source' => 'url', 'url' => 'https://exemple.test/page'])->assertSessionHasErrors('url');

        // Éditeur et adhérent : refusés
        $this->actingAs($this->account('editor'))->get(route('editor.competitions.results.show', $c))->assertForbidden();
        $this->actingAs($this->account('user'))->get(route('admin.competitions.results.show', $c))->assertForbidden();
    }
}
