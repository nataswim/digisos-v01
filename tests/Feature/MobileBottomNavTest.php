<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Barre fixe en bas de l'écran sur téléphone : Accueil, Calendrier, Horaires, Mon compte. Données fictives.
 * Lancer : php artisan test --filter=MobileBottomNavTest
 */
class MobileBottomNavTest extends TestCase
{
    use RefreshDatabase;

    public function test_visiteur_non_connecte_va_vers_la_connexion(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('mobile-bottom-nav d-md-none', false)
            ->assertSeeInOrder(['Navigation rapide', 'Accueil', 'Calendrier', 'Horaires', 'Mon compte'])
            ->assertSee('href="' . route('login') . '" class="mbn-link mbn-account', false);

        $this->get(route('competitions.index'))->assertOk()
            ->assertSee('href="' . route('competitions.index') . '" class="mbn-link is-active"', false)->assertSee('aria-current="page"', false);
    }

    public function test_compte_connecte_va_vers_son_tableau_de_bord(): void
    {
        $r = Role::firstOrCreate(['slug' => 'user'], ['name' => 'User', 'display_name' => 'user', 'level' => 0]);
        $u = User::create(['name' => 'Alice Fictif', 'first_name' => 'Alice', 'last_name' => 'Fictif',
            'email' => 'alice@example.test', 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($u)->get(route('home'))->assertOk()
            ->assertSee('href="' . route('user.dashboard') . '" class="mbn-link mbn-account"', false)
            ->assertDontSee('href="' . route('login') . '" class="mbn-link', false);
    }
}
