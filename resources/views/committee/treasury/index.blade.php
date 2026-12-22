@extends('layouts.committee')

@section('title', 'Trésorerie — Synthèse')

@section('content')
@php use App\Support\Treasury as T; $m = fn ($c) => T::money($c); @endphp
@include('committee.work._head', ['title' => 'Trésorerie — Synthèse · saison ' . $season, 'icon' => 'fa-scale-balanced', 'lead' => 'Recettes, dépenses, solde et devis de la saison, calculés à partir des pages Dépenses, Recettes et Devis.'])

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3 cd-noprint">
    <form method="GET" class="d-flex gap-2 align-items-end">
        <div><label for="saison" class="form-label small fw-semibold mb-1">Saison</label>
            <select id="saison" name="saison" class="form-select form-select-sm" onchange="this.form.submit()">@foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>@endforeach</select></div>
        <noscript><button class="btn btn-sm btn-outline-primary">Afficher</button></noscript>
    </form>
    <a href="{{ route('committee.treasury.pdf', ['saison' => $season]) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF pour l'assemblée générale</a>
</div>

{{-- Solde --}}
<div class="row g-3 mb-3 tr-kpis">
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Recettes encaissées', 'value' => $m($in['cashed']), 'color' => '#157a5a', 'icon' => 'fa-hand-holding-dollar'])
        <div class="small text-muted mt-1">dont cotisations : {{ $m($in['membership']) }}</div></div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Dépenses payées', 'value' => $m($out['paid']), 'color' => '#b02a37', 'icon' => 'fa-receipt'])
        <div class="small text-muted mt-1">à payer : {{ $m($out['toPay']) }} · à valider : {{ $m($out['toReview']) }}</div></div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Solde réalisé', 'value' => ($balance < 0 ? '−' : '') . $m(abs($balance)), 'color' => $balance < 0 ? '#b02a37' : '#0d47a1', 'icon' => 'fa-scale-balanced'])
        <div class="small text-muted mt-1">encaissé − payé</div></div>
    <div class="col-6 col-lg-3">@include('committee._kpi', ['label' => 'Solde prévisionnel', 'value' => ($forecast < 0 ? '−' : '') . $m(abs($forecast)), 'color' => $forecast < 0 ? '#b02a37' : '#7b1fa2', 'icon' => 'fa-chart-line'])
        <div class="small text-muted mt-1">avec recettes attendues ({{ $m($in['expected']) }}) et dépenses à payer ou à valider</div></div>
</div>

{{-- Alertes --}}
@if ($late->isNotEmpty() || $quotes['expiring'] || $quotes['toConvert']->isNotEmpty())
    <div class="cd-card mb-3" style="height: auto; border-left: 4px solid #b8860b;">
        <h2><i class="fas fa-bell text-warning me-2" aria-hidden="true"></i>À suivre</h2>
        <ul class="small mb-0">
            @foreach ($late as $r)
                <li><a href="{{ route('committee.treasury.receipts.show', $r) }}">{{ $r->label }}</a> : {{ $m($r->amount_cents) }} attendus depuis le {{ $r->date->format('d/m/Y') }}@if ($r->payer) ({{ $r->payer }})@endif</li>
            @endforeach
            @if ($quotes['expiring'])<li><a href="{{ route('committee.treasury.quotes.index', ['saison' => $season, 'statut' => 'a_decider']) }}">{{ $quotes['expiring'] }} devis</a> à décider expirent dans les 15 jours.</li>@endif
            @foreach ($quotes['toConvert'] as $q)
                <li>Devis accepté <a href="{{ route('committee.treasury.quotes.show', $q) }}">{{ $q->supplier }} · {{ $q->label }}</a> ({{ $m($q->amount_cents) }}) : pas encore transformé en dépense.</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-3 mb-3">
    {{-- Budget et objectifs --}}
    <div class="col-lg-6">
        <div class="cd-card" style="height: auto;">
            <h2>Prévu et réalisé</h2>
            @php
                $lines = [
                    ['Recettes (hors cotisations)', $in['cashed'] - $in['membership'], $in['target'], 'objectif', '#157a5a', route('committee.treasury.receipts.index', ['saison' => $season])],
                    ['Dépenses', $out['total'], $out['budget'], 'budget', '#b02a37', route('committee.spending.index', ['saison' => $season])],
                ];
            @endphp
            @foreach ($lines as [$label, $done, $plan, $word, $color, $url])
                <div class="mb-3">
                    <div class="d-flex justify-content-between small"><a href="{{ $url }}" class="fw-semibold">{{ $label }}</a><span>{{ $m($done) }} @if ($plan)/ {{ $m($plan) }} ({{ round($done * 100 / $plan) }} %)@else<span class="text-muted">· pas de {{ $word }}</span>@endif</span></div>
                    @if ($plan)
                        <div class="progress mt-1" style="height: .6rem;" role="progressbar" aria-label="{{ $label }} : {{ round($done * 100 / $plan) }} % du {{ $word }}" aria-valuenow="{{ min(100, round($done * 100 / $plan)) }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: {{ min(100, round($done * 100 / $plan)) }}%; background: {{ $color }};"></div>
                        </div>
                    @endif
                </div>
            @endforeach
            <p class="small text-muted mb-0">Dépenses : non refusées (payées, à payer, à valider). Frais d'engagement en compétition de la saison : {{ $m($competitionFees) }} (détail dans « Nageurs par compétition », à saisir aussi en dépense quand la facture arrive).</p>
        </div>
    </div>
    {{-- Devis --}}
    <div class="col-lg-6">
        <div class="cd-card" style="height: auto;">
            <h2>Devis à décider ({{ $quotes['pending']->count() }} · {{ $m($quotes['pendingAmount']) }})</h2>
            @forelse ($quotes['pending']->take(6) as $q)
                <div class="d-flex justify-content-between border-bottom py-1 small">
                    <a href="{{ route('committee.treasury.quotes.show', $q) }}">{{ $q->supplier }} · {{ \Illuminate\Support\Str::limit($q->label, 40) }}</a>
                    <span class="text-nowrap">{{ $m($q->amount_cents) }}@if ($q->valid_until)<span class="text-muted"> · jusqu'au {{ $q->valid_until->format('d/m') }}</span>@endif</span>
                </div>
            @empty
                <p class="small text-muted mb-0">Aucun devis en attente.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Par mois --}}
