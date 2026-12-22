<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Justificatif PDF d'une recette ou d'un devis, sur le disque privé (storage/app/private/treasury), jamais public. */
class TreasuryFile extends Model
{
    protected $fillable = ['subject_type', 'subject_id', 'path', 'original_name', 'size', 'uploaded_by'];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
