<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Mode d'emploi de l'espace comité : réservé au comité, lien depuis le tableau de bord et le menu. Données fictives.
 * Lancer : php artisan test --filter=CommitteeGuideTest
 */
class CommitteeGuideTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
    }

    private function account(string $role, ?string $function = null): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "Compte{$this->n} Fictif", 'first_name' => "Compte{$this->n}", 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();
        if ($function) {
            CommitteeMember::create(['user_id' => $u->id, 'function' => $function]);
        }

        return $u;
    }

    public function test_mode_d_emploi_reserve_au_comite(): void
    {
        $this->get(route('committee.guide'))->assertRedirect(route('login'));
        $this->actingAs($this->account('user'))->get(route('committee.guide'))->assertForbidden();
        $this->actingAs($this->account('coach'))->get(route('committee.guide'))->assertForbidden();

        $membre = $this->account('user', 'secretaire');
        $this->actingAs($membre)->get(route('committee.guide'))->assertOk()
            ->assertSee("Comment utiliser l'application")->assertSee('Première fois ? Commencez ici')
            ->assertSee("Répondre à une suggestion d'adhérent")->assertSee('Accueil · voir plus')
            ->assertSee('Préparer et tenir une réunion')->assertSee('La trésorerie : dépenses, recettes, devis')->assertSee('Questions fréquentes')
            ->assertSee(route('committee.treasury.index'))->assertSee('Vous n\'avez pas l\'accès RH', false)
            ->assertDontSee(route('committee.hr.index') . '"', false);

        // Bloc « Comment utiliser l'application » du tableau de bord, juste avant « Contenus en ligne sur le site »
        $this->get(route('committee.dashboard'))->assertOk()->assertSee(route('committee.guide') . '#depenses', false)->assertSee(route('committee.guide') . '#questions', false)
            ->assertSeeInOrder(["Comment utiliser l'application", 'Contenus en ligne sur le site'])->assertDontSee("Lire le mode d'emploi", false);

        $this->actingAs($this->account('admin'))->get(route('committee.guide'))->assertOk()->assertSee('Comité directeur (accès)');
    }

    public function test_carte_des_acces_a_l_espace_avec_les_droits(): void
    {
        $admin = $this->account('admin');
        $tresorier = $this->account('user', 'tresorier');
        $rh = $this->account('coach', 'membre');
        CommitteeMember::where('user_id', $rh->id)->update(['hr_access' => true, 'granted_by' => $admin->id]);
        $inactif = $this->account('user', 'secretaire');
        $inactif->update(['status' => 'inactive']);

        $html = $this->actingAs($tresorier)->get(route('committee.dashboard'))->assertOk()
            ->assertSee('Qui a accès à cet espace')->assertSee('3 compte(s) actif(s)')
            ->assertSee('Trésorier·e')->assertSee('Administrateur du site')->assertSee('compte inactif')
            ->assertSee('par ' . $admin->display_name)
            ->assertDontSee($rh->email)->assertDontSee($admin->email)
            ->getContent();

        // Ligne de chaque compte : nom, fonction, puis droits (bilans, RH, budget, administration)
        $ligne = function (User $u) use ($html) {
            preg_match('#<tr[^>]*>\s*<td class="fw-semibold">' . preg_quote($u->display_name, '#') . '.*?</tr>#s', $html, $m);
            $this->assertNotEmpty($m, $u->display_name);

            return substr_count($m[0], 'fa-check text-success');
        };
        $this->assertSame(2, $ligne($tresorier)); // bilans + budget
        $this->assertSame(2, $ligne($rh));        // bilans + RH
        $this->assertSame(4, $ligne($admin));     // tout
        $this->assertSame(0, $ligne($inactif));
    }
}
