<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Page « Le rôle des parents » (parcours du nageur). Lancer : php artisan test --filter=ParentsPageTest */
class ParentsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_le_role_des_parents(): void
    {
        $this->get(route('parcours.parents'))->assertOk()
            ->assertSee('Le rôle des parents')->assertSee('6 gestes qui aident votre enfant')
            ->assertSee("Ce qu'il vaut mieux éviter", false)->assertSee('En période de compétition')
            ->assertSee('Le trajet du retour')->assertSee('Questions fréquentes des parents')
            ->assertSee('charte_bonnes_pratiques', false)->assertSee('nataswim.fr/articles/role-du-parent-de-nageur', false)
            ->assertSee('cd-hero', false)->assertDontSee('<video', false)
            ->assertSee('écrire au président du club')->assertSee('Nous répondons toujours aux messages')->assertSee('faq-competitions-et-deplacements', false)->assertSee('WhatsApp')->assertSee('Je suis à la fois parent et membre du club')->assertSee('fa-water', false)->assertDontSee('fa-car', false);

        // Liens : parcours du nageur, menu, plan du site
        $this->get(route('parcours'))->assertOk()->assertSee(route('parcours.parents'), false)->assertDontSee('<video', false);
        $this->get(route('home'))->assertOk()->assertSee(route('parcours.parents'), false);
        $this->get(route('schedule'))->assertOk()->assertDontSee('<video', false);
    }
}
