@extends('layouts.committee')

@section('title', 'Adhérents et licences')

@section('content')
@include('committee._head')

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Adhérents (hors abandons)', 'value' => $data['total'], 'note' => $data['abandons'] . ' abandon(s)'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Dont mineurs', 'value' => $data['minors'], 'note' => $data['total'] ? round($data['minors'] / $data['total'] * 100) . ' % des adhérents' : null, 'color' => '#efa525'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Ayant un compte sur le site', 'value' => $data['withAccount']['with'], 'note' => $data['withAccount']['rate'] !== null ? $data['withAccount']['rate'] . ' % des adhérents' : null, 'color' => '#24679a'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Dossiers incomplets', 'value' => $data['fileIncomplete'], 'color' => '#b02a37'])</div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6"><div class="cd-card"><h2>Par activité (catégorie d'adhésion)</h2>@include('committee._bars', ['items' => $data['byCategory']])</div></div>
    <div class="col-lg-6"><div class="cd-card">
        <h2>Par sexe et par situation</h2>
        @include('committee._bars', ['items' => $data['bySex'], 'color' => '#7d3c98'])
        <hr>
        @include('committee._bars', ['items' => $data['bySituation'], 'color' => '#157a5a'])
    </div></div>
    <div class="col-lg-6"><div class="cd-card"><h2>Par âge (au 1<sup>er</sup> septembre)</h2>@include('committee._bars', ['items' => $data['byAge'], 'color' => '#efa525'])</div></div>
    <div class="col-lg-6"><div class="cd-card">
        <h2>Par commune</h2>
        <p class="small mb-3">
            <strong>{{ $data['local'] }}</strong> à Bressuire · <strong>{{ $data['outside'] }}</strong> hors Bressuire · {{ $data['citiesCount'] }} commune(s) au total
        </p>
        @include('committee._bars', ['items' => $data['cities'], 'color' => '#24679a'])
        @if ($data['citiesCount'] > $data['cities']->count())<p class="small text-muted mt-2 mb-0">Les {{ $data['cities']->count() }} communes les plus représentées.</p>@endif
    </div></div>
    <div class="col-lg-6"><div class="cd-card"><h2>Avancement des dossiers</h2>@include('committee._bars', ['items' => $data['byStatus']->pluck('count', 'label'), 'color' => '#3d5a6c'])</div></div>
    <div class="col-lg-6"><div class="cd-card">
        <h2>Licences FFN (saison FFN {{ $data['licenses']['ffnSeason'] }})</h2>
        <p class="small mb-3"><strong>{{ $data['licenses']['total'] }}</strong> licencié(s) importé(s) d'extraNat.</p>
        @include('committee._bars', ['items' => $data['licenses']['byType'], 'color' => '#157a5a'])
        @if ($data['licenses']['total'])
            <hr>
            @include('committee._bars', ['items' => $data['licenses']['bySex'], 'color' => '#7d3c98'])
            <hr>
            @include('committee._bars', ['items' => $data['licenses']['byStatus'], 'color' => '#3d5a6c'])
        @endif
    </div></div>
</div>

<div class="cd-card">
    <h2>Évolution d'une saison à l'autre</h2>
    @if ($data['evolution']->isEmpty())
        <p class="text-muted small mb-0">Aucune donnée.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 cd-table">
                <thead><tr><th scope="col">Saison</th><th scope="col" class="text-end">Adhérents</th><th scope="col" class="text-end">Licenciés FFN</th></tr></thead>
                <tbody>
                    @foreach ($data['evolution'] as $s => $row)
                        <tr @if ($s === $season) class="table-primary" @endif>
                            <th scope="row">{{ $s }}</th>
                            <td class="text-end">{{ $row['members'] }}</td>
                            <td class="text-end">{{ $row['licenses'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
