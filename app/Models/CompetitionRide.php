<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un nageur dans la voiture d'une famille, pour l'aller ou le retour d'une compétition. */
class CompetitionRide extends Model
{
    public const LEGS = ['aller' => 'Aller', 'retour' => 'Retour'];

    protected $fillable = ['competition_id', 'driver_attendance_id', 'passenger_attendance_id', 'leg', 'created_by'];

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(CompetitionAttendance::class, 'driver_attendance_id');
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(CompetitionAttendance::class, 'passenger_attendance_id');
    }
}
