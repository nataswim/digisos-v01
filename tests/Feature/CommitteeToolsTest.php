<?php

namespace Tests\Feature;

use App\Models\CommitteeAgReport;
use App\Models\CommitteeDeadline;
use App\Models\CommitteeDocument;
use App\Models\CommitteeMember;
use App\Models\CommitteePost;
use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Comité (lot 3) : documents privés, échéancier, préparation de l'AG, discussion. Données fictives.
 * Lancer : php artisan test --filter=CommitteeToolsTest
 */
class CommitteeToolsTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function account(string $first, bool $committee = true): User
    {
        $r = Role::firstOrCreate(['slug' => 'user'], ['name' => 'User', 'display_name' => 'user', 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();
        if ($committee) {
            CommitteeMember::create(['user_id' => $u->id, 'function' => 'membre']);
        }

        return $u;
    }

    public function test_documents_prives_du_comite(): void
    {
        Storage::fake('local');
        $alice = $this->account('Alice');
        $this->actingAs($alice)->post(route('committee.documents.store'), [
            'file' => UploadedFile::fake()->create('statuts-2024.pdf', 120, 'application/pdf'), 'folder' => 'Statuts et règlements',
        ])->assertSessionHas('success');
        $this->post(route('committee.documents.store'), ['file' => UploadedFile::fake()->create('script.php', 1, 'text/x-php')])->assertSessionHasErrors('file');

        $doc = CommitteeDocument::firstOrFail();
        Storage::disk('local')->assertExists($doc->path);
        $this->assertStringStartsWith('committee-documents/', $doc->path);
        $this->get(route('committee.documents.index'))->assertSee('statuts-2024')->assertSee('Statuts et règlements');
        $this->get(route('committee.documents.download', $doc))->assertOk()->assertDownload('statuts-2024.pdf');

        // Hors comité : rien
        $this->actingAs($this->account('Parent', false))->get(route('committee.documents.download', $doc))->assertForbidden();

        $this->actingAs($alice)->delete(route('committee.documents.destroy', $doc));
        Storage::disk('local')->assertMissing($doc->path);
    }

    public function test_echeancier_et_rappel(): void
    {
        $alice = $this->account('Alice');
        $this->actingAs($alice)->post(route('committee.deadlines.store'), ['title' => 'Dossier subvention mairie', 'due_on' => today()->addDays(10)->toDateString(), 'remind_days' => 15, 'responsible_id' => $alice->id]);
        $this->post(route('committee.deadlines.store'), ['title' => 'Renouvellement assurance', 'due_on' => today()->addDays(90)->toDateString(), 'remind_days' => 30]);

        $soon = CommitteeDeadline::where('title', 'Dossier subvention mairie')->first();
        $this->assertSame(['soon', 'later'], [$soon->state(), CommitteeDeadline::where('title', 'Renouvellement assurance')->first()->state()]);
        $this->get(route('committee.dashboard'))->assertSee('Échéances proches')->assertSee('Dossier subvention mairie')->assertDontSee('Renouvellement assurance');

        $this->patch(route('committee.deadlines.toggle', $soon));
        $this->assertSame('done', $soon->fresh()->state());
        $this->get(route('committee.dashboard'))->assertDontSee('Échéances proches');
    }

    public function test_preparation_de_l_assemblee_generale(): void
    {
        $season = Membership::currentSeason();
        $this->actingAs($this->account('Alice'))->get(route('committee.ag.index'))->assertOk()->assertSee("Rapport d'activité", false)->assertSee('adhérents');

        $this->put(route('committee.ag.update'), [
            'season' => $season, 'moral' => 'Une belle saison pour le club.', 'perspectives' => 'Ouvrir un groupe adultes.',
            'resolutions' => [['title' => 'Approbation des comptes', 'for' => 40, 'against' => 0, 'abstain' => 2], ['title' => '']],
        ])->assertRedirect();
        $ag = CommitteeAgReport::where('season', $season)->first();
        $this->assertCount(1, $ag->resolutions);
        $this->get(route('committee.ag.index', ['saison' => $season]))->assertSee('Une belle saison pour le club.')->assertSee('Approbation des comptes');
    }

    public function test_discussion_du_comite(): void
    {
        $alice = $this->account('Alice');
        $bruno = $this->account('Bruno');
        $this->actingAs($alice)->post(route('committee.discussion.store'), ['body' => 'Qui peut tenir la buvette samedi ?']);
        $post = CommitteePost::firstOrFail();

        $this->actingAs($bruno)->get(route('committee.discussion.index'))->assertSee('Qui peut tenir la buvette samedi ?')->assertSee('Alice Fictif');
        $this->delete(route('committee.discussion.destroy', $post))->assertForbidden();
        $this->actingAs($alice)->delete(route('committee.discussion.destroy', $post))->assertSessionHas('success');
        $this->assertSame(0, CommitteePost::count());
    }
}
