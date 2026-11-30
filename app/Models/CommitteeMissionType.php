<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Mission type d'un bénévole (liste modifiable par le comité). */
class CommitteeMissionType extends Model
{
    protected $fillable = ['label', 'description', 'sort_order'];

    public static function ordered()
    {
        return self::orderBy('sort_order')->orderBy('label')->get();
    }
}
