<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Trésorerie — saison {{ $season }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1b2a38; }
    h1 { font-size: 17px; margin: 0 0 4px; } h2 { font-size: 12px; margin: 16px 0 6px; }
    table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #ccd6e0; padding: 4px 6px; text-align: left; }
    th { background: #eef3f8; } .r { text-align: right; } .muted { color: #6c7a89; } .big td { font-size: 12px; } .neg { color: #b02a37; }
</style>
</head>
<body>
@php $m = fn ($c) => \App\Support\Treasury::money($c); $sig = fn ($c) => ($c < 0 ? '−' : '') . $m(abs($c)); @endphp
<h1>Trésorerie du club — saison {{ $season }}</h1>
<p class="muted">Synthèse éditée le {{ now()->timezone('Europe/Paris')->format('d/m/Y') }} à partir de l'espace du comité directeur.</p>

<h2>Résultat</h2>
<table class="big">
    <tr><td>Recettes encaissées</td><td class="r">{{ $m($in['cashed']) }}</td><td class="muted">dont cotisations des adhérents {{ $m($in['membership']) }}</td></tr>
    <tr><td>Dépenses payées</td><td class="r">{{ $m($out['paid']) }}</td><td class="muted">à payer {{ $m($out['toPay']) }} · à valider {{ $m($out['toReview']) }}</td></tr>
    <tr><th>Solde réalisé</th><th class="r {{ $balance < 0 ? 'neg' : '' }}">{{ $sig($balance) }}</th><td class="muted">encaissé − payé</td></tr>
    <tr><td>Recettes attendues</td><td class="r">{{ $m($in['expected']) }}</td><td></td></tr>
    <tr><th>Solde prévisionnel</th><th class="r {{ $forecast < 0 ? 'neg' : '' }}">{{ $sig($forecast) }}</th><td class="muted">avec recettes attendues et toutes les dépenses non refusées</td></tr>
</table>

<h2>Prévu et réalisé</h2>
<table>
    <thead><tr><th></th><th class="r">Réalisé</th><th class="r">Prévu</th></tr></thead>
    <tr><td>Recettes (hors cotisations)</td><td class="r">{{ $m($in['cashed'] - $in['membership']) }}</td><td class="r">{{ $in['target'] ? $m($in['target']) : '–' }}</td></tr>
    <tr><td>Dépenses</td><td class="r">{{ $m($out['total']) }}</td><td class="r">{{ $out['budget'] ? $m($out['budget']) : '–' }}</td></tr>
</table>

<table style="margin-top: 14px; border: 0;"><tr>
    @foreach ([['Recettes par catégorie', $receiptsByCategory], ['Dépenses par catégorie', $spendingsByCategory]] as [$titre, $rows])
        <td style="border: 0; vertical-align: top; width: 50%; padding: 0 {{ $loop->first ? '8px' : '0' }} 0 0;">
            <h2 style="margin-top: 0;">{{ $titre }}</h2>
            <table>
                @forelse ($rows as $r)<tr><td>{{ $r['name'] }}</td><td class="r">{{ $m($r['total']) }}</td></tr>@empty<tr><td class="muted">—</td></tr>@endforelse
            </table>
        </td>
    @endforeach
</tr></table>

<h2>Par mois (recettes saisies et dépenses, hors cotisations)</h2>
<table>
    <thead><tr><th>Mois</th><th class="r">Recettes</th><th class="r">Dépenses</th></tr></thead>
    @foreach ($months as $row)
        @if ($row['in'] || $row['out'])<tr><td>{{ $row['label'] }}</td><td class="r">{{ $m($row['in']) }}</td><td class="r">{{ $m($row['out']) }}</td></tr>@endif
    @endforeach
</table>

<h2>Devis à décider</h2>
<table>
    @forelse ($quotes['pending'] as $q)<tr><td>{{ $q->supplier }}</td><td>{{ $q->label }}</td><td class="r">{{ $m($q->amount_cents) }}</td><td>{{ $q->valid_until?->format('d/m/Y') }}</td></tr>@empty<tr><td class="muted">Aucun.</td></tr>@endforelse
</table>
</body>
</html>
