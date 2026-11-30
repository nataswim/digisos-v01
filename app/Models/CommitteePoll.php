<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Vote en ligne du comité entre deux réunions (nominatif : à la clôture, chacun voit qui a voté quoi). */
class CommitteePoll extends Model
{
    protected $fillable = ['question', 'details', 'options', 'closes_at', 'committee_decision_id', 'created_by'];

    protected $casts = ['options' => 'array', 'closes_at' => 'datetime'];

    public function votes(): HasMany
    {
        return $this->hasMany(CommitteePollVote::class);
    }

    public function decision(): BelongsTo
    {
        return $this->belongsTo(CommitteeDecision::class, 'committee_decision_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->where('closes_at', '>', now());
    }

    public function isOpen(): bool
    {
        return $this->closes_at->isFuture();
    }

    /** [index => ['label', 'count', 'voters' => [noms]]] */
    public function results(): array
    {
        $votes = $this->votes->load('user');
        $out = [];
        foreach ($this->options as $i => $label) {
            $mine = $votes->where('option', $i);
            $out[$i] = ['label' => $label, 'count' => $mine->count(), 'voters' => $mine->map(fn ($v) => $v->user?->display_name ?? 'Compte supprimé')->values()->all()];
        }

        return $out;
    }
}
