<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionAttendance;
use App\Models\PlanningGroup;
use App\Models\PlanningSlot;
use App\Models\PlanningSwimmer;
use App\Models\PresenceIntent;
use App\Models\PushBroadcast;
use App\Models\PushSubscription;
use App\Models\Role;
use App\Models\User;
use App\Services\MessageService;
use App\Services\WebPush\WebPushCrypto;
use App\Support\TrainingCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Application installable (PWA) et notifications Web Push : chiffrement, abonnements, préférences,
 * envois automatiques (messages, convocations, rappels du soir) et envois à la main. Données fictives.
 * Lancer : php artisan test --filter=PushNotificationTest
 */
class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    /** Clés « navigateur » de chaque abonnement fictif, pour déchiffrer ce qui est envoyé. */
    private array $browserKeys = [];

    /** Réponse du service de notification (201 = remise, 410 = application supprimée du téléphone). */
    private int $pushStatus = 201;

    protected function setUp(): void
    {
        parent::setUp();
        $vapid = WebPushCrypto::generateKeys();
        config(['services.webpush' => ['public_key' => $vapid['public'], 'private_key' => $vapid['private'], 'subject' => 'https://example.test']]);
        Http::fake(['push.example.test/*' => fn () => Http::response('', $this->pushStatus), 'geo.api.gouv.fr/*' => Http::response([])]);
        Notification::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function account(string $role = 'user', string $first = 'Compte'): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    /** Abonne un téléphone fictif au compte, par la vraie route. */
    private function phone(User $user): string
    {
        [$pub, $priv] = WebPushCrypto::newKeyPair();
        $auth = random_bytes(16);
        $endpoint = 'https://push.example.test/send/' . $this->n . '-' . bin2hex(random_bytes(4));
        $this->browserKeys[$endpoint] = [WebPushCrypto::b64($priv), WebPushCrypto::b64($pub), WebPushCrypto::b64($auth)];

        $this->actingAs($user)->postJson(route('push.subscribe'), [
            'endpoint' => $endpoint,
            'keys' => ['p256dh' => WebPushCrypto::b64($pub), 'auth' => WebPushCrypto::b64($auth)],
        ], ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14)'])->assertOk();

        return $endpoint;
    }

    /** Abonne un téléphone fictif sans compte (visiteur non connecté). */
    private function guestPhone(): string
    {
        [$pub, $priv] = WebPushCrypto::newKeyPair();
        $auth = random_bytes(16);
        $endpoint = 'https://push.example.test/send/invite-' . bin2hex(random_bytes(4));
        $this->browserKeys[$endpoint] = [WebPushCrypto::b64($priv), WebPushCrypto::b64($pub), WebPushCrypto::b64($auth)];
        auth()->logout();
        $this->postJson(route('push.subscribe'), [
            'endpoint' => $endpoint,
            'keys' => ['p256dh' => WebPushCrypto::b64($pub), 'auth' => WebPushCrypto::b64($auth)],
        ])->assertOk()->assertJson(['account' => false]);

        return $endpoint;
    }

    /** Notifications reçues (déchiffrées) par téléphone : [endpoint => [payload, …]]. */
    private function received(): array
    {
        $out = [];
        foreach (Http::recorded() as [$request]) {
            /** @var Request $request */
            if (! str_starts_with($request->url(), 'https://push.example.test/')) {
                continue;
            }
            $this->assertSame('aes128gcm', $request->header('Content-Encoding')[0]);
            $this->assertStringStartsWith('vapid t=', $request->header('Authorization')[0]);
            [$priv, $pub, $auth] = $this->browserKeys[$request->url()];
            $out[$request->url()][] = json_decode(WebPushCrypto::decrypt($request->body(), $priv, $pub, $auth), true);
        }

        return $out;
    }

    public function test_chiffrement_et_signature_vapid(): void
    {
        [$pub, $priv] = WebPushCrypto::newKeyPair();
        $auth = WebPushCrypto::b64(random_bytes(16));
        $body = WebPushCrypto::encrypt('{"title":"Séance annulée"}', WebPushCrypto::b64($pub), $auth);
        $this->assertSame('{"title":"Séance annulée"}', WebPushCrypto::decrypt($body, WebPushCrypto::b64($priv), WebPushCrypto::b64($pub), $auth));

        $keys = config('services.webpush');
        $header = WebPushCrypto::vapidHeader('https://push.example.test/send/1', $keys['public_key'], $keys['private_key'], 'https://example.test');
        preg_match('/t=([^,]+), k=(.+)$/', $header, $m);
        $this->assertTrue(WebPushCrypto::verifyVapid($m[1], $keys['public_key']));
        $this->assertSame('https://push.example.test', json_decode(WebPushCrypto::unb64(explode('.', $m[1])[1]), true)['aud']);
    }

    public function test_page_application_et_fichiers_de_l_application(): void
    {
        $this->get(route('app.install'))->assertOk()
            ->assertSee('Installer en 3 gestes')->assertSee('Sur l\'écran d\'accueil', false)->assertSee('Me connecter')
            ->assertSee('rel="manifest"', false)->assertSee('apple-touch-icon', false)
            ->assertSee('app-btn--install', false)->assertSee('app-btn--notif', false)->assertDontSee('hero-video', false);
        $this->get(route('home'))->assertSee('Application CNBB')->assertSee(route('app.install'), false);

        $user = $this->account();
        $this->actingAs($user)->get(route('app.install'))->assertOk()
            ->assertSee('id="push-box"', false)->assertSee('Séances : rappel la veille et nouvelles séances du coach')->assertSee('Aucun téléphone');

        config(['services.webpush.public_key' => null]);
        $this->get(route('app.install'))->assertSee('bientôt disponibles');

        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame(['CNBB', 'standalone'], [$manifest['short_name'], $manifest['display']]);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
    }

    public function test_abonnement_preferences_et_desabonnement(): void
    {
        $alice = $this->account('user', 'Alice');
        $endpoint = $this->phone($alice);
        $this->assertSame('Android', PushSubscription::first()->device);
        $this->get(route('app.install'))->assertSee('Android');

        // Même téléphone, autre compte connecté : il passe au nouveau compte
        $bruno = $this->account('user', 'Bruno');
        $this->actingAs($bruno)->postJson(route('push.subscribe'), [
            'endpoint' => $endpoint, 'keys' => ['p256dh' => $this->browserKeys[$endpoint][1], 'auth' => $this->browserKeys[$endpoint][2]],
        ])->assertOk();
        $this->assertSame([$bruno->id], PushSubscription::pluck('user_id')->all());

        // Préférences : tout coché par défaut, on retire les actualités
        $this->assertTrue($bruno->fresh()->wantsPush('club'));
        $this->put(route('push.preferences'), ['types' => ['messages', 'convocations', 'seances', 'horaires']])->assertRedirect();
        $this->assertFalse($bruno->fresh()->wantsPush('club'));
        $this->assertTrue($bruno->fresh()->wantsPush('messages'));

        // Essai, puis désabonnement
        $this->postJson(route('push.test'))->assertOk()->assertJson(['sent' => 1, 'devices' => 1]);
        $this->assertSame('CNBB — notifications activées', $this->received()[$endpoint][0]['title']);
        $this->deleteJson(route('push.unsubscribe'), ['endpoint' => $endpoint])->assertOk();
        $this->assertSame(0, PushSubscription::count());

        $this->post(route('push.subscribe'), [])->assertSessionHasErrors('endpoint');
        auth()->logout();
        $this->postJson(route('push.test'))->assertUnauthorized();
    }

    public function test_nouveau_message_sans_le_contenu(): void
    {
        $parent = $this->account('user', 'Parent');
        $coach = $this->account('coach', 'Coach');
        $endpoint = $this->phone($coach);

        app(MessageService::class)->startFromMember($parent, $coach, 'Sujet confidentiel', 'Contenu confidentiel');
        $push = $this->received()[$endpoint][0];
        $this->assertSame('Nouveau message du CNBB', $push['title']);
        $this->assertStringNotContainsString('confidentiel', json_encode($push));
        $this->assertStringContainsString('/messagerie/', $push['url']);

        // Désactivé dans ses choix : plus rien
        $coach->forceFill(['preferences' => ['push' => ['messages' => false]]])->save();
        Http::fake(['push.example.test/*' => Http::response('', 201)]);
        app(MessageService::class)->startFromMember($parent, $coach->fresh(), 'Autre', 'Texte');
        $this->assertSame([], $this->received());
    }

    public function test_convocation_et_telephone_desinstalle(): void
    {
        $admin = $this->account('admin', 'Admin');
        $parent = $this->account('user', 'Parent');
        $endpoint = $this->phone($parent);
        $swimmer = PlanningSwimmer::create(['first_name' => 'Zoé', 'last_name' => 'Fictif', 'birth_year' => 2014, 'gender' => 'F', 'is_active' => true]);
        $swimmer->linkAccount($parent, 'Mère');
        $c = Competition::create(['title' => 'Meeting fictif', 'level' => 'departemental', 'kind' => 'individuel',
            'starts_on' => now()->addDays(20)->toDateString(), 'ends_on' => now()->addDays(20)->toDateString(),
            'venue' => 'Piscine', 'city' => 'Villefictive', 'pool_length' => 25, 'is_published' => true]);
        CompetitionAttendance::create(['competition_id' => $c->id, 'planning_swimmer_id' => $swimmer->id, 'status' => 'convoque']);

        $this->actingAs($admin)->post(route('admin.competitions.entries.notify', $c))
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 famille prévenue aussi sur téléphone'));
        $push = $this->received()[$endpoint][0];
        $this->assertSame('Convocation — Meeting fictif', $push['title']);
        $this->assertStringContainsString('Zoé est convoqué(e)', $push['body']);
        $this->assertStringContainsString('Villefictive', $push['body']);

        // Le téléphone a supprimé l'application : le service répond 410, l'abonnement est retiré
        $this->pushStatus = 410;
        $this->post(route('admin.competitions.entries.notify', $c), ['scope' => 'pending']);
        $this->assertSame(0, PushSubscription::count());
    }

    public function test_envoi_a_la_main_par_groupe_et_droits(): void
    {
        $coach = $this->account('coach', 'Coach');
        $parentA = $this->account('user', 'ParentA');
        $parentB = $this->account('user', 'ParentB');
        $parentC = $this->account('user', 'ParentC');
        [$a, $b, $c] = [$this->phone($parentA), $this->phone($parentB), $this->phone($parentC)];
        $parentC->forceFill(['preferences' => ['push' => ['horaires' => false]]])->save();

        $avenirs = PlanningGroup::create(['name' => 'Avenirs', 'slug' => 'avenirs', 'section' => 'competition', 'is_active' => true]);
        $jeunes = PlanningGroup::create(['name' => 'Jeunes', 'slug' => 'jeunes', 'section' => 'competition', 'is_active' => true]);
        foreach ([[$parentA, $avenirs], [$parentB, $jeunes], [$parentC, $avenirs]] as $i => [$p, $g]) {
            $s = PlanningSwimmer::create(['first_name' => "Nageur{$i}", 'last_name' => 'Fictif', 'birth_year' => 2014, 'gender' => 'M', 'is_active' => true]);
            $s->groups()->attach($g->id);
            $s->linkAccount($p, 'Mère');
        }

        $this->actingAs($parentA)->get(route('push.broadcast.create'))->assertForbidden();
        $this->actingAs($coach)->get(route('push.broadcast.create'))->assertOk()->assertSee('3</strong> compte(s) avec l\'application', false)->assertSee('Avenirs');

        $this->post(route('push.broadcast.store'), ['category' => 'horaires', 'title' => 'Séance annulée ce soir',
            'body' => 'Piscine fermée.', 'audience' => 'groups', 'groups' => [$avenirs->id], 'url' => '/groupes-et-horaires'])
            ->assertSessionHas('success', 'Notification envoyée : 1 téléphone(s) atteint(s), ajoutée dans « Mes notifications » de 2 compte(s).');
        $received = $this->received();
        $this->assertSame([$a], array_keys($received)); // B : autre groupe ; C : a refusé ce type
        $this->assertSame(url('/groupes-et-horaires'), $received[$a][0]['url']);
        $this->assertSame(1, PushBroadcast::count());
        $this->assertSame(['recipients' => 2, 'devices' => 1, 'sent' => 1, 'failed' => 0],
            PushBroadcast::first()->only(['recipients', 'devices', 'sent', 'failed']));
        // C a refusé ce type sur son téléphone mais la retrouve dans « Mes notifications » ; B non
        $this->assertSame(1, \App\Models\AppNotification::where('user_id', $parentC->id)->count());
        $this->assertSame(0, \App\Models\AppNotification::where('user_id', $parentB->id)->count());

        $this->get(route('push.broadcast.create'))->assertSee('Séance annulée ce soir')->assertSee('Coach');
        $this->post(route('push.broadcast.store'), ['category' => 'club', 'title' => 'Info', 'body' => 'Texte', 'audience' => 'groups'])
            ->assertSessionHasErrors('groups');
        $this->post(route('push.broadcast.store'), ['category' => 'club', 'title' => 'Info', 'body' => 'Texte', 'audience' => 'all', 'url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('url');
    }

    public function test_envoi_a_des_comptes_choisis(): void
    {
        $coach = $this->account('coach', 'Coach');
        [$a, $b, $c] = [$this->account('user', 'Alice'), $this->account('user', 'Bruno'), $this->account('user', 'Chloe')];
        [$pa, $pb, $pc] = [$this->phone($a), $this->phone($b), $this->phone($c)];
        $sansTelephone = $this->account('user', 'Denis');
        $s = PlanningSwimmer::create(['first_name' => 'Zoé', 'last_name' => 'Fictif', 'birth_year' => 2014, 'gender' => 'F', 'is_active' => true]);
        $s->linkAccount($a, 'Mère');

        // Liste : membres ayant l'application (les autres sont masqués, affichables avec l'interrupteur), avec leurs nageurs
        $html = $this->actingAs($coach)->get(route('push.broadcast.create'))->assertOk()
            ->assertSee('3</strong> membre(s) ont l\'application', false)->assertSee('Alice Fictif')->assertSee('nageur(s) : Zoé')
            ->assertSee('id="u-' . $b->id . '"', false)->assertSee('sans l\'appli', false)->getContent();
        $avant = substr($html, 0, strpos($html, 'id="u-' . $sansTelephone->id . '"'));
        $this->assertMatchesRegularExpression('/data-app="0"\s+hidden\s*>/', substr($avant, strrpos($avant, '<li')));

        $this->post(route('push.broadcast.store'), ['category' => 'club', 'title' => 'Info fictive', 'body' => 'Texte.', 'audience' => 'users',
            'users' => [$a->id, $c->id, $sansTelephone->id]])
            ->assertSessionHas('success', 'Notification envoyée : 2 téléphone(s) atteint(s), ajoutée dans « Mes notifications » de 3 compte(s).');
        $this->assertEqualsCanonicalizing([$pa, $pc], array_keys($this->received()));
        $this->assertSame([$a->id, $c->id, $sansTelephone->id], PushBroadcast::first()->user_ids);
        $this->get(route('push.broadcast.create'))->assertSee('3 compte(s) choisi(s)');

        $this->post(route('push.broadcast.store'), ['category' => 'club', 'title' => 'Info', 'body' => 'Texte', 'audience' => 'users'])
            ->assertSessionHasErrors('users');
        $this->assertNotNull($pb);
    }

    public function test_rappels_du_soir(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 18:30:00', 'Europe/Paris')); // mardi, hors vacances
        $tomorrow = now('Europe/Paris')->addDay()->startOfDay();
        $group = PlanningGroup::create(['name' => 'Avenirs', 'slug' => 'avenirs', 'section' => 'competition', 'is_active' => true]);
        $slot = PlanningSlot::create(['planning_group_id' => $group->id, 'period' => TrainingCalendar::periodFor($tomorrow),
            'day_of_week' => $tomorrow->dayOfWeekIso, 'starts_at' => '18:00', 'ends_at' => '19:30', 'is_active' => true]);

        $parent = $this->account('user', 'Parent');
        $absentParent = $this->account('user', 'Autre');
        $endpoint = $this->phone($parent);
        $endpoint2 = $this->phone($absentParent);
        foreach ([['Zoé', $parent], ['Léo', $absentParent]] as [$first, $p]) {
            $s = PlanningSwimmer::create(['first_name' => $first, 'last_name' => 'Fictif', 'birth_year' => 2014, 'gender' => 'F', 'is_active' => true]);
            $s->groups()->attach($group->id);
            $s->linkAccount($p, 'Mère');
            if ($first === 'Léo') {
                PresenceIntent::create(['planning_slot_id' => $slot->id, 'date' => $tomorrow->toDateString(), 'planning_swimmer_id' => $s->id, 'status' => 'absent']);
            }
        }
        // Convocation sans réponse dont la date limite est demain
        $c = Competition::create(['title' => 'Interclubs fictifs', 'level' => 'departemental', 'kind' => 'individuel',
            'starts_on' => '2026-12-12', 'ends_on' => '2026-12-12', 'response_deadline' => $tomorrow->toDateString(),
            'venue' => 'Piscine', 'city' => 'Villefictive', 'pool_length' => 25, 'is_published' => true]);
        CompetitionAttendance::create(['competition_id' => $c->id, 'planning_swimmer_id' => PlanningSwimmer::where('first_name', 'Zoé')->value('id'), 'status' => 'convoque']);

        $this->artisan('cnbb:rappels-du-soir')->assertSuccessful();
        $received = $this->received();
        $this->assertArrayNotHasKey($endpoint2, $received); // Léo est annoncé absent
        $titles = collect($received[$endpoint])->pluck('title')->all();
        $this->assertSame(['Demain : entraînement', 'Rappel : Convocation — Interclubs fictifs'], $titles);
        $this->assertStringContainsString('Zoé 18 h', $received[$endpoint][0]['body']);
        $this->assertStringStartsWith('Dernier jour demain pour répondre.', $received[$endpoint][1]['body']);

        // Une seule fois par jour
        Http::fake(['push.example.test/*' => Http::response('', 201)]);
        $this->artisan('cnbb:rappels-du-soir')->expectsOutputToContain('déjà envoyés')->assertSuccessful();
        $this->assertSame([], $this->received());
    }

    public function test_menus_et_barre(): void
    {
        $coach = $this->account('coach', 'Coach');
        $this->actingAs($coach)->get(route('coach.dashboard'))->assertOk()
            ->assertSee(route('push.broadcast.create'), false)->assertSee(route('app.install'), false);
        $this->actingAs($this->account('user', 'Parent'))->get(route('user.dashboard'))->assertOk()
            ->assertSee(route('app.install'), false)->assertDontSee(route('push.broadcast.create'), false);
    }

    public function test_bandeau_d_installation_sur_le_site_et_les_espaces(): void
    {
        // Site public et espaces : bandeau présent (affiché par le script sur téléphone seulement)
        $this->get(route('home'))->assertOk()->assertSee('id="pwaBanner"', false)->assertSee('js/pwa-install.js', false)
            ->assertSee('Installez l\'application CNBB', false)->assertSee('Sur l\'écran d\'accueil', false);
        $this->actingAs($this->account('user', 'Parent'))->get(route('user.dashboard'))->assertOk()->assertSee('id="pwaBanner"', false);
        // Pas sur la page /application, qui explique déjà l'installation
        $this->get(route('app.install'))->assertOk()->assertDontSee('id="pwaBanner"', false);
        $this->assertFileExists(public_path('js/pwa-install.js'));
    }

    public function test_boutons_connexion_et_inscription_sur_telephone(): void
    {
        // Visiteur : Connexion et Inscription à côté du menu (masqués sur grand écran)
        $html = $this->get(route('home'))->assertOk()->assertSee('pm-mobile-account d-xl-none', false)->getContent();
        $bloc = substr($html, strpos($html, 'pm-mobile-account d-xl-none'), 900);
        $this->assertStringContainsString(route('login'), $bloc);
        $this->assertStringContainsString(route('register'), $bloc);
        $this->assertStringContainsString('Inscription', $bloc);

        // Connecté : pastille vers son espace, plus de Connexion ni d'Inscription
        $user = $this->account('user', 'Parent');
        $html = $this->actingAs($user)->get(route('home'))->assertOk()->getContent();
        $bloc = substr($html, strpos($html, 'pm-mobile-account d-xl-none'), 600);
        $this->assertStringContainsString('pm-round--user', $bloc);
        $this->assertStringNotContainsString(route('register'), $bloc);
    }

    public function test_telephones_sans_compte_recoivent_seulement_les_infos_du_club(): void
    {
        $admin = $this->account('admin', 'Admin');
        $parent = $this->account('user', 'Parent');
        $guest = $this->guestPhone();
        $this->assertNull(PushSubscription::first()->user_id);

        // Page /application : bouton Activer aussi pour les visiteurs, sans essai ni réglages
        $this->get(route('app.install'))->assertOk()->assertSee('id="push-box"', false)->assertSee('informations du club')
            ->assertDontSee('id="push-test"', false)->assertDontSee('Je veux recevoir');

        // Le même téléphone se connecte : rattaché au compte ; simple déconnexion : il le reste
        $keys = $this->browserKeys[$guest];
        $payload = ['endpoint' => $guest, 'keys' => ['p256dh' => $keys[1], 'auth' => $keys[2]]];
        $this->actingAs($parent)->postJson(route('push.subscribe'), $payload)->assertJson(['account' => true]);
        auth()->logout();
        $this->postJson(route('push.subscribe'), $payload)->assertJson(['account' => true]);
        $this->assertSame($parent->id, PushSubscription::first()->user_id);
        PushSubscription::query()->update(['user_id' => null]);

        // Info du club à tous : reçue ; changement d'horaire à tous ou info à un groupe : non
        $this->actingAs($admin)->post(route('push.broadcast.store'), ['category' => 'horaires', 'title' => 'Horaires', 'body' => 'Texte', 'audience' => 'all'])
            ->assertSessionHas('success');
        $this->assertSame([], $this->received());
        $this->post(route('push.broadcast.store'), ['category' => 'club', 'title' => 'Fête du club', 'body' => 'Samedi', 'audience' => 'all'])
            ->assertSessionHas('success');
        $this->assertSame('Fête du club', $this->received()[$guest][0]['title']);
        $this->assertSame(1, PushBroadcast::latest('id')->first()->guests);
        $this->get(route('push.broadcast.create'))->assertSee('1 sans compte');

        // Désabonnement par le téléphone lui-même
        auth()->logout();
        $this->deleteJson(route('push.unsubscribe'), ['endpoint' => $guest])->assertOk();
        $this->assertSame(0, PushSubscription::count());
    }

    public function test_cloche_et_mes_notifications(): void
    {
        $admin = $this->account('admin', 'Admin');
        $parent = $this->account('user', 'Parent');
        $inactif = $this->account('user', 'Ancien');
        $inactif->forceFill(['status' => 'inactive'])->save();

        // Envoi à tous : dans « Mes notifications » de chaque compte actif, même sans téléphone
        $this->actingAs($admin)->post(route('push.broadcast.store'), ['category' => 'club', 'title' => 'Assemblée générale',
            'body' => 'Vendredi à 19 h.', 'audience' => 'all', 'url' => '/groupes-et-horaires'])->assertSessionHas('success');
        $this->assertSame(0, \App\Models\AppNotification::where('user_id', $inactif->id)->count());
        // Les nouveaux messages ne sont pas copiés (la messagerie a sa propre pastille)
        app(MessageService::class)->startFromMember($parent, $admin, 'Sujet', 'Texte');
        $this->assertSame(1, \App\Models\AppNotification::where('user_id', $admin->id)->count());

        // Cloche avec le nombre de non lues, menu « Mes notifications »
        $this->actingAs($parent)->get(route('user.dashboard'))->assertOk()
            ->assertSee('aria-label="Mes notifications : 1 non lue(s)"', false)->assertSee(route('notifications.inbox'), false)
            ->assertSee('id="app-block"', false)->assertSee('Installez l\'application CNBB', false)->assertSee('data-push-hide-when-on', false);

        $this->get(route('notifications.inbox'))->assertOk()->assertSee('Mes notifications')->assertSee('Assemblée générale')
            ->assertSee('Vendredi à 19 h.')->assertSee('Nouveau')->assertSee(url('/groupes-et-horaires'), false)->assertSee('data-push-panel', false);
        // Ouverte : tout est lu
        $this->get(route('user.dashboard'))->assertSee('aria-label="Mes notifications"', false);
        $this->get(route('notifications.inbox'))->assertDontSee('badge bg-danger me-1">Nouveau', false);

        // Chaque compte ne voit que les siennes ; il faut être connecté
        $this->actingAs($admin)->get(route('notifications.inbox'))->assertOk()->assertSee('Assemblée générale');
        auth()->logout();
        $this->get(route('notifications.inbox'))->assertRedirect(route('login'));

        // Le script des notifications est chargé partout quand les clés existent
        $this->get(route('home'))->assertSee('name="cnbb-push-key"', false)->assertSee('js/push.js', false)->assertSee('data-user="guest"', false);
        $this->assertFileExists(public_path('js/push.js'));
    }

    public function test_essai_apercu_liens_rapides_et_bouton_notifier(): void
    {
        $admin = $this->account('admin', 'Admin');
        $parent = $this->account('user', 'Parent');
        $this->phone($parent);

        // Bouton « Notifier » de la liste des comptes : page d'envoi avec le compte coché
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()
            ->assertSee(e(route('push.broadcast.create', ['users' => [$parent->id]])), false);
        $html = $this->get(route('push.broadcast.create', ['users' => [$parent->id]]))->assertOk()
            ->assertSee('Aperçu sur le téléphone')->assertSee('Tester sur mes téléphones (0)')
            ->assertSee('data-url="/groupes-et-horaires"', false)->assertSee('Liens rapides')->getContent();
        $this->assertMatchesRegularExpression('/id="aud-users" value="users"\s+checked/', $html);
        $this->assertMatchesRegularExpression('/id="u-' . $parent->id . '"\s+checked/', $html);

        // Essai sans téléphone : message d'aide ; avec téléphone : seulement les siens, sans historique ni « Mes notifications »
        $data = ['category' => 'club', 'title' => 'Info', 'body' => 'Texte'];
        $this->post(route('push.broadcast.test'), $data)->assertSessionHas('error');
        $mine = $this->phone($admin);
        $this->actingAs($admin)->post(route('push.broadcast.test'), $data)->assertSessionHas('success', 'Essai envoyé sur vos téléphones : 1 reçu(s) sur 1.');
        $received = $this->received();
        $this->assertSame([$mine], array_keys($received));
        $this->assertSame('[Essai] Info', $received[$mine][0]['title']);
        $this->assertSame(0, PushBroadcast::count());
        $this->assertSame(0, \App\Models\AppNotification::count());

        // Échecs comptés dans l'historique
        $this->pushStatus = 500;
        $this->post(route('push.broadcast.store'), $data + ['audience' => 'users', 'users' => [$parent->id]])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '0 téléphone(s) atteint(s), 1 échec(s)'));
        $this->assertSame(1, PushBroadcast::first()->failed);
        $this->get(route('push.broadcast.create'))->assertSee('1 échec(s)');

        $this->actingAs($parent)->post(route('push.broadcast.test'), $data)->assertForbidden();
    }
}
