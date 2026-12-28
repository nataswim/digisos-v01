<?php

namespace App\Services;

use App\Models\TrainingExercise;
use App\Models\TrainingList;
use App\Models\VideoExercise;
use App\Support\CsvFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Export / import CSV des deux bibliothèques (exercices, vidéos).
 * - Export : une ligne par exercice ; médias exportés sous forme de liens complets.
 * - Import (administrateurs) : aperçu puis application ; la référence retrouve l'élément à modifier,
 *   une ligne sans référence connue crée un élément ; rien n'est jamais supprimé.
 */
class TrainingLibraryTransfer
{
    public const EXERCISE_COLUMNS = [
        'reference' => 'Référence', 'nom' => 'Nom', 'categorie' => 'Catégorie', 'niveau' => 'Niveau (1 à 5)',
        'materiel' => 'Matériel (séparé par |)', 'description' => 'Description', 'posture_conseils' => 'Posture et conseils',
        'image' => 'Image (lien)', 'video_externe' => 'Vidéo externe (lien)', 'video_bibliotheque' => 'Vidéo de la bibliothèque (référence)',
        'lien_video_bibliotheque' => 'Lien vidéo de la bibliothèque (export seulement)', 'actif' => 'Actif (oui/non)',
    ];

    /** Rubriques des fiches vidéo : colonne → titre de rubrique (et titres anglais acceptés). */
    public const SECTIONS = [
        'conseils' => ['Conseils', 'Tips'],
        'respiration' => ['Respiration', 'Breathing'],
        'point_d_attention' => ["Point d'attention", 'Focus'],
        'erreurs_frequentes' => ['Erreurs fréquentes', 'Common Mistakes'],
        'benefices' => ['Bénéfices', 'Benefits'],
        'plus_facile' => ['Plus facile', 'Make it Easier'],
        'plus_difficile' => ['Plus difficile', 'Make it Harder'],
    ];

    public const VIDEO_COLUMNS = [
        'reference' => 'Référence', 'materiel' => 'Matériel', 'titre' => 'Titre', 'titre_en' => 'Titre anglais',
        'type_muscles' => 'Type (travaillés / étirés)', 'muscles' => 'Muscles (Nom:note | …)',
        'conseils' => 'Conseils', 'respiration' => 'Respiration', 'point_d_attention' => "Point d'attention",
        'erreurs_frequentes' => 'Erreurs fréquentes', 'benefices' => 'Bénéfices', 'plus_facile' => 'Plus facile', 'plus_difficile' => 'Plus difficile',
        'lien_video' => 'Lien vidéo', 'lien_schema' => 'Lien schéma des muscles', 'lien_fiche' => 'Lien fiche (export seulement)',
        'special_nageurs' => 'Spécial nageurs (oui/non)', 'actif' => 'Actif (oui/non)',
    ];

    // ------------------------------------------------------------------ export

    public function exerciseRows(Collection $exercises): array
    {
        return $exercises->map(fn (TrainingExercise $e) => [
            $e->uuid, $e->name, $e->category, $e->level, implode(' | ', $e->equipment ?? []), $e->description, $e->tips,
            self::absolute($e->image), $e->video_url, $e->videoExercise?->slug, self::absolute($e->videoExercise?->video_url), $e->is_active,
        ])->all();
    }

    public function videoRows(Collection $videos): array
    {
        return $videos->map(function (VideoExercise $v) {
            $sections = [];
            foreach (self::SECTIONS as $key => $names) {
                $sections[] = implode("\n", collect($v->sections ?? [])->first(fn ($s) => in_array($s['heading'], $names, true))['items'] ?? []);
            }

            return array_merge([
                $v->slug, $v->folder_label, $v->title, $v->title_en,
                $v->muscle_type === 'stretched' ? 'étirés' : ($v->muscle_type === 'worked' ? 'travaillés' : ''),
                collect($v->muscles ?? [])->map(fn ($m) => $m['name'] . ':' . $m['score'])->implode(' | '),
            ], $sections, [
                self::absolute($v->video_url), self::absolute($v->image_url), self::absolute(VideoExercise::publicUrl($v->text_path)), $v->for_swimmers, $v->is_active,
            ]);
        })->all();
    }

    /** Lien complet (https://site/…) pour un chemin du site. */
    public static function absolute(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return str_starts_with($url, '/') ? rtrim(config('app.url'), '/') . $url : $url;
    }

    // ------------------------------------------------------------------ import : exercices

