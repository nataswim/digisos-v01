@extends('layouts.committee')

@section('title', 'Sportif')

@section('content')
@include('committee._head')

@php $t = $data['totals']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Compétitions', 'value' => $data['competitions']->count(), 'color' => '#b84d0e'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Nageurs convoqués (différents)', 'value' => $t['swimmers']])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Temps enregistrés', 'value' => $data['performances']['times'], 'note' => $data['performances']['swimmers'] . ' nageur(s)', 'color' => '#157a5a'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Records du club battus', 'value' => $data['clubRecords'], 'note' => $data['ranking'] ? $data['ranking'] . ' nageur(s) au ranking extraNat' : null, 'color' => '#d4a017'])</div>
</div>

<div class="cd-card mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0"><i class="fas fa-trophy text-primary me-2" aria-hidden="true"></i>Compétitions de la saison</h2>
        <a href="{{ route('committee.swimmers', ['saison' => $season]) }}" class="btn btn-danger btn-sm cd-noprint">
            <i class="fas fa-person-swimming me-1" aria-hidden="true"></i>Nageurs par compétition
        </a>
    </div>
    @if ($data['competitions']->isEmpty())
        <p class="text-muted small mb-0">Aucune compétition pour cette saison.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 cd-table">
                <caption class="visually-hidden">Compétitions : date, ville, nombre de nageurs présents, absents et sans réponse</caption>
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Compétition</th>
                        <th scope="col">Ville</th>
                        <th scope="col">Niveau</th>
                        <th scope="col" class="text-end">Convoqués</th>
                        <th scope="col" class="text-end">Présents</th>
                        <th scope="col" class="text-end">Absents</th>
                        <th scope="col" class="text-end">Sans réponse</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data['competitions'] as $c)
                        <tr>
                            <td class="text-nowrap">{{ $c->date_range }}</td>
                            <td>
                                @if ($c->is_published)
                                    <a href="{{ route('competitions.show', $c) }}" target="_blank" rel="noopener">{{ $c->title }}<span class="visually-hidden"> (nouvel onglet)</span></a>
                                @else
                                    {{ $c->title }}
                                @endif
                                @if (in_array($c->state, ['annulee', 'reportee'], true))<span class="badge bg-secondary ms-1">{{ $c->state_label }}</span>@endif
                            </td>
                            <td>{{ $c->city }}</td>
                            <td class="small">{{ $c->level_label }}</td>
                            <td class="text-end">{{ $c->convoques }}</td>
                            <td class="text-end fw-bold cd-ok">{{ $c->presents }}</td>
                            <td class="text-end">{{ $c->absents + $c->forfaits }}@if ($c->forfaits)<span class="small text-muted"> (dont {{ $c->forfaits }} forfait{{ $c->forfaits > 1 ? 's' : '' }})</span>@endif</td>
                            <td class="text-end {{ $c->sans_reponse ? 'fw-bold text-warning-emphasis' : '' }}">{{ $c->sans_reponse }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <th scope="row" colspan="4">Total</th>
                        <td class="text-end">{{ $t['convoques'] }}</td>
                        <td class="text-end cd-ok">{{ $t['presents'] }}</td>
                        <td class="text-end">{{ $t['absents'] + $t['forfaits'] }}</td>
                        <td class="text-end">{{ $t['sans_reponse'] }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="small text-muted mt-2 mb-0">Présents = présence confirmée ; absents = absences excusées et forfaits ; sans réponse = convocation restée en attente.</p>
    @endif
</div>

<div class="row g-3">
    <div class="col-lg-6"><div class="cd-card"><h2>Compétitions par niveau</h2>@include('committee._bars', ['items' => $data['byLevel'], 'color' => '#b84d0e'])</div></div>
    <div class="col-lg-6"><div class="cd-card">
        <h2>Réponses aux convocations</h2>
        @include('committee._bars', ['items' => ['Présents' => $t['presents'], 'Absents' => $t['absents'], 'Forfaits' => $t['forfaits'], 'Sans réponse' => $t['sans_reponse']], 'color' => '#157a5a'])
        @if ($t['convoques'])
            <p class="small text-muted mt-2 mb-0">Taux de réponse : {{ round(($t['convoques'] - $t['sans_reponse']) / $t['convoques'] * 100) }} %.</p>
        @endif
    </div></div>
</div>

{{-- Analyse des performances de la saison (même calcul que la page des coachs ; noms en « Prénom N. ») --}}
@php
    $pk = $perf['kpis']; $pp = $perf['kpisPrevious'];
    $short = fn ($sw) => $sw->first_name . ' ' . mb_strtoupper(mb_substr($sw->last_name, 0, 1)) . '.';
    $pctf = fn ($v) => $v === null ? '—' : ($v > 0 ? '+' : '') . number_format($v, 1, ',', ' ') . ' %';
@endphp
<div class="cd-card mt-3" id="performances">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <h2><i class="fas fa-chart-line text-primary me-2" aria-hidden="true"></i>Performances de la saison</h2>
        <a href="{{ route('committee.performances', ['saison' => $season]) }}" class="btn btn-sm btn-primary cd-noprint">Analyse complète <span aria-hidden="true">→</span></a>
    </div>
    <p class="small text-muted">Compétitions et meetings de la saison. Progression : meilleur temps de la saison comparé à celui de la saison précédente (même épreuve, même bassin).</p>
    <div class="row g-3 mb-3">
        @foreach ([
            ['Nageurs en compétition', $pk['swimmers'], $pp['swimmers'], '#24679a', 'fa-person-swimming'],
            ['Courses', $pk['starts'], $pp['starts'], '#2f80b8', 'fa-stopwatch'],
            ['Records perso', $pk['pbs'], $pp['pbs'], '#157a5a', 'fa-star'],
            ['Ont progressé', $perf['progressed']->count(), null, '#157a5a', 'fa-arrow-trend-up'],
            ['Sans progrès', $perf['notProgressed']->count(), null, '#b02a37', 'fa-arrow-trend-down'],
            ['Records du club', $perf['records']->count(), null, '#d4a106', 'fa-crown'],
        ] as [$label, $value, $before, $color, $icon])
            <div class="col-6 col-md-4 col-xl-2">
                @include('committee._kpi', ['label' => $label, 'value' => $value, 'color' => $color, 'icon' => $icon])
                @if ($before !== null)<div class="small text-muted mt-1">saison précédente : {{ $before }}</div>@endif
            </div>
        @endforeach
    </div>
    <p class="mb-3">Progression moyenne : <strong>{{ $pctf($pk['progress']) }}</strong> · records perso : <strong>{{ $pk['pbPct'] === null ? '—' : number_format($pk['pbPct'], 1, ',', ' ') . ' %' }}</strong> des courses · {{ $pk['meets'] }} compétition(s) et meeting(s) · {{ $pk['dsq'] }} disqualification(s)</p>

    <div class="row g-4">
        <div class="col-lg-6">
            <h3 class="h6 fw-bold">Plus fortes progressions</h3>
            @if ($perf['topGains']->isEmpty())<p class="small text-muted">Aucune.</p>@else
            <table class="table table-sm cd-table mb-0"><tbody>
                @foreach ($perf['topGains']->take(10) as $g)
                    <tr><td>{{ $short($perf['swimmers'][$g['swimmer_id']]) }}</td><td>{{ $g['event'] }} <span class="text-muted small">{{ $g['pool'] }} m</span></td>
                        <td class="text-end cd-ok">−{{ number_format($g['gain'] / 100, 2, ',', ' ') }} s</td><td class="text-end">{{ $pctf($g['pct']) }}</td></tr>
                @endforeach
            </tbody></table>@endif
        </div>
        <div class="col-lg-6">
            <h3 class="h6 fw-bold">Par groupe d'entraînement</h3>
            @if ($perf['groups']->isEmpty())<p class="small text-muted">Aucune course.</p>@else
            <table class="table table-sm cd-table mb-0">
                <thead><tr><th scope="col">Groupe</th><th scope="col" class="text-end">Nageurs</th><th scope="col" class="text-end">Courses</th><th scope="col" class="text-end">% RP</th><th scope="col" class="text-end">Progression</th></tr></thead>
                <tbody>@foreach ($perf['groups'] as $r)
                    <tr><td>{{ $r['group']->name }}</td><td class="text-end">{{ $r['swimmers'] }}</td><td class="text-end">{{ $r['starts'] }}</td>
                        <td class="text-end">{{ $r['pbPct'] === null ? '—' : number_format($r['pbPct'], 0, ',', ' ') . ' %' }}</td><td class="text-end">{{ $pctf($r['progress']) }}</td></tr>
                @endforeach</tbody>
            </table>@endif
        </div>
    </div>
    @if ($perf['records']->isNotEmpty())
        <h3 class="h6 fw-bold mt-3">Records du club battus</h3>
        <ul class="small mb-0">@foreach ($perf['records'] as $r)<li>{{ $r->record_date?->format('d/m/Y') }} · {{ $r->event }} ({{ $r->pool }} m) · {{ \App\Support\SwimTime::format($r->time_cs) }} · {{ $r->swimmers }}</li>@endforeach</ul>
    @endif
</div>

@endsection
