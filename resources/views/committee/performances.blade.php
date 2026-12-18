@extends('layouts.committee')

@section('title', 'Analyse des performances')

@section('content')
@include('committee._head')

<p class="text-muted small mb-3">
    Même analyse que l'espace coachs. Compétitions et meetings de la saison (pas les contre-la-montre) ; progression : meilleur temps de la saison
    comparé au meilleur temps de la saison {{ $previousSeason }}, même épreuve et même bassin. Chaque nom ouvre la fiche publique du nageur
    (ranking du club) quand elle existe.
</p>

@include('coach.performances._analysis-content', [
    'formRoute' => 'committee.performances',
    'context' => 'committee',
    'link' => fn ($s) => isset($profiles[$s->id])
        ? '<a href="' . e($profiles[$s->id]) . '" target="_blank" rel="noopener">' . e($s->first_name . ' ' . mb_strtoupper($s->last_name)) . '<span class="visually-hidden"> (fiche publique, nouvel onglet)</span></a>'
        : e($s->first_name . ' ' . mb_strtoupper($s->last_name)) . ' <span class="text-muted small" title="Pas de fiche publique dans le ranking du club">·</span>',
])
@endsection
