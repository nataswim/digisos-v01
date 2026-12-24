<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Ligne du ranking du club (import extraNat « Ranking d'un club »).
 * Page réservée aux comptes connectés ; import par les administrateurs.
 */
class ClubRanking extends Model
{
    public const SEXES = ['F' => 'Dames', 'M' => 'Messieurs'];

    public const POOLS = [25 => '25 m', 50 => '50 m'];

    protected $fillable = [
        'season', 'sex', 'pool', 'event', 'rank', 'last_name', 'first_name', 'birth_year',
        'time_cs', 'location', 'swum_on', 'planning_swimmer_id', 'is_hidden', 'source', 'swim_performance_id', 'is_shadowed',
    ];

    protected $casts = [
        'season' => 'integer', 'pool' => 'integer', 'rank' => 'integer', 'birth_year' => 'integer',
        'time_cs' => 'integer', 'swum_on' => 'date', 'is_hidden' => 'boolean', 'is_shadowed' => 'boolean',
    ];

    public function swimmer(): BelongsTo
    {
        return $this->belongsTo(PlanningSwimmer::class, 'planning_swimmer_id');
    }

    /** Lignes affichées : ni masquées (RGPD), ni remplacées par une performance plus rapide du site. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_hidden', false)->where('is_shadowed', false);
    }

    /** Ligne issue des performances du site (et non de l'import du ranking extraNat). */
    public function isFromPerformances(): bool
    {
        return $this->source === 'performances';
    }

    /** Même nageur : nom, prénom et année de naissance. */
    public function scopeOfSwimmer(Builder $query, string $last, string $first, ?int $year): Builder
    {
        return $query->where('last_name', $last)->where('first_name', $first)
            ->when($year, fn ($q) => $q->where('birth_year', $year), fn ($q) => $q->whereNull('birth_year'));
    }

    /** 2013 → « 2012-2013 » */
    public static function seasonLabel(int $season): string
    {
        return ($season - 1) . '-' . $season;
    }

    /** Position de l'épreuve dans l'ordre FFN. */
    public static function eventOrder(string $event): int
    {
        return SwimRecord::eventOrder($event);
    }

    public static function formatTime(?int $cs): string
    {
        return SwimRecord::formatTime($cs);
    }

    /** Clé de comparaison d'un nom (sans accents ni casse). */
    public static function normalize(?string $value): string
    {
        return Str::of((string) $value)->ascii()->lower()->replaceMatches('/[^a-z]+/', '')->toString();
    }

    public function getFullNameAttribute(): string
    {
        return mb_strtoupper($this->last_name) . ' ' . $this->first_name;
    }

    /** Nom affiché aux visiteurs non connectés : « Prénom N. » (nageurs souvent mineurs). */
    public function getPublicNameAttribute(): string
    {
        return trim($this->first_name . ' ' . mb_strtoupper(mb_substr((string) $this->last_name, 0, 1)) . '.');
    }

    /** Nom complet pour un compte connecté, « Prénom N. » sinon. */
    public function displayName(bool $full): string
    {
        return $full ? $this->full_name : $this->public_name;
    }

    /** Clé d'un nageur (même nom, prénom et année de naissance, sans accents ni casse). */
    public function getSwimmerKeyAttribute(): string
    {
        return self::normalize($this->last_name) . '|' . self::normalize($this->first_name) . '|' . $this->birth_year;
    }

    public function getTimeLabelAttribute(): string
    {
        return self::formatTime($this->time_cs);
    }

    /** Paramètres d'URL de la fiche du nageur. */
    /** Adresse lisible de la fiche : « lilou-bechy-2009 ». */
    public static function slugFor(string $first, string $last, ?int $year): string
    {
        return Str::slug(trim($first . ' ' . $last . ' ' . $year));
    }

    public function getSlugAttribute(): string
    {
        return self::slugFor((string) $this->first_name, (string) $this->last_name, $this->birth_year);
    }

    public function getProfileUrlAttribute(): string
    {
        return route('club-rankings.profile', $this->slug);
    }

    /** Nom affiché sur la fiche publique : « Lilou BECHY ». */
    public function getDisplayFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . mb_strtoupper((string) $this->last_name));
    }

    public function getSwimmerParamsAttribute(): array
    {
        return ['nom' => $this->last_name, 'prenom' => $this->first_name, 'annee' => $this->birth_year];
    }
}
