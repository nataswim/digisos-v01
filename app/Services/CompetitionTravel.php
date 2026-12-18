<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\CompetitionAttendance;
use App\Models\CompetitionRide;
use App\Models\User;
use App\Services\WebPush\WebPush;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Déplacement et covoiturage d'une compétition : récapitulatif (places proposées / demandées par trajet,
 * voitures formées, nageurs sans place, départs par ses moyens, arrivées sur place, accompagnateurs),
 * formation des voitures (« Je l'emmène ») et nettoyage quand une famille change sa réponse.
 * Seuls les nageurs attendus (convoqués sans réponse ou confirmés) comptent.
 */
class CompetitionTravel
{
    public function __construct(private WebPush $push) {}

    /** Récapitulatif complet. */
    public function summary(Competition $competition): array
    {
        $attendances = $competition->attendances()->expected()
            ->with(['swimmer.users'])
            ->get()
            ->filter(fn ($a) => $a->swimmer)
            ->sortBy(fn ($a) => mb_strtolower($a->swimmer->first_name . ' ' . $a->swimmer->last_name))
            ->values();
        $byId = $attendances->keyBy('id');
        $rides = $competition->rides()->get()->filter(fn ($r) => $byId->has($r->driver_attendance_id) && $byId->has($r->passenger_attendance_id));

        $cars = $attendances->where('travel_mode', 'covoiturage')
            ->filter(fn ($a) => $a->seats_offered + $a->seats_return > 0)
            ->map(function ($driver) use ($rides, $byId) {
                $mine = $rides->where('driver_attendance_id', $driver->id);
                $passengers = collect(CompetitionRide::LEGS)->map(fn ($l, $leg) => $mine->where('leg', $leg)
                    ->map(fn ($r) => ['ride' => $r, 'attendance' => $byId[$r->passenger_attendance_id]])->values());

                return [
                    'driver' => $driver,
                    'seats' => collect(CompetitionRide::LEGS)->map(fn ($l, $leg) => $driver->seatsFor($leg)),
                    'passengers' => $passengers,
                    'free' => collect(CompetitionRide::LEGS)->map(fn ($l, $leg) => max(0, $driver->seatsFor($leg) - $passengers[$leg]->count())),
                    'phone' => $driver->share_phone ? ($driver->driver_phone ?: null) : null,
                ];
            })->values();

        $legs = collect(CompetitionRide::LEGS)->map(function ($l, $leg) use ($attendances, $rides) {
            $needing = $attendances->filter(fn ($a) => $a->needsFor($leg));
            $placed = $rides->where('leg', $leg)->pluck('passenger_attendance_id');
            $waiting = $needing->reject(fn ($a) => $placed->contains($a->id))->values();
            $offered = $attendances->sum(fn ($a) => $a->seatsFor($leg));
            $used = $rides->where('leg', $leg)->count();

            return [
                'offered' => $offered,
                'needed' => $needing->count(),
                'placed' => $needing->count() - $waiting->count(),
                'waiting' => $waiting,
                'free' => max(0, $offered - $used),
                'missing' => max(0, $needing->count() - $offered),
            ];
        });

        return [
            'attendances' => $attendances,
            'cars' => $cars,
            'legs' => $legs,
            'alone' => $attendances->where('travel_mode', 'seul')->values()
                ->map(fn ($a) => ['attendance' => $a, 'with' => $byId->only((array) $a->travel_with)->values()]),
            'direct' => $attendances->where('travel_mode', 'direct')->values(),
            'unknown' => $attendances->whereNull('travel_mode')->values(),
            // Déplacements mutualisés (avec un autre club, club, sélection), par mode
            'shared' => collect(\App\Models\CompetitionAttendance::SHARED_MODES)
                ->map(fn ($label, $mode) => $attendances->where('travel_mode', $mode)->values())
                ->filter(fn ($list) => $list->isNotEmpty()),
            'adults' => $attendances->sum('adults_count'),
            'rides' => $rides,
        ];
    }

    /** Voiture d'un nageur pour un trajet (attendance du conducteur), ou null. */
    public static function carOf(array $summary, CompetitionAttendance $passenger, string $leg): ?CompetitionAttendance
    {
        $ride = $summary['rides']->first(fn ($r) => $r->passenger_attendance_id === $passenger->id && $r->leg === $leg);

        return $ride ? $summary['attendances']->firstWhere('id', $ride->driver_attendance_id) : null;
    }

    /** « Je l'emmène » : place un nageur qui cherche une place dans la voiture d'une famille. */
    public function assign(CompetitionAttendance $driver, CompetitionAttendance $passenger, string $leg, ?User $by): CompetitionRide
    {
        $errors = match (true) {
            ! array_key_exists($leg, CompetitionRide::LEGS) => 'Trajet inconnu.',
            $driver->competition_id !== $passenger->competition_id => 'Les deux nageurs ne sont pas convoqués à la même compétition.',
            $driver->id === $passenger->id => 'Un nageur ne peut pas être passager de sa propre voiture.',
            ! $driver->isExpected() || ! $passenger->isExpected() => 'Ce nageur n\'est plus attendu à la compétition.',
            $driver->seatsFor($leg) < 1 => 'Cette famille ne propose pas de place pour ce trajet.',
            ! $passenger->needsFor($leg) => $passenger->swimmer->first_name . ' ne cherche pas de place pour ce trajet.',
            CompetitionRide::where('passenger_attendance_id', $passenger->id)->where('leg', $leg)->exists() => $passenger->swimmer->first_name . ' a déjà une place pour ce trajet.',
            CompetitionRide::where('driver_attendance_id', $driver->id)->where('leg', $leg)->count() >= $driver->seatsFor($leg) => 'Il n\'y a plus de place libre dans cette voiture.',
            default => null,
        };
        if ($errors) {
            throw ValidationException::withMessages(['ride' => $errors]);
        }

        $ride = CompetitionRide::create([
            'competition_id' => $driver->competition_id, 'driver_attendance_id' => $driver->id,
            'passenger_attendance_id' => $passenger->id, 'leg' => $leg, 'created_by' => $by?->id,
        ]);

        // Prévenir la famille du passager sur son téléphone
        $passenger->loadMissing(['swimmer.users', 'competition']);
        $this->push->toUsers($passenger->swimmer->users, 'convocations', [
            'title' => 'Covoiturage — ' . $passenger->competition->title,
            'body' => $passenger->swimmer->first_name . ' part avec la famille de ' . $driver->swimmer->first_name . ' (' . mb_strtolower(CompetitionRide::LEGS[$leg]) . ').',
            'url' => route('user.competitions.index') . '#deplacement-' . $passenger->competition_id,
            'tag' => 'covoiturage-' . $passenger->competition_id,
        ]);

        return $ride;
    }

    /** Après un changement de réponse : retire les places qui ne correspondent plus. */
    public function cleanup(CompetitionAttendance $attendance): void
    {
        foreach (array_keys(CompetitionRide::LEGS) as $leg) {
            // Passager qui ne cherche plus de place
            if (! $attendance->isExpected() || ! $attendance->needsFor($leg)) {
                CompetitionRide::where('passenger_attendance_id', $attendance->id)->where('leg', $leg)->delete();
            }
            // Conducteur : on retire les passagers en trop, les derniers ajoutés d'abord
            $seats = $attendance->isExpected() ? $attendance->seatsFor($leg) : 0;
            $rides = CompetitionRide::where('driver_attendance_id', $attendance->id)->where('leg', $leg)->orderByDesc('id')->get();
            $rides->take(max(0, $rides->count() - $seats))->each->delete();
        }
    }

    /** Lien d'itinéraire (Google Maps et Waze) vers une adresse. */
    public static function mapLinks(?string ...$parts): ?array
    {
        $address = collect($parts)->filter()->implode(', ');
        if ($address === '') {
            return null;
        }

        return [
            'google' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address),
            'waze' => 'https://waze.com/ul?q=' . rawurlencode($address) . '&navigate=yes',
        ];
    }

    /** Nom affiché d'un nageur : complet pour l'encadrement, « Prénom N. » pour les familles. */
    public static function name(CompetitionAttendance $a, bool $full): string
    {
        return $full ? $a->swimmer->full_name : $a->swimmer->short_name;
    }

    /** Peut voir le récapitulatif : encadrement (admin, éditeur, coach) ou famille d'un nageur attendu. */
    public static function canSee(?User $user, Competition $competition): bool
    {
        if (! $user) {
            return false;
        }
        if (self::isStaff($user)) {
            return true;
        }

        return $competition->attendances()->expected()
            ->whereHas('swimmer', fn ($q) => $q->linkedTo($user->id))->exists();
    }

    public static function isStaff(?User $user): bool
    {
        return $user && ($user->hasRole('admin') || $user->hasRole('editor') || $user->hasRole('coach'));
    }

    /** Liste « Prénom, Prénom et Prénom ». */
    public static function names(Collection $attendances, bool $full): string
    {
        $names = $attendances->map(fn ($a) => self::name($a, $full))->values()->all();

        return count($names) > 1 ? implode(', ', array_slice($names, 0, -1)) . ' et ' . end($names) : ($names[0] ?? '');
    }
}
