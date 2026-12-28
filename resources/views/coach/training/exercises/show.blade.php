@extends('layouts.coach')

@section('title', $exercise->name)

@section('content')
@php use App\Models\TrainingSession as TS; @endphp
<div class="container-lg">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <a href="{{ route('coach.exercises.index', array_filter(['categorie' => $exercise->category])) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Bibliothèque</a>
        @if ($count > 1)
            <span class="small text-muted ms-auto">{{ $exercise->category ?: 'Sans catégorie' }} · {{ $position }} / {{ $count }}</span>
            <div class="btn-group btn-group-sm">
                @if ($previous)<a href="{{ route('coach.exercises.show', $previous) }}" class="btn btn-outline-secondary" title="{{ $previous->name }}"><i class="fas fa-chevron-left" aria-hidden="true"></i><span class="visually-hidden">Exercice précédent : {{ $previous->name }}</span></a>@endif
                @if ($next)<a href="{{ route('coach.exercises.show', $next) }}" class="btn btn-outline-secondary" title="{{ $next->name }}"><i class="fas fa-chevron-right" aria-hidden="true"></i><span class="visually-hidden">Exercice suivant : {{ $next->name }}</span></a>@endif
            </div>
        @endif
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                <div>
                    <h1 class="h3 fw-bold mb-1">{{ $exercise->name }}</h1>
                    @if ($exercise->category)<span class="badge bg-light text-dark border">{{ $exercise->category }}</span>@endif
                    @include('training._level', ['level' => $exercise->level])
                    @if ($exercise->equipment)<div class="small mt-1"><i class="fas fa-toolbox me-1 text-muted" aria-hidden="true"></i>Matériel : {{ implode(', ', $exercise->equipment) }}</div>@endif
                    @unless ($exercise->is_active)<span class="badge bg-secondary">Désactivé : n'est plus proposé dans les séances</span>@endunless
                </div>
                <a href="{{ route('coach.exercises.edit', $exercise) }}" class="btn btn-primary btn-sm"><i class="fas fa-pen me-1" aria-hidden="true"></i>Modifier</a>
            </div>
        </div>

        <div class="ex-figure">
            @if ($exercise->loop_video)
                <video data-loop muted loop playsinline preload="auto" src="{{ $exercise->loop_video }}" aria-label="Vidéo : {{ $exercise->name }}" style="max-width:100%;max-height:60vh"></video>
            @elseif ($exercise->image)
                <a href="{{ $exercise->image }}" data-zoom data-caption="{{ $exercise->name }}">
                    <img src="{{ $exercise->image }}" alt="Illustration : {{ $exercise->name }}">
                </a>
            @else
                <div class="text-muted py-5"><i class="fas fa-dumbbell fa-3x mb-2" aria-hidden="true"></i><p class="mb-0">Pas d'image : <a href="{{ route('coach.exercises.edit', $exercise) }}">en ajouter une</a>.</p></div>
            @endif
        </div>
        @if ($exercise->videoExercise)<p class="small text-muted text-center mt-1 mb-0"><i class="fas fa-film me-1" aria-hidden="true"></i>Vidéo de la bibliothèque : <a href="{{ route('coach.videos.show', $exercise->videoExercise) }}">{{ $exercise->videoExercise->title }} ({{ $exercise->videoExercise->folder_label }})</a></p>@endif
        @if (! $exercise->loop_video && $exercise->image)<p class="small text-muted text-center mt-1 mb-0"><i class="fas fa-search-plus me-1" aria-hidden="true"></i>Cliquez sur l'image pour l'agrandir</p>@endif

        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-6">
                    @include('training._text', ['title' => "Description de l'exercice", 'text' => $exercise->description, 'kind' => 'desc', 'open' => true])
                </div>
                <div class="col-md-6">
                    @include('training._text', ['title' => 'Posture et conseils', 'text' => $exercise->tips, 'kind' => 'tips', 'open' => true])
                </div>
            </div>

            @if ($exercise->video_url)
                <h2 class="h6 fw-bold text-uppercase mt-4" style="color:#12344d">Vidéo</h2>
                @if ($exercise->embedUrl())
                    <div class="ratio ratio-16x9 mb-2" style="max-width: 720px">
                        <iframe src="{{ $exercise->embedUrl() }}" title="Vidéo : {{ $exercise->name }}" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </div>
                @endif
                <a href="{{ $exercise->video_url }}" target="_blank" rel="noopener" class="small"><i class="fas fa-external-link-alt me-1" aria-hidden="true"></i>Ouvrir la vidéo dans un nouvel onglet</a>
            @endif
        </div>
    </div>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5 fw-bold">Utilisé dans {{ $sessions->count() }} séance(s)</h2>
            @if ($sessions->isEmpty())
                <p class="text-muted mb-0">Cet exercice n'est encore dans aucune séance.</p>
            @else
                <ul class="list-unstyled mb-0">
                    @foreach ($sessions->take(15) as $s)
                        <li class="py-1 border-bottom">
                            <span class="badge" style="background: {{ TS::TYPES[$s->type][2] }}">{{ TS::TYPES[$s->type][0] }}</span>
                            <a href="{{ route('coach.training.show', $s) }}">{{ $s->title }}</a>
                            <span class="small text-muted">· {{ $s->session_date?->format('d/m/Y') }} · {{ $s->status === 'published' ? 'publiée' : 'brouillon' }}</span>
                        </li>
                    @endforeach
                </ul>
                @if ($sessions->count() > 15)<p class="small text-muted mt-2 mb-0">… et {{ $sessions->count() - 15 }} autre(s).</p>@endif
            @endif
        </div>
    </section>
</div>
@include('training._zoom')
@include('training._loop-video')
@endsection

@push('styles')
<style>
    /* Image entière, centrée, jamais déformée, quelle que soit sa taille */
    .ex-figure { display: flex; align-items: center; justify-content: center; background: #F1F5F9; padding: 1rem; text-align: center; }
    .ex-figure img { display: block; max-width: 100%; max-height: 60vh; width: auto; height: auto; object-fit: contain; margin: 0 auto; border-radius: 6px; }
</style>
@endpush
