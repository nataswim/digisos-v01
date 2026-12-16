@php use App\Support\CoachHr as H; $km = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', ' '), '0'), ','); @endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Frais des coachs — {{ $season }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1c2111; }
    h1 { font-size: 15px; margin: 0 0 2px; }
    h2 { font-size: 11px; margin: 10px 0 4px; color: #0d47a1; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #d5dbe1; padding: 2px 4px; text-align: left; vertical-align: top; }
    th { background: #eef2f7; }
    .r { text-align: right; white-space: nowrap; }
    tfoot th { background: #f7f2e3; }
    .foot { margin-top: 10px; color: #777; font-size: 8px; }
</style>
</head>
<body>
    <h1>Frais des coachs — saison {{ $season }}</h1>
    <div>{{ $filters['mois'] ? 'Mois : ' . \Illuminate\Support\Carbon::parse($filters['mois'] . '-01')->locale('fr')->translatedFormat('F Y') . ' · ' : '' }}{{ $filters['etat'] === 'a-rembourser' ? 'À rembourser · ' : ($filters['etat'] === 'rembourse' ? 'Remboursés · ' : '') }}
        Total {{ H::euros($totals['total']) }} · {{ $km($totals['km']) }} km · reste à rembourser {{ H::euros($totals['toReimburse']) }}</div>

    <h2>Par coach</h2>
    <table>
        <thead><tr><th>Coach</th><th class="r">Déplacements</th><th class="r">Km</th><th class="r">Indemnités km</th><th class="r">Repas</th><th class="r">Héberg. + autres</th><th class="r">Total</th><th class="r">À rembourser</th></tr></thead>
        <tbody>@foreach ($byCoach as $c)<tr><td>{{ $c['coach']?->display_name }}</td><td class="r">{{ $c['lines'] }}</td><td class="r">{{ $km($c['km']) }}</td><td class="r">{{ H::euros($c['kmCents']) }}</td><td class="r">{{ H::euros($c['mealCents']) }}</td><td class="r">{{ H::euros($c['lodgingCents'] + $c['otherCents']) }}</td><td class="r"><strong>{{ H::euros($c['total']) }}</strong></td><td class="r">{{ H::euros($c['toReimburse']) }}</td></tr>@endforeach</tbody>
    </table>

    <h2>Détail</h2>
    <table>
        <thead><tr><th>Date</th><th>Coach</th><th>Motif</th><th>Lieu / trajet</th><th class="r">Km</th><th class="r">Indemnités</th><th class="r">Repas</th><th class="r">Héberg. / autres</th><th class="r">Total</th><th>Remboursé</th></tr></thead>
        <tbody>
            @foreach ($lines as $x)
                <tr>
                    <td>{{ $x->date->format('d/m/Y') }}</td><td>{{ $x->user?->display_name }}</td><td>{{ $x->reason }}</td>
                    <td>{{ $x->route }}{{ $x->km_one_way && $x->round_trip ? ' ' . $x->kmLabel() : '' }}</td>
                    <td class="r">{{ $x->km ? $km($x->km) . ' km' : '' }}</td><td class="r">{{ $x->km ? H::euros($x->kmCents()) : '' }}</td>
                    <td class="r">{{ $x->meals ? $x->meals . ' · ' . H::euros($x->mealCents()) : '' }}</td>
                    <td class="r">{{ $x->lodging_cents + $x->other_cents ? H::euros($x->lodging_cents + $x->other_cents) : '' }}</td>
                    <td class="r"><strong>{{ H::euros($x->totalCents()) }}</strong></td><td>{{ $x->reimbursed_on?->format('d/m/Y') ?? 'à rembourser' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><th colspan="4">Total</th><th class="r">{{ $km($totals['km']) }} km</th><th class="r">{{ H::euros($totals['kmCents']) }}</th><th class="r">{{ H::euros($totals['mealCents']) }}</th><th class="r">{{ H::euros($totals['lodgingCents'] + $totals['otherCents']) }}</th><th class="r">{{ H::euros($totals['total']) }}</th><th></th></tr></tfoot>
    </table>
    <div class="foot">CNBB — frais des coachs, document du comité directeur · édité le {{ now('Europe/Paris')->format('d/m/Y à H:i') }}</div>
</body>
</html>
