<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Congés des salariés (formulaire du club) et page « Convention collective du sport (CCNS) ».
 * Lancer : php artisan test --filter=LeaveRequestTest
 */
class LeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00')); // mercredi
        Storage::fake('local');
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
            'email' => "conge{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    private function employee(): User
    {
        $c = $this->account('coach', 'Salarie');
        DB::table('coach_hr_coaches')->insert(['user_id' => $c->id, 'created_at' => now(), 'updated_at' => now()]);

        return $c;
    }

    private function committee(string $function, bool $hr): User
    {
        $u = $this->account('user', ucfirst($function));
        CommitteeMember::create(['user_id' => $u->id, 'function' => $function, 'hr_access' => $hr]);

        return $u;
    }

    public function test_jours_ouvrables(): void
    {
        // Lundi 14 → dimanche 20 décembre 2026 : 6 jours ouvrables (dimanche exclu)
        $this->assertSame(6, LeaveRequest::workingDays(Carbon::parse('2026-12-14'), Carbon::parse('2026-12-20')));
        // Jeudi 24 → samedi 26 : Noël (vendredi 25) exclu → 2
        $this->assertSame(2, LeaveRequest::workingDays(Carbon::parse('2026-12-24'), Carbon::parse('2026-12-26')));
        $this->assertSame('2026-2027', LeaveRequest::seasonOf(Carbon::parse('2027-08-31')));
        $this->assertSame('2027-2028', LeaveRequest::seasonOf(Carbon::parse('2027-09-01')));
    }

    public function test_demande_du_salarie_puis_reponse_du_president(): void
    {
        $salarie = $this->employee();
        $president = $this->committee('president', false);
        $rh = $this->committee('tresorier', true);
        $sansRh = $this->committee('secretaire', false);

        // Page et formulaire
        $this->actingAs($salarie)->get(route('coach.leaves.index'))->assertOk()
            ->assertSee('Nouvelle demande de congé')->assertSee('Congé maladie (arrêt de travail)')->assertSee('Mariage / PACS')
            ->assertSee('Décès (sépulture)')->assertSee('au moins deux jours avant la date d\'absence', false)
            ->assertSee(route('coach.ccns'), false)->assertSee('Mes congés');

        // Contrôles
        $this->post(route('coach.leaves.store'), ['type' => 'autre', 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-09'])
            ->assertSessionHasErrors(['other_label', 'ends_on']);

        // Demande de congé annuel : 21 → 26 décembre = 5 jours ouvrables (Noël exclu)
        $this->post(route('coach.leaves.store'), ['type' => 'annuel', 'starts_on' => '2026-12-21', 'ends_on' => '2026-12-26', 'reason' => 'Vacances fictives'])
            ->assertRedirect(route('coach.leaves.index'));
        $leave = LeaveRequest::firstOrFail();
        $this->assertSame(5, $leave->days);
        $this->assertSame('en_attente', $leave->status);
        $this->assertFalse($leave->proofMissing());
        // Le président est prévenu (« Mes notifications »)
        $this->assertDatabaseHas('app_notifications', ['user_id' => $president->id]);

        // Congé personnel sans justificatif, puis ajout du justificatif
        $this->post(route('coach.leaves.store'), ['type' => 'personnel', 'starts_on' => '2026-11-26', 'ends_on' => '2026-11-26'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Pensez à joindre le justificatif'));
        $perso = LeaveRequest::where('type', 'personnel')->firstOrFail();
        $this->assertTrue($perso->proofMissing());
        $this->assertTrue($perso->isLate());
        $this->post(route('coach.leaves.files.store', $perso), ['files' => [UploadedFile::fake()->create('justif.pdf', 20, 'application/pdf')]])->assertSessionHas('success');
        $this->assertFalse($perso->fresh()->proofMissing());
        $file = $perso->files()->first();
        Storage::disk('local')->assertExists($file->path);
        $this->get(route('coach.leaves.file', [$perso, $file]))->assertOk();
        $this->post(route('coach.leaves.files.store', $perso), ['files' => [UploadedFile::fake()->create('virus.exe', 5)]])->assertSessionHasErrors('files.0');

        // Retirer une demande en attente
        $this->delete(route('coach.leaves.destroy', $perso))->assertSessionHas('success');
        $this->assertModelMissing($perso);
        Storage::disk('local')->assertMissing($file->path);

        // Comité : membre « Accès RH » → lecture seule ; sans accès RH → 403
        $this->actingAs($sansRh)->get(route('committee.leaves.index'))->assertForbidden();
        $this->actingAs($rh)->get(route('committee.leaves.index'))->assertOk()
            ->assertSee('Demandes en attente (1)')->assertSee('Salarie Fictif')->assertSee('Seul le président répond');
        $this->get(route('committee.leaves.show', $leave))->assertOk()->assertDontSee('Enregistrer la réponse');
        $this->put(route('committee.leaves.decide', $leave), ['status' => 'approuvee', 'days' => 5])->assertForbidden();

        // Président (sans accès RH) : l'accès à la page est réservé à « Accès RH »
        $this->actingAs($president)->get(route('committee.leaves.index'))->assertForbidden();
        CommitteeMember::where('user_id', $president->id)->update(['hr_access' => true]);
        $this->get(route('committee.leaves.show', $leave))->assertOk()->assertSee('Enregistrer la réponse')->assertSee('Calcul automatique : 5');
        $this->put(route('committee.leaves.decide', $leave), ['status' => 'rejetee', 'days' => 5])->assertSessionHasErrors('decision_comment');
        $this->put(route('committee.leaves.decide', $leave), ['status' => 'approuvee', 'days' => 4, 'decision_comment' => 'Bonnes vacances'])
            ->assertRedirect(route('committee.leaves.show', $leave));
        $leave->refresh();
        $this->assertSame(['approuvee', 4, $president->id], [$leave->status, $leave->days, $leave->decided_by]);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $salarie->id]);

        // Totaux, calendrier et PDF
        $this->get(route('committee.leaves.index', ['mois' => '2026-12']))->assertOk()
            ->assertSee('Demandes en attente (0)')->assertSee('4 j')->assertSee('Absences de décembre 2026');
        $this->get(route('committee.leaves.pdf', $leave))->assertOk()->assertHeader('content-type', 'application/pdf');

        // Côté salarié : réponse, total, PDF ; plus de retrait possible ; semaine des heures
        $this->actingAs($salarie)->get(route('coach.leaves.index'))->assertOk()
            ->assertSee('Demande approuvée')->assertSee('Bonnes vacances')->assertSee('Jours pris · saison 2026-2027');
        $this->delete(route('coach.leaves.destroy', $leave))->assertForbidden();
        $this->get(route('coach.leaves.pdf', $leave))->assertOk();
        $this->get(route('coach.hours.index', ['semaine' => '2026-12-21']))->assertOk()->assertSee('Congé · Congé annuel (congés payés)');

        // Un autre coach ne voit pas la demande
        $autre = $this->employee();
        $this->actingAs($autre)->get(route('coach.leaves.pdf', $leave))->assertForbidden();
    }

    public function test_acces_et_menus(): void
    {
        $coach = $this->account('coach', 'Libre');   // coach non suivi par le module RH
        $this->actingAs($coach)->get(route('coach.leaves.index'))->assertForbidden();
        $this->get(route('coach.ccns'))->assertOk()
            ->assertSee('La convention collective du sport (CCNS)')->assertSee('Pour les dirigeants bénévoles')
            ->assertSee('Congés pour événements familiaux')->assertSee('Questions fréquentes')
            ->assertSee('KALICONT000017577652', false)->assertSee('CCNSduSportVersiondu1erfvrier2026.pdf', false)
            ->assertDontSee(route('coach.leaves.index'), false);
        $this->get(route('coach.dashboard'))->assertOk()->assertSee(route('coach.ccns'), false);

        // Comité : CCNS pour tout le comité, lien « Congés des salariés » seulement avec l'accès RH
        $membre = $this->committee('membre', false);
        $this->actingAs($membre)->get(route('committee.ccns'))->assertOk()->assertSee('Accueil · voir plus')
            ->assertDontSee(route('committee.leaves.index'), false);
        $this->get(route('committee.dashboard'))->assertOk()->assertSee(route('committee.ccns'), false)->assertDontSee(route('committee.leaves.index'), false);
        $rh = $this->committee('tresorier', true);
        $this->actingAs($rh)->get(route('committee.dashboard'))->assertOk()->assertSee(route('committee.leaves.index'), false);
        $this->get(route('committee.guide'))->assertOk()->assertSee('Le président seul');

        // Pas d'accès public
        auth()->logout();
        $this->get(route('committee.ccns'))->assertRedirect(route('login'));
        $this->get(route('coach.ccns'))->assertRedirect(route('login'));
    }
}
