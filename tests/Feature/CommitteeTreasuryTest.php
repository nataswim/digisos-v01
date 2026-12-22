<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPayment;
use App\Models\Quote;
use App\Models\Receipt;
use App\Models\ReceiptCategory;
use App\Models\Role;
use App\Models\Spending;
use App\Models\SpendingCategory;
use App\Models\TreasuryFile;
use App\Models\TreasuryLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Trésorerie du comité : recettes (attendue → encaissée, objectifs, cotisations en un total), devis (bureau, comparaison,
 * transformation en dépense), synthèse et PDF, onglets. Données fictives.
 * Lancer : php artisan test --filter=CommitteeTreasuryTest
 */
class CommitteeTreasuryTest extends TestCase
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
            'email' => "tresor{$this->n}@example.test", 'password' => bcrypt('secret-password'), 'role_id' => $r->id, 'status' => 'active']);
        $u->forceFill(['email_verified_at' => now()])->save();
        if ($function) {
            CommitteeMember::create(['user_id' => $u->id, 'function' => $function]);
        }

        return $u;
    }

    private function pdf(string $name = 'piece.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    public function test_recettes_attendue_encaissee_objectifs_et_cotisations(): void
    {
        $membre = $this->account('user', 'Membre', 'membre');
        $tresorier = $this->account('user', 'Tresorier', 'tresorier');
        $cat = ReceiptCategory::where('name', 'Subventions')->value('id');
        $this->assertSame(8, ReceiptCategory::count());

        // Accès : comité seulement
        $this->actingAs($this->account('user', 'Adherent'))->get(route('committee.treasury.receipts.index'))->assertForbidden();

        // Recette attendue avec justificatif
        $this->actingAs($membre)->post(route('committee.treasury.receipts.store'), [
            'date' => today()->subDays(3)->toDateString(), 'label' => 'Subvention municipale', 'payer' => 'Mairie fictive', 'amount' => '1500',
            'receipt_category_id' => $cat, 'files' => [$this->pdf('attestation.pdf')],
        ])->assertRedirect();
        $r = Receipt::sole();
        $this->assertSame(['attendue', 150000, true], [$r->status, $r->amount_cents, $r->is_late]);
        $file = TreasuryFile::sole();
        Storage::disk('local')->assertExists($file->path);

        // Recette déjà encaissée
        $this->post(route('committee.treasury.receipts.store'), ['date' => today()->toDateString(), 'label' => 'Buvette du meeting', 'amount' => '230,40',
            'receipt_category_id' => ReceiptCategory::where('name', 'like', 'Manifestations%')->value('id'), 'already_cashed' => 1])->assertRedirect();
        $this->assertSame('encaissee', Receipt::where('label', 'Buvette du meeting')->value('status'));

        // Cotisations : un seul total, sans nom
        $member = Member::create(['first_name' => 'Zoé', 'last_name' => 'Cotisante', 'birth_date' => '2012-05-01']);
        $ms = Membership::create(['member_id' => $member->id, 'season' => Membership::currentSeason(), 'price_cents' => 19000, 'status' => 'valide']);
        MembershipPayment::create(['membership_id' => $ms->id, 'method' => 'cheque', 'amount_cents' => 19000, 'is_cashed' => true, 'cashed_on' => today()]);
        MembershipPayment::create(['membership_id' => $ms->id, 'method' => 'cheque', 'amount_cents' => 5000, 'is_cashed' => false]);

        $this->get(route('committee.treasury.receipts.index'))->assertOk()
            ->assertSeeInOrder(['2 recette(s)', 'Subvention municipale', 'Chiffres de la saison', 'Recettes encaissées', '420,40 €', 'dont cotisations : 190,00 €'])
            ->assertSee('1 recette(s) en retard')->assertDontSee('Cotisante')->assertDontSee('Zoé')
            ->assertDontSee('Enregistrer les objectifs');

        // Ouverture du justificatif enregistrée
        $this->get(route('committee.treasury.receipts.file', [$r, $file]))->assertOk();
        $this->assertTrue(TreasuryLog::where('action', 'file_open')->exists());

        // Encaissement par un autre membre
        $this->actingAs($tresorier)->post(route('committee.treasury.receipts.status', $r), ['action' => 'cash', 'cashed_on' => today()->toDateString(), 'payment_method' => 'virement'])
            ->assertSessionHas('success');
        $this->assertSame('encaissee', $r->fresh()->status);
        // L'auteur ne peut plus la modifier ; seul l'admin annule l'encaissement
        $this->actingAs($membre)->get(route('committee.treasury.receipts.edit', $r))->assertRedirect(route('committee.treasury.receipts.show', $r));
        $this->post(route('committee.treasury.receipts.status', $r), ['action' => 'uncash'])->assertForbidden();

        // Objectifs : bureau seulement
        $this->put(route('committee.treasury.receipts.targets'), ['season' => Membership::currentSeason(), 'targets' => [$cat => '3000']])->assertForbidden();
        $this->actingAs($tresorier)->put(route('committee.treasury.receipts.targets'), ['season' => Membership::currentSeason(), 'targets' => [$cat => '3000']])->assertSessionHas('success');
        $this->get(route('committee.treasury.receipts.index'))->assertSee('50 %')->assertSee('Enregistrer les objectifs');

        // Exports
        $csv = $this->get(route('committee.treasury.receipts.csv'))->assertOk()->getContent();
        $this->assertStringContainsString('Subvention municipale', $csv);
        $this->assertStringContainsString('Cotisations des adhérents encaissées', $csv);
        $this->assertStringNotContainsString('Cotisante', $csv);
        $this->assertSame('application/pdf', $this->get(route('committee.treasury.receipts.pdf'))->assertOk()->headers->get('Content-Type'));
    }

    public function test_devis_comparaison_acceptation_bureau_et_transformation_en_depense(): void
    {
        $membre = $this->account('user', 'Membre', 'membre');
        $president = $this->account('user', 'President', 'president');
        $cat = SpendingCategory::where('name', 'Équipements / textile')->value('id');
        $devis = fn (string $supplier, string $amount, array $extra = []) => $extra + ['date' => today()->toDateString(), 'label' => '150 bonnets',
            'supplier' => $supplier, 'need' => 'Bonnets du club', 'amount' => $amount, 'spending_category_id' => $cat, 'valid_until' => today()->addDays(10)->toDateString()];

        $this->actingAs($membre)->post(route('committee.treasury.quotes.store'), $devis('Fournisseur A', '450', ['files' => [$this->pdf('devis-a.pdf')]]))->assertRedirect();
        $this->post(route('committee.treasury.quotes.store'), $devis('Fournisseur B', '390'))->assertRedirect();
        $this->post(route('committee.treasury.quotes.store'), $devis('Fournisseur C', '410', ['need' => 'bonnets du club ']))->assertRedirect();
        [$a, $b, $c] = Quote::orderBy('id')->get()->all();
        $this->assertSame('bonnets du club', $c->need); // espaces retirés ; regroupé sans tenir compte des majuscules

        // Liste groupée par besoin, comparaison, alerte d'expiration
        $this->get(route('committee.treasury.quotes.index'))->assertOk()
            ->assertSee('Besoin : Bonnets du club · 3 devis', false)->assertSeeInOrder(['Fournisseur B', 'Fournisseur C', 'Fournisseur A'])
            ->assertSee('moins cher')->assertSee('expirent dans les 15 jours');
        $this->get(route('committee.treasury.quotes.show', $a))->assertOk()->assertSee('Comparaison')->assertSee('+60,00 €')
            ->assertSee('En attente de décision du bureau');

        // Un simple membre ne décide pas
        $this->post(route('committee.treasury.quotes.decide', $b), ['decision' => 'accept'])->assertForbidden();
        $this->post(route('committee.treasury.quotes.convert', $b))->assertForbidden();

        // Le président accepte B : A et C refusés automatiquement
        $this->actingAs($president)->post(route('committee.treasury.quotes.decide', $b), ['decision' => 'accept'])->assertSessionHas('success');
        $this->assertSame(['refuse', 'accepte', 'refuse'], Quote::orderBy('id')->pluck('status')->all());
        $this->assertStringContainsString('Autre devis retenu : Fournisseur B', $a->fresh()->refusal_reason);

        // Transformer en dépense : n'importe quel membre du comité
        $this->actingAs($membre);
        $this->post(route('committee.treasury.quotes.convert', $b))->assertRedirect();
        $s = Spending::sole();
        $this->assertSame(['a_valider', 39000, 'Fournisseur B', $cat, $membre->id], [$s->status, $s->amount_cents, $s->supplier, $s->spending_category_id, $s->created_by]);
        $this->assertSame($s->id, $b->fresh()->spending_id);
        // Une seconde fois : renvoie vers la même dépense
        $this->post(route('committee.treasury.quotes.convert', $b))->assertRedirect(route('committee.spending.show', $s));
        $this->assertSame(1, Spending::count());
        $this->get(route('committee.spending.show', $s))->assertSee('Fournisseur B · accepté le');

        // Devis expiré : ne peut pas être accepté
        $this->post(route('committee.treasury.quotes.store'), $devis('Fournisseur D', '100', ['need' => null, 'date' => today()->subDays(40)->toDateString(), 'valid_until' => today()->subDay()->toDateString()]));
        $d = Quote::where('supplier', 'Fournisseur D')->first();
        $this->assertTrue($d->is_expired);
        $this->actingAs($president)->post(route('committee.treasury.quotes.decide', $d), ['decision' => 'accept'])->assertSessionHas('error');
        $this->assertSame('a_decider', $d->fresh()->status);
    }

    public function test_conversion_copie_les_pdf_du_devis(): void
    {
        $tresorier = $this->account('user', 'Tresorier', 'tresorier');
        $this->actingAs($tresorier)->post(route('committee.treasury.quotes.store'), ['date' => today()->toDateString(), 'label' => 'Chronomètres', 'supplier' => 'Fournisseur E',
            'amount' => '250', 'spending_category_id' => SpendingCategory::value('id'), 'files' => [$this->pdf('devis-e.pdf')]]);
        $q = Quote::sole();
        $this->post(route('committee.treasury.quotes.decide', $q), ['decision' => 'accept']);
        $this->post(route('committee.treasury.quotes.convert', $q));
        $s = Spending::sole();
        $this->assertSame('devis-e.pdf', $s->files()->value('original_name'));
        Storage::disk('local')->assertExists($s->files()->value('path'));
    }

    public function test_synthese_solde_onglets_et_menu(): void
    {
        $membre = $this->account('user', 'Membre', 'membre');
        $season = Membership::currentSeason();
        $day = today()->toDateString();
        Receipt::create(['date' => $day, 'label' => 'Partenaire fictif', 'amount_cents' => 100000, 'receipt_category_id' => ReceiptCategory::value('id'), 'status' => 'encaissee', 'cashed_on' => $day]);
        Receipt::create(['date' => today()->subDay(), 'label' => 'Subvention en retard', 'amount_cents' => 50000, 'receipt_category_id' => ReceiptCategory::value('id'), 'status' => 'attendue']);
        Receipt::create(['date' => $day, 'label' => 'Annulée', 'amount_cents' => 99900, 'receipt_category_id' => ReceiptCategory::value('id'), 'status' => 'annulee']);
        $base = ['date' => $day, 'spending_type_id' => \App\Models\SpendingType::value('id'), 'spending_category_id' => SpendingCategory::value('id')];
        Spending::create($base + ['label' => 'Payée', 'amount_cents' => 30000, 'status' => 'payee', 'paid_on' => $day]);
        Spending::create($base + ['label' => 'À payer', 'amount_cents' => 20000, 'status' => 'validee']);
        Spending::create($base + ['label' => 'Refusée', 'amount_cents' => 77700, 'status' => 'refusee']);

        $this->actingAs($membre)->get(route('committee.treasury.index'))->assertOk()
            // 22/12/2026 : plus de cartes « Recettes encaissées / Dépenses payées / Soldes » en haut (le PDF les garde)
            ->assertDontSee('Solde réalisé')->assertDontSee('Solde prévisionnel')->assertSee('Prévu et réalisé')
            ->assertSee('Accueil · voir plus')
            ->assertSee('Subvention en retard')->assertDontSee('999,00')->assertDontSee('777,00')
            ->assertSeeInOrder(['Synthèse', 'Dépenses', 'Recettes', 'Devis'])
            ->assertSee(route('committee.treasury.receipts.index'), false);
        $this->assertSame('application/pdf', $this->get(route('committee.treasury.pdf', ['saison' => $season]))->assertOk()->headers->get('Content-Type'));

        // Dépenses : titre, liste avant les chiffres, onglets de la trésorerie
        $this->get(route('committee.spending.index'))->assertOk()
            ->assertSee('Trésorerie — Dépenses')
            ->assertSeeInOrder(['Ajouter une dépense', '3 dépense(s)', 'Chiffres de la saison', 'Dépenses de la saison', 'Budget par catégorie', "Frais d'engagement en compétition"], false)
            ->assertSee(route('committee.treasury.quotes.index'), false);

        // Tableau de bord : « Trésorerie » dans Travail du comité
        $this->get(route('committee.dashboard'))->assertOk()->assertSee(route('committee.treasury.index'), false);
    }
}
