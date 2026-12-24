@extends('layouts.public')

@section('title', 'Records du club battus — saison ' . $season)
@section('meta_description', 'Les records du Cercle des Nageurs du Bocage Bressuirais battus pendant la saison ' . $season . ' : nouveaux temps, nageurs, date, lieu et ancien record.')

@section('content')
@php use App\Models\SwimRecord as R; $isCurrent = $season === $current; @endphp

<x-public.hero
    class="cd-hero"
    :video="false"
    :title="$isCurrent ? 'Records battus cette saison' : 'Records battus en ' . $season"
    eyebrow="Records du club · saison {{ $season }}"
    icon="fa-bolt"
    lead="Chaque nouveau record du CNBB de la saison, avec le record qu'il a effacé.">
    <a href="{{ route('records.index') }}" class="btn btn-outline-light"><i class="fas fa-medal me-1" aria-hidden="true"></i>Tous les records</a>
</x-public.hero>

<section class="py-4 py-lg-5 bg-light cd-data">
    <div class="container-lg">

        {{-- Chiffres de la saison --}}
        <div class="rb-summary mb-4">
            <div class="rb-kpi"><strong>{{ $stats['total'] }}</strong><span>record{{ $stats['total'] > 1 ? 's' : '' }} établi{{ $stats['total'] > 1 ? 's' : '' }}</span></div>
            <div class="rb-kpi"><strong>{{ $stats['beaten'] }}</strong><span>record{{ $stats['beaten'] > 1 ? 's' : '' }} battu{{ $stats['beaten'] > 1 ? 's' : '' }}</span></div>
            <div class="rb-kpi"><strong>{{ $stats['new'] }}</strong><span>nouveau{{ $stats['new'] > 1 ? 'x' : '' }} record{{ $stats['new'] > 1 ? 's' : '' }}</span></div>
            <div class="rb-kpi"><strong>{{ $stats['F'] }} · {{ $stats['M'] }}</strong><span>Dames · Messieurs</span></div>
            <div class="rb-kpi"><strong>{{ $stats['swimmers'] }}</strong><span>nageur{{ $stats['swimmers'] > 1 ? 's' : '' }} concerné{{ $stats['swimmers'] > 1 ? 's' : '' }}</span></div>
        </div>

        {{-- Choix : sexe (onglets), bassin, saison --}}
        @php $q = fn ($extra) => array_filter(array_merge(['saison' => $isCurrent ? null : $season, 'bassin' => $pool, 'sexe' => $sex], $extra), fn ($v) => $v !== null && $v !== ''); @endphp
        <nav class="ea-tabs" aria-label="Dames, Messieurs ou Mixtes">
            <a href="{{ route('records.beaten', $q(['sexe' => null])) }}" class="ea-tab {{ ! $sex ? 'is-active' : '' }}" @if (! $sex) aria-current="page" @endif>Tous</a>
            @foreach (R::SEXES as $k => $label)
                <a href="{{ route('records.beaten', $q(['sexe' => $k])) }}" class="ea-tab {{ $sex === $k ? 'is-active' : '' }}" @if ($sex === $k) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="d-flex flex-wrap gap-3 align-items-end mb-4">
            <div class="rk-chips" role="group" aria-label="Bassin">
                <a href="{{ route('records.beaten', $q(['bassin' => null])) }}" class="rk-chip {{ ! $pool ? 'is-active' : '' }}">Tous les bassins</a>
                @foreach (R::POOLS as $p => $label)
                    <a href="{{ route('records.beaten', $q(['bassin' => $p])) }}" class="rk-chip {{ $pool === $p ? 'is-active' : '' }}">{{ $p }} m</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('records.beaten') }}" class="ms-auto d-flex gap-2 align-items-end">
                @if ($pool)<input type="hidden" name="bassin" value="{{ $pool }}">@endif
                @if ($sex)<input type="hidden" name="sexe" value="{{ $sex }}">@endif
                <div>
                    <label for="saison" class="form-label small fw-bold mb-1">Saison</label>
                    <select id="saison" name="saison" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($seasons as $s)<option value="{{ $s }}" @selected($s === $season)>{{ $s }}{{ $s === $current ? ' (en cours)' : '' }}</option>@endforeach
                    </select>
                </div>
                <noscript><button class="btn btn-sm btn-dark">Afficher</button></noscript>
            </form>
        </div>

        @if ($events->isEmpty())
            <div class="bg-white border p-5 text-center text-muted">
                <i class="fas fa-stopwatch fa-2x mb-3" aria-hidden="true"></i>
                <p class="mb-0">Aucun record du club {{ $isCurrent ? 'battu pour l\'instant cette saison' : 'établi pendant la saison ' . $season }}{{ $pool ? ' en ' . $pool . ' m' : '' }}.</p>
            </div>
        @else
            <div class="ea-table-wrapper table-responsive">
                <table class="table align-middle mb-3">
                    <caption class="visually-hidden">Records du club établis pendant la saison {{ $season }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Épreuve</th>
                            <th scope="col">Catégorie</th>
                            <th scope="col">Nouveau temps</th>
                            <th scope="col">Nageur</th>
                            <th scope="col">Lieu</th>
                            <th scope="col">Ancien record</th>
                            <th scope="col">Gain</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($events as $e)
                            @php $r = $e['record']; @endphp
                            <tr>
                                <td class="text-nowrap">{{ $e['date']?->format('d/m/Y') ?? 'Saison ' . $e['season'] }}</td>
                                <th scope="row" class="text-nowrap">{{ $r->event }} <span class="fw-normal text-muted">· {{ R::SEXES[$r->sex] ?? '' }} · {{ $r->pool }} m</span></th>
                                <td class="text-nowrap">{{ R::CATEGORIES[$r->category] ?? $r->category }}</td>
                                <td class="ea-time">{{ R::formatTime($e['time_cs']) }}
                                    @if ($e['previous'])<span class="rb-badge rb-badge--battu ms-1">Battu</span>@else<span class="rb-badge rb-badge--nouveau ms-1">Nouveau</span>@endif
                                    @if ($e['superseded'])<span class="d-block small fw-normal text-muted">amélioré depuis</span>@endif
                                </td>
                                <td class="ea-name">@foreach ($e['swimmers'] as $n)<span class="d-block">@include('public.records._name', ['name' => $n])</span>@endforeach</td>
                                <td>{{ $e['location'] ?: '—' }}</td>
                                <td>
                                    @if ($e['previous'])
                                        <span class="rb-old">{{ R::formatTime($e['previous']['time_cs']) }}</span>
                                        <span class="d-block small text-muted">{{ implode(', ', $e['previous']['swimmers']) }}@if ($e['previous']['season']) · {{ $e['previous']['date']?->format('d/m/Y') ?? 'saison ' . $e['previous']['season'] }}@endif</span>
                                    @else
                                        <span class="text-muted small">Pas de record avant</span>
                                    @endif
                                </td>
                                <td class="rb-gain">{{ $e['gain'] !== null ? R::formatGap(-$e['gain']) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Téléphone : une carte par record --}}
            <div class="ea-cards">
                @foreach ($events as $e)
                    @php $r = $e['record']; @endphp
                    <div class="ea-card">
                        <div class="d-flex justify-content-between gap-2">
                            <strong>{{ $r->event }} · {{ R::SEXES[$r->sex] ?? '' }} · {{ $r->pool }} m</strong>
                            @if ($e['previous'])<span class="rb-badge rb-badge--battu">Battu</span>@else<span class="rb-badge rb-badge--nouveau">Nouveau</span>@endif
                        </div>
                        <div class="small text-muted">{{ R::CATEGORIES[$r->category] ?? $r->category }}</div>
                        <div><span class="ea-time">{{ R::formatTime($e['time_cs']) }}</span>@if ($e['gain'] !== null) <span class="rb-gain ms-1">{{ R::formatGap(-$e['gain']) }}</span>@endif</div>
                        <div class="ea-name">@foreach ($e['swimmers'] as $n)@include('public.records._name', ['name' => $n])@if (! $loop->last), @endif @endforeach</div>
                        <div class="small text-muted"><i class="fas fa-calendar me-1" aria-hidden="true"></i>{{ $e['date']?->format('d/m/Y') ?? 'Saison ' . $e['season'] }}@if ($e['location']) · <i class="fas fa-location-dot mx-1" aria-hidden="true"></i>{{ $e['location'] }}@endif</div>
                        @if ($e['previous'])<div class="small">Ancien record : <span class="rb-old">{{ R::formatTime($e['previous']['time_cs']) }}</span> {{ implode(', ', $e['previous']['swimmers']) }}</div>@endif
                    </div>
                @endforeach
            </div>
        @endif

        <p class="small text-muted mt-3 mb-0">
            Saison sportive FFN : du 16 septembre au 15 septembre. Records du club par catégorie d'âge et toutes catégories : une même course peut battre plusieurs records.
            « Amélioré depuis » : record battu une nouvelle fois plus tard dans la saison.
        </p>
    </div>
</section>
@endsection

@push('styles')
@include('partials.club-data-styles')
@include('club-rankings._styles')
@endpush
