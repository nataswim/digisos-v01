<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ancien record, conservé quand il est battu. */
class SwimRecordHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'swim_record_id', 'time_cs', 'swimmers', 'birth_year', 'record_date', 'season', 'location',
        'beaten_by_cs', 'replaced_by', 'replaced_at',
    ];

    protected $casts = ['record_date' => 'date', 'replaced_at' => 'datetime', 'time_cs' => 'integer', 'beaten_by_cs' => 'integer'];

    public function record(): BelongsTo
    {
        return $this->belongsTo(SwimRecord::class, 'swim_record_id');
    }

    public function getTimeLabelAttribute(): string
    {
        return SwimRecord::formatTime($this->time_cs);
    }

    /** « 32.10 — NOM I. (saison 2014-2015) » */
    public function getSummaryAttribute(): string
    {
        $when = $this->record_date ? $this->record_date->format('d/m/Y') : ($this->season ? 'saison ' . $this->season : null);
        $who = trim(str_replace("\n", ', ', (string) $this->swimmers));

        return $this->time_label . ($who ? ' — ' . $who : '') . ($when ? ' (' . $when . ')' : '');
    }
}
