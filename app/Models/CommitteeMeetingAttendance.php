<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Réponse d'un membre à une réunion : présent, absent ou excusé, avec pouvoir éventuel. */
class CommitteeMeetingAttendance extends Model
{
    protected $fillable = ['committee_meeting_id', 'user_id', 'status', 'proxy_user_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function proxy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proxy_user_id');
    }
}
