<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\Membership;
use App\Models\Role;
use App\Models\Spending;
use App\Models\SpendingCategory;
use App\Models\SpendingLog;
use App\Models\SpendingType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Dépenses du club (comité directeur) : ajout avec justificatif PDF privé, validation par un autre membre,
 * payée le, budget par catégorie, types/catégories réglés par l'admin, exports. Données fictives.
 * Lancer : php artisan test --filter=CommitteeSpendingTest
 */
class CommitteeSpendingTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Storage::fake('local');
    }

    private function account(string $role, string $first, ?string $function = null): User
    {
        $r = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role), 'display_name' => $role, 'level' => 0]);
        $this->n++;
        $u = User::create(['name' => "{$first} Fictif", 'first_name' => $first, 'last_name' => 'Fictif',
            'email' => "compte{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();
        if ($function) {
            CommitteeMember::create(['user_id' => $u->id, 'function' => $function]);
        }

        return $u;
    }

    private function pdf(string $name = 'facture.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'date' => today()->toDateString(), 'label' => 'Bonnets du club', 'supplier' => 'Magasin fictif', 'amount' => '120,50',
            'spending_type_id' => SpendingType::where('name', 'Facture fournisseur')->value('id'),
            'spending_category_id' => SpendingCategory::where('name', 'Équipements / textile')->value('id'),
            'payment_method' => 'virement',
        ];
    }

    public function test_listes_par_defaut_et_acces_reserve_au_comite(): void
    {
        $this->assertSame(7, SpendingType::count());
        $this->assertSame(9, SpendingCategory::count());

        $this->actingAs($this->account('user', 'Adherent'))->get(route('committee.spending.index'))->assertForbidden();
        $this->actingAs($this->account('user', 'Membre', 'membre'))->get(route('committee.spending.index'))->assertOk()
            ->assertSee('Trésorerie — Dépenses')->assertSee('Matériel sportif')->assertDontSee('Réglages (administrateur)');
    }

    public function test_circuit_ajout_validation_paiement_et_justificatif_prive(): void
    {
        $auteur = $this->account('user', 'Auteur', 'secretaire');
        $autre = $this->account('user', 'Autre', 'membre');

        // Ajout sans justificatif : la validation est refusée tant qu'il n'y a pas de PDF
        $this->actingAs($auteur)->post(route('committee.spending.store'), $this->payload())->assertRedirect();
        $s = Spending::firstOrFail();
        $this->actingAs($autre)->get(route('committee.dashboard'))->assertOk()->assertSee('1 dépense(s) à valider');
        $this->actingAs($auteur)->get(route('committee.dashboard'))->assertOk()->assertDontSee('dépense(s) à valider');
        $this->assertSame([12050, 'a_valider', $auteur->id], [$s->amount_cents, $s->status, $s->created_by]);

        // L'auteur ne valide pas sa propre dépense
        $this->post(route('committee.spending.review', $s), ['decision' => 'validate'])->assertForbidden();
        $this->actingAs($autre)->post(route('committee.spending.review', $s), ['decision' => 'validate'])->assertSessionHas('error');
        $this->assertSame('a_valider', $s->fresh()->status);

        // Seul un PDF est accepté
        $this->actingAs($auteur)->put(route('committee.spending.update', $s), $this->payload(['files' => [UploadedFile::fake()->create('photo.jpg', 50, 'image/jpeg')]]))
            ->assertSessionHasErrors('files.0');
        $this->put(route('committee.spending.update', $s), $this->payload(['files' => [$this->pdf()]]))->assertSessionHas('success');
        $file = $s->files()->firstOrFail();
        Storage::disk('local')->assertExists($file->path);
        $this->assertStringStartsWith('spendings/' . $s->id . '/', $file->path);

        // Tout le comité ouvre le justificatif (ouverture enregistrée) ; un adhérent non
        $this->actingAs($autre)->get(route('committee.spending.file', [$s, $file]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertTrue(SpendingLog::where('spending_id', $s->id)->where('action', 'file_open')->where('user_id', $autre->id)->exists());
        $this->actingAs($this->account('user', 'Adherent'))->get(route('committee.spending.file', [$s, $file]))->assertForbidden();

        // Validation par un autre membre, puis payée
        $this->actingAs($autre)->post(route('committee.spending.review', $s), ['decision' => 'validate'])->assertSessionHas('success');
        $this->assertSame(['validee', $autre->id], [$s->fresh()->status, $s->fresh()->validated_by]);
        $this->actingAs($auteur)->get(route('committee.spending.edit', $s))->assertRedirect(route('committee.spending.show', $s));
        $this->put(route('committee.spending.update', $s), $this->payload())->assertForbidden();
        $this->post(route('committee.spending.pay', $s), ['action' => 'pay', 'paid_on' => today()->toDateString()])->assertSessionHas('success');
        $this->assertSame('payee', $s->fresh()->status);
        $this->assertSame(today()->toDateString(), $s->fresh()->paid_on->toDateString());

        // Seul l'admin annule un paiement
        $this->post(route('committee.spending.pay', $s), ['action' => 'unpay'])->assertForbidden();
        $this->actingAs($this->account('admin', 'Admin'))->post(route('committee.spending.pay', $s), ['action' => 'unpay'])->assertSessionHas('success');
        $this->assertSame('validee', $s->fresh()->status);

        $this->actingAs($autre)->get(route('committee.spending.show', $s))->assertOk()->assertSee('Bonnets du club')->assertSee('facture.pdf')->assertSee('Validée');
    }

    public function test_refus_avec_motif_puis_correction_qui_repasse_a_valider(): void
    {
        $auteur = $this->account('user', 'Auteur', 'membre');
        $autre = $this->account('user', 'Autre', 'tresorier');
        $this->actingAs($auteur)->post(route('committee.spending.store'), $this->payload(['files' => [$this->pdf()]]));
        $s = Spending::firstOrFail();

        $this->actingAs($autre)->post(route('committee.spending.review', $s), ['decision' => 'refuse'])->assertSessionHasErrors('refusal_reason');
        $this->post(route('committee.spending.review', $s), ['decision' => 'refuse', 'refusal_reason' => 'Facture illisible'])->assertSessionHas('success');
        $this->assertSame(['refusee', 'Facture illisible'], [$s->fresh()->status, $s->fresh()->refusal_reason]);

        // Un autre membre ne modifie pas la dépense d'autrui
        $this->put(route('committee.spending.update', $s), $this->payload())->assertForbidden();
        $this->actingAs($auteur)->put(route('committee.spending.update', $s), $this->payload(['amount' => '100']))->assertSessionHas('success');
        $this->assertSame(['a_valider', 10000, null], [$s->fresh()->status, $s->fresh()->amount_cents, $s->fresh()->refusal_reason]);

        // Suppression par l'auteur : fichiers retirés, trace gardée
        $path = $s->files()->value('path');
        $this->delete(route('committee.spending.destroy', $s))->assertRedirect(route('committee.spending.index'));
        Storage::disk('local')->assertMissing($path);
        $this->assertTrue(SpendingLog::where('action', 'delete')->exists());
    }

    public function test_budget_par_categorie_et_exports(): void
    {
        $season = Membership::currentSeason();
        $tresorier = $this->account('user', 'Tresorier', 'tresorier');
        $membre = $this->account('user', 'Membre', 'membre');
        $cat = SpendingCategory::where('name', 'Équipements / textile')->value('id');

        $this->actingAs($membre)->put(route('committee.spending.budgets'), ['season' => $season, 'budgets' => [$cat => '100']])->assertForbidden();
        $this->actingAs($tresorier)->put(route('committee.spending.budgets'), ['season' => $season, 'budgets' => [$cat => '100']])->assertSessionHas('success');

        $this->actingAs($membre)->post(route('committee.spending.store'), $this->payload());
        $this->get(route('committee.spending.index'))->assertOk()->assertSee('121 %')->assertSee('dépassement de 20,50');

        $csv = $this->get(route('committee.spending.csv', ['saison' => $season]))->assertOk()->getContent();
        $this->assertStringContainsString('"Bonnets du club";"Magasin fictif";120,50', $csv);
        $this->get(route('committee.spending.pdf', ['saison' => $season]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_admin_regle_types_et_categories(): void
    {
        $admin = $this->account('admin', 'Admin');
        $membre = $this->account('user', 'Membre', 'membre');

        $this->actingAs($membre)->post(route('committee.spending.settings.store', 'type'), ['name' => 'Don'])->assertForbidden();
        $this->actingAs($admin)->post(route('committee.spending.settings.store', 'categorie'), ['name' => 'Piscine', 'color' => '#123456'])->assertSessionHas('success');
        $this->assertTrue(SpendingCategory::where('name', 'Piscine')->where('color', '#123456')->exists());

        // Utilisée : désactivée plutôt que supprimée
        $this->actingAs($membre)->post(route('committee.spending.store'), $this->payload());
        $cat = SpendingCategory::where('name', 'Équipements / textile')->firstOrFail();
        $this->actingAs($admin)->delete(route('committee.spending.settings.destroy', ['categorie', $cat->id]))->assertSessionHas('success');
        $this->assertFalse($cat->fresh()->is_active);
        $libre = SpendingCategory::where('name', 'Piscine')->firstOrFail();
        $this->delete(route('committee.spending.settings.destroy', ['categorie', $libre->id]));
        $this->assertNull($libre->fresh());

        $this->get(route('committee.spending.index'))->assertOk()->assertSee('Réglages (administrateur)');
        $this->get(route('committee.spending.create'))->assertOk()->assertDontSee('Équipements / textile');
    }
}
