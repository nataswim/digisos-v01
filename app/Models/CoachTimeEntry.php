<?php

namespace App\Models;

use App\Support\CoachHr;
use App\Support\TrainingCalendar;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Heures saisies par le coach : soit début / fin / activité (forfait horaire spécial pour les compétitions et
 * les jours fériés), soit un forfait d'heures (libellé + nombre d'heures, sans horaires ni montant).
 */
class CoachTimeEntry extends Model
{
    protected $fillable = ['user_id', 'date', 'starts_at', 'ends_at', 'minutes', 'day_part', 'activity', 'coach_hr_package_id', 'package_label', 'period', 'is_holiday', 'special_rate_cents', 'comment'];

    protected $casts = ['is_holiday' => 'boolean', 'minutes' => 'integer', 'special_rate_cents' => 'integer'];

    protected function date(): Attribute
    {
        return Attribute::make(get: fn ($v) => $v ? Carbon::parse($v)->startOfDay() : null, set: fn ($v) => $v ? Carbon::parse($v)->toDateString() : null);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Forfait d'heures (pas d'horaires, pas de montant). */
    public function isPackage(): bool
    {
        return $this->package_label !== null;
    }

    /** Compétition ou jour férié saisis en horaires : le forfait horaire spécial s'applique (jamais pour un forfait d'heures). */
    public function isSpecial(): bool
    {
        return ! $this->isPackage() && ($this->activity === 'competition' || $this->is_holiday);
    }

    /** Montant du forfait spécial de la ligne (centimes). */
    public function specialCents(): int
    {
        return $this->isSpecial() ? (int) round(($this->special_rate_cents ?? 0) * $this->minutes / 60) : 0;
    }

    /** Champs d'un forfait d'heures pour un jour. */
    public static function packageData(string $date, string $activity, string $label, int $minutes, ?int $packageId, ?string $comment): array
    {
        $d = Carbon::parse($date);

        return [
            'date' => $d->toDateString(), 'activity' => $activity, 'coach_hr_package_id' => $packageId,
            'package_label' => $label, 'minutes' => $minutes, 'comment' => $comment,
            'starts_at' => null, 'ends_at' => null, 'day_part' => null,
            'period' => TrainingCalendar::periodFor($d), 'is_holiday' => CoachHr::holidayName($d) !== null,
            'special_rate_cents' => null,
        ];
    }

    /** Remplit les champs calculés à partir de la date, des heures et de l'activité. */
    public static function computed(array $data): array
    {
        $date = Carbon::parse($data['date']);
        [$h1, $m1] = array_map('intval', explode(':', $data['starts_at']));
        [$h2, $m2] = array_map('intval', explode(':', $data['ends_at']));
        $holiday = CoachHr::holidayName($date) !== null;

        return $data + [
            'minutes' => ($h2 * 60 + $m2) - ($h1 * 60 + $m1),
            'day_part' => $data['day_part'] ?? CoachHr::dayPart($data['starts_at']),
            'period' => TrainingCalendar::periodFor($date),
            'is_holiday' => $holiday,
            'special_rate_cents' => ($data['activity'] === 'competition' || $holiday) ? CoachHr::rate('special') : null,
        ];
    }
}
