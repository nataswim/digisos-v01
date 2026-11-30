<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeSuggestionComment extends Model
{
    protected $fillable = ['committee_suggestion_id', 'user_id', 'body', 'status_change'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
