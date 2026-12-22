<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\CommitteeView;
use App\Models\Competition;
use App\Models\CompetitionAttendance;
use App\Models\Member;
use App\Models\Membership;
use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Espace comité directeur : accès donné par l'admin, bilans chiffrés sans nom ni finances,
 * liste des compétitions (présents, absents, sans réponse), adhérents ayant un compte. Données fictives.
 * Lancer : php artisan test --filter=CommitteeSpaceTest
 */
class CommitteeSpaceTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private string $season;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->season = Membership::currentSeason();
    }

    private function account(string $role, string $first = 'Compte'): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    /** Deux adhérents fictifs de la saison, dont un avec un compte rattaché ; une compétition avec 3 convocations. */
    private function data(): void
    {
        $parent = $this->account('user', 'Parent');
        $nageur = PlanningSwimmer::create(['first_name' => 'Zoé', 'last_name' => 'Fictif', 'birth_year' => 2014, 'gender' => 'F', 'is_active' => true]);
        $nageur->linkAccount($parent, 'Mère');
        $a = Member::create(['last_name' => 'Fictif', 'first_name' => 'Zoé', 'birth_date' => '2014-03-01', 'gender' => 'F', 'city' => 'Bressuire', 'planning_swimmer_id' => $nageur->id]);
        $b = Member::create(['last_name' => 'Exemple', 'first_name' => 'Marc', 'birth_date' => '1980-05-01', 'gender' => 'M', 'city' => 'Villefictive']);
        foreach ([$a, $b] as $m) {
            Membership::create(['member_id' => $m->id, 'season' => $this->season, 'situation' => 'nouveau', 'status' => 'complet',
                'price_cents' => 15000, 'discount_cents' => 0, 'amount_cents' => 15000, 'file_complete' => false]);
        }

        $start = (int) substr($this->season, 0, 4);
        $c = Competition::create(['title' => 'Meeting fictif', 'level' => 'departemental', 'kind' => 'individuel',
            'starts_on' => "{$start}-11-15", 'ends_on' => "{$start}-11-15", 'venue' => 'Piscine', 'city' => 'Villefictive', 'pool_length' => 25, 'is_published' => true]);
        foreach (['confirme', 'absent', 'convoque'] as $i => $status) {
            $s = PlanningSwimmer::create(['first_name' => "Nageur{$i}", 'last_name' => 'Fictif', 'birth_year' => 2012, 'gender' => 'M', 'is_active' => true]);
            CompetitionAttendance::create(['competition_id' => $c->id, 'planning_swimmer_id' => $s->id, 'status' => $status]);
        }
    }

    public function test_l_acces_est_donne_par_l_admin_quel_que_soit_le_role(): void
    {
        $admin = $this->account('admin');
        $visiteur = $this->account('visitor', 'Visiteur');
        $adherent = $this->account('user', 'Adherent');

        $this->get('/comite-directeur')->assertRedirect('/login');
        foreach ([$visiteur, $adherent, $this->account('coach'), $this->account('editor')] as $u) {
            $this->actingAs($u)->get('/comite-directeur')->assertForbidden();
        }
        // Seul l'admin gère les accès
        $this->actingAs($adherent)->get('/admin/comite-directeur')->assertForbidden();
        $this->actingAs($admin)->get('/comite-directeur')->assertOk();

        $this->actingAs($admin)->get(route('admin.committee.index'))->assertOk()->assertSee('Membres ayant accès');
        $this->post(route('admin.committee.store'), ['email' => $visiteur->email, 'function' => 'tresorier'])->assertSessionHas('success');
        $this->post(route('admin.committee.store'), ['email' => 'inconnu@example.test', 'function' => 'membre'])->assertSessionHas('error');
        $this->assertSame(1, CommitteeMember::count());

        // Le visiteur, sans changer de rôle, voit l'espace et le lien dans son menu
        $this->actingAs($visiteur)->get(route('visitor.dashboard'))->assertSee(route('committee.dashboard'), false);
        $this->get('/comite-directeur')->assertOk()->assertSee('Trésorier·e');
        foreach (['members', 'sport', 'swimmers', 'attendance', 'club'] as $page) {
            $this->get(route('committee.' . $page))->assertOk();
        }
        $this->get('/admin/comite-directeur')->assertForbidden();
        $this->assertSame(6, CommitteeView::where('user_id', $visiteur->id)->count());

        // Retrait de l'accès
        $this->actingAs($admin)->delete(route('admin.committee.destroy', CommitteeMember::first()))->assertSessionHas('success');
        $this->actingAs($visiteur)->get('/comite-directeur')->assertForbidden();
    }

    public function test_les_bilans_ne_montrent_que_des_chiffres(): void
    {
        $this->data();
        $membre = $this->account('user', 'Membre');
        CommitteeMember::create(['user_id' => $membre->id, 'function' => 'membre']);
        $this->actingAs($membre);

        // Adhérents : 2 adhérents, 1 avec un compte, aucun nom
        $this->get(route('committee.members', ['saison' => $this->season]))->assertOk()
            ->assertSee('Ayant un compte sur le site')->assertSee('BRESSUIRE')
            ->assertDontSee('Zoé')->assertDontSee('Marc')->assertDontSee('Exemple')->assertDontSee('€');
        $html = $this->get(route('committee.dashboard', ['saison' => $this->season]))->assertOk()
            ->assertSeeInOrder(['Bilans', 'Adhérents et licences', 'Travail du comité', 'Réunions', 'Discussion', 'Liens utiles', 'Classement par saison', 'Site public', 'Voir le site', 'Contenus en ligne sur le site'])
            ->assertDontSee(route('committee.hr.index'), false)
            ->assertSee("Nombre de comptes sur l'application")->assertSee('Sportif / compétition')
            ->assertSee('Bénévoles et encadrement')->assertSee(route('team.index'), false)->assertSee('Partenaires club')
            ->assertSee(route('records.index'), false)->assertSee('Classement par saison')->assertSee(route('club-rankings.index'), false)
            ->assertSee(route('ebook.index'), false)->assertDontSee('Zoé')->assertDontSee('150')->getContent();
        // Carte « Documents, factures, devis… » (trésorerie du comité) ; toujours aucun montant d'adhésion
        $this->assertStringContainsString('Documents, factures, devis', $html);
        $this->assertStringContainsString(route('committee.treasury.quotes.index'), $html);
        $this->assertStringNotContainsString('Recettes des adhésions', $html);
        $this->assertStringContainsString(route('competitions.index'), $html);

        // Sportif : compétition avec date, ville, présents, absents, sans réponse — sans noms de nageurs
        $this->get(route('committee.sport', ['saison' => $this->season]))->assertOk()
            ->assertSee('Meeting fictif')->assertSee('Villefictive')
            ->assertSeeInOrder(['Convoqués', 'Présents', 'Absents', 'Sans réponse'])
            ->assertSee(route('committee.swimmers', ['saison' => $this->season]), false)->assertDontSee('Nageur0');

        // Page à part : nageurs de chaque compétition, prénom + initiale du nom
        $this->get(route('committee.swimmers', ['saison' => $this->season]))->assertOk()
            ->assertSee('Nageurs par compétition')->assertSee('cd-tab--red', false)
            ->assertSeeInOrder(['Présents (1)', 'Nageur0 F.', 'Absents (1)', 'Nageur1 F.', 'Sans réponse (1)', 'Nageur2 F.'])
            ->assertDontSee('Nageur0 Fictif');

        // Vie du club : contenus, comptes, liens vers les modules publics
        $this->get(route('committee.club', ['saison' => $this->season]))->assertOk()
            ->assertSee('Articles')->assertSee('Pages')->assertSee('Adhérents ayant un compte')->assertSee(route('records.index'), false);
    }

    public function test_les_chiffres_des_competitions_sont_justes(): void
    {
        $this->data();
        $data = app(\App\Services\CommitteeReport::class)->sport($this->season);
        $c = $data['competitions']->first();

        $this->assertSame([3, 1, 1, 1], [$c->convoques, $c->presents, $c->absents, $c->sans_reponse]);
        $this->assertSame(3, $data['totals']['swimmers']);

        $members = app(\App\Services\CommitteeReport::class)->members($this->season);
        $this->assertSame([2, 1, 1, 2], [$members['total'], $members['withAccount']['with'], $members['minors'], $members['fileIncomplete']]);
        $this->assertSame(1, $members['local']);
    }

    public function test_bouton_espace_comite_dans_l_espace_adherent(): void
    {
        $adherent = $this->account('user', 'Adherent');
        $this->actingAs($adherent)->get(route('user.dashboard'))->assertOk()->assertDontSee('Vous êtes bénévole au comité directeur');

        CommitteeMember::create(['user_id' => $adherent->id, 'function' => 'tresorier']);
        $this->get(route('user.dashboard'))->assertOk()
            ->assertSeeInOrder(['bloc-messages', 'Vous êtes bénévole au comité directeur · Trésorier·e'], false)
            ->assertSee(route('committee.dashboard'), false);

        $visiteur = $this->account('visitor', 'Visiteur');
        CommitteeMember::create(['user_id' => $visiteur->id, 'function' => 'membre']);
        $this->actingAs($visiteur)->get(route('visitor.dashboard'))->assertOk()->assertSee('Vous êtes bénévole au comité directeur');
    }

    public function test_liste_des_adherents_pour_tout_le_comite_sans_coordonnees(): void
    {
        $this->data();
        Member::where('first_name', 'Zoé')->update(['email' => 'famille.zoe@example.test', 'phone1' => '0600000099', 'address' => '1 rue Imaginaire', 'ffn_iuf' => '9000001']);
        \App\Models\FfnLicense::create(['season' => (int) substr($this->season, 5, 4), 'iuf' => '9000001', 'last_name' => 'FICTIF', 'first_name' => 'Zoé',
            'birth_date' => '2014-03-01', 'city' => 'Bressuire', 'license_type' => 'Compétition']);
        $groupe = \App\Models\PlanningGroup::create(['name' => 'Avenirs fictifs', 'slug' => 'avenirs-fictifs', 'section' => 'competition', 'is_active' => true, 'sort_order' => 1]);
        PlanningSwimmer::where('first_name', 'Zoé')->first()->groups()->attach($groupe->id);

        $membre = $this->account('user', 'Secretaire');
        CommitteeMember::create(['user_id' => $membre->id, 'function' => 'secretaire']);

        $this->actingAs($membre)->get(route('committee.dashboard'))->assertSee(route('committee.roster', ['saison' => $this->season]), false);
        $this->get(route('committee.roster', ['saison' => $this->season]))->assertOk()
            ->assertSee('Liste des adhérents')
            ->assertSeeInOrder(['Marc EXEMPLE', '1980', 'Nouveau', 'Complet', '—', 'Non licencié'])
            ->assertSeeInOrder(['Zoé FICTIF', '2014', 'mineur', 'Avenirs fictifs', 'Compétition', 'fa-circle-check', 'Bressuire'])
            ->assertSee('1 · 1', false)
            ->assertDontSee('famille.zoe@example.test')->assertDontSee('0600000099')->assertDontSee('1 rue Imaginaire')
            ->assertDontSee('01/03/2014')->assertDontSee('€')->assertDontSee('150');
        $this->assertTrue(CommitteeView::where('user_id', $membre->id)->where('page', 'roster')->exists());

        // Filtres
        $this->get(route('committee.roster', ['saison' => $this->season, 'licence' => 'non']))->assertSee('Marc EXEMPLE')->assertDontSee('Zoé FICTIF');
        $this->get(route('committee.roster', ['saison' => $this->season, 'groupe' => $groupe->id]))->assertSee('Zoé FICTIF')->assertDontSee('Marc EXEMPLE');
        $this->get(route('committee.roster', ['saison' => $this->season, 'compte' => 'oui']))->assertSee('Zoé FICTIF')->assertDontSee('Marc EXEMPLE');
        $this->get(route('committee.roster', ['saison' => $this->season, 'q' => 'marc']))->assertSee('Marc EXEMPLE')->assertDontSee('Zoé FICTIF');

        // Hors comité : refusé
        $this->actingAs($this->account('coach'))->get(route('committee.roster'))->assertForbidden();
    }
}