    /** Analyse : actions prévues et erreurs par ligne, sans rien enregistrer. */
    public function previewExercises(array $rows): array
    {
        $result = ['create' => [], 'update' => [], 'unchanged' => [], 'errors' => []];
        $seen = [];
        $byUuid = TrainingExercise::whereIn('uuid', array_filter(array_column($rows, 'reference')))->get()->keyBy('uuid');
        $videos = VideoExercise::whereIn('slug', array_filter(array_column($rows, 'video_bibliotheque')))->pluck('id', 'slug');

        foreach ($rows as $row) {
            $line = $row['_ligne'];
            $errors = [];
            $name = $row['nom'] ?? '';
            if ($name === '') {
                $errors[] = 'le nom est obligatoire';
            } elseif (mb_strlen($name) > 255) {
                $errors[] = 'nom trop long (255 caractères au plus)';
            }
            $level = $row['niveau'] ?? '';
            if ($level !== '' && ! in_array($level, ['1', '2', '3', '4', '5'], true)) {
                $errors[] = "niveau « {$level} » impossible (1 à 5, ou vide)";
            }
            $active = CsvFile::bool($row['actif'] ?? '', true);
            if ($active === null) {
                $errors[] = "actif « {$row['actif']} » : écrire oui ou non";
            }
            $image = $row['image'] ?? '';
            if ($image !== '' && ! preg_match('~^(https?://|/)~', $image)) {
                $errors[] = "image : un lien commençant par https:// est attendu";
            }
            $video = $row['video_externe'] ?? '';
            if ($video !== '' && ! preg_match('~^https?://~', $video)) {
                $errors[] = 'vidéo externe : un lien commençant par https:// est attendu';
            }
            $videoRef = $row['video_bibliotheque'] ?? '';
            if ($videoRef !== '' && ! isset($videos[$videoRef])) {
                $errors[] = "vidéo de la bibliothèque « {$videoRef} » introuvable";
            }
            $ref = $row['reference'] ?? '';
            if ($ref !== '' && isset($seen[$ref])) {
                $errors[] = "référence déjà utilisée à la ligne {$seen[$ref]}";
            }
            if ($errors) {
                $result['errors'][] = ['line' => $line, 'name' => $name, 'messages' => $errors];
                continue;
            }
            if ($ref !== '') {
                $seen[$ref] = $line;
            }
            $data = [
                'name' => $name,
                'category' => ($row['categorie'] ?? '') ?: null,
                'level' => $level !== '' ? (int) $level : null,
                'equipment' => CsvFile::list($row['materiel'] ?? '') ?: null,
                'description' => ($row['description'] ?? '') ?: null,
                'tips' => ($row['posture_conseils'] ?? '') ?: null,
                'image' => $image ?: null,
                'video_url' => $video ?: null,
                'video_exercise_id' => $videoRef !== '' ? $videos[$videoRef] : null,
                'is_active' => $active,
            ];
            $existing = $ref !== '' ? $byUuid->get($ref) : null;
            $entry = ['line' => $line, 'name' => $name, 'reference' => $ref, 'data' => $data];
            if (! $existing) {
                $result['create'][] = $entry;
            } else {
                $changes = $this->changes($existing, $data);
                $entry['changes'] = $changes;
                $result[$changes ? 'update' : 'unchanged'][] = $entry;
            }
        }

        return $result;
    }

    public function applyExercises(array $preview, ?int $userId): array
    {
        $categories = TrainingList::labels('categories');
        $newCategories = [];
        foreach (array_merge($preview['create'], $preview['update']) as $entry) {
            $cat = $entry['data']['category'];
            if ($cat && ! in_array(mb_strtolower($cat), array_map('mb_strtolower', array_merge($categories, $newCategories)), true)) {
                $newCategories[] = $cat;
            }
        }
        foreach ($newCategories as $i => $cat) {
            TrainingList::create(['list' => 'categories', 'label' => $cat, 'sort_order' => (int) TrainingList::where('list', 'categories')->max('sort_order') + 1]);
        }
        // Le nouveau matériel rejoint aussi sa liste, pour apparaître dans le filtre et le formulaire
        $equipment = array_map('mb_strtolower', TrainingList::labels('exercise_equipment'));
        foreach (array_merge($preview['create'], $preview['update']) as $entry) {
            foreach ($entry['data']['equipment'] ?? [] as $item) {
                if ($item !== '' && ! in_array(mb_strtolower($item), $equipment, true)) {
                    $equipment[] = mb_strtolower($item);
                    TrainingList::create(['list' => 'exercise_equipment', 'label' => $item, 'sort_order' => (int) TrainingList::where('list', 'exercise_equipment')->max('sort_order') + 1]);
                }
            }
        }
        foreach ($preview['update'] as $entry) {
            TrainingExercise::where('uuid', $entry['reference'])->first()?->update($entry['data']);
        }
        foreach ($preview['create'] as $entry) {
            $uuid = Str::isUuid($entry['reference']) && ! TrainingExercise::where('uuid', $entry['reference'])->exists() ? $entry['reference'] : null;
            TrainingExercise::create($entry['data'] + ['uuid' => $uuid, 'created_by' => $userId]);
        }

        return ['created' => count($preview['create']), 'updated' => count($preview['update']), 'categories' => $newCategories];
    }

