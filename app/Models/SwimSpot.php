<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** « Où nager » : une piscine ou un lieu de baignade (Deux-Sèvres et départements voisins). */
class SwimSpot extends Model
{
    /** Bressuire : point de départ des distances. */
    public const HOME = [46.8406, -0.4886];

    public const TYPES = [
        'piscine_couverte' => ['Piscine couverte', 'fa-building', '#24679a'],
        'piscine_exterieure' => ['Piscine extérieure', 'fa-sun', '#c27a00'],
        'centre_aquatique' => ['Centre aquatique', 'fa-water', '#157a5a'],
        'eau_libre' => ['Eau libre (lac, plan d\'eau, mer)', 'fa-water-ladder', '#0e7490'],
    ];

    public const DEPARTMENTS = ['79' => 'Deux-Sèvres', '85' => 'Vendée', '49' => 'Maine-et-Loire', '86' => 'Vienne'];

    public const PERIODS = ['annee' => 'Toute l\'année', 'ete' => 'L\'été seulement', 'autre' => 'Période particulière'];

    public const EQUIPMENT = [
        'vestiaires' => ['Vestiaires', 'fa-door-closed'],
        'douches' => ['Douches', 'fa-shower'],
        'pmr' => ['Accès PMR', 'fa-wheelchair'],
        'parking' => ['Parking', 'fa-square-parking'],
        'pataugeoire' => ['Pataugeoire', 'fa-baby'],
        'toboggan' => ['Toboggan', 'fa-person-falling'],
        'plongeoir' => ['Plongeoir', 'fa-person-swimming'],
        'fosse' => ['Fosse de plongée', 'fa-arrow-down-long'],
        'sauna' => ['Sauna / hammam', 'fa-hot-tub-person'],
        'balneo' => ['Balnéo / jacuzzi', 'fa-spa'],
        'solarium' => ['Plage / solarium', 'fa-umbrella-beach'],
        'surveillance' => ['Baignade surveillée', 'fa-life-ring'],
        'restauration' => ['Restauration', 'fa-mug-hot'],
    ];

    protected $fillable = [
        'name', 'slug', 'type', 'is_club', 'is_published', 'address', 'postal_code', 'city', 'department', 'latitude', 'longitude',
        'phone', 'website', 'description', 'opening_hours', 'opening_period', 'period_note', 'prices', 'rules', 'access',
        'equipment', 'photos', 'clubs', 'is_featured', 'featured_order', 'data_es_id', 'data_es_synced_at', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'is_club' => 'boolean',
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'featured_order' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'equipment' => 'array',
        'photos' => 'array',
        'clubs' => 'array',
        'data_es_synced_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (SwimSpot $spot) {
            if (! $spot->slug) {
                $spot->slug = static::uniqueSlug($spot->name . ($spot->city ? ' ' . $spot->city : ''), $spot->id);
            }
        });
    }

    public static function uniqueSlug(string $text, ?int $ignoreId = null): string
    {
        $base = Str::slug($text) ?: 'piscine';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function pools(): HasMany
    {
        return $this->hasMany(SwimSpotPool::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    /** Lieux « à la une » publiés, dans l'ordre choisi par l'admin. */
    public function scopeFeatured($query)
    {
        return $query->published()->where('is_featured', true)->orderBy('featured_order')->orderBy('name');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type][0] ?? 'Piscine';
    }

    public function getTypeIconAttribute(): string
    {
        return self::TYPES[$this->type][1] ?? 'fa-water';
    }

    public function getTypeColorAttribute(): string
    {
        return self::TYPES[$this->type][2] ?? '#24679a';
    }

    public function getCoverAttribute(): ?string
    {
        return collect($this->photos ?? [])->filter()->first();
    }

    /** Clubs de natation locaux : [['name' => …, 'url' => …], …] (noms vides ignorés). */
    public function getLocalClubsAttribute(): array
    {
        return collect($this->clubs ?? [])->filter(fn ($c) => trim((string) ($c['name'] ?? '')) !== '')->values()->all();
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Distance à vol d'oiseau depuis Bressuire, en km (null sans coordonnées). */
    public function getDistanceAttribute(): ?float
    {
        if (! $this->hasCoordinates()) {
            return null;
        }
        [$lat1, $lon1] = self::HOME;
        $r = 6371;
        $dLat = deg2rad($this->latitude - $lat1);
        $dLon = deg2rad($this->longitude - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($this->latitude)) * sin($dLon / 2) ** 2;

        return round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)), 1);
    }

    public function getFullAddressAttribute(): string
    {
        return trim(implode(', ', array_filter([$this->address, trim($this->postal_code . ' ' . $this->city)])));
    }

    /** Liens d'itinéraire : coordonnées si connues, sinon adresse. */
    public function mapLinks(): array
    {
        $dest = $this->hasCoordinates() ? $this->latitude . ',' . $this->longitude : $this->full_address;
        if ($dest === '') {
            return [];
        }

        return [
            'google' => 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($dest),
            'waze' => $this->hasCoordinates()
                ? 'https://waze.com/ul?ll=' . urlencode($dest) . '&navigate=yes'
                : 'https://waze.com/ul?q=' . urlencode($dest) . '&navigate=yes',
        ];
    }

    public function hasLongPool(): bool
    {
        return $this->pools->contains(fn ($p) => (float) $p->length >= 50);
    }
}
