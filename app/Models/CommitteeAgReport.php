<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Préparation de l'assemblée générale d'une saison : rapport moral, compléments, perspectives, résolutions. */
class CommitteeAgReport extends Model
{
    protected $fillable = ['season', 'ag_date', 'moral', 'activity', 'perspectives', 'resolutions', 'updated_by'];

    protected $casts = ['ag_date' => 'date', 'resolutions' => 'array'];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
