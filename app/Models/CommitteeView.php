<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Journal des consultations de l'espace comité directeur. */
class CommitteeView extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'page', 'season'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
