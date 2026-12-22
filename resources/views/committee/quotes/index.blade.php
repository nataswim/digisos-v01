@extends('layouts.committee')

@section('title', 'Trésorerie — Devis')

@section('content')
@php use App\Support\Treasury as T; $m = fn ($c) => T::money($c); @endphp
@include('committee.work._head', ['title' => 'Trésorerie — Devis · saison ' . $season, 'icon' => 'fa-file-signature', 'lead' => 'Chaque membre du comité ajoute les devis reçus ; le bureau (président·e, trésorier·e, adjoint·e) les accepte ou les refuse ; un devis accepté devient une dépense en un clic.'])

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 cd-noprint">
    <a href="{{ route('committee.treasury.quotes.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter un devis</a>
    <a href="{{ route('committee.treasury.quotes.csv', ['saison' => $season]) }}" class="btn btn-sm btn-outline-dark"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>CSV</a>
</div>

@if ($totals['expiring'] || $totals['toConvert'])
    <div class="alert alert-warning" role="status">
        @if ($totals['expiring'])<div><i class="fas fa-clock me-1" aria-hidden="true"></i><strong>{{ $totals['expiring'] }} devis</strong> à décider expirent dans les 15 jours.</div>@endif
        @if ($totals['toConvert'])<div><i class="fas fa-receipt me-1" aria-hidden="true"></i><strong>{{ $totals['toConvert'] }} devis accepté(s)</strong> pas encore transformé(s) en dépense.</div>@endif
    </div>
@endif

<form method="GET" class="cd-card mb-3 cd-noprint" style="height: auto;">
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <div><label for="saison" class="form-label small fw-semibold mb-1">Saison</label>
            <select id="saison" name="saison" class="form-select form-select-sm">@foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>@endforeach</select></div>
        <div><label for="statut" class="form-label small fw-semibold mb-1">Statut</label>
            <select id="statut" name="statut" class="form-select form-select-sm"><option value="">Tous</option>
                @foreach (['a_decider' => 'À décider', 'expire' => 'Expiré', 'accepte' => 'Accepté', 'refuse' => 'Refusé'] as $k => $l)<option value="{{ $k }}" @selected($filters['statut'] === $k)>{{ $l }}</option>@endforeach</select></div>
        <div><label for="categorie" class="form-label small fw-semibold mb-1">Catégorie</label>
            <select id="categorie" name="categorie" class="form-select form-select-sm"><option value="">Toutes</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($filters['categorie'] === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label for="q" class="form-label small fw-semibold mb-1">Rechercher</label>
            <input type="search" id="q" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="Objet, fournisseur, besoin"></div>
        <button class="btn btn-sm btn-primary">Filtrer</button>
        @if (array_filter($filters))<a href="{{ route('committee.treasury.quotes.index', ['saison' => $season]) }}" class="btn btn-sm btn-link">Effacer</a>@endif
    </div>
</form>

<div class="cd-card mb-4" style="height: auto;">
    <h2>{{ $count }} devis</h2>
    @if ($groups->isEmpty())
        <p class="text-muted small mb-0">Aucun devis.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 cd-table">
                <thead><tr><th scope="col">Reçu le</th><th scope="col">Objet · fournisseur</th><th scope="col">Catégorie</th><th scope="col" class="text-end">Montant</th><th scope="col">Validité</th><th scope="col" class="text-center">PDF</th><th scope="col">Statut</th></tr></thead>
                @foreach ($groups as $items)
                    @php $first = $items->sortBy("id")->first(); $min = $items->min('amount_cents'); @endphp
                    <tbody>
                        @if ($first->need)
                            <tr class="table-light">
                                <th colspan="7" scope="rowgroup" class="small">
                                    <i class="fas fa-scale-balanced me-1 text-primary" aria-hidden="true"></i>Besoin : {{ $first->need }} · {{ $items->count() }} devis
                                    <a href="{{ route('committee.treasury.quotes.create', ['besoin' => $first->need]) }}" class="ms-2 fw-normal cd-noprint">+ ajouter un devis à comparer</a>
                                </th>
                            </tr>
                        @endif
                        @foreach ($items->sortBy('amount_cents') as $q)
                            <tr class="{{ in_array($q->status, ['refuse'], true) || $q->is_expired ? 'text-muted' : '' }}">
                                <td class="text-nowrap">{{ $q->date->format('d/m/Y') }}</td>
                                <td><a href="{{ route('committee.treasury.quotes.show', $q) }}" class="fw-semibold">{{ $q->supplier }}</a><span class="d-block small text-muted">{{ $q->label }}</span></td>
                                <td class="small"><span class="sp-dot" style="background: {{ $q->category?->color }};"></span>{{ $q->category?->name }}</td>
                                <td class="text-end fw-bold text-nowrap">{{ $m($q->amount_cents) }}@if ($first->need && $items->count() > 1 && $q->amount_cents === $min)<span class="d-block"><span class="badge text-bg-success">moins cher</span></span>@endif</td>
                                <td class="small text-nowrap {{ $q->is_expired ? 'text-danger' : '' }}">{{ $q->valid_until?->format('d/m/Y') ?? '—' }}</td>
                                <td class="text-center">{!! $q->files_count ? '<i class="fas fa-file-pdf text-danger" aria-hidden="true"></i> ' . $q->files_count : '<span class="badge text-bg-light border">aucun</span>' !!}</td>
                                <td><span class="badge text-bg-{{ $q->status_color }}">{{ $q->status_label }}</span>@if ($q->spending_id)<span class="d-block small text-muted">→ dépense</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
    @endif
</div>

<h2 class="h5 fw-bold mt-2 mb-3">Chiffres de la saison {{ $season }}</h2>
<div class="row g-3 mb-3 tr-kpis">
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'À décider', 'value' => $totals['pending'], 'color' => '#b8860b', 'icon' => 'fa-hourglass-half'])
        <div class="small text-muted mt-1">{{ $m($totals['pendingAmount']) }}</div></div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Expirent dans 15 jours', 'value' => $totals['expiring'], 'color' => '#b02a37', 'icon' => 'fa-clock'])</div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Acceptés', 'value' => $m($totals['accepted']), 'color' => '#157a5a', 'icon' => 'fa-check'])
        <div class="small text-muted mt-1">{{ $totals['toConvert'] }} à transformer en dépense</div></div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Expirés', 'value' => $totals['expired'], 'color' => '#6c757d', 'icon' => 'fa-calendar-xmark'])</div>
</div>
<p class="small text-muted">@if ($canDecide)<i class="fas fa-user-check me-1" aria-hidden="true"></i>Vous pouvez accepter ou refuser les devis.@else<i class="fas fa-user-lock me-1" aria-hidden="true"></i>Les devis sont acceptés ou refusés par le·la président·e, le·la trésorier·e ou l'adjoint·e.@endif</p>
@endsection
