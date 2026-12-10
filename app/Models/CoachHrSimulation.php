<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Simulation de saison des heures d'un coach. Voir App\Services\CoachHrSimulator pour le calcul.
 *  - vacations : [{name, from, to}] (vacances scolaires de la période simulée) ;
 *  - slots : [{period: scolaire|vacances, day: 1-7, start, end, activity, comment}] (planning hebdo standard) ;
 *  - events : [{date, label, start, end, minutes, activity}] (compétitions et autres dates précises) ;
 *  - weeks : {lundi: {excluded: bool, minutes: ?int, note: ?string}} (semaines supprimées ou corrigées).
 */
class CoachHrSimulation extends Model
{
    protected $fillable = ['user_id', 'title', 'starts_on', 'ends_on', 'vacations', 'slots', 'events', 'weeks', 'notes', 'created_by', 'updated_by'];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'vacations' => 'array',
        'slots' => 'array',
        'events' => 'array',
        'weeks' => 'array',
    ];

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
