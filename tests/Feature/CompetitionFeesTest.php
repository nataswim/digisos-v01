<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\Competition;
use App\Models\CompetitionAttendance;
use App\Models\CompetitionEntry;
use App\Models\CompetitionEvent;
use App\Models\CompetitionSession;
use App\Models\Membership;
use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\SwimEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Frais et bilan d'une compétition : tarif par épreuve (nageurs présents seulement), relais à part par équipe,
 * réunions, officiels, parents accompagnateurs, notes, facturé / payé ; fiche dans l'espace Comité directeur,
 * PDF et CSV ; droits. Données fictives.
 * Lancer : php artisan test --filter=CompetitionFeesTest
 */
class CompetitionFeesTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
    }

    private function account(string $role, string $first): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    private function competition(): Competition
    {
        $start = (int) substr(Membership::currentSeason(), 0, 4);
        $c = Competition::create(['title' => 'Meeting fictif', 'level' => 'departemental', 'kind' => 'individuel', 'category' => 'extra',
            'starts_on' => "{$start}-11-15", 'ends_on' => "{$start}-11-16", 'venue' => 'Piscine', 'city' => 'Villefictive', 'pool_length' => 25, 'is_published' => true]);
        $ev = fn ($code, $label, $order, $relay = false) => SwimEvent::updateOrCreate(['code' => $code],
            ['stroke' => 'nl', 'distance' => 50, 'is_relay' => $relay, 'label' => $label, 'sort_order' => $order, 'is_active' => true]);
        $nl = $ev('50-nl', '50 NL', 1);
        $dos = $ev('100-dos', '100 Dos', 2);
        $relais = $ev('4x50-nl', '4×50 NL', 20, true);
        $s1 = CompetitionSession::create(['competition_id' => $c->id, 'day' => $c->starts_on, 'label' => 'Réunion 1', 'sort_order' => 1]);
        CompetitionSession::create(['competition_id' => $c->id, 'day' => $c->ends_on, 'label' => 'Réunion 2', 'sort_order' => 2]);
        CompetitionEvent::create(['competition_session_id' => $s1->id, 'swim_event_id' => $nl->id, 'gender' => 'F', 'round' => 'series', 'sort_order' => 1]);
        CompetitionEvent::create(['competition_session_id' => $s1->id, 'swim_event_id' => $relais->id, 'gender' => 'F', 'round' => 'series', 'sort_order' => 2]);
        CompetitionEvent::create(['competition_session_id' => $s1->id, 'swim_event_id' => $relais->id, 'gender' => 'M', 'round' => 'series', 'sort_order' => 3]);

        foreach ([['Zoé', 'confirme', [$nl, $dos]], ['Léa', 'confirme', [$nl]], ['Hugo', 'absent', [$nl, $dos]], ['Tom', 'convoque', [$nl]]] as [$first, $status, $events]) {
            $s = PlanningSwimmer::create(['first_name' => $first, 'last_name' => 'Fictif', 'birth_year' => 2012, 'gender' => 'F', 'is_active' => true]);
            $a = CompetitionAttendance::create(['competition_id' => $c->id, 'planning_swimmer_id' => $s->id, 'status' => $status]);
            foreach ($events as $e) {
                CompetitionEntry::create(['competition_attendance_id' => $a->id, 'swim_event_id' => $e->id]);
            }
        }
        $c->staff()->createMany([
            ['name' => 'Officiel Un', 'role' => 'officiel', 'sort_order' => 1],
            ['name' => 'Officiel Deux', 'role' => 'officiel', 'sort_order' => 2],
            ['name' => 'Parent Accompagnateur', 'role' => 'parent', 'sort_order' => 3],
            ['name' => 'Coach Fictif', 'role' => 'entraineur', 'sort_order' => 4],
        ]);

        return $c;
    }

    public function test_frais_par_epreuve_relais_a_part_et_bilan_au_comite(): void
    {
        $c = $this->competition();
        $admin = $this->account('admin', 'Admin');
        $relais = SwimEvent::where('code', '4x50-nl')->first();

        // Page admin : tarifs à 0 par défaut, relais du programme proposés
        $this->actingAs($admin)->get(route('admin.competitions.index', ['vue' => 'passees']))->assertSee(route('admin.competitions.fees.edit', $c), false);
        $this->get(route('admin.competitions.fees.edit', $c))->assertOk()
            ->assertSee('Frais et bilan')->assertSee('4×50 NL Dames')->assertSee('4×50 NL Messieurs')
            ->assertSee('name="fee_event" class="form-control" value="0"', false);

        $this->put(route('admin.competitions.fees.update', $c), [
            'fee_event' => '5', 'fee_relay' => '8,50', 'invoiced' => '30', 'report_notes' => "Très bonne ambiance.\nPenser aux bonnets.",
            'relays' => [
                ['swim_event_id' => $relais->id, 'gender' => 'F', 'teams' => 2],
                ['swim_event_id' => $relais->id, 'gender' => 'M', 'teams' => 0],
            ],
        ])->assertRedirect(route('admin.competitions.fees.edit', $c))->assertSessionHas('success');
        $c->refresh();
        $this->assertSame([500, 850, 3000], [$c->fee_event_cents, $c->fee_relay_cents, $c->invoiced_cents]);
        $this->assertSame(1, $c->relayTeams()->count());

        // Bilan : présents seulement (Zoé 2 × 5 = 10 €, Léa 1 × 5 = 5 €), relais 2 × 8,50 = 17 €, total 32 €
        $this->get(route('admin.competitions.fees.edit', $c))->assertOk()
            ->assertSeeInOrder(['FICTIF Léa', '50 NL', '5,00 €', 'FICTIF Zoé', '50 NL · 100 Dos', '10,00 €', 'Sous-total nageurs', '15,00 €'])
            ->assertSeeInOrder(['4×50 NL Dames', '2', '17,00 €', 'Sous-total relais', '17,00 €'])
            ->assertSee('32,00 €')->assertSee('Facturé par l\'organisateur', false)->assertSee('À payer')
            ->assertDontSee('FICTIF Hugo')->assertDontSee('FICTIF Tom');

        // Comité directeur : fiche avec réunions, frais détaillés, officiels, parents, notes ; récapitulatif de la saison
        $membre = $this->account('user', 'Tresorier');
        CommitteeMember::create(['user_id' => $membre->id, 'function' => 'tresorier']);
        $season = $c->season;
        $this->actingAs($membre)->get(route('committee.swimmers', ['saison' => $season]))->assertOk()
            ->assertSee('Frais de la saison')->assertSee('32,00 €')->assertSee('Extra · 1 · 32,00 €')
            ->assertSee('2 réunion(s)')->assertSee('FICTIF Zoé')->assertSee('4×50 NL Dames')
            ->assertSeeInOrder(['Officiels (2)', 'Officiel Un', 'Officiel Deux', 'Parents accompagnateurs (1)', 'Parent Accompagnateur'])
            ->assertSee('Penser aux bonnets.')->assertSee('Reste à payer')
            ->assertSee(route('committee.swimmers.pdf', $c), false)->assertDontSee(route('admin.competitions.fees.edit', $c), false);

        // Les nageurs avec le plus de frais (engagements individuels) : Zoé (2 épreuves) avant Léa ; Hugo absent exclu
        $this->get(route('committee.swimmers', ['saison' => $season]))
            ->assertSee('nageurs avec le plus de frais de compétition')
            ->assertSeeInOrder(['nageurs avec le plus de frais', 'FICTIF Zoé', '10,00 €', 'FICTIF Léa', '5,00 €']);
        $this->assertSame(['FICTIF Zoé', 'FICTIF Léa'], \App\Services\CommitteeReport::topCost(app(\App\Services\CommitteeReport::class)->swimmers($season)['reports'])->pluck('name')->all());

        // Dépenses du club : frais d'engagement de la saison et lien vers « Nageurs par compétition »
        $this->get(route('committee.spending.index', ['saison' => $season]))->assertOk()
            ->assertSee("Frais d'engagement en compétition", false)->assertSee('32,00 €')->assertSee('Relais : 17,00 €')
            ->assertSee(route('committee.swimmers', ['saison' => $season]), false);

        // Tableau de bord : plus d'onglets des bilans (menu latéral et carte « Bilans » suffisent)
        $this->get(route('committee.dashboard', ['saison' => $season]))->assertOk()->assertDontSee('<nav class="cd-tabs', false)->assertDontSee('cd-nav-btn cd-nav-btn--red', false);
        // 22/12/2026 : plus de menu horizontal sur les pages ; bouton « Accueil · voir plus » vers le tableau de bord
        $this->get(route('committee.sport', ['saison' => $season]))->assertDontSee('<nav class="cd-tabs', false)
            ->assertSee('Accueil · voir plus')->assertSee(route('committee.dashboard', ['saison' => $season]), false);
        $this->get(route('committee.dashboard', ['saison' => $season]))->assertDontSee('Accueil · voir plus');
        $this->get(route('committee.spending.index'))->assertDontSee('<nav class="cw-subnav', false)->assertSee('Accueil · voir plus');

        $pdf = $this->get(route('committee.swimmers.pdf', $c))->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $csv = $this->get(route('committee.swimmers.csv', ['saison' => $season]))->assertOk()->getContent();
        $this->assertStringContainsString('"Meeting fictif";Villefictive;Extra;2;2;3;5,00;15,00;2;8,50;17,00;32,00;30,00;;"Officiel Un, Officiel Deux";"Parent Accompagnateur"', $csv);

        // Payé : plus rien à payer
        $this->actingAs($admin)->put(route('admin.competitions.fees.update', $c), ['fee_event' => '5', 'fee_relay' => '8,50', 'invoiced' => '30', 'fees_paid_on' => '2026-12-01']);
        $this->get(route('committee.swimmers', ['saison' => $season]))->assertSee('Payé le 01/12/2026')->assertSee('Modifier les frais');

        // Droits : coach et adhérent hors comité refusés ; montant invalide refusé
        $this->put(route('admin.competitions.fees.update', $c), ['fee_event' => 'cinq'])->assertSessionHasErrors('fee_event');
        $this->actingAs($this->account('coach', 'Coach'))->get(route('admin.competitions.fees.edit', $c))->assertForbidden();
        $this->actingAs($this->account('user', 'Parent'))->get(route('committee.swimmers', ['saison' => $season]))->assertForbidden();
        $this->get(route('committee.swimmers.pdf', $c))->assertForbidden();
    }

    public function test_parent_accompagnateur_cache_au_public(): void
    {
        $c = $this->competition();
        $this->get(route('competitions.show', $c))->assertOk()->assertSee('Officiel Un')->assertDontSee('Parent Accompagnateur');
        $this->actingAs($this->account('coach', 'Coach'))->get(route('competitions.show', $c))->assertSee('Parent Accompagnateur')->assertSee('Parent accompagnateur');
    }
}
