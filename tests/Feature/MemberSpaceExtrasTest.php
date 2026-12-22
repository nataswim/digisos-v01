<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\CommitteeSuggestion;
use App\Models\Competition;
use App\Models\CompetitionAttendance;
use App\Models\CompetitionRide;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPayment;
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
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Espace adhérent (22/12/2026) : mes présences / absences sur 2 semaines, mes statistiques (mois, groupe, compétitions,
 * accompagnements), mes suggestions (comité, réponse, anonymat), mes documents (attestations PDF), mon agenda (iCal),
 * rappels (convocations J-3, dossier). Données fictives.
 * Lancer : php artisan test --filter=MemberSpaceExtrasTest
 */
class MemberSpaceExtrasTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private PlanningGroup $group;

    private PlanningSlot $mardi;

    private PlanningSwimmer $leo;

    private PlanningSwimmer $emma;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        // Lundi 23 novembre 2026, 10 h (période scolaire)
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00'));

        $this->group = PlanningGroup::create(['name' => 'Avenirs', 'slug' => 'avenirs', 'section' => 'Jeunesse', 'is_active' => true]);
        $this->mardi = PlanningSlot::create(['planning_group_id' => $this->group->id, 'period' => 'scolaire', 'day_of_week' => 2, 'starts_at' => '18:00', 'ends_at' => '19:30', 'location' => 'Piscine fictive', 'is_active' => true]);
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
            'email' => "espace{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    private function competition(string $title, string $start): Competition
    {
        return Competition::create(['title' => $title, 'level' => 'departemental', 'kind' => 'individuel', 'starts_on' => $start, 'ends_on' => $start,
            'venue' => 'Piscine', 'city' => 'Villefictive', 'pool_length' => 25, 'is_published' => true, 'meeting_point' => 'Parking de la piscine',
            'response_deadline' => Carbon::parse($start)->subDays(10)->toDateString()]);
    }

    public function test_presences_sur_deux_semaines_et_badge_du_tableau_de_bord(): void
    {
        $this->actingAs($this->parent)->get(route('user.presence-intents.index'))->assertOk()
            ->assertSee('Mes présences / absences')->assertSee('Mardi 24 novembre')->assertSee('Mardi 1 décembre')
            ->assertSee('4 séance(s) sans réponse')->assertSee('member-head--dark', false)->assertDontSee('Sans réponse, le nageur est attendu');
        $this->get(route('user.dashboard'))->assertSeeInOrder(['Mes convocations', 'Mes présences / absences', '1 séance(s) sans réponse cette semaine', 'Indiquer mes présences']); // carte noire : 7 jours
    }

    public function test_statistiques_par_mois_groupe_competitions_et_accompagnements(): void
    {
        $s1 = PresenceSession::create(['planning_slot_id' => $this->mardi->id, 'planning_group_id' => $this->group->id, 'date' => '2026-11-10', 'starts_at' => '18:00', 'ends_at' => '19:30']);
        $s2 = PresenceSession::create(['planning_slot_id' => $this->mardi->id, 'planning_group_id' => $this->group->id, 'date' => '2026-11-17', 'starts_at' => '18:00', 'ends_at' => '19:30']);
        $s3 = PresenceSession::create(['planning_slot_id' => $this->mardi->id, 'planning_group_id' => $this->group->id, 'date' => '2026-10-13', 'starts_at' => '18:00', 'ends_at' => '19:30']);
        PresenceRecord::create(['presence_session_id' => $s1->id, 'planning_swimmer_id' => $this->leo->id, 'status' => 'present']);
        PresenceRecord::create(['presence_session_id' => $s2->id, 'planning_swimmer_id' => $this->leo->id, 'status' => 'excuse']);
        PresenceRecord::create(['presence_session_id' => $s3->id, 'planning_swimmer_id' => $this->leo->id, 'status' => 'absent']);
        PresenceRecord::create(['presence_session_id' => $s1->id, 'planning_swimmer_id' => $this->emma->id, 'status' => 'present']);
        PresenceRecord::create(['presence_session_id' => $s2->id, 'planning_swimmer_id' => $this->emma->id, 'status' => 'present']);
        PresenceRecord::create(['presence_session_id' => $s3->id, 'planning_swimmer_id' => $this->emma->id, 'status' => 'present']);

        // Compétitions : Léo présent à une, convoqué à une autre ; la famille emmène Emma à l'aller
        $c1 = $this->competition('Meeting fictif', '2026-11-08');
        $c2 = $this->competition('Interclubs fictifs', '2026-12-12');
        $a1 = CompetitionAttendance::create(['competition_id' => $c1->id, 'planning_swimmer_id' => $this->leo->id, 'status' => 'confirme', 'travel_mode' => 'covoiturage']);
        CompetitionAttendance::create(['competition_id' => $c2->id, 'planning_swimmer_id' => $this->leo->id, 'status' => 'convoque']);
        $b1 = CompetitionAttendance::create(['competition_id' => $c1->id, 'planning_swimmer_id' => $this->emma->id, 'status' => 'confirme', 'travel_mode' => 'cherche_place']);
        CompetitionRide::create(['competition_id' => $c1->id, 'driver_attendance_id' => $a1->id, 'passenger_attendance_id' => $b1->id, 'leg' => 'aller']);

        $this->actingAs($this->parent)->get(route('user.presence.index'))->assertOk()
            ->assertSee('Mes statistiques')
            // Saison : 3 séances proposées, 1 présent, 1 prévenu, 1 non prévenu → 33 % ; groupe : 4 présents / 6 → 67 %
            ->assertSee('33 %')->assertSee('moyenne du groupe 67 %')
            ->assertSeeInOrder(['Octobre 2026', 'Novembre 2026', '50 %'])
            ->assertSee('50 % des absences ont été', false)
            ->assertSeeInOrder(['Convocations', 'Présent', 'Absent ou forfait', 'Réponse attendue'])->assertSee('Répondre aux convocations en attente')
            ->assertSee('Vous avez accompagné des nageurs à <strong>1 compétition(s)</strong>', false)->assertSee('Meeting fictif')
            ->assertDontSee('Emma Exemple');
    }

    public function test_suggestions_adherent_comite_reponse_et_anonymat(): void
    {
        $membre = $this->account('user', 'Membre');
        CommitteeMember::create(['user_id' => $membre->id, 'function' => 'membre']);
        $admin = $this->account('admin', 'Admin');

        $this->actingAs($this->parent)->get(route('user.suggestions.index'))->assertOk()->assertSee('Nouvelle suggestion');
        $this->post(route('user.suggestions.store'), ['title' => 'Créneau du samedi', 'body' => 'Un créneau le samedi matin pour les familles.', 'is_anonymous' => 1])
            ->assertRedirect(route('user.suggestions.index'));
        $s = CommitteeSuggestion::sole();
        $this->assertSame(['member', true, 'suggestion', 'new'], [$s->source, $s->is_anonymous, $s->type, $s->status]);

        // Le comité : badge Adhérent, nom caché ; l'admin voit le nom
        $this->actingAs($membre)->get(route('committee.suggestions.index'))->assertOk()
            ->assertSee('1 nouvelle(s) suggestion(s) d\'adhérents', false)->assertSee('Adhérent anonyme')->assertDontSee('Marie Fictif');
        $this->get(route('committee.suggestions.show', $s))->assertOk()->assertSee('La proposition de l\'adhérent', false)->assertDontSee('Marie Fictif');
        $this->get(route('committee.suggestions.edit', $s))->assertForbidden();
        $this->actingAs($admin)->get(route('committee.suggestions.index'))->assertSee('(anonyme pour le comité)');

        // Réponse et statut
        $this->actingAs($membre)->post(route('committee.suggestions.reply', $s), ['reply' => 'Bonne idée, nous en parlons à la prochaine réunion.'])->assertSessionHas('success');
        $this->post(route('committee.suggestions.comment', $s), ['status' => 'study']);
        $this->actingAs($this->parent)->get(route('user.dashboard'))->assertSee('1 nouvelle(s) réponse(s)');
        $this->get(route('user.suggestions.index'))->assertSee('Bonne idée')->assertSee("À l&#039;étude", false)->assertDontSee('Retirer');
        $this->assertNotNull($s->fresh()->reply_seen_at);
        $this->get(route('user.dashboard'))->assertDontSee('nouvelle(s) réponse(s)');

        // Retirer : seulement la sienne, tant qu'elle est « reçue » sans réponse
        $this->post(route('user.suggestions.store'), ['title' => 'Autre idée', 'body' => 'Une deuxième idée fictive.']);
        $autre = CommitteeSuggestion::where('title', 'Autre idée')->first();
        $this->actingAs($this->account('user', 'Autre'))->delete(route('user.suggestions.destroy', $autre))->assertForbidden();
        $this->actingAs($this->parent)->delete(route('user.suggestions.destroy', $autre))->assertSessionHas('success');
        $this->delete(route('user.suggestions.destroy', $s))->assertForbidden();
    }

    public function test_documents_attestations_pdf_et_dossier(): void
    {
        $member = Member::create(['first_name' => 'Léo', 'last_name' => 'Fictif', 'birth_date' => '2014-04-02', 'planning_swimmer_id' => $this->leo->id]);
        $ms = Membership::create(['member_id' => $member->id, 'season' => '2026-2027', 'price_cents' => 19000, 'status' => 'complet', 'file_items' => ['fiche']]);
        MembershipPayment::create(['membership_id' => $ms->id, 'method' => 'cheque', 'amount_cents' => 19000, 'is_cashed' => true, 'cashed_on' => '2026-09-10']);
        $old = Membership::create(['member_id' => $member->id, 'season' => '2025-2026', 'price_cents' => 18000, 'status' => 'licencie']);
        $other = Member::create(['first_name' => 'Autre', 'last_name' => 'Fictif', 'birth_date' => '2012-01-01']);
        $otherMs = Membership::create(['member_id' => $other->id, 'season' => '2026-2027', 'price_cents' => 19000, 'status' => 'complet']);

        $this->actingAs($this->parent)->get(route('user.documents.index'))->assertOk()
            ->assertSee('FICTIF Léo')->assertSee('Questionnaire de santé')->assertSee('2026-2027')->assertSee('2025-2026')
            ->assertSee('paiement : aucun règlement enregistré')->assertDontSee('FICTIF Autre');

        $pdf = $this->get(route('user.documents.download', [$ms, 'paiement']))->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->get(route('user.documents.download', [$ms, 'adhesion']))->assertOk();
        $this->get(route('user.documents.download', [$old, 'paiement']))->assertNotFound();
        $this->get(route('user.documents.download', [$otherMs, 'adhesion']))->assertForbidden();
    }

    public function test_agenda_ical_personnel_et_renouvelable(): void
    {
        $c = $this->competition('Meeting fictif', '2026-12-05');
        CompetitionAttendance::create(['competition_id' => $c->id, 'planning_swimmer_id' => $this->leo->id, 'status' => 'confirme']);
        PresenceIntent::create(['planning_slot_id' => $this->mardi->id, 'date' => '2026-11-24', 'planning_swimmer_id' => $this->leo->id, 'status' => 'absent', 'responded_by' => $this->parent->id]);

        $this->actingAs($this->parent)->get(route('user.agenda.show'))->assertOk()->assertSee('webcal://', false);
        $token = $this->parent->fresh()->calendar_token;
        $this->assertSame(40, strlen($token));

        \Illuminate\Support\Facades\Auth::logout();
        $ics = $this->get(route('agenda.feed', $token))->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $ics);
        $this->assertStringContainsString('DTSTART:20261124T170000Z', $ics);           // 18 h à Paris = 17 h UTC
        $this->assertStringContainsString('Léo (absent annoncé)', $ics);
        $this->assertStringContainsString('DTSTART;VALUE=DATE:20261205', $ics);
        $this->assertStringContainsString('Meeting fictif', $ics);
        $this->assertStringNotContainsString('Emma', $ics);

        // Nouveau lien : l'ancien ne marche plus
        $this->actingAs($this->parent)->post(route('user.agenda.regenerate'))->assertRedirect(route('user.agenda.show'));
        \Illuminate\Support\Facades\Auth::logout();
        $this->get(route('agenda.feed', $token))->assertNotFound();
        $this->get(route('agenda.feed', $this->parent->fresh()->calendar_token))->assertOk();
    }

    public function test_rappels_convocation_j3_et_dossier(): void
    {
        config(['services.webpush.public_key' => 'cle-publique-fictive', 'services.webpush.private_key' => 'cle-privee-fictive']);
        // Date limite dans 3 jours (le 26) : rappel « Plus que 3 jours »
        $c = $this->competition('Meeting fictif', '2026-12-06');
        $c->update(['response_deadline' => '2026-11-26']);
        CompetitionAttendance::create(['competition_id' => $c->id, 'planning_swimmer_id' => $this->leo->id, 'status' => 'convoque']);
        $this->artisan('cnbb:rappels-du-soir', ['--force' => true])->assertSuccessful();
        $this->assertTrue(\App\Models\AppNotification::where('user_id', $this->parent->id)->where('body', 'like', 'Plus que 3 jours%')->exists());

        // Le 1er du mois : dossier incomplet
        Carbon::setTestNow(Carbon::parse('2026-12-01 18:30:00'));
        $member = Member::create(['first_name' => 'Léo', 'last_name' => 'Fictif', 'birth_date' => '2014-04-02', 'planning_swimmer_id' => $this->leo->id]);
        Membership::create(['member_id' => $member->id, 'season' => '2026-2027', 'price_cents' => 19000, 'status' => 'en_cours', 'file_items' => ['fiche']]);
        $this->artisan('cnbb:rappels-du-soir', ['--force' => true])->assertSuccessful();
        $this->assertTrue(\App\Models\AppNotification::where('user_id', $this->parent->id)->where('title', "Dossier d'inscription à compléter")->exists());
    }
}
