@extends('layouts.committee')

@section('title', 'Trésorerie — Recettes')

@section('content')
@php use App\Models\Receipt as R; use App\Support\Treasury as T; $m = fn ($c) => T::money($c); @endphp
@include('committee.work._head', ['title' => 'Trésorerie — Recettes · saison ' . $season, 'icon' => 'fa-hand-holding-dollar', 'lead' => 'Chaque membre du comité ajoute les recettes attendues ou reçues (subventions, partenaires, manifestations…), puis les marque encaissées.'])

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 cd-noprint">
    <a href="{{ route('committee.treasury.receipts.create') }}" class="btn btn-success"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter une recette</a>
    <div class="d-flex gap-2">
        <a href="{{ route('committee.treasury.receipts.pdf', ['saison' => $season]) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF de la saison</a>
        <a href="{{ route('committee.treasury.receipts.csv', ['saison' => $season]) }}" class="btn btn-sm btn-outline-dark"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>CSV</a>
    </div>
</div>

@if ($totals['late'])
    <div class="alert alert-warning d-flex align-items-center gap-2" role="status">
        <i class="fas fa-triangle-exclamation" aria-hidden="true"></i>
        <span><strong>{{ $totals['late'] }} recette(s) en retard</strong> ({{ $m($totals['lateAmount']) }}) : la date prévue est passée et elles ne sont pas encaissées.</span>
        <a href="{{ route('committee.treasury.receipts.index', ['saison' => $season, 'statut' => 'en_retard']) }}" class="ms-auto">Voir</a>
    </div>
@endif

