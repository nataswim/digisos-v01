<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Accueil : carte « Accès rapides » vers « Toutes les rubriques ». Lancer : php artisan test --filter=PublicSectionsTest */
class PublicSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_accueil_sans_tarifs_ni_tuiles_avec_le_bouton_vers_les_rubriques(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringNotContainsString('Tarifs et inscription', $html);
        $this->assertStringNotContainsString('home-quick-link', $html);
        $this->assertStringContainsString('class="home-sections-card"', $html);
        $this->assertMatchesRegularExpression('#href="' . preg_quote(route('sections'), '#') . '" class="home-sections-card__btn">\s*Toutes les sections du site#', $html);
    }

    public function test_page_toutes_les_rubriques(): void
    {
        $html = $this->get(route('sections'))->assertOk()
            ->assertSee('<title>', false)->assertSee('Toutes les rubriques')
            ->assertSee('Que cherchez-vous ?')
            ->assertSee(['Le club', 'Nager au CNBB', 'Compétition', 'Vie du club', 'Soutenir le club', 'Mon compte et l\'application'])
            ->assertSee(route('records.index'))->assertSee(route('schedule'))->assertSee(route('support.donation'))
            ->assertSee(route('login'))->assertDontSee(route('notifications.inbox'))
            ->getContent();

        // Ni carte Outils ni carte Informations légales
        $grid = substr($html, strpos($html, 'id="sr-grid"'));
        $grid = substr($grid, 0, strpos($grid, '<footer'));
        $this->assertStringNotContainsString('href="' . route('tools.index') . '"', $grid);
        $this->assertStringNotContainsString('href="' . route('legal') . '"', $grid);
        $this->assertSame(6, substr_count($html, 'class="sr-card h-100"'));

        // Connecté : « Mon espace » et « Mes notifications » à la place de Connexion / Créer un compte
        $role = Role::firstOrCreate(['slug' => 'user'], ['name' => 'User', 'display_name' => 'user', 'level' => 0]);
        $u = User::create(['name' => 'Compte Fictif', 'first_name' => 'Compte', 'last_name' => 'Fictif', 'email' => 'compte@example.test',
            'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($u)->get(route('sections'))->assertOk()->assertSee('Mon espace')->assertSee(route('notifications.inbox'));

        // Pied de page et plan du site
        $this->get(route('home'))->assertSee('href="' . route('sections') . '"', false);
        app(\App\Services\SitemapService::class)->discoverUrls();
        $this->assertTrue(\App\Models\SitemapUrl::where('url', route('sections'))->exists());
    }
}
