<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Justificatif PDF d'une dépense, rangé sur le disque privé (storage/app/private/spendings), jamais public. */
class SpendingFile extends Model
{
    protected $fillable = ['spending_id', 'path', 'original_name', 'size', 'uploaded_by'];

    public function spending(): BelongsTo
    {
        return $this->belongsTo(Spending::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
