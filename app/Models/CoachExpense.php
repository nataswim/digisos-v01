<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Déplacement et frais d'un coach : km × taux du club, repas × forfait du club, hébergement et autres frais au réel. Taux recopiés sur la ligne. */
class CoachExpense extends Model
{
    protected $fillable = ['user_id', 'date', 'reason', 'route', 'km', 'km_rate_cents', 'meals', 'meal_rate_cents', 'nights', 'lodging_cents', 'other_label', 'other_cents', 'comment',
        'km_one_way', 'round_trip', 'competition_id', 'reimbursed_on', 'reimbursed_by'];

    protected $casts = ['km' => 'float', 'km_rate_cents' => 'integer', 'meals' => 'integer', 'meal_rate_cents' => 'integer', 'nights' => 'integer', 'lodging_cents' => 'integer', 'other_cents' => 'integer',
        'km_one_way' => 'float', 'round_trip' => 'boolean', 'reimbursed_on' => 'date'];

    protected function date(): Attribute
    {
        return Attribute::make(get: fn ($v) => $v ? Carbon::parse($v)->startOfDay() : null, set: fn ($v) => $v ? Carbon::parse($v)->toDateString() : null);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function isReimbursed(): bool
    {
        return $this->reimbursed_on !== null;
    }

    /** « 39 km × 2 » (aller-retour) ou « 78 km » */
    public function kmLabel(): string
    {
        $f = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', ' '), '0'), ',');
        if (! $this->km) {
            return '';
        }

        return $this->km_one_way && $this->round_trip ? $f($this->km_one_way) . ' km × 2' : $f($this->km) . ' km';
    }

    public function kmCents(): int
    {
        return (int) round($this->km * $this->km_rate_cents);
    }

    public function mealCents(): int
    {
        return $this->meals * $this->meal_rate_cents;
    }

    public function totalCents(): int
    {
        return $this->kmCents() + $this->mealCents() + $this->lodging_cents + (int) $this->other_cents;
    }
}
