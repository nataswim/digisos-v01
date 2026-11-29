@extends('layouts.committee')

@section('title', 'Vie du club et site')

@section('content')
@include('committee._head')

@php $a = $data['accounts']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Comptes du site', 'value' => $a['total'], 'note' => $a['created'] . ' créé(s) pendant la saison'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Adhérents ayant un compte', 'value' => $a['membersWithAccount']['with'], 'note' => 'sur ' . $a['membersWithAccount']['total'] . ' adhérents' . ($a['membersWithAccount']['rate'] !== null ? ' (' . $a['membersWithAccount']['rate'] . ' %)' : ''), 'color' => '#24679a'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Messages aux familles', 'value' => $data['messages']['announcements'], 'note' => $data['messages']['recipients'] . ' destinataire(s) · ' . $data['messages']['conversations'] . ' conversation(s)', 'color' => '#157a5a'])</div>
    <div class="col-sm-6 col-xl-3">@include('committee._kpi', ['label' => 'Documents téléchargés', 'value' => $data['downloads'], 'color' => '#efa525'])</div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6"><div class="cd-card"><h2>Contenus en ligne sur le site (total)</h2>@include('committee._bars', ['items' => $data['content'], 'color' => '#24679a'])</div></div>
    <div class="col-lg-6"><div class="cd-card"><h2>Publiés pendant la saison</h2>@include('committee._bars', ['items' => $data['published'], 'color' => '#157a5a'])</div></div>
    <div class="col-lg-6"><div class="cd-card"><h2>Comptes du site par rôle</h2>@include('committee._bars', ['items' => $a['byRole'], 'color' => '#7d3c98'])</div></div>
    <div class="col-lg-6"><div class="cd-card"><h2>Partenaires actifs</h2>@include('committee._bars', ['items' => $data['partners'], 'color' => '#b84d0e'])</div></div>
</div>

<div class="cd-card">
    <h2><i class="fas fa-arrow-up-right-from-square text-primary me-2" aria-hidden="true"></i>Les modules du site public</h2>
    @include('committee._modules')
</div>
@endsection
