@extends('layouts.committee')

@section('title', 'Suggestions et situations critiques')

@section('content')
@php use App\Models\CommitteeSuggestion as S; @endphp
@include('committee.work._head', ['title' => 'Suggestions et situations critiques', 'icon' => 'fa-lightbulb', 'lead' => 'Un constat, et ce que je propose comme démarche ou amélioration. Le comité assure le suivi.'])

<div class="d-flex flex-wrap gap-2 justify-content-end mb-3 cd-noprint">
    <a href="{{ route('committee.suggestions.create') }}" class="btn btn-primary"><i class="fas fa-lightbulb me-1" aria-hidden="true"></i>Nouvelle suggestion</a>
    <a href="{{ route('committee.suggestions.create', ['type' => 'critique']) }}" class="btn btn-danger"><i class="fas fa-triangle-exclamation me-1" aria-hidden="true"></i>Signaler une situation critique</a>
</div>

<form method="GET" class="d-flex flex-wrap gap-2 align-items-end mb-3 cd-noprint">
    <div>
        <label for="type" class="form-label small fw-semibold mb-1">Type</label>
        <select id="type" name="type" class="form-select form-select-sm">
            <option value="">Tous</option>
            @foreach (S::TYPES as $k => $label)<option value="{{ $k }}" @selected($type === $k)>{{ $label }}</option>@endforeach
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
                        <a href="{{ route('committee.suggestions.show', $item) }}" class="fw-semibold">{{ $item->title }}</a>
                        <div class="small text-muted">Par {{ $item->author?->display_name ?? 'compte supprimé' }}, le {{ $item->created_at->format('d/m/Y') }} · {{ $item->comments_count }} suivi(s)</div>
                    </div>
                    <span class="cw-badge cw-badge--{{ $item->status }}">{{ S::STATUSES[$item->status] }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $items->links() }}</div>
    @endif
</div>
@endsection