<form method="GET" class="cd-card mb-3 cd-noprint" style="height: auto;">
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <div><label for="saison" class="form-label small fw-semibold mb-1">Saison</label>
            <select id="saison" name="saison" class="form-select form-select-sm">@foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>@endforeach</select></div>
        <div><label for="mois" class="form-label small fw-semibold mb-1">Mois</label>
            <select id="mois" name="mois" class="form-select form-select-sm"><option value="">Tous</option>@foreach ($months as $k => $l)<option value="{{ $k }}" @selected($filters['mois'] === $k)>{{ $l }}</option>@endforeach</select></div>
        <div><label for="categorie" class="form-label small fw-semibold mb-1">Catégorie</label>
            <select id="categorie" name="categorie" class="form-select form-select-sm"><option value="">Toutes</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($filters['categorie'] === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label for="statut" class="form-label small fw-semibold mb-1">Statut</label>
            <select id="statut" name="statut" class="form-select form-select-sm"><option value="">Tous</option>
                @foreach (['attendue' => 'Attendue', 'en_retard' => 'En retard', 'encaissee' => 'Encaissée', 'annulee' => 'Annulée'] as $k => $l)<option value="{{ $k }}" @selected($filters['statut'] === $k)>{{ $l }}</option>@endforeach</select></div>
        <div><label for="auteur" class="form-label small fw-semibold mb-1">Ajoutée par</label>
            <select id="auteur" name="auteur" class="form-select form-select-sm"><option value="">Tous</option>@foreach ($authors as $a)<option value="{{ $a->id }}" @selected($filters['auteur'] === $a->id)>{{ $a->display_name }}</option>@endforeach</select></div>
        <div><label for="q" class="form-label small fw-semibold mb-1">Rechercher</label>
            <input type="search" id="q" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="Libellé, payeur"></div>
        <button class="btn btn-sm btn-primary">Filtrer</button>
        @if (array_filter($filters))<a href="{{ route('committee.treasury.receipts.index', ['saison' => $season]) }}" class="btn btn-sm btn-link">Effacer</a>@endif
    </div>
</form>

<div class="cd-card mb-4" style="height: auto;">
    <h2>{{ $list->count() }} recette(s) @if (array_filter($filters))<span class="small fw-normal text-muted">· {{ $m($totals['listed']) }} hors annulées</span>@endif</h2>
    @if ($list->isEmpty())
        <p class="text-muted small mb-0">Aucune recette.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 cd-table">
                <thead><tr><th scope="col">Date</th><th scope="col">Libellé</th><th scope="col">Catégorie</th><th scope="col" class="text-end">Montant</th><th scope="col" class="text-center">PDF</th><th scope="col">Statut</th><th scope="col">Ajoutée par</th></tr></thead>
                <tbody>
                    @foreach ($list as $r)
                        <tr class="{{ $r->status === 'annulee' ? 'text-muted' : '' }}">
                            <td class="text-nowrap">{{ $r->date->format('d/m/Y') }}</td>
                            <td><a href="{{ route('committee.treasury.receipts.show', $r) }}" class="fw-semibold">{{ $r->label }}</a>@if ($r->payer)<span class="d-block small text-muted">{{ $r->payer }}</span>@endif</td>
                            <td class="small"><span class="sp-dot" style="background: {{ $r->category?->color }};"></span>{{ $r->category?->name }}</td>
                            <td class="text-end fw-bold text-nowrap text-success">{{ $m($r->amount_cents) }}</td>
                            <td class="text-center">{!! $r->files_count ? '<i class="fas fa-file-pdf text-danger" aria-hidden="true"></i> ' . $r->files_count : '<span class="text-muted">—</span>' !!}</td>
                            <td><span class="badge text-bg-{{ $r->status_color }}">{{ $r->status_label }}</span>@if ($r->cashed_on)<span class="d-block small text-muted">le {{ $r->cashed_on->format('d/m/Y') }}</span>@endif</td>
                            <td class="small">{{ $r->author?->display_name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <p class="small text-muted mt-3 mb-0"><i class="fas fa-users me-1" aria-hidden="true"></i>Les cotisations des adhérents ne figurent pas dans cette liste : leur total encaissé est ajouté automatiquement ci-dessous, sans aucun nom.</p>
</div>

{{-- Chiffres de la saison : en bas de page, après la liste --}}
<h2 class="h5 fw-bold mt-2 mb-3">Chiffres de la saison {{ $season }}</h2>
<div class="row g-3 mb-3 tr-kpis">
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Recettes encaissées', 'value' => $m($totals['cashed'] + $totals['membership']), 'color' => '#157a5a', 'icon' => 'fa-hand-holding-dollar'])
        <div class="small text-muted mt-1">dont cotisations : {{ $m($totals['membership']) }}</div></div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Recettes attendues', 'value' => $m($totals['expected']), 'color' => '#b8860b', 'icon' => 'fa-hourglass-half'])
        @if ($totals['late'])<div class="small text-danger fw-semibold mt-1">{{ $totals['late'] }} en retard</div>@endif</div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Objectif de la saison', 'value' => $totals['target'] ? $m($totals['target']) : '–', 'color' => '#0d47a1', 'icon' => 'fa-bullseye'])
        @if ($totals['target'])<div class="small text-muted mt-1">{{ round($totals['cashed'] * 100 / $totals['target']) }} % encaissé (hors cotisations)</div>@endif</div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Cotisations des adhérents', 'value' => $m($totals['membership']), 'color' => '#24679a', 'icon' => 'fa-users'])
        <div class="small text-muted mt-1">règlements encaissés · total seul</div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="cd-card" style="height: auto;">
            <h2>Objectifs par catégorie</h2>
            @if ($canTarget)<form method="POST" action="{{ route('committee.treasury.receipts.targets') }}">@csrf @method('PUT')<input type="hidden" name="season" value="{{ $season }}">@endif
            <table class="table table-sm align-middle mb-2 cd-table">
                <thead><tr><th scope="col">Catégorie</th><th scope="col" class="text-end">Encaissé</th><th scope="col" class="text-end">Attendu</th><th scope="col" class="text-end">Objectif</th><th scope="col" style="width: 26%;">Atteint</th></tr></thead>
                <tbody>
                    @foreach ($byCategory as $row)
                        @php $pct = $row['target'] ? min(100, round($row['cashed'] * 100 / $row['target'])) : null; @endphp
                        <tr>
                            <td><span class="sp-dot" style="background: {{ $row['category']->color }};"></span>{{ $row['category']->name }} <span class="small text-muted">({{ $row['count'] }})</span></td>
                            <td class="text-end fw-semibold text-nowrap">{{ $m($row['cashed']) }}</td>
                            <td class="text-end small text-nowrap">{{ $row['expected'] ? $m($row['expected']) : '–' }}</td>
                            <td class="text-end">
                                @if ($canTarget)
                                    <label class="visually-hidden" for="target-{{ $row['category']->id }}">Objectif {{ $row['category']->name }}</label>
                                    <input type="text" inputmode="decimal" id="target-{{ $row['category']->id }}" name="targets[{{ $row['category']->id }}]" class="form-control form-control-sm text-end d-inline-block" style="width: 7rem;"
                                           value="{{ $row['target'] ? rtrim(rtrim(number_format($row['target'] / 100, 2, ',', ''), '0'), ',') : '' }}" placeholder="—">
                                @else
                                    {{ $row['target'] ? $m($row['target']) : '–' }}
                                @endif
                            </td>
                            <td>
                                @if ($pct !== null)
                                    <div class="progress" style="height: .6rem;" role="progressbar" aria-label="{{ $row['category']->name }} : {{ $pct }} % de l'objectif" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar {{ $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-info' : 'bg-warning') }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <span class="small text-muted">{{ round($row['cashed'] * 100 / $row['target']) }} %</span>
                                @else
                                    <span class="small text-muted">pas d'objectif</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr class="table-light"><td><span class="sp-dot" style="background: #24679a;"></span>Cotisations des adhérents <span class="small text-muted">(automatique)</span></td><td class="text-end fw-semibold text-nowrap">{{ $m($totals['membership']) }}</td><td></td><td></td><td></td></tr>
                </tbody>
                <tfoot><tr><th>Total</th><th class="text-end text-nowrap">{{ $m($totals['cashed'] + $totals['membership']) }}</th><th class="text-end text-nowrap">{{ $m($totals['expected']) }}</th><th class="text-end text-nowrap">{{ $totals['target'] ? $m($totals['target']) : '–' }}</th><th></th></tr></tfoot>
            </table>
            @if ($canTarget)<button class="btn btn-sm btn-outline-primary cd-noprint">Enregistrer les objectifs {{ $season }}</button></form>@else<p class="small text-muted mb-0">Les objectifs sont fixés par le·la président·e, le·la trésorier·e ou l'administrateur.</p>@endif
        </div>
    </div>
    <div class="col-xl-4">
        <div class="cd-card" style="height: auto;">
            <h2>Encaissé par mois</h2>
            <table class="table table-sm mb-0 cd-table">
                <tbody>
                    @forelse ($byMonth as $month => $cents)
                        <tr><td>{{ ucfirst(\Illuminate\Support\Carbon::parse($month . '-01')->locale('fr')->translatedFormat('F Y')) }}</td><td class="text-end fw-semibold">{{ $m($cents) }}</td></tr>
                    @empty
                        <tr><td class="text-muted small">Aucune recette encaissée.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <p class="small text-muted mt-2 mb-0">Hors cotisations des adhérents.</p>
        </div>
    </div>
</div>

@if ($isAdmin)
    <details class="cd-card mt-3 cd-noprint" style="height: auto;">
        <summary class="fw-bold">Réglages (administrateur) : catégories de recettes</summary>
        <div class="mt-3" style="max-width: 40rem;">
            @foreach ($categories as $it)
                <form method="POST" action="{{ route('committee.treasury.receipts.categories.update', $it) }}" class="d-flex gap-1 align-items-center mb-1">
                    @csrf @method('PUT')
                    <label class="visually-hidden" for="cat-{{ $it->id }}">Nom</label>
                    <input id="cat-{{ $it->id }}" name="name" value="{{ $it->name }}" maxlength="80" class="form-control form-control-sm">
                    <input type="color" name="color" value="{{ $it->color }}" class="form-control form-control-color form-control-sm" aria-label="Couleur">
                    <div class="form-check form-switch mb-0 ms-1" title="Active"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($it->is_active) aria-label="Active"></div>
                    <button class="btn btn-sm btn-outline-primary">OK</button>
                    <button form="del-cat-{{ $it->id }}" class="btn btn-sm btn-outline-danger" aria-label="Supprimer {{ $it->name }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
                </form>
                <form id="del-cat-{{ $it->id }}" method="POST" action="{{ route('committee.treasury.receipts.categories.destroy', $it) }}" onsubmit="return confirm('Supprimer ? (désactivée si elle est déjà utilisée)');">@csrf @method('DELETE')</form>
            @endforeach
            <form method="POST" action="{{ route('committee.treasury.receipts.categories.store') }}" class="d-flex gap-1 mt-2">
                @csrf
                <label class="visually-hidden" for="new-cat">Nouvelle catégorie</label>
                <input id="new-cat" name="name" maxlength="80" required class="form-control form-control-sm" placeholder="Ajouter une catégorie…">
                <input type="color" name="color" value="#157a5a" class="form-control form-control-color form-control-sm" aria-label="Couleur">
                <button class="btn btn-sm btn-primary">Ajouter</button>
            </form>
        </div>
    </details>
@endif
@endsection
