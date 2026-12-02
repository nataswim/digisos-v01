@php use App\Support\CoachHr as H; @endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Heures et frais — {{ $coach->display_name }}</title>
<style>
    @page { margin: 18mm 14mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #1c2111; }
    h1 { font-size: 15pt; margin: 0 0 2mm; color: #1d5f8c; }
    h2 { font-size: 11pt; margin: 6mm 0 2mm; color: #1d5f8c; border-bottom: 1px solid #c9d6df; padding-bottom: 1mm; }
    .sub { color: #555; margin: 0 0 4mm; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #d5dde3; padding: 1.5mm 2mm; text-align: left; vertical-align: top; }
    th { background: #eef4f8; font-size: 8.5pt; }
    .r { text-align: right; white-space: nowrap; }
    td { word-wrap: break-word; }
    .tot td { font-weight: bold; background: #f6f8fa; }
    .kpi td { border: none; padding: 0 4mm 0 0; }
    .kpi .v { font-size: 13pt; font-weight: bold; }
    .muted { color: #666; font-size: 8pt; }
    .badge { color: #b02a37; font-weight: bold; }
    .foot { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5pt; color: #777; text-align: center; }
</style>
</head>
<body>
<div class="foot">CNBB — Cercle des Nageurs du Bocage Bressuirais · relevé édité le {{ now()->format('d/m/Y à H:i') }} · document interne</div>

<h1>Heures et frais — {{ $coach->display_name }}</h1>
<p class="sub">Du {{ $from->locale('fr')->translatedFormat('l j F Y') }} au {{ $to->locale('fr')->translatedFormat('l j F Y') }}</p>

<table class="kpi"><tr>
    <td><div class="muted">Heures</div><div class="v">{{ H::duration($totals['minutes']) }}</div></td>
    <td><div class="muted">Dont compétition / jour férié</div><div class="v">{{ H::duration($totals['specialMinutes']) }}</div></td>
    <td><div class="muted">Kilomètres</div><div class="v">{{ rtrim(rtrim(number_format($totals['km'], 1, ',', ' '), '0'), ',') }} km</div></td>
    <td><div class="muted">Frais</div><div class="v">{{ H::euros($totals['expensesCents']) }}</div></td>
</tr></table>

<h2>Heures</h2>
@if ($entries->isEmpty())
    <p class="muted">Aucune heure saisie sur la période.</p>
@else
    <table>
        <thead><tr><th>Date</th><th>Moment</th><th>Horaires</th><th>Activité</th><th class="r">Durée</th><th>Période</th><th>Commentaire</th></tr></thead>
        <tbody>
            @foreach ($entries as $e)
                <tr>
                    <td>{{ ucfirst($e->date->locale('fr')->translatedFormat('D j/m')) }}</td>
                    @if ($e->isPackage())
                        <td colspan="2"><strong>Forfait</strong> · {{ $e->package_label }}</td>
                    @else
                        <td>{{ H::DAY_PARTS[$e->day_part] ?? $e->day_part }}</td>
                        <td>{{ $e->starts_at }} – {{ $e->ends_at }}</td>
                    @endif
                    <td>{{ H::ACTIVITIES[$e->activity] ?? $e->activity }}@if ($e->is_holiday) <span class="badge">(férié)</span>@endif</td>
                    <td class="r">{{ H::duration($e->minutes) }}</td>
                    <td>{{ $e->period === 'vacances' ? 'Vacances' : 'Scolaire' }}</td>
                    <td>{{ $e->comment }}</td>
                </tr>
            @endforeach
            <tr class="tot"><td colspan="4">Total</td><td class="r">{{ H::duration($totals['minutes']) }}</td><td colspan="2"></td></tr>
        </tbody>
    </table>

    <table style="margin-top: 3mm; width: 60%;">
        <thead><tr><th>Répartition</th><th class="r">Heures</th></tr></thead>
        <tbody>
            @foreach ($totals['byActivity'] as $k => $m)<tr><td>{{ H::ACTIVITIES[$k] }}</td><td class="r">{{ H::duration($m) }}</td></tr>@endforeach
            @foreach ($totals['byPeriod'] as $k => $m)<tr><td>{{ H::PERIODS[$k] }}</td><td class="r">{{ H::duration($m) }}</td></tr>@endforeach
            @foreach ($totals['byDayPart'] as $k => $m)<tr><td>{{ H::DAY_PARTS[$k] }}</td><td class="r">{{ H::duration($m) }}</td></tr>@endforeach
            @if ($totals['packageMinutes'])
                <tr class="tot"><td>Forfaits d'heures</td><td class="r">{{ H::duration($totals['packageMinutes']) }}</td></tr>
            @endif
            @if ($totals['specialMinutes'])
                <tr class="tot"><td>Compétition / jour férié (forfait spécial)</td><td class="r">{{ H::duration($totals['specialMinutes']) }}@if ($totals['specialCents']) — {{ H::euros($totals['specialCents']) }}@endif</td></tr>
            @endif
        </tbody>
    </table>
@endif

<h2>Déplacements et frais</h2>
@if ($expenses->isEmpty())
    <p class="muted">Aucun frais saisi sur la période.</p>
@else
    <table>
        <thead><tr><th>Date</th><th>Motif / trajet</th><th class="r">Km</th><th class="r">Indemnités km</th><th class="r">Repas</th><th class="r">Hébergement</th><th class="r">Autres frais</th><th class="r">Total</th></tr></thead>
        <tbody>
            @foreach ($expenses as $x)
                <tr>
                    <td>{{ $x->date->format('d/m/Y') }}</td>
                    <td>{{ $x->reason }}@if ($x->route)<br><span class="muted">{{ $x->route }}</span>@endif @if ($x->comment)<br><span class="muted">{{ $x->comment }}</span>@endif</td>
                    <td class="r">{{ $x->km ? rtrim(rtrim(number_format($x->km, 1, ',', ' '), '0'), ',') : '' }}</td>
                    <td class="r">{{ $x->km ? H::euros($x->kmCents()) . ' (' . H::euros($x->km_rate_cents) . '/km)' : '' }}</td>
                    <td class="r">{{ $x->meals ? $x->meals . ' × ' . H::euros($x->meal_rate_cents) . ' = ' . H::euros($x->mealCents()) : '' }}</td>
                    <td class="r">{{ $x->nights || $x->lodging_cents ? $x->nights . ' nuit(s) · ' . H::euros($x->lodging_cents) : '' }}</td>
                    <td class="r">{{ $x->other_cents ? ($x->other_label ? $x->other_label . ' · ' : '') . H::euros($x->other_cents) : '' }}</td>
                    <td class="r">{{ H::euros($x->totalCents()) }}</td>
                </tr>
            @endforeach
            <tr class="tot">
                <td colspan="2">Total</td>
                <td class="r">{{ rtrim(rtrim(number_format($totals['km'], 1, ',', ' '), '0'), ',') }}</td>
                <td class="r">{{ H::euros($totals['kmCents']) }}</td>
                <td class="r">{{ H::euros($totals['mealCents']) }}</td>
                <td class="r">{{ H::euros($totals['lodgingCents']) }}</td>
                <td class="r">{{ H::euros($totals['otherCents']) }}</td>
                <td class="r">{{ H::euros($totals['expensesCents']) }}</td>
            </tr>
        </tbody>
    </table>
@endif
</body>
</html>
