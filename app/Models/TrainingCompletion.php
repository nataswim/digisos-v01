<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Séance faite par un nageur (indiquée par un compte rattaché), avec ressenti et commentaire. */
class TrainingCompletion extends Model
{
    /** [émoji, libellé, couleur] */
    public const FEELINGS = [
        4 => ['😀', 'Très bien', '#157a5a'],
        3 => ['🙂', 'Bien', '#2f80b8'],
        2 => ['😐', 'Moyen', '#b8860b'],
        1 => ['😣', 'Difficile', '#b02a37'],
    ];

    protected $fillable = ['training_session_id', 'planning_swimmer_id', 'user_id', 'feeling', 'comment', 'done_at'];

    protected $casts = ['done_at' => 'datetime', 'feeling' => 'integer'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function swimmer(): BelongsTo
    {
        return $this->belongsTo(PlanningSwimmer::class, 'planning_swimmer_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFeelingEmojiAttribute(): ?string
    {
        return self::FEELINGS[$this->feeling][0] ?? null;
    }

    public function getFeelingLabelAttribute(): ?string
    {
        return self::FEELINGS[$this->feeling][1] ?? null;
    }
}
