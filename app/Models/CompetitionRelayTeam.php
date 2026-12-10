<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nombre d'équipes du club engagées sur un relais du programme (frais des relais, à part des nageurs). */
class CompetitionRelayTeam extends Model
{
    protected $fillable = ['competition_id', 'swim_event_id', 'gender', 'teams'];

    protected $casts = ['teams' => 'integer'];

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(SwimEvent::class, 'swim_event_id');
    }

    /** « 4×50 NL Dames » */
    public function getTitleAttribute(): string
    {
        return trim(($this->event->label ?? 'Relais') . ' ' . (CompetitionEvent::GENDERS[$this->gender][0] ?? ''));
    }
}
