<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Suggestion ou situation critique déposée par un membre du comité, ou suggestion d'un adhérent (source « member »,
 * titre + texte, anonyme possible), avec le suivi du comité et, pour un adhérent, une réponse qu'il voit.
 */
class CommitteeSuggestion extends Model
{
    public const TYPES = ['suggestion' => 'Suggestion', 'critique' => 'Situation critique'];

    public const STATUSES = ['new' => 'Nouveau', 'study' => 'En étude', 'action' => "Plan d'action", 'resolved' => 'Résolu', 'closed' => 'Classé'];

    public const SOURCES = ['committee' => 'Comité', 'member' => 'Adhérent'];

    /** Statut tel que l'adhérent le voit. */
    public const MEMBER_STATUSES = [
        'new' => ['Reçue', 'secondary'], 'study' => ["À l'étude", 'info'], 'action' => ['Retenue', 'primary'],
        'resolved' => ['Réalisée', 'success'], 'closed' => ['Classée', 'dark'],
    ];

    protected $fillable = ['type', 'source', 'is_anonymous', 'title', 'finding', 'proposal', 'reply', 'replied_by', 'replied_at', 'reply_seen_at', 'status', 'author_id'];

    protected $casts = ['is_anonymous' => 'boolean', 'replied_at' => 'datetime', 'reply_seen_at' => 'datetime'];

    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    /** Nom de l'auteur affiché au comité : « Adhérent anonyme » si demandé (l'admin voit toujours le nom). */
    public function authorLabel(?User $viewer): string
    {
        $name = $this->author?->display_name ?? 'Compte supprimé';
        if ($this->source === 'member' && $this->is_anonymous) {
            return $viewer?->hasRole('admin') ? $name . ' (anonyme pour le comité)' : 'Adhérent anonyme';
        }

        return $name;
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CommitteeSuggestionComment::class)->orderBy('created_at')->orderBy('id');
    }
}
