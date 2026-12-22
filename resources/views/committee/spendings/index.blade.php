@extends('layouts.committee')

@section('title', 'Trésorerie — Dépenses')

@section('content')
@php use App\Models\Spending as S; $m = fn ($c) => S::money($c); $q = array_filter($filters + ['saison' => $season]); @endphp
@include('committee.work._head', ['title' => 'Trésorerie — Dépenses · saison ' . $season, 'icon' => 'fa-receipt', 'lead' => 'Chaque membre du comité ajoute les dépenses avec leurs justificatifs PDF ; un autre membre les valide, puis elles sont marquées payées.'])

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 cd-noprint">
    <a href="{{ route('committee.spending.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter une dépense</a>
    <div class="d-flex gap-2">
        <a href="{{ route('committee.spending.pdf', ['saison' => $season]) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF de la saison</a>
        <a href="{{ route('committee.spending.csv', ['saison' => $season]) }}" class="btn btn-sm btn-outline-dark"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>CSV</a>
    </div>
</div>

<form method="GET" class="cd-card mb-3 cd-noprint" style="height: auto;">
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <div><label for="saison" class="form-label small fw-semibold mb-1">Saison</label>
            <select id="saison" name="saison" class="form-select form-select-sm">@foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>@endforeach</select></div>
        <div><label for="mois" class="form-label small fw-semibold mb-1">Mois</label>
            <select id="mois" name="mois" class="form-select form-select-sm"><option value="">Tous</option>@foreach ($months as $k => $l)<option value="{{ $k }}" @selected($filters['mois'] === $k)>{{ $l }}</option>@endforeach</select></div>
        <div><label for="type" class="form-label small fw-semibold mb-1">Type</label>
            <select id="type" name="type" class="form-select form-select-sm"><option value="">Tous</option>@foreach ($types as $t)<option value="{{ $t->id }}" @selected($filters['type'] === $t->id)>{{ $t->name }}</option>@endforeach</select></div>
        <div><label for="categorie" class="form-label small fw-semibold mb-1">Catégorie</label>
            <select id="categorie" name="categorie" class="form-select form-select-sm"><option value="">Toutes</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($filters['categorie'] === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label for="statut" class="form-label small fw-semibold mb-1">Statut</label>
            <select id="statut" name="statut" class="form-select form-select-sm"><option value="">Tous</option>@foreach (S::STATUSES as $k => [$l])<option value="{{ $k }}" @selected($filters['statut'] === $k)>{{ $l }}</option>@endforeach</select></div>
        <div><label for="auteur" class="form-label small fw-semibold mb-1">Ajoutée par</label>
            <select id="auteur" name="auteur" class="form-select form-select-sm"><option value="">Tous</option>@foreach ($authors as $a)<option value="{{ $a->id }}" @selected($filters['auteur'] === $a->id)>{{ $a->display_name }}</option>@endforeach</select></div>
        <div><label for="q" class="form-label small fw-semibold mb-1">Rechercher</label>
            <input type="search" id="q" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="Libellé, fournisseur"></div>
        <button class="btn btn-sm btn-primary">Filtrer</button>
        @if (array_filter($filters))<a href="{{ route('committee.spending.index', ['saison' => $season]) }}" class="btn btn-sm btn-link">Effacer</a>@endif
    </div>
</form>

<div class="cd-card mb-4" style="height: auto;">
    <h2>{{ $list->count() }} dépense(s) @if (array_filter($filters))<span class="small fw-normal text-muted">· {{ $m($totals['listed']) }} hors refusées</span>@endif</h2>
    @if ($list->isEmpty())
        <p class="text-muted small mb-0">Aucune dépense.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 cd-table">
                <thead><tr><th scope="col">Date</th><th scope="col">Libellé</th><th scope="col">Type</th><th scope="col">Catégorie</th><th scope="col" class="text-end">Montant</th><th scope="col" class="text-center">PDF</th><th scope="col">Statut</th><th scope="col">Ajoutée par</th></tr></thead>
                <tbody>
                    @foreach ($list as $s)
                        <tr class="{{ $s->status === 'refusee' ? 'text-muted' : '' }}">
                            <td class="text-nowrap">{{ $s->date->format('d/m/Y') }}</td>
                            <td><a href="{{ route('committee.spending.show', $s) }}" class="fw-semibold">{{ $s->label }}</a>@if ($s->supplier)<span class="d-block small text-muted">{{ $s->supplier }}</span>@endif</td>
                            <td class="small">{{ $s->type?->name }}</td>
                            <td class="small"><span class="sp-dot" style="background: {{ $s->category?->color }};"></span>{{ $s->category?->name }}</td>
                            <td class="text-end fw-bold text-nowrap">{{ $m($s->amount_cents) }}</td>
                            <td class="text-center">{!! $s->files->count() ? '<i class="fas fa-file-pdf text-danger" aria-hidden="true"></i> ' . $s->files->count() : '<span class="badge text-bg-light border" title="Aucun justificatif">aucun</span>' !!}</td>
                            <td><span class="badge text-bg-{{ $s->status_color }}">{{ $s->status_label }}</span>@if ($s->paid_on)<span class="d-block small text-muted">le {{ $s->paid_on->format('d/m/Y') }}</span>@endif</td>
                            <td class="small">{{ $s->author?->display_name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <p class="small text-muted mt-3 mb-0"><i class="fas fa-lock me-1" aria-hidden="true"></i>Justificatifs privés : ouverts seulement depuis cet espace, chaque ouverture est enregistrée.</p>
</div>

{{-- Chiffres de la saison : en bas de page, après la liste --}}
<h2 class="h5 fw-bold mt-2 mb-3">Chiffres de la saison {{ $season }}</h2>
<div class="row g-3 mb-3 tr-kpis">
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Dépenses de la saison', 'value' => $m($totals['total']), 'color' => '#0d47a1', 'icon' => 'fa-receipt'])
        <div class="small text-muted mt-1">hors dépenses refusées</div></div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Budget de la saison', 'value' => $totals['budget'] ? $m($totals['budget']) : '–', 'color' => '#157a5a', 'icon' => 'fa-scale-balanced'])
        @if ($totals['budget'])<div class="small mt-1 {{ $totals['total'] > $totals['budget'] ? 'text-danger fw-semibold' : 'text-muted' }}">{{ round($totals['total'] * 100 / $totals['budget']) }} % utilisé</div>@endif</div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'À valider', 'value' => $totals['toReview'], 'color' => '#b8860b', 'icon' => 'fa-hourglass-half'])</div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Validées, à payer', 'value' => $m($totals['toPay']), 'color' => '#b02a37', 'icon' => 'fa-money-check'])
        <div class="small text-muted mt-1">Payé : {{ $m($totals['paid']) }}</div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="cd-card" style="height: auto;">
            <h2>Budget par catégorie</h2>
            @if ($canBudget)<form method="POST" action="{{ route('committee.spending.budgets') }}">@csrf @method('PUT')<input type="hidden" name="season" value="{{ $season }}">@endif
            <table class="table table-sm align-middle mb-2 cd-table">
                <thead><tr><th scope="col">Catégorie</th><th scope="col" class="text-end">Dépensé</th><th scope="col" class="text-end">Budget</th><th scope="col" style="width: 30%;">Utilisé</th></tr></thead>
                <tbody>
                    @foreach ($byCategory as $r)
                        @php $pct = $r['budget'] ? min(100, round($r['spent'] * 100 / $r['budget'])) : null; $over = $r['budget'] && $r['spent'] > $r['budget']; @endphp
                        <tr>
                            <td><span class="sp-dot" style="background: {{ $r['category']->color }};"></span>{{ $r['category']->name }} <span class="small text-muted">({{ $r['count'] }})</span></td>
                            <td class="text-end fw-semibold text-nowrap {{ $over ? 'text-danger' : '' }}">{{ $m($r['spent']) }}</td>
                            <td class="text-end">
                                @if ($canBudget)
                                    <label class="visually-hidden" for="budget-{{ $r['category']->id }}">Budget {{ $r['category']->name }}</label>
                                    <input type="text" inputmode="decimal" id="budget-{{ $r['category']->id }}" name="budgets[{{ $r['category']->id }}]" class="form-control form-control-sm text-end d-inline-block" style="width: 7rem;"
                                           value="{{ $r['budget'] ? rtrim(rtrim(number_format($r['budget'] / 100, 2, ',', ''), '0'), ',') : '' }}" placeholder="—">
                                @else
                                    {{ $r['budget'] ? $m($r['budget']) : '–' }}
                                @endif
                            </td>
                            <td>
                                @if ($pct !== null)
                                    <div class="progress" style="height: .6rem;" role="progressbar" aria-label="{{ $r['category']->name }} : {{ round($r['spent'] * 100 / $r['budget']) }} % du budget" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar {{ $over ? 'bg-danger' : ($pct >= 80 ? 'bg-warning' : 'bg-success') }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <span class="small {{ $over ? 'text-danger fw-semibold' : 'text-muted' }}">{{ round($r['spent'] * 100 / $r['budget']) }} %@if ($over) · dépassement de {{ $m($r['spent'] - $r['budget']) }}@endif</span>
                                @else
                                    <span class="small text-muted">pas de budget</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr><th>Total</th><th class="text-end">{{ $m($totals['total']) }}</th><th class="text-end">{{ $totals['budget'] ? $m($totals['budget']) : '–' }}</th><th></th></tr></tfoot>
            </table>
            @if ($canBudget)<button class="btn btn-sm btn-outline-primary cd-noprint">Enregistrer le budget {{ $season }}</button></form>@else<p class="small text-muted mb-0">Le budget est fixé par le·la président·e, le·la trésorier·e ou l'administrateur.</p>@endif
        </div>
    </div>
    <div class="col-lg-4">
        <div class="cd-card" style="height: auto;">
            <h2>Par mois</h2>
            <table class="table table-sm mb-0 cd-table">
                <tbody>
                    @forelse ($byMonth as $month => $cents)
                        <tr><td>{{ ucfirst(\Illuminate\Support\Carbon::parse($month . '-01')->locale('fr')->translatedFormat('F Y')) }}</td><td class="text-end fw-semibold">{{ $m($cents) }}</td></tr>
                    @empty
                        <tr><td class="text-muted small">Aucune dépense.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Frais de compétition (engagements), détaillés sur « Nageurs par compétition » --}}
