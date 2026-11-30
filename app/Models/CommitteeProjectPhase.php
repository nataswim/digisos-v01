<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommitteeProjectPhase extends Model
{
    protected $fillable = ['committee_project_id', 'title', 'description', 'sort_order'];
}
