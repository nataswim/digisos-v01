@extends('layouts.coach')

@section('title', 'Modèles de séances')

@push('styles')<style>.tpl-actions .btn-sm:not(.btn-primary) { padding-left: .5rem; padding-right: .5rem; } .tpl-actions .btn-primary { min-width: 0; }</style>@endpush

@section('content')
@php use App\Models\TrainingSession as TS; @endphp
<div class="container-lg">
    <a href="{{ route('coach.training.index') }}" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Séances</a>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="h3 fw-bold mb-1">Modèles de séances</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('coach.transfer.templates', array_filter(['type' => $type])) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-export me-1" aria-hidden="true"></i>Exporter{{ $type ? '' : ' tout' }} (JSON)</a>
            <a href="{{ route('coach.transfer.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-right-left me-1" aria-hidden="true"></i>Exporter / importer</a>
        </div>
    </div>
    <p class="text-muted">Programmes réutilisables, sans date ni nageurs. Pour en créer un : ouvrez l'aperçu d'une séance, puis «&nbsp;Enregistrer comme modèle&nbsp;». «&nbsp;Utiliser&nbsp;» ouvre une nouvelle séance pré-remplie, à dater et à attribuer.</p>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('coach.templates.index') }}" class="btn btn-sm {{ ! $type ? 'btn-dark' : 'btn-outline-dark' }}">Tous</a>
        @foreach (TS::TYPES as $k => [$label, $icon, $color])
            <a href="{{ route('coach.templates.index', ['type' => $k]) }}" class="btn btn-sm {{ $type === $k ? 'btn-dark' : 'btn-outline-dark' }}"><i class="fas {{ $icon }} me-1" aria-hidden="true" style="color: {{ $type === $k ? '#fff' : $color }}"></i>{{ $label }} <span class="badge bg-light text-dark">{{ $counts[$k] ?? 0 }}</span></a>
        @endforeach
    </div>

    @forelse ($templates as $k => $liste)
        <h2 class="h5 fw-bold mt-3"><i class="fas {{ TS::TYPES[$k][1] }} me-2" aria-hidden="true" style="color: {{ TS::TYPES[$k][2] }}"></i>{{ TS::TYPES[$k][0] }}</h2>
        <div class="row g-3 mb-3">
            @foreach ($liste as $t)
                <div class="col-md-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100" style="border-top: 4px solid {{ TS::TYPES[$k][2] }} !important">
                        <div class="card-body d-flex flex-column">
                            <h3 class="h6 fw-bold mb-1"><a href="{{ route('coach.templates.show', $t) }}" class="text-reset text-decoration-none">{{ $t->title }}</a></h3>
                            <p class="small text-muted mb-1">{{ $t->summary() ?: '—' }}</p>
                            @if ($t->objective)<p class="small mb-1">{{ $t->objective }}</p>@endif
                            <p class="small text-muted mb-3">Créé le {{ $t->created_at->format('d/m/Y') }}@if ($t->author) par {{ $t->author->name }}@endif</p>
                            <div class="mt-auto d-flex flex-wrap gap-1 tpl-actions">
                                <a href="{{ route('coach.training.create', ['type' => $t->type, 'modele' => $t->id]) }}" class="btn btn-sm btn-primary flex-grow-1"><i class="fas fa-plus me-1" aria-hidden="true"></i>Utiliser</a>
                                <a href="{{ route('coach.templates.show', $t) }}" class="btn btn-sm btn-outline-primary" title="Voir le modèle"><i class="fas fa-eye" aria-hidden="true"></i><span class="visually-hidden">Voir {{ $t->title }}</span></a>
                                <details class="tr-rename">
                                    <summary class="btn btn-sm btn-outline-secondary" title="Renommer"><i class="fas fa-pen" aria-hidden="true"></i><span class="visually-hidden">Renommer {{ $t->title }}</span></summary>
                                    <form method="POST" action="{{ route('coach.templates.update', $t) }}" class="d-flex gap-1 mt-1">
                                        @csrf @method('PUT')
                                        <label for="t-{{ $t->id }}" class="visually-hidden">Nouveau nom</label>
                                        <input id="t-{{ $t->id }}" name="title" value="{{ $t->title }}" maxlength="255" class="form-control form-control-sm" required>
                                        <button class="btn btn-sm btn-primary">OK</button>
                                    </form>
                                </details>
                                <a href="{{ route('coach.transfer.templates', ['modele' => $t->id]) }}" class="btn btn-sm btn-outline-secondary" title="Exporter ce modèle"><i class="fas fa-file-export" aria-hidden="true"></i><span class="visually-hidden">Exporter {{ $t->title }}</span></a>
                                <form method="POST" action="{{ route('coach.templates.destroy', $t) }}" onsubmit="return confirm('Supprimer ce modèle ?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash" aria-hidden="true"></i><span class="visually-hidden">Supprimer {{ $t->title }}</span></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">Aucun modèle pour l'instant. Ouvrez l'aperçu d'une séance réussie, puis « Enregistrer comme modèle ».</div></div>
    @endforelse
</div>
@endsection

@push('styles')<style>.tr-rename summary { list-style: none; } .tr-rename summary::-webkit-details-marker { display: none; } .tr-rename[open] { flex-basis: 100%; order: 5; }</style>@endpush
