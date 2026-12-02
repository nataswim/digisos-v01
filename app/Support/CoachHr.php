<?php

namespace App\Support;

use App\Models\CommitteeMember;
use App\Models\CommitteeSetting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** RH coachs : droits, taux du club, jours fériés, moments de la journée. */
class CoachHr
{
    public const ACTIVITIES = [
        'entrainement' => 'Entraînement',
        'competition' => 'Compétition',
        'stage' => 'Stage',
        'reunion' => 'Réunion',
        'formation' => 'Formation',
        'mission' => 'Mission',
        'administratif' => 'Administratif',
        'preparation' => 'Préparation',
        'divers' => 'Divers',
    ];

    /** Types qui peuvent recevoir un forfait d'heures. */
    public const PACKAGE_ACTIVITIES = ['competition', 'reunion', 'formation', 'stage', 'mission'];

    public const DAY_PARTS = ['matin' => 'Matin', 'apres-midi' => 'Après-midi', 'soir' => 'Soir'];

    public const PERIODS = ['scolaire' => 'Période scolaire', 'vacances' => 'Vacances scolaires'];

    /** Coach suivi par le module (liste choisie par l'admin). */
    public static function isTracked(?User $user): bool
    {
        return $user && DB::table('coach_hr_coaches')->where('user_id', $user->id)->exists();
    }

    /** Admin, ou membre du comité avec la case « Accès RH coachs ». */
    public static function canViewAll(?User $user): bool
    {
        if (! $user || $user->status !== 'active') {
            return false;
        }

        return $user->hasRole('admin') || CommitteeMember::where('user_id', $user->id)->where('hr_access', true)->exists();
    }

    /** Taux du club en centimes : km, meal, special. */
    public static function rate(string $name): int
    {
        return (int) (CommitteeSetting::get('hr_' . $name . '_rate') ?? 0);
    }

    public static function euros(int|float|null $cents): string
    {
        return number_format(((int) $cents) / 100, 2, ',', ' ') . ' €';
    }

    /** 90 → « 1 h 30 » */
    public static function duration(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $h . ' h' . ($m ? ' ' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) : '');
    }

    /** Moment de la journée d'après l'heure de début : avant 12 h matin, avant 18 h après-midi, sinon soir. */
    public static function dayPart(string $start): string
    {
        $h = (int) substr($start, 0, 2);

        return $h < 12 ? 'matin' : ($h < 18 ? 'apres-midi' : 'soir');
    }

    /** Jours fériés en France métropolitaine pour une année : ['AAAA-MM-JJ' => nom]. */
    public static function holidays(int $year): array
    {
        $easter = Carbon::create($year, 3, 21)->addDays(easter_days($year));
        $days = [
            "$year-01-01" => "Jour de l'an",
            $easter->copy()->addDay()->toDateString() => 'Lundi de Pâques',
            "$year-05-01" => 'Fête du travail',
            "$year-05-08" => 'Victoire 1945',
            $easter->copy()->addDays(39)->toDateString() => 'Ascension',
            $easter->copy()->addDays(50)->toDateString() => 'Lundi de Pentecôte',
            "$year-07-14" => 'Fête nationale',
            "$year-08-15" => 'Assomption',
            "$year-11-01" => 'Toussaint',
            "$year-11-11" => 'Armistice 1918',
            "$year-12-25" => 'Noël',
        ];
        ksort($days);

        return $days;
    }

    public static function holidayName(Carbon $date): ?string
    {
        return self::holidays($date->year)[$date->toDateString()] ?? null;
    }

    /** Lundi de la semaine d'une date (paramètre ?semaine=AAAA-MM-JJ). */
    public static function monday(?string $date): Carbon
    {
        try {
            $d = $date ? Carbon::createFromFormat('Y-m-d', $date) : today();
        } catch (\Throwable) {
            $d = today();
        }

        return $d->startOfWeek(Carbon::MONDAY)->startOfDay();
    }
}
