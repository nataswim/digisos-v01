<?php

namespace App\Services;

use App\Models\TrainingExercise;
use App\Models\TrainingSession;
use App\Models\TrainingTemplate;
use App\Models\VideoExercise;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Export / import JSON des séances et des modèles : seulement le programme.
 * Jamais de date, d'horaire, de lieu, de groupe, de nageur, de ressenti ni de suivi.
 * Les exercices sont joints avec leur fiche complète : à l'import, ils sont retrouvés par référence,
 * par vidéo de la bibliothèque, puis par nom ; sinon ils sont créés.
 */
class TrainingSessionTransfer
{
    public const FORMAT = 'cnbb-seances';

    public const VERSION = 1;

    /** @param  Collection<int, TrainingSession|TrainingTemplate>  $items */
    public function export(Collection $items, string $kind = 'seances'): array
    {
        $exerciseIds = $items->flatMap(fn ($s) => collect($s->content['items'] ?? [])->pluck('exercise_id'))->filter()->unique();
        $exercises = TrainingExercise::with('videoExercise')->whereIn('id', $exerciseIds)->get()->keyBy('id');

        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'contenu' => $kind,
            'exporte_le' => now()->toIso8601String(),
            'source' => rtrim(config('app.url'), '/'),
            'seances' => $items->map(fn ($s) => $this->program($s, $exercises))->values()->all(),
            'exercices' => $exercises->mapWithKeys(fn (TrainingExercise $e) => [$e->uuid => $this->exercise($e)])->all(),
        ];
    }

    private function program($s, Collection $exercises): array
    {
        $content = $s->content ?? [];
        if (isset($content['items'])) {
            $content['items'] = collect($content['items'])->map(function ($item) use ($exercises) {
                $ex = $exercises->get($item['exercise_id'] ?? null);
                unset($item['exercise_id']);

                return ['exercice' => $ex?->uuid, 'nom' => $ex?->name] + $item;
            })->values()->all();
        }

        return array_filter([
            'type' => $s->type,
            'titre' => $s->title,
            'objectif' => $s->objective,
            'tours' => $s->rounds ?: 1,
            'materiel' => $s->equipment ?: null,
            'consignes' => $s->instructions,
            'duree_minutes' => $s->total_duration,
            'distance_metres' => $s->total_distance,
            'programme' => $content,
        ], fn ($v) => $v !== null && $v !== '');
    }

    private function exercise(TrainingExercise $e): array
    {
        $v = $e->videoExercise;

        return array_filter([
            'reference' => $e->uuid,
            'nom' => $e->name,
            'categorie' => $e->category,
            'niveau' => $e->level,
            'materiel' => $e->equipment ?: null,
            'description' => $e->description,
            'posture_conseils' => $e->tips,
            'image' => TrainingLibraryTransfer::absolute($e->image),
            'video_externe' => $e->video_url,
            'video_bibliotheque' => $v ? array_filter([
                'reference' => $v->slug,
                'titre' => $v->title,
                'titre_en' => $v->title_en,
                'materiel' => $v->folder_label,
                'lien' => TrainingLibraryTransfer::absolute($v->video_url),
            ]) : null,
        ], fn ($val) => $val !== null && $val !== '');
    }

    // ------------------------------------------------------------------ import

    /** Lit et vérifie un fichier ; renvoie l'aperçu (séances lisibles, sort des exercices, erreurs). */
    public function preview(string $json): array
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ($data['format'] ?? null) !== self::FORMAT || ! is_array($data['seances'] ?? null)) {
            return ['fatal' => "Ce fichier n'est pas un export de séances du CNBB (format « " . self::FORMAT . ' » attendu).', 'sessions' => [], 'exercises' => [], 'errors' => []];
        }
        $exercises = is_array($data['exercices'] ?? null) ? $data['exercices'] : [];
        $sessions = [];
        $errors = [];
        foreach (array_values($data['seances']) as $i => $s) {
            $n = $i + 1;
            if (! is_array($s) || ! array_key_exists($s['type'] ?? '', TrainingSession::TYPES) || trim((string) ($s['titre'] ?? '')) === '') {
                $errors[] = "Séance n° {$n} : type ou titre manquant, elle sera ignorée.";
                continue;
            }
            $sessions[] = $this->cleanSession($s);
        }
        $used = collect($sessions)->flatMap(fn ($s) => collect($s['content']['items'] ?? [])->pluck('exercice'))->filter()->unique();
        $plan = [];
        foreach ($used as $ref) {
            $plan[$ref] = $this->match($ref, (array) ($exercises[$ref] ?? []));
        }

        return ['fatal' => null, 'sessions' => $sessions, 'exercises' => $plan, 'definitions' => $exercises, 'errors' => $errors];
    }

    /**
     * Crée les séances (brouillons à la date choisie) ou les modèles.
     *
     * @param  string  $mode  brouillon | modele
     */
    public function apply(array $preview, string $mode, ?string $date, ?int $userId): array
    {
        $ids = [];
        $created = 0;
        foreach ($preview['exercises'] as $ref => $match) {
            $ids[$ref] = $this->resolve($ref, $match, (array) ($preview['definitions'][$ref] ?? []), $userId, $created);
        }
        $count = 0;
        foreach ($preview['sessions'] as $s) {
            $content = $s['content'];
            if (isset($content['items'])) {
                $content['items'] = collect($content['items'])->map(function ($item) use ($ids) {
                    $id = $ids[$item['exercice'] ?? ''] ?? null;
                    unset($item['exercice'], $item['nom']);

                    return $id ? ['exercise_id' => $id] + $item : null;
                })->filter()->values()->all();
            }
            $attrs = ['type' => $s['type'], 'title' => $s['title'], 'objective' => $s['objective'], 'equipment' => $s['equipment'],
                'instructions' => $s['instructions'], 'rounds' => $s['rounds'], 'content' => $content];
            if ($mode === 'modele') {
                $session = new TrainingSession($attrs);
                $session->computeTotals();
                TrainingTemplate::create($attrs + ['total_duration' => $session->total_duration, 'total_distance' => $session->total_distance ?? $s['distance'], 'created_by' => $userId]);
            } else {
                $session = new TrainingSession($attrs + ['session_date' => $date, 'status' => 'draft', 'created_by' => $userId]);
                $session->computeTotals();
                $session->save();
            }
            $count++;
        }

        return ['sessions' => $count, 'exercises_created' => $created];
    }

    // ------------------------------------------------------------------ outils

    private function cleanSession(array $s): array
    {
        $str = fn ($v, $max) => $v === null ? null : mb_substr(trim((string) $v), 0, $max);
        $prog = is_array($s['programme'] ?? null) ? $s['programme'] : [];
        $content = [];
        if (isset($prog['blocks']) && is_array($prog['blocks'])) {
            $content['blocks'] = array_slice(array_values(array_filter($prog['blocks'], 'is_array')), 0, 30);
        }
        if (isset($prog['items']) && is_array($prog['items'])) {
            $content['items'] = collect($prog['items'])->filter(fn ($i) => is_array($i) && ! empty($i['exercice']))->take(40)->map(fn ($i) => array_filter([
                'exercice' => (string) $i['exercice'],
                'nom' => $str($i['nom'] ?? null, 255),
                'sets' => max(1, min(50, (int) ($i['sets'] ?? 1))),
                'reps' => ! empty($i['reps']) ? min(1000, (int) $i['reps']) : null,
                'duration' => ! empty($i['duration']) ? min(3600, (int) $i['duration']) : null,
                'rest_sets' => ! empty($i['rest_sets']) ? min(1800, (int) $i['rest_sets']) : null,
                'rest_after' => ! empty($i['rest_after']) ? min(1800, (int) $i['rest_after']) : null,
                'load' => $str($i['load'] ?? null, 100),
                'note' => $str($i['note'] ?? null, 255),
            ], fn ($v) => $v !== null && $v !== ''))->values()->all();
        }
        if (isset($prog['steps']) && is_array($prog['steps'])) {
            $content['steps'] = array_slice(array_values(array_filter($prog['steps'], 'is_array')), 0, 40);
        }

        return [
            'type' => $s['type'],
            'title' => $str($s['titre'], 255),
            'objective' => $str($s['objectif'] ?? null, 255),
            'rounds' => max(1, min(20, (int) ($s['tours'] ?? 1))),
            'equipment' => array_values(array_filter(array_map(fn ($e) => $str($e, 100), (array) ($s['materiel'] ?? [])))) ?: null,
            'instructions' => $str($s['consignes'] ?? null, 5000),
            'distance' => isset($s['distance_metres']) ? (int) $s['distance_metres'] : null,
            'content' => $content,
        ];
    }

    /** Comment l'exercice sera retrouvé : reference | video | nom | creation. */
    private function match(string $ref, array $def): array
    {
        if ($e = TrainingExercise::where('uuid', $ref)->first()) {
            return ['how' => 'reference', 'name' => $e->name, 'id' => $e->id];
        }
        $slug = $def['video_bibliotheque']['reference'] ?? null;
        if ($slug && ($v = VideoExercise::where('slug', $slug)->first())) {
            return ['how' => 'video', 'name' => $v->title, 'video' => $v->id];
        }
        $name = trim((string) ($def['nom'] ?? ''));
        if ($name !== '' && ($e = TrainingExercise::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first())) {
            return ['how' => 'nom', 'name' => $e->name, 'id' => $e->id];
        }

        return ['how' => $name !== '' ? 'creation' : 'manquant', 'name' => $name ?: '(exercice sans fiche)'];
    }

    private function resolve(string $ref, array $match, array $def, ?int $userId, int &$created): ?int
    {
        switch ($match['how']) {
            case 'reference':
            case 'nom':
                return $match['id'];
            case 'video':
                $exercise = VideoExercise::find($match['video'])?->trainingExercise($userId);
                if ($exercise?->wasRecentlyCreated) {
                    $created++;
                }

                return $exercise?->id;
            case 'creation':
                $created++;
                $str = fn ($k, $max) => isset($def[$k]) && $def[$k] !== '' ? mb_substr((string) $def[$k], 0, $max) : null;
                $image = $str('image', 500);
                $video = $str('video_externe', 500);

                return TrainingExercise::create([
                    'uuid' => Str::isUuid($ref) && ! TrainingExercise::where('uuid', $ref)->exists() ? $ref : null,
                    'name' => $str('nom', 255),
                    'category' => $str('categorie', 100),
                    'level' => in_array((int) ($def['niveau'] ?? 0), [1, 2, 3, 4, 5], true) ? (int) $def['niveau'] : null,
                    'equipment' => array_values(array_filter(array_map('strval', (array) ($def['materiel'] ?? [])))) ?: null,
                    'description' => $str('description', 5000),
                    'tips' => $str('posture_conseils', 5000),
                    'image' => $image && preg_match('~^https?://~', $image) ? $image : null,
                    'video_url' => $video && preg_match('~^https?://~', $video) ? $video : null,
                    'is_active' => true,
                    'created_by' => $userId,
                ])->id;
            default:
                return null;
        }
    }
}
