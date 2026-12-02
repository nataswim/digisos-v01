<?php

namespace Tests\Feature;

use App\Models\CoachHrPackage;
use App\Models\CoachTimeEntry;
use App\Models\CommitteeSetting;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * RH coachs → forfaits d'heures : liste préparée par l'admin, choix du coach ou forfait libre « Autre »,
 * heures seulement (pas d'horaires, pas de montant), totaux et PDF. Données fictives.
 * Lancer : php artisan test --filter=CoachHrPackageTest
 */
class CoachHrPackageTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00')); // mercredi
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

    private function trackedCoach(): User
    {
        $c = $this->account('coach', 'Coach');
        DB::table('coach_hr_coaches')->insert(['user_id' => $c->id, 'created_at' => now(), 'updated_at' => now()]);

        return $c;
    }

    public function test_l_admin_prepare_la_liste_des_forfaits(): void
    {
        $admin = $this->account('admin', 'Admin');
        $this->actingAs($this->trackedCoach())->post(route('admin.coach-hr.packages.store'), ['activity' => 'competition', 'label' => 'X', 'hours' => 8])->assertForbidden();

        $this->actingAs($admin)->post(route('admin.coach-hr.packages.store'), ['activity' => 'competition', 'label' => 'Journée complète – jour férié', 'hours' => 18])->assertRedirect();
        $this->post(route('admin.coach-hr.packages.store'), ['activity' => 'competition', 'label' => 'Demi-journée – samedi', 'hours' => 4.5]);
        $this->post(route('admin.coach-hr.packages.store'), ['activity' => 'entrainement', 'label' => 'Non', 'hours' => 2])->assertSessionHasErrors('activity');
        $this->assertSame([1080, 270], CoachHrPackage::orderBy('id')->pluck('minutes')->all());

        $this->get(route('admin.coach-hr.index'))->assertOk()->assertSee('Forfaits d\'heures', false)->assertSee('Mission')
            ->assertSee('Journée complète – jour férié')->assertSee('value="4.5"', false);

        $pk = CoachHrPackage::first();
        $this->put(route('admin.coach-hr.packages.update', $pk), ['activity' => 'competition', 'label' => 'Journée – férié', 'hours' => 17])->assertRedirect();
        $this->assertSame(['Journée – férié', 1020, false], [$pk->fresh()->label, $pk->fresh()->minutes, $pk->fresh()->is_active]);
    }

    public function test_le_coach_ajoute_des_forfaits_de_la_liste_ou_libres(): void
    {
        CommitteeSetting::updateOrCreate(['key' => 'hr_special_rate'], ['value' => '2500']);
        $ferie = CoachHrPackage::create(['activity' => 'competition', 'label' => 'Journée complète – jour férié', 'minutes' => 1080]);
        $reunion = CoachHrPackage::create(['activity' => 'reunion', 'label' => 'Réunion de bureau', 'minutes' => 120]);
        $inactif = CoachHrPackage::create(['activity' => 'stage', 'label' => 'Ancien forfait', 'minutes' => 60, 'is_active' => false]);
        $coach = $this->trackedCoach();

        $this->actingAs($coach)->get(route('coach.hours.index'))->assertOk()
            ->assertSee('Ajouter un forfait')->assertSee('Journée complète – jour férié — 18 h')->assertSee('Autre (libre)')
            ->assertDontSee('Ancien forfait');

        // Deux forfaits le même jour + un forfait libre
        $this->post(route('coach.hours.packages.store'), ['date' => '2026-11-28', 'activity' => 'competition', 'package' => $ferie->id, 'comment' => 'Meeting fictif'])->assertSessionHas('success');
        $this->post(route('coach.hours.packages.store'), ['date' => '2026-11-28', 'activity' => 'reunion', 'package' => $reunion->id]);
        $this->post(route('coach.hours.packages.store'), ['date' => '2026-11-29', 'activity' => 'mission', 'package' => 'autre', 'label' => 'Journée – dimanche', 'hours' => 9.5]);

        // Erreurs : forfait d'un autre type, forfait inactif, « Autre » sans heures, type non autorisé
        $this->post(route('coach.hours.packages.store'), ['date' => '2026-11-28', 'activity' => 'stage', 'package' => $reunion->id])->assertSessionHasErrors('package');
        $this->post(route('coach.hours.packages.store'), ['date' => '2026-11-28', 'activity' => 'stage', 'package' => $inactif->id])->assertSessionHasErrors('package');
        $this->post(route('coach.hours.packages.store'), ['date' => '2026-11-28', 'activity' => 'stage', 'package' => 'autre', 'label' => 'X'])->assertSessionHasErrors('hours');
        $this->post(route('coach.hours.packages.store'), ['date' => '2026-11-28', 'activity' => 'entrainement', 'package' => 'autre', 'label' => 'X', 'hours' => 2])->assertSessionHasErrors('activity');

        $this->assertSame(3, CoachTimeEntry::count());
        $e = CoachTimeEntry::where('package_label', 'Journée complète – jour férié')->first();
        $this->assertSame([1080, null, null, null, true], [$e->minutes, $e->starts_at, $e->day_part, $e->special_rate_cents, $e->isPackage()]);
        $this->assertFalse($e->isSpecial()); // compétition en forfait : pas de montant
        $this->assertSame(0, $e->specialCents());

        // Heures normales en plus le même jour
        $this->post(route('coach.hours.entries.store'), ['date' => '2026-11-28', 'starts_at' => '09:00', 'ends_at' => '10:00', 'activity' => 'competition']);

        $this->get(route('coach.hours.index', ['semaine' => '2026-11-23']))->assertOk()
            ->assertSeeInOrder(['Semaine 48', '30 h 30', 'Réunions', '1', '2 h', 'Compétitions', '2', '19 h', 'Missions', '1', '9 h 30'])
            ->assertSeeInOrder(['Samedi 28 novembre', 'Forfait', 'Journée complète – jour férié', '18 h', 'Meeting fictif', 'Réunion de bureau', '2 h'])
            ->assertSee('Journée – dimanche')->assertSee('9 h 30');

        // Modification d'un forfait libre ; un forfait supprimé par l'admin reste chez le coach
        $libre = CoachTimeEntry::where('package_label', 'Journée – dimanche')->first();
        $this->put(route('coach.hours.entries.update', $libre), ['date' => '2026-11-29', 'activity' => 'mission', 'package' => 'autre', 'label' => 'Journée – dimanche', 'hours' => 10])->assertSessionHas('success');
        $this->assertSame(600, $libre->fresh()->minutes);
        $reunion->delete();
        $this->assertSame('Réunion de bureau', CoachTimeEntry::where('package_label', 'Réunion de bureau')->first()->package_label);
        $this->get(route('coach.hours.index', ['semaine' => '2026-11-23']))->assertOk()->assertSee('Réunion de bureau');

        // Synthèse du comité (admin) : colonne « dont forfaits » ; la compétition en forfait n'entre pas dans « compétition / férié »
        $this->actingAs($this->account('admin', 'Admin'))->get(route('committee.hr.index'))->assertOk()
            ->assertSee('dont forfaits')->assertSeeInOrder(['Coach Fictif', '31 h<', '31 h<', '31 h<', '1 h<', '30 h<'], false);
        $this->actingAs($coach);

        // PDF et suppression
        $this->get(route('coach.hours.pdf', ['semaine' => '2026-11-23']))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->delete(route('coach.hours.entries.destroy', $libre))->assertSessionHas('success');
        $this->assertSame(3, CoachTimeEntry::count());

        // Un autre coach ne peut pas modifier
        $autre = $this->account('coach', 'Autre');
        DB::table('coach_hr_coaches')->insert(['user_id' => $autre->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($autre)->put(route('coach.hours.entries.update', $e), ['date' => '2026-11-28', 'activity' => 'competition', 'package' => 'autre', 'label' => 'X', 'hours' => 1])->assertForbidden();
    }
}
