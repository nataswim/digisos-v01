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
 * - rappel des convocations sans réponse dont la date limite est dans 3 jours, puis le lendemain ;
 * - le 1er et le 15 du mois : dossier d'inscription incomplet ou certificat médical à renouveler (saison en cours) ;
 * - déplacement : trois jours avant une compétition, les familles qui ont une voiture sont prévenues s'il manque
 *   des places ; la veille, chaque famille reçoit l'heure et le lieu de rendez-vous et sa voiture.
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
        [$convocations3, $phones4] = $this->convocations($webPush, $tomorrow->copy()->addDays(2), 'Plus que 3 jours pour répondre. ');
        $convocations += $convocations3;
        $phones2 += $phones4;
        [$dossiers, $phones5] = in_array((int) now('Europe/Paris')->day, [1, 15], true) ? $this->files($webPush) : [0, 0];
        $phones2 += $phones5;
        [$deplacements, $phones3] = $this->travel($webPush, $tomorrow);

        $this->info("Séances : {$seances} compte(s), convocations : {$convocations} compte(s), dossiers : {$dossiers} compte(s), déplacements : {$deplacements} compte(s), "
            . ($phones + $phones2 + $phones3) . ' téléphone(s) atteint(s).');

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
    private function convocations(WebPush $webPush, $date, string $prefix = 'Dernier jour demain pour répondre. '): array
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
            $push['body'] = $prefix . $push['body'];
            $phones += $webPush->toUsers($row['user'], 'convocations', $push)['sent'];
        }

        return [collect($parCompte)->pluck('user.id')->unique()->count(), $phones];
    }

    /**
     * Dossier de la saison en cours : pièces manquantes ou certificat médical à renouveler.
     *
     * @return array{0: int, 1: int} [comptes, téléphones]
     */
    private function files(WebPush $webPush): array
    {
        $memberships = \App\Models\Membership::with(['member.users', 'member.swimmer.users'])
            ->where('season', \App\Models\Membership::currentSeason())->whereNotIn('status', ['abandon'])->get();

        $parCompte = [];
        foreach ($memberships as $m) {
            $lignes = [];
            if ($manque = $m->missingFileItems()) {
                $lignes[] = 'à compléter : ' . mb_strtolower(implode(', ', $manque));
            }
            if ($m->certificateAlert() && $m->medical_certificate_year) {
                $lignes[] = 'certificat médical à renouveler';
            }
            if (! $lignes || ! $m->member) {
                continue;
            }
            $users = $m->member->users->concat($m->member->swimmer?->users ?? collect())->unique('id');
            foreach ($users as $u) {
                $parCompte[$u->id]['user'] = $u;
                $parCompte[$u->id]['lines'][] = $m->member->first_name . ' : ' . implode(' ; ', $lignes);
            }
        }

        $phones = 0;
        foreach ($parCompte as ['user' => $user, 'lines' => $lines]) {
            $phones += $webPush->toUsers($user, 'club', [
                'title' => 'Dossier d\'inscription à compléter',
                'body' => implode(' · ', array_unique($lines)) . '.',
                'url' => route('user.documents.index'),
                'tag' => 'dossier-' . now('Europe/Paris')->toDateString(),
            ])['sent'];
        }

        return [count($parCompte), $phones];
    }

    /** @return array{0: int, 1: int} [comptes, téléphones] */
    private function travel(WebPush $webPush, $tomorrow): array
    {
        $service = app(\App\Services\CompetitionTravel::class);
        $comptes = [];
        $phones = 0;

        // J-3 : il manque des places → familles qui ont une voiture (covoiturage, par leurs moyens, directement sur place)
        $inThreeDays = $tomorrow->copy()->addDays(2)->toDateString();
        foreach (\App\Models\Competition::where('is_published', true)->whereDate('starts_on', $inThreeDays)->get() as $c) {
            $s = $service->summary($c);
            $manque = collect(\App\Models\CompetitionRide::LEGS)->map(fn ($l, $leg) => $s['legs'][$leg]['waiting']->count())->filter();
            if ($manque->isEmpty()) {
                continue;
            }
            $texte = $manque->map(fn ($n, $leg) => $n . ' à l\'' . ($leg === 'aller' ? 'aller' : 'retour'))->implode(' et ');
            foreach ($s['attendances']->whereIn('travel_mode', ['covoiturage', 'seul', 'direct']) as $a) {
                $users = $a->swimmer->users;
                $phones += $webPush->toUsers($users, 'convocations', [
                    'title' => 'Covoiturage — ' . $c->title,
                    'body' => "Des nageurs cherchent encore une place ({$texte}). Pouvez-vous en emmener ? Touchez pour voir le récapitulatif.",
                    'url' => route('user.competitions.index') . '#deplacement-' . $c->id,
                    'tag' => 'covoiturage-' . $c->id,
                ])['sent'];
                foreach ($users as $u) { $comptes[$u->id] = true; }
            }
        }

        // Veille : rendez-vous et voiture de chaque nageur confirmé
        foreach (\App\Models\Competition::where('is_published', true)->whereDate('starts_on', $tomorrow->toDateString())->get() as $c) {
            $s = $service->summary($c);
            $parCompte = [];
            foreach ($s['attendances']->where('status', 'confirme') as $a) {
                $ligne = match ($a->travel_mode) {
                    'covoiturage' => $a->swimmer->first_name . ' : vous conduisez',
                    'cherche_place' => $a->swimmer->first_name . ' : ' . (($d = \App\Services\CompetitionTravel::carOf($s, $a, 'aller'))
                        ? 'voiture de la famille de ' . $d->swimmer->first_name : 'pas encore de place à l\'aller, contactez l\'encadrement'),
                    'seul' => $a->swimmer->first_name . ' : départ par vos moyens',
                    'direct' => $a->swimmer->first_name . ' : rendez-vous sur place',
                    'mutu_autre_club', 'mutu_club', 'mutu_selection' => $a->swimmer->first_name . ' : '
                        . mb_strtolower(\App\Models\CompetitionAttendance::SHARED_MODES[$a->travel_mode]) . ', voir les infos de l\'encadrement',
                    default => $a->swimmer->first_name . ' : déplacement non précisé',
                };
                foreach ($a->swimmer->users as $u) {
                    $parCompte[$u->id]['user'] = $u;
                    $parCompte[$u->id]['lines'][] = $ligne;
                }
            }
            $rdv = $c->meeting_point ? 'RDV ' . $c->meeting_point . ($c->departure_at ? ' à ' . $c->departure_at->format('H\hi') : '') . '. ' : '';
            foreach ($parCompte as $id => $row) {
                $phones += $webPush->toUsers($row['user'], 'convocations', [
                    'title' => 'Demain : ' . $c->title,
                    'body' => $rdv . implode(' · ', array_unique($row['lines'])) . '.',
                    'url' => route('user.competitions.index') . '#deplacement-' . $c->id,
                    'tag' => 'veille-' . $c->id,
                ])['sent'];
                $comptes[$id] = true;
            }
        }

        return [count($comptes), $phones];
    }
}
