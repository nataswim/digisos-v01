<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionAttendance;
use App\Models\CompetitionRide;
use App\Models\PlanningSwimmer;
use App\Models\Role;
use App\Models\User;
use App\Services\WebPush\WebPushCrypto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Compétitions → déplacement et covoiturage : réponse des familles (4 modes, aller / retour, nageurs emmenés,
 * accompagnateurs, téléphone), récapitulatif, « Je l'emmène », nettoyage, page admin, PDF, rappels. Données fictives.
 * Lancer : php artisan test --filter=CompetitionTravelTest
 */
class CompetitionTravelTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private Competition $c;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-04 18:30:00', 'Europe/Paris'));
        $vapid = WebPushCrypto::generateKeys();
        config(['services.webpush' => ['public_key' => $vapid['public'], 'private_key' => $vapid['private'], 'subject' => 'https://example.test']]);
        Http::fake(['push.example.test/*' => Http::response('', 201)]);
        $this->c = Competition::create(['title' => 'Meeting fictif', 'level' => 'departemental', 'kind' => 'individuel',
            'starts_on' => '2026-12-12', 'ends_on' => '2026-12-12', 'venue' => 'Piscine fictive', 'city' => 'Villefictive', 'pool_length' => 25,
            'is_published' => true, 'response_deadline' => '2026-12-10', 'meeting_point' => 'Parking de la piscine', 'departure_at' => '2026-12-12 07:30:00']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function account(string $role, string $first): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    /** Famille fictive : un compte, un nageur convoqué. @return array{0: User, 1: CompetitionAttendance} */
    private function family(string $first, string $last): array
    {
        $u = $this->account('user', 'Parent' . $first);
        $s = PlanningSwimmer::create(['first_name' => $first, 'last_name' => $last, 'birth_year' => 2014, 'gender' => 'F', 'is_active' => true]);
        $s->linkAccount($u, 'Mère');

        return [$u, CompetitionAttendance::create(['competition_id' => $this->c->id, 'planning_swimmer_id' => $s->id, 'status' => 'convoque'])];
    }

    private function phone(User $u): string
    {
        [$pub] = WebPushCrypto::newKeyPair();
        $endpoint = 'https://push.example.test/' . $u->id;
        $this->actingAs($u)->postJson(route('push.subscribe'), ['endpoint' => $endpoint, 'keys' => ['p256dh' => WebPushCrypto::b64($pub), 'auth' => WebPushCrypto::b64(random_bytes(16))]]);

        return $endpoint;
    }

    private function sentTo(): array
    {
        return collect(Http::recorded())->map(fn ($r) => $r[0]->url())->filter(fn ($u) => str_starts_with($u, 'https://push.example.test/'))->values()->all();
    }

    public function test_reponses_des_familles_et_recapitulatif(): void
    {
        [$uLeo, $leo] = $this->family('Léo', 'Martin');
        [$uZoe, $zoe] = $this->family('Zoé', 'Fictif');
        [$uIna, $ina] = $this->family('Inès', 'Petit');
        [$uTom, $tom] = $this->family('Tom', 'Durand');
        [, $sans] = $this->family('Noé', 'Roux');

        // Le formulaire propose les 4 déplacements et les autres nageurs engagés à cocher
        $this->actingAs($uTom)->get(route('user.competitions.index'))->assertOk()
            ->assertSee('Notre déplacement')->assertSee('Nous cherchons une place en voiture')
            ->assertSee('Nous participons au covoiturage au lieu de rendez-vous')->assertSee('Nous partons à la compétition seuls ou avec')
            ->assertSee('Nous nous rendons directement au lieu de la compétition')->assertSee('Parking de la piscine')
            ->assertSee('Léo M.')->assertSee('maps/search', false)->assertSee('waze.com', false);

        // Léo conduit : 2 places à l'aller, 1 au retour, téléphone partagé
        $this->actingAs($uLeo)->put(route('user.competitions.respond', $leo), ['status' => 'confirme', 'travel_mode' => 'covoiturage',
            'seats_offered' => 2, 'seats_return' => 1, 'driver_phone' => '06 00 00 00 00', 'share_phone' => 1, 'adults_count' => 1])->assertSessionHas('success');
        // Zoé et Inès cherchent une place (Zoé : aller seulement)
        $this->actingAs($uZoe)->put(route('user.competitions.respond', $zoe), ['status' => 'confirme', 'travel_mode' => 'cherche_place', 'needs_seat' => 1]);
        $this->actingAs($uIna)->put(route('user.competitions.respond', $ina), ['status' => 'confirme', 'travel_mode' => 'cherche_place']);
        // Tom part seul avec Léo coché (et un id d'une autre compétition, ignoré)
        $this->actingAs($uTom)->put(route('user.competitions.respond', $tom), ['status' => 'confirme', 'travel_mode' => 'seul', 'travel_with' => [$leo->id, 99999]]);

        $this->assertSame([2, 1, true], [$leo->fresh()->seats_offered, $leo->fresh()->seats_return, $leo->fresh()->share_phone]);
        $this->assertSame([true, false], [$zoe->fresh()->needs_seat, $zoe->fresh()->needs_seat_return]);
        $this->assertSame([true, true], [$ina->fresh()->needs_seat, $ina->fresh()->needs_seat_return]); // rien coché = aller et retour
        $this->assertSame([$leo->id], $tom->fresh()->travel_with);

        // Covoiturage sans place : refusé
        $this->actingAs($uLeo)->put(route('user.competitions.respond', $leo), ['status' => 'confirme', 'travel_mode' => 'covoiturage', 'seats_offered' => 0])
            ->assertSessionHasErrors('seats_offered');

        // Récapitulatif côté famille : noms abrégés, bilan, Je l'emmène pour la famille qui conduit
        $this->actingAs($uLeo)->get(route('user.competitions.index'))->assertOk()
            ->assertSee('Déplacement et covoiturage')->assertSee('id="deplacement-' . $this->c->id . '"', false)
            ->assertSeeInOrder(['Aller', '2 place(s) proposée(s) · 2 demandée(s) · 0 placé(s)', 'Retour', '1 place(s) proposée(s) · 1 demandée(s)'])
            ->assertSee('Voiture de la famille de Léo M.')->assertSee('06 00 00 00 00')
            ->assertSee("Je l'emmène", false)->assertSee('Tom D.')->assertSee('avec Léo M.')->assertSeeInOrder(['Déplacement non précisé', 'Noé R.'])
            ->assertSee('Adultes accompagnateurs annoncés : <strong>1</strong>', false)->assertDontSee('Zoé FICTIF')->assertDontSee('Inès PETIT');
        // Une famille qui ne conduit pas n'a pas le bouton et ne voit pas le téléphone
        $this->actingAs($uZoe)->get(route('user.competitions.index'))->assertDontSee(route('user.competitions.rides.store', $leo), false)->assertDontSee('06 00 00 00 00');

        // Page publique : seulement familles convoquées et encadrement
        $this->actingAs($uZoe)->get(route('competitions.show', $this->c))->assertSee('Déplacement et covoiturage');
        $this->actingAs($this->account('user', 'Autre'))->get(route('competitions.show', $this->c))->assertDontSee('Déplacement et covoiturage');
        auth()->logout();
        $this->get(route('competitions.show', $this->c))->assertDontSee('Déplacement et covoiturage');
        $this->assertNotNull($sans);
    }

    public function test_je_l_emmene_notification_et_nettoyage(): void
    {
        [$uLeo, $leo] = $this->family('Léo', 'Martin');
        [$uZoe, $zoe] = $this->family('Zoé', 'Fictif');
        [$uIna, $ina] = $this->family('Inès', 'Petit');
        $leo->update(['status' => 'confirme', 'travel_mode' => 'covoiturage', 'seats_offered' => 1, 'seats_return' => 1]);
        $zoe->update(['status' => 'confirme', 'travel_mode' => 'cherche_place', 'needs_seat' => true, 'needs_seat_return' => true]);
        $ina->update(['status' => 'confirme', 'travel_mode' => 'cherche_place', 'needs_seat' => true]);
        $phoneZoe = $this->phone($uZoe);

        // Seule la famille du conducteur peut prendre un nageur
        $this->actingAs($uZoe)->post(route('user.competitions.rides.store', $leo), ['passenger' => $zoe->id, 'leg' => 'aller'])->assertForbidden();
        Http::fake(['push.example.test/*' => Http::response('', 201)]);
        $this->actingAs($uLeo)->post(route('user.competitions.rides.store', $leo), ['passenger' => $zoe->id, 'leg' => 'aller'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Zoé part dans votre voiture (aller)'));
        $this->assertSame([$phoneZoe], $this->sentTo()); // la famille de Zoé est prévenue

        // Voiture pleine à l'aller ; Inès ne cherche pas de retour
        $this->post(route('user.competitions.rides.store', $leo), ['passenger' => $ina->id, 'leg' => 'aller'])->assertSessionHasErrors('ride');
        $this->post(route('user.competitions.rides.store', $leo), ['passenger' => $ina->id, 'leg' => 'retour'])->assertSessionHasErrors('ride');
        $this->post(route('user.competitions.rides.store', $leo), ['passenger' => $zoe->id, 'leg' => 'retour'])->assertSessionHas('success');
        $this->assertSame(2, CompetitionRide::count());

        $this->get(route('user.competitions.index'))->assertSee('Aller (1/1) :')->assertSee('Zoé F.')->assertSee('Retirer Zoé F. de la voiture', false);

        // La famille du passager peut se retirer ; un tiers non
        $ride = CompetitionRide::where('leg', 'retour')->first();
        $this->actingAs($uIna)->delete(route('user.competitions.rides.destroy', $ride))->assertForbidden();
        $this->actingAs($uZoe)->delete(route('user.competitions.rides.destroy', $ride))->assertSessionHas('success');

        // Le conducteur réduit ses places à 0 à l'aller : Zoé est retirée ; Zoé absente : plus de place non plus
        $this->actingAs($uLeo)->put(route('user.competitions.respond', $leo), ['status' => 'confirme', 'travel_mode' => 'covoiturage', 'seats_offered' => 0, 'seats_return' => 2]);
        $this->assertSame(0, CompetitionRide::count());
        $this->post(route('user.competitions.rides.store', $leo), ['passenger' => $zoe->id, 'leg' => 'retour'])->assertSessionHas('success');
        $this->actingAs($uZoe)->put(route('user.competitions.respond', $zoe), ['status' => 'absent']);
        $this->assertSame(0, CompetitionRide::count());
        $this->assertNull($zoe->fresh()->travel_mode);
    }

    public function test_page_admin_placement_pdf_et_droits(): void
    {
        $admin = $this->account('admin', 'Admin');
        [, $leo] = $this->family('Léo', 'Martin');
        [, $zoe] = $this->family('Zoé', 'Fictif');
        $leo->update(['status' => 'confirme', 'travel_mode' => 'covoiturage', 'seats_offered' => 3, 'driver_phone' => '0611111111', 'share_phone' => false]);
        $zoe->update(['status' => 'confirme', 'travel_mode' => 'cherche_place', 'needs_seat' => true]);

        $this->actingAs($admin)->get(route('admin.competitions.entries.index', $this->c))->assertSee(route('admin.competitions.travel.show', $this->c), false);
        $this->get(route('admin.competitions.travel.show', $this->c))->assertOk()
            ->assertSee('Léo MARTIN')->assertSee('Zoé FICTIF')->assertSee('Placer')->assertDontSee('0611111111'); // téléphone non partagé

        $this->post(route('admin.competitions.travel.rides.store', $this->c), ['driver' => $leo->id, 'passenger' => $zoe->id, 'leg' => 'aller'])->assertSessionHas('success');
        $ride = CompetitionRide::firstOrFail();
        $this->get(route('admin.competitions.travel.pdf', $this->c))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->delete(route('admin.competitions.travel.rides.destroy', [$this->c, $ride]))->assertSessionHas('success');
        $this->assertSame(0, CompetitionRide::count());

        // Fiche admin d'un convoqué : mode de déplacement
        $this->put(route('admin.competitions.entries.update', [$this->c, $zoe]), ['status' => 'confirme', 'travel_mode' => 'direct'])->assertRedirect();
        $this->assertSame(['direct', false], [$zoe->fresh()->travel_mode, $zoe->fresh()->needs_seat]);

        // CSV : colonne Déplacement
        $csv = $this->get(route('admin.competitions.entries.export', $this->c))->getContent();
        $this->assertStringContainsString('Directement sur place', $csv);

        $this->actingAs($this->account('user', 'Parent'))->get(route('admin.competitions.travel.show', $this->c))->assertForbidden();
    }

    public function test_deplacements_mutualises_choisis_par_l_encadrement(): void
    {
        $admin = $this->account('admin', 'Admin');
        [$uZoe, $zoe] = $this->family('Zoé', 'Fictif');
        [, $leo] = $this->family('Léo', 'Martin');

        // Fiche admin : les trois déplacements mutualisés sont proposés
        $this->actingAs($admin)->get(route('admin.competitions.entries.edit', [$this->c, $zoe]))->assertOk()
            ->assertSee('Déplacement mutualisé avec un autre club')->assertSee('Déplacement mutualisé club')->assertSee('Déplacement mutualisé sélection')
            ->assertSee('label="Organisé par l\'encadrement"', false);
        $this->put(route('admin.competitions.entries.update', [$this->c, $zoe]), ['status' => 'confirme', 'travel_mode' => 'mutu_selection'])->assertRedirect();
        $this->put(route('admin.competitions.entries.update', [$this->c, $leo]), ['status' => 'confirme', 'travel_mode' => 'mutu_autre_club'])->assertRedirect();
        $this->assertSame('mutu_selection', $zoe->fresh()->travel_mode);

        // Récapitulatif, PDF et CSV
        $this->get(route('admin.competitions.travel.show', $this->c))->assertOk()
            ->assertSee('Déplacement mutualisé sélection')->assertSee('Déplacement mutualisé avec un autre club');
        $this->get(route('admin.competitions.travel.pdf', $this->c))->assertOk();
        $this->assertStringContainsString('Déplacement mutualisé sélection', $this->get(route('admin.competitions.entries.export', $this->c))->getContent());

        // Famille : l'information s'affiche ; elle ne peut pas choisir ce mode elle-même, et une réponse sans mode le garde
        $this->actingAs($uZoe)->get(route('user.competitions.index'))->assertOk()
            ->assertSee('Déplacement organisé par l\'encadrement', false)->assertSee('Déplacement mutualisé sélection');
        $this->put(route('user.competitions.respond', $zoe), ['status' => 'confirme', 'travel_mode' => 'mutu_club'])->assertSessionHasErrors('travel_mode');
        $this->put(route('user.competitions.respond', $zoe), ['status' => 'confirme'])->assertSessionHas('success');
        $this->assertSame('mutu_selection', $zoe->fresh()->travel_mode);
        // … mais elle peut choisir un autre déplacement
        $this->put(route('user.competitions.respond', $zoe), ['status' => 'confirme', 'travel_mode' => 'direct'])->assertSessionHas('success');
        $this->assertSame('direct', $zoe->fresh()->travel_mode);
    }

    public function test_rappels_trois_jours_avant_et_la_veille(): void
    {
        [$uLeo, $leo] = $this->family('Léo', 'Martin');
        [$uZoe, $zoe] = $this->family('Zoé', 'Fictif');
        [$uIna, $ina] = $this->family('Inès', 'Petit');
        $leo->update(['status' => 'confirme', 'travel_mode' => 'covoiturage', 'seats_offered' => 1]);
        $zoe->update(['status' => 'confirme', 'travel_mode' => 'cherche_place', 'needs_seat' => true]);
        $ina->update(['status' => 'confirme', 'travel_mode' => 'cherche_place', 'needs_seat' => true]);
        [$pLeo, $pZoe, $pIna] = [$this->phone($uLeo), $this->phone($uZoe), $this->phone($uIna)];
        CompetitionRide::create(['competition_id' => $this->c->id, 'driver_attendance_id' => $leo->id, 'passenger_attendance_id' => $zoe->id, 'leg' => 'aller']);

        // J-3 (compétition le 12, on est le 9) : Inès n'a pas de place → la famille qui conduit est prévenue
        Carbon::setTestNow(Carbon::parse('2026-12-09 18:30:00', 'Europe/Paris'));
        Http::fake(['push.example.test/*' => Http::response('', 201)]);
        $this->artisan('cnbb:rappels-du-soir', ['--force' => true])->assertSuccessful();
        $this->assertSame([$pLeo], $this->sentTo());

        // Veille : chaque famille reçoit le rendez-vous et sa voiture
        Carbon::setTestNow(Carbon::parse('2026-12-11 18:30:00', 'Europe/Paris'));
        Http::fake(['push.example.test/*' => Http::response('', 201)]);
        $this->artisan('cnbb:rappels-du-soir', ['--force' => true])->assertSuccessful();
        $this->assertEqualsCanonicalizing([$pLeo, $pZoe, $pIna], $this->sentTo());
    }
}
