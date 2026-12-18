<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionDocument;
use App\Models\PlanningGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Pages publiques du module Compétitions : calendrier, fiche, agenda iCal, documents.
 *
 * - Tout le monde voit l'en-tête, la présentation, le programme et les documents publics.
 * - Seuls les comptes concernés (un de leurs nageurs convoqué ou confirmé) et l'encadrement (admin, éditeur, coach)
 *   voient : la liste des engagés et leurs épreuves, les prénoms dans le programme et sur les cartes du calendrier,
 *   les informations pratiques, le covoiturage, les téléphones de l'encadrement et les documents réservés
 *   (CompetitionTravel::canSee). Les autres, connectés ou non, ne voient que les informations publiques.
 * - Admins et éditeurs peuvent prévisualiser une compétition non publiée.
 */
class PublicCompetitionController extends Controller
{
    /**
     * Calendrier et événements : compétitions à venir en haut, passées en bas
     * (les 12 plus récentes, ou toute la saison choisie). Filtres : niveau, groupe, saison.
     * L'ancien lien « ?vue=passees » mène directement à la liste des passées.
     */
    public function index(Request $request, string $categorie = 'club')
    {
        // « Club » a pour adresse /competitions
        if ($categorie === 'club' && $request->route('categorie')) {
            return redirect()->to(route('competitions.index', $request->query()), 301);
        }
        $category = $categorie;
        $pageUrl = Competition::categoryUrl($category);

        if ($request->query('vue') === 'passees') {
            return redirect()->to($pageUrl . (($q = http_build_query($request->except('vue'))) ? '?' . $q : '') . '#passees');
        }

        $seasons = Competition::published()->where('category', $category)->distinct()->orderByDesc('season')->pluck('season');
        $season = $seasons->contains($request->query('saison')) ? $request->query('saison') : null;
        $level = array_key_exists((string) $request->query('niveau'), Competition::LEVELS) ? $request->query('niveau') : null;
        $groupSlug = $request->query('groupe') ?: null;

        $base = fn () => Competition::published()->where('category', $category)
            ->when($level, fn ($q) => $q->where('level', $level))
            ->when($groupSlug, fn ($q) => $q->whereHas('groups', fn ($g) => $g->where('slug', $groupSlug)));

        $upcoming = $base()->upcoming()->get();
        $past = $base()->past()->withCount('results')->when($season, fn ($q) => $q->where('season', $season), fn ($q) => $q->limit(12))->get();

        // Nageurs engagés (prénoms et courses) : seulement pour les compétitions qui concernent le compte connecté
        // (un de ses nageurs convoqué ou confirmé) et pour l'encadrement (admin, éditeur, coach)
        $concernedIds = $this->concernedIds($request, $upcoming->concat($past)->pluck('id')->all());
        (new \Illuminate\Database\Eloquent\Collection($upcoming->concat($past)->whereIn('id', $concernedIds)->all()))
            ->load(['attendances' => fn ($q) => $q->expected()->with(['swimmer:id,first_name,last_name', 'entries.event'])]);

        return view('public.competitions.index', [
            'category' => $category,
            'pageUrl' => $pageUrl,
            'upcoming' => $upcoming,
            'past' => $past,
            'seasons' => $seasons,
            'season' => $season,
            'level' => $level,
            'groupSlug' => $groupSlug,
            'groups' => PlanningGroup::active()->ordered()->whereHas('competitions', fn ($q) => $q->where('category', $category))->get(),
        ]);
    }

