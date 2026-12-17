<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menu public : rubriques Vie du club, Compétition, Inscription ; pied de page. Lancer : php artisan test --filter=PublicMenuTest */
class PublicMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_menu_public_a_la_nouvelle_structure(): void
    {
        $html = $this->get(route('pricing'))->assertOk()->getContent();

        $this->assertStringContainsString('id="competitionDropdown"', $html);
        $this->assertMatchesRegularExpression('#<i class="fas fa-water me-2" aria-hidden="true"></i>Inscription\s*</a>#', $html);
        $this->assertStringNotContainsString('Nous rejoindre</a>', $html);
        $this->assertStringNotContainsString('id="clubDropdown"', $html);
        $this->assertStringNotContainsString('id="calendrierDropdown"', $html);

        // Les pages de l'ancien « Le Club » sont dans Vie du club, les outils dans Compétition
        $vie = substr($html, strpos($html, 'id="vieDuClubDropdown"'), strpos($html, 'id="competitionDropdown"') - strpos($html, 'id="vieDuClubDropdown"'));
        foreach (['about', 'public.pages.index', 'team.index', 'public.installations.index', 'contact'] as $r) {
            $this->assertStringContainsString('href="' . route($r) . '"', $vie);
        }
        $this->assertStringNotContainsString('href="' . route('tools.index') . '"', $vie);
        $compet = substr($html, strpos($html, 'id="competitionDropdown"'), strpos($html, 'id="creneauxDropdown"') - strpos($html, 'id="competitionDropdown"'));
        $this->assertStringContainsString('href="' . route('tools.index') . '"', $compet);
        // Sous-menus : la même flèche pour tous les liens ; survol noir
        $this->assertStringNotContainsString('fa-swimming-pool me-2', $vie);
        $this->assertSame(substr_count($vie, 'class="dropdown-item'), substr_count($vie, 'fa-chevron-right pm-arrow'));
        $this->assertStringContainsString('background-color: #000 !important', $html);
    }

    public function test_pied_de_page_organise_comme_bidaya(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        $footer = substr($html, strpos($html, '<footer class="cf"'));

        $this->assertStringContainsString("S'inscrire au club", $footer);
        $this->assertStringContainsString('id="cfInstall"', $footer);
        foreach (['Le club', 'Nager au CNBB', 'Ressources'] as $t) {
            $this->assertStringContainsString($t, $footer);
        }
        $this->assertSame(1, substr_count($footer, 'href="' . route('legal') . '"'));
        $this->assertSame(1, substr_count($footer, 'href="' . route('privacy') . '"'));
        $this->assertStringContainsString('href="https://nataswim.fr"', $footer);
        $this->assertStringContainsString('Hassan EL HAOUAT DigitalSOSwim', $footer);
        $this->assertStringContainsString('https://mycreanet.com/realisations-projets/', $footer);
        $this->assertStringNotContainsString('mycreanet.fr', $html);
    }
}
