<?php

namespace Tests\Feature;

use App\Models\CommitteeDecision;
use App\Models\CommitteeMeeting;
use App\Models\CommitteeMember;
use App\Models\CommitteePoll;
use App\Models\CommitteeTask;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Travail du comité (lot 1) : réunions (ordre du jour, présences, quorum, compte rendu), décisions,
 * votes en ligne nominatifs, actions. Tous les membres du comité peuvent tout faire. Données fictives.
 * Lancer : php artisan test --filter=CommitteeWorkTest
 */
class CommitteeWorkTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    /** @var User[] */
    private array $comite = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['president' => 'Alice', 'tresorier' => 'Bruno', 'secretaire' => 'Chloé', 'membre' => 'David'] as $fn => $first) {
            $u = $this->account('user', $first);
            CommitteeMember::create(['user_id' => $u->id, 'function' => $fn]);
            $this->comite[$first] = $u;
        }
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

    public function test_seul_le_comite_accede_au_travail_du_comite(): void
    {
        $this->actingAs($this->account('user', 'Parent'));
        foreach (['meetings', 'decisions', 'polls', 'tasks'] as $page) {
            $this->get(route("committee.{$page}.index"))->assertForbidden();
        }
        $this->actingAs($this->comite['David']);
        foreach (['meetings', 'decisions', 'polls', 'tasks'] as $page) {
            $this->get(route("committee.{$page}.index"))->assertOk();
        }
        $this->get(route('committee.dashboard'))->assertOk()->assertSee('Prochaine réunion')->assertSee('Votes à faire');
    }

    public function test_reunion_ordre_du_jour_presences_quorum_et_compte_rendu(): void
    {
        // Un simple membre crée la réunion (tous les membres peuvent tout faire)
        $this->actingAs($this->comite['David'])->post(route('committee.meetings.store'), [
            'title' => 'Comité de décembre', 'starts_at' => now()->addDays(5)->format('Y-m-d H:i'), 'location' => 'Club-house',
        ])->assertRedirect();
        $m = CommitteeMeeting::firstOrFail();

        $this->post(route('committee.meetings.agenda.store', $m), ['title' => 'Budget du stage']);
        $this->post(route('committee.meetings.agenda.store', $m), ['title' => 'Tarifs']);
        $tarifs = $m->agendaItems()->where('title', 'Tarifs')->first();
        $this->patch(route('committee.meetings.agenda.move', [$m, $tarifs]), ['direction' => 'up']);
        $this->assertSame(['Tarifs', 'Budget du stage'], $m->agendaItems()->pluck('title')->all());

        // Présences : 2 présents + 1 pouvoir = 3 voix sur 4 membres → quorum (il en faut 3)
        $c = $this->comite;
        $this->put(route('committee.meetings.attendance', $m), ['user_id' => $c['Alice']->id, 'status' => 'present']);
        $this->put(route('committee.meetings.attendance', $m), ['user_id' => $c['Bruno']->id, 'status' => 'present']);
        $this->put(route('committee.meetings.attendance', $m), ['user_id' => $c['Chloé']->id, 'status' => 'excuse', 'proxy_user_id' => $c['Alice']->id]);
        $this->put(route('committee.meetings.attendance', $m), ['user_id' => $c['David']->id, 'status' => 'absent', 'proxy_user_id' => $c['David']->id])->assertSessionHasErrors('proxy_user_id');
        $q = $m->fresh()->load('attendances')->quorum();
        $this->assertSame([4, 2, 1, 3, 3, true], [$q['members'], $q['present'], $q['proxies'], $q['voices'], $q['needed'], $q['reached']]);
        $this->get(route('committee.meetings.show', $m))->assertOk()->assertSee('Quorum atteint')->assertSeeInOrder(['Tarifs', 'Budget du stage']);

        // Décision et action pendant la réunion, puis compte rendu validé
        $this->post(route('committee.meetings.decisions.store', $m), ['title' => 'Tarifs inchangés', 'result' => 'adopted', 'votes_for' => 3, 'votes_against' => 0, 'votes_abstain' => 0]);
        $this->post(route('committee.meetings.tasks.store', $m), ['title' => 'Mettre à jour la page Tarifs', 'assignee_id' => $c['Chloé']->id, 'due_on' => now()->addDays(10)->toDateString()]);
        $this->put(route('committee.meetings.minutes', $m), ['minutes' => "1. Tarifs : inchangés.\n2. Budget du stage : à revoir.", 'minutes_status' => 'validated'])->assertSessionHas('success');

        $m->refresh();
        $this->assertSame(['validated', 1, 1], [$m->minutes_status, $m->decisions()->count(), $m->tasks()->count()]);
        $this->assertNotNull($m->minutes_validated_at);
        $this->get(route('committee.decisions.index', ['q' => 'Tarifs']))->assertSee('Tarifs inchangés')->assertSee('3 pour · 0 contre');
    }

    public function test_vote_en_ligne_nominatif_puis_registre(): void
    {
        $c = $this->comite;
        $this->actingAs($c['Alice'])->post(route('committee.polls.store'), [
            'question' => 'Achat de 20 planches ?', 'options' => ['Pour', 'Contre', 'Abstention', '', '', ''], 'closes_at' => now()->addDays(2)->format('Y-m-d H:i'),
        ])->assertRedirect();
        $poll = CommitteePoll::firstOrFail();
        $this->assertSame(['Pour', 'Contre', 'Abstention'], $poll->options);

        $this->put(route('committee.polls.vote', $poll), ['option' => 1]);
        $this->put(route('committee.polls.vote', $poll), ['option' => 0]); // change d'avis
        $this->actingAs($c['Bruno'])->put(route('committee.polls.vote', $poll), ['option' => 0]);
        $this->actingAs($c['Chloé'])->put(route('committee.polls.vote', $poll), ['option' => 2]);
        $this->assertSame(3, $poll->votes()->count());

        // Pendant le vote : on voit qui a voté, pas le choix des autres
        $this->actingAs($c['David'])->get(route('committee.polls.show', $poll))->assertOk()
            ->assertSee('Participation : 3 / 4')->assertSee('Alice Fictif')->assertDontSee('Résultat');
        $this->get(route('committee.dashboard'))->assertSee('Achat de 20 planches ?');

        // Clôture : vote de chacun visible, inscription au registre
        $this->patch(route('committee.polls.close', $poll));
        $this->put(route('committee.polls.vote', $poll->fresh()), ['option' => 1])->assertSessionHas('error');
        $this->get(route('committee.polls.show', $poll))->assertSee('Résultat')->assertSeeInOrder(['Pour', '2', 'Alice Fictif, Bruno Fictif', 'Abstention', '1', 'Chloé Fictif']);
        $this->post(route('committee.polls.decision', $poll));
        $d = CommitteeDecision::firstOrFail();
        $this->assertSame([2, 0, 1, 'adopted'], [$d->votes_for, $d->votes_against, $d->votes_abstain, $d->result]);
    }

    public function test_suivi_des_actions(): void
    {
        $c = $this->comite;
        $this->actingAs($c['Bruno'])->post(route('committee.tasks.store'), ['title' => 'Devis minibus', 'assignee_id' => $c['Bruno']->id, 'due_on' => today()->subDay()->toDateString()]);
        $this->post(route('committee.tasks.store'), ['title' => 'Relancer la mairie', 'assignee_id' => $c['Alice']->id]);
        $this->post(route('committee.tasks.store'), ['title' => 'Hors comité', 'assignee_id' => $this->account('user', 'Autre')->id])->assertSessionHasErrors('assignee_id');

        $this->get(route('committee.tasks.index', ['filtre' => 'miennes']))->assertSee('Devis minibus')->assertDontSee('Relancer la mairie');
        $this->get(route('committee.tasks.index', ['filtre' => 'retard']))->assertSee('Devis minibus')->assertSee('En retard');
        $this->get(route('committee.dashboard'))->assertSee('Mes actions')->assertSee('Devis minibus');

        $task = CommitteeTask::where('title', 'Devis minibus')->first();
        $this->patch(route('committee.tasks.status', $task), ['status' => 'done']);
        $this->assertNotNull($task->fresh()->done_at);
        $this->get(route('committee.tasks.index'))->assertSee('« Devis minibus » : Fait.'); // message de confirmation
        $this->get(route('committee.tasks.index'))->assertDontSee('Devis minibus');
        $this->get(route('committee.tasks.index', ['filtre' => 'faites']))->assertSee('Devis minibus');
    }
}
