<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\CommitteeMissionType;
use App\Models\CommitteeSetting;
use App\Models\CommitteeSuggestion;
use App\Models\Role;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Comité (lot 2) : fiches bénévoles (cadre défini par le comité, validation par le bénévole), missions types,
 * charte, suggestions et situations critiques. Données fictives.
 * Lancer : php artisan test --filter=CommitteeVolunteerTest
 */
class CommitteeVolunteerTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function member(string $first, string $function = 'membre'): User
    {
        $r = Role::firstOrCreate(['slug' => 'user'], ['name' => 'User', 'display_name' => 'user', 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();
        if ($function) {
            CommitteeMember::create(['user_id' => $u->id, 'function' => $function]);
        }

        return $u;
    }

    public function test_la_migration_propose_missions_et_charte(): void
    {
        $this->assertGreaterThanOrEqual(15, CommitteeMissionType::count());
        $this->assertStringContainsString('agir sereinement', CommitteeSetting::get('charte_benevole'));
    }

    public function test_fiche_definie_par_le_comite_puis_validee_par_le_benevole(): void
    {
        $alice = $this->member('Alice', 'president');
        $bruno = $this->member('Bruno', 'tresorier');
        $tresorerie = CommitteeMissionType::where('label', 'Trésorerie')->first();

        // Alice remplit la fiche de Bruno
        $this->actingAs($alice)->get(route('committee.volunteers.index'))->assertOk()->assertSee('Bruno Fictif')->assertSee('À compléter par le comité');
        $this->put(route('committee.volunteers.update', $bruno), [
            'role' => 'Trésorier', 'mission_type_ids' => [$tresorerie->id], 'missions' => 'Tenir les comptes.',
            'actions' => 'Clôture des comptes en juin.', 'responsibilities' => 'Répond du budget devant le comité.',
        ])->assertSessionHas('success', fn ($m) => str_contains($m, 'doit la valider'));
        $this->assertSame('to_validate', VolunteerProfile::where('user_id', $bruno->id)->first()->state());

        // Bruno voit l'alerte, complète ses disponibilités et valide
        $this->actingAs($bruno)->get(route('committee.dashboard'))->assertSee('Votre fiche bénévole a été mise à jour');
        $this->get(route('committee.volunteers.show', $bruno))->assertOk()->assertSee('Trésorerie')->assertSee('Répond du budget')->assertSee("J'ai pris connaissance de mes missions", false);
        $this->put(route('committee.volunteers.mine.update'), ['availability' => 'Soirs de semaine', 'skills' => 'Comptabilité']);
        $this->post(route('committee.volunteers.mine.validate'))->assertSessionHas('success');
        $p = VolunteerProfile::where('user_id', $bruno->id)->first();
        $this->assertSame(['validated', 'Soirs de semaine'], [$p->state(), $p->availability]);

        // Un changement des missions demande une nouvelle validation ; pas un changement des disponibilités
        $this->travel(1)->minutes();
        $this->actingAs($alice)->put(route('committee.volunteers.update', $bruno), [
            'role' => 'Trésorier', 'mission_type_ids' => [$tresorerie->id], 'missions' => 'Tenir les comptes.', 'actions' => 'Clôture des comptes en juin.',
            'responsibilities' => 'Répond du budget devant le comité.', 'availability' => 'Le samedi', 'skills' => 'Comptabilité',
        ]);
        $this->assertSame('validated', $p->fresh()->state());
        $this->travel(1)->minutes();
        $this->put(route('committee.volunteers.update', $bruno), ['role' => 'Trésorier', 'missions' => 'Tenir les comptes et préparer le budget.']);
        $this->assertSame('to_validate', $p->fresh()->state());

        // Fiche d'un compte hors comité : introuvable
        $this->get(route('committee.volunteers.show', $this->member('Hors', ''))) ->assertNotFound();
    }

    public function test_missions_types_et_charte_modifiables(): void
    {
        $this->actingAs($this->member('Alice'));
        $this->post(route('committee.volunteers.missions.store'), ['label' => 'Référent covoiturage'])->assertSessionHas('success');
        $m = CommitteeMissionType::where('label', 'Référent covoiturage')->first();
        $this->put(route('committee.volunteers.missions.update', $m), ['label' => 'Covoiturage', 'description' => 'Organise les trajets']);
        $this->assertSame('Covoiturage', $m->fresh()->label);
        $this->delete(route('committee.volunteers.missions.destroy', $m));
        $this->assertNull($m->fresh());

        $this->put(route('committee.volunteers.charter.update'), ['value' => 'Notre charte corrigée.'])->assertRedirect(route('committee.volunteers.index'));
        $this->get(route('committee.volunteers.index'))->assertSee('Notre charte corrigée.');
    }

    public function test_suggestions_et_situations_critiques(): void
    {
        $alice = $this->member('Alice');
        $this->actingAs($this->member('Parent', ''))->get(route('committee.suggestions.index'))->assertForbidden();

        $this->actingAs($alice)->get(route('committee.suggestions.create', ['type' => 'critique']))->assertOk()->assertSee('119')->assertSee('signal-sports@sports.gouv.fr');
        $this->post(route('committee.suggestions.store'), ['type' => 'critique', 'title' => 'Vestiaires sans surveillance', 'finding' => 'Le samedi, personne dans les vestiaires.', 'proposal' => 'Un bénévole référent à chaque séance.'])
            ->assertRedirect();
        $this->post(route('committee.suggestions.store'), ['type' => 'suggestion', 'title' => 'Covoiturage', 'finding' => 'Trop de voitures.']);
        $s = CommitteeSuggestion::where('type', 'critique')->first();

        $this->get(route('committee.dashboard'))->assertSee('1 situation(s) critique(s) en cours');
        $this->get(route('committee.suggestions.index'))->assertSeeInOrder(['Vestiaires sans surveillance', 'Covoiturage']);

        $this->post(route('committee.suggestions.comment', $s), ['body' => 'Planning des référents en cours.', 'status' => 'action']);
        $this->post(route('committee.suggestions.comment', $s), ['status' => 'resolved']);
        $this->assertSame('resolved', $s->fresh()->status);
        $this->get(route('committee.suggestions.show', $s))->assertSee('Planning des référents en cours.')->assertSee('Résolu')->assertSee('Alice Fictif');
        $this->get(route('committee.suggestions.index'))->assertDontSee('Vestiaires sans surveillance');
        $this->get(route('committee.suggestions.index', ['statut' => 'resolved']))->assertSee('Vestiaires sans surveillance');
    }
}
