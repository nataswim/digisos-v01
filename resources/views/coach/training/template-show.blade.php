@extends('layouts.coach')

@section('title', 'Modèle — ' . $template->title)

@section('content')
<div class="container-lg" style="max-width: 980px">
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3 d-print-none">
        <a href="{{ route('coach.templates.index', ['type' => $template->type]) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Modèles
        </a>
        <a href="{{ route('coach.training.create', ['type' => $template->type, 'modele' => $template->id]) }}" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>Utiliser ce modèle
        </a>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fas fa-print me-1" aria-hidden="true"></i>Imprimer</button>
        <a href="{{ route('coach.transfer.templates', ['modele' => $template->id]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-export me-1" aria-hidden="true"></i>Exporter</a>
        <span class="badge fs-6 ms-auto bg-info text-dark"><i class="fas fa-clone me-1" aria-hidden="true"></i>Modèle</span>
    </div>

    <div class="alert alert-light border small d-print-none">
        <i class="fas fa-eye me-1" aria-hidden="true"></i>
        Aperçu du modèle tel que les nageurs verront la séance. La date, l'horaire, le lieu et les nageurs se choisissent avec « Utiliser ce modèle ».
        @if ($template->author) <span class="text-muted">Créé le {{ $template->created_at->format('d/m/Y') }} par {{ $template->author->name }}.</span>@endif
    </div>

    @include('training._detail', ['session' => $session, 'exercises' => $exercises])

    @if ($position[1] > 1)
        <nav class="d-flex justify-content-between align-items-center mt-4 d-print-none" aria-label="Autres modèles du même type">
            @if ($previous)
                <a href="{{ route('coach.templates.show', $previous) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-chevron-left me-1" aria-hidden="true"></i>Modèle précédent</a>
            @else <span></span> @endif
            <span class="small text-muted">{{ $position[0] }} / {{ $position[1] }} · {{ $session->type_label }}</span>
            @if ($next)
                <a href="{{ route('coach.templates.show', $next) }}" class="btn btn-sm btn-outline-secondary">Modèle suivant<i class="fas fa-chevron-right ms-1" aria-hidden="true"></i></a>
            @else <span></span> @endif
        </nav>
    @endif
</div>
@endsection
