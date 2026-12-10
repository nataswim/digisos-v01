@php
    use App\Support\CoachHr as H;
    $t = $result['totals'];
    $d = fn ($m) => $m ? H::duration($m) : '–';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Simulation — {{ $sim->title }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1c2111; }
    h1 { font-size: 15px; margin: 0 0 2px; }
    h2 { font-size: 11.5px; margin: 10px 0 4px; color: #0d47a1; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #d5dbe1; padding: 2px 4px; text-align: left; vertical-align: top; }
    th { background: #eef2f7; }
    .r { text-align: right; white-space: nowrap; }
    .kpis td { background: #f3f6f9; text-align: center; border-color: #fff; }
    .kpis strong { display: block; font-size: 13px; }
    .ex td { color: #999; text-decoration: line-through; }
    .foot { margin-top: 10px; color: #777; font-size: 8.5px; }
</style>
</head>
<body>
    <h1>Simulation : {{ $sim->title }}</h1>
    <div>{{ $sim->coach?->display_name }} · du {{ $sim->starts_on->format('d/m/Y') }} au {{ $sim->ends_on->format('d/m/Y') }}</div>
    @if ($sim->notes)<p>{!! nl2br(e($sim->notes)) !!}</p>@endif

    <table class="kpis" style="margin-top: 6px;"><tr>
        <td>Total simulé<strong>{{ H::duration($t['total']) }}</strong></td>
        <td>Scolaire<strong>{{ $d($t['scolaire']) }}</strong></td>
        <td>Vacances<strong>{{ $d($t['vacances']) }}</strong></td>
        <td>Compétitions / dates<strong>{{ $d($t['events']) }}</strong></td>
        <td>Corrections<strong>{{ $t['adjust'] ? ($t['adjust'] > 0 ? '+' : '-') . H::duration(abs($t['adjust'])) : '–' }}</strong></td>
        <td>Semaines comptées / retirées<strong>{{ $t['counted'] }} / {{ $t['excluded'] }}</strong></td>
    </tr></table>

    <h2>Par mois</h2>
    <table><tr>@foreach ($t['byMonth'] as $month => $min)<th>{{ ucfirst(\Illuminate\Support\Carbon::parse($month . '-01')->locale('fr')->translatedFormat('M Y')) }}</th>@endforeach</tr>
        <tr>@foreach ($t['byMonth'] as $min)<td class="r">{{ H::duration($min) }}</td>@endforeach</tr></table>

    <h2>Semaine par semaine</h2>
    <table>
        <thead><tr><th>Semaine</th><th>Type</th><th class="r">Créneaux</th><th class="r">Dates précises</th><th class="r">Calcul</th><th class="r">Total</th><th>Détail</th></tr></thead>
        <tbody>
            @foreach ($result['weeks'] as $w)
                <tr class="{{ $w['excluded'] ? 'ex' : '' }}">
                    <td>S{{ $w['number'] }} {{ \Illuminate\Support\Carbon::parse($w['monday'])->format('d/m') }}–{{ \Illuminate\Support\Carbon::parse($w['sunday'])->format('d/m') }}</td>
                    <td>{{ $w['type'] }}</td>
                    <td class="r">{{ $d($w['slots']) }}</td>
                    <td class="r">{{ $d($w['events']) }}</td>
                    <td class="r">{{ $d($w['computed']) }}</td>
                    <td class="r"><strong>{{ $w['excluded'] ? 'retirée' : $d($w['total']) }}</strong>{{ $w['override'] !== null && ! $w['excluded'] ? ' (corrigée)' : '' }}</td>
                    <td>{{ implode(' · ', array_merge(array_map(fn ($h) => 'Férié : ' . $h, $w['holidays']), $w['eventList'], $w['note'] ? [$w['note']] : [])) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><th colspan="5">Total</th><th class="r">{{ H::duration($t['total']) }}</th><th></th></tr></tfoot>
    </table>
    <div class="foot">CNBB — simulation (heures prévues, pas des heures réalisées) · éditée le {{ now('Europe/Paris')->format('d/m/Y à H:i') }}</div>
</body>
</html>
