<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SwimSpot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** « Où nager » (SwimSpot). Données fictives. Lancer : php artisan test --filter=SwimSpotTest */
class SwimSpotTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function account(string $role): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "Compte{$this->n} Fictif", 'first_name' => "Compte{$this->n}", 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    /** Enregistrements au format de l'API Data ES (noms de champs de l'export). */
    private function records(): array
    {
        $base = ['inst_numero' => 'I079001', 'inst_nom' => 'CENTRE AQUATIQUE FICTIF', 'inst_adresse' => '1 RUE DE L\'EAU', 'inst_cp' => '79300',
            'new_name' => 'VILLEFICTIVE', 'dep_code' => '79', 'equip_coordonnees' => ['lat' => 46.85, 'lon' => -0.45], 'equip_type_famille' => 'Bassin de natation'];

        return [
            $base + ['equip_numero' => 'E1', 'equip_nom' => 'Bassin sportif', 'equip_type_name' => 'Bassin sportif de natation', 'equip_nature' => 'Intérieur', 'equip_long' => 25, 'equip_larg' => 12.5, 'equip_nb_couloir' => 6, 'equip_pmr_acc' => 'Oui'],
            $base + ['equip_numero' => 'E2', 'equip_nom' => 'Bassin ludique', 'equip_type_name' => 'Bassin ludique de natation', 'equip_nature' => 'Intérieur'],
            ['inst_numero' => 'I085002', 'inst_nom' => 'Camping des Flots fictif', 'new_name' => 'Plage fictive', 'dep_code' => '85', 'equip_numero' => 'E3',
                'equip_type_famille' => 'Bassin de natation', 'equip_type_name' => 'Bassin ludique de natation', 'equip_nature' => 'Découvert', 'equip_coordonnees' => ['lat' => 46.5, 'lon' => -1.7]],
            ['inst_numero' => 'I079003', 'inst_nom' => 'Lac fictif', 'new_name' => 'Bourg fictif', 'dep_code' => '79', 'equip_numero' => 'E4',
                'equip_type_famille' => 'Site de baignade', 'equip_type_name' => 'Site de baignade aménagé', 'equip_nature' => 'Découvert', 'equip_coordonnees' => ['lat' => 46.7, 'lon' => -0.3]],
            ['inst_numero' => 'I079009', 'inst_nom' => 'Stade fictif', 'dep_code' => '79', 'equip_numero' => 'E9', 'equip_type_famille' => 'Terrain de grands jeux', 'equip_type_name' => 'Terrain de football'],
            ['inst_numero' => 'I017001', 'inst_nom' => 'Piscine hors périmètre', 'dep_code' => '17', 'equip_numero' => 'E7', 'equip_type_famille' => 'Bassin de natation', 'equip_type_name' => 'Bassin sportif de natation'],
        ];
    }

    public function test_import_du_recensement_et_corrections_conservees(): void
    {
        $admin = $this->account('admin');
        Http::fake([
            'equipements.sports.gouv.fr/*/facets*' => Http::response(['facets' => [['name' => 'equip_type_famille', 'facets' => [['name' => 'Bassin de natation'], ['name' => 'Site de baignade'], ['name' => 'Terrain de grands jeux']]]]]),
            'equipements.sports.gouv.fr/*/exports/json*' => Http::response($this->records()),
        ]);

        $this->actingAs($admin)->get(route('admin.swimspots.import.show'))->assertOk()->assertSee('Récupérer les données');
        $html = $this->post(route('admin.swimspots.import.preview'), ['source' => 'api', 'departments' => ['79', '85'], 'open_water' => 1])->assertOk()
            ->assertSee('Centre Aquatique Fictif')->assertSee('Lac fictif')->assertSee('Camping des Flots fictif')
            ->assertDontSee('Stade fictif')->assertDontSee('Piscine hors périmètre')->getContent();
        preg_match('/name="token" value="([^"]+)"/', $html, $m);
        // Le camping est décoché par défaut : on importe les lieux cochés (0 et 1)
        $this->assertMatchesRegularExpression('/value="\d+" id="imp-\d+"\s*>/', $html);
        $keys = [];
        preg_match_all('/name="keys\[\]" value="(\d+)" id="imp-\d+" checked/', $html, $mm);
        $keys = $mm[1];
        $this->assertCount(2, $keys);
        $this->post(route('admin.swimspots.import.store'), ['token' => $m[1], 'keys' => $keys, 'publish' => 1])->assertRedirect(route('admin.swimspots.index'));

        $centre = SwimSpot::where('data_es_id', 'I079001')->firstOrFail();
        $this->assertSame(['Centre Aquatique Fictif', 'Villefictive', '79', 2, 'centre_aquatique'], [$centre->name, $centre->city, $centre->department, $centre->pools()->count(), $centre->type]);
        $sportif = $centre->pools()->where('data_es_id', 'E1')->first();
        $this->assertSame([25.0, 12.5, 6, 'sportif', 'interieur'], [$sportif->length, $sportif->width, $sportif->lanes, $sportif->kind, $sportif->setting]);
        $this->assertContains('pmr', $centre->equipment);
        $this->assertSame('eau_libre', SwimSpot::where('data_es_id', 'I079003')->value('type'));
        $this->assertFalse(SwimSpot::where('data_es_id', 'I085002')->exists());

        // Correction à la main, puis nouvel import : la correction est gardée, un nouveau bassin est ajouté
        $centre->update(['name' => 'Centre aquatique corrigé', 'city' => 'Ville corrigée']);
        $centre->pools()->where('data_es_id', 'E1')->update(['length' => 50]);
        $file = UploadedFile::fake()->createWithContent('data-es.json', json_encode(array_merge($this->records(), [
            ['inst_numero' => 'I079001', 'inst_nom' => 'CENTRE AQUATIQUE FICTIF', 'dep_code' => '79', 'equip_numero' => 'E5', 'equip_type_famille' => 'Bassin de natation', 'equip_type_name' => 'Fosse à plongée'],
        ])));
        $html = $this->post(route('admin.swimspots.import.preview'), ['source' => 'file', 'file' => $file, 'departments' => ['79'], 'open_water' => 1])->assertOk()->assertSee('déjà sur le site')->getContent();
        preg_match('/name="token" value="([^"]+)"/', $html, $m);
        preg_match_all('/name="keys\[\]" value="(\d+)"/', $html, $mm);
        $this->post(route('admin.swimspots.import.store'), ['token' => $m[1], 'keys' => $mm[1], 'publish' => 1]);
        $centre->refresh();
        $this->assertSame(['Centre aquatique corrigé', 'Ville corrigée', 3], [$centre->name, $centre->city, $centre->pools()->count()]);
        $this->assertSame(50.0, $centre->pools()->where('data_es_id', 'E1')->value('length') * 1.0);
        $this->assertSame('plongee', $centre->pools()->where('data_es_id', 'E5')->value('kind'));
    }

    public function test_fiche_admin_et_pages_publiques(): void
    {
        $admin = $this->account('admin');
        $this->actingAs($admin)->post(route('admin.swimspots.store'), [
            'name' => 'Piscine fictive du club', 'type' => 'piscine_couverte', 'city' => 'Villefictive', 'department' => '79', 'is_club' => 1, 'is_published' => 1,
            'coordinates' => 'https://www.google.com/maps/place/x/@46.8410,-0.4870,17z', 'opening_period' => 'annee',
            'opening_hours' => "Lundi : 12 h - 14 h", 'prices' => 'Adulte : 4 €', 'equipment' => ['pmr', 'sauna'],
            'photos' => ['/storage/media/fictive.jpg', ''],
            'clubs' => [['name' => 'Club nautique fictif', 'url' => 'https://club-fictif.example.test'], ['name' => '', 'url' => '']],
            'pools' => [['name' => 'Bassin sportif', 'kind' => 'sportif', 'length' => '25', 'lanes' => '5', 'depth_min' => '1,2', 'depth_max' => '2']],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $spot = SwimSpot::firstOrFail();
        $this->get(route('admin.swimspots.index'))->assertOk()->assertSee('Piscine fictive du club')->assertSee('Piscine du club');
        $this->post(route('admin.swimspots.update', $spot), ['_method' => 'PUT', 'name' => $spot->name, 'type' => 'piscine_couverte', 'opening_period' => 'annee', 'is_published' => 1, 'is_club' => 1,
            'is_featured' => 1, 'featured_order' => 2, 'coordinates' => '46.841, -0.487', 'equipment' => ['pmr', 'sauna'], 'prices' => 'Adulte : 4 €', 'city' => 'Villefictive', 'department' => '79', 'clubs' => $spot->clubs, 'photos' => $spot->photos,
            'pools' => [['id' => $spot->pools->first()->id, 'name' => 'Bassin sportif', 'kind' => 'sportif', 'length' => '25', 'lanes' => '5', 'depth_min' => '1,2', 'depth_max' => '2']]])->assertSessionHasNoErrors();
        $this->assertSame([true, 2], [$spot->fresh()->is_featured, $spot->fresh()->featured_order]);
        $this->get(route('admin.swimspots.index', ['etat' => 'une']))->assertSee('Piscine fictive du club');
        $this->get(route('admin.swimspots.edit', $spot))->assertOk()->assertSee('46.841, -0.487')->assertSee('Bassin sportif');
        $this->assertSame([46.841, -0.487, ['/storage/media/fictive.jpg'], 1.2], [$spot->latitude, $spot->longitude, $spot->photos, $spot->pools->first()->depth_min]);
        $this->assertSame([['name' => 'Club nautique fictif', 'url' => 'https://club-fictif.example.test']], $spot->clubs);
        $this->post(route('admin.swimspots.update', $spot), ['_method' => 'PUT', 'name' => $spot->name, 'type' => 'piscine_couverte', 'opening_period' => 'annee', 'clubs' => [['name' => 'Club', 'url' => 'pas-une-adresse']]])
            ->assertSessionHasErrors('clubs.0.url');
        SwimSpot::create(['name' => 'Centre à la une fictif', 'type' => 'centre_aquatique', 'city' => 'Ville une', 'department' => '49', 'latitude' => 47.2, 'longitude' => -0.6, 'opening_period' => 'annee', 'is_featured' => true]);
        SwimSpot::create(['name' => 'Plan d\'eau fictif', 'type' => 'eau_libre', 'city' => 'Bourg fictif', 'department' => '85', 'latitude' => 46.6, 'longitude' => -1.2, 'opening_period' => 'ete']);
        SwimSpot::create(['name' => 'Piscine masquée', 'is_published' => false, 'type' => 'piscine_couverte']);

        // Liste publique (visiteur) : carte, piscine du club en tête, filtres
        \Illuminate\Support\Facades\Auth::logout();
        $html = $this->get(route('swimspot.index'))->assertOk()->assertSee('Où nager')->assertSee('ss-map', false)
            ->assertSee('Piscine fictive du club')->assertSee('Plan d&#039;eau fictif', false)->assertDontSee('Piscine masquée')
            ->assertSee('class="ss-head"', false)->assertDontSee('CNBB-natation-2.mp4')->assertDontSee('favoris')->assertSee('À la une')
            ->assertSee('1 club de natation')->getContent();
        $this->assertLessThan(strpos($html, 'Plan d&#039;eau fictif'), strpos($html, 'Piscine fictive du club'));
        $this->get(route('swimspot.index', ['dep' => '85']))->assertDontSee('Piscine fictive du club')->assertSee('Plan d&#039;eau fictif', false);
        $this->get(route('swimspot.index', ['rayon' => 15]))->assertSee('Piscine fictive du club')->assertDontSee('Plan d&#039;eau fictif', false);
        $this->get(route('swimspot.index', ['ete' => 1]))->assertDontSee('ss-card__title">Piscine fictive du club', false);

        // À la une : en haut de la liste sans filtre (pas dans une recherche), et après chaque fiche (sauf la fiche elle-même)
        $this->assertLessThan(strpos($html, 'id="ss-map"'), strpos($html, 'Centre à la une fictif'));
        $this->get(route('swimspot.index', ['dep' => '79']))->assertDontSee('ss-featured__title', false);
        $une = SwimSpot::where('name', 'Centre à la une fictif')->first();
        $html = $this->get(route('swimspot.show', $une))->assertOk()->assertSee('ss-featured__title', false)->getContent();
        $featuredBlock = substr($html, strpos($html, 'id="ss-featured-title"'));
        $this->assertStringContainsString('Piscine fictive du club', $featuredBlock);
        $this->assertStringNotContainsString('Centre à la une fictif</h3>', $featuredBlock);

        // Fiche : bassins, équipements, itinéraire ; fiche masquée en 404
        $this->get(route('swimspot.show', $spot))->assertOk()->assertSee('Bassin sportif')->assertSee('1,2 à 2 m')->assertSee('Accès PMR')
            ->assertSee('ss-featured__title', false)->assertSee('Centre à la une fictif')->assertSee('Itinéraire Google Maps')->assertSee('Adulte : 4 €')->assertSee('groupes et horaires du club')
            ->assertSee('Club nautique fictif')->assertSee('https://club-fictif.example.test')->assertDontSee('favoris')->assertDontSee('CNBB-natation-2.mp4');
        $this->get(route('swimspot.show', SwimSpot::where('name', 'Piscine masquée')->first()))->assertNotFound();

        // Anciennes adresses : redirection permanente
        $this->get('/installations')->assertRedirect(route('swimspot.index'))->assertStatus(301);
        $this->get('/installations/' . $spot->slug)->assertRedirect(route('swimspot.show', $spot));

        // Gestion réservée aux administrateurs
        $this->actingAs($this->account('editor'))->get(route('admin.swimspots.index'))->assertForbidden();
        $this->actingAs($this->account('coach'))->get(route('admin.swimspots.create'))->assertForbidden();
    }
}
