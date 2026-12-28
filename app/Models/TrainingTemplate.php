<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modèle de séance réutilisable : programme sans date ni nageurs.
 * « Utiliser » pré-remplit une nouvelle séance du même type.
 */
class TrainingTemplate extends Model
{
    protected $fillable = ['type', 'title', 'objective', 'equipment', 'instructions', 'rounds', 'content', 'total_duration', 'total_distance', 'created_by'];

    protected $casts = ['equipment' => 'array', 'content' => 'array', 'rounds' => 'integer'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Copie le programme d'une séance. */
    public static function fromSession(TrainingSession $session, string $title, ?int $userId): self
    {
        return static::create([
            'type' => $session->type,
            'title' => $title,
            'objective' => $session->objective,
            'equipment' => $session->equipment,
            'instructions' => $session->instructions,
            'rounds' => $session->rounds ?: 1,
            'content' => $session->content,
            'total_duration' => $session->total_duration,
            'total_distance' => $session->total_distance,
            'created_by' => $userId,
        ]);
    }

    /** Résumé court : « 6 exercices · ≈ 25 min » */
    public function summary(): string
    {
        $c = $this->content ?? [];
        $parts = [];
        if (! empty($c['items'])) {
            $parts[] = count($c['items']) . ' exercice' . (count($c['items']) > 1 ? 's' : '');
        }
        if (! empty($c['blocks'])) {
            $parts[] = count($c['blocks']) . ' bloc' . (count($c['blocks']) > 1 ? 's' : '');
        }
        if (! empty($c['steps'])) {
            $parts[] = count($c['steps']) . ' étape' . (count($c['steps']) > 1 ? 's' : '');
        }
        if ($this->rounds > 1) {
            $parts[] = $this->rounds . ' tours';
        }
        if ($this->total_distance) {
            $parts[] = number_format($this->total_distance, 0, ',', ' ') . ' m';
        }
        if ($this->total_duration) {
            $parts[] = '≈ ' . $this->total_duration . ' min';
        }

        return implode(' · ', $parts);
    }

    /** Séance non enregistrée reprenant le programme du modèle (pour l'aperçu). */
    public function toSession(): TrainingSession
    {
        return new TrainingSession([
            'type' => $this->type,
            'title' => $this->title,
            'objective' => $this->objective,
            'equipment' => $this->equipment,
            'instructions' => $this->instructions,
            'rounds' => $this->rounds ?: 1,
            'content' => $this->content ?? [],
            'total_duration' => $this->total_duration,
            'total_distance' => $this->total_distance,
            'status' => 'draft',
        ]);
    }
}