<div class="cd-card mb-3" style="height: auto;">
    <h2>Par mois <span class="small fw-normal text-muted">(recettes saisies et dépenses, à leur date ; hors cotisations)</span></h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 cd-table">
            <thead><tr><th scope="col">Mois</th><th scope="col" class="text-end">Recettes</th><th scope="col" class="text-end">Dépenses</th><th scope="col" style="width: 40%;"><span class="visually-hidden">Graphique</span></th></tr></thead>
            <tbody>
                @foreach ($months as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td class="text-end text-success">{{ $row['in'] ? $m($row['in']) : '–' }}</td>
                        <td class="text-end text-danger">{{ $row['out'] ? $m($row['out']) : '–' }}</td>
                        <td aria-hidden="true">
                            <div style="height: .4rem; width: {{ round($row['in'] * 100 / $monthMax) }}%; background: #157a5a; border-radius: 2px;"></div>
                            <div style="height: .4rem; width: {{ round($row['out'] * 100 / $monthMax) }}%; background: #b02a37; border-radius: 2px; margin-top: 2px;"></div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Répartition --}}
<div class="row g-3 mb-3">
    @foreach ([['Recettes par catégorie (encaissées et attendues)', $receiptsByCategory, 'Aucune recette.'], ['Dépenses par catégorie', $spendingsByCategory, 'Aucune dépense.']] as [$titre, $rows, $vide])
        @php $tot = max(1, $rows->sum('total')); @endphp
        <div class="col-lg-6">
            <div class="cd-card" style="height: auto;">
                <h2>{{ $titre }}</h2>
                @forelse ($rows as $r)
                    <div class="d-flex justify-content-between small"><span><span class="sp-dot" style="background: {{ $r['color'] }};"></span>{{ $r['name'] }}</span><span class="fw-semibold">{{ $m($r['total']) }} <span class="text-muted fw-normal">· {{ round($r['total'] * 100 / $tot) }} %</span></span></div>
                    <div class="progress mb-2" style="height: .35rem;" aria-hidden="true"><div class="progress-bar" style="width: {{ round($r['total'] * 100 / $tot) }}%; background: {{ $r['color'] }};"></div></div>
                @empty
                    <p class="small text-muted mb-0">{{ $vide }}</p>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
<p class="small text-muted"><i class="fas fa-shield-halved me-1" aria-hidden="true"></i>Les cotisations des adhérents sont un seul total (règlements encaissés des adhésions de la saison) : aucun nom ni montant individuel.</p>
@endsection
