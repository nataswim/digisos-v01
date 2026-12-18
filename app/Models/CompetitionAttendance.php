<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Convocation d'un nageur à une compétition, réponse de la famille et covoiturage (module Compétitions, V2).
 *
 * Cycle : convoqué → confirmé ou absent (réponse de la famille avant la date limite)
 *         → forfait (retrait après confirmation, saisi par l'encadrement).
 */
class CompetitionAttendance extends Model
{
    /** Statut => [libellé, classe de badge Bootstrap, icône Font Awesome] */
    public const STATUSES = [
        'convoque' => ['En attente de réponse', 'bg-warning text-dark', 'fa-hourglass-half'],
        'confirme' => ['Présence confirmée', 'bg-success', 'fa-check'],
        'absent'   => ['Absent (excusé)', 'bg-secondary', 'fa-times'],
        'forfait'  => ['Forfait', 'bg-danger', 'fa-ban'],
    ];

    /** Réponses possibles pour une famille. */
    public const FAMILY_ANSWERS = ['confirme', 'absent'];

    protected $fillable = [
        'competition_id', 'planning_swimmer_id', 'status', 'needs_seat', 'seats_offered',
        'travel_mode', 'needs_seat_return', 'seats_return', 'travel_with', 'adults_count', 'driver_phone', 'share_phone',
        'family_comment', 'staff_note', 'notified_at', 'responded_at', 'responded_by',
    ];

    /** Déplacement : une seule réponse par nageur. */
    public const TRAVEL_MODES = [
        'cherche_place' => 'Nous cherchons une place en voiture',
        'covoiturage' => 'Nous participons au covoiturage au lieu de rendez-vous',
        'seul' => 'Nous partons à la compétition seuls ou avec d\'autres nageurs',
        'direct' => 'Nous nous rendons directement au lieu de la compétition',
    ];

    /** Déplacements organisés par l'encadrement (choisis dans l'admin seulement, jamais par la famille). */
    public const SHARED_MODES = [
        'mutu_autre_club' => 'Déplacement mutualisé avec un autre club',
        'mutu_club' => 'Déplacement mutualisé club',
        'mutu_selection' => 'Déplacement mutualisé sélection',
    ];

    /** Libellés courts (récapitulatifs, admin). */
    public const TRAVEL_SHORT = [
        'cherche_place' => 'Cherche une place',
        'covoiturage' => 'Covoiturage (conducteur)',
        'seul' => 'Part par ses moyens',
        'direct' => 'Directement sur place',
    ] + self::SHARED_MODES;

    public static function isShared(?string $mode): bool
    {
        return $mode !== null && isset(self::SHARED_MODES[$mode]);
    }

    protected $casts = [
        'needs_seat' => 'boolean',
        'needs_seat_return' => 'boolean',
        'seats_return' => 'integer',
        'travel_with' => 'array',
        'adults_count' => 'integer',
        'share_phone' => 'boolean',
        'seats_offered' => 'integer',
        'notified_at' => 'datetime',
        'responded_at' => 'datetime',
    ];

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function swimmer(): BelongsTo
    {
        return $this->belongsTo(PlanningSwimmer::class, 'planning_swimmer_id');
    }

    /** Voitures où ce nageur est passager (aller et / ou retour). */
    public function ridesAsPassenger(): HasMany
    {
        return $this->hasMany(CompetitionRide::class, 'passenger_attendance_id');
    }

    /** Nageurs emmenés par cette famille (quand elle conduit). */
    public function ridesAsDriver(): HasMany
    {
        return $this->hasMany(CompetitionRide::class, 'driver_attendance_id');
    }

    /** Places proposées pour un trajet (conducteur en covoiturage seulement). */
    public function seatsFor(string $leg): int
    {
        if ($this->travel_mode !== 'covoiturage') {
            return 0;
        }

        return (int) ($leg === 'retour' ? $this->seats_return : $this->seats_offered);
    }

    /** Ce nageur cherche-t-il une place pour ce trajet ? */
    public function needsFor(string $leg): bool
    {
        return $this->travel_mode === 'cherche_place' && (bool) ($leg === 'retour' ? $this->needs_seat_return : $this->needs_seat);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CompetitionEntry::class);
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    /** Nageurs attendus sur place (convoqués sans réponse ou confirmés). */
    public function scopeExpected($query)
    {
        return $query->whereIn('status', ['convoque', 'confirme']);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'bg-light text-dark';
    }

    public function getStatusIconAttribute(): string
    {
        return self::STATUSES[$this->status][2] ?? 'fa-circle';
    }

    /** Engagements triés dans l'ordre du référentiel (charger entries.event au préalable). */
    public function getSortedEntriesAttribute()
    {
        return $this->entries->sortBy(fn ($e) => sprintf('%05d-%05d', $e->event->sort_order ?? 0, $e->event->distance ?? 0))->values();
    }

    public function isExpected(): bool
    {
        return in_array($this->status, ['convoque', 'confirme'], true);
    }

    /** La famille peut-elle encore répondre ? (pas après un forfait, ni après la date limite) */
    public function canBeAnsweredByFamily(): bool
    {
        return $this->status !== 'forfait' && $this->competition->isOpenForResponses();
    }
}
