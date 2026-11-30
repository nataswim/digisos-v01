<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catégorie de tâche de projet (liste commune, modifiable par le comité). */
class CommitteeProjectCategory extends Model
{
    protected $fillable = ['label', 'sort_order'];

    public static function labels()
    {
        return self::orderBy('sort_order')->orderBy('label')->pluck('label');
    }
}
