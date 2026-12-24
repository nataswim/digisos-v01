<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SwimRecord;
use App\Models\User;
use App\Services\ClubRecordCsv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Records du club : catégories d'âge 7–21+, saison, import CSV des archives (aperçu, confirmation,
 * record actuel plus rapide conservé, « Toutes catégories » recalculé). Données fictives.
 * Lancer : php artisan test --filter=ClubRecordsImportTest
 */
class ClubRecordsImportTest extends TestCase
{
    use RefreshDatabase;

    private const CSV = "sexe;bassin;epreuve;categorie;temps;saison;nageur\n"
        . "F;25;50 NL;11;32\"06;2011 - 2012;FICTIF A.\n"
        . "F;25;50 NL;12;30\"43;2012-2013;FICTIF A.\n"
        . "Dames;25;100 PAP;21 ans et +;1'05\"43;2016-2017;EXEMPLE C.\n"
        . "M;50;50 BR;21+;33\"69;2017-2018;MODELE N.\n"
        . "M;50;100 4N;12;1'20\"00;2017-2018;MODELE N.\n"
        . "M;25;50 BR;9;1'10\"36;2011-2012;MODELE Q.\n";

    private function coach(): User
    {
        $role = Role::firstOrCreate(['slug' => 'coach'], ['name' => 'Coach', 'display_name' => 'coach', 'level' => 0]);
        $user = User::create(['name' => 'Coach Fictif', 'email' => 'coach@example.test', 'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    public function test_parser_reads_archive_lines(): void
    {
        $parsed = (new ClubRecordCsv())->parse(self::CSV);

        $this->assertCount(5, $parsed['records']);
        $this->assertCount(1, $parsed['errors']); // 100 4N en 50 m
        $this->assertStringContainsString('Ligne 6', $parsed['errors'][0]);
        $pap = collect($parsed['records'])->firstWhere('event', '100 Pap');
        $this->assertSame(['F', 25, '21', 6543, '2016-2017', 'EXEMPLE C.'], [$pap['sex'], $pap['pool'], $pap['category'], $pap['time_cs'], $pap['season'], $pap['swimmers']]);
        $this->assertSame('2011-2012', collect($parsed['records'])->firstWhere('category', '11')['season']);
        $this->assertSame('50 Brasse', collect($parsed['records'])->firstWhere('category', '9')['event']);
    }

    public function test_import_preview_then_confirm_keeps_faster_records_and_updates_all(): void
    {
        $coach = $this->coach();
        SwimRecord::create(['level' => 'club', 'pool' => 25, 'category' => '12', 'sex' => 'F', 'event' => '50 NL', 'time_cs' => 2900, 'swimmers' => 'ACTUELLE R.']);

        $this->actingAs($coach)->get(route('coach.records.club-import-form'))->assertOk()->assertSee('Importer des records du club');

        // Aperçu : rien n'est enregistré
        $this->post(route('coach.records.club-import'), ['file' => UploadedFile::fake()->createWithContent('records.csv', self::CSV), 'update_all' => 1])
            ->assertOk()->assertSee('Aperçu : 5 record(s)')->assertSee('Ignoré')->assertSee('21 ans et +');
        $this->assertSame(1, SwimRecord::count());

        // Confirmation
        $this->post(route('coach.records.club-import'), ['text' => self::CSV, 'update_all' => 1, 'confirm' => 1])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertSame('ACTUELLE R.', SwimRecord::where(['category' => '12', 'event' => '50 NL'])->value('swimmers'));
        $eleven = SwimRecord::where(['category' => '11', 'event' => '50 NL', 'sex' => 'F'])->first();
        $this->assertSame(['FICTIF A.', '2011-2012', 'Saison 2011-2012'], [$eleven->swimmers, $eleven->season, $eleven->date_label]);
        // Toutes catégories = meilleur temps tous âges (record existant de 12 ans)
        $all = SwimRecord::where(['category' => 'all', 'event' => '50 NL', 'sex' => 'F', 'pool' => 25])->first();
        $this->assertSame([2900, 'ACTUELLE R.'], [$all->time_cs, $all->swimmers]);
        $this->assertSame(4 + 1 + 4, SwimRecord::count()); // 4 importés + existant + 4 « toutes catégories »

        // Page publique : catégorie 21+ et saison affichées
        \Illuminate\Support\Facades\Auth::logout();
        $this->get(route('records.index', ['niveau' => 'club', 'bassin' => 25, 'categorie' => '21']))
            ->assertOk()->assertSee('21 ans et +')->assertSeeText('EXEMPLE C.')->assertSee('Saison 2016-2017');
        // Catégories d'âge du club absentes des records officiels
        $this->get(route('records.index', ['niveau' => 'france', 'bassin' => 25, 'categorie' => '9']))
            ->assertOk()->assertDontSee('>9 ans<', false);
    }

    public function test_force_replaces_faster_record_and_guest_cannot_import(): void
    {
        $this->post(route('coach.records.club-import'), ['text' => self::CSV])->assertRedirect();
        $this->assertSame(0, SwimRecord::count());

        $coach = $this->coach();
        SwimRecord::create(['level' => 'club', 'pool' => 25, 'category' => '12', 'sex' => 'F', 'event' => '50 NL', 'time_cs' => 2900, 'swimmers' => 'ACTUELLE R.']);
        $this->actingAs($coach)->post(route('coach.records.club-import'), ['text' => self::CSV, 'force' => 1, 'update_all' => 0, 'confirm' => 1])->assertRedirect();
        $this->assertSame('FICTIF A.', SwimRecord::where(['category' => '12', 'event' => '50 NL'])->value('swimmers'));
        $this->assertSame(0, SwimRecord::where('category', 'all')->count());
    }
}
