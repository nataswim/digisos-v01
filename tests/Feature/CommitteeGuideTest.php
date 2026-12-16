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
            ->assertSee("Mode d'emploi de l'espace comité directeur", false)
            ->assertSee('Préparer et tenir une réunion')->assertSee('Les dépenses du club')->assertSee('Questions fréquentes')
            ->assertSee(route('committee.spending.index'))->assertSee('Vous n\'avez pas l\'accès RH', false)
            ->assertDontSee(route('committee.hr.index') . '"', false);

        // Liens : bandeau du tableau de bord et menu de l'espace
        $this->get(route('committee.dashboard'))->assertOk()->assertSee(route('committee.guide'))->assertSee("Lire le mode d'emploi", false);

        $this->actingAs($this->account('admin'))->get(route('committee.guide'))->assertOk()->assertSee('Comité directeur (accès)');
    }
}
