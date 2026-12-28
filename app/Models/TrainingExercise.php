<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Exercice de la bibliothèque (PPG, séances à la maison) : image, description, conseils de posture.
 */
class TrainingExercise extends Model
{
    protected static function booted(): void
    {
        // Référence stable, utilisée par l'export / import CSV et JSON
        static::creating(function (self $e) {
            $e->uuid = $e->uuid ?: (string) \Illuminate\Support\Str::uuid();
        });
    }

    /** Niveaux de 1 (très facile) à 5 (très difficile). */
    public const LEVELS = [1 => 'Très facile', 2 => 'Facile', 3 => 'Moyen', 4 => 'Difficile', 5 => 'Très difficile'];

    protected $fillable = ['uuid', 'name', 'category', 'level', 'equipment', 'image', 'video_url', 'video_exercise_id', 'description', 'tips', 'is_active', 'created_by'];

    protected $casts = ['is_active' => 'boolean', 'level' => 'integer', 'equipment' => 'array'];

    /** Vidéo de la bibliothèque vidéo liée (lecture en boucle dans les séances). */
    public function videoExercise(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(VideoExercise::class);
    }

    /** Adresse de la vidéo liée (fichier .mp4), ou null. */
    public function getLoopVideoAttribute(): ?string
    {
        return $this->video_exercise_id ? $this->videoExercise?->playable_url : null;
    }

    /** « Niveau 3 · Moyen » */
    public function getLevelLabelAttribute(): ?string
    {
        return $this->level ? 'Niveau ' . $this->level . ' · ' . self::LEVELS[$this->level] : null;
    }

    /** Lignes d'un texte (description, posture), pour un affichage en liste à puces. */
    public static function lines(?string $text): array
    {
        return collect(preg_split('/\R+/', (string) $text))
            ->map(fn ($l) => trim(preg_replace('/^\s*[-•*–]\s*/u', '', $l)))
            ->filter()->values()->all();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Séances (PPG, maison) qui utilisent l'exercice, les plus récentes d'abord. */
    public function sessions(): \Illuminate\Support\Collection
    {
        return TrainingSession::whereIn('type', ['ppg', 'maison'])->orderByDesc('session_date')->get()
            ->filter(fn ($s) => collect($s->content['items'] ?? [])->contains('exercise_id', $this->id))
            ->values();
    }

    /** Nombre de séances qui utilisent l'exercice. */
    public function usageCount(): int
    {
        return $this->sessions()->count();
    }

    /** Adresse à intégrer pour une vidéo YouTube ou Vimeo, sinon null (simple lien). */
    public function embedUrl(): ?string
    {
        $url = (string) $this->video_url;
        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return "https://www.youtube-nocookie.com/embed/{$m[1]}";
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return "https://player.vimeo.com/video/{$m[1]}";
        }

        return null;
    }
}
