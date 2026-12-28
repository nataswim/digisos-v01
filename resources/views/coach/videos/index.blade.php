@extends('layouts.coach')

@section('title', "Bibliothèque vidéos d'exercices")

@section('content')
@php $f = $filters; @endphp
<div class="container-fluid">
    <a href="{{ route('coach.training.index') }}" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Séances</a>
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-2">
        <div>
            <h1 class="h3 fw-bold mb-1">Bibliothèque vidéos d'exercices</h1>
            <p class="text-muted mb-0">{{ number_format($total, 0, ',', ' ') }} vidéos, rangées par matériel. Ajoutez une vidéo à vos exercices pour l'utiliser dans les séances : les adhérents ne voient que les vidéos de leurs séances.</p>
        </div>
        <a href="{{ route('coach.videos.index', ['nageurs' => 1]) }}" class="btn btn-sm {{ $f['swim'] ? 'btn-warning' : 'btn-outline-warning' }} text-dark"><i class="fas fa-person-swimming me-1" aria-hidden="true"></i>Spécial nageurs ({{ $swimCount }})</a>
        <div class="d-flex gap-2">
            <a href="{{ route('coach.transfer.videos', array_filter(['materiel' => $f['folder'], 'nageurs' => $f['swim'] ? 1 : null])) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>Exporter (CSV)</a>
            <a href="{{ route('coach.transfer.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-right-left me-1" aria-hidden="true"></i>Exporter / importer</a>
        </div>
    </div>

    <form method="GET" class="card border-0 shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap gap-2 align-items-end">
            <div class="flex-grow-1" style="min-width: 200px">
                <label for="q" class="form-label small mb-1">Rechercher</label>
                <input type="search" id="q" name="q" value="{{ $f['search'] }}" class="form-control" placeholder="Nom en français ou en anglais">
            </div>
            <div>
                <label for="materiel" class="form-label small mb-1">Matériel</label>
                <select id="materiel" name="materiel" class="form-select">
                    <option value="">Tout</option>
                    @foreach (\App\Models\VideoExercise::FOLDERS as $k => $label)
                        @if ($folders[$k] ?? 0)<option value="{{ $k }}" @selected($f['folder'] === $k)>{{ $label }} ({{ $folders[$k] }})</option>@endif
                    @endforeach
                </select>
            </div>
            <div>
                <label for="muscle" class="form-label small mb-1">Muscle travaillé</label>
                <select id="muscle" name="muscle" class="form-select">
                    <option value="">Tous</option>
                    @foreach ($muscles as $m)<option value="{{ $m }}" @selected($f['muscle'] === $m)>{{ $m }}</option>@endforeach
                </select>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="fort" name="fort" value="1" @checked($f['strong'])>
                <label class="form-check-label small" for="fort">Travaille fort (4/5 et +)</label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="nageurs" name="nageurs" value="1" @checked($f['swim'])>
                <label class="form-check-label small" for="nageurs">Spécial nageurs</label>
            </div>
            <button class="btn btn-outline-primary">Filtrer</button>
            @if ($f['folder'] || $f['muscle'] !== '' || $f['swim'] || $f['search'] !== '')<a href="{{ route('coach.videos.index') }}" class="btn btn-link">Tout afficher</a>@endif
        </div>
    </form>

    <p class="small text-muted">{{ $videos->total() }} résultat(s)</p>
    <div class="row g-3">
        @forelse ($videos as $v)
            <div class="col-sm-6 col-lg-4 col-xxl-3">
                <article class="card border-0 shadow-sm h-100 vx-card">
                    <a href="{{ route('coach.videos.show', $v) }}" class="vx-media" tabindex="-1" aria-hidden="true">
                        @if ($v->playable_url)
                            <video data-loop muted loop playsinline preload="none" src="{{ $v->playable_url }}" @if ($v->image_url) poster="{{ $v->image_url }}" @endif></video>
                        @elseif ($v->image_url)
                            <img src="{{ $v->image_url }}" alt="" loading="lazy">
                        @elseif ($v->external_video)
                            <i class="fas fa-circle-play fa-3x text-secondary" aria-hidden="true"></i>
                        @endif
                    </a>
                    <div class="card-body d-flex flex-column">
                        <h2 class="h6 fw-bold mb-0"><a href="{{ route('coach.videos.show', $v) }}" class="text-reset text-decoration-none stretched-link">{{ $v->title }}</a></h2>
                        <p class="small text-muted mb-2">{{ $v->title_en }}</p>
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <span class="badge bg-light text-dark border">{{ $v->folder_label }}</span>
                            @if ($v->for_swimmers)<span class="badge bg-warning text-dark"><i class="fas fa-person-swimming me-1" aria-hidden="true"></i>Nageurs</span>@endif
                            @if ($v->training_exercises_count)<span class="badge bg-success">Dans mes exercices</span>@endif
                        </div>
                        <p class="small mb-0 mt-auto">
                            @foreach (array_slice($v->sortedMuscles(), 0, 3) as $m)<span class="me-2 text-nowrap">{{ $m['name'] }} <strong>{{ $m['score'] }}/5</strong></span>@endforeach
                        </p>
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12"><div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">
                @if ($total === 0)
                    Aucune vidéo importée. Sur le serveur : <code>php artisan cnbb:import-videos</code>.
                @else
                    Aucune vidéo pour ces filtres.
                @endif
            </div></div></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $videos->links() }}</div>
</div>
@include('training._loop-video')
@endsection

@push('styles')
<style>
    .vx-media { display: flex; align-items: center; justify-content: center; height: 210px; background: #fff; border-bottom: 1px solid #eef1f4; border-radius: .375rem .375rem 0 0; overflow: hidden; }
    .vx-media video { width: 100%; height: 100%; object-fit: contain; }
    .vx-media img { width: 100%; height: 100%; object-fit: contain; }
    .vx-card:hover { box-shadow: 0 .5rem 1.25rem rgba(18, 52, 77, .15) !important; }
</style>
@endpush
