<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Déplacement — {{ $competition->title }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1c2111; }
    h1 { font-size: 16px; margin: 0 0 2px; } h2 { font-size: 12px; margin: 14px 0 4px; border-bottom: 1px solid #999; padding-bottom: 2px; }
    table { width: 100%; border-collapse: collapse; } td, th { border: 1px solid #bbb; padding: 3px 5px; vertical-align: top; text-align: left; }
    th { background: #eef2f5; } .muted { color: #666; } .short { color: #b42318; font-weight: bold; }
</style>
</head>
<body>
@php use App\Models\CompetitionRide as Ride; use App\Services\CompetitionTravel as T; $nom = fn ($a) => T::name($a, true); @endphp
<h1>Déplacement — {{ $competition->title }}</h1>
<div class="muted">{{ $competition->date_range }} · {{ collect([$competition->venue, $competition->city])->filter()->implode(', ') }}</div>
<div>Rendez-vous : <strong>{{ $competition->meeting_point ?: 'à préciser' }}</strong>@if ($competition->departure_at), départ le {{ $competition->departure_at->locale('fr')->isoFormat('dddd D MMMM [à] H[h]mm') }}@endif · Adultes accompagnateurs : {{ $summary['adults'] }}</div>

<h2>Bilan</h2>
<table>
    <tr><th>Trajet</th><th>Places proposées</th><th>Demandées</th><th>Placés</th><th>Reste à placer</th></tr>
    @foreach (Ride::LEGS as $leg => $label)
        @php $l = $summary['legs'][$leg]; @endphp
        <tr><td>{{ $label }}</td><td>{{ $l['offered'] }}</td><td>{{ $l['needed'] }}</td><td>{{ $l['placed'] }}</td>
            <td class="{{ $l['waiting']->count() ? 'short' : '' }}">{{ $l['waiting']->count() }}@if ($l['missing']) (il manque {{ $l['missing'] }} place(s))@endif</td></tr>
    @endforeach
</table>

<h2>Voitures</h2>
@if ($summary['cars']->isEmpty())
    <p class="muted">Aucune voiture proposée.</p>
@else
    <table>
        <tr><th>Conducteur (famille de)</th><th>Téléphone</th><th>Aller</th><th>Retour</th></tr>
        @foreach ($summary['cars'] as $car)
            <tr>
                <td>{{ $nom($car['driver']) }}</td>
                <td>{{ $car['phone'] ?? '' }}</td>
                @foreach (Ride::LEGS as $leg => $label)
                    <td>@if ($car['seats'][$leg]){{ $car['passengers'][$leg]->count() }}/{{ $car['seats'][$leg] }} : {{ $car['passengers'][$leg]->map(fn ($p) => $nom($p['attendance']))->implode(', ') ?: '—' }}@else — @endif</td>
                @endforeach
            </tr>
        @endforeach
    </table>
@endif

@foreach (Ride::LEGS as $leg => $label)
    @if ($summary['legs'][$leg]['waiting']->isNotEmpty())
        <h2>Sans place · {{ mb_strtolower($label) }}</h2>
        <p class="short">{{ T::names($summary['legs'][$leg]['waiting'], true) }}</p>
    @endif
@endforeach

<h2>Autres déplacements</h2>
<table>
    <tr><th>Par leurs moyens</th><td>{{ $summary['alone']->map(fn ($r) => $nom($r['attendance']) . ($r['with']->isNotEmpty() ? ' (avec ' . T::names($r['with'], true) . ')' : ''))->implode(' ; ') ?: '—' }}</td></tr>
    <tr><th>Directement sur place</th><td>{{ T::names($summary['direct'], true) ?: '—' }}</td></tr>
    @foreach ($summary['shared'] ?? [] as $sharedMode => $sharedList)
        <tr><th>{{ \App\Models\CompetitionAttendance::SHARED_MODES[$sharedMode] }}</th><td>{{ T::names($sharedList, true) }}</td></tr>
    @endforeach
    <tr><th>Non précisé</th><td>{{ T::names($summary['unknown'], true) ?: '—' }}</td></tr>
</table>
<p class="muted">Document édité le {{ now('Europe/Paris')->format('d/m/Y à H:i') }} — usage interne du club.</p>
</body>
</html>
