@extends('layouts.coach')

@section('title', "Bibliothèque d'exercices")

@section('content')
<div class="container-lg">
    <a href="{{ route('coach.training.index') }}" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Séances</a>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Bibliothèque d'exercices</h1>
            <p class="text-muted mb-0">Exercices de PPG et de séances à la maison, réutilisables dans toutes les séances. Les derniers ajoutés apparaissent en premier.</p>
        </div>
        <a href="{{ route('coach.exercises.create') }}" class="btn btn-primary"><i class="fas fa-plus me-2" aria-hidden="true"></i>Nouvel exercice</a>
            <a href="{{ route('coach.videos.index') }}" class="btn btn-outline-primary"><i class="fas fa-film me-1" aria-hidden="true"></i>Bibliothèque vidéos</a>
            <a href="{{ route('coach.transfer.exercises', array_filter(['categorie' => $category, 'niveau' => $level, 'materiel' => $equipment])) }}" class="btn btn-outline-secondary"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>Exporter (CSV)</a>
            <a href="{{ route('coach.transfer.index') }}" class="btn btn-outline-secondary"><i class="fas fa-right-left me-1" aria-hidden="true"></i>Exporter / importer</a>
    </div>

    <form method="GET" class="card border-0 shadow-sm mb-4" role="search">
        <div class="card-body d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label for="q" class="form-label small mb-1">Rechercher</label>
                <input type="search" id="q" name="q" value="{{ $search }}" class="form-control" placeholder="Nom ou description">
            </div>
            <div>
                <label for="categorie" class="form-label small mb-1">Catégorie</label>
                <select id="categorie" name="categorie" class="form-select">
                    <option value="">Toutes</option>
                    @foreach ($categories as $c)<option value="{{ $c }}" @selected($category === $c)>{{ $c }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="niveau" class="form-label small mb-1">Niveau</label>
                <select id="niveau" name="niveau" class="form-select">
                    <option value="">Tous</option>
                    @foreach (\App\Models\TrainingExercise::LEVELS as $n => $l)<option value="{{ $n }}" @selected($level === $n)>{{ $n }} · {{ $l }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="materiel" class="form-label small mb-1">Matériel</label>
                <select id="materiel" name="materiel" class="form-select">
                    <option value="">Tout</option>
                    @foreach ($equipmentList as $m)<option value="{{ $m }}" @selected($equipment === $m)>{{ $m }}</option>@endforeach
                </select>
            </div>
            <button class="btn btn-outline-primary">Filtrer</button>
            @if ($search !== '' || $category || $level || $equipment !== '')<a href="{{ route('coach.exercises.index') }}" class="btn btn-link">Tout afficher</a>@endif
        </div>
    </form>

    @if ($exercises->isEmpty())
        <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">Aucun exercice{{ $search !== '' || $category || $level || $equipment !== '' ? ' pour ce filtre' : ' pour l\'instant' }}.</div></div>
    @else
        <div class="row g-3">
            @foreach ($exercises as $exercise)
                <div class="col-sm-6 col-lg-4 col-xl-3">
                    <div class="card border-0 shadow-sm h-100 {{ $exercise->is_active ? '' : 'opacity-50' }}">
                        <a href="{{ route('coach.exercises.show', $exercise) }}" class="ex-thumb" tabindex="-1" aria-hidden="true">
                            @if ($exercise->loop_video && ! $exercise->image)
                                <video data-loop muted loop playsinline preload="none" src="{{ $exercise->loop_video }}"></video>
                            @elseif ($exercise->image)
                                <img src="{{ $exercise->image }}" alt="" loading="lazy">
                            @else
                                <i class="fas fa-dumbbell fa-2x"></i>
                            @endif
                        </a>
                        <div class="card-body d-flex flex-column">
                            <h2 class="h6 fw-bold mb-1"><a href="{{ route('coach.exercises.show', $exercise) }}" class="text-reset text-decoration-none">{{ $exercise->name }}</a></h2>
                            <div class="mb-2">
                                @if ($exercise->category)<span class="badge bg-light text-dark border">{{ $exercise->category }}</span>@endif
                                @if ($exercise->level)@include('training._level', ['level' => $exercise->level, 'small' => true])@endif
                                @unless ($exercise->is_active)<span class="badge bg-secondary">Désactivé</span>@endunless
                            </div>
                            @if ($exercise->equipment)<p class="small mb-1"><i class="fas fa-toolbox me-1 text-muted" aria-hidden="true"></i>{{ implode(', ', $exercise->equipment) }}</p>@endif
                            <p class="small text-muted flex-grow-1">{{ \Illuminate\Support\Str::limit($exercise->description, 90) }}</p>
                            <div class="d-flex gap-1">
                                <a href="{{ route('coach.exercises.show', $exercise) }}" class="btn btn-sm btn-primary flex-grow-1">Voir<span class="visually-hidden"> {{ $exercise->name }}</span></a>
                                <a href="{{ route('coach.exercises.edit', $exercise) }}" class="btn btn-sm btn-outline-primary">Modifier<span class="visually-hidden"> {{ $exercise->name }}</span></a>
                                <form method="POST" action="{{ route('coach.exercises.destroy', $exercise) }}" onsubmit="return confirm('Supprimer cet exercice ?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash" aria-hidden="true"></i><span class="visually-hidden">Supprimer {{ $exercise->name }}</span></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-3">{{ $exercises->links() }}</div>
    @endif
</div>
@include('training._loop-video')
@endsection

@push('styles')
<style>
    /* Images de tailles différentes : affichées entières, centrées, dans un cadre de hauteur fixe */
    .ex-thumb { display: flex; align-items: center; justify-content: center; height: 190px; padding: .5rem; background: #F1F5F9; color: #90a1b9; border-radius: .375rem .375rem 0 0; }
    .ex-thumb video { max-width: 100%; max-height: 100%; object-fit: contain; }
    .ex-thumb img { max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain; }
</style>
@endpush
