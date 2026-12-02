<?php

namespace Tests\Feature;

use App\Models\CoachExpense;
use App\Models\CoachTimeEntry;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Mes heures et frais : récapitulatif (semaine, mois, année, depuis le début ; réunions, compétitions,
 * formations, missions), tableau semaine par semaine, page « Déplacements et frais » avec autres frais. Données fictives.
 * Lancer : php artisan test --filter=CoachHrRecapTest
 */
class CoachHrRecapTest extends TestCase
{
    use RefreshDatabase;

    private User $coach;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00')); // mercredi, semaine 49
        $r = Role::firstOrCreate(['slug' => 'coach'], ['name' => 'Coach', 'display_name' => 'coach', 'level' => 0]);
        $this->coach = User::create(['name' => 'Coach Fictif', 'first_name' => 'Coach', 'last_name' => 'Fictif',
            'email' => 'coach@example.test', 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $this->coach->forceFill(['email_verified_at' => now()])->save();
        DB::table('coach_hr_coaches')->insert(['user_id' => $this->coach->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function hours(string $date, string $from, string $to, string $activity): void
    {
        CoachTimeEntry::create(CoachTimeEntry::computed(['user_id' => $this->coach->id, 'date' => $date, 'starts_at' => $from, 'ends_at' => $to, 'activity' => $activity]));
    }

    public function test_recapitulatif_et_semaine_par_semaine(): void
    {
        $this->hours('2026-12-01', '18:00', '20:00', 'reunion');        // semaine 49
        $this->hours('2026-12-02', '09:00', '12:00', 'formation');      // semaine 49
        $this->hours('2026-11-24', '17:00', '19:00', 'entrainement');   // semaine 48
        CoachTimeEntry::create(CoachTimeEntry::packageData('2026-11-29', 'competition', 'Journée – dimanche', 600, null, null) + ['user_id' => $this->coach->id]);
        $this->hours('2026-03-10', '10:00', '12:00', 'mission');        // semaine 11
        $this->hours('2025-06-10', '10:00', '11:00', 'reunion');        // année précédente
        CoachExpense::create(['user_id' => $this->coach->id, 'date' => '2026-12-01', 'reason' => 'Réunion fictive', 'km' => 10, 'km_rate_cents' => 40,
            'meals' => 0, 'meal_rate_cents' => 1500, 'nights' => 0, 'lodging_cents' => 0, 'other_cents' => 350]);

        $this->actingAs($this->coach)->get(route('coach.hours.index'))->assertOk()
            // Semaine 49 : 5 h, 1 réunion (2 h), 1 formation (3 h)
            ->assertSeeInOrder(['Semaine 49', '5 h', 'Réunions', '1', '2 h', 'Compétitions', '0', 'Formations', '1', '3 h', 'Missions', '0', '10 km · frais 7,50 €'], false)
            // Décembre 2026 puis année 2026 (5 + 2 + 10 + 2 = 19 h) puis depuis le début (20 h, 2 réunions)
            ->assertSeeInOrder(['Décembre 2026', '5 h', 'Année 2026', '19 h', 'Depuis le début', '20 h', 'Réunions', '2'], false)
            // Tableau semaine par semaine, la plus récente en premier
            ->assertSeeInOrder(['Semaine par semaine · 2026', 'S49', '30/11 – 06/12', '5 h', 'S48', '23/11 – 29/11', '12 h', 'S11', 'Total 2026', '19 h'], false)
            ->assertDontSee('S24')
            ->assertSee(route('coach.hours.expenses.index'), false);

        $this->get(route('coach.hours.index', ['annee' => 2025]))->assertSeeInOrder(['Semaine par semaine · 2025', 'S24', '1 h']);
    }

    public function test_page_deplacements_et_frais(): void
    {
        $this->actingAs($this->coach)->get(route('coach.hours.expenses.index', ['date' => '2026-11-28']))->assertOk()
            ->assertSee('Déplacements et frais')->assertSee('value="2026-11-28"', false)->assertSee('Aucun déplacement ni frais en 2026');

        $this->post(route('coach.hours.expenses.store'), ['date' => '2026-11-28', 'reason' => 'Compétition fictive', 'route' => 'Bressuire → Villefictive',
            'km' => 120, 'meals' => 1, 'other_label' => 'Péage + parking', 'other' => 12.40])->assertSessionHas('success');
        $x = CoachExpense::first();
        $this->assertSame([1240, 'Péage + parking'], [$x->other_cents, $x->other_label]);
        $this->assertSame((int) round(120 * $x->km_rate_cents) + $x->meal_rate_cents + 1240, $x->totalCents());

        $this->get(route('coach.hours.expenses.index'))->assertOk()
            ->assertSeeInOrder(['Novembre 2026', 'Compétition fictive', 'Bressuire → Villefictive', '120 km', 'Péage + parking · 12,40 €'])
            ->assertSee('id="frais-' . $x->id . '"', false);

        $this->put(route('coach.hours.expenses.update', $x), ['date' => '2026-11-28', 'reason' => 'Compétition fictive', 'km' => 100, 'other' => 0])->assertSessionHas('success');
        $this->assertSame([0, 100.0], [$x->fresh()->other_cents, $x->fresh()->km]);

        // La semaine affiche la ligne et renvoie vers la page des frais pour la modifier ; le PDF a la colonne « Autres frais »
        $this->get(route('coach.hours.index', ['semaine' => '2026-11-23']))->assertSee('Compétition fictive')
            ->assertSee(route('coach.hours.expenses.index', ['annee' => 2026]) . '#frais-' . $x->id, false);
        $this->get(route('coach.hours.pdf', ['semaine' => '2026-11-23']))->assertOk()->assertHeader('content-type', 'application/pdf');

        // Accès
        $r = Role::firstOrCreate(['slug' => 'coach']);
        $autre = User::create(['name' => 'Autre Fictif', 'email' => 'autre@example.test', 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $autre->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($autre)->get(route('coach.hours.expenses.index'))->assertForbidden();
    }

    public function test_vider_une_semaine(): void
    {
        $this->hours('2026-11-30', '18:00', '20:00', 'reunion');
        CoachTimeEntry::create(CoachTimeEntry::packageData('2026-12-06', 'competition', 'Journée – dimanche', 600, null, null) + ['user_id' => $this->coach->id]);
        $this->hours('2026-11-29', '10:00', '12:00', 'formation'); // semaine précédente : conservée
        CoachExpense::create(['user_id' => $this->coach->id, 'date' => '2026-12-01', 'reason' => 'Réunion fictive', 'km' => 10, 'km_rate_cents' => 35,
            'meals' => 0, 'meal_rate_cents' => 1500, 'nights' => 0, 'lodging_cents' => 0]);

        $this->actingAs($this->coach)->get(route('coach.hours.index'))->assertSee('Vider cette semaine');

        // Sans les frais
        $this->post(route('coach.hours.clear'), ['semaine' => '2026-12-02'])
            ->assertRedirect(route('coach.hours.index', ['semaine' => '2026-11-30']))
            ->assertSessionHas('success', "Semaine vidée : 2 ligne(s) d'heures et de forfaits supprimée(s).");
        $this->assertSame(['2026-11-29'], CoachTimeEntry::pluck('date')->map->toDateString()->all());
        $this->assertSame(1, CoachExpense::count());

        // Avec les frais
        $this->post(route('coach.hours.clear'), ['semaine' => '2026-11-30', 'frais' => 1])
            ->assertSessionHas('success', "Semaine vidée : 0 ligne(s) d'heures et de forfaits supprimée(s), 1 ligne(s) de frais.");
        $this->assertSame(0, CoachExpense::count());
        $this->post(route('coach.hours.clear'), ['semaine' => '2026-11-30'])->assertSessionHas('success', 'La semaine était déjà vide.');

        // Un autre coach ne touche pas à ces saisies ; un compte non suivi n'a pas accès
        $r = Role::firstOrCreate(['slug' => 'coach']);
        $autre = User::create(['name' => 'Autre Fictif', 'email' => 'autre@example.test', 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $autre->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($autre)->post(route('coach.hours.clear'), ['semaine' => '2026-11-23'])->assertForbidden();
        $this->assertSame(1, CoachTimeEntry::count());
    }
}
