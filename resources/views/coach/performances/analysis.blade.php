@extends('layouts.coach')

@section('title', 'Analyse de la saison ' . $season)

@section('content')
@php
    use App\Support\SwimTime as T;
    $sec = fn (int $cs) => number_format(abs($cs) / 100, 2, ',', ' ') . ' s';
    $pct = fn (?float $p) => $p === null ? '—' : ($p > 0 ? '+' : '') . number_format($p, 1, ',', ' ') . ' %';
    $name = fn ($s) => $s->first_name . ' ' . mb_strtoupper($s->last_name);
    $link = fn ($s) => '<a href="' . e(route('coach.performances.swimmer', $s)) . '">' . e($s->first_name . ' ' . mb_strtoupper($s->last_name)) . '</a>';
    $q = array_filter($filters + ['saison' => $season]);
    $diff = function ($now, $before, bool $percent = false) {
        if ($now === null || $before === null) return '';
        $d = round($now - $before, 1);
        if ($d == 0) return '<span class="text-muted">=</span>';
        return '<span class="' . ($d > 0 ? 'text-success' : 'text-danger') . '">' . ($d > 0 ? '+' : '−') . number_format(abs($d), $percent ? 1 : 0, ',', ' ') . ($percent ? ' pt' : '') . '</span>';
    };
    $sections = ['progres' => 'Ont progressé', 'stagnation' => 'Sans progrès', 'activite' => 'Compétitions et épreuves', 'top' => 'Top des progressions',
        'polyvalence' => 'Polyvalence', 'qualifs' => 'Qualifications', 'records' => 'Records du club', 'groupes' => 'Par groupe'];