@php $cf = $competitionFees; $cm = fn ($c) => \App\Services\CompetitionFees::money($c); @endphp
<section class="cd-card mb-3" style="height: auto;" aria-labelledby="frais-competitions">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 id="frais-competitions" class="mb-0"><i class="fas fa-person-swimming text-primary me-2" aria-hidden="true"></i>Frais d'engagement en compétition</h2>
        <a href="{{ route('committee.swimmers', ['saison' => $season]) }}" class="btn btn-sm btn-outline-primary cd-noprint">
            Nageurs par compétition <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i>
        </a>
    </div>
    <div class="row g-3 mb-3 tr-kpis">
        <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Frais de la saison', 'value' => $cm($cf['total']), 'color' => '#0d47a1', 'icon' => 'fa-euro-sign'])</div>
        <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Dont nageurs · relais', 'value' => $cm($cf['swimmersTotal']), 'color' => '#157a5a'])
            <div class="small text-muted mt-1">Relais : {{ $cm($cf['relaysTotal']) }}</div></div>
        <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Épreuves engagées · équipes de relais', 'value' => $cf['entries'] . ' · ' . $cf['teams'], 'color' => '#b84d0e'])</div>
        <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Coût moyen par nageur', 'value' => $cm($cf['average']), 'color' => '#7b1fa2'])
            <div class="small text-muted mt-1">{{ $cf['swimmers'] }} nageur(s)</div></div>
    </div>
