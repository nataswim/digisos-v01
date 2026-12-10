@php
    $c = $r['competition'];
    $m = fn ($v) => \App\Services\CompetitionFees::money($v);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Bilan — {{ $c->title }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1c2111; }
    h1 { font-size: 17px; margin: 0 0 2px; }
    h2 { font-size: 12.5px; margin: 14px 0 5px; color: #0d47a1; border-bottom: 1px solid #c9d6ea; padding-bottom: 2px; }
    .meta { color: #555; margin-bottom: 8px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #d5dbe1; padding: 3px 5px; text-align: left; vertical-align: top; }
    th { background: #eef2f7; }
    .r { text-align: right; white-space: nowrap; }
    tfoot th { background: #f7f2e3; }
    .total { margin-top: 10px; padding: 7px 9px; background: #fff4dd; border-left: 4px solid #efa525; font-size: 12.5px; }
    .kpis td { background: #f3f6f9; text-align: center; border-color: #fff; }
    .kpis strong { display: block; font-size: 14px; }
    .cols td { border: 0; padding: 0 8px 0 0; width: 50%; }
    .notes { background: #f8f9fa; padding: 6px; }
    .foot { margin-top: 14px; color: #777; font-size: 9px; }
</style>
</head>
<body>
    <h1>Bilan — {{ $c->title }}</h1>
    <div class="meta">{{ $c->date_range }} · {{ $c->venue }}, {{ $c->city }} · Catégorie {{ $c->category_label }} · {{ $c->level_label }}</div>

    <table class="kpis"><tr>
        <td>Réunions<strong>{{ $r['sessions'] }}</strong></td>
        <td>Nageurs présents<strong>{{ $r['swimmers']->count() }}</strong></td>
        <td>Épreuves<strong>{{ $r['entries'] }}</strong></td>
        <td>Équipes de relais<strong>{{ $r['teams'] }}</strong></td>
        <td>Officiels<strong>{{ $r['officials']->count() }}</strong></td>
        <td>Parents accomp.<strong>{{ $r['parents']->count() }}</strong></td>
    </tr></table>

    <h2>Frais par nageur ({{ $m($r['fee']) }} par épreuve, nageurs présents)</h2>
    @if ($r['swimmers']->isEmpty())<p>Aucun nageur présent.</p>@else
    <table>
        <thead><tr><th>Nageur</th><th>Épreuves</th><th class="r">Nb</th><th class="r">Montant</th></tr></thead>
        <tbody>@foreach ($r['swimmers'] as $s)<tr><td>{{ $s['name'] }}</td><td>{{ implode(' · ', $s['events']) }}</td><td class="r">{{ $s['count'] }}</td><td class="r">{{ $m($s['amount']) }}</td></tr>@endforeach</tbody>
        <tfoot><tr><th colspan="2">Sous-total nageurs</th><th class="r">{{ $r['entries'] }}</th><th class="r">{{ $m($r['swimmersTotal']) }}</th></tr></tfoot>
    </table>
    @endif

    <h2>Frais des relais ({{ $m($r['relayFee']) }} par équipe)</h2>
    @if ($r['relays']->isEmpty())<p>Aucune équipe de relais.</p>@else
    <table>
        <thead><tr><th>Relais</th><th class="r">Équipes</th><th class="r">Montant</th></tr></thead>
        <tbody>@foreach ($r['relays'] as $relay)<tr><td>{{ $relay['title'] }}</td><td class="r">{{ $relay['teams'] }}</td><td class="r">{{ $m($relay['amount']) }}</td></tr>@endforeach</tbody>
        <tfoot><tr><th>Sous-total relais</th><th class="r">{{ $r['teams'] }}</th><th class="r">{{ $m($r['relaysTotal']) }}</th></tr></tfoot>
    </table>
    @endif

    <div class="total">
        Total des frais : <strong>{{ $m($r['total']) }}</strong> (nageurs {{ $m($r['swimmersTotal']) }} + relais {{ $m($r['relaysTotal']) }})
        @if ($r['invoiced'] !== null) · facturé {{ $m($r['invoiced']) }}@endif
        · {{ $r['paidOn'] ? 'payé le ' . $r['paidOn']->format('d/m/Y') : 'à payer' }}
    </div>

    <table class="cols" style="margin-top: 6px;"><tr>
        <td>
            <h2>Officiels ({{ $r['officials']->count() }})</h2>
            {!! $r['officials']->isEmpty() ? 'Aucun.' : $r['officials']->map(fn ($n) => e($n))->implode('<br>') !!}
        </td>
        <td>
            <h2>Parents accompagnateurs ({{ $r['parents']->count() }})</h2>
            {!! $r['parents']->isEmpty() ? 'Aucun.' : $r['parents']->map(fn ($n) => e($n))->implode('<br>') !!}
        </td>
    </tr></table>

    @if ($r['notes'])
        <h2>Notes</h2>
        <div class="notes">{!! nl2br(e($r['notes'])) !!}</div>
    @endif

    <div class="foot">CNBB — document réservé au comité directeur · édité le {{ now('Europe/Paris')->format('d/m/Y à H:i') }}</div>
</body>
</html>
