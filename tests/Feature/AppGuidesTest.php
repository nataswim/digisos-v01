<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\AppGuides;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * « Comment utiliser l'application » : plus de guides publics (404), un guide simple dans chaque espace
 * (adhérent, visiteur, coach) avec Première fois, Je veux…, FAQ, et un bloc sur chaque tableau de bord.
 * Lancer : php artisan test --filter=AppGuidesTest
 */
class AppGuidesTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function account(string $role): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => 'Compte Fictif', 'first_name' => 'Compte', 'last_name' => 'Fictif',
            'email' => "guide{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    public function test_plus_de_guides_publics(): void
    {
        foreach (['/guide-utilisation', '/guide-utilisation/coachs', '/guide-utilisation/comite-directeur'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get(route('home'))->assertOk()->assertDontSee('guide-utilisation', false);
        $this->get(route('sections'))->assertOk()->assertDontSee("Guide d'utilisation", false);
        $this->get('/sitemap.xml')->assertDontSee('guide-utilisation', false);
        // Les guides d'espace demandent une connexion
        $this->get(route('user.guide'))->assertRedirect(route('login'));
        $this->get(route('coach.guide'))->assertRedirect(route('login'));
    }

    public function test_guide_adherent_et_bloc_du_tableau_de_bord(): void
    {
        $user = $this->account('user');
        $this->actingAs($user)->get(route('user.guide'))->assertOk()
            ->assertSee("Comment utiliser l'application")->assertSee('Première fois ? Commencez ici')
            ->assertSee('Répondre à une convocation')->assertSee('<strong>Mes présences / absences</strong>', false)
            ->assertSee('Questions fréquentes')->assertSee("J'ai oublié mon mot de passe.")
            ->assertSee(route('user.presence-intents.index'), false);
        $this->get(route('user.dashboard'))->assertOk()
            ->assertSeeInOrder(['Mon espace', "Comment utiliser l'application", 'Le club'])
            ->assertSee(route('user.guide') . '#convocation', false)->assertSee(route('user.guide') . '#faq', false);
    }

    public function test_guide_visiteur(): void
    {
        $this->actingAs($this->account('visitor'))->get(route('visitor.guide'))->assertOk()
            ->assertSee('Comprendre mon statut « visiteur »', false)->assertSee("M'inscrire au club");
        $this->get(route('visitor.dashboard'))->assertOk()->assertSee(route('visitor.guide'), false);
    }

    public function test_guide_coach_a_la_fin_du_tableau_de_bord(): void
    {
        $this->actingAs($this->account('coach'))->get(route('coach.guide'))->assertOk()
            ->assertSee("Faire l'appel")->assertSee("Enregistrer l'émargement")->assertSee('Questions fréquentes');
        $html = $this->get(route('coach.dashboard'))->assertOk()->assertSee(route('coach.guide') . '#appel', false)->getContent();
        // Le bloc est le dernier élément du tableau de bord
        $this->assertGreaterThan(strpos($html, 'Derniers documents'), strpos($html, 'id="ag-block-titre"'));
    }

    public function test_chaque_fiche_mene_a_une_page_qui_existe(): void
    {
        foreach ([AppGuides::member(), AppGuides::visitor(), AppGuides::coach()] as $g) {
            $this->assertCount(3, $g['start']);
            $this->assertNotEmpty($g['faq']);
            foreach ($g['tasks'] as [$id, , , $etapes, $route]) {
                $this->assertNotEmpty($etapes, $id);
                $this->assertTrue(\Illuminate\Support\Facades\Route::has($route), "{$id} → {$route}");
            }
        }
    }
}
