<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteePollVote extends Model
{
    protected $fillable = ['committee_poll_id', 'user_id', 'option'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
