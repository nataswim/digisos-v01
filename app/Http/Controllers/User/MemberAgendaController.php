<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\CompetitionAttendance;
use App\Models\PlanningSwimmer;
use App\Models\PresenceIntent;
use App\Models\User;
use App\Support\TrainingCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Espace adhérent → Mon agenda : un lien secret (iCal) que l'application d'agenda du téléphone (Google, Apple, Outlook)
 * lit d'elle-même. Il contient les entraînements des nageurs du compte (selon les créneaux de leurs groupes, 8 semaines)
 * et leurs compétitions (convoqué ou présence confirmée). Lien personnel, renouvelable (l'ancien cesse alors de marcher).
 */
class MemberAgendaController extends Controller
{
    public const WEEKS = 8;

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasRole('visitor')) {
            return redirect()->route('visitor.dashboard');
        }
        if (! $user->calendar_token) {
            $user->forceFill(['calendar_token' => Str::random(40)])->save();
        }
        $url = route('agenda.feed', $user->calendar_token);

        return view('user.agenda.show', [
            'url' => $url,
            'webcal' => preg_replace('#^https?://#', 'webcal://', $url),
            'swimmers' => PlanningSwimmer::linkedTo($user->id)->active()->with('groups')->orderBy('first_name')->get(),
        ]);
    }

    public function regenerate(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['calendar_token' => Str::random(40)])->save();

        return redirect()->route('user.agenda.show')->with('success', 'Nouveau lien créé : l\'ancien ne fonctionne plus. Ajoutez le nouveau lien à votre agenda.');
    }

    /** Fichier iCal (lu sans connexion grâce au jeton secret). */
    public function feed(string $token): Response
    {
        $user = User::where('calendar_token', $token)->where('status', 'active')->first();
        abort_unless($user && ! $user->hasRole('visitor'), 404);

        return response(self::ics($user), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="cnbb-agenda.ics"',
            'Cache-Control' => 'private, max-age=900',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    public static function ics(User $user): string
    {
        $swimmers = PlanningSwimmer::linkedTo($user->id)->active()->with('groups')->orderBy('first_name')->get();
        $from = today()->subDays(7);
        $to = today()->addWeeks(self::WEEKS);
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'natation-bressuire.fr';
        $stamp = now()->utc()->format('Ymd\THis\Z');
        $events = [];

        // Entraînements : un événement par séance ; plusieurs nageurs à la même séance = un seul événement
        $absents = PresenceIntent::whereIn('planning_swimmer_id', $swimmers->pluck('id'))->where('status', 'absent')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get()
            ->map(fn ($i) => $i->planning_swimmer_id . '|' . $i->planning_slot_id . '|' . $i->date->toDateString())->flip();
        $sessions = [];
        foreach ($swimmers as $s) {
            foreach (TrainingCalendar::sessions($s, $from, $to, false) as $row) {
                $key = $row['slot']->id . '|' . $row['date']->toDateString();
                $sessions[$key]['row'] = $row;
                $absent = $absents->has($s->id . '|' . $key);
                $sessions[$key]['names'][] = $s->first_name . ($absent ? ' (absent annoncé)' : '');
            }
        }
        foreach ($sessions as $key => ['row' => $row, 'names' => $names]) {
            $slot = $row['slot'];
            $end = Carbon::parse($row['date']->toDateString() . ' ' . substr((string) $slot->ends_at, 0, 5));
            $events[] = [
                'uid' => 'seance-' . $key . '-u' . $user->id . '@' . $host,
                'start' => self::utc($row['starts']), 'end' => self::utc($end),
                'summary' => 'Natation · ' . implode(', ', $names) . ($slot->group ? ' (' . $slot->group->name . ')' : ''),
                'location' => $slot->location,
                'description' => "Entraînement CNBB.\nAbsent ? Prévenez dans « Mes présences » : " . route('user.presence-intents.index'),
            ];
        }

        // Compétitions : convoqué ou présence confirmée, journée(s) entière(s)
        $attendances = CompetitionAttendance::with('competition')->whereIn('planning_swimmer_id', $swimmers->pluck('id'))
            ->whereIn('status', ['convoque', 'confirme'])
            ->whereHas('competition', fn ($q) => $q->where('is_published', true)->whereDate('ends_on', '>=', today()->subDays(30)))
            ->get()->groupBy('competition_id');
        foreach ($attendances as $list) {
            $c = $list->first()->competition;
            $names = $list->map(fn ($a) => $a->swimmer?->first_name . ($a->status === 'convoque' ? ' (réponse attendue)' : ''))->filter()->implode(', ');
            $desc = 'Compétition : ' . $names . '.';
            if ($c->meeting_point) {
                $desc .= "\nRendez-vous : " . $c->meeting_point . ($c->departure_at ? ' à ' . $c->departure_at->format('H\hi') : '');
            }
            if ($c->response_deadline) {
                $desc .= "\nRéponse attendue avant le " . $c->response_deadline->format('d/m/Y');
            }
            $desc .= "\nDétails : " . route('user.competitions.index');
            $events[] = [
                'uid' => 'competition-' . $c->id . '-u' . $user->id . '@' . $host,
                'date_start' => $c->starts_on->format('Ymd'), 'date_end' => ($c->ends_on ?? $c->starts_on)->copy()->addDay()->format('Ymd'),
                'summary' => '🏊 ' . $c->title,
                'location' => trim(collect([$c->venue, $c->city])->filter()->implode(', ')),
                'description' => $desc,
            ];
        }

        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//CNBB//Espace adherent//FR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'X-WR-CALNAME:CNBB natation', 'X-WR-TIMEZONE:Europe/Paris', 'REFRESH-INTERVAL;VALUE=DURATION:PT6H', 'X-PUBLISHED-TTL:PT6H'];
        foreach ($events as $e) {
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:' . $e['uid'];
            $lines[] = 'DTSTAMP:' . $stamp;
            if (isset($e['date_start'])) {
                $lines[] = 'DTSTART;VALUE=DATE:' . $e['date_start'];
                $lines[] = 'DTEND;VALUE=DATE:' . $e['date_end'];
            } else {
                $lines[] = 'DTSTART:' . $e['start'];
                $lines[] = 'DTEND:' . $e['end'];
            }
            $lines[] = 'SUMMARY:' . self::escape($e['summary']);
            if (! empty($e['location'])) {
                $lines[] = 'LOCATION:' . self::escape($e['location']);
            }
            $lines[] = 'DESCRIPTION:' . self::escape($e['description']);
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([self::class, 'fold'], $lines)) . "\r\n";
    }

    private static function utc(Carbon $local): string
    {
        return Carbon::parse($local->format('Y-m-d H:i:s'), 'Europe/Paris')->utc()->format('Ymd\THis\Z');
    }

    private static function escape(string $v): string
    {
        return str_replace(["\\", ';', ',', "\r\n", "\n"], ["\\\\", '\;', '\,', '\n', '\n'], $v);
    }

    /** Lignes de 75 octets au plus (RFC 5545), sans couper un caractère UTF-8. */
    private static function fold(string $line): string
    {
        $out = '';
        while (strlen($line) > 75) {
            $cut = 75;
            while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                $cut--;
            }
            $out .= substr($line, 0, $cut) . "\r\n ";
            $line = substr($line, $cut);
        }

        return $out . $line;
    }
}