@endphp
<div class="container-lg pa">
    <h1 class="h3 fw-bold mb-1">Analyse de la saison {{ $season }}</h1>
    <p class="text-muted">Compétitions et meetings de la saison (pas les contre-la-montre). Progression : meilleur temps de la saison comparé au meilleur temps de la saison {{ $previousSeason }}, même épreuve et même bassin.</p>
    @include('coach.performances._nav')

    <form method="GET" class="card border-0 shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap gap-2 align-items-end">
            <div><label for="saison" class="form-label small mb-1">Saison</label>
                <select id="saison" name="saison" class="form-select">@foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}</option>@endforeach</select></div>
            <div><label for="groupe" class="form-label small mb-1">Groupe</label>
                <select id="groupe" name="groupe" class="form-select"><option value="">Tous</option>@foreach ($groupes as $g)<option value="{{ $g->id }}" @selected($filters['groupe'] === $g->id)>{{ $g->name }}</option>@endforeach</select></div>
            <div><label for="sexe" class="form-label small mb-1">Sexe</label>
                <select id="sexe" name="sexe" class="form-select"><option value="">Tous</option><option value="F" @selected($filters['sexe'] === 'F')>Filles / femmes</option><option value="M" @selected($filters['sexe'] === 'M')>Garçons / hommes</option></select></div>
            <div><label for="annee" class="form-label small mb-1">Année de naissance</label>
                <select id="annee" name="annee" class="form-select"><option value="">Toutes</option>@foreach ($years as $y)<option value="{{ $y }}" @selected($filters['annee'] === (int) $y)>{{ $y }}</option>@endforeach</select></div>
            <div><label for="bassin" class="form-label small mb-1">Bassin</label>
                <select id="bassin" name="bassin" class="form-select"><option value="">25 et 50 m</option><option value="25" @selected($filters['bassin'] === 25)>25 m</option><option value="50" @selected($filters['bassin'] === 50)>50 m</option></select></div>
            <button class="btn btn-primary">Afficher</button>
            @if (array_filter($filters))<a href="{{ route('coach.performances.analysis', ['saison' => $season]) }}" class="btn btn-link">Effacer</a>@endif
        </div>
    </form>

    <nav class="pa-toc mb-4" aria-label="Rubriques de l'analyse">
        @foreach ($sections as $id => $label)<a href="#{{ $id }}">{{ $label }}</a>@endforeach
    </nav>

    {{-- Chiffres clés --}}
    <div class="row g-3 mb-4">
        @foreach ([
            ['Nageurs en compétition', 'swimmers', false],
            ['Compétitions et meetings', 'meets', false],
            ['Courses', 'starts', false],
            ['Records perso', 'pbs', false],
            ['% de records perso', 'pbPct', true],
            ['Disqualifications', 'dsq', false],
        ] as [$label, $k, $isPct])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="pa-kpi">
                    <span class="pa-kpi__label">{{ $label }}</span>
                    <strong>{{ $kpis[$k] === null ? '—' : ($isPct ? number_format($kpis[$k], 1, ',', ' ') . ' %' : $kpis[$k]) }}</strong>
                    <span class="small">{!! $diff($kpis[$k], $kpisPrevious[$k], $isPct) !!} <span class="text-muted">vs {{ $previousSeason }}</span></span>
                </div>
            </div>
        @endforeach
    </div>
    <p class="mb-4">Progression moyenne (épreuves nagées les deux saisons) : <strong class="{{ ($kpis['progress'] ?? 0) > 0 ? 'text-success' : '' }}">{{ $pct($kpis['progress']) }}</strong>
        <span class="text-muted small">(saison précédente : {{ $pct($kpisPrevious['progress']) }})</span></p>

    {{-- 1. Ont progressé --}}
    <section id="progres" class="pa-card">
        <h2><i class="fas fa-arrow-trend-up text-success me-2" aria-hidden="true"></i>Nageurs qui ont progressé <span class="pa-count">{{ $progressed->count() }}</span></h2>
        @if ($progressed->isEmpty())<p class="text-muted mb-0">Aucun nageur n'a encore battu un temps de la saison {{ $previousSeason }}.</p>@else
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th scope="col">Nageur</th><th scope="col" class="text-center">Épreuves améliorées</th><th scope="col" class="text-end">Progression moyenne</th><th scope="col">Meilleur gain</th></tr></thead>
            <tbody>@foreach ($progressed as $r)
                <tr><td>{!! $link($r['swimmer']) !!}</td>
                    <td class="text-center"><strong>{{ $r['improved'] }}</strong> / {{ $r['compared'] }}</td>
                    <td class="text-end">{{ $pct($r['avg']) }}</td>
                    <td>{{ $r['top']['event'] }} ({{ $r['top']['pool'] }} m) : <strong class="text-success">−{{ $sec($r['top']['gain']) }}</strong> <span class="text-muted small">{{ T::format($r['top']['previous']) }} → {{ T::format($r['top']['best']) }}</span></td></tr>
            @endforeach</tbody>
        </table></div>@endif
    </section>

    {{-- 2. Sans progrès + sans course --}}
    <section id="stagnation" class="pa-card">
        <h2><i class="fas fa-arrow-trend-down text-danger me-2" aria-hidden="true"></i>Nageurs sans progrès cette saison <span class="pa-count">{{ $notProgressed->count() }}</span></h2>
        <p class="small text-muted">Ils ont nagé cette saison des épreuves déjà nagées en {{ $previousSeason }}, sans battre leur meilleur temps.</p>
        @if ($notProgressed->isEmpty())<p class="text-muted">Aucun.</p>@else
        <div class="table-responsive"><table class="table table-sm align-middle">
            <thead><tr><th scope="col">Nageur</th><th scope="col">Écart avec le meilleur temps {{ $previousSeason }}</th><th scope="col">Dernière course</th></tr></thead>
            <tbody>@foreach ($notProgressed as $r)
                <tr><td>{!! $link($r['swimmer']) !!}</td>
                    <td class="small">{!! $r['rows']->map(fn ($c) => e($c['event'] . ' (' . $c['pool'] . ' m)') . ' : <span class="text-danger">' . ($c['gain'] < 0 ? '+' . $sec($c['gain']) : '=') . '</span>')->implode(' · ') !!}</td>
                    <td class="small text-nowrap">{{ $r['last']?->format('d/m/Y') }}</td></tr>
            @endforeach</tbody>
        </table></div>@endif
        <details class="mt-2" @if ($inactive->isNotEmpty() && $inactive->count() <= 10) open @endif>
            <summary class="fw-semibold">Sans aucune course cette saison (en compétition en {{ $previousSeason }}) : {{ $inactive->count() }}</summary>
            <ul class="pa-inline mt-2 mb-0">@forelse ($inactive as $r)<li>{!! $link($r['swimmer']) !!} <span class="text-muted small">dernière course le {{ \Illuminate\Support\Carbon::parse($r['last'])->format('d/m/Y') }}</span></li>@empty<li class="text-muted">Aucun.</li>@endforelse</ul>
        </details>
    </section>

    {{-- 3 et 4. Activité --}}
    <section id="activite" class="row g-4 mb-4">
        <div class="col-lg-6"><div class="pa-card h-100 mb-0">
            <h2><i class="fas fa-trophy text-warning me-2" aria-hidden="true"></i>Le plus de compétitions</h2>
            @include('coach.performances._analysis-top', ['rows' => $mostMeets, 'cols' => [['Compétitions', 'meets', true], ['Courses', 'starts', false]], 'link' => $link])
        </div></div>
        <div class="col-lg-6"><div class="pa-card h-100 mb-0">
            <h2><i class="fas fa-person-swimming text-primary me-2" aria-hidden="true"></i>Le plus d'épreuves nagées</h2>
            @include('coach.performances._analysis-top', ['rows' => $mostEvents, 'cols' => [['Courses', 'starts', true], ['Épreuves différentes', 'events', false], ['Records perso', 'pbs', false]], 'link' => $link])
        </div></div>
    </section>

    {{-- 5. Top des progressions --}}
    <section id="top" class="pa-card">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-2">
            <h2 class="mb-0"><i class="fas fa-bolt text-warning me-2" aria-hidden="true"></i>Top des progressions</h2>
            <form method="GET" action="#top" class="d-flex gap-2 align-items-end">
                @foreach ($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <div><label for="epreuve" class="form-label small mb-1">Épreuve</label>
                    <select id="epreuve" name="epreuve" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Toutes</option>@foreach ($events as $e)<option value="{{ $e }}" @selected($event === $e)>{{ $e }}</option>@endforeach</select></div>
                <noscript><button class="btn btn-sm btn-primary">OK</button></noscript>
            </form>
        </div>
        @php $gains = $topGains->when($event, fn ($c) => $c->where('event', $event))->values(); @endphp
        @if ($gains->isEmpty())<p class="text-muted mb-0">Aucune progression.</p>@else
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th scope="col">#</th><th scope="col">Nageur</th><th scope="col">Épreuve</th><th scope="col">{{ $previousSeason }}</th><th scope="col">{{ $season }}</th><th scope="col" class="text-end">Gain</th><th scope="col" class="text-end">%</th></tr></thead>
            <tbody>@foreach ($gains->take(30) as $i => $g)
                <tr><td class="text-muted">{{ $i + 1 }}</td><td>{!! $link($swimmers[$g['swimmer_id']]) !!}</td><td>{{ $g['event'] }} <span class="text-muted small">{{ $g['pool'] }} m</span></td>
                    <td>{{ T::format($g['previous']) }}</td><td class="fw-semibold">{{ T::format($g['best']) }}</td>
                    <td class="text-end text-success fw-semibold">−{{ $sec($g['gain']) }}</td><td class="text-end">{{ $pct($g['pct']) }}</td></tr>
            @endforeach</tbody>
        </table></div>
        @if ($gains->count() > 30)<p class="small text-muted mt-2 mb-0">30 premières sur {{ $gains->count() }} : choisissez une épreuve pour affiner.</p>@endif
        @endif
    </section>

    {{-- 6. Polyvalence --}}
    <section id="polyvalence" class="pa-card">
        <h2><i class="fas fa-shapes text-primary me-2" aria-hidden="true"></i>Polyvalence : courses par nage</h2>
        @if ($versatility->isEmpty())<p class="text-muted mb-0">Aucune course.</p>@else
        <div class="table-responsive"><table class="table table-sm align-middle text-center mb-0 pa-grid">
            <thead><tr><th scope="col" class="text-start">Nageur</th>@foreach (\App\Services\PerformanceSeasonAnalysis::STROKES as $st)<th scope="col">{{ $st }}</th>@endforeach<th scope="col">Nages</th></tr></thead>
            <tbody>@foreach ($versatility as $r)
                <tr><td class="text-start">{!! $link($r['swimmer']) !!}</td>
                    @foreach ($r['counts'] as $st => $n)<td class="{{ $n ? 'pa-on' : 'pa-off' }}">{!! $n ?: '<span class="visually-hidden">aucune</span>·' !!}</td>@endforeach
                    <td><strong>{{ $r['strokes'] }}</strong>/5 @if ($r['strokes'] === 1)<span class="badge bg-light text-dark border">spécialiste</span>@elseif ($r['strokes'] === 5)<span class="badge bg-success">complet</span>@endif</td></tr>
            @endforeach</tbody>
        </table></div>@endif
    </section>

    {{-- 7. Qualifications --}}
    <section id="qualifs" class="pa-card">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-2">
            <h2 class="mb-0"><i class="fas fa-flag-checkered text-success me-2" aria-hidden="true"></i>Qualifiés et proches d'une qualification</h2>
            @if ($grids->isNotEmpty())
            <form method="GET" action="#qualifs" class="d-flex flex-wrap gap-2 align-items-end">
                @foreach ($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <div><label for="grille" class="form-label small mb-1">Grille</label>
                    <select id="grille" name="grille" class="form-select form-select-sm">@foreach ($grids as $g)<option value="{{ $g->id }}" @selected($grid?->id === $g->id)>{{ $g->name }}</option>@endforeach</select></div>
                <div><label for="seuil" class="form-label small mb-1">Proche à moins de</label>
                    <div class="input-group input-group-sm" style="width: 7rem;"><input id="seuil" name="seuil" inputmode="decimal" class="form-control" value="{{ rtrim(rtrim(number_format($seuil, 1, ',', ''), '0'), ',') }}"><span class="input-group-text">%</span></div></div>
                <button class="btn btn-sm btn-primary">OK</button>
            </form>
            @endif
        </div>
        @if (! $grid)<p class="text-muted mb-0">Aucune grille de qualification enregistrée.</p>
        @elseif ($qualif->isEmpty())<p class="text-muted mb-0">Personne n'est qualifié ni à moins de {{ $seuil }} % sur « {{ $grid->name }} ».</p>
        @else
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th scope="col">Nageur</th><th scope="col">Catégorie</th><th scope="col">Qualifié(e)</th><th scope="col">Proche (écart)</th></tr></thead>
            <tbody>@foreach ($qualif as $l)
                <tr><td>{!! $link($l['swimmer']) !!}</td><td class="small">{{ $l['category']->label ?? '' }}</td>
                    <td class="small">{!! $l['qualifiedRows']->map(fn ($r) => '<span class="badge bg-success">' . e($r['event'] . ' ' . $r['pool'] . ' m') . '</span>')->implode(' ') ?: '—' !!}</td>
                    <td class="small">{!! $l['nearRows']->map(fn ($r) => '<span class="badge bg-warning text-dark">' . e($r['event'] . ' ' . $r['pool'] . ' m') . ' +' . number_format($r['pct'], 1, ',', '') . ' %</span>')->implode(' ') ?: '—' !!}</td></tr>
            @endforeach</tbody>
        </table></div>
        <p class="small text-muted mt-2 mb-0">Meilleurs temps sur la période de la grille. Détail : <a href="{{ route('coach.qualifications.show', $grid->id) }}">page Qualifiés</a>.</p>
        @endif
    </section>

    {{-- 8. Records du club --}}
    <section id="records" class="pa-card">
        <h2><i class="fas fa-crown text-warning me-2" aria-hidden="true"></i>Records du club battus cette saison <span class="pa-count">{{ $records->count() }}</span></h2>
        @if ($records->isEmpty())<p class="text-muted mb-0">Aucun record du club daté de cette saison.</p>@else
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th scope="col">Date</th><th scope="col">Épreuve</th><th scope="col">Catégorie</th><th scope="col">Temps</th><th scope="col">Nageur(s)</th><th scope="col">Compétition</th></tr></thead>
            <tbody>@foreach ($records as $r)
                <tr><td class="text-nowrap">{{ $r->record_date?->format('d/m/Y') }}</td><td>{{ $r->event }} <span class="text-muted small">{{ $r->pool }} m · {{ \App\Models\SwimRecord::SEXES[$r->sex] ?? $r->sex }}</span></td>
                    <td class="small">{{ \App\Models\SwimRecord::CATEGORIES[$r->category] ?? $r->category }}</td><td class="fw-semibold">{{ T::format($r->time_cs) }}</td><td>{{ $r->swimmers }}</td><td class="small">{{ $r->competition }}</td></tr>
            @endforeach</tbody>
        </table></div>@endif
    </section>

    {{-- 9. Par groupe --}}
    <section id="groupes" class="pa-card">
        <h2><i class="fas fa-users text-primary me-2" aria-hidden="true"></i>Par groupe d'entraînement</h2>
        @if ($groups->isEmpty())<p class="text-muted mb-0">Aucune course.</p>@else
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th scope="col">Groupe</th><th scope="col" class="text-end">Nageurs en compétition</th><th scope="col" class="text-end">Courses</th><th scope="col" class="text-end">% records perso</th><th scope="col" class="text-end">Progression moyenne</th></tr></thead>
            <tbody>@foreach ($groups as $r)
                <tr><td>{{ $r['group']->name }}</td><td class="text-end">{{ $r['swimmers'] }} <span class="text-muted small">/ {{ $r['members'] }}</span></td><td class="text-end">{{ $r['starts'] }}</td>
                    <td class="text-end">{{ $r['pbPct'] === null ? '—' : number_format($r['pbPct'], 1, ',', ' ') . ' %' }}</td><td class="text-end {{ ($r['progress'] ?? 0) > 0 ? 'text-success' : '' }}">{{ $pct($r['progress']) }}</td></tr>
            @endforeach</tbody>
        </table></div>
        <p class="small text-muted mt-2 mb-0">Un nageur inscrit dans deux groupes compte dans les deux.</p>@endif
    </section>
</div>
@endsection

@push('styles')
<style>
    .pa-toc { display: flex; flex-wrap: wrap; gap: .4rem; }
    .pa-toc a { padding: .3rem .75rem; border-radius: 2rem; background: #eef2f7; color: #1c2111; font-size: .88rem; font-weight: 600; text-decoration: none; }
    .pa-toc a:hover, .pa-toc a:focus-visible { background: #000; color: #fff; }
    .pa-kpi { background: #fff; border-radius: .8rem; padding: .8rem .9rem; box-shadow: 0 .3rem 1rem rgb(0 0 0 / 6%); height: 100%; display: flex; flex-direction: column; gap: .15rem; border-top: 4px solid #24679a; }
    .pa-kpi__label { font-size: .8rem; color: #5f6b73; }
    .pa-kpi strong { font-size: 1.6rem; line-height: 1.1; }
    .pa-card { background: #fff; border-radius: 1rem; padding: 1.2rem 1.3rem; box-shadow: 0 .3rem 1rem rgb(0 0 0 / 6%); margin-bottom: 1.5rem; scroll-margin-top: 1rem; }
    .pa-card h2 { font-size: 1.1rem; font-weight: 800; margin-bottom: .8rem; }
    .pa-count { display: inline-block; min-width: 1.8rem; padding: .05rem .5rem; border-radius: 1rem; background: #eef2f7; font-size: .85rem; text-align: center; }
    .pa-inline { list-style: none; padding: 0; display: flex; flex-wrap: wrap; gap: .3rem 1.2rem; }
    .pa-grid td.pa-on { background: #d1f0df; font-weight: 700; }
    .pa-grid td.pa-off { color: #b0b7bd; }
</style>
@endpush
