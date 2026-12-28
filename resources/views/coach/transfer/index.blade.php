@extends('layouts.coach')

@section('title', 'Exporter / importer')

@section('content')
@php use App\Models\TrainingSession as TS; use App\Services\TrainingLibraryTransfer as LT; @endphp
<div class="container-lg">
    <a href="{{ route('coach.training.index') }}" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Séances</a>
    <h1 class="h3 fw-bold mb-1">Exporter / importer</h1>
    <p class="text-muted">Les bibliothèques s'exportent en <strong>CSV</strong> (s'ouvre dans Excel), les séances et les modèles en <strong>JSON</strong>, programme seulement : jamais de date, de groupe ni de nageur. Images et vidéos ne sont pas dans les fichiers : seulement leurs liens.
        @if ($isAdmin) L'import passe toujours par un <strong>aperçu</strong> à valider ; rien n'est jamais supprimé. @else L'import est réservé aux administrateurs. @endif</p>

    @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <div class="row g-3">
        {{-- Bibliothèque d'exercices --}}
        <div class="col-lg-6">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5 fw-bold"><i class="fas fa-book-medical me-2 text-primary" aria-hidden="true"></i>Bibliothèque d'exercices <span class="badge bg-light text-dark">{{ $counts['exercices'] }}</span></h2>
                    <form method="GET" action="{{ route('coach.transfer.exercises') }}" class="d-flex flex-wrap gap-2 align-items-end mb-3">
                        <div>
                            <label for="ex-cat" class="form-label small mb-1">Catégorie</label>
                            <select id="ex-cat" name="categorie" class="form-select form-select-sm"><option value="">Toutes</option>@foreach ($categories as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select>
                        </div>
                        <button class="btn btn-sm btn-primary"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>Exporter (CSV)</button>
                    </form>
                    @if ($isAdmin)
                        @include('coach.transfer._upload', ['kind' => 'exercices', 'accept' => '.csv', 'label' => 'Importer un CSV d\'exercices'])
                    @endif
                </div>
            </section>
        </div>

        {{-- Bibliothèque vidéos --}}
        <div class="col-lg-6">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5 fw-bold"><i class="fas fa-film me-2 text-primary" aria-hidden="true"></i>Bibliothèque vidéos <span class="badge bg-light text-dark">{{ $counts['videos'] }}</span></h2>
                    <form method="GET" action="{{ route('coach.transfer.videos') }}" class="d-flex flex-wrap gap-2 align-items-end mb-3">
                        <div>
                            <label for="vx-folder" class="form-label small mb-1">Matériel</label>
                            <select id="vx-folder" name="materiel" class="form-select form-select-sm"><option value="">Tout</option>@foreach (\App\Models\VideoExercise::FOLDERS as $k => $l)@if ($folders[$k] ?? 0)<option value="{{ $k }}">{{ $l }} ({{ $folders[$k] }})</option>@endif @endforeach</select>
                        </div>
                        <div class="form-check mb-1"><input class="form-check-input" type="checkbox" id="vx-swim" name="nageurs" value="1"><label class="form-check-label small" for="vx-swim">Spécial nageurs</label></div>
                        <button class="btn btn-sm btn-primary"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>Exporter (CSV)</button>
                    </form>
                    @if ($isAdmin)
                        <p class="small text-muted mb-2">À l'import : les vidéos existantes (même référence) voient leurs textes modifiés ; une ligne sans référence connue crée une vidéo à partir de son <strong>lien vidéo externe</strong> (YouTube, Vimeo ou lien .mp4).</p>
                        @include('coach.transfer._upload', ['kind' => 'videos', 'accept' => '.csv', 'label' => 'Importer un CSV de vidéos'])
                    @endif
                </div>
            </section>
        </div>

        {{-- Séances --}}
        <div class="col-lg-6">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5 fw-bold"><i class="fas fa-dumbbell me-2 text-primary" aria-hidden="true"></i>Séances <span class="badge bg-light text-dark">{{ $counts['seances'] }}</span></h2>
                    <form method="GET" action="{{ route('coach.transfer.sessions') }}" class="row g-2 align-items-end mb-3">
                        <div class="col-6 col-md-4"><label for="s-du" class="form-label small mb-1">Du</label><input type="date" id="s-du" name="du" class="form-control form-control-sm" value="{{ now()->subMonth()->toDateString() }}"></div>
                        <div class="col-6 col-md-4"><label for="s-au" class="form-label small mb-1">Au</label><input type="date" id="s-au" name="au" class="form-control form-control-sm" value="{{ now()->addMonth()->toDateString() }}"></div>
                        <div class="col-md-4"><label for="s-type" class="form-label small mb-1">Type</label><select id="s-type" name="type" class="form-select form-select-sm"><option value="">Tous</option>@foreach (TS::TYPES as $k => [$l])<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                        <div class="col-12"><button class="btn btn-sm btn-primary"><i class="fas fa-file-code me-1" aria-hidden="true"></i>Exporter (JSON)</button> <span class="small text-muted">Une seule séance : bouton « Exporter » de son aperçu.</span></div>
                    </form>
                    @if ($isAdmin)
                        @include('coach.transfer._upload', ['kind' => 'seances', 'accept' => '.json', 'label' => 'Importer des séances ou des modèles (JSON)'])
                    @endif
                </div>
            </section>
        </div>

        {{-- Modèles --}}
        <div class="col-lg-6">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5 fw-bold"><i class="fas fa-clone me-2 text-primary" aria-hidden="true"></i>Modèles de séances <span class="badge bg-light text-dark">{{ $counts['modeles'] }}</span></h2>
                    <form method="GET" action="{{ route('coach.transfer.templates') }}" class="d-flex flex-wrap gap-2 align-items-end mb-3">
                        <div><label for="t-type" class="form-label small mb-1">Type</label><select id="t-type" name="type" class="form-select form-select-sm"><option value="">Tous</option>@foreach (TS::TYPES as $k => [$l])<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                        <button class="btn btn-sm btn-primary"><i class="fas fa-file-code me-1" aria-hidden="true"></i>Exporter (JSON)</button>
                    </form>
                    <p class="small text-muted mb-0">Même format que les séances : un fichier de séances peut être importé en modèles, et inversement.</p>
                </div>
            </section>
        </div>
    </div>

    <details class="card border-0 shadow-sm mt-4">
        <summary class="card-body fw-bold" style="cursor:pointer">Format des fichiers (pour préparer un fichier ou l'utiliser sur un autre site)</summary>
        <div class="card-body pt-0 small">
            <p><strong>CSV</strong> : séparateur point-virgule, UTF-8. La première ligne contient les titres de colonnes (gardez-les). Un texte sur plusieurs lignes reste dans une seule case. Les colonnes inconnues sont ignorées ; une colonne absente n'est pas modifiée.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <h3 class="h6 fw-bold">Bibliothèque d'exercices</h3>
                    <ul class="mb-0">
                        <li><strong>Référence</strong> : identifiant de l'exercice. Gardez-la pour modifier ; videz-la pour créer un nouvel exercice.</li>
                        <li><strong>Nom</strong> (obligatoire), Catégorie (créée si nouvelle), Niveau 1 à 5.</li>
                        <li><strong>Matériel</strong> : valeurs séparées par « | ».</li>
                        <li>Description, Posture et conseils : texte libre, une idée par ligne.</li>
                        <li>Image, Vidéo externe : liens complets (https://…).</li>
                        <li>Vidéo de la bibliothèque : référence d'une vidéo (colonne Référence de l'export vidéos).</li>
                        <li>Actif : oui / non.</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h3 class="h6 fw-bold">Bibliothèque vidéos</h3>
                    <ul class="mb-0">
                        <li><strong>Référence</strong> : identifiant de la vidéo. Vide ou inconnue = nouvelle vidéo (lien vidéo obligatoire).</li>
                        <li>Matériel : {{ implode(', ', array_values(\App\Models\VideoExercise::FOLDERS)) }}.</li>
                        <li><strong>Titre</strong> (obligatoire), Titre anglais, Type : travaillés ou étirés.</li>
                        <li><strong>Muscles</strong> : « Abdominaux:4 | Obliques:3 » (note de 0 à 5).</li>
                        <li>{{ implode(', ', array_map(fn ($s) => $s[0], LT::SECTIONS)) }} : une consigne par ligne dans la case.</li>
                        <li>Liens vidéo et schéma : modifiables seulement pour une vidéo externe. Lien fiche : export seulement.</li>
                        <li>Spécial nageurs, Actif : oui / non.</li>
                    </ul>
                </div>
            </div>
            <h3 class="h6 fw-bold mt-3">Séances et modèles (JSON)</h3>
            <p class="mb-0">Format <code>cnbb-seances</code>, version 1 : <code>seances[]</code> (type, titre, objectif, tours, matériel, consignes, programme : <code>blocks</code> natation, <code>items</code> exercices, <code>steps</code> étapes) et <code>exercices{}</code> (fiche complète de chaque exercice utilisé, avec sa référence). À l'import, chaque exercice est retrouvé par sa référence, puis par sa vidéo de la bibliothèque, puis par son nom ; sinon il est créé.</p>
        </div>
    </details>
</div>
@endsection
