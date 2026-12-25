<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MemberCategory;
use App\Models\Membership;
use App\Models\RegistrationRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pré-inscription en ligne : parcours famille (sans aucune donnée de santé), PDF, suivi et enregistrement par le secrétariat.
 * Données fictives. Lancer : php artisan test --filter=RegistrationOnlineTest
 */
class RegistrationOnlineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00')); // saison 2026-2027
        Storage::fake('local');
        config(['mail.default' => 'array']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'display_name' => $slug, 'level' => 0]);
        $u = User::create(['name' => "Test {$slug}", 'email' => "{$slug}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    /** Dossier complet : un adulte (renouvellement) et une enfant (nouvelle). */
    private function fillDossier(): RegistrationRequest
    {
        $this->post(route('registration.create'))->assertRedirect();
        $r = RegistrationRequest::firstOrFail();
        $t = $r->token;

        $this->post(route('registration.save', [$t, 'adherents']), ['s' => [
            ['last_name' => 'fictif', 'first_name' => 'paul', 'birth_date' => '1985-04-02', 'birth_place' => 'Villefictive', 'sex' => 'M', 'nationality' => 'Française', 'situation' => 'renouvellement'],
            ['last_name' => 'Fictif', 'first_name' => 'Léa', 'birth_date' => '2015-06-10', 'sex' => 'F', 'nationality' => 'Française', 'situation' => 'nouveau'],
        ]])->assertRedirect(route('registration.step', [$t, 'coordonnees']));

        // Mineure : responsable légal obligatoire
        $coords = ['address' => '1 rue Fictive', 'postal_code' => '79300', 'city' => 'Villefictive', 'email1' => 'famille@example.test',
            'mobile1' => '0600000000', 'payment_certificate' => '1'];
        $this->post(route('registration.save', [$t, 'coordonnees']), $coords)->assertSessionHasErrors('guardian_name');
        $this->post(route('registration.save', [$t, 'coordonnees']), $coords + ['guardian_name' => 'FICTIF Paul', 'guardian_relation' => 'Père'])->assertRedirect();

        $r->refresh()->load('swimmers');
        [$paul, $lea] = [$r->swimmers[0], $r->swimmers[1]];
        $adultes = MemberCategory::where('code', 'ADULTES')->value('id');
        $enf = MemberCategory::where('code', 'ENF-INITIATION')->value('id');
        $this->post(route('registration.save', [$t, 'pratique']), ['p' => [
            $paul->id => ['practice' => 'loisir', 'member_category_id' => $adultes],
            $lea->id => ['practice' => 'competition', 'member_category_id' => $enf, 'group_wish' => 'Avenirs'],
        ]])->assertRedirect();

        // Compétitrice : autorisation antidopage demandée
        $auth = ['adhesion' => '1', 'urgence' => '1', 'reglement' => '1'];
        $this->post(route('registration.save', [$t, 'autorisations']), ['auth' => $auth, 'signer' => 'FICTIF Paul', 'img' => [$paul->id => '1', $lea->id => '0']])
            ->assertSessionHasErrors('auth.antidopage');
        $this->post(route('registration.save', [$t, 'autorisations']), ['auth' => $auth + ['antidopage' => '1'], 'signer' => 'FICTIF Paul', 'img' => [$paul->id => '1', $lea->id => '0']])->assertRedirect();

        $this->post(route('registration.save', [$t, 'reglement']), ['mode' => 'cheques', 'cheques' => 3, 'payer' => 'FICTIF Paul', 'bank' => 'Banque fictive'])->assertRedirect();

        return $r->refresh();
    }

    public function test_parcours_famille_et_pdf(): void
    {
        $this->get(route('registration.start'))->assertOk()->assertSeeText('Ma pré-inscription en ligne')->assertSeeText('Et la santé ?');
        $r = $this->fillDossier();
        $t = $r->token;
        [$paul, $lea] = [$r->swimmers[0], $r->swimmers[1]];

        // Noms mis en forme, remise famille (2 adhésions : -10 € sur la moins chère)
        $this->assertSame(['FICTIF', 'Paul'], [$paul->last_name, $paul->first_name]);
        $this->assertSame([21000, 0], [$paul->price_cents, $paul->discount_cents]);
        $this->assertSame([17500, 1000], [$lea->price_cents, $lea->discount_cents]);
        $this->assertSame(37500, \App\Support\Registration::total($r));
        $this->assertSame(['15/09/2026' => 12500, '15/10/2026' => 12500, '15/11/2026' => 12500], \App\Support\Registration::chequePlan($r));

        // Pièce jointe (photo de Léa), privée
        $this->post(route('registration.upload', $t), ['kind' => 'photo', 'swimmer' => $lea->id, 'file' => UploadedFile::fake()->image('photo.jpg')])->assertSessionHas('success');
        Storage::disk('local')->assertExists($r->files()->first()->path);
        $this->post(route('registration.upload', $t), ['kind' => 'photo', 'file' => UploadedFile::fake()->create('virus.exe', 3)])->assertSessionHasErrors('file');

        // Dernière étape : vérification et envoi, aucune question de santé
        $this->get(route('registration.step', [$t, 'envoi']))->assertOk()->assertSee('375,00 €')
            ->assertSee('Envoyer ma pré-inscription')->assertDontSee('QS – SPORT')->assertDontSee('Fiche sanitaire de liaison')->assertDontSee('health[', false);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('registration_swimmers', 'health_result'));
        $this->post(route('registration.finish', $t))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame('envoye', $r->refresh()->status);
        $this->assertNotNull($r->submitted_at);

        // Récapitulatif, PDF sans santé, lien secret
        $this->get(route('registration.show', $t))->assertOk()->assertSee('Envoyé en ligne')->assertSee('375,00 €')
            ->assertSee("Léa : une photo d&#039;identité", false)->assertDontSee('certificat médical')->assertSee('noindex', false);
        $this->get(route('registration.pdf', $t))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/inscription/dossier/' . str_repeat('a', 48))->assertNotFound();
        $this->get(route('pricing'))->assertOk()->assertSee(route('registration.start'), false);
    }

    public function test_suivi_et_enregistrement_par_le_secretariat(): void
    {
        $r = $this->fillDossier();
        $this->post(route('registration.finish', $r->token))->assertOk();
        // Fiche déjà connue pour Paul : retrouvée par nom, prénom et date de naissance
        $existing = Member::create(['last_name' => 'Fictif', 'first_name' => 'Paul', 'gender' => 'M', 'birth_date' => '1985-04-02', 'city' => 'Ancienne']);

        $this->actingAs($this->user('user'))->get(route('admin.members.registrations.index'))->assertForbidden();
        $admin = $this->user('admin');
        $this->actingAs($admin)->get(route('admin.members.registrations.index'))->assertOk()->assertSee($r->reference)->assertSee('Envoyé en ligne');
        $this->get(route('admin.members.registrations.show', $r))->assertOk()->assertSee('Fiche existante trouvée')->assertSee('Nouvelle fiche')
            ->assertSee('Banque fictive')->assertDontSee('Santé');
        $this->get(route('admin.members.registrations.pdf', $r))->assertOk();
        $this->actingAs($this->user('editor'))->get(route('editor.members.registrations.show', $r))->assertOk();
        $this->actingAs($admin);

        $this->put(route('admin.members.registrations.update', $r), ['status' => 'papier_recu', 'notes' => 'Chèques reçus'])->assertSessionHas('success');
        $this->assertNotNull($r->fresh()->paper_received_at);

        $this->post(route('admin.members.registrations.import', $r))->assertSessionHas('success', fn ($m) => str_contains($m, '1 fiche(s) créée(s), 1 mise(s) à jour'));
        $this->assertSame('Villefictive', $existing->fresh()->city);
        $lea = Member::where('first_name', 'Léa')->firstOrFail();
        $this->assertFalse($lea->image_rights);
        $this->assertSame('FICTIF Paul', $lea->guardians[0]['name']);
        $m = Membership::where('member_id', $lea->id)->where('season', '2026-2027')->firstOrFail();
        $this->assertSame([17500, 1000, 16500, 'nouveau'], [$m->price_cents, $m->discount_cents, $m->amount_cents, $m->situation]);
        $this->assertSame(3, $m->payments()->count());
        $this->assertStringContainsString($r->reference, $m->observations);
        $this->assertSame('importe', $r->fresh()->status);

        // Deuxième enregistrement : pas de doublon
        $this->post(route('admin.members.registrations.import', $r))->assertSessionHas('success');
        $this->assertSame(2, Member::count());
        $this->assertSame(3, $m->payments()->count());

        // Dossier pris en charge : plus modifiable en ligne
        $this->get(route('registration.step', [$r->token, 'adherents']))->assertRedirect(route('registration.show', $r->token));

        // Renouvellement pré-rempli depuis un compte rattaché
        $parent = $this->user('parent');
        $existing->linkAccount($parent, 'Nageur');
        $this->actingAs($parent)->get(route('registration.start'))->assertSee('Renouvellement pré-rempli');
        $this->post(route('registration.create'), ['prefill' => 1])->assertRedirect();
        $new = RegistrationRequest::latest('id')->first();
        $this->assertSame(['Paul', 'renouvellement'], [$new->swimmers->first()->first_name, $new->swimmers->first()->situation]);
    }
}
