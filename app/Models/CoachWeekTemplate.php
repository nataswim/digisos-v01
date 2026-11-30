<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Semaine type d'un coach (période scolaire ou vacances), décidée par le coach. */
class CoachWeekTemplate extends Model
{
    protected $fillable = ['user_id', 'period', 'day_of_week', 'starts_at', 'ends_at', 'activity', 'comment'];

    protected $casts = ['day_of_week' => 'integer'];
}
