@extends('layouts.coach')

@section('title', $video->title)

@section('content')
<div class="container-lg">
    <a href="{{ route('coach.videos.index', ['materiel' => $video->folder]) }}" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Bibliothèque vidéos</a>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <h1 class="h3 fw-bold mb-0">{{ $video->title }}</h1>
                    <p class="text-muted mb-1">{{ $video->title_en }}</p>
                    <span class="badge bg-light text-dark border">{{ $video->folder_label }}</span>
                    @if ($video->for_swimmers)<span class="badge bg-warning text-dark"><i class="fas fa-person-swimming me-1" aria-hidden="true"></i>Spécial nageurs</span>@endif
                </div>
                <form method="POST" action="{{ route('coach.videos.swimmers', $video) }}">
                    @csrf @method('PATCH')
                    <button class="btn btn-sm {{ $video->for_swimmers ? 'btn-outline-secondary' : 'btn-outline-warning text-dark' }}">
                        <i class="fas fa-person-swimming me-1" aria-hidden="true"></i>{{ $video->for_swimmers ? 'Retirer de « Spécial nageurs »' : 'Ajouter à « Spécial nageurs »' }}
                    </button>
                </form>
            </div>
        </div>

        <div class="row g-0 vx-show">
            <div class="{{ $video->image_url ? 'col-md-8' : 'col-12' }} vx-video">
                @if ($video->playable_url)
                    <video data-loop muted loop playsinline preload="auto" src="{{ $video->playable_url }}" aria-label="Vidéo : {{ $video->title }}"></video>
                @elseif ($video->embed_url)
                    <div class="ratio ratio-16x9 w-100"><iframe src="{{ $video->embed_url }}" title="Vidéo : {{ $video->title }}" loading="lazy" allow="encrypted-media; picture-in-picture" allowfullscreen></iframe></div>
                @elseif ($video->external_video)
                    <p class="p-5 mb-0"><a href="{{ $video->external_video }}" target="_blank" rel="noopener"><i class="fas fa-external-link-alt me-1" aria-hidden="true"></i>Ouvrir la vidéo (lien externe)</a></p>
                @else
                    <p class="text-muted p-5 mb-0">Pas de fichier vidéo pour cet exercice.</p>
                @endif
            </div>
            @if ($video->image_url)
                <div class="col-md-4 vx-muscles-img">
                    <a href="{{ $video->image_url }}" data-zoom data-caption="Muscles : {{ $video->title }}" class="training-zoomable">
                        <img src="{{ $video->image_url }}" alt="Schéma des muscles travaillés : {{ collect($video->sortedMuscles())->pluck('name')->implode(', ') }}">
                        <span class="training-zoom-icon"><i class="fas fa-search-plus" aria-hidden="true"></i><span class="visually-hidden">Agrandir le schéma</span></span>
                    </a>
                </div>
            @endif
        </div>

        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-5">
                    <h2 class="h6 fw-bold text-uppercase" style="color:#12344d">{{ $video->muscle_type === 'stretched' ? 'Muscles étirés' : 'Muscles travaillés' }}</h2>
                    @forelse ($video->sortedMuscles() as $m)
                        <div class="vx-bar">
                            <span>{{ $m['name'] }}</span>
                            <span class="vx-dots" aria-label="{{ $m['score'] }} sur 5">@for ($i = 1; $i <= 5; $i++)<i class="{{ $i <= $m['score'] ? 'on' : '' }}"></i>@endfor</span>
                            <strong>{{ $m['score'] }}/5</strong>
                        </div>
                    @empty
                        <p class="text-muted">—</p>
                    @endforelse
                </div>
                <div class="col-md-7">
                    @foreach ($video->sections ?? [] as $s)
                        <div class="vx-section {{ in_array($s['heading'], \App\Models\VideoExercise::MAIN_SECTIONS, true) ? 'is-main' : (str_starts_with($s['heading'], 'Respiration') ? 'is-breath' : '') }}">
                            <h2 class="h6 fw-bold mb-1">{{ $s['heading'] }}</h2>
                            <ul class="mb-0">@foreach ($s['items'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5 fw-bold">Utiliser dans les séances</h2>
            @if ($video->trainingExercises->isNotEmpty())
                <p class="mb-2">Déjà dans votre bibliothèque d'exercices :
                    @foreach ($video->trainingExercises as $ex)<a href="{{ route('coach.exercises.show', $ex) }}" class="me-2">{{ $ex->name }}</a>@endforeach
                </p>
            @endif
            <p class="small text-muted">Crée un exercice avec le nom, le matériel ({{ $video->equipmentLabel() }}), les consignes et la vidéo. Il pourra être ajouté aux séances PPG et maison ; la vidéo s'affichera dans la fiche de séance et le mode « Lancer la séance ».</p>
            <form method="POST" action="{{ route('coach.videos.adopt', $video) }}" class="d-flex flex-wrap gap-2 align-items-end">
                @csrf
                <div>
                    <label for="category" class="form-label small mb-1">Catégorie</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">Sans catégorie</option>
                        @foreach ($categories as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="level" class="form-label small mb-1">Niveau</label>
                    <select id="level" name="level" class="form-select">
                        <option value="">Non précisé</option>
                        @foreach (\App\Models\TrainingExercise::LEVELS as $n => $l)<option value="{{ $n }}">{{ $n }} · {{ $l }}</option>@endforeach
                    </select>
                </div>
                <button class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter à mes exercices</button>
            </form>
        </div>
    </section>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5 fw-bold">Ajouter à une séance PPG ou maison</h2>
            @if ($sessions->isEmpty())
                <p class="text-muted mb-0">Aucune séance PPG ou maison à venir. <a href="{{ route('coach.training.create', ['type' => 'ppg']) }}">Créer une séance PPG</a> · <a href="{{ route('coach.training.create', ['type' => 'maison']) }}">une séance maison</a></p>
            @else
                <p class="small text-muted">L'exercice est ajouté à la fin de la séance ; vous pourrez ensuite le déplacer ou ajuster ses réglages dans la séance.</p>
                <form method="POST" action="{{ route('coach.videos.add-to-session', $video) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-5">
                        <label for="session_id" class="form-label small mb-1">Séance</label>
                        <select id="session_id" name="session_id" class="form-select" required>
                            @foreach ($sessions as $s)
                                <option value="{{ $s->id }}">{{ $s->session_date->format('d/m') }} · {{ $s->type_label }} · {{ $s->title }}{{ $s->status === 'published' ? '' : ' (brouillon)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4 col-md-2"><label for="sets" class="form-label small mb-1">Séries</label><input type="number" id="sets" name="sets" min="1" max="50" value="3" class="form-control"></div>
                    <div class="col-4 col-md-2"><label for="duration" class="form-label small mb-1">Durée (s)</label><input type="number" id="duration" name="duration" min="0" max="3600" step="5" value="30" class="form-control"></div>
                    <div class="col-4 col-md-1"><label for="reps" class="form-label small mb-1">ou rép.</label><input type="number" id="reps" name="reps" min="0" max="1000" class="form-control"></div>
                    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter</button></div>
                </form>
            @endif
        </div>
    </section>

    @if ($others->isNotEmpty())
        <p class="small text-muted">Existe aussi avec : @foreach ($others as $o)<a href="{{ route('coach.videos.show', $o) }}" class="me-2">{{ $o->folder_label }}</a>@endforeach</p>
    @endif
</div>
@include('training._zoom')
@include('training._loop-video')
@endsection

@push('styles')
<style>
    .vx-show { background: #fff; border-top: 1px solid #eef1f4; border-bottom: 1px solid #eef1f4; }
    .vx-video { display: flex; align-items: center; justify-content: center; min-height: 260px; }
    .vx-video video { width: 100%; max-height: 62vh; object-fit: contain; }
    .vx-muscles-img { display: flex; align-items: center; justify-content: center; padding: 1rem; background: #F8FAFC; }
    .vx-muscles-img a { width: 100%; max-width: 320px; }
    .vx-muscles-img img { display: block; width: 100%; max-height: 52vh; object-fit: contain; }
    .training-zoomable { position: relative; display: inline-block; }
    .training-zoom-icon { position: absolute; right: .5rem; bottom: .5rem; width: 2.4rem; height: 2.4rem; border-radius: 50%; background: rgba(18, 52, 77, .85); color: #fff; display: flex; align-items: center; justify-content: center; }
    .vx-bar { display: grid; grid-template-columns: 1fr auto 2.5rem; gap: .5rem; align-items: center; padding: .3rem 0; border-bottom: 1px solid #eef1f4; }
    .vx-dots i { display: inline-block; width: .7rem; height: .7rem; border-radius: 50%; background: #d5dde3; margin-left: .15rem; }
    .vx-dots i.on { background: #efa425; }
    .vx-section { border-radius: 10px; padding: .7rem .9rem; margin-bottom: .6rem; background: #F4F6F8; }
    .vx-section.is-main { background: #EEF6FB; }
    .vx-section.is-breath { background: #FDF5E4; }
    .vx-section ul { padding-left: 1.2rem; }
</style>
@endpush
