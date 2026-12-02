<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Role;
use App\Models\ShopCategory;
use App\Models\ShopProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Tableau de bord de l'administration : chiffres clés de la saison, activité récente,
 * cartes des rubriques du menu (fond de couleur par rubrique, sans icône). Données fictives.
 * Lancer : php artisan test --filter=AdminDashboardTest
 */
class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function account(string $role, string $first): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    public function test_cartes_des_rubriques_du_menu(): void
    {
        $admin = $this->account('admin', 'Admin');
        $textile = ShopCategory::create(['name' => 'Textile']);
        ShopProduct::create(['shop_category_id' => $textile->id, 'name' => 'Sweat']);
        ShopProduct::create(['shop_category_id' => $textile->id, 'name' => 'Bonnet']);

        $html = $this->actingAs($admin)->get('/admin/dashboard')->assertOk()
            ->assertSeeInOrder(['Accès rapide', 'Messagerie', 'Contenus', 'Articles', 'Boutique', '2 produits', 'Multimédia', 'Vidéos',
                'Sportif', 'Compétitions', 'Grilles de qualification', 'Ranking du club', 'Gestion', 'Comptes et accès', 'RH coachs', 'Site public'])
            ->assertSee('adm-section--blue', false)->assertSee('adm-section--green', false)->assertSee('adm-section--orange', false)
            ->assertSee(route('admin.shop.products.index'), false)
            ->assertSee(route('admin.ffn-licenses.index'), false)
            ->assertSee(route('admin.coach-hr.index'), false)
            ->getContent();

        // Pas d'icône dans les cartes des rubriques
        $cards = substr($html, strpos($html, 'class="adm-section '));
        $this->assertStringNotContainsString('<i class="fas', substr($cards, 0, strpos($cards, '</main>') ?: strlen($cards)));
    }

    public function test_chiffres_cles_et_activite_recente(): void
    {
        Http::fake();
        $season = Membership::currentSeason();
        $start = (int) substr($season, 0, 4);
        $admin = $this->account('admin', 'Admin');
        $this->account('visitor', 'Visiteur');
        $parent = $this->account('user', 'Parent');
        $parent->forceFill(['last_login_at' => now()->subHour()])->save();
        $this->account('coach', 'Coach');

        $m = Member::create(['last_name' => 'Exemple', 'first_name' => 'Zoé', 'birth_date' => '2014-03-01', 'gender' => 'F', 'city' => 'Villefictive']);
        Membership::create(['member_id' => $m->id, 'season' => $season, 'situation' => 'nouveau', 'status' => 'complet',
            'price_cents' => 15000, 'discount_cents' => 0, 'amount_cents' => 15000, 'file_complete' => false]);

        foreach ([['Meeting passé fictif', now()->subDays(3)], ['Meeting à venir fictif', now()->addDays(10)]] as [$t, $d]) {
            Competition::create(['title' => $t, 'level' => 'departemental', 'kind' => 'individuel', 'starts_on' => $d->toDateString(),
                'ends_on' => $d->toDateString(), 'season' => $season, 'venue' => 'Piscine', 'city' => 'Villefictive', 'pool_length' => 25, 'is_published' => true]);
        }

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Adhérents', '1', '+1 vs 0 la saison précédente'])
            ->assertSee('Licenciés FFN')->assertSee('Taux de présence')->assertSee('Nageurs actifs (planning)')
            ->assertSeeInOrder(['Compétitions', '1</strong> passée(s)', '1</strong> à venir'], false)
            ->assertSeeInOrder(["Comptes sur l'application", '4', 'Visiteurs <strong>1</strong>', 'Adhérents <strong>1</strong>', 'Autres (coachs, éditeurs, admin) <strong>2</strong>'], false)
            ->assertSee('Publications de la saison')->assertSee('Messagerie de la saison')
            ->assertSeeInOrder(['Derniers adhérents connectés', 'Parent Fictif', 'Dernières adhésions', 'Zoé Exemple', 'Nouveau', 'Derniers comptes créés', 'Coach Fictif'])
            ->assertSee(route('admin.members.show', $m), false);

        // Autre saison (proposée dès qu'elle a des données)
        $prev = ($start - 1) . '-' . $start;
        Competition::create(['title' => 'Ancien meeting fictif', 'level' => 'departemental', 'kind' => 'individuel', 'starts_on' => ($start - 1) . '-11-15',
            'ends_on' => ($start - 1) . '-11-15', 'venue' => 'Piscine', 'city' => 'Villefictive', 'pool_length' => 25, 'is_published' => true]);
        $this->get(route('admin.dashboard', ['saison' => $prev]))->assertOk()->assertSee('value="' . $prev . '" selected', false);
    }
}