    public function show(Request $request, Competition $competition)
    {
        $this->ensureVisible($request, $competition);

        $competition->load(['groups', 'sessions.programEvents.event', 'staff', 'documents']);
        $isMember = $this->isMember($request);
        // Familles d'un nageur convoqué ou confirmé, et encadrement : toutes les informations.
        // Les autres (public, membres non concernés) : seulement les informations publiques.
        $concerned = \App\Services\CompetitionTravel::canSee($request->user(), $competition);

        $attendus = $concerned
            ? $competition->attendances()->expected()->with(['swimmer', 'entries.event'])->get()
                ->sortBy(fn ($a) => mb_strtolower($a->swimmer->first_name . ' ' . $a->swimmer->last_name))
                ->values()
            : collect();

        $userId = $request->user()?->id;
        $mesConvocations = $userId
            ? $competition->attendances()->with('swimmer')->whereHas('swimmer', fn ($q) => $q->linkedTo($userId))->get()
            : collect();

        return view('public.competitions.show', [
            'competition' => $competition,
            'isMember' => $isMember,
            'concerned' => $concerned,
            // Programme : prénoms des nageurs engagés devant chaque épreuve
            'programNames' => $concerned ? $this->programNames($competition, $attendus) : [],
            'engaged' => $attendus,
            // Déplacement et covoiturage : familles d'un nageur attendu et encadrement
            'travel' => $concerned ? app(\App\Services\CompetitionTravel::class)->summary($competition) : null,
            'travelFull' => \App\Services\CompetitionTravel::isStaff($request->user()),
            'mine' => $mesConvocations->pluck('id')->all(),
            'myAttendances' => $mesConvocations,
            'documents' => $competition->documents->filter(fn ($d) => $concerned || $d->isPublic()),
            'hiddenDocuments' => $concerned ? 0 : $competition->documents->reject->isPublic()->count(),
            'sessionsByDay' => $competition->sessions->groupBy(fn ($s) => $s->day->format('Y-m-d')),
            // Résultats du club : nom complet pour une personne connectée, sinon « Prénom N. »
            'results' => app(\App\Services\CompetitionResults::class)->display($competition, $request->user() !== null),
        ]);
    }

