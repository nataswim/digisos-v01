<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Action à mener (qui fait quoi, pour quand), souvent issue d'une réunion du comité. */
class CommitteeTask extends Model
{
    public const STATUSES = ['todo' => 'À faire', 'doing' => 'En cours', 'done' => 'Fait'];

    protected $fillable = ['title', 'details', 'assignee_id', 'due_on', 'status', 'committee_meeting_id', 'created_by', 'done_at'];

    protected $casts = ['due_on' => 'date', 'done_at' => 'datetime'];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(CommitteeMeeting::class, 'committee_meeting_id');
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->where('status', '!=', 'done');
    }

    public function isLate(): bool
    {
        return $this->status !== 'done' && $this->due_on && $this->due_on->lt(today());
    }
}
