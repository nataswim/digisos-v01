<?php

namespace Tests\Feature;

use App\Models\ClubRanking;
use App\Models\Role;
use App\Models\SwimRecord;
use App\Models\SwimRecordHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Synchronisation records du club ↔ ranking : création, record battu (historique), conservé,
 * âge FFN, nageur masqué exclu, aperçu puis confirmation. Données fictives.
 * Lancer : php artisan test --filter=RankingRecordSyncTest
 */
class RankingRecordSyncTest extends TestCase
{
    use RefreshDatabase;

    private function coach(): User
    {
        $role = Role::firstOrCreate(['slug' => 'coach'], ['name' => 'Coach', 'display_name' => 'coach', 'level' => 0]);
        $user = User::create(['name' => 'Coach Fictif', 'email' => 'coach@example.test', 'password' => bcrypt('secret-password'), 'role_id' => $role->id, 'status' => 'active']);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    private function rank(array $data): ClubRanking
    {
        return ClubRanking::create($data + ['sex' => 'F', 'pool' => 25, 'event' => '50 NL', 'rank' => 1, 'first_name' => 'Alice',
            'last_name' => 'Fictif', 'birth_year' => 2012, 'season' => 2026, 'location' => 'Villefictive', 'swum_on' => '2025-12-07', 'is_hidden' => false]);
    }

    public function test_preview_then_confirm(): void
    {
        $coach = $this->coach();
        // 14 ans (2026 − 2012) : 31.50, plus rapide que le record 32.06 → battu
        $this->rank(['time_cs' => 3150]);
        // 14 ans, même nageuse, plus lent : ignoré
        $this->rank(['time_cs' => 3300, 'swum_on' => '2025-11-01']);
        // 100 Dos 14 ans : pas de record → à créer
        $this->rank(['event' => '100 Dos', 'time_cs' => 7500]);
        // 50 Pap 14 ans : record plus rapide → conservé
        $this->rank(['event' => '50 Pap', 'time_cs' => 3600]);
        // Nageuse masquée (RGPD), plus rapide : exclue
        $this->rank(['first_name' => 'Masquee', 'time_cs' => 2900, 'is_hidden' => true]);
        // 25 ans → 21 ans et +
        $this->rank(['event' => '200 NL', 'first_name' => 'Brigitte', 'birth_year' => 2001, 'time_cs' => 15000]);

        $r14 = SwimRecord::create(['level' => 'club', 'pool' => 25, 'category' => '14', 'sex' => 'F', 'event' => '50 NL', 'time_cs' => 3206, 'swimmers' => 'ANCIENNE A.', 'season' => '2013-2014']);
        SwimRecord::create(['level' => 'club', 'pool' => 25, 'category' => '14', 'sex' => 'F', 'event' => '50 Pap', 'time_cs' => 3282, 'swimmers' => 'RAPIDE R.']);

        $this->actingAs($coach)->get(route('coach.records.sync-form'))->assertOk()
            ->assertSee('Record battu')->assertSee('À créer')->assertSee('FICTIF Alice')
            ->assertDontSee('Masquee')->assertSee('21 ans et +')->assertDontSee('RAPIDE R.');
        $this->get(route('coach.records.sync-form', ['voir' => 'tout']))->assertSee('RAPIDE R.')->assertSee('Conservé');
        $this->assertSame(2, SwimRecord::count());

        $this->post(route('coach.records.sync'), ['keys' => ['F|25|50 NL|14', 'F|25|100 Dos|14', 'F|25|50 Pap|14', 'F|25|50 NL|all']])
            ->assertRedirect()->assertSessionHas('success');

        $r14->refresh();
        $this->assertSame([3150, 'FICTIF Alice', '2025-2026', 2012, 'Villefictive', '07/12/2025'],
            [$r14->time_cs, $r14->swimmers, $r14->season, $r14->birth_year, $r14->location, $r14->date_label]);
        $this->assertSame(3282, SwimRecord::where(['event' => '50 Pap', 'category' => '14'])->value('time_cs'));
        $this->assertSame(7500, SwimRecord::where(['event' => '100 Dos', 'category' => '14'])->value('time_cs'));
        $this->assertSame(3150, SwimRecord::where(['event' => '50 NL', 'category' => 'all'])->value('time_cs'));
        $this->assertNull(SwimRecord::where(['event' => '200 NL'])->first()); // non coché

        $old = SwimRecordHistory::sole();
        $this->assertSame([3206, 'ANCIENNE A.', '2013-2014', 3150, $coach->id], [$old->time_cs, $old->swimmers, $old->season, $old->beaten_by_cs, $old->replaced_by]);

        // Page publique : ancien record affiché
        Auth::logout();
        $this->get(route('records.index', ['niveau' => 'club', 'bassin' => 25, 'categorie' => '14']))
            ->assertOk()->assertSee('ancien record')->assertSee('ANCIENNE A.');
    }

    public function test_slower_correction_has_no_history_and_guest_blocked(): void
    {
        $record = SwimRecord::create(['level' => 'club', 'pool' => 25, 'category' => 'all', 'sex' => 'M', 'event' => '50 NL', 'time_cs' => 2500, 'swimmers' => 'X']);
        $record->update(['time_cs' => 2600]);
        $this->assertSame(0, SwimRecordHistory::count());

        $this->get(route('coach.records.sync-form'))->assertRedirect();
        $this->post(route('coach.records.sync'), ['keys' => ['M|25|50 NL|all']])->assertRedirect();
        $this->assertSame(2600, $record->fresh()->time_cs);
    }
}