    // ------------------------------------------------------------------ import : vidéos

    public function previewVideos(array $rows): array
    {
        $result = ['create' => [], 'update' => [], 'unchanged' => [], 'errors' => []];
        $seen = [];
        $pairs = [];
        $bySlug = VideoExercise::whereIn('slug', array_filter(array_column($rows, 'reference')))->get()->keyBy('slug');

        foreach ($rows as $row) {
            $line = $row['_ligne'];
            $errors = [];
            $title = $row['titre'] ?? '';
            if ($title === '') {
                $errors[] = 'le titre est obligatoire';
            }
            $type = CsvFile::key($row['type_muscles'] ?? '');
            $muscleType = match (true) {
                $type === '' => null,
                str_starts_with($type, 'travail') || $type === 'worked' => 'worked',
                str_starts_with($type, 'etir') || $type === 'stretched' => 'stretched',
                default => false,
            };
            if ($muscleType === false) {
                $errors[] = "type « {$row['type_muscles']} » : écrire travaillés ou étirés";
            }
            $muscles = [];
            foreach (CsvFile::list($row['muscles'] ?? '') as $m) {
                if (preg_match('/^(.+?)\s*:\s*([0-5])$/u', $m, $mm)) {
                    $muscles[] = ['name' => trim($mm[1]), 'score' => (int) $mm[2]];
                } else {
                    $errors[] = "muscle « {$m} » : écrire Nom:note (note de 0 à 5)";
                }
            }
            $swim = CsvFile::bool($row['special_nageurs'] ?? '', false);
            $active = CsvFile::bool($row['actif'] ?? '', true);
            if ($swim === null || $active === null) {
                $errors[] = 'Spécial nageurs et Actif : écrire oui ou non';
            }
            $link = $row['lien_video'] ?? '';
            $image = $row['lien_schema'] ?? '';
            foreach (['lien vidéo' => $link, 'lien schéma' => $image] as $label => $url) {
                if ($url !== '' && ! preg_match('~^https?://~', $url)) {
                    $errors[] = "{$label} : un lien commençant par https:// est attendu";
                }
            }
            $ref = $row['reference'] ?? '';
            $existing = $ref !== '' ? $bySlug->get($ref) : null;
            if (! $existing && $link === '') {
                $errors[] = 'nouvelle vidéo : le lien vidéo est obligatoire';
            }
            if ($ref !== '' && isset($seen[$ref])) {
                $errors[] = "référence déjà utilisée à la ligne {$seen[$ref]}";
            }
            if ($errors) {
                $result['errors'][] = ['line' => $line, 'name' => $title, 'messages' => $errors];
                continue;
            }
            if ($ref !== '') {
                $seen[$ref] = $line;
            }
            $sections = [];
            foreach (self::SECTIONS as $key => $names) {
                $items = CsvFile::list(str_replace('|', "\n", $row[$key] ?? ''));
                if ($items) {
                    $sections[] = ['heading' => $names[0], 'items' => $items];
                }
            }
            $data = [
                'title' => $title,
                'title_en' => ($row['titre_en'] ?? '') ?: ($existing?->title_en ?? $title),
                'muscle_type' => $muscleType,
                'muscles' => $muscles,
                'sections' => $sections,
                'for_swimmers' => $swim,
                'is_active' => $active,
            ];
            $folder = $this->folder($row['materiel'] ?? '');
            // Les liens ne changent que pour une vidéo externe (pas pour un fichier importé sur le serveur)
            if (! $existing || ! $existing->video_path) {
                $data['external_video'] = $link ?: null;
                $data['external_image'] = $image ?: null;
                if ($folder) {
                    $data['folder'] = $folder;
                }
            }
            // Un même titre anglais ne peut exister qu'une fois par matériel (contrainte de la base)
            $pair = mb_strtolower(($data['folder'] ?? $existing?->folder ?? ($folder ?: 'other')) . '|' . $data['title_en']);
            [$pairFolder, $pairTitle] = explode('|', $pair, 2);
            $clash = $pairs[$pair] ?? null;
            if (! $clash && VideoExercise::where('folder', $pairFolder)->whereRaw('lower(title_en) = ?', [$pairTitle])
                ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))->exists()) {
                $clash = 'déjà dans la bibliothèque';
            }
            if ($clash) {
                $result['errors'][] = ['line' => $line, 'name' => $title, 'messages' => ["titre anglais « {$data['title_en']} » {$clash} pour ce matériel : changez le titre anglais"]];
                continue;
            }
            $pairs[$pair] = "déjà utilisé à la ligne {$line}";
            $entry = ['line' => $line, 'name' => $title, 'reference' => $ref, 'data' => $data];
            if (! $existing) {
                $entry['data']['folder'] = $folder ?: 'other';
                $result['create'][] = $entry;
            } else {
                $data['muscles'] = $this->keepEnglishMuscles($existing, $muscles);
                $entry['data'] = $data;
                $changes = $this->changes($existing, $data);
                $entry['changes'] = $changes;
                $result[$changes ? 'update' : 'unchanged'][] = $entry;
            }
        }

        return $result;
    }

    public function applyVideos(array $preview): array
    {
        foreach ($preview['update'] as $entry) {
            VideoExercise::where('slug', $entry['reference'])->first()?->update($entry['data'] + ['customized' => true]);
        }
        foreach ($preview['create'] as $entry) {
            $d = $entry['data'];
            $slug = $entry['reference'] !== '' && preg_match('/^[a-z0-9-]+$/', $entry['reference']) && ! VideoExercise::where('slug', $entry['reference'])->exists()
                ? $entry['reference'] : $this->videoSlug($d['title'], $d['folder']);
            VideoExercise::create($d + ['slug' => $slug, 'customized' => true]);
        }

        return ['created' => count($preview['create']), 'updated' => count($preview['update'])];
    }

    // ------------------------------------------------------------------ outils

    /** Champs modifiés (libellés lisibles) entre l'élément et les nouvelles valeurs. */
    private function changes($model, array $data): array
    {
        $labels = ['name' => 'nom', 'category' => 'catégorie', 'level' => 'niveau', 'equipment' => 'matériel', 'description' => 'description',
            'tips' => 'posture', 'image' => 'image', 'video_url' => 'vidéo externe', 'video_exercise_id' => 'vidéo de la bibliothèque', 'is_active' => 'actif',
            'title' => 'titre', 'title_en' => 'titre anglais', 'muscle_type' => 'type', 'muscles' => 'muscles', 'sections' => 'consignes',
            'for_swimmers' => 'Spécial nageurs', 'external_video' => 'lien vidéo', 'external_image' => 'lien schéma', 'folder' => 'matériel'];
        $changed = [];
        foreach ($data as $k => $v) {
            $old = $model->{$k};
            if (is_array($v) || is_array($old)) {
                $same = json_encode($old ?? []) === json_encode($v ?? []);
            } else {
                $same = (string) ($old === null ? '' : (is_bool($old) ? (int) $old : $old)) === (string) ($v === null ? '' : (is_bool($v) ? (int) $v : $v));
            }
            if (! $same) {
                $changed[] = $labels[$k] ?? $k;
            }
        }

        return array_values(array_unique($changed));
    }

    private function keepEnglishMuscles(VideoExercise $v, array $muscles): array
    {
        $en = collect($v->muscles ?? [])->pluck('name_en', 'name');

        return array_map(fn ($m) => ['name_en' => $en[$m['name']] ?? null, 'name' => $m['name'], 'score' => $m['score']], $muscles);
    }

    private function folder(string $label): ?string
    {
        if ($label === '') {
            return null;
        }
        $k = CsvFile::key($label);
        foreach (VideoExercise::FOLDERS as $folder => $name) {
            if ($k === $folder || $k === CsvFile::key($name)) {
                return $folder;
            }
        }

        return 'other';
    }

    private function videoSlug(string $title, string $folder): string
    {
        $base = Str::slug($title . '-' . str_replace('_', '-', $folder)) ?: 'video';
        $slug = $base;
        $i = 2;
        while (VideoExercise::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
