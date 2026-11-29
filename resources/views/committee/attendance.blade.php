@extends('layouts.committee')

@section('title', 'Assiduité')

@section('content')
@include('committee._head')

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Taux de présence', 'value' => $data['rate'], 'suffix' => ' %', 'color' => '#7d3c98'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Séances émargées', 'value' => $data['sessions']])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Présences relevées', 'value' => $data['records'], 'color' => '#157a5a'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Créneaux actifs', 'value' => $data['slots'], 'note' => $data['groups']->count() . ' groupes actifs', 'color' => '#efa525'])</div>
</div>

<div class="row g-3">
    <div class="col-lg-6"><div class="cd-card">
        <h2>Taux de présence par groupe</h2>
        @include('committee._bars', ['items' => $data['byGroup']->pluck('rate', 'name'), 'suffix' => ' %', 'color' => '#7d3c98'])
    </div></div>
    <div class="col-lg-6"><div class="cd-card">
        <h2>Taux de présence par mois</h2>
        @include('committee._bars', ['items' => $data['byMonth']->pluck('rate', 'label'), 'suffix' => ' %', 'color' => '#24679a'])
    </div></div>
    <div class="col-lg-6"><div class="cd-card">
        <h2>Présent, absent, excusé</h2>
        @include('committee._bars', ['items' => collect(\App\Models\PresenceRecord::STATUSES)->mapWithKeys(fn ($label, $k) => [$label => $data['byStatus'][$k]]), 'color' => '#157a5a'])
    </div></div>
    <div class="col-lg-6"><div class="cd-card">
        <h2>Nageurs par groupe (aujourd'hui)</h2>
        @include('committee._bars', ['items' => $data['groups']->pluck('swimmers_count', 'name'), 'color' => '#efa525'])
    </div></div>
</div>
@endsection
