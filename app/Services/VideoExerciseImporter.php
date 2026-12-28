<?php

namespace App\Services;

use App\Models\VideoExercise;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Import des fiches vidéo : pour chaque « Nom.txt » d'un sous-dossier de videos-exercices (disque public),
 * lit le titre, les muscles (note sur 5) et les rubriques, les traduit avec le dictionnaire JSON
 * (titres, muscles, rubriques, phrases ; clé = texte anglais exact) et associe « Nom.mp4 » et « Nom.svg ».
 * Relancé, il met à jour sans doublon ; le choix « Spécial nageurs » et l'activation sont conservés,
 * et les textes d'une vidéo corrigée par import CSV (customized) ne sont plus écrasés.
 */
class VideoExerciseImporter
{
    public const ROOT = 'videos-exercices';

    private array $dict = ['titles' => [], 'muscles' => [], 'headings' => [], 'lines' => []];

    public array $report = ['created' => 0, 'updated' => 0, 'without_video' => 0, 'untranslated' => 0, 'folders' => []];

    public function loadDictionary(?string $file): bool
    {
        if (! $file || ! is_file($file)) {
            return false;
        }
        $data = json_decode((string) file_get_contents($file), true);
        if (! is_array($data)) {
            return false;
        }
        foreach (array_keys($this->dict) as $k) {
            $this->dict[$k] = (array) ($data[$k] ?? []);
        }

        return true;
    }

    /** @param  array<string>  $only  dossiers à importer (vide = tous) */
    public function run(string $root = self::ROOT, array $only = []): array
    {
        $disk = Storage::disk('public');
        foreach ($disk->allFiles($root) as $path) {
            if (! str_ends_with(strtolower($path), '.txt')) {
                continue;
            }
            $dir = dirname($path);
            if ($dir === $root || $dir === '.') {
                continue; // fichiers à la racine (tous_les_textes.txt…)
            }
            $folder = basename($dir);
            if ($only && ! in_array($folder, $only, true)) {
                continue;
            }
            $parsed = $this->parse((string) $disk->get($path));
            if (! $parsed) {
                continue;
            }
            $base = substr($path, 0, -4);
            $video = $disk->exists($base . '.mp4') ? $base . '.mp4' : null;
            $image = $disk->exists($base . '.svg') ? $base . '.svg' : null;

            $attrs = [
                'title' => $this->t('titles', $parsed['title']),
                'muscle_type' => $parsed['muscle_type'],
                'muscles' => array_map(fn ($m) => ['name_en' => $m[0], 'name' => $this->t('muscles', $m[0]), 'score' => $m[1]], $parsed['muscles']),
                'sections' => array_map(fn ($s) => [
                    'heading' => $this->t('headings', $s['heading']),
                    'items' => array_map(fn ($l) => $this->t('lines', $l), $s['items']),
                ], $parsed['sections']),
                'video_path' => $video,
                'image_path' => $image,
                'text_path' => $path,
            ];
            $existing = VideoExercise::where('folder', $folder)->where('title_en', $parsed['title'])->first();
            if ($existing) {
                // Textes corrigés par un import CSV : on ne met à jour que les fichiers
                $existing->update($existing->customized ? array_intersect_key($attrs, array_flip(['video_path', 'image_path', 'text_path'])) : $attrs);
                $this->report['updated']++;
            } else {
                VideoExercise::create($attrs + ['folder' => $folder, 'title_en' => $parsed['title'], 'slug' => $this->slug($folder, $parsed['title'])]);
                $this->report['created']++;
            }
            $this->report['without_video'] += $video ? 0 : 1;
            $this->report['folders'][$folder] = ($this->report['folders'][$folder] ?? 0) + 1;
        }
        ksort($this->report['folders']);

        return $this->report;
    }

    /** Lit une fiche texte. */
    public function parse(string $text): ?array
    {
        $lines = preg_split('/\R/u', str_replace("\u{FEFF}", '', $text));
        $title = trim((string) array_shift($lines));
        if ($title === '') {
            return null;
        }
        $muscles = [];
        $sections = [];
        $type = null;
        $mode = null;
        foreach ($lines as $line) {
            $l = trim($line);
            if ($l === '' || preg_match('/^=+$/', $l)) {
                continue;
            }
            if ($l === 'MUSCLES WORKED' || $l === 'MUSCLES STRETCHED') {
                $type = $l === 'MUSCLES WORKED' ? 'worked' : 'stretched';
                $mode = 'muscles';
                continue;
            }
            if ($l === 'INSTRUCTIONS') {
                $mode = 'instructions';
                continue;
            }
            if ($mode === 'muscles' && preg_match('/^-\s*(.+?)\s*:\s*(\d)\s*\/\s*5$/u', $l, $m)) {
                $muscles[] = [$m[1], (int) $m[2]];
                continue;
            }
            if (str_starts_with($l, '-')) {
                if (! $sections) {
                    $sections[] = ['heading' => 'Tips', 'items' => []];
                }
                $sections[count($sections) - 1]['items'][] = trim(ltrim($l, '- '));
                continue;
            }
            $mode = 'instructions';
            $sections[] = ['heading' => $l, 'items' => []];
        }

        return ['title' => $title, 'muscle_type' => $type, 'muscles' => $muscles, 'sections' => array_values(array_filter($sections, fn ($s) => $s['items']))];
    }

    private function t(string $group, string $en): string
    {
        $fr = $this->dict[$group][$en] ?? null;
        if ($fr === null || $fr === '') {
            if ($this->dict['lines'] || $this->dict['titles']) {
                $this->report['untranslated']++;
            }

            return $en;
        }

        return $fr;
    }

    private function slug(string $folder, string $title): string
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
