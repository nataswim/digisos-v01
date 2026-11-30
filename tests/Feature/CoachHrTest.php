<?php

namespace Tests\Feature;

use App\Models\CoachExpense;
use App\Models\CoachTimeEntry;
use App\Models\CommitteeMember;
use App\Models\CommitteeSetting;
use App\Models\Role;
use App\Models\User;
use App\Support\CoachHr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * RH coachs : saisie libre des heures et frais par le coach, semaine type, PDF, taux du club,
 * synthèse au comité (admin et membres « Accès RH »). Données fictives.
 * Lancer : php artisan test --filter=CoachHrTest
 */
class CoachHrTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00')); // mercredi, période scolaire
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

    private function trackedCoach(string $first = 'Coach'): User
    {
        $c = $this->account('coach', $first);
        DB::table('coach_hr_coaches')->insert(['user_id' => $c->id, 'created_at' => now(), 'updated_at' => now()]);

        return $c;
    }

    public function test_jours_feries_et_moments(): void
    {
        $f = CoachHr::holidays(2027);
        $this->assertSame('Lundi de Pâques', $f['2027-03-29']);
        $this->assertSame('Ascension', $f['2027-05-06']);
        $this->assertSame('Lundi de Pentecôte', $f['2027-05-17']);
        $this->assertSame(['matin', 'apres-midi', 'soir'], [CoachHr::dayPart('08:30'), CoachHr::dayPart('14:00'), CoachHr::dayPart('18:15')]);
        $this->assertSame('1 h 30', CoachHr::duration(90));
    }

    public function test_seuls_les_coachs_suivis_ont_le_module(): void
    {
        $this->actingAs($this->account('coach', 'Autre'))->get(route('coach.hours.index'))->assertForbidden();
        $this->get(route('coach.dashboard'))->assertDontSee('Mes heures et frais');

        $admin = $this->account('admin', 'Admin');
        $coach = $this->account('coach', 'Lea');
        $this->actingAs($admin)->post(route('admin.coach-hr.store'), ['user_id' => $coach->id])->assertSessionHas('success');
        $this->actingAs($coach)->get(route('coach.hours.index'))->assertOk()->assertSee('Mes heures et frais');
        $this->get(route('coach.dashboard'))->assertSee('Saisir mes heures');
    }

    public function test_le_coach_saisit_heures_et_frais_avec_les_taux_du_club(): void
    {
        $admin = $this->account('admin', 'Admin');
        $this->actingAs($admin)->put(route('admin.coach-hr.rates'), ['km' => 0.35, 'meal' => 15, 'special' => 20])->assertSessionHas('success');
        $this->assertSame('2000', CommitteeSetting::get('hr_special_rate'));

        $coach = $this->trackedCoach('Lea');
        $this->actingAs($coach);
        // Entraînement le soir, compétition le samedi (forfait spécial)
        $this->post(route('coach.hours.entries.store'), ['date' => '2026-11-24', 'starts_at' => '18:00', 'ends_at' => '20:00', 'activity' => 'entrainement'])->assertSessionHas('success');
        $this->post(route('coach.hours.entries.store'), ['date' => '2026-11-28', 'starts_at' => '08:00', 'ends_at' => '17:30', 'activity' => 'competition', 'comment' => 'Interclubs'])->assertSessionHas('success');
        $this->post(route('coach.hours.entries.store'), ['date' => '2026-11-24', 'starts_at' => '20:00', 'ends_at' => '19:00', 'activity' => 'reunion'])->assertSessionHasErrors('ends_at');
        $this->post(route('coach.hours.expenses.store'), ['date' => '2026-11-28', 'reason' => 'Compétition à Niort', 'km' => 150, 'meals' => 2, 'nights' => 0])->assertSessionHas('success');

        $soir = CoachTimeEntry::where('activity', 'entrainement')->first();
        $compet = CoachTimeEntry::where('activity', 'competition')->first();
        $this->assertSame(['soir', 120, 'scolaire', false], [$soir->day_part, $soir->minutes, $soir->period, $soir->isSpecial()]);
        $this->assertSame([570, 2000, 19000], [$compet->minutes, $compet->special_rate_cents, $compet->specialCents()]);
        $x = CoachExpense::first();
        $this->assertSame([5250, 3000, 8250], [$x->kmCents(), $x->mealCents(), $x->totalCents()]);

        // Les taux changent : les lignes déjà saisies gardent les leurs
        $this->actingAs($admin)->put(route('admin.coach-hr.rates'), ['km' => 0.40, 'meal' => 18, 'special' => 25]);
        $this->assertSame(8250, $x->fresh()->totalCents());

        $this->actingAs($coach)->get(route('coach.hours.index', ['semaine' => '2026-11-23']))->assertOk()
            ->assertSee('11 h 30')->assertSee('Interclubs')->assertSee('Forfait spécial')->assertSee('82,50 €');

        // Un autre coach ne peut pas modifier ces lignes
        $this->actingAs($this->trackedCoach('Max'))->delete(route('coach.hours.entries.destroy', $soir))->assertForbidden();
    }

    public function test_jour_ferie_et_semaine_type(): void
    {
        $coach = $this->trackedCoach();
        $this->actingAs($coach)->post(route('coach.hours.entries.store'), ['date' => '2026-11-11', 'starts_at' => '09:00', 'ends_at' => '11:00', 'activity' => 'entrainement']);
        $this->assertTrue(CoachTimeEntry::first()->is_holiday);
        $this->assertTrue(CoachTimeEntry::first()->isSpecial());

        // Semaine type : mardi 18-20 h en période scolaire, mercredi 10-12 h pendant les vacances
        $this->post(route('coach.hours.template.store'), ['period' => 'scolaire', 'day_of_week' => 2, 'starts_at' => '18:00', 'ends_at' => '20:00', 'activity' => 'entrainement']);
        $this->post(route('coach.hours.template.store'), ['period' => 'vacances', 'day_of_week' => 3, 'starts_at' => '10:00', 'ends_at' => '12:00', 'activity' => 'stage']);
        $this->post(route('coach.hours.fill'), ['semaine' => '2026-11-23'])->assertSessionHas('success', fn ($m) => str_contains($m, '1 ligne'));
        $this->post(route('coach.hours.fill'), ['semaine' => '2026-11-23'])->assertSessionHas('success', fn ($m) => str_contains($m, 'Rien à ajouter'));
        // Semaine de Noël (vacances) : la ligne « vacances » seulement
        $this->post(route('coach.hours.fill'), ['semaine' => '2026-12-21']);
        $this->assertSame(['2026-11-24', '2026-12-23'], CoachTimeEntry::where('activity', '!=', 'entrainement')->orWhere('date', '!=', '2026-11-11')->orderBy('date')->get()->map(fn ($e) => $e->date->toDateString())->all());
    }

    public function test_export_pdf_semaine_et_periode(): void
    {
        $coach = $this->trackedCoach();
        $this->actingAs($coach)->post(route('coach.hours.entries.store'), ['date' => '2026-11-24', 'starts_at' => '18:00', 'ends_at' => '20:00', 'activity' => 'entrainement']);

        $r = $this->get(route('coach.hours.pdf', ['semaine' => '2026-11-23']))->assertOk();
        $this->assertSame('application/pdf', $r->headers->get('content-type'));
        $this->assertStringContainsString('2026-11-23-2026-11-29.pdf', $r->headers->get('content-disposition'));
        $this->get(route('coach.hours.pdf', ['du' => '2026-11-01', 'au' => '2026-11-30']))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_synthese_au_comite_pour_admin_et_acces_rh(): void
    {
        $coach = $this->trackedCoach('Lea');
        $this->actingAs($coach)->post(route('coach.hours.entries.store'), ['date' => '2026-11-24', 'starts_at' => '18:00', 'ends_at' => '20:30', 'activity' => 'entrainement']);

        $membre = $this->account('user', 'Membre');
        $cm = CommitteeMember::create(['user_id' => $membre->id, 'function' => 'membre']);
        $this->actingAs($membre)->get(route('committee.hr.index'))->assertForbidden();
        $this->get(route('committee.meetings.index'))->assertOk()->assertDontSee('Heures des coachs');
        $this->get(route('committee.hr.show', $coach))->assertForbidden();

        // L'admin donne l'accès RH
        $this->actingAs($this->account('admin', 'Admin'))->patch(route('admin.committee.update', $cm), ['hr_access' => 1])->assertSessionHas('success');
        $this->actingAs($membre->fresh())->get(route('committee.hr.index'))->assertOk()
            ->assertSee('Lea Fictif')->assertSeeInOrder(['Cette semaine', '2 h 30'])->assertSee('23/11/2026');
        $this->get(route('committee.hr.show', [$coach, 'semaine' => '2026-11-23']))->assertOk()->assertSee('lecture seule')->assertDontSee('Ajouter des heures');
        $this->get(route('committee.hr.pdf', [$coach, 'semaine' => '2026-11-23']))->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
