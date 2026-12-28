<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Exercice de la bibliothèque vidéo (fichiers dans storage/app/public/videos-exercices).
 * Les coachs voient toute la bibliothèque ; les adhérents ne voient une vidéo que dans leurs séances,
 * par l'exercice lié (TrainingExercise::video_exercise_id).
 */
class VideoExercise extends Model
{
    /** Dossier d'origine → matériel, en français. */
    public const FOLDERS = [
        'bodyweight' => 'Poids du corps',
        'resistanceband' => 'Élastique',
        'swissball' => 'Swiss ball',
        'medicineball' => 'Médecine-ball',
        'foamroller' => 'Rouleau',
        'bosu' => 'Bosu',
        'trx' => 'TRX',
        'pullupbar' => 'Barre de traction',
        'dumbbell' => 'Haltères',
        'kettlebell' => 'Kettlebell',
        'barbell' => 'Barre',
        'chair' => 'Chaise',
        'wall' => 'Mur',
        'yoga' => 'Yoga',
        'gym_and_other' => 'Salle et machines',
        'other' => 'Autre',
    ];

    /** Rubriques mises en avant comme « consignes » (le reste comme « respiration / conseils »). */
    public const MAIN_SECTIONS = ['Conseils', "Point d'attention"];

    protected $fillable = ['folder', 'slug', 'title_en', 'title', 'muscle_type', 'muscles', 'sections', 'video_path', 'external_video', 'image_path', 'external_image', 'text_path', 'is_active', 'for_swimmers', 'customized'];

    protected $casts = ['muscles' => 'array', 'sections' => 'array', 'is_active' => 'boolean', 'for_swimmers' => 'boolean', 'customized' => 'boolean'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function trainingExercises(): HasMany
    {
        return $this->hasMany(TrainingExercise::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function getFolderLabelAttribute(): string
    {
        return self::FOLDERS[$this->folder] ?? ucfirst(str_replace('_', ' ', $this->folder));
    }

    /** Vidéo : fichier importé sur le serveur, sinon lien externe (vidéo créée par import CSV). */
    public function getVideoUrlAttribute(): ?string
    {
        return self::publicUrl($this->video_path) ?? ($this->external_video ?: null);
    }

    public function getImageUrlAttribute(): ?string
    {
        return self::publicUrl($this->image_path) ?? ($this->external_image ?: null);
    }

    /** Adresse lisible par la balise video (fichier du serveur ou lien direct .mp4 / .webm / .mov), sinon null. */
    public function getPlayableUrlAttribute(): ?string
    {
        if ($this->video_path) {
            return self::publicUrl($this->video_path);
        }
        $path = strtolower((string) parse_url((string) $this->external_video, PHP_URL_PATH));

        return preg_match('/\.(mp4|webm|m4v|mov)$/', $path) ? $this->external_video : null;
    }

    /** Lien YouTube / Vimeo à intégrer (vidéo externe), sinon null : la vidéo se lit avec la balise video. */
    public function getEmbedUrlAttribute(): ?string
    {
        return $this->video_path ? null : (new TrainingExercise(['video_url' => $this->external_video]))->embedUrl();
    }

    /** Adresse publique d'un fichier du disque public, chaque segment encodé (espaces, apostrophes, &). */
    public static function publicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return '/storage/' . implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    /** Muscles du plus sollicité au moins sollicité. */
    public function sortedMuscles(): array
    {
        return collect($this->muscles ?? [])->sortByDesc('score')->values()->all();
    }

    /** Lignes d'une rubrique (ex. « Respiration »). */
    public function section(string $heading): array
    {
        return collect($this->sections ?? [])->firstWhere('heading', $heading)['items'] ?? [];
    }

    /** Texte des consignes principales, une ligne par conseil (pour créer un exercice). */
    public function mainText(): string
    {
        return collect($this->sections ?? [])->whereIn('heading', self::MAIN_SECTIONS)->pluck('items')->flatten()->implode("\n");
    }

    /** Texte des autres rubriques (respiration, erreurs, bénéfices…), avec leur titre. */
    public function otherText(): string
    {
        return collect($this->sections ?? [])->reject(fn ($s) => in_array($s['heading'], self::MAIN_SECTIONS, true))
            ->map(fn ($s) => collect($s['items'])->map(fn ($i) => $s['heading'] . ' : ' . $i)->implode("\n"))->implode("\n");
    }

    /**
     * Exercice de la bibliothèque des séances lié à cette vidéo : le premier déjà lié, sinon créé
     * (nom, matériel, consignes, autres rubriques, vidéo). Sert à mettre une vidéo directement dans une séance.
     */
    public function trainingExercise(?int $userId = null): TrainingExercise
    {
        return $this->trainingExercises()->orderBy('id')->first() ?? TrainingExercise::create([
            'name' => $this->title,
            'equipment' => [$this->equipmentLabel()],
            'description' => $this->mainText() ?: null,
            'tips' => $this->otherText() ?: null,
            'video_exercise_id' => $this->id,
            'is_active' => true,
            'created_by' => $userId,
        ]);
    }

    /** Groupe d'un exercice dans le choix « 1. Catégorie » du formulaire de séance. */
    public static function groupOf(TrainingExercise $e): string
    {
        return $e->category ?: ($e->video_exercise_id ? 'Vidéos (sans catégorie)' : 'Autres');
    }

    /** Matériel de la bibliothèque des séances correspondant au dossier. */
    public function equipmentLabel(): string
    {
        return $this->folder === 'bodyweight' ? 'Sans matériel' : $this->folder_label;
    }
}
