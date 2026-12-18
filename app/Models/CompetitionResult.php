<?php

namespace App\Models;

use App\Support\SwimTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Une ligne de résultat du club à une compétition (import liveFFN). */
class CompetitionResult extends Model
{
    public const STATUSES = ['valid' => 'Temps', 'dsq' => 'DSQ', 'dnf' => 'Abandon', 'dns' => 'Forfait'];

    protected $fillable = [
        'competition_id', 'planning_swimmer_id', 'swimmer_name', 'last_name', 'first_name', 'birth_year', 'event_label', 'event',
        'round', 'place', 'time_cs', 'status', 'points', 'is_relay', 'relay_leg', 'event_url', 'swim_performance_id', 'sort_order',
    ];

    protected $casts = ['is_relay' => 'boolean', 'place' => 'integer', 'time_cs' => 'integer', 'points' => 'integer', 'birth_year' => 'integer'];

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function swimmer(): BelongsTo
    {
        return $this->belongsTo(PlanningSwimmer::class, 'planning_swimmer_id');
    }

    public function isValid(): bool
    {
        return $this->status === 'valid' && $this->time_cs !== null;
    }

    public function getTimeLabelAttribute(): string
    {
        return $this->isValid() ? (string) SwimTime::format($this->time_cs) : (self::STATUSES[$this->status] ?? '—');
    }

    public function getPlaceLabelAttribute(): string
    {
        return $this->place ? $this->place . ($this->place === 1 ? 'er' : 'e') : '—';
    }

    /** Nom affiché : complet pour une personne connectée, sinon « Prénom N. » (règle du club du 18/12/2026). */
    public static function displayName(?string $first, ?string $last, bool $full): string
    {
        $first = Str::of((string) $first)->trim()->title()->value();
        $last = trim((string) $last);
        if ($full) {
            return trim($first . ' ' . mb_strtoupper($last));
        }

        return trim($first . ($last !== '' ? ' ' . mb_strtoupper(mb_substr($last, 0, 1)) . '.' : ''));
    }
}
