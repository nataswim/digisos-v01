<?php

namespace App\Console\Commands;

use App\Models\CompetitionAttendance;
use App\Models\PlanningSwimmer;
use App\Models\PresenceIntent;
use App\Notifications\CompetitionConvocationNotification;
use App\Services\WebPush\WebPush;
use App\Support\TrainingCalendar;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Notifications automatiques de fin de journée (lancée chaque soir par le planificateur) :
 * - rappel des séances du lendemain aux familles (sauf nageur déjà annoncé absent) ;
 * - rappel des convocations sans réponse dont la date limite est le lendemain.
 */
class DailyPushReminders extends Command
{
    protected $signature = 'cnbb:rappels-du-soir {--force : Renvoyer même si déjà fait aujourd\'hui}';

    protected $description = 'Envoyer les rappels du soir sur les téléphones (séances de demain, réponses aux convocations)';

    public function handle(WebPush $webPush): int
    {
        if (! $webPush->isConfigured()) {
            $this->warn('Notifications non configurées (clés VAPID absentes du .env).');

            return self::SUCCESS;
        }
        $today = now('Europe/Paris')->toDateString();
        if (! $this->option('force') && ! Cache::add('push-rappels-' . $today, true, now()->addDays(2))) {
            $this->info('Rappels déjà envoyés aujourd\'hui.');

            return self::SUCCESS;
        }

        $tomorrow = now('Europe/Paris')->addDay()->startOfDay();
        [$seances, $phones] = $this->sessions($webPush, $tomorrow);
        [$convocations, $phones2] = $this->convocations($webPush, $tomorrow);

        $this->info("Séances : {$seances} compte(s), convocations : {$convocations} compte(s), " . ($phones + $phones2) . ' téléphone(s) atteint(s).');

        return self::SUCCESS;
    }

    /** @return array{0: int, 1: int} */
    private function sessions(WebPush $webPush, $date): array
    {
        $swimmers = PlanningSwimmer::active()->whereHas('users')->with(['users', 'groups'])->get();
        $absents = PresenceIntent::where('date', $date->toDateString())->where('status', 'absent')->get()
            ->map(fn ($i) => $i->planning_swimmer_id . '|' . $i->planning_slot_id)->flip();

        $parCompte = [];
        foreach ($swimmers as $swimmer) {
            $lines = TrainingCalendar::sessions($swimmer, $date, $date->copy()->endOfDay(), false)
                ->reject(fn ($s) => $absents->has($swimmer->id . '|' . $s['slot']->id))
                ->map(fn ($s) => $swimmer->first_name . ' ' . $s['slot']->time_range . ($s['slot']->group ? ' (' . $s['slot']->group->name . ')' : ''));
            if ($lines->isEmpty()) {
                continue;
            }
            foreach ($swimmer->users as $user) {
                $parCompte[$user->id]['user'] = $user;
                foreach ($lines as $l) {
                    $parCompte[$user->id]['lines'][] = $l;
                }
            }
        }

        $phones = 0;
        foreach ($parCompte as ['user' => $user, 'lines' => $lines]) {
            $phones += $webPush->toUsers($user, 'seances', [
                'title' => 'Demain : entraînement',
                'body' => implode(' · ', array_unique($lines)) . '. Absent ? Prévenez dans « Mes présences ».',
                'url' => route('user.presence-intents.index'),
                'tag' => 'seances-' . $date->toDateString(),
            ])['sent'];
        }

        return [count($parCompte), $phones];
    }

    /** @return array{0: int, 1: int} */
    private function convocations(WebPush $webPush, $date): array
    {
        $attendances = CompetitionAttendance::where('status', 'convoque')
            ->whereHas('competition', fn ($q) => $q->whereDate('response_deadline', $date->toDateString()))
            ->with(['competition', 'swimmer.users'])->get();

        $parCompte = [];
        foreach ($attendances as $a) {
            foreach ($a->swimmer?->users ?? [] as $user) {
                $key = $user->id . '-' . $a->competition_id;
                $parCompte[$key]['user'] = $user;
                $parCompte[$key]['competition'] = $a->competition;
                $parCompte[$key]['names'][] = $a->swimmer->first_name;
            }
        }

        $phones = 0;
        foreach ($parCompte as $row) {
            $push = (new CompetitionConvocationNotification($row['competition'], array_values(array_unique($row['names'])), true))->toPush();
            $push['body'] = 'Dernier jour demain pour répondre. ' . $push['body'];
            $phones += $webPush->toUsers($row['user'], 'convocations', $push)['sent'];
        }

        return [collect($parCompte)->pluck('user.id')->unique()->count(), $phones];
    }
}
