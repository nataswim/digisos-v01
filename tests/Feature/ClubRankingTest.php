<?php

namespace Tests\Feature;

use App\Models\ClubRanking;
use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\User;
use App\Services\FfnClubRankingParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ranking du club : lecture du copier-coller extraNat, import (admins), page réservée aux comptes connectés,
 * nageurs masqués, lien « voir ses performances ». Données fictives.
 * Lancer : php artisan test --filter=ClubRankingTest
 */
class ClubRankingTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    /** Page extraNat fictive, avec menus, tabulations, accents et pied de page. */
    private function page(int $season = 2013, string $sex = 'Messieurs'): string
    {
        $prev = $season - 1;

        return <<<TXT
FFNATATION.FR
Natation
Rankings
Ranking d'un club
CERCLE NAG. FICTIF (999)
Saison : {$prev} / {$season}
Classement à la table de cotation fédérale
 50 Nage Libre {$sex} - Saison : {$season} - Bassin : 25m
1.\tDUPONT Léo (1997/16 ans)  FRA\t00:26.47\tVILLEFICTIVE (FRA)\t12/05/2013\t1028 pts\t\t\t

2.\tDE LA FONTAINE Jean-Marc (1986/27 ans)  FRA\t00:26.68\tCHÂTELLERAULT (FRA)\t10/11/2012\t860 pts\t\t\t

3.\tMARTIN Hugo (2000/13 ans)  FRA\t00:28.76\tVILLEFICTIVE (FRA)\t12/05/2013\t880 pts\t\t\t

 800 Nage Libre {$sex} - Saison : {$season} - Bassin : 25m
1.\tMARTIN Hugo (2000/13 ans)  FRA\t10:32.59\tVILLEFICTIVE (FRA)\t12/05/2013\t731 pts\t\t\t

 100 4 Nages {$sex} - Saison : {$season} - Bassin : 25m
1.\tDUPONT Léo (1997/16 ans)  FRA\t01:12.02\tNIORT (FRA)\t25/11/2012\t889 pts\t\t\t

Footer
PARTENAIRES
104, Rue Fictive
Mentions légales Crédits Cookies
TXT;
    }

    private function account(string $role): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "Compte {$this->n}", 'first_name' => 'Compte', 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    public function test_le_lecteur_reconnait_les_epreuves_et_les_lignes(): void
    {
        $r = (new FfnClubRankingParser)->parse($this->page());

        $this->assertCount(5, $r['rows']);
        $this->assertSame([], $r['unread']);
        $this->assertSame([['season' => 2013, 'sex' => 'M', 'pool' => 25]], $r['scopes']);

        $this->assertSame(['50 NL', '50 NL', '50 NL', '800 NL', '100 4N'], array_column($r['rows'], 'event'));
        $deux = $r['rows'][1];
        $this->assertSame(['DE LA FONTAINE', 'Jean-Marc', 1986, 2668, 'Châtellerault', '2012-11-10', 2],
            [$deux['last_name'], $deux['first_name'], $deux['birth_year'], $deux['time_cs'], $deux['location'], $deux['swum_on'], $deux['rank']]);
        $this->assertSame(63259, $r['rows'][3]['time_cs']);
        $this->assertArrayNotHasKey('points', $r['rows'][0]);
    }

    public function test_seul_l_admin_importe_avec_apercu_puis_remplacement_sans_doublon(): void
    {
        $admin = $this->account('admin');
        $hugo = PlanningSwimmer::create(['first_name' => 'Hugo', 'last_name' => 'Martin', 'birth_year' => 2000, 'gender' => 'M', 'is_active' => true]);

        foreach (['coach', 'editor', 'user', 'visitor'] as $role) {
            $this->actingAs($this->account($role))->get('/admin/ranking-club/importer')->assertForbidden();
        }

        // Aperçu : rien n'est enregistré
        $this->actingAs($admin)->post(route('admin.club-rankings.store'), ['text' => $this->page()])
            ->assertOk()->assertSee('5 ligne(s) lue(s)')->assertSee('1 nageur(s) reconnu(s)');
        $this->assertSame(0, ClubRanking::count());

        $this->post(route('admin.club-rankings.store'), ['text' => $this->page(), 'confirm' => '1'])
            ->assertRedirect(route('admin.club-rankings.index'))->assertSessionHas('success');
        $this->assertSame(5, ClubRanking::count());
        $this->assertSame(2, ClubRanking::where('planning_swimmer_id', $hugo->id)->count());

        // Ré-import de la même saison : remplacée, pas de doublon ; une autre saison s'ajoute
        $this->post(route('admin.club-rankings.store'), ['text' => $this->page(), 'confirm' => '1']);
        $this->post(route('admin.club-rankings.store'), ['text' => $this->page(2014), 'confirm' => '1']);
        $this->assertSame(10, ClubRanking::count());

        $this->get(route('admin.club-rankings.index'))->assertOk()->assertSee('2013-2014')->assertSee('2012-2013');

        // Lien dans le menu de l'administration
        $this->get(route('admin.dashboard'))->assertOk()->assertSee(route('admin.club-rankings.index'), false);

        // Texte sans classement
        $this->post(route('admin.club-rankings.store'), ['text' => "Rien à lire\nici"])->assertSessionHasErrors('text');

        // Suppression d'une saison
        $this->delete(route('admin.club-rankings.destroy'), ['season' => 2014, 'sex' => 'M', 'pool' => 25])->assertSessionHas('success');
        $this->assertSame(5, ClubRanking::count());
    }

    public function test_classement_public_avec_noms_abreges_et_complet_pour_les_comptes(): void
    {
        $this->actingAs($this->account('admin'))->post(route('admin.club-rankings.store'), ['text' => $this->page(), 'confirm' => '1']);
        $this->post(route('admin.club-rankings.store'), ['text' => $this->page(2014), 'confirm' => '1']);
        auth()->logout();

        // Public : noms abrégés, pas de lien vers la fiche ; la fiche reste réservée aux comptes connectés
        $this->get('/ranking-club?saison=2013&sexe=M&bassin=25')->assertOk()
            ->assertSee('Léo D.')->assertSee('Jean-Marc D.')->assertDontSee('DUPONT')->assertDontSee('FONTAINE')
            ->assertDontSee('/ranking-club/nageur', false)->assertSee('Connectez-vous')->assertSee('10:32.59')
            ->assertSee(route('club-rankings.stats'), false);
        $this->get(route('club-rankings.swimmer', ['nom' => 'DUPONT', 'prenom' => 'Léo', 'annee' => 1997]))->assertRedirect('/login');
        $this->get('/')->assertSee('Ranking du club')->assertDontSee('Ranking du club (membres)');

        $visiteur = $this->account('visitor');
        $this->actingAs($visiteur)->get(route('visitor.dashboard'))->assertSee(route('club-rankings.index'), false);
        $html = $this->actingAs($visiteur)->get('/ranking-club?saison=2013&sexe=M&bassin=25')->assertOk()
            ->assertSee('Saison 2012-2013')->assertSee('DUPONT Léo')->assertSee('10:32.59')->assertSee('Châtellerault')
            ->assertSee('noindex', false)->assertDontSee('pts')->assertDontSee('1028')->getContent();
        $this->assertLessThan(strpos($html, '800 NL'), strpos($html, '50 NL'));

        // Tous les temps : chaque nageur une seule fois par épreuve
        $hist = $this->get('/ranking-club?vue=historique&sexe=M&bassin=25&epreuve=50+NL')->assertOk()->getContent();
        $this->assertSame(1, substr_count($hist, 'DUPONT Léo'));

        // Fiche du nageur
        $this->get(route('club-rankings.swimmer', ['nom' => 'DUPONT', 'prenom' => 'Léo', 'annee' => 1997]))->assertOk()
            ->assertSee('26.47')->assertSee('1:12.02')->assertSee('2013-2014');
        $this->get(route('club-rankings.swimmer', ['nom' => 'INCONNU', 'prenom' => 'X', 'annee' => 1990]))->assertNotFound();
    }

    public function test_un_nageur_masque_disparait_meme_apres_reimport(): void
    {
        $admin = $this->account('admin');
        $this->actingAs($admin)->post(route('admin.club-rankings.store'), ['text' => $this->page(), 'confirm' => '1']);

        $this->get(route('admin.club-rankings.index', ['q' => 'dupont']))->assertSee('DUPONT Léo');
        $this->patch(route('admin.club-rankings.visibility'), ['last_name' => 'DUPONT', 'first_name' => 'Léo', 'birth_year' => 1997, 'hidden' => '1'])
            ->assertSessionHas('success');
        $this->post(route('admin.club-rankings.store'), ['text' => $this->page(), 'confirm' => '1']);
        $this->assertSame(2, ClubRanking::where('is_hidden', true)->count());

        $this->get('/ranking-club?saison=2013&sexe=M&bassin=25')->assertOk()->assertDontSee('DUPONT')->assertSee('DE LA FONTAINE');
        $this->get(route('club-rankings.swimmer', ['nom' => 'DUPONT', 'prenom' => 'Léo', 'annee' => 1997]))->assertNotFound();

        $this->patch(route('admin.club-rankings.visibility'), ['last_name' => 'DUPONT', 'first_name' => 'Léo', 'birth_year' => 1997, 'hidden' => '0']);
        $this->get('/ranking-club?saison=2013&sexe=M&bassin=25')->assertSee('DUPONT Léo');
    }

    public function test_lien_voir_ses_performances_selon_les_droits(): void
    {
        $hugo = PlanningSwimmer::create(['first_name' => 'Hugo', 'last_name' => 'Martin', 'birth_year' => 2000, 'gender' => 'M', 'is_active' => true]);
        $this->actingAs($this->account('admin'))->post(route('admin.club-rankings.store'), ['text' => $this->page(), 'confirm' => '1']);
        $fiche = route('club-rankings.swimmer', ['nom' => 'MARTIN', 'prenom' => 'Hugo', 'annee' => 2000]);

        // Coach : fiche de l'espace coachs
        $this->actingAs($this->account('coach'))->get($fiche)->assertSee('Voir ses performances')
            ->assertSee(route('coach.performances.swimmer', $hugo), false);

        // Parent rattaché : « Mes performances »
        $parent = $this->account('user');
        $hugo->linkAccount($parent, 'Mère');
        $this->actingAs($parent)->get($fiche)->assertSee(route('user.performances.index', ['nageur' => $hugo->id]), false);
        $this->get('/ranking-club?saison=2013&sexe=M&bassin=25')->assertSee('Voir les performances de MARTIN Hugo');

        // Autre membre : pas de lien vers des données privées
        $this->actingAs($this->account('visitor'))->get($fiche)->assertOk()->assertDontSee('Voir ses performances')
            ->assertSee('ses performances sont visibles par sa famille et les coachs');
    }

    public function test_statistiques_performances_et_podiums(): void
    {
        $this->actingAs($this->account('admin'))->post(route('admin.club-rankings.store'), ['text' => $this->page(), 'confirm' => '1']);
        $this->post(route('admin.club-rankings.store'), ['text' => $this->page(2014), 'confirm' => '1']);
        $this->post(route('admin.club-rankings.store'), ['text' => $this->page(2014, 'Dames'), 'confirm' => '1']);
        auth()->logout();

        // 3 imports × 5 performances = 15 ; nageurs : 3 messieurs + 3 dames (mêmes noms fictifs, autre sexe = même clé)
        // Podiums : DUPONT 1er ×2 (50 NL, 100 4N) par import ; MARTIN 1er (800) + 3e (50) ; DE LA FONTAINE 2e
        $this->get(route('club-rankings.stats'))->assertOk()
            ->assertSeeInOrder(['Performances classées', '15', 'Nageurs classés', '3', 'Places sur le podium', '15', 'Épreuves · saisons', '3 · 2'])
            ->assertSeeInOrder(['Les plus présents au ranking', 'Léo D.', '6', 'Hugo M.', '6', 'Jean-Marc D.', '3'])
            ->assertSeeInOrder(['Les podiums du ranking', 'Léo D.', '6', '–', '–', '6', 'Hugo M.', '3', '–', '3', '6', 'Jean-Marc D.', '–', '3', '–', '3'])
            ->assertDontSee('DUPONT')->assertSee('noindex', false);

        // Filtres
        $this->get(route('club-rankings.stats', ['saison' => 2013]))->assertSeeInOrder(['Performances classées', '5']);
        $this->get(route('club-rankings.stats', ['sexe' => 'F', 'bassin' => 25]))->assertSeeInOrder(['Performances classées', '5']);
        $this->get(route('club-rankings.stats', ['bassin' => 50]))->assertSee('Aucune performance pour ce choix.');

        // Connecté : noms complets et lien vers la fiche
        $this->actingAs($this->account('visitor'))->get(route('club-rankings.stats'))->assertSee('DUPONT Léo')
            ->assertSee('/ranking-club/nageur?', false);
    }
}