</section>

@if ($isAdmin)
    <details class="cd-card mt-3 cd-noprint" style="height: auto;">
        <summary class="fw-bold">Réglages (administrateur) : types et catégories</summary>
        <div class="row g-4 mt-1">
            @foreach (['type' => ['Types', $types], 'categorie' => ['Catégories', $categories]] as $kind => [$titre, $items])
                <div class="col-lg-6">
                    <h3 class="h6 fw-bold">{{ $titre }}</h3>
                    @foreach ($items as $it)
                        <form method="POST" action="{{ route('committee.spending.settings.update', [$kind, $it->id]) }}" class="d-flex gap-1 align-items-center mb-1">
                            @csrf @method('PUT')
                            <label class="visually-hidden" for="set-{{ $kind }}-{{ $it->id }}">Nom</label>
                            <input id="set-{{ $kind }}-{{ $it->id }}" name="name" value="{{ $it->name }}" maxlength="80" class="form-control form-control-sm">
                            @if ($kind === 'categorie')<input type="color" name="color" value="{{ $it->color }}" class="form-control form-control-color form-control-sm" aria-label="Couleur">@endif
                            <div class="form-check form-switch mb-0 ms-1" title="Active"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($it->is_active) aria-label="Actif"></div>
                            <button class="btn btn-sm btn-outline-primary">OK</button>
                            <button form="del-{{ $kind }}-{{ $it->id }}" class="btn btn-sm btn-outline-danger" aria-label="Supprimer {{ $it->name }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
                        </form>
                        <form id="del-{{ $kind }}-{{ $it->id }}" method="POST" action="{{ route('committee.spending.settings.destroy', [$kind, $it->id]) }}" onsubmit="return confirm('Supprimer ? (désactivé s\'il est déjà utilisé)');">@csrf @method('DELETE')</form>
                    @endforeach
                    <form method="POST" action="{{ route('committee.spending.settings.store', $kind) }}" class="d-flex gap-1 mt-2">
                        @csrf
                        <label class="visually-hidden" for="new-{{ $kind }}">Nouveau</label>
                        <input id="new-{{ $kind }}" name="name" maxlength="80" required class="form-control form-control-sm" placeholder="Ajouter…">
                        @if ($kind === 'categorie')<input type="color" name="color" value="#2f80b8" class="form-control form-control-color form-control-sm" aria-label="Couleur">@endif
                        <button class="btn btn-sm btn-primary">Ajouter</button>
                    </form>
                </div>
            @endforeach
        </div>
    </details>
@endif
@endsection

@push('styles')
<style>
    .sp-dot { display: inline-block; width: .65rem; height: .65rem; border-radius: 50%; margin-right: .35rem; vertical-align: baseline; }
</style>
@endpush
