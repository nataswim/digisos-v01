<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Créneau du planning des bénévoles d'un projet. */
class CommitteeProjectSlot extends Model
{
    protected $fillable = ['committee_project_id', 'number', 'day', 'schedule', 'task', 'required', 'min_count', 'volunteers', 'remarks'];

    protected $casts = ['min_count' => 'integer', 'number' => 'integer'];

    /** Noms affectés : une ligne, une virgule ou un « + » par personne. */
    public function volunteerNames(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\n,;+]+/u', (string) $this->volunteers))));
    }

    public function isShort(): bool
    {
        return count($this->volunteerNames()) < $this->min_count;
    }
}