    /** Téléchargement d'un document (contrôle de la visibilité). */
    public function document(Request $request, Competition $competition, CompetitionDocument $document)
    {
        $this->ensureVisible($request, $competition);
        abort_unless($document->competition_id === $competition->id, 404);

        if (! $document->isPublic() && ! \App\Services\CompetitionTravel::canSee($request->user(), $competition)) {
            abort_if($request->user(), 403, 'Document réservé aux familles des nageurs engagés et à l\'encadrement.');

            return redirect()->guest(route('login'));
        }
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        $nom = \Illuminate\Support\Str::slug($document->title) . '.pdf';

        return Storage::disk('local')->response($document->file_path, $nom, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /** Agenda iCal de tout le calendrier (abonnement depuis un téléphone). */
    public function calendar()
    {
        $competitions = Competition::published()
            ->whereDate('ends_on', '>=', today()->subYear())
            ->orderBy('starts_on')
            ->get();

        return $this->ics($competitions, 'cnbb-competitions.ics');
    }

    /** Agenda iCal d'une seule compétition (« Ajouter à mon agenda »). */
    public function calendarOne(Request $request, Competition $competition)
    {
        $this->ensureVisible($request, $competition);

        return $this->ics(collect([$competition]), $competition->slug . '.ics');
    }

    // ------------------------------------------------------------------

    /**
     * Prénoms des nageurs engagés, par ligne du programme : [competition_event_id => ['Léo', 'Zoé']].
     * Une épreuve n'est annotée qu'une fois (les séries, sinon sa première ligne), en tenant compte
     * de Dames / Messieurs. Deux nageurs du même prénom : initiale du nom ajoutée (« Léo D. »).
     */
    private function programNames(Competition $competition, $attendus): array
    {
        $engages = $attendus->filter(fn ($a) => $a->swimmer && $a->entries->isNotEmpty());
        if ($engages->isEmpty()) {
            return [];
        }

        $doublons = $engages->countBy(fn ($a) => mb_strtolower($a->swimmer->first_name))->filter(fn ($n) => $n > 1);
        $nom = fn ($s) => isset($doublons[mb_strtolower($s->first_name)])
            ? $s->first_name . ' ' . mb_strtoupper(mb_substr((string) $s->last_name, 0, 1)) . '.'
            : $s->first_name;

        $lignes = $competition->sessions->flatMap->programEvents
            ->sortBy(fn ($e) => $e->round === 'series' ? 0 : 1, SORT_REGULAR)
            ->unique(fn ($e) => $e->swim_event_id . '|' . $e->gender);

        $out = [];
        foreach ($lignes as $ligne) {
            $prenoms = $engages
                ->filter(fn ($a) => $a->entries->contains('swim_event_id', $ligne->swim_event_id)
                    && ($ligne->gender === 'X' || ! $a->swimmer->gender || $a->swimmer->gender === $ligne->gender))
                ->map(fn ($a) => $nom($a->swimmer))
                ->sort(fn ($x, $y) => strcoll(mb_strtolower($x), mb_strtolower($y)))
                ->values()->all();
            if ($prenoms) {
                $out[$ligne->id] = $prenoms;
            }
        }

        return $out;
    }

    /** Compétitions (parmi $ids) qui concernent le compte connecté : toutes pour l'encadrement. */
    private function concernedIds(Request $request, array $ids): array
    {
        $user = $request->user();
        if (! $user || ! $ids) {
            return [];
        }
        if (\App\Services\CompetitionTravel::isStaff($user)) {
            return $ids;
        }

        return \App\Models\CompetitionAttendance::whereIn('competition_id', $ids)->expected()
            ->whereHas('swimmer', fn ($q) => $q->linkedTo($user->id))
            ->distinct()->pluck('competition_id')->all();
    }

    private function isMember(Request $request): bool
    {
        $user = $request->user();

        return $user && ! $user->hasRole('visitor');
    }

    private function ensureVisible(Request $request, Competition $competition): void
    {
        $user = $request->user();
        $canPreview = $user && ($user->hasRole('admin') || $user->hasRole('editor'));

        abort_unless($competition->is_published || $canPreview, 404);
    }

    private function ics($competitions, string $filename)
    {
        $esc = fn (?string $v) => str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\;", "\\,", "\\n", "\\n"], (string) $v);
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'cnbb';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//CNBB//Competitions//FR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . $esc('CNBB — Compétitions'),
            'X-WR-TIMEZONE:Europe/Paris',
        ];

        foreach ($competitions as $c) {
            $statut = in_array($c->state, ['annulee', 'reportee'], true) ? ' (' . $c->state_label . ')' : '';
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:competition-' . $c->id . '@' . $host;
            $lines[] = 'DTSTAMP:' . $c->updated_at->utc()->format('Ymd\THis\Z');
            $lines[] = 'DTSTART;VALUE=DATE:' . $c->starts_on->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:' . $c->ends_on->copy()->addDay()->format('Ymd');   // date de fin exclusive
            $lines[] = 'SUMMARY:' . $esc($c->title . $statut);
            $lines[] = 'LOCATION:' . $esc(trim($c->venue . ', ' . ($c->address ? $c->address . ', ' : '') . $c->city, ', '));
            $lines[] = 'DESCRIPTION:' . $esc(trim($c->level_label . ($c->pool_label ? ' — ' . $c->pool_label : '') . "\n" . route('competitions.show', $c)));
            $lines[] = 'URL:' . route('competitions.show', $c);
            if ($c->state === 'annulee') {
                $lines[] = 'STATUS:CANCELLED';
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        // Lignes de 75 octets maximum (RFC 5545)
        $folded = array_map(function ($line) {
            $out = '';
            while (strlen($line) > 75) {
                $cut = 75;
                while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                    $cut--;   // ne pas couper un caractère UTF-8
                }
                $out .= substr($line, 0, $cut) . "\r\n ";
                $line = substr($line, $cut);
            }

            return $out . $line;
        }, $lines);

        return response(implode("\r\n", $folded) . "\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }
}
