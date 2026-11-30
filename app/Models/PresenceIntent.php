<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Présence annoncée par la famille pour un créneau à une date (sans réponse = attendu). */
class PresenceIntent extends Model
{
    public const STATUSES = ['present' => 'Présent', 'absent' => 'Absent'];

    public const REASONS = [
        'malade' => 'Malade',
        'blessure' => 'Blessure',
        'scolaire' => 'Scolaire (examen, sortie…)',
        'familial' => 'Raison familiale',
        'autre' => 'Autre',
    ];

    protected $fillable = ['planning_slot_id', 'date', 'planning_swimmer_id', 'status', 'reason', 'comment', 'responded_by'];

    /** Date enregistrée « AAAA-MM-JJ » (recherches exactes, y compris SQLite), lue comme Carbon. */
    protected function date(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v ? Carbon::parse($v)->startOfDay() : null,
            set: fn ($v) => $v ? Carbon::parse($v)->toDateString() : null,
        );
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(PlanningSlot::class, 'planning_slot_id');
    }

    public function swimmer(): BelongsTo
    {
        return $this->belongsTo(PlanningSwimmer::class, 'planning_swimmer_id');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    /** « Absent · Malade · « fièvre » » */
    public function getSummaryAttribute(): string
    {
        if ($this->status !== 'absent') {
            return 'Présent confirmé';
        }

        return trim('Absence annoncée' . ($this->reason ? ' · ' . (self::REASONS[$this->reason] ?? $this->reason) : '')
            . ($this->comment ? ' · « ' . $this->comment . ' »' : ''));
    }
}
