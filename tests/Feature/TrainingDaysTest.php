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
use App\Services\PresenceStats;
use App\Support\TrainingCalendar;
use App\Support\TrainingDays;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Jours d'entraînement : dans un même groupe, chacun vient 1, 2… ou toutes les séances.
 * La famille choisit ses créneaux (scolaire / vacances), le coach peut corriger ; présences, appel et statistiques suivent.
 * Données fictives. Lancer : php artisan test --filter=TrainingDaysTest
 */
class TrainingDaysTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private PlanningGroup $group;

    private PlanningSlot $mardi;

    private PlanningSlot $jeudi;

    private PlanningSlot $samedi;

    private PlanningSlot $vacances;

    private PlanningSwimmer $leo;

    private PlanningSwimmer $emma;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00')); // lundi, période scolaire

        $this->group = PlanningGroup::create(['name' => 'Avenirs', 'slug' => 'avenirs', 'section' => 'Jeunesse', 'is_active' => true]);
        $slot = fn ($period, $day, $h) => PlanningSlot::create(['planning_group_id' => $this->group->id, 'period' => $period, 'day_of_week' => $day, 'starts_at' => $h, 'ends_at' => '19:30', 'location' => 'Piscine fictive', 'is_active' => true]);
        $this->mardi = $slot('scolaire', 2, '18:00');
        $this->jeudi = $slot('scolaire', 4, '18:00');
        $this->samedi = $slot('scolaire', 6, '10:00');
        $this->vacances = $slot('vacances', 3, '10:00');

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

    private function account(string $role, string $first): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "jours{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    /** Léo : mardi et jeudi en période scolaire, réglé par la famille. */
    private function leoMardiJeudi(): void
    {
        $this->actingAs($this->parent)->put(route('user.presence-intents.days', $this->leo->id), ['period' => 'scolaire', 'slots' => [$this->mardi->id, $this->jeudi->id]])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '2 créneau(x) par semaine'));
    }

    public function test_la_famille_choisit_ses_jours_et_ne_voit_que_ses_seances(): void
    {
        // Par défaut : tous les créneaux du groupe, avec l'invitation à choisir
        $this->actingAs($this->parent)->get(route('user.presence-intents.index'))->assertOk()
            ->assertSee("Jours d'entraînement de Léo", false)->assertSee('Choisir ses jours')->assertSee('Tous les créneaux (3)')
            ->assertSee('Samedi 28 novembre');

        // Une absence déjà annoncée le samedi disparaît quand le samedi n'est plus un de ses jours
        PresenceIntent::create(['planning_slot_id' => $this->samedi->id, 'date' => '2026-11-28', 'planning_swimmer_id' => $this->leo->id, 'status' => 'absent', 'responded_by' => $this->parent->id]);
        $this->leoMardiJeudi();
        $this->assertDatabaseMissing('presence_intents', ['planning_slot_id' => $this->samedi->id, 'planning_swimmer_id' => $this->leo->id]);

        $page = $this->get(route('user.presence-intents.index'))->assertOk()
            ->assertSee('Modifier ses jours')->assertSee('mardi 18 h')->assertSee('Mardi 24 novembre')->assertSee('Jeudi 26 novembre')
            ->assertSee('Venir en plus sur un autre créneau (3 possibles)')->getContent();
        // Le samedi n'est plus demandé dans la liste principale : il n'apparaît que dans « Venir en plus »
        $this->assertStringNotContainsString('pi-' . $this->leo->id . '-' . $this->samedi->id . '-20261128', $page);
        $this->assertCount(8, TrainingCalendar::sessions($this->leo, today(), today()->addDays(27)));

        // « Je viens en plus » le samedi, puis « Ne vient plus »
        $this->put(route('user.presence-intents.update'), ['swimmer' => $this->leo->id, 'slot' => $this->samedi->id, 'date' => '2026-11-28', 'status' => 'present'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'viendra en plus'));
        $this->get(route('user.presence-intents.index'))->assertSee('Vient en plus')->assertSee('Ne vient plus');
        $this->put(route('user.presence-intents.update'), ['swimmer' => $this->leo->id, 'slot' => $this->samedi->id, 'date' => '2026-11-28', 'status' => 'absent'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Séance en plus retirée'));
        $this->assertDatabaseMissing('presence_intents', ['planning_slot_id' => $this->samedi->id, 'planning_swimmer_id' => $this->leo->id]);

        // Tout coché = « tous les créneaux » ; aucune case = ne vient pas sur la période
        $this->put(route('user.presence-intents.days', $this->leo->id), ['period' => 'scolaire', 'slots' => [$this->mardi->id, $this->jeudi->id, $this->samedi->id]]);
        $this->assertNull($this->leo->fresh()->days_scolaire_set_at);
        $this->put(route('user.presence-intents.days', $this->leo->id), ['period' => 'vacances'])->assertSessionHas('success', fn ($m) => str_contains($m, 'ne vient pas pendant les vacances'));
        $this->assertCount(0, TrainingCalendar::sessions($this->leo->fresh(), Carbon::parse('2026-12-21'), Carbon::parse('2026-12-31')));
        $this->assertGreaterThan(0, TrainingCalendar::sessions($this->emma, Carbon::parse('2026-12-21'), Carbon::parse('2026-12-31'))->count());

        // Pas pour un nageur d'un autre compte
        $this->put(route('user.presence-intents.days', $this->emma->id), ['period' => 'scolaire', 'slots' => []])->assertForbidden();
    }

    public function test_appel_du_coach(): void
    {
        $this->leoMardiJeudi();
        $coach = $this->account('coach', 'Coach');

        // Samedi : Léo n'est pas attendu (pas son jour), Emma oui
        $this->actingAs($coach)->get(route('coach.presence.index', ['date' => '2026-11-28']))->assertOk()
            ->assertSee('1</strong> attendu', false)->assertSee('1 pas leur jour');
        $session = PresenceSession::forSlot($this->samedi, Carbon::parse('2026-11-28'));
        $this->get(route('coach.presence.show', $session))->assertOk()
            ->assertSee('Emma EXEMPLE')->assertSee('Autres nageurs du groupe, pas leur jour (1)')->assertSee('Il est venu');
        // Annoncé « en plus » par la famille : compté dans les attendus et sur la feuille, marqué « En plus »
        PresenceIntent::create(['planning_slot_id' => $this->samedi->id, 'date' => '2026-11-28', 'planning_swimmer_id' => $this->leo->id, 'status' => 'present', 'responded_by' => $this->parent->id]);
        $this->get(route('coach.presence.index', ['date' => '2026-11-28']))->assertSee('2</strong> attendus', false)->assertSee('1 en plus');
        $this->get(route('coach.presence.show', $session))->assertSee('En plus')->assertDontSee('pas leur jour (1)');
        // Sans annonce, il vient quand même : le coach l'ajoute (présent)
        PresenceIntent::query()->delete();
        $this->post(route('coach.presence.add-swimmer', $session), ['swimmer' => $this->leo->id])->assertSessionHas('success');
        $this->get(route('coach.presence.show', $session))->assertSee('En plus')->assertDontSee('pas leur jour (1)');

        // Le coach corrige les jours depuis la fiche d'assiduité
        $this->get(route('coach.assiduity.swimmer', $this->leo))->assertOk()->assertSee("Jours d'entraînement de Léo", false)->assertSee('mardi 18 h');
        $this->put(route('coach.assiduity.days', $this->leo), ['period' => 'scolaire', 'slots' => [$this->mardi->id]])->assertSessionHas('success');
        $this->assertSame([$this->mardi->id], TrainingDays::chosenIds($this->leo->fresh(), TrainingDays::groupSlots($this->leo), 'scolaire'));
        $this->assertSame($coach->id, $this->leo->fresh()->days_updated_by);
    }

    public function test_statistiques_sur_ses_jours(): void
    {
        $this->leoMardiJeudi();
        $coach = $this->account('coach', 'Coach');
        $mark = function (PlanningSlot $slot, string $date, string $leo, ?string $emma = null) use ($coach) {
            $s = PresenceSession::forSlot($slot, Carbon::parse($date));
            PresenceRecord::create(['presence_session_id' => $s->id, 'planning_swimmer_id' => $this->leo->id, 'status' => $leo, 'recorded_by' => $coach->id]);
            if ($emma) {
                PresenceRecord::create(['presence_session_id' => $s->id, 'planning_swimmer_id' => $this->emma->id, 'status' => $emma, 'recorded_by' => $coach->id]);
            }
        };
        $mark($this->mardi, '2026-11-03', 'present', 'present');
        $mark($this->jeudi, '2026-11-05', 'absent', 'present');
        $mark($this->samedi, '2026-11-07', 'absent', 'present');   // pas son jour : ne compte pas
        $mark($this->samedi, '2026-11-14', 'present', 'absent');   // venu en plus : bonus

        $stats = app(PresenceStats::class);
        $c = $stats->bySwimmer(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'), collect([$this->leo->id]))->get($this->leo->id);
        $this->assertSame([1, 1, 1, 50], [$c['present'], $c['absent'], $c['extra'], $c['rate']]);

        $grid = $stats->monthGrid($this->group, Carbon::parse('2026-11-01'));
        $samedi7 = PresenceSession::whereDate('date', '2026-11-07')->first();
        $this->assertSame('off', $grid['cells'][$this->leo->id][$samedi7->id]);
        $this->assertSame(['present' => 1, 'total' => 2, 'rate' => 50, 'extra' => 1], $grid['totals'][$this->leo->id]);

        $slots = $stats->swimmerBySlot($this->leo, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));
        $this->assertNotNull($slots->first(fn ($r) => str_contains($r['label'], '(en plus)') && $r['rate'] === null));

        $this->actingAs($coach)->get(route('coach.assiduity.group', [$this->group, 'mois' => '2026-11']))->assertOk()->assertSee("pas son jour d'entraînement", false);
        $this->get(route('coach.assiduity.index', ['periode' => 'saison']))->assertOk();

        // Statistiques de la famille : séances prévues sur ses jours, bonus « en plus »
        $this->actingAs($this->parent)->get(route('user.presence.index'))->assertOk()
            ->assertSee('Séances prévues')->assertSee('En plus (bonus)')->assertSee('50 %');
    }
}
