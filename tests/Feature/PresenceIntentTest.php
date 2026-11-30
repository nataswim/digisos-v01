<?php

namespace Tests\Feature;

use App\Models\PlanningGroup;
use App\Models\PlanningSlot;
use App\Models\PlanningSwimmer;
use App\Models\PresenceIntent;
use App\Models\PresenceRecord;
use App\Models\PresenceSession;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Mes présences : la famille annonce si le nageur vient aux prochaines séances ; le coach voit les prévisions
 * et la feuille d'appel est pré-remplie. Données fictives.
 * Lancer : php artisan test --filter=PresenceIntentTest
 */
class PresenceIntentTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private PlanningGroup $group;

    private PlanningSlot $mardi;

    private PlanningSlot $jeudi;

    private PlanningSwimmer $leo;

    private PlanningSwimmer $emma;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        // Lundi 23 novembre 2026, 10 h : période scolaire (config club.vacances)
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00'));

        $this->group = PlanningGroup::create(['name' => 'Avenirs', 'slug' => 'avenirs', 'section' => 'Jeunesse', 'is_active' => true]);
        $this->mardi = PlanningSlot::create(['planning_group_id' => $this->group->id, 'period' => 'scolaire', 'day_of_week' => 2, 'starts_at' => '18:00', 'ends_at' => '19:30', 'location' => 'Piscine fictive', 'is_active' => true]);
        $this->jeudi = PlanningSlot::create(['planning_group_id' => $this->group->id, 'period' => 'scolaire', 'day_of_week' => 4, 'starts_at' => '18:00', 'ends_at' => '19:30', 'is_active' => true]);
        // Créneau des vacances : ne doit pas apparaître en période scolaire
        PlanningSlot::create(['planning_group_id' => $this->group->id, 'period' => 'vacances', 'day_of_week' => 3, 'starts_at' => '10:00', 'ends_at' => '11:30', 'is_active' => true]);

        $this->leo = PlanningSwimmer::create(['first_name' => 'Léo', 'last_name' => 'Fictif', 'birth_year' => 2014, 'gender' => 'M', 'is_active' => true]);
        $this->emma = PlanningSwimmer::create(['first_name' => 'Emma', 'last_name' => 'Exemple', 'birth_year' => 2014, 'gender' => 'F', 'is_active' => true]);
        $this->group->swimmers()->attach([$this->leo->id, $this->emma->id]);

        $this->parent = $this->account('user', 'Marie');
        $this->leo->linkAccount($this->parent, 'Mère');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function account(string $role, string $first = 'Compte'): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    public function test_la_famille_voit_les_seances_de_la_semaine_et_repond(): void
    {
        $this->actingAs($this->parent)->get(route('user.presence-intents.index'))->assertOk()
            ->assertSee('Léo Fictif')->assertSee('Mardi 24 novembre')->assertSee('Jeudi 26 novembre')
            ->assertSee('Attendu(e)')->assertDontSee('10 h')->assertDontSee('Emma');

        // Carte sur le tableau de bord
        $this->get(route('user.dashboard'))->assertOk()->assertSee('Prochain entraînement')->assertSee('Mardi 24 novembre');

        // Absence avec motif, puis la mère change d'avis (la dernière réponse compte)
        $this->put(route('user.presence-intents.update'), ['swimmer' => $this->leo->id, 'slot' => $this->mardi->id, 'date' => '2026-11-24', 'status' => 'absent', 'reason' => 'malade', 'comment' => 'Fièvre'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('presence_intents', ['planning_swimmer_id' => $this->leo->id, 'status' => 'absent', 'reason' => 'malade', 'responded_by' => $this->parent->id]);
        $this->get(route('user.presence-intents.index'))->assertSee('Absent(e)')->assertSee('Fièvre');

        $this->put(route('user.presence-intents.update'), ['swimmer' => $this->leo->id, 'slot' => $this->mardi->id, 'date' => '2026-11-24', 'status' => 'present']);
        $this->assertSame(['present', null], [PresenceIntent::first()->status, PresenceIntent::first()->reason]);
        $this->assertSame(1, PresenceIntent::count());
    }

    public function test_les_reponses_sont_controlees(): void
    {
        $this->actingAs($this->parent);

        // Nageur non rattaché au compte
        $this->put(route('user.presence-intents.update'), ['swimmer' => $this->emma->id, 'slot' => $this->mardi->id, 'date' => '2026-11-24', 'status' => 'absent'])->assertForbidden();
        // Mauvais jour pour ce créneau
        $this->put(route('user.presence-intents.update'), ['swimmer' => $this->leo->id, 'slot' => $this->mardi->id, 'date' => '2026-11-25', 'status' => 'absent'])->assertSessionHas('error');
        // Séance déjà commencée
        Carbon::setTestNow(Carbon::parse('2026-11-24 18:05:00'));
        $this->put(route('user.presence-intents.update'), ['swimmer' => $this->leo->id, 'slot' => $this->mardi->id, 'date' => '2026-11-24', 'status' => 'absent'])->assertSessionHas('error');
        $this->assertSame(0, PresenceIntent::count());

        // Un visiteur est renvoyé vers son espace
        $this->actingAs($this->account('visitor'))->get(route('user.presence-intents.index'))->assertRedirect(route('visitor.dashboard'));
    }

    public function test_absence_sur_une_periode_et_vacances(): void
    {
        $this->actingAs($this->parent);

        // Du 24/11 au 3/12 : mardis 24/11, 1/12 et jeudis 26/11, 3/12
        $this->post(route('user.presence-intents.range'), ['swimmer' => $this->leo->id, 'from' => '2026-11-24', 'to' => '2026-12-03', 'mode' => 'absent', 'reason' => 'familial'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '4 séance(s)'));
        $this->assertSame(4, PresenceIntent::where('status', 'absent')->count());

        // Annulation sur une partie de la période
        $this->post(route('user.presence-intents.range'), ['swimmer' => $this->leo->id, 'from' => '2026-12-01', 'to' => '2026-12-03', 'mode' => 'present']);
        $this->assertSame(2, PresenceIntent::count());

        // Pendant les vacances de Noël : planning des vacances (mercredi 10 h), plus les créneaux scolaires
        Carbon::setTestNow(Carbon::parse('2026-12-21 08:00:00'));
        $this->get(route('user.presence-intents.index'))->assertOk()->assertSee('Mercredi 23 décembre')->assertDontSee('Mardi 22 décembre')
            ->assertSee('planning des vacances : Noël');
    }

    public function test_le_coach_voit_les_previsions_et_la_feuille_pre_remplie(): void
    {
        $coach = $this->account('coach', 'Coach');
        PresenceIntent::create(['planning_slot_id' => $this->mardi->id, 'date' => '2026-11-24', 'planning_swimmer_id' => $this->leo->id,
            'status' => 'absent', 'reason' => 'blessure', 'comment' => 'Poignet', 'responded_by' => $this->parent->id]);

        $this->actingAs($coach)->get(route('coach.dashboard'))->assertOk()->assertSee('Absences annoncées')->assertSee('Léo F.')->assertSee('Blessure');
        $this->get(route('coach.presence.index', ['date' => '2026-11-24']))->assertOk()
            ->assertSee('1</strong> attendu', false)->assertSee('1</strong> absent annoncé', false);

        $this->post(route('coach.presence.open'), ['slot' => $this->mardi->id, 'date' => '2026-11-24'])->assertRedirect();
        $session = PresenceSession::first();
        $html = $this->get(route('coach.presence.show', $session))->assertOk()
            ->assertSee('Absence annoncée · Blessure')->assertSee('Absence annoncée : Blessure · Poignet')->getContent();
        $this->assertMatchesRegularExpression('/value="excuse"\s+id="st-' . $this->leo->id . '-excuse"\s+autocomplete="off"\s+checked/', $html);

        // Appel : Léo est finalement venu → « annoncé absent mais venu » ; Emma absente sans prévenir
        $this->put(route('coach.presence.update', $session), ['status' => [$this->leo->id => 'present', $this->emma->id => 'absent']])->assertRedirect();
        $this->assertSame(2, PresenceRecord::count());
        $s = app(\App\Services\PresenceStats::class)->intentsSummary(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));
        $this->assertSame([2, 50, 1, 1, 1], [$s['records'], $s['answer_rate'], $s['announced_absent'], $s['absent_but_came'], $s['unannounced_absences']]);
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00'));
        $this->get(route('coach.assiduity.index'))->assertOk()->assertSee('Annonces des familles')->assertSee('50 %');
    }
}
