@php use App\Models\Spending as S; $m = fn ($c) => S::money($c); @endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Dépenses du club — {{ $season }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1c2111; }
    h1 { font-size: 15px; margin: 0 0 4px; }
    h2 { font-size: 11px; margin: 10px 0 4px; color: #0d47a1; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #d5dbe1; padding: 2px 4px; text-align: left; vertical-align: top; }
    th { background: #eef2f7; }
    .r { text-align: right; white-space: nowrap; }
    tfoot th { background: #f7f2e3; }
    .ref td { color: #999; text-decoration: line-through; }
    .foot { margin-top: 10px; color: #777; font-size: 8px; }
</style>
</head>
<body>
    <h1>Dépenses du club — saison {{ $season }}</h1>
    <div>Total (hors refusées) : <strong>{{ $m($total) }}</strong></div>

    <h2>Par catégorie</h2>
    <table>
        <thead><tr><th>Catégorie</th><th class="r">Dépensé</th><th class="r">Budget</th><th class="r">Utilisé</th></tr></thead>
        <tbody>@foreach ($byCategory as $r)<tr><td>{{ $r['category']->name }}</td><td class="r">{{ $m($r['spent']) }}</td><td class="r">{{ $r['budget'] ? $m($r['budget']) : '–' }}</td><td class="r">{{ $r['budget'] ? round($r['spent'] * 100 / $r['budget']) . ' %' : '' }}</td></tr>@endforeach</tbody>
    </table>

    <h2>Détail</h2>
    <table>
        <thead><tr><th>Date</th><th>Libellé</th><th>Fournisseur</th><th>Type</th><th>Catégorie</th><th class="r">Montant</th><th>Statut</th><th>Payée le</th><th>Ajoutée par</th><th class="r">PDF</th></tr></thead>
        <tbody>
            @foreach ($list as $s)
                <tr class="{{ $s->status === 'refusee' ? 'ref' : '' }}">
                    <td>{{ $s->date->format('d/m/Y') }}</td><td>{{ $s->label }}</td><td>{{ $s->supplier }}</td><td>{{ $s->type?->name }}</td><td>{{ $s->category?->name }}</td>
                    <td class="r">{{ $m($s->amount_cents) }}</td><td>{{ $s->status_label }}</td><td>{{ $s->paid_on?->format('d/m/Y') }}</td><td>{{ $s->author?->display_name }}</td><td class="r">{{ $s->files->count() }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><th colspan="5">Total (hors refusées)</th><th class="r">{{ $m($total) }}</th><th colspan="4"></th></tr></tfoot>
    </table>
    <div class="foot">CNBB — document du comité directeur · édité le {{ now('Europe/Paris')->format('d/m/Y à H:i') }}</div>
</body>
</html>
