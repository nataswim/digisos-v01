@extends('layouts.committee')

@section('title', 'Suggestions et situations critiques')

@section('content')
@php use App\Models\CommitteeSuggestion as S; @endphp
@include('committee.work._head', ['title' => 'Suggestions et situations critiques', 'icon' => 'fa-lightbulb', 'lead' => 'Un constat, et ce que je propose comme démarche ou amélioration. Le comité assure le suivi.'])

<div class="d-flex flex-wrap gap-2 justify-content-end mb-3 cd-noprint">
    <a href="{{ route('committee.suggestions.create') }}" class="btn btn-primary"><i class="fas fa-lightbulb me-1" aria-hidden="true"></i>Nouvelle suggestion</a>
    <a href="{{ route('committee.suggestions.create', ['type' => 'critique']) }}" class="btn btn-danger"><i class="fas fa-triangle-exclamation me-1" aria-hidden="true"></i>Signaler une situation critique</a>
</div>

@if ($newFromMembers)
    <div class="alert alert-info cd-noprint" role="status">
        <i class="fas fa-users me-1" aria-hidden="true"></i><strong>{{ $newFromMembers }} nouvelle(s) suggestion(s) d'adhérents</strong> : pensez à leur répondre, ils voient la réponse dans leur espace.
        <a href="{{ route('committee.suggestions.index', ['source' => 'member', 'statut' => 'new']) }}" class="ms-1">Voir</a>
    </div>
@endif

<form method="GET" class="d-flex flex-wrap gap-2 align-items-end mb-3 cd-noprint">
    <div>
        <label for="type" class="form-label small fw-semibold mb-1">Type</label>
        <select id="type" name="type" class="form-select form-select-sm">
            <option value="">Tous</option>
            @foreach (S::TYPES as $k => $label)<option value="{{ $k }}" @selected($type === $k)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="source" class="form-label small fw-semibold mb-1">Déposée par</label>
        <select id="source" name="source" class="form-select form-select-sm">
            <option value="">Tous</option>
            <option value="committee" @selected($source === 'committee')>Le comité</option>
            <option value="member" @selected($source === 'member')>Les adhérents</option>
        </select>
    </div>
    <div>
        <label for="statut" class="form-label small fw-semibold mb-1">Statut</label>
        <select id="statut" name="statut" class="form-select form-select-sm">
            <option value="ouverts" @selected($status === 'ouverts')>En cours (nouveau, en étude, plan d'action)</option>
            @foreach (S::STATUSES as $k => $label)<option value="{{ $k }}" @selected($status === $k)>{{ $label }}</option>@endforeach
            <option value="tous" @selected($status === 'tous')>Tous</option>
        </select>
    </div>
    <button class="btn btn-sm btn-outline-primary">Filtrer</button>
</form>

<div class="cd-card" style="height: auto;">
    @if ($items->isEmpty())
        <p class="text-muted small mb-0">Rien pour ce choix.</p>
    @else
        <ul class="list-unstyled cw-list mb-0">
            @foreach ($items as $item)
                <li class="d-flex flex-wrap gap-2 align-items-start justify-content-between">
                    <div class="flex-grow-1" style="min-width: 14rem;">
                        <span class="cw-badge {{ $item->type === 'critique' ? 'cw-badge--critique' : 'cw-badge--planned' }} me-1">{{ S::TYPES[$item->type] }}</span>
                        @if ($item->source === 'member')<span class="badge text-bg-info me-1"><i class="fas fa-user me-1" aria-hidden="true"></i>Adhérent</span>@endif
                        <a href="{{ route('committee.suggestions.show', $item) }}" class="fw-semibold">{{ $item->title }}</a>
                        <div class="small text-muted">Par {{ $item->authorLabel(auth()->user()) }}, le {{ $item->created_at->format('d/m/Y') }} · {{ $item->comments_count }} suivi(s)@if ($item->source === 'member') · {{ $item->replied_at ? 'réponse envoyée' : 'pas encore de réponse' }}@endif</div>
                    </div>
                    <span class="cw-badge cw-badge--{{ $item->status }}">{{ S::STATUSES[$item->status] }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $items->links() }}</div>
    @endif
</div>
@endsection
