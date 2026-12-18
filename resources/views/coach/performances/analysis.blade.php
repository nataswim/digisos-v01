@extends('layouts.coach')

@section('title', 'Analyse de la saison ' . $season)

@section('content')
<div class="container-lg pa">
    <h1 class="h3 fw-bold mb-1">Analyse de la saison {{ $season }}</h1>
    <p class="text-muted">Compétitions et meetings de la saison (pas les contre-la-montre). Progression : meilleur temps de la saison comparé au meilleur temps de la saison {{ $previousSeason }}, même épreuve et même bassin.</p>
    @include('coach.performances._nav')
    @include('coach.performances._analysis-content', ['formRoute' => 'coach.performances.analysis', 'context' => 'coach',
        'link' => fn ($s) => '<a href="' . e(route('coach.performances.swimmer', $s)) . '">' . e($s->first_name . ' ' . mb_strtoupper($s->last_name)) . '</a>'])
</div>
@endsection
