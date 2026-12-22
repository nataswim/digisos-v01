<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Guides d'utilisation publics : adhérents, coachs, comité. Lancer : php artisan test --filter=PublicGuidesTest */
class PublicGuidesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guide_des_adherents_avec_l_encadre_convocations_et_presences(): void
    {
        $html = $this->get(route('guide'))->assertOk()
            ->assertSee('Guide des adhérents et des familles')
            ->assertSee('Répondez aux convocations et annoncez vos présences avec l&#039;application', false)
            ->assertSee(route('user.competitions.index'))->assertSee(route('user.presence-intents.index'))->assertSee(route('app.install'))
            ->assertSee(['Créer votre compte', 'Répondre à une convocation', 'Annoncer sa présence', 'Questions fréquentes'])
            ->getContent();

        // L'encadré est avant le sommaire, et les trois guides sont proposés
        $this->assertLessThan(strpos($html, 'gd-toc'), strpos($html, 'gd-highlight'));
        foreach (['guide', 'guide.coaches', 'guide.committee'] as $name) {
            $this->assertStringContainsString('href="' . route($name) . '"', $html);
        }
        $this->assertStringContainsString('aria-current="page"', $html);
    }

    public function test_guides_des_coachs_et_du_comite(): void
    {
        $this->get(route('guide.coaches'))->assertOk()
            ->assertSee('Guide des coachs')->assertSee('Faire l&#039;appel', false)->assertSee('Compétitions et convocations')
            ->assertDontSee('gd-highlight__body', false);

        // Public : pas d'encadré ni de lien vers le mode d'emploi interne
        $this->get(route('guide.committee'))->assertOk()
            ->assertSee('Guide des bénévoles du comité directeur')->assertSee('Trésorerie et documents')
            ->assertDontSee(route('committee.guide'));

        // Membre du comité : encadré vers le mode d'emploi détaillé
        $role = Role::firstOrCreate(['slug' => 'user'], ['name' => 'User', 'display_name' => 'user', 'level' => 0]);
        $u = User::create(['name' => 'Membre Fictif', 'first_name' => 'Membre', 'last_name' => 'Fictif', 'email' => 'membre@example.test',
            'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();
        CommitteeMember::create(['user_id' => $u->id, 'function' => 'membre']);
        $this->actingAs($u)->get(route('guide.committee'))->assertOk()->assertSee(route('committee.guide'))->assertSee('Mode d&#039;emploi détaillé', false);
    }
}
