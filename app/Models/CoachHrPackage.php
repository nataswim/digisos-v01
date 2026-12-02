<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Forfait d'heures préparé par l'admin (ex. : « Journée complète – jour férié » = 18 h). */
class CoachHrPackage extends Model
{
    protected $fillable = ['activity', 'label', 'minutes', 'position', 'is_active'];

    protected $casts = ['minutes' => 'integer', 'is_active' => 'boolean'];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('activity')->orderBy('position')->orderBy('label');
    }

    /** 4,5 h → « 4,5 » (pour les champs du formulaire et l'affichage). */
    public function hours(): string
    {
        return rtrim(rtrim(number_format($this->minutes / 60, 2, ',', ''), '0'), ',');
    }
}
