<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Point de l'ordre du jour d'une réunion du comité. */
class CommitteeAgendaItem extends Model
{
    protected $fillable = ['committee_meeting_id', 'title', 'details', 'sort_order', 'proposed_by'];

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(CommitteeMeeting::class, 'committee_meeting_id');
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }
}
