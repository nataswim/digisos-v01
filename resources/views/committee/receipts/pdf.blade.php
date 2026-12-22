<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Recettes du club — {{ $season }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1b2a38; }
    h1 { font-size: 16px; margin: 0 0 4px; } h2 { font-size: 12px; margin: 14px 0 6px; }
    table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #ccd6e0; padding: 3px 5px; text-align: left; }
    th { background: #eef3f8; } .r { text-align: right; } .muted { color: #6c7a89; }
</style>
</head>
<body>
@php $m = fn ($c) => \App\Support\Treasury::money($c); @endphp
<h1>Recettes du club — saison {{ $season }}</h1>
<p class="muted">Édité le {{ now()->timezone('Europe/Paris')->format('d/m/Y') }} · encaissé : {{ $m($cashed + $membership) }} (dont cotisations des adhérents {{ $m($membership) }}) · attendu : {{ $m($expected) }}</p>

<h2>Par catégorie</h2>
<table>
    <thead><tr><th>Catégorie</th><th class="r">Encaissé</th><th class="r">Attendu</th><th class="r">Objectif</th></tr></thead>
    <tbody>
        @foreach ($byCategory as $r)
            <tr><td>{{ $r['category']->name }}</td><td class="r">{{ $m($r['cashed']) }}</td><td class="r">{{ $m($r['expected']) }}</td><td class="r">{{ $r['target'] ? $m($r['target']) : '–' }}</td></tr>
        @endforeach
        <tr><td>Cotisations des adhérents (total encaissé)</td><td class="r">{{ $m($membership) }}</td><td></td><td></td></tr>
    </tbody>
</table>

<h2>Détail ({{ $list->count() }})</h2>
<table>
    <thead><tr><th>Date</th><th>Libellé</th><th>Payeur</th><th>Catégorie</th><th class="r">Montant</th><th>Statut</th><th>Encaissée le</th></tr></thead>
    <tbody>
        @foreach ($list as $r)
            <tr><td>{{ $r->date->format('d/m/Y') }}</td><td>{{ $r->label }}</td><td>{{ $r->payer }}</td><td>{{ $r->category?->name }}</td><td class="r">{{ $m($r->amount_cents) }}</td><td>{{ $r->status_label }}</td><td>{{ $r->cashed_on?->format('d/m/Y') }}</td></tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
