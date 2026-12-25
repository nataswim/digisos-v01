<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Adhérent d'un dossier d'inscription en ligne (un dossier peut en contenir plusieurs : famille). */
class RegistrationSwimmer extends Model
{
    public const PRACTICES = ['loisir' => 'En loisirs', 'competition' => 'En compétition'];

    /** Résultat du questionnaire de santé (les réponses ne sont jamais enregistrées). */
    protected $fillable = [
        'registration_request_id', 'last_name', 'first_name', 'birth_name', 'birth_date', 'birth_place', 'sex', 'nationality',
        'situation', 'practice', 'member_category_id', 'price_cents', 'discount_cents', 'group_wish', 'image_rights',
        'member_id', 'membership_id', 'position',
    ];

    protected $casts = ['birth_date' => 'date', 'image_rights' => 'boolean', 'price_cents' => 'integer', 'discount_cents' => 'integer'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(RegistrationRequest::class, 'registration_request_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MemberCategory::class, 'member_category_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(RegistrationFile::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim(mb_strtoupper($this->last_name) . ' ' . $this->first_name);
    }

    public function getAmountCentsAttribute(): int
    {
        return max(0, $this->price_cents - $this->discount_cents);
    }

    /** Âge au 31 décembre de la première année de la saison (règle des catégories FFN). */
    public function ageFor(string $season): ?int
    {
        return $this->birth_date ? (int) substr($season, 0, 4) - $this->birth_date->year : null;
    }

    public function isMinor(): bool
    {
        return $this->birth_date ? $this->birth_date->diffInYears(today()) < 18 : false;
    }
}
