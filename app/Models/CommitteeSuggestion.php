<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Suggestion ou situation critique déposée par un membre du comité, avec ce qu'il propose et le suivi. */
class CommitteeSuggestion extends Model
{
    public const TYPES = ['suggestion' => 'Suggestion', 'critique' => 'Situation critique'];

    public const STATUSES = ['new' => 'Nouveau', 'study' => 'En étude', 'action' => "Plan d'action", 'resolved' => 'Résolu', 'closed' => 'Classé'];

    protected $fillable = ['type', 'title', 'finding', 'proposal', 'status', 'author_id'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CommitteeSuggestionComment::class)->orderBy('created_at')->orderBy('id');
    }
}
