<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Décision du comité (registre), prise en réunion ou par vote en ligne. */
class CommitteeDecision extends Model
{
    public const RESULTS = ['adopted' => 'Adoptée', 'rejected' => 'Rejetée', 'info' => 'Pour information'];

    protected $fillable = ['committee_meeting_id', 'decided_on', 'title', 'details', 'votes_for', 'votes_against', 'votes_abstain', 'result', 'created_by'];

    protected $casts = ['decided_on' => 'date'];

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(CommitteeMeeting::class, 'committee_meeting_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getVoteLabelAttribute(): ?string
    {
        if ($this->votes_for === null && $this->votes_against === null && $this->votes_abstain === null) {
            return null;
        }

        return (int) $this->votes_for . ' pour · ' . (int) $this->votes_against . ' contre · ' . (int) $this->votes_abstain . ' abstention(s)';
    }
}
