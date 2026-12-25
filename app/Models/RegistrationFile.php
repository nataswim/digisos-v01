<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pièce jointe d'un dossier d'inscription en ligne (photo, certificat, justificatif), disque privé. */
class RegistrationFile extends Model
{
    public const KINDS = [
        'photo' => "Photo d'identité",
        'virement' => 'Justificatif de virement',
        'pass_sport' => "Pass'Sport / coupon",
        'autre' => 'Autre document',
    ];

    protected $fillable = ['registration_request_id', 'registration_swimmer_id', 'kind', 'path', 'original_name', 'size'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(RegistrationRequest::class, 'registration_request_id');
    }

    public function swimmer(): BelongsTo
    {
        return $this->belongsTo(RegistrationSwimmer::class, 'registration_swimmer_id');
    }

    public function getKindLabelAttribute(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }
}
